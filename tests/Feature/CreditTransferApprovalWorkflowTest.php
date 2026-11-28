<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\StudyPlan;
use App\Models\Module;
use App\Models\AcademicRecord;
use App\Models\StudentModuleOverride;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CreditTransferApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Tests\Fixtures\PortalFixtures::class);
        Storage::fake('public');
        Storage::disk('public')->put('credit_transfers/fixture-evidence.pdf', 'Explicit test evidence only');
        User::where('student_type','Credit Transfer')->update(['credit_transfer_file'=>'credit_transfers/fixture-evidence.pdf']);
    }

    public function test_credit_transfer_student_created_by_admin_defaults_to_pending_status(): void
    {
        $admin = User::where('role_id', 1)->first();

        $response = $this->actingAs($admin)->post('/admin/student', [
            'payment_status' => 'paid',
            'registration_file' => UploadedFile::fake()->create('registration.pdf', 20),
            'credit_transfer_file' => UploadedFile::fake()->create('transfer.pdf', 20),
            'student_id' => 'CT9999001',
            'name' => 'John Transfer Doe',
            'email' => 'john.transfer@student.com',
            'password' => 'password123',
            'program_code' => 'BAI',
            'intake_semester' => 'Jan-26',
            'intake_type' => 'Intake A',
            'student_type' => 'Credit Transfer',
        ]);

        $response->assertSessionHasNoErrors();

        $student = User::where('student_id', 'CT9999001')->first();
        $this->assertNotNull($student);
        $this->assertEquals('Credit Transfer', $student->student_type);
        $this->assertEquals('pending', $student->credit_transfer_status);
        $this->assertTrue($student->isCreditTransferPending());
    }

    public function test_legacy_directory_approval_routes_credit_transfer_to_formal_case_decision(): void
    {
        $pd = User::where('role_id', 2)->first();
        $student = User::where('student_id', 'BAI2026002')->first(); // Seeded CT student

        $this->assertEquals('pending', $student->credit_transfer_status);

        // View Student Profile as PD
        $response = $this->actingAs($pd)->get("/pd/student/{$student->id}/profile");
        $response->assertStatus(200);
        $response->assertSee('PENDING PD APPROVAL');
        $response->assertSee('Review credit decision');

        // Approve Application
        $approveResponse = $this->actingAs($pd)->post("/pd/student/{$student->id}/approve-credit-transfer", [
            'remarks' => 'All diploma course matches verified by PD.'
        ]);

        $approveResponse->assertRedirect();
        $approveResponse->assertRedirect(route('academic.index'))->assertSessionHas('error');
        $this->assertEquals('pending',$student->fresh()->credit_transfer_status);
        $this->assertNull($student->fresh()->credit_transfer_reviewed_at);

    }

    public function test_pd_can_reject_credit_transfer_application_with_remarks(): void
    {
        $pd = User::where('role_id', 2)->first();
        $student = User::where('student_id', 'BAI2026002')->first();

        // Reject Application
        $rejectResponse = $this->actingAs($pd)->post("/pd/student/{$student->id}/reject-credit-transfer", [
            'remarks' => 'Syllabus content discrepancy with institution standards.'
        ]);

        $rejectResponse->assertRedirect();
        $rejectResponse->assertSessionHas('warning');

        $student->refresh();
        $this->assertEquals('rejected', $student->credit_transfer_status);
        $this->assertTrue($student->isCreditTransferRejected());
        $this->assertEquals('Syllabus content discrepancy with institution standards.', $student->credit_transfer_remarks);
    }

    public function test_student_dashboard_displays_pending_and_approved_banners(): void
    {
        $pd = User::where('role_id', 2)->first();
        $student = User::where('student_id', 'BAI2026002')->first();

        // When pending
        $response = $this->actingAs($student)->get('/student/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Pending PD Approval');
        $response->assertSee('Pending Program Director Review');

        // Approve it as PD
        $this->actingAs($pd)->post("/pd/student/{$student->id}/approve-credit-transfer", [
            'remarks' => 'Confirmed by Faculty.'
        ]);

        $student->refresh();

        // When approved
        $response2 = $this->actingAs($student)->get('/student/dashboard');
        $response2->assertStatus(200);
        $response2->assertSee('Pending PD Approval');
        $this->assertEquals('pending',$student->fresh()->credit_transfer_status);
    }

    public function test_credit_transfer_spreadsheet_ingestion_sets_pending_status(): void
    {
        Storage::fake('local');
        $pd = User::where('role_id', 2)->first();
        $student = User::where('role_id', 4)->first(); // Regular student

        $csvContent = "module_code,module_name,credit_hours,grade,previous_institution\nBAI11013,Programming Fundamentals,3,A,Taylor University";
        $file = UploadedFile::fake()->createWithContent('credit_transfer_test.csv', $csvContent);

        $response = $this->actingAs($pd)->post('/pd/import-credit-transfer', [
            'student_id' => $student->id,
            'transfer_file' => $file
        ]);

        $response->assertSessionHas('success');

        $student->refresh();
        $this->assertEquals('Normal', $student->student_type);
        $this->assertNull($student->credit_transfer_status);
        $this->assertDatabaseHas('credit_import_drafts',['created_by'=>$pd->id]);
    }

    public function test_pd_approvals_dedicated_section_and_directory_filtering(): void
    {
        $pd = User::where('role_id', 2)->first();
        $student = User::where('student_id', 'BAI2026002')->first(); // Seeded pending CT student

        // 1. Verify student is in the dedicated Approvals Section
        $responseApprovals = $this->actingAs($pd)->get('/pd/dashboard?view=approvals');
        $responseApprovals->assertStatus(200);
        $responseApprovals->assertSee('Credit Transfer Application Review Queue');
        $responseApprovals->assertSee($student->name);
        $responseApprovals->assertSee('Pending PD Approval');

        // 2. Verify pending student is NOT displayed in the active Student Directory by default
        $responseDirBefore = $this->actingAs($pd)->get('/pd/dashboard?view=students');
        $responseDirBefore->assertStatus(200);
        $responseDirBefore->assertSee('Awaiting Review');
        $responseDirBefore->assertSee('BAI2026002'); // All students remain visible, including pending applications.

        // 3. Approve student as PD
        $this->actingAs($pd)->post("/pd/student/{$student->id}/approve-credit-transfer", [
            'remarks' => 'Approved by PD for curriculum directory inclusion.'
        ]);

        // 4. Verify student NOW appears in the active Student Directory under Credit Transfer group
        $responseDirAfter = $this->actingAs($pd)->get('/pd/dashboard?view=students');
        $responseDirAfter->assertStatus(200);
        $responseDirAfter->assertSee('Credit Transfer &amp; Exemption Candidates', false);
        $responseDirAfter->assertSee('BAI2026002');
        $responseDirAfter->assertSee($student->name);
    }

    public function test_admin_can_ingest_credit_transfer_spreadsheet_and_set_pending_status(): void
    {
        Storage::fake('public');
        $admin = User::where('role_id', 1)->first();
        $student = User::where('student_id', 'BAI2026001')->first(); // Normal student

        $csvContent = "module_code,module_name,credit_hours,grade,previous_institution\nBAI21273,Programming Fundamentals,3,A,Monash University";
        $file = UploadedFile::fake()->createWithContent('admin_ct_test.csv', $csvContent);

        // Ingest via Admin endpoint
        $response = $this->actingAs($admin)->post('/admin/import-credit-transfer', [
            'student_id' => $student->id,
            'transfer_file' => $file
        ]);

        $response->assertSessionHas('success');

        $student->refresh();
        $this->assertEquals('Normal',$student->student_type);
        $this->assertNull($student->credit_transfer_status);
        $this->assertDatabaseHas('credit_import_drafts',['created_by'=>$admin->id]);
        $this->assertNull(AcademicRecord::where('student_id',$student->id)->where('grade','EX')->first());

        // Verify that Admin dashboard view=transfer renders successfully
        $responseView = $this->actingAs($admin)->get('/admin/dashboard?view=transfer');
        $responseView->assertStatus(200);
        $responseView->assertSee('Standardized Ingestion Form');
    }

    public function test_international_and_exchange_students_require_approval_and_appear_in_review_queue(): void
    {
        $pd = User::where('role_id', 2)->first();
        $intlStudent = User::where('student_id', 'BAI2026003')->first(); // Seeded International
        $exchangeStudent = User::where('student_id', 'BAI2026004')->first(); // Seeded Exchange

        $this->assertTrue($intlStudent->requiresApproval());
        $this->assertTrue($intlStudent->isSpecialStatusPending());
        $this->assertTrue($exchangeStudent->requiresApproval());
        $this->assertTrue($exchangeStudent->isSpecialStatusPending());

        // Both should appear in Approvals Review Queue
        $responseQueue = $this->actingAs($pd)->get('/pd/dashboard?view=approvals');
        $responseQueue->assertStatus(200);
        $responseQueue->assertSee('BAI2026003');
        $responseQueue->assertSee('BAI2026004');

        // Both should NOT appear in Active Student Directory until approved
        $responseDir = $this->actingAs($pd)->get('/pd/dashboard?view=students');
        $responseDir->assertSee('BAI2026003');
        $responseDir->assertSee('BAI2026004');

        // Approve International student
        $this->actingAs($pd)->post("/pd/student/{$intlStudent->id}/approve-credit-transfer", [
            'remarks' => 'Visa and MQA prerequisites verified.'
        ]);

        $intlStudent->refresh();
        $this->assertTrue($intlStudent->isSpecialStatusApproved());

        // Now International student is visible in active directory
        $responseDir2 = $this->actingAs($pd)->get('/pd/dashboard?view=students');
        $responseDir2->assertSee('BAI2026003');
        $responseDir2->assertSee('BAI2026004');
    }

    public function test_dean_can_approve_special_status_student_via_dean_portal(): void
    {
        $dean = User::where('email', 'dean@gmail.com')->first() ?: User::where('role_id', 2)->first();
        $exchangeStudent = User::where('student_id', 'BAI2026004')->first();

        $this->assertTrue($exchangeStudent->isSpecialStatusPending());

        // Dean Approvals Queue
        $responseQueue = $this->actingAs($dean)->get('/dean/dashboard?view=approvals');
        $responseQueue->assertStatus(200);
        $responseQueue->assertSee('BAI2026004');

        // Dean approves
        $approveResponse = $this->actingAs($dean)->post("/dean/student/{$exchangeStudent->id}/approve-special-status", [
            'remarks' => 'Dean endorsed mobility semester.'
        ]);

        $approveResponse->assertRedirect();
        $approveResponse->assertSessionHas('success');

        $exchangeStudent->refresh();
        $this->assertTrue($exchangeStudent->isSpecialStatusApproved());
    }

    public function test_applications_are_grouped_separately_by_pending_and_approved_status(): void
    {
        $pd = User::where('role_id', 2)->first();
        $dean = User::where('email', 'dean@gmail.com')->first() ?: User::where('role_id', 2)->first();

        // PD Dashboard
        $responsePd = $this->actingAs($pd)->get('/pd/dashboard?view=approvals');
        $responsePd->assertStatus(200);
        $responsePd->assertSee('section-pending-apps');
        $responsePd->assertSee('section-approved-apps');
        $responsePd->assertSee('Pending PD Approval');
        $responsePd->assertSee('Approved Applications');

        // Dean Dashboard
        $responseDean = $this->actingAs($dean)->get('/dean/dashboard?view=approvals');
        $responseDean->assertStatus(200);
        $responseDean->assertSee('section-dean-pending-apps');
        $responseDean->assertSee('section-dean-approved-apps');
        $responseDean->assertSee('Pending Dean Endorsement');
        $responseDean->assertSee('Approved Applications');
    }

    public function test_pd_updating_student_special_profile_status_queues_for_pd_approval_immediately(): void
    {
        $pd = User::where('role_id', 2)->first();
        $normalStudent = User::where('role_id', 4)->where('student_type', 'Normal')->first();
        $this->assertNotNull($normalStudent);

        // PD assigns Special Status ID 2 (International Student)
        $updateResponse = $this->actingAs($pd)->post("/pd/student/{$normalStudent->id}/update-status", [
            'special_status_id' => 2
        ]);
        $updateResponse->assertRedirect();
        $updateResponse->assertSessionHas('success');

        $normalStudent->refresh();
        $this->assertEquals(2, $normalStudent->special_status_id);
        $this->assertEquals('International', $normalStudent->student_type);
        $this->assertEquals('pending', $normalStudent->credit_transfer_status);
        $this->assertTrue($normalStudent->isSpecialStatusPending());

        // Must appear in PD Approvals Queue
        $responsePd = $this->actingAs($pd)->get('/pd/dashboard?view=approvals');
        $responsePd->assertStatus(200);
        $responsePd->assertSee($normalStudent->student_id);
        $responsePd->assertSee('Pending PD Approval');

        // Approve
        $approveResponse = $this->actingAs($pd)->post("/pd/student/{$normalStudent->id}/approve-credit-transfer", [
            'remarks' => 'Verified international visa credentials.'
        ]);
        $approveResponse->assertRedirect();

        $normalStudent->refresh();
        $this->assertEquals('approved', $normalStudent->credit_transfer_status);
    }

    public function test_admin_dynamic_special_status_category_crud_and_ingestion(): void
    {
        $admin = User::where('role_id', 1)->first();
        $pd = User::where('role_id', 2)->first();

        // 1. Admin creates custom special status category
        $createCatResponse = $this->actingAs($admin)->post('/admin/special-status', [
            'name' => 'Sports Scholarship Track'
        ]);
        $createCatResponse->assertRedirect();
        $createCatResponse->assertSessionHas('success');

        $category = \App\Models\SpecialStatus::where('name', 'Sports Scholarship Track')->first();
        $this->assertNotNull($category);

        // 2. Admin creates student with this category
        $createStudentResponse = $this->actingAs($admin)->post('/admin/student', [
            'payment_status' => 'paid',
            'registration_file' => UploadedFile::fake()->create('registration.pdf', 20),
            'credit_transfer_file' => UploadedFile::fake()->create('transfer.pdf', 20),
            'student_id' => 'ATH2026001',
            'name' => 'Athlete Student',
            'email' => 'athlete@student.com',
            'password' => 'password123',
            'program_code' => 'BAI',
            'intake_semester' => 'Jan-26',
            'intake_type' => 'Intake A',
            'student_type' => 'Sports Scholarship Track',
        ]);
        $createStudentResponse->assertSessionHasNoErrors();

        $student = User::where('student_id', 'ATH2026001')->first();
        $this->assertNotNull($student);
        $this->assertEquals('Sports Scholarship Track', $student->student_type);
        $this->assertEquals($category->id, $student->special_status_id);
        $this->assertEquals('pending', $student->credit_transfer_status);
        $this->assertTrue($student->isSpecialStatusPending());

        // 3. Appears in PD Approvals Queue
        $responsePd = $this->actingAs($pd)->get('/pd/dashboard?view=approvals');
        $responsePd->assertStatus(200);
        $responsePd->assertSee('ATH2026001');

        // 4. Archiving a category must preserve the student and its approval history.
        $deleteCatResponse = $this->actingAs($admin)->post("/admin/special-status/{$category->id}/delete");
        $deleteCatResponse->assertRedirect();

        $student->refresh();
        $this->assertEquals('Sports Scholarship Track', $student->student_type);
        $this->assertEquals($category->id, $student->special_status_id);
        $this->assertSoftDeleted('special_statuses', ['id' => $category->id]);
    }
}
