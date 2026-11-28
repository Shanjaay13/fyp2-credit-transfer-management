<?php

namespace App\Console\Commands;

use App\Models\Application;
use App\Models\CreditPolicy;
use App\Models\CurriculumImport;
use App\Models\Module;
use App\Models\PersonalStudyPlan;
use App\Models\StudyPlan;
use App\Models\User;
use App\Services\Academic\Eligibility;
use App\Services\PersonalStudyPlanner;
use App\Services\SampleApplicationDocuments;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SeedPlanningDemo extends Command
{
    protected $signature = 'portal:seed-planning-demo';

    protected $description = 'Add a labelled local curriculum-offering and personalised-plan example; no PLO or email writes';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Planning demo is disabled outside local/testing.');

            return self::FAILURE;
        }
        if (Application::withTrashed()->where('reference', 'DEMO-PLANNING-001')->exists()) {
            $this->info('Planning demo already exists. Existing edits preserved.');

            return self::SUCCESS;
        }
        $source = Application::where('reference', 'DEMO-CT-001')->first();
        $pd = User::where('email', 'demo.pd@example.test')->where('data_origin', 'demo_account')->first();
        $dean = User::where('email', 'demo.dean@example.test')->where('data_origin', 'demo_account')->first();
        if (! $source || ! $pd || ! $dean || ! $source->handoffIsCurrent()) {
            $this->error('Prepare the local demo accounts and portal:seed-testing dataset first. Its source case must still have a valid handoff.');

            return self::FAILURE;
        }
        DB::transaction(function () use ($source, $pd, $dean) {
            $modules = Module::where('data_origin', 'local_test')->where('module_code', 'like', 'DEMO%')->orderBy('module_code')->get();
            abort_unless($modules->count() === 9, 422, 'The original nine labelled demo modules are required.');
            $raw = [];
            foreach (['A', 'B'] as $key) {
                $rows = [];
                foreach ($modules as $i => $m) {
                    $dates = $key === 'A' ? [['2027-01', '2028-01'], ['2027-05', '2028-05'], ['2027-09', '2028-09']][intdiv($i, 3)] : [['2027-01', '2028-01'], ['2027-05', '2028-05'], ['2027-09', '2028-09']][$i % 3];
                    $rows[] = ['code' => $m->module_code, 'name' => $m->module_name, 'credits' => 3, 'semester' => intdiv($i, 3) + 1, 'offerings' => $dates, 'prerequisites' => $i === 8 ? [$modules[7]->module_code] : ($i === 1 ? [$modules[0]->module_code] : []), 'module_id' => $m->id];
                }$raw[] = ['program_code' => 'DEMO-CT', 'program_name' => 'DEMO - Computing (fictional offering dates)', 'key' => $key, 'year' => 2027, 'modules' => $rows];
            }
            $path = 'local-testing/planning-curriculum.txt';
            Storage::disk('local')->put($path, 'SYNTHETIC TEST CURRICULUM. Dates and approvals are fictional.');
            $ci = CurriculumImport::create(['original_name' => 'DEMO - Fictional offering calendar', 'path' => $path, 'source_hash' => hash('sha256', 'demo-planning-v1'), 'extracted' => ['tracks' => $raw, 'warnings' => ['Synthetic local dataset; not a university timetable.']], 'created_by' => $dean->id]);
            foreach ($raw as &$track) {
                $plan = StudyPlan::create(['program_code' => 'DEMO-CT', 'track' => 'Intake '.$track['key'].' · planning demo', 'year' => 2027, 'is_active' => true, 'curriculum_import_id' => $ci->id, 'curriculum_track_key' => $track['key']]);
                $plan->forceFill(['data_origin' => 'local_test'])->save();
                foreach ($track['modules'] as $m) {
                    $plan->linkModule($m['module_id'], ['semester_no' => $m['semester']]);
                }$track['study_plan_id'] = $plan->id;
            }unset($track);
            $ci->update(['status' => 'approved', 'confirmed' => ['tracks' => $raw, 'warnings' => ['Synthetic local dataset; not a university timetable.']], 'approved_by' => $dean->id, 'approved_at' => now(), 'review_note' => 'Synthetic confirmation for local walkthrough only.']);
            $a = $source->replicate();
            $a->reference = 'DEMO-PLANNING-001';
            $a->name = 'DEMO - Personalised Planning Student';
            $a->user_id = null;
            $a->student_id = null;
            $a->email = 'demo.planning@example.test';
            $a->payment_reference = 'DEMO-PLANNING-PAYMENT';
            $a->assigned_pic_id = $pd->id;
            $a->assigned_at = now();
            $a->handoff_fingerprint = null;
            $a->save();
            foreach ($source->documents as $doc) {
                $copy = $doc->replicate();
                $copy->application_id = $a->id;
                $copy->path = 'local-testing/'.$a->reference.'/'.$copy->kind.'.pdf';
                Storage::disk('local')->put($copy->path, app(SampleApplicationDocuments::class)->bytes($a->reference, $copy->kind));
                $copy->save();
            }$a->update(['handoff_fingerprint' => $a->handoffFingerprint()]);
            $assessment = $a->assessments()->create(['reviewer_id' => $pd->id, 'study_plan_id' => $raw[0]['study_plan_id'], 'intake_track' => 'A', 'status' => 'reviewed', 'version' => 1, 'form_reference' => 'DEMO-PLANNING-ASSESSMENT', 'study_from' => '2024-01', 'study_to' => '2025-12', 'prior_study_status' => 'completed', 'source_cgpa' => 'Synthetic 3.20 /4.00', 'handoff_fingerprint' => $a->handoff_fingerprint, 'reviewed_at' => now(), 'exemptions_approved_by' => $pd->id, 'exemptions_approved_at' => now(), 'approval_note' => 'SYNTHETIC test recommendation; no academic award.']);
            $assessment->rows()->create(['source_code' => 'DEMO-PRIOR101', 'source_title' => 'DEMO - Prior programming', 'source_credits' => 3, 'source_grade' => 'B+', 'source_scale' => 'DEMO /4.0', 'module_id' => $modules[0]->id, 'mapped_grade' => 'EX', 'exempted_credits' => 3, 'decision' => 'recommend', 'rationale' => 'Synthetic approved mapping to test exclusion from planning.']);
            $policy = CreditPolicy::firstOrCreate(['program_code' => 'DEMO-CT', 'cohort' => null, 'version' => 1], ['authority_reference' => 'FICTIONAL LOCAL DEMONSTRATION POLICY; NOT UNIVERSITY RULES', 'approved_by' => $dean->id, 'rules' => ['award_authorities' => ['admin', 'dean'], 'maximum_percent' => 50, 'residency_credits' => 9, 'passing_grades' => ['A', 'A-', 'B+', 'B', 'C'], 'conversion_factor' => 1, 'transfer_types' => ['vertical', 'horizontal'], 'excluded_modules' => []]]);
            $checks = ['recognition' => 1, 'equivalence' => 1, 'grade_scale' => 1, 'source_status' => 1, 'transfer_type' => 'vertical'];
            $snapshot = app(Eligibility::class)->check($assessment, $checks);
            $assessment->update(['credit_policy_id' => $policy->id, 'policy_snapshot' => $snapshot, 'eligibility_checks' => $checks]);
            $engine = app(PersonalStudyPlanner::class);
            $snapshot = $engine->snapshot($a, $assessment, $ci);
            $proposal = $engine->propose($snapshot, '2027-01', 9);
            PersonalStudyPlan::create(['application_id' => $a->id, 'exemption_assessment_id' => $assessment->id, 'curriculum_import_id' => $ci->id, 'version' => 1, 'input_hash' => $engine->hash($snapshot), 'inputs' => $snapshot, 'proposal' => $proposal, 'created_by' => $pd->id]);
        });
        $this->info('Created a labelled fictional curriculum, case and draft personalised proposal. No real applicant, PLO result or external email was used.');

        return self::SUCCESS;
    }
}
