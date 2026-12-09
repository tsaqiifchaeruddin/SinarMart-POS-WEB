<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Enums\StatusPenerimaan;
use App\Enums\StatusPesanan;
use App\Enums\StatusReturPemasok;
use App\Models\Barang;
use App\Models\Pemasok;
use App\Models\PenerimaanBarang;
use App\Models\PembayaranPemasok;
use App\Models\PesananPembelian;
use App\Models\DetailPesanan;
use App\Models\ReturPemasok;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class ProcurementWorkflowTest extends TestCase
{
    use CreatesDomainData;
    use RefreshDatabase;

    private function pesanan(Pemasok $pemasok, Barang $barang, int $qty = 10, int $harga = 6500): PesananPembelian
    {
        $pesanan = PesananPembelian::create([
            'nomor' => 'PO-TEST-' . uniqid(),
            'pemasok_id' => $pemasok->id,
            'tanggal' => now()->toDateString(),
            'status' => StatusPesanan::DRAFT,
            'total' => $qty * $harga,
        ]);

        DetailPesanan::create([
            'pesanan_id' => $pesanan->id,
            'barang_id' => $barang->id,
            'kode_barang' => $barang->kode,
            'nama_barang' => $barang->nama,
            'qty' => $qty,
            'harga_beli' => $harga,
            'subtotal' => $qty * $harga,
        ]);

        return $pesanan;
    }

    private function buatPenerimaan(
        Pemasok $pemasok,
        Barang $barang,
        ?PesananPembelian $pesanan = null,
        int $qtyFaktur = 10,
        int $qtyBaik = 8,
        int $qtyRusak = 2,
        int $harga = 6500,
        string $faktur = 'INV-001'
    ): PenerimaanBarang {
        $admin = $this->pengguna(Peran::ADMIN_GUDANG);

        $this->actingAs($admin)->post('/gudang/penerimaan', [
            'pesanan_id' => $pesanan?->id,
            'pemasok_id' => $pemasok->id,
            'faktur' => $faktur,
            'tanggal' => now()->toDateString(),
            'catatan' => 'Uji penerimaan',
            'items' => [[
                'barang_id' => $barang->id,
                'qty_faktur' => $qtyFaktur,
                'qty_baik' => $qtyBaik,
                'qty_rusak' => $qtyRusak,
                'harga_beli' => $harga,
            ]],
        ])->assertRedirect(route('gudang.penerimaan.index'));

        return PenerimaanBarang::where('faktur', $faktur)->firstOrFail();
    }

    public function test_warehouse_admin_can_create_and_send_purchase_order(): void
    {
        $admin = $this->pengguna(Peran::ADMIN_GUDANG);
        $pemasok = $this->pemasok(['kode' => 'SUP-PO']);
        $barang = $this->barang(['kode' => 'BRG-PO']);

        $this->actingAs($admin)->get('/gudang/pesanan/create')->assertOk();

        $this->actingAs($admin)->post('/gudang/pesanan', [
            'pemasok_id' => $pemasok->id,
            'tanggal' => now()->toDateString(),
            'items' => [[
                'barang_id' => $barang->id,
                'qty' => 4,
                'harga_beli' => 7000,
            ]],
        ])->assertRedirect(route('gudang.pesanan.index'));

        $pesanan = PesananPembelian::latest('id')->firstOrFail();
        $this->assertSame(StatusPesanan::DRAFT, $pesanan->status);
        $this->assertSame(28000, $pesanan->total);
        $this->assertCount(1, $pesanan->details);

        $this->actingAs($admin)->post('/gudang/pesanan/' . $pesanan->id . '/kirim')
            ->assertRedirect();

        $this->assertSame(StatusPesanan::DIKIRIM, $pesanan->fresh()->status);
    }

    public function test_duplicate_items_are_rejected_when_creating_purchase_order(): void
    {
        $admin = $this->pengguna(Peran::ADMIN_GUDANG);
        $pemasok = $this->pemasok(['kode' => 'SUP-DUP']);
        $barang = $this->barang(['kode' => 'BRG-PO-DUP']);

        $this->actingAs($admin)->post('/gudang/pesanan', [
            'pemasok_id' => $pemasok->id,
            'tanggal' => now()->toDateString(),
            'items' => [
                ['barang_id' => $barang->id, 'qty' => 1, 'harga_beli' => 7000],
                ['barang_id' => $barang->id, 'qty' => 2, 'harga_beli' => 7000],
            ],
        ])->assertSessionHasErrors('items.0.barang_id');

        $this->assertDatabaseCount('pesanan_pembelian', 0);
    }

    public function test_receiving_is_pending_until_owner_approves_and_then_stock_increases(): void
    {
        $admin = $this->pengguna(Peran::ADMIN_GUDANG);
        $owner = $this->pengguna(Peran::PEMILIK);
        $pemasok = $this->pemasok(['kode' => 'SUP-TERIMA']);
        $barang = $this->barang(['kode' => 'BRG-TERIMA', 'stok' => 0, 'harga_beli' => 6000]);
        $pesanan = $this->pesanan($pemasok, $barang);

        $penerimaan = $this->buatPenerimaan($pemasok, $barang, $pesanan, faktur: 'INV-TERIMA');

        $this->assertSame(StatusPenerimaan::MENUNGGU, $penerimaan->status);
        $this->assertSame(0, $barang->fresh()->stok);
        $this->assertSame(65000, $penerimaan->totalNilai());
        $this->assertSame(StatusPesanan::DIKIRIM, $pesanan->fresh()->status);

        $this->actingAs($owner)->get('/pemilik/penerimaan/' . $penerimaan->id)->assertOk();

        $this->actingAs($owner)->post('/pemilik/penerimaan/' . $penerimaan->id . '/verifikasi', [
            'action' => 'approve',
        ])->assertRedirect();

        $penerimaan->refresh();
        $barang->refresh();

        $this->assertSame(StatusPenerimaan::DISETUJUI, $penerimaan->status);
        $this->assertNotNull($penerimaan->waktu_approve);
        $this->assertSame($owner->nama, $penerimaan->disetujui_oleh);
        $this->assertSame(8, $barang->stok);
        $this->assertSame(6500, $barang->harga_beli);
        $this->assertSame(StatusPesanan::DITERIMA, $pesanan->fresh()->status);
        $this->assertDatabaseHas('penyesuaian_stok', ['barang_id' => $barang->id, 'stok_baru' => 8]);
        $this->assertDatabaseHas('harga_log', ['barang_id' => $barang->id, 'harga_beli_baru' => 6500]);
    }

    public function test_damaged_receipt_creates_supplier_return_and_stock_only_increases_after_replacement(): void
    {
        $admin = $this->pengguna(Peran::ADMIN_GUDANG);
        $owner = $this->pengguna(Peran::PEMILIK);
        $pemasok = $this->pemasok(['kode' => 'SUP-RETUR']);
        $barang = $this->barang(['kode' => 'BRG-RETUR', 'stok' => 0]);

        $penerimaan = $this->buatPenerimaan(
            $pemasok,
            $barang,
            qtyBaik: 8,
            qtyRusak: 2,
            faktur: 'INV-RETUR'
        );

        $this->actingAs($owner)->post('/pemilik/penerimaan/' . $penerimaan->id . '/verifikasi', [
            'action' => 'approve',
        ])->assertRedirect();

        $retur = ReturPemasok::firstOrFail();

        $this->assertSame(StatusPenerimaan::DISETUJUI, $penerimaan->fresh()->status);
        $this->assertSame(8, $barang->fresh()->stok);
        $this->assertSame($pemasok->id, $retur->pemasok_id);
        $this->assertSame($barang->id, $retur->barang_id);
        $this->assertSame(2, $retur->qty);
        $this->assertSame(0, $retur->qty_diterima);
        $this->assertSame(StatusReturPemasok::MENUNGGU, $retur->status);

        $this->actingAs($admin)->get('/gudang/retur-pemasok')
            ->assertOk()
            ->assertSee($retur->nomor)
            ->assertSee($barang->nama);

        $this->actingAs($owner)->get('/pemilik/penerimaan/' . $penerimaan->id)
            ->assertOk()
            ->assertSee('Retur ke pemasok')
            ->assertSee($retur->nomor);

        $this->actingAs($admin)->get('/gudang/penerimaan/' . $penerimaan->id)
            ->assertOk()
            ->assertSee('Buka Retur Pemasok');

        $this->actingAs($admin)->post(route('gudang.retur-pemasok.terima', $retur), [
            'qty_terima' => 2,
        ])->assertRedirect();

        $retur->refresh();
        $barang->refresh();

        $this->assertSame(10, $barang->stok);
        $this->assertSame(2, $retur->qty_diterima);
        $this->assertSame(StatusReturPemasok::DITERIMA, $retur->status);
        $this->assertSame($admin->nama, $retur->diterima_oleh);
        $this->assertNotNull($retur->waktu_terima);
        $this->assertDatabaseHas('penyesuaian_stok', [
            'barang_id' => $barang->id,
            'stok_lama' => 8,
            'stok_baru' => 10,
        ]);
    }

    public function test_replacement_can_be_received_in_parts_and_cannot_exceed_remaining_quantity(): void
    {
        $admin = $this->pengguna(Peran::ADMIN_GUDANG);
        $owner = $this->pengguna(Peran::PEMILIK);
        $pemasok = $this->pemasok(['kode' => 'SUP-RETUR-PARSIAL']);
        $barang = $this->barang(['kode' => 'BRG-RETUR-PARSIAL', 'stok' => 0]);

        $penerimaan = $this->buatPenerimaan(
            $pemasok,
            $barang,
            qtyBaik: 8,
            qtyRusak: 2,
            faktur: 'INV-RETUR-PARSIAL'
        );

        $this->actingAs($owner)->post('/pemilik/penerimaan/' . $penerimaan->id . '/verifikasi', [
            'action' => 'approve',
        ])->assertRedirect();

        $retur = ReturPemasok::firstOrFail();

        $this->actingAs($owner)->get('/gudang/retur-pemasok')
            ->assertOk()
            ->assertSee('Menunggu Admin Gudang');

        // Pemilik hanya dapat melihat, tidak boleh menerima penggantian.
        $this->actingAs($owner)->post(route('gudang.retur-pemasok.terima', $retur), [
            'qty_terima' => 1,
        ])->assertForbidden();

        $this->actingAs($admin)->post(route('gudang.retur-pemasok.terima', $retur), [
            'qty_terima' => 1,
        ])->assertRedirect();

        $retur->refresh();
        $this->assertSame(1, $retur->qty_diterima);
        $this->assertSame(StatusReturPemasok::MENUNGGU, $retur->status);
        $this->assertSame(9, $barang->fresh()->stok);

        $this->actingAs($admin)->post(route('gudang.retur-pemasok.terima', $retur), [
            'qty_terima' => 2,
        ])->assertSessionHasErrors('qty_terima');

        $this->assertSame(1, $retur->fresh()->qty_diterima);
        $this->assertSame(9, $barang->fresh()->stok);

        $this->actingAs($admin)->post(route('gudang.retur-pemasok.terima', $retur), [
            'qty_terima' => 1,
        ])->assertRedirect();

        $retur->refresh();
        $this->assertSame(2, $retur->qty_diterima);
        $this->assertSame(StatusReturPemasok::DITERIMA, $retur->status);
        $this->assertSame(10, $barang->fresh()->stok);
    }

    public function test_partial_receiving_keeps_purchase_order_open_until_all_quantity_arrives(): void
    {
        $admin = $this->pengguna(Peran::ADMIN_GUDANG);
        $owner = $this->pengguna(Peran::PEMILIK);
        $pemasok = $this->pemasok(['kode' => 'SUP-PARSIAL']);
        $barang = $this->barang(['kode' => 'BRG-PARSIAL', 'stok' => 0]);
        $pesanan = $this->pesanan($pemasok, $barang, qty: 10);

        $pertama = $this->buatPenerimaan(
            $pemasok,
            $barang,
            $pesanan,
            qtyFaktur: 4,
            qtyBaik: 4,
            qtyRusak: 0,
            faktur: 'INV-PARSIAL-1'
        );

        $this->actingAs($owner)->post('/pemilik/penerimaan/' . $pertama->id . '/verifikasi', [
            'action' => 'approve',
        ])->assertRedirect();

        $this->assertSame(StatusPesanan::DIKIRIM, $pesanan->fresh()->status);
        $this->assertSame(4, $barang->fresh()->stok);

        $this->actingAs($admin)->get('/gudang/penerimaan/create?pesanan_id=' . $pesanan->id)
            ->assertOk()
            ->assertViewHas('pesananData', function ($data) use ($pesanan) {
                return (int) $data[$pesanan->id]['items'][0]['qty_faktur'] === 6;
            });

        // Sisa qty tidak boleh diterima lebih dari yang masih terbuka.
        $this->actingAs($admin)->post('/gudang/penerimaan', [
            'pesanan_id' => $pesanan->id,
            'pemasok_id' => $pemasok->id,
            'faktur' => 'INV-PARSIAL-LEBIH',
            'tanggal' => now()->toDateString(),
            'items' => [[
                'barang_id' => $barang->id,
                'qty_faktur' => 7,
                'qty_baik' => 7,
                'qty_rusak' => 0,
                'harga_beli' => 6500,
            ]],
        ])->assertSessionHasErrors('error');

        $kedua = $this->buatPenerimaan(
            $pemasok,
            $barang,
            $pesanan,
            qtyFaktur: 6,
            qtyBaik: 6,
            qtyRusak: 0,
            faktur: 'INV-PARSIAL-2'
        );

        $this->actingAs($owner)->post('/pemilik/penerimaan/' . $kedua->id . '/verifikasi', [
            'action' => 'approve',
        ])->assertRedirect();

        $this->assertSame(StatusPesanan::DITERIMA, $pesanan->fresh()->status);
        $this->assertSame(10, $barang->fresh()->stok);
    }

    public function test_receiving_rejects_items_that_are_not_in_the_purchase_order(): void
    {
        $admin = $this->pengguna(Peran::ADMIN_GUDANG);
        $pemasok = $this->pemasok(['kode' => 'SUP-ITEM-PO']);
        $barangPesanan = $this->barang(['kode' => 'BRG-ITEM-PO']);
        $barangLain = $this->barang(['kode' => 'BRG-ITEM-LAIN']);
        $pesanan = $this->pesanan($pemasok, $barangPesanan);

        $this->actingAs($admin)->post('/gudang/penerimaan', [
            'pesanan_id' => $pesanan->id,
            'pemasok_id' => $pemasok->id,
            'faktur' => 'INV-ITEM-SALAH',
            'tanggal' => now()->toDateString(),
            'items' => [[
                'barang_id' => $barangLain->id,
                'qty_faktur' => 1,
                'qty_baik' => 1,
                'qty_rusak' => 0,
                'harga_beli' => 6000,
            ]],
        ])->assertSessionHasErrors('error');

        $this->assertDatabaseMissing('penerimaan_barang', ['faktur' => 'INV-ITEM-SALAH']);
    }

    public function test_owner_rejection_requires_reason_and_does_not_change_stock(): void
    {
        $owner = $this->pengguna(Peran::PEMILIK);
        $pemasok = $this->pemasok(['kode' => 'SUP-TOLAK']);
        $barang = $this->barang(['kode' => 'BRG-TOLAK', 'stok' => 0]);
        $penerimaan = $this->buatPenerimaan($pemasok, $barang, faktur: 'INV-TOLAK');

        $this->actingAs($owner)->post('/pemilik/penerimaan/' . $penerimaan->id . '/verifikasi', [
            'action' => 'reject',
        ])->assertSessionHasErrors('catatan');

        $this->assertSame(StatusPenerimaan::MENUNGGU, $penerimaan->fresh()->status);

        $this->actingAs($owner)->post('/pemilik/penerimaan/' . $penerimaan->id . '/verifikasi', [
            'action' => 'reject',
            'catatan' => 'Barang tidak sesuai pesanan.',
        ])->assertRedirect();

        $penerimaan->refresh();
        $this->assertSame(StatusPenerimaan::DITOLAK, $penerimaan->status);
        $this->assertSame('Barang tidak sesuai pesanan.', $penerimaan->catatan);
        $this->assertSame(0, $barang->fresh()->stok);
    }

    public function test_receiving_rejects_mismatched_supplier_and_invalid_po_status(): void
    {
        $admin = $this->pengguna(Peran::ADMIN_GUDANG);
        $pemasokA = $this->pemasok(['kode' => 'SUP-A']);
        $pemasokB = $this->pemasok(['kode' => 'SUP-B']);
        $barang = $this->barang(['kode' => 'BRG-MISMATCH']);
        $pesanan = $this->pesanan($pemasokA, $barang);
        $pesanan->update(['status' => StatusPesanan::BATAL]);

        $this->actingAs($admin)->post('/gudang/penerimaan', [
            'pesanan_id' => $pesanan->id,
            'pemasok_id' => $pemasokB->id,
            'faktur' => 'INV-GAGAL',
            'tanggal' => now()->toDateString(),
            'items' => [[
                'barang_id' => $barang->id,
                'qty_faktur' => 1,
                'qty_baik' => 1,
                'qty_rusak' => 0,
                'harga_beli' => 6000,
            ]],
        ])->assertSessionHasErrors('error');

        $this->assertDatabaseMissing('penerimaan_barang', ['faktur' => 'INV-GAGAL']);
    }

    public function test_supplier_payment_can_be_cash_or_debt_and_debt_can_be_settled(): void
    {
        $owner = $this->pengguna(Peran::PEMILIK);
        $pemasok = $this->pemasok(['kode' => 'SUP-BAYAR']);
        $barang = $this->barang(['kode' => 'BRG-BAYAR', 'stok' => 0]);
        $penerimaan = $this->buatPenerimaan($pemasok, $barang, faktur: 'INV-BAYAR');

        $this->actingAs($owner)->post('/pemilik/penerimaan/' . $penerimaan->id . '/verifikasi', [
            'action' => 'approve',
        ])->assertRedirect();

        $this->actingAs($owner)->post('/gudang/penerimaan/' . $penerimaan->id . '/pembayaran', [
            'tipe' => 'HUTANG',
            'jumlah' => 65000,
            'jatuh_tempo' => now()->addDays(7)->toDateString(),
        ])->assertRedirect();

        $penerimaan->refresh()->load('pembayaran');
        $this->assertSame(65000, $penerimaan->totalDibayar());
        $this->assertSame(0, $penerimaan->sisaPembayaran());
        $this->assertSame(65000, $penerimaan->sisaHutang());

        $hutang = PembayaranPemasok::where('penerimaan_id', $penerimaan->id)->firstOrFail();
        $this->assertSame('MENUNGGU', $hutang->status);

        $this->actingAs($owner)->post('/gudang/penerimaan/' . $penerimaan->id . '/pembayaran/' . $hutang->id . '/lunasi')
            ->assertRedirect();

        $this->assertSame('LUNAS', $hutang->fresh()->status);
        $this->assertSame(0, $penerimaan->fresh()->sisaHutang());
    }

    public function test_payment_cannot_exceed_remaining_or_be_made_before_approval(): void
    {
        $owner = $this->pengguna(Peran::PEMILIK);
        $pemasok = $this->pemasok(['kode' => 'SUP-LEBIH']);
        $barang = $this->barang(['kode' => 'BRG-LEBIH', 'stok' => 0]);
        $penerimaan = $this->buatPenerimaan($pemasok, $barang, faktur: 'INV-LEBIH');

        $this->actingAs($owner)->post('/gudang/penerimaan/' . $penerimaan->id . '/pembayaran', [
            'tipe' => 'TUNAI',
            'jumlah' => 1000,
        ])->assertSessionHasErrors('pembayaran');

        $this->actingAs($owner)->post('/pemilik/penerimaan/' . $penerimaan->id . '/verifikasi', [
            'action' => 'approve',
        ])->assertRedirect();

        $this->actingAs($owner)->post('/gudang/penerimaan/' . $penerimaan->id . '/pembayaran', [
            'tipe' => 'TUNAI',
            'jumlah' => 65001,
        ])->assertSessionHasErrors('pembayaran');

        $this->assertSame(0, $penerimaan->fresh()->pembayaran()->count());
    }
}
