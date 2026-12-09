{{-- Dropdown "Manajemen Karya" di sidebar, dipakai Admin JCC dan kreator terverifikasi. --}}
@php
    $karyaAktif = request()->is('dashboard/manajemen-karya*') || request()->is('dashboard/statistik-karya*');
@endphp
<div x-data="{ openKarya: {{ $karyaAktif ? 'true' : 'false' }} }">
    <button type="button" @click="openKarya = !openKarya" :aria-expanded="openKarya.toString()"
        class="nav-link w-full flex items-center justify-between gap-3 px-4 py-3 rounded-2xl transition-all {{ $karyaAktif ? 'bg-merah-jcc text-broken-white shadow-lg shadow-merah-jcc/25' : 'text-charcoal/70 hover:bg-charcoal/5 hover:text-merah-jcc' }}">
        <div class="flex items-center gap-3">
            <span class="material-symbols-outlined text-lg" {!! $karyaAktif ? 'style="font-variation-settings: \'FILL\' 1;"' : '' !!}>palette</span>
            <span class="sidebar-label flex-1 text-left">Manajemen Karya</span>
        </div>
        <span class="material-symbols-outlined text-sm transition-transform duration-200" :class="{'rotate-180': openKarya}">expand_more</span>
    </button>

    <!-- Sub-menu -->
    <div x-show="openKarya" x-collapse class="space-y-1 mt-1 ml-4 pl-4 border-l-2 border-charcoal/10">
        <a href="{{ route('karya.index') }}"
            class="flex items-center gap-2 px-3 py-2 rounded-xl transition-all text-[11px] {{ request()->is('dashboard/manajemen-karya*') ? 'text-merah-jcc font-bold' : 'text-charcoal/60 hover:text-merah-jcc' }}">
            <span class="material-symbols-outlined text-[14px]">collections</span>
            {{ $labelDaftar }}
        </a>
        <a href="{{ route('karya.statistik') }}"
            class="flex items-center gap-2 px-3 py-2 rounded-xl transition-all text-[11px] {{ request()->is('dashboard/statistik-karya*') ? 'text-merah-jcc font-bold' : 'text-charcoal/60 hover:text-merah-jcc' }}">
            <span class="material-symbols-outlined text-[14px]">insights</span>
            Statistik Karya
        </a>
    </div>
</div>
