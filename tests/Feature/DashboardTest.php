<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_login_page()
    {
        $this->get('/pos')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_users_can_visit_the_pos_page()
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get('/pos')->assertStatus(200);
        $this->get('/dashboard')->assertRedirect(route('pos'));
    }
}
