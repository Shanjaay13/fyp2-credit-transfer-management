<?php

namespace App\Services;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\PersonalStudyPlan;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\Academic\Eligibility;

class StudyPlanPublication
{
    /** Caller holds the case lock and commits publication and notification together. */
    public function release(Application $case, PersonalStudyPlan $plan, int $actorId): void
    {
        if ($plan->published_at) {
            return;
        }
        abort_unless($plan->application_id === $case->id && $plan->status === 'approved'
            && $case->registered_at && $case->student()->exists(), 422, 'Review the plan and activate the student before publication.');
        if ($plan->publish_on_activation) {
            $approver = User::find($actorId);
            abort_unless($approver?->can_publish_academic_data && $approver->isDeanPD()
                && AcademicScope::includes($approver, $case->program_code)
                && ($approver->isDean() || $case->assigned_pic_id === $approver->id), 422,
                'Ask an authorised academic reviewer to approve the study plan again before activation.');
        }
        abort_if($case->publishedPersonalPlan()?->version > $plan->version, 422, 'A newer version has already been published.');
        if ($plan->assessment?->automatically_prepared) {
            $assessment = $plan->assessment;
            $policy = app(Eligibility::class)->check($assessment, $assessment->eligibility_checks ?? []);
            abort_unless($assessment->policy_snapshot == $policy, 422, 'The transfer policy changed. Review the assessment again before publication.');
        }

        $case->personalPlans()->whereNotNull('published_at')->where('status', 'approved')->update(['status' => 'superseded']);
        $plan->update(['published_at' => now(), 'publish_on_activation' => false]);
        SystemNotification::create([
            'user_id' => $case->user_id, 'actor_id' => $actorId, 'type' => 'study_plan',
            'title' => 'Your personalised study plan is ready',
            'message' => 'Open your study plan to see your scheduled modules and teaching semesters.',
            'action_url' => route('student-personal-plan'),
        ]);
        AuditLog::log($actorId, 'Individual study plan published', 'Application #'.$case->id.', plan version '.$plan->version);
    }
}
