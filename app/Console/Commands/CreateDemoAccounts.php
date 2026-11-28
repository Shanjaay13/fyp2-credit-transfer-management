<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CreateDemoAccounts extends Command
{
    protected $signature = 'portal:demo-accounts {--remove : Soft-delete only accounts created by this command}';
    protected $description = 'Create one clearly labeled local testing account per role, without academic records';

    public function handle(): int
    {
        if (!app()->environment(['local', 'testing'])) {
            $this->error('Demo accounts are available only in local or testing environments.');
            return self::FAILURE;
        }

        if ($this->option('remove')) {
            DB::transaction(function () {
                User::where('data_origin', 'demo_account')->each(function (User $user) {
                    $user->forceFill(['password' => Hash::make(Str::random(64)), 'remember_token' => null])->save();
                    DB::table('sessions')->where('user_id', $user->id)->delete();
                    $user->delete();
                });
            });
            $this->info('Local demo accounts disabled and soft-deleted. Other accounts were preserved.');
            return self::SUCCESS;
        }

        $accounts = [
            ['admin', 'System Administrator', 1],
            ['dean', 'Dean', 2],
            ['pd', 'Program Director', 2],
            ['lecturer', 'Lecturer', 3],
            ['student', 'Student', 4],
            ['officer', 'Administration Officer', 5],
            ['admissions', 'Credit Transfer & Admissions Administrator', 6],
        ];
        // Refuse collisions before changing any account or assigning privileges.
        foreach ($accounts as [$key]) {
            $existing = User::withoutGlobalScopes()->where('email', "demo.{$key}@example.test")->first();
            if ($existing && $existing->data_origin !== 'demo_account') {
                $this->error('A reserved demo email belongs to another account. No accounts changed.');
                return self::FAILURE;
            }
        }

        $password = 'DemoPortal!2026';
        DB::transaction(function () use ($accounts, $password) {
            (new DatabaseSeeder)->run();
            foreach ($accounts as [$key, $label, $role]) {
                $user = User::withoutGlobalScopes()->firstOrNew(['email' => "demo.{$key}@example.test"]);
                $user->forceFill([
                    'name' => "Demo — {$label}",
                    'role_id' => $role,
                    'staff_position' => $role === 2 ? ($key === 'dean' ? 'dean' : 'pd') : null,
                    'password' => Hash::make($password),
                    'remember_token' => null,
                    'data_origin' => 'demo_account',
                    'deleted_at' => null,
                    'student_id' => $role === 4 ? 'DEMO-STUDENT' : null,
                ])->save();
            }
        });
        $this->table(['Role', 'Login email'], array_map(fn ($a) => [$a[1], "demo.{$a[0]}@example.test"], $accounts));
        $this->info("Local testing password for all demo accounts: {$password}");
        $this->line('Dean and Program Director have separate test logins because their screens differ.');
        $this->line('No grades, programmes, study plans, payments or PLO results were created.');
        return self::SUCCESS;
    }
}
