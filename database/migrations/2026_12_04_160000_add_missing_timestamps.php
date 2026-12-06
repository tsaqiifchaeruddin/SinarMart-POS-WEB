<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tabel-tabel ini dibuat tanpa kolom timestamps, padahal model Eloquent
     * mengisinya otomatis. Tanpa kolom tersebut, setiap insert gagal.
     */
    private array $tables = [
        'harga_log',
        'penyesuaian_stok',
        'shift',
        'detail_transaksi',
        'pembayaran',
        'retur',
        'detail_retur',
        'mutasi_kas',
        'detail_pesanan',
        'penerimaan_barang',
        'detail_penerimaan',
        'pembayaran_pemasok',
        'audit_log',
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                if (! Schema::hasColumn($table, 'created_at')) {
                    $blueprint->timestamp('created_at')->nullable();
                }
                if (! Schema::hasColumn($table, 'updated_at')) {
                    $blueprint->timestamp('updated_at')->nullable();
                }
            });
        }

        // Dua tabel ini sudah punya created_at, hanya kurang updated_at.
        foreach (['transaksi', 'outbox'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                if (! Schema::hasColumn($table, 'updated_at')) {
                    $blueprint->timestamp('updated_at')->nullable();
                }
            });
        }

        if (! Schema::hasColumn('retur', 'catatan')) {
            Schema::table('retur', function (Blueprint $table) {
                $table->text('catatan')->nullable();
                $table->timestamp('waktu_approve')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('retur', 'catatan')) {
            Schema::table('retur', function (Blueprint $table) {
                $table->dropColumn(['catatan', 'waktu_approve']);
            });
        }
    }
};
