<?php

namespace App\Support;

class Payment
{
    /**
     * Apakah pembayaran (Midtrans) sedang diaktifkan.
     */
    public static function enabled(): bool
    {
        return (bool) config('payment.enabled', true);
    }

    /**
     * Label harga saat pembayaran nonaktif, mis. "Gratis s.d. Desember 2027".
     */
    public static function freeLabel(): string
    {
        return (string) config('payment.free_label', 'Gratis');
    }

    /**
     * Apakah status pembayaran dianggap beres (lunas atau dibebaskan).
     */
    public static function isSettled(?string $statusPembayaran): bool
    {
        return in_array($statusPembayaran, ['completed', 'waived'], true);
    }
}
