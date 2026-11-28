<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\Application;
use App\Models\Program;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LocalTestingDatasetTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_seed_is_labelled_repeatable_and_has_valid_handoffs(): void
    {
        Storage::fake('local');
        $this->artisan('portal:demo-accounts')->assertSuccessful();
        $this->artisan('portal:seed-testing')->assertSuccessful();
        $this->assertEquals(3, Application::where('reference', 'like', 'DEMO-CT-%')->count());
        $this->assertEquals(3, AcademicRecord::where('source_system', 'local_test')->count());
        $this->assertEquals(0, AcademicRecord::whereIn('source_system', ['plo_api', 'plo_database'])->count());
        foreach (Application::whereNotNull('assigned_at')->get() as $a) {
            $this->assertTrue($a->handoffIsCurrent());
            $this->assertFalse($a->assessmentIsReviewed());
        }
        $this->artisan('portal:seed-testing')->assertSuccessful();
        $this->assertEquals(3, Application::count());
        $this->assertEquals(1, Program::where('code', 'DEMO-CT')->count());
        $pd = User::where('email', 'demo.pd@example.test')->firstOrFail();
        $this->actingAs($pd)->get('/exemptions')->assertOk()->assertSee('DEMO - Test Applicant 1')->assertDontSee('DEMO - Test Applicant 2')->assertSee('Local demo');
    }

    public function test_production_cannot_seed_or_treat_local_results_as_verified_sources(): void
    {
        Storage::fake('local');
        $this->artisan('portal:demo-accounts')->assertSuccessful();
        $this->artisan('portal:seed-testing')->assertSuccessful();
        $this->app['env'] = 'production';
        $this->artisan('portal:seed-testing')->assertFailed();
        $this->assertEquals(0, AcademicRecord::where('source_system', 'local_test')->count());
        $this->assertEquals(3, AcademicRecord::withoutGlobalScopes()->where('source_system', 'local_test')->count());
    }

    public function test_testing_results_for_a_non_demo_person_are_excluded(): void
    {
        Storage::fake('local');
        $this->artisan('portal:demo-accounts')->assertSuccessful();
        $this->artisan('portal:seed-testing')->assertSuccessful();
        User::where('email', 'demo.student@example.test')->update(['data_origin' => 'operational']);
        $this->assertEquals(0, AcademicRecord::where('source_system','local_test')->count());
    }
}
