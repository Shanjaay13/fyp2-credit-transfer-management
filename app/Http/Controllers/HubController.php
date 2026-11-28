<?php

namespace App\Http\Controllers;

use App\Services\HubServiceStatus;

class HubController extends Controller
{
    public function __invoke(HubServiceStatus $services)
    {
        return view('lobby', ['studyPlanStatus' => $services->check(config('services.study_plan.app_url')), 'assessmentStatus' => $services->check(config('services.plo.app_url')), 'advisingConfigured' => (bool) config('services.alo.app_url'), 'advisingStatus' => $services->check(config('services.alo.app_url'))]);
    }
}
