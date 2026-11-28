<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Test the master ecosystem landing page.
     */
    public function test_the_master_lobby_landing_page_renders_successfully(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('Credit Transfer Management', false);
        $response->assertSee('PLO Assessment System', false);
        $response->assertDontSee('Open advising');

        $lobbyResponse = $this->get('/lobby');
        $lobbyResponse->assertStatus(200);
    }

    /**
     * Test the ALO portal route.
     */
    public function test_alo_portal_route_is_accessible(): void
    {
        $response = $this->get('/alo');
        $response->assertStatus(200);
    }

    /**
     * Test the PLO system route redirects to the PLO server.
     */
    public function test_plo_system_route_redirects_to_plo_server(): void
    {
        $response = $this->get('/plo');
        $response->assertStatus(302);
        $response->assertRedirect('http://127.0.0.1:8001');
    }

    /**
     * Test login route is accessible.
     */
    public function test_login_page_is_accessible(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
    }
}
