<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_user_can_login_with_username_email_and_password(): void
    {
        $user = User::factory()->create([
            'username' => 'anggota',
            'email' => 'anggota@example.test',
            'password' => 'Rahasia#123',
        ]);

        $response = $this->post(route('login.store'), [
            'username' => 'anggota',
            'email' => 'anggota@example.test',
            'password' => 'Rahasia#123',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_login_fails_with_wrong_credentials(): void
    {
        User::factory()->create([
            'username' => 'anggota',
            'email' => 'anggota@example.test',
            'password' => 'Rahasia#123',
        ]);

        $this->post(route('login.store'), [
            'username' => 'anggota',
            'email' => 'anggota@example.test',
            'password' => 'salah-password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_login_requires_username_email_and_password(): void
    {
        $this->post(route('login.store'), [])
            ->assertSessionHasErrors(['username', 'email', 'password']);

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->inactive()->create([
            'username' => 'nonaktif',
            'email' => 'nonaktif@example.test',
            'password' => 'Rahasia#123',
        ]);

        $this->post(route('login.store'), [
            'username' => 'nonaktif',
            'email' => 'nonaktif@example.test',
            'password' => 'Rahasia#123',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_repeated_failures(): void
    {
        User::factory()->create([
            'username' => 'target',
            'email' => 'target@example.test',
            'password' => 'Rahasia#123',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.store'), [
                'username' => 'target',
                'email' => 'target@example.test',
                'password' => 'salah',
            ]);
        }

        $this->post(route('login.store'), [
            'username' => 'target',
            'email' => 'target@example.test',
            'password' => 'salah',
        ])->assertSessionHasErrors('username');

        $this->assertStringContainsString(
            'Terlalu banyak',
            session('errors')->first('username'),
        );
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_password_is_hashed(): void
    {
        $user = User::factory()->create(['password' => 'Rahasia#123']);

        $this->assertNotSame('Rahasia#123', $user->password);
        $this->assertTrue(Hash::check('Rahasia#123', $user->password));
    }
}
