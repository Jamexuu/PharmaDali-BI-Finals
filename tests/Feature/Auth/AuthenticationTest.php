<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered()
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_can_authenticate_using_admin_id_format()
    {
        $user = User::factory()->create([
            'admin_id' => 'ADM-0001-A',
        ]);

        $response = $this->post('/login', [
            'admin_id' => 'adm-0001-a',
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('pos', absolute: false));
    }

    public function test_users_can_not_authenticate_with_invalid_admin_id_format()
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'admin_id' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('admin_id');
    }

    public function test_users_can_not_authenticate_with_invalid_password()
    {
        $user = User::factory()->create([
            'admin_id' => 'ADM-0001-A',
        ]);

        $this->post('/login', [
            'admin_id' => $user->admin_id,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }

    public function test_registration_routes_are_disabled(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Unauthorized User',
            'email' => 'unauthorized@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertNotFound();
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        $user = User::factory()->create([
            'admin_id' => 'ADM-0009-Z',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', [
                'admin_id' => $user->admin_id,
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('admin_id');
        }

        $response = $this->post('/login', [
            'admin_id' => $user->admin_id,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('admin_id');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('admin_id'));
    }
}
