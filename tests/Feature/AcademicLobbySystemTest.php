<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use App\Models\Module;
use App\Models\StudyPlan;
use App\Models\AcademicRecord;
use App\Models\SpecialStatus;
use App\Models\MqaClassification;
use App\Models\StudentModuleOverride;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

class AcademicLobbySystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Roles
        Role::create(['id' => 1, 'name' => 'System Administrator']);
        Role::create(['id' => 2, 'name' => 'Dean / Program Director']);
        Role::create(['id' => 3, 'name' => 'Lecturer']);
        Role::create(['id' => 4, 'name' => 'Student']);

        // 2. Special Statuses
        SpecialStatus::create(['id' => 1, 'name' => 'Credit Transfer (CT)']);
        SpecialStatus::create(['id' => 2, 'name' => 'International Student']);
        SpecialStatus::create(['id' => 3, 'name' => 'Exchange Student']);
        SpecialStatus::create(['id' => 4, 'name' => 'Direct Entry']);

        // 3. MQA Classifications
        MqaClassification::create(['id' => 1, 'name' => 'Compulsory Modules', 'min_credits' => 8]);
        MqaClassification::create(['id' => 2, 'name' => 'Core Modules', 'min_credits' => 30]);
        MqaClassification::create(['id' => 3, 'name' => 'Discipline Modules', 'min_credits' => 36]);
        MqaClassification::create(['id' => 4, 'name' => 'Industry Training', 'min_credits' => 10]);
        MqaClassification::create(['id' => 5, 'name' => 'Elective Modules', 'min_credits' => 6]);

        // 4. Sample Modules
        Module::create(['id' => 1, 'module_code' => 'MPU3113', 'module_name' => 'Hubungan Etnik', 'credit_hours' => 3, 'classification_id' => 1]);
        Module::create(['id' => 2, 'module_code' => 'MPU3123', 'module_name' => 'TITAS', 'credit_hours' => 3, 'classification_id' => 1]);
        Module::create(['id' => 3, 'module_code' => 'BAI21273', 'module_name' => 'Programming Fundamentals', 'credit_hours' => 3, 'classification_id' => 2]);
        Module::create(['id' => 4, 'module_code' => 'BAI21283', 'module_name' => 'Object Oriented Programming', 'credit_hours' => 3, 'classification_id' => 2, 'prerequisite_module_id' => 3]);
        Module::create(['id' => 5, 'module_code' => 'BAI21263', 'module_name' => 'Database Systems', 'credit_hours' => 3, 'classification_id' => 2]);

        // 5. Study Plans
        $planA = StudyPlan::create([
            'id' => 1,
            'track' => 'Intake A',
            'year' => 2026,
            'program_code' => 'BAI',
            'is_active' => true
        ]);
        $planA->modules()->attach([1 => ['semester_no' => 1], 3 => ['semester_no' => 1], 4 => ['semester_no' => 2]]);

        $planB = StudyPlan::create([
            'id' => 2,
            'track' => 'Intake B',
            'year' => 2026,
            'program_code' => 'BAI',
            'is_active' => true
        ]);
        $planB->modules()->attach([1 => ['semester_no' => 1], 5 => ['semester_no' => 1]]);

        // 6. Primary Users
        User::create([
            'id' => 1,
            'student_id' => 'ADMIN01',
            'name' => 'System Admin',
            'email' => 'admin@gmail.com',
            'password' => bcrypt('password'),
            'role_id' => 1,
        ]);

        User::create([
            'id' => 2,
            'student_id' => 'PD01',
            'name' => 'Program Director',
            'email' => 'pd@gmail.com',
            'password' => bcrypt('password'),
            'role_id' => 2, 'staff_position' => 'dean',
        ]);

        User::create([
            'id' => 3,
            'student_id' => 'LECT01',
            'name' => 'Lecturer User',
            'email' => 'lecturer@gmail.com',
            'password' => bcrypt('password'),
            'role_id' => 3,
        ]);

        User::create([
            'id' => 4,
            'student_id' => 'SU100001',
            'name' => 'Shanjaay Test',
            'email' => 'shanjaay@student.com',
            'password' => bcrypt('password'),
            'role_id' => 4,
            'program_code' => 'BAI',
            'intake_semester' => 'Jan 26',
            'intake_type' => 'Intake A',
            'student_type' => 'Normal',
            'study_plan_id' => 1,
        ]);
    }

    public function test_authentication_and_access_control()
    {
        // Login as Admin
        $response = $this->post('/login', [
            'email' => 'admin@gmail.com',
            'password' => 'password',
        ]);
        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        // Logout
        $this->post('/logout');
        $this->assertGuest();

        // Failed login
        $response = $this->post('/login', [
            'email' => 'admin@gmail.com',
            'password' => 'wrongpassword',
        ]);
        $response->assertSessionHasErrors('email');
    }

    public function test_admin_student_crud_and_study_plan_auto_mapping()
    {
        $admin = User::find(1);

        // Store new student
        $response = $this->actingAs($admin)->post('/admin/student', [
            'payment_status' => 'paid',
            'registration_file' => UploadedFile::fake()->create('registration.pdf', 20),
            'credit_transfer_file' => UploadedFile::fake()->create('transfer.pdf', 20),
            'student_id' => 'SU100099',
            'name' => 'Alice Tan',
            'email' => 'alice@student.com',
            'program_code' => 'BAI',
            'intake_semester' => 'Jan 26',
            'intake_type' => 'Intake A',
            'student_type' => 'Normal',
            'password' => 'password123',
        ]);

        $response->assertSessionHas('success');
        $student = User::where('student_id', 'SU100099')->first();
        $this->assertNotNull($student);
        $this->assertEquals(1, $student->study_plan_id);

        // Update student intake to Intake B -> Verify study_plan_id auto-updates to Plan B (ID 2)
        $response = $this->actingAs($admin)->post("/admin/student/{$student->id}/update", [
            'name' => 'Alice Tan Updated',
            'program_code' => 'BAI',
            'intake_semester' => 'Jan 26',
            'intake_type' => 'Intake B',
            'student_type' => 'Normal',
        ]);

        $response->assertSessionHas('success');
        $student->refresh();
        $this->assertEquals('Intake B', $student->intake_type);
        $this->assertEquals(2, $student->study_plan_id);
    }

    public function test_admin_soft_delete_and_restore()
    {
        $admin = User::find(1);
        $student = User::find(4);

        // Soft Delete
        $response = $this->actingAs($admin)->post("/admin/student/{$student->id}/delete");
        $response->assertSessionHas('success');
        $this->assertSoftDeleted('users', ['id' => 4]);

        // Restore
        $response = $this->actingAs($admin)->post("/admin/student/{$student->id}/restore");
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['id' => 4, 'deleted_at' => null]);
    }

    public function test_csv_roster_upload_and_duplicate_collision_detection()
    {
        $admin = User::find(1);

        $csvContent = "student_id,full_name,academic_program,current_semester,institutional_email,default_password\n" .
                     "SU100001,Shanjaay Duplicate,BAI,1,shanjaay.dup@student.com,password\n" .
                     "SU100301,New Student One,BAI,1,newone@student.com,password123\n";

        $file = UploadedFile::fake()->createWithContent('roster.csv', $csvContent);

        $response = $this->actingAs($admin)->post('/admin/import-roster', [
            'payment_status'=>'paid',
            'registration_file'=>UploadedFile::fake()->create('payment.pdf',20),
            'intake_semester'=>'Sep-26',
            'intake_type'=>'Intake A',
            'roster_file' => $file
        ]);

        $response->assertSessionHas('success');
        $response->assertSessionHas('collisions');

        $collisions = session('collisions');
        $this->assertCount(1, $collisions);
        $this->assertStringContainsString('SU100001', $collisions[0]);

        $newStudent = User::where('student_id', 'SU100301')->first();
        $this->assertNotNull($newStudent);
        $this->assertEquals(1, $newStudent->study_plan_id);
    }

    public function test_credit_transfer_ingestion_stages_private_review_without_changing_student()
    {
        $pd = User::find(2);
        $student = User::find(4);

        $csvContent = "module_code,module_name,credit_hours,grade,previous_institution\n" .
                     "MPU3113,Hubungan Etnik,3,A,Diploma Institution\n" .
                     "BAI21273,Programming Fundamentals,3,A,Diploma Institution\n";

        $file = UploadedFile::fake()->createWithContent('transfer.csv', $csvContent);

        $response = $this->actingAs($pd)->post('/pd/import-credit-transfer', [
            'student_id' => $student->id,
            'transfer_file' => $file
        ]);

        $response->assertSessionHas('success');

        $this->assertDatabaseHas('credit_import_drafts',['created_by'=>$pd->id]);
        $this->assertNull($student->fresh()->special_status_id);
        $this->assertDatabaseMissing('academic_records',['student_id'=>$student->id,'source_system'=>'credit_transfer','credit_award_id'=>null]);

    }

    public function test_program_director_plan_management_and_overrides()
    {
        $pd = User::find(2);
        $student = User::find(4);
        $student->update(['special_status_id' => 1]);

        // Duplicate Plan
        $response = $this->actingAs($pd)->post('/pd/duplicate-plan', [
            'source_plan_id' => 1,
            'track' => 'Intake C 2026',
            'year' => 2026,
            'program_code' => 'BAI'
        ]);
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('study_plans', ['track' => 'Intake C 2026']);

        // Add Override
        $response = $this->actingAs($pd)->post("/pd/student/{$student->id}/add-override", [
            'module_id' => 5,
            'override_type' => 'added',
            'semester_no' => 3
        ]);
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('student_module_overrides', [
            'student_id' => $student->id,
            'module_id' => 5,
            'override_type' => 'added',
            'semester_no' => 3
        ]);
    }

    public function test_lecturer_and_dean_views()
    {
        $lecturer = User::find(3);
        $pd = User::find(2);

        $response = $this->actingAs($lecturer)->get('/lecturer/dashboard');
        $response->assertStatus(200);

        $response = $this->actingAs($lecturer)->get('/lecturer/student/4');
        $response->assertStatus(200);

        $response = $this->actingAs($pd)->get('/dean/student/4/transcript');
        $response->assertStatus(200);
    }

    public function test_program_director_reset_credit_transfers()
    {
        $pd = User::find(2);
        $student = User::create([
            'student_id' => 'TEST_CT_001',
            'name' => 'Test CT Student',
            'email' => 'testct@student.com',
            'password' => \Illuminate\Support\Facades\Hash::make('password'),
            'role_id' => 4,
            'program_code' => 'BAI',
            'intake_semester' => 'Jan 26',
            'intake_type' => 'Intake A',
        ]);

        // First apply a credit transfer override & record
        $this->actingAs($pd)->post("/pd/student/{$student->id}/add-override", [
            'module_id' => 1,
            'override_type' => 'added',
            'semester_no' => 1
        ]);

        \App\Models\AcademicRecord::create([
            'student_id' => $student->id,
            'module_id' => 1,
            'grade' => 'EX',
            'grade_points' => 4.00,
            'completion_semester' => 'Credit Transfer',
            'is_latest_passing_attempt' => true
        ]);

        $this->assertDatabaseHas('academic_records', ['student_id' => $student->id, 'grade' => 'EX']);

        // Execute reset
        $response = $this->actingAs($pd)->post("/pd/student/{$student->id}/reset-credit-transfers");
        $response->assertSessionHas('success');

        // Assert soft deleted
        $this->assertSoftDeleted('academic_records', ['student_id' => $student->id, 'grade' => 'EX']);
    }

    /**
     * Test the simple executive summary page for all roles.
     */
    public function test_simple_summary_page_is_accessible_by_all_roles(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin_test@gmail.com', 'password' => bcrypt('password'), 'role_id' => 1]);
        $pd = User::create(['name' => 'PD', 'email' => 'pd_test@gmail.com', 'password' => bcrypt('password'), 'role_id' => 2, 'staff_position' => 'dean']);
        $lecturer = User::create(['name' => 'Lecturer', 'email' => 'lect_test@gmail.com', 'password' => bcrypt('password'), 'role_id' => 3]);
        $student = User::create(['name' => 'Student', 'email' => 'stud_test@gmail.com', 'password' => bcrypt('password'), 'role_id' => 4, 'student_id' => 'STU999']);

        // Admin check
        $resAdmin = $this->actingAs($admin)->get('/summary');
        $resAdmin->assertRedirect(route('admin.dashboard',['view'=>'overview']));


        // PD check
        $resPD = $this->actingAs($pd)->get('/summary');
        $resPD->assertStatus(200);
        $resPD->assertSee('Essential Overview');

        // Lecturer check
        $resLect = $this->actingAs($lecturer)->get('/summary');
        $resLect->assertStatus(200);
        $resLect->assertSee('Essential Overview');

        // Student check
        $resStud = $this->actingAs($student)->get('/summary');
        $resStud->assertStatus(200);
        $resStud->assertSee('Essential Overview');
    }

    /**
     * Test audit log viewing and PIC assignment workflow.
     */
    public function test_audit_log_and_pic_assignment_workflow(): void
    {
        $admin = User::create(['name' => 'Admin', 'email' => 'admin_audit@gmail.com', 'password' => bcrypt('password'), 'role_id' => 1]);
        $pd = User::create(['name' => 'PD Jane', 'email' => 'pd_jane@gmail.com', 'password' => bcrypt('password'), 'role_id' => 2, 'staff_position' => 'dean']);
        $student = User::create(['name' => 'CT Student', 'email' => 'ct_student@gmail.com', 'password' => bcrypt('password'), 'role_id' => 4, 'student_id' => 'BAI9988', 'student_type' => 'Credit Transfer']);

        // 1. Assign PIC
        $response = $this->actingAs($admin)->post("/admin/student/{$student->id}/assign-pic", [
            'assigned_pic_id' => $pd->id
        ]);
        $response->assertSessionHas('success');
        $this->assertDatabaseHas('users', ['id' => $student->id, 'assigned_pic_id' => $pd->id]);

        // 2. Verify Audit Log was generated
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'action' => 'Assigned Credit Transfer PIC'
        ]);

        // 3. View Logs in Admin Console
        $resLogs = $this->actingAs($admin)->get('/admin/dashboard?view=logs');
        $resLogs->assertStatus(200);
        $resLogs->assertSee('System Audit Trail', false);
        $resLogs->assertSee('Assigned Credit Transfer PIC');
    }

    /**
     * Test Completeness & 3x3 Matrix Export and Print workflows.
     */
    public function test_completeness_and_3x3_export_workflows(): void
    {
        $pd = User::create(['name' => 'PD John', 'email' => 'pd_john@gmail.com', 'password' => bcrypt('password'), 'role_id' => 2, 'staff_position' => 'dean']);
        $plan = StudyPlan::create(['track' => 'Intake A', 'year' => 2026, 'program_code' => 'BAI', 'is_active' => true]);
        $plan->modules()->attach(1, ['semester_no' => 1]);

        $student = User::create([
            'name' => 'Test Student',
            'email' => 'st_test@gmail.com',
            'password' => bcrypt('password'),
            'role_id' => 4,
            'student_id' => 'BAI2026111',
            'program_code' => 'BAI',
            'study_plan_id' => $plan->id
        ]);

        // 1. Export Completeness CSV
        $resCsv = $this->actingAs($pd)->get('/pd/export-completeness');
        $resCsv->assertStatus(200);
        $resCsv->assertHeader('Content-Disposition');

        // 2. Print Completeness View
        $resPrint = $this->actingAs($pd)->get('/pd/print-completeness');
        $resPrint->assertStatus(200);
        $resPrint->assertSee('Student Academic Completeness Master List');
        $resPrint->assertSee('BAI2026111');

        // 3. Export 3x3 CSV
        $res3x3Csv = $this->actingAs($pd)->get('/pd/export-study-plans-3x3');
        $res3x3Csv->assertStatus(200);

        // 4. Print 3x3 View
        $res3x3Print = $this->actingAs($pd)->get('/pd/print-study-plans-3x3');
        $res3x3Print->assertStatus(200);
        $res3x3Print->assertSee('Year 1');
        $res3x3Print->assertSee('TOTAL');

        // 5. Export Proposed Plan for prospective student
        $resProp = $this->actingAs($pd)->get("/pd/student/{$student->id}/export-proposal");
        $resProp->assertStatus(200);
        $resProp->assertHeader('Content-Disposition');

        // 6. Print Student Proposal 3x3 Matrix View
        $resPropPrint = $this->actingAs($pd)->get("/pd/student/{$student->id}/print-proposal");
        $resPropPrint->assertStatus(200);
        $resPropPrint->assertSee('Test Student');
        $resPropPrint->assertSee('Year 1');

        // 7. Student access to own 3x3 matrix proposal
        $resStudPropPrint = $this->actingAs($student)->get('/student/print-proposal');
        $resStudPropPrint->assertStatus(200);
        $resStudPropPrint->assertSee('Test Student');

        $resStudPropExport = $this->actingAs($student)->get('/student/export-proposal');
        $resStudPropExport->assertStatus(200);
    }

    /**
     * Test Credit Transfer Document Upload & Prerequisite Warning.
     */
    public function test_credit_transfer_upload_and_prerequisite_warning(): void
    {
        $student = User::create([
            'name' => 'Upload Student',
            'email' => 'upload_st@gmail.com',
            'password' => bcrypt('password'),
            'role_id' => 4,
            'student_id' => 'BAI2026222',
            'student_type' => 'Credit Transfer'
        ]);

        \Illuminate\Support\Facades\Storage::fake('public');
        $file = UploadedFile::fake()->create('credit_transfer_form.pdf', 500, 'application/pdf');

        // 1. Upload CT form
        $resUpload = $this->actingAs($student)->post('/student/upload-credit-transfer', [
            'credit_transfer_file' => $file
        ]);
        $resUpload->assertSessionHas('success');

        // 2. Verify Student Dashboard shows submitted status
        $resDash = $this->actingAs($student)->get('/student/dashboard');
        $resDash->assertStatus(200);
        $resDash->assertSee('Document Submitted');
    }

    /**
     * Test 3x3 Drag-and-Drop Matrix Management & Semester Updates.
     */
    public function test_3x3_matrix_management_and_drag_and_drop_update(): void
    {
        $pd = User::where('role_id', 2)->first();
        $plan = StudyPlan::with('modules')->first();
        $module = Module::first();

        // 1. View 3x3 Manage Matrix page
        $resView = $this->actingAs($pd)->get("/pd/study-plan/{$plan->id}/manage");
        $resView->assertStatus(200);
        $resView->assertSee('3x3 Matrix Sequence Manager');
        $resView->assertSee('YEAR 1');
        $resView->assertSee('YEAR 2');
        $resView->assertSee('YEAR 3');
        $resView->assertSee('Available Modules');
        $resView->assertSee('Total Enrolled Credits');

        // 2. Drag-and-drop AJAX semester update
        $resUpdate = $this->actingAs($pd)->postJson("/pd/study-plan/{$plan->id}/update-semester", [
            'module_id' => $module->id,
            'semester_no' => 3
        ]);
        $resUpdate->assertStatus(200);
        $resUpdate->assertJson([
            'success' => true,
            'semester_no' => 3
        ]);

        // 3. Verify in database
        $this->assertDatabaseHas('study_plan_module', [
            'study_plan_id' => $plan->id,
            'module_id' => $module->id,
            'semester_no' => 3
        ]);
    }

    public function test_credit_ingestion_and_duplication_engine_views_render_successfully(): void
    {
        $pd = User::where('role_id', 2)->first();

        // 1. Credit Ingestion View (?view=transfer)
        $resTransfer = $this->actingAs($pd)->get('/pd/dashboard?view=transfer');
        $resTransfer->assertStatus(200);
        $resTransfer->assertSee('Credit Transfer & Exemption Ingestion', false);
        $resTransfer->assertSee('Bulk Credit Transfer Ingestion Form', false);
        $resTransfer->assertSee('Ingest & Apply Credit Exemptions', false);
        $resTransfer->assertSee('Ingestion Schema & Requirements', false);

        // 2. Duplication Engine View (?view=duplicate)
        $resDuplicate = $this->actingAs($pd)->get('/pd/dashboard?view=duplicate');
        $resDuplicate->assertStatus(200);
        $resDuplicate->assertSee('Curriculum Matrix Duplication Engine', false);
        $resDuplicate->assertSee('Clone 3x3 Curriculum Matrix Track', false);
        $resDuplicate->assertSee('Baseline Source Study Plan', false);
        $resDuplicate->assertSee('Duplicate & Create 3x3 Matrix', false);
    }

    public function test_pd_can_view_student_graduation_clearance_dossier(): void
    {
        $pd = User::where('role_id', 2)->first();
        $student = User::where('role_id', 4)->first();

        $res = $this->actingAs($pd)->get('/pd/student/' . $student->id . '/graduation-dossier');
        $res->assertStatus(200);
        $res->assertSee('Degree Audit &amp; Graduation Clearance Dossier', false);
        $res->assertSee($student->name);
        $res->assertSee($student->student_id);
        $res->assertSee('Statutory Classification Audit', false);
        $res->assertSee('Program Director', false);
    }

    public function test_student_can_view_own_graduation_clearance_dossier(): void
    {
        $student = User::where('role_id', 4)->first();

        $res = $this->actingAs($student)->get('/student/graduation-dossier');
        $res->assertStatus(200);
        $res->assertSee('Degree Audit &amp; Graduation Clearance Dossier', false);
        $res->assertSee($student->name);
        $res->assertSee($student->student_id);
    }

    public function test_pd_can_batch_approve_student_applications(): void
    {
        $pd = User::where('role_id', 2)->first();
        $student = User::where('role_id', 4)->first();
        $student->update(['credit_transfer_status' => 'pending']);

        $res = $this->actingAs($pd)->postJson('/pd/batch-approvals', [
            'action' => 'approve',
            'student_ids' => [$student->id]
        ]);

        $res->assertStatus(200);
        $res->assertJson([
            'status' => 'success'
        ]);

        $this->assertEquals('approved', $student->fresh()->credit_transfer_status);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $pd->id,
            'action' => 'Batch Approved Student Applications'
        ]);
    }

    public function test_student_what_if_simulator_is_removed_for_students(): void
    {
        $student = User::where('role_id', 4)->first();

        $res = $this->actingAs($student)->get('/student/dashboard?view=simulator');
        $res->assertStatus(200);
        $res->assertDontSee('What-If Track & Specialization Simulator', false);
        $res->assertDontSee('sim-credit-load-slider', false);
    }

    public function test_pd_manage_plan_renders_visual_prerequisite_dag_flowchart(): void
    {
        $pd = User::where('role_id', 2)->first();
        $plan = StudyPlan::first();

        $res = $this->actingAs($pd)->get(route('pd.manage-plan', $plan->id));
        $res->assertStatus(200);
        $res->assertSee('Visual Prerequisite Map', false);
        $res->assertSee('dag-flowchart-card', false);
        $res->assertSee('Interactive Visual Prerequisite Flowchart (DAG)', false);
    }

    public function test_keyboard_shortcuts_and_portals_removed_and_return_to_lobby_obvious(): void
    {
        $pd = User::where('role_id', 2)->first();

        $res = $this->actingAs($pd)->get('/pd/dashboard');
        $res->assertStatus(200);
        $res->assertDontSee('keyboard-shortcuts-modal', false);
        $res->assertDontSee('Shortcuts (?)', false);
        $res->assertDontSee('<div class="sidebar-section-label">Portals</div>', false);
        $res->assertSee('Academic Hub', false);
    }

    public function test_pd_approvals_dual_column_layout_and_batch_approval_audit_fields(): void
    {
        $pd = User::where('role_id', 2)->first();
        $student = User::where('role_id', 4)->first();
        $student->update([
            'credit_transfer_status' => 'pending',
            'credit_transfer_reviewed_by' => null,
            'credit_transfer_reviewed_at' => null,
            'credit_transfer_remarks' => null,
        ]);

        $res = $this->actingAs($pd)->get('/pd/dashboard?view=approvals');
        $res->assertStatus(200);
        $res->assertSee('Special Status & Credit Transfer Application Review Queue', false);
        $res->assertSee('section-pending-apps', false);
        $res->assertSee('section-approved-apps', false);
        $res->assertSee('select-all-pending', false);
        $res->assertSee('btn-batch-approve', false);
        $res->assertSee('btn-batch-reject', false);

        // Perform batch approval
        $batchRes = $this->actingAs($pd)->postJson('/pd/batch-approvals', [
            'action' => 'approve',
            'student_ids' => [$student->id]
        ]);

        $batchRes->assertStatus(200);
        $batchRes->assertJson(['status' => 'success']);

        $student->refresh();
        $this->assertEquals('approved', $student->credit_transfer_status);
        $this->assertEquals($pd->id, $student->credit_transfer_reviewed_by);
        $this->assertNotNull($student->credit_transfer_reviewed_at);
        $this->assertNotNull($student->credit_transfer_remarks);
    }

    public function test_student_summary_classification_is_clean_and_readable(): void
    {
        $student = User::where('role_id', 4)->first();

        $res = $this->actingAs($student)->get('/summary');
        $res->assertStatus(200);
        $res->assertSee('Active Modules in Progress', false);
        // Verify it does NOT render raw JSON in the classification column
        $res->assertDontSee('{"id":', false);
        $res->assertDontSee('"min_credits":', false);
        // Verify clean human-friendly badges exist
        $res->assertSee('Module', false);
    }

    public function test_alo_portal_has_no_floating_overlapping_bar(): void
    {
        $res = $this->get('/alo');
        $res->assertStatus(200);
        // Ensure the overlapping fixed top-right bar is completely removed
        $res->assertDontSee('position: fixed; top: 14px; right: 18px;', false);
        $res->assertDontSee('Academic Portal', false);
        
        $res->assertSee('Academic Hub');
        $res->assertSee('Advising service is not connected');
    }
}


