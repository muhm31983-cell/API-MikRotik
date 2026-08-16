<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NocDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_user_is_redirected_to_login()
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_can_access_noc_dashboard()
    {
        $this->seed();

        $user = User::where('email', 'admin@example.com')->first();

        $response = $this->actingAs($user)->get('/dashboard');
        $response->assertStatus(200);
        $response->assertSee('Network Operations Center');
    }

    public function test_devices_page_is_accessible()
    {
        $this->seed();

        $user = User::where('email', 'admin@example.com')->first();

        $response = $this->actingAs($user)->get('/devices');
        $response->assertStatus(200);
        $response->assertSee('Daftar Perangkat MikroTik');
    }

    public function test_ai_assistant_page_is_accessible()
    {
        $this->seed();

        $user = User::where('email', 'admin@example.com')->first();

        $response = $this->actingAs($user)->get('/ai-assistant');
        $response->assertStatus(200);
        $response->assertSee('AI Network Assistant');
    }
}
