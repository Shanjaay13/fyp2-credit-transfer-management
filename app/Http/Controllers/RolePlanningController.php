<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\PersonalStudyPlan;
use App\Models\StudyPlanReviewNote;
use App\Models\StudyPlan;
use App\Models\Module;
use App\Models\Program;
use App\Models\StudentPlanChangeRequest;
use App\Services\AcademicExport;
use App\Services\AcademicScope;
use App\Services\Academic\Eligibility;
use App\Services\IntakeRotation;
use App\Services\PersonalStudyPlanner;
use App\Services\PortalPlanningSnapshot;
use App\Services\StudyPlanComparison;
use App\Services\StudyPlanInsights;
use App\Services\StudyPlanPublication;
use App\Services\StudyPlanReviewReasons;
use App\Services\StudyPlanBlockers;
use App\Services\TransferReviewQueue;
use App\Services\TermCreditLimits;
use App\Support\StudyPlanMatrix;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class RolePlanningController extends Controller
{
    public function index(Request $request, ?Application $application = null)
    {
        $user = $request->user();
        if (! $application) {
            $items = app(TransferReviewQueue::class)->planning($user);
            $affected = $items->where('affected', true)->count();
            $reviewCount = $items->whereNotNull('priority')->count();
            $reviewOnly = $request->boolean('review');
            if ($reviewOnly) {
                $items = $items->whereNotNull('priority');
            }
            $page = LengthAwarePaginator::resolveCurrentPage();
            $cases = (new LengthAwarePaginator($items->forPage($page, 20)->values(), $items->count(), 20, $page,
                ['path' => $request->url()]))->withQueryString();

            return response()->view('roles.planning-queue', compact('cases', 'affected', 'reviewOnly', 'reviewCount'))
                ->header('Cache-Control', 'private, no-store');
        }
        $this->access($request, $application);
        $plans = $application->personalPlans()->latest('version')->get();
        $currentPlan = $this->workspacePlan($plans);
        $notes = $this->reviewNotes($application);
        $assessment = $application->reviewedAssessment();
        $rotation = app(IntakeRotation::class);
        $earliestTerm = $rotation->cohortTerm($application->intake);
        $displayPlan = $currentPlan;
        $showComparison = $displayPlan && $request->filled('compare');
        $default = $showComparison ? ($rotation->template($application->program_code, $application->intake,
            Str::after($application->intake_type, 'Intake ')) ?? $application->student?->studyPlan) : null;
        $changes = $showComparison ? app(StudyPlanComparison::class)->for($default, $earliestTerm, $displayPlan) : null;

        $programme = Program::where('code', $application->program_code)->firstOrFail();
        $rules = $programme->planning_rules ?? [];
        $creditLimit = app(TermCreditLimits::class)->forProgramme($programme);
        $approvedChanges = $this->approvedChanges($application);
        if ($displayPlan?->assessment?->automatically_prepared) {
            $assessment = $displayPlan->assessment;
        }

        $published = $application->publishedPersonalPlan();
        $planIssues = $displayPlan ? app(StudyPlanReviewReasons::class)->for($application, $displayPlan) : [];

        return view('roles.planning', compact('application', 'assessment', 'currentPlan', 'displayPlan', 'earliestTerm',
            'showComparison', 'changes', 'notes', 'rules', 'creditLimit', 'approvedChanges', 'published', 'planIssues'));
    }

    public function review(Request $request, Application $application, StudyPlanComparison $comparison)
    {
        abort_unless($request->user()->isDean(), 403);
        $this->access($request, $application);
        $plans = $application->personalPlans()->latest('version')->get();
        $plan = $this->workspacePlan($plans);
        $assessment = $plan?->assessment ?? $application->reviewedAssessment();
        $mappings = $assessment?->rows()->with('module')->get() ?? collect();
        $notes = $this->reviewNotes($application);
        $reviewIssues = $plan ? app(StudyPlanReviewReasons::class)->for($application, $plan) : [];
        $current = $plan && ! $reviewIssues;
        $modules = $plan ? $this->reviewModules($plan, $mappings) : [];
        $documents = $application->handoffIsCurrent()
            ? $application->documents()->whereIn('kind', ['transcript', 'credit_transfer', 'syllabus', 'supporting'])->get() : collect();
        $rotation = app(IntakeRotation::class);
        $default = $plan ? ($rotation->template(
            $application->program_code, $application->intake, Str::after($application->intake_type, 'Intake ')) ?? $application->student?->studyPlan) : null;
        $changes = $plan ? $comparison->for($default, $rotation->cohortTerm($application->intake), $plan) : null;

        return response()->view('roles.plan-review', compact('application', 'plan', 'assessment', 'mappings', 'notes', 'current', 'modules', 'documents', 'changes', 'reviewIssues'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function insights(Request $request, Application $application, PersonalStudyPlan $plan, string $mode, StudyPlanInsights $insights)
    {
        $this->access($request, $application);
        abort_if($mode === 'revision' && ! $request->user()->isDean(), 403);
        abort_unless($plan->application_id === $application->id, 404);
        $result = $insights->for($application, $plan, $mode);
        AuditLog::log($request->user()->id, 'Study plan insight generated',
            'Application #'.$application->id.', plan version '.$plan->version.', '.$mode);

        return response()->json($result)->header('Cache-Control', 'private, no-store');
    }

    public function returnPlan(Request $request, Application $application, PersonalStudyPlan $plan)
    {
        abort_unless($request->user()->isDean(), 403);
        $this->access($request, $application);
        abort_unless($plan->application_id === $application->id, 404);
        $data = $request->validate(['module_code' => 'required|string|max:100', 'note' => 'required|string|max:2000']);
        DB::transaction(function () use ($request, $application, $plan, $data) {
            $case = Application::lockForUpdate()->findOrFail($application->id);
            $this->access($request, $case);
            $version = $case->personalPlans()->lockForUpdate()->findOrFail($plan->id);
            $mappings = $version->assessment?->rows()->with('module')->get() ?? collect();
            if ($version->published_at || ! isset($version->inputs['portal_version']) || ! in_array($version->status, ['draft', 'approved'], true)
                || ! $case->personalPlanMatches($version) || ! $case->pic?->isDeanPD()
                || $case->assigned_pic_id === $request->user()->id || ! AcademicScope::includes($case->pic, $case->program_code)) {
                throw ValidationException::withMessages(['note' => 'Choose a current unpublished plan assigned to another academic reviewer.']);
            }
            if (! array_key_exists($data['module_code'], $this->reviewModules($version, $mappings))) {
                throw ValidationException::withMessages(['module_code' => 'Choose a module from this plan or its assessment.']);
            }
            if ($version->reviewNotes()->where('module_code', $data['module_code'])->whereNull('resolved_at')->exists()) {
                throw ValidationException::withMessages(['module_code' => 'There is already an open note for this module on the selected version.']);
            }
            $note = $case->planReviewNotes()->create($data + ['personal_study_plan_id' => $version->id, 'created_by' => $request->user()->id]);
            AuditLog::log($request->user()->id, 'Study plan returned for changes', 'Application #'.$case->id.', version '.$version->version.', review note #'.$note->id);
        });

        return redirect()->route('personal-plans.review', $application)
            ->with('success', 'Module note sent to the assigned reviewer’s queue.');
    }

    public function resolveNote(Request $request, Application $application, StudyPlanReviewNote $note)
    {
        abort_unless($request->user()->isDeanPD(), 403);
        $this->access($request, $application);
        abort_unless($application->assigned_pic_id === $request->user()->id, 403);
        abort_unless($note->application_id === $application->id, 404);
        $data = $request->validate(['resolution' => 'required|string|max:2000']);
        DB::transaction(function () use ($request, $application, $note, $data) {
            $case = Application::lockForUpdate()->findOrFail($application->id);
            $this->access($request, $case);
            abort_unless($case->assigned_pic_id === $request->user()->id, 403);
            $open = $case->planReviewNotes()->lockForUpdate()->findOrFail($note->id);
            if ($open->resolved_at) {
                return;
            }
            $draft = $case->personalPlans()->where('status', 'draft')->latest('version')->first();
            if (! $draft || $draft->version <= $open->plan->version || ! $case->personalPlanMatches($draft)) {
                throw ValidationException::withMessages(['resolution' => 'Save a newer draft against the current assessment before responding to this note.']);
            }
            $open->update($data + ['resolved_at' => now(), 'resolved_by' => $request->user()->id, 'resolution_plan_id' => $draft->id]);
            AuditLog::log($request->user()->id, 'Study plan review note addressed', 'Application #'.$case->id.', review note #'.$open->id.', revised version '.$draft->version);
        });

        return redirect(route('personal-plans.index', $application).'#review-notes')->with('success', 'Response saved with the revised draft.');
    }

    private function reviewNotes(Application $application)
    {
        return $application->planReviewNotes()->with(['plan', 'resolutionPlan', 'author'])->latest('id')->get();
    }

    private function reviewModules(PersonalStudyPlan $plan, $mappings): array
    {
        return collect([...($plan->proposal['allocations'] ?? []), ...($plan->proposal['unallocated'] ?? [])])->pluck('name', 'code')
            ->union($mappings->pluck('module.module_name', 'module.module_code')->filter())
            ->union(collect([...($plan->proposal['exempted'] ?? []), ...($plan->proposal['completed'] ?? [])])->mapWithKeys(fn ($code) => [$code => $code]))
            ->sortKeys()->all();
    }

    public function generate(Request $request, Application $application, PersonalStudyPlanner $planner)
    {
        $this->access($request, $application);
        $data = $request->validateWithBag('generatePlan', ['start_term' => 'required|date_format:Y-m', 'max_credits' => 'nullable|integer|between:1,60',
            'locked' => 'nullable|array|max:120', 'locked.*' => 'required|date_format:Y-m',
            'approved_changes' => 'nullable|array|max:120', 'approved_changes.*' => 'required|integer|distinct'], [], ['start_term' => 'first teaching term', 'max_credits' => 'credit limit']);
        try {
            DB::transaction(function () use ($request, $application, $planner, $data) {
                $case = Application::lockForUpdate()->findOrFail($application->id);
                $this->access($request, $case);
                $assessment = $case->preparedAssessment() ?? $case->reviewedAssessment();
                abort_unless($assessment, 422, 'The assigned PD must complete the transfer assessment.');
                $snapshot = app(PortalPlanningSnapshot::class)->build($case, $assessment);
                if ($snapshot['earliest_term'] && $data['start_term'] < $snapshot['earliest_term']) {
                    $admission = CarbonImmutable::createFromFormat('!Y-m', $snapshot['earliest_term'])->format('F Y');
                    throw ValidationException::withMessages(['start_term' => "Choose {$admission} or later. This student’s plan cannot start before admission."]);
                }
                $cap = (int) ($snapshot['rules']['max_credits'] ?? $data['max_credits'] ?? 0);
                if ($cap <= 0) {
                    throw ValidationException::withMessages(['max_credits' => 'Enter a credit limit or configure programme planning rules.']);
                }
                $locked = $data['locked'] ?? [];
                if ($data['approved_changes'] ?? []) {
                    $chosen = $this->approvedChanges($case)->whereIn('id', $data['approved_changes']);
                    if ($chosen->count() !== count($data['approved_changes'])) {
                        throw ValidationException::withMessages(['approved_changes' => 'An approved request is no longer available for this plan. Reload the page.']);
                    }
                    $locked = $chosen->mapWithKeys(fn ($change) => [$change->module->module_code => $change->requested_term])->all() + $locked;
                }
                $proposal = $planner->propose($snapshot, $data['start_term'], $cap, $locked);
                $this->draft($request, $case, $assessment, $snapshot, $proposal);
            });
        } catch (ValidationException $error) {
            throw $error->errorBag('generatePlan');
        } catch (HttpExceptionInterface $error) {
            if ($error->getStatusCode() !== 422) {
                throw $error;
            }
            throw ValidationException::withMessages(['planning' => $error->getMessage()])->errorBag('generatePlan');
        }
        return back()->with('success', 'The draft was generated with the current planning data.');
    }

    public function edit(Request $request, Application $application, PersonalStudyPlan $plan, PersonalStudyPlanner $planner)
    {
        $this->access($request, $application);
        abort_unless($plan->application_id === $application->id, 404);
        $errorBag = 'placement'.$plan->id;
        $data = $request->validateWithBag($errorBag, ['term' => 'nullable|array|max:120', 'term.*' => 'required|date_format:Y-m',
            'lock' => 'nullable|array|max:120', 'lock.*' => 'string|max:100']);
        try {
            $preview = DB::transaction(function () use ($request, $application, $plan, $planner, $data) {
                $case = Application::lockForUpdate()->findOrFail($application->id);
                $this->access($request, $case);
                $current = $this->workspacePlan($case->personalPlans()->latest('version')->get());
                abort_unless($current?->id === $plan->id, 422, 'A newer plan is available. Reopen it before editing.');
                $snapshot = $this->currentInputs($case, $plan, $planner);
                $proposal = $plan->proposal;
                unset($proposal['recommended_route'], $proposal['routes'], $proposal['alternatives']);
                $offered = collect($snapshot['confirmed']['tracks'])->flatMap(fn ($track) => collect($track['modules'])
                    ->map(fn ($module) => $module + ['track' => $track['key']]));
                foreach ($proposal['allocations'] as &$row) {
                    $term = $data['term'][$row['code']] ?? $row['term'];
                    $offerings = $offered->where('code', $row['code']);
                    $terms = $offerings->pluck('offerings')->flatten()->unique()->sort();
                    if (! $terms->contains($term)) {
                        $next = $terms->first(fn ($available) => $available >= $term);
                        $label = $next && in_array($next, $snapshot['projected'][$row['code']] ?? [], true) ? ' (projected)' : ' (confirmed)';
                        abort(422, $row['code'].' is not offered in '.$term.'. '.($next ? 'Next offering: '.$next.$label : 'No later offering in the calendar.'));
                    }
                    if ($term === $row['term']) {
                        continue;
                    }
                    $tracks = $offerings->filter(fn ($module) => in_array($term, $module['offerings'], true))->pluck('track')->unique();
                    $row['term'] = $term;
                    $row['offering_tracks'] = $tracks->values()->all();
                    $row['offering_track'] = $tracks->contains($proposal['track']) ? $proposal['track'] : $tracks->first();
                    $row['reason'] = 'Placement checked against the offering calendar and programme rules.';
                }
                unset($row);
                $proposal['locked'] = array_intersect_key(array_column($proposal['allocations'], 'term', 'code'), array_flip($data['lock'] ?? []));
                $proposal = $planner->annotate($snapshot, $proposal);
                try {
                    $planner->validate($snapshot, $proposal);
                } catch (HttpExceptionInterface $error) {
                    if ($error->getStatusCode() === 422 && ! empty($data['term'])) {
                        $original = array_column($plan->proposal['allocations'], 'term', 'code');
                        foreach ($proposal['allocations'] as $row) {
                            if ($row['term'] === ($original[$row['code']] ?? null)) {
                                continue;
                            }
                            $guidance = app(StudyPlanBlockers::class)->for($snapshot, $proposal, $row['code'], $row['term']);
                            if ($guidance['reason'] ?? null) {
                                $suggestion = $guidance['available']
                                    ? ' Possible later term with other placements held fixed: '.$guidance['available'].($guidance['projected'] ? ' (projected).' : ' (confirmed).')
                                    : ($guidance['next_confirmed'] ? ' Next confirmed offering: '.$guidance['next_confirmed'].'. Resolve the blocker first.' : '');
                                abort(422, $row['code'].' cannot move to '.$row['term'].'. '.$guidance['reason'].$suggestion);
                            }
                        }
                    }
                    throw $error;
                }
                if ($request->routeIs('personal-plans.preview')) {
                    return ['finish' => $proposal['finish'], 'provisional' => $proposal['provisional'],
                        'loads' => collect($proposal['allocations'])->groupBy('term')->map(fn ($rows) => $rows->sum('credits')),
                        'conditional' => collect($proposal['allocations'])->filter(fn ($row) => $row['conditional'])->map(fn ($row) => $row['code'].' requires '.implode(', ', $row['conditional']))->values()];
                }
                $oldTerms = array_column($plan->proposal['allocations'], 'term', 'code');
                $newTerms = array_column($proposal['allocations'], 'term', 'code');
                if ($oldTerms == $newTerms && ($plan->proposal['locked'] ?? []) == $proposal['locked']) {
                    return 'No placement changes to save.';
                }
                $this->draft($request, $case, $plan->assessment, $snapshot, $proposal);

                return 'Draft revision saved.';
            });
        } catch (ValidationException $error) {
            throw $error->errorBag($errorBag);
        } catch (HttpExceptionInterface $error) {
            if ($error->getStatusCode() !== 422 || $request->routeIs('personal-plans.preview')) {
                throw $error;
            }
            throw ValidationException::withMessages(['placement' => $error->getMessage()])->errorBag($errorBag);
        }
        return is_array($preview) ? response()->json($preview)
            : redirect()->route('personal-plans.index', $application)->withFragment('current-study-plan')->with('success', $preview);
    }

    public function decide(Request $request, Application $application, PersonalStudyPlan $plan, PersonalStudyPlanner $planner)
    {
        $this->access($request, $application);
        abort_unless($plan->application_id === $application->id, 404);
        $data = $request->validate(['decision' => 'required|in:review,publish,approve_release', 'review_note' => 'nullable|string|max:2000',
            'review_fingerprint' => 'nullable|string|size:64', 'confirm_evidence' => 'sometimes|accepted', 'transfer_type' => 'nullable|in:horizontal,vertical']);
        abort_if(in_array($data['decision'], ['publish', 'approve_release'], true) && ! $request->user()->can_publish_academic_data, 403);
        DB::transaction(function () use ($request, $application, $plan, $planner, $data) {
            $case = Application::lockForUpdate()->findOrFail($application->id);
            $this->access($request, $case);
            $version = PersonalStudyPlan::lockForUpdate()->findOrFail($plan->id);
            if (isset($data['review_fingerprint']) && ! hash_equals($version->reviewFingerprint(), $data['review_fingerprint'])) {
                throw ValidationException::withMessages(['decision' => 'The plan changed. Reopen it and review the latest placements before approving.']);
            }
            if ($version->reviewNotes()->exists() || $case->planReviewNotes()->whereNull('resolved_at')->exists()) {
                throw ValidationException::withMessages(['decision' => 'Address all Dean review notes and use the revised draft before reviewing or publishing.']);
            }
            $current = $this->workspacePlan($case->personalPlans()->latest('version')->get());
            abort_unless($current?->id === $version->id, 422, 'A newer plan is available. Reopen it before reviewing.');
            $snapshot = $this->currentInputs($case, $version, $planner);
            $planner->validate($snapshot, $version->proposal);
            abort_if($version->proposal['unallocated'], 422, 'Resolve every unallocated module before reviewing the final plan.');
            if ($data['decision'] === 'publish') {
                app(StudyPlanPublication::class)->release($case, $version, $request->user()->id);
                return;
            }

            abort_unless($version->status === 'draft', 422, 'Choose the current draft for approval.');
            $assessment = $version->assessment;
            $release = $data['decision'] === 'approve_release';
            if ($assessment->automatically_prepared && $assessment->status !== 'reviewed') {
                if (!$release || empty($data['confirm_evidence'])) {
                    throw ValidationException::withMessages(['confirm_evidence' => 'Confirm the official evidence and exemption recommendations before approving this route.']);
                }
                $policy = app(Eligibility::class)->policyFor($case);
                $types = $policy?->rules['transfer_types'] ?? [];
                $checks = ['recognition' => true, 'equivalence' => true, 'grade_scale' => true, 'source_status' => true,
                    'transfer_type' => $data['transfer_type'] ?? (count($types) === 1 ? reset($types) : null)];
                $checked = app(Eligibility::class)->check($assessment, $checks);
                $assessment->update(['status' => 'reviewed', 'reviewed_at' => now(), 'exemptions_approved_at' => now(),
                    'exemptions_approved_by' => $request->user()->id, 'approval_note' => 'Confirmed during review of the personalised study route.',
                    'credit_policy_id' => $checked['id'], 'eligibility_checks' => $checks, 'policy_snapshot' => $checked]);
                $case->update(['automatic_plan_state' => ['status' => 'approved', 'message' => 'The automatically prepared route was approved by academic staff.']]);
                AuditLog::log($request->user()->id, 'Proposed transfer assessment approved',
                    'Application #'.$case->id.', assessment #'.$assessment->id);
            }

            $case->personalPlans()->where('status', 'approved')->whereNull('published_at')->update(['status' => 'superseded']);
            $version->update(['status' => 'approved', 'approved_by' => $request->user()->id, 'approved_at' => now(),
                'review_note' => $data['review_note'] ?? null, 'publish_on_activation' => $release && !$case->registered_at]);
            AuditLog::log($request->user()->id, 'Individual study plan reviewed', 'Application #'.$case->id.', plan version '.$version->version);
            if ($release && $case->registered_at) {
                app(StudyPlanPublication::class)->release($case, $version->fresh(), $request->user()->id);
            }
        });
        $plan->refresh();
        return back()->with('success', match (true) {
            $plan->published_at !== null => 'Plan published and student notified.',
            $plan->publish_on_activation => 'Plan approved. It will publish and notify the student when registration is activated.',
            default => 'Plan reviewed and ready for registration.',
        });
    }

    public function impact(Request $request, PortalPlanningSnapshot $snapshots, PersonalStudyPlanner $planner)
    {
        $actor = $request->user();
        abort_unless($actor->isDean(), 403);
        $programmes = AcademicScope::programmes($actor)->orderBy('name')->get();
        $data = $request->validate(['programme' => 'nullable|string|max:50', 'module' => 'required_with:programme|nullable|string|max:50',
            'term' => 'required_with:programme|nullable|date_format:Y-m']);
        $rows = null;
        if (! empty($data['programme'])) {
            abort_unless($programmes->contains('code', $data['programme']), 404);
            $code = strtoupper($data['module']);
            abort_unless(Module::where('module_code', $code)->whereHas('studyPlans', fn ($q) => $q->where('program_code', $data['programme']))->exists(), 422, 'Choose a module in the selected programme.');
            $cases = Application::where('program_code', $data['programme'])->where('status', 'enrolled')->whereHas('student')
                ->whereHas('personalPlans', fn ($q) => $q->whereNotNull('published_at'))->latest('id')->paginate(12)->withQueryString();
            $rows = $cases->getCollection()->map(function ($case) use ($data, $code, $snapshots, $planner) {
                $version = $case->publishedPersonalPlan();
                $current = $version->proposal['finish'];
                try {
                    $assessment = $case->reviewedAssessment();
                    abort_unless($assessment && isset($version->inputs['portal_version']), 422);
                    $snapshot = $snapshots->build($case, $assessment);
                    $cap = $snapshot['rules']['max_credits'] ?? $version->proposal['max_credits'];
                    $baseline = $planner->propose($snapshot, $version->proposal['start'], $cap);
                    foreach ($snapshot['confirmed']['tracks'] as &$track) {
                        if ($track['study_plan_id'] !== $snapshot['base_plan_id']) {
                            continue;
                        }
                        foreach ($track['modules'] as &$module) {
                            if ($module['code'] === $code) {
                                $module['offerings'][] = $data['term'];
                                $snapshot['projected'][$code][] = $data['term'];
                            }
                        }
                        unset($module);
                    }
                    unset($track);
                    $estimate = $planner->propose($snapshot, $version->proposal['start'], $cap);
                    return ['case' => $case, 'before' => $baseline['finish'], 'after' => $estimate['finish'],
                        'earlier' => $estimate['finish'] && (! $baseline['finish'] || $estimate['finish'] < $baseline['finish'])];
                } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface|\Illuminate\Validation\ValidationException) {
                    return ['case' => $case, 'before' => $current, 'after' => null, 'earlier' => false];
                }
            });
        }
        return view('roles.planning-impact', compact('programmes', 'rows') + ['cases' => $cases ?? null]);
    }

    public function export(Request $request, Application $application, PersonalStudyPlan $plan)
    {
        $schedule = $request->query('format') === 'xlsx' && $request->query('layout') === 'schedule';
        if ($request->user()->isOfficer()) {
            AcademicScope::officer($request->user(), 'activate');
            abort_unless($plan->status === 'approved' || $plan->published_at
                || ($schedule && $plan->id === $application->registration_plan_id), 404);
            abort_if($application->user_id && ! $application->student()->exists(), 404);
        } else {
            $this->access($request, $application);
        }
        abort_unless($plan->application_id === $application->id, 404);
        AuditLog::log($request->user()->id, 'Study plan version exported', 'Application #'.$application->id.', plan version '.$plan->version);
        $printTitle = \App\Support\StudentDownload::filename($application->name, 'Personalised Study Plan');
        if ($request->query('format') !== 'xlsx') {
            return view('roles.plan-print', compact('application', 'plan', 'printTitle'));
        }
        return AcademicExport::respond(function () use ($application, $plan, $schedule) {
            $out = fopen('php://output', 'w');
            fputcsv($out, [$application->name, $application->reference, $plan->published_at ? 'Published' : ucfirst($plan->status)], ',', '"', '');
            StudyPlanMatrix::write($out, $plan->proposal, scheduleOnly: $schedule);
            fclose($out);
        }, $printTitle.'.xlsx', [], $schedule ? [25, 40, 12, 40, 12, 40, 12] : [12, 36, 10, 36, 10, 36, 10]);
    }

    private function access(Request $request, Application $case): void
    {
        $user = $request->user();
        abort_unless($case->student_type === 'Credit Transfer' && $user->isDeanPD() && AcademicScope::includes($user, $case->program_code)
            && ($user->isDean() || $case->assigned_pic_id === $user->id), 404);
        abort_if($case->user_id && ! $case->student()->exists(), 404);
    }

    private function approvedChanges(Application $case): \Illuminate\Support\Collection
    {
        return $case->user_id
            ? StudentPlanChangeRequest::where('student_id', $case->user_id)->where('program_code', $case->program_code)
                ->where('status', 'approved')->where('personal_study_plan_id', $case->publishedPersonalPlan()?->id)
                ->where('requested_term', '>=', now()->format('Y-m'))->with('module')->latest('id')->get()->unique('module_id')
            : collect();
    }

    private function currentInputs(Application $case, PersonalStudyPlan $plan, PersonalStudyPlanner $planner): array
    {
        $snapshot = app(PortalPlanningSnapshot::class)->build($case, $plan->assessment);
        abort_unless(hash_equals($plan->input_hash, $planner->hash($snapshot)), 422, 'Offerings, assessment or results changed. Generate a new revision.');
        return $snapshot;
    }

    private function workspacePlan(\Illuminate\Support\Collection $plans): ?PersonalStudyPlan
    {
        return $plans->first(fn ($plan) => in_array($plan->status, ['draft', 'approved'], true))
            ?? $plans->first(fn ($plan) => $plan->published_at !== null);
    }

    private function draft(Request $request, Application $case, $assessment, array $snapshot, array $proposal): void
    {
        $proposal['prepared_from_uploads'] = false;
        $version = $case->saveWorkingDraft(['exemption_assessment_id' => $assessment->id,
            'curriculum_import_id' => $assessment->plan?->curriculum_import_id,
            'input_hash' => app(PersonalStudyPlanner::class)->hash($snapshot), 'inputs' => $snapshot,
            'proposal' => $proposal, 'created_by' => $request->user()->id, 'status' => 'draft']);
        AuditLog::log($request->user()->id, 'Individual study plan draft saved', 'Application #'.$case->id.', plan version '.$version->version);
    }
}
