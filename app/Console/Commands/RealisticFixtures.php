<?php

namespace App\Console\Commands;

use App\Models\Application;
use App\Models\User;
use App\Services\FictionalPresentation;
use App\Services\SampleApplicationDocuments;
use Illuminate\Console\Command;

class RealisticFixtures extends Command
{
    protected $signature = 'portal:realistic-fixtures';

    protected $description = 'Give reserved fictional cases realistic display names without changing source identifiers or results';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            return self::FAILURE;
        }
        foreach (User::where('data_origin', 'demo_account')->get() as $u) {
            $key = explode('@', str_replace('demo.', '', $u->email))[0];
            if (isset(FictionalPresentation::PEOPLE[$key]) && str_starts_with($u->name, 'Demo')) {
                $u->update(['name' => FictionalPresentation::PEOPLE[$key]]);
            }
        }
        foreach (Application::whereIn('reference', SampleApplicationDocuments::REFERENCES)->get() as $a) {
            if (str_starts_with($a->name, 'DEMO - ')) {
                $a->update(['name' => FictionalPresentation::clean($a->name)]);
            }
        }
        $this->info('Fictional identities updated; reserved identifiers, logins, academic results and history retained.');

        return self::SUCCESS;
    }
}
