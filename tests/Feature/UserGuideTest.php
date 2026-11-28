<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\UserGuide;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class UserGuideTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_must_sign_in(): void
    {
        $this->get('/help')->assertRedirect('/login');
    }

    public function test_all_roles_receive_their_own_complete_guide_and_valid_page_links(): void
    {
        $this->artisan('portal:demo-accounts')->assertSuccessful();
        $expected = ['admin'=>'System Administrator', 'dean'=>'Dean', 'pd'=>'Program Director', 'lecturer'=>'Lecturer', 'student'=>'Student', 'officer'=>'Administration Officer', 'admissions'=>'Credit Transfer & Admissions Administrator'];
        $countsBefore = [DB::table('academic_records')->count(), DB::table('users')->count(), DB::table('study_plans')->count(), DB::table('audit_logs')->count()];
        foreach ($expected as $key=>$label) {
            $user = User::where('email', "demo.{$key}@example.test")->firstOrFail();
            $guide = UserGuide::forUser($user);
            $this->assertSame($key, $guide['key']);
            // A query string cannot request another role's guide.
            $response = $this->actingAs($user)->get('/help?role=admin');
            $response->assertOk()->assertViewHas('guide', fn ($actual) => $actual['key'] === $key);
            $response->assertSee('Help &amp; User Guide', false)->assertSee($label);
            $response->assertSee('guide-search', false)->assertSee('What happens next');
            foreach ($guide['sections'] as $section) {
                if ($section['route']) {
                    $this->assertTrue(Route::has($section['route']));
                    $this->get(route($section['route'], $section['query']))->assertSuccessful();
                }
                foreach ($section['articles'] as $article) {
                    $this->assertNotEmpty($article['steps']);
                    $this->assertNotEmpty($article['result']);
                }
            }
            if (in_array($key, ['student','lecturer'])) {
                $response->assertDontSee('Save Credit Regulations')->assertDontSee('Approve Selected');
            }
        }
        $this->assertSame($countsBefore, [DB::table('academic_records')->count(), DB::table('users')->count(), DB::table('study_plans')->count(), DB::table('audit_logs')->count()]);
    }
}
