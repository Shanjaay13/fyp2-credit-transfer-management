<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class LocalPlanningAssistant
{
    /**
     * Ollama prioritises verified statements by ID. Laravel owns the facts and
     * the displayed wording. The request contains no names, excerpts or notes.
     */
    public function order(string $task, array $facts): array
    {
        $ids = array_keys($facts);
        if (count($ids) < 2 || ! config('planning_assistant.enabled')) {
            return [$ids, false];
        }

        try {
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
            $order = is_string($content) ? json_decode($content, true)['order'] ?? null : null;
            if (is_array($order) && array_is_list($order) && count($order) === count($ids)
                && collect($order)->every(fn ($id) => is_string($id) && in_array($id, $ids, true))
                && count(array_unique($order)) === count($ids)) {
                return [$order, true];
            }
        } catch (\Illuminate\Http\Client\ConnectionException | \JsonException) {
            // Verified results remain available when the local assistant is offline.
        }

        return [$ids, false];
    }
}
