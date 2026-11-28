<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\StudyPlan;
use App\Models\Module;
use App\Models\MqaClassification;
use App\Models\AcademicRecord;
use App\Services\PloSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;

class DashboardSearchAndComplianceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Tests\Fixtures\PortalFixtures::class);
    }

    public function test_global_search_queries_study_plans_and_modules_without_sql_errors(): void
    {
        $pd = User::where('role_id', 2)->first();

        // Search for a study plan track/program
        $response = $this->actingAs($pd)->getJson('/global-search?q=BAI');
        $response->assertStatus(200);
        $response->assertJsonStructure(['results']);

        // Search for a module code
        $response2 = $this->actingAs($pd)->getJson('/global-search?q=BAI11013');
        $response2->assertStatus(200);
        $response2->assertJsonStructure(['results']);
    }

    public function test_student_and_dean_summary_and_compliance_calculations(): void
    {
        $student = User::where('role_id', 4)->first();
        $dean = User::where('role_id', 2)->first();

        // Student summary view
        $response = $this->actingAs($student)->get('/summary');
        $response->assertStatus(200);

        // Dean student transcript view
        $response2 = $this->actingAs($dean)->get("/dean/student/{$student->id}/transcript");
        $response2->assertStatus(200);
    }

    public function test_plo_sync_service_executes_safely_without_undefined_variable_errors(): void
    {
        $service = app(PloSyncService::class);
        $result = $service->sync();

        $this->assertIsArray($result);
        $this->assertArrayHasKey('synced_students', $result);
        $this->assertArrayHasKey('imported_records', $result);
        $this->assertArrayHasKey('warnings', $result);
    }

    public function test_global_search_provides_valid_routes_for_all_roles_and_protects_student_privacy(): void
    {
        $officer = User::where('role_id', 5)->first();
        $admissions = User::where('role_id', 6)->first();
        $student = User::where('role_id', 4)->first();

        // 1. Officer search returns valid officer URLs (no dead '#' links)
        $officerRes = $this->actingAs($officer)->getJson('/global-search?q=BAI');
        $officerRes->assertStatus(200);
        foreach ($officerRes->json('results') as $item) {
            $this->assertNotEquals('#', $item['url']);
        }

        // 2. Admissions search returns valid admissions URLs (no dead '#' links)
        $admRes = $this->actingAs($admissions)->getJson('/global-search?q=BAI');
        $admRes->assertStatus(200);
        foreach ($admRes->json('results') as $item) {
            $this->assertNotEquals('#', $item['url']);
        }

        // 3. Student searching global search does not see other students (privacy protected)
        $studentRes = $this->actingAs($student)->getJson('/global-search?q=Shanjaay');
        $studentRes->assertStatus(200);
        $studentCategories = collect($studentRes->json('results'))->pluck('category')->all();
        $this->assertNotContains('Students', $studentCategories);
    }

    public function test_dean_and_pd_role_distinction_and_dashboard_redirection(): void
    {
        $dean = User::where('role_id', 2)->where('email', 'dean@gmail.com')->first();
        $pd = User::where('role_id', 2)->where('email', 'pd@gmail.com')->first();

        $this->assertTrue($dean->isDean());
        $this->assertFalse($dean->isPD());

        $this->assertTrue($pd->isPD());
        $this->assertFalse($pd->isDean());

        // Dean redirects to dean.dashboard
        $deanRedirect = $this->actingAs($dean)->get('/dashboard');
        $deanRedirect->assertRedirect(route('dean.dashboard'));

        // PD redirects to pd.dashboard
        $pdRedirect = $this->actingAs($pd)->get('/dashboard');
        $pdRedirect->assertRedirect(route('pd.dashboard'));
    }

    public function test_batch_approvals_dispatches_notifications_to_students(): void
    {
        $pd = User::where('role_id', 2)->where('email', 'dean@gmail.com')->first();
        $student = User::where('role_id', 4)->first();

        $response = $this->actingAs($pd)->postJson('/pd/batch-approvals', [
            'student_ids' => [$student->id],
            'action' => 'approve'
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $student->id,
            'type' => 'approval',
        ]);
    }
}
