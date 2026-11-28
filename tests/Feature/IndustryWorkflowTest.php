<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\ApplicationDocument;
use App\Models\FollowUpTask;
use App\Models\IntakeCohort;
use App\Models\PlanRevision;
use App\Models\StudyPlan;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\PortalBackup;
use App\Services\Totp;
use App\Support\ApplicationChecklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Fixtures\PortalFixtures;
use Tests\TestCase;

class IndustryWorkflowTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Fixtures\GovernanceFixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PortalFixtures::class);
        Mail::fake();
        Storage::fake('local');
        Storage::fake('public');
    }

    private function role(int $id): User
    {
        return User::where('role_id', $id)->firstOrFail();
    }

    private function application(array $extra = []): Application
    {
        return Application::create(array_merge(['reference' => (string) Str::uuid(), 'name' => 'Verified Applicant', 'email' => 'new-student@university.test', 'student_id' => 'NEW-2026', 'program_code' => 'BAI', 'intake' => 'Sep-26', 'intake_type' => 'A', 'student_type' => 'Credit Transfer', 'created_by' => $this->role(5)->id], $extra));
    }

    private function document(Application $a, string $kind, bool $verified = true): ApplicationDocument
    {
        Storage::disk('local')->put('application-documents/'.$kind.'.pdf', 'evidence');

        return $a->documents()->create(['kind' => $kind, 'path' => 'application-documents/'.$kind.'.pdf', 'original_name' => $kind.'.pdf', 'uploaded_by' => $this->role(5)->id, 'verified_by' => $verified ? $this->role(5)->id : null, 'verified_at' => $verified ? now() : null]);
    }

    public function test_all_roles_can_render_their_scoped_new_pages(): void
    {
        foreach ([1, 2, 3, 4, 5, 6] as $role) {
            $this->actingAs($this->role($role))->get('/applications')->assertOk()->assertSee('Applications');
            $this->get('/security')->assertOk();
        }foreach ([3, 4] as $role) {
            $this->actingAs($this->role($role))->get('/follow-ups')->assertOk();
        }$this->actingAs($this->role(1))->get('/operations')->assertOk();
        $this->actingAs($this->role(2))->get('/plan-publication')->assertOk();
    }

    public function test_officer_creates_pre_enrollment_record_without_creating_login_or_results(): void
    {
        $before = User::count();
        $this->actingAs($this->role(5))->post('/applications', ['name' => 'Future Person', 'email' => 'future@university.test', 'program_code' => 'BAI', 'intake' => IntakeCohort::firstOrFail()->code, 'source_institution' => 'Test institution', 'source_qualification' => 'Test qualification', 'application_checklist_file' => UploadedFile::fake()->create('checklist.pdf', 10, 'application/pdf'), 'application_form_file' => UploadedFile::fake()->create('application.pdf', 10, 'application/pdf'), 'credit_transfer_file' => UploadedFile::fake()->create('form.pdf', 10, 'application/pdf'), 'transcript_file' => UploadedFile::fake()->create('transcript.pdf', 10, 'application/pdf')])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals($before, User::count());
        $this->assertDatabaseHas('applications', ['email' => 'future@university.test', 'status' => 'submitted']);
        $this->actingAs($this->role(4))->post('/applications', [])->assertForbidden();
    }

    public function test_student_cannot_see_other_applications_or_their_documents(): void
    {
        $a = $this->application();
        $d = $this->document($a, 'registration');
        $student = $this->role(4);
        $own = $this->application(['user_id' => $student->id, 'name' => 'Own Student', 'email' => $student->email, 'student_id' => $student->student_id]);
        $this->actingAs($student)->get('/applications')->assertSee('Own Student')->assertDontSee('Verified Applicant');
        $this->get('/application-documents/'.$d->id)->assertNotFound();
        $this->post('/applications/'.$a->id.'/update', [])->assertForbidden();
        $this->actingAs($this->role(3))->get('/applications')->assertDontSee('Own Student')->assertDontSee('Verified Applicant');
    }

    public function test_checklist_payment_verification_and_duplicate_reference_controls(): void
    {
        $a = $this->application();
        $this->actingAs($this->role(5))->post('/applications/'.$a->id.'/payment', ['payment_reference' => 'BANK-100', 'confirmed' => 1])->assertStatus(422);
        $doc = $this->document($a, 'payment', false);
        $this->post('/application-documents/'.$doc->id.'/verify')->assertRedirect();
        $this->post('/applications/'.$a->id.'/payment', ['payment_reference' => 'bank-100', 'confirmed' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals('BANK-100', $a->fresh()->payment_reference);
        $other = $this->application(['email' => 'other@test.test', 'student_id' => 'OTHER']);
        $this->document($other, 'payment');
        $this->post('/applications/'.$other->id.'/payment', ['payment_reference' => 'BANK-100', 'confirmed' => 1])->assertSessionHasErrors('payment_reference');
        $this->actingAs($this->role(2))->post('/applications/'.$a->id.'/payment', [])->assertForbidden();
    }

    public function test_replacement_document_invalidates_prior_verification_and_preserves_history(): void
    {
        $a = $this->application(['payment_reference' => 'BANK-100', 'payment_verified_at' => now(), 'payment_verified_by' => $this->role(5)->id]);
        $old = $this->document($a, 'payment');
        $this->actingAs($this->role(5))->post('/applications/'.$a->id.'/documents', ['kind' => 'payment', 'document' => UploadedFile::fake()->create('corrected.pdf', 10, 'application/pdf')])->assertRedirect();
        $this->assertSoftDeleted('application_documents', ['id' => $old->id]);
        $this->assertNull($a->fresh()->payment_verified_at);
        $this->assertNull($a->fresh()->payment_reference);
        $this->assertCount(1, $a->fresh()->documents);
        $this->assertNull($a->fresh()->documents->first()->verified_at);
    }

    public function test_enrollment_requires_every_requirement_then_retains_evidence_for_existing_workflows(): void
    {
        $a = $this->application();
        $officer = $this->role(5);
        $this->actingAs($officer)->post('/applications/'.$a->id.'/enroll')->assertStatus(422);
        foreach (['application_checklist', 'registration', 'payment', 'credit_transfer', 'transcript'] as $kind) {
            $this->document($a, $kind);
        }$p = StudyPlan::firstOrFail();
        $p->update(['publication_status' => 'published']);
        $rev = PlanRevision::create(['study_plan_id' => $p->id, 'version' => 1, 'status' => 'published', 'snapshot' => ['program_code' => 'BAI', 'track' => 'Intake A', 'modules' => []], 'notes' => 'Verified', 'created_by' => $this->role(2)->id]);
        $a->update(['plan_revision_id' => $rev->id, 'payment_reference' => 'BANK-FINAL', 'payment_verified_at' => now(), 'payment_verified_by' => $officer->id]);
        $checklist = [];
        foreach (ApplicationChecklist::items() as $key => $item) {
            $checklist[$key] = ['status' => 'verified'];
        }
        $a->update(['application_checklist' => $checklist, 'assigned_pic_id' => $this->role(2)->id, 'assigned_at' => now()]);
        $a->update(['handoff_fingerprint' => $a->handoffFingerprint()]);
        $a->assessments()->create(['version' => 1, 'reviewer_id' => $this->role(2)->id, 'study_plan_id' => $p->id, 'intake_track' => 'A', 'status' => 'reviewed', 'handoff_fingerprint' => $a->handoff_fingerprint, 'reviewed_at' => now()]);
        $this->approveFixtureEligibility($a);
        app(\App\Services\Academic\Awards::class)->approve($a,$this->role(1)->id,'Synthetic zero-credit decision.');
        $this->post('/applications/'.$a->id.'/enroll')->assertRedirect()->assertSessionHasNoErrors();
        $student = User::where('email', $a->email)->firstOrFail();
        $this->assertEquals('enrolled', $a->fresh()->status);
        $this->assertEquals($student->id, $a->fresh()->user_id);
        $this->assertEquals('Intake A', $student->intake_type);
        $this->assertNotEmpty($student->credit_transfer_file);
        $this->assertNotEmpty($student->registration_file);
        $this->assertEquals(0, $student->academicRecords()->count());
        $this->actingAs($student)->get('/storage/'.$student->credit_transfer_file)->assertOk();
        $this->actingAs($officer)->post('/applications/'.$a->id.'/enroll')->assertStatus(422);
    }

    public function test_tasks_are_assignee_scoped_and_only_shared_tasks_notify_student(): void
    {
        $lecturer = $this->role(3);
        $student = $this->role(4);
        $student->update(['assigned_pic_id' => $lecturer->id]);
        $other = User::create(['name' => 'Other Lecturer', 'email' => 'second-lecturer@test.test', 'password' => Hash::make('Test-Password-2026'), 'role_id' => 3]);
        $this->actingAs($other)->post('/follow-ups', ['student_id' => $student->id, 'title' => 'Forbidden', 'due_date' => now()->addDay()->toDateString()])->assertNotFound();
        $this->actingAs($lecturer)->post('/follow-ups', ['student_id' => $student->id, 'title' => 'Private note', 'details' => 'Private clinical concern', 'due_date' => now()->addDay()->toDateString()])->assertRedirect();
        $this->assertEquals(0, SystemNotification::where('title', 'New follow-up task')->count());
        $this->post('/follow-ups', ['student_id' => $student->id, 'title' => 'Submit evidence', 'due_date' => now()->addDay()->toDateString(), 'student_visible' => 1])->assertRedirect();
        $shared = FollowUpTask::where('title', 'Submit evidence')->firstOrFail();
        $this->assertEquals(1, SystemNotification::where('user_id', $student->id)->where('title', 'New follow-up task')->count());
        $this->actingAs($student)->get('/follow-ups')->assertSee('Submit evidence')->assertDontSee('Private note')->assertDontSee('Private clinical concern');
        $this->post('/follow-ups/'.$shared->id.'/complete')->assertNotFound();
        $this->actingAs($other)->post('/follow-ups/'.$shared->id.'/complete')->assertNotFound();
        $this->actingAs($lecturer)->post('/follow-ups/'.$shared->id.'/complete')->assertRedirect();
        $this->assertNotNull($shared->fresh()->completed_at);
    }

    public function test_version_review_requires_dean_and_locks_published_plan(): void
    {
        $pd = $this->role(2);
        $pd->forceFill(['staff_position' => 'pd'])->save();
        $dean = User::create(['name' => 'Dean Reviewer', 'email' => 'review-dean@test.test', 'password' => Hash::make('Test-Password-2026'), 'role_id' => 2, 'staff_position' => 'dean']);
        $p = StudyPlan::with('modules')->firstOrFail();
        $this->actingAs($pd)->post('/plan-publication', ['study_plan_id' => $p->id, 'notes' => 'Blocked PD action'])->assertForbidden();
        $this->actingAs($dean)->post('/plan-publication', ['study_plan_id' => $p->id, 'notes' => 'Initial review'])->assertRedirect();
        $rev = PlanRevision::latest('id')->firstOrFail();
        $this->assertNotEmpty($rev->snapshot['modules']);
        $this->post('/plan-publication/'.$rev->id.'/publish')->assertStatus(422);
        $this->actingAs($pd)->post('/plan-publication/'.$rev->id.'/approve')->assertForbidden();
        $this->actingAs($dean)->post('/plan-publication/'.$rev->id.'/approve')->assertRedirect();
        $this->actingAs($pd)->post('/plan-publication/'.$rev->id.'/publish')->assertForbidden();
        $this->actingAs($dean)->post('/plan-publication/'.$rev->id.'/publish')->assertRedirect();
        $this->assertEquals('published', $p->fresh()->publication_status);
        $this->put('/pd/study-plan/'.$p->id, ['track' => 'Changed', 'year' => 2026, 'program_code' => $p->program_code])->assertStatus(422);
        $this->assertNotEquals('Changed', $p->fresh()->track);
    }

    public function test_editing_a_draft_supersedes_its_previous_snapshot(): void
    {
        $p = StudyPlan::firstOrFail();
        $this->actingAs($this->role(2))->post('/plan-publication', ['study_plan_id' => $p->id, 'notes' => 'Before edit'])->assertRedirect();
        $rev = PlanRevision::latest('id')->firstOrFail();
        $original = $rev->snapshot;
        $p->update(['track' => 'Changed draft']);
        $this->assertEquals('superseded', $rev->fresh()->status);
        $this->assertEquals($original, $rev->fresh()->snapshot);
        $this->post('/plan-publication', ['study_plan_id' => $p->id, 'notes' => 'After edit'])->assertRedirect();
        $this->assertEquals(2, PlanRevision::where('study_plan_id', $p->id)->max('version'));
    }

    public function test_totp_matches_rfc6238_sha1_test_vectors(): void
    {
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
        foreach ([59 => '94287082', 1111111109 => '07081804', 1111111111 => '14050471', 1234567890 => '89005924', 2000000000 => '69279037', 20000000000 => '65353130'] as $time => $code) {
            $this->assertEquals($code, Totp::code($secret, intdiv($time, 30), 8));
        }
    }

    public function test_mfa_challenge_blocks_access_rejects_replays_and_consumes_recovery_code(): void
    {
        $u = $this->role(1);
        $secret = Totp::secret();
        $u->forceFill(['password' => Hash::make('Secure-Test-2026'), 'mfa_secret' => $secret, 'mfa_confirmed_at' => now(), 'mfa_recovery_codes' => [Hash::make('one-use-recovery')]])->save();
        $this->assertNotEquals($secret, DB::table('users')->where('id', $u->id)->value('mfa_secret'));
        $this->post('/login', ['email' => $u->email, 'password' => 'Secure-Test-2026'])->assertRedirect('/mfa-challenge');
        $this->assertGuest();
        $this->post('/mfa-challenge', ['code' => '000'])->assertSessionHasErrors('code');
        $code = Totp::code($secret, intdiv(time(), 30));
        $this->post('/mfa-challenge', ['code' => $code])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($u);
        $this->post('/logout');
        $this->post('/login', ['email' => $u->email, 'password' => 'Secure-Test-2026']);
        $this->post('/mfa-challenge', ['code' => $code])->assertSessionHasErrors('code');
        $this->post('/mfa-challenge', ['code' => 'one-use-recovery'])->assertRedirect('/dashboard');
        $this->assertCount(0, $u->fresh()->mfa_recovery_codes);
    }

    public function test_mfa_policy_and_sso_fail_closed(): void
    {
        $u = $this->role(5);
        config(['portal.require_staff_mfa' => true]);
        $this->actingAs($u)->get('/officer/dashboard')->assertRedirect('/security');
        $this->get('/security')->assertOk();
        $this->post('/security/setup', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->post('/logout');
        config(['portal.sso.enabled' => false]);
        $this->get('/sso/login')->assertNotFound();
        config(['portal.sso.enabled' => true, 'portal.sso.issuer' => 'http://bad.test', 'portal.sso.redirect_uri' => 'https://portal.test/sso/callback']);
        $this->get('/sso/login')->assertStatus(503);
        config(['portal.sso.issuer' => 'https://idp.test', 'portal.sso.client_id' => 'id', 'portal.sso.client_secret' => 'test']);
        $this->get('/sso/callback?code=untrusted&state=bad')->assertForbidden();
    }

    public function test_operations_and_identity_linking_are_admin_only(): void
    {
        config(['portal.sso.issuer' => 'https://idp.university.test']);
        $this->actingAs($this->role(5))->get('/operations')->assertForbidden();
        $this->post('/operations/backup')->assertForbidden();
        $this->post('/operations/sso-link', [])->assertForbidden();
        $admin = $this->role(1);
        $admin->forceFill(['password' => Hash::make('Admin-Test-2026')])->save();
        $student = $this->role(4);
        $this->actingAs($admin)->post('/operations/sso-link', ['user_id' => $student->id, 'sso_subject' => 'verified-oidc-subject', 'password' => 'Admin-Test-2026'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['id' => $student->id, 'sso_subject' => 'verified-oidc-subject']);
    }

    public function test_all_role_guides_include_new_scoped_actions(): void
    {
        foreach ([1, 2, 3, 4, 5, 6] as $role) {
            $this->actingAs($this->role($role))->get('/help')->assertOk()->assertSee('Account security')->assertSee('Applications');
        }
    }

    public function test_published_plan_semester_moves_and_global_module_edits_are_blocked(): void
    {
        $p = StudyPlan::with('modules')->firstOrFail();
        $m = $p->modules->first();
        $semester = $m->pivot->semester_no;
        $p->update(['publication_status' => 'published']);
        $this->actingAs($this->role(2))->postJson('/pd/study-plan/'.$p->id.'/update-semester', ['module_id' => $m->id, 'semester_no' => 9])->assertStatus(422);
        $this->assertEquals($semester, DB::table('study_plan_module')->where('study_plan_id', $p->id)->where('module_id', $m->id)->value('semester_no'));
        try {
            $m->update(['module_name' => 'Illegal global change']);
            $this->fail('Published module was editable');
        } catch (HttpException $e) {
            $this->assertEquals(422, $e->getStatusCode());
        }
        $this->assertNotEquals('Illegal global change', $m->fresh()->module_name);
    }

    public function test_deadline_reminders_are_private_and_deduplicated(): void
    {
        $lecturer = $this->role(3);
        $student = $this->role(4);
        $student->update(['assigned_pic_id' => $lecturer->id]);
        FollowUpTask::create(['student_id' => $student->id, 'lecturer_id' => $lecturer->id, 'title' => 'Private reminder title', 'details' => 'Not for student', 'due_date' => today(), 'student_visible' => false]);
        FollowUpTask::create(['student_id' => $student->id, 'lecturer_id' => $lecturer->id, 'title' => 'Shared reminder title', 'due_date' => today(), 'student_visible' => true]);
        $this->application(['assigned_pic_id' => $lecturer->id, 'deadline' => today()]);
        $this->artisan('portal:remind')->assertSuccessful();
        $count = SystemNotification::where('type', 'deadline_reminder')->count();
        $this->assertEquals(4, $count);
        $this->artisan('portal:remind')->assertSuccessful();
        $this->assertEquals($count, SystemNotification::where('type', 'deadline_reminder')->count());
        $this->actingAs($student)->getJson('/notifications')->assertSee('Shared reminder title')->assertDontSee('Private reminder title')->assertDontSee('Application deadline approaching');
    }

    public function test_encrypted_backup_restores_verified_files_and_detects_tampering(): void
    {
        $base = sys_get_temp_dir().'/portal-backup-test-'.bin2hex(random_bytes(8));
        mkdir($base, 0700, true);
        try {
            $db = new \SQLite3($base.'/database.sqlite');
            $db->exec('CREATE TABLE retained (id INTEGER PRIMARY KEY, value TEXT)');
            $db->exec("INSERT INTO retained (value) VALUES ('verified row')");
            $db->close();
            $zip = new \ZipArchive;
            $zip->open($base.'/source.zip', \ZipArchive::CREATE);
            $zip->addFile($base.'/database.sqlite', 'database.sqlite');
            $zip->addFromString('documents/private/application-documents/evidence.txt', 'retained evidence');
            $manifest = ['files' => ['database.sqlite' => hash_file('sha256', $base.'/database.sqlite'), 'documents/private/application-documents/evidence.txt' => hash('sha256', 'retained evidence')]];
            $zip->addFromString('manifest.json', json_encode($manifest));
            $zip->close();
            file_put_contents($base.'/encrypted.backup', Crypt::encryptString(base64_encode(file_get_contents($base.'/source.zip'))));
            $service = new PortalBackup;
            $this->assertEquals(2, $service->restoreTo($base.'/encrypted.backup', $base.'/restored'));
            $this->assertEquals('retained evidence', file_get_contents($base.'/restored/documents/private/application-documents/evidence.txt'));
            $restored = new \SQLite3($base.'/restored/database.sqlite');
            $this->assertEquals('verified row', $restored->querySingle('SELECT value FROM retained'));
            $restored->close();
            try {
                $service->restoreTo($base.'/encrypted.backup', $base.'/restored');
                $this->fail('Existing restoration was overwritten');
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('must not exist', $e->getMessage());
            }
            $zip->open($base.'/source.zip');
            $zip->addFromString('documents/private/application-documents/evidence.txt', 'tampered');
            $zip->close();
            try {
                $service->verifyZip($base.'/source.zip', $base.'/tampered');
                $this->fail('Corrupt backup was accepted');
            } catch (\RuntimeException $e) {
                $this->assertStringContainsString('checksum mismatch', $e->getMessage());
            }
        } finally {
            File::deleteDirectory($base);
        }
    }

    public function test_mfa_enrollment_requires_password_and_confirmation_and_hides_recovery_codes(): void
    {
        $u = $this->role(5);
        $u->forceFill(['password' => Hash::make('Officer-Test-2026')])->save();
        $this->actingAs($u)->post('/security/setup', ['password' => 'wrong'])->assertSessionHasErrors('password');
        $this->post('/security/setup', ['password' => 'Officer-Test-2026'])->assertRedirect();
        $secret = session('mfa_setup_secret');
        $this->assertNotEmpty($secret);
        $this->assertNull($u->fresh()->mfa_confirmed_at);
        $this->post('/security/confirm', ['code' => Totp::code($secret, intdiv(time(), 30))])->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('recovery_codes');
        $codes = session('recovery_codes');
        $this->assertCount(8, $codes);
        $this->assertNotNull($u->fresh()->mfa_confirmed_at);
        $this->assertNotEquals($codes, $u->fresh()->mfa_recovery_codes);
        $this->assertTrue(Hash::check($codes[0], $u->fresh()->mfa_recovery_codes[0]));
        $this->get('/security')->assertOk()->assertSee($codes[0]);
        $this->get('/security')->assertOk()->assertDontSee($codes[0]);
        config(['portal.require_staff_mfa' => true]);
        $this->post('/security/disable', ['password' => 'Officer-Test-2026', 'code' => Totp::code($secret, intdiv(time(), 30) + 1)])->assertStatus(422);
    }

    public function test_expired_mfa_pending_session_is_rejected(): void
    {
        $this->withSession(['mfa_pending' => $this->role(1)->id, 'mfa_started' => time() - 301])->get('/mfa-challenge')->assertForbidden();
        $this->withSession(['mfa_pending' => $this->role(1)->id, 'mfa_started' => time() - 301])->post('/mfa-challenge',['code' => '123456'])->assertForbidden();
    }
}
