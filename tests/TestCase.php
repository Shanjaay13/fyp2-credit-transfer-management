<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Fixture IDs start from the schema's defaults. PostgreSQL sequence increments
        // otherwise survive the transaction rollback between tests.
        $db = DB::connection();
        if ($db->getDriverName() === 'pgsql' && $db->transactionLevel() > 0) {
            foreach ($db->select('SELECT quote_ident(schemaname) || chr(46) || quote_ident(sequencename) AS name FROM pg_sequences WHERE schemaname = current_schema()') as $sequence) {
                $db->statement('ALTER SEQUENCE '.$sequence->name.' RESTART');
            }
        }

        // Existing tests explicitly model imported records; no production seeder runs.
        \App\Models\AcademicRecord::creating(function ($record) {
            if (!array_key_exists('source_system', $record->getAttributes())) {
                $record->source_system = $record->grade === 'EX' ? 'credit_transfer' : 'plo_api';
            }
        });
    }
}
