<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class LocalPlanningAssistant
{
    /**
     * The planning assistant prioritises verified statements by ID. Laravel owns the facts and
     * the displayed wording. The request contains no names, excerpts or notes.
     */
    public function order(string $task, array $facts): array
    {
        $ids = array_keys($facts);
        if (count($ids) < 2 || ! config('planning_assistant.enabled')) {
            return [$ids, false];
        }

        try {
            $content = config('planning_assistant.driver') === 'hosted'
                ? $this->hostedContent($facts)
                : $this->localContent($task, $facts);
            $order = is_string($content) ? json_decode($content, true)['order'] ?? null : null;
            if (is_array($order) && array_is_list($order) && count($order) === count($ids)
                && collect($order)->every(fn ($id) => is_string($id) && in_array($id, $ids, true))
                && count(array_unique($order)) === count($ids)) {
                return [$order, true];
            }
        } catch (\Illuminate\Http\Client\ConnectionException | \JsonException) {
            // Verified results remain available when the assistant is offline.
        }

        return [$ids, false];
    }

    private function localContent(string $task, array $facts): ?string
    {
        $ids = array_keys($facts);
        $response = Http::acceptJson()->connectTimeout(2)->timeout(12)
            ->withOptions(['allow_redirects' => false, 'proxy' => ''])
            ->post('http://127.0.0.1:11434/api/chat', [
                'model' => config('planning_assistant.model'), 'stream' => false, 'think' => false,
                'options' => ['temperature' => 0, 'num_predict' => 250, 'num_ctx' => 2048],
                'format' => ['type' => 'object', 'required' => ['order'], 'additionalProperties' => false,
                    'properties' => ['order' => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => $ids]]]],
                'messages' => [
                    ['role' => 'system', 'content' => 'Prioritise verified planning facts for the requested academic review task. Return every supplied ID exactly once. Put blockers and pending decisions first, then the most important changes.'],
                    ['role' => 'user', 'content' => json_encode(['task' => $task, 'facts' => $facts], JSON_THROW_ON_ERROR)],
                ],
            ]);
        $content = $response->successful() ? $response->json('message.content') : null;

        return is_string($content) ? $content : null;
    }

    private function hostedContent(array $facts): ?string
    {
        $endpoint = config('planning_assistant.hosted.url');
        $token = config('planning_assistant.hosted.token');
        $parts = is_string($endpoint) ? parse_url($endpoint) : false;
        if (! $parts || ($parts['scheme'] ?? null) !== 'https' || empty($parts['host'])
            || (isset($parts['user']) || isset($parts['pass'])) || isset($parts['query']) || isset($parts['fragment'])
            || ! str_ends_with($parts['path'] ?? '', '/chat/completions')
            || ! is_string($token) || trim($token) === '') {
            return null;
        }

        // Only fixed categories and generated IDs cross the network boundary.
        $categories = [];
        $ids = [];
        foreach (array_keys($facts) as $id) {
            $key = 'item_'.(count($ids) + 1);
            $ids[$key] = $id;
            $categories[$key] = match ($id) {
                'summary' => 'schedule summary',
                'notes' => 'open academic review notes',
                'stale' => 'saved plan needs revalidation',
                'unallocated', 'blocker' => 'unresolved module placement',
                'projected' => 'offerings need confirmation',
                'review' => 'academic review pending',
                'publish' => 'publication pending',
                default => str_starts_with($id, 'route_') ? 'alternative route' : 'schedule change',
            };
        }

        $model = config('planning_assistant.hosted.model');
        $groqQwen = strtolower($parts['host']) === 'api.groq.com' && $model === 'qwen/qwen3.8-27b';
        $options = $groqQwen ? [
            'max_completion_tokens' => 512,
            'reasoning_effort' => 'none',
            'response_format' => ['type' => 'json_object'],
        ] : ['max_tokens' => 512];

        $response = Http::acceptJson()->withToken($token)->connectTimeout(2)->timeout(12)
            ->withOptions(['allow_redirects' => false])
            ->post($endpoint, [
                'model' => $model,
                'stream' => false,
                'temperature' => 0,
                ...$options,
                'messages' => [
                    ['role' => 'system', 'content' => 'Prioritise planning categories. Put blockers and pending decisions first. Return only a JSON object with an order array containing each supplied ID exactly once.'],
                    ['role' => 'user', 'content' => json_encode($categories, JSON_THROW_ON_ERROR).($groqQwen ? '' : "\n/no_think")],
                ],
            ]);
        $content = $response->successful() ? $response->json('choices.0.message.content') : null;
        $order = is_string($content) ? json_decode($content, true)['order'] ?? null : null;
        if (! is_array($order) || ! array_is_list($order)
            || ! collect($order)->every(fn ($id) => is_string($id) && array_key_exists($id, $ids))) {
            return null;
        }

        return json_encode(['order' => array_map(fn ($id) => $ids[$id], $order)], JSON_THROW_ON_ERROR);
    }
}
