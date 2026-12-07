<?php

namespace Tests\Feature;

use App\Services\LocalPlanningAssistant;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HostedPlanningAssistantTest extends TestCase
{
    public function test_hosted_mode_sends_fixed_categories_and_falls_back_on_invalid_or_failed_responses(): void
    {
        $url = 'https://qwen.example.test/v1/chat/completions';
        config([
            'planning_assistant.enabled' => true,
            'planning_assistant.driver' => 'hosted',
            'planning_assistant.hosted.url' => $url,
            'planning_assistant.hosted.token' => 'test-token',
            'planning_assistant.hosted.model' => 'Qwen/Qwen3-8B',
        ]);
        Http::preventStrayRequests();
        Http::fake([$url => Http::sequence()
            ->push(['choices' => [['message' => ['content' => '{"order":["item_2","item_1"]}']]]])
            ->push(['choices' => [['message' => ['content' => '{"order":["item_1","item_1"]}']]]])
            ->pushStatus(429)]);

        $facts = ['summary' => 'private notes and credits', 'student-123' => ['finish' => '2027-05']];
        $assistant = app(LocalPlanningAssistant::class);
        $this->assertSame([['student-123', 'summary'], true], $assistant->order('case-123', $facts));
        $this->assertSame([['summary', 'student-123'], false], $assistant->order('case-123', $facts));
        $this->assertSame([['summary', 'student-123'], false], $assistant->order('case-123', $facts));
        Http::assertSent(fn ($request) => $request->url() === $url
            && $request->hasHeader('Authorization', 'Bearer test-token')
            && $request['model'] === 'Qwen/Qwen3-8B'
            && $request['messages'][1]['content'] === '{"item_1":"schedule summary","item_2":"schedule change"}'."\n/no_think");

        config(['planning_assistant.hosted.token' => null]);
        $this->assertSame([['summary', 'student-123'], false], $assistant->order('case-123', $facts));
        Http::assertSentCount(3);
    }

    public function test_groq_qwen_uses_json_mode_without_reasoning(): void
    {
        $url = 'https://api.groq.com/openai/v1/chat/completions';
        config([
            'planning_assistant.enabled' => true,
            'planning_assistant.driver' => 'hosted',
            'planning_assistant.hosted.url' => $url,
            'planning_assistant.hosted.token' => 'test-key',
            'planning_assistant.hosted.model' => 'qwen/qwen3.8-27b',
        ]);
        Http::preventStrayRequests();
        Http::fake([$url => Http::response([
            'choices' => [['message' => ['content' => '{"order":["item_2","item_1"]}']]],
        ])]);

        $this->artisan('portal:check-planning-ai')->assertSuccessful();
        Http::assertSent(fn ($request) => $request->url() === $url
            && $request['model'] === 'qwen/qwen3.8-27b'
            && $request['reasoning_effort'] === 'none'
            && $request['response_format'] === ['type' => 'json_object']
            && $request['max_completion_tokens'] === 512);
    }

}
