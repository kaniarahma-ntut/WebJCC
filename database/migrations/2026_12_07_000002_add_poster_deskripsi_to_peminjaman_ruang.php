<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Poster dan deskripsi untuk acara publik (tampil di /event). Keduanya opsional.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('peminjaman_ruang', function (Blueprint $table) {
            $table->string('poster_event')->nullable()->after('link');
            $table->text('deskripsi_event')->nullable()->after('poster_event');
        });
    }

    public function down(): void
    {
        Schema::table('peminjaman_ruang', function (Blueprint $table) {
            $table->dropColumn(['poster_event', 'deskripsi_event']);
        });
    }
};
