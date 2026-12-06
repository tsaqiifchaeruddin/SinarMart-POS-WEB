<?php

namespace Tests\Concerns;

use App\Enums\MetodeBayar;
use App\Enums\Peran;
use App\Models\Barang;
use App\Models\Kategori;
use App\Models\Pemasok;
use App\Models\Pengguna;
use App\Models\Shift;
use App\Models\Transaksi;
use App\Services\ShiftService;
use App\Services\TransaksiService;

trait CreatesDomainData
{
    protected function pengguna(Peran $peran = Peran::KASIR, array $attributes = []): Pengguna
    {
        return Pengguna::factory()->create(array_merge(['peran' => $peran], $attributes));
    }

    protected function kategori(string $nama = 'Umum'): Kategori
    {
        return Kategori::firstOrCreate(['nama' => $nama]);
    }

    protected function pemasok(array $attributes = []): Pemasok
    {
        return Pemasok::create(array_merge([
            'kode' => 'SUP-TEST',
            'nama' => 'Pemasok Uji',
            'kontak' => '08123456789',
            'alamat' => 'Jl. Uji',
            'aktif' => true,
        ], $attributes));
    }

    protected function barang(array $attributes = []): Barang
    {
        return Barang::create(array_merge([
            'kode' => 'BRG-TEST',
            'barcode' => null,
            'nama' => 'Barang Uji',
            'kategori_id' => $this->kategori()->id,
            'satuan' => 'pcs',
            'harga_beli' => 6000,
            'harga_jual' => 10000,
            'stok' => 50,
            'stok_minimum' => 5,
            'aktif' => true,
        ], $attributes));
    }

    protected function bukaShift(Pengguna $kasir, int $modalAwal = 100000): Shift
    {
        $service = app(ShiftService::class);

        return $service->getShiftTerbuka($kasir) ?? $service->bukaShift($kasir, $modalAwal);
    }

    protected function transaksiLunas(
        Pengguna $kasir,
        Barang $barang,
        int $qty = 2,
        MetodeBayar $metode = MetodeBayar::TUNAI
    ): Transaksi {
        $this->bukaShift($kasir);
        $service = app(TransaksiService::class);
        $transaksi = $service->keranjangAktif($kasir);

        $service->tambahBarang($transaksi, $barang, $qty);
        $transaksi = $transaksi->fresh();

        $service->bayar($transaksi, $kasir, [
            'metode' => $metode->value,
            'uang_diterima' => $metode === MetodeBayar::TUNAI ? $transaksi->total + 50000 : 0,
            'nominal' => $metode === MetodeBayar::TUNAI ? 0 : $transaksi->total,
            'referensi' => $metode === MetodeBayar::TUNAI ? null : 'REF-TEST',
        ]);

        return $transaksi->fresh(['details', 'pembayaran']);
    }
}
