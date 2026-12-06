<?php

namespace Tests\Feature;

use App\Enums\MetodeBayar;
use App\Enums\Peran;
use App\Services\LaporanService;
use App\Services\ReturService;
use App\Models\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class ReportingSettingsTest extends TestCase
{
    use CreatesDomainData;
    use RefreshDatabase;

    public function test_owner_can_view_reports_and_shift_pages(): void
    {
        $kasir = $this->pengguna(Peran::KASIR);
        $owner = $this->pengguna(Peran::PEMILIK);
        $barang = $this->barang(['kode' => 'BRG-LAPORAN', 'nama' => 'Produk Laporan', 'stok' => 20]);
        $this->transaksiLunas($kasir, $barang, 2, MetodeBayar::TUNAI);

        $this->actingAs($owner)->get('/pemilik/dashboard')->assertOk();
        $this->actingAs($owner)->get('/pemilik/transaksi')->assertOk()->assertSee('Rp20.000', false);
        $this->actingAs($owner)->get('/pemilik/laporan')->assertOk()
            ->assertSee('20.000', false)
            ->assertSee('Laba Bersih');
        $this->actingAs($owner)->get('/pemilik/laporan/produk-terlaris')->assertOk()->assertSee('Produk Laporan', false);

        $shift = \App\Models\Shift::where('kasir_id', $kasir->id)->firstOrFail();
        $this->actingAs($owner)->get('/pemilik/shift')->assertOk();
        $this->actingAs($owner)->get('/pemilik/shift/' . $shift->id)->assertOk();
    }

    public function test_report_totals_include_sales_and_approved_return_refunds(): void
    {
        $kasir = $this->pengguna(Peran::KASIR);
        $owner = $this->pengguna(Peran::PEMILIK);
        $barang = $this->barang(['kode' => 'BRG-TOTAL', 'stok' => 20]);
        $transaksi = $this->transaksiLunas($kasir, $barang, 5);

        $retur = app(ReturService::class)->ajukan(
            $kasir,
            $transaksi->nomor,
            [['barang_id' => $barang->id, 'qty' => 2, 'kondisi' => 'BAIK']],
            'Uji laporan retur.'
        );
        app(ReturService::class)->setujui($owner, $retur->id);

        $laporan = app(LaporanService::class)->laporan(now()->startOfDay(), now()->endOfDay());

        $this->assertSame(50000, $laporan['penjualan']['total']);
        $this->assertSame(20000, $laporan['refund']);
        $this->assertSame(30000, $laporan['penjualan_bersih']);

        // Produk terlaris dan laba harus memperhitungkan barang yang diretur.
        $this->assertSame(3, (int) $laporan['produk_terlaris']->first()->qty);
        $this->assertSame(30000, (int) $laporan['produk_terlaris']->first()->total);
        $this->assertSame(12000, $laporan['laba_bersih']);
        $this->assertSame(12000, $laporan['refund_summary']['cogs_baik']);
    }

    public function test_owner_can_update_settings_and_tax_is_used_for_new_sales(): void
    {
        $owner = $this->pengguna(Peran::PEMILIK);
        $kasir = $this->pengguna(Peran::KASIR);
        $barang = $this->barang(['kode' => 'BRG-PAJAK', 'stok' => 10]);

        $this->actingAs($owner)->get('/pemilik/pengaturan')->assertOk();

        $this->actingAs($owner)->put('/pemilik/pengaturan', [
            'toko_nama' => 'Sinar Mart Baru',
            'toko_alamat1' => 'Jl. Baru No. 1',
            'toko_alamat2' => '',
            'toko_alamat3' => '',
            'struk_footer' => 'Terima kasih baru',
            'pajak_persen' => 10,
        ])->assertRedirect();

        $this->assertSame('Sinar Mart Baru', Pengaturan::getNamaToko());
        $this->assertSame('10', Pengaturan::getValue('pajak.persen'));

        $transaksi = $this->transaksiLunas($kasir, $barang, 1);
        $this->assertSame(1000, $transaksi->pajak_nominal);
        $this->assertSame(11000, $transaksi->total);
    }

    public function test_profile_can_be_updated_only_with_valid_current_password_for_password_change(): void
    {
        $pengguna = $this->pengguna(Peran::KASIR);

        $this->actingAs($pengguna)->get('/profile')->assertOk();

        $this->actingAs($pengguna)->patch('/profile', [
            'nama' => 'Nama Baru',
            'username' => 'username-baru',
        ])->assertRedirect('/profile');

        $pengguna->refresh();
        $this->assertSame('Nama Baru', $pengguna->nama);
        $this->assertSame('username-baru', $pengguna->username);

        $this->actingAs($pengguna)->put('/profile/password', [
            'current_password' => 'salah',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($pengguna)->put('/profile/password', [
            'current_password' => 'password',
            'password' => 'password-baru',
            'password_confirmation' => 'password-baru',
        ])->assertRedirect('/profile');

        $this->assertTrue(\Hash::check('password-baru', $pengguna->fresh()->password));
    }
}
