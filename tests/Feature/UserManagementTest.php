<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Pengguna;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use CreatesDomainData;
    use RefreshDatabase;

    public function test_owner_can_create_and_deactivate_user(): void
    {
        $owner = $this->pengguna(Peran::PEMILIK);

        $this->actingAs($owner)->get('/pemilik/pengguna/create')->assertOk();

        $this->actingAs($owner)->post('/pemilik/pengguna', [
            'username' => 'kasir-baru',
            'nama' => 'Kasir Baru',
            'peran' => 'kasir',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
            'aktif' => '1',
        ])->assertRedirect(route('pemilik.pengguna.index'));

        $kasir = Pengguna::where('username', 'kasir-baru')->firstOrFail();
        $this->assertTrue($kasir->aktif);
        $this->assertSame(Peran::KASIR, $kasir->peran);

        $this->actingAs($owner)->delete('/pemilik/pengguna/' . $kasir->id)
            ->assertRedirect(route('pemilik.pengguna.index'));

        $this->assertFalse($kasir->fresh()->aktif);
    }

    public function test_last_active_owner_cannot_demote_or_deactivate_themselves(): void
    {
        $owner = $this->pengguna(Peran::PEMILIK);

        $this->actingAs($owner)->put('/pemilik/pengguna/' . $owner->id, [
            'username' => $owner->username,
            'nama' => $owner->nama,
            'peran' => 'kasir',
            'aktif' => '1',
        ])->assertSessionHasErrors('peran');

        $this->assertSame(Peran::PEMILIK, $owner->fresh()->peran);

        $this->actingAs($owner)->put('/pemilik/pengguna/' . $owner->id, [
            'username' => $owner->username,
            'nama' => $owner->nama,
            'peran' => 'pemilik',
            'aktif' => '0',
        ])->assertSessionHasErrors('aktif');

        $this->assertTrue($owner->fresh()->aktif);
    }

    public function test_active_owner_can_be_demoted_when_another_active_owner_exists(): void
    {
        $owner = $this->pengguna(Peran::PEMILIK);
        $kedua = $this->pengguna(Peran::PEMILIK, ['username' => 'pemilik-kedua']);

        $this->actingAs($owner)->put('/pemilik/pengguna/' . $kedua->id, [
            'username' => $kedua->username,
            'nama' => $kedua->nama,
            'peran' => 'kasir',
            'aktif' => '1',
        ])->assertRedirect(route('pemilik.pengguna.index'));

        $this->assertSame(Peran::KASIR, $kedua->fresh()->peran);
    }

    public function test_owner_cannot_deactivate_own_account(): void
    {
        $owner = $this->pengguna(Peran::PEMILIK);

        $this->actingAs($owner)->delete('/pemilik/pengguna/' . $owner->id)
            ->assertSessionHasErrors('error');

        $this->assertTrue($owner->fresh()->aktif);
    }
}
