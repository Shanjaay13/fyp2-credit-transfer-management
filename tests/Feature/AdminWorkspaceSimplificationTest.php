<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\CurriculumImport;
use App\Models\Module;
use App\Models\MqaClassification;
use App\Models\PlanRevision;
use App\Models\StudyPlan;
use App\Models\User;
use App\Services\AdminAuditTrail;
use App\Services\DatabaseInspector;
use App\Services\SampleApplicationDocuments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Fixtures\PortalFixtures;
use Tests\TestCase;

class AdminWorkspaceSimplificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PortalFixtures::class);
        Storage::fake('local');
    }

    private function role(int $id): User
    {
        return User::where('role_id', $id)->firstOrFail();
    }

    private function application(array $extra = []): Application
    {
        return Application::create(array_merge(['reference' => (string) Str::uuid(), 'name' => 'Case Alpha', 'email' => 'case@example.test', 'program_code' => 'BAI', 'intake' => 'Sep-26', 'intake_type' => 'pending', 'student_type' => 'Credit Transfer', 'created_by' => $this->role(1)->id], $extra));
    }

    private function evidence(Application $a): void
    {
        foreach ($a->requiredDocuments() as $kind) {
            $path = $a->id.'/'.$kind.'.pdf';
            Storage::disk('local')->put($path, file_get_contents(base_path('docs/sample-applications/templates/registration.pdf')));
            $a->documents()->create(['kind' => $kind, 'path' => $path, 'original_name' => $kind.'.pdf', 'uploaded_by' => $this->role(1)->id]);
        }
    }

    public function test_admin_case_cards_lazy_review_and_real_template_download_render(): void
    {
        $a = $this->application();
        $this->evidence($a);
        $this->actingAs($this->role(1))->get('/applications')->assertOk()->assertSee('data-case-dialog', false)->assertSee('New credit transfer application')->assertSee('Case Alpha');
        $response = $this->getJson('/admin/applications/'.$a->id.'/review')->assertOk();
        foreach (['overview', 'documents', 'review', 'assignment', 'assessment', 'study-plan', 'award', 'enrollment'] as $step) {
            $this->assertStringContainsString('data-case-panel="'.$step.'"', $response->json('html'));
        }
        $this->get('/admin/applications/'.$a->id.'/review')->assertOk()->assertSee('Case Alpha');
        $this->get('/admin/application-templates/registration')->assertOk()->assertDownload();
        $this->get('/admin/application-templates/unrecognised')->assertNotFound();
    }

    public function test_case_progress_advances_after_review_and_assignment_and_returns_on_invalidated_evidence(): void
    {
        Mail::fake();
        $a = $this->application();
        $this->actingAs($this->role(1));
        $this->assertSame('documents', $a->nextReviewStep());
        $this->evidence($a);
        $a->refresh();
        $this->assertSame('review', $a->nextReviewStep());
        $this->post('/admin/applications/'.$a->id.'/review', ['payment_reference' => 'PROGRESS-123', 'confirmed' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $a->refresh();
        $this->assertSame('assignment', $a->nextReviewStep());
        $this->post('/applications/'.$a->id.'/assign', ['assigned_pic_id' => $this->role(2)->id, 'confirmed' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $a->refresh();
        $this->assertSame('assessment', $a->nextReviewStep());
        $this->getJson('/admin/applications/'.$a->id.'/review')->assertOk()->assertJsonPath('next_step', 'assessment');
        $this->assertDatabaseCount('credit_awards', 0);
        $a->documents()->first()->update(['verified_at' => null]);
        $a->refresh();
        $this->assertSame('review', $a->nextReviewStep());
        $a->update(['status' => 'enrolled']);
        $this->assertSame('enrollment', $a->nextReviewStep());
    }

    public function test_live_search_distinguishes_no_record_from_another_status_and_escapes_text(): void
    {
        $this->application(['status' => 'enrolled', 'name' => 'A <script>alert(1)</script> Case']);
        $this->actingAs($this->role(1));
        $html = $this->getJson('/applications?q=nonexistent')->assertOk()->json('html');
        $this->assertStringContainsString('ar-no-record', $html);
        $html = $this->getJson('/applications?q=alert&status=open')->assertOk()->json('html');
        $this->assertStringContainsString('Select All cases', $html);
        $html = $this->getJson('/applications?q=alert&status=all')->assertOk()->json('html');
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_complete_review_checks_evidence_and_records_one_actor_without_awarding_credit(): void
    {
        $a = $this->application(['assigned_pic_id' => $this->role(2)->id, 'assigned_at' => now(), 'handoff_fingerprint' => 'old']);
        $url = '/admin/applications/'.$a->id.'/review';
        $data = ['payment_reference' => 'finance-123', 'confirmed' => 1, 'remark' => 'All evidence reviewed.'];
        $this->actingAs($this->role(1))->post($url, $data)->assertStatus(422);
        $this->assertNull($a->fresh()->reviewed_at);
        $this->evidence($a);
        $this->post($url, $data)->assertRedirect()->assertSessionHasNoErrors();
        $a->refresh();
        $this->assertEquals('FINANCE-123', $a->payment_reference);
        $this->assertEquals($this->role(1)->id, $a->reviewed_by);
        $this->assertEquals('All evidence reviewed.', $a->review_remark);
        $this->assertNull($a->assigned_at);
        $this->assertNull($a->handoff_fingerprint);
        $this->assertSame([], $a->handoffRequirements());
        $this->assertDatabaseCount('credit_awards', 0);
        $this->assertSame(1, AuditLog::where('action', 'Complete application review confirmed')->count());
        $other = $this->application();
        $this->evidence($other);
        $this->post('/admin/applications/'.$other->id.'/review', $data)->assertSessionHasErrors('payment_reference');
    }

    public function test_review_and_inline_documents_preserve_role_privacy_and_enrollment_gate(): void
    {
        $a = $this->application(['status' => 'enrolled']);
        $this->evidence($a);
        $doc = $a->documents()->first();
        $this->actingAs($this->role(1))->get('/application-documents/'.$doc->id.'/preview')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->post('/admin/applications/'.$a->id.'/review', ['payment_reference' => 'FINAL-123', 'confirmed' => 1])->assertStatus(422);
        $this->actingAs($this->role(4))->get('/application-documents/'.$doc->id.'/preview')->assertNotFound();
        foreach ([2, 3, 4, 5, 6] as $role) {
            $this->actingAs($this->role($role))->getJson('/admin/applications/'.$a->id.'/review')->assertRedirect(route('dashboard'));
            $this->getJson('/admin/audit-events')->assertRedirect(route('dashboard'));
            $this->getJson('/admin/database-viewer?table=users')->assertRedirect(route('dashboard'));
        }
    }

    public function test_audit_groups_and_student_filters_are_exact_and_routine_history_is_retained(): void
    {
        $student = $this->role(4);
        $student->update(['student_id' => 'SID12']);
        $other = User::create(['name' => 'Other exact student', 'email' => 'other-exact@example.test', 'password' => 'x', 'role_id' => 4, 'student_id' => 'SID123']);
        AuditLog::log($this->role(1)->id, 'Student updated', 'Student ID SID12: profile corrected.');
        AuditLog::log($this->role(1)->id, 'Student updated', 'Student ID SID123: profile corrected.');
        AuditLog::log($student->id, 'Viewed study plan', 'Opened own page.');
        AuditLog::log($this->role(1)->id, 'Application created', 'New application.');
        $this->actingAs($this->role(1));
        $html = $this->getJson('/admin/audit-events?student='.$student->id)->assertOk()->json('html');
        $this->assertStringContainsString('SID12:', $html);
        $this->assertStringNotContainsString('SID123:', $html);
        $this->assertStringNotContainsString('Viewed study plan', $html);
        $html = $this->getJson('/admin/audit-events?event=applications')->assertOk()->json('html');
        $this->assertStringContainsString('Application created', $html);
        $this->assertStringNotContainsString('Student updated', $html);
        $this->assertDatabaseHas('audit_logs', ['action' => 'Viewed study plan', 'is_important' => false]);
        $this->getJson('/admin/audit-events?event=unrecognised')->assertUnprocessable();
        $log = AuditLog::where('description', 'like', '%SID12:%')->first();
        $log->update(['event_group' => 'operations']);
        app(AdminAuditTrail::class)->backfill(true);
        $this->assertSame('students', $log->fresh()->event_group);
        $this->assertEquals($student->id, $log->fresh()->subject_user_id);
    }

    public function test_audit_search_reaches_older_records_beyond_a_page(): void
    {
        AuditLog::log($this->role(1)->id, 'Payment verified', 'Unique old finance case.');
        for ($i = 0; $i < 65; $i++) {
            AuditLog::log($this->role(1)->id, 'Student updated', 'Recent record '.$i);
        }
        $this->actingAs($this->role(1))->getJson('/admin/audit-events?audit_q=Unique%20old')->assertOk()->assertJsonPath('total', 1);
    }

    public function test_inspector_uses_whitelisted_columns_and_includes_archived_records(): void
    {
        $student = $this->role(4);
        $student->delete();
        $data = app(DatabaseInspector::class)->inspect('users', (string) $student->id);
        $this->assertCount(1, $data['rows']);
        foreach (['password', 'remember_token', 'mfa_secret', 'mfa_recovery_codes', 'sso_subject'] as $secret) {
            $this->assertNotContains($secret, $data['columns']);
        }
        $this->actingAs($this->role(1))->get('/admin/database-viewer?table=users&record='.$student->id)->assertOk()->assertSee($student->email)->assertDontSee($student->password);
        $this->get('/admin/database-viewer?table=sessions')->assertNotFound();
        $this->get('/admin/database-viewer?table=users&record=bad')->assertSessionHasErrors('record');
    }

    public function test_audit_uses_internal_student_reference_and_retained_document_case_links(): void
    {
        $student = $this->role(4);
        User::create(['name' => 'Numeric ID collision', 'email' => 'collision@example.test', 'password' => 'x', 'role_id' => 4, 'student_id' => (string) $student->id]);
        $metadata = app(AdminAuditTrail::class)->metadata('Student updated', 'Student #'.$student->id.' corrected.');
        $this->assertEquals($student->id, $metadata['subject_user_id']);
        $a = $this->application(['user_id' => $student->id]);
        $this->evidence($a);
        $doc = $a->documents()->first();
        $doc->delete();
        $metadata = app(AdminAuditTrail::class)->metadata('Application document verified', 'Document #'.$doc->id);
        $this->assertEquals($a->id, $metadata['application_id']);
        $this->assertEquals($student->id, $metadata['subject_user_id']);
        $this->assertSame('credit', app(AdminAuditTrail::class)->classify('Endorsed Credit Transfer Application')['event_group']);
        $this->assertSame('curriculum', app(AdminAuditTrail::class)->classify('Student study plan updated')['event_group']);
    }

    public function test_staff_role_save_retains_explicit_designation_and_self_access_protection(): void
    {
        $admin = $this->role(1);
        $lecturer = $this->role(3);
        $this->actingAs($admin)->get('/admin/dashboard?view=staff')->assertOk()->assertSee('Manage access')->assertSee('admin-account-list', false);
        $this->postJson('/admin/user/'.$lecturer->id.'/assign-role', ['role_id' => 2, 'staff_position' => 'dean'])->assertOk();
        $this->assertTrue($lecturer->fresh()->isDean());
        $this->postJson('/admin/user/'.$admin->id.'/assign-role', ['role_id' => 4])->assertForbidden();
        $this->assertEquals(1, $admin->fresh()->role_id);
    }

    private function target(): StudyPlan
    {
        return StudyPlan::create(['program_code' => 'BAI', 'track' => 'Intake A', 'year' => 2027, 'is_active' => true]);
    }

    private function import(StudyPlan $target, array $extra = []): array
    {
        $track = array_merge(['enabled' => 1, 'program_code' => 'BAI', 'program_name' => 'Artificial Intelligence', 'key' => 'A', 'year' => 2027, 'modules' => [['code' => 'NEW101', 'name' => 'New module', 'credits' => 3, 'semester' => 2, 'classification_id' => MqaClassification::first()->id, 'offerings' => '2027-05', 'prerequisites' => '']]], $extra);
        $ci = CurriculumImport::create(['original_name' => 'review.csv', 'path' => 'review.csv', 'source_hash' => str_repeat('a', 64), 'extracted' => ['tracks' => [['sheet' => 'Sheet1', 'modules' => $track['modules'], 'declared_total' => null]], 'warnings' => []], 'created_by' => $this->role(1)->id, 'target_study_plan_id' => $target->id]);

        return [$ci, $track];
    }

    private function confirm(CurriculumImport $ci, array $track)
    {
        return $this->actingAs($this->role(1))->post('/curriculum-imports/'.$ci->id.'/confirm', ['tracks' => [$track], 'review_note' => 'Compared to supplied source.', 'confirmed' => 1, 'prerequisites_confirmed' => 1]);
    }

    public function test_document_upload_only_extracts_until_confirmed_and_does_not_supersede_draft(): void
    {
        $target = $this->target();
        $rev = PlanRevision::create(['study_plan_id' => $target->id, 'version' => 1, 'status' => 'draft', 'snapshot' => [], 'notes' => 'Draft snapshot', 'created_by' => $this->role(2)->id]);
        $csv = "Programme Code,BAI\nIntake A\nSemester,Module Code,Module Name,Credits,Offered\n2,NEW101,New module,3,May-27\n";
        $this->actingAs($this->role(1))->post('/curriculum-imports', ['target_study_plan_id' => $target->id, 'file' => UploadedFile::fake()->createWithContent('module.csv', $csv)])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('draft', $rev->fresh()->status);
        $this->assertSame(0, $target->modules()->count());
        $ci = CurriculumImport::firstOrFail();
        $this->assertSame('BAI', $ci->extracted['tracks'][0]['program_code']);
        $this->assertSame(2, $ci->extracted['tracks'][0]['modules'][0]['semester']);
        $this->assertEquals($target->id, $ci->target_study_plan_id);
    }

    public function test_confirmed_append_preserves_existing_modules_and_stores_prerequisites_and_offerings(): void
    {
        $target = $this->target();
        $base = Module::create(['module_code' => 'BASE101', 'module_name' => 'Base module', 'credit_hours' => 3, 'classification_id' => MqaClassification::first()->id]);
        $target->linkModule($base->id, ['semester_no' => 1]);
        [$ci,$track] = $this->import($target);
        $track['modules'][0]['prerequisites'] = 'BASE101';
        $this->confirm($ci, $track)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, $target->modules()->count());
        $new = $target->modules()->where('module_code', 'NEW101')->firstOrFail();
        $this->assertSame(['BASE101'], json_decode($new->pivot->prerequisites, true));
        $this->assertSame(['2027-05'], json_decode($new->pivot->offered_terms, true));
        $this->actingAs($this->role(2))->post(route('plans.store'), ['study_plan_id' => $target->id, 'notes' => 'Reviewed draft module metadata.'])->assertRedirect()->assertSessionHasNoErrors();
        $snapshot = PlanRevision::where('study_plan_id', $target->id)->firstOrFail()->snapshot;
        $entry = collect($snapshot['modules'])->firstWhere('code', 'NEW101');
        $this->assertSame(['BASE101'], $entry['prerequisites']);
        $this->assertSame(['2027-05'], $entry['offerings']);
        $this->assertEquals(1, $target->modules()->find($base->id)->pivot->semester_no);
        $this->confirm($ci, $track)->assertStatus(422);
        $this->assertSame(2, $target->modules()->count());
    }

    public function test_append_blocks_wrong_course_intake_and_existing_allocation_changes_atomically(): void
    {
        $target = $this->target();
        [$ci,$track] = $this->import($target);
        $bad = $track;
        $bad['program_code'] = 'DIT';
        $this->confirm($ci, $bad)->assertSessionHasErrors('tracks');
        $bad = $track;
        $bad['key'] = 'B';
        $this->confirm($ci, $bad)->assertSessionHasErrors('tracks');
        $base = Module::create(['module_code' => 'NEW101', 'module_name' => 'New module', 'credit_hours' => 3, 'classification_id' => MqaClassification::first()->id]);
        $target->linkModule($base->id, ['semester_no' => 2, 'prerequisites' => [], 'offered_terms' => ['2027-01']]);
        $this->confirm($ci, $track)->assertSessionHasErrors('tracks');
        $this->assertSame('draft', $ci->fresh()->status);
        $this->assertSame(['2027-01'], json_decode($target->modules()->first()->pivot->offered_terms, true));
        $target->update(['publication_status' => 'published']);
        $this->confirm($ci, $track)->assertStatus(422);
    }

    public function test_seeded_cases_render_with_retained_assessments_plans_and_complete_documents(): void
    {
        foreach (['portal:demo-accounts', 'portal:seed-testing', 'portal:seed-planning-demo', 'portal:seed-governance-demo'] as $command) {
            $this->artisan($command)->assertSuccessful();
        }
        $this->actingAs(User::where('email', 'demo.admin@example.test')->firstOrFail());
        foreach (Application::whereIn('reference', SampleApplicationDocuments::REFERENCES)->get() as $a) {
            $this->assertSame(6, $a->documents()->count());
            $this->getJson('/admin/applications/'.$a->id.'/review')->assertOk();
        }
    }

    public function test_sample_refresh_is_repeatable_and_disabled_in_production(): void
    {
        $bundle = app(SampleApplicationDocuments::class);
        $identity = $bundle->identity('DEMO-CT-001');
        $a = $this->application(['reference' => 'DEMO-CT-001', 'name' => $identity['name'], 'email' => $identity['email'], 'program_code' => 'DEMO-CT']);
        $this->artisan('portal:refresh-test-documents')->assertSuccessful();
        $this->assertSame(6, $a->documents()->count());
        foreach ($a->documents as $doc) {
            $this->assertGreaterThan(2000, Storage::disk('local')->size($doc->path));
        }
        $this->artisan('portal:refresh-test-documents')->assertSuccessful();
        $this->assertSame(6, $a->documents()->withTrashed()->count());
        app()->detectEnvironment(fn () => 'production');
        $this->artisan('portal:refresh-test-documents')->assertFailed();
    }
}
