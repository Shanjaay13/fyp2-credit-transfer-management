<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use App\Models\Module;
use App\Models\AcademicRecord;
use App\Models\StudyPlan;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AdmissionsRoleAndPdTwoViewNavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Tests\Fixtures\PortalFixtures::class);
    }

    /**
     * Requirement 1: Dedicated Admin Role for Credit Transfer / Admissions & SAS.
     */
    public function test_admissions_admin_can_authenticate_and_access_dedicated_dashboard(): void
    {
        $admissionsAdmin = User::where('email', 'admissions@gmail.com')->first();
        $this->assertNotNull($admissionsAdmin, 'Admissions admin user must be seeded.');
        $this->assertEquals(Role::CREDIT_TRANSFER_ADMIN, $admissionsAdmin->role_id);
        $this->assertTrue($admissionsAdmin->isCreditTransferAdmin());
        $this->assertTrue($admissionsAdmin->isAdmissionsAdmin());
        $this->assertTrue($admissionsAdmin->isAnyAdmin());

        // Authenticate and access /admissions/dashboard
        $response = $this->actingAs($admissionsAdmin)->get('/admissions/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Student Advisory Services (SAS)');
        $response->assertSee('Total Registered Intake');
        $response->assertSee('Admissions Batch Ingestion');
        $response->assertSee('Ingest Institutional Credit Transfer CSV Spreadsheet');

        // Redirects correctly from general /dashboard
        $redirectResponse = $this->actingAs($admissionsAdmin)->get('/dashboard');
        $redirectResponse->assertRedirect(route('admissions.dashboard'));
    }

    public function test_admissions_admin_cannot_access_unauthorized_dean_or_officer_routes(): void
    {
        $admissionsAdmin = User::where('email', 'admissions@gmail.com')->first();

        // Dean routes must be forbidden or redirect
        $response = $this->actingAs($admissionsAdmin)->get('/dean/dashboard');
        $this->assertTrue(in_array($response->status(), [403, 302]));

        // Standard student cannot access admissions dashboard
        $student = User::where('email', 'shanjaay@student.com')->firstOrFail();
        $studentResp = $this->actingAs($student)->get('/admissions/dashboard');
        $this->assertTrue(in_array($studentResp->status(), [403, 302]));
    }

    /**
     * Requirement 2: Student Search & Filtering Interface (PD View).
     */
    public function test_dean_student_directory_structured_filter_interface_renders_properly(): void
    {
        $dean = User::where('email', 'dean@gmail.com')->firstOrFail();

        $response = $this->actingAs($dean)->get('/pd/dashboard?view=students');
        $response->assertStatus(200);

        // Filter Controls
        $response->assertSee('Student Cohort Filter');
        $response->assertSee('Filter by Programme');
        $response->assertSee('Filter by Intake Cohort');
        $response->assertSee('Student Type:');
        $response->assertSee('All Students');
        $response->assertSee('Credit Transfer Only');

        // Table Identifiers
        $response->assertSee('Student Identifiers');
        $response->assertSee('Intake Cohort');
        $response->assertSee('View Student');
    }

    public function test_dean_can_filter_students_by_program_and_student_type(): void
    {
        $dean = User::where('email', 'dean@gmail.com')->firstOrFail();

        // Filter by BAI and credit_transfer
        $response = $this->actingAs($dean)->get('/pd/dashboard?view=students&programme=BAI&student_type=credit_transfer');
        $response->assertStatus(200);

        // Filter by specific intake
        $responseIntake = $this->actingAs($dean)->get('/pd/dashboard?view=students&intake=Jan-26');
        $responseIntake->assertStatus(200);
    }

    /**
     * Requirement 3: Student Detail Page Navigation (Two Distinct Views: Study Plan & Study Progress).
     */
    public function test_student_detail_page_renders_two_distinct_views(): void
    {
        $dean = User::where('email', 'dean@gmail.com')->firstOrFail();
        $student = User::where('email', 'shanjaay@student.com')->firstOrFail();

        $response = $this->actingAs($dean)->get("/pd/student/{$student->id}/profile");
        $response->assertStatus(200);

        // Tab Navigation Bar
        $response->assertSee('Study Plan');
        $response->assertSee('Study Progress / Competence (Results)');
        $response->assertSee('switchProfileTab', false);

        // Tab 1: Study Plan Content
        $response->assertSee('profile-tab-content-plan', false);
        $response->assertSee('study-plan-list-view', false);
        $response->assertSee('simplified-study-plan-view', false);
        $response->assertSee('Organized List / Table');
        $response->assertSee('3x3 Matrix View');
        $response->assertSee('setPlanDisplayMode', false);
        $response->assertSee('Still Needs to Take');

        // Tab 2: Study Progress / Competence Content
        $response->assertSee('profile-tab-content-results', false);
        $response->assertSee('Official Academic Standing & Performance Record', false);
        $response->assertSee('Current Cumulative GPA (CGPA)', false);
        $response->assertSee('Latest Semester GPA', false);
        $response->assertSee('Official Academic Performance Records (ARO Synchronization)', false);
    }

    public function test_study_progress_pulls_data_directly_from_aro_academic_records(): void
    {
        $dean = User::where('email', 'dean@gmail.com')->firstOrFail();
        $student = User::where('email', 'shanjaay@student.com')->firstOrFail();

        // Seed a unique academic record
        $module = Module::first();
        AcademicRecord::create([
            'student_id' => $student->id,
            'module_id' => $module->id,
            'grade' => 'A',
            'grade_points' => 4.00,
            'completion_semester' => 'Jan-24',
            'is_latest_passing_attempt' => true,
        ]);

        $response = $this->actingAs($dean)->get("/pd/student/{$student->id}/profile");
        $response->assertStatus(200);

        // Verify that the record is read and rendered in the view
        $response->assertSee($module->module_code);
        $response->assertSee('Jan-24');
        $response->assertSee('Competent / Passed');
    }

    public function test_admissions_admin_can_endorse_credit_transfer_and_creates_audit_log(): void
    {
        $admissionsAdmin = User::where('role_id', Role::CREDIT_TRANSFER_ADMIN)->first();
        $student = User::where('email', 'shanjaay@student.com')->firstOrFail();

        $response = $this->actingAs($admissionsAdmin)->post("/admissions/student/{$student->id}/endorse-credit-transfer", [
            'action' => 'approve',
            'remarks' => 'Verified transcript and passed MQA threshold',
        ]);

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $student->refresh();
        $this->assertEquals('approved', $student->credit_transfer_status);
        $this->assertEquals($admissionsAdmin->id, $student->credit_transfer_reviewed_by);

        // Verify AuditLog was recorded
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admissionsAdmin->id,
            'action' => 'Endorsed Credit Transfer Application',
        ]);
    }

    public function test_admissions_dashboard_renders_ticket_form_modal_and_endorse_triggers(): void
    {
        $admissionsAdmin = User::where('role_id', Role::CREDIT_TRANSFER_ADMIN)->first();

        $response = $this->actingAs($admissionsAdmin)->get(route('admissions.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('modal-admissions-ticket');
        $response->assertSee('Admissions Endorsement Ticket');
        $response->assertSee('Review &amp; Endorse', false);
        $response->assertSee('data-app-base64', false);
        $response->assertSee('openAdmissionsTicketModalFromElement');
    }

    public function test_admissions_dashboard_renders_categorized_pending_tickets_hub_and_filters(): void
    {
        $admissionsAdmin = User::where('role_id', Role::CREDIT_TRANSFER_ADMIN)->first();

        $response = $this->actingAs($admissionsAdmin)->get(route('admissions.dashboard'));

        $response->assertStatus(200);
        // Status navigation tabs
        $response->assertSee('Needs Review (Pending)');
        $response->assertSee('Endorsed Tickets');
        $response->assertSee('Declined');
        $response->assertSee('All Applications');

        // Categorized pending groups & chips
        $response->assertSee('Credit Transfer &amp; Course Exemptions', false);
        $response->assertSee('International Applicant Dossiers');
        $response->assertSee('Exchange &amp; Mobility Dossiers', false);
        $response->assertSee('Direct Entry &amp; Diploma Articulation', false);

        // Dual view toggles
        $response->assertSee('Categorised Cards');
        $response->assertSee('Table View');
        $response->assertSee('adm-categorised-groups-container');
        $response->assertSee('adm-table-container');

        // Test status and category query filtering
        $responsePending = $this->actingAs($admissionsAdmin)->get(route('admissions.dashboard', ['status' => 'pending', 'category' => 'credit_transfer']));
        $responsePending->assertStatus(200);
        $responsePending->assertSee('Dhiviyan Pillai');
    }
}

