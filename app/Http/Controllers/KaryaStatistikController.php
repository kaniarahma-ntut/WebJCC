<?php

namespace App\Http\Controllers;

use App\Models\Karya;
use App\Models\KaryaView;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Statistik penayangan karya.
 *
 * Kreator terverifikasi melihat karyanya sendiri; Admin JCC melihat semua karya
 * (bisa difilter per kreator). Sumber data: tabel karya_views, yang mencatat
 * maksimal satu penayangan per pengunjung per karya per hari.
 */
class KaryaStatistikController extends Controller
{
    private const CREATOR_ROLES = ['talent', 'tenant', 'komunitas'];

    public const PERIODE = [7, 30, 90];

    /** Pola hari ramai selalu dihitung dari 90 hari agar tidak bergantung periode pendek. */
    private const POLA_HARI = 90;

    public function __invoke(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user->admin_role === 'admin_JCC';

        if (! $isAdmin) {
            if (! in_array($user->user_role, self::CREATOR_ROLES, true)) {
                abort(403, 'Statistik karya hanya untuk Kreator dan Admin JCC.');
            }
            if ($user->verification_status !== 'verified') {
                return redirect()->route('profil')->with('error', 'Akun Anda belum terverifikasi untuk mengunggah karya.');
            }
        }

        $periode = in_array((int) $request->query('periode'), self::PERIODE, true) ? (int) $request->query('periode') : 30;
        $today = CarbonImmutable::today();
        $start = $today->subDays($periode - 1);
        $prevStart = $start->subDays($periode);
        $prevEnd = $start->subDay();

        // Admin JCC: opsional filter per kreator. Kreator: selalu miliknya sendiri.
        $kreators = $isAdmin
            ? User::whereHas('karya')->orderBy('nama_user')->get(['id_user', 'nama_user'])
            : collect();
        $kreatorId = $isAdmin && $kreators->contains('id_user', (int) $request->query('kreator'))
            ? (int) $request->query('kreator')
            : null;
        $ownerId = $isAdmin ? $kreatorId : $user->id_user;

        // Rentang setengah-terbuka [awal, akhir+1): benar untuk kolom DATE maupun DATETIME.
        $range = fn ($q, CarbonImmutable $from, CarbonImmutable $to) => $q
            ->where('viewed_on', '>=', $from->toDateString())
            ->where('viewed_on', '<', $to->addDay()->toDateString());

        $karyas = Karya::with(['user', 'media'])
            ->when($ownerId, fn ($q) => $q->where('user_id_user', $ownerId))
            ->withCount([
                'views as views_periode' => fn ($q) => $range($q, $start, $today),
                'views as views_sebelumnya' => fn ($q) => $range($q, $prevStart, $prevEnd),
            ])
            ->get()
            ->sortBy([['views_periode', 'desc'], ['views_count', 'desc'], ['created_at', 'desc']])
            ->values();

        // Filter satu karya (harus termasuk karya yang boleh dilihat).
        $karyaId = $karyas->contains('id_karya', (int) $request->query('karya')) ? (int) $request->query('karya') : null;
        $fokus = $karyaId ? $karyas->where('id_karya', $karyaId)->values() : $karyas;
        $ids = $fokus->pluck('id_karya');

        // Satu query untuk semua seri harian (periode terpanjang yang dibutuhkan).
        $since = $today->subDays(max($periode * 2, self::POLA_HARI) - 1);
        $harian = $ids->isEmpty() ? collect() : KaryaView::query()->toBase()
            ->whereIn('karya_id_karya', $ids)
            ->where('viewed_on', '>=', $since->toDateString())
            ->selectRaw('viewed_on, COUNT(*) as total')
            ->groupBy('viewed_on')
            ->pluck('total', 'viewed_on')
            ->mapWithKeys(fn ($total, $date) => [substr((string) $date, 0, 10) => (int) $total]);

        $series = $this->series($harian, $start, $periode);
        $totalPeriode = array_sum(array_column($series, 'value'));
        $totalSebelumnya = array_sum(array_column($this->series($harian, $prevStart, $periode), 'value'));
        $puncak = collect($series)->sortByDesc('value')->first();

        $pengunjungUnik = $ids->isEmpty() ? 0 : $range(KaryaView::whereIn('karya_id_karya', $ids), $start, $today)
            ->distinct()
            ->count('visitor_hash');

        return view('dashboard.statistik-karya.index', [
            'isAdmin' => $isAdmin,
            'periode' => $periode,
            'start' => $start,
            'today' => $today,
            'karyas' => $karyas,
            'kreators' => $kreators,
            'kreatorId' => $kreatorId,
            'karyaId' => $karyaId,
            'fokus' => $karyaId ? $fokus->first() : null,
            'series' => $series,
            'polaHari' => $this->polaHari($harian, $today),
            'stats' => [
                'total' => (int) $fokus->sum('views_count'),
                'periode' => $totalPeriode,
                'sebelumnya' => $totalSebelumnya,
                'delta' => $this->delta($totalPeriode, $totalSebelumnya),
                'unik' => $pengunjungUnik,
                'rataRata' => round($totalPeriode / $periode, 1),
                'puncak' => $puncak && $puncak['value'] > 0 ? $puncak : null,
                'terpopuler' => $karyaId ? null : $karyas->first(fn ($k) => $k->views_periode > 0),
            ],
        ]);
    }

    /** Seri harian berurutan, hari tanpa penayangan diisi 0. */
    private function series(Collection $harian, CarbonImmutable $start, int $days): array
    {
        $out = [];
        for ($i = 0; $i < $days; $i++) {
            $d = $start->addDays($i);
            $out[] = [
                'date' => $d->toDateString(),
                'label' => $d->locale('id')->translatedFormat('j M'),
                'full' => $d->locale('id')->translatedFormat('l, j F Y'),
                'value' => $harian->get($d->toDateString(), 0),
            ];
        }

        return $out;
    }

    /** Total penayangan per hari dalam seminggu (Senin–Minggu) selama 90 hari terakhir. */
    private function polaHari(Collection $harian, CarbonImmutable $today): array
    {
        $totals = array_fill(1, 7, 0);
        $from = $today->subDays(self::POLA_HARI - 1)->toDateString();

        foreach ($harian as $date => $total) {
            if ($date >= $from) {
                $totals[CarbonImmutable::parse($date)->dayOfWeekIso] += $total;
            }
        }

        $names = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

        return array_map(fn ($i) => ['label' => $names[$i - 1], 'short' => mb_substr($names[$i - 1], 0, 3), 'value' => $totals[$i]], range(1, 7));
    }

    /** Persentase perubahan; null jika periode sebelumnya kosong (tidak bisa dibandingkan). */
    private function delta(int $now, int $before): ?float
    {
        return $before > 0 ? round(($now - $before) / $before * 100, 1) : null;
    }
}
