<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class PortalBackup
{
    public function create(): array
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            throw new \RuntimeException('The bundled backup tool supports SQLite. Configure database-native consistent backups for MySQL/PostgreSQL.');
        }

        return Cache::lock('portal-backup', 300)->block(5, function () {
            $dir = storage_path('app/private/backups');
            File::ensureDirectoryExists($dir, 0700);
            $tmp = storage_path('app/private/backup-'.bin2hex(random_bytes(12)));
            File::ensureDirectoryExists($tmp, 0700);
            try {
                $source = new \SQLite3(DB::connection()->getDatabaseName(), SQLITE3_OPEN_READONLY);
                $dest = new \SQLite3($tmp.'/database.sqlite');
                if (! $source->backup($dest)) {
                    throw new \RuntimeException('Consistent SQLite backup failed.');
                }$dest->close();
                $source->close();
                $zip = new \ZipArchive;
                $zip->open($tmp.'/backup.zip', \ZipArchive::CREATE | \ZipArchive::OVERWRITE);
                $manifest = ['created_at' => now()->toIso8601String(), 'driver' => 'sqlite', 'files' => []];
                $add = function ($path, $name) use ($zip, &$manifest) {
                    $zip->addFile($path, $name);
                    $manifest['files'][$name] = hash_file('sha256', $path);
                };
                $add($tmp.'/database.sqlite', 'database.sqlite');
                foreach (['private/application-documents', 'private/academic-requests', 'private/credit-import-drafts', 'private/curriculum-imports', 'public'] as $root) {
                    $base = storage_path('app/'.$root);
                    if (is_dir($base)) {
                        foreach (File::allFiles($base) as $file) {
                            if ($file->isLink()) {
                                continue;
                            }$add($file->getPathname(), 'documents/'.$root.'/'.$file->getRelativePathname());
                        }
                    }
                }
                $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
                $zip->close();
                // Verify restoration from the archive before retaining an encrypted copy.
                $verified = $this->verifyZip($tmp.'/backup.zip', $tmp.'/restored');
                $name = now()->format('Ymd-His').'-'.bin2hex(random_bytes(4)).'.backup';
                File::put($dir.'/'.$name, Crypt::encryptString(base64_encode(File::get($tmp.'/backup.zip'))));
                chmod($dir.'/'.$name, 0600);
                DB::table('operational_checks')->insert(['kind' => 'backup', 'status' => 'ok', 'details' => json_encode(['file' => $name, 'sha256' => hash_file('sha256', $dir.'/'.$name), 'verified_files' => $verified]), 'created_at' => now(), 'updated_at' => now()]);

                return ['file' => $name, 'verified_files' => $verified];
            } finally {
                File::deleteDirectory($tmp);
            }
        });
    }

    public function verifyZip(string $path, string $target): int
    {
        File::ensureDirectoryExists($target, 0700);
        $z = new \ZipArchive;
        if ($z->open($path) !== true) {
            throw new \RuntimeException('Invalid backup archive');
        }
        try {
            $m = json_decode($z->getFromName('manifest.json'), true, 512, JSON_THROW_ON_ERROR);
            foreach ($m['files'] as $name => $hash) {
                if (str_contains($name, '..') || str_starts_with($name, '/') || (! str_starts_with($name, 'documents/') && $name !== 'database.sqlite')) {
                    throw new \RuntimeException('Unsafe backup path');
                }$data = $z->getFromName($name);
                if ($data === false || ! hash_equals($hash, hash('sha256', $data))) {
                    throw new \RuntimeException('Backup checksum mismatch');
                }File::ensureDirectoryExists(dirname($target.'/'.$name), 0700);
                File::put($target.'/'.$name, $data);
            }
            $db = new \SQLite3($target.'/database.sqlite', SQLITE3_OPEN_READONLY);
            if ($db->querySingle('PRAGMA integrity_check') !== 'ok') {
                throw new \RuntimeException('Restored SQLite integrity check failed');
            }$db->close();

            return count($m['files']);
        } finally {
            $z->close();
        }
    }

    public function restoreTo(string $backup, string $target): int
    {
        if (file_exists($target)) {
            throw new \RuntimeException('Restore target must not exist. The live database is never overwritten.');
        }$bytes = base64_decode(Crypt::decryptString(File::get($backup)), true);
        if ($bytes === false) {
            throw new \RuntimeException('Invalid encrypted backup');
        }$tmp = tempnam(sys_get_temp_dir(), 'portal-restore-');
        File::put($tmp, $bytes);
        try {
            return $this->verifyZip($tmp,$target);
        } finally {
            File::delete($tmp);
        }
    }
}
