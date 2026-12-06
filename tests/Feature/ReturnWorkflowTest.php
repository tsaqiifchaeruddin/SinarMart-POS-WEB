<?php

namespace Tests\Feature;

use App\Enums\MetodeBayar;
use App\Enums\Peran;
use App\Enums\StatusRetur;
use App\Enums\StatusShift;
use App\Models\MutasiKas;
use App\Models\Retur;
use App\Models\Shift;
use App\Services\ReturService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class ReturnWorkflowTest extends TestCase
{
    use CreatesDomainData;
    use RefreshDatabase;

    public function test_cashier_can_submit_return_and_owner_approval_restores_stock_and_refunds_cash(): void
    {
        $kasir = $this->pengguna(Peran::KASIR);
        $owner = $this->pengguna(Peran::PEMILIK);
        $barang = $this->barang(['kode' => 'BRG-RETUR', 'stok' => 20]);
        $transaksi = $this->transaksiLunas($kasir, $barang, 5, MetodeBayar::TUNAI);

        $this->assertSame(15, $barang->fresh()->stok);

        $this->actingAs($kasir)->get('/kasir/retur/create')->assertOk();

        $this->actingAs($kasir)->post('/kasir/retur', [
            'transaksi_id' => $transaksi->id,
            'alasan' => 'Pelanggan mengembalikan barang.',
            'items' => [[
                'barang_id' => $barang->id,
                'qty' => 2,
                'kondisi' => 'BAIK',
            ]],
        ])->assertRedirect(route('kasir.retur.create'));

        $retur = Retur::latest('id')->firstOrFail();
        $this->assertSame(StatusRetur::MENUNGGU, $retur->status);
        $this->assertSame(20000, $retur->total_refund);
        $this->assertSame(15, $barang->fresh()->stok);

        $this->actingAs($owner)->get('/pemilik/retur/' . $retur->id)->assertOk();

        $this->actingAs($owner)->post('/pemilik/retur/' . $retur->id . '/setujui')
            ->assertRedirect();

        $retur->refresh();
        $this->assertSame(StatusRetur::DISETUJUI, $retur->status);
        $this->assertSame($owner->nama, $retur->disetujui_oleh);
        $this->assertSame(17, $barang->fresh()->stok);

        $shift = Shift::where('kasir_id', $kasir->id)->firstOrFail();
        $this->assertSame(20000, $shift->total_refund_tunai);
        $this->assertSame(1, MutasiKas::where('shift_id', $shift->id)->where('tipe', 'REFUND')->count());
    }

    public function test_owner_can_approve_return_after_the_cashier_shift_is_closed(): void
    {
        $kasir = $this->pengguna(Peran::KASIR);
        $owner = $this->pengguna(Peran::PEMILIK);
        $barang = $this->barang(['kode' => 'BRG-RETUR-TUTUP', 'stok' => 10]);
        $transaksi = $this->transaksiLunas($kasir, $barang, 2, MetodeBayar::TUNAI);

        $retur = app(ReturService::class)->ajukan(
            $kasir,
            $transaksi->nomor,
            [['barang_id' => $barang->id, 'qty' => 1, 'kondisi' => 'BAIK']],
            'Retur setelah shift tutup.'
        );

        $this->actingAs($kasir)->post('/kasir/shift/tutup', [
            'uang_fisik' => 120000,
        ])->assertRedirect();

        $shift = Shift::where('kasir_id', $kasir->id)->firstOrFail();
        $this->assertSame(StatusShift::TERTUTUP, $shift->status);

        $this->actingAs($owner)->post('/pemilik/retur/' . $retur->id . '/setujui')
            ->assertRedirect();

        $retur->refresh();
        $this->assertSame(StatusRetur::DISETUJUI, $retur->status);
        $this->assertNull($retur->shift_id);
        $this->assertSame(9, $barang->fresh()->stok);
        $this->assertSame(0, $shift->fresh()->total_refund_tunai);
        $this->assertSame(0, MutasiKas::where('shift_id', $shift->id)->where('tipe', 'REFUND')->count());
        $this->assertDatabaseHas('audit_log', ['aksi' => 'REFUND_TANPA_SHIFT']);
    }

    public function test_owner_rejection_requires_reason_and_does_not_change_stock(): void
    {
        $kasir = $this->pengguna(Peran::KASIR);
        $owner = $this->pengguna(Peran::PEMILIK);
        $barang = $this->barang(['kode' => 'BRG-RETUR-TOLAK', 'stok' => 10]);
        $transaksi = $this->transaksiLunas($kasir, $barang, 2);
        $retur = app(ReturService::class)->ajukan(
            $kasir,
            $transaksi->nomor,
            [['barang_id' => $barang->id, 'qty' => 1, 'kondisi' => 'BAIK']],
            'Barang salah ukuran.'
        );

        $this->actingAs($owner)->post('/pemilik/retur/' . $retur->id . '/tolak', [
            'catatan' => '',
        ])->assertSessionHasErrors('catatan');

        $this->actingAs($owner)->post('/pemilik/retur/' . $retur->id . '/tolak', [
            'catatan' => 'Barang sudah dipakai.',
        ])->assertRedirect();

        $retur->refresh();
        $this->assertSame(StatusRetur::DITOLAK, $retur->status);
        $this->assertSame('Barang sudah dipakai.', $retur->catatan);
        $this->assertSame(8, $barang->fresh()->stok);
    }

    public function test_return_quantity_cannot_exceed_purchased_quantity(): void
    {
        $kasir = $this->pengguna(Peran::KASIR);
        $barang = $this->barang(['kode' => 'BRG-RETUR-QTY', 'stok' => 10]);
        $transaksi = $this->transaksiLunas($kasir, $barang, 2);

        $this->actingAs($kasir)->post('/kasir/retur', [
            'transaksi_id' => $transaksi->id,
            'alasan' => 'Terlalu banyak.',
            'items' => [[
                'barang_id' => $barang->id,
                'qty' => 3,
                'kondisi' => 'BAIK',
            ]],
        ])->assertSessionHasErrors('alasan');

        $this->assertDatabaseCount('retur', 0);
    }

    public function test_return_after_48_hours_is_rejected(): void
    {
        $kasir = $this->pengguna(Peran::KASIR);
        $barang = $this->barang(['kode' => 'BRG-RETUR-LAMA', 'stok' => 10]);
        $transaksi = $this->transaksiLunas($kasir, $barang, 2);

        $transaksi->update(['waktu' => now()->subHours(49)]);

        $this->actingAs($kasir)->post('/kasir/retur', [
            'transaksi_id' => $transaksi->id,
            'alasan' => 'Telat retur.',
            'items' => [[
                'barang_id' => $barang->id,
                'qty' => 1,
                'kondisi' => 'BAIK',
            ]],
        ])->assertSessionHasErrors('alasan');

        $this->assertDatabaseCount('retur', 0);
    }

    public function test_damaged_return_does_not_restore_stock(): void
    {
        $kasir = $this->pengguna(Peran::KASIR);
        $owner = $this->pengguna(Peran::PEMILIK);
        $barang = $this->barang(['kode' => 'BRG-RETUR-RUSAK', 'stok' => 10]);
        $transaksi = $this->transaksiLunas($kasir, $barang, 2);
        $retur = app(ReturService::class)->ajukan(
            $kasir,
            $transaksi->nomor,
            [['barang_id' => $barang->id, 'qty' => 1, 'kondisi' => 'RUSAK']],
            'Barang rusak.'
        );

        $this->actingAs($owner)->post('/pemilik/retur/' . $retur->id . '/setujui')->assertRedirect();

        $this->assertSame(StatusRetur::DISETUJUI, $retur->fresh()->status);
        $this->assertSame(8, $barang->fresh()->stok);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'RETUR_BARANG_RUSAK']);
    }
}
