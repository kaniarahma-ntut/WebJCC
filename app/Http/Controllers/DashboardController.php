<?php

namespace App\Http\Controllers;

use App\Models\Karya;
use App\Models\KaryaView;
use App\Models\PeminjamanRuang;
use App\Models\Ruangan;
use App\Models\User;
use App\Support\Payment;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    private const CREATOR_ROLES = ['talent', 'tenant', 'komunitas'];

    public function __invoke()
    {
        $user = Auth::user();

        return match ($user->admin_role) {
            'admin_JCC', 'admin_Disporabudpar' => $this->admin($user),
            default => $this->member($user),
        };
    }

    /** Dasbor Admin JCC & Admin Disporabudpar: fokus ke hal yang perlu ditindaklanjuti. */
    private function admin(User $user)
    {
        $isJcc = $user->admin_role === 'admin_JCC';

        $stats = [
            'pendingBookings' => PeminjamanRuang::where('status_peminjaman', 'pending')->count(),
            'upcomingEvents'  => PeminjamanRuang::where('status_peminjaman', 'approved')->where('end_time', '>=', now())->count(),
            'activeRooms'     => Ruangan::where('is_active', true)->count(),
            'totalUsers'      => User::where('admin_role', 'none')->count(),
            'pendingVerifications' => $isJcc
                ? User::whereIn('user_role', self::CREATOR_ROLES)->where('verification_status', 'pending')->count()
                : 0,
        ];

        // Booking menunggu konfirmasi paling lama diajukan → ditangani lebih dulu.
        $oldestPending = PeminjamanRuang::with(['ruangan', 'user'])
            ->where('status_peminjaman', 'pending')
            ->oldest()
            ->first();

        $todaySchedule = PeminjamanRuang::with(['ruangan', 'user'])
            ->where('status_peminjaman', 'approved')
            ->where('start_time', '<=', now()->endOfDay())
            ->where('end_time', '>=', now()->startOfDay())
            ->orderBy('start_time')
            ->get();

        $recentBookings = PeminjamanRuang::with(['ruangan', 'user'])->latest()->limit(5)->get();

        $pendingVerificationUsers = $isJcc
            ? User::whereIn('user_role', self::CREATOR_ROLES)->where('verification_status', 'pending')->latest('updated_at')->limit(3)->get()
            : collect();

        return view('dashboard.dashboard', [
            'isAdmin'   => true,
            'isJcc'     => $isJcc,
            'stats'     => $stats,
            'oldestPending' => $oldestPending,
            'todaySchedule' => $todaySchedule,
            'recentBookings' => $recentBookings,
            'pendingVerificationUsers' => $pendingVerificationUsers,
            'weekly'    => $this->weeklySchedule(),
        ]);
    }

    /** Dasbor user / kreator: booking miliknya sendiri. */
    private function member(User $user)
    {
        $mine = fn () => PeminjamanRuang::where('user_id_user', $user->id_user);

        $stats = [
            'upcoming'       => $mine()->where('status_peminjaman', 'approved')->where('end_time', '>=', now())->count(),
            'waitingApproval' => $mine()->where('status_peminjaman', 'pending')->count(),
            'pendingPayment' => Payment::enabled()
                ? $mine()->where('status_peminjaman', 'approved')->where('status_pembayaran', 'pending')->where('end_time', '>=', now())->count()
                : 0,
            'completed'      => $mine()->where('status_peminjaman', 'approved')->where('end_time', '<', now())->count(),
            'total'          => $mine()->count(),
        ];

        $nextBooking = $mine()->with('ruangan')
            ->where('status_peminjaman', 'approved')
            ->where('end_time', '>=', now())
            ->orderBy('start_time')
            ->first();

        $recentBookings = $mine()->with('ruangan')->latest()->limit(5)->get();

        $isCreator = in_array($user->user_role, self::CREATOR_ROLES, true);

        return view('dashboard.dashboard', [
            'isAdmin'   => false,
            'stats'     => $stats,
            'nextBooking' => $nextBooking,
            'recentBookings' => $recentBookings,
            'isCreator' => $isCreator,
            'karyaCount' => $isCreator ? Karya::where('user_id_user', $user->id_user)->count() : 0,
            'karyaViews' => $isCreator ? (int) Karya::where('user_id_user', $user->id_user)->sum('views_count') : 0,
            'karyaViews7d' => $isCreator
                ? KaryaView::whereHas('karya', fn ($q) => $q->where('user_id_user', $user->id_user))
                    ->where('viewed_on', '>=', now()->subDays(6)->toDateString())->count()
                : 0,
        ]);
    }

    /**
     * Jumlah acara yang disetujui per hari untuk 7 hari ke depan (mulai hari ini),
     * dipakai untuk grafik batang di dasbor admin.
     */
    private function weeklySchedule(): array
    {
        $start = now()->startOfDay();
        $end = $start->copy()->addDays(6)->endOfDay();

        $counts = PeminjamanRuang::where('status_peminjaman', 'approved')
            ->whereBetween('start_time', [$start, $end])
            ->get(['start_time'])
            ->countBy(fn ($b) => $b->start_time->toDateString());

        $days = collect(range(0, 6))->map(function (int $i) use ($start, $counts) {
            /** @var Carbon $day */
            $day = $start->copy()->addDays($i);

            return [
                'label' => $i === 0 ? 'Hari ini' : $day->locale('id')->translatedFormat('D'),
                'date'  => $day->locale('id')->translatedFormat('d M'),
                'count' => $counts->get($day->toDateString(), 0),
            ];
        });

        $max = max(1, $days->max('count'));

        return [
            'days'  => $days->map(fn ($d) => $d + ['percent' => (int) round($d['count'] / $max * 100)])->all(),
            'total' => $days->sum('count'),
        ];
    }
}
