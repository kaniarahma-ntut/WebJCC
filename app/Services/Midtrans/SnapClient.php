<?php

namespace App\Services\Midtrans;

/**
 * Pembungkus tipis \Midtrans\Snap agar pembuatan Snap token bisa di-mock di test.
 * Konfigurasi \Midtrans\Config tetap diatur oleh pemanggil.
 */
class SnapClient
{
    /**
     * @throws \Exception jika Midtrans menolak request
     */
    public function getSnapToken(array $params): string
    {
        return \Midtrans\Snap::getSnapToken($params);
    }
}
