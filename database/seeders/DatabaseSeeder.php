<?php

namespace Database\Seeders;

use App\Models\Pengguna;
use App\Models\Kategori;
use App\Models\Pemasok;
use App\Models\Barang;
use App\Models\Pengaturan;
use App\Enums\Peran;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedPengguna();
        $this->seedKategori();
        $this->seedPemasok();
        $this->seedBarang();
        $this->seedPengaturan();
    }

    private function seedPengguna(): void
    {
        Pengguna::firstOrCreate(
            ['username' => 'pemilik'],
            [
                'password' => bcrypt('owner123'),
                'nama' => 'H. Ahmad Suryana',
                'peran' => Peran::PEMILIK,
                'aktif' => true,
            ]
        );

        Pengguna::firstOrCreate(
            ['username' => 'kasir1'],
            [
                'password' => bcrypt('kasir123'),
                'nama' => 'Siti Rahmawati',
                'peran' => Peran::KASIR,
                'aktif' => true,
            ]
        );

        Pengguna::firstOrCreate(
            ['username' => 'gudang1'],
            [
                'password' => bcrypt('gudang123'),
                'nama' => 'Budi Santoso',
                'peran' => Peran::ADMIN_GUDANG,
                'aktif' => true,
            ]
        );
    }

    private function seedKategori(): void
    {
        foreach (['Sembako', 'Minuman', 'Makanan Ringan', 'Perawatan Diri', 'Rumah Tangga'] as $nama) {
            Kategori::firstOrCreate(['nama' => $nama]);
        }
    }

    private function seedPemasok(): void
    {
        Pemasok::firstOrCreate(
            ['kode' => 'SUP-01'],
            [
                'nama' => 'CV Sumber Berkah',
                'kontak' => '021-5550101',
                'alamat' => 'Jl. Raya Pondok Aren No. 12, Tangerang Selatan',
                'aktif' => true,
            ]
        );

        Pemasok::firstOrCreate(
            ['kode' => 'SUP-02'],
            [
                'nama' => 'PT Minuman Segar Nusantara',
                'kontak' => '021-5550202',
                'alamat' => 'Jl. Industri Raya No. 8, Tangerang',
                'aktif' => true,
            ]
        );

        Pemasok::firstOrCreate(
            ['kode' => 'SUP-03'],
            [
                'nama' => 'UD Aneka Kebutuhan Rumah',
                'kontak' => '021-5550303',
                'alamat' => 'Jl. Melati Raya No. 90, Tangerang Selatan',
                'aktif' => true,
            ]
        );
    }

    private function seedBarang(): void
    {
        $sembako = Kategori::where('nama', 'Sembako')->first()->id;
        $minuman = Kategori::where('nama', 'Minuman')->first()->id;
        $makanan = Kategori::where('nama', 'Makanan Ringan')->first()->id;
        $perawatan = Kategori::where('nama', 'Perawatan Diri')->first()->id;
        $rumah = Kategori::where('nama', 'Rumah Tangga')->first()->id;

        $items = [
            ['BRG-001', 'Beras Premium 5 kg', $sembako, 'karung', 60_000, 68_000, 40, 10, true],
            ['BRG-002', 'Minyak Goreng 2 L', $sembako, 'botol', 15_500, 18_000, 10, 12, true],
            ['BRG-003', 'Teh Celup isi 3', $minuman, 'pak', 3_500, 5_000, 35, 10, true],
            ['BRG-004', 'Gula Pasir 1 kg', $sembako, 'kg', 12_500, 15_000, 30, 8, true],
            ['BRG-005', 'Telur Ayam 1 kg', $sembako, 'kg', 25_000, 28_000, 22, 6, true],
            ['BRG-006', 'Mie Instan Goreng', $makanan, 'bungkus', 2_800, 3_500, 80, 20, true],
            ['BRG-007', 'Air Mineral 600 ml', $minuman, 'botol', 2_500, 4_000, 60, 15, true],
            ['BRG-008', 'Kopi Sachet', $minuman, 'sachet', 1_300, 2_000, 100, 25, true],
            ['BRG-009', 'Sabun Mandi Batang', $perawatan, 'buah', 4_500, 6_500, 28, 10, true],
            ['BRG-010', 'Detergen Bubuk 1 kg', $rumah, 'kg', 18_000, 22_000, 18, 6, true],
            ['BRG-011', 'Sampo Sachet', $perawatan, 'sachet', 900, 1_500, 8, 20, true],
            ['BRG-012', 'Biskuit Kaleng', $makanan, 'kaleng', 6_500, 9_000, 35, 10, true],
            ['BRG-013', 'Susu UHT 1 L', $minuman, 'kotak', 17_000, 20_000, 16, 6, true],
            ['BRG-014', 'Tepung Terigu 1 kg', $sembako, 'kg', 10_000, 12_000, 24, 8, true],
            ['BRG-015', 'Kecap Manis Lama', $sembako, 'botol', 6_000, 8_000, 0, 5, false],
        ];

        foreach ($items as $item) {
            Barang::firstOrCreate(
                ['kode' => $item[0]],
                [
                    'nama' => $item[1],
                    'kategori_id' => $item[2],
                    'satuan' => $item[3],
                    'harga_beli' => $item[4],
                    'harga_jual' => $item[5],
                    'stok' => $item[6],
                    'stok_minimum' => $item[7],
                    'aktif' => $item[8],
                ]
            );
        }
    }

    private function seedPengaturan(): void
    {
        $settings = [
            'toko.nama' => 'TOKO SINAR MART',
            'toko.alamat1' => 'Jl. Melati Raya No. 45, RT 004/RW 006',
            'toko.alamat2' => 'Jurangmangu Timur, Pondok Aren',
            'toko.alamat3' => 'Kota Tangerang Selatan, Banten 15222',
            'struk.footer' => 'Terima kasih, selamat belanja',
            'pajak.persen' => '0',
        ];

        foreach ($settings as $kunci => $nilai) {
            Pengaturan::firstOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
        }
    }
}