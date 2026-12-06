<?php

namespace App\Support;

class Kontak
{
    public static function whatsappNumber(): string
    {
        return preg_replace('/\D+/', '', (string) config('jcc.whatsapp'));
    }

    /** Nomor dalam format lokal yang mudah dibaca, mis. 0812-3456-7890. */
    public static function whatsappLabel(): string
    {
        $local = preg_replace('/^62/', '0', self::whatsappNumber());

        return trim(chunk_split($local, 4, '-'), '-');
    }

    /** Link wa.me yang langsung membuka chat, dengan pesan pembuka. */
    public static function whatsappUrl(?string $topik = null): string
    {
        $pesan = config('jcc.whatsapp_pesan') . ($topik ?? '...');

        return 'https://wa.me/' . self::whatsappNumber() . '?text=' . rawurlencode($pesan);
    }
}
