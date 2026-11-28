<?php

namespace Tests\Feature;

use App\Models\AcademicRecord;
use App\Models\Application;
use App\Models\FollowUpTask;
use App\Models\SystemNotification;
use App\Models\User;
use App\Services\AcademicSourceStatus;
use App\Services\HubServiceStatus;
use App\Services\WorkspaceOverview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\Fixtures\PortalFixtures;
use Tests\TestCase;

class HubWorkspaceUsabilityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PortalFixtures::class);
        Mail::fake();
    }

    private function role(int $id): User
    {
        return User::where('role_id', $id)->firstOrFail();
    }

    public function test_hub_uses_service_names_and_omits_unconfigured_advising(): void
    {
        config(['services.alo.app_url' => null]);
        $this->get('/lobby')->assertOk()->assertSee('Raffles Academic Hub')->assertSee('Credit Transfer Management', false)->assertSee('PLO Assessment System', false)->assertSee('Service currently unavailable')->assertDontSee('Open advising')->assertDontSee('127.0.0.1:8001')->assertDontSee('Continue to my workspace');
    }

    public function test_configured_reachable_advising_has_a_distinct_service_card(): void
    {
        config(['services.alo.app_url' => 'https://advising.university.test']);
        $this->mock(HubServiceStatus::class, fn ($m) => $m->shouldReceive('check')->andReturn('reachable'));
        $this->get('/lobby')->assertOk()->assertSee('Academic Advising')->assertSee('Open advising')->assertSee('Open PLO system');
    }

    public function test_study_plan_has_a_separate_entry_and_never_falls_back_to_credit_transfer(): void
    {
        config(['services.study_plan.app_url' => null]);
        $this->get('/lobby')->assertOk()->assertSee('Study Plan Management')->assertSee('Connection setup pending')->assertSee(route('study-plan'), false);
        $this->get('/study-plan')->assertOk()->assertSee('Separate study planning service')->assertDontSee('login?system=lobby');
        config(['services.study_plan.app_url' => 'https://plans.university.test']);
        $this->mock(HubServiceStatus::class, fn ($m) => $m->shouldReceive('check')->andReturn('reachable'));
        $this->get('/study-plan')->assertRedirect('https://plans.university.test');
    }

    public function test_signed_in_hub_shows_only_the_current_person_and_workspace_link(): void
    {
        $this->actingAs($this->role(4))->get('/lobby')->assertSee('Continue to my workspace')->assertSee($this->role(4)->name)->assertDontSee($this->role(5)->email);
    }

    public function test_every_role_gets_a_task_focused_home_and_the_reports_are_collapsed(): void
    {
        foreach ([2 => 'pd', 3 => 'lecturer', 4 => 'student', 5 => 'officer', 6 => 'admissions'] as $role => $prefix) {
            $r = $this->actingAs($this->role($role))->get('/'.$prefix.'/dashboard')->assertOk()->assertSee('Needs your attention')->assertSee('Your workspace shortcuts')->assertSee('data-workspace-reports', false);
            $this->assertMatchesRegularExpression('/<details class="workspace-more" data-workspace-reports>/', $r->getContent());
        }
        $dean = $this->role(2);
        $dean->forceFill(['staff_position' => 'dean'])->save();
        $this->actingAs($dean)->get('/dean/dashboard')->assertOk()->assertSee('Needs your attention')->assertSee('/dean/dashboard?view=overview', false);
    }

    public function test_admin_has_one_home_with_casework_and_grouped_tools(): void
    {
        $r = $this->actingAs($this->role(1))->get('/admin/dashboard')->assertOk()
            ->assertSee('Credit transfer overview')->assertSee('Current applications')
            ->assertSee('Academic setup')->assertSee('System tools')
            ->assertDontSee('Administration Console')->assertDontSee('My workspace')
            ->assertDontSee('Quick summary')->assertDontSee('Your workspace shortcuts')
            ->assertDontSee('data-workspace-reports', false);
        $this->assertSame(1, substr_count($r->getContent(), 'id="admin-home-title"'));
        $this->get('/summary')->assertRedirect(route('admin.dashboard', ['view' => 'overview']));
        foreach (['staff', 'curriculum', 'students'] as $view) {
            $this->get('/admin/dashboard?view='.$view)->assertOk();
        }
        foreach (['audit', 'db', 'regs'] as $tab) {
            $this->get('/admin/dashboard?view=compliance&tab='.$tab)->assertOk();
        }
    }

    public function test_admin_overview_uses_case_counts_and_does_not_assign_student_plans(): void
    {
        $student = $this->role(4);
        $student->update(['study_plan_id' => null]);
        Application::create(['reference' => 'QUEUE-001', 'name' => 'Queue Applicant', 'email' => 'queue@example.test', 'program_code' => 'BAI', 'intake' => 'Jan-27', 'intake_type' => 'pending', 'student_type' => 'Credit Transfer', 'created_by' => $this->role(1)->id]);
        $this->actingAs($this->role(1))->get('/admin/dashboard')->assertOk()->assertSee('Queue Applicant')->assertViewHas('adminOverview', fn ($data) => $data['open'] === 1 && $data['unassigned'] === 1 && $data['completed'] === 0);
        $this->assertNull($student->fresh()->study_plan_id);
    }

    public function test_workspace_counts_and_due_tasks_do_not_leak_between_students(): void
    {
        $u = $this->role(4);
        $other = User::create(['name' => 'Other private student', 'email' => 'private-student@test.test', 'password' => bcrypt('Private-Test-2026'), 'role_id' => 4]);
        FollowUpTask::create(['student_id' => $u->id, 'lecturer_id' => $this->role(3)->id, 'title' => 'Own shared task', 'due_date' => today(), 'student_visible' => true]);
        FollowUpTask::create(['student_id' => $u->id, 'lecturer_id' => $this->role(3)->id, 'title' => 'Hidden lecturer note', 'due_date' => today(), 'student_visible' => false]);
        FollowUpTask::create(['student_id' => $other->id, 'lecturer_id' => $this->role(3)->id, 'title' => 'Other private task', 'due_date' => today(), 'student_visible' => true]);
        SystemNotification::create(['user_id' => $other->id, 'title' => 'Other urgent alert', 'message' => 'Private', 'priority' => 'urgent']);
        $data = app(WorkspaceOverview::class)->forUser($u);
        $this->assertCount(1, $data['due']);
        $this->assertEquals('Own shared task', $data['due']->first()->title);
        $this->assertFalse(collect($data['attention'])->contains('title', 'Priority alerts'));
        $this->actingAs($u)->get('/student/dashboard')->assertSee('Own shared task')->assertDontSee('Hidden lecturer note')->assertDontSee('Other private task')->assertDontSee('Other urgent alert');
    }

    public function test_lecturer_advisee_count_and_tasks_are_assigned_to_that_lecturer(): void
    {
        $lecturer = $this->role(3);
        $student = $this->role(4);
        User::where('role_id', 4)->update(['assigned_pic_id' => null]);
        $student->update(['assigned_pic_id' => $lecturer->id]);
        $data = app(WorkspaceOverview::class)->forUser($lecturer);
        $metric = collect($data['metrics'])->firstWhere('label', 'Assigned advisees');
        $this->assertEquals(1, $metric['value']);
    }

    public function test_uploaded_documents_do_not_count_as_verified_and_next_actor_changes(): void
    {
        $a = Application::create(['reference' => (string) Str::uuid(), 'name' => 'Applicant', 'email' => 'application@test.test', 'student_id' => 'APP-1', 'program_code' => 'BAI', 'intake' => 'Sep-26', 'intake_type' => 'A', 'student_type' => 'Credit Transfer', 'created_by' => $this->role(5)->id]);
        $this->assertFalse($a->progress()['stages'][1]['done']);
        foreach (['application_checklist', 'registration', 'payment', 'transcript'] as $kind) {
            $a->documents()->create(['kind' => $kind, 'path' => 'fixture/'.$kind.'.pdf', 'original_name' => 'evidence.pdf', 'uploaded_by' => $this->role(5)->id]);
        }
        $a->load('documents');
        $this->assertFalse($a->progress()['stages'][1]['done']);
        $this->assertEquals('Administration Officer', $a->progress()['next']['actor']);
        $a->documents()->update(['verified_at' => now(), 'verified_by' => $this->role(5)->id]);
        $a->load('documents');
        $this->assertTrue($a->progress()['stages'][1]['done']);
        $this->assertStringContainsString('payment reference', $a->progress()['next']['action']);
        $this->actingAs($this->role(5))->get('/applications')->assertSee('Next action')->assertSee('Documents verified')->assertSee('aria-current="step"', false);
    }

    public function test_source_freshness_requires_a_recent_success_and_no_later_failure(): void
    {
        $this->assertFalse(app(AcademicSourceStatus::class)->get()['fresh']);
        DB::table('plo_sync_runs')->insert(['status' => 'success', 'created_at' => now()->subHours(3)]);
        $this->assertFalse(app(AcademicSourceStatus::class)->get()['fresh']);
        DB::table('plo_sync_runs')->insert(['status' => 'success', 'created_at' => now()]);
        $this->assertTrue(app(AcademicSourceStatus::class)->get()['fresh']);
        DB::table('plo_sync_runs')->insert(['status' => 'failed', 'created_at' => now()]);
        $this->assertFalse(app(AcademicSourceStatus::class)->get()['fresh']);
    }

    public function test_missing_results_are_explicit_and_chart_has_optional_3d_view(): void
    {
        $u = $this->role(4);
        AcademicRecord::where('student_id', $u->id)->delete();
        $this->actingAs($u)->get('/student/dashboard?view=performance')->assertOk()->assertSee('Not available yet')->assertSee('Simple view')->assertSee('3D view')->assertSee('No source-verified graded results are available yet');
        $this->get('/summary')->assertSee('Not available yet');
    }

    public function test_validation_retains_safe_values_and_never_embeds_authentication_secrets(): void
    {
        $this->actingAs($this->role(5))->from('/applications')->post('/applications', ['name' => 'Retained Applicant', 'email' => 'valid@test.test', 'intake_type' => 'B', 'student_type' => 'Normal', '_ui_form_action' => '/applications', '_ui_form_index' => '0'])->assertSessionHasErrors('program_code');
        $this->get('/applications')->assertOk()->assertSee('Retained Applicant')->assertSee('portal-form-feedback')->assertSee('program_code');
        $this->withSession(['_old_input' => ['password' => 'must-never-render', 'mfa_secret' => 'private-secret', 'module_code' => 'REAL101']])->get('/applications')->assertDontSee('must-never-render')->assertDontSee('private-secret')->assertSee('REAL101');
    }

    public function test_dedicated_officer_tabs_are_directly_available_without_collapsed_reports(): void
    {
        $this->actingAs($this->role(5))->get('/officer/dashboard?tab=students')->assertOk()->assertDontSee('data-workspace-reports', false);
        $data = app(WorkspaceOverview::class)->forUser($this->role(5));
        $link = collect($data['links'])->firstWhere('title', 'Student records');
        $this->assertStringContainsString('tab=students', $link['url']);
    }
}
