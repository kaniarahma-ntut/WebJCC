@php
    $muted = $muted ?? false;
    $phase = $e->eventPhase();
    $start = $e->start_time->copy()->locale('id');
@endphp
<a href="{{ route('event.show', $e->id_peminjaman_ruangan) }}" class="event-card group cursor-pointer min-w-0 {{ $muted ? 'opacity-80 hover:opacity-100' : '' }}">
    <div class="relative w-full h-[260px] rounded-[32px] overflow-hidden shadow-sm mb-6 bg-charcoal/5">
        @if ($e->posterUrl())
            <img src="{{ $e->posterUrl() }}" loading="lazy"
                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700 {{ $muted ? 'grayscale group-hover:grayscale-0' : '' }}"
                alt="{{ $e->nama_event }}">
        @else
            <div class="w-full h-full bg-gradient-to-br from-merah-jcc to-rose-800 flex items-center justify-center p-8">
                <span class="font-headline font-extrabold text-2xl text-white/90 text-center line-clamp-3 [overflow-wrap:anywhere]">{{ $e->nama_event }}</span>
            </div>
        @endif

        <div class="date-badge absolute -bottom-6 right-6 bg-white rounded-2xl p-3 text-center min-w-[70px] border border-charcoal/5 group-hover:-translate-y-2 transition-transform duration-300">
            <span class="block font-headline font-extrabold text-2xl {{ $muted ? 'text-charcoal' : 'text-merah-jcc' }} leading-none">{{ $start->format('d') }}</span>
            <span class="block font-headline font-bold text-[10px] text-charcoal uppercase tracking-widest mt-1">{{ $start->translatedFormat('M') }}</span>
        </div>

        @if ($phase === 'ongoing')
            <div class="absolute top-4 left-4 bg-emerald-500 text-white px-3 py-1.5 rounded-full text-[10px] font-bold uppercase tracking-widest shadow-sm flex items-center gap-1.5">
                <span class="w-1.5 h-1.5 rounded-full bg-white animate-pulse"></span> Berlangsung
            </div>
        @elseif ($phase === 'past')
            <div class="absolute top-4 left-4 bg-charcoal/80 text-white px-3 py-1.5 rounded-full text-[10px] font-bold uppercase tracking-widest shadow-sm">Selesai</div>
        @elseif ($start->isToday())
            <div class="absolute top-4 left-4 bg-merah-jcc text-white px-3 py-1.5 rounded-full text-[10px] font-bold uppercase tracking-widest shadow-sm">Hari Ini</div>
        @endif
    </div>
    <div class="px-2">
        <div class="flex items-center gap-2 text-xs font-bold text-secondary mb-2">
            <span class="material-symbols-outlined text-[16px] text-amber-500">schedule</span>
            {{ $start->translatedFormat('l') }}, {{ $e->start_time->format('H:i') }} - {{ $e->end_time->format('H:i') }} WIB
        </div>
        <h3 class="font-headline font-extrabold text-xl text-charcoal mb-2 group-hover:text-merah-jcc transition-colors leading-tight line-clamp-2 [overflow-wrap:anywhere]">{{ $e->nama_event }}</h3>
        <p class="font-body text-sm text-secondary line-clamp-2 mb-4 [overflow-wrap:anywhere]">
            {{ $e->deskripsi_event ?: 'Oleh ' . ($e->user->nama_user ?? 'kreator JCC') . '.' }}
        </p>
        <div class="flex items-center justify-between gap-3">
            <span class="text-xs font-bold text-secondary truncate">Oleh {{ $e->user->nama_user ?? '-' }}</span>
            <span class="text-xs font-bold text-charcoal flex items-center gap-1 shrink-0">
                <span class="material-symbols-outlined text-[16px]">location_on</span> {{ $e->ruangan->nama_ruangan ?? 'JCC' }}
            </span>
        </div>
    </div>
</a>
