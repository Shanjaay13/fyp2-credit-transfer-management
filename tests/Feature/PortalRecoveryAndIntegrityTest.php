<?php

namespace Tests\Feature;

use App\Mail\PasswordResetMail;
use App\Models\{AcademicRecord, Module, Role, SpecialStatus, StudyPlan, StudentModuleOverride, User};
use App\Services\{OutboundMail, PloSyncService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{DB, Hash, Mail, Storage};
use Tests\TestCase;

class PortalRecoveryAndIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach ([1 => 'Administrator', 2 => 'Dean / PD', 3 => 'Lecturer', 4 => 'Student', 5 => 'Administration Officer'] as $id => $name) {
            Role::firstOrCreate(['id' => $id], ['name' => $name]);
        }
        $this->mock(PloSyncService::class, fn ($mock) => $mock->shouldReceive('sync')->andReturn([]));
    }

    private function person(int $role = 4): User
    {
        return User::factory()->create(['role_id' => $role, 'student_id' => 'STU'.random_int(100000,999999), 'student_type' => 'Normal']);
    }

    public function test_recovery_sends_email_without_exposing_the_token_in_session_or_page(): void
    {
        Mail::fake();
        $user = $this->person();
        $response = $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email]);
        $response->assertSessionHas('status')->assertSessionMissing('reset_url')->assertSessionMissing('user_email');
        Mail::assertSent(PasswordResetMail::class, function ($mail) use ($user) {
            $this->assertTrue($mail->hasTo($user->email));
            $this->assertStringContainsString('/reset-password/', $mail->resetUrl);
            $token = basename(parse_url($mail->resetUrl, PHP_URL_PATH));
            $this->assertTrue(Hash::check($token, DB::table('password_reset_tokens')->where('email', $user->email)->value('token')));
            return true;
        });
        $this->get('/forgot-password')->assertDontSee('Direct Password Reset Link')->assertDontSee('/reset-password/');
    }

    public function test_nonexistent_and_archived_users_receive_the_same_generic_response(): void
    {
        Mail::fake();
        $user = $this->person();
        $user->delete();
        $a = $this->post('/forgot-password', ['email' => $user->email]);
        $a->assertSessionHas('status')->assertSessionHasNoErrors();
        $b = $this->post('/forgot-password', ['email' => 'unknown@university.test']);
        $b->assertSessionHas('status')->assertSessionHasNoErrors();
        Mail::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_mail_failure_is_not_reported_as_success_and_failed_token_is_removed(): void
    {
        $user = $this->person();
        Mail::shouldReceive('to')->once()->andReturnSelf();
        Mail::shouldReceive('send')->once()->andThrow(new \RuntimeException('SMTP unavailable'));
        $this->from('/forgot-password')->post('/forgot-password', ['email' => $user->email])
            ->assertSessionHasErrors('email')->assertSessionMissing('reset_url')->assertSessionMissing('status');
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_repeated_reset_request_does_not_replace_recent_token(): void
    {
        Mail::fake();
        $user = $this->person();
        $this->post('/forgot-password', ['email' => $user->email]);
        $token = DB::table('password_reset_tokens')->value('token');
        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        $this->assertEquals($token, DB::table('password_reset_tokens')->value('token'));
        Mail::assertSentCount(1);
    }

    public function test_expired_and_consumed_tokens_cannot_change_a_password(): void
    {
        Mail::fake();
        $user = $this->person();
        DB::table('password_reset_tokens')->insert(['email' => $user->email, 'token' => Hash::make('expired'), 'created_at' => now()->subMinutes(61)]);
        $payload = ['email' => $user->email, 'token' => 'expired', 'password' => 'NewPassword123!', 'password_confirmation' => 'NewPassword123!'];
        $this->post('/reset-password', $payload)->assertSessionHasErrors('email');
        DB::table('password_reset_tokens')->updateOrInsert(['email' => $user->email], ['token' => Hash::make('valid'), 'created_at' => now()]);
        $payload['token'] = 'valid';
        $oldRememberToken = $user->remember_token;
        $this->post('/reset-password', $payload)->assertRedirect('/login');
        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
        $this->assertNotEquals($oldRememberToken, $user->fresh()->remember_token);
        $payload['password'] = $payload['password_confirmation'] = 'AnotherPassword123!';
        $this->post('/reset-password', $payload)->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
    }

    public function test_recovery_requests_are_rate_limited(): void
    {
        Mail::fake();
        for ($i = 0; $i < 5; $i++) $this->post('/forgot-password', ['email' => 'unknown@university.test'])->assertRedirect();
        $this->post('/forgot-password', ['email' => 'unknown@university.test'])->assertStatus(429);
    }

    public function test_student_cannot_be_assigned_as_credit_transfer_evaluator(): void
    {
        $officer = $this->person(5);
        $student = $this->person();
        $other = $this->person();
        $this->actingAs($officer)->post("/officer/student/{$student->id}/assign-pic", ['assigned_pic_id' => $other->id])->assertSessionHasErrors('assigned_pic_id');
        $this->assertNull($student->fresh()->assigned_pic_id);
    }

    public function test_pic_email_failure_preserves_assignment_and_warns_officer(): void
    {
        $officer = $this->person(5);
        $student = $this->person();
        $pd = $this->person(2);
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('SMTP unavailable'));
        $this->actingAs($officer)->post("/officer/student/{$student->id}/assign-pic", ['assigned_pic_id' => $pd->id])->assertSessionHas('warning');
        $this->assertEquals($pd->id, $student->fresh()->assigned_pic_id);
        $this->assertDatabaseHas('system_notifications', ['user_id' => $pd->id]);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $officer->id, 'action' => 'Assigned Credit Transfer PIC']);
    }

    public function test_registration_requires_paid_evidence_and_credit_transfer_form(): void
    {
        $officer = $this->person(5);
        $payload = ['name'=>'Applicant','email'=>'applicant@university.test','student_id'=>'NEW01','program_code'=>'BAI','intake_semester'=>'Sep-26','intake_type'=>'Intake A','student_type'=>'Credit Transfer','payment_status'=>'pending'];
        $this->actingAs($officer)->post('/officer/student/register', $payload)->assertSessionHasErrors(['payment_status','registration_file','credit_transfer_file']);
        $this->assertDatabaseMissing('users', ['email'=>'applicant@university.test']);
        Storage::fake('public');
        $payload['payment_status'] = 'paid';
        $payload['registration_file'] = UploadedFile::fake()->create('payment.pdf', 20);
        $payload['credit_transfer_file'] = UploadedFile::fake()->create('credit-transfer.pdf', 20);
        $this->post('/officer/student/register', $payload)->assertSessionHasNoErrors();
        $new = User::where('email', 'applicant@university.test')->firstOrFail();
        $this->assertFalse(Hash::check('password', $new->password));
        Storage::disk('public')->assertExists($new->registration_file);
        Storage::disk('public')->assertExists($new->credit_transfer_file);
    }

    public function test_empty_academic_progress_uses_zero_and_never_sample_results(): void
    {
        $student = $this->person();
        $this->actingAs($student)->get('/student/dashboard?view=performance')->assertOk()
            ->assertSee('No graded academic records')->assertSee('Requirement not configured')->assertDontSee('3.67')->assertDontSee('18/90');
        $this->get('/student/dashboard')->assertOk()->assertDontSee('Dean&#039;s List Track')->assertDontSee('+0.42 vs Sem 3');
    }

    public function test_chart_chronology_weighted_gpa_and_unique_credit_totals(): void
    {
        $this->seed(\Tests\Fixtures\PortalFixtures::class);
        $student = $this->person();
        $module = Module::firstOrFail();
        $student->update(['study_plan_id'=>\App\Models\StudyPlan::firstOrFail()->id]);
        $student->studyPlan->linkModule($module->id,['semester_no'=>1]);
        AcademicRecord::create(['student_id'=>$student->id,'module_id'=>$module->id,'grade'=>'A','grade_points'=>4,'completion_semester'=>'Sep 2025','is_latest_passing_attempt'=>true]);
        AcademicRecord::create(['student_id'=>$student->id,'module_id'=>$module->id,'grade'=>'EX','grade_points'=>0,'completion_semester'=>'Credit Transfer','is_latest_passing_attempt'=>true]);
        AcademicRecord::create(['student_id'=>$student->id,'module_id'=>$module->id,'grade'=>'F','grade_points'=>0,'completion_semester'=>'Jan 24','is_latest_passing_attempt'=>false]);
        $response = $this->actingAs($student)->get('/student/dashboard?view=performance')->assertOk();
        $rows = $response->viewData('performanceRows');
        $this->assertEquals(['Jan 24', 'Sep 2025'], array_column($rows, 'label'));
        $this->assertEquals(2, $rows[1]['cgpa']);
        $this->assertEquals($module->credit_hours, $response->viewData('totalCreditsCompleted'));
    }

    public function test_archiving_override_preserves_the_original_record(): void
    {
        $this->seed(\Tests\Fixtures\PortalFixtures::class);
        $student = $this->person();
        $override = StudentModuleOverride::create(['student_id'=>$student->id,'module_id'=>Module::firstOrFail()->id,'override_type'=>'added','semester_no'=>1]);
        $override->delete();
        $this->assertSoftDeleted('student_module_overrides', ['id'=>$override->id]);
        $this->assertNull(StudentModuleOverride::find($override->id));
    }
    public function test_excel_exports_are_valid_workbooks_and_preserve_student_filters(): void
    {
        $this->seed(\Tests\Fixtures\PortalFixtures::class);
        $pd = User::where('role_id', 2)->firstOrFail();
        $student = User::where('role_id', 4)->firstOrFail();
        foreach (['/pd/export-completeness', '/pd/export-study-plans-3x3?type=student'] as $url) {
            $join = str_contains($url, '?') ? '&' : '?';
            $response = $this->actingAs($pd)->get($url.$join.'format=xlsx&studentid='.urlencode($student->student_id));
            $response->assertOk()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            $path = tempnam(sys_get_temp_dir(), 'portal-test-');
            file_put_contents($path, $response->getContent());
            try {
                $zip = new \ZipArchive;
                $this->assertTrue($zip->open($path));
                foreach (['[Content_Types].xml', '_rels/.rels', 'xl/workbook.xml', 'xl/styles.xml', 'xl/worksheets/sheet1.xml'] as $entry) {
                    $xml = $zip->getFromName($entry);
                    $this->assertNotFalse($xml);
                    $dom = new \DOMDocument;
                    $this->assertTrue($dom->loadXML($xml));
                }
                $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
                $this->assertStringContainsString($student->student_id, $sheet);
                $other = User::where('role_id', 4)->where('id', '!=', $student->id)->first();
                if ($other) $this->assertStringNotContainsString($other->student_id, $sheet);
                $zip->close();
            } finally {
                unlink($path);
            }
        }
    }

    public function test_every_role_dashboard_section_and_main_read_pages_render(): void
    {
        $this->seed(\Tests\Fixtures\PortalFixtures::class);
        $cases = [
            1 => ['/admin/dashboard', '/admin/dashboard?view=students', '/admin/dashboard?view=staff', '/admin/dashboard?view=curriculum', '/admin/dashboard?view=compliance&tab=regs', '/admin/dashboard?view=compliance&tab=logs', '/admin/dashboard?view=compliance&tab=db'],
            2 => ['/pd/dashboard', '/pd/dashboard?view=approvals', '/pd/dashboard?view=students', '/pd/dashboard?view=plans', '/pd/dashboard?view=transfer', '/pd/dashboard?view=duplicate', '/dean/dashboard'],
            3 => ['/lecturer/dashboard', '/lecturer/dashboard?view=students', '/lecturer/dashboard?view=plans'],
            4 => ['/student/dashboard', '/student/dashboard?view=performance', '/student/dashboard?view=plan', '/student/dashboard?view=mqa'],
            5 => ['/officer/dashboard', '/officer/dashboard?view=students', '/officer/dashboard?view=staff', '/officer/dashboard?view=subaccounts', '/officer/dashboard?view=logs'],
            6 => ['/admissions/dashboard'],
        ];
        foreach ($cases as $role => $urls) {
            $user = User::where('role_id', $role)->when($role === 2, fn ($query) => $query->where('staff_position', 'dean'))->orderBy('id')->firstOrFail();
            foreach ($urls as $url) {
                $response = $this->actingAs($user)->get($url)->assertOk()->assertSee('css/portal.css', false)->assertSee('js/portal.js', false);
                if ($directory = getenv('PORTAL_RENDER_DIR')) {
                    file_put_contents($directory.'/'.md5($url).'.html', $response->getContent());
                }
            }
        }
    }

    public function test_import_rejects_malformed_csv_before_creating_student_records(): void
    {
        $admin = $this->person(1);
        $file = UploadedFile::fake()->createWithContent('roster.csv', "student_id,full_name,academic_program,current_semester,institutional_email,default_password\nNEW1,Name,BAI,1,new@university.test,password123,EXTRA");
        $this->actingAs($admin)->post('/admin/import-roster', ['roster_file'=>$file, 'payment_status'=>'paid', 'registration_file'=>UploadedFile::fake()->create('payment.pdf', 20), 'intake_semester'=>'Sep-26', 'intake_type'=>'Intake A'])->assertSessionHasErrors('file');
        $this->assertDatabaseMissing('users', ['student_id'=>'NEW1']);
    }

    public function test_xlsx_import_reads_cells_without_treating_the_zip_as_csv(): void
    {
        $this->get('/?format=xlsx');
        request()->query->set('format', 'xlsx');
        $callback = function () {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['module_code','module_name','credit_hours']);
            fputcsv($handle, ['CS101','Programming, foundations',3]);
            fclose($handle);
        };
        $response = \App\Services\AcademicExport::respond($callback, 'modules.csv', []);
        $path = tempnam(sys_get_temp_dir(), 'portal-xlsx-');
        file_put_contents($path, $response->getContent());
        try {
            $csv = \App\Services\TabularFile::openCsv($path);
            $this->assertEquals(['module_code','module_name','credit_hours'], fgetcsv($csv));
            $this->assertEquals(['CS101','Programming, foundations','3'], fgetcsv($csv));
            fclose($csv);
        } finally {
            unlink($path);
        }
    }

}
