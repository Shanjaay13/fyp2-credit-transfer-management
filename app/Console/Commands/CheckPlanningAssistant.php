<?php

namespace App\Console\Commands;

use App\Services\LocalPlanningAssistant;
use Illuminate\Console\Command;

class CheckPlanningAssistant extends Command
{
    protected $signature = 'portal:check-planning-ai';

    protected $description = 'Check the local Qwen planning assistant with fictional facts';

    public function handle(LocalPlanningAssistant $assistant): int
    {
        if (! config('planning_assistant.enabled')) {
            $this->error('The planning assistant is disabled. Set LOCAL_PLANNING_AI=true in the portal .env.');

            return self::FAILURE;
        }

        [, $usedModel] = $assistant->order('revision', [
            'summary' => 'verified schedule',
            'blocker' => 'unresolved module placement',
        ]);

        $model = config('planning_assistant.model');
        if (! $usedModel) {
            $this->error("The portal received no valid response from {$model}. Check that Ollama is running and the model is installed.");

            return self::FAILURE;
        }

        $this->info("Connected to {$model}. The model returned a valid ordering of both fictional facts.");

        return self::SUCCESS;
    }
}
