<?php

use Illuminate\Support\Carbon;

$freeUntil = env('FREE_UNTIL');

return [

    /*
    |--------------------------------------------------------------------------
    | Pembayaran Aktif
    |--------------------------------------------------------------------------
    |
    | Saat false, semua reservasi gratis: route bayar Midtrans ditolak,
    | persetujuan admin langsung menandai pembayaran sebagai "waived",
    | dan UI menyembunyikan tombol/tagihan pembayaran.
    |
    */

    'enabled' => (bool) env('PAYMENT_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Gratis Sampai
    |--------------------------------------------------------------------------
    |
    | Hanya dipakai untuk label di UI. Pembayaran TIDAK otomatis aktif lagi
    | setelah tanggal ini; ubah PAYMENT_ENABLED secara manual.
    |
    */

    'free_until' => $freeUntil,

    'free_label' => $freeUntil
        ? 'Gratis s.d. '.Carbon::parse($freeUntil)->locale('id')->translatedFormat('F Y')
        : 'Gratis',

];
