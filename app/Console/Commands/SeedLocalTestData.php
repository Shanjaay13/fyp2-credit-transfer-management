<?php

namespace App\Console\Commands;

use App\Models\AcademicRecord;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\FollowUpTask;
use App\Models\IntakeCohort;
use App\Models\Module;
use App\Models\MqaClassification;
use App\Models\Program;
use App\Models\StudyPlan;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\SampleApplicationDocuments;
use App\Support\ApplicationChecklist;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SeedLocalTestData extends Command
{
    protected $signature = 'portal:seed-testing';

    protected $description = 'Add a small labelled synthetic workflow dataset locally, without writing to PLO or sending email';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Testing data is disabled outside local/testing environments.');

            return self::FAILURE;
        }
        if (Application::withTrashed()->where('reference', 'DEMO-CT-001')->exists()) {
            $this->info('Testing dataset already exists; existing cases and edits were preserved.');

            return self::SUCCESS;
        }
        $accounts = User::where('data_origin', 'demo_account')->get()->keyBy('email');
        foreach (['admin', 'officer', 'admissions', 'pd', 'dean', 'lecturer', 'student'] as $role) {
            if (! isset($accounts['demo.'.$role.'@example.test'])) {
                $this->error('Create the seven labelled demo accounts first with portal:demo-accounts.');

                return self::FAILURE;
            }
        }
        foreach ([[Program::class, 'code', 'DEMO-CT'], [IntakeCohort::class, 'code', 'DEMO-JAN27']] as [$class,$field,$code]) {
            if ($class::withoutGlobalScopes()->where($field, $code)->exists()) {
                $this->error('Reserved testing catalogue identifier exists. No records changed.');

                return self::FAILURE;
            }
        }
        $u = fn ($role) => $accounts['demo.'.$role.'@example.test'];
        DB::transaction(function () use ($u) {
            Program::create(['code' => 'DEMO-CT', 'name' => 'DEMO - Computing (testing only)', 'level' => 'Test programme', 'department' => 'Local testing', 'total_required_credits' => 27, 'is_active' => true])->forceFill(['data_origin' => 'local_test'])->save();
            IntakeCohort::create(['code' => 'DEMO-JAN27', 'name' => 'DEMO - January 2027', 'intake_month' => 'January', 'year' => 2027, 'is_active' => true])->forceFill(['data_origin' => 'local_test'])->save();
            $category = MqaClassification::firstOrCreate(['name' => 'DEMO - Testing modules'], ['min_credits' => 27]);
            $modules = collect();
            foreach (['Programming Fundamentals', 'Object Oriented Programming', 'Database Systems', 'Software Engineering', 'Data Structures', 'Web Development', 'Research Methods', 'Project I', 'Project II'] as $i => $title) {
                $m = Module::create(['module_code' => 'DEMO'.($i + 101), 'module_name' => 'DEMO - '.$title, 'credit_hours' => 3, 'classification_id' => $category->id, 'prerequisite_module_id' => $i === 1 ? $modules->first()->id : null]);
                $m->forceFill(['data_origin' => 'local_test'])->save();
                $modules->push($m);
            }
            $plans = [];
            foreach (['A', 'B'] as $track) {
                $p = StudyPlan::create(['program_code' => 'DEMO-CT', 'track' => 'Intake '.$track, 'year' => 2027, 'is_active' => true]);
                $p->forceFill(['data_origin' => 'local_test'])->save();
                foreach ($modules as $i => $m) {
                    $p->linkModule($m->id, ['semester_no' => intdiv($i, 3) + 1]);
                }$plans[$track] = $p;
            }
            $student = $u('student');
            $student->forceFill(['program_code' => 'DEMO-CT', 'study_plan_id' => $plans['A']->id, 'intake_semester' => 'DEMO-JAN27', 'intake_type' => 'Intake A', 'student_type' => 'Credit Transfer', 'current_semester' => 2, 'assigned_pic_id' => $u('lecturer')->id])->save();
            foreach ([['B+', 3.33], ['A-', 3.67], ['B', 3.0]] as $i => [$grade,$points]) {
                AcademicRecord::create(['student_id' => $student->id, 'module_id' => $modules[$i]->id, 'grade' => $grade, 'grade_points' => $points, 'completion_semester' => 'DEMO semester 1', 'is_latest_passing_attempt' => true, 'source_system' => 'local_test', 'source_reference' => 'DEMO-RESULT-'.($i + 1), 'source_payload_hash' => hash('sha256', 'synthetic-'.($i + 1))]);
            }
            foreach ([1 => 'pd', 2 => 'dean', 3 => null] as $number => $reviewer) {
                $a = Application::create(['reference' => 'DEMO-CT-00'.$number, 'name' => 'DEMO - Test Applicant '.$number, 'email' => 'applicant'.$number.'@example.test', 'student_id' => $number === 1 ? 'DEMO-STUDENT' : null, 'program_code' => 'DEMO-CT', 'intake' => 'DEMO-JAN27', 'intake_type' => 'pending', 'student_type' => 'Credit Transfer', 'status' => 'submitted', 'user_id' => $number === 1 ? $student->id : null, 'created_by' => $u('admissions')->id, 'source_institution' => 'DEMO - Previous College', 'source_qualification' => 'DEMO - Diploma in Computing', 'requirements' => 'SYNTHETIC TEST CASE. All documents, payment references and grades are fictional.']);
                foreach (SampleApplicationDocuments::KINDS as $kind) {
                    $path = 'local-testing/'.$a->reference.'/'.$kind.'.pdf';
                    Storage::disk('local')->put($path, app(SampleApplicationDocuments::class)->bytes($a->reference, $kind));
                    $verified = $number !== 3 || $kind !== 'payment';
                    $a->documents()->create(['kind' => $kind, 'path' => $path, 'original_name' => 'DEMO-'.$kind.'.pdf', 'uploaded_by' => $u('officer')->id, 'verified_by' => $verified ? $u('officer')->id : null, 'verified_at' => $verified ? now() : null]);
                }
                if ($reviewer) {
                    $list = [];
                    foreach (ApplicationChecklist::items() as $key => $item) {
                        $list[$key] = ['status' => 'verified', 'remark' => 'Synthetic check for local testing.', 'checked_by' => $u('officer')->id, 'checked_at' => now()->toISOString()];
                    }
                    $a->update(['application_checklist' => $list, 'payment_reference' => 'DEMO-PAYMENT-'.$number, 'payment_verified_by' => $u('officer')->id, 'payment_verified_at' => now(), 'assigned_pic_id' => $u($reviewer)->id, 'assigned_by' => $u('admissions')->id, 'assigned_at' => now(), 'status' => 'review']);
                    $a->update(['handoff_fingerprint' => $a->handoffFingerprint()]);
                    $assessment = $a->assessments()->create(['reviewer_id' => $u($reviewer)->id, 'study_plan_id' => $plans['A']->id, 'intake_track' => 'A', 'status' => 'draft', 'version' => 1, 'form_reference' => 'DEMO-ASSESS-'.$number, 'study_from' => '2024-01', 'study_to' => '2025-12', 'prior_study_status' => 'completed', 'source_cgpa' => 'DEMO 3.20 /4.00', 'handoff_fingerprint' => $a->handoff_fingerprint, 'remarks' => 'Synthetic draft for interface testing; no academic approval.']);
                    $assessment->rows()->create(['source_code' => 'DEMO-SRC101', 'source_title' => 'DEMO Programming Fundamentals', 'source_credits' => 3, 'source_grade' => 'B+', 'source_scale' => 'DEMO GPA /4.0', 'module_id' => $modules[0]->id, 'mapped_grade' => 'Proposed EX', 'exempted_credits' => 3, 'decision' => 'recommend', 'rationale' => 'Synthetic mapping to demonstrate the assessment form; no award recorded.']);
                    SystemNotification::create(['user_id' => $u($reviewer)->id, 'actor_id' => $u('admissions')->id, 'title' => 'DEMO - Assessment case for testing', 'message' => 'Synthetic case '.$a->reference.' is available in your assigned queue.', 'priority' => 'high', 'action_url' => route('exemptions.show', $a)]);
                }
            }
            FollowUpTask::create(['student_id' => $student->id, 'lecturer_id' => $u('lecturer')->id, 'title' => 'DEMO - Review study plan', 'details' => 'Synthetic shared follow-up for interface testing.', 'due_date' => today()->addDays(7), 'student_visible' => true]);
            FollowUpTask::create(['student_id' => $student->id, 'lecturer_id' => $u('lecturer')->id, 'title' => 'DEMO - Private advising note', 'details' => 'Synthetic lecturer-only note.', 'due_date' => today()->addDays(5), 'student_visible' => false]);
            AuditLog::log($u('admin')->id, 'Local synthetic test dataset seeded', 'DEMO catalogue, three cases, draft assessments and local_test results; no PLO write and no emails.');
        });
        $this->info('Created labelled testing catalogue, nine modules, two plans, three cases, two drafts, three local-only test results and two advising tasks. No PLO records or external email were used.');

        return self::SUCCESS;
    }
}
