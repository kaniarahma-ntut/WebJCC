<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('karya', function (Blueprint $table) {
            $table->id('id_karya');
            $table->unsignedBigInteger('user_id_user');
            $table->string('judul_karya', 150);
            $table->text('deskripsi_karya')->nullable();
            $table->string('foto_karya')->nullable();
            
            $table->string('link_video')->nullable();
            
            $table->integer('views_count')->default(0);
            $table->timestamps();

            $table->foreign('user_id_user')->references('id_user')->on('user')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('karya');
    }
};
