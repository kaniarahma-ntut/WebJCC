@extends('layouts.app')

@section('title', 'Event & Workshop - Jember Creative Center')

@section('content')
    <!-- CSS Khusus Animasi & Tata Letak -->
    <style>
        .reveal {
            opacity: 0;
            transform: translateY(40px);
            transition: all 0.8s cubic-bezier(0.22, 1, 0.36, 1);
        }

        .reveal.revealed {
            opacity: 1;
            transform: translateY(0);
        }

        .reveal-delay-1 {
            transition-delay: 0.15s;
        }

        .reveal-delay-2 {
            transition-delay: 0.3s;
        }

        /* Badge Tanggal Melayang */
        .date-badge {
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15);
        }
    </style>

    <div class="bg-[#FBF9F6] min-h-screen pt-32 pb-24 font-body text-charcoal overflow-hidden">

        <!-- 1. HERO SECTION -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-16">
            <div
                class="reveal relative w-full h-[400px] md:h-[500px] rounded-[40px] md:rounded-[64px] overflow-hidden shadow-2xl shadow-charcoal/10 group">
                <!-- Background Image -->
                <img src="https://images.unsplash.com/photo-1540575467063-178a50c2df87?q=80&w=2000&auto=format&fit=crop"
                    class="absolute inset-0 w-full h-full object-cover scale-105 group-hover:scale-100 transition-transform duration-[2s] ease-out"
                    alt="Suasana Event JCC">

                <!-- Overlay Gradient -->
                <div class="absolute inset-0 bg-gradient-to-t from-charcoal/90 via-charcoal/50 to-transparent"></div>
                <div class="absolute inset-0 bg-gradient-to-r from-merah-jcc/40 to-transparent mix-blend-multiply"></div>

                <!-- Content -->
                <div class="absolute inset-0 p-8 md:p-16 flex flex-col justify-end text-center items-center">
                    <span
                        class="inline-block bg-white/20 backdrop-blur-md border border-white/30 text-broken-white px-5 py-2 rounded-full text-[10px] font-bold uppercase tracking-widest mb-6 shadow-lg">
                        Agenda Ekosistem
                    </span>
                    <h1
                        class="font-headline text-4xl md:text-5xl lg:text-7xl font-extrabold text-broken-white leading-[1.1] tracking-tight max-w-4xl">
                        Panggung Bagi Para <span
                            class="text-transparent bg-clip-text bg-gradient-to-r from-rose-300 to-merah-jcc">Kreator.</span>
                    </h1>
                    <p class="font-body text-broken-white/80 mt-6 text-sm md:text-lg max-w-2xl leading-relaxed">
                        Agenda publik yang digelar para kreator dan komunitas di Jember Creative Center. Cek kalendernya,
                        temukan acara yang cocok, dan datang langsung.
                    </p>
                </div>
            </div>
        </section>

        @php
            $tgl = fn ($d) => $d->copy()->locale('id');
            $jam = fn ($e) => $e->start_time->format('H:i') . ' - ' . $e->end_time->format('H:i') . ' WIB';
            $placeholder = 'https://images.unsplash.com/photo-1540575467063-178a50c2df87?q=80&w=1200&auto=format&fit=crop';
            $prevMonth = $bulan->copy()->subMonth()->format('Y-m');
            $nextMonth = $bulan->copy()->addMonth()->format('Y-m');
        @endphp

        <!-- 2. SOROTAN: acara terdekat -->
        @if ($featured)
            <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-20">
                <a href="{{ route('event.show', $featured->id_peminjaman_ruangan) }}"
                    class="reveal reveal-delay-1 bg-charcoal rounded-[40px] md:rounded-[48px] overflow-hidden shadow-2xl relative flex flex-col lg:flex-row items-center border border-charcoal/10 group">
                    <div class="absolute top-0 right-0 w-96 h-96 bg-merah-jcc/20 rounded-full blur-3xl -translate-y-1/2 translate-x-1/3"></div>

                    <div class="w-full lg:w-1/2 h-[300px] lg:h-[450px] relative overflow-hidden">
                        <img src="{{ $featured->posterUrl() ?? $placeholder }}"
                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" alt="{{ $featured->nama_event }}">
                        <div class="absolute inset-0 bg-gradient-to-r from-transparent to-charcoal hidden lg:block"></div>
                        <div class="absolute inset-0 bg-gradient-to-t from-charcoal to-transparent lg:hidden"></div>
                        <div class="absolute top-6 left-6 bg-merah-jcc text-white px-4 py-1.5 rounded-full text-[10px] font-bold uppercase tracking-widest shadow-lg flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
                            {{ $featured->eventPhase() === 'ongoing' ? 'Sedang Berlangsung' : 'Acara Terdekat' }}
                        </div>
                    </div>

                    <div class="w-full lg:w-1/2 p-8 md:p-12 relative z-10 min-w-0">
                        <div class="flex items-center gap-3 text-merah-jcc mb-4 font-headline font-bold text-xs uppercase tracking-widest">
                            <span class="material-symbols-outlined text-lg">calendar_month</span>
                            {{ $tgl($featured->start_time)->translatedFormat('l, d F Y') }} · {{ $jam($featured) }}
                        </div>
                        <h2 class="font-headline text-3xl md:text-5xl font-extrabold text-broken-white leading-tight mb-4 [overflow-wrap:anywhere]">
                            {{ $featured->nama_event }}
                        </h2>
                        <p class="text-broken-white/70 text-sm md:text-base mb-3 max-w-lg line-clamp-3 [overflow-wrap:anywhere]">
                            {{ $featured->deskripsi_event ?: 'Diselenggarakan oleh ' . ($featured->user->nama_user ?? 'kreator JCC') . ' di ' . ($featured->ruangan->nama_ruangan ?? 'JCC') . '.' }}
                        </p>
                        <p class="text-broken-white/60 text-xs mb-8 flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-sm">location_on</span> {{ $featured->ruangan->nama_ruangan ?? 'Jember Creative Center' }}
                        </p>
                        <span class="inline-flex items-center gap-2 bg-merah-jcc group-hover:bg-white group-hover:text-merah-jcc text-white px-8 py-3.5 rounded-full font-headline font-bold text-sm transition-all shadow-lg shadow-merah-jcc/30">
                            Lihat Detail Acara <span class="material-symbols-outlined text-base">arrow_forward</span>
                        </span>
                    </div>
                </a>
            </section>
        @endif

        <!-- 3. KALENDER ACARA -->
        <section id="kalender" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-20 scroll-mt-28">
            <div class="reveal flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
                <div>
                    <span class="text-[10px] font-bold uppercase tracking-widest text-merah-jcc">Kalender Acara</span>
                    <h2 class="font-headline text-3xl md:text-4xl font-extrabold text-charcoal">{{ $tgl($bulan)->translatedFormat('F Y') }}</h2>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('event.index', ['bulan' => $prevMonth]) }}#kalender" aria-label="Bulan sebelumnya"
                        class="w-10 h-10 rounded-full flex items-center justify-center bg-white border border-charcoal/10 hover:border-merah-jcc hover:text-merah-jcc transition-colors">
                        <span class="material-symbols-outlined">chevron_left</span>
                    </a>
                    @unless ($bulan->isSameMonth(now()))
                        <a href="{{ route('event.index') }}#kalender" class="px-4 h-10 rounded-full flex items-center bg-white border border-charcoal/10 text-xs font-bold hover:border-merah-jcc hover:text-merah-jcc transition-colors">Bulan ini</a>
                    @endunless
                    <a href="{{ route('event.index', ['bulan' => $nextMonth]) }}#kalender" aria-label="Bulan berikutnya"
                        class="w-10 h-10 rounded-full flex items-center justify-center bg-white border border-charcoal/10 hover:border-merah-jcc hover:text-merah-jcc transition-colors">
                        <span class="material-symbols-outlined">chevron_right</span>
                    </a>
                </div>
            </div>

            <div class="reveal grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                <!-- Grid kalender -->
                <div class="lg:col-span-2 bg-white border border-charcoal/10 rounded-[32px] p-4 md:p-6 shadow-sm">
                    <div class="grid grid-cols-7 text-center text-[10px] font-bold uppercase tracking-widest text-secondary mb-2">
                        @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $hari)
                            <div class="py-2">{{ $hari }}</div>
                        @endforeach
                    </div>
                    <div class="grid grid-cols-7 gap-1 md:gap-1.5">
                        @foreach ($weeks as $week)
                            @foreach ($week as $cell)
                                @php $count = $cell['events']->count(); @endphp
                                <button type="button"
                                    class="cal-day relative min-h-[56px] md:min-h-[88px] rounded-xl md:rounded-2xl p-1.5 md:p-2 text-left flex flex-col transition-colors border
                                        {{ $cell['inMonth'] ? 'bg-[#FBF9F6] border-transparent' : 'bg-transparent border-transparent opacity-40' }}
                                        {{ $count ? 'hover:border-merah-jcc/40 cursor-pointer' : 'cursor-default' }}"
                                    data-date="{{ $cell['date']->toDateString() }}"
                                    data-label="{{ $tgl($cell['date'])->translatedFormat('l, d F Y') }}"
                                    @disabled(! $count)>
                                    <span class="text-xs md:text-sm font-headline font-bold {{ $cell['isToday'] ? 'w-6 h-6 md:w-7 md:h-7 rounded-full bg-merah-jcc text-white flex items-center justify-center' : 'text-charcoal' }}">
                                        {{ $cell['date']->day }}
                                    </span>
                                    @if ($count)
                                        {{-- Layar kecil: titik. Layar besar: judul singkat. --}}
                                        <span class="md:hidden mt-auto flex gap-0.5">
                                            @for ($i = 0; $i < min($count, 3); $i++)
                                                <span class="w-1.5 h-1.5 rounded-full bg-merah-jcc"></span>
                                            @endfor
                                        </span>
                                        <span class="hidden md:flex flex-col gap-1 mt-1 min-w-0 w-full">
                                            @foreach ($cell['events']->take(2) as $e)
                                                <span class="truncate text-[10px] font-bold bg-merah-jcc/10 text-merah-jcc rounded-md px-1.5 py-0.5">{{ $e->nama_event }}</span>
                                            @endforeach
                                            @if ($count > 2)
                                                <span class="text-[10px] font-bold text-secondary">+{{ $count - 2 }} lagi</span>
                                            @endif
                                        </span>
                                    @endif
                                </button>
                            @endforeach
                        @endforeach
                    </div>
                </div>

                <!-- Daftar acara bulan / tanggal terpilih -->
                <div class="bg-white border border-charcoal/10 rounded-[32px] p-6 shadow-sm lg:sticky lg:top-28">
                    <div class="flex items-center justify-between gap-2 mb-4">
                        <div class="min-w-0">
                            <p class="text-[10px] font-bold uppercase tracking-widest text-secondary">Agenda</p>
                            <h3 id="agenda-title" class="font-headline font-bold text-base text-charcoal truncate">Sepanjang {{ $tgl($bulan)->translatedFormat('F') }}</h3>
                        </div>
                        <button type="button" id="agenda-reset" class="hidden text-[11px] font-bold text-merah-jcc hover:underline shrink-0">Semua</button>
                    </div>
                    <div id="agenda-list" class="space-y-2 max-h-[420px] overflow-y-auto no-scrollbar">
                        @forelse ($monthEvents as $e)
                            <a href="{{ route('event.show', $e->id_peminjaman_ruangan) }}" data-date="{{ $e->start_time->toDateString() }}"
                                class="agenda-item flex gap-3 p-2.5 rounded-2xl hover:bg-[#FBF9F6] transition-colors group">
                                <span class="w-12 shrink-0 text-center bg-merah-jcc/10 rounded-xl py-1.5">
                                    <span class="block font-headline font-extrabold text-lg text-merah-jcc leading-none">{{ $e->start_time->format('d') }}</span>
                                    <span class="block text-[9px] font-bold uppercase text-merah-jcc/80">{{ $tgl($e->start_time)->translatedFormat('M') }}</span>
                                </span>
                                <span class="min-w-0">
                                    <span class="block font-headline font-bold text-sm text-charcoal group-hover:text-merah-jcc truncate">{{ $e->nama_event }}</span>
                                    <span class="block text-[11px] text-secondary truncate">{{ $jam($e) }} · {{ $e->ruangan->nama_ruangan ?? '-' }}</span>
                                </span>
                            </a>
                        @empty
                            <div class="text-center py-10">
                                <span class="material-symbols-outlined text-4xl text-charcoal/20">event_busy</span>
                                <p class="text-xs text-secondary mt-2">Belum ada acara publik di bulan ini.</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>

        <!-- 4. ACARA MENDATANG -->
        <section id="mendatang" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 scroll-mt-28">
            <form method="GET" action="{{ route('event.index') }}#mendatang"
                class="reveal bg-white/90 backdrop-blur-xl border border-charcoal/10 rounded-[32px] p-3 md:p-5 shadow-lg shadow-charcoal/5 flex flex-col lg:flex-row gap-3 items-center justify-between mb-10">
                <h2 class="font-headline font-extrabold text-xl text-charcoal px-2 self-start lg:self-center">Acara Mendatang</h2>
                <div class="flex flex-col sm:flex-row gap-3 w-full lg:w-auto">
                    @if ($ruangans->isNotEmpty())
                        <select name="ruangan" onchange="this.form.submit()"
                            class="bg-[#FBF9F6] border border-charcoal/10 rounded-full py-2.5 pl-5 pr-10 text-sm font-headline font-medium text-charcoal focus:border-merah-jcc/40 focus:ring-0">
                            <option value="">Semua ruangan</option>
                            @foreach ($ruangans as $r)
                                <option value="{{ $r->id_ruangan }}" @selected($ruanganId === $r->id_ruangan)>{{ $r->nama_ruangan }}</option>
                            @endforeach
                        </select>
                    @endif
                    <div class="relative w-full sm:w-72 group">
                        <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama acara..."
                            class="w-full bg-[#FBF9F6] border border-charcoal/10 focus:border-merah-jcc/40 focus:bg-white rounded-full py-2.5 pl-5 pr-10 text-sm font-headline font-medium text-charcoal placeholder:text-charcoal/40 transition-all outline-none focus:ring-0">
                        <button type="submit" aria-label="Cari" class="absolute inset-y-0 right-0 pr-4 flex items-center text-charcoal/40 group-focus-within:text-merah-jcc">
                            <span class="material-symbols-outlined text-lg">search</span>
                        </button>
                    </div>
                </div>
            </form>

            @if ($upcoming->isEmpty())
                <div class="flex flex-col items-center justify-center py-16 text-center">
                    <div class="w-24 h-24 bg-charcoal/5 rounded-full flex items-center justify-center text-charcoal/20 mb-6">
                        <span class="material-symbols-outlined text-5xl">event_busy</span>
                    </div>
                    @if ($q !== '' || $ruanganId)
                        <h3 class="font-headline font-extrabold text-2xl text-charcoal mb-2">Acara Tidak Ditemukan</h3>
                        <p class="font-body text-secondary text-sm max-w-md">Tidak ada acara yang cocok dengan pencarianmu.</p>
                        <a href="{{ route('event.index') }}#mendatang" class="mt-6 border border-charcoal/20 text-charcoal hover:bg-charcoal hover:text-white px-8 py-3 rounded-full font-headline font-bold text-xs transition-colors">Reset Pencarian</a>
                    @else
                        <h3 class="font-headline font-extrabold text-2xl text-charcoal mb-2">Belum Ada Acara Mendatang</h3>
                        <p class="font-body text-secondary text-sm max-w-md">Acara publik yang sudah disetujui akan muncul di sini. Punya rencana acara? Booking ruangannya sekarang.</p>
                    @endif
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-12 pt-2">
                    @foreach ($upcoming as $e)
                        @include('partials.event-card', ['e' => $e])
                    @endforeach
                </div>

                @if ($upcoming->hasPages())
                    <div class="mt-12">{{ $upcoming->fragment('mendatang')->links() }}</div>
                @endif
            @endif
        </section>

        <!-- 5. ARSIP -->
        @if ($past->isNotEmpty())
            <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-24">
                <div class="reveal mb-8">
                    <span class="text-[10px] font-bold uppercase tracking-widest text-merah-jcc">Arsip</span>
                    <h2 class="font-headline text-3xl font-extrabold text-charcoal">Acara yang Sudah Terlaksana</h2>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-12">
                    @foreach ($past as $e)
                        @include('partials.event-card', ['e' => $e, 'muted' => true])
                    @endforeach
                </div>
            </section>
        @endif

        <!-- 5. CTA HOST EVENT -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-24">
            <div
                class="reveal bg-gradient-to-br from-merah-jcc/10 to-rose-700/5 rounded-[40px] md:rounded-[64px] p-10 md:p-16 border border-merah-jcc/20 relative overflow-hidden flex flex-col md:flex-row items-center justify-between gap-10 shadow-xl">
                <!-- Aksen Lingkaran -->
                <div class="absolute -left-10 -top-10 w-40 h-40 bg-merah-jcc/10 rounded-full blur-2xl"></div>

                <div class="relative z-10 max-w-xl">
                    <span
                        class="inline-block bg-white text-merah-jcc px-4 py-1.5 rounded-full text-[10px] font-bold uppercase tracking-widest shadow-sm mb-4">
                        Menjadi Penyelenggara
                    </span>
                    <h2 class="font-headline text-3xl md:text-5xl font-extrabold text-charcoal leading-tight mb-4">
                        Punya Agenda Sendiri? <br>Gelar Event Anda di JCC.
                    </h2>
                    <p class="font-body text-secondary text-sm md:text-base">
                        Booking ruangan di JCC dan pilih jenis kegiatan "Public". Setelah disetujui admin, acaramu otomatis
                        tampil di kalender ini.
                    </p>
                </div>

                <div class="relative z-10 shrink-0 w-full md:w-auto">
                    <a href="{{ route('jelajahi') }}"
                        class="block text-center bg-merah-jcc hover:bg-rose-700 text-broken-white px-10 py-4 rounded-full font-headline font-bold text-sm transition-transform hover:scale-105 shadow-xl shadow-merah-jcc/30">
                        Booking Ruang Sekarang
                    </a>
                </div>
            </div>
        </section>

    </div>

    <!-- Script Animasi & Kalender -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) entry.target.classList.add('revealed');
                });
            }, { threshold: 0.1, rootMargin: "0px 0px -50px 0px" });
            document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

            // Klik tanggal di kalender → saring daftar agenda ke tanggal itu.
            const title = document.getElementById('agenda-title');
            const reset = document.getElementById('agenda-reset');
            const defaultTitle = title.textContent;
            const items = document.querySelectorAll('.agenda-item');
            const days = document.querySelectorAll('.cal-day');

            const filter = (date, label) => {
                items.forEach(i => i.classList.toggle('hidden', date && i.dataset.date !== date));
                days.forEach(d => d.classList.toggle('ring-2', d.dataset.date === date));
                days.forEach(d => d.classList.toggle('ring-merah-jcc', d.dataset.date === date));
                title.textContent = date ? label : defaultTitle;
                reset.classList.toggle('hidden', !date);
            };

            days.forEach(d => d.addEventListener('click', () => {
                if (d.disabled) return;
                filter(d.dataset.date, d.dataset.label);
                if (window.innerWidth < 1024) document.getElementById('agenda-list').scrollIntoView({ behavior: 'smooth', block: 'center' });
            }));
            reset.addEventListener('click', () => filter(null));
        });
    </script>
@endsection
