<?php

namespace App\Jobs;

use App\Models\Application;
use App\Services\AutomaticTransferPreparation;
use Illuminate\Foundation\Bus\Dispatchable;

class PrepareTransferStudyPlan
{
    use Dispatchable;

    public function __construct(public int $caseId, public int $actorId) {}

    public static function refreshProgrammesAfterResponse(array $programmes, int $actorId): void
    {
        if (! $programmes) {
            return;
        }

        app()->terminating(function () use ($programmes, $actorId) {
            Application::where('student_type', 'Credit Transfer')->whereIn('program_code', $programmes)
                ->whereNotNull('automatic_plan_state')->where('automatic_plan_state->status', '!=', 'approved')
                ->select('id')->chunkById(50, function ($cases) use ($actorId) {
                    foreach ($cases as $case) {
                        self::dispatchSync($case->id, $actorId);
                    }
                });
        });
    }

    public function handle(AutomaticTransferPreparation $preparation): void
    {
        $preparation->prepare($this->caseId, $this->actorId);
    }
}
