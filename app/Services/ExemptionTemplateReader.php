<?php

namespace App\Services;

use App\Models\StudyPlan;
use Illuminate\Validation\ValidationException;

class ExemptionTemplateReader
{
    public const FORM_EXTENSIONS = ['xlsx', 'csv', 'pdf'];

    public function read(string $path, string $extension, StudyPlan $plan, ?string $applicant = null): array
    {
        $normal = fn ($s) => strtolower(trim(preg_replace('/\s+/', ' ', $s)));
        $modules = $plan->modules;
        $rows = [];
        $warnings = [];
        $reference = '';
        $fields = [];
        foreach (app(CurriculumWorkbookReader::class)->read($path, $extension) as $sheet) {
            foreach ($sheet['rows'] as $rn => $row) {
                $label = strtolower(rtrim(trim(str_replace('’', "'", $row[0] ?? '')), ':'));
                $value = trim(ltrim($row[2] ?? '', ': '));
                if ($applicant !== null && $value !== '' && in_array($label, ["applicant's name", 'applicant name', 'name of applicant'], true)
                    && mb_convert_case($normal($applicant), MB_CASE_FOLD) !== mb_convert_case($normal($value), MB_CASE_FOLD)) {
                    throw ValidationException::withMessages(['document_id' => 'The name on the exemption form differs from this case. Check the applicant and upload the correct form.']);
                }
                if ($value !== '' && in_array($label, ["applicant's name", 'applicant name', 'name of applicant'], true)) {
                    $fields['applicant_present'] = true;
                }
                if (in_array($label, ['grading scale', 'original grading scale'], true) && $value !== '' && mb_strlen($value) <= 100) {
                    $fields['source_scale'] = $value;
                }
                if ($label === 'receiving programme code') {
                    $programme = strtoupper($value);
                    if ($programme !== '' && $programme !== strtoupper($plan->program_code)) {
                        throw ValidationException::withMessages(['document_id' => 'The exemption form identifies a different receiving programme.']);
                    }
                }
                if (str_contains($label, 'reference number') && $value !== '') {
                    $reference = $value;
                    if (preg_match('~/([A-Z][A-Z0-9_-]+)$~', $reference, $m) && $m[1] !== $plan->program_code) {
                        throw ValidationException::withMessages(['document_id' => 'This exemption form targets '.$m[1].', while the application targets '.$plan->program_code.'. Select the correct course-specific evidence.']);
                    }
                }
                if (in_array($label, ['year', 'study period'], true) && preg_match_all('~\b(0[1-9]|1[0-2])/(20\d{2})\b~', $value, $dates) === 2) {
                    $fields['study_from'] = $dates[2][0].'-'.$dates[1][0];
                    $fields['study_to'] = $dates[2][1].'-'.$dates[1][1];
                }
                if (in_array($label, ['status', 'completion status'], true) && in_array(strtolower($value), ['completed', 'partially completed', 'withdrawn'], true)) {
                    $fields['prior_study_status'] = str_replace(' ', '_', strtolower($value));
                }
                if (in_array($label, ['cgpa obtained', 'cgpa and scale'], true) && $value !== '' && mb_strlen($value) <= 30) {
                    $fields['source_cgpa'] = $value;
                }
                // RU form columns: A number; B receiving name; D receiving credits; E prior module; H grade; I source credits; J exempted credits; K comments.
                if (! is_numeric($row[0] ?? null) || ! trim($row[1] ?? '')) {
                    continue;
                }
                $title = trim(preg_replace('/\([^)]*\)/', '', $row[1]));
                $code = $normal($row[2] ?? '');
                if ($code === '' && preg_match('/^([A-Z0-9][A-Z0-9._-]{1,29})\s*·\s*\S/iu', trim($row[1]), $match)) {
                    $code = $normal($match[1]);
                }
                $matches = $modules->filter(fn ($m) => $code !== ''
                    ? $normal($m->module_code) === $code
                    : $normal($m->module_name) === $normal($title));
                $recommended = is_numeric($row[9] ?? null) ? (float) $row[9] : 0;
                if ($recommended <= 0) {
                    continue;
                }
                $target = $matches->count() === 1 ? $matches->first() : null;
                if (! $target) {
                    $warnings[] = $sheet['name'].' row '.($rn + 1).': receiving module needs manual matching within this programme.';
                }
                $rows[] = ['source_code' => '', 'source_title' => trim($row[4] ?? ''), 'source_credits' => is_numeric($row[8] ?? null) ? $row[8] : '', 'source_grade' => trim($row[7] ?? ''), 'source_scale' => '', 'module_id' => $target?->id ?? '', 'mapped_grade' => 'EX', 'decision' => 'recommend', 'exempted_credits' => $recommended, 'rationale' => 'Imported for review from '.$sheet['name'].' row '.($rn + 1).'. '.trim($row[10] ?? '').' Check original transcript, grade scale, source module code and any combined source rows.'];
            }
        }
        if (! $rows) {
            $message = strtolower($extension) === 'pdf'
                ? 'This PDF has no importable rows in the Raffles exemption form layout. Use a completed, verified Excel or CSV form, or enter the module mappings manually using this PDF and the transcript.'
                : 'This form has no importable exemption rows. Check that each requested module has a numbered row and a credit value greater than zero in the Exemption Credit column (J), or enter the mappings manually.';

            throw ValidationException::withMessages(['document_id' => $message]);
        }

        return ['rows' => $rows, 'form_reference' => $reference, 'warnings' => $warnings] + $fields;
    }
}
