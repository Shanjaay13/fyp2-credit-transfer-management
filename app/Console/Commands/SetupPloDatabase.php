<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SetupPloDatabase extends Command
{
    protected $signature = 'setup:plo-database';
    protected $description = 'Explain the real PLO connection requirement (mock generator removed)';

    public function handle(): int
    {
        $this->error('Mock PLO generation has been removed. No database was changed. Configure PLO_API_URL and PLO_API_TOKEN for the real PLO export service.');
        return self::FAILURE;
    }
}
