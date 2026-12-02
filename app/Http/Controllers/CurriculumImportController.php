<?php

namespace App\Http\Controllers;

use App\Jobs\PrepareTransferStudyPlan;

use App\Models\CurriculumImport;
use App\Models\MqaClassification;
use App\Models\Program;
use App\Models\StudyPlan;
use App\Services\CurriculumTemplateImporter;
use App\Services\AcademicScope;
use App\Models\IntakeCohort;
use App\Models\AuditLog;
use App\Services\PlanGovernance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class CurriculumImportController extends Controller
{
    private function access(?CurriculumImport $record = null): void
    {
        $actor = auth()->user();
        abort_unless($actor->isAdmin() || ($actor->isDeanPD() && $actor->can_import_academic_data), 403);
        if ($record && ! $actor->isAdmin()) {
            abort_unless($record->created_by === $actor->id, 404);
            foreach ($record->confirmed['tracks'] ?? [] as $track) {
                abort_unless(AcademicScope::includes($actor, $track['program_code']), 404);
            }
        }
    }

    public function index()
    {
        $this->access();
        $imports = CurriculumImport::when(!auth()->user()->isAdmin(), fn ($q) => $q->where('created_by', auth()->id()))->latest('id')->paginate(12);

        return view('workflows.curricula', compact('imports'));
    }

    public function store(Request $r, CurriculumTemplateImporter $parser)
    {
        $this->access();
        $field = $r->hasFile('matrix_file') ? 'matrix_file' : 'file';
        $r->validate([$field => 'required|file|mimes:xlsx,csv,txt,pdf|max:10240']);
        $r->validate(['target_study_plan_id' => 'nullable|integer|exists:study_plans,id']);
        $target = $r->filled('target_study_plan_id') ? StudyPlan::findOrFail($r->target_study_plan_id) : null;
        if ($target) {
            abort_unless(AcademicScope::includes($r->user(), $target->program_code), 404);
            PlanGovernance::assertEditable($target);
        }
        $f = $r->file($field);
        $payload = $parser->extract($f->getRealPath(), $f->getClientOriginalExtension());
        if ($target) {
            foreach ($payload['tracks'] as &$track) {
                if ($track['program_code'] && strtoupper($track['program_code']) !== strtoupper($target->program_code)) {
                    throw ValidationException::withMessages(['file' => 'The document identifies a different course. Choose its matching study plan; no modules were changed.']);
                }$track['program_code'] = $target->program_code;
                $track['program_name'] = Program::where('code', $target->program_code)->value('name') ?? $target->program_code;
            }unset($track);
        }
        $path = $f->store('curriculum-imports', 'local');
        abort_unless($path, 503, 'The source file could not be stored.');
        try {
            $import = CurriculumImport::create(['original_name' => $f->getClientOriginalName(), 'path' => $path, 'source_hash' => hash_file('sha256', $f->getRealPath()), 'extracted' => $payload, 'created_by' => $r->user()->id, 'target_study_plan_id' => $target?->id]);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }

        AuditLog::log($r->user()->id, 'Academic import source uploaded', 'Curriculum import #'.$import->id);
        return redirect()->route('curricula.show', $import);
    }

    public function show(CurriculumImport $curriculum)
    {
        $this->access($curriculum);
        $classifications = MqaClassification::orderBy('name')->get();

        $intakes = IntakeCohort::where('is_active', true)->latest('year')->get();
        $differences = [];
        foreach ($curriculum->extracted['tracks'] as $index => $track) {
            if (! $track['program_code'] || ! AcademicScope::includes(auth()->user(), $track['program_code'])) {
                continue;
            }
            $previous = StudyPlan::where('program_code', $track['program_code'])->where('curriculum_track_key', $track['key'])
                ->where('publication_status', 'published')->latest('id')->with('modules.prerequisite')->first();
            $prior = $previous?->modules->keyBy('module_code') ?? collect();
            foreach ($track['modules'] as $row) {
                if (! $row['code']) {
                    continue;
                }
                $module = $prior->get($row['code']);
                if (! $module) {
                    $differences[$index][] = $row['code'].' · added';
                } elseif ((float) $module->credit_hours !== (float) $row['credits']
                    || (int) $module->pivot->semester_no !== (int) $row['semester']
                    || implode(',', json_decode($module->pivot->offered_terms ?? '[]', true)) !== $row['offerings']
                    || implode(',', json_decode($module->pivot->prerequisites ?? 'null', true) ?? array_filter([$module->prerequisite?->module_code])) !== ($row['prerequisites'] ?? '')) {
                    $differences[$index][] = $row['code'].' · placement, credit, offering or prerequisite changed';
                }
            }
            foreach ($prior->keys()->diff(array_column($track['modules'], 'code')) as $code) {
                $differences[$index][] = $code.' · absent in the new version';
            }
        }

        return view('workflows.curriculum-review', compact('curriculum', 'classifications', 'intakes', 'differences'));
    }

    public function download(CurriculumImport $curriculum)
    {
        $this->access($curriculum);
        $disk = Storage::disk('local');
        abort_unless($disk->fileExists($curriculum->path), 404);
        AuditLog::log(auth()->id(), 'Curriculum source accessed', 'Curriculum import #'.$curriculum->id);
        $headers = ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff'];
        if (request()->boolean('preview')) {
            abort_unless($disk->mimeType($curriculum->path) === 'application/pdf', 422);

            return response()->file($disk->path($curriculum->path), $headers + ['Content-Type' => 'application/pdf']);
        }

        return $disk->download($curriculum->path, $curriculum->original_name, $headers);
    }

    public function confirm(Request $r, CurriculumImport $curriculum, CurriculumTemplateImporter $parser)
    {
        $this->access($curriculum);
        $d = $r->validate(['tracks' => 'required|array|max:30', 'review_note' => 'required|string|max:4000', 'confirmed' => 'required|accepted', 'prerequisites_confirmed' => 'required|accepted']);
        foreach ($d['tracks'] as &$track) {
            if (! is_array($track) || empty($track['enabled'])) {
                continue;
            }
            $code = strtoupper(trim((string) ($track['program_code'] ?? '')));
            abort_unless($r->user()->isAdmin() || AcademicScope::includes($r->user(), $code), 403);
            if (! $r->user()->isAdmin()) {
                unset($track['department']);
            } else {
                validator($track, ['department' => 'nullable|string|max:255'])->validate();
            }
            if (! empty($track['admission_intake'])) {
                $cohort = IntakeCohort::where('code', $track['admission_intake'])->where('is_active', true)->firstOrFail();
                $track['year'] = $cohort->year;
            }
        }
        unset($track);
        $parser->confirm($curriculum, $d['tracks'], $r->user()->id, $d['review_note']);
        $programmes = collect($d['tracks'])->filter(fn ($track) => is_array($track) && ! empty($track['enabled']))
            ->map(fn ($track) => strtoupper(trim($track['program_code'] ?? '')))->filter()->unique()->values()->all();
        PrepareTransferStudyPlan::refreshProgrammesAfterResponse($programmes, $r->user()->id);

        return redirect()->route('curricula.show', $curriculum)->with('success', $curriculum->target_study_plan_id ? 'Reviewed modules added to the selected draft. Existing module allocations were preserved.' : 'Curriculum tracks and confirmed semester offerings saved as a new version.');
    }
}
