<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\AuditLog;
use App\Models\IntakeCohort;
use App\Models\Module;
use App\Models\MqaClassification;
use App\Models\Program;
use App\Models\StudyPlan;
use App\Models\User;
use App\Services\IntakeRotation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RoleRequirementsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_officer_assessment_registration_and_published_plan_workflow(): void
    {
        $this->seed();
        Storage::fake('local');
        Mail::fake();
        config(['portal.mail_capture' => true]);
        $admin = $this->person(1, 'admin');
        $officer = $this->person(5, 'officer');
        $pd = $this->person(2, 'pd', ['staff_position' => 'pd', 'assigned_programmes' => ['DIT'], 'can_import_academic_data' => true]);
        $dean = $this->person(2, 'dean', ['staff_position' => 'dean', 'staff_faculty' => 'Technology']);
        $otherDean = $this->person(2, 'other-dean', ['staff_position' => 'dean', 'staff_faculty' => 'Business']);
        $outsider = $this->person(2, 'outside', ['staff_position' => 'pd', 'assigned_programmes' => ['OTHER']]);
        Program::create(['code' => 'DIT', 'name' => 'Diploma in IT', 'department' => 'Technology', 'level' => 'Diploma', 'total_required_credits' => 9, 'is_active' => true]);
        Program::create(['code' => 'OTHER', 'name' => 'Other Programme', 'department' => 'Business', 'level' => 'Degree', 'total_required_credits' => 9, 'is_active' => true]);
        foreach ([['JAN26', 'January', 2026], ['SEP26', 'September', 2026], ['JAN27', 'January', 2027]] as [$code, $month, $year]) {
            IntakeCohort::create(['code' => $code, 'name' => $month.' '.$year, 'intake_month' => $month, 'year' => $year, 'is_active' => true]);
        }
        $this->actingAs($admin)->get(route('portal.admin.students'))->assertOk();
        $this->get(route('portal.admin.staff'))->assertOk()
            ->assertSee('id="staff-role-dean"', false)->assertSee('id="staff-role-pd"', false);
        $this->get(route('portal.admin.staff', ['roles' => ['pd', 'officer']]))->assertOk()
            ->assertSee('officer@example.test')->assertSee('pd@example.test')->assertDontSee('dean@example.test');
        $this->get(route('portal.admin.staff', ['roles' => ['dean'], 'q' => 'pd@example.test']))->assertOk()
            ->assertSee('No staff match your filters.');
        $this->get(route('portal.admin.staff', ['q' => 'OFFICER@EXAMPLE.TEST']))->assertOk()
            ->assertSee('officer@example.test')->assertDontSee('outside@example.test');
        $this->get(route('portal.admin.staff', ['q' => 'no matching staff member']))->assertOk()
            ->assertSee('No staff match your search.');
        $this->get(route('portal.admin.audit'))->assertOk();
        $this->post(route('portal.admin.rotation'), ['reference_term' => '2026-01', 'reference_group' => 'A'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('B', app(IntakeRotation::class)->group('JAN27'));
        $this->post(route('portal.admin.rotation'), ['reference_term' => '2026-01', 'reference_group' => 'B'])->assertRedirect();
        $this->assertSame('A', app(IntakeRotation::class)->group('JAN27'));
        $this->get(route('portal.admin.audit', ['action' => 'Admission intake rotation']))->assertOk()
            ->assertSee('Before and after')->assertSee('A → B');
        $this->post(route('portal.admin.rotation'), ['reference_term' => '2026-01', 'reference_group' => 'A'])->assertRedirect();
        $this->assertSame('B', app(IntakeRotation::class)->group('JAN27'));

        $this->actingAs($pd)->get(route('portal.templates'))->assertOk();
        $this->post(route('portal.templates.store'), ['programme' => 'DIT', 'cohort' => 'JAN27', 'group' => 'B'])->assertSessionHasNoErrors()->assertRedirect();
        $template = StudyPlan::query()->latest('id')->firstOrFail();
        $classification = MqaClassification::create(['name' => 'Core', 'min_credits' => 9]);
        foreach ([['M1', 'Imported subject', '', '2027-01', 1], ['M2', 'Database', 'M1', '2027-01', 2], ['M3', 'Project', 'M2', '2027-05', 3]] as [$code, $name, $pre, $terms, $semester]) {
            $this->post(route('portal.templates.module', $template), [
                'code' => $code, 'name' => $name, 'prerequisites' => $pre, 'offerings' => $terms, 'semester' => $semester,
                'credits' => 3, 'classification_id' => $classification->id,
            ])->assertSessionHasNoErrors()->assertRedirect();
            if ($semester === 1) {
                $this->postJson(route('portal.templates.publish', $template))->assertUnprocessable()
                    ->assertJsonValidationErrors('template');
                $this->assertSame('draft', $template->fresh()->publication_status);
            }
        }
        $this->get(route('portal.templates.show', $template))->assertOk()->assertSee('3 × 3 template preview');
        $this->get(route('portal.templates', ['programme' => 'DIT', 'track' => 'Intake B', 'status' => 'draft', 'intake' => 'JAN27']))
            ->assertOk()->assertSee(route('portal.templates.show', $template));
        $this->get(route('portal.templates', ['status' => 'published']))->assertOk()->assertDontSee(route('portal.templates.show', $template));
        $project = Module::where('module_code', 'M3')->firstOrFail();
        $undoUrl = route('portal.templates.placement.undo', $template);
        $move = $this->postJson(route('portal.templates.placement', $template), ['module_id' => $project->id, 'semester' => 4])
            ->assertOk()->assertJsonPath('message', 'M3 · Project moved from semester 3 to semester 4.');
        $this->assertDatabaseHas('study_plan_module', ['study_plan_id' => $template->id, 'module_id' => $project->id, 'semester_no' => 4]);
        $this->assertSame(['2027-05'], json_decode($template->modules()->findOrFail($project->id)->pivot->offered_terms, true));
        $this->postJson($undoUrl, ['undo' => $move->json('undo')])->assertOk()->assertJsonPath('message', 'M3 restored to semester 3.');
        $this->assertDatabaseHas('study_plan_module', ['study_plan_id' => $template->id, 'module_id' => $project->id, 'semester_no' => 3]);
        $this->postJson($undoUrl, ['undo' => $move->json('undo')])->assertConflict();
        $this->post(route('portal.templates.store'), ['programme' => 'DIT', 'cohort' => 'JAN27', 'group' => 'A'])->assertRedirect();
        $otherTrack = StudyPlan::where('curriculum_track_key', 'A')->where('program_code', 'DIT')->firstOrFail();
        $added = $this->postJson(route('portal.templates.placement', $otherTrack), ['module_id' => $project->id, 'semester' => 3])
            ->assertOk()->assertJsonPath('message', 'M3 · Project added to semester 3.');
        $this->assertDatabaseHas('study_plan_module', ['study_plan_id' => $otherTrack->id, 'module_id' => $project->id, 'semester_no' => 3]);
        $this->postJson(route('portal.templates.placement.undo', $otherTrack), ['undo' => $added->json('undo')])
            ->assertOk()->assertJsonPath('message', 'M3 removed from this draft.');
        $this->assertFalse($otherTrack->modules()->whereKey($project->id)->exists());
        $this->post(route('portal.templates.publish', $template))->assertRedirect();
        $this->post(route('portal.templates.placement', $template), ['module_id' => $project->id, 'semester' => 4])->assertUnprocessable();
        $this->assertSame('published', $template->fresh()->publication_status);
        $this->actingAs($outsider)->get(route('portal.templates.show', $template))->assertNotFound();

        $this->actingAs($officer)->get(route('portal.cases'))->assertOk();
        $this->get(route('portal.cases.new'))->assertOk();
        $this->get(route('portal.officer.accounts'))->assertOk();
        $this->post(route('portal.cases.store'), ['name' => 'Applicant Example', 'email' => 'applicant@example.test', 'program_code' => 'DIT',
            'intake' => 'JAN27', 'student_type' => 'Credit Transfer'])
            ->assertSessionHasNoErrors()->assertRedirect();
        $case = Application::where('email', 'applicant@example.test')->firstOrFail();
        $this->assertSame('Intake B', $case->intake_type);
        $caseUrl = route('portal.cases.show', $case);
        $this->get($caseUrl)->assertOk()
            ->assertSee('The official transcript is needed for academic assessment.')
            ->assertSee('Awaiting officer assignment')
            ->assertDontSee('Assign and email PIC');
        $this->from($caseUrl)->post(route('portal.cases.assign', $case), ['pic_id' => $pd->id])
            ->assertRedirect($caseUrl.'#case-assignment')
            ->assertSessionHasErrorsIn('assignment', ['pic_id' => 'Upload the official transcript before assigning the case.']);
        $this->assertDatabaseMissing('case_assignments', ['application_id' => $case->id]);
        $this->postJson(route('portal.cases.upload', $case), [
            'kind' => 'credit_transfer', 'document' => UploadedFile::fake()->create('transfer.pdf', 2, 'application/pdf'),
        ])->assertUnprocessable()->assertJsonValidationErrors('kind');
        $this->postJson(route('portal.cases.upload', $case), [
            'kind' => 'transcript', 'document' => UploadedFile::fake()->createWithContent('transcript.txt', "Code,Grade\nM1,A\n"),
        ])->assertUnprocessable()->assertJsonValidationErrors('document');
        $this->assertFalse($case->documents()->where('kind', 'transcript')->exists());
        $this->from($caseUrl)->post(route('portal.cases.upload', $case), [
            'kind' => 'transcript', 'document' => UploadedFile::fake()->create('transcript.pdf', 2, 'application/pdf'),
        ])->assertRedirect($caseUrl)->assertSessionHasNoErrors();
        $this->get(route('portal.cases.show', $case))->assertOk()
            ->assertSee('Case reference '.$case->reference)->assertSee('Assign the case to a Programme Director')
            ->assertDontSee('name="plan_id"', false);
        $this->post(route('portal.cases.update', $case), [
            'name' => 'Applicant Updated', 'email' => $case->email, 'program_code' => 'DIT',
            'intake' => 'JAN27', 'student_type' => 'Credit Transfer',
        ])->assertRedirect(route('portal.cases.show', $case).'#edit-provisional-details')->assertSessionHasNoErrors();
        $this->get(route('portal.cases.show', $case))->assertOk()
            ->assertSee('<details class="wf-panel"  open >', false)
            ->assertSee('Provisional record updated.')->assertSee('Applicant Updated');
        $this->assertDatabaseHas('audit_logs', [
            'application_id' => $case->id,
            'action' => 'Provisional student record created',
        ]);
        $this->postJson(route('portal.cases.assign', $case), ['pic_id' => $outsider->id])
            ->assertUnprocessable()->assertJsonValidationErrors('pic_id');
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('SMTP temporary failure'));
        $this->post(route('portal.cases.assign', $case), ['pic_id' => $pd->id])->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseHas('case_assignments', ['application_id' => $case->id, 'pic_id' => $pd->id, 'email_status' => 'failed']);
        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $pd->id, 'actor_id' => $officer->id, 'title' => 'Credit transfer case assigned',
            'action_url' => route('exemptions.show', $case),
        ]);
        $this->get($caseUrl)->assertOk()->assertSee('Awaiting PD assessment');
        Mail::shouldReceive('raw')->once()->andReturnNull();
        $this->post(route('portal.cases.retry', $case))->assertRedirect()->assertSessionHas('success');
        $this->assertSame(1, DB::table('system_notifications')->where('action_url', route('exemptions.show', $case))->count());
        $this->assertTrue($case->fresh()->handoffIsCurrent());
        $this->assertDatabaseHas('case_assignments', ['application_id' => $case->id, 'pic_id' => $pd->id, 'email_status' => 'sent']);

        $this->actingAs($outsider)->get(route('exemptions.show', $case))->assertNotFound();
        $this->getJson(route('notifications.index'))->assertOk()->assertJsonMissing(['action_url' => route('exemptions.show', $case)]);
        $this->postJson(route('exemptions.extract-transcript', $case), ['document_id' => $case->documents()->first()->id])->assertNotFound();
        $this->actingAs($dean)->get(route('exemptions.show', $case))->assertNotFound();
        $this->actingAs($pd)->get(route('exemptions.show', $case))->assertOk()->assertSee('Academic evidence');
        $this->getJson(route('notifications.index'))->assertOk()->assertJsonFragment([
            'title' => 'Credit transfer case assigned',
            'message' => "Review the credit transfer assessment for case {$case->reference} (DIT).",
            'action_url' => route('exemptions.show', $case),
        ]);
        $this->get(route('exemptions.index'))->assertOk()->assertSee('Review transcript and start mappings')->assertSee('#assessment-mappings');
        $this->get(route('exemptions.index', ['name' => 'applicant updated', 'programme' => 'DIT', 'level' => 'Diploma',
            'intake' => 'JAN27', 'track' => 'Intake B', 'action' => 'evidence', 'from' => $case->created_at->toDateString(), 'to' => $case->created_at->toDateString()]))
            ->assertOk()->assertSee($case->reference);
        $this->get(route('exemptions.index', ['action' => 'published']))->assertOk()->assertDontSee($case->reference);
        $this->postJson(route('exemptions.extract-transcript', $case), ['document_id' => $case->documents()->first()->id])->assertNotFound();
        $this->get(route('applications.document', $case->documents()->first()))->assertOk();
        $module = $template->modules()->where('module_code', 'M1')->firstOrFail();
        $evidenceUrl = route('portal.templates.mapping-evidence', [$template, $module]);
        $evidence = ['source_reference' => 'Official DIT handbook, p. 12',
            'outline' => 'Programming algorithms and debugging', 'learning_outcomes' => 'Evaluate search algorithms and trace program state'];
        $this->post($evidenceUrl, $evidence)->assertForbidden();
        $this->actingAs($otherDean)->post($evidenceUrl, $evidence)->assertNotFound();
        $this->actingAs($dean)->post($evidenceUrl, $evidence)->assertRedirect()->assertSessionHasNoErrors();
        $suggestUrl = route('exemptions.suggest', $case);
        $source = ['study_plan_id' => $template->id, 'source_code' => 'OLD1', 'source_title' => 'Competencies',
            'source_credits' => 3, 'source_outline' => 'Programming algorithms and debugging',
            'source_outcomes' => 'Evaluate search algorithms and trace program state'];
        $this->actingAs($pd)->postJson($suggestUrl, $source)->assertOk()
            ->assertJsonPath('suggestions.0.code', 'M1')->assertJsonPath('suggestions.0.outcome_match.percent', 100)
            ->assertJsonPath('suggestions.0.source_reference', 'Official DIT handbook, p. 12')
            ->assertJsonPath('automated_credit_award', false)->assertJsonCount(0, 'missing_source');
        $this->post(route('exemptions.store', $case), ['form_reference' => 'Sample decision', 'study_from' => '2025-01', 'study_to' => '2026-01',
            'prior_study_status' => 'completed', 'study_plan_id' => $template->id, 'status' => 'reviewed', 'confirmed' => 1,
            'rows' => [['source_code' => 'OLD1', 'source_title' => 'Previous subject', 'source_credits' => 3, 'source_grade' => 'A',
                'source_scale' => 'Letter grade', 'module_id' => Module::where('module_code', 'M1')->value('id'),
                'mapped_grade' => 'EX', 'credit_kind' => 'credit', 'decision' => 'recommend', 'exempted_credits' => 3, 'rationale' => 'Equivalent subject']]])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->actingAs($dean)->get(route('portal.planning'))->assertOk();
        $planningUrl = route('personal-plans.index', $case);
        $this->get($planningUrl)->assertOk()->assertSee('min="2027-01"', false)->assertSee('value="2027-01"', false);
        $this->from($planningUrl)->post(route('personal-plans.generate', $case), ['start_term' => '2026-12', 'max_credits' => 6])
            ->assertRedirect($planningUrl)
            ->assertSessionHasErrorsIn('generatePlan', ['start_term' => 'Choose January 2027 or later. This student’s plan cannot start before admission.'])
            ->assertSessionHasInput('max_credits', 6);
        $this->assertSame(0, $case->personalPlans()->count());
        $this->post(route('personal-plans.generate', $case), ['start_term' => '2027-01', 'max_credits' => 6, 'recommend' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $plan = $case->personalPlans()->firstOrFail();
        $this->assertSame('2027-05', $plan->proposal['finish']);
        $this->assertArrayNotHasKey('routes', $plan->proposal);
        $insights = route('personal-plans.insights', [$case, $plan, 'mode' => 'explain']);
        $this->postJson($insights)->assertOk()->assertJsonCount(0, 'routes')
            ->assertJsonPath('model_used', false)->assertSee('Academic review of this draft is pending.');
        $this->actingAs($otherDean)->postJson($insights)->assertNotFound();
        $this->actingAs($pd)->postJson(route('personal-plans.insights', [$case, $plan, 'mode' => 'revision']))->assertForbidden();
        $this->actingAs($dean)->get(route('dean.dashboard'))->assertOk()
            ->assertSee('Needs your review')->assertSee('Review personalised plan')->assertSee($case->fresh()->name);
        $this->assertSame('draft', $plan->status);
        $this->assertNull($plan->published_at);
        $this->assertSame(['M2'], collect($plan->proposal['allocations'])->firstWhere('code', 'M3')['conditional']);
        $this->get(route('personal-plans.index', $case))->assertOk()->assertSee('Conditional')->assertDontSee('Explain this recommended draft');
        $this->get(route('personal-plans.index', [$case, 'compare' => $plan->id]))->assertOk()
            ->assertSee('Changes from the default intake plan')->assertSee('Exempted')->assertSee('Moved to another term')
            ->assertSeeInOrder(['Moved from · Default intake plan', 'May 2027 (estimated)', 'Moved to · Personalised plan', 'January 2027']);
        $this->postJson(route('personal-plans.preview', [$case, $plan]), ['term' => ['M3' => '2027-01']])
            ->assertUnprocessable()->assertJsonPath('message', 'M3 is not offered in 2027-01. Next offering: 2027-05 (confirmed)');
        $this->postJson(route('personal-plans.preview', [$case, $plan]), ['term' => ['M3' => '2027-05'], 'lock' => ['M3']])
            ->assertOk()->assertJsonPath('finish', '2027-05');
        $this->from($planningUrl)->post(route('personal-plans.edit', [$case, $plan]), ['term' => ['M3' => '2027-01']])
            ->assertRedirect($planningUrl)
            ->assertSessionHasErrorsIn('placement'.$plan->id, ['placement' => 'M3 is not offered in 2027-01. Next offering: 2027-05 (confirmed)']);
        $this->assertSame(1, $case->personalPlans()->count());
        $this->actingAs($officer)->get(route('portal.cases.show', $case))->assertOk()
            ->assertSee('A draft exists.')->assertDontSee('name="plan_id"', false);
        $this->actingAs($dean);
        $reviewUrl = route('personal-plans.review', $case);
        $this->get($reviewUrl)->assertOk()->assertSee('Dean review')->assertSee('Supporting documents')->assertSee('Return with module note');
        $this->get(route('applications.document', $case->documents()->first()))->assertOk();
        $this->actingAs($otherDean)->get($reviewUrl)->assertNotFound();
        $this->get(route('applications.document', $case->documents()->first()))->assertNotFound();
        $this->actingAs($dean);
        $this->post(route('personal-plans.decide', [$case, $plan]), ['decision' => 'review'])->assertRedirect();
        $this->post(route('personal-plans.decide', [$case, $plan]), ['decision' => 'publish'])->assertUnprocessable();
        $returnUrl = route('personal-plans.return', [$case, $plan]);
        $this->postJson($returnUrl, ['module_code' => 'OTHER', 'note' => 'Check prerequisite'])->assertUnprocessable();
        $this->post($returnUrl, ['module_code' => 'M3', 'note' => 'Check prerequisite sequencing.'])->assertRedirect($reviewUrl);
        $note = $case->planReviewNotes()->firstOrFail();
        $this->assertNull($case->currentPersonalPlan());
        $this->postJson(route('personal-plans.decide', [$case, $plan]), ['decision' => 'publish'])->assertUnprocessable()->assertJsonValidationErrors('decision');
        $this->actingAs($officer)->get(route('portal.cases.show', $case))->assertOk()
            ->assertSee('open review notes before activation')->assertDontSee('name="plan_id"', false);
        $this->actingAs($pd)->get(route('exemptions.index'))->assertOk()->assertSee('Address 1 Dean review note')->assertSee('#review-notes');
        $this->postJson($returnUrl, ['module_code' => 'M3', 'note' => 'Check prerequisite'])->assertForbidden();
        $resolve = route('personal-plans.resolve-note', [$case, $note]);
        $this->postJson($resolve, ['resolution' => 'Checking.'])->assertUnprocessable()->assertJsonValidationErrors('resolution');
        $this->post(route('personal-plans.generate', $case), ['start_term' => '2027-01', 'max_credits' => 9])->assertRedirect();
        $revision = $case->personalPlans()->latest('version')->firstOrFail();
        $this->get(route('personal-plans.index', [$case, 'revision' => $revision->version]))->assertOk()
            ->assertDontSee('Compare with earlier version')->assertSee('Compare with default intake plan');
        $this->post($resolve, ['resolution' => 'Confirmed M2 is completed in the term before M3.'])->assertRedirect();
        $this->assertSame($revision->id, $note->fresh()->resolution_plan_id);
        $this->assertNull($case->currentPersonalPlan());
        $this->actingAs($dean)->post(route('personal-plans.decide', [$case, $revision]), ['decision' => 'review'])->assertRedirect();
        $plan = $revision->fresh();

        $this->actingAs($officer)->get(route('portal.cases.show', $case))->assertOk()
            ->assertSee('Reviewed for activation')->assertSee('name="plan_id"', false);
        $inputHash = $plan->input_hash;
        $plan->update(['input_hash' => str_repeat('0', 64)]);
        $this->get(route('portal.cases.show', $case))->assertOk()
            ->assertSee('The previous plan is out of date.')->assertDontSee('name="plan_id"', false);
        $plan->update(['input_hash' => $inputHash]);
        $this->get(route('personal-plans.export', [$case, $plan, 'format' => 'xlsx']))->assertOk();
        $this->post(route('portal.cases.activate', $case), ['student_id' => 'TEST-STUDENT-1', 'payment_reference' => 'TEST-FIN-1', 'registered' => 1, 'paid' => 1,
            'plan_id' => $plan->id, 'registration_plan' => UploadedFile::fake()->create('reviewed.pdf', 2, 'application/pdf')])
            ->assertRedirect()->assertSessionHasNoErrors();
        $student = $case->fresh()->student;
        $this->assertSame($template->id, $student->study_plan_id);
        $this->assertSame($case->reference, $case->fresh()->reference);
        $this->postJson(route('portal.cases.upload', $case), ['kind' => 'transcript',
            'document' => UploadedFile::fake()->create('replacement.pdf', 2, 'application/pdf')])
            ->assertUnprocessable()->assertJsonValidationErrors('document');
        $this->postJson(route('portal.cases.assign', $case), ['pic_id' => $pd->id])
            ->assertUnprocessable()->assertJsonValidationErrors('pic_id');
        $this->assertTrue($case->fresh()->handoffIsCurrent());
        $this->get(route('portal.cases', ['q' => $case->reference]))->assertOk()
            ->assertSee($case->reference)->assertSee($student->student_id);
        $this->get(route('portal.officer.audit', ['case' => $case->reference]))->assertOk()
            ->assertSee('class="case-reference">'.$case->reference, false)
            ->assertSee('Provisional student record created')->assertSee('Credit transfer case assigned')
            ->assertSee('Student registration and payment confirmed')->assertDontSee('Exemption assessment saved');
        $this->actingAs($admin)->get(route('portal.admin.audit', ['case' => $case->reference]))->assertOk()
            ->assertSee('Exemption assessment saved')->assertDontSee('Admission intake rotation configured');
        $this->actingAs($student)->get(route('student-personal-plan'))->assertOk()->assertSee('Your individual study plan has not been published yet.');
        $this->get(route('student-personal-plan', ['plan' => 'changes']))->assertOk()
            ->assertSee('Changes will appear when your personalised plan is published.')->assertDontSee('Moved to another term');
        $this->get(route('student.dashboard'))->assertOk()->assertSee('Academic progress')->assertSee('Next planned modules');
        $this->get(route('student.study-plan'))->assertOk()->assertSee('Default Intake Study Plan')->assertSee('class="plan-matrix"', false)
            ->assertSee('Year 3');
        $this->get(route('applications.document', $case->documents()->first()))->assertForbidden();
        $this->actingAs($pd)->post(route('personal-plans.decide', [$case, $plan]), ['decision' => 'publish'])->assertRedirect();
        $this->assertNotNull($plan->fresh()->published_at);
        $this->actingAs($student)->get(route('student-personal-plan'))->assertOk()->assertSee('Credit Transferred')->assertSee('2027-05')
            ->assertSeeInOrder(['<caption class="study-plan-matrix-caption">', 'study-plan-type-personal', 'study-plan-matrix-name'], false)->assertSee('Modules scheduled for the last teaching term (May 2027)');
        $this->get(route('student.study-plan'))->assertOk()->assertSeeInOrder(['<caption class="study-plan-matrix-caption">', 'study-plan-type-default', 'study-plan-matrix-name'], false);
        $result = \App\Models\AcademicRecord::create(['student_id' => $student->id,
            'module_id' => Module::where('module_code', 'M2')->value('id'), 'grade' => 'B+', 'grade_points' => 3.33,
            'completion_semester' => 'January 2027', 'is_latest_passing_attempt' => true, 'source_system' => 'plo_database']);
        $this->get(route('student-personal-plan'))->assertOk()
            ->assertSee('M2 has a new passing result (B+). Remove it from the remaining schedule.');
        $this->actingAs($pd)->get($planningUrl)->assertOk()->assertSee('Published plan needs review')
            ->assertSee('M2 has a new passing result (B+). Remove it from the remaining schedule.');
        $result->delete();
        $this->actingAs($student);
        $this->get(route('student-personal-plan', ['plan' => 'changes']))->assertOk()
            ->assertSee('Changes from the default intake plan')->assertSee('Exempted')->assertSee('Moved to another term')
            ->assertDontSee('Published teaching terms');
        Mail::shouldReceive('raw')->once()->andReturnNull();
        $changeData = ['reviewer_id' => $pd->id, 'module_id' => Module::where('module_code', 'M2')->value('id'),
            'requested_term' => now()->addYears(2)->format('Y-m'), 'reason' => 'The current term conflicts with my placement.'];
        $this->get(route('student.plan-requests.index'))->assertOk()->assertSee('Request a module change');
        $this->post(route('student.plan-requests.store'), $changeData)->assertRedirect()->assertSessionHasNoErrors();
        $change = \App\Models\StudentPlanChangeRequest::firstOrFail();
        $this->assertSame('sent', $change->email_status);
        $this->postJson(route('student.plan-requests.store'), $changeData)->assertUnprocessable()->assertJsonValidationErrors('module_id');
        $this->assertDatabaseHas('system_notifications', ['user_id' => $pd->id, 'action_url' => route('portal.plan-requests.show', $change)]);
        $this->actingAs($otherDean)->get(route('portal.plan-requests.show', $change))->assertNotFound();
        $this->actingAs($pd)->get(route('portal.plan-requests.index'))->assertOk()->assertSee('Open request #'.$change->id);
        $this->get(route('pd.dashboard'))->assertOk()->assertSee('Student study plan requests (1)')
            ->assertSee(route('portal.plan-requests.show', $change), false);
        $this->actingAs($dean)->get(route('dean.dashboard'))->assertOk()
            ->assertSee('Student study plan requests (0)')->assertDontSee(route('portal.plan-requests.show', $change), false);
        $this->actingAs($pd);
        $this->get(route('portal.plan-requests.show', $change))->assertOk()->assertSee($changeData['reason']);
        $this->post(route('portal.plan-requests.decide', $change), ['status' => 'approved', 'decision_note' => 'Use this term in the next reviewed revision.'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $publishedView = $this->get($planningUrl)->assertOk()->assertSee('Approved student requests')
            ->assertSee('Final study plan')->assertSee('Manually edit study plan')->assertSee('Semester 3');
        $this->assertSame(1, substr_count($publishedView->getContent(), 'class="wf-panel review-anchor current-study-plan"'));
        $versionsBeforeEdit = $case->personalPlans()->count();
        $this->post(route('personal-plans.edit', [$case, $plan]), [
            'term' => ['M3' => '2027-05'], 'lock' => ['M3'],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $manualRevision = $case->personalPlans()->latest('version')->firstOrFail();
        $this->assertSame($versionsBeforeEdit + 1, $case->personalPlans()->count());
        $this->assertSame('2027-05', $manualRevision->proposal['locked']['M3']);
        $this->assertSame('draft', $manualRevision->status);
        $this->assertSame($plan->id, $case->fresh()->publishedPersonalPlan()->id);
        $this->get($planningUrl)->assertOk()->assertSee('Current study plan')->assertSee('The student continues to see the published plan');
        $this->postJson(route('personal-plans.preview', [$case, $plan]), ['lock' => ['M3']])
            ->assertUnprocessable()->assertJsonPath('message', 'A newer plan is available. Reopen it before editing.');
        $this->actingAs($student)->get(route('student.plan-requests.index'))->assertOk()->assertSee('Approved')->assertSee('Use this term');
        $this->actingAs($dean)->get(route('portal.reports.credits', ['intake' => 'JAN27']))->assertOk()->assertSee('TEST-STUDENT-1');
        $this->get(route('portal.reports.plans', ['format' => 'print']))->assertOk()->assertSee('Database');
        $this->actingAs($outsider)->get(route('portal.reports.student', $student))->assertNotFound();

        $this->actingAs($admin)->post(route('portal.admin.archive', $student))->assertRedirect();
        $this->actingAs($dean)->get(route('portal.reports.credits'))->assertOk()->assertDontSee('TEST-STUDENT-1');
        $this->actingAs($admin)->post(route('portal.admin.restore', $student->id))->assertRedirect();
        $this->get(route('portal.admin.audit', ['student_id' => $student->student_id, 'action' => 'Student record']))->assertOk()
            ->assertSee('Active → Archived')->assertSee('Archived → Active');
        $this->assertSame($plan->id, $case->fresh()->publishedPersonalPlan()->id);
        $this->actingAs($dean)->get(route('portal.planning.impact', ['programme' => 'DIT', 'module' => 'M3', 'term' => '2027-01']))
            ->assertOk()->assertSee('Estimated impact');

        $limitsUrl = route('portal.admin.credit-limits');
        $diploma = hash('sha256', 'diploma');
        $this->actingAs($pd)->postJson($limitsUrl, ['scope' => 'all', 'default_limit' => 40])->assertForbidden();
        $this->actingAs($admin)->get($limitsUrl)->assertOk()->assertSee('Diploma')->assertSee('Degree');
        $this->postJson($limitsUrl, ['scope' => 'all'])->assertUnprocessable()->assertJsonValidationErrors('default_limit');
        $this->post($limitsUrl, ['scope' => 'by_type', 'default_limit' => 6, 'type_limits' => [$diploma => 4]])
            ->assertRedirect($limitsUrl)->assertSessionHasNoErrors();
        $limits = app(\App\Services\TermCreditLimits::class);
        $this->assertSame(6, $limits->forProgramme(Program::where('code', 'OTHER')->firstOrFail())['limit']);
        $this->actingAs($pd)->get($planningUrl)->assertOk()->assertSee('Diploma credit limit')
            ->assertDontSee('name="max_credits"', false);
        $this->post(route('personal-plans.generate', $case), ['start_term' => '2027-01', 'max_credits' => 12])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(4, $case->personalPlans()->latest('version')->firstOrFail()->proposal['max_credits']);
        $this->actingAs($admin)->post($limitsUrl, ['scope' => 'all', 'default_limit' => 7, 'type_limits' => [$diploma => 4]])
            ->assertRedirect($limitsUrl)->assertSessionHasNoErrors();
        $this->assertSame([], $limits->settings()['type_limits']);
        $this->assertSame(7, $limits->forProgramme(Program::where('code', 'DIT')->firstOrFail())['limit']);
        $this->assertSame($plan->id, $case->fresh()->publishedPersonalPlan()->id);
        $this->get(route('portal.admin.audit', ['action' => 'Shared term credit limits updated']))
            ->assertOk()->assertSee('Shared term credit limits updated');

        $this->actingAs($dean);
        $this->post(route('portal.templates.archive', $template))->assertRedirect();
        $this->actingAs($student)->get(route('student-personal-plan'))->assertOk()->assertSee('This published plan needs a review');

    }

    public function test_transcript_only_assessment_supports_bulk_review_composite_mapping_and_versioned_excel(): void
    {
        $this->seed();
        Storage::fake('local');
        config(['portal.mail_capture' => true]);
        $officer = $this->person(5, 'transcript-officer');
        $pd = $this->person(2, 'transcript-pd', ['staff_position' => 'pd', 'assigned_programmes' => ['DRAFT']]);
        $dean = $this->person(2, 'transcript-dean', ['staff_position' => 'dean', 'staff_faculty' => 'Review faculty']);
        Program::create(['code' => 'DRAFT', 'name' => 'Test curriculum', 'department' => 'Review faculty',
            'is_active' => true, 'total_required_credits' => 6]);
        IntakeCohort::create(['code' => 'DRAFT27', 'name' => 'January 2027', 'intake_month' => 'January', 'year' => 2027, 'is_active' => true]);
        \App\Models\CreditPolicy::create(['program_code' => 'DRAFT', 'version' => 1, 'authority_reference' => 'Test policy',
            'approved_by' => $dean->id, 'rules' => ['maximum_percent' => 50, 'residency_credits' => 3, 'passing_grades' => ['A'],
                'transfer_types' => ['vertical'], 'conversion_factor' => 1]]);
        $classification = MqaClassification::create(['name' => 'Test curriculum core', 'min_credits' => 6]);
        $first = Module::create(['module_code' => 'RU101', 'module_name' => 'Programming', 'credit_hours' => 3, 'classification_id' => $classification->id]);
        $second = Module::create(['module_code' => 'RU102', 'module_name' => 'Research', 'credit_hours' => 3, 'classification_id' => $classification->id]);
        $alternate = Module::create(['module_code' => 'RU103', 'module_name' => 'Alternate track seminar', 'credit_hours' => 3, 'classification_id' => $classification->id]);
        $plan = StudyPlan::create(['program_code' => 'DRAFT', 'track' => 'Intake A', 'year' => 2027, 'is_active' => true,
            'publication_status' => 'published', 'admission_intake' => 'DRAFT27']);
        $other = StudyPlan::create(['program_code' => 'DRAFT', 'track' => 'Intake B', 'year' => 2027, 'is_active' => true,
            'publication_status' => 'published', 'admission_intake' => 'OTHER27']);
        DB::table('study_plan_module')->insert([
            ['study_plan_id' => $plan->id, 'module_id' => $first->id, 'semester_no' => 1],
            ['study_plan_id' => $plan->id, 'module_id' => $second->id, 'semester_no' => 2],
            ['study_plan_id' => $other->id, 'module_id' => $alternate->id, 'semester_no' => 1],
            ['study_plan_id' => $other->id, 'module_id' => $first->id, 'semester_no' => 1],
        ]);
        $this->actingAs($officer)->post(route('portal.cases.store'), [
            'name' => 'Fictional Reviewer Case', 'email' => 'transcript-case@example.test', 'program_code' => 'DRAFT', 'intake' => 'DRAFT27',
            'student_type' => 'Credit Transfer', 'intake_group' => 'A', 'source_institution' => 'Example College',
            'source_qualification' => 'Diploma',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $case = Application::where('email', 'transcript-case@example.test')->firstOrFail();
        $upload = route('portal.cases.upload', $case);
        $this->post($upload, ['kind' => 'transcript', 'document' => UploadedFile::fake()->createWithContent('results.csv',
            "Student Name: Fictional Reviewer Case\nGrading scale: letter grades\nStudy period: 2025-01 to 2026-06\nStatus: Completed\nCGPA: 3.50 / 4.00\nCode,Title,Credits,Grade\nOLD101,Programming Part One,2,A\nOLD102,Programming Part Two,1,A\n")])
            ->assertRedirect()->assertSessionHasNoErrors();
        Mail::shouldReceive('raw')->once()->andReturnNull();
        $this->post(route('portal.cases.assign', $case), ['pic_id' => $dean->id])->assertRedirect()->assertSessionHasNoErrors();
        $this->post($upload, ['kind' => 'syllabus', 'document' => UploadedFile::fake()->createWithContent('outline.docx',
            file_get_contents(__DIR__.'/../Fixtures/document-evidence/northmere-syllabus.docx'))])
            ->assertRedirect()->assertSessionHasNoErrors();
        $assessment = $case->assessments()->sole();
        $this->assertDatabaseMissing('application_documents', ['application_id' => $case->id, 'kind' => 'credit_transfer']);
        $this->assertSame($dean->id, $assessment->reviewer_id);
        $this->assertSame(['OLD101', 'OLD102'], $assessment->rows()->pluck('source_code')->all());
        $this->assertSame(2, $assessment->rows()->whereNull('module_id')->count());
        $this->assertSame('2025-01', $assessment->study_from);
        $this->assertFalse($case->personalPlans()->exists());

        $url = route('exemptions.show', $case);
        $this->actingAs($pd)->get($url)->assertNotFound();
        $this->actingAs($dean)->get($url)->assertOk()->assertSee('Include all available rows')
            ->assertSee('Download exemption form (Excel)')->assertSee('Alternate track seminar');
        $this->get(route('exemptions.index'))->assertOk()->assertSee($case->name);
        $this->get(route('exemptions.show', [$case, 'embedded' => 1]))->assertOk()->assertSee('Alternate track seminar');
        $syllabus = $case->documents()->where('kind', 'syllabus')->sole();
        $extract = route('exemptions.extract-syllabus', $case);
        $this->postJson($extract, ['document_id' => $syllabus->id])->assertNotFound();
        $this->actingAs($officer)->post(route('portal.cases.documents.verify', [$case, $syllabus]))->assertRedirect();
        $this->actingAs($pd)->postJson($extract, ['document_id' => $syllabus->id])->assertNotFound();
        $this->actingAs($dean)->postJson($extract, ['document_id' => $syllabus->id])->assertOk()
            ->assertJsonPath('module_code', 'NM101')->assertJsonPath('source_outcomes', 'design algorithms implement functions test programs');
        $this->get($url)->assertOk()->assertSee('Extract syllabus excerpts');
        $row = ['source_code' => 'OLD101', 'source_title' => 'Programming Part One', 'source_grade' => 'A',
            'source_credits' => 2, 'source_scale' => 'letter grades', 'module_id' => $first->id, 'mapped_grade' => 'EX',
            'credit_kind' => 'credit', 'decision' => 'recommend', 'exempted_credits' => 3, 'rationale' => 'Jointly covers the learning outcomes.',
            'additional_sources' => [['source_code' => 'OLD102', 'source_title' => 'Programming Part Two', 'source_grade' => 'A',
                'source_credits' => 1, 'source_scale' => 'letter grades']]];
        $payload = ['form_reference' => $assessment->form_reference, 'study_plan_id' => $plan->id, 'study_from' => '2025-01',
            'study_to' => '2026-06', 'prior_study_status' => 'completed', 'status' => 'reviewed', 'confirmed' => 1, 'transfer_type' => 'vertical'];
        $store = route('exemptions.store', $case);
        $invalid = $row;
        $invalid['additional_sources'][0]['source_grade'] = 'F';
        $this->postJson($store, $payload + ['rows' => [$invalid]])->assertUnprocessable()->assertJsonValidationErrors('academic_policy');
        $insufficient = $row;
        $insufficient['additional_sources'][0]['source_credits'] = .5;
        $this->postJson($store, $payload + ['rows' => [$insufficient]])->assertUnprocessable()->assertJsonValidationErrors('academic_policy');
        $this->postJson($store, $payload + ['rows' => [array_replace($row, ['module_id' => $alternate->id])]])
            ->assertUnprocessable()->assertJsonValidationErrors('rows.0.module_id');
        $duplicate = array_replace($row, $row['additional_sources'][0], ['module_id' => $second->id,
            'exempted_credits' => 1, 'additional_sources' => []]);
        $this->postJson($store, $payload + ['rows' => [$row, $duplicate]])->assertUnprocessable()->assertJsonValidationErrors('academic_policy');
        $this->post($store, $payload + ['mapping_payload' => json_encode([$row])])->assertRedirect()->assertSessionHasNoErrors();
        $version = $case->assessments()->latest('version')->firstOrFail();
        $this->assertSame(2, $version->version);
        $this->get($url)->assertOk()->assertSee('Changes from version 1')
            ->assertSee('OLD101 target changed from unmapped to RU101')->assertSee('Total recommended credits changed from 0 to 3');
        $export = $this->get(route('exemptions.export', [$case, 'xlsx', 'version' => $version->id]))->assertOk();
        $file = tempnam(sys_get_temp_dir(), 'fyp2-exemption-test-');
        file_put_contents($file, $export->getContent());
        $zip = new \ZipArchive;
        try {
            $this->assertTrue($zip->open($file));
            $this->assertStringContainsString('OLD101', $zip->getFromName('xl/worksheets/sheet1.xml'));
            $this->assertStringContainsString('OLD102', $zip->getFromName('xl/worksheets/sheet1.xml'));
            $this->assertStringContainsString('Alternate track seminar', $zip->getFromName('xl/worksheets/sheet1.xml'));
            $this->assertStringContainsString('Transcript and mappings', $zip->getFromName('xl/workbook.xml'));
            $this->assertStringContainsString('OLD102', $zip->getFromName('xl/worksheets/sheet3.xml'));
            $zip->close();
        } finally {
            unlink($file);
        }
        $this->actingAs($officer)->get(route('exemptions.export', [$case, 'xlsx']))->assertForbidden();
    }

    public function test_uploads_prepare_one_route_and_approval_publishes_after_activation(): void
    {
        $this->seed();
        Storage::fake('local');
        $officer = $this->person(5, 'auto-officer');
        $reviewer = $this->person(2, 'auto-pd', ['staff_position' => 'pd', 'assigned_programmes' => ['AUTO'],
            'can_publish_academic_data' => true]);
        $other = $this->person(2, 'other-auto-pd', ['staff_position' => 'pd', 'assigned_programmes' => ['OTHER']]);
        Program::create(['code' => 'AUTO', 'name' => 'Automated transfer programme', 'is_active' => true,
            'total_required_credits' => 6])->forceFill(['planning_rules' => ['max_credits' => 6,
                'allow_projected' => true, 'confirmed_through' => '2026-12']])->save();
        IntakeCohort::create(['code' => 'AUTO27', 'name' => 'January 2027', 'intake_month' => 'January', 'year' => 2027, 'is_active' => true]);
        \App\Models\CreditPolicy::create(['program_code' => 'AUTO', 'version' => 1, 'authority_reference' => 'Test policy', 'approved_by' => $reviewer->id,
            'rules' => ['maximum_percent' => 50, 'residency_credits' => 3, 'passing_grades' => ['A'],
                'transfer_types' => ['vertical'], 'conversion_factor' => 1]]);
        $plan = StudyPlan::create(['program_code' => 'AUTO', 'track' => 'Intake A', 'year' => 2027, 'is_active' => true,
            'publication_status' => 'published', 'admission_intake' => 'AUTO27']);
        $otherIntake = StudyPlan::create(['program_code' => 'AUTO', 'track' => 'Intake B', 'year' => 2027, 'is_active' => true,
            'publication_status' => 'published', 'admission_intake' => 'MAY27']);
        $unpublishedCalendar = StudyPlan::create(['program_code' => 'AUTO', 'track' => 'Intake B', 'year' => 2027, 'is_active' => true,
            'publication_status' => 'draft', 'admission_intake' => 'AUTO27']);
        $classification = MqaClassification::create(['name' => 'Auto transfer core', 'min_credits' => 6]);
        foreach (['AUTO101' => 'Earlier study', 'AUTO102' => 'Remaining study'] as $code => $name) {
            $module = Module::create(['module_code' => $code, 'module_name' => $name, 'credit_hours' => 3,
                'classification_id' => $classification->id]);
            DB::table('study_plan_module')->insert(['study_plan_id' => $plan->id, 'module_id' => $module->id,
                'semester_no' => 1, 'offered_terms' => json_encode($code === 'AUTO101' ? ['2027-01'] : ['2026-01'])]);
        }
        $remaining = Module::where('module_code', 'AUTO102')->firstOrFail();
        DB::table('study_plan_module')->insert([
            ['study_plan_id' => $otherIntake->id, 'module_id' => $remaining->id, 'semester_no' => 1, 'offered_terms' => '["2027-05"]'],
            ['study_plan_id' => $unpublishedCalendar->id, 'module_id' => $remaining->id, 'semester_no' => 1, 'offered_terms' => '["2027-01"]'],
            ['study_plan_id' => $unpublishedCalendar->id, 'module_id' => Module::where('module_code', 'AUTO101')->value('id'),
                'semester_no' => 1, 'offered_terms' => '["2027-01"]'],
        ]);
        $this->actingAs($officer)->post(route('portal.cases.store'), ['name' => 'Demo Applicant', 'email' => 'auto-case@example.test',
            'program_code' => 'AUTO', 'intake' => 'AUTO27', 'student_type' => 'Credit Transfer',
            'source_institution' => 'Example College', 'source_qualification' => 'Diploma',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $case = Application::where('email', 'auto-case@example.test')->firstOrFail();
        $upload = route('portal.cases.upload', $case);
        $form = "Applicant's Name,,Demo Applicant\nReceiving programme code,,AUTO\nReference Number,,RU/CT/EXAMPLE/AUTO\n"
            ."Year,,01/2024 to 12/2025\nStatus,,Completed\nGrading scale,,letter grades\n"
            ."1,Earlier study,AUTO101,3,Earlier study,,,A,3,3,Review against the transcript\n";
        Storage::disk('local')->put('application-documents/legacy-form.csv', $form);
        $case->documents()->create(['kind' => 'credit_transfer', 'path' => 'application-documents/legacy-form.csv',
            'original_name' => 'form.csv', 'uploaded_by' => $officer->id]);
        $this->assertFalse($case->personalPlans()->exists());
        $this->post($upload, ['kind' => 'transcript', 'document' => UploadedFile::fake()->createWithContent('results.csv',
            "Code,Title,Credits,Grade\nOLD101,Earlier study,3,B\n")])->assertRedirect()->assertSessionHasNoErrors();
        $this->post($upload, ['kind' => 'syllabus', 'document' => UploadedFile::fake()->create('syllabus.pdf', 2, 'application/pdf')])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('blocked', $case->fresh()->automatic_plan_state['status'] ?? null);
        $this->assertFalse($case->personalPlans()->exists());
        $this->post($upload, ['kind' => 'transcript', 'document' => UploadedFile::fake()->createWithContent('results.csv',
            "Code,Title,Credits,Grade\nOLD101,Earlier study,3,A\n")])->assertRedirect()->assertSessionHasNoErrors();
        $case->refresh();
        $this->assertSame('ready', $case->automatic_plan_state['status'] ?? null, json_encode($case->automatic_plan_state));
        $this->assertSame($reviewer->id, $case->assigned_pic_id);
        $draft = $case->personalPlans()->sole();
        $this->assertSame('draft', $draft->assessment->status);
        $this->assertNull($draft->assessment->exemptions_approved_at);
        $this->assertSame(['AUTO101'], $draft->proposal['exempted']);
        $this->assertSame(['AUTO102'], array_column($draft->proposal['allocations'], 'code'));
        $this->assertSame(['2027-05'], array_column($draft->proposal['allocations'], 'term'));
        $this->assertSame([(string) $otherIntake->id], array_column($draft->proposal['allocations'], 'offering_track'));
        $this->assertFalse($draft->proposal['provisional']);
        $this->assertNull($draft->published_at);
        \App\Jobs\PrepareTransferStudyPlan::dispatchSync($case->id, $officer->id);
        $this->assertSame(1, $case->personalPlans()->count());

        $decide = route('personal-plans.decide', [$case, $draft]);
        $approve = ['decision' => 'approve_release', 'confirm_evidence' => 1];
        $this->actingAs($other)->postJson($decide, $approve)->assertNotFound();
        $this->actingAs($reviewer)->get(route('exemptions.index'))->assertOk()->assertSee('Review automatically prepared study plan');
        $waiting = $case->replicate(['automatic_plan_state', 'handoff_fingerprint']);
        $waiting->forceFill(['reference' => 'AUTO-WAITING', 'name' => 'Waiting for evidence', 'email' => 'auto-waiting@example.test'])->save();
        $this->get(route('portal.planning'))->assertOk()
            ->assertSeeInOrder([$case->name, 'Review personalised plan', $waiting->name, 'Waiting for case handoff']);
        $this->get(route('portal.planning', ['review' => 1]))->assertOk()->assertSee($case->name)->assertDontSee($waiting->name);
        $this->get(route('pd.dashboard'))->assertOk()->assertSee('Needs your review')
            ->assertSee($case->name)->assertDontSee($waiting->name);
        $this->actingAs($other)->get(route('pd.dashboard'))->assertOk()->assertDontSee($case->name);
        $this->actingAs($reviewer);
        $this->get(route('personal-plans.index', $case))->assertOk()
            ->assertSee('Proposed exemptions')->assertSee('Approve for release after registration');
        $this->get(route('personal-plans.index', [$case, 'compare' => $draft->id]))->assertOk()
            ->assertSeeInOrder(['Changes from the default intake plan', 'Default intake plan', 'Personalised plan',
                'Earlier study', 'Exempted', 'Remaining study', 'May 2027', 'Intake B', 'Confirmed offering'])
            ->assertSee('Different teaching track');
        $this->postJson(route('personal-plans.preview', [$case, $draft]), ['term' => ['AUTO102' => '2027-01']])
            ->assertUnprocessable();
        $staleReview = $draft->reviewFingerprint();
        $this->post(route('portal.templates.archive', $otherIntake))->assertRedirect()->assertSessionHasNoErrors();
        $incomplete = $case->personalPlans()->latest('version')->firstOrFail();
        $this->assertSame(['AUTO102'], array_column($incomplete->proposal['unallocated'], 'code'));
        $this->postJson(route('personal-plans.decide', [$case, $incomplete]), $approve)->assertUnprocessable();
        $this->post(route('portal.templates.publish', $unpublishedCalendar))->assertRedirect()->assertSessionHasNoErrors();
        $draft = $case->personalPlans()->latest('version')->firstOrFail();
        $this->assertSame(['2027-01'], array_column($draft->proposal['allocations'], 'term'));
        $this->assertSame([(string) $unpublishedCalendar->id], array_column($draft->proposal['allocations'], 'offering_track'));
        $this->assertSame([], $draft->proposal['unallocated']);
        $decide = route('personal-plans.decide', [$case, $draft]);
        $this->postJson($decide, $approve + ['review_fingerprint' => $staleReview])
            ->assertUnprocessable()->assertJsonValidationErrors('decision');
        $this->postJson($decide, ['decision' => 'approve_release'])->assertUnprocessable()->assertJsonValidationErrors('confirm_evidence');
        $this->post($decide, $approve)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertTrue($draft->fresh()->publish_on_activation);
        $this->assertNull($draft->fresh()->published_at);
        $this->assertSame($reviewer->id, $draft->assessment->fresh()->exemptions_approved_by);
        $this->assertSame(1, $case->personalPlans()->count());
        $existingStudent = $this->person(4, 'pre-existing-account', ['email' => $case->email, 'student_id' => 'AUTO-STUDENT',
            'program_code' => 'AUTO', 'student_type' => 'Credit Transfer']);
        $this->actingAs($officer)->post(route('portal.cases.activate', $case), [
            'student_id' => 'AUTO-STUDENT', 'payment_reference' => 'AUTO-PAYMENT',
            'registered' => 1, 'paid' => 1, 'plan_id' => $draft->id,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNotNull($draft->fresh()->published_at);
        $student = $case->fresh()->student;
        $this->assertSame($existingStudent->id, $student->id);
        $this->assertSame($existingStudent->password, $student->password);
        $this->assertSame(1, User::where('student_id', 'AUTO-STUDENT')->count());
        $this->assertDatabaseHas('system_notifications', ['user_id' => $student->id,
            'title' => 'Your personalised study plan is ready', 'action_url' => route('student-personal-plan')]);
        $this->actingAs($student)->get(route('student-personal-plan'))->assertOk()->assertSee('Remaining study');
        $this->actingAs($reviewer)->post($decide, ['decision' => 'publish'])->assertRedirect();
        $notifications = DB::table('system_notifications')->where('user_id', $student->id)->where('type', 'study_plan');
        $this->assertSame(1, $notifications->count());

        $this->post(route('personal-plans.edit', [$case, $draft]), ['lock' => ['AUTO102']])
            ->assertRedirect()->assertSessionHasNoErrors();
        $revision = $case->personalPlans()->latest('version')->firstOrFail();
        $this->assertSame('draft', $revision->status);
        $this->post(route('personal-plans.decide', [$case, $revision]), ['decision' => 'approve_release'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($revision->id, $case->fresh()->publishedPersonalPlan()->id);
        $this->assertSame('superseded', $draft->fresh()->status);
        $this->assertSame(2, $notifications->count());
        $this->actingAs($student)->get(route('student-personal-plan'))->assertOk()->assertSee('Remaining study');
        foreach (['Normal', 'Exchange', 'International'] as $category) {
            $this->person(4, strtolower($category).'-group', ['program_code' => 'AUTO', 'student_type' => $category]);
        }
        $report = $this->actingAs($reviewer)->get(route('portal.reports.plans'))->assertOk()
            ->assertSeeInOrder(['<h2>Normal</h2>', '<h2>Credit Transfer</h2>', '<h2>Exchange Student</h2>', '<h2>International</h2>'], false);
        $this->assertSame(1, substr_count($report->getContent(), route('portal.reports.student', $student)));

        \App\Models\AcademicRecord::create(['student_id' => $student->id, 'module_id' => $remaining->id,
            'grade' => 'B+', 'grade_points' => 3.33, 'completion_semester' => 'January 2027',
            'is_latest_passing_attempt' => true, 'source_system' => 'plo_database']);
        $planningUrl = route('personal-plans.index', $case);
        $this->get($planningUrl)->assertOk()->assertSee('AUTO102 has a new passing result (B+)');
        $this->from($planningUrl)->post(route('personal-plans.generate', $case), ['start_term' => '2027-01'])
            ->assertRedirect($planningUrl)->assertSessionHasNoErrors();
        $this->get($planningUrl)->assertOk()->assertSee('This draft uses the latest planning data.')
            ->assertDontSee('AUTO102 has a new passing result (B+)');
        $this->assertSame($revision->id, $case->fresh()->publishedPersonalPlan()->id);
        $this->actingAs($student)->get(route('student-personal-plan'))->assertOk()
            ->assertSee('AUTO102 has a new passing result (B+)');

    }

    public function test_officer_can_group_cases_and_assign_a_standard_case_with_a_default_plan(): void
    {
        $this->seed();
        config(['portal.mail_capture' => true]);
        $officer = $this->person(5, 'grouping-officer');
        $pd = $this->person(2, 'intake-pd', ['staff_position' => 'pd', 'assigned_programmes' => ['DIT']]);
        $otherPd = $this->person(2, 'unassigned-pd', ['staff_position' => 'pd', 'assigned_programmes' => ['DIT']]);
        Program::create(['code' => 'DIT', 'name' => 'Diploma in IT', 'is_active' => true]);
        IntakeCohort::create(['code' => 'JAN27', 'name' => 'January 2027', 'intake_month' => 'January', 'year' => 2027, 'is_active' => true]);
        $template = StudyPlan::create(['track' => 'Intake A', 'year' => 2027, 'program_code' => 'DIT',
            'admission_intake' => 'JAN27', 'publication_status' => 'published', 'is_active' => true]);
        $classification = MqaClassification::create(['name' => 'Intake core', 'min_credits' => 3]);
        $module = Module::create(['module_code' => 'STD101', 'module_name' => 'Standard intake subject',
            'credit_hours' => 3, 'classification_id' => $classification->id]);
        DB::table('study_plan_module')->insert(['study_plan_id' => $template->id, 'module_id' => $module->id, 'semester_no' => 1]);
        $details = ['program_code' => 'DIT', 'intake' => 'JAN27', 'intake_type' => 'Intake A',
            'status' => 'submitted', 'created_by' => $officer->id];
        $standard = Application::create($details + ['reference' => 'CASE-STANDARD', 'name' => 'Standard learner',
            'email' => 'standard-learner@example.test', 'student_type' => 'Normal']);
        $transfer = Application::create($details + ['reference' => 'CASE-TRANSFER', 'name' => 'Transfer learner',
            'email' => 'transfer-learner@example.test', 'student_type' => 'Credit Transfer']);

        $this->actingAs($officer)->get(route('portal.cases', ['group_by' => 'category']))
            ->assertOk()->assertSee('<h2>Credit Transfer</h2>', false)->assertSee('<h2>Normal</h2>', false);
        $this->get(route('portal.cases', ['group_by' => 'registration', 'pic' => 'Unassigned',
            'category' => 'Normal', 'case_status' => 'Registration only', 'registration' => 'Provisional']))
            ->assertOk()->assertSee('<h2>Provisional</h2>', false)->assertSee('Standard learner')->assertDontSee('Transfer learner');
        $this->get(route('portal.cases.show', $standard))->assertOk()
            ->assertSee('View standard intake plan')->assertSee('Assign and email PIC')->assertDontSee('Reviewed study plan version');
        $planUrl = route('portal.cases.study-plan', $standard);
        $this->get($planUrl)->assertOk()->assertSee('Standard intake subject');

        Mail::shouldReceive('raw')->once()->withArgs(fn ($body, $configure) => str_contains($body, $planUrl))->andReturnNull();
        $this->post(route('portal.cases.assign', $standard), ['pic_id' => $pd->id])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('system_notifications', ['user_id' => $pd->id, 'action_url' => $planUrl, 'type' => 'student_case_assignment']);
        $this->assertDatabaseHas('case_assignments', ['application_id' => $standard->id, 'pic_id' => $pd->id, 'email_status' => 'sent']);
        $this->assertSame('submitted', $standard->fresh()->status);
        $this->get(route('portal.cases', ['group_by' => 'pic']))->assertOk()
            ->assertSee('<h2>Assigned</h2>', false)->assertSee('<h2>Unassigned</h2>', false);
        $this->get(route('portal.cases', ['pic' => 'Unassigned']))->assertOk()
            ->assertSee($transfer->reference)->assertDontSee($standard->reference);
        $this->actingAs($otherPd)->get($planUrl)->assertNotFound();
        $this->actingAs($pd)->get($planUrl)->assertOk()->assertSee('Standard intake subject');
        $this->get(route('exemptions.show', $standard))->assertNotFound();
        $this->get(route('personal-plans.index', $standard))->assertNotFound();
    }

    public function test_standard_student_plan_request_retains_delivery_failure_and_dean_decision(): void
    {
        $this->seed();
        $student = $this->person(4, 'ordinary-student', ['program_code' => 'DIT', 'student_type' => 'Normal']);
        $dean = $this->person(2, 'plan-dean', ['staff_position' => 'dean', 'staff_faculty' => 'Technology']);
        Program::create(['code' => 'DIT', 'name' => 'Diploma in IT', 'department' => 'Technology', 'total_required_credits' => 6, 'is_active' => true]);
        $template = StudyPlan::create(['track' => 'Intake A', 'year' => 2027, 'program_code' => 'DIT']);
        $classification = MqaClassification::create(['name' => 'Dashboard core', 'min_credits' => 6]);
        $first = Module::create(['module_code' => 'D101', 'module_name' => 'First module', 'credit_hours' => 3, 'classification_id' => $classification->id]);
        $second = Module::create(['module_code' => 'D102', 'module_name' => 'Second module', 'credit_hours' => 3, 'classification_id' => $classification->id]);
        $admission = now()->startOfMonth();
        $next = $admission->copy()->addMonths(4);
        IntakeCohort::create(['code' => 'TEST-COURSE', 'name' => $admission->format('F Y'), 'year' => $admission->year, 'intake_month' => $admission->format('F'), 'is_active' => true]);
        $template->linkModule($first->id, ['semester_no' => 1]);
        $template->linkModule($second->id, ['semester_no' => 2, 'prerequisites' => [],
            'offered_terms' => [$next->format('Y-m')], 'cohort_offerings' => [$admission->format('Y-m') => [$next->format('Y-m')]]]);
        $student->update(['study_plan_id' => $template->id, 'intake_semester' => 'TEST-COURSE']);
        $student->academicRecords()->create(['module_id' => $second->id, 'grade' => 'F', 'grade_points' => 0,
            'completion_semester' => 'May 2027', 'is_latest_passing_attempt' => false, 'source_system' => 'plo_database']);
        $student->academicRecords()->create(['module_id' => $first->id, 'grade' => 'B+', 'grade_points' => 3.33,
            'completion_semester' => 'JAN-2027', 'is_latest_passing_attempt' => true, 'source_system' => 'plo_database']);
        $this->actingAs($student)->get(route('student.dashboard'))->assertOk()
            ->assertSee($next->format('F Y'))->assertSeeInOrder(['JAN-2027', 'May 2027'])->assertSee('Failed / outstanding')->assertSee('1.67');
        $this->get(route('student.plan-requests.index'))->assertOk()->assertSee('Second module')->assertDontSee('First module');
        Mail::shouldReceive('raw')->once()->andThrow(new \RuntimeException('Mail unavailable'));
        $this->post(route('student.plan-requests.store'), ['reviewer_id' => $dean->id, 'module_id' => $second->id,
            'requested_term' => now()->addYears(2)->format('Y-m'), 'reason' => 'Please consider another teaching term.'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $change = \App\Models\StudentPlanChangeRequest::firstOrFail();
        $this->assertSame('failed', $change->email_status);
        $this->assertDatabaseHas('system_notifications', ['user_id' => $dean->id, 'action_url' => route('portal.plan-requests.show', $change)]);
        Mail::shouldReceive('raw')->once()->andReturnNull();
        $this->post(route('student.plan-requests.retry', $change))->assertRedirect();
        $this->assertSame('sent', $change->fresh()->email_status);
        $this->actingAs($dean)->post(route('portal.plan-requests.decide', $change), ['status' => 'declined', 'decision_note' => 'This module is not offered in the requested term.'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($student)->get(route('student.plan-requests.index'))->assertOk()->assertSee('Declined');
    }

    public function test_local_assistant_accepts_only_valid_reordering_and_never_returns_model_text(): void
    {
        config(['planning_assistant.enabled' => true, 'planning_assistant.driver' => 'ollama']);
        Http::preventStrayRequests();
        Http::fake(['http://127.0.0.1:11434/api/chat' => Http::sequence()
            ->push(['message' => ['content' => '{"order":["notes","summary"]}']])
            ->push(['message' => ['content' => '{"order":["notes","forged-claim"]}']])
            ->push(['error' => 'model missing'], 404)]);
        $assistant = app(\App\Services\LocalPlanningAssistant::class);
        $categories = ['summary' => 'verified schedule', 'notes' => 'open review notes'];
        $this->assertSame([['notes', 'summary'], true], $assistant->order('revision', $categories));
        $this->assertSame([['summary', 'notes'], false], $assistant->order('revision', $categories));
        $this->assertSame([['summary', 'notes'], false], $assistant->order('revision', $categories));
        Http::assertSent(fn ($request) => $request->url() === 'http://127.0.0.1:11434/api/chat'
            && $request['model'] === 'qwen3:8b'
            && json_decode($request['messages'][1]['content'], true) === ['task' => 'revision', 'facts' => $categories]);
    }

    public function test_text_evidence_preview_keeps_file_contents_private_and_escaped(): void
    {
        $this->seed();
        Storage::fake('local');
        $officer = $this->person(5, 'evidence-officer');
        $student = $this->person(4, 'other-student');
        $case = Application::create(['created_by' => $officer->id, 'reference' => 'CASE-PREVIEW', 'name' => 'Preview applicant',
            'email' => 'preview@example.test', 'program_code' => 'DIT', 'intake' => 'JAN27', 'intake_type' => 'Intake A',
            'student_type' => 'Credit Transfer', 'status' => 'submitted']);
        $csv = $case->documents()->create(['kind' => 'credit_transfer', 'path' => 'evidence.csv', 'original_name' => 'evidence.csv',
            'uploaded_by' => $officer->id]);
        Storage::disk('local')->put($csv->path, "Module,Details\nABC101,<script>alert(1)</script>\n");
        $previewUrl = route('applications.preview', $csv);

        $this->actingAs($officer)->get($previewUrl)->assertOk()->assertSee('ABC101')
            ->assertSee('<script>alert(1)</script>')->assertDontSee('<script>alert(1)</script>', false);
        $this->get(route('applications.document', $csv))->assertOk()->assertDownload();
        $word = $case->documents()->create(['kind' => 'syllabus', 'path' => 'syllabus.docx', 'original_name' => 'syllabus.docx',
            'uploaded_by' => $officer->id]);
        $archive = new \ZipArchive;
        $this->assertTrue($archive->open(Storage::disk('local')->path($word->path), \ZipArchive::CREATE));
        $archive->addFromString('word/document.xml', '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body><w:p><w:r><w:t>Module outline</w:t></w:r></w:p><w:tbl><w:tr><w:tc><w:p><w:r><w:t>Module ABC101</w:t></w:r></w:p></w:tc></w:tr></w:tbl></w:body></w:document>');
        $archive->close();
        $this->get(route('applications.preview', $word))->assertOk()->assertSee('Module outline')->assertSee('Module ABC101');
        $this->actingAs($student)->get($previewUrl)->assertForbidden();
    }

    public function test_academic_staff_sign_in_to_their_scoped_dashboards(): void
    {
        $this->seed();
        Program::create(['code' => 'DASH-A', 'name' => 'Assigned dashboard programme', 'department' => 'Technology']);
        Program::create(['code' => 'DASH-B', 'name' => 'Other dashboard programme', 'department' => 'Other']);
        $pd = $this->person(2, 'dashboard-pd', ['staff_position' => 'pd', 'assigned_programmes' => ['DASH-A']]);
        $dean = $this->person(2, 'dashboard-dean', ['staff_position' => 'dean', 'staff_faculty' => 'Technology']);

        foreach ([[$pd, 'pd', 'dean', 'Programme Director dashboard'], [$dean, 'dean', 'pd', 'Dean dashboard']] as [$user, $role, $other, $title]) {
            $this->withSession(['url.intended' => route('portal.cases')])
                ->post(route('login'), ['email' => $user->email, 'password' => 'TemporaryTest123!'])
                ->assertRedirect(route('dashboard'));
            $this->get(route('dashboard'))->assertRedirect(route($role.'.dashboard'));
            $this->get(route($role.'.dashboard'))->assertOk()->assertSee($title)
                ->assertSee('Assigned dashboard programme')->assertDontSee('Other dashboard programme');
            $this->get(route($other.'.dashboard'))->assertForbidden();
            $this->get(route('portal.cases'))->assertForbidden();
            $this->post(route('logout'))->assertRedirect();
        }
    }

    public function test_legacy_routes_and_delegated_actions_are_enforced_on_the_server(): void
    {
        $this->seed();
        $admin = $this->person(1, 'admin');
        $officer = $this->person(5, 'officer');
        $student = $this->person(4, 'student');
        $lecturer = $this->person(3, 'lecturer');
        $consultant = $this->person(6, 'consultant');
        $this->actingAs($admin)->get(route('admin.database-viewer'))->assertForbidden();
        $this->get(route('operations.index'))->assertForbidden();
        $this->actingAs($officer)->post(route('officer.assign-role', $admin), ['role_id' => 5])->assertForbidden();
        $this->post(route('portal.officer.accounts.save'), ['name' => 'Delegated account', 'email' => 'delegate@example.test',
            'password' => 'TemporaryTest123!', 'tasks' => ['assign']])->assertRedirect()->assertSessionHasNoErrors();
        $delegate = User::where('email', 'delegate@example.test')->firstOrFail();
        $this->actingAs($delegate)->get(route('portal.cases.new'))->assertForbidden();
        $this->post(route('portal.cases.store'), [])->assertForbidden();
        $this->get(route('portal.officer.accounts'))->assertForbidden();
        $this->actingAs($student)->get(route('messages.index'))->assertForbidden();
        $this->post(route('student.upload-credit-transfer'))->assertForbidden();
        foreach ([$lecturer, $consultant] as $removed) {
            $this->actingAs($removed)->get(route('dashboard'))->assertForbidden();
        }
    }

    public function test_import_permissions_and_previewed_curriculum_require_publication(): void
    {
        $this->seed();
        Storage::fake('local');
        $pd = $this->person(2, 'importer', ['staff_position' => 'pd', 'assigned_programmes' => ['DIT'], 'can_import_academic_data' => true]);
        $dean = $this->person(2, 'dean', ['staff_position' => 'dean', 'staff_faculty' => 'Technology']);
        $officer = $this->person(5, 'officer');
        $this->actingAs($officer)->get(route('curricula.index'))->assertForbidden();
        $this->actingAs($dean)->get(route('curricula.index'))->assertForbidden();
        $this->actingAs($pd)->get(route('curricula.index'))->assertOk();
        Program::create(['code' => 'DIT', 'name' => 'Diploma in IT', 'department' => 'Technology', 'level' => 'Diploma', 'total_required_credits' => 3, 'is_active' => true]);
        Program::create(['code' => 'BIZ', 'name' => 'Business', 'department' => 'Business', 'level' => 'Degree', 'total_required_credits' => 3, 'is_active' => true]);
        IntakeCohort::create(['code' => 'JAN27', 'name' => 'January 2027', 'intake_month' => 'January', 'year' => 2027, 'is_active' => true]);
        $classification = MqaClassification::create(['name' => 'Core', 'min_credits' => 3]);
        $file = UploadedFile::fake()->createWithContent('template.csv', "Programme DIT Intake A\nSemester,Module Code,Module Name,Credit Value,Offerings\n1,M1,Foundations,3,2027-01\n");
        $this->post(route('curricula.store'), ['file' => $file])->assertRedirect()->assertSessionHasNoErrors();
        $import = \App\Models\CurriculumImport::firstOrFail();
        $this->get(route('curricula.show', $import))->assertOk()->assertSee('Foundations');
        $track = $import->extracted['tracks'][0];
        $track['enabled'] = 1;
        $track['program_code'] = 'BIZ';
        $track['program_name'] = 'Business';
        $track['key'] = 'A';
        $track['admission_intake'] = 'JAN27';
        $track['modules'][0]['classification_id'] = $classification->id;
        $review = ['tracks' => [$track], 'review_note' => 'Reviewed module codes and offerings', 'confirmed' => 1, 'prerequisites_confirmed' => 1];
        $this->post(route('curricula.confirm', $import), $review)->assertForbidden();
        $review['tracks'][0]['program_code'] = 'DIT';
        $review['tracks'][0]['program_name'] = 'Diploma in IT';
        $this->post(route('curricula.confirm', $import), $review)->assertRedirect()->assertSessionHasNoErrors();
        $template = StudyPlan::where('program_code', 'DIT')->firstOrFail();
        $this->assertNull(app(IntakeRotation::class)->template('DIT', 'JAN27', 'A'));
        $this->post(route('portal.templates.publish', $template))->assertRedirect();
        $this->assertSame($template->id, app(IntakeRotation::class)->template('DIT', 'JAN27', 'A')->id);
        $this->get(route('curricula.show', $import))->assertOk()->assertSee('Confirmed curriculum');
    }

    public function test_officer_activity_uses_the_visible_case_reference_and_preserves_actor_scope(): void
    {
        $this->seed();
        $admin = $this->person(1, 'admin');
        $officer = $this->person(5, 'officer');
        $delegate = $this->person(5, 'delegate', ['delegated_by' => $officer->id]);
        $otherOfficer = $this->person(5, 'other');
        $case = Application::create([
            'reference' => 'DEMO-CT-001', 'name' => 'Sample Applicant', 'email' => 'sample@example.test',
            'program_code' => 'DIT', 'intake' => 'JAN27', 'intake_type' => 'Intake A', 'student_type' => 'Credit Transfer', 'status' => 'submitted',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($officer)->get(route('portal.officer.audit'))->assertOk()
            ->assertSee('No activity has been recorded for your account or subaccounts yet.');
        foreach ([[$officer, 'Officer action'], [$delegate, 'Delegate action'], [$otherOfficer, 'Unrelated action'], [$admin, 'Administrator action']] as [$actor, $action]) {
            AuditLog::log($actor->id, $action, 'Application #'.$case->id);
        }

        $filters = ['case' => 'CT-2027-001', 'to' => today()->toDateString()];
        $this->get(route('portal.officer.audit', $filters))->assertOk()
            ->assertSee('Officer action')->assertSee('Delegate action')
            ->assertDontSee('Unrelated action')->assertDontSee('Administrator action');
        $this->get(route('portal.officer.audit', $filters + ['staff' => $otherOfficer->id]))->assertOk()
            ->assertSee('No visible activity matches these filters.');
        $this->actingAs($admin)->get(route('portal.admin.audit', $filters))->assertOk()
            ->assertSee('Unrelated action')->assertSee('Administrator action');
    }

    public function test_confirmed_curriculum_preserves_teaching_terms_and_assigns_the_matching_programme_cohort(): void
    {
        $this->seed();
        Storage::fake('local');
        $pd = $this->person(2, 'calendar-pd', ['staff_position' => 'pd', 'assigned_programmes' => ['DIT'],
            'can_import_academic_data' => true, 'can_publish_academic_data' => true]);
        $officer = $this->person(5, 'calendar-officer');
        $admin = $this->person(1, 'calendar-admin');
        Program::create(['code' => 'DIT', 'name' => 'Diploma in IT', 'total_required_credits' => 3, 'is_active' => true]);
        $category = MqaClassification::create(['name' => 'Calendar test core', 'min_credits' => 3]);
        $file = UploadedFile::fake()->createWithContent('cohorts.csv', "Programme DIT\nIntake A\nSemester,Module Code,Module Name,Credit Value,2024-09,2025-01\n1,DIT101,Foundations,3,,S24\nIntake B\nSemester,Module Code,Module Name,Credit Value,2024-09,2025-01\n1,DIT101,Foundations,3,M24,\n");
        $this->actingAs($pd)->post(route('curricula.store'), ['file' => $file])->assertRedirect()->assertSessionHasNoErrors();
        $import = \App\Models\CurriculumImport::firstOrFail();
        $tracks = $import->extracted['tracks'];
        $this->assertSame(['2024-09'], $tracks[0]['cohorts']);
        $this->assertSame(['2024-05'], $tracks[1]['cohorts']);
        foreach ($tracks as &$track) {
            $track['program_name'] = 'Diploma in IT';
            $track['modules'][0]['classification_id'] = $category->id;
        }
        unset($track);
        $this->post(route('curricula.confirm', $import), ['tracks' => $tracks, 'review_note' => 'Checked against the calendar',
            'confirmed' => 1, 'prerequisites_confirmed' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $this->get(route('curricula.show', $import))->assertOk()->assertSee('2024-09 cohort');
        $this->get(route('portal.blank-templates', 'intake-curriculum'))->assertDownload('intake-curriculum-blank.xlsx');
        $a = StudyPlan::where('curriculum_track_key', 'A')->firstOrFail();
        $b = StudyPlan::where('curriculum_track_key', 'B')->firstOrFail();
        $rotation = app(IntakeRotation::class);
        $this->assertSame([], $rotation->choices('DIT', 'SEP-2024'));
        $this->assertSame(['2024-09' => ['2025-01']], json_decode($a->modules->first()->pivot->cohort_offerings, true));
        $this->post(route('portal.templates.publish', $a))->assertRedirect();
        $this->post(route('portal.templates.publish', $b))->assertRedirect();
        $this->assertSame(['A'], $rotation->choices('DIT', 'SEP-2024'));
        $this->assertSame(['B'], $rotation->choices('DIT', 'MAY-2024'));
        $this->assertSame([], $rotation->choices('BAI', 'SEP-2024'));
        $this->assertNull($rotation->template('DIT', 'SEP-2024', 'B'));

        $this->actingAs($admin)->post(route('portal.admin.rotation'), ['reference_term' => '2024-09', 'reference_group' => 'B'])->assertRedirect();
        $this->actingAs($officer)->getJson(route('portal.cases.intake-groups', ['programme' => 'DIT', 'cohort' => 'SEP-2024']))
            ->assertOk()->assertJsonPath('automatic', 'A');
        $this->post(route('portal.cases.store'), ['name' => 'Calendar Applicant', 'email' => 'calendar-applicant@example.test',
            'program_code' => 'DIT', 'intake' => 'SEP-2024', 'student_type' => 'Credit Transfer',
            'registration' => UploadedFile::fake()->create('admission.pdf', 2, 'application/pdf'),
            'application_checklist' => UploadedFile::fake()->create('checklist.pdf', 2, 'application/pdf')])
            ->assertRedirect()->assertSessionHasNoErrors();
        $case = Application::where('email', 'calendar-applicant@example.test')->firstOrFail();
        $this->assertSame('Intake A', $case->intake_type);
        $this->assertCount(2, $case->documents);
        $checklist = $case->documents->firstWhere('kind', 'application_checklist');
        $this->post(route('portal.cases.documents.verify', [$case, $checklist]))->assertRedirect();
        $this->assertSame($officer->id, $checklist->fresh()->verified_by);
    }

    private function person(int $role, string $name, array $attributes = []): User
    {
        $user = new User;
        $user->forceFill($attributes + ['name' => ucfirst($name), 'email' => $name.'@example.test', 'role_id' => $role, 'password' => bcrypt('TemporaryTest123!')])->save();

        return $user->fresh();
    }
}
