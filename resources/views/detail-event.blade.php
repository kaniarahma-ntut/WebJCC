@extends('layouts.app')

@section('title', $event->nama_event . ' - Event JCC')

@section('content')
    @php
        $start = $event->start_time->copy()->locale('id');
        $phase = $event->eventPhase();
        $poster = $event->posterUrl();
        $ruang = $event->ruangan;
        $shareText = $event->nama_event . ' — ' . $start->translatedFormat('l, d F Y') . ' di ' . ($ruang->nama_ruangan ?? 'Jember Creative Center') . '. ' . route('event.show', $event->id_peminjaman_ruangan);
    @endphp

    <style>
        .reveal { opacity: 0; transform: translateY(30px); transition: all 0.8s cubic-bezier(0.22, 1, 0.36, 1); }
        .reveal.revealed { opacity: 1; transform: translateY(0); }
        .reveal-delay-1 { transition-delay: 0.15s; }
    </style>

    <div class="bg-[#FBF9F6] min-h-screen pt-32 pb-24 font-body text-charcoal">

        <!-- 1. HERO -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-12">
            <a href="{{ route('event.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-secondary hover:text-merah-jcc transition-colors mb-4">
                <span class="material-symbols-outlined text-sm">arrow_back</span> Semua Event
            </a>

            <div class="reveal revealed relative w-full min-h-[380px] md:min-h-[460px] rounded-[40px] md:rounded-[56px] overflow-hidden shadow-2xl shadow-charcoal/10 bg-charcoal">
                @if ($poster)
                    <img src="{{ $poster }}" class="absolute inset-0 w-full h-full object-cover opacity-60" alt="{{ $event->nama_event }}">
                @else
                    <div class="absolute inset-0 bg-gradient-to-br from-merah-jcc via-rose-800 to-charcoal"></div>
                @endif
                <div class="absolute inset-0 bg-gradient-to-t from-charcoal via-charcoal/60 to-transparent"></div>

                <div class="absolute top-6 left-6 md:top-8 md:left-8 flex flex-wrap gap-2">
                    @if ($phase === 'ongoing')
                        <span class="bg-emerald-500 text-white px-4 py-1.5 rounded-full text-[10px] font-bold uppercase tracking-widest flex items-center gap-1.5"><span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span> Sedang Berlangsung</span>
                    @elseif ($phase === 'past')
                        <span class="bg-charcoal/80 text-white px-4 py-1.5 rounded-full text-[10px] font-bold uppercase tracking-widest">Acara Telah Selesai</span>
                    @else
                        <span class="bg-white/20 backdrop-blur-md border border-white/30 text-white px-4 py-1.5 rounded-full text-[10px] font-bold uppercase tracking-widest">Acara Publik</span>
                    @endif
                </div>

                <div class="relative z-10 h-full min-h-[380px] md:min-h-[460px] p-6 md:p-12 flex flex-col md:flex-row md:items-end justify-end md:justify-between gap-6">
                    <div class="max-w-3xl min-w-0">
                        <h1 class="font-headline text-3xl md:text-5xl lg:text-6xl font-extrabold text-broken-white leading-[1.1] tracking-tight [overflow-wrap:anywhere]">
                            {{ $event->nama_event }}
                        </h1>
                        <p class="text-broken-white/80 mt-4 text-sm md:text-base">
                            Diselenggarakan oleh <strong class="text-white">{{ $event->user->nama_user ?? 'Kreator JCC' }}</strong>
                        </p>
                    </div>
                    <div class="bg-white rounded-3xl p-4 text-center min-w-[96px] shrink-0 self-start md:self-auto shadow-xl">
                        <span class="block font-headline font-extrabold text-4xl text-merah-jcc leading-none">{{ $start->format('d') }}</span>
                        <span class="block font-headline font-bold text-xs text-charcoal uppercase tracking-widest mt-1">{{ $start->translatedFormat('M Y') }}</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- 2. KONTEN -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                <div class="lg:col-span-8 space-y-8 min-w-0">
                    <div class="reveal revealed bg-white border border-charcoal/10 rounded-[32px] p-6 md:p-10 shadow-sm">
                        <h2 class="font-headline font-extrabold text-2xl text-charcoal mb-4">Tentang Acara Ini</h2>
                        @if ($event->deskripsi_event)
                            <p class="text-sm md:text-base text-charcoal/80 leading-relaxed whitespace-pre-line [overflow-wrap:anywhere]">{{ $event->deskripsi_event }}</p>
                        @else
                            <p class="text-sm md:text-base text-secondary leading-relaxed">
                                Penyelenggara belum menambahkan deskripsi. Informasi lengkap acara bisa ditanyakan langsung kepada penyelenggara
                                @if ($event->link) melalui tautan acara di samping @endif.
                            </p>
                        @endif
                    </div>

                    @if ($ruang)
                        <div class="reveal revealed bg-white border border-charcoal/10 rounded-[32px] overflow-hidden shadow-sm flex flex-col md:flex-row">
                            @if ($ruang->gambar_ruangan)
                                <img src="{{ asset('storage/' . $ruang->gambar_ruangan) }}" class="w-full md:w-64 h-48 md:h-auto object-cover" alt="{{ $ruang->nama_ruangan }}">
                            @endif
                            <div class="p-6 md:p-8 min-w-0">
                                <span class="text-[10px] font-bold uppercase tracking-widest text-merah-jcc">Lokasi</span>
                                <h3 class="font-headline font-extrabold text-xl text-charcoal mt-1">{{ $ruang->nama_ruangan }}</h3>
                                <p class="text-sm text-secondary mt-1">Jember Creative Center{{ $ruang->lokasi_ruangan ? ' · ' . $ruang->lokasi_ruangan : '' }}</p>
                                <div class="flex flex-wrap gap-2 mt-4 text-xs font-bold text-charcoal">
                                    @if ($ruang->kapasitas_ruangan)
                                        <span class="bg-[#FBF9F6] px-3 py-1.5 rounded-full flex items-center gap-1"><span class="material-symbols-outlined text-sm">group</span> Kapasitas {{ $ruang->kapasitas_ruangan }} orang</span>
                                    @endif
                                    @if ($ruang->luas_ruangan)
                                        <span class="bg-[#FBF9F6] px-3 py-1.5 rounded-full flex items-center gap-1"><span class="material-symbols-outlined text-sm">square_foot</span> {{ $ruang->luas_ruangan }} m²</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    @if (config('jcc.maps_embed'))
                        <div class="reveal revealed rounded-[32px] overflow-hidden border border-charcoal/10 shadow-sm h-72">
                            <iframe src="{{ config('jcc.maps_embed') }}" class="w-full h-full" style="border:0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta lokasi JCC"></iframe>
                        </div>
                    @endif
                </div>

                <!-- Kartu info (sticky) -->
                <aside class="lg:col-span-4 lg:sticky lg:top-28 space-y-4">
                    <div class="reveal revealed reveal-delay-1 bg-white border border-charcoal/10 rounded-[32px] p-6 shadow-lg space-y-5">
                        <div class="flex gap-3">
                            <span class="w-10 h-10 rounded-2xl bg-merah-jcc/10 text-merah-jcc flex items-center justify-center shrink-0"><span class="material-symbols-outlined">calendar_month</span></span>
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-widest text-secondary">Tanggal</p>
                                <p class="font-headline font-bold text-sm text-charcoal">{{ $start->translatedFormat('l, d F Y') }}</p>
                            </div>
                        </div>
                        <div class="flex gap-3">
                            <span class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-600 flex items-center justify-center shrink-0"><span class="material-symbols-outlined">schedule</span></span>
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-widest text-secondary">Waktu</p>
                                <p class="font-headline font-bold text-sm text-charcoal">{{ $event->start_time->format('H:i') }} - {{ $event->end_time->format('H:i') }} WIB</p>
                            </div>
                        </div>
                        <div class="flex gap-3">
                            <span class="w-10 h-10 rounded-2xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center shrink-0"><span class="material-symbols-outlined">groups</span></span>
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-widest text-secondary">Perkiraan Peserta</p>
                                <p class="font-headline font-bold text-sm text-charcoal">{{ $event->kapasitas }} orang</p>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-charcoal/10 space-y-2.5">
                            @if ($event->link && $phase !== 'past')
                                <a href="{{ $event->link }}" target="_blank" rel="noopener nofollow"
                                    class="w-full flex items-center justify-center gap-2 bg-merah-jcc hover:bg-rose-700 text-white py-3.5 rounded-full font-headline font-bold text-sm transition-colors shadow-lg shadow-merah-jcc/25">
                                    Daftar / Info Lengkap <span class="material-symbols-outlined text-base">open_in_new</span>
                                </a>
                            @endif
                            @if ($phase !== 'past')
                                <a href="{{ $event->googleCalendarUrl() }}" target="_blank" rel="noopener"
                                    class="w-full flex items-center justify-center gap-2 bg-charcoal hover:bg-charcoal/90 text-white py-3 rounded-full font-headline font-bold text-xs transition-colors">
                                    <span class="material-symbols-outlined text-base">event</span> Tambah ke Google Calendar
                                </a>
                            @endif
                            <a href="https://wa.me/?text={{ rawurlencode($shareText) }}" target="_blank" rel="noopener"
                                class="w-full flex items-center justify-center gap-2 border border-charcoal/15 hover:border-emerald-500 hover:text-emerald-600 text-charcoal py-3 rounded-full font-headline font-bold text-xs transition-colors">
                                <span class="material-symbols-outlined text-base">share</span> Bagikan ke WhatsApp
                            </a>
                        </div>
                        <p class="text-[10px] text-secondary text-center">Acara ini diselenggarakan oleh pihak penyelenggara, bukan oleh JCC.</p>
                    </div>
                </aside>
            </div>
        </section>

        <!-- 3. ACARA LAINNYA -->
        @if ($lainnya->isNotEmpty())
            <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-24">
                <div class="flex items-end justify-between gap-4 mb-8">
                    <h2 class="font-headline text-3xl font-extrabold text-charcoal">Acara Lainnya</h2>
                    <a href="{{ route('event.index') }}#kalender" class="text-sm font-bold text-merah-jcc hover:underline shrink-0">Lihat kalender</a>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-x-6 gap-y-12">
                    @foreach ($lainnya as $e)
                        @include('partials.event-card', ['e' => $e])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
