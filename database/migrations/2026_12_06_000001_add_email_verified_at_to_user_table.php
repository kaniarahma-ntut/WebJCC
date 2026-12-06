<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Aktifkan verifikasi email (Breeze / MustVerifyEmail).
     *
     * Akun yang sudah ada sebelum fitur ini ditandai terverifikasi agar tidak
     * terkunci; hanya pendaftar baru yang wajib memverifikasi email.
     */
    public function up(): void
    {
        Schema::table('user', function (Blueprint $table) {
            $table->timestamp('email_verified_at')->nullable()->after('email');
        });

        DB::table('user')->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('user', function (Blueprint $table) {
            $table->dropColumn('email_verified_at');
        });
    }
};
