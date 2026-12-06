<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pengguna', function (Blueprint $table) {
            $table->timestamp('last_login_at')->nullable()->after('aktif');
        });

        Schema::table('transaksi', function (Blueprint $table) {
            $table->boolean('duplikat_ditandai')->default(false)->after('sync_status');
            $table->text('duplikat_alasan')->nullable()->after('duplikat_ditandai');
        });
    }

    public function down(): void
    {
        Schema::table('transaksi', function (Blueprint $table) {
            $table->dropColumn(['duplikat_ditandai', 'duplikat_alasan']);
        });

        Schema::table('pengguna', function (Blueprint $table) {
            $table->dropColumn('last_login_at');
        });
    }
};
