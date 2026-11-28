<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\Application;
use App\Models\ExemptionAssessment;
use App\Models\IntakeCohort;
use App\Models\StudyPlan;
use App\Models\SystemNotification;
use App\Models\User;
use App\Support\ApplicationChecklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Fixtures\PortalFixtures;
use Tests\TestCase;

class Fyp2CreditTransferTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PortalFixtures::class);
        Storage::fake('local');
        Mail::fake();
    }

    private function pd(): User
    {
        return User::where('email', 'pd@gmail.com')->firstOrFail();
    }

    private function officer(): User
    {
        return User::where('role_id', 5)->firstOrFail();
    }

    private function application(array $extra = []): Application
    {
        $a = Application::create(array_merge(['reference' => (string) Str::uuid(), 'name' => 'Controlled test applicant', 'email' => 'fixture@example.test', 'program_code' => 'BAI', 'intake' => 'TEST', 'intake_type' => 'pending', 'student_type' => 'Credit Transfer', 'created_by' => $this->officer()->id, 'assigned_pic_id' => $this->pd()->id], $extra));
        foreach ($a->requiredDocuments() as $kind) {
            $a->documents()->create(['kind' => $kind, 'path' => 'fixture/'.$kind.'.pdf', 'original_name' => $kind.'.pdf', 'uploaded_by' => $this->officer()->id, 'verified_by' => $this->officer()->id, 'verified_at' => now()]);
        }
        $checklist = [];
        foreach (ApplicationChecklist::items() as $key => $item) {
            $checklist[$key] = ['status' => 'verified', 'checked_by' => $this->officer()->id, 'checked_at' => now()->toISOString()];
        }
        $a->update(['application_checklist' => $checklist, 'payment_reference' => 'TEST-'.$a->id, 'payment_verified_at' => now(), 'payment_verified_by' => $this->officer()->id]);
        $a->update(['assigned_at' => now(), 'assigned_by' => $this->officer()->id, 'handoff_fingerprint' => $a->handoffFingerprint()]);

        return $a;
    }

    private function payload(): array
    {
        $plan = StudyPlan::where('program_code', 'BAI')->where('track', 'Intake A')->firstOrFail();

        return ['form_reference' => 'RU/CT/TEST', 'study_from' => '2024-01', 'study_to' => '2025-12', 'prior_study_status' => 'completed', 'source_cgpa' => '3.2 /4.0', 'study_plan_id' => $plan->id, 'intake_track' => 'A', 'status' => 'draft', 'rows' => [['source_code' => 'TEST101', 'source_title' => 'Programming Fundamentals', 'source_credits' => 3, 'source_grade' => 'B+', 'source_scale' => 'GPA /4.0', 'module_id' => $plan->modules->first()->id, 'mapped_grade' => 'Proposed B+', 'exempted_credits' => 0, 'decision' => 'clarify', 'rationale' => 'Controlled test evidence; no academic credit awarded.']]];
    }

    public function test_credit_transfer_form_has_dropdowns_required_evidence_and_no_removed_fields(): void
    {
        $this->actingAs($this->officer())->get('/applications')->assertOk()->assertSee('Credit Transfer Applications')->assertSee('name="program_code" required', false)->assertSee('Select intake')->assertSee('name="credit_transfer_file"', false)->assertSee('Official transcript')->assertSee('Remark')->assertDontSee('name="intake_type"', false)->assertDontSee('name="deadline"', false)->assertDontSee('No applications recorded')->assertDontSee('Outstanding instructions');
    }

    public function test_new_application_requires_real_catalogue_choices_and_both_documents(): void
    {
        $before = Application::count();
        $this->actingAs($this->officer())->post('/applications', ['name' => 'Test', 'email' => 'test@example.test', 'program_code' => 'UNKNOWN', 'intake' => 'UNKNOWN'])->assertSessionHasErrors(['program_code', 'intake', 'application_checklist_file', 'application_form_file', 'transcript_file']);
        $this->assertSame($before, Application::count());
    }

    public function test_creation_is_credit_transfer_only_and_keeps_files_private(): void
    {
        $this->actingAs($this->officer())->post('/applications', ['name' => 'Test', 'email' => 'test@example.test', 'program_code' => 'BAI', 'intake' => IntakeCohort::firstOrFail()->code, 'source_institution' => 'Test institution', 'source_qualification' => 'Test award', 'student_type' => 'Normal', 'intake_type' => 'B', 'deadline' => '2099-01-01', 'application_checklist_file' => UploadedFile::fake()->create('checklist.pdf', 10, 'application/pdf'), 'application_form_file' => UploadedFile::fake()->create('application.pdf', 10, 'application/pdf'), 'credit_transfer_file' => UploadedFile::fake()->create('form.pdf', 10, 'application/pdf'), 'transcript_file' => UploadedFile::fake()->create('transcript.pdf', 10, 'application/pdf')])->assertRedirect()->assertSessionHasNoErrors();
        $a = Application::where('email', 'test@example.test')->firstOrFail();
        $this->assertSame('Credit Transfer', $a->student_type);
        $this->assertSame('pending', $a->intake_type);
        $this->assertNull($a->deadline);
        $this->assertCount(4, $a->documents);
        foreach ($a->documents as $d) {
            Storage::disk('local')->assertExists($d->path);
        }$this->assertSame(0, User::where('email', 'test@example.test')->count());
    }

    public function test_pd_has_only_assigned_assessments_and_cannot_use_old_routes(): void
    {
        $a = $this->application();
        $other = $this->application(['email' => 'other@example.test', 'assigned_pic_id' => null]);
        $this->actingAs($this->pd())->get('/pd/dashboard')->assertRedirect(route('exemptions.index'));
        $this->get('/applications')->assertRedirect(route('exemptions.index'));
        $this->get('/exemptions/'.$a->id)->assertOk()->assertSee('Exemption assessment form')->assertDontSee('Plan Publication')->assertDontSee('href="'.route('applications.index').'"', false);
        $this->get('/exemptions/'.$other->id)->assertNotFound();
        $this->post('/pd/study-plan', [])->assertForbidden();
        $this->get('/dean/dashboard')->assertForbidden();
        $this->get('/plan-publication')->assertForbidden();
    }

    public function test_pd_cannot_download_unassigned_application_evidence(): void
    {
        $a = $this->application(['assigned_pic_id' => null]);
        Storage::disk('local')->put('private/test.pdf', 'test');
        $d = $a->documents()->create(['kind' => 'transcript', 'path' => 'private/test.pdf', 'original_name' => 'test.pdf', 'uploaded_by' => $this->officer()->id]);
        $this->actingAs($this->pd())->get(route('applications.document', $d))->assertNotFound();
    }

    public function test_assessment_versions_preserve_grades_without_awarding_credit(): void
    {
        $a = $this->application();
        $before = AcademicRecord::count();
        $this->actingAs($this->pd())->post('/exemptions/'.$a->id, $this->payload())->assertRedirect()->assertSessionHasNoErrors();
        $this->post('/exemptions/'.$a->id, $this->payload())->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, $a->assessments()->count());
        $row = ExemptionAssessment::first()->rows->first();
        $this->assertSame('B+', $row->source_grade);
        $this->assertSame('Proposed B+', $row->mapped_grade);
        $this->assertSame($before, AcademicRecord::count());
    }

    public function test_wrong_intake_and_out_of_plan_module_are_rejected(): void
    {
        $a = $this->application();
        $d = $this->payload();
        $d['intake_track'] = 'B';
        $this->actingAs($this->pd())->post('/exemptions/'.$a->id, $d)->assertSessionHasErrors('study_plan_id');
        $d = $this->payload();
        $d['rows'][0]['module_id'] = 99999;
        $this->post('/exemptions/'.$a->id, $d)->assertSessionHasErrors('rows.0.module_id');
        $this->assertSame(0, $a->assessments()->count());
    }

    public function test_completed_review_requires_verified_evidence_and_explicit_confirmation(): void
    {
        $a = $this->application();
        $d = $this->payload();
        $d['status'] = 'reviewed';
        $this->actingAs($this->pd())->post('/exemptions/'.$a->id, $d)->assertSessionHasErrors('confirmed');
        $d['confirmed'] = 1;
        $this->post('/exemptions/'.$a->id, $d)->assertSessionHasNoErrors();
        $this->assertNotNull($a->assessments()->first()->reviewed_at);
    }

    public function test_title_suggestions_never_return_grades_and_are_plan_scoped(): void
    {
        $a = $this->application();
        $d = $this->payload();
        $this->actingAs($this->pd())->postJson('/exemptions/'.$a->id.'/suggest', ['study_plan_id' => $d['study_plan_id'], 'intake_track' => 'A', 'source_title' => 'Programming Fundamentals', 'source_credits' => 3])->assertOk()->assertJsonPath('method', 'lexical_title_similarity')->assertJsonPath('automated_credit_award', false)->assertDontSee('mapped_grade');
    }

    private function consultant(): User
    {
        return User::where('role_id', 6)->firstOrFail();
    }

    public function test_incomplete_or_unpaid_cases_cannot_be_released_even_with_direct_request(): void
    {
        $a = $this->application();
        $a->update(['assigned_at' => null, 'handoff_fingerprint' => null, 'payment_verified_at' => null]);
        $this->actingAs($this->consultant())->post(route('applications.assign', $a), ['assigned_pic_id' => $this->pd()->id, 'confirmed' => 1])->assertSessionHasErrors('assigned_pic_id');
        $this->actingAs($this->pd())->get(route('exemptions.show', $a))->assertNotFound();
        $this->post(route('exemptions.store', $a), $this->payload())->assertNotFound();
        $this->assertSame(0, $a->assessments()->count());
    }

    public function test_only_consultant_or_admin_can_handoff_and_only_target_gets_notification(): void
    {
        $a = $this->application();
        $a->update(['assigned_at' => null, 'handoff_fingerprint' => null]);
        $payload = ['assigned_pic_id' => $this->pd()->id, 'confirmed' => 1];
        $this->actingAs($this->officer())->post(route('applications.assign', $a), $payload)->assertForbidden();
        $this->actingAs($this->consultant())->post(route('applications.update', $a), $payload)->assertSessionHasErrors('assigned_pic_id');
        $this->post(route('applications.assign', $a), ['assigned_pic_id' => $this->officer()->id, 'confirmed' => 1])->assertSessionHasErrors('assigned_pic_id');
        $this->post(route('applications.assign', $a), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue($a->fresh()->handoffIsCurrent());
        $this->assertEquals($this->consultant()->id, $a->fresh()->assigned_by);
        $alerts = SystemNotification::where('title', 'Completed case ready for exemption assessment')->get();
        $this->assertCount(1, $alerts);
        $this->assertEquals($this->pd()->id, $alerts->first()->user_id);
    }

    public function test_dean_can_assess_only_cases_released_to_that_dean(): void
    {
        $dean = User::where('role_id', 2)->where('staff_position', 'dean')->firstOrFail();
        $a = $this->application();
        $this->actingAs($dean)->get(route('exemptions.show', $a))->assertNotFound();
        $this->actingAs($this->consultant())->post(route('applications.assign', $a), ['assigned_pic_id' => $dean->id, 'confirmed' => 1])->assertSessionHasNoErrors();
        $this->actingAs($dean)->get(route('exemptions.show', $a))->assertOk()->assertSee('RU-ADM-FR-095-v1.0');
        $this->post(route('exemptions.store', $a), $this->payload())->assertSessionHasNoErrors();
        $this->actingAs($this->pd())->get(route('exemptions.show', $a))->assertNotFound();
    }

    public function test_replacement_evidence_blocks_old_review_and_preserves_versions(): void
    {
        $a = $this->application();
        $d = $this->payload();
        $d['status'] = 'reviewed';
        $d['confirmed'] = 1;
        $this->actingAs($this->pd())->post(route('exemptions.store', $a), $d)->assertSessionHasNoErrors();
        $this->assertTrue($a->fresh()->assessmentIsReviewed());
        $this->actingAs($this->consultant())->post(route('applications.upload', $a), ['kind' => 'transcript', 'document' => UploadedFile::fake()->create('replacement.pdf', 10, 'application/pdf')])->assertRedirect();
        $this->assertFalse($a->fresh()->handoffIsCurrent());
        $this->assertFalse($a->fresh()->assessmentIsReviewed());
        $this->assertEquals(1, $a->assessments()->count());
        $this->actingAs($this->pd())->get(route('exemptions.show', $a))->assertNotFound();
        $doc = $a->documents()->where('kind', 'transcript')->firstOrFail();
        $this->actingAs($this->consultant())->post(route('applications.verify', $doc))->assertRedirect();
        $this->post(route('applications.assign', $a), ['assigned_pic_id' => $this->pd()->id, 'confirmed' => 1])->assertSessionHasNoErrors();
        $this->assertFalse($a->fresh()->assessmentIsReviewed());
    }

    public function test_checklist_na_requires_reason_and_final_exemption_approval_is_not_a_precondition(): void
    {
        $a = $this->application();
        $list = $a->application_checklist;
        $list['passport_photos'] = ['status' => 'not_applicable', 'remark' => ''];
        $this->actingAs($this->consultant())->post(route('applications.checklist', $a), ['checklist' => $list])->assertSessionHasErrors('checklist.passport_photos.remark');
        $list['passport_photos']['remark'] = 'Verified existing university photograph on record.';
        $this->post(route('applications.checklist', $a), ['checklist' => $list])->assertSessionHasNoErrors();
        $this->assertFalse($a->fresh()->handoffIsCurrent());
        $this->post(route('applications.assign', $a), ['assigned_pic_id' => $this->pd()->id, 'confirmed' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($a->fresh()->handoffIsCurrent());
        $this->assertEquals(0, $a->assessments()->count());
    }

    public function test_recommended_credits_cannot_exceed_target_and_rejected_rows_award_zero(): void
    {
        $a = $this->application();
        $d = $this->payload();
        $d['rows'][0]['exempted_credits'] = 100;
        $this->actingAs($this->pd())->post(route('exemptions.store', $a), $d)->assertSessionHasErrors('rows.0.exempted_credits');
        $d['rows'][0]['exempted_credits'] = 1;
        $this->post(route('exemptions.store', $a), $d)->assertSessionHasErrors('rows.0.exempted_credits');
        $this->assertSame(0, $a->assessments()->count());
    }

    public function test_payment_reverification_suspends_existing_handoff(): void
    {
        $a = $this->application();
        $this->actingAs($this->consultant())->post(route('applications.payment',$a),['payment_reference' => 'NEW-REFERENCE', 'confirmed' => 1])->assertSessionHasNoErrors();
        $this->assertNull($a->fresh()->assigned_at);
        $this->assertFalse($a->fresh()->handoffIsCurrent());
    }
}
