<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\Application;
use App\Models\CurriculumImport;
use App\Models\Module;
use App\Models\MqaClassification;
use App\Models\PersonalStudyPlan;
use App\Models\Program;
use App\Models\StudyPlan;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\CurriculumTemplateImporter;
use App\Services\ExemptionTemplateReader;
use App\Services\PersonalStudyPlanner;
use App\Services\PlanGovernance;
use App\Support\ApplicationChecklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Fixtures\PortalFixtures;
use Tests\TestCase;

class PersonalStudyPlanningTest extends TestCase
{
    use RefreshDatabase;
    use \Tests\Fixtures\GovernanceFixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PortalFixtures::class);
        Storage::fake('local');
        Storage::fake('public');
    }

    private function pd(): User
    {
        return User::where('email', 'pd@gmail.com')->firstOrFail();
    }

    private function dean(): User
    {
        return User::where('email', 'dean@gmail.com')->firstOrFail();
    }

    private function fixture(bool $approved = true): Application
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

        if($approved)$this->approveFixtureEligibility($a);
        return $a->refresh();
    }

    private function proposal(Application $a, int $cap = 6, string $start = '2027-01'): array
    {
        $p = app(PersonalStudyPlanner::class);
        $as = $a->reviewedAssessment();
        $s = $p->snapshot($a, $as, CurriculumImport::findOrFail($as->plan->curriculum_import_id));

        return [$s, $p->propose($s, $start, $cap)];
    }

    private function csv(): string
    {
        return "NEWCOURSE,INTAKE C\nSemester,Module Code,Module Name,Credit Value,Jan-27,May-27\nSem 1,NEW101,Foundations,3,C27,\nSem 2,NEW102,Advanced,3,,C27\n,Total:,Total:,6,,\n";
    }

    private function draft(): CurriculumImport
    {
        $p = tempnam(sys_get_temp_dir(), 'ct-csv');
        file_put_contents($p, $this->csv());
        try {
            $payload = app(CurriculumTemplateImporter::class)->extract($p, 'csv');
        } finally {
            unlink($p);
        }

        return CurriculumImport::create(['original_name' => 'course.csv', 'path' => 'course.csv', 'source_hash' => str_repeat('b', 64), 'extracted' => $payload, 'created_by' => $this->dean()->id]);
    }

    private function confirmPayload(CurriculumImport $i): array
    {
        $t = $i->extracted['tracks'];
        foreach ($t as &$track) {
            $track['enabled'] = 1;
            $track['program_name'] = 'Approved new course';
            foreach ($track['modules'] as &$m) {
                $m['classification_id'] = MqaClassification::first()->id;
            }unset($m);
        }unset($track);

        return ['tracks' => $t, 'confirmed' => 1, 'prerequisites_confirmed' => 1, 'review_note' => 'Verified against the fictional test specification.'];
    }

    public function test_planner_excludes_approved_modules_and_obeys_offer_dates_and_prerequisites(): void
    {
        $a = $this->fixture();
        [$s,$p] = $this->proposal($a);
        $this->assertSame(['X101'], $p['exempted']);
        $this->assertSame(['2027-01', '2027-05'], array_column($p['allocations'], 'term'));
        $this->assertSame(['X102', 'X103'], array_column($p['allocations'], 'code'));
        $this->assertSame([], $p['unallocated']);
        $this->assertSame('C', $p['track']);
        $this->assertSame('constraint_beam_search_v1', $p['method']);
        $this->assertSame(['C'], $p['allocations'][0]['offering_tracks']);
    }

    public function test_no_future_offerings_are_invented(): void
    {
        [, $p] = $this->proposal($this->fixture(), 6, '2028-01');
        $this->assertSame([], $p['allocations']);
        $this->assertCount(2, $p['unallocated']);
    }

    public function test_credit_limit_leaves_overweight_modules_unallocated(): void
    {
        [, $p] = $this->proposal($this->fixture(), 2);
        $this->assertSame([], $p['allocations']);
        $this->assertCount(2, $p['unallocated']);
    }

    public function test_unapproved_review_cannot_generate_a_proposal(): void
    {
        $a = $this->fixture(false);
        $this->actingAs($this->pd())->post(route('personal-plans.generate', $a), ['start_term' => '2027-01', 'max_credits' => 6])->assertStatus(422);
        $this->assertSame(0, PersonalStudyPlan::count());
    }

    public function test_partial_recommendation_is_retained_in_required_modules(): void
    {
        $a = $this->fixture();
        $a->reviewedAssessment()->rows()->first()->update(['exempted_credits' => 1]);
        [, $p] = $this->proposal($a);
        $this->assertSame([], $p['exempted']);
        $this->assertContains('X101', array_column($p['allocations'], 'code'));
        $this->assertNotEmpty($p['warnings']);
        $terms = array_column($p['allocations'], 'term', 'code');
        $this->assertGreaterThan($terms['X101'], $terms['X102']);
    }

    public function test_approval_does_not_award_results_or_overwrite_the_master(): void
    {
        $a = $this->fixture();
        $as = $a->reviewedAssessment();
        $base = $as->plan->modules()->pluck('module_id')->all();
        $before = AcademicRecord::count();
        $this->actingAs($this->pd())->post(route('personal-plans.generate', $a), ['start_term' => '2027-01', 'max_credits' => 6])->assertRedirect()->assertSessionHasNoErrors();
        $p = PersonalStudyPlan::firstOrFail();
        $this->post(route('personal-plans.decide', [$a, $p]), ['decision' => 'approve', 'timetable_confirmed'=>1, 'capacity_confirmed'=>1, 'confirmed' => 1, 'review_note' => 'Checked all constraints.'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('approved', $p->fresh()->status);
        $this->assertSame($before, AcademicRecord::count());
        $this->assertSame($base, $as->plan->modules()->pluck('module_id')->all());
        $this->assertNotNull($a->currentPersonalPlan());
    }

    public function test_changed_documents_invalidate_the_proposal_and_assessor_access(): void
    {
        $a = $this->fixture();
        $this->actingAs($this->pd())->post(route('personal-plans.generate', $a), ['start_term' => '2027-01', 'max_credits' => 6]);
        $p = PersonalStudyPlan::firstOrFail();
        $a->documents()->where('kind', 'transcript')->first()->update(['verified_at' => null]);
        $this->post(route('personal-plans.decide', [$a, $p]), ['decision' => 'approve', 'timetable_confirmed'=>1, 'capacity_confirmed'=>1, 'confirmed' => 1, 'review_note' => 'Changed evidence'])->assertNotFound();
        $this->assertSame('draft', $p->fresh()->status);
    }

    public function test_changed_assessment_rows_prevent_stale_approval(): void
    {
        $a = $this->fixture();
        $this->actingAs($this->pd())->post(route('personal-plans.generate', $a), ['start_term' => '2027-01', 'max_credits' => 6]);
        $p = PersonalStudyPlan::firstOrFail();
        $a->reviewedAssessment()->rows()->first()->update(['rationale' => 'Changed after generation']);
        $this->post(route('personal-plans.decide', [$a, $p]), ['decision' => 'approve', 'timetable_confirmed'=>1, 'capacity_confirmed'=>1, 'confirmed' => 1, 'review_note' => 'Review'])->assertStatus(422);
    }

    public function test_incomplete_plan_cannot_be_approved(): void
    {
        $a = $this->fixture();
        $this->actingAs($this->pd())->post(route('personal-plans.generate', $a), ['start_term' => '2028-01', 'max_credits' => 6]);
        $p = PersonalStudyPlan::firstOrFail();
        $this->post(route('personal-plans.decide', [$a, $p]), ['decision' => 'approve', 'timetable_confirmed'=>1, 'capacity_confirmed'=>1, 'confirmed' => 1, 'review_note' => 'Review'])->assertStatus(422);
    }

    public function test_unassigned_academic_and_officer_cannot_generate_or_approve(): void
    {
        $a = $this->fixture();
        $this->actingAs($this->dean())->get(route('personal-plans.index', $a))->assertNotFound();
        $this->actingAs(User::where('role_id', 5)->first())->post(route('personal-plans.generate', $a), ['start_term' => '2027-01', 'max_credits' => 6])->assertNotFound();
    }

    public function test_import_handles_arbitrary_programme_and_track_without_hardcoded_defaults(): void
    {
        $i = $this->draft();
        $this->assertSame('NEWCOURSE', $i->extracted['tracks'][0]['program_code']);
        $this->assertSame('C', $i->extracted['tracks'][0]['key']);
        $this->actingAs($this->dean())->post(route('curricula.confirm', $i), $this->confirmPayload($i))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('programs', ['code' => 'NEWCOURSE', 'name' => 'Approved new course']);
        $this->assertDatabaseHas('study_plans', ['curriculum_import_id' => $i->id, 'curriculum_track_key' => 'C']);
        $this->assertSame(['2027-01'], $i->fresh()->confirmed['tracks'][0]['modules'][0]['offerings']);
    }

    public function test_confirmation_requires_human_review_and_complete_fields(): void
    {
        $i = $this->draft();
        $d = $this->confirmPayload($i);
        unset($d['prerequisites_confirmed']);
        $this->actingAs($this->dean())->post(route('curricula.confirm', $i), $d)->assertSessionHasErrors('prerequisites_confirmed');
        $d = $this->confirmPayload($i);
        $d['tracks'][0]['modules'][0]['code'] = '';
        $this->post(route('curricula.confirm', $i), $d)->assertSessionHasErrors('tracks');
        $this->assertSame('draft', $i->fresh()->status);
    }

    public function test_cyclic_prerequisites_and_wrong_total_are_rejected_without_partial_import(): void
    {
        $i = $this->draft();
        $d = $this->confirmPayload($i);
        $d['tracks'][0]['modules'][0]['prerequisites'] = 'NEW102';
        $d['tracks'][0]['modules'][1]['prerequisites'] = 'NEW101';
        $this->actingAs($this->dean())->post(route('curricula.confirm', $i), $d)->assertSessionHasErrors('tracks');
        $this->assertDatabaseMissing('programs', ['code' => 'NEWCOURSE']);
        $d = $this->confirmPayload($i);
        $d['tracks'][0]['modules'][0]['credits'] = 4;
        $this->post(route('curricula.confirm', $i), $d)->assertSessionHasErrors('tracks');
    }

    public function test_pd_and_students_cannot_manage_curriculum_imports(): void
    {
        $this->actingAs($this->pd())->get(route('curricula.index'))->assertForbidden();
        $this->actingAs(User::where('role_id', 4)->first())->get(route('curricula.index'))->assertForbidden();
    }

    public function test_curriculum_upload_stays_a_private_draft_until_confirmed(): void
    {
        $before = StudyPlan::count();
        $this->actingAs($this->dean())->post(route('curricula.store'), ['file' => UploadedFile::fake()->createWithContent('course.csv', $this->csv())])->assertRedirect()->assertSessionHasNoErrors();
        $i = CurriculumImport::firstOrFail();
        Storage::disk('local')->assertExists($i->path);
        $this->assertSame('draft', $i->status);
        $this->assertSame($before, StudyPlan::count());
        $this->get(route('curricula.show', $i))->assertOk()->assertSee('Review curriculum extraction');
    }

    public function test_personal_plan_pages_render_and_students_see_only_their_approved_plan(): void
    {
        $a = $this->fixture();
        $student = User::where('role_id', 4)->first();
        $a->update(['user_id' => $student->id]);
        $this->actingAs($this->pd())->post(route('personal-plans.generate', $a), ['start_term' => '2027-01', 'max_credits' => 6]);
        $p = PersonalStudyPlan::firstOrFail();
        $this->get(route('personal-plans.index', $a))->assertOk()->assertSee('Version 1');
        $this->actingAs($student)->get(route('personal-plans.index', $a))->assertOk()->assertDontSee('Version 1');
        app(\App\Services\Academic\Awards::class)->approve($a,User::where('role_id',1)->first()->id,'Synthetic authorised award.');
        $this->actingAs($this->pd())->post(route('personal-plans.decide', [$a, $p]), ['decision' => 'approve', 'timetable_confirmed'=>1, 'capacity_confirmed'=>1, 'confirmed' => 1, 'review_note' => 'Reviewed']);
        $this->actingAs($student)->get(route('personal-plans.index', $a))->assertOk()->assertSee('Version 1');
        $this->assertSame(1, SystemNotification::where('user_id', $student->id)->where('title', 'Your personal study plan is approved')->count());
    }

    public function test_independent_validator_rejects_forged_exclusions_and_wrong_offering(): void
    {
        [$s,$p] = $this->proposal($this->fixture());
        $p['exempted'][] = 'X103';
        try {
            app(PersonalStudyPlanner::class)->validate($s, $p);
            $this->fail('Forged exemption accepted.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
        [$s,$p] = $this->proposal(Application::first());
        $p['allocations'][0]['term'] = '2027-02';
        $this->expectException(HttpException::class);
        app(PersonalStudyPlanner::class)->validate($s, $p);
    }

    public function test_multisheet_xlsx_merged_dates_and_duplicate_template_are_preserved(): void
    {
        $path = $this->xlsx();
        try {
            $x = app(CurriculumTemplateImporter::class)->extract($path, 'xlsx');
        } finally {
            unlink($path);
        }
        $this->assertCount(3, $x['tracks']);
        $this->assertSame('ANYCOURSE', $x['tracks'][0]['program_code']);
        $this->assertSame('2027-01', $x['tracks'][0]['modules'][0]['offerings']);
        $this->assertFalse($x['tracks'][2]['enabled']);
        $this->assertSame(3.0, $x['tracks'][0]['declared_total']);
    }

    private function xlsx(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'ct-xlsx');
        $z = new \ZipArchive;
        $z->open($path, \ZipArchive::OVERWRITE);
        $z->addFromString('xl/workbook.xml', '<workbook xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Intake A" r:id="r1"/><sheet name="Intake B" r:id="r2"/><sheet name="B Template" r:id="r3"/></sheets></workbook>');
        $z->addFromString('xl/_rels/workbook.xml.rels', '<Relationships><Relationship Id="r1" Target="worksheets/sheet1.xml"/><Relationship Id="r2" Target="worksheets/sheet2.xml"/><Relationship Id="r3" Target="worksheets/sheet3.xml"/></Relationships>');
        foreach (['A', 'B', 'B'] as $i => $key) {
            $cells = '';
            $rows = [1 => ['A' => 'ANYCOURSE', 'B' => 'INTAKE '.$key], 4 => ['B' => 'Module Code', 'C' => 'Module Name', 'D' => 'Credit Value', 'E' => '2027-01'], 5 => ['A' => 'Year 1 Sem 1', 'B' => 'ANY101', 'C' => 'Programming', 'D' => '3', ($i === 2 ? 'E' : 'F') => 'J27'], 6 => ['C' => 'Total:', 'D' => '3']];
            foreach ($rows as $rn => $r) {
                $cells .= '<row r="'.$rn.'">';
                foreach ($r as $col => $v) {
                    $cells .= '<c r="'.$col.$rn.'" t="inlineStr"><is><t>'.htmlspecialchars($v, ENT_XML1).'</t></is></c>';
                }$cells .= '</row>';
            }$z->addFromString('xl/worksheets/sheet'.($i + 1).'.xml', '<worksheet><sheetData>'.$cells.'</sheetData><mergeCells><mergeCell ref="E4:F4"/></mergeCells></worksheet>');
        }
        $z->close();

        return $path;
    }

    public function test_searchable_pdf_extracts_course_track_and_explicit_offerings(): void
    {
        config(['curriculum.pdftotext_binary' => 'not-installed', 'curriculum.pdf_python' => getenv('CURRICULUM_TEST_PYTHON') ?: 'python3']);
        $x = app(CurriculumTemplateImporter::class)->extract(base_path('tests/Fixtures/curriculum-searchable.pdf'), 'pdf');
        $this->assertSame('A', $x['tracks'][0]['key']);
        $this->assertCount(2, $x['tracks'][0]['modules']);
        $this->assertSame('2027-01', $x['tracks'][0]['modules'][0]['offerings']);
    }

    public function test_failed_pdf_extraction_has_an_actionable_error(): void
    {
        config(['curriculum.pdftotext_binary' => 'not-installed', 'curriculum.pdf_python' => 'also-not-installed']);
        $this->expectException(ValidationException::class);
        app(CurriculumTemplateImporter::class)->extract(base_path('tests/Fixtures/curriculum-searchable.pdf'), 'pdf');
    }

    public function test_exemption_form_reading_preserves_grades_and_does_not_approve(): void
    {
        $a = $this->fixture(false);
        $before = AcademicRecord::count();
        $p = tempnam(sys_get_temp_dir(), 'exemption');
        file_put_contents($p, "Reference Number,,RU/CT/TEST/BAI\nApplicant's Name,,Example Student\n1,Foundations,,3,Prior Foundations,,,A,3,3,Check transcript\nTotal Modules Exempted:,99,,,,,,,,999,\n");
        try {
            $reader = app(ExemptionTemplateReader::class);
            $x = $reader->read($p, 'csv', $a->reviewedAssessment()->plan, 'example  student');
            try {
                $reader->read($p, 'csv', $a->reviewedAssessment()->plan, 'Different Applicant');
                $this->fail('An exemption form for a different applicant was accepted.');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey('document_id', $error->errors());
            }
        } finally {
            unlink($p);
        }
        $this->assertCount(1, $x['rows']);
        $this->assertSame('A', $x['rows'][0]['source_grade']);
        $this->assertSame('Prior Foundations', $x['rows'][0]['source_title']);
        $this->assertSame('', $x['rows'][0]['source_scale']);
        $this->assertNull($a->reviewedAssessment()->exemptions_approved_at);
        $this->assertSame($before, AcademicRecord::count());
    }

    public function test_exported_exemption_workbook_can_be_read_back_with_its_xml_namespace(): void
    {
        $a = $this->fixture(false);
        $filename = tempnam(sys_get_temp_dir(), 'exemption');
        $target = $a->reviewedAssessment()->plan->modules->firstWhere('module_name', 'Foundations');
        $values = ['A20' => 1, 'B20' => $target->module_code.' · '.$target->module_name, 'E20' => 'Prior Foundations', 'H20' => 'A', 'I20' => 3, 'J20' => 3];
        file_put_contents($filename, app(\App\Services\ExemptionWorksheet::class)->xlsx(['values' => $values]));
        try {
            $form = app(ExemptionTemplateReader::class)->read($filename, 'xlsx', $a->reviewedAssessment()->plan);
        } finally {
            unlink($filename);
        }
        $this->assertCount(1, $form['rows']);
        $this->assertSame($target->id, $form['rows'][0]['module_id']);
        $this->assertSame('A', $form['rows'][0]['source_grade']);
        $this->assertSame(3.0, $form['rows'][0]['exempted_credits']);
    }

    public function test_other_course_exemption_form_cannot_be_used_for_this_programme(): void
    {
        $a = $this->fixture();
        $p = tempnam(sys_get_temp_dir(), 'exemption');
        file_put_contents($p, "Reference Number,,RU/CT/2024/01/000/BDS\n1,Foundations,,3,Prior Foundations,,,A,3,3,Check\n");
        try {
            app(ExemptionTemplateReader::class)->read($p, 'csv', $a->reviewedAssessment()->plan);
            $this->fail('Wrong programme accepted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('document_id', $e->errors());
        } finally {
            unlink($p);
        }
    }

    public function test_existing_module_credit_conflict_rolls_back_the_import(): void
    {
        Module::create(['module_code' => 'NEW101', 'module_name' => 'Existing', 'credit_hours' => 4, 'classification_id' => MqaClassification::first()->id]);
        $i = $this->draft();
        $this->actingAs($this->dean())->post(route('curricula.confirm', $i), $this->confirmPayload($i))->assertSessionHasErrors('tracks');
        $this->assertDatabaseMissing('programs', ['code' => 'NEWCOURSE']);
        $this->assertSame(4, Module::where('module_code', 'NEW101')->value('credit_hours'));
    }

    public function test_verified_completed_module_is_not_scheduled_again(): void
    {
        $a = $this->fixture();
        $student = User::where('role_id', 4)->first();
        $a->update(['user_id' => $student->id]);
        AcademicRecord::create(['student_id' => $student->id, 'module_id' => Module::where('module_code', 'X102')->value('id'), 'grade' => 'A', 'grade_points' => 4, 'completion_semester' => 'Jan 26', 'is_latest_passing_attempt' => true, 'source_system' => 'plo_database']);
        [, $p] = $this->proposal($a);
        $this->assertSame(['X102'], $p['completed']);
        $this->assertSame(['X103'], array_column($p['allocations'], 'code'));
    }

    public function test_unverified_or_failed_results_do_not_remove_required_modules(): void
    {
        $a = $this->fixture();
        $student = User::where('role_id', 4)->first();
        $a->update(['user_id' => $student->id]);
        $mid = Module::where('module_code', 'X102')->value('id');
        AcademicRecord::create(['student_id' => $student->id, 'module_id' => $mid, 'grade' => 'F', 'grade_points' => 0, 'completion_semester' => 'Jan 26', 'is_latest_passing_attempt' => false, 'source_system' => 'plo_database']);
        AcademicRecord::create(['student_id' => $student->id, 'module_id' => $mid, 'grade' => 'A', 'grade_points' => 4, 'completion_semester' => 'Jan 26', 'is_latest_passing_attempt' => true, 'source_system' => 'unverified']);
        [, $p] = $this->proposal($a);
        $this->assertSame([], $p['completed']);
        $this->assertContains('X102', array_column($p['allocations'], 'code'));
    }

    public function test_returned_proposal_does_not_become_active(): void
    {
        $a = $this->fixture();
        $this->actingAs($this->pd())->post(route('personal-plans.generate', $a), ['start_term' => '2027-01', 'max_credits' => 6]);
        $p = PersonalStudyPlan::firstOrFail();
        $this->post(route('personal-plans.decide', [$a, $p]), ['decision' => 'return', 'confirmed' => 1, 'review_note' => 'Recheck the calendar.'])->assertRedirect();
        $this->assertSame('returned', $p->fresh()->status);
        $this->assertNull($a->currentPersonalPlan());
    }

    public function test_confirmed_curriculum_cannot_be_overwritten_by_confirmation(): void
    {
        $i = $this->draft();
        $d = $this->confirmPayload($i);
        $this->actingAs($this->dean())->post(route('curricula.confirm', $i), $d)->assertRedirect();
        $this->post(route('curricula.confirm', $i), $d)->assertStatus(422);
        $this->assertSame(1, StudyPlan::where('curriculum_import_id', $i->id)->count());
    }

    public function test_approved_personal_plan_supports_enrolment_and_remains_linked_to_its_owner(): void
    {
        $a = $this->fixture();
        $a->update(['student_id' => 'PLAN-NEW-001']);
        foreach ($a->documents as $doc) {
            Storage::disk('local')->put($doc->path, 'synthetic document');
        }
        $this->actingAs($this->pd())->post(route('personal-plans.generate', $a), ['start_term' => '2027-01', 'max_credits' => 6]);
        $p = PersonalStudyPlan::firstOrFail();
        $this->post(route('personal-plans.decide', [$a, $p]), ['decision' => 'approve', 'timetable_confirmed'=>1, 'capacity_confirmed'=>1, 'confirmed' => 1, 'review_note' => 'Ready for registration.']);
        app(\App\Services\Academic\Awards::class)->approve($a,User::where('role_id',1)->first()->id,'Synthetic test award before registration.');
        $this->assertSame([], $a->outstanding());
        $this->actingAs(User::where('role_id', 1)->first())->post(route('applications.enroll', $a))->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('enrolled', $a->fresh()->status);
        $this->assertNotNull($a->fresh()->currentPersonalPlan());
        $retained = $a->fresh()->student->registration_file;
        $this->assertNotNull($retained);
        Storage::disk('local')->assertExists($retained);
        Storage::disk('public')->assertMissing($retained);
        $this->actingAs($a->fresh()->student)->get(route('personal-plans.index', $a))->assertOk()->assertSee('Version 1');
    }

    public function test_export_contains_draft_status_and_unallocated_modules(): void
    {
        $a = $this->fixture();
        $this->actingAs($this->pd())->post(route('personal-plans.generate', $a), ['start_term' => '2028-01', 'max_credits' => 6]);
        $plan = PersonalStudyPlan::firstOrFail();
        $csv = $this->get(route('personal-plans.export', [$a, $plan]))->assertOk()->streamedContent();
        $this->assertStringContainsString('Status: draft', $csv);
        $this->assertStringContainsString('UNALLOCATED', $csv);
        $this->assertStringContainsString('X102', $csv);
        $xlsx = $this->get(route('personal-plans.export', [$a, $plan, 'format' => 'xlsx']))->assertOk();
        $xlsx->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $path = tempnam(sys_get_temp_dir(), 'plan-export');
        file_put_contents($path, $xlsx->getContent());
        try {
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($path));
            $xml = $zip->getFromName('xl/worksheets/sheet1.xml');
            $zip->close();
            $this->assertStringContainsString('UNALLOCATED', $xml);
            $this->assertStringNotContainsString('<f>', $xml);
        } finally {
            unlink($path);
        }
    }

    public function test_confirmed_imported_plan_cannot_be_edited_through_legacy_controls(): void
    {
        $a = $this->fixture();
        $this->expectException(HttpException::class);
        PlanGovernance::editable($a->reviewedAssessment()->plan);
    }

    public function test_curriculum_version_credit_target_does_not_rewrite_other_cohorts(): void
    {
        $a = $this->fixture();
        $plan = $a->reviewedAssessment()->plan;
        $student = User::where('role_id', 4)->first();
        $student->update(['study_plan_id' => $plan->id]);
        Program::where('code', 'BAI')->update(['total_required_credits' => 120]);
        $this->assertSame(9, $student->fresh()->requiredCreditTotal());
        $this->assertSame(9, $plan->requiredCreditTotal());
        $this->assertSame(120, (int) Program::where('code', 'BAI')->value('total_required_credits'));
    }

    public function test_legacy_retained_enrolment_evidence_remains_authorised_after_upgrade(): void
    {
        $student = User::where('role_id', 4)->first();
        $path = 'verified-applications/legacy/registration.pdf';
        $student->update(['registration_file' => $path]);
        Storage::disk('public')->put($path, 'Legacy protected evidence');
        $this->actingAs($student)->get(route('documents.show', ['path' => $path]))->assertOk();
        $this->actingAs(User::factory()->create(['role_id' => 4]))->get(route('documents.show', ['path' => $path]))->assertNotFound();
        Storage::disk('local')->put($path, 'Private retained evidence');
        $this->actingAs($student)->get(route('documents.show', ['path' => $path]))->assertOk();
    }

    public function test_shared_module_name_conflict_rejects_import_without_overwriting_catalogue(): void
    {
        $i = $this->draft();
        $payload = $this->confirmPayload($i);
        $module = Module::create(['module_code' => 'NEW101', 'module_name' => 'Unrelated existing subject', 'credit_hours' => 3, 'classification_id' => MqaClassification::first()->id]);
        $this->actingAs($this->dean())->post(route('curricula.confirm', $i), $payload)->assertSessionHasErrors('tracks');
        $this->assertSame('Unrelated existing subject', $module->fresh()->module_name);
        $this->assertSame('draft', $i->fresh()->status);
        $this->assertDatabaseMissing('programs', ['code' => 'NEWCOURSE']);
    }
    public function test_replacement_exemption_upload_accepts_xlsx_but_payment_does_not(): void
    {
        $a=$this->fixture();$officer=User::where('role_id',5)->first();
        $this->actingAs($officer)->post(route('applications.upload',$a),['kind'=>'credit_transfer','document'=>UploadedFile::fake()->create('exemption.xlsx',4,'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')])->assertRedirect()->assertSessionHasNoErrors();
        $doc=$a->documents()->where('kind','credit_transfer')->firstOrFail();
        $this->assertNull($doc->verified_at);$this->assertFalse((bool)$a->fresh()->handoffIsCurrent());
        $this->post(route('applications.upload',$a),['kind'=>'payment','document'=>UploadedFile::fake()->create('payment.xlsx',4,'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')])->assertSessionHasErrors('document');
    }
    public function test_imported_curriculum_progress_requires_the_personal_plan_even_with_a_published_legacy_revision(): void
    {
        $a=$this->fixture();$assessment=$a->reviewedAssessment();
        $revision=\App\Models\PlanRevision::create(['study_plan_id'=>$assessment->study_plan_id,'version'=>1,'status'=>'published','snapshot'=>[],'notes'=>'Synthetic published reference','created_by'=>$this->dean()->id]);
        $a->update(['plan_revision_id'=>$revision->id]);$progress=$a->fresh()->progress();
        $this->assertFalse($progress['stages'][5]['done']);
        $this->assertSame('Assigned PD / Dean',$progress['next']['actor']);
        $this->assertStringContainsString('personalised semester proposal',$progress['next']['action']);
    }

}
