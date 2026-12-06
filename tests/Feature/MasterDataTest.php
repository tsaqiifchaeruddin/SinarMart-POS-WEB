<?php

namespace Tests\Feature;

use App\Enums\Peran;
use App\Models\Barang;
use App\Models\HargaLog;
use App\Models\Kategori;
use App\Models\Pemasok;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesDomainData;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use CreatesDomainData;
    use RefreshDatabase;

    public function test_category_and_supplier_can_be_created_and_updated(): void
    {
        $admin = $this->pengguna(Peran::ADMIN_GUDANG);

        $this->actingAs($admin)->post('/gudang/kategori', ['nama' => 'Minuman'])
            ->assertRedirect(route('gudang.kategori.index'));

        $kategori = Kategori::where('nama', 'Minuman')->firstOrFail();

        $this->actingAs($admin)->put('/gudang/kategori/' . $kategori->id, ['nama' => 'Minuman Kemasan'])
            ->assertRedirect(route('gudang.kategori.index'));

        $this->assertSame('Minuman Kemasan', $kategori->fresh()->nama);

        $this->actingAs($admin)->post('/gudang/pemasok', [
            'kode' => 'SUP-01',
            'nama' => 'PT Sumber Rejeki',
            'kontak' => '0811111111',
            'alamat' => 'Jl. Pemasok',
            'aktif' => '1',
        ])->assertRedirect(route('gudang.pemasok.index'));

        $pemasok = Pemasok::where('kode', 'SUP-01')->firstOrFail();

        $this->actingAs($admin)->put('/gudang/pemasok/' . $pemasok->id, [
            'kode' => 'SUP-01',
            'nama' => 'PT Sumber Rejeki Baru',
            'kontak' => '0822222222',
            'alamat' => 'Jl. Baru',
        ])->assertRedirect(route('gudang.pemasok.index'));

        $pemasok->refresh();
        $this->assertSame('PT Sumber Rejeki Baru', $pemasok->nama);
        $this->assertFalse($pemasok->aktif, 'Checkbox aktif yang tidak dikirim harus menjadi nonaktif.');
    }

    public function test_warehouse_admin_can_create_item_without_selling_price(): void
    {
        $admin = $this->pengguna(Peran::ADMIN_GUDANG);
        $kategori = $this->kategori();

        $this->actingAs($admin)->post('/gudang/barang', [
            'kode' => 'BRG-ADM',
            'barcode' => '899000000001',
            'nama' => 'Produk Baru',
            'kategori_id' => $kategori->id,
            'satuan' => 'pcs',
            'harga_beli' => 5000,
            'stok' => 10,
            'aktif' => '1',
            'harga_jual' => 999999,
            'stok_minimum' => 99,
        ])->assertRedirect(route('gudang.barang.index'));

        $barang = Barang::where('kode', 'BRG-ADM')->firstOrFail();

        $this->assertSame(0, $barang->harga_jual);
        $this->assertSame(0, $barang->stok_minimum);
    }

    public function test_warehouse_admin_cannot_change_selling_price_or_minimum_stock(): void
    {
        $admin = $this->pengguna(Peran::ADMIN_GUDANG);
        $barang = $this->barang(['kode' => 'BRG-TETAP']);

        $this->actingAs($admin)->put('/gudang/barang/' . $barang->id, [
            'kode' => $barang->kode,
            'nama' => $barang->nama,
            'kategori_id' => $barang->kategori_id,
            'satuan' => $barang->satuan,
            'harga_beli' => $barang->harga_beli,
            'stok' => $barang->stok,
            'aktif' => '1',
            'harga_jual' => 123,
            'stok_minimum' => 123,
        ])->assertRedirect(route('gudang.barang.index'));

        $barang->refresh();
        $this->assertSame(10000, $barang->harga_jual);
        $this->assertSame(5, $barang->stok_minimum);
    }

    public function test_owner_can_change_prices_and_price_history_is_recorded(): void
    {
        $owner = $this->pengguna(Peran::PEMILIK);
        $barang = $this->barang(['kode' => 'BRG-HARGA']);

        $this->actingAs($owner)->put('/gudang/barang/' . $barang->id, [
            'kode' => $barang->kode,
            'nama' => $barang->nama,
            'kategori_id' => $barang->kategori_id,
            'satuan' => $barang->satuan,
            'harga_beli' => 7000,
            'harga_jual' => 12000,
            'stok' => $barang->stok,
            'stok_minimum' => 8,
            'aktif' => '1',
        ])->assertRedirect(route('gudang.barang.index'));

        $barang->refresh();
        $this->assertSame(7000, $barang->harga_beli);
        $this->assertSame(12000, $barang->harga_jual);
        $this->assertSame(8, $barang->stok_minimum);

        $log = HargaLog::where('barang_id', $barang->id)->latest('id')->firstOrFail();
        $this->assertSame(6000, $log->harga_beli_lama);
        $this->assertSame(7000, $log->harga_beli_baru);
        $this->assertSame(10000, $log->harga_jual_lama);
        $this->assertSame(12000, $log->harga_jual_baru);
    }

    public function test_unpriced_item_is_not_returned_by_pos_search(): void
    {
        $kasir = $this->pengguna(Peran::KASIR);
        $this->barang(['kode' => 'BRG-NOPRICE', 'nama' => 'Tanpa Harga', 'harga_jual' => 0]);
        $this->barang(['kode' => 'BRG-SIAP', 'nama' => 'Siap Jual', 'harga_jual' => 15000]);

        $response = $this->actingAs($kasir)->getJson('/kasir/barang/search?q=BRG');

        $response->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.kode', 'BRG-SIAP');
    }
}
