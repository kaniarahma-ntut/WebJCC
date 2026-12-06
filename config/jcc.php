<?php

/*
| Informasi kontak & profil Jember Creative Center yang tampil di situs.
| Nilai kosong (null) tidak ditampilkan. Isi lewat .env saat data resmi sudah ada.
*/

return [
    // Format internasional tanpa "+" / spasi, dipakai untuk link wa.me.
    // DUMMY: ganti dengan nomor WhatsApp resmi JCC lewat JCC_WHATSAPP di .env.
    'whatsapp' => env('JCC_WHATSAPP', '6281234567890'),

    // Nama kontak yang tampil di samping nomor.
    'whatsapp_nama' => env('JCC_WHATSAPP_NAMA', 'Admin JCC'),

    // Pesan pembuka otomatis saat link WhatsApp diklik.
    'whatsapp_pesan' => 'Halo Admin JCC, saya ingin bertanya tentang ',

    'email' => env('JCC_EMAIL'),
    'alamat' => env('JCC_ALAMAT'),
    'jam_operasional' => env('JCC_JAM_OPERASIONAL'),
    'instagram' => env('JCC_INSTAGRAM'),

    // URL "embed" dari Google Maps (Bagikan → Sematkan peta → ambil nilai src).
    'maps_embed' => env('JCC_MAPS_EMBED'),
];
