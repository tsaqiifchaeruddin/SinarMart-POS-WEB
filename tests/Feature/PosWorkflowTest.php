<?php

namespace Tests\Feature;

use App\Enums\MetodeBayar;
use App\Enums\Peran;
use App\Enums\StatusBayar;
use App\Enums\StatusShift;
use App\Models\Pembayaran;
use App\Models\Shift;
use App\Models\Transaksi;
use App\Services\TransaksiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class PosWorkflowTest extends TestCase
{
    use CreatesDomainData;
    use RefreshDatabase;

    public function test_cashier_can_open_shift_and_see_pos_page(): void
    {
        $kasir = $this->pengguna(Peran::KASIR);

        $this->actingAs($kasir)->post('/kasir/shift/buka', ['modal_awal' => 150000])
            ->assertRedirect(route('kasir.dashboard'));

        $shift = Shift::where('kasir_id', $kasir->id)->firstOrFail();
        $this->assertSame(150000, $shift->modal_awal);
        $this->assertSame(StatusShift::BUKA, $shift->status);

        $this->actingAs($kasir)->get('/kasir/transaksi/create')->assertOk();
    }

    public function test_full_cash_sale_flow_updates_stock_and_payment(): void
    {
        $kasir = $this->pengguna(Peran::KASIR);
        $owner = $this->pengguna(Peran::PEMILIK);
        $barang = $this->barang(['kode' => 'BRG-JUAL', 'stok' => 10]);
        $this->bukaShift($kasir, 100000);

        $this->actingAs($kasir)->get('/kasir/transaksi/create')->assertOk();
        $transaksi = Transaksi::where('kasir_id', $kasir->id)->latest('id')->firstOrFail();

        $this->actingAs($kasir)->postJson(
            route('kasir.transaksi.add-item', $transaksi),
            ['barang_id' => $barang->id, 'qty' => 2]
        )->assertOk()->assertJsonPath('total', 20000);

        $this->actingAs($kasir)->postJson(route('kasir.transaksi.discount', $transaksi), [
            'diskon_manual' => 2000,
            'owner_username' => $owner->username,
            'owner_password' => 'password',
            'alasan' => 'Promo uji',
        ])->assertOk()->assertJsonPath('total', 18000);

        $transaksi->refresh();
        $this->assertSame(18000, $transaksi->total);
        $this->assertSame($owner->username, $transaksi->diskon_manual_oleh);

        $this->actingAs($kasir)->get(route('kasir.transaksi.bayar.form', $transaksi))
            ->assertOk()
            ->assertSee('Simpan sebagai transaksi offline')
            ->assertSee('offline-sale-data', false);

        $this->actingAs($kasir)->post(route('kasir.transaksi.bayar', $transaksi), [
            'metode' => MetodeBayar::TUNAI->value,
            'uang_diterima' => 50000,
        ])->assertRedirect(route('kasir.transaksi.struk', $transaksi->id));

        $transaksi->refresh();
        $this->assertSame(StatusBayar::LUNAS, $transaksi->status_bayar);
        $this->assertSame(8, $barang->fresh()->stok);

        $pembayaran = Pembayaran::where('transaksi_id', $transaksi->id)->firstOrFail();
        $this->assertSame(18000, $pembayaran->total);
        $this->assertSame(50000, $pembayaran->uang_diterima);
        $this->assertSame(32000, $pembayaran->kembalian);

        $this->actingAs($kasir)->get(route('kasir.transaksi.struk', $transaksi))
            ->assertOk()
            ->assertSee('TOKO SINAR MART', false)
            ->assertSee('18.000', false);
    }

    public function test_cash_sale_cannot_exceed_available_stock(): void
    {
        $kasir = $this->pengguna(Peran::KASIR);
        $barang = $this->barang(['kode' => 'BRG-SEDIKIT', 'stok' => 2]);
        $this->bukaShift($kasir);
        $transaksi = app(TransaksiService::class)->keranjangAktif($kasir);

        $this->actingAs($kasir)->postJson(
            route('kasir.transaksi.add-item', $transaksi),
            ['barang_id' => $barang->id, 'qty' => 3]
        )->assertStatus(400)->assertJsonPath('error', fn ($message) => str_contains($message, 'tidak mencukupi'));

        $this->assertSame(0, $transaksi->details()->count());
        $this->assertSame(2, $barang->fresh()->stok);
    }

    public function test_cash_sale_closes_shift_with_zero_difference(): void
    {
        $kasir = $this->pengguna(Peran::KASIR);
        $barang = $this->barang(['kode' => 'BRG-TUTUP']);
        $this->bukaShift($kasir, 100000);

        $transaksi = $this->transaksiLunas($kasir, $barang, 2, MetodeBayar::TUNAI);
        $this->assertSame(20000, $transaksi->total);

        $this->actingAs($kasir)->get('/kasir/shift/tutup')->assertOk();

        $this->actingAs($kasir)->post('/kasir/shift/tutup', [
            'uang_fisik' => 120000,
            'catatan' => 'Tutup uji',
        ])->assertRedirect(route('kasir.dashboard'));

        $shift = Shift::where('kasir_id', $kasir->id)->firstOrFail();
        $this->assertSame(StatusShift::TERTUTUP, $shift->status);
        $this->assertSame(0, $shift->selisih);
        $this->assertSame(20000, $shift->total_tunai);
        $this->assertSame(1, $shift->jumlah_transaksi);
    }

    public function test_cash_mutation_requires_owner_approval_for_withdrawal(): void
    {
        $kasir = $this->pengguna(Peran::KASIR);
        $owner = $this->pengguna(Peran::PEMILIK);
        $this->bukaShift($kasir, 100000);

        $this->actingAs($kasir)->post('/kasir/shift/mutasi', [
            'tipe' => 'AMBIL',
            'jumlah' => 10000,
            'alasan' => 'Setor ke pemilik',
            'owner_username' => $owner->username,
            'owner_password' => 'password',
        ])->assertRedirect();

        $shift = Shift::where('kasir_id', $kasir->id)->firstOrFail();
        $this->assertSame(10000, $shift->total_ambil_kas);
        $this->assertSame(90000, $shift->uangSeharusnya());

        $this->actingAs($kasir)->post('/kasir/shift/mutasi', [
            'tipe' => 'SETOR',
            'jumlah' => 5000,
            'alasan' => 'Tambahan modal',
        ])->assertRedirect();

        $this->assertSame(95000, $shift->fresh()->uangSeharusnya());
    }

    public function test_duplicate_sales_with_identical_details_are_detected(): void
    {
        $kasir = $this->pengguna(Peran::KASIR);
        $barang = $this->barang(['kode' => 'BRG-DUP', 'stok' => 20]);

        $pertama = $this->transaksiLunas($kasir, $barang, 2);
        $kedua = $this->transaksiLunas($kasir, $barang, 2);

        $duplikat = app(TransaksiService::class)->checkDuplicate($kedua);

        $this->assertNotNull($duplikat);
        $this->assertSame($pertama->id, $duplikat->id);
    }

    public function test_offline_sync_finalizes_a_pending_sale_only_once(): void
    {
        $kasir = $this->pengguna(Peran::KASIR);
        $barang = $this->barang(['kode' => 'BRG-OFFLINE', 'stok' => 10]);
        $this->bukaShift($kasir);

        $transaksi = app(TransaksiService::class)->keranjangAktif($kasir);
        app(TransaksiService::class)->tambahBarang($transaksi, $barang, 2);
        $transaksi->refresh();

        $payload = [
            'metode' => MetodeBayar::TUNAI->value,
            'uang_diterima' => 50000,
        ];

        $this->actingAs($kasir)
            ->postJson(route('kasir.transaksi.sync-offline', $transaksi), $payload)
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['transaksi_id', 'struk_url']);

        $this->assertSame(StatusBayar::LUNAS, $transaksi->fresh()->status_bayar);
        $this->assertSame(8, $barang->fresh()->stok);
        $this->assertSame(1, Pembayaran::where('transaksi_id', $transaksi->id)->count());

        // Retry karena respons pertama dianggap hilang tidak boleh mengurangi stok dua kali.
        $this->actingAs($kasir)
            ->postJson(route('kasir.transaksi.sync-offline', $transaksi), $payload)
            ->assertOk()
            ->assertJsonPath('already_synced', true);

        $this->assertSame(8, $barang->fresh()->stok);
        $this->assertSame(1, Pembayaran::where('transaksi_id', $transaksi->id)->count());
    }

    public function test_offline_sync_rejects_void_transactions_and_other_cashiers(): void
    {
        $pemilikTransaksi = $this->pengguna(Peran::KASIR, ['username' => 'kasir-offline-a']);
        $kasirLain = $this->pengguna(Peran::KASIR, ['username' => 'kasir-offline-b']);
        $barang = $this->barang(['kode' => 'BRG-OFFLINE-2', 'stok' => 10]);
        $this->bukaShift($pemilikTransaksi);

        $transaksi = app(TransaksiService::class)->keranjangAktif($pemilikTransaksi);
        app(TransaksiService::class)->tambahBarang($transaksi, $barang, 1);

        $this->actingAs($kasirLain)
            ->postJson(route('kasir.transaksi.sync-offline', $transaksi), [
                'metode' => MetodeBayar::TUNAI->value,
                'uang_diterima' => 10000,
            ])
            ->assertForbidden();

        $transaksi->update(['status_bayar' => StatusBayar::VOID]);

        $this->actingAs($pemilikTransaksi)
            ->postJson(route('kasir.transaksi.sync-offline', $transaksi), [
                'metode' => MetodeBayar::TUNAI->value,
                'uang_diterima' => 10000,
            ])
            ->assertStatus(409);

        $this->assertSame(10, $barang->fresh()->stok);
    }
}
