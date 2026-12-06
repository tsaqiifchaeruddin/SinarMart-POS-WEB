<?php

namespace Tests\Feature\Auth;

use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_owner_is_redirected_to_owner_dashboard(): void
    {
        $user = Pengguna::factory()->pemilik()->create(['username' => 'pemilik-test']);

        $this->post('/login', [
            'username' => $user->username,
            'password' => 'password',
        ])->assertRedirect(route('pemilik.dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_cashier_is_redirected_to_cashier_dashboard(): void
    {
        $user = Pengguna::factory()->kasir()->create(['username' => 'kasir-test']);

        $this->post('/login', [
            'username' => $user->username,
            'password' => 'password',
        ])->assertRedirect(route('kasir.dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
    }

    public function test_warehouse_admin_is_redirected_to_warehouse_dashboard(): void
    {
        $user = Pengguna::factory()->adminGudang()->create(['username' => 'gudang-test']);

        $this->post('/login', [
            'username' => $user->username,
            'password' => 'password',
        ])->assertRedirect(route('gudang.dashboard', absolute: false));

        $this->assertAuthenticatedAs($user);
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = Pengguna::factory()->create(['username' => 'salah-password']);

        $this->post('/login', [
            'username' => $user->username,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_inactive_users_can_not_authenticate(): void
    {
        $user = Pengguna::factory()->nonaktif()->create(['username' => 'nonaktif']);

        $this->post('/login', [
            'username' => $user->username,
            'password' => 'password',
        ])->assertSessionHasErrors('username');

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = Pengguna::factory()->create();

        $this->actingAs($user)
            ->post('/logout')
            ->assertRedirect('/');

        $this->assertGuest();
    }

    public function test_guest_is_redirected_to_login_from_root(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_authenticated_user_is_redirected_from_root_by_role(): void
    {
        $owner = Pengguna::factory()->pemilik()->create();

        $this->actingAs($owner)
            ->get('/')
            ->assertRedirect(route('pemilik.dashboard'));
    }
}
