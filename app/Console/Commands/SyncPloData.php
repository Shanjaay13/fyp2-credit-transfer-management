<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\PloSyncService;

class SyncPloData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sync:plo';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronize finalized academic achievements from the PLO database';

    /**
     * Execute the console command.
     */
    public function handle(PloSyncService $syncService)
    {
        $this->info('Starting PLO Database Synchronization...');
        
        $results = $syncService->sync();

        $this->info("Synced students: {$results['synced_students']}");
        $this->info("Imported academic records: {$results['imported_records']}");

        if (!empty($results['warnings'])) {
            $this->warn('Warnings occurred during sync:');
            foreach ($results['warnings'] as $warning) {
                $this->line("- $warning");
            }
        } else {
            $this->info('Synchronization completed with zero warnings.');
        }
        return $results['status'] === 'success' ? self::SUCCESS : self::FAILURE;
    }
}

