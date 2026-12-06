<?php

namespace App\Http\Controllers;

use App\Models\PeminjamanRuang;
use App\Models\Ruangan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Halaman publik /event. Sumber datanya peminjaman ruang yang bersifat publik
 * dan sudah disetujui admin (lihat PeminjamanRuang::scopePublicEvents).
 */
class EventController extends Controller
{
    private const PER_PAGE = 9;

    public function index(Request $request)
    {
        $bulan = $this->parseMonth($request->query('bulan'));
        $q = trim((string) $request->query('q', ''));
        $ruanganId = $request->integer('ruangan') ?: null;

        $base = fn () => PeminjamanRuang::publicEvents()->with(['ruangan', 'user']);

        // Sorotan: acara terdekat yang belum selesai.
        $featured = $base()->where('end_time', '>=', now())->orderBy('start_time')->first();

        // Kalender bulan terpilih.
        $gridStart = $bulan->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $bulan->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);
        $monthEvents = $base()
            ->whereBetween('start_time', [$gridStart, $gridEnd])
            ->orderBy('start_time')
            ->get();
        $byDate = $monthEvents->groupBy(fn ($e) => $e->start_time->toDateString());

        $weeks = [];
        for ($day = $gridStart->copy(); $day <= $gridEnd; $day->addDay()) {
            $weeks[intdiv($gridStart->diffInDays($day), 7)][] = [
                'date' => $day->copy(),
                'inMonth' => $day->month === $bulan->month,
                'isToday' => $day->isToday(),
                'events' => $byDate->get($day->toDateString(), collect()),
            ];
        }

        // Daftar acara mendatang (bisa dicari & difilter per ruangan).
        $upcoming = $base()
            ->where('end_time', '>=', now())
            ->when($q !== '', fn ($query) => $query->where('nama_event', 'like', '%' . $q . '%'))
            ->when($ruanganId, fn ($query) => $query->where('ruangan_id_ruangan', $ruanganId))
            ->orderBy('start_time')
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        $past = $base()->where('end_time', '<', now())->orderByDesc('start_time')->limit(6)->get();

        $ruangans = Ruangan::whereIn(
            'id_ruangan',
            PeminjamanRuang::publicEvents()->select('ruangan_id_ruangan')->distinct()
        )->orderBy('nama_ruangan')->get(['id_ruangan', 'nama_ruangan']);

        return view('event', [
            'featured' => $featured,
            'bulan' => $bulan,
            'weeks' => $weeks,
            'monthEvents' => $monthEvents->filter(fn ($e) => $e->start_time->isSameMonth($bulan))->values(),
            'upcoming' => $upcoming,
            'past' => $past,
            'ruangans' => $ruangans,
            'q' => $q,
            'ruanganId' => $ruanganId,
        ]);
    }

    public function show(int $id)
    {
        $event = PeminjamanRuang::publicEvents()->with(['ruangan', 'user'])->findOrFail($id);

        $lainnya = PeminjamanRuang::publicEvents()->with(['ruangan', 'user'])
            ->where('id_peminjaman_ruangan', '!=', $event->id_peminjaman_ruangan)
            ->where('end_time', '>=', now())
            ->orderBy('start_time')
            ->limit(3)
            ->get();

        return view('detail-event', compact('event', 'lainnya'));
    }

    /** ?bulan=2026-12 → awal bulan itu; nilai tidak valid → bulan ini. */
    private function parseMonth(?string $value): Carbon
    {
        if ($value && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            $month = Carbon::createFromFormat('!Y-m', $value);
            // Batasi rentang wajar agar URL aneh tidak membuat kalender ngawur.
            if ($month->between(now()->subYears(5), now()->addYears(5))) {
                return $month->startOfMonth();
            }
        }

        return now()->startOfMonth();
    }
}
