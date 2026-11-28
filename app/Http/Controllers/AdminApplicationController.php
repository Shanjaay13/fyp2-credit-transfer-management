<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\CreditAward;
use App\Models\IntakeCohort;
use App\Models\Program;
use App\Models\User;
use App\Support\ApplicationChecklist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class AdminApplicationController extends Controller
{
    private function access(): void
    {
        abort_unless(auth()->user()->isAdmin(), 403);
    }

    public function template(string $kind)
    {
        $this->access();
        abort_unless(in_array($kind, ['application_checklist', 'registration'], true), 404);

        return response()->download(base_path('docs/sample-applications/templates/'.$kind.'.pdf'), 'Working-template-'.str_replace('_', '-', $kind).'.pdf', ['Cache-Control' => 'private, no-store']);
    }

    public function index(Request $r)
    {
        $this->access();
        $r->validate(['q' => 'nullable|string|max:120', 'status' => 'nullable|in:open,submitted,review,enrolled,all']);
        $q = Application::with('pic')->where('student_type', 'Credit Transfer');
        if ($r->filled('q')) {
            $q->where(fn ($b) => $b->whereLike('name', '%'.$r->q.'%')->orWhereLike('student_id', '%'.$r->q.'%')->orWhereLike('reference', '%'.$r->q.'%'));
        }
        $hasRecord = (clone $q)->exists();
        $status = $r->input('status', 'open');
        if ($status === 'open') {
            $q->where('status', '!=', 'enrolled');
        } elseif ($status !== 'all') {
            $q->where('status', $status);
        }
        $applications = $q->latest('id')->paginate(12)->withQueryString();
        if ($r->expectsJson()) {
            return response()->json(['html' => view('admin.applications.cards', compact('applications', 'hasRecord'))->render(), 'total' => $applications->total()]);
        }
        $programs = Program::where('is_active', true)->orderBy('code')->get();
        $intakes = IntakeCohort::where('is_active', true)->orderByDesc('year')->get();
        $existingStudents = User::where('role_id', 4)->orderBy('name')->get();
        $u = $r->user();

        return view('admin.applications.index', compact('applications', 'hasRecord', 'programs', 'intakes', 'existingStudents', 'u'));
    }

    public function show(Request $r, Application $application)
    {
        $this->access();
        $a = $application->load(['documents', 'pic', 'proposal']);
        $progress = $a->progress();
        $pics = User::where('role_id', 2)->orderBy('name')->get();
        $assessment = $a->reviewedAssessment();
        $plans = $a->personalPlans()->latest('version')->get();
        $awards = CreditAward::where('application_id', $a->id)->latest('id')->get();
        $canEdit = $a->status !== 'enrolled' || $a->amendmentAllowed();
        $data = compact('a', 'progress', 'pics', 'assessment', 'plans', 'awards', 'canEdit');
        if ($r->expectsJson()) {
            return response()->json(['html' => view('admin.applications.review', $data)->render(), 'next_step' => $a->nextReviewStep(), 'progress_key' => hash('sha256', json_encode([$progress['stages'], $a->nextReviewStep()]))]);
        }

        return view('admin.applications.case-page', $data);
    }

    public function review(Request $r, Application $application)
    {
        $this->access();
        $r->merge(['payment_reference' => strtoupper(trim((string) $r->payment_reference))]);
        $d = $r->validate(['payment_reference' => ['required', 'string', 'min:4', 'max:100', Rule::unique('applications')->ignore($application->id)], 'remark' => 'nullable|string|max:2000', 'confirmed' => 'required|accepted']);
        DB::transaction(function () use ($application, $r, $d) {
            $a = Application::lockForUpdate()->findOrFail($application->id);
            abort_if($a->status === 'enrolled' && ! $a->amendmentAllowed(), 422, 'An accepted amendment is required to change this enrolled case.');
            foreach ($a->requiredDocuments() as $kind) {
                $doc = $a->documents()->where('kind', $kind)->first();
                abort_unless($doc && Storage::disk('local')->exists($doc->path), 422, 'Upload '.Application::documentLabel($kind).' before confirming the complete review.');
            }
            // One explicit staff decision, with the same retained evidence/actor history as individual checks.
            $a->suspendHandoff();
            $a->documents()->update(['verified_by' => $r->user()->id, 'verified_at' => now()]);
            $checklist = [];
            foreach (ApplicationChecklist::items() as $key => $item) {
                $checklist[$key] = ['status' => 'verified', 'remark' => 'Confirmed in the consolidated review of the signed 1.0 checklist.', 'checked_by' => $r->user()->id, 'checked_at' => now()->toIso8601String()];
            }
            $a->update(['application_checklist' => $checklist, 'payment_reference' => $d['payment_reference'], 'payment_verified_by' => $r->user()->id, 'payment_verified_at' => now(), 'reviewed_by' => $r->user()->id, 'reviewed_at' => now(), 'review_remark' => $d['remark'] ?? null]);
            AuditLog::log($r->user()->id, 'Complete application review confirmed', 'Application #'.$a->id.'; documents, signed checklist and finance reference reviewed together.');
        });

        return redirect()->route('applications.index', ['case' => $application->id, 'step' => 'assignment'])->with('success', 'Application review recorded. Assign the completed case when ready.');
    }
}
