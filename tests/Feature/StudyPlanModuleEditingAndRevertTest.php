<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\StudyPlan;
use App\Models\Module;
use App\Models\MqaClassification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudyPlanModuleEditingAndRevertTest extends TestCase
{
    use RefreshDatabase;

    protected $deanPdUser;
    protected $studyPlan;
    protected $module;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Tests\Fixtures\PortalFixtures::class);

        $this->deanPdUser = User::where('email', 'dean@gmail.com')->first();

        $classification = MqaClassification::first();

        $this->module = Module::create([
            'module_code' => 'DIT11113',
            'module_name' => 'Principles of Computer Programming',
            'credit_hours' => 3,
            'classification_id' => $classification->id,
        ]);

        $snapshot = [
            [
                'module_code' => 'DIT11113',
                'module_name' => 'Principles of Computer Programming',
                'credit_hours' => 3,
                'semester_no' => 1
            ]
        ];

        $this->studyPlan = StudyPlan::create([
            'program_code' => 'DIT',
            'track' => 'Intake A',
            'year' => 2026,
            'is_active' => true,
            'original_matrix_snapshot' => json_encode($snapshot)
        ]);

        $this->studyPlan->modules()->attach($this->module->id, ['semester_no' => 1]);
    }

    public function test_dean_can_edit_module_sequence_and_credits_in_study_plan()
    {
        $response = $this->actingAs($this->deanPdUser)->put("/pd/study-plan/{$this->studyPlan->id}/module/{$this->module->id}", [
            'module_code' => 'DIT11113',
            'module_name' => 'Advanced Principles of Computer Programming',
            'semester_no' => 2,
            'credit_hours' => 4,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('change_diff');

        $this->assertDatabaseHas('study_plan_module', [
            'study_plan_id' => $this->studyPlan->id,
            'module_id' => $this->module->id,
            'semester_no' => 2,
        ]);

        $this->assertDatabaseHas('modules', [
            'id' => $this->module->id,
            'module_name' => 'Advanced Principles of Computer Programming',
            'credit_hours' => 4,
        ]);
    }

    public function test_dean_can_revert_study_plan_to_original_csv_baseline()
    {
        // First modify module
        $this->actingAs($this->deanPdUser)->put("/pd/study-plan/{$this->studyPlan->id}/module/{$this->module->id}", [
            'module_code' => 'DIT11113',
            'module_name' => 'Modified Title',
            'semester_no' => 3,
            'credit_hours' => 5,
        ]);

        // Revert to original CSV snapshot
        $response = $this->actingAs($this->deanPdUser)->post("/pd/study-plan/{$this->studyPlan->id}/revert");

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('study_plan_module', [
            'study_plan_id' => $this->studyPlan->id,
            'module_id' => $this->module->id,
            'semester_no' => 1,
        ]);

        $this->assertDatabaseHas('modules', [
            'id' => $this->module->id,
            'module_name' => 'Principles of Computer Programming',
            'credit_hours' => 3,
        ]);
    }
}
