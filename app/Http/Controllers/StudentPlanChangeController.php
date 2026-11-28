<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Application;
use App\Models\StudentPlanChangeRequest;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\AcademicScope;
use App\Services\OutboundMail;
use App\Services\StudentPlanProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StudentPlanChangeController extends Controller
{
    public function student(Request $request, StudentPlanProgress $progress)
    {
        $student = $request->user();
        $summary = $progress->for($student);
        $modules = $this->eligibleModules($summary);
        $reviewers = $this->reviewers($student, $summary);
        $changes = StudentPlanChangeRequest::where('student_id', $student->id)->with(['module', 'reviewer'])->latest('id')->paginate(15);

        return response()->view('roles.student-plan-requests', compact('changes', 'modules', 'reviewers'))->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, StudentPlanProgress $progress)
    {
        $data = $request->validate([
            'reviewer_id' => 'required|integer', 'module_id' => 'required|integer',
            'requested_term' => ['required', 'date_format:Y-m', 'after_or_equal:'.now()->format('Y-m')],
            'reason' => 'required|string|max:1600',
        ]);
        $change = DB::transaction(function () use ($request, $progress, $data) {
            $student = User::lockForUpdate()->findOrFail($request->user()->id);
            $summary = $progress->for($student);
            $module = $this->eligibleModules($summary)->get((int) $data['module_id']);
            $reviewer = $this->reviewers($student, $summary)->firstWhere('id', (int) $data['reviewer_id']);
            if (! $module || ! $reviewer) {
                throw ValidationException::withMessages(['module_id' => 'Choose a module in your current plan and an authorised reviewer.']);
            }
            if ($module['term'] === $data['requested_term']) {
                throw ValidationException::withMessages(['requested_term' => 'Choose a term different from the current placement.']);
            }
            if (StudentPlanChangeRequest::where('student_id', $student->id)->where('module_id', $module['module']->id)->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['module_id' => 'You already have an open request for this module.']);
            }
            $change = StudentPlanChangeRequest::create($data + [
                'student_id' => $student->id, 'program_code' => $student->program_code,
                'study_plan_id' => $summary['default']->id, 'personal_study_plan_id' => $summary['personal']?->id,
                'original_term' => $module['term'],
            ]);
            SystemNotification::create(['user_id' => $reviewer->id, 'actor_id' => $student->id,
                'title' => 'Study plan change requested', 'message' => 'A module placement request is awaiting your decision.',
                'action_url' => route('portal.plan-requests.show', $change), 'priority' => 'high']);
            AuditLog::log($student->id, 'Study plan change requested', 'Student #'.$student->id.', request #'.$change->id);

            return $change;
        });
        $sent = $this->sendEmail($change);

        return redirect()->route('student.plan-requests.index')->with('success', $sent
            ? 'Request submitted. Your reviewer was notified in the portal and by email.'
            : 'Request submitted. Your reviewer has a portal notification. Email delivery can be retried.');
    }

    public function retry(Request $request, StudentPlanChangeRequest $change)
    {
        abort_unless($change->student_id === $request->user()->id && $change->status === 'pending', 404);

        return back()->with('success', $this->sendEmail($change) ? 'Reviewer email sent.' : 'The email is still unavailable. Your request is in the reviewer’s inbox.');
    }

    public function inbox(Request $request)
    {
        $actor = $request->user();
        $changes = StudentPlanChangeRequest::where('reviewer_id', $actor->id)
            ->whereIn('program_code', AcademicScope::programmes($actor)->select('code'))
            ->whereHas('student', fn ($query) => $query->where('role_id', 4)->whereColumn('users.program_code', 'student_plan_change_requests.program_code'))
            ->with(['student', 'module'])->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->latest('id')->paginate(20);

        return response()->view('roles.plan-request-inbox', compact('changes'))->header('Cache-Control', 'private, no-store');
    }

    public function review(Request $request, StudentPlanChangeRequest $change)
    {
        $this->checkReviewer($request->user(), $change);
        $change->load(['student', 'module']);
        $case = Application::where('user_id', $change->student_id)->where('student_type', 'Credit Transfer')->latest('id')->first();
        $plannerUrl = $case && ($request->user()->isDean() || $case->assigned_pic_id === $request->user()->id)
            ? route('personal-plans.index', $case).'#generate-plan' : null;

        return response()->view('roles.plan-request-review', compact('change', 'plannerUrl'))->header('Cache-Control', 'private, no-store');
    }

    public function decide(Request $request, StudentPlanChangeRequest $change, StudentPlanProgress $progress)
    {
        $this->checkReviewer($request->user(), $change);
        $data = $request->validate(['status' => ['required', Rule::in(['approved', 'declined'])], 'decision_note' => 'required|string|max:1600']);
        DB::transaction(function () use ($request, $change, $data, $progress) {
            $student = User::lockForUpdate()->findOrFail($change->student_id);
            $change = StudentPlanChangeRequest::lockForUpdate()->findOrFail($change->id);
            $this->checkReviewer($request->user(), $change);
            if ($change->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'This request already has a decision.']);
            }
            if ($data['status'] === 'approved') {
                $summary = $progress->for($student);
                $module = $this->eligibleModules($summary)->get($change->module_id);
                if (! $module || $summary['default']?->id !== $change->study_plan_id || $summary['personal']?->id !== $change->personal_study_plan_id
                    || $change->requested_term < now()->format('Y-m')) {
                    throw ValidationException::withMessages(['status' => 'The study plan, module status or requested term changed. Ask the student to submit a current request.']);
                }
            }
            $change->update($data + ['decided_at' => now()]);
            SystemNotification::create(['user_id' => $student->id, 'actor_id' => $request->user()->id,
                'title' => 'Study plan request '.$change->status, 'message' => 'Open your requests to read the academic decision.',
                'action_url' => route('student.plan-requests.index'), 'priority' => 'normal']);
            AuditLog::log($request->user()->id, 'Study plan change '.$change->status, 'Student #'.$student->id.', request #'.$change->id);
        });

        return back()->with('success', 'Decision saved and the student was notified.');
    }

    private function eligibleModules(array $summary)
    {
        $allocations = collect($summary['personal']?->proposal['allocations'] ?? [])->keyBy('code');
        $required = $allocations->keys()->merge(array_column($summary['personal']?->proposal['unallocated'] ?? [], 'code'));

        return collect($summary['modules'])->reject(fn ($row) => in_array($row['status'], ['Passed', 'Credit Transferred'], true)
            || ($summary['personal'] && ! $required->contains($row['module']->module_code)))->mapWithKeys(fn ($row) => [
                $row['module']->id => ['module' => $row['module'], 'term' => $summary['personal']
                    ? ($allocations[$row['module']->module_code]['term'] ?? null) : ($row['cohort_terms'][0] ?? null)],
            ]);
    }

    private function reviewers(User $student, array $summary)
    {
        $programme = $summary['default']?->program_code;
        if (! $programme || $programme !== $student->program_code) {
            return collect();
        }
        $eligible = User::where('role_id', 2)->orderBy('name')->get()
            ->filter(fn (User $user) => $user->isDeanPD() && AcademicScope::includes($user, $programme));
        $pic = $eligible->firstWhere('id', $summary['case']?->assigned_pic_id ?? $student->assigned_pic_id);

        return $pic?->isPD() ? $eligible->filter(fn ($user) => $user->isDean() || $user->id === $pic->id) : $eligible;
    }

    private function checkReviewer(User $actor, StudentPlanChangeRequest $change): void
    {
        abort_unless($actor->isDeanPD() && $change->reviewer_id === $actor->id && AcademicScope::includes($actor, $change->program_code)
            && $change->student()->where('role_id', 4)->where('program_code', $change->program_code)->exists(), 404);
    }

    private function sendEmail(StudentPlanChangeRequest $change): bool
    {
        $claimed = StudentPlanChangeRequest::whereKey($change->id)->where('status', 'pending')->where(fn ($query) =>
            $query->whereIn('email_status', ['pending', 'failed'])->orWhere(fn ($sending) =>
                $sending->where('email_status', 'sending')->where('email_attempted_at', '<', now()->subMinutes(10))))
            ->update(['email_status' => 'sending', 'email_attempted_at' => now()]);
        if (! $claimed) {
            return $change->fresh()->email_status === 'sent';
        }
        try {
            OutboundMail::assertDeliverable();
            $reviewer = $change->reviewer;
            abort_if(! $reviewer || $reviewer->trashed(), 422);
            $this->checkReviewer($reviewer, $change);
            $url = route('portal.plan-requests.show', $change);
            Mail::raw("A module placement request is waiting in the Credit Transfer portal.\nSign in to review: ".$url,
                fn ($mail) => $mail->to($reviewer->email)->subject('Study plan change request'));
            $status = 'sent';
        } catch (\Throwable) {
            $status = 'failed';
        }
        DB::transaction(function () use ($change, $status) {
            $change->update(['email_status' => $status]);
            AuditLog::log(auth()->id(), 'Study plan request email '.$status, 'Student #'.$change->student_id.', request #'.$change->id);
        });

        return $status === 'sent';
    }
}
