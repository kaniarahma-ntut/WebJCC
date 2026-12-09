@extends('dashboard.layouts.app')

@section('title', 'Manajemen Karya - JCC')

@section('dashboard-content')
    <div class="max-w-6xl mx-auto space-y-6 md:space-y-8 pb-12 w-full">

        <!-- HEADER SECTION -->
        <div class="reveal revealed flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <h1 class="font-headline text-3xl md:text-4xl font-extrabold text-charcoal tracking-tight">
                    {{ $isAdmin ? 'Semua Karya Kreator' : 'Manajemen Karya' }}
                </h1>
                <p class="font-body text-secondary text-sm md:text-base mt-2 max-w-2xl">
                    {{ $isAdmin ? 'Pantau dan kelola seluruh portofolio karya: tambah, ubah, atau hapus karya siapa pun.' : 'Kelola portofolio karya Anda — pilih untuk melihat detail, atau tambah karya baru.' }}
                </p>
            </div>
            
            <div class="flex flex-wrap gap-2 shrink-0">
            <a href="{{ route('karya.statistik') }}"
                class="inline-flex items-center justify-center gap-2 border border-charcoal/10 bg-white text-charcoal px-5 py-2.5 rounded-full font-headline font-bold text-xs hover:border-merah-jcc hover:text-merah-jcc transition-all">
                <span class="material-symbols-outlined text-sm">insights</span> Lihat Statistik
            </a>
            <a href="{{ route('karya.create') }}"
                class="inline-flex items-center justify-center gap-2 bg-merah-jcc text-broken-white px-5 py-2.5 rounded-full font-headline font-bold text-xs shadow-lg shadow-merah-jcc/25 hover:bg-rose-700 transition-all shrink-0">
                <span class="material-symbols-outlined text-sm">add</span> Tambah Karya
            </a>
            </div>
        </div>

        <!-- STATISTIK PENAYANGAN -->
        @if ($karyas->isNotEmpty())
            <div class="reveal revealed grid grid-cols-3 gap-3 md:gap-4 max-w-2xl">
                <div class="bg-white border border-charcoal/10 rounded-[20px] p-4 shadow-sm">
                    <p class="text-[10px] font-bold text-secondary uppercase tracking-wider">Karya</p>
                    <p class="font-headline font-extrabold text-2xl text-charcoal">{{ $karyas->count() }}</p>
                </div>
                <div class="bg-white border border-charcoal/10 rounded-[20px] p-4 shadow-sm">
                    <p class="text-[10px] font-bold text-secondary uppercase tracking-wider">Total Dilihat</p>
                    <p class="font-headline font-extrabold text-2xl text-charcoal">{{ number_format($karyas->sum('views_count'), 0, ',', '.') }}</p>
                </div>
                <div class="bg-white border border-charcoal/10 rounded-[20px] p-4 shadow-sm">
                    <p class="text-[10px] font-bold text-secondary uppercase tracking-wider">7 Hari Terakhir</p>
                    <p class="font-headline font-extrabold text-2xl text-merah-jcc">{{ number_format($karyas->sum('views_7d'), 0, ',', '.') }}</p>
                </div>
            </div>
            <p class="text-[11px] text-secondary -mt-3 md:-mt-5">Penayangan dihitung saat pengunjung membuka karya di halaman <a href="{{ route('karya.public') }}" class="font-bold text-merah-jcc hover:underline" target="_blank">/karya</a>, maksimal sekali per pengunjung per hari. Kunjungan pemilik karya sendiri tidak dihitung.</p>
        @endif

        <!-- SEARCH -->
        <div class="reveal reveal-delay-1 relative max-w-md">
            <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-charcoal/50 text-lg">search</span>
            <input type="text" id="karya-search" placeholder="Cari judul karya..."
                class="w-full bg-white border border-charcoal/10 rounded-full pl-11 pr-5 py-2.5 text-xs text-charcoal placeholder-charcoal/50 focus:outline-none focus:border-merah-jcc focus:ring-1 focus:ring-merah-jcc transition-all shadow-sm" />
        </div>

        <!-- MASTER-DETAIL -->
        @if($karyas->isEmpty())
            <!-- Empty State (When Database has ZERO items) -->
            <div class="text-center py-20 bg-white border border-charcoal/10 rounded-[32px] shadow-sm">
                <div class="w-24 h-24 mx-auto rounded-full bg-cream-dark/50 text-charcoal/30 flex items-center justify-center mb-4">
                    <span class="material-symbols-outlined text-5xl">palette</span>
                </div>
                <h3 class="font-headline font-bold text-xl text-charcoal mb-1">
                    {{ $isAdmin ? 'Belum ada karya dari Kreator' : 'Belum ada karya' }}
                </h3>
                <p class="text-sm text-secondary mb-6">
                    {{ $isAdmin ? 'Karya yang diunggah oleh Kreator atau Admin akan muncul di sini.' : 'Mulai unggah portofolio pertama Anda.' }}
                </p>
                <a href="{{ route('karya.create') }}" class="inline-flex items-center gap-2 bg-merah-jcc text-broken-white px-6 py-3 rounded-full font-headline font-bold text-xs shadow-lg hover:bg-rose-700 transition-all">
                    <span class="material-symbols-outlined text-sm">add</span> Tambah Karya
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                <!-- GRID KARYA -->
                <div class="lg:col-span-7 relative min-h-[300px]">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4" id="karya-grid">
                        @foreach ($karyas as $karya)
                            <div data-id="{{ $karya->id_karya }}" data-name="{{ $karya->judul_karya }}"
                                class="karya-card group bg-cream-dark/40 border-2 border-transparent rounded-[22px] p-3.5 cursor-pointer transition-all duration-300 shadow-sm hover:shadow-md">
                                
                                <div class="relative aspect-[16/10] rounded-[16px] overflow-hidden mb-3 bg-charcoal/5">
                                    <img src="{{ $karya->coverUrl() }}"
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500" alt="{{ $karya->judul_karya }}">

                                    <div class="absolute top-2.5 right-2.5 flex gap-1">
                                        @if ($karya->media_count > 1)
                                            <span class="bg-charcoal/80 backdrop-blur text-broken-white px-2 py-0.5 rounded-full flex items-center gap-1 text-[10px] font-bold shadow-sm">
                                                <span class="material-symbols-outlined text-[10px]">photo_library</span> {{ $karya->media_count }}
                                            </span>
                                        @endif
                                        @if ($karya->link_video)
                                            <span class="bg-charcoal/80 backdrop-blur text-broken-white px-2 py-0.5 rounded-full flex items-center gap-1 text-[10px] font-bold shadow-sm">
                                                <span class="material-symbols-outlined text-[10px]">play_circle</span> Video
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                
                                <h3 class="font-headline font-bold text-base text-charcoal group-hover:text-merah-jcc transition-colors truncate">{{ $karya->judul_karya }}</h3>
                                
                                @if($isAdmin)
                                    <p class="text-[10px] text-merah-jcc font-bold mt-0.5 truncate">By: {{ $karya->user->nama_user ?? 'Unknown' }}</p>
                                @endif

                                <div class="flex items-center gap-3 text-[11px] text-secondary my-1.5">
                                    <span class="flex items-center gap-1">
                                        <span class="material-symbols-outlined text-xs">visibility</span> {{ number_format($karya->views_count, 0, ',', '.') }} dilihat
                                    </span>
                                    @if ($karya->views_7d)
                                        <span class="text-emerald-600 font-bold">+{{ $karya->views_7d }} minggu ini</span>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- No results (Only for Search) --}}
                    <div id="no-results" class="hidden absolute inset-0 flex flex-col items-center justify-center text-center bg-white rounded-[32px]">
                        <div class="w-20 h-20 mx-auto rounded-full bg-cream-dark/50 text-charcoal/30 flex items-center justify-center mb-4">
                            <span class="material-symbols-outlined text-4xl">search_off</span>
                        </div>
                        <h3 class="font-headline font-bold text-lg text-charcoal mb-1">Karya tidak ditemukan</h3>
                        <p class="text-sm text-secondary">Coba kata kunci lain.</p>
                    </div>
                </div>

                <!-- PANEL DETAIL -->
                <div id="detail-panel" class="lg:col-span-5 sticky top-24 z-30">
                    <div class="bg-white border border-charcoal/10 rounded-[32px] p-6 space-y-5 shadow-2xl relative overflow-hidden">
                        <div class="absolute -top-12 -right-12 w-32 h-32 bg-merah-jcc/10 rounded-full blur-2xl pointer-events-none"></div>

                        <div class="flex items-center justify-between pb-3 border-b border-charcoal/10">
                            <span class="text-[11px] font-bold tracking-widest text-merah-jcc uppercase">Detail Karya</span>
                        </div>

                        <div class="relative aspect-[16/9] rounded-[20px] overflow-hidden border border-charcoal/10 shadow-inner">
                            <img id="detail-img" src="" class="w-full h-full object-cover transition-all duration-500" alt="Detail Karya">
                        </div>

                        <div>
                            <h2 id="detail-title" class="font-headline text-xl font-bold text-charcoal [overflow-wrap:anywhere]">—</h2>
                            <p id="detail-desc" class="font-body text-secondary text-xs leading-relaxed mt-1.5 line-clamp-4 whitespace-pre-line [overflow-wrap:anywhere]">—</p>
                            
                            @if($isAdmin)
                                <div class="mt-3 flex items-center gap-2 bg-merah-jcc/5 px-3 py-2 rounded-xl border border-merah-jcc/10">
                                    <span class="material-symbols-outlined text-merah-jcc text-sm">person</span>
                                    <p class="text-xs font-bold text-charcoal">Pemilik: <span id="detail-owner">—</span></p>
                                </div>
                            @endif
                        </div>

                        <div class="flex items-center gap-3 text-xs text-secondary">
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">visibility</span>
                                <span id="detail-views">0</span> dilihat
                            </span>
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">trending_up</span>
                                <span id="detail-views-7d">0</span> dalam 7 hari
                            </span>
                            <span class="flex items-center gap-1">
                                <span class="material-symbols-outlined text-sm">photo_library</span>
                                <span id="detail-media">0</span> gambar
                            </span>
                        </div>

                        <div class="pt-3 border-t border-charcoal/10 flex items-center justify-between gap-3">
                            <a href="#" id="btn-edit-karya" class="flex-1 text-center bg-cream-dark text-charcoal hover:bg-charcoal/10 px-5 py-3 rounded-full font-headline font-bold text-xs transition-colors">Edit</a>

                            <button type="button" id="btn-delete-karya"
                                    class="flex-1 bg-merah-jcc hover:bg-rose-700 text-broken-white px-5 py-3 rounded-full font-headline font-bold text-xs transition-colors shadow-lg shadow-merah-jcc/25">
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- MODAL HAPUS -->
    <div id="delete-modal" class="hidden fixed inset-0 z-[100] flex items-center justify-center p-4">
        <div id="delete-backdrop" class="absolute inset-0 bg-charcoal/60 backdrop-blur-sm"></div>
        <div class="relative w-full max-w-sm bg-white rounded-3xl shadow-2xl overflow-hidden">
            <div class="px-6 sm:px-8 py-7 sm:py-8 text-center">
                <div class="w-16 h-16 mx-auto rounded-full bg-red-500/10 text-red-600 flex items-center justify-center mb-4">
                    <span class="material-symbols-outlined text-3xl">delete</span>
                </div>
                <h3 class="font-headline font-bold text-lg text-charcoal">Hapus Karya?</h3>
                <p class="mt-1.5 text-sm text-secondary leading-relaxed">Karya <strong id="delete-karya-name">ini</strong> akan dihapus dan tidak tampil lagi di publik.</p>
            </div>
            <div class="grid grid-cols-2 gap-3 px-6 sm:px-8 pb-7 sm:pb-8">
                <button type="button" id="delete-cancel" class="py-3 rounded-2xl font-headline font-bold text-xs uppercase tracking-wider border border-charcoal/10 text-charcoal/60 hover:bg-charcoal/5 transition-colors">Batal</button>
                <form id="delete-form" method="POST" action="">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full py-3 rounded-2xl font-headline font-bold text-xs uppercase tracking-wider bg-red-600 text-white shadow-lg shadow-red-600/25 hover:bg-red-700 transition-colors">Ya, Hapus</button>
                </form>
            </div>
        </div>
    </div>

    <!-- SCRIPT INTERAKSI -->
    <script>
