<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Module;
use App\Models\StudyPlan;
use App\Models\MqaClassification;
use App\Models\SystemNotification;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

class AdminCurriculumAndNotificationsSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Tests\Fixtures\PortalFixtures::class);
    }

    public function test_admin_can_update_module_classification(): void
    {
        $admin = User::where('role_id', 1)->first();
        $this->assertNotNull($admin);

        $module = Module::first();
        $this->assertNotNull($module);

        $classification = MqaClassification::first();
        $this->assertNotNull($classification);

        $response = $this->actingAs($admin)->postJson("/admin/module/{$module->id}/classification", [
            'classification_id' => $classification->id,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $module->refresh();
        $this->assertEquals($classification->id, $module->classification_id);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'Updated Module Classification'
        ]);
    }

    public function test_admin_can_add_module_to_course_study_plan(): void
    {
        $admin = User::where('role_id', 1)->first();
        $studyPlan = StudyPlan::first();
        $classification = MqaClassification::first();

        $response = $this->actingAs($admin)->post("/admin/course/{$studyPlan->id}/add-module", [
            'module_code' => 'TESTAI99',
            'module_name' => 'Advanced Applied Machine Learning',
            'credit_hours' => 4,
            'classification_id' => $classification->id,
            'semester_no' => 5,
        ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('modules', [
            'module_code' => 'TESTAI99',
            'module_name' => 'Advanced Applied Machine Learning',
            'credit_hours' => 4,
        ]);

        $newModule = Module::where('module_code', 'TESTAI99')->first();
        $this->assertTrue($studyPlan->modules()->where('module_id', $newModule->id)->exists());
        $this->assertEquals(5, $studyPlan->modules()->where('module_id', $newModule->id)->first()->pivot->semester_no);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'Added Module to Course'
        ]);
    }

    public function test_admin_can_assign_role_to_any_user(): void
    {
        $admin = User::where('role_id', 1)->first();
        $student = User::where('role_id', 4)->first();
        $this->assertNotNull($student);

        // Assign lecturer role (role_id = 3)
        $response = $this->actingAs($admin)->postJson("/admin/user/{$student->id}/assign-role", [
            'role_id' => 3
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $student->refresh();
        $this->assertEquals(3, $student->role_id);

        // Revert back to student role (role_id = 4)
        $response = $this->actingAs($admin)->postJson("/admin/user/{$student->id}/assign-role", [
            'role_id' => 4
        ]);
        $response->assertStatus(200);

        $student->refresh();
        $this->assertEquals(4, $student->role_id);
    }

    public function test_lecturer_can_view_intake_study_plan_matrix(): void
    {
        $lecturer = User::where('role_id', 3)->first();
        $this->assertNotNull($lecturer);

        $studyPlan = StudyPlan::first();
        $this->assertNotNull($studyPlan);

        $response = $this->actingAs($lecturer)->get(route('lecturer.study-plan', $studyPlan->id));
        $response->assertStatus(200);
        $response->assertSee('Master Study Plan Inspection (View Only)');
        $response->assertSee('Curriculum Matrix');
        $response->assertSee($studyPlan->program_code);
        $response->assertSee($studyPlan->track);
    }

    public function test_pd_request_info_dispatches_notifications_and_audit_log(): void
    {
        $pd = User::where('role_id', 2)->first();
        $student = User::where('role_id', 4)->first();
        $this->assertNotNull($pd);
        $this->assertNotNull($student);

        $response = $this->actingAs($pd)->postJson("/pd/student/{$student->id}/request-info", [
            'message' => 'Please provide the official verified syllabus document from your previous polytechnic institution.'
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        // Student receives notification
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $student->id,
            'type' => 'info_request',
            'actor_id' => $pd->id,
        ]);

        // The reviewer receives a private receipt; no admin broadcast.
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $pd->id,
            'type' => 'info_request',
            'actor_id' => $pd->id,
        ]);

        // Audit log created
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $pd->id,
            'action' => 'Requested Application Information',
        ]);
    }

    public function test_notifications_endpoint_returns_alerts_and_confidential_feed(): void
    {
        $student = User::where('role_id', 4)->first();

        // Create a notification for the student
        SystemNotification::create([
            'user_id' => $student->id,
            'type' => 'test_alert',
            'title' => 'Test Academic Notification',
            'message' => 'Your syllabus records have been synchronized with registry.',
        ]);

        $response = $this->actingAs($student)->getJson('/notifications');
        $response->assertStatus(200);
        $response->assertJsonStructure([
            'unread_count',
            'notifications' => [
                '*' => ['id', 'title', 'message', 'is_read', 'time']
            ],
            'feed' => [
                '*' => ['id', 'actor', 'action', 'details', 'time']
            ]
        ]);

        // Mark all as read
        $markResponse = $this->actingAs($student)->postJson('/notifications/mark-all-read');
        $markResponse->assertStatus(200);
        $markResponse->assertJson(['success' => true]);

        $responseAfter = $this->actingAs($student)->getJson('/notifications');
        $responseAfter->assertJson(['unread_count' => 0]);
    }

    public function test_notifications_are_strictly_restricted_to_targeted_users_and_roles(): void
    {
        $students = User::where('role_id', 4)->take(2)->get();
        $studentA = $students[0];
        $studentB = $students[1];
        $admin = User::where('role_id', 1)->first();

        // 1. Direct notification for Student A only
        $notifA = SystemNotification::create([
            'user_id' => $studentA->id,
            'type' => 'student_alert',
            'title' => 'Student A Confidential Alert',
            'message' => 'Your academic appeal has been received.',
        ]);

        // 2. Role notification for Admin role only (user_id is null)
        $legacyId = \Illuminate\Support\Facades\DB::table('system_notifications')->insertGetId([
            'role_target' => 'admin',
            'type' => 'admin_alert',
            'title' => 'Roster CSV Processed by Registry',
            'message' => '50 student records synchronized.',
        ]);

        // Student A should see their own alert, but NOT Admin alert
        $resA = $this->actingAs($studentA)->getJson('/notifications');
        $resA->assertStatus(200);
        $notifIdsA = collect($resA->json('notifications'))->pluck('id')->all();
        $this->assertContains($notifA->id, $notifIdsA);
        $this->assertNotContains($legacyId, $notifIdsA);

        // Student B should NOT see Student A's alert, nor the Admin alert
        $resB = $this->actingAs($studentB)->getJson('/notifications');
        $resB->assertStatus(200);
        $notifIdsB = collect($resB->json('notifications'))->pluck('id')->all();
        $this->assertNotContains($notifA->id, $notifIdsB);
        $this->assertNotContains($legacyId, $notifIdsB);

        // Admin should see Admin alert, but NOT Student A's private alert
        $resAdmin = $this->actingAs($admin)->getJson('/notifications');
        $resAdmin->assertStatus(200);
        $notifIdsAdmin = collect($resAdmin->json('notifications'))->pluck('id')->all();
        $this->assertNotContains($legacyId, $notifIdsAdmin); // Legacy broadcasts are retained but not delivered.
        $this->assertNotContains($notifA->id, $notifIdsAdmin);

        // Student B cannot mark Student A's notification as read (should return 404)
        $unauthMark = $this->actingAs($studentB)->postJson("/notifications/{$notifA->id}/read");
        $unauthMark->assertStatus(404);
    }

    public function test_strict_credit_transfer_file_check_blocks_missing_file_approval(): void
    {
        Storage::fake('public');

        $pd = User::where('role_id', 2)->first();
        $student = User::where('role_id', 4)->first();
        $student->update([
            'student_type' => 'Credit Transfer',
            'credit_transfer_file' => 'non_existent_transcript_12345.pdf',
            'credit_transfer_status' => 'pending'
        ]);

        $response = $this->actingAs($pd)->postJson("/pd/student/{$student->id}/approve-credit-transfer", [
            'remarks' => 'Attempting approval without actual file on disk.'
        ]);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
    }

    public function test_direct_browser_navigation_to_notifications_redirects_to_dashboard(): void
    {
        $admin = User::where('role_id', 1)->first();
        $response = $this->actingAs($admin)->get('/notifications');
        $response->assertRedirect(route('dashboard'));
    }

    public function test_login_ignores_intended_notifications_url(): void
    {
        $admin = User::where('role_id', 1)->first();

        $response = $this->withSession(['url.intended' => url('/notifications')])
            ->post('/login', [
                'email' => $admin->email,
                'password' => 'password',
            ]);

        $response->assertRedirect(route('dashboard'));
    }
}
