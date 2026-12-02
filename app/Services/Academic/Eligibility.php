<?php

namespace App\Services\Academic;

use App\Models\Application;
use App\Models\CreditPolicy;
use App\Models\ExemptionAssessment;
use App\Models\ExemptionAssessmentRow;
use Illuminate\Validation\ValidationException;

class Eligibility
{
    public static function fail(string $message): never
    {
        throw ValidationException::withMessages(['academic_policy' => $message]);
    }

    public static function rows(array $rows, float $factor = 1): void
    {
        $sources = [];
        foreach ($rows as $row) {
            if ($row['decision'] !== 'recommend') {
                continue;
            }
            $components = ExemptionAssessmentRow::sources($row);
            $composite = count($components) > 1;
            $combinedBudget = 0;
            $codes = [];
            foreach ($components as $source) {
                if (in_array(strtoupper(trim($source['source_grade'])), ['F', 'FAIL', 'FAILED', 'D', 'E', 'U', 'UNSATISFACTORY'], true)) {
                    self::fail('A failing or ineligible source grade cannot support an exemption. Resolve the original result first.');
                }
                $key = strtoupper(preg_replace('/\s+/', '', trim($source['source_code'])));
                $budget = (float) $source['source_credits'] * $factor;
                if (isset($codes[$key]) || (isset($sources[$key]) && ($sources[$key]['composite'] || $composite))) {
                    self::fail('Source '.$key.' is already used in a combined mapping and cannot be counted again.');
                }
                if (isset($sources[$key]) && abs($sources[$key]['budget'] - $budget) > .001) {
                    self::fail('The same source module has conflicting credit values.');
                }
                $codes[$key] = true;
                $sources[$key] ??= ['budget' => $budget, 'used' => 0, 'composite' => $composite];
                $sources[$key]['used'] += $composite ? 0 : (float) $row['exempted_credits'];
                $combinedBudget += $budget;
            }
            if ($composite && (float) $row['exempted_credits'] > $combinedBudget + .001) {
                self::fail('The requested exemption exceeds the combined converted credits of its source modules.');
            }
        }
        foreach ($sources as $key => $source) {
            if ($source['used'] > $source['budget'] + .001) {
                self::fail('Source '.$key.' is allocated beyond its approved converted credit value. Use a documented composite assessment or correct the credit allocation.');
            }
        }
    }

    public function policyFor(Application $application): ?CreditPolicy
    {
        return CreditPolicy::where('program_code', $application->program_code)->where(fn ($q) => $q->whereNull('cohort')->orWhere('cohort', $application->intake))->orderByRaw('cohort IS NULL')->latest('version')->first();
    }

    public function check(ExemptionAssessment $a, array $checks = [], bool $allowPending = false): array
    {
        $app = $a->application;
        $p = $this->policyFor($app);
        if (! $p) {
            self::fail('The Dean must configure an approved credit policy for this course and cohort before academic approval. No university limits have been assumed.');
        }
        $r = $p->rules;
        $rows = $a->rows->map(fn ($row) => $row->toArray())->all();
        self::rows($rows, (float) ($r['conversion_factor'] ?? 1));
        foreach (['recognition', 'equivalence', 'grade_scale', 'source_status'] as $field) {
            if (empty($checks[$field])) {
                self::fail('Confirm recognition, curriculum equivalence, original grading scale and previous-study eligibility against the source documents.');
            }
        }
        if (! in_array($checks['transfer_type'] ?? '', $r['transfer_types'] ?? [], true)) {
            self::fail('This policy does not authorise the selected transfer category.');
        }
        if ($a->prior_study_status === 'withdrawn' && empty($r['allow_withdrawn'])) {
            self::fail('Withdrawn study requires a specific policy authorisation; this policy does not allow it.');
        }
        if ($a->rows->contains(fn ($row) => $row->decision === 'recommend' && $row->credit_kind !== 'credit')) {
            self::fail('Non-credit waivers do not award credits. Confirm an approved replacement curriculum through an amendment before academic approval; unresolved credit types cannot be approved.');
        }
        $total = (float) $a->plan->requiredCreditTotal();
        $awarded = 0;
        foreach ($a->rows as $row) {
            if ($row->decision === 'clarify' && ! $allowPending) {
                self::fail('Resolve all clarification rows before approval.');
            }if ($row->decision !== 'recommend') {
                continue;
            }
            foreach (ExemptionAssessmentRow::sources($row->toArray()) as $source) {
                if (! in_array(strtoupper(trim($source['source_grade'])), $r['passing_grades'], true)) {
                    self::fail('Source grade '.$source['source_grade'].' for '.$source['source_code'].' is not authorised by this policy.');
                }
            }
            if (in_array($row->module->module_code, $r['excluded_modules'] ?? [], true)) {
                self::fail('The policy excludes '.$row->module->module_code.' from credit transfer.');
            }$awarded += (float) $row->exempted_credits;
        }
        if ($awarded > $total * (float) $r['maximum_percent'] / 100 + .001 || $total - $awarded < (float) $r['residency_credits'] - .001) {
            self::fail('Recommended credits exceed this policy’s transfer limit or minimum residency requirement.');
        }
        if (! empty($r['maximum_age_years']) && (! $a->study_to || $a->study_to < now()->subYears((int) $r['maximum_age_years'])->format('Y-m'))) {
            self::fail('The previous study exceeds the approved age limit or its completion date is missing.');
        }

        return ['id' => $p->id, 'version' => $p->version, 'reference' => $p->authority_reference, 'rules' => $r, 'checks' => $checks];
    }
}
