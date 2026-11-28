<?php

namespace Tests\Feature;

use App\Services\StudyPlanBlockers;
use Tests\TestCase;

class StudyPlanBlockersTest extends TestCase
{
    public function test_it_explains_same_term_prerequisites_and_suggests_the_next_feasible_offering(): void
    {
        $snapshot = ['programme' => 'DIT', 'confirmed' => ['tracks' => [[
            'program_code' => 'DIT', 'study_plan_id' => 1,
            'modules' => [
                ['code' => 'PRE', 'credits' => 3, 'prerequisites' => [], 'offerings' => ['2027-05']],
                ['code' => 'PROJECT', 'credits' => 3, 'prerequisites' => ['PRE'], 'offerings' => ['2027-05', '2027-09']],
            ],
        ]]]];
        $plan = ['start' => '2027-01', 'max_credits' => 6, 'base_plan_id' => 1,
            'allocations' => [['code' => 'PRE', 'term' => '2027-05', 'credits' => 3]], 'completed' => [], 'exempted' => []];

        $guidance = app(StudyPlanBlockers::class)->for($snapshot, $plan, 'PROJECT', '2027-05');
        $this->assertSame('Prerequisite PRE is scheduled in 2027-05 and must be taken before 2027-05.', $guidance['reason']);
        $this->assertSame('2027-09', $guidance['available']);
        $this->assertSame('2027-09', $guidance['next_confirmed']);

        $plan['max_credits'] = 2;
        $guidance = app(StudyPlanBlockers::class)->for($snapshot, $plan, 'PROJECT');
        $this->assertSame('Its 3 credits exceed the 2-credit term limit.', $guidance['reason']);
        $this->assertNull($guidance['available']);
    }
}
