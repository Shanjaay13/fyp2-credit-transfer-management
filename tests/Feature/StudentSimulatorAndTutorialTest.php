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
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class StudentSimulatorAndTutorialTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Roles
        Role::create(['id' => 1, 'name' => 'System Administrator']);
        Role::create(['id' => 2, 'name' => 'Dean / Program Director']);
        Role::create(['id' => 3, 'name' => 'Lecturer']);
        Role::create(['id' => 4, 'name' => 'Student']);

        // Special Statuses
        SpecialStatus::create(['id' => 1, 'name' => 'Credit Transfer (CT)']);
        SpecialStatus::create(['id' => 2, 'name' => 'International Student']);
        SpecialStatus::create(['id' => 3, 'name' => 'Exchange Student']);
        SpecialStatus::create(['id' => 4, 'name' => 'Direct Entry']);

        // MQA Classifications
        MqaClassification::create(['id' => 1, 'name' => 'Compulsory Modules', 'min_credits' => 8]);
        MqaClassification::create(['id' => 2, 'name' => 'Core Modules', 'min_credits' => 30]);
        MqaClassification::create(['id' => 3, 'name' => 'Discipline Modules', 'min_credits' => 36]);
        MqaClassification::create(['id' => 4, 'name' => 'Industry Training', 'min_credits' => 10]);
        MqaClassification::create(['id' => 5, 'name' => 'Elective Modules', 'min_credits' => 6]);

        // Modules
        Module::create(['id' => 1, 'module_code' => 'MPU3113', 'module_name' => 'Hubungan Etnik', 'credit_hours' => 3, 'classification_id' => 1]);
        Module::create(['id' => 2, 'module_code' => 'BAI21273', 'module_name' => 'Programming Fundamentals', 'credit_hours' => 3, 'classification_id' => 2]);

        // Study Plan
        $plan = StudyPlan::create([
            'id' => 1,
            'track' => 'Artificial Intelligence (Core Track)',
            'year' => 2026,
            'program_code' => 'BAI',
            'is_active' => true
        ]);
        $plan->modules()->attach([1 => ['semester_no' => 1], 2 => ['semester_no' => 1]]);

        // Student User
        User::create([
            'id' => 5,
            'student_id' => 'BAI2026001',
            'name' => 'Student User',
            'email' => 'student@test.com',
            'password' => bcrypt('password'),
            'role_id' => 4,
            'program_code' => 'BAI',
            'study_plan_id' => 1,
            'student_type' => 'Normal'
        ]);
    }

    public function test_student_dashboard_renders_credit_transfer_lifecycle_card(): void
    {
        $student = User::where('role_id', 4)->first();
        $this->assertNotNull($student, 'Student user should exist');

        $response = $this->actingAs($student)->get('/student/dashboard');
        $response->assertStatus(200);

        // Verify Credit Transfer Lifecycle card is displayed
        $response->assertSee('Credit Transfer Application', false);
        $response->assertSee('Choose PDF/Document');

        // Verify System Tutorial is removed
        $response->assertDontSee('system-tutorial-modal');
    }

    public function test_what_if_simulator_is_removed_from_student_dashboard(): void
    {
        $student = User::where('role_id', 4)->first();
        $this->assertNotNull($student);

        $response = $this->actingAs($student)->get('/student/dashboard');
        $response->assertStatus(200);

        // Verify What-If Simulator is completely removed
        $response->assertDontSee('What-If Simulator', false);
        $response->assertDontSee('sim-credit-load-slider', false);
    }

    public function test_student_credit_transfer_upload_via_ajax_and_status_update(): void
    {
        Storage::fake('public');

        $student = User::where('role_id', 4)->first();
        $file = UploadedFile::fake()->create('syllabus_comparison.pdf', 300, 'application/pdf');

        $response = $this->actingAs($student)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->post('/student/upload-credit-transfer', [
                'credit_transfer_file' => $file
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'status' => 'pending'
        ]);

        $student->refresh();
        $this->assertEquals('pending', $student->credit_transfer_status);
        $this->assertEquals('Credit Transfer', $student->student_type);
        $this->assertNotNull($student->credit_transfer_file);
        Storage::disk('public')->assertExists($student->credit_transfer_file);
    }

    public function test_mailchimp_style_login_page_renders_with_raffles_orange_theme(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);

        // Core layout assertions
        $response->assertSee('Log in', false);
        $response->assertSee('Username or Email', false);
        $response->assertSee('Password', false);
        $response->assertSee('Show', false);
        $response->assertSee('Keep me logged in', false);
        $response->assertSee('Forgot username?', false);
        $response->assertSee('Forgot password?', false);
        $response->assertSee("Can't log in?", false);
        $response->assertSee('Student Registration Information', false);
        $response->assertSee('Raffles University Academic Portal', false);
        $response->assertDontSee('auth-brand-badge', false);
        $response->assertSee('#ea580c', false);
        // Ensure no dummy alert links exist
        $response->assertDontSee("alert('Please contact the Raffles", false);
    }

    public function test_public_signup_cannot_bypass_verified_admin_registration(): void
    {
        $this->get('/register')->assertOk()->assertSee('payment and supporting documents');
        $this->post('/register', ['email'=>'unverified@example.test','password'=>'secret123'])
            ->assertRedirect(route('register'));
        $this->assertDatabaseMissing('users', ['email'=>'unverified@example.test']);
        $this->assertGuest();
    }

    public function test_forgot_password_and_reset_workflow(): void
    {
        $student = User::where('role_id', 4)->first();

        // 1. Request reset link
        $getForgot = $this->get('/forgot-password');
        $getForgot->assertStatus(200);
        $getForgot->assertSee('Forgot Password', false);

        $sendLink = $this->post('/forgot-password', [
            'email' => $student->email,
        ]);
        $sendLink->assertSessionHas('status');

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $student->email,
        ]);

        // Verify the email template renders real steps and actual email link without fabrication
        $testResetUrl = route('password.reset', ['token' => 'sample_token_xyz', 'email' => $student->email]);
        $emailHtml = view('emails.password-reset', ['user' => $student, 'resetUrl' => $testResetUrl])->render();
        $this->assertStringContainsString('Step-by-Step Instructions to Reset Your Password', $emailHtml);
        $this->assertStringContainsString('Open the Reset Form', $emailHtml);
        $this->assertStringContainsString('Enter Your New Password', $emailHtml);
        $this->assertStringContainsString('Confirm and Save', $emailHtml);
        $this->assertStringContainsString('Log In to Your Account', $emailHtml);
        $this->assertStringContainsString('Actual Direct Reset Link', $emailHtml);
        $this->assertStringContainsString($testResetUrl, $emailHtml);

        // 2. Fetch token and test reset
        $token = 'test_token_1234567890_abcdef';
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $student->email],
            ['token' => Hash::make($token), 'created_at' => now()]
        );

        $getReset = $this->get("/reset-password/{$token}?email=" . urlencode($student->email));
        $getReset->assertStatus(200);
        $getReset->assertSee('Create New Password', false);

        // 3. Submit new password
        $postReset = $this->post('/reset-password', [
            'token' => $token,
            'email' => $student->email,
            'password' => 'new_secure_pass123',
            'password_confirmation' => 'new_secure_pass123',
        ]);

        $postReset->assertRedirect(route('login'));
        $postReset->assertSessionHas('success');

        // Token should be removed
        $this->assertDatabaseMissing('password_reset_tokens', [
            'email' => $student->email,
        ]);

        // Student can now log in with the new password
        $loginRes = $this->post('/login', [
            'email' => $student->email,
            'password' => 'new_secure_pass123',
        ]);
        $loginRes->assertRedirect(route('dashboard'));
    }

    public function test_forgot_username_workflow(): void
    {
        $student = User::where('role_id', 4)->first();

        $getForm = $this->get('/forgot-username');
        $getForm->assertStatus(200);
        $getForm->assertSee('Forgot Username?', false);

        $postRes = $this->post('/forgot-username', [
            'email' => $student->email,
        ]);
        $postRes->assertSessionHas('status');
        $postRes->assertSessionHas('retrieved_email', $student->email);
    }

    public function test_login_help_page_is_accessible(): void
    {
        $response = $this->get('/login-help');
        $response->assertStatus(200);
        $response->assertSee("Can't Log In?", false);
        $response->assertSee('Reset Forgotten Password', false);
        $response->assertSee('Retrieve Username', false);
        $response->assertSee('Student Registration Information', false);
        $response->assertSee('Office of the Academic Registrar', false);
    }
}

