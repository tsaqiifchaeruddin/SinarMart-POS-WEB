<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('retur_pemasok', function (Blueprint $table) {
            $table->id();
            $table->string('nomor')->unique();
            $table->foreignId('penerimaan_id')->constrained('penerimaan_barang')->cascadeOnDelete();
            $table->foreignId('detail_penerimaan_id')->unique()->constrained('detail_penerimaan')->cascadeOnDelete();
            $table->foreignId('pemasok_id')->constrained('pemasok')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->string('kode_barang');
            $table->string('nama_barang');
            $table->integer('qty');
            $table->integer('qty_diterima')->default(0);
            $table->integer('harga_beli');
            $table->enum('status', ['MENUNGGU', 'DITERIMA'])->default('MENUNGGU');
            $table->text('catatan')->nullable();
            $table->string('diterima_oleh')->nullable();
            $table->datetime('waktu_terima')->nullable();
            $table->timestamps();

            $table->index('status');
            $table->index('pemasok_id');
            $table->index('barang_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retur_pemasok');
    }
};
