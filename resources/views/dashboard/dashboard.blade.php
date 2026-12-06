@extends('dashboard.layouts.app')

@section('title', 'Selamat Datang!')

@section('dashboard-content')
    @php
        $me = Auth::user();
        $today = now()->locale('id');
        $paymentEnabled = \App\Support\Payment::enabled();

        $kode = fn ($b) => 'JCC-' . str_pad($b->id_peminjaman_ruangan, 4, '0', STR_PAD_LEFT);
        $jam = fn ($b) => optional($b->start_time)->format('H:i') . ' - ' . optional($b->end_time)->format('H:i') . ' WIB';
        $tanggal = fn ($d) => $d ? $d->copy()->locale('id')->translatedFormat('d M Y') : '-';

        // Label + warna status booking, dipakai di semua daftar.
        $statusBooking = function ($b) use ($paymentEnabled) {
            if ($b->status_peminjaman === 'pending') {
                return ['Menunggu Konfirmasi', 'text-amber-600 bg-amber-500/10', 'hourglass_top'];
            }
            if ($b->status_peminjaman === 'declined') {
                return ['Ditolak', 'text-red-600 bg-red-500/10', 'cancel'];
            }
            if ($b->end_time && $b->end_time->isPast()) {
                return ['Selesai', 'text-charcoal/50 bg-charcoal/5', 'task_alt'];
            }
            if ($paymentEnabled && $b->status_pembayaran === 'pending') {
                return ['Menunggu Bayar', 'text-amber-600 bg-amber-500/10', 'payments'];
            }
            return ['Disetujui', 'text-emerald-600 bg-emerald-500/10', 'check_circle'];
        };
    @endphp

    <div class="max-w-6xl mx-auto space-y-6 md:space-y-8 pb-12">

        <!-- 1. GREETING HERO -->
        <div class="relative overflow-hidden flex flex-col md:flex-row md:items-end justify-between gap-5 bg-charcoal p-6 md:p-8 rounded-[32px] reveal revealed">
            <div class="absolute -top-20 -right-16 w-72 h-72 bg-merah-jcc/40 rounded-full blur-3xl animate-blob"></div>
            <div class="absolute -bottom-24 left-1/3 w-64 h-64 bg-amber-500/20 rounded-full blur-3xl animate-blob" style="animation-delay:-6s"></div>

            <div class="relative z-10 space-y-2.5">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-broken-white/10 border border-broken-white/15 backdrop-blur text-broken-white/90 text-[10px] font-bold uppercase tracking-widest rounded-full">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    @if ($isAdmin)
                        {{ $isJcc ? 'Admin JCC' : 'Admin Disporabudpar' }}
                    @else
                        Overview
                    @endif
                </span>
                <h1 class="font-headline text-3xl md:text-4xl font-extrabold text-broken-white tracking-tight">
                    Halo, {{ \Illuminate\Support\Str::words($me->nama_user, 2, '') }}! <span class="inline-block animate-floaty">{{ $isAdmin ? '🛠️' : '👋' }}</span>
                </h1>
                <p class="font-body text-broken-white/70 text-sm md:text-base max-w-xl">
                    @if ($isAdmin)
                        @if ($stats['pendingBookings'] > 0)
                            Ada <strong class="text-broken-white">{{ $stats['pendingBookings'] }} booking</strong> yang menunggu konfirmasi Anda.
                        @else
                            Semua booking sudah ditinjau. Berikut ringkasan operasional JCC hari ini.
                        @endif
                    @else
                        Selamat datang kembali di ekosistem kreatif JCC. Berikut ringkasan booking kamu.
                    @endif
                </p>
            </div>

            <div class="relative z-10 flex items-center gap-3 shrink-0">
                <div class="bg-broken-white/10 border border-broken-white/15 backdrop-blur rounded-full px-5 py-2.5 flex items-center gap-3">
                    <span class="material-symbols-outlined text-amber-400 text-lg">calendar_today</span>
                    <span class="font-headline font-bold text-xs text-broken-white">{{ $today->translatedFormat('l, d M Y') }}</span>
                </div>
                @if ($isAdmin)
                    <a href="{{ route('admin.peminjaman.index') }}"
                        class="hidden sm:inline-flex items-center gap-2 bg-broken-white text-charcoal hover:bg-merah-jcc hover:text-broken-white px-5 py-2.5 rounded-full font-headline font-bold text-xs transition-all shadow-lg">
                        <span class="material-symbols-outlined text-sm">fact_check</span> Tinjau Booking
                    </a>
                @else
                    <a href="{{ route('jelajahi') }}"
                        class="hidden sm:inline-flex items-center gap-2 bg-broken-white text-charcoal hover:bg-merah-jcc hover:text-broken-white px-5 py-2.5 rounded-full font-headline font-bold text-xs transition-all shadow-lg">
                        <span class="material-symbols-outlined text-sm">add</span> Booking Ruangan
                    </a>
                @endif
            </div>
        </div>

        <!-- 2. QUICK STATS -->
        @php
            if ($isAdmin) {
                $cards = [
                    ['icon' => 'inbox', 'tone' => 'amber', 'value' => $stats['pendingBookings'], 'label' => 'Booking Masuk', 'badge' => 'Perlu Aksi', 'href' => route('admin.peminjaman.index')],
                    ['icon' => 'event_upcoming', 'tone' => 'merah', 'value' => $stats['upcomingEvents'], 'label' => 'Acara Mendatang', 'badge' => 'Disetujui', 'href' => route('riwayat-booking.index')],
                    $isJcc
                        ? ['icon' => 'verified_user', 'tone' => 'emerald', 'value' => $stats['pendingVerifications'], 'label' => 'Verifikasi Akun', 'badge' => 'Menunggu', 'href' => route('verifikasi-akun.index')]
                        : ['icon' => 'today', 'tone' => 'emerald', 'value' => $todaySchedule->count(), 'label' => 'Acara Hari Ini', 'badge' => 'Hari ini', 'href' => null],
                    ['icon' => 'meeting_room', 'tone' => 'charcoal', 'value' => $stats['activeRooms'], 'label' => 'Ruangan Aktif', 'badge' => $stats['totalUsers'] . ' pengguna', 'href' => $isJcc ? route('ruangan.index') : null],
                ];
            } else {
                $cards = array_values(array_filter([
                    ['icon' => 'event_available', 'tone' => 'merah', 'value' => $stats['upcoming'], 'label' => 'Booking Mendatang', 'badge' => 'Disetujui', 'href' => route('riwayat-booking.index')],
                    ['icon' => 'hourglass_top', 'tone' => 'amber', 'value' => $stats['waitingApproval'], 'label' => 'Menunggu Konfirmasi', 'badge' => 'Diproses', 'href' => route('riwayat-booking.index')],
                    $paymentEnabled
                        ? ['icon' => 'account_balance_wallet', 'tone' => 'amber', 'value' => $stats['pendingPayment'], 'label' => 'Menunggu Bayar', 'badge' => 'Segera', 'href' => route('riwayat-booking.index')]
                        : null,
                    ['icon' => 'task_alt', 'tone' => 'emerald', 'value' => $stats['completed'], 'label' => 'Selesai', 'badge' => 'dari ' . $stats['total'] . ' booking', 'href' => route('riwayat-booking.index')],
                ]));
            }

            $tones = [
                'merah' => ['bg-merah-jcc/10 text-merah-jcc group-hover:bg-merah-jcc group-hover:text-broken-white', 'text-merah-jcc bg-merah-jcc/10'],
                'amber' => ['bg-amber-500/10 text-amber-600 group-hover:bg-amber-500 group-hover:text-white', 'text-amber-600 bg-amber-500/10'],
                'emerald' => ['bg-emerald-500/10 text-emerald-600 group-hover:bg-emerald-500 group-hover:text-white', 'text-emerald-600 bg-emerald-500/10'],
                'charcoal' => ['bg-charcoal/5 text-charcoal group-hover:bg-charcoal group-hover:text-white', 'text-charcoal/50 bg-charcoal/5'],
            ];
        @endphp
        <div class="grid grid-cols-2 {{ count($cards) === 4 ? 'lg:grid-cols-4' : 'lg:grid-cols-3' }} gap-3 md:gap-4">
            @foreach ($cards as $i => $card)
                @php $tag = $card['href'] ? 'a' : 'div'; @endphp
                <{{ $tag }} @if ($card['href']) href="{{ $card['href'] }}" @endif
                    class="reveal reveal-delay-{{ $i + 1 }} card-hover bg-white border border-charcoal/10 rounded-[24px] p-4 md:p-5 shadow-sm group {{ $card['href'] ? '' : 'cursor-default' }} block">
                    <div class="flex items-start justify-between gap-2">
                        <div class="w-10 h-10 rounded-2xl flex items-center justify-center transition-colors duration-300 {{ $tones[$card['tone']][0] }}">
                            <span class="material-symbols-outlined text-xl">{{ $card['icon'] }}</span>
                        </div>
                        <span class="text-[10px] font-bold px-2 py-1 rounded-full text-right {{ $tones[$card['tone']][1] }}">{{ $card['badge'] }}</span>
                    </div>
                    <h3 class="font-headline font-extrabold text-2xl md:text-3xl text-charcoal mt-3 counter" data-target="{{ $card['value'] }}">{{ $card['value'] }}</h3>
                    <span class="text-[10px] md:text-[11px] font-bold text-secondary uppercase tracking-wider">{{ $card['label'] }}</span>
                </{{ $tag }}>
            @endforeach
        </div>

        <!-- 3. SOROTAN: booking perlu konfirmasi (admin) / agenda terdekat (user) -->
        @php $highlight = $isAdmin ? $oldestPending : $nextBooking; @endphp
        <div class="reveal bg-charcoal rounded-[32px] p-1 relative overflow-hidden shadow-lg group">
            <img src="{{ $highlight && $highlight->ruangan && $highlight->ruangan->gambar_ruangan ? asset('storage/' . $highlight->ruangan->gambar_ruangan) : 'https://images.unsplash.com/photo-1527192491265-7e15c55b1ed2?q=80&w=1200&auto=format&fit=crop' }}"
                class="absolute inset-0 w-full h-full object-cover opacity-40 mix-blend-overlay group-hover:scale-105 transition-transform duration-700" alt="">
            <div class="absolute inset-0 bg-gradient-to-r from-charcoal via-charcoal/85 to-charcoal/20"></div>

            <div class="relative z-10 p-6 md:p-8 flex flex-col justify-between min-h-[260px] md:min-h-[280px]">
                @if ($highlight)
                    <div class="flex flex-wrap justify-between items-start gap-3">
                        <div class="{{ $isAdmin ? 'bg-amber-500/20 border-amber-500/30' : 'bg-merah-jcc/20 border-merah-jcc/30' }} border backdrop-blur-md px-3 py-1.5 rounded-full flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full {{ $isAdmin ? 'bg-amber-400' : 'bg-merah-jcc' }} animate-pulse"></span>
                            <span class="text-[10px] font-bold text-broken-white tracking-widest uppercase">{{ $isAdmin ? 'Perlu Konfirmasi' : 'Agenda Terdekat' }}</span>
                        </div>
                        <span class="bg-broken-white text-charcoal text-[10px] font-bold px-3 py-1.5 rounded-full shadow-sm">
                            @if ($isAdmin)
                                Diajukan {{ $highlight->created_at->locale('id')->diffForHumans() }}
                            @elseif ($highlight->start_time->isPast())
                                Sedang berlangsung
                            @elseif ($highlight->start_time->isToday())
                                Hari ini
                            @else
                                Dalam {{ (int) now()->startOfDay()->diffInDays($highlight->start_time->copy()->startOfDay()) }} hari
                            @endif
                        </span>
                    </div>

                    <div class="mt-8 space-y-4">
                        <div>
                            <h2 class="font-headline text-3xl md:text-4xl font-extrabold text-broken-white drop-shadow-md">{{ $highlight->ruangan->nama_ruangan ?? 'Ruangan' }}</h2>
                            <p class="font-body text-broken-white/80 text-sm mt-1">
                                <span class="font-mono">{{ $kode($highlight) }}</span> · {{ $highlight->nama_event }}
                                @if ($isAdmin) · Oleh <strong>{{ $highlight->user->nama_user ?? '-' }}</strong> @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2.5 md:gap-4 text-xs font-headline font-bold text-broken-white">
                            <div class="flex items-center gap-1.5 bg-white/10 backdrop-blur-sm px-4 py-2 rounded-xl">
                                <span class="material-symbols-outlined text-base">calendar_month</span> {{ $tanggal($highlight->start_time) }}
                            </div>
                            <div class="flex items-center gap-1.5 bg-white/10 backdrop-blur-sm px-4 py-2 rounded-xl">
                                <span class="material-symbols-outlined text-base">schedule</span> {{ $jam($highlight) }}
                            </div>
                            <div class="flex items-center gap-1.5 bg-white/10 backdrop-blur-sm px-4 py-2 rounded-xl">
                                <span class="material-symbols-outlined text-base">group</span> {{ $highlight->kapasitas }} orang
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 flex flex-wrap gap-3">
                        @if ($isAdmin)
                            <a href="{{ route('admin.peminjaman.show', $highlight->id_peminjaman_ruangan) }}"
                                class="inline-flex items-center gap-2 bg-amber-500 hover:bg-broken-white text-charcoal px-6 py-2.5 rounded-full font-headline font-bold text-xs transition-all shadow-md hover:gap-3">
                                Tinjau & Konfirmasi <span class="material-symbols-outlined text-sm">arrow_forward</span>
                            </a>
                            <a href="{{ route('admin.peminjaman.index') }}"
                                class="inline-flex items-center gap-2 border border-broken-white/30 hover:bg-broken-white/10 text-broken-white px-6 py-2.5 rounded-full font-headline font-bold text-xs transition-all">
                                Semua Booking Masuk ({{ $stats['pendingBookings'] }})
                            </a>
                        @else
                            <a href="{{ route('riwayat-booking.detail', $highlight->id_peminjaman_ruangan) }}"
                                class="inline-flex items-center gap-2 bg-merah-jcc hover:bg-broken-white hover:text-merah-jcc text-broken-white px-6 py-2.5 rounded-full font-headline font-bold text-xs transition-all shadow-md hover:gap-3">
                                Lihat Detail Booking <span class="material-symbols-outlined text-sm">arrow_forward</span>
                            </a>
                        @endif
                    </div>
                @else
                    {{-- Empty state --}}
                    <div class="my-auto text-center md:text-left space-y-3">
                        <span class="material-symbols-outlined text-5xl text-broken-white/40">{{ $isAdmin ? 'task_alt' : 'event_available' }}</span>
                        <h2 class="font-headline text-2xl md:text-3xl font-extrabold text-broken-white">
                            {{ $isAdmin ? 'Tidak ada booking yang menunggu konfirmasi' : 'Belum ada agenda mendatang' }}
                        </h2>
                        <p class="font-body text-broken-white/70 text-sm max-w-lg">
                            {{ $isAdmin ? 'Booking baru dari pengguna akan muncul di sini untuk ditinjau.' : 'Cari ruangan yang cocok untuk acara atau kegiatan kreatifmu berikutnya.' }}
                        </p>
                        @unless ($isAdmin)
                            <a href="{{ route('jelajahi') }}"
                                class="inline-flex items-center gap-2 bg-merah-jcc hover:bg-broken-white hover:text-merah-jcc text-broken-white px-6 py-2.5 rounded-full font-headline font-bold text-xs transition-all shadow-md">
                                Jelajahi Ruangan <span class="material-symbols-outlined text-sm">arrow_forward</span>
                            </a>
                        @endunless
                    </div>
                @endif
            </div>
        </div>

        <!-- 4. PANEL BAWAH -->
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-4 md:gap-6">

            <!-- KIRI -->
            <div class="lg:col-span-2 space-y-4 md:space-y-6">
                @if ($isAdmin)
                    <!-- Jadwal 7 hari ke depan -->
                    <div class="reveal bg-white border border-charcoal/10 rounded-[32px] p-6 shadow-sm flex flex-col" id="usage-chart">
                        <div class="flex items-center justify-between mb-5">
                            <div>
                                <h2 class="font-headline font-bold text-base text-charcoal">Jadwal 7 Hari ke Depan</h2>
                                <p class="font-body text-[11px] text-secondary">Acara disetujui per hari</p>
                            </div>
                            <span class="text-[10px] font-bold text-merah-jcc bg-merah-jcc/10 px-2.5 py-1 rounded-full">{{ $weekly['total'] }} acara</span>
                        </div>
                        <div class="flex items-end justify-between gap-2 h-40">
                            @foreach ($weekly['days'] as $i => $day)
                                <div class="flex-1 flex flex-col items-center gap-1.5 h-full justify-end" title="{{ $day['date'] }}: {{ $day['count'] }} acara">
                                    <span class="text-[9px] font-bold {{ $i === 0 ? 'text-merah-jcc' : 'text-charcoal/40' }}">{{ $day['count'] }}</span>
                                    <div class="w-full max-w-[28px] rounded-t-lg {{ $i === 0 ? 'bg-gradient-to-t from-merah-jcc to-rose-400' : 'bg-merah-jcc/40' }}"
                                        style="height: {{ max(4, $day['percent']) }}%"></div>
                                    <span class="text-[9px] font-bold text-charcoal/40 whitespace-nowrap">{{ $day['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Jadwal hari ini -->
                    <div class="reveal bg-white border border-charcoal/10 rounded-[32px] p-6 shadow-sm">
                        <h2 class="font-headline font-bold text-base text-charcoal">Pemakaian Ruang Hari Ini</h2>
                        <p class="font-body text-[11px] text-secondary mb-4">{{ $today->translatedFormat('d M Y') }}</p>
                        @forelse ($todaySchedule as $b)
                            <a href="{{ route('admin.peminjaman.show', $b->id_peminjaman_ruangan) }}" class="flex items-center gap-3 py-2.5 border-t border-charcoal/5 first:border-0 hover:text-merah-jcc">
                                <span class="text-[10px] font-mono font-bold text-charcoal/60 w-24 shrink-0">{{ $jam($b) }}</span>
                                <span class="min-w-0">
                                    <span class="block font-headline font-bold text-xs truncate">{{ $b->ruangan->nama_ruangan ?? '-' }}</span>
                                    <span class="block text-[11px] text-secondary truncate">{{ $b->nama_event }}</span>
                                </span>
                            </a>
                        @empty
                            <p class="text-xs text-secondary">Tidak ada ruangan yang dipakai hari ini.</p>
                        @endforelse
                    </div>

                    @if ($isJcc)
                        <!-- Menunggu verifikasi -->
                        <div class="reveal bg-white border border-charcoal/10 rounded-[32px] p-6 shadow-sm">
                            <div class="flex items-center justify-between mb-4">
                                <h2 class="font-headline font-bold text-base text-charcoal">Menunggu Verifikasi</h2>
                                <a href="{{ route('verifikasi-akun.index') }}" class="text-xs font-bold text-merah-jcc hover:underline">Lihat Semua</a>
                            </div>
                            @forelse ($pendingVerificationUsers as $u)
                                <a href="{{ route('verifikasi-akun.show', $u->id_user) }}" class="flex items-center justify-between gap-3 py-2.5 border-t border-charcoal/5 first:border-0 group">
                                    <span class="min-w-0">
                                        <span class="block font-headline font-bold text-xs text-charcoal group-hover:text-merah-jcc truncate">{{ $u->nama_user }}</span>
                                        <span class="block text-[11px] text-secondary">{{ ucfirst($u->user_role) }}</span>
                                    </span>
                                    <span class="text-[10px] font-bold text-merah-jcc bg-merah-jcc/10 px-3 py-1.5 rounded-full shrink-0">Tinjau</span>
                                </a>
                            @empty
                                <p class="text-xs text-secondary">Tidak ada pengajuan verifikasi kreator.</p>
                            @endforelse
                        </div>
                    @endif
                @else
                    @if ($isCreator)
                        @if ($me->verification_status === 'verified')
                            <a href="{{ route('karya.index') }}" class="reveal card-hover block bg-gradient-to-br from-merah-jcc to-rose-700 rounded-[32px] p-6 text-broken-white shadow-lg relative overflow-hidden group">
                                <div class="absolute -right-6 -bottom-6 opacity-20 group-hover:scale-110 group-hover:rotate-6 transition-transform duration-500">
                                    <span class="material-symbols-outlined text-9xl">palette</span>
                                </div>
                                <div class="relative z-10">
                                    <span class="inline-block bg-broken-white/15 border border-broken-white/20 text-[9px] font-bold uppercase tracking-widest px-2.5 py-1 rounded-full mb-3">Portofolio</span>
                                    <h3 class="font-headline font-bold text-xl mb-1">{{ $karyaCount }} Karya</h3>
                                    <p class="font-body text-xs text-broken-white/80 mb-4">
                                        @if ($karyaCount)
                                            Dilihat <strong class="text-broken-white">{{ number_format($karyaViews, 0, ',', '.') }} kali</strong>
                                            ({{ number_format($karyaViews7d, 0, ',', '.') }} dalam 7 hari terakhir).
                                        @else
                                            Belum ada karya. Unggah karya pertamamu agar tampil di halaman Karya JCC.
                                        @endif
                                    </p>
                                    <span class="inline-flex items-center gap-1 bg-broken-white text-merah-jcc px-5 py-2 rounded-full font-headline font-bold text-xs shadow-sm">Kelola Karya <span class="material-symbols-outlined text-sm">east</span></span>
                                </div>
                            </a>
                        @else
                            @php
                                $verif = [
                                    'not_requested' => ['Akun belum diverifikasi', 'Ajukan verifikasi agar bisa mengunggah karya ke halaman Karya JCC.', 'Ajukan Verifikasi'],
                                    'pending' => ['Verifikasi sedang ditinjau', 'Admin JCC sedang meninjau pengajuanmu. Kami akan mengabari setelah selesai.', 'Lihat Profil'],
                                    'rejected' => ['Pengajuan verifikasi ditolak', 'Perbarui data profilmu, lalu ajukan verifikasi kembali.', 'Perbarui Profil'],
                                ][$me->verification_status] ?? ['Status verifikasi', '', 'Lihat Profil'];
                            @endphp
                            <div class="reveal bg-white border border-amber-500/30 rounded-[32px] p-6 shadow-sm">
                                <div class="w-10 h-10 rounded-full bg-amber-500/10 flex items-center justify-center text-amber-600 mb-3">
                                    <span class="material-symbols-outlined">{{ $me->verification_status === 'pending' ? 'hourglass_top' : 'verified_user' }}</span>
                                </div>
                                <h3 class="font-headline font-bold text-sm text-charcoal">{{ $verif[0] }}</h3>
                                <p class="font-body text-xs text-secondary mt-1 mb-4">{{ $verif[1] }}</p>
                                <a href="{{ route('profil') }}" class="inline-flex items-center gap-1 text-merah-jcc font-headline font-bold text-xs hover:gap-2 transition-all">{{ $verif[2] }} <span class="material-symbols-outlined text-[14px]">east</span></a>
                            </div>
                        @endif
                    @endif

                    <a href="{{ route('jelajahi') }}" class="reveal card-hover block bg-white border border-charcoal/10 rounded-[32px] p-6 shadow-sm group">
                        <div class="w-9 h-9 rounded-full bg-merah-jcc/10 flex items-center justify-center text-merah-jcc mb-3">
                            <span class="material-symbols-outlined text-sm">explore</span>
                        </div>
                        <h3 class="font-headline font-bold text-sm text-charcoal">Jelajahi Ruangan</h3>
                        <p class="font-body text-xs text-secondary mt-1 mb-3">Lihat ruangan, fasilitas, dan jadwal yang masih tersedia.</p>
                        <span class="text-merah-jcc font-headline font-bold text-xs flex items-center gap-1 group-hover:gap-2 transition-all">Cari Ruangan <span class="material-symbols-outlined text-[14px]">east</span></span>
                    </a>

                    <a href="{{ route('karya.public') }}" class="reveal card-hover block bg-white border border-charcoal/10 rounded-[32px] p-6 shadow-sm group">
                        <div class="w-9 h-9 rounded-full bg-emerald-500/10 flex items-center justify-center text-emerald-600 mb-3">
                            <span class="material-symbols-outlined text-sm">auto_awesome</span>
                        </div>
                        <h3 class="font-headline font-bold text-sm text-charcoal">Karya Kreator Jember</h3>
                        <p class="font-body text-xs text-secondary mt-1 mb-3">Temukan karya terbaru dari talent, tenant, dan komunitas JCC.</p>
                        <span class="text-merah-jcc font-headline font-bold text-xs flex items-center gap-1 group-hover:gap-2 transition-all">Lihat Karya <span class="material-symbols-outlined text-[14px]">east</span></span>
                    </a>
                @endif
            </div>

            <!-- KANAN: booking terbaru -->
            <div class="reveal reveal-delay-1 lg:col-span-3 bg-white border border-charcoal/10 rounded-[32px] p-6 md:p-7 shadow-sm self-start">
                <div class="flex items-center justify-between mb-5 pb-4 border-b border-charcoal/5">
                    <div>
                        <h2 class="font-headline font-bold text-base text-charcoal">{{ $isAdmin ? 'Pemesanan Terbaru' : 'Booking Terbaru Saya' }}</h2>
                        <p class="font-body text-[11px] text-secondary">{{ $recentBookings->count() ? $recentBookings->count() . ' pemesanan terakhir' : 'Belum ada pemesanan' }}</p>
                    </div>
                    <a href="{{ route('riwayat-booking.index') }}" class="text-xs font-bold text-merah-jcc hover:underline">Lihat Semua</a>
                </div>

                @if ($recentBookings->isEmpty())
                    <div class="text-center py-10">
                        <span class="material-symbols-outlined text-4xl text-charcoal/20">event_note</span>
                        <p class="text-sm text-secondary mt-2">{{ $isAdmin ? 'Belum ada pemesanan masuk.' : 'Kamu belum pernah booking ruangan.' }}</p>
                        @unless ($isAdmin)
                            <a href="{{ route('jelajahi') }}" class="inline-block mt-3 text-xs font-bold text-merah-jcc hover:underline">Booking sekarang</a>
                        @endunless
                    </div>
                @else
                    <div class="space-y-1 relative">
                        <div class="absolute left-[19px] top-4 bottom-4 w-px bg-charcoal/10"></div>
                        @foreach ($recentBookings as $b)
                            @php [$label, $badge, $icon] = $statusBooking($b); @endphp
                            <a href="{{ $isAdmin ? route('admin.peminjaman.show', $b->id_peminjaman_ruangan) : route('riwayat-booking.detail', $b->id_peminjaman_ruangan) }}"
                                class="relative flex gap-4 p-2.5 rounded-2xl hover:bg-cream-dark/40 transition-colors group">
                                <div class="relative z-10 w-10 h-10 rounded-full bg-white border border-charcoal/10 flex items-center justify-center shrink-0 {{ \Illuminate\Support\Str::before($badge, ' ') }}">
                                    <span class="material-symbols-outlined text-lg">{{ $icon }}</span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <h4 class="font-headline font-bold text-sm text-charcoal group-hover:text-merah-jcc truncate">{{ $b->nama_event }}</h4>
                                        <span class="text-[9px] font-bold px-2 py-0.5 rounded-full {{ $badge }}">{{ $label }}</span>
                                    </div>
                                    <p class="font-body text-xs text-secondary mt-0.5 truncate">
                                        {{ $kode($b) }} · <strong>{{ $b->ruangan->nama_ruangan ?? '-' }}</strong>
                                        @if ($isAdmin) oleh {{ $b->user->nama_user ?? '-' }} @endif
                                    </p>
                                    <span class="text-[10px] font-bold text-secondary/60 mt-1 block">
                                        Acara {{ $tanggal($b->start_time) }} · diajukan {{ $b->created_at->locale('id')->diffForHumans() }}
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
