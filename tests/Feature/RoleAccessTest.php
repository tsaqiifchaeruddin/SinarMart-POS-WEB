<?php

namespace Tests\Feature;

use App\Enums\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use CreatesDomainData;
    use RefreshDatabase;

    public function test_guest_is_redirected_from_protected_pages(): void
    {
        $this->get('/kasir/dashboard')->assertRedirect('/login');
        $this->get('/gudang/dashboard')->assertRedirect('/login');
        $this->get('/pemilik/dashboard')->assertRedirect('/login');
    }

    public function test_cashier_cannot_access_owner_or_warehouse_pages(): void
    {
        $kasir = $this->pengguna(Peran::KASIR);

        $this->actingAs($kasir)->get('/pemilik/dashboard')->assertForbidden();
        $this->actingAs($kasir)->get('/gudang/dashboard')->assertForbidden();
        $this->actingAs($kasir)->get('/kasir/dashboard')->assertOk();
    }

    public function test_warehouse_admin_cannot_access_owner_or_cashier_pages(): void
    {
        $gudang = $this->pengguna(Peran::ADMIN_GUDANG);

        $this->actingAs($gudang)->get('/pemilik/dashboard')->assertForbidden();
        $this->actingAs($gudang)->get('/kasir/dashboard')->assertForbidden();
        $this->actingAs($gudang)->get('/gudang/dashboard')->assertOk();
    }

    public function test_owner_can_access_all_role_dashboards(): void
    {
        $pemilik = $this->pengguna(Peran::PEMILIK);

        $this->actingAs($pemilik)->get('/pemilik/dashboard')->assertOk();
        $this->actingAs($pemilik)->get('/gudang/dashboard')->assertOk();
        $this->actingAs($pemilik)->get('/kasir/dashboard')->assertOk();
    }

    public function test_inactive_user_is_logged_out_when_accessing_app(): void
    {
        $pengguna = $this->pengguna(Peran::KASIR, ['aktif' => false]);

        $this->actingAs($pengguna)
            ->get('/kasir/dashboard')
            ->assertRedirect('/login');

        $this->assertGuest();
    }
}
