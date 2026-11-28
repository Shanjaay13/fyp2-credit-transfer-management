<?php

namespace App\Console\Commands;

use App\Models\Application;
use App\Models\CreditPolicy;
use App\Models\CurriculumImport;
use App\Models\User;
use App\Services\Academic\Eligibility;
use App\Services\PersonalStudyPlanner;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SeedGovernanceDemo extends Command
{
    protected $signature = 'portal:seed-governance-demo';

    protected $description = 'Prepare labelled fictional course policy and a draft decision walkthrough, locally only';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Governance demo is disabled outside local/testing.');

            return self::FAILURE;
        }
        $a = Application::where('reference', 'DEMO-PLANNING-001')->first();
        $dean = User::where('email', 'demo.dean@example.test')->where('data_origin', 'demo_account')->first();
        if (! $a || ! $dean || $a->program_code !== 'DEMO-CT' || ! $a->handoffIsCurrent()) {
            $this->error('Prepare portal:demo-accounts, portal:seed-testing and portal:seed-planning-demo first.');

            return self::FAILURE;
        }
        DB::transaction(function () use ($a, $dean) {
            $policy = CreditPolicy::firstOrCreate(['program_code' => 'DEMO-CT', 'cohort' => null, 'version' => 1], ['authority_reference' => 'FICTIONAL LOCAL DEMONSTRATION; NOT UNIVERSITY POLICY', 'approved_by' => $dean->id, 'rules' => ['award_authorities' => ['admin', 'dean'], 'maximum_percent' => 50, 'residency_credits' => 9, 'passing_grades' => ['A', 'A-', 'B+', 'B', 'C'], 'conversion_factor' => 1, 'transfer_types' => ['vertical', 'horizontal'], 'excluded_modules' => []]]);
            // Never replace a policy edited by the tester. They must reconfirm it through normal review.
            $as = $a->reviewedAssessment();
            abort_unless($as && str_starts_with($as->form_reference ?? '', 'DEMO-') && $as->exemptions_approved_at, 422);
            $checks = ['recognition' => 1, 'equivalence' => 1, 'grade_scale' => 1, 'source_status' => 1, 'transfer_type' => 'vertical'];
            $snapshot = app(Eligibility::class)->check($as, $checks);
            $as->update(['credit_policy_id' => $snapshot['id'], 'policy_snapshot' => $snapshot, 'eligibility_checks' => $checks]);
            $engine = app(PersonalStudyPlanner::class);
            $inputs = $engine->snapshot($a, $as, CurriculumImport::findOrFail($as->plan->curriculum_import_id));
            $hash = $engine->hash($inputs);
            if (! $a->personalPlans()->where('input_hash', $hash)->exists()) {
                $a->personalPlans()->where('status', 'draft')->update(['status' => 'superseded']);
                $a->personalPlans()->create(['exemption_assessment_id' => $as->id, 'curriculum_import_id' => $as->plan->curriculum_import_id, 'version' => ($a->personalPlans()->max('version') ?? 0) + 1, 'input_hash' => $hash, 'inputs' => $inputs, 'proposal' => $engine->propose($inputs, '2027-01', 9), 'created_by' => $a->assigned_pic_id]);
            }
        });
        $this->info('Fictional DEMO-CT policy and draft walkthrough are ready. No formal credit award, real result or email was created.');

        return self::SUCCESS;
    }
}
