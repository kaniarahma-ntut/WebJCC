<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah nilai 'waived' (pembayaran dibebaskan) ke enum status_pembayaran.
     */
    public function up(): void
    {
        Schema::table('peminjaman_ruang', function (Blueprint $table) {
            $table->enum('status_pembayaran', ['pending', 'completed', 'failed', 'waived'])
                ->default('pending')
                ->change();
        });
    }

    public function down(): void
    {
        // Kembalikan baris 'waived' ke 'pending' agar enum lama tetap valid.
        DB::table('peminjaman_ruang')
            ->where('status_pembayaran', 'waived')
            ->update(['status_pembayaran' => 'pending']);

        Schema::table('peminjaman_ruang', function (Blueprint $table) {
            $table->enum('status_pembayaran', ['pending', 'completed', 'failed'])
                ->default('pending')
                ->change();
        });
    }
};
