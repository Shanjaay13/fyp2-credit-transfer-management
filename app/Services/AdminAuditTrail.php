<?php

namespace App\Services;

use App\Models\AcademicRequest;
use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\AuditLog;
use App\Models\CreditAward;
use App\Models\ExemptionAssessment;
use App\Models\FollowUpTask;
use App\Models\PersonalStudyPlan;
use App\Models\User;
use Illuminate\Http\Request;

class AdminAuditTrail
{
    public const GROUPS = ['credit' => 'Credit decisions', 'applications' => 'Applications & payments', 'students' => 'Student records', 'staff' => 'Staff & roles', 'curriculum' => 'Courses & study plans', 'security' => 'Account security', 'compliance' => 'Compliance & PLO', 'operations' => 'Operations & recovery'];

    public function classify(string $action): array
    {
        $s = mb_strtolower($action);
        $group = match (true) {
            (bool) preg_match('/password|mfa|sso|authenticat|log.?in|log.?out|sign.?in|sign.?out|security/', $s) => 'security',
            (bool) preg_match('/exempt|credit (award|policy|file)|(?:endorsed|approved|rejected) credit transfer|formal credit|academic request|transfer (import|ingest)|credit transfer (approved|rejected|decision)/', $s) => 'credit',
            (bool) preg_match('/plo|compliance|mqa|classification|regulation|special status/', $s) => 'compliance',
            (bool) preg_match('/application|payment|document|checklist|completed case|handoff/', $s) => 'applications',
            (bool) preg_match('/staff|lecturer|role|subaccount|designation/', $s) => 'staff',
            (bool) preg_match('/curriculum|study plan|module|intake|programme|program |plan (revision|published|approved|draft)/', $s) => 'curriculum',
            (bool) preg_match('/student|roster|advisor|person in charge|follow-up|transfer pic/', $s) => 'students',
            default => 'operations',
        };
        $routine = (bool) preg_match('/^(viewed|opened|read |searched|notification.*read|sent private message)|^(user )?(logged (in|out)|login|logout|sign.?in|sign.?out)( successful| success)?$/', $s);

        return ['event_group' => $group, 'is_important' => ! $routine];
    }

    public function metadata(string $action, string $description): array
    {
        $data = $this->classify($action);
        if (preg_match('/\bapplication\s*#\s*(\d+)\b/i', $description, $m)) {
            $a = Application::withTrashed()->find($m[1]);
            if ($a) {
                $data['application_id'] = $a->id;
                $data['subject_user_id'] = $a->user_id;
            }
        }
        // Retained academic actions sometimes identify their evidence/decision rather than the case.
        foreach (['document' => ApplicationDocument::class, 'assessment' => ExemptionAssessment::class, 'award' => CreditAward::class, 'request' => AcademicRequest::class, 'proposal' => PersonalStudyPlan::class, 'task' => FollowUpTask::class] as $label => $model) {
            if (! preg_match('/\b'.$label.'\s*#\s*(\d+)\b/i', $description, $match)) {
                continue;
            }
            $record = $model::withoutGlobalScopes()->find($match[1]);
            if (! $record) {
                continue;
            }
            if (empty($data['application_id']) && $record->application_id) {
                $case = Application::withTrashed()->find($record->application_id);
                if ($case) {
                    $data['application_id'] = $case->id;
                    $data['subject_user_id'] = $case->user_id;
                }
            }
            if (empty($data['subject_user_id']) && $record->student_id) {
                $data['subject_user_id'] = $record->student_id;
            }
        }
        $u = null;
        if (preg_match('/\bstudent\s*#\s*(\d+)\b/i', $description, $m)) {
            $u = User::withoutGlobalScopes()->where('role_id', 4)->find($m[1]);
        } elseif (preg_match('/\bstudent\s+id\s*[#:]?\s*([A-Z0-9_-]+)\b/i', $description, $m)) {
            $u = User::withoutGlobalScopes()->where('role_id', 4)->where('student_id', $m[1])->first();
        }
        if ($u) {
            $data['subject_user_id'] = $u->id;
        }
        if (empty($data['subject_user_id']) && preg_match('/student|credit|exempt|admission/i', $action)) {
            // Exact identities only. Ambiguous names are deliberately left unattributed.
            $matches = User::withoutGlobalScopes()->where('role_id', 4)->get(['id', 'name', 'student_id'])->filter(fn ($u) => ($u->student_id && preg_match('/(?<![A-Z0-9])'.preg_quote($u->student_id, '/').'(?![A-Z0-9])/i', $description)) || ($u->name && preg_match('/(?<![\pL\pN])'.preg_quote($u->name, '/').'(?![\pL\pN])/ui', $description)));
            if ($matches->count() === 1) {
                $data['subject_user_id'] = $matches->first()->id;
            }
        }

        return $data;
    }

    public function backfill(bool $all = false): void
    {
        AuditLog::query()->when(! $all, fn ($q) => $q->whereNull('event_group'))->orderBy('id')->chunkById(200, function ($logs) {
            foreach ($logs as $log) {
                $data = $this->metadata($log->action, $log->description ?? '');
                if ($log->subject_user_id) {
                    unset($data['subject_user_id']);
                }if ($log->application_id) {
                    unset($data['application_id']);
                }$log->update($data);
            }
        });
    }

    public function results(Request $r)
    {
        $d = $r->validate(['audit_q' => 'nullable|string|max:120', 'event' => 'nullable|in:'.implode(',', array_keys(self::GROUPS)), 'student' => 'nullable|integer']);
        $q = AuditLog::with(['user', 'subject', 'application'])->where('is_important', true);
        if ($r->filled('event')) {
            $q->where('event_group', $d['event']);
        }
        if ($r->filled('student')) {
            $student = User::withTrashed()->where('role_id', 4)->findOrFail($d['student']);
            $q->where(fn ($b) => $b->where('subject_user_id', $student->id)->orWhere('user_id', $student->id)->orWhereHas('application', fn ($a) => $a->where('user_id', $student->id)));
        }
        if ($r->filled('audit_q')) {
            $term = '%'.$d['audit_q'].'%';
            $q->where(fn ($b) => $b->where('action', 'like', $term)->orWhere('description', 'like', $term)->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)->orWhere('email', 'like', $term))->orWhereHas('subject', fn ($u) => $u->where('name', 'like', $term)->orWhere('student_id', 'like', $term))->orWhereHas('application', fn ($a) => $a->where('name', 'like', $term)->orWhere('student_id', 'like', $term)->orWhere('reference', 'like', $term)));
        }

        return $q->latest('id')->paginate(30, ['*'], 'audit_page')->withQueryString();
    }
}
