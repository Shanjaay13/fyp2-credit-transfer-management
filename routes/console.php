<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\FollowUpTask;
use App\Models\Role;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\OperationalHealth;
use App\Services\PortalBackup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

// Automatically synchronize achievements from the PLO database hourly
Schedule::command('sync:plo')->hourly();

Artisan::command('portal:check-mail', function () {
    $mailer = config('mail.default');
    $transport = config("mail.mailers.{$mailer}.transport");
    $problems = [];
    if ($transport !== 'smtp') {
        $problems[] = 'Set MAIL_MAILER=smtp for university email.';
    }
    if (! config('mail.mailers.smtp.host')) {
        $problems[] = 'Fill MAIL_HOST with the university SMTP hostname.';
    }
    if (! filter_var(config('mail.from.address'), FILTER_VALIDATE_EMAIL)) {
        $problems[] = 'Fill MAIL_FROM_ADDRESS with an approved university sender.';
    }
    if (! config('mail.mailers.smtp.username')) {
        $this->warn('MAIL_USERNAME is empty. This is valid only for an IP-authorized university relay.');
    }
    if ($problems) {
        foreach ($problems as $problem) {
            $this->error($problem);
        }

        return 1;
    }
    $this->info('SMTP configuration fields are present. No email was sent and no server connection was tested.');
    $this->line('Complete an end-to-end reset request using an account you control to verify actual inbox delivery.');

    return 0;
})->purpose('Check university SMTP settings without displaying credentials or sending mail');

Artisan::command('portal:create-admin', function () {
    $name = $this->ask('Administrator full name');
    $email = $this->ask('Administrator university email');
    $password = $this->secret('Choose an administrator password (minimum 12 characters)');
    $confirmation = $this->secret('Confirm the password');
    $validator = Validator::make(
        ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
        ['name' => 'required|string|max:255', 'email' => 'required|email|unique:users,email', 'password' => 'required|string|min:12|confirmed']
    );
    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

return 1;
    }
    Role::firstOrCreate(['id' => 1], ['name' => 'System Administrator']);
    $user = User::create(['name' => $name, 'email' => strtolower(trim($email)), 'password' => Hash::make($password), 'role_id' => 1]);
    AuditLog::create(['user_id' => $user->id, 'action' => 'Provisioned Administrator', 'description' => 'Administrator provisioned interactively through the local console.']);
    $this->info('Administrator created. Sign in with the university email and password you entered.');

    return 0;
})->purpose('Provision a real administrator without demonstration accounts or default passwords');

Artisan::command('portal:protect-documents', function () {
    $path = public_path('storage');
    if (is_link($path)) {
        if (! unlink($path)) {
            $this->error('Could not remove the public storage symlink.');

            return 1;
        }
    } elseif (file_exists($path)) {
        $this->error('public/storage is a real directory. University IT must move its documents out of the web root and reconcile stored file paths. No files were removed.');

        return 1;
    }
    $this->info('No public storage link exists. Student documents are served by the authenticated document route. Verify that the web server has no separate public /storage alias.');

    return 0;
})->purpose('Remove only a public document symlink while preserving stored files');

Artisan::command('portal:backup', function (PortalBackup $service) {
    try {
        $r = $service->create();
        $this->info('Encrypted backup created and restoration verified: '.$r['file']);

        return 0;
    } catch (Throwable $e) {
        $this->error($e->getMessage());

        return 1;
    }
})->purpose('Create an encrypted SQLite and document backup and verify a temporary restoration');
Artisan::command('portal:restore {backup} {target}', function (PortalBackup $service) {
    try {
        $n = $service->restoreTo($this->argument('backup'), $this->argument('target'));
        $this->info('Restored and verified '.$n.' files into the new target directory. Live files were not changed.');

        return 0;
    } catch (Throwable $e) {
        $this->error($e->getMessage());

        return 1;
    }
})->purpose('Restore an encrypted backup into a new directory for controlled recovery');
Schedule::call(function () {
    DB::table('operational_checks')->insert(['kind' => 'scheduler', 'status' => 'ok', 'details' => '{}', 'created_at' => now(), 'updated_at' => now()]);
    DB::table('operational_checks')->where('kind', 'scheduler')->where('created_at', '<', now()->subDays(7))->delete();
})->everyFiveMinutes()->name('portal-heartbeat')->withoutOverlapping();
Schedule::command('portal:backup')->dailyAt('02:00')->withoutOverlapping()
    ->when(fn () => DB::connection()->getDriverName() === 'sqlite');

Artisan::command('portal:health {--json}', function (OperationalHealth $health) {
    $r = $health->check();
    $this->line(json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    return $r['status'] === 'ok' ? 0 : 1;
})->purpose('Report operational health for an external monitor; exits nonzero when attention is required');
Artisan::command('portal:remind', function () {
    $notify = function ($userId, $kind, $id, $due, $title, $message, $url) {
        if (! $userId) {
            return;
        }if (SystemNotification::where('user_id', $userId)->where('type', 'deadline_reminder')->where('metadata->kind', $kind)->where('metadata->record_id', $id)->where('metadata->due', $due)->exists()) {
            return;
        }SystemNotification::create(['user_id' => $userId, 'title' => $title, 'message' => $message, 'type' => 'deadline_reminder', 'priority' => 'high', 'metadata' => ['kind' => $kind, 'record_id' => $id, 'due' => $due], 'action_url' => $url]);
    };
    foreach (Application::where('status', '!=', 'enrolled')->whereNotNull('deadline')->whereDate('deadline', '<=', now()->addDays(2))->get() as $a) {
        $notify($a->assigned_pic_id ?? $a->created_by, 'application', $a->id, $a->deadline->toDateString(), 'Application deadline approaching', 'An application you manage has an approaching or overdue deadline.', route('applications.index'));
    }
    foreach (FollowUpTask::whereNull('completed_at')->whereDate('due_date', '<=', now()->addDays(2))->get() as $t) {
        $notify($t->lecturer_id, 'task', $t->id, $t->due_date->toDateString(), 'Follow-up deadline approaching', $t->title, route('tasks.index'));
        if ($t->student_visible) {
            $notify($t->student_id, 'task', $t->id, $t->due_date->toDateString(), 'Your follow-up deadline is approaching', $t->title, route('tasks.index'));
        }
    }
    $this->info('Private deadline reminders processed. Each record/deadline is notified once per recipient.');

    return 0;
})->purpose('Send deduplicated private alerts for upcoming application and follow-up deadlines');
Schedule::command('portal:remind')->dailyAt('08:00')->withoutOverlapping();
