<?php

namespace Tests\Feature;

use App\Models\CurriculumImport;
use App\Models\StudyPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Fixtures\PortalFixtures;
use Tests\TestCase;

class StudyPlanMatrixIngestionTest extends TestCase
{
    use RefreshDatabase;

    protected $deanPdUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PortalFixtures::class);

        $this->deanPdUser = User::where('email', 'dean@gmail.com')->first();
    }

    public function test_dean_can_create_study_plan_manually()
    {
        $response = $this->actingAs($this->deanPdUser)->post('/pd/study-plan', [
            'program_code' => 'DIT',
            'track' => 'Intake A',
            'year' => 2026,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('study_plans', [
            'program_code' => 'DIT',
            'track' => 'Intake A',
            'year' => 2026,
        ]);
    }

    public function test_dean_can_update_study_plan()
    {
        $plan = StudyPlan::create([
            'program_code' => 'DIT',
            'track' => 'Old Track',
            'year' => 2025,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->deanPdUser)->put("/pd/study-plan/{$plan->id}", [
            'program_code' => 'DIT',
            'track' => 'Intake B Updated',
            'year' => 2026,
            'is_active' => 1,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('study_plans', [
            'id' => $plan->id,
            'track' => 'Intake B Updated',
            'year' => 2026,
        ]);
    }

    public function test_dean_can_delete_study_plan()
    {
        $plan = StudyPlan::create([
            'program_code' => 'DIT',
            'track' => 'Temporary Track',
            'year' => 2026,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->deanPdUser)->delete("/pd/study-plan/{$plan->id}");

        $response->assertRedirect();
        $this->assertSoftDeleted('study_plans', [
            'id' => $plan->id,
        ]);
    }

    public function test_legacy_matrix_upload_opens_a_review_draft_without_creating_catalogue_records()
    {
        Storage::fake('local');
        $csvContent = 'DIT,INTAKE A,,,,,,,,,
Year/Sem,Module Code,Module Name,Credit Value,Sep-24,Jan-25,May-25,Sep-25,Jan-26,May-26
Year 1 Sem 1,DIT11113,Principles of Computer Programming,3,S24,,M25,,J26,
Year 1 Sem 1,DBS12044,Statistics,4,S24,,M25,,J26,
Year 1 Sem 1,DIT11124,Computer Organisation and Architecture,4,S24,,M25,,J26,
Year 1 Sem 2,DIT12113,Discrete Mathematics,3,,S24,,M25,,J26
TOTAL,,Total Credit Hours,14,,,,,,';

        $file = UploadedFile::fake()->createWithContent('dit_intake_a_matrix.csv', $csvContent);

        $response = $this->actingAs($this->deanPdUser)->post('/pd/import-study-plan-matrix', [
            'matrix_file' => $file,
        ]);

        $response->assertRedirect();

        $draft = CurriculumImport::firstOrFail();
        $response->assertRedirect(route('curricula.show', $draft));
        $this->assertSame('draft', $draft->status);
        $this->assertSame('DIT', $draft->extracted['tracks'][0]['program_code']);
        $this->assertDatabaseMissing('modules', ['module_code' => 'DIT11113']);
    }
}
