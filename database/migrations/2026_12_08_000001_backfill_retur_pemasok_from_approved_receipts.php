<?php

use App\Models\ReturPemasok;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Penerimaan yang sudah disetujui sebelum fitur retur pemasok ada
     * tetap harus memiliki klaim untuk qty rusaknya.
     */
    public function up(): void
    {
        $details = DB::table('detail_penerimaan')
            ->join('penerimaan_barang', 'penerimaan_barang.id', '=', 'detail_penerimaan.penerimaan_id')
            ->where('penerimaan_barang.status', 'DISETUJUI')
            ->where('detail_penerimaan.qty_rusak', '>', 0)
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('retur_pemasok')
                    ->whereColumn('retur_pemasok.detail_penerimaan_id', 'detail_penerimaan.id');
            })
            ->select([
                'detail_penerimaan.id as detail_penerimaan_id',
                'detail_penerimaan.penerimaan_id',
                'detail_penerimaan.barang_id',
                'detail_penerimaan.kode_barang',
                'detail_penerimaan.nama_barang',
                'detail_penerimaan.qty_rusak',
                'detail_penerimaan.harga_beli',
                'penerimaan_barang.pemasok_id',
                'penerimaan_barang.waktu_approve',
            ])
            ->orderBy('detail_penerimaan.id')
            ->get();

        foreach ($details as $detail) {
            $waktu = $detail->waktu_approve ?: now();

            DB::table('retur_pemasok')->insert([
                'nomor' => ReturPemasok::generateNomor(),
                'penerimaan_id' => $detail->penerimaan_id,
                'detail_penerimaan_id' => $detail->detail_penerimaan_id,
                'pemasok_id' => $detail->pemasok_id,
                'barang_id' => $detail->barang_id,
                'kode_barang' => $detail->kode_barang,
                'nama_barang' => $detail->nama_barang,
                'qty' => $detail->qty_rusak,
                'qty_diterima' => 0,
                'harga_beli' => $detail->harga_beli,
                'status' => 'MENUNGGU',
                'catatan' => null,
                'diterima_oleh' => null,
                'waktu_terima' => null,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
        }
    }

    public function down(): void
    {
        // Data backfill tidak dihapus agar tidak menghapus retur yang sudah diproses.
    }
};
