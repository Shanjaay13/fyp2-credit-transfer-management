<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\StudyPlan;
use App\Models\Module;
use App\Models\StudentModuleOverride;
use App\Models\AcademicRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;

class StudyPlan3x3MatrixViewConsistencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Tests\Fixtures\PortalFixtures::class);
    }

    public function test_dean_student_profile_renders_3x3_matrix_format(): void
    {
        $dean = User::where('email', 'dean@gmail.com')->firstOrFail();
        $student = User::where('role_id', 4)->orderBy('id')->firstOrFail();

        $response = $this->actingAs($dean)->get("/pd/student/{$student->id}/profile");

        $response->assertStatus(200);
        $response->assertSee('Active Individualized Study Plan Layout', false);
        $response->assertSee('YEAR 1: Foundation & Core Curriculum', false);
        $response->assertSee('YEAR 2: Intermediate & Specialization Track', false);
        $response->assertSee('YEAR 3: Advanced & Capstone/Internship', false);
        $response->assertSee('matrix-sem-columns-grid', false);
        $response->assertSee('matrix-legend-bar', false);
        $response->assertSee('matrix-sem-subtotal', false);
        $response->assertSee('quickSelectSemester', false);
    }

    public function test_student_portal_dual_view_renders_3x3_matrix_format(): void
    {
        $student = User::where('role_id', 4)->orderBy('id')->firstOrFail();

        $response = $this->actingAs($student)->get('/student/dashboard?view=plan');

        $response->assertStatus(200);
        $response->assertSee('Dual-View Study Plan Access', false);
        $response->assertSee('Real / Actual Individualized Study Plan', false);
        $response->assertSee('Default Study Plan Master Baseline', false);
        $response->assertSee('YEAR 1: Foundation & Core Curriculum', false);
        $response->assertSee('YEAR 2: Intermediate & Specialization Track', false);
        $response->assertSee('YEAR 3: Advanced & Capstone/Internship', false);
        $response->assertSee('matrix-legend-bar', false);
        $response->assertSee('matrix-sem-subtotal', false);
    }

    public function test_lecturer_student_inspection_renders_3x3_matrix_format(): void
    {
        $lecturer = User::where('role_id', 3)->first();
        $student = User::where('role_id', 4)->orderBy('id')->firstOrFail();

        $response = $this->actingAs($lecturer)->get("/lecturer/student/{$student->id}");

        $response->assertStatus(200);
        $response->assertSee('Active Study Plan & Performance Trail', false);
        $response->assertSee('YEAR 1: Foundation & Core Curriculum', false);
        $response->assertSee('YEAR 2: Intermediate & Specialization Track', false);
        $response->assertSee('YEAR 3: Advanced & Capstone/Internship', false);
        $response->assertSee('matrix-legend-bar', false);
        $response->assertSee('matrix-sem-subtotal', false);
    }

    public function test_dean_student_profile_docket_shows_cgpa_gpa_retakes_and_simplified_study_plan(): void
    {
        $dean = User::where('email', 'dean@gmail.com')->firstOrFail();
        $student = User::where('role_id', 4)->orderBy('id')->firstOrFail();
        $student->update([
            'student_type' => 'Exchange',
            'credit_transfer_status' => 'pending'
        ]);

        $classification = \App\Models\MqaClassification::first();
        $newFailedModule = Module::create([
            'module_code' => 'FAIL999',
            'module_name' => 'Advanced Robotics Defect',
            'credit_hours' => 3,
            'classification_id' => $classification ? $classification->id : 1,
        ]);
        AcademicRecord::create([
            'student_id' => $student->id,
            'module_id' => $newFailedModule->id,
            'grade' => 'F',
            'grade_points' => 0.0,
            'completion_semester' => 'Jan 22',
            'is_latest_passing_attempt' => false,
        ]);

        $response = $this->actingAs($dean)->get("/pd/student/{$student->id}/profile");

        $response->assertStatus(200);
        $response->assertDontSee('Academic Evaluation & Credit Equivalence Audit', false);
        $response->assertDontSee('(3x3 Matrix)', false);
        $response->assertSee('Official Academic Standing & Performance Record', false);
        $response->assertSee('Current Cumulative GPA (CGPA)', false);
        $response->assertSee('Latest Semester GPA', false);
        $response->assertSee('Modules Pending Retake Status', false);
        $response->assertSee('Mandatory Retake', false);
        $response->assertSee('Active Individualized Study Plan', false);
        $response->assertSee('simplified-study-plan-view', false);
        $response->assertSee('Edit Study Plan Layout', false);
        $response->assertSee('customizable-study-plan-view', false);
        $response->assertSee('override-inputs-grid', false);
    }

    public function test_dean_request_info_endpoint(): void
    {
        $dean = User::where('email', 'dean@gmail.com')->firstOrFail();
        $student = User::where('role_id', 4)->orderBy('id')->firstOrFail();

        $response = $this->actingAs($dean)->postJson("/pd/student/{$student->id}/request-info", [
            'message' => 'Please provide signed articulation agreement.'
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true
        ]);

        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $student->id,
            'type' => 'info_request'
        ]);
    }
}
