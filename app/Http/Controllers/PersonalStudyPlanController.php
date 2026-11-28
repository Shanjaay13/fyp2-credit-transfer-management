<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\CurriculumImport;
use App\Models\PersonalStudyPlan;
use App\Models\SystemNotification;
use App\Services\Academic\Eligibility;
use App\Services\AcademicExport;
use App\Services\PersonalStudyPlanner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PersonalStudyPlanController extends Controller
{
    private function access(Application $a, bool $write = false): void
    {
        $u = auth()->user();
        $academic = $u->isDeanPD() && $a->assigned_pic_id === $u->id && $a->handoffIsCurrent();
        abort_unless($write ? $academic : ($academic || $u->canManageApplications() || ($u->isStudent() && $a->user_id === $u->id)), 404);
    }

    public function index(Application $application)
    {
        $this->access($application);
        $student = auth()->user()->isStudent();
        $readOnly = $student || (! auth()->user()->isAdmin() && ! auth()->user()->isDeanPD());
        $plans = $readOnly ? collect(array_filter([$application->currentPersonalPlan() ?? ($student ? $application->lastApprovedPersonalPlan() : null)])) : $application->personalPlans()->latest('version')->get();
        $assessment = $student ? null : $application->reviewedAssessment();

        return view('workflows.personal-plans', compact('application', 'plans', 'assessment', 'student'));
    }

    public function student()
    {
        abort_unless(auth()->user()->isStudent(), 403);
        $a = Application::where('user_id', auth()->id())->latest('id')->first();

        return $a ? redirect()->route('personal-plans.index', $a) : view('workflows.personal-plan-empty');
    }

    public function export(Application $application, PersonalStudyPlan $plan)
    {
        $this->access($application);
        abort_unless($plan->application_id === $application->id, 404);
        if (auth()->user()->isStudent() || (! auth()->user()->isAdmin() && ! auth()->user()->isDeanPD())) {
            abort_unless(($application->currentPersonalPlan() ?? (auth()->user()->isStudent() ? $application->lastApprovedPersonalPlan() : null))?->id === $plan->id, 404);
        }
        $currency = $plan->status !== 'approved' ? 'Staff proposal only' : ($application->currentPersonalPlan()?->id === $plan->id ? 'Current approved schedule' : 'Historical approval - refresh required before current use');
        $rows = $plan->proposal['allocations'];

        return AcademicExport::respond(function () use ($rows, $plan, $currency) {
            $h = fopen('php://output', 'w');
            $write = function (array $cells) use ($h) {
                $cells = array_map(fn ($v) => preg_match('/^[\s]*[=+@\-]/u', (string) $v) ? "'".$v : $v, $cells);
                fputcsv($h, $cells, ',', '"', '');
            };
            $write(['Semester', 'Module code', 'Module name', 'Credits', 'Offering intake', 'Explanation']);
            $write(['Proposal #'.$plan->id, 'Version '.$plan->version, 'Status: '.$plan->status, 'Credit limit: '.$plan->proposal['max_credits'], 'Base intake: '.$plan->proposal['track'], 'Confirmed calendar only; academic review required.']);
            $write(['Currency', $currency, 'Checked '.now()->toIso8601String(), '', '', '']);
            foreach ($rows as $row) {
                $write([$row['term'], $row['code'], $row['name'], $row['credits'], $row['offering_track'], $row['reason']]);
            }
            foreach ($plan->proposal['exempted'] as $code) {
                $write(['Approved exemption', $code, 'Excluded from remaining schedule', '', '', 'Approved assessment #'.$plan->exemption_assessment_id]);
            }
            foreach ($plan->proposal['completed'] as $code) {
                $write(['Verified completed', $code, 'Excluded from remaining schedule', '', '', 'Verified academic result']);
            }
            foreach ($plan->proposal['unallocated'] as $row) {
                $write(['UNALLOCATED', $row['code'], $row['name'], '', '', $row['reason']]);
            }
            fclose($h);
        }, 'personal-study-plan-'.$plan->id.'.csv', ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="personal-study-plan-'.$plan->id.'.csv"', 'Cache-Control' => 'private, no-store']);
    }

    public function approveExemptions(Request $r, Application $application)
    {
        $this->access($application, true);
        $d = $r->validate(['confirmed' => 'required|accepted', 'review_note' => 'required|string|max:4000']);
        DB::transaction(function () use ($application, $r, $d) {
            $a = Application::lockForUpdate()->findOrFail($application->id);
            $this->access($a, true);
            $assessment = $a->reviewedAssessment();
            abort_unless($assessment && $assessment->status === 'reviewed', 422, 'Complete the current exemption review first.');
            abort_if($assessment->rows()->where('decision', 'clarify')->exists(), 422, 'Resolve clarification rows before approving the exemption set.');
            $checks = $r->validate(['recognition' => 'required|accepted', 'equivalence' => 'required|accepted', 'grade_scale' => 'required|accepted', 'source_status' => 'required|accepted', 'transfer_type' => 'required|in:vertical,horizontal']);
            $policy = app(Eligibility::class)->check($assessment, $checks);
            $assessment->update(['credit_policy_id' => $policy['id'], 'policy_snapshot' => $policy, 'eligibility_checks' => $checks]);
            $assessment->update(['exemptions_approved_at' => now(), 'exemptions_approved_by' => $r->user()->id, 'approval_note' => $d['review_note']]);
            $a->personalPlans()->whereIn('status', ['draft', 'approved'])->update(['status' => 'superseded']);
            AuditLog::log($r->user()->id, 'Exemptions approved for study planning', 'Assessment #'.$assessment->id.'. No PLO results changed.');
        });

        return back()->with('success', 'Exemption set approved for planning. Generate a proposal for academic review.');
    }

    public function generate(Request $r, Application $application, PersonalStudyPlanner $planner)
    {
        $this->access($application, true);
        $d = $r->validate(['start_term' => 'required|date_format:Y-m', 'max_credits' => 'required|integer|min:1|max:60']);
        DB::transaction(function () use ($application, $planner, $d, $r) {
            $a = Application::lockForUpdate()->findOrFail($application->id);
            $this->access($a, true);
            $assessment = $a->reviewedAssessment();
            abort_unless($assessment, 422);
            $curriculum = CurriculumImport::findOrFail($assessment->plan?->curriculum_import_id);
            $snapshot = $planner->snapshot($a, $assessment, $curriculum);
            $proposal = $planner->propose($snapshot, $d['start_term'], (int) $d['max_credits']);
            $a->personalPlans()->where('status', 'draft')->update(['status' => 'superseded']);
            $plan = $a->personalPlans()->create(['exemption_assessment_id' => $assessment->id, 'curriculum_import_id' => $curriculum->id, 'version' => ($a->personalPlans()->max('version') ?? 0) + 1, 'input_hash' => $planner->hash($snapshot), 'inputs' => $snapshot, 'proposal' => $proposal, 'created_by' => $r->user()->id]);
            AuditLog::log($r->user()->id, 'Personal study plan proposed', 'Application #'.$a->id.', proposal #'.$plan->id);
        });

        return back()->with('success', 'Proposal generated for review. Unallocated modules must be resolved before approval.');
    }

    public function decide(Request $r, Application $application, PersonalStudyPlan $plan, PersonalStudyPlanner $planner)
    {
        $this->access($application, true);
        abort_unless($plan->application_id === $application->id, 404);
        $d = $r->validate(['decision' => 'required|in:approve,return', 'timetable_confirmed' => 'exclude_unless:decision,approve|required|accepted', 'capacity_confirmed' => 'exclude_unless:decision,approve|required|accepted', 'review_note' => 'required|string|max:4000', 'confirmed' => 'required|accepted']);
        DB::transaction(function () use ($r, $application, $plan, $planner, $d) {
            $a = Application::lockForUpdate()->findOrFail($application->id);
            $this->access($a, true);
            $p = PersonalStudyPlan::lockForUpdate()->findOrFail($plan->id);
            abort_unless($p->status === 'draft', 422);
            if ($d['decision'] === 'approve') {
                abort_if($a->user_id && ! $a->hasCurrentAward(), 422, 'Record the current formal award before replacing an enrolled student’s plan.');
                $snapshot = $planner->snapshot($a, $p->assessment, $p->curriculum);
                abort_unless(hash_equals($p->input_hash, $planner->hash($snapshot)), 422, 'Evidence, assessment, results or curriculum changed. Generate a fresh proposal.');
                $planner->validate($snapshot, $p->proposal);
                abort_if(count($p->proposal['unallocated']), 422, 'Resolve every unallocated module before approval.');
                $a->personalPlans()->where('status', 'approved')->update(['status' => 'superseded']);
            }
            $p->update(['status' => $d['decision'] === 'approve' ? 'approved' : 'returned', 'approved_by' => $r->user()->id, 'approved_at' => now(), 'review_note' => $d['review_note'].($d['decision'] === 'approve' ? ' [Reviewer confirmed timetable compatibility and class capacity.]' : '')]);
            AuditLog::log($r->user()->id, 'Personal study plan '.$p->status, 'Application #'.$a->id.', proposal #'.$p->id);
            if ($p->status === 'approved' && $a->user_id) {
                $a->student->update(['study_plan_id' => $p->proposal['base_plan_id'], 'intake_type' => 'Intake '.$p->proposal['track']]);
                SystemNotification::create(['user_id' => $a->user_id, 'title' => 'Your personal study plan is approved', 'message' => 'Open your reviewed semester schedule.', 'priority' => 'high', 'action_url' => route('personal-plans.index', $a)]);
            }
        });

        return back()->with('success', 'Study-plan review recorded. No original curriculum or PLO results were overwritten.');
    }
}
