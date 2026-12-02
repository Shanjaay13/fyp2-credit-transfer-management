<?php

namespace App\Http\Controllers;

use App\Jobs\PrepareTransferStudyPlan;

use App\Models\AuditLog;
use App\Models\IntakeCohort;
use App\Models\Module;
use App\Models\MqaClassification;
use App\Models\Program;
use App\Models\StudyPlan;
use App\Models\User;
use App\Services\AcademicExport;
use App\Services\AcademicScope;
use App\Services\IntakeRotation;
use App\Services\PlanGovernance;
use App\Services\StudentPlanProgress;
use App\Services\StudentPerformance;
use App\Services\StudyPlanComparison;
use App\Services\StudyPlanReviewReasons;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RoleStudyController extends Controller
{
    public function templates(Request $request)
    {
        $filters = $request->validate(['programme' => 'nullable|string|max:50', 'intake' => 'nullable|string|max:50',
            'track' => 'nullable|string|max:100', 'status' => 'nullable|in:draft,approved,published']);
        $programmes = AcademicScope::programmes($request->user())->orderBy('name')->get();
        $scope = StudyPlan::whereIn('program_code', $programmes->pluck('code'));
        $tracks = (clone $scope)->select('track')->distinct()->orderBy('track')->pluck('track');
        $query = $scope->withCount('modules')
            ->when($filters['programme'] ?? null, fn ($q, $value) => $q->where('program_code', $value))
            ->when($filters['track'] ?? null, fn ($q, $value) => $q->where('track', $value))
            ->when($filters['status'] ?? null, fn ($q, $value) => $q->where('publication_status', $value))
            ->latest('year')->latest('id');
        if ($intake = $filters['intake'] ?? null) {
            $term = app(IntakeRotation::class)->cohortTerm($intake);
            $matching = $query->where(fn ($q) => $q->where('admission_intake', $intake)->orWhereNull('admission_intake'))
                ->with('modules')->get()->filter(fn ($plan) => $plan->admission_intake === $intake
                    || ($term && in_array($term, $plan->scheduledAdmissionTerms(), true)))->values();
            $page = LengthAwarePaginator::resolveCurrentPage();
            $templates = new LengthAwarePaginator($matching->forPage($page, 20), $matching->count(), 20, $page, ['path' => $request->url()]);
        } else {
            $templates = $query->paginate(20);
        }
        return view('roles.templates', ['templates' => $templates->withQueryString(), 'programmes' => $programmes, 'tracks' => $tracks, 'filters' => $filters,
            'intakes' => IntakeCohort::latest('year')->get(), 'offeringProgrammes' => Program::where('is_active', true)->orderBy('name')->get()]);
    }

    public function template(Request $request, StudyPlan $template)
    {
        $this->check($request, $template);
        $template->load('modules.prerequisite');
        return view('roles.template', ['template' => $template, 'intakes' => IntakeCohort::latest('year')->get(),
            'classifications' => MqaClassification::orderBy('name')->get(),
            'modules' => $this->availableModules($template),
            'editor' => User::withTrashed()->find($template->updated_by),
            'mappingEvidence' => DB::table('module_mapping_evidence')
                ->where('study_plan_id', $template->id)->get()->keyBy('module_id')]);
    }

    public function saveMappingEvidence(Request $request, StudyPlan $template, Module $module)
    {
        abort_unless($request->user()->isDean(), 403);
        $this->check($request, $template);
        $data = $request->validateWithBag('mappingEvidence', [
            'outline' => 'nullable|required_without:learning_outcomes|string|max:4000',
            'learning_outcomes' => 'nullable|required_without:outline|string|max:4000',
            'source_reference' => 'required|string|max:255',
        ]);

        DB::transaction(function () use ($request, $template, $module, $data) {
            $plan = StudyPlan::lockForUpdate()->findOrFail($template->id);
            $this->check($request, $plan);
            $plan->modules()->findOrFail($module->id);
            DB::table('module_mapping_evidence')->upsert([[
                'study_plan_id' => $plan->id, 'module_id' => $module->id,
                'outline' => $data['outline'] ?? null, 'learning_outcomes' => $data['learning_outcomes'] ?? null,
                'source_reference' => $data['source_reference'], 'updated_by' => $request->user()->id,
                'created_at' => now(), 'updated_at' => now(),
            ]], ['study_plan_id', 'module_id'], ['outline', 'learning_outcomes', 'source_reference', 'updated_by', 'updated_at']);
            AuditLog::log($request->user()->id, 'Module matching evidence updated',
                'Study plan #'.$plan->id.', module '.$module->module_code);
        });

        return redirect()->route('portal.templates.show', [$template, 'evidence' => $module->id])
            ->withFragment('module-evidence-'.$module->id)->with('success', 'Module matching evidence saved.');
    }

    public function placeModule(Request $request, StudyPlan $template)
    {
        $this->check($request, $template);
        $data = $request->validate(['module_id' => 'required|integer', 'semester' => 'required|integer|between:1,9']);
        $result = DB::transaction(function () use ($request, $template, $data) {
            $plan = StudyPlan::lockForUpdate()->findOrFail($template->id);
            $this->check($request, $plan);
            PlanGovernance::assertEditable($plan);
            $existing = $plan->modules()->find($data['module_id']);
            $module = $existing ?? Module::whereHas('studyPlans', fn ($q) => $q->where('program_code', $plan->program_code))->findOrFail($data['module_id']);
            if ((int) $existing?->pivot->semester_no === (int) $data['semester']) {
                return ['message' => $module->module_code.' is already in semester '.$data['semester'].'.'];
            }
            $previous = $this->templateModule($plan, $module->id)->first();
            $placement = ['semester_no' => $data['semester']];
            if (! $existing) {
                $placement += ['prerequisites' => array_values(array_filter([$module->prerequisite?->module_code])),
                    'offered_terms' => [], 'cohort_offerings' => []];
            }
            $plan->linkModule($module->id, $placement);
            $plan->update(['updated_by' => $request->user()->id]);
            $audit = AuditLog::log($request->user()->id, 'Intake template module placed',
                'Study plan #'.$plan->id.', module '.$module->module_code,
                changes: ['semester_no' => ['before' => $existing?->pivot->semester_no, 'after' => (int) $data['semester']]]);
            $label = $module->module_code.' · '.$module->module_name;
            $message = $existing
                ? $label.' moved from semester '.$existing->pivot->semester_no.' to semester '.$data['semester'].'.'
                : $label.' added to semester '.$data['semester'].'.';

            return $request->expectsJson() ? [
                'message' => $message,
                'undo' => Crypt::encryptString(json_encode([
                    'actor' => $request->user()->id, 'plan' => $plan->id, 'module' => $module->id,
                    'audit' => $audit->id, 'previous' => $previous,
                ], JSON_THROW_ON_ERROR)),
                'grid' => $this->placementGrid($plan),
            ] : ['message' => $message];
        });

        return $request->expectsJson() ? response()->json($result)
            : redirect(route('portal.templates.show', $template).'#template-grid')->with('success', $result['message']);
    }

    public function undoPlacement(Request $request, StudyPlan $template)
    {
        $this->check($request, $template);
        $data = $request->validate(['undo' => 'required|string|max:20000']);
        try {
            $change = json_decode(Crypt::decryptString($data['undo']), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            abort(422, 'This undo request is no longer valid.');
        }
        abort_unless($change['actor'] === $request->user()->id && $change['plan'] === $template->id, 403);
        return response()->json(DB::transaction(function () use ($request, $template, $change) {
            $plan = StudyPlan::lockForUpdate()->findOrFail($template->id);
            $this->check($request, $plan);
            PlanGovernance::assertEditable($plan);
            $prefix = 'Study plan #'.$plan->id;
            $latest = AuditLog::where(fn ($q) => $q->where('description', $prefix)->orWhereLike('description', $prefix.',%'))
                ->latest('id')->value('id');
            abort_unless((int) $latest === $change['audit'], 409, 'This template changed after the placement. Refresh to see the latest version.');

            $module = $plan->modules()->findOrFail($change['module']);
            $previous = $change['previous'];
            if ($previous) {
                PlanGovernance::editable($plan);
                $this->templateModule($plan, $module->id)->update(\Illuminate\Support\Arr::except($previous, ['study_plan_id', 'module_id']));
            } else {
                $plan->unlinkModule($module->id);
            }
            $plan->update(['updated_by' => $request->user()->id]);
            $semester = $previous && $previous['deleted_at'] === null ? $previous['semester_no'] : null;
            AuditLog::log($request->user()->id, 'Intake template placement undone', $prefix.', module '.$module->module_code,
                changes: ['semester_no' => ['before' => $module->pivot->semester_no, 'after' => $semester]]);

            return ['message' => $module->module_code.($semester ? ' restored to semester '.$semester.'.' : ' removed from this draft.'), 'grid' => $this->placementGrid($plan)];
        }));
    }

    private function templateModule(StudyPlan $plan, int $moduleId)
    {
        return DB::table('study_plan_module')->where('study_plan_id', $plan->id)->where('module_id', $moduleId);
    }

    private function availableModules(StudyPlan $template)
    {
        return Module::whereHas('studyPlans', fn ($q) => $q->where('program_code', $template->program_code))
            ->whereNotIn('id', $template->modules->modelKeys())->orderBy('module_code')->get();
    }

    private function placementGrid(StudyPlan $template): string
    {
        $template->load('modules.prerequisite');
        return view('roles.template-grid', ['template' => $template, 'modules' => $this->availableModules($template), 'editable' => true])->render();
    }

    public function saveTemplate(Request $request, ?StudyPlan $template = null)
    {
        if ($template) {
            $this->check($request, $template);
        }
        $data = $request->validate(['programme' => $template ? 'nullable|string|max:50' : 'required|string|max:50', 'cohort' => ['required', Rule::exists('intake_cohorts', 'code')->whereNull('deleted_at')],
            'group' => ['required', 'regex:/^[A-Z0-9_-]{1,20}$/'], 'copy_semester' => 'nullable|integer|between:1,9', 'target_semester' => 'nullable|integer|between:1,9']);
        $programme = $template?->program_code ?? ($data['programme'] ?? '');
        abort_unless(AcademicScope::includes($request->user(), $programme), 404);
        $actor = $request->user();
        $duplicate = $request->routeIs('portal.templates.duplicate');
        if ($request->routeIs('portal.templates.update')) {
            PlanGovernance::assertEditable($template);
        }
        $plan = DB::transaction(function () use ($data, $template, $programme, $actor, $duplicate, $request) {
            $plan = $request->routeIs('portal.templates.update') ? StudyPlan::lockForUpdate()->findOrFail($template->id) : new StudyPlan;
            $year = IntakeCohort::where('code', $data['cohort'])->value('year');
            $plan->fill(['program_code' => $programme, 'year' => $year, 'track' => 'Intake '.$data['group'],
                'curriculum_track_key' => $data['group'], 'admission_intake' => $data['cohort'], 'updated_by' => $actor->id,
                'is_active' => false, 'publication_status' => 'draft'])->save();
            if ($duplicate) {
                foreach ($template->modules as $module) {
                    $pivot = $module->pivot;
                    if (isset($data['copy_semester']) && (int) $pivot->semester_no !== (int) $data['copy_semester']) {
                        continue;
                    }
                    $plan->linkModule($module->id, ['semester_no' => $data['target_semester'] ?? $pivot->semester_no,
                        'prerequisites' => $pivot->prerequisites === null ? array_values(array_filter([$module->prerequisite?->module_code])) : json_decode($pivot->prerequisites, true),
                        'offered_terms' => []]);
                }
            }
            AuditLog::log($actor->id, $duplicate ? 'Intake template duplicated' : 'Intake template saved',
                'Study plan #'.$plan->id.($duplicate ? ' copied from #'.$template->id : ''));
            return $plan;
        });

        return redirect()->route('portal.templates.show', $plan)->with('success', 'Intake template saved.');
    }

    public function module(Request $request, StudyPlan $template)
    {
        $this->check($request, $template);
        $data = $request->validate(['code' => 'required|string|max:50', 'name' => 'required|string|max:255',
            'credits' => 'required|integer|between:1,60', 'classification_id' => 'nullable|exists:mqa_classifications,id',
            'semester' => 'required|integer|between:1,9', 'prerequisites' => 'nullable|string|max:1000', 'offerings' => 'nullable|string|max:2000']);
        $parse = fn ($value) => array_values(array_unique(array_filter(array_map('trim', explode(',', $value ?? '')))));
        $pre = $parse($data['prerequisites'] ?? null);
        $terms = $parse($data['offerings'] ?? null);
        abort_if(collect($terms)->contains(fn ($term) => ! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $term)), 422, 'Use YYYY-MM for confirmed teaching terms.');
        $code = strtoupper($data['code']);
        abort_if(in_array($code, $pre), 422, 'A module cannot require itself.');
        DB::transaction(function () use ($request, $template, $data, $terms, $pre, $code) {
            $plan = StudyPlan::lockForUpdate()->findOrFail($template->id);
            PlanGovernance::assertEditable($plan);
            $module = Module::where('module_code', $code)->first();
            $classificationId = $data['classification_id'] ?? $module?->classification_id;
            $classificationId ??= MqaClassification::firstOrCreate(['name' => 'Programme modules'], ['min_credits' => 0])->id;
            $module ??= Module::create(['module_code' => $code, 'module_name' => $data['name'],
                'credit_hours' => $data['credits'], 'classification_id' => $classificationId]);
            abort_unless($module->module_name === $data['name'] && (int) $module->credit_hours === (int) $data['credits']
                && (int) $module->classification_id === (int) $classificationId, 422, 'This code has different values in the module catalogue. Use the catalogue values.');
            $plan->linkModule($module->id, ['semester_no' => $data['semester'], 'prerequisites' => $pre, 'offered_terms' => $terms]);
            $plan->update(['updated_by' => $request->user()->id]);
            AuditLog::log($request->user()->id, 'Intake template module and offerings saved', 'Study plan #'.$plan->id.', module '.$code);
        });
        return back()->with('success', 'Module placement saved.');
    }

    public function removeModule(Request $request, StudyPlan $template, Module $module)
    {
        $this->check($request, $template);
        DB::transaction(function () use ($request, $template, $module) {
            $plan = StudyPlan::lockForUpdate()->findOrFail($template->id);
            $plan->unlinkModule($module->id);
            $plan->update(['updated_by' => $request->user()->id]);
            AuditLog::log($request->user()->id, 'Intake template module archived', 'Study plan #'.$plan->id.', module '.$module->module_code);
        });
        return back()->with('success', 'Module placement archived.');
    }

    public function templateState(Request $request, StudyPlan $template)
    {
        $this->check($request, $template);
        $publish = $request->routeIs('portal.templates.publish');
        abort_if($publish && ! $request->user()->can_publish_academic_data, 403);
        DB::transaction(function () use ($request, $template, $publish) {
            $plan = StudyPlan::lockForUpdate()->findOrFail($template->id);
            if ($publish) {
                abort_if($plan->publication_status === 'published', 422, 'This template is already published.');
                if (! $plan->curriculum_import_id) {
                    PlanGovernance::assertEditable($plan);
                }
                $modules = $plan->modules()->with('prerequisite')->get();
                abort_if($modules->isEmpty(), 422, 'Add subjects before publishing.');
                $expected = $plan->requiredCreditTotal();
                $scheduled = (int) $modules->sum('credit_hours');
                if ($expected > 0 && $scheduled !== $expected) {
                    throw ValidationException::withMessages(['template' => "This template schedules {$scheduled} of {$expected} required credits. Check the module placements before publishing."]);
                }
                $semester = $modules->mapWithKeys(fn ($module) => [$module->module_code => $module->pivot->semester_no]);
                foreach ($modules as $module) {
                    $codes = $module->pivot->prerequisites === null ? array_filter([$module->prerequisite?->module_code]) : json_decode($module->pivot->prerequisites, true);
                    foreach ($codes as $code) {
                        abort_unless($semester->has($code) && $semester[$code] < $module->pivot->semester_no, 422, $code.' must be in an earlier semester than '.$module->module_code.'.');
                    }
                }
                $plan->forceFill(['is_active' => true, 'updated_by' => $request->user()->id, 'publication_status' => 'published'])->saveQuietly();
            } else {
                $plan->forceFill(['updated_by' => $request->user()->id])->save();
                $plan->delete();
            }
            AuditLog::log($request->user()->id, $publish ? 'Intake study plan published' : 'Intake study plan archived', 'Study plan #'.$plan->id);
        });
        PrepareTransferStudyPlan::refreshProgrammesAfterResponse([$template->program_code], $request->user()->id);

        return redirect()->route('portal.templates')->with('success', $publish ? 'Default plan published.' : 'Template archived.');
    }

    public function reports(Request $request, StudentPlanProgress $progress)
    {
        $study = $request->routeIs('portal.reports.plans');
        $filters = $request->validate(['name' => 'nullable|string|max:100', 'student_id' => 'nullable|string|max:100',
            'programme' => 'nullable|string|max:50', 'intake' => $study ? 'prohibited' : 'nullable|string|max:50', 'format' => 'nullable|in:xlsx,print']);
        $programmes = AcademicScope::programmes($request->user())->orderBy('name')->get();
        $students = User::where('role_id', 4)->whereIn('program_code', $programmes->pluck('code'))
            ->when($filters['name'] ?? null, fn ($q, $value) => $q->whereLike('name', "%{$value}%"))
            ->when($filters['student_id'] ?? null, fn ($q, $value) => $q->whereLike('student_id', "%{$value}%"))
            ->when($filters['programme'] ?? null, fn ($q, $value) => $q->where('program_code', $value))
            ->when($filters['intake'] ?? null, fn ($q, $value) => $q->where('intake_semester', $value))
            ->when($study, fn ($q) => $q->orderByRaw("CASE WHEN student_type IS NULL OR student_type = '' OR student_type = 'Normal' THEN 0 WHEN student_type = 'Credit Transfer' THEN 1 WHEN student_type = 'Exchange' THEN 2 WHEN student_type = 'International' THEN 3 ELSE 4 END")
                ->orderByRaw("CASE WHEN student_type IS NULL OR student_type = '' THEN 'Normal' ELSE student_type END"))
            ->orderBy('name')->orderBy('id');
        $title = $study ? 'Student Study Plan Master List' : 'Student Credit Completion Master List';
        $singleStudent = null;
        if (isset($filters['format'])) {
            $matches = (clone $students)->limit(2)->get(['name']);
            $singleStudent = $matches->count() === 1 ? $matches->first()->name : null;
        }
        $printTitle = $singleStudent ? \App\Support\StudentDownload::filename($singleStudent, $study ? 'Study Plan Report' : 'Credit Completion Report') : $title;
        if (($filters['format'] ?? '') === 'xlsx') {
            return AcademicExport::respond(function () use ($students, $progress, $study) {
                $file = fopen('php://output', 'w');
                fputcsv($file, ['Student', 'Student ID', 'Programme', 'Intake', 'Earned', 'Transfer', 'Total', 'Remaining', 'Plan status'], ',', '"', '');
                foreach ($students->lazy(100) as $student) {
                    $row = $progress->for($student);
                    fputcsv($file, [$student->name, $student->student_id, $student->program_code, $student->intake_semester, $row['earned'],
                        $row['transferred'], $row['counted'], $row['remaining'], $row['status']], ',', '"', '');
                    if ($study && $row['personal']) {
                        \App\Support\StudyPlanMatrix::write($file, $row['personal']->proposal);
                        fputcsv($file, [], ',', '"', '');
                    }
                }
                fclose($file);
            }, $singleStudent ? $printTitle.'.xlsx' : ($study ? 'student-study-plans.xlsx' : 'credit-completion.xlsx'), []);
        }
        $print = ($filters['format'] ?? '') === 'print';
        $records = $print ? $students->get() : $students->paginate(20)->withQueryString();
        return view('roles.reports', compact('records', 'progress', 'print', 'printTitle', 'title', 'programmes', 'study') + ['intakes' => IntakeCohort::latest('year')->get()]);
    }

    public function detail(Request $request, User $student, StudentPlanProgress $progress)
    {
        abort_unless($student->isStudent() && AcademicScope::includes($request->user(), (string) $student->program_code), 404);
        AuditLog::log($request->user()->id, 'Restricted student progress opened', 'Student #'.$student->id);
        $summary = $progress->for($student);
        return $this->studyView($request, $student, $summary, 'personal');
    }

    public function student(Request $request, StudentPlanProgress $progress)
    {
        $student = $request->user();
        $initial = $request->routeIs('student-personal-plan') ? 'personal' : 'default';
        return $this->studyView($request, $student, $progress->for($student), $initial);
    }

    public function dashboard(Request $request, StudentPlanProgress $progress, StudentPerformance $performance)
    {
        $student = $request->user();
        $summary = $progress->for($student);
        $semesters = $performance->semesters($student);
        $next = $performance->nextModules($summary);
        $source = app(\App\Services\AcademicSourceStatus::class)->get();

        return response()->view('roles.student-dashboard', compact('student', 'summary', 'semesters', 'next', 'source'))
            ->header('Cache-Control', 'private, no-store');
    }

    private function studyView(Request $request, User $student, array $summary, string $initial)
    {
        $canCompare = $student->student_type === 'Credit Transfer' || (bool) $summary['personal'];
        $mode = $request->query('plan', $initial);
        if (! $canCompare) {
            $mode = 'default';
        } elseif (! in_array($mode, ['default', 'personal', 'changes'], true)) {
            $mode = $initial;
        }

        $changes = $mode === 'changes' && $summary['personal']
            ? app(StudyPlanComparison::class)->for(
                $summary['default'], app(IntakeRotation::class)->cohortTerm((string) $student->intake_semester), $summary['personal'])
            : null;

        $reviewIssues = $mode !== 'default' && $summary['personal'] && $summary['case']
            ? app(StudyPlanReviewReasons::class)->for($summary['case'], $summary['personal']) : [];

        return view('roles.student-study', compact('student', 'summary', 'mode', 'canCompare', 'changes', 'reviewIssues'));
    }

    public function rules(Request $request, Program $programme)
    {
        abort_unless(AcademicScope::includes($request->user(), $programme->code) && $request->user()->can_publish_academic_data, 404);
        $data = $request->validate(['max_credits' => 'nullable|integer|between:1,60',
            'cross_cohort' => 'sometimes|boolean', 'allow_projected' => 'sometimes|boolean', 'external_prerequisites' => 'sometimes|boolean',
            'confirmed_through' => 'nullable|date_format:Y-m', 'cross_programmes' => 'nullable|array|max:30',
            'cross_programmes.*' => [Rule::exists('programs', 'code')->whereNull('deleted_at')->where('is_active', true)],
            'minimum_prior_credits' => 'nullable|string|max:2000', 'special_rules' => 'nullable|string|max:2000']);
        $minimums = [];
        foreach (preg_split('/[\r\n,]+/', $data['minimum_prior_credits'] ?? '', -1, PREG_SPLIT_NO_EMPTY) as $line) {
            abort_unless(preg_match('/^\s*([A-Za-z0-9_-]+)\s*=\s*(\d{1,3})\s*$/', $line, $match), 422, 'Enter a module rule as CODE=minimum credits.');
            $code = strtoupper($match[1]);
            abort_unless(Module::where('module_code', $code)->whereHas('studyPlans', fn ($q) => $q->where('program_code', $programme->code))->exists(),
                422, $code.' is not in a template for this programme.');
            $minimums[$code] = (int) $match[2];
        }
        $limit = isset($data['max_credits']) ? ['max_credits' => (int) $data['max_credits']] : [];
        $programme->forceFill(['planning_rules' => $limit + [
            'cross_cohort' => $request->boolean('cross_cohort'),
            'allow_projected' => $request->boolean('allow_projected'), 'cross_programmes' => array_values(array_diff($data['cross_programmes'] ?? [], [$programme->code])), 'confirmed_through' => $data['confirmed_through'] ?? null,
            'external_prerequisites' => $request->boolean('external_prerequisites'), 'minimum_prior_credits' => $minimums, 'special_rules' => $data['special_rules'] ?? null,
        ]])->save();
        AuditLog::log($request->user()->id, 'Programme planning rules updated', 'Programme '.$programme->code);
        PrepareTransferStudyPlan::refreshProgrammesAfterResponse([$programme->code], $request->user()->id);
        return back()->with('success', 'Planning rules saved.');
    }

    private function check(Request $request, StudyPlan $template): void
    {
        abort_unless(AcademicScope::includes($request->user(), $template->program_code), 404);
    }
}
