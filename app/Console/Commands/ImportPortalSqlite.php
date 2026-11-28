<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PDO;
use PDOException;
use RuntimeException;

class ImportPortalSqlite extends Command
{
    protected $signature = 'portal:import-sqlite {snapshot : SQLite backup file}';

    protected $description = 'Copy and verify every portal table in a newly migrated PostgreSQL database';

    public function handle(): int
    {
        $target = DB::connection();
        $snapshot = realpath($this->argument('snapshot'));
        if ($target->getDriverName() !== 'pgsql' || $snapshot === false || ! is_file($snapshot)) {
            $this->error('Select a newly migrated PostgreSQL database and provide an existing SQLite backup file.');

            return self::FAILURE;
        }

        try {
            $source = new PDO('sqlite:'.$snapshot, options: [
                PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $source->beginTransaction();
            $files = $this->verifyDocuments($source);
            $report = $target->transaction(fn () => $this->transfer($source, $target));
            $source->rollBack();
        } catch (QueryException $e) {
            $this->error('PostgreSQL rejected the transfer (SQLSTATE '.$e->getCode().'). Target changes were rolled back.');
            $this->error('Check the table shown above against the migrations and source constraints.');

            return self::FAILURE;
        } catch (RuntimeException $e) {
            // PDO connection errors can include server details. Only show validation messages we own.
            $this->error($e instanceof PDOException ? 'Database connection or SQLite read failed.' : $e->getMessage());

            return self::FAILURE;
        }

        $this->info('Verified '.$files.' distinct uploaded file paths.');
        $this->table(['Table', 'Rows verified'], $report);
        $this->info('Verified '.array_sum(array_column($report, 1)).' rows across '.count($report).' tables. PostgreSQL committed the verified copy.');

        return self::SUCCESS;
    }

    private function verifyDocuments(PDO $source): int
    {
        $references = [
            ['application_documents', 'path', 'local'],
            ['academic_requests', 'evidence_path', 'local'],
            ['credit_import_drafts', 'path', 'local'],
            ['curriculum_imports', 'path', 'local'],
            ['users', 'registration_file', 'public'],
            ['users', 'credit_transfer_file', 'public'],
        ];

        $checked = [];
        foreach ($references as [$table, $column, $disk]) {
            $missing = 0;
            $paths = $source->query("SELECT DISTINCT {$column} FROM {$table} WHERE {$column} IS NOT NULL");
            foreach ($paths as $row) {
                $path = $row[$column];
                if ($path === '') {
                    continue;
                }
                if (! Storage::disk($disk)->fileExists($path)) {
                    $missing++;

                    continue;
                }
                $checked[$disk.':'.$path] = true;
            }
            if ($missing > 0) {
                throw new RuntimeException("{$missing} files referenced in {$table}.{$column} are missing. Restore the uploads before importing.");
            }
        }

        return count($checked);
    }

    private function transfer(PDO $source, Connection $target): array
    {
        if ($source->query('PRAGMA integrity_check')->fetchColumn() !== 'ok' ||
            $source->query('PRAGMA foreign_key_check')->fetch() !== false) {
            throw new RuntimeException('SQLite integrity or foreign-key validation failed.');
        }

        $schema = $target->getSchemaBuilder();
        $tables = $source->query("SELECT name FROM sqlite_schema WHERE type = 'table' AND name NOT GLOB 'sqlite_*' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
        $targetTables = array_column($schema->getTables($schema->getCurrentSchemaName()), 'name');
        sort($targetTables);
        if ($tables !== $targetTables || ! in_array('migrations', $tables, true)) {
            throw new RuntimeException('The source and target table sets differ. Apply the same portal migrations to both before importing.');
        }

        $wrap = $target->getQueryGrammar()->wrap(...);
        $target->statement('SET LOCAL lock_timeout = \'5s\'');
        $target->statement('LOCK TABLE '.implode(', ', array_map($wrap, $tables)).' IN ACCESS EXCLUSIVE MODE');

        $sourceMigrations = $source->query('SELECT migration FROM migrations ORDER BY migration')->fetchAll(PDO::FETCH_COLUMN);
        if ($sourceMigrations !== $target->table('migrations')->orderBy('migration')->pluck('migration')->all()) {
            throw new RuntimeException('The source and target migration histories differ.');
        }
        foreach ($tables as $table) {
            if ($table === 'migrations') {
                continue;
            }
            $existing = $target->table($table);
            if ($table === 'roles') {
                // A historical migration inserts the Administration Officer role.
                $existing->where(fn ($row) => $row->where('id', '!=', 5)->orWhere('name', '!=', 'Administration Officer'));
            }
            if ($existing->exists()) {
                throw new RuntimeException("PostgreSQL table {$table} already contains records. Use a newly migrated database.");
            }
        }

        // Existing IDs can reference each other in either direction. Validate all references
        // after loading the rows, then restore each constraint's original timing.
        $foreignKeys = $target->select(<<<'SQL'
            SELECT cls.relname AS table_name, con.conname AS constraint_name,
                   con.condeferrable AS deferrable, con.convalidated AS validated
            FROM pg_constraint con
            JOIN pg_class cls ON cls.oid = con.conrelid
            JOIN pg_namespace ns ON ns.oid = cls.relnamespace
            WHERE con.contype = 'f' AND ns.nspname = current_schema()
            SQL);
        $changed = [];
        foreach ($foreignKeys as $key) {
            if (! $key->validated) {
                throw new RuntimeException('The target contains an unvalidated foreign key.');
            }
            if (! $key->deferrable) {
                $sql = 'ALTER TABLE '.$wrap($key->table_name).' ALTER CONSTRAINT '.$wrap($key->constraint_name);
                $target->statement($sql.' DEFERRABLE INITIALLY IMMEDIATE');
                $changed[] = $sql;
            }
        }
        $target->statement('SET CONSTRAINTS ALL DEFERRED');
        $target->table('migrations')->delete();
        $target->table('roles')->where('id', 5)->delete();

        $report = [];
        foreach ($tables as $table) {
            $this->line("Checking and copying {$table}");
            $columns = array_column($schema->getColumns($table), 'type_name', 'name');
            $sourceColumns = $source->query('SELECT name FROM pragma_table_info('.$source->quote($table).')')->fetchAll(PDO::FETCH_COLUMN);
            sort($sourceColumns);
            ksort($columns);
            if ($sourceColumns !== array_keys($columns)) {
                throw new RuntimeException("Column mismatch in {$table}.");
            }
            $report[] = [$table, $this->copyTable($source, $target, $table, $wrap($table), $columns)];
        }

        $target->statement('SET CONSTRAINTS ALL IMMEDIATE');
        foreach ($changed as $sql) {
            $target->statement($sql.' NOT DEFERRABLE');
        }

        return $report;
    }

    private function copyTable(PDO $source, Connection $target, string $table, string $quoted, array $columns): int
    {
        $expected = [];
        $batch = [];
        $rows = $source->query('SELECT * FROM '.$quoted);
        foreach ($rows as $row) {
            // Preserve booleans explicitly. SQLite represents them as integers.
            foreach ($columns as $column => $type) {
                if ($type === 'bool' && $row[$column] !== null) {
                    if (! in_array($row[$column], [0, 1], true)) {
                        throw new RuntimeException("Invalid boolean value in {$table}.{$column}.");
                    }
                    $row[$column] = $row[$column] ? 'true' : 'false';
                }
            }
            $digest = $this->digest($row, $columns);
            $expected[$digest] = ($expected[$digest] ?? 0) + 1;
            $batch[] = $row;
            if (count($batch) === 250) {
                $target->table($table)->insert($batch);
                $batch = [];
            }
        }
        if ($batch !== []) {
            $target->table($table)->insert($batch);
        }

        $count = 0;
        foreach ($target->table($table)->cursor() as $row) {
            $digest = $this->digest((array) $row, $columns);
            if (! isset($expected[$digest])) {
                throw new RuntimeException("Data verification failed in {$table}. No records were committed.");
            }
            if (--$expected[$digest] === 0) {
                unset($expected[$digest]);
            }
            $count++;
        }
        if ($expected !== []) {
            throw new RuntimeException("Rows are missing from {$table}. No records were committed.");
        }

        $this->resetSequences($source, $target, $table, $columns);

        return $count;
    }

    private function digest(array $row, array $columns): string
    {
        $values = [];
        foreach ($columns as $column => $type) {
            $value = $row[$column];
            $values[] = $value === null ? null : match ($type) {
                'bool' => in_array($value, [true, 't', 'true', 1, '1'], true),
                'float4', 'float8' => (float) $value,
                // Older SQLite date casts can write an explicit midnight.
                'date' => preg_replace('/ 00:00:00$/D', '', (string) $value),
                'numeric' => str_contains((string) $value, '.') ? rtrim(rtrim((string) $value, '0'), '.') : (string) $value,
                default => (string) $value,
            };
        }

        return hash('sha256', serialize($values));
    }

    private function resetSequences(PDO $source, Connection $target, string $table, array $columns): void
    {
        foreach (array_intersect_key($columns, ['id' => true]) as $column => $type) {
            if (! in_array($type, ['int2', 'int4', 'int8'], true)) {
                continue;
            }
            $sequence = $target->scalar('SELECT pg_get_serial_sequence(?, ?)', [$table, $column]);
            if ($sequence === null) {
                continue;
            }
            $oldHighWater = $source->query('SELECT seq FROM sqlite_sequence WHERE name = '.$source->quote($table))->fetchColumn();
            $minimum = $target->scalar('SELECT seqstart FROM pg_sequence WHERE seqrelid = CAST(? AS regclass)', [$sequence]);
            $next = max((int) $minimum, max((int) $oldHighWater, (int) $target->table($table)->max($column)) + 1);
            // PostgreSQL generates the qualified identifier. RESTART participates in rollback.
            $target->statement('ALTER SEQUENCE '.$sequence.' RESTART WITH '.$next);
        }
    }
}
