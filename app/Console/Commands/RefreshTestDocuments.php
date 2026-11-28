<?php

namespace App\Console\Commands;

use App\Models\Application;
use App\Models\AuditLog;
use App\Services\SampleApplicationDocuments;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RefreshTestDocuments extends Command
{
    protected $signature = 'portal:refresh-test-documents';

    protected $description = 'Replace the original one-line local test documents with complete fictional forms, preserving old copies';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Sample document refresh is disabled outside local/testing.');

            return self::FAILURE;
        }
        $bundle = app(SampleApplicationDocuments::class);
        $updated = 0;
        foreach (Application::whereIn('reference', SampleApplicationDocuments::REFERENCES)->where('program_code', 'DEMO-CT')->get() as $application) {
            $identity = $bundle->identity($application->reference);
            if ($application->name !== $identity['name'] || $application->email !== $identity['email']) {
                $this->warn('Preserved edited case '.$application->reference.'.');

                continue;
            }
            DB::transaction(function () use ($application, $bundle, &$updated) {
                $a = Application::lockForUpdate()->findOrFail($application->id);
                $changed = false;
                foreach (SampleApplicationDocuments::KINDS as $kind) {
                    $bytes = $bundle->bytes($a->reference, $kind);
                    $old = $a->documents()->where('kind', $kind)->first();
                    if ($old && Storage::disk('local')->exists($old->path)) {
                        $previous = Storage::disk('local')->get($old->path);
                        if (hash_equals(hash('sha256', $previous), hash('sha256', $bytes))) {
                            continue;
                        }
                        if (strlen($previous) > 1200) {
                            $this->warn('Preserved a changed document in '.$a->reference.'.');

                            continue;
                        }
                    }
                    $path = 'local-testing/'.$a->reference.'/document-set-v2/'.$kind.'.pdf';
                    abort_unless(Storage::disk('local')->put($path, $bytes), 503);
                    if ($old) {
                        $old->delete();
                    }
                    $a->documents()->create(['kind' => $kind, 'path' => $path, 'original_name' => 'Example-'.str_replace('_', '-', $kind).'.pdf', 'uploaded_by' => $a->created_by]);
                    $changed = true;
                }
                if ($changed) {
                    $a->suspendHandoff();
                    $a->update(['application_checklist' => null, 'payment_reference' => null, 'payment_verified_by' => null, 'payment_verified_at' => null, 'reviewed_at' => null, 'reviewed_by' => null, 'review_remark' => null]);
                    AuditLog::log($a->created_by, 'Example application documents refreshed', 'Application #'.$a->id.'; older test copies retained, a new human review is required.');
                    $updated++;
                }
            });
        }
        $this->info('Updated '.$updated.' labelled test cases. No real case, PLO result, award or external email was changed.');

        return self::SUCCESS;
    }
}
