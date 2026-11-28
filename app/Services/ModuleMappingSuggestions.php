<?php

namespace App\Services;

use App\Models\StudyPlan;

class ModuleMappingSuggestions
{
    // Transparent lexical assistance only: no external AI, inferred grades or automatic awards.
    public function suggest(StudyPlan $plan, string $title, float $credits): array
    {
        $tokens = fn ($s) => array_values(array_unique(array_filter(preg_split('/[^a-z0-9]+/', strtolower($s)), fn ($w) => strlen($w) > 2)));
        $source = $tokens($title);

        return $plan->modules->map(function ($m) use ($source, $tokens, $credits) {
            $target = $tokens($m->module_name);
            $union = count(array_unique(array_merge($source, $target)));
            $similarity = $union ? count(array_intersect($source, $target)) / $union : 0;

            return ['module_id' => $m->id, 'code' => $m->module_code, 'title' => $m->module_name, 'credits' => $m->credit_hours, 'title_similarity' => round($similarity * 100), 'credit_match' => (float) $m->credit_hours === $credits, 'explanation' => 'Shared title words only; check syllabus, learning outcomes, level, credits and the approved grade conversion.'];
        })->filter(fn ($x) => $x['title_similarity'] > 0)->sortByDesc('title_similarity')->take(3)->values()->all();
    }
}
