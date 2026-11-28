<?php

namespace App\Services\Academic;

use App\Models\AcademicRecord;
use App\Models\Application;
use App\Models\AuditLog;
use App\Models\CreditAward;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class Awards
{
    public function approve(Application $a, int $actor, string $note): CreditAward
    {
        return DB::transaction(function () use ($a, $actor, $note) {
            $a = Application::lockForUpdate()->findOrFail($a->id);
            $assessment = $a->reviewedAssessment();
            abort_unless($a->handoffIsCurrent() && $assessment?->exemptions_approved_at, 422, 'Approve the current reviewed exemption set for planning first.');
            $snapshot = app(Eligibility::class)->check($assessment, $assessment->eligibility_checks ?? []);
            if ($assessment->credit_policy_id !== $snapshot['id']) {
                Eligibility::fail('The course policy changed. The assigned academic reviewer must reconfirm the exemption eligibility under the current policy.');
            }
            $decisionMaker = User::findOrFail($actor);
            $designation = $decisionMaker->isAdmin() ? 'admin' : ($decisionMaker->isDean() ? 'dean' : '');
            abort_unless($designation && in_array($designation, $snapshot['rules']['award_authorities'] ?? [], true), 403, 'The course policy does not authorise your role to record this award.');
            $items = $assessment->rows->where('decision', 'recommend')->map(fn ($r) => ['module_id' => $r->module_id, 'code' => $r->module->module_code, 'credits' => (float) $r->exempted_credits, 'full' => abs($r->exempted_credits - $r->module->credit_hours) < .001])->values()->all();
            if (collect($items)->contains(fn ($i) => ! $i['full'])) {
                Eligibility::fail('Partial credit recommendations need a revised full-module assessment before posting. No automatic partial award is made.');
            }
            $existing = CreditAward::where('exemption_assessment_id', $assessment->id)->first();
            if ($existing) {
                abort_unless($existing->status === 'approved', 422, 'A revoked decision cannot be reposted. Create a new assessment version.');

                return $existing;
            }
            abort_if(CreditAward::where('application_id', $a->id)->where('status', 'approved')->exists(), 422, 'Revoke the previous award through a controlled amendment before replacing it.');
            $award = CreditAward::create(['status' => 'approved', 'application_id' => $a->id, 'exemption_assessment_id' => $assessment->id, 'student_id' => $a->user_id, 'items' => $items, 'policy_snapshot' => $snapshot, 'input_hash' => hash('sha256', json_encode([$a->handoff_fingerprint, $assessment->id, $items, $snapshot])), 'approved_by' => $actor, 'decision_note' => $note]);
            if ($a->user_id) {
                $this->post($award, $a->user_id);
                SystemNotification::create(['user_id' => $a->user_id, 'priority' => 'high', 'title' => 'Credit award recorded', 'message' => 'Your authorised credit decision is available in Academic decisions.', 'action_url' => route('academic.index')]);
            }AuditLog::log($actor, 'Formal credit award approved', 'Application #'.$a->id.', award #'.$award->id);

            return $award;
        });
    }

    public function post(CreditAward $award, int $student): void
    {
        abort_unless($award->status === 'approved', 422);
        $award->update(['student_id' => $student]);
        User::findOrFail($student)->update(['credit_transfer_status' => 'approved', 'credit_transfer_reviewed_by' => $award->approved_by, 'credit_transfer_reviewed_at' => $award->created_at, 'credit_transfer_remarks' => 'Formal credit award #'.$award->id]);
        foreach ($award->items as $item) {
            AcademicRecord::firstOrCreate(['credit_award_id' => $award->id, 'student_id' => $student, 'module_id' => $item['module_id']], ['source_system' => 'credit_transfer', 'source_reference' => 'Formal credit award #'.$award->id, 'source_synced_at' => now(), 'grade' => 'EX', 'grade_points' => 0, 'completion_semester' => 'Credit Transfer', 'is_latest_passing_attempt' => true]);
        }
    }

    public function revoke(CreditAward $award, int $actor, string $note): void
    {
        DB::transaction(function () use ($award, $actor, $note) {
            $award = CreditAward::lockForUpdate()->findOrFail($award->id);
            abort_unless($award->status === 'approved', 422);
            $award->update(['status' => 'revoked', 'revoked_at' => now(), 'revocation_note' => $note]);
            AcademicRecord::withoutGlobalScope('verified_source')->where('credit_award_id', $award->id)->delete();
            if ($award->student_id) {
                User::findOrFail($award->student_id)->update(['credit_transfer_status' => 'pending']);
                SystemNotification::create(['user_id' => $award->student_id, 'actor_id' => $actor, 'priority' => 'high', 'title' => 'Credit award revoked', 'message' => 'A reviewed decision changed your recognised credits. Read the retained outcome in Academic decisions.', 'action_url' => route('academic.index')]);
            }AuditLog::log($actor,'Credit award revoked','Award #'.$award->id.': '.$note);
        });
    }
}
