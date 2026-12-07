<?php

namespace App\Services;

use App\Models\StudyPlan;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ModuleMappingSuggestions
{
    public function suggest(StudyPlan $plan, array $source, Collection $precedents): array
    {
        $catalogue = DB::table('module_mapping_evidence')->where('study_plan_id', $plan->id)->get()->keyBy('module_id');
        $outline = $source['source_outline'] ?? '';
        $outcomes = $source['source_outcomes'] ?? '';
        $sources = [$source, ...($source['components'] ?? [])];
        $combinedCredits = array_sum(array_column($sources, 'source_credits'));
        $candidates = $plan->modules->map(function ($module) use ($sources, $combinedCredits, $outline, $outcomes, $catalogue, $precedents) {
            $evidence = $catalogue->get($module->id);
            $title = collect($sources)->map(fn ($item) => $this->compare($item['source_title'], $module->module_name))
                ->sortByDesc('percent')->first();
            $outlineMatch = $this->compare($outline, $evidence?->outline);
            $outcomeMatch = $this->compare($outcomes, $evidence?->learning_outcomes);
            $creditMatch = abs((float) $module->credit_hours - $combinedCredits) < .001;
            $precedent = count($sources) === 1 ? $precedents->firstWhere('module_id', $module->id) : null;
            $missing = array_values(array_filter([
                blank($outline) ? 'Previous module outline excerpt' : null,
                blank($outcomes) ? 'Previous learning outcomes excerpt' : null,
                blank($evidence?->outline) ? 'Receiving module outline' : null,
                blank($evidence?->learning_outcomes) ? 'Receiving learning outcomes' : null,
            ]));
            $score = ($precedent ? 100 : 0) + .2 * ($title['percent'] ?? 0)
                + .3 * ($outlineMatch['percent'] ?? 0) + .4 * ($outcomeMatch['percent'] ?? 0) + ($creditMatch ? 10 : 0);

            return ['module_id' => $module->id, 'code' => $module->module_code, 'title' => $module->module_name,
                'credits' => $module->credit_hours, 'source_credit_total' => $combinedCredits, 'source_count' => count($sources), 'title_similarity' => $title['percent'] ?? 0, 'credit_match' => $creditMatch,
                'outline_match' => $outlineMatch, 'outcome_match' => $outcomeMatch, 'precedent' => $precedent !== null,
                'source_reference' => $evidence?->source_reference, 'missing' => $missing, 'score' => $score,
                'has_match' => $precedent || $title['terms'] || $outlineMatch['terms'] || $outcomeMatch['terms']];
        })->filter(fn ($item) => $item['has_match'])
            ->sortBy([['score', 'desc'], ['code', 'asc']])->take(5)->values();

        return $candidates->map(fn ($item) => collect($item)->except(['score', 'has_match'])->all())->all();
    }

    private function compare(?string $left, ?string $right): array
    {
        $words = fn ($text) => array_values(array_unique(array_diff(
            preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text ?? ''), -1, PREG_SPLIT_NO_EMPTY),
            ['', 'and', 'with', 'the', 'for', 'that', 'this', 'from', 'to', 'of', 'in', 'a', 'an', 'on', 'by', 'be', 'or', 'is', 'are']
        )));
        $before = $words($left);
        $after = $words($right);
        $shared = array_values(array_intersect($before, $after));
        $total = count(array_unique([...$before, ...$after]));

        return ['percent' => $before && $after ? (int) round(100 * count($shared) / $total) : null,
            'terms' => array_slice($shared, 0, 12)];
    }
}
