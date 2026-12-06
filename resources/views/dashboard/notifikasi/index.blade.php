@extends('dashboard.layouts.app')

@section('title', 'Notifikasi - JCC')

@section('dashboard-content')
    @php
        $tones = [
            'merah' => 'bg-merah-jcc/10 text-merah-jcc',
            'amber' => 'bg-amber-500/10 text-amber-600',
            'emerald' => 'bg-emerald-500/10 text-emerald-600',
            'charcoal' => 'bg-charcoal/5 text-charcoal',
        ];
        $unread = auth()->user()->unreadNotifications()->count();
    @endphp

    <div class="max-w-3xl mx-auto space-y-6 pb-12 w-full">
        <div class="reveal revealed flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <h1 class="font-headline text-3xl md:text-4xl font-extrabold text-charcoal tracking-tight">Notifikasi</h1>
                <p class="font-body text-secondary text-sm mt-2">
                    {{ $unread ? $unread . ' notifikasi belum dibaca.' : 'Semua notifikasi sudah dibaca.' }}
                </p>
            </div>
            @if ($unread)
                <form method="POST" action="{{ route('notifikasi.read-all') }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 bg-merah-jcc text-broken-white px-5 py-2.5 rounded-full font-headline font-bold text-xs shadow-lg shadow-merah-jcc/25 hover:bg-rose-700 transition-all">
                        <span class="material-symbols-outlined text-sm">done_all</span> Tandai semua dibaca
                    </button>
                </form>
            @endif
        </div>

        @if (session('success'))
            <div class="bg-emerald-500/10 text-emerald-700 text-xs font-bold px-4 py-3 rounded-2xl">{{ session('success') }}</div>
        @endif

        <div class="bg-white border border-charcoal/10 rounded-[32px] shadow-sm overflow-hidden divide-y divide-charcoal/5">
            @forelse ($notifications as $notif)
                <a href="{{ route('notifikasi.open', $notif->id) }}"
                    class="flex gap-4 px-6 py-4 hover:bg-cream-dark/40 transition-colors {{ $notif->read_at ? '' : 'bg-merah-jcc/[0.03]' }}">
                    <span class="w-10 h-10 rounded-full flex items-center justify-center shrink-0 {{ $tones[$notif->data['tone'] ?? 'merah'] ?? $tones['merah'] }}">
                        <span class="material-symbols-outlined text-lg">{{ $notif->data['icon'] ?? 'notifications' }}</span>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="font-headline font-bold text-sm text-charcoal flex items-center gap-2">
                            {{ $notif->data['title'] ?? 'Notifikasi' }}
                            @unless ($notif->read_at)
                                <span class="text-[9px] font-bold text-merah-jcc bg-merah-jcc/10 px-2 py-0.5 rounded-full">Baru</span>
                            @endunless
                        </p>
                        <p class="font-body text-xs text-secondary mt-0.5 break-words">{{ $notif->data['body'] ?? '' }}</p>
                        <p class="text-[10px] font-bold text-secondary/60 mt-1">{{ $notif->created_at->locale('id')->translatedFormat('d M Y, H:i') }} · {{ $notif->created_at->locale('id')->diffForHumans() }}</p>
                    </div>
                    <span class="material-symbols-outlined text-charcoal/30 self-center">chevron_right</span>
                </a>
            @empty
                <div class="px-6 py-16 text-center">
                    <span class="material-symbols-outlined text-5xl text-charcoal/20">notifications_off</span>
                    <p class="text-sm text-secondary mt-2">Belum ada notifikasi.</p>
                </div>
            @endforelse
        </div>

        {{ $notifications->links() }}
    </div>
@endsection
