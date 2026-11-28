<?php

namespace App\Console\Commands;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\IntakeCohort;
use App\Models\Program;
use App\Models\User;
use App\Services\FictionalPresentation;
use App\Services\IntakeRotation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SeedIntakeExamples extends Command
{
    protected $signature = 'portal:seed-intake-examples';

    protected $description = 'Add fictional provisional and registered records to the local testing programme';

    public function handle(IntakeRotation $rotation): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Fictional records are only available in local and testing environments.');

            return self::FAILURE;
        }

        $programme = Program::where('code', 'DEMO-CT')->where('data_origin', 'local_test')->first();
        $officer = User::where('email', 'demo.officer@example.test')->where('data_origin', 'demo_account')->first();
        $admin = User::where('email', 'demo.admin@example.test')->where('data_origin', 'demo_account')->first();
        if (! $programme || ! $officer?->isOfficer() || ! $admin?->isAdmin()) {
            $this->error('Set up the existing local testing catalogue and demo accounts before adding these records.');

            return self::FAILURE;
        }

        $examples = [
            ['Nadia Iskandar', 'Credit Transfer', false],
            ['Ethan Goh', 'Credit Transfer', false],
            ['Sofia Nordin', 'Credit Transfer', false],
            ['Lucas Teh', 'Credit Transfer', false],
            ['Priya Nair', 'Credit Transfer', false],
            ['Arif Mazlan', 'Credit Transfer', false],
            ['Isabel Chong', 'Normal', false],
            ['Jia Min Low', 'International', false],
            ['Mei Ling Ho', 'Normal', true],
            ['Omar Farid', 'International', true],
            ['Hana Saiful', 'Exchange', true],
            ['Victor Lau', 'Normal', true],
        ];

        $added = DB::transaction(function () use ($examples, $programme, $officer, $admin, $rotation) {
            if (DB::connection()->getDriverName() === 'pgsql') {
                DB::select('select pg_advisory_xact_lock(117694621)');
            }
            $cohorts = ['JAN' => 'January', 'MAY' => 'May', 'SEP' => 'September'];
            foreach ($cohorts as $code => $month) {
                $cohort = IntakeCohort::withoutGlobalScopes()->firstOrNew(['code' => "DEMO-{$code}27"]);
                if ($cohort->exists && ($cohort->data_origin !== 'local_test' || $cohort->trashed())) {
                    throw new \RuntimeException('A reserved intake code is in use or archived. No examples were added.');
                }
                if (! $cohort->exists) {
                    $cohort->forceFill(['name' => $month.' 2027', 'intake_month' => $month, 'year' => 2027,
                        'is_active' => true, 'data_origin' => 'local_test'])->save();
                }
            }

            $added = 0;
            foreach ($examples as $index => [$name, $category, $registered]) {
                $number = 101 + $index;
                $reference = FictionalPresentation::EXTRA_CASE_PREFIX.$number;
                $email = Str::slug($name, '.').'.'.$number.'@example.test';
                $studentId = $registered ? 'T2027'.$number : null;
                if (Application::withTrashed()->where('reference', $reference)->orWhere('email', $email)->exists()
                    || User::withTrashed()->where('email', $email)->when($studentId, fn ($q) => $q->orWhere('student_id', $studentId))->exists()) {
                    continue;
                }

                $cohort = 'DEMO-'.array_keys($cohorts)[$index % 3].'27';
                $group = $rotation->group($cohort) ?? ($index % 3 === 1 ? 'B' : 'A');
                $student = $registered ? User::forceCreate([
                    'name' => $name, 'email' => $email, 'student_id' => $studentId,
                    'password' => Hash::make(Str::random(64)), 'role_id' => 4, 'student_type' => $category,
                    'program_code' => $programme->code, 'intake_semester' => $cohort, 'intake_type' => 'Intake '.$group,
                    'payment_status' => 'paid', 'current_semester' => 1, 'data_origin' => 'local_test',
                    'study_plan_id' => $rotation->template($programme->code, $cohort, $group)?->id,
                ]) : null;

                $case = Application::create([
                    'reference' => $reference, 'name' => $name, 'email' => $email, 'student_id' => $studentId,
                    'program_code' => $programme->code, 'intake' => $cohort, 'intake_type' => 'Intake '.$group,
                    'student_type' => $category, 'status' => $registered ? 'enrolled' : 'submitted',
                    'user_id' => $student?->id, 'created_by' => $officer->id,
                    'registered_at' => $registered ? now() : null,
                    'payment_reference' => $registered ? 'PAY-T2027-'.$number : null,
                    'payment_verified_at' => $registered ? now() : null,
                    'payment_verified_by' => $registered ? $officer->id : null,
                    'source_institution' => $category === 'Credit Transfer' ? 'Westbridge College' : null,
                    'source_qualification' => $category === 'Credit Transfer' ? 'Diploma in Computing' : null,
                ]);

                AuditLog::log($admin->id, 'Fictional intake example seeded', 'Application #'.$case->id);
                if ($index === array_key_last($examples)) {
                    $student->delete();
                    AuditLog::log($admin->id, 'Fictional student record archived', 'Student #'.$student->id.', Application #'.$case->id);
                }
                $added++;
            }

            return $added;
        });

        $this->info("Added {$added} fictional cases. Existing cases and edits were preserved.");

        return self::SUCCESS;
    }
}
