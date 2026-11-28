<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\PlanRevision;
use App\Models\StudyPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PlanPublicationController extends Controller
{
    public function index()
    {
        abort_unless(auth()->user()->isDeanPD(), 403);
        $plans = StudyPlan::withCount('modules')->orderBy('id', 'desc')->get();
        $revisions = PlanRevision::with('plan')->latest('id')->paginate(20);

        return view('workflows.plans', compact('plans', 'revisions'));
    }

    public function store(Request $r)
    {
        abort_unless($r->user()->isDeanPD(), 403);
        $d = $r->validate(['study_plan_id' => 'required|integer', 'notes' => 'required|string|max:2000']);
        DB::transaction(function () use ($d, $r) {
            $p = StudyPlan::with('modules.prerequisite')->lockForUpdate()->findOrFail($d['study_plan_id']);
            abort_if($p->publication_status === 'published', 422, 'Duplicate the published plan before revising it.');
            abort_if($p->modules->isEmpty(), 422, 'Add modules before creating a proposal.');
            $snapshot = ['track' => $p->track, 'year' => $p->year, 'program_code' => $p->program_code, 'modules' => $p->modules->map(fn ($m) => ['id' => $m->id, 'code' => $m->module_code, 'name' => $m->module_name, 'credits' => $m->credit_hours, 'semester' => $m->pivot->semester_no, 'prerequisite' => $m->pivot->prerequisites !== null ? implode(', ', json_decode($m->pivot->prerequisites, true)) : $m->prerequisite?->module_code, 'prerequisites' => $m->pivot->prerequisites !== null ? json_decode($m->pivot->prerequisites, true) : ($m->prerequisite ? [$m->prerequisite->module_code] : []), 'offerings' => $m->pivot->offered_terms !== null ? json_decode($m->pivot->offered_terms, true) : []])->values()->all()];
            PlanRevision::where('study_plan_id', $p->id)->whereIn('status', ['draft', 'approved'])->update(['status' => 'superseded']);
            $rev = PlanRevision::create(['study_plan_id' => $p->id, 'version' => (PlanRevision::where('study_plan_id', $p->id)->max('version') ?? 0) + 1, 'snapshot' => $snapshot, 'notes' => $d['notes'], 'created_by' => $r->user()->id]);
            $p->update(['publication_status' => 'draft']);
            AuditLog::log($r->user()->id, 'Plan revision created', 'Revision #'.$rev->id);
        });

        return back()->with('success', 'Immutable draft snapshot created. The Dean can approve it after reviewing its module details.');
    }

    public function approve(Request $r, PlanRevision $revision)
    {
        abort_unless($r->user()->isDean(), 403);
        DB::transaction(function () use ($r, $revision) {
            $rev = PlanRevision::lockForUpdate()->findOrFail($revision->id);
            $p = StudyPlan::lockForUpdate()->findOrFail($rev->study_plan_id);
            abort_unless($rev->status === 'draft' && $p->publication_status === 'draft', 422);
            $rev->update(['status' => 'approved', 'approved_by' => $r->user()->id, 'approved_at' => now()]);
            $p->update(['publication_status' => 'approved']);
            AuditLog::log($r->user()->id, 'Plan revision approved', 'Revision #'.$rev->id);
        });

        return back()->with('success', 'Revision approved. Publish it to make it available for new applications.');
    }

    public function publish(Request $r, PlanRevision $revision)
    {
        abort_unless($r->user()->isDeanPD(), 403);
        DB::transaction(function () use ($r, $revision) {
            $rev = PlanRevision::lockForUpdate()->findOrFail($revision->id);
            $p = StudyPlan::lockForUpdate()->findOrFail($rev->study_plan_id);
            abort_unless($rev->status === 'approved' && $p->publication_status === 'approved', 422);
            $rev->update(['status' => 'published', 'published_at' => now()]);
            $p->update(['publication_status' => 'published']);
            AuditLog::log($r->user()->id, 'Plan revision published', 'Revision #'.$rev->id);
        });

        return back()->with('success', 'Plan published. To make changes, duplicate it into a new draft.');
    }
}
