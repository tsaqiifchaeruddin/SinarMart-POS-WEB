<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengguna', function (Blueprint $table) {
            $table->id();
            $table->string('username')->unique();
            $table->string('password');
            $table->string('nama');
            $table->enum('peran', ['pemilik', 'kasir', 'admin_gudang']);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('kategori', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->timestamps();
        });

        Schema::create('pemasok', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('nama');
            $table->string('kontak')->nullable();
            $table->text('alamat')->nullable();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('barang', function (Blueprint $table) {
            $table->id();
            $table->string('kode')->unique();
            $table->string('barcode')->nullable()->unique();
            $table->string('nama');
            $table->foreignId('kategori_id')->nullable()->constrained('kategori')->nullOnDelete();
            $table->string('satuan');
            $table->integer('harga_beli')->default(0);
            $table->integer('harga_jual')->default(0);
            $table->integer('stok')->default(0);
            $table->integer('stok_minimum')->default(0);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
            $table->index('nama');
            $table->index('barcode');
        });

        Schema::create('harga_log', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->integer('harga_beli_lama');
            $table->integer('harga_beli_baru');
            $table->integer('harga_jual_lama');
            $table->integer('harga_jual_baru');
            $table->string('diubah_oleh');
            $table->text('alasan')->nullable();
            $table->datetime('waktu');
            $table->index('waktu');
        });

        Schema::create('penyesuaian_stok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->integer('stok_lama');
            $table->integer('stok_baru');
            $table->text('alasan');
            $table->string('oleh');
            $table->datetime('waktu');
            $table->index('waktu');
        });

        Schema::create('shift', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kasir_id')->constrained('pengguna')->cascadeOnDelete();
            $table->datetime('waktu_buka');
            $table->datetime('waktu_tutup')->nullable();
            $table->integer('modal_awal');
            $table->integer('total_tunai')->default(0);
            $table->integer('total_nontunai')->default(0);
            $table->integer('total_refund_tunai')->default(0);
            $table->integer('total_ambil_kas')->default(0);
            $table->integer('total_setor_kas')->default(0);
            $table->integer('jumlah_transaksi')->default(0);
            $table->integer('uang_fisik')->default(0);
            $table->integer('selisih')->default(0);
            $table->enum('status', ['BUKA', 'TERTUTUP'])->default('BUKA');
            $table->text('catatan')->nullable();
            $table->index('waktu_buka');
        });

        Schema::create('transaksi', function (Blueprint $table) {
            $table->id();
            $table->string('nomor')->unique();
            $table->foreignId('shift_id')->constrained('shift')->cascadeOnDelete();
            $table->foreignId('kasir_id')->constrained('pengguna')->cascadeOnDelete();
            $table->datetime('waktu');
            $table->integer('subtotal');
            $table->integer('diskon_otomatis')->default(0);
            $table->integer('diskon_manual')->default(0);
            $table->string('diskon_manual_oleh')->nullable();
            $table->text('diskon_manual_alasan')->nullable();
            $table->decimal('pajak_persen', 5, 2)->default(0);
            $table->integer('pajak_nominal')->default(0);
            $table->integer('total');
            $table->enum('status_bayar', ['PENDING', 'LUNAS', 'VOID'])->default('PENDING');
            $table->enum('sync_status', ['MENUNGGU', 'TERKIRIM', 'GAGAL'])->default('MENUNGGU');
            $table->string('idempotency_key')->unique();
            $table->datetime('created_at');
            $table->index('waktu');
            $table->index('shift_id');
            $table->index('sync_status');
        });

        Schema::create('detail_transaksi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')->constrained('transaksi')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->string('kode_barang');
            $table->string('nama_barang');
            $table->integer('qty');
            $table->integer('harga_jual');
            $table->integer('harga_beli');
            $table->integer('subtotal');
            $table->unique(['transaksi_id', 'barang_id']);
        });

        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaksi_id')->unique()->constrained('transaksi')->cascadeOnDelete();
            $table->enum('metode', ['TUNAI', 'QRIS', 'TRANSFER']);
            $table->integer('nominal');
            $table->integer('total');
            $table->integer('uang_diterima');
            $table->integer('kembalian');
            $table->string('referensi')->nullable();
            $table->enum('status', ['PENDING', 'LUNAS', 'VOID'])->default('LUNAS');
            $table->datetime('waktu');
        });

        Schema::create('retur', function (Blueprint $table) {
            $table->id();
            $table->string('nomor')->unique();
            $table->foreignId('transaksi_id')->constrained('transaksi')->cascadeOnDelete();
            $table->string('trx_nomor');
            $table->foreignId('kasir_id')->constrained('pengguna')->cascadeOnDelete();
            $table->string('kasir_nama');
            $table->foreignId('shift_id')->nullable()->constrained('shift')->nullOnDelete();
            $table->string('disetujui_oleh')->nullable();
            $table->datetime('waktu');
            $table->text('alasan');
            $table->integer('total_refund')->default(0);
            $table->enum('metode_refund', ['TUNAI', 'QRIS', 'TRANSFER']);
            $table->enum('status', ['MENUNGGU', 'DISETUJUI', 'DITOLAK'])->default('MENUNGGU');
            $table->enum('sync_status', ['MENUNGGU', 'TERKIRIM', 'GAGAL'])->default('MENUNGGU');
            $table->string('idempotency_key')->unique();
            $table->index('transaksi_id');
            $table->index('waktu');
        });

        Schema::create('detail_retur', function (Blueprint $table) {
            $table->id();
            $table->foreignId('retur_id')->constrained('retur')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->string('kode_barang');
            $table->string('nama_barang');
            $table->integer('qty');
            $table->enum('kondisi', ['BAIK', 'RUSAK']);
            $table->integer('harga_jual');
            $table->integer('harga_beli');
            $table->integer('refund');
        });

        Schema::create('mutasi_kas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_id')->constrained('shift')->cascadeOnDelete();
            $table->enum('tipe', ['AMBIL', 'SETOR', 'REFUND']);
            $table->integer('jumlah');
            $table->text('alasan');
            $table->string('disetujui_oleh');
            $table->datetime('waktu');
        });

        Schema::create('pesanan_pembelian', function (Blueprint $table) {
            $table->id();
            $table->string('nomor')->unique();
            $table->foreignId('pemasok_id')->constrained('pemasok')->cascadeOnDelete();
            $table->date('tanggal');
            $table->enum('status', ['DRAFT', 'DIKIRIM', 'DITERIMA', 'BATAL'])->default('DRAFT');
            $table->integer('total')->default(0);
            $table->timestamps();
        });

        Schema::create('detail_pesanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pesanan_id')->constrained('pesanan_pembelian')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->string('kode_barang');
            $table->string('nama_barang');
            $table->integer('qty');
            $table->integer('harga_beli');
            $table->integer('subtotal');
        });

        Schema::create('penerimaan_barang', function (Blueprint $table) {
            $table->id();
            $table->string('nomor')->unique();
            $table->foreignId('pesanan_id')->nullable()->constrained('pesanan_pembelian')->nullOnDelete();
            $table->foreignId('pemasok_id')->constrained('pemasok')->cascadeOnDelete();
            $table->string('faktur');
            $table->date('tanggal');
            $table->enum('status', ['MENUNGGU', 'DISETUJUI', 'DITOLAK'])->default('MENUNGGU');
            $table->string('disetujui_oleh')->nullable();
            $table->datetime('waktu_approve')->nullable();
            $table->text('catatan')->nullable();
            $table->index('tanggal');
        });

        Schema::create('detail_penerimaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penerimaan_id')->constrained('penerimaan_barang')->cascadeOnDelete();
            $table->foreignId('barang_id')->constrained('barang')->cascadeOnDelete();
            $table->string('kode_barang');
            $table->string('nama_barang');
            $table->integer('qty_faktur');
            $table->integer('qty_baik');
            $table->integer('qty_rusak');
            $table->integer('harga_beli');
        });

        Schema::create('pembayaran_pemasok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penerimaan_id')->constrained('penerimaan_barang')->cascadeOnDelete();
            $table->enum('tipe', ['TUNAI', 'HUTANG']);
            $table->integer('jumlah');
            $table->date('jatuh_tempo')->nullable();
            $table->enum('status', ['MENUNGGU', 'LUNAS', 'BATAL'])->default('MENUNGGU');
            $table->datetime('waktu');
        });

        Schema::create('outbox', function (Blueprint $table) {
            $table->id();
            $table->enum('jenis', ['TRANSAKSI', 'RETUR', 'PENERIMAAN', 'PENYESUAIAN_STOK']);
            $table->unsignedBigInteger('ref_id');
            $table->string('idempotency_key')->unique();
            $table->json('payload');
            $table->enum('status', ['MENUNGGU', 'TERKIRIM', 'GAGAL'])->default('MENUNGGU');
            $table->integer('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->datetime('next_attempt')->nullable();
            $table->datetime('created_at');
            $table->datetime('sent_at')->nullable();
            $table->index('status');
        });

        Schema::create('pengaturan', function (Blueprint $table) {
            $table->string('kunci')->primary();
            $table->text('nilai');
        });

        Schema::create('audit_log', function (Blueprint $table) {
            $table->id();
            $table->string('aktor');
            $table->string('aksi');
            $table->text('detail')->nullable();
            $table->datetime('waktu');
            $table->index('waktu');
        });

        Schema::create('harian_counter', function (Blueprint $table) {
            $table->string('tanggal')->primary();
            $table->integer('last_seq')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('harian_counter');
        Schema::dropIfExists('audit_log');
        Schema::dropIfExists('pengaturan');
        Schema::dropIfExists('outbox');
        Schema::dropIfExists('pembayaran_pemasok');
        Schema::dropIfExists('detail_penerimaan');
        Schema::dropIfExists('penerimaan_barang');
        Schema::dropIfExists('detail_pesanan');
        Schema::dropIfExists('pesanan_pembelian');
        Schema::dropIfExists('mutasi_kas');
        Schema::dropIfExists('detail_retur');
        Schema::dropIfExists('retur');
        Schema::dropIfExists('pembayaran');
        Schema::dropIfExists('detail_transaksi');
        Schema::dropIfExists('transaksi');
        Schema::dropIfExists('shift');
        Schema::dropIfExists('penyesuaian_stok');
        Schema::dropIfExists('harga_log');
        Schema::dropIfExists('barang');
        Schema::dropIfExists('pemasok');
        Schema::dropIfExists('kategori');
        Schema::dropIfExists('pengguna');
    }
};