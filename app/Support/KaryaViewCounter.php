<?php

namespace App\Support;

use App\Models\Karya;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Penghitung penayangan karya tanpa layanan pihak ketiga.
 *
 * Aturan:
 * - Satu pengunjung dihitung maksimal sekali per karya per hari.
 *   Pengunjung = user login (id) atau, untuk tamu, sesi browser-nya.
 * - Pemilik karya yang melihat karyanya sendiri tidak dihitung.
 * - Bot/crawler (dari User-Agent) tidak dihitung.
 * - Identitas disimpan sebagai hash HMAC, bukan IP/ID mentah.
 */
class KaryaViewCounter
{
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|facebookexternalhit|embedly|preview|curl|wget|python-requests|httpclient|headless/i';

    public function record(Karya $karya, Request $request): bool
    {
        $agent = (string) $request->userAgent();
        if ($agent === '' || preg_match(self::BOT_PATTERN, $agent)) {
            return false;
        }

        $user = $request->user();
        if ($user && (int) $user->id_user === (int) $karya->user_id_user) {
            return false;
        }

        $visitor = $user ? 'u:' . $user->id_user : 's:' . $request->session()->getId();
        $hash = hash_hmac('sha256', $visitor, (string) config('app.key'));

        return DB::transaction(function () use ($karya, $hash) {
            $inserted = DB::table('karya_views')->insertOrIgnore([
                'karya_id_karya' => $karya->id_karya,
                'visitor_hash' => $hash,
                'viewed_on' => now()->toDateString(),
                'created_at' => now(),
            ]);

            if ($inserted > 0) {
                $karya->increment('views_count');

                return true;
            }

            return false;
        });
    }
}
