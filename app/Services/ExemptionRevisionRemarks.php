<?php

namespace App\Services;

use App\Models\ExemptionAssessment;
use App\Models\ExemptionAssessmentRow;

class ExemptionRevisionRemarks
{
    public function compare(ExemptionAssessment $current, ?ExemptionAssessment $previous): array
    {
        if (! $previous) {
            return ['Initial assessment.'];
        }

        $changes = [];
        foreach (['status' => 'Assessment status', 'intake_track' => 'Receiving intake', 'study_plan_id' => 'Receiving curriculum',
            'form_reference' => 'Form reference', 'study_from' => 'Study start', 'study_to' => 'Study end',
            'prior_study_status' => 'Prior study status', 'source_cgpa' => 'CGPA', 'remarks' => 'Reviewer remark'] as $field => $label) {
            if ((string) $current->$field !== (string) $previous->$field) {
                $changes[] = in_array($field, ['remarks', 'study_plan_id'], true) ? $label.' updated.'
                    : $label.' changed from '.($previous->$field ?: 'unrecorded').' to '.($current->$field ?: 'unrecorded').'.';
            }
        }

        $sourceKey = fn ($row) => mb_strtoupper(trim($row->source_code));
        $before = $previous->rows->groupBy($sourceKey);
        $after = $current->rows->groupBy($sourceKey);
        foreach ($before->keys()->merge($after->keys())->unique() as $code) {
            $old = $before->get($code, collect())->sortBy('module_id')->values();
            $new = $after->get($code, collect())->sortBy('module_id')->values();
            $label = ($new->first() ?? $old->first())->source_code;
            if ($old->isEmpty() || $new->isEmpty() || $old->count() !== $new->count()) {
                $changes[] = $label.($old->isEmpty() ? ' added.' : ($new->isEmpty() ? ' removed.' : ' mapping count changed from '.$old->count().' to '.$new->count().'.'));
                continue;
            }
            foreach ($new as $index => $row) {
                $prior = $old[$index];
                if ($row->module_id !== $prior->module_id) {
                    $changes[] = $label.' target changed from '.($prior->module?->module_code ?? 'unmapped').' to '.($row->module?->module_code ?? 'unmapped').'.';
                }
                if ($row->decision !== $prior->decision) {
                    $decisions = ['recommend' => 'recommended', 'decline' => 'declined', 'clarify' => 'pending clarification'];
                    $changes[] = $label.' decision changed from '.($decisions[$prior->decision] ?? $prior->decision).' to '.($decisions[$row->decision] ?? $row->decision).'.';
                }
                if ((float) $row->exempted_credits !== (float) $prior->exempted_credits) {
                    $changes[] = $label.' recommended credits changed from '.(float) $prior->exempted_credits.' to '.(float) $row->exempted_credits.'.';
                }
                if (ExemptionAssessmentRow::sources($row->toArray()) != ExemptionAssessmentRow::sources($prior->toArray())) {
                    $changes[] = $label.' source evidence updated ('.collect(ExemptionAssessmentRow::sources($row->toArray()))->pluck('source_code')->implode(' + ').').';
                }
                if ([$row->mapped_grade, $row->credit_kind, $row->rationale] !== [$prior->mapped_grade, $prior->credit_kind, $prior->rationale]) {
                    $changes[] = $label.' grade notation, recognition type or rationale updated.';
                }
            }
        }
        $credits = fn ($assessment) => (float) $assessment->rows->where('decision', 'recommend')->sum('exempted_credits');
        if ($credits($previous) !== $credits($current)) {
            $changes[] = 'Total recommended credits changed from '.$credits($previous).' to '.$credits($current).'.';
        }

        return $changes ?: ['No assessment details changed.'];
    }
}
