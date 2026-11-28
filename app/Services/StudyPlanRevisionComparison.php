<?php

namespace App\Services;

use App\Models\PersonalStudyPlan;

class StudyPlanRevisionComparison
{
    public function for(PersonalStudyPlan $earlier, PersonalStudyPlan $later): array
    {
        $settings = [];
        if ($earlier->exemption_assessment_id !== $later->exemption_assessment_id) {
            $settings[] = ['label' => 'Assessment version', 'from' => (string) ($earlier->assessment?->version ?? '—'),
                'to' => (string) ($later->assessment?->version ?? '—')];
        }
        foreach (['start' => 'First teaching term', 'max_credits' => 'Credits per term', 'finish' => 'Expected completion',
            'scheduled_credits' => 'Scheduled credits', 'provisional' => 'Provisional offerings'] as $key => $label) {
            $from = $earlier->proposal[$key] ?? null;
            $to = $later->proposal[$key] ?? null;
            if ($from !== $to) {
                $format = fn ($value) => match (true) {
                    is_bool($value) => $value ? 'Yes' : 'No',
                    $value === null => $key === 'finish' ? 'Unresolved' : '—',
                    default => (string) $value,
                };
                $settings[] = ['label' => $label, 'from' => $format($from), 'to' => $format($to)];
            }
        }

        $before = $this->modules($earlier->proposal);
        $after = $this->modules($later->proposal);
        $modules = [];
        $absent = ['name' => null, 'placement' => 'Outside this plan', 'track' => null, 'lock' => null];
        foreach ($before->keys()->merge($after->keys())->unique()->sort() as $code) {
            $from = $before->get($code, $absent);
            $to = $after->get($code, $absent);
            if ($from['placement'] !== $to['placement'] || $from['track'] !== $to['track'] || $from['lock'] !== $to['lock']) {
                $modules[] = ['code' => $code, 'name' => $to['name'] ?? $from['name'], 'from' => $from, 'to' => $to];
            }
        }

        return compact('settings', 'modules');
    }

    private function modules(array $proposal)
    {
        $scheduled = collect($proposal['allocations'] ?? [])->mapWithKeys(fn ($row) => [$row['code'] => [
            'name' => $row['name'] ?? null, 'placement' => $row['term'], 'track' => isset($row['offering_track']) ? (string) $row['offering_track'] : null,
            'lock' => $proposal['locked'][$row['code']] ?? null,
        ]]);
        foreach (['unallocated' => 'Unallocated', 'completed' => 'Already completed', 'exempted' => 'Exempted'] as $key => $description) {
            foreach ($proposal[$key] ?? [] as $row) {
                $code = is_array($row) ? $row['code'] : $row;
                $scheduled->put($code, ['name' => is_array($row) ? ($row['name'] ?? null) : null,
                    'placement' => $description, 'track' => null, 'lock' => null]);
            }
        }

        return $scheduled;
    }
}