document.addEventListener('DOMContentLoaded', () => {
    @php
        $karyaData = $karyas->mapWithKeys(fn ($karya) => [
            $karya->id_karya => [
                'id'    => (string) $karya->id_karya,
                'title' => $karya->judul_karya,
                'desc'  => $karya->deskripsi_karya ?: 'Tidak ada deskripsi.',
                'img'   => $karya->coverUrl(),
                'views' => number_format($karya->views_count, 0, ',', '.'),
                'views7d' => (string) $karya->views_7d,
                'media' => (string) $karya->media_count,
                'owner' => $isAdmin ? ($karya->user->nama_user ?? 'Unknown') : '',
            ],
        ]);
    @endphp
    {{-- Directive json meng-escape kutip, baris baru, dan tag HTML dengan aman untuk JavaScript. --}}
    const karyas = @json($karyaData);

    const cards = document.querySelectorAll('.karya-card');
    const detailPanel = document.getElementById('detail-panel');
    const noResults = document.getElementById('no-results');
    const search = document.getElementById('karya-search');
    const modal = document.getElementById('delete-modal');
    const modalName = document.getElementById('delete-karya-name');
    const deleteForm = document.getElementById('delete-form');
    const deleteBtn = document.getElementById('btn-delete-karya');
    const cancelBtn = document.getElementById('delete-cancel');
    const backdrop = document.getElementById('delete-backdrop');
    const btnEdit = document.getElementById('btn-edit-karya');
    const editUrlBase = "{{ route('karya.edit', ':id') }}";

    const els = {
        img: document.getElementById('detail-img'),
        title: document.getElementById('detail-title'),
        desc: document.getElementById('detail-desc'),
        views: document.getElementById('detail-views'),
        views7d: document.getElementById('detail-views-7d'),
        media: document.getElementById('detail-media'),
        owner: document.getElementById('detail-owner') // New element
    };

    if (cards.length === 0) {
        if (noResults) {
            noResults.querySelector('h3').textContent = 'Belum ada karya terdaftar';
            noResults.querySelector('p').textContent = 'Mulai dengan menambahkan karya baru.';
            noResults.classList.remove('hidden');
        }
        if (detailPanel) detailPanel.style.display = 'none';
        return;
    }

    const selectCard = (card) => {
        if (!card) return;
        const data = karyas[card.dataset.id];
        if (!data) return;

        cards.forEach(c => {
            c.classList.remove('border-merah-jcc', 'bg-surface-container-highest/60', 'active', 'shadow-sm');
            c.classList.add('border-transparent', 'bg-cream-dark/40');
        });
        card.classList.remove('border-transparent', 'bg-cream-dark/40');
        card.classList.add('border-merah-jcc', 'bg-surface-container-highest/60', 'active', 'shadow-sm');

        if (els.img) els.img.src = data.img;
        if (els.title) els.title.textContent = data.title;
        if (els.desc) els.desc.textContent = data.desc;
        if (els.views) els.views.textContent = data.views;
        if (els.views7d) els.views7d.textContent = data.views7d;
        if (els.media) els.media.textContent = data.media;
        
        // Update owner if admin
        if (els.owner) els.owner.textContent = data.owner;
        
        if (btnEdit) btnEdit.href = editUrlBase.replace(':id', data.id);
    };

    cards.forEach(card => card.addEventListener('click', () => selectCard(card)));
    selectCard(cards[0]);

    if (search) {
        search.addEventListener('input', () => {
            const q = search.value.toLowerCase().trim();
            let visible = 0;
            cards.forEach(card => {
                const match = card.dataset.name.toLowerCase().includes(q);
                card.style.display = match ? 'block' : 'none';
                if (match) visible++;
            });
            if (noResults) noResults.classList.toggle('hidden', visible > 0);
            if (detailPanel) detailPanel.style.display = visible > 0 ? 'block' : 'none';
            if (visible > 0) {
                const firstVisible = document.querySelector('.karya-card:not([style*="none"])');
                selectCard(firstVisible);
            }
        });
    }

    if (deleteBtn) {
        deleteBtn.addEventListener('click', () => {
            const active = document.querySelector('.karya-card.active');
            if (!active) return;
            const id = active.dataset.id;
            deleteForm.action = `/dashboard/manajemen-karya/${id}`;
            modalName.textContent = active.dataset.name;
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        });
    }

    if (cancelBtn) cancelBtn.addEventListener('click', () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    });

    if (backdrop) backdrop.addEventListener('click', () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    });
});
</script>
@endsection