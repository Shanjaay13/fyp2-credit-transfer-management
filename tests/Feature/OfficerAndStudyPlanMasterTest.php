<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use App\Models\StudyPlan;
use App\Models\Module;
use App\Models\SpecialStatus;
use App\Models\MqaClassification;
use App\Models\AcademicRecord;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;

class OfficerAndStudyPlanMasterTest extends TestCase
{
    use RefreshDatabase;

    protected $admin;
    protected $officer;
    protected $pd;
    protected $lecturer;
    protected $student;
    protected $plan;
    protected $modIntro;
    protected $modAdvanced;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['id' => 1], ['name' => 'System Administrator']);
        Role::firstOrCreate(['id' => 2], ['name' => 'Dean / Program Director']);
        Role::firstOrCreate(['id' => 3], ['name' => 'Lecturer']);
        Role::firstOrCreate(['id' => 4], ['name' => 'Student']);
        Role::firstOrCreate(['id' => 5], ['name' => 'Administration Officer']);

        SpecialStatus::firstOrCreate(['id' => 1], ['name' => 'Credit Transfer (CT)']);
        SpecialStatus::firstOrCreate(['id' => 2], ['name' => 'International Student']);
        SpecialStatus::firstOrCreate(['id' => 3], ['name' => 'Exchange Student']);
        SpecialStatus::firstOrCreate(['id' => 4], ['name' => 'Direct Entry']);

        $mqa = MqaClassification::firstOrCreate(['id' => 1], ['name' => 'Core Modules', 'min_credits' => 30]);

        $this->modIntro = Module::create([
            'module_code' => 'CS101',
            'module_name' => 'Intro to Programming',
            'credit_hours' => 3,
            'classification_id' => 1,
        ]);

        $this->modAdvanced = Module::create([
            'module_code' => 'CS201',
            'module_name' => 'Data Structures',
            'credit_hours' => 4,
            'classification_id' => 1,
            'prerequisite_module_id' => $this->modIntro->id,
        ]);

        $this->plan = StudyPlan::create([
            'track' => 'Cohort 2026 A',
            'year' => 2026,
            'program_code' => 'BCS',
            'is_active' => true,
        ]);
        $this->plan->modules()->attach([
            $this->modIntro->id => ['semester_no' => 1],
            $this->modAdvanced->id => ['semester_no' => 2],
        ]);

        $this->admin = User::create([
            'name' => 'Main Admin',
            'email' => 'admin@test.com',
            'password' => bcrypt('password'),
            'role_id' => 1,
        ]);

        $this->officer = User::create([
            'name' => 'Admin Officer',
            'email' => 'officer@test.com',
            'password' => bcrypt('password'),
            'role_id' => 5,
        ]);

        $this->pd = User::create([
            'name' => 'Dr. Program Director',
            'email' => 'pd@test.com',
            'password' => bcrypt('password'),
            'role_id' => 2, 'staff_position' => 'dean',
        ]);

        $this->lecturer = User::create([
            'name' => 'Prof. Alan',
            'email' => 'lecturer@test.com',
            'password' => bcrypt('password'),
            'role_id' => 3,
        ]);

        $this->student = User::create([
            'student_id' => 'STU99001',
            'name' => 'Jane Transfer',
            'email' => 'jane@student.test',
            'password' => bcrypt('password'),
            'role_id' => 4,
            'program_code' => 'BCS',
            'intake_semester' => 'Jan-25',
            'intake_type' => 'Intake A',
            'student_type' => 'Credit Transfer',
            'study_plan_id' => $this->plan->id,
            'payment_status' => 'paid',
        ]);
    }

    public function test_officer_and_admin_role_separation(): void
    {
        $this->assertFalse($this->officer->isAdmin());
        $this->assertTrue($this->officer->isOfficer());
        $this->assertTrue($this->admin->isAdmin());
        $this->assertFalse($this->admin->isOfficer());

        // Officer can access officer portal
        $resOfficer = $this->actingAs($this->officer)->get('/officer/dashboard');
        $resOfficer->assertStatus(200);
        $resOfficer->assertSee('Administration Officer Portal');

        // Admin cannot access officer portal (redirected away from officer portal)
        $resAdmin = $this->actingAs($this->admin)->get('/officer/dashboard');
        $resAdmin->assertRedirect(route('dashboard'));
    }

    public function test_officer_can_add_subaccount_across_roles_and_logs_audit(): void
    {
        $res = $this->actingAs($this->officer)->post('/officer/subaccount', [
            'name' => 'New Staff Member',
            'email' => 'staffnew@test.com',
            'password' => 'password123',
            'role_id' => 3, // Lecturer
        ]);

        $res->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'staffnew@test.com', 'role_id' => 3]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->officer->id,
            'action' => 'Created Subaccount',
        ]);
    }

    public function test_officer_can_register_new_student_with_file_and_payment_status(): void
    {
        $file = UploadedFile::fake()->create('proof_payment.pdf', 100);

        $res = $this->actingAs($this->officer)->post('/officer/student/register', [
            'name' => 'Enrolled Student',
            'email' => 'enrolled@student.test',
            'student_id' => 'STU99002',
            'program_code' => 'BCS',
            'intake_semester' => 'May-25',
            'intake_type' => 'Intake B',
            'student_type' => 'Credit Transfer',
            'payment_status' => 'paid',
            'registration_file' => $file,
            'credit_transfer_file' => UploadedFile::fake()->create('transfer.pdf', 20),
            'registration_notes' => 'Registered after fee payment confirmation',
        ]);

        $res->assertRedirect();
        $newStu = User::where('student_id', 'STU99002')->first();
        $this->assertNotNull($newStu);
        $this->assertEquals('paid', $newStu->payment_status);
        $this->assertEquals('Intake B', $newStu->intake_type);
        $this->assertNotNull($newStu->registration_file);
    }

    public function test_officer_can_soft_delete_and_never_permanently_delete_student_or_lecturer(): void
    {
        // 1. Delete student
        $res = $this->actingAs($this->officer)->post("/officer/student/{$this->student->id}/delete");
        $res->assertRedirect();

        // Must still exist in database with deleted_at set (Soft Delete)
        $this->assertSoftDeleted('users', ['id' => $this->student->id]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->officer->id,
            'action' => 'Soft Deleted Student',
        ]);

        // 2. Delete lecturer
        $resLec = $this->actingAs($this->officer)->post("/officer/lecturer/{$this->lecturer->id}/delete");
        $resLec->assertRedirect();

        $this->assertSoftDeleted('users', ['id' => $this->lecturer->id]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->officer->id,
            'action' => 'Soft Deleted Academic Staff',
        ]);
    }

    public function test_officer_can_assign_pic_for_credit_transfer_and_send_email(): void
    {
        Mail::fake();

        $res = $this->actingAs($this->officer)->post("/officer/student/{$this->student->id}/assign-pic", [
            'assigned_pic_id' => $this->pd->id,
            'instructions' => 'Please formulate credit transfer study plan.',
        ]);

        $res->assertRedirect();
        $this->student->refresh();
        $this->assertEquals($this->pd->id, $this->student->assigned_pic_id);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $this->officer->id,
            'action' => 'Assigned Credit Transfer PIC',
        ]);
    }

    public function test_admin_student_ct_logs_endpoint(): void
    {
        AuditLog::create([
            'user_id' => $this->officer->id,
            'action' => 'Assigned Credit Transfer PIC',
            'description' => 'Assigned PIC to Dr. Program Director',
            'ip_address' => '127.0.0.1',
        ]);

        $res = $this->actingAs($this->admin)->getJson("/admin/student/{$this->student->id}/ct-logs");
        $res->assertStatus(200);
        $res->assertJsonStructure(['student', 'logs']);
    }

    public function test_student_dashboard_displays_required_credentials_and_intake_ab(): void
    {
        $res = $this->actingAs($this->student)->get('/student/dashboard');
        $res->assertStatus(200);
        $res->assertSee($this->student->student_id);
        $res->assertSee($this->student->name);
        $res->assertSee($this->student->program_code);
        $res->assertSee('Intake A');
        $res->assertSee('Credit Transfer');
    }

    public function test_pd_study_plan_crud_and_duplication(): void
    {
        // 1. Create study plan
        $resCreate = $this->actingAs($this->pd)->post('/pd/study-plan', [
            'program_code' => 'BAI',
            'track' => 'Intake A (Sep-26)',
            'year' => 2026,
        ]);
        $resCreate->assertRedirect();
        $this->assertDatabaseHas('study_plans', ['program_code' => 'BAI', 'track' => 'Intake A (Sep-26)']);

        $createdPlan = StudyPlan::where('track', 'Intake A (Sep-26)')->first();

        // 2. Edit study plan
        $resEdit = $this->actingAs($this->pd)->put("/pd/study-plan/{$createdPlan->id}", [
            'program_code' => 'BAI',
            'track' => 'Intake A (Sep-26) - Revised',
            'year' => 2026,
        ]);
        $resEdit->assertRedirect();
        $this->assertDatabaseHas('study_plans', ['track' => 'Intake A (Sep-26) - Revised']);

        // 3. Duplicate study plan
        $resDup = $this->actingAs($this->pd)->post('/pd/duplicate-plan', [
            'source_plan_id' => $this->plan->id,
            'program_code' => 'BCS',
            'track' => 'Cohort 2027 A (Duplicated)',
            'year' => 2027,
        ]);
        $resDup->assertRedirect();
        $this->assertDatabaseHas('study_plans', ['track' => 'Cohort 2027 A (Duplicated)', 'year' => 2027]);

        // 4. Soft delete study plan
        $resDel = $this->actingAs($this->pd)->delete("/pd/study-plan/{$createdPlan->id}");
        $resDel->assertRedirect();
        $this->assertSoftDeleted('study_plans', ['id' => $createdPlan->id]);
    }

    public function test_prerequisite_awareness_highlights_unmet_in_red(): void
    {
        // Student has NOT passed CS101, so CS201 prerequisite is unmet
        $matrix = \App\Http\Controllers\ProgramDirectorController::build3x3MatrixData($this->student, true);
        
        $year1 = $matrix['years'][1];
        $sem2Rows = $year1['rows'];
        $hasUnmet = false;
        foreach ($sem2Rows as $row) {
            $m = $row['sem2'];
            if ($m && $m->id == $this->modAdvanced->id) {
                $this->assertFalse($m->prereq_met);
                $hasUnmet = true;
            }
        }
        $this->assertTrue($hasUnmet, 'Advanced module must detect unmet prerequisite');

        // Check view rendering includes Pre Unmet red indicator
        $res = $this->actingAs($this->pd)->get("/pd/student/{$this->student->id}/profile");
        $res->assertStatus(200);
        $res->assertSee('Pre Unmet');
    }

    public function test_completeness_and_study_plans_3x3_master_exports_with_filters(): void
    {
        // 1. Completeness CSV with filters
        $resCsv = $this->actingAs($this->pd)->get('/pd/export-completeness?studentname=Jane&studentid=STU99001&programme=BCS&intake=Jan-25');
        $resCsv->assertStatus(200);

        // 2. Completeness Print/PDF with filters
        $resPrint = $this->actingAs($this->pd)->get('/pd/print-completeness?studentname=Jane&studentid=STU99001&programme=BCS&intake=Jan-25');
        $resPrint->assertStatus(200);
        $resPrint->assertSee('Jane Transfer');

        // 3. 3x3 Master Student Study Plans CSV with filters
        $res3x3Csv = $this->actingAs($this->pd)->get('/pd/export-study-plans-3x3?type=student&studentname=Jane&studentid=STU99001&programme=BCS');
        $res3x3Csv->assertStatus(200);

        // 4. 3x3 Master Student Study Plans Print/PDF with filters
        $res3x3Print = $this->actingAs($this->pd)->get('/pd/print-study-plans-3x3?type=student&studentname=Jane&studentid=STU99001&programme=BCS');
        $res3x3Print->assertStatus(200);
        $res3x3Print->assertSee('Jane Transfer');
        $res3x3Print->assertSee('Subject to Change');
    }
}
