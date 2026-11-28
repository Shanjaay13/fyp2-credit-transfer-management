<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_accounts_are_repeatable_and_can_sign_in_without_academic_data(): void
    {
        $this->artisan('portal:demo-accounts')->assertSuccessful();
        $this->artisan('portal:demo-accounts')->assertSuccessful();
        $this->assertSame(7, User::count());
        $this->assertSame(0, DB::table('academic_records')->count());
        $this->assertSame(0, DB::table('study_plans')->count());
        $this->assertSame(0, DB::table('modules')->count());
        foreach (User::all() as $user) {
            $this->assertSame('demo_account', $user->data_origin);
            $this->assertTrue(Hash::check('DemoPortal!2026', $user->password));
            $this->post('/login', ['email' => $user->email, 'password' => 'DemoPortal!2026', 'system' => 'lobby'])->assertRedirect();
            $this->assertAuthenticatedAs($user);
            $this->followingRedirects()->get('/dashboard')->assertOk();
            $this->post('/logout');
        }
        $this->assertTrue(User::where('email', 'demo.dean@example.test')->first()->isDean());
        $this->assertTrue(User::where('email', 'demo.pd@example.test')->first()->isPD());
    }

    public function test_demo_cleanup_preserves_other_accounts(): void
    {
        $this->artisan('portal:demo-accounts')->assertSuccessful();
        $real = User::factory()->create(['role_id' => 4]);
        $this->artisan('portal:demo-accounts', ['--remove' => true])->assertSuccessful();
        $this->assertSame(1, User::count());
        $this->assertNotNull(User::find($real->id));
        $this->assertSame(7, User::onlyTrashed()->where('data_origin', 'demo_account')->count());
    }

    public function test_production_cannot_create_demo_accounts(): void
    {
        $this->app->instance('env', 'production');
        $this->artisan('portal:demo-accounts')->assertFailed();
        $this->assertSame(0, User::count());
    }
}
