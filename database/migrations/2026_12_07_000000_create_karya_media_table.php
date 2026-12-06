<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Galeri gambar per karya (maks. 5, diatur di aplikasi). Gambar pertama (urutan
 * terkecil) menjadi cover dan tetap disalin ke karya.foto_karya agar kode lama aman.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('karya_media', function (Blueprint $table) {
            $table->id('id_media');
            $table->unsignedBigInteger('karya_id_karya');
            $table->string('path');
            $table->unsignedTinyInteger('urutan')->default(0);
            $table->timestamps();

            $table->foreign('karya_id_karya')->references('id_karya')->on('karya')->onDelete('cascade');
            $table->index(['karya_id_karya', 'urutan']);
        });

        // Pindahkan cover lama menjadi gambar pertama di galeri.
        DB::table('karya')->whereNotNull('foto_karya')->orderBy('id_karya')->each(function ($karya) {
            DB::table('karya_media')->insert([
                'karya_id_karya' => $karya->id_karya,
                'path' => $karya->foto_karya,
                'urutan' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('karya_media');
    }
};
