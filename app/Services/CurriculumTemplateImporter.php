<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\CurriculumImport;
use App\Models\IntakeCohort;
use App\Models\Module;
use App\Models\MqaClassification;
use App\Models\Program;
use App\Models\StudyPlan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CurriculumTemplateImporter
{
    public function extract(string $path, string $extension): array
    {
        $tracks = [];
        $warnings = [];
        foreach (app(CurriculumWorkbookReader::class)->read($path, $extension) as $sheet) {
            $program = '';
            $programName = '';
            $track = '';
            $header = null;
            $current = 1;
            $items = [];
            $terms = [];
            $total = null;
            $counter = 0;
            $flush = function () use (&$tracks, &$program, &$programName, &$track, &$items, &$terms, &$total, &$counter, $sheet) {
                if (! $items) {
                    return;
                }
                $tracks[] = ['sheet' => $sheet['name'], 'key' => $track, 'program_code' => $program, 'program_name' => $programName,
                    'year' => (int) substr(array_key_first($terms) ?? date('Y'), 0, 4), 'modules' => $items, 'declared_total' => $total,
                    'source_key' => $sheet['name'].'#'.$counter++];
                $items = [];
                $terms = [];
                $total = null;
            };
            foreach ($sheet['rows'] as $rn => $row) {
                $text = implode(' ', $row);
                if (preg_match('/^programme name\s*:?\s+(.+)$/i', trim($text), $match)) {
                    $programName = trim($match[1]);
                    continue;
                }
                if (preg_match('/^(?:programme|program|course)(?:\s+code)?\s*[:\-]?\s*([A-Z][A-Z0-9_-]{1,19})\s*$/i', trim($text), $pc)) {
                    $program = strtoupper($pc[1]);

                    continue;
                }
                if (preg_match('/\bINTAKE\s+([A-Z0-9_-]+)\b/i', $text, $m) && ! preg_match('/module code/i', $text)) {
                    $duplicates = array_filter(array_count_values(array_filter(array_map('strtoupper', array_column($items, 'code')))), fn ($count) => $count > 1);
                    foreach (array_keys($duplicates) as $code) {
                        $warnings[] = $sheet['name'].': duplicate module code '.$code.' requires review.';
                    }
                    if ($items) {
                        $flush();
                    }
                    $track = strtoupper($m[1]);
                    $header = null;
                    $current = 1;
                    $first = trim($row[0] ?? '');
                    if (preg_match('/^[A-Z][A-Z0-9_-]{1,19}$/', $first) && $first !== 'INTAKE') {
                        $program = $first;
                    }
                    if (preg_match('/(?:programme|program|course)\s*:?\s*([A-Z][A-Z0-9_-]{1,19})\b/', $text, $p)) {
                        $program = $p[1];
                    }

                    continue;
                }
                $codeCol = null;
                foreach ($row as $col => $value) {
                    if (preg_match('/^(?:module|subject|course)[ _]code$/i', trim($value))) {
                        $codeCol = $col;
                    }
                }
                if ($codeCol !== null) {
                    $header = ['semester' => max(0, $codeCol - 1), 'code' => $codeCol, 'name' => $codeCol + 1, 'credits' => $codeCol + 2, 'dates' => []];
                    foreach ($row as $col => $value) {
                        if (preg_match('/^(?:module|subject|course)[ _](?:name|title)$/i', trim($value))) {
                            $header['name'] = $col;
                        }
                        if (preg_match('/credit[ _]*(?:value|hours?|s)?/i', trim($value))) {
                            $header['credits'] = $col;
                        }
                        if (preg_match('/^(?:semester|sem|position)$/i', trim($value))) {
                            $header['semester'] = $col;
                        }
                        if ($date = $this->term($value)) {
                            $header['dates'][$col] = $date;
                        }
                        if (preg_match('/offered|offerings/i', $value)) {
                            $header['offerings'] = $col;
                        }
                        if (preg_match('/prerequis/i', $value)) {
                            $header['prerequisites'] = $col;
                        }
                    }

                    continue;
                }
                if (! $header) {
                    continue;
                }
                if (preg_match('/^total\s*:?$/i', trim($row[$header['name']] ?? ''))) {
                    $total = is_numeric($row[$header['credits']] ?? null) ? (float) $row[$header['credits']] : null;

                    continue;
                }
                $code = trim($row[$header['code']] ?? '');
                $name = trim($row[$header['name']] ?? '');
                $cr = $row[$header['credits']] ?? '';
                if ($name === '' && $code === '') {
                    continue;
                }
                if (! is_numeric($cr)) {
                    if ($code || $name) {
                        $warnings[] = $sheet['name'].' row '.($rn + 1).': nonnumeric credits require correction.';
                    }
                }
                if ($name === '' || $code === '') {
                    $warnings[] = $sheet['name'].' row '.($rn + 1).': module code or name requires correction.';
                }
                $label = preg_replace('/\s+/', ' ', trim($row[$header['semester']] ?? ''));
                if (preg_match('/year\s*(\d+)\s*sem(?:ester)?\s*(\d+)/i', $label, $m)) {
                    $current = ((int) $m[1] - 1) * 3 + (int) $m[2];
                } elseif (preg_match('/sem(?:ester)?\s*(\d+)/i', $label, $m)) {
                    $current = (int) $m[1];
                } elseif (ctype_digit($label) && (int) $label > 0 && (int) $label <= 30) {
                    $current = (int) $label;
                } elseif ($label !== '' && $label !== $code) {
                    $warnings[] = $sheet['name'].' row '.($rn + 1).': unrecognised semester label requires review: '.$label;
                }
                $offerings = [];
                $evidence = [];
                foreach ($header['dates'] as $col => $date) {
                    if (trim($row[$col] ?? '') !== '') {
                        $offerings[] = $date;
                        $terms[$date] = true;
                        $evidence[] = ['term' => $date, 'cohort' => trim($row[$col]), 'row' => $rn + 1, 'column' => $col + 1];
                    }
                }
                if (isset($header['offerings'])) {
                    foreach (explode(',', str_replace(';', ',', $row[$header['offerings']] ?? '')) as $v) {
                        if ($date = $this->term(trim($v))) {
                            $offerings[] = $date;
                            $terms[$date] = true;
                        }
                    }
                }
                $items[] = ['code' => $code, 'name' => $name, 'credits' => is_numeric($cr) ? (float) $cr : 0, 'semester' => $current,
                    'offerings' => implode(',', array_values(array_unique($offerings))),
                    'prerequisites' => $row[$header['prerequisites'] ?? -1] ?? '', 'classification_id' => '',
                    'source_row' => $rn + 1, 'source_label' => $label, 'offering_evidence' => $evidence];
                if (! $code || str_contains($code, '/')) {
                    $warnings[] = $sheet['name'].' row '.($rn + 1).': choose an approved module code for this elective/alternative before confirming.';
                }
            }$flush();
        }
        if (! $tracks) {
            throw ValidationException::withMessages(['file' => 'No curriculum table was recognised. Use the original XLSX or a searchable PDF/CSV with Intake, Module Code, Module Name, Credit Value and offering-date columns.']);
        }
        // A template copy is not an additional intake. Keep all sheets in extraction; disable the less complete duplicate.
        $best = [];
        foreach ($tracks as $i => $t) {
            $k = $t['program_code'].'|'.$t['key'];
            $score = array_sum(array_map(fn ($m) => count(array_filter(explode(',', $m['offerings']))), $t['modules']));
            if (! isset($best[$k]) || $score > $best[$k]['score']) {
                $best[$k] = ['index' => $i, 'score' => $score];
            }
        }
        foreach ($tracks as $i => &$t) {
            $t['enabled'] = $best[$t['program_code'].'|'.$t['key']]['index'] === $i;
            $t['cohorts'] = collect($t['modules'])->flatMap(fn ($module) => array_keys($this->cohortOfferings($module['offering_evidence'])))
                ->unique()->sort()->values()->all();
            if (! $t['enabled']) {
                $warnings[] = $t['sheet'].': duplicate intake/template copy excluded by default; confirm the selected source.';
            }
            $seq = array_values(array_unique(array_column($t['modules'], 'semester')));
            sort($seq);
            if ($seq !== range(1, max($seq))) {
                $warnings[] = $t['sheet'].': nonconsecutive semester labels ('.implode(', ', $seq).') need academic confirmation.';
            }
        }unset($t);

        return ['tracks' => $tracks, 'warnings' => array_values(array_unique($warnings)), 'method' => 'template_values_and_explicit_offering_cells'];
    }

    public function confirm(CurriculumImport $import, array $input, int $actor, string $note): void
    {
        DB::transaction(function () use ($import, $input, $actor, $note) {
            $import = CurriculumImport::lockForUpdate()->findOrFail($import->id);
            abort_unless($import->status === 'draft', 422, 'This import is already confirmed. Upload a new version to revise it.');
            $target = $import->target_study_plan_id ? StudyPlan::lockForUpdate()->findOrFail($import->target_study_plan_id) : null;
            if ($target) {
                PlanGovernance::editable($target);
                if (count(array_filter($input, fn ($t) => ! empty($t['enabled']))) !== 1) {
                    $this->fail('Select exactly one source intake for the chosen study plan.');
                }
            }
            $confirmed = [];
            $seen = [];
            $programTotals = [];
            foreach ($import->extracted['tracks'] as $i => $raw) {
                $t = $input[$i] ?? [];
                if (empty($t['enabled'])) {
                    continue;
                }
                $pc = strtoupper(trim($t['program_code'] ?? ''));
                $key = strtoupper(trim($t['key'] ?? ''));
                if (filled($raw['program_code']) && $pc !== strtoupper($raw['program_code'])) {
                    $this->fail('The source identifies '.$raw['program_code'].'. Upload that programme’s own curriculum to create its intake templates.');
                }
                if ($target && $pc !== $target->program_code) {
                    $this->fail('The receiving course must match the selected study plan.');
                }
                $targetKey = $target?->curriculum_track_key;
                if ($target && ! $targetKey && preg_match('/^Intake\s+([A-Z0-9_-]+)(?:\s|$)/i', $target->track, $match)) {
                    $targetKey = strtoupper($match[1]);
                }
                if ($targetKey && $key !== strtoupper($targetKey)) {
                    $this->fail('The source intake must match the selected study plan. Select the matching track.');
                }
                if (! preg_match('/^[A-Z][A-Z0-9_-]{1,19}$/', $pc) || ! preg_match('/^[A-Z0-9_-]{1,20}$/', $key)) {
                    $this->fail('Enter a valid programme code and intake key for every selected track.');
                }
                if (isset($seen[$pc.'|'.$key])) {
                    $this->fail('Select only one source sheet per programme/intake.');
                }$seen[$pc.'|'.$key] = true;
                if (! trim($t['program_name'] ?? '') || mb_strlen($t['program_name']) > 200) {
                    $this->fail('Enter the approved programme name (up to 200 characters).');
                }
                if (! filter_var($t['year'] ?? null, FILTER_VALIDATE_INT) || $t['year'] < 2000 || $t['year'] > 2200) {
                    $this->fail('Enter a valid curriculum year between 2000 and 2200.');
                }
                $modules = [];
                $codes = [];
                $sum = 0;
                foreach ($raw['modules'] as $j => $source) {
                    $m = $t['modules'][$j] ?? [];
                    $code = strtoupper(trim($m['code'] ?? ''));
                    $credits = $m['credits'] ?? 0;
                    if (! preg_match('/^[A-Z0-9][A-Z0-9._-]{1,29}$/', $code) || isset($codes[$code])) {
                        $this->fail('Resolve blank, alternative or duplicate module codes in '.$pc.' Intake '.$key.'.');
                    }
                    if (! is_numeric($credits) || $credits <= 0 || $credits > 30 || floor((float) $credits) != (float) $credits || ! trim($m['name'] ?? '') || mb_strlen($m['name']) > 255) {
                        $this->fail('Every module requires its approved name and a whole positive credit value (the current module catalogue uses whole credits).');
                    }
                    $semester = filter_var($m['semester'] ?? null, FILTER_VALIDATE_INT);
                    if (! $semester || $semester < 1 || $semester > 30) {
                        $this->fail('Enter a semester position between 1 and 30.');
                    }
                    if (! MqaClassification::find($m['classification_id'] ?? 0)) {
                        $this->fail('Select the correct classification for every module.');
                    }
                    $terms = [];
                    foreach (array_filter(array_map('trim', explode(',', $m['offerings'] ?? ''))) as $term) {
                        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $term)) {
                            $this->fail('Use YYYY-MM offering dates separated by commas.');
                        }$terms[] = $term;
                    }
                    $pre = array_values(array_unique(array_filter(array_map(fn ($v) => strtoupper(trim($v)), explode(',', $m['prerequisites'] ?? '')))));
                    $cohorts = $this->cohortOfferings($source['offering_evidence'] ?? [], $terms);
                    $modules[] = ['code' => $code, 'name' => trim($m['name']), 'credits' => (float) $credits, 'semester' => $semester,
                        'offerings' => array_values(array_unique($terms)), 'cohort_offerings' => $cohorts, 'prerequisites' => $pre,
                        'classification_id' => (int) $m['classification_id'], 'source' => $source];
                    $codes[$code] = true;
                    $sum += (float) $credits;
                }
                $combined = $modules;
                if ($target) {
                    foreach ($target->modules as $existing) {
                        if (! isset($codes[$existing->module_code])) {
                            $combined[] = ['code' => $existing->module_code, 'prerequisites' => $existing->pivot->prerequisites ? json_decode($existing->pivot->prerequisites, true) : ($existing->prerequisite ? [$existing->prerequisite->module_code] : [])];
                        }
                    }
                }
                $available = array_fill_keys(array_column($combined, 'code'), true);
                foreach ($combined as $m) {
                    foreach ($m['prerequisites'] as $p) {
                        if (! isset($available[$p]) || $p === $m['code']) {
                            $this->fail('Prerequisites must refer to other modules in the same track: '.$m['code']);
                        }
                    }
                }
                $this->cycles($combined);
                if ($raw['declared_total'] !== null && abs($sum - $raw['declared_total']) > .01) {
                    $this->fail('The reviewed credits do not match the source total for '.$pc.' Intake '.$key.'.');
                }
                if (isset($programTotals[$pc]) && abs($programTotals[$pc] - $sum) > .01) {
                    $this->fail('Intake tracks for the same programme must have matching total credits.');
                }$programTotals[$pc] = $sum;
                $confirmed[] = ['program_code' => $pc, 'program_name' => trim($t['program_name']), 'key' => $key, 'year' => (int) ($t['year'] ?? date('Y')), 'admission_intake' => $t['admission_intake'] ?? null, 'department' => trim($t['department'] ?? ''), 'modules' => $modules, 'source_sheet' => $raw['sheet']];
            }
            if (! $confirmed) {
                $this->fail('Select at least one curriculum track.');
            }
            foreach ($confirmed as &$t) {
                if (Program::withTrashed()->where('code', $t['program_code'])->whereNotNull('deleted_at')->exists()) {
                    $this->fail('Restore the archived programme before importing a new curriculum version.');
                }
                $program = Program::firstOrCreate(['code' => $t['program_code']], ['name' => $t['program_name'], 'level' => 'University-approved curriculum', 'department' => $t['department'], 'total_required_credits' => $programTotals[$t['program_code']], 'is_active' => true]);
                if ($t['department'] !== '' && blank($program->department)) {
                    $program->update(['department' => $t['department']]);
                }
                $plan = $target ?? StudyPlan::create(['program_code' => $t['program_code'], 'track' => 'Intake '.$t['key'].' · import '.$import->id, 'year' => $t['year'], 'is_active' => false, 'curriculum_import_id' => $import->id, 'curriculum_track_key' => $t['key'], 'admission_intake' => $t['admission_intake'], 'updated_by' => $actor]);
                foreach ($t['modules'] as &$m) {
                    if (Module::withTrashed()->where('module_code', $m['code'])->whereNotNull('deleted_at')->exists()) {
                        $this->fail('Restore archived module '.$m['code'].' before linking it to a new curriculum.');
                    }
                    $existing = Module::where('module_code', $m['code'])->first();
                    $normaliseName = fn ($name) => mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name)));
                    if ($existing && (abs((float) $existing->credit_hours - $m['credits']) > .01
                        || $normaliseName($existing->module_name) !== $normaliseName($m['name'])
                        || (int) $existing->classification_id !== (int) $m['classification_id'])) {
                        $this->fail('Existing module '.$m['code'].' has a different name, credit value or classification. Resolve the module/version with the Dean before import; existing definitions were not changed.');
                    }
                    $mod = $existing ?? Module::create(['module_code' => $m['code'], 'module_name' => $m['name'], 'credit_hours' => $m['credits'], 'classification_id' => $m['classification_id']]);
                    $linked = $target?->modules->firstWhere('id', $mod->id);
                    if ($linked && (int) $linked->pivot->semester_no !== (int) $m['semester']) {
                        $this->fail('Module '.$m['code'].' is already scheduled in another semester. Move it explicitly instead of changing it through an add-only import.');
                    }
                    if ($linked) {
                        $oldPre = $linked->pivot->prerequisites ? json_decode($linked->pivot->prerequisites, true) : ($linked->prerequisite ? [$linked->prerequisite->module_code] : []);
                        $oldTerms = $linked->pivot->offered_terms ? json_decode($linked->pivot->offered_terms, true) : [];
                        $sameSet = fn ($a, $b) => ! array_diff($a, $b) && ! array_diff($b, $a);
                        if (! $sameSet($oldPre, $m['prerequisites']) || ! $sameSet($oldTerms, $m['offerings'])) {
                            $this->fail('Module '.$m['code'].' already has different prerequisites or offerings. Review those changes separately; add-only imports preserve existing allocations.');
                        }
                        $oldCohorts = json_decode($linked->pivot->cohort_offerings ?? '[]', true);
                        if ($m['cohort_offerings'] && $oldCohorts !== $m['cohort_offerings']) {
                            $this->fail('Module '.$m['code'].' already exists with different cohort placements. Import as a new curriculum version.');
                        }
                    } else {
                        $plan->linkModule($mod->id, ['semester_no' => $m['semester'], 'prerequisites' => $m['prerequisites'],
                            'offered_terms' => $m['offerings'], 'cohort_offerings' => $m['cohort_offerings']]);
                    }
                    $m['module_id'] = $mod->id;
                }unset($m);
                $admissionTerms = collect($t['modules'])->flatMap(fn ($module) => array_keys($module['cohort_offerings']))->unique()->sort()->values();
                $t['admission_terms'] = $admissionTerms->all();
                foreach ($admissionTerms as $term) {
                    [$year, $month] = explode('-', $term);
                    $monthName = ['01' => 'January', '05' => 'May', '09' => 'September'][$month];
                    if (! IntakeCohort::withoutGlobalScopes()->where('year', (int) $year)->whereLike('intake_month', substr($monthName, 0, 3).'%')->exists()) {
                        IntakeCohort::withoutGlobalScopes()->firstOrCreate(['code' => strtoupper(substr($monthName, 0, 3)).'-'.$year], [
                            'name' => "$monthName $year", 'year' => (int) $year, 'intake_month' => $monthName, 'is_active' => true,
                        ]);
                    }
                }
                $t['study_plan_id'] = $plan->id;
            }unset($t);
            $import->update(['confirmed' => ['tracks' => $confirmed, 'warnings' => $import->extracted['warnings']], 'status' => 'approved', 'approved_by' => $actor, 'approved_at' => now(), 'review_note' => $note]);
            AuditLog::log($actor, $target ? 'Modules added from reviewed document' : 'Curriculum import confirmed', 'Import #'.$import->id.'; '.count($confirmed).' programme intake tracks.');
        });
    }

    private function cycles(array $modules): void
    {
        $map = array_column($modules, 'prerequisites', 'code');
        $done = [];
        $active = [];
        $visit = function ($code) use (&$visit, &$done, &$active, $map) {
            if (isset($active[$code])) {
                $this->fail('A prerequisite cycle was found at '.$code);
            }if (isset($done[$code])) {
                return;
            }$active[$code] = true;
            foreach ($map[$code] ?? [] as $p) {
                $visit($p);
            }unset($active[$code]);
            $done[$code] = true;
        };
        foreach (array_keys($map) as $code) {
            $visit($code);
        }
    }

    private function cohortOfferings(array $evidence, ?array $approvedTerms = null): array
    {
        $cohorts = [];
        foreach ($evidence as $entry) {
            if ($approvedTerms !== null && ! in_array($entry['term'], $approvedTerms, true)) {
                continue;
            }
            foreach (preg_split('/[\s,\/;]+/', strtoupper($entry['cohort']), -1, PREG_SPLIT_NO_EMPTY) as $label) {
                if (! preg_match('/^([JMS])(\d{2}|\d{4})$/', $label, $match)) {
                    continue;
                }
                $month = ['J' => '01', 'M' => '05', 'S' => '09'][$match[1]];
                $year = strlen($match[2]) === 2 ? '20'.$match[2] : $match[2];
                $cohort = $year.'-'.$month;
                if ($entry['term'] >= $cohort) {
                    $cohorts[$cohort][] = $entry['term'];
                }
            }
        }
        ksort($cohorts);
        foreach ($cohorts as &$terms) {
            $terms = array_values(array_unique($terms));
            sort($terms);
        }

        return $cohorts;
    }

    private function term(string $s): ?string
    {
        $s = trim($s);
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])(?:-01)?$/', $s)) {
            return substr($s, 0, 7);
        }
        if (preg_match('/^(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)[-\s](\d{2}|\d{4})$/i', $s, $m)) {
            $month = array_search(strtolower($m[1]), ['jan', 'feb', 'mar', 'apr', 'may', 'jun', 'jul', 'aug', 'sep', 'oct', 'nov', 'dec']) + 1;

            return sprintf('%04d-%02d', strlen($m[2]) === 2 ? 2000 + (int) $m[2] : (int) $m[2], $month);
        }

        return null;
    }

    private function fail(string $s): never
    {
        throw ValidationException::withMessages(['tracks' => $s]);
    }
}
