<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catatan penayangan karya. Satu pengunjung dihitung paling banyak sekali per
 * karya per hari (unik: karya + visitor_hash + tanggal). karya.views_count adalah
 * total yang ditampilkan; tabel ini dipakai untuk deduplikasi dan statistik harian.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karya_views', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('karya_id_karya');
            $table->char('visitor_hash', 64);
            $table->date('viewed_on');
            $table->timestamp('created_at')->nullable();

            $table->foreign('karya_id_karya')->references('id_karya')->on('karya')->onDelete('cascade');
            $table->unique(['karya_id_karya', 'visitor_hash', 'viewed_on']);
            $table->index(['karya_id_karya', 'viewed_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('karya_views');
    }
};
