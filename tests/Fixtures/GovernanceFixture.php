<?php

namespace Tests\Fixtures;

use App\Models\Application;
use App\Models\CreditPolicy;
use App\Models\User;
use App\Services\Academic\Eligibility;

/** Fictional policy values for isolated tests, never university policy defaults. */
trait GovernanceFixture
{
    protected function approveFixtureEligibility(Application $a): void
    {
        CreditPolicy::firstOrCreate(['program_code' => $a->program_code, 'cohort' => null, 'version' => 1], ['authority_reference' => 'SYNTHETIC TEST POLICY ONLY', 'approved_by' => User::where('role_id', 1)->firstOrFail()->id, 'rules' => ['award_authorities' => ['admin', 'dean'], 'maximum_percent' => 100, 'residency_credits' => 0, 'passing_grades' => ['A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'P'], 'conversion_factor' => 1, 'transfer_types' => ['vertical', 'horizontal'], 'excluded_modules' => []]]);
        $as = $a->reviewedAssessment();
        $checks = ['recognition' => 1, 'equivalence' => 1, 'grade_scale' => 1, 'source_status' => 1, 'transfer_type' => 'vertical'];
        $snapshot = app(Eligibility::class)->check($as, $checks);
        $as->update(['credit_policy_id' => $snapshot['id'], 'policy_snapshot' => $snapshot, 'eligibility_checks' => $checks, 'exemptions_approved_at' => now(), 'exemptions_approved_by' => $a->assigned_pic_id]);
    }
}
