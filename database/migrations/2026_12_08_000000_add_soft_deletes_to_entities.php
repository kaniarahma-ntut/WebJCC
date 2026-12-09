<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Soft delete untuk semua entitas utama: data yang "dihapus" hanya ditandai
 * deleted_at, sehingga riwayat booking, karya, dan relasinya tetap utuh.
 *
 * Tabel turunan (karya_media, karya_views, detail_peminjaman_barang,
 * notifications) tidak perlu: mereka ikut tersembunyi bersama induknya.
 */
return new class extends Migration
{
    private const TABLES = [
        'subsektor',
        'user',
        'ruangan',
        'barang',
        'karya',
        'peminjaman_ruang',
        'peminjaman_barang',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->softDeletes();
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropSoftDeletes();
            });
        }
    }
};
