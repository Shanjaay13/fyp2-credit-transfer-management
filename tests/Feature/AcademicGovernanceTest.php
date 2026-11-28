<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\AcademicRequest;
use App\Models\Application;
use App\Models\CreditImportDraft;
use App\Models\CreditPolicy;
use App\Models\CurriculumImport;
use App\Models\Module;
use App\Models\MqaClassification;
use App\Models\PersonalStudyPlan;
use App\Models\StudyPlan;
use App\Models\User;
use App\Services\Academic\Awards;
use App\Services\Academic\DegreeAudit;
use App\Services\Academic\Eligibility;
use App\Support\ApplicationChecklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\Fixtures\GovernanceFixture;
use Tests\Fixtures\PortalFixtures;
use Tests\TestCase;

class AcademicGovernanceTest extends TestCase
{
    use GovernanceFixture;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PortalFixtures::class);
        Storage::fake('local');
        Storage::fake('public');
    }

    protected function pd(): User
    {
        return User::where('email', 'pd@gmail.com')->firstOrFail();
    }

    protected function dean(): User
    {
        return User::where('email', 'dean@gmail.com')->firstOrFail();
    }

    protected function fixture(bool $approved = true): Application
    {
        $officer = User::where('role_id', 5)->firstOrFail();
        $a = Application::create(['reference' => (string) Str::uuid(), 'name' => 'Synthetic planning case', 'email' => 'planning@example.test', 'program_code' => 'BAI', 'intake' => 'TEST', 'intake_type' => 'pending', 'student_type' => 'Credit Transfer', 'created_by' => $officer->id, 'assigned_pic_id' => $this->pd()->id]);
        foreach ($a->requiredDocuments() as $kind) {
            $a->documents()->create(['kind' => $kind, 'path' => 'test/'.$kind.'.pdf', 'original_name' => $kind.'.pdf', 'uploaded_by' => $officer->id, 'verified_by' => $officer->id, 'verified_at' => now()]);
        }
        $checks = [];
        foreach (ApplicationChecklist::items() as $key => $item) {
            $checks[$key] = ['status' => 'verified'];
        }
        $a->update(['application_checklist' => $checks, 'payment_reference' => 'PAY-'.$a->id, 'payment_verified_at' => now()]);
        $a->update(['assigned_at' => now(), 'handoff_fingerprint' => $a->handoffFingerprint()]);
        $ci = CurriculumImport::create(['original_name' => 'synthetic.csv', 'path' => 'test.csv', 'source_hash' => str_repeat('a', 64), 'extracted' => ['tracks' => [], 'warnings' => []], 'confirmed' => ['tracks' => [], 'warnings' => []], 'status' => 'draft', 'created_by' => $this->dean()->id, 'approved_by' => $this->dean()->id, 'approved_at' => now()]);
        $plan = StudyPlan::create(['program_code' => 'BAI', 'track' => 'Intake C', 'year' => 2027, 'is_active' => true, 'curriculum_import_id' => $ci->id, 'curriculum_track_key' => 'C']);
        $modules = [];
        foreach ([['X101', 'Foundations', [], ['2027-01']], ['X102', 'Intermediate', ['X101'], ['2027-01', '2027-05']], ['X103', 'Advanced', ['X102'], ['2027-05', '2027-09']]] as $i => [$code,$name,$pre,$dates]) {
            $m = Module::create(['module_code' => $code, 'module_name' => $name, 'credit_hours' => 3, 'classification_id' => MqaClassification::first()->id]);
            $plan->linkModule($m->id, ['semester_no' => $i + 1]);
            $modules[] = ['code' => $code, 'name' => $name, 'credits' => 3, 'prerequisites' => $pre, 'offerings' => $dates, 'semester' => $i + 1, 'module_id' => $m->id];
        }
        $ci->update(['status' => 'approved', 'confirmed' => ['tracks' => [['program_code' => 'BAI', 'program_name' => 'Fixture course', 'key' => 'C', 'study_plan_id' => $plan->id, 'modules' => $modules]], 'warnings' => []]]);
        $assessment = $a->assessments()->create(['reviewer_id' => $this->pd()->id, 'study_plan_id' => $plan->id, 'intake_track' => 'C', 'status' => 'reviewed', 'version' => 1, 'reviewed_at' => now(), 'handoff_fingerprint' => $a->handoff_fingerprint, 'form_reference' => 'RU/TEST', 'exemptions_approved_by' => $approved ? $this->pd()->id : null, 'exemptions_approved_at' => $approved ? now() : null]);
        $assessment->rows()->create(['source_code' => 'OLD101', 'source_title' => 'Prior foundations', 'source_credits' => 3, 'source_grade' => 'A', 'source_scale' => '4.0', 'module_id' => $modules[0]['module_id'], 'mapped_grade' => 'EX', 'decision' => 'recommend', 'exempted_credits' => 3, 'rationale' => 'Synthetic approved mapping.']);

        if ($approved) {
            $this->approveFixtureEligibility($a);
        }

        return $a->refresh();
    }

    private function admin(): User
    {
        return User::where('role_id', 1)->firstOrFail();
    }

    private function row(int $id, string $grade = 'B'): array
    {
        return ['source_code' => 'PRIOR-1', 'source_title' => 'Prior foundations', 'source_credits' => 3, 'source_grade' => $grade, 'source_scale' => 'A-F (F is fail)', 'module_id' => $id, 'mapped_grade' => 'EX', 'decision' => 'recommend', 'exempted_credits' => 3, 'rationale' => 'Synthetic syllabus evidence.'];
    }

    private function data(Application $a, array $rows): array
    {
        return ['form_reference' => 'TEST-ASSESSMENT', 'study_from' => '2024-01', 'study_to' => '2025-01', 'prior_study_status' => 'completed', 'study_plan_id' => $a->reviewedAssessment()->study_plan_id, 'intake_track' => 'C', 'status' => 'reviewed', 'confirmed' => 1, 'rows' => $rows];
    }

    public function test_repeated_source_credits_and_failing_grades_are_blocked_before_review(): void
    {
        $a = $this->fixture();
        $ids = $a->reviewedAssessment()->plan->modules->pluck('id')->all();
        $this->actingAs($this->pd());
        $this->post(route('exemptions.store', $a), $this->data($a, [$this->row($ids[0]), $this->row($ids[1])]))->assertSessionHasErrors('academic_policy');
        $this->post(route('exemptions.store', $a), $this->data($a, [$this->row($ids[0], 'F')]))->assertSessionHasErrors('academic_policy');
        $this->assertEquals(1, $a->assessments()->count());
    }

    public function test_all_legacy_imports_stage_private_drafts_without_overwriting_plo(): void
    {
        $a = $this->fixture();
        $st = User::where('role_id', 4)->first();
        $m = $a->reviewedAssessment()->rows->first()->module;
        $record = AcademicRecord::create(['student_id' => $st->id, 'module_id' => $m->id, 'grade' => 'B', 'grade_points' => 3, 'source_system' => 'plo_database', 'completion_semester' => '2026-01', 'is_latest_passing_attempt' => 1]);
        foreach ([[$this->admin(), '/admin/import-credit-transfer', 'transfer_file'], [$this->dean(), '/pd/import-credit-transfer', 'transfer_file'], [User::where('role_id', 6)->first(), '/admissions/import-credit-transfer', 'csv_file']] as [$actor,$url,$field]) {
            $this->actingAs($actor)->post($url, [$field => UploadedFile::fake()->createWithContent('test.csv', "student_id,module_code\n".$st->id.','.$m->module_code), 'student_id' => $st->id])->assertRedirect(route('academic.index'))->assertSessionHasNoErrors();
        }
        $this->assertEquals(3, CreditImportDraft::count());
        $this->assertSame('B', $record->fresh()->grade);
        $this->assertSame('plo_database', $record->fresh()->source_system);
        $this->assertDatabaseCount('credit_awards', 0);
    }

    public function test_no_policy_or_missing_eligibility_attestations_cannot_be_approved(): void
    {
        $a = $this->fixture(false);
        $this->actingAs($this->pd())->post(route('personal-plans.exemptions', $a), ['confirmed' => 1, 'review_note' => 'Review'])->assertSessionHasErrors(['recognition', 'equivalence', 'grade_scale', 'source_status', 'transfer_type']);
        $this->post(route('personal-plans.exemptions', $a), ['confirmed' => 1, 'review_note' => 'Review', 'recognition' => 1, 'equivalence' => 1, 'grade_scale' => 1, 'source_status' => 1, 'transfer_type' => 'vertical'])->assertSessionHasErrors('academic_policy');
        $this->assertNull($a->reviewedAssessment()->exemptions_approved_at);
    }

    public function test_caps_residency_grades_age_and_exclusions_are_enforced(): void
    {
        $a = $this->fixture();
        $as = $a->reviewedAssessment();
        $p = CreditPolicy::first();
        $original = $p->rules;
        foreach ([['maximum_percent' => 1], ['residency_credits' => 90], ['passing_grades' => ['B']], ['maximum_age_years' => 1], ['excluded_modules' => ['X101']], ['transfer_types' => ['horizontal']]] as $change) {
            $p->update(['rules' => array_replace($original, $change)]);
            try {
                app(Eligibility::class)->check($as, $as->eligibility_checks);
                $this->fail('Policy violation accepted.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('academic_policy', $e->errors());
            }
        }
    }

    public function test_formal_award_is_idempotent_separate_from_plo_and_revocable_without_losing_original(): void
    {
        $a = $this->fixture();
        $st = User::where('role_id', 4)->first();
        $a->update(['user_id' => $st->id]);
        $m = $a->reviewedAssessment()->rows->first()->module;
        $original = AcademicRecord::create(['student_id' => $st->id, 'module_id' => $m->id, 'grade' => 'B', 'grade_points' => 3, 'source_system' => 'plo_database', 'completion_semester' => '2026-01', 'is_latest_passing_attempt' => 1]);
        $service = app(Awards::class);
        $award = $service->approve($a, $this->admin()->id, 'Test authority reference');
        $again = $service->approve($a, $this->admin()->id, 'Repeated request');
        $this->assertEquals($award->id, $again->id);
        $this->assertDatabaseCount('credit_awards', 1);
        $this->assertEquals(1, AcademicRecord::where('credit_award_id', $award->id)->count());
        $this->assertSame('B', $original->fresh()->grade);
        $service->revoke($award, $this->admin()->id, 'Independent review overturned the award.');
        $this->assertEquals(0, AcademicRecord::where('credit_award_id', $award->id)->count());
        $this->assertSoftDeleted('academic_records', ['credit_award_id' => $award->id]);
        $this->assertSame('B', $original->fresh()->grade);
    }

    public function test_unlinked_legacy_exemptions_are_retained_but_never_counted(): void
    {
        $st = User::where('role_id', 4)->first();
        $m = Module::first();
        $r = AcademicRecord::create(['student_id' => $st->id, 'module_id' => $m->id, 'source_system' => 'credit_transfer', 'grade' => 'EX', 'grade_points' => 0, 'completion_semester' => 'Credit Transfer', 'is_latest_passing_attempt' => 1]);
        $this->assertNull(AcademicRecord::find($r->id));
        $this->assertNotNull(AcademicRecord::withoutGlobalScope('verified_source')->find($r->id));
    }

    public function test_only_authorised_decision_maker_can_post_and_policy_changes_require_reconfirmation(): void
    {
        $a = $this->fixture();
        $this->actingAs($this->pd())->post(route('academic.award', $a), ['confirmed' => 1, 'note' => 'Forbidden'])->assertForbidden();
        $p = CreditPolicy::first()->replicate();
        $p->version = 2;
        $p->save();
        $this->actingAs($this->admin())->post(route('academic.award', $a), ['confirmed' => 1, 'note' => 'New policy'])->assertSessionHasErrors('academic_policy');
        $this->assertDatabaseCount('credit_awards', 0);
    }

    public function test_degree_audit_uses_all_confirmed_prerequisites_and_only_assigned_curriculum_credits(): void
    {
        $a = $this->fixture();
        $st = User::where('role_id', 4)->first();
        $st->update(['study_plan_id' => $a->reviewedAssessment()->study_plan_id]);
        $audit = app(DegreeAudit::class);
        $m = Module::where('module_code', 'X102')->first();
        $this->assertFalse((bool) $audit->prerequisites($st, $m, [])['met']);
        $this->assertTrue((bool) $audit->prerequisites($st, $m, [Module::where('module_code', 'X101')->first()->id])['met']);
        $outside = Module::create(['module_code' => 'OUTSIDE', 'module_name' => 'Outside programme', 'credit_hours' => 3, 'classification_id' => MqaClassification::first()->id]);
        AcademicRecord::create(['student_id' => $st->id, 'module_id' => $outside->id, 'grade' => 'A', 'grade_points' => 4, 'source_system' => 'plo_api', 'completion_semester' => '2026-01', 'is_latest_passing_attempt' => 1]);
        $this->assertEquals(0, $audit->applicable($st, $audit->records($st))->sum(fn ($r) => $r->module->credit_hours));
    }

    public function test_private_review_request_requires_independent_resolution_and_unlocks_one_new_review(): void
    {
        $a = $this->fixture();
        $st = User::where('role_id', 4)->first();
        $a->update(['user_id' => $st->id, 'status' => 'enrolled']);
        $this->actingAs($this->admin())->post(route('academic.request', $a), ['reviewer_id' => $this->dean()->id, 'kind' => 'amendment', 'reason' => 'Correct an evidence error', 'evidence' => UploadedFile::fake()->create('private.pdf', 10)])->assertRedirect();
        $q = AcademicRequest::firstOrFail();
        $this->post(route('academic.resolve', $q), ['decision' => 'accepted', 'confirmed' => 1, 'outcome' => 'Self review'])->assertForbidden();
        $other = User::where('role_id', 3)->first();
        $this->actingAs($other)->get(route('academic.evidence', $q))->assertNotFound();
        $this->actingAs($this->dean())->post(route('academic.resolve', $q), ['decision' => 'accepted', 'confirmed' => 1, 'outcome' => 'Independent approval for a fresh evidence review'])->assertRedirect();
        $this->assertTrue($a->fresh()->amendmentAllowed());
        $this->assertFalse((bool) $a->fresh()->handoffIsCurrent());
        $this->assertSame('enrolled', $a->fresh()->status);
        $as = $a->assessments()->first()->replicate();
        $as->version = 2;
        $as->save();
        $this->assertFalse($a->fresh()->amendmentAllowed());
    }

    public function test_existing_enrolled_case_cannot_change_documents_without_accepted_request(): void
    {
        $a = $this->fixture();
        $a->update(['status' => 'enrolled', 'user_id' => User::where('role_id', 4)->first()->id]);
        $this->actingAs($this->admin())->post(route('applications.upload', $a), ['kind' => 'transcript', 'document' => UploadedFile::fake()->create('changed.pdf', 10)])->assertStatus(422);
    }

    public function test_noncredit_waiver_is_zero_credit_and_cannot_silently_remove_required_study(): void
    {
        $a = $this->fixture();
        $as = $a->reviewedAssessment();
        $as->rows()->first()->update(['credit_kind' => 'noncredit_waiver', 'exempted_credits' => 0]);
        $this->expectException(ValidationException::class);
        app(Eligibility::class)->check($as->fresh(), $as->eligibility_checks);
    }

    public function test_formal_award_route_renders_all_roles_with_private_scope(): void
    {
        $a = $this->fixture();
        $student = User::where('role_id', 4)->first();
        $a->update(['user_id' => $student->id]);
        foreach ([1, 2, 5, 6] as $role) {
            $this->actingAs(User::where('role_id', $role)->first())->get(route('academic.index'))->assertOk();
        }
        $this->actingAs($student)->get(route('academic.index'))->assertOk()->assertSee('Synthetic planning case');
        $other = User::create(['role_id' => 4, 'email' => 'outsider@example.test', 'name' => 'Outsider', 'password' => 'test-password']);
        $this->actingAs($other)->get(route('academic.index'))->assertOk()->assertDontSee('Synthetic planning case');
        $this->actingAs(User::where('role_id', 3)->first())->get(route('academic.index'))->assertForbidden();
    }

    public function test_precedents_are_scoped_to_course_institution_curriculum_and_active_award(): void
    {
        $a = $this->fixture();
        $a->update(['source_institution' => 'Synthetic Institution']);
        $as = $a->reviewedAssessment();
        $award = app(Awards::class)->approve($a, $this->admin()->id, 'Approved synthetic mapping');
        $row = $as->rows->first();
        $this->actingAs($this->admin())->post(route('academic.precedent', $as), ['row_id' => $row->id, 'expires_on' => now()->addMonth()->toDateString(), 'rationale' => 'Comparable approved syllabus'])->assertRedirect();
        $payload = ['study_plan_id' => $as->study_plan_id, 'intake_track' => 'C', 'source_title' => 'Prior foundations', 'source_credits' => 3];
        $this->actingAs($this->pd())->postJson(route('exemptions.suggest', $a), $payload)->assertOk()->assertJsonCount(1, 'precedents');
        $a->update(['source_institution' => 'Other institution']);
        $this->postJson(route('exemptions.suggest', $a), $payload)->assertOk()->assertJsonCount(0, 'precedents');
        $a->update(['source_institution' => 'Synthetic Institution']);
        $award->update(['status' => 'revoked']);
        $this->postJson(route('exemptions.suggest', $a), $payload)->assertOk()->assertJsonCount(0, 'precedents');
    }

    public function test_student_retains_last_approved_schedule_after_plo_progress_changes(): void
    {
        $a = $this->fixture();
        $st = User::where('role_id', 4)->first();
        $a->update(['user_id' => $st->id]);
        app(Awards::class)->approve($a, $this->admin()->id, 'Formal synthetic award');
        $this->actingAs($this->pd())->post(route('personal-plans.generate', $a), ['start_term' => '2027-01', 'max_credits' => 6])->assertRedirect();
        $plan = PersonalStudyPlan::firstOrFail();
        $this->post(route('personal-plans.decide', [$a, $plan]), ['decision' => 'approve', 'confirmed' => 1, 'timetable_confirmed' => 1, 'capacity_confirmed' => 1, 'review_note' => 'Capacity and timetable checked'])->assertRedirect()->assertSessionHasNoErrors();
        AcademicRecord::create(['student_id' => $st->id, 'module_id' => Module::where('module_code', 'X102')->first()->id, 'grade' => 'B', 'grade_points' => 3, 'source_system' => 'plo_api', 'is_latest_passing_attempt' => 1, 'completion_semester' => '2027-01']);
        $this->assertNull($a->fresh()->currentPersonalPlan());
        $this->actingAs($st)->get(route('personal-plans.index', $a))->assertOk()->assertSee('Version 1')->assertSee('Retained approval');
        $this->assertStringContainsString('Historical approval - refresh required', $this->get(route('personal-plans.export', [$a, $plan]))->assertOk()->streamedContent());
    }

    public function test_linking_existing_student_uses_verified_identity_and_does_not_create_a_login(): void
    {
        $student = User::where('role_id', 4)->first();
        $count = User::count();
        $payload = ['existing_student_id' => $student->id, 'name' => 'Forged name', 'email' => 'forged@example.test', 'program_code' => 'DIT', 'intake' => 'Jan-26', 'source_institution' => 'Synthetic prior university', 'source_qualification' => 'Synthetic diploma', 'application_checklist_file' => UploadedFile::fake()->create('checklist.pdf', 10), 'application_form_file' => UploadedFile::fake()->create('form.pdf', 10), 'transcript_file' => UploadedFile::fake()->create('transcript.pdf', 10)];
        $this->actingAs($this->admin())->post(route('applications.store'), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $a = Application::firstOrFail();
        $this->assertEquals($student->id, $a->user_id);
        $this->assertSame($student->name, $a->name);
        $this->assertSame($student->email, $a->email);
        $this->assertSame($student->program_code, $a->program_code);
        $this->assertEquals($count, User::count());
        $this->post(route('applications.store'), $payload)->assertStatus(422);
    }

    public function test_completion_of_existing_student_case_preserves_the_same_login_and_password(): void
    {
        $a = $this->fixture();
        $student = User::where('role_id', 4)->first();
        $password = $student->password;
        $count = User::count();
        $a->update(['user_id' => $student->id, 'student_id' => $student->student_id, 'email' => $student->email]);
        foreach ($a->documents as $doc) {
            Storage::disk('local')->put($doc->path, 'Synthetic retained evidence');
        }
        app(Awards::class)->approve($a, $this->admin()->id, 'Synthetic recognised credits');
        $this->actingAs($this->pd())->post(route('personal-plans.generate', $a), ['start_term' => '2027-01', 'max_credits' => 6])->assertRedirect()->assertSessionHasNoErrors();
        $p = PersonalStudyPlan::firstOrFail();
        $this->post(route('personal-plans.decide', [$a, $p]), ['decision' => 'approve', 'confirmed' => 1, 'timetable_confirmed' => 1, 'capacity_confirmed' => 1, 'review_note' => 'Checked'])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($this->admin())->post(route('applications.enroll', $a))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('enrolled', $a->fresh()->status);
        $this->assertEquals($count, User::count());
        $this->assertSame($password, $student->fresh()->password);
        $this->assertNotNull($a->fresh()->currentPersonalPlan());
    }

    public function test_policy_versions_are_retained_and_only_authorised_roles_can_configure_them(): void
    {
        $a = $this->fixture();
        $original = CreditPolicy::firstOrFail()->rules;
        $data = ['program_code' => 'BAI', 'authority_reference' => 'Synthetic amended faculty policy', 'maximum_percent' => 40, 'residency_credits' => 3, 'passing_grades' => 'A,B,C', 'conversion_factor' => 1, 'transfer_types' => ['vertical'], 'award_authorities' => ['dean'], 'confirmed' => 1];
        $this->actingAs(User::where('role_id', 5)->first())->post(route('academic.policy'), $data)->assertForbidden();
        $this->actingAs($this->admin())->post(route('academic.policy'), $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(2, CreditPolicy::count());
        $this->assertSame($original, CreditPolicy::first()->rules);
        $this->assertEquals(40, CreditPolicy::latest('version')->first()->rules['maximum_percent']);
    }

    public function test_fictional_governance_setup_is_repeatable_and_disabled_in_production(): void
    {
        $this->artisan('portal:demo-accounts')->assertSuccessful();
        $this->artisan('portal:seed-testing')->assertSuccessful();
        $this->artisan('portal:seed-planning-demo')->assertSuccessful();
        $this->artisan('portal:seed-governance-demo')->assertSuccessful();
        $count = PersonalStudyPlan::count();
        $this->artisan('portal:seed-governance-demo')->assertSuccessful();
        $this->assertEquals($count, PersonalStudyPlan::count());
        $this->assertDatabaseCount('credit_awards', 0);
        $this->app['env'] = 'production';
        $this->artisan('portal:seed-governance-demo')->assertFailed();
    }

    public function test_cohort_specific_conversion_takes_precedence_over_a_newer_general_policy(): void
    {
        $a = $this->fixture();
        $specific = CreditPolicy::whereNull('cohort')->firstOrFail()->replicate();
        $specific->cohort = 'TEST';
        $specific->rules = array_replace($specific->rules, ['conversion_factor' => 2]);
        $specific->save();
        $general = CreditPolicy::whereNull('cohort')->firstOrFail()->replicate();
        $general->version = 2;
        $general->save();
        $this->assertEquals($specific->id, app(Eligibility::class)->policyFor($a)->id);
        $ids = $a->reviewedAssessment()->plan->modules->pluck('id')->all();
        $row = $this->row($ids[0]);
        $row['source_credits'] = 1.5;
        $this->actingAs($this->pd())->post(route('exemptions.store', $a), $this->data($a, [$row]))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(2, $a->assessments()->count());
    }
}
