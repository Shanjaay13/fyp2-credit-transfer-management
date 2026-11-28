<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\SpecialStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;

class StudentDirectoryGroupingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Tests\Fixtures\PortalFixtures::class);
    }

    public function test_pd_student_directory_displays_grouped_status_sections(): void
    {
        $pd = User::where('role_id', 2)->first();

        $response = $this->actingAs($pd)->get('/pd/dashboard?view=students');
        $response->assertStatus(200);
        $response->assertSee('status-group-card');
        $response->assertSee('status-overview-pills');
    }

    public function test_admin_student_directory_displays_grouped_status_sections(): void
    {
        $admin = User::where('role_id', 1)->first();

        $response = $this->actingAs($admin)->get('/admin/dashboard?view=students');
        $response->assertStatus(200);
        $response->assertSee('status-group-card');
        $response->assertSee('admin-directory-toolbar');
    }

    public function test_lecturer_student_directory_displays_grouped_status_sections(): void
    {
        $lecturer = User::where('role_id', 3)->first();

        $response = $this->actingAs($lecturer)->get('/lecturer/dashboard?view=students');
        $response->assertStatus(200);
        $response->assertSee('status-group-card');
        $response->assertSee('status-overview-pills');
    }

    public function test_dean_student_roster_displays_grouped_status_sections(): void
    {
        $dean = User::where('role_id', 2)->first();

        $response = $this->actingAs($dean)->get('/dean/dashboard?view=students');
        $response->assertStatus(200);
        $response->assertSee('status-group-card');
        $response->assertSee('status-overview-pills');
    }
}
