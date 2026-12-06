@extends('layouts.app')

@section('title', 'Karya Kreator - Jember Creative Center')

@section('content')
    <div class="bg-[#FBF9F6] min-h-screen pt-32 pb-24 font-body text-charcoal">

        <!-- 1. HERO SECTION -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mb-16">
            <div class="reveal bg-charcoal rounded-[40px] md:rounded-[64px] p-10 md:p-16 lg:p-20 relative overflow-hidden shadow-2xl shadow-charcoal/10 flex flex-col items-center text-center">
                <!-- Aksen Glow Latar -->
                <div class="absolute top-0 left-0 w-[400px] h-[400px] bg-merah-jcc/20 rounded-full blur-[80px] -translate-y-1/2 -translate-x-1/2"></div>
                <div class="absolute bottom-0 right-0 w-[300px] h-[300px] bg-amber-500/10 rounded-full blur-[60px] translate-y-1/2 translate-x-1/3"></div>

                <div class="relative z-10 max-w-3xl">
                    <span class="inline-block bg-white/10 backdrop-blur-md border border-white/20 text-broken-white px-5 py-2 rounded-full text-[10px] font-bold uppercase tracking-widest mb-6">
                        Showcase Karya
                    </span>
                    <h1 class="font-headline text-4xl md:text-5xl lg:text-6xl font-extrabold text-broken-white leading-[1.1] tracking-tight mb-6">
                        Mahakarya dari <span class="text-merah-jcc">Kreator Jember.</span>
                    </h1>
                    <p class="font-body text-broken-white/70 text-sm md:text-lg max-w-2xl mx-auto">
                        Jelajahi portofolio visual, desain, dan karya digital yang diciptakan oleh para Talent, Tenant, dan Komunitas di JCC.
                    </p>
                </div>
            </div>
        </section>

        <!-- 2. KARYA GRID -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="mb-8 flex flex-col md:flex-row justify-between items-center gap-4">
                <h2 class="font-headline font-bold text-2xl text-charcoal">Semua Karya</h2>
                @if ($karyas->total() > 0)
                    <p class="text-xs font-bold text-secondary uppercase tracking-widest">
                        {{ $karyas->total() }} karya &middot; terbaru lebih dulu
                    </p>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 lg:gap-8" id="public-karya-grid">
                @forelse ($karyas as $karya)
                    @php
                        $video = $karya->video();
                        $slides = $karya->media->map(fn ($m) => ['type' => 'img', 'src' => $m->url()])->values();
                        if ($slides->isEmpty()) {
                            $slides->push(['type' => 'img', 'src' => $karya->coverUrl()]);
                        }
                        if ($video) {
                            $slides->push(['type' => 'video', 'src' => $video['embed'], 'watch' => $video['watch'], 'label' => $video['label']]);
                        }
                        $lightboxData = [
                            'id' => $karya->id_karya,
                            'title' => $karya->judul_karya,
                            'desc' => $karya->deskripsi_karya,
                            'author' => $karya->user->nama_user ?? 'Unknown',
                            'date' => $karya->created_at->locale('id')->translatedFormat('d M Y'),
                            'views' => $karya->views_count,
                            'slides' => $slides,
                            'viewUrl' => route('karya.view', $karya->id_karya),
                        ];
                    @endphp
                    <div role="button" tabindex="0" aria-label="Lihat karya {{ $karya->judul_karya }}" class="karya-card text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-merah-jcc bg-white rounded-[32px] overflow-hidden shadow-sm border border-charcoal/5 hover:-translate-y-2 hover:shadow-xl hover:shadow-charcoal/10 transition-all duration-300 group cursor-pointer min-w-0"
                         data-karya="{{ json_encode($lightboxData) }}">

                        <div class="relative h-64 w-full overflow-hidden bg-charcoal/5">
                            <img src="{{ $karya->coverUrl() }}" loading="lazy"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" alt="{{ $karya->judul_karya }}">

                            <div class="absolute top-4 right-4 flex gap-1.5">
                                @if ($karya->media->count() > 1)
                                    <span class="bg-charcoal/80 backdrop-blur text-broken-white px-3 py-1.5 rounded-full flex items-center gap-1 text-[10px] font-bold shadow-sm">
                                        <span class="material-symbols-outlined text-[14px]">photo_library</span> {{ $karya->media->count() }}
                                    </span>
                                @endif
                                @if ($video)
                                    <span class="bg-charcoal/80 backdrop-blur text-broken-white px-3 py-1.5 rounded-full flex items-center gap-1.5 text-[10px] font-bold shadow-sm">
                                        <span class="material-symbols-outlined text-[14px]">play_circle</span> Video
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="p-6">
                            <h3 class="font-headline font-extrabold text-xl text-charcoal leading-snug mb-1 group-hover:text-merah-jcc transition-colors line-clamp-1 [overflow-wrap:anywhere]">{{ $karya->judul_karya }}</h3>
                            <p class="text-xs text-secondary mb-2 truncate">By {{ $karya->user->nama_user ?? 'Unknown' }}</p>
                            @if ($karya->deskripsi_karya)
                                <p class="text-xs text-charcoal/70 leading-relaxed line-clamp-2 [overflow-wrap:anywhere] mb-4">{{ $karya->deskripsi_karya }}</p>
                            @endif

                            <div class="flex items-center justify-between pt-4 border-t border-charcoal/10">
                                <span class="text-[10px] font-bold text-secondary uppercase tracking-widest flex items-center gap-3">
                                    {{ $karya->created_at->locale('id')->translatedFormat('d M Y') }}
                                    <span class="flex items-center gap-1 normal-case tracking-normal" title="Jumlah penayangan">
                                        <span class="material-symbols-outlined text-[14px]">visibility</span>
                                        <span class="card-views">{{ number_format($karya->views_count, 0, ',', '.') }}</span>
                                    </span>
                                </span>
                                <span class="text-merah-jcc font-bold text-xs flex items-center gap-1 group-hover:gap-2 transition-all">Lihat Karya <span class="material-symbols-outlined text-sm">arrow_forward</span></span>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full text-center py-20 bg-white rounded-[32px] border border-charcoal/5">
                        <span class="material-symbols-outlined text-6xl text-charcoal/20 block mb-4">palette</span>
                        <h3 class="font-headline font-bold text-xl text-charcoal">Belum ada karya</h3>
                        <p class="text-secondary mt-2">Karya kreator akan segera hadir di sini.</p>
                    </div>
                @endforelse
            </div>

            {{-- Navigasi halaman --}}
            @if ($karyas->hasPages())
                <nav class="mt-12 flex items-center justify-center gap-2" aria-label="Navigasi halaman karya">
                    @if ($karyas->onFirstPage())
                        <span class="w-10 h-10 rounded-full flex items-center justify-center text-charcoal/25 border border-charcoal/10 cursor-not-allowed">
                            <span class="material-symbols-outlined text-lg">chevron_left</span>
                        </span>
                    @else
                        <a href="{{ $karyas->previousPageUrl() }}" rel="prev" aria-label="Sebelumnya"
                           class="w-10 h-10 rounded-full flex items-center justify-center text-charcoal border border-charcoal/10 bg-white hover:border-merah-jcc hover:text-merah-jcc transition-colors">
                            <span class="material-symbols-outlined text-lg">chevron_left</span>
                        </a>
                    @endif

                    @foreach ($karyas->getUrlRange(1, $karyas->lastPage()) as $page => $url)
                        @if ($page === $karyas->currentPage())
                            <span aria-current="page" class="min-w-10 h-10 px-3 rounded-full flex items-center justify-center bg-merah-jcc text-broken-white font-headline font-bold text-xs shadow-lg shadow-merah-jcc/25">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="min-w-10 h-10 px-3 rounded-full flex items-center justify-center bg-white border border-charcoal/10 text-charcoal font-headline font-bold text-xs hover:border-merah-jcc hover:text-merah-jcc transition-colors">{{ $page }}</a>
                        @endif
                    @endforeach

                    @if ($karyas->hasMorePages())
                        <a href="{{ $karyas->nextPageUrl() }}" rel="next" aria-label="Berikutnya"
                           class="w-10 h-10 rounded-full flex items-center justify-center text-charcoal border border-charcoal/10 bg-white hover:border-merah-jcc hover:text-merah-jcc transition-colors">
                            <span class="material-symbols-outlined text-lg">chevron_right</span>
                        </a>
                    @else
                        <span class="w-10 h-10 rounded-full flex items-center justify-center text-charcoal/25 border border-charcoal/10 cursor-not-allowed">
                            <span class="material-symbols-outlined text-lg">chevron_right</span>
                        </span>
                    @endif
                </nav>
            @endif
        </section>

    </div>

    <!-- LIGHTBOX: slideshow gambar lalu video -->
    <div id="lightbox" class="hidden fixed inset-0 z-[100] bg-charcoal/95 backdrop-blur-md items-center justify-center p-3 md:p-6 lg:p-10" role="dialog" aria-modal="true" aria-labelledby="lb-title">
        <button id="lightbox-close" aria-label="Tutup" class="absolute top-4 right-4 md:top-6 md:right-6 w-12 h-12 bg-white/10 hover:bg-white/20 text-white rounded-full flex items-center justify-center transition-colors z-50">
            <span class="material-symbols-outlined">close</span>
        </button>

        <div class="w-full max-w-6xl bg-white rounded-[28px] overflow-hidden shadow-2xl flex flex-col lg:flex-row max-h-full lg:h-[min(85vh,760px)]">
            <!-- Slideshow -->
            <div class="relative bg-charcoal w-full lg:flex-1 min-w-0 aspect-video lg:aspect-auto shrink-0">
                <img id="lb-img" src="" class="absolute inset-0 w-full h-full object-contain" alt="">
                <div id="lb-video-wrap" class="hidden absolute inset-0">
                    <iframe id="lb-video" src="" class="w-full h-full" frameborder="0" title="Video karya"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                        referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                </div>

                <button id="lb-prev" aria-label="Sebelumnya" class="absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/85 hover:bg-white text-charcoal flex items-center justify-center shadow-lg">
                    <span class="material-symbols-outlined">chevron_left</span>
                </button>
                <button id="lb-next" aria-label="Berikutnya" class="absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/85 hover:bg-white text-charcoal flex items-center justify-center shadow-lg">
                    <span class="material-symbols-outlined">chevron_right</span>
                </button>

                <div class="absolute bottom-3 left-0 right-0 flex items-center justify-center gap-1.5 pointer-events-none">
                    <div id="lb-dots" class="flex items-center gap-1.5 bg-charcoal/60 backdrop-blur px-2.5 py-1.5 rounded-full pointer-events-auto"></div>
                </div>

                <a id="lb-watch" href="#" target="_blank" rel="noopener"
                    class="hidden absolute top-3 left-3 items-center gap-1.5 bg-white/90 hover:bg-white text-charcoal text-[11px] font-bold px-3 py-1.5 rounded-full shadow">
                    <span class="material-symbols-outlined text-sm">open_in_new</span> <span id="lb-watch-label">Buka video</span>
                </a>
            </div>

            <!-- Detail -->
            <div class="w-full lg:w-[380px] shrink-0 flex flex-col min-h-0 min-w-0">
                <div class="p-6 md:p-8 overflow-y-auto min-h-0 flex-1">
                    <span class="inline-block bg-merah-jcc/10 text-merah-jcc px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-widest mb-4">Karya Kreator</span>
                    <h2 id="lb-title" class="font-headline font-extrabold text-2xl text-charcoal mb-1 [overflow-wrap:anywhere]">Judul</h2>
                    <p id="lb-author" class="text-sm text-secondary mb-5 [overflow-wrap:anywhere]">By Penulis</p>
                    <p id="lb-desc" class="font-body text-sm text-charcoal/80 leading-relaxed whitespace-pre-line [overflow-wrap:anywhere]">Deskripsi</p>
                </div>
                <div class="px-6 md:px-8 py-4 border-t border-charcoal/10 flex items-center justify-between gap-4 shrink-0">
                    <div>
                        <p class="text-[10px] font-bold text-secondary uppercase tracking-widest">Diunggah</p>
                        <p id="lb-date" class="font-headline font-bold text-sm text-charcoal">-</p>
                    </div>
                    <div class="text-right">
                        <p class="text-[10px] font-bold text-secondary uppercase tracking-widest">Dilihat</p>
                        <p class="font-headline font-bold text-sm text-charcoal flex items-center gap-1 justify-end">
                            <span class="material-symbols-outlined text-base">visibility</span><span id="lb-views">0</span>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- SCRIPT LIGHTBOX -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const $ = (id) => document.getElementById(id);
            const lightbox = $('lightbox');
            const img = $('lb-img'), videoWrap = $('lb-video-wrap'), video = $('lb-video');
            const prev = $('lb-prev'), next = $('lb-next'), dots = $('lb-dots');
            const watch = $('lb-watch');
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
            const fmt = (n) => Number(n).toLocaleString('id-ID');

            let current = null, currentCard = null, index = 0;

            const show = (i) => {
                const slides = current.slides;
                index = (i + slides.length) % slides.length;
                const slide = slides[index];

                if (slide.type === 'video') {
                    // src hanya dipasang saat slide video aktif agar tidak memuat video di latar.
                    if (video.getAttribute('src') !== slide.src) video.setAttribute('src', slide.src);
                    videoWrap.classList.remove('hidden');
                    img.classList.add('hidden');
                    watch.href = slide.watch;
                    $('lb-watch-label').textContent = 'Buka di ' + slide.label;
                    watch.classList.remove('hidden');
                    watch.classList.add('inline-flex');
                } else {
                    video.removeAttribute('src');
                    videoWrap.classList.add('hidden');
                    img.src = slide.src;
                    img.alt = `${current.title} (${index + 1}/${slides.length})`;
                    img.classList.remove('hidden');
                    watch.classList.add('hidden');
                    watch.classList.remove('inline-flex');
                }

                const multi = slides.length > 1;
                prev.classList.toggle('hidden', !multi);
                next.classList.toggle('hidden', !multi);
                dots.parentElement.classList.toggle('hidden', !multi);
                dots.innerHTML = '';
                slides.forEach((s, n) => {
                    const dot = document.createElement('button');
                    dot.type = 'button';
                    dot.setAttribute('aria-label', `${s.type === 'video' ? 'Video' : 'Gambar ' + (n + 1)}`);
                    dot.className = s.type === 'video'
                        ? `material-symbols-outlined text-[14px] leading-none ${n === index ? 'text-white' : 'text-white/50'}`
                        : `w-2 h-2 rounded-full ${n === index ? 'bg-white' : 'bg-white/40'}`;
                    if (s.type === 'video') dot.textContent = 'play_circle';
                    dot.addEventListener('click', () => show(n));
                    dots.appendChild(dot);
                });
            };

            const recordView = () => {
                fetch(current.viewUrl, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
                    credentials: 'same-origin',
                }).then(r => r.ok ? r.json() : null).then(res => {
                    if (!res || !current) return;
                    $('lb-views').textContent = fmt(res.views);
                    const cardViews = currentCard?.querySelector('.card-views');
                    if (cardViews) cardViews.textContent = fmt(res.views);
                }).catch(() => {});
            };

            const open = (card) => {
                current = JSON.parse(card.dataset.karya);
                currentCard = card;
                $('lb-title').textContent = current.title;
                $('lb-author').textContent = 'By ' + current.author;
                $('lb-desc').textContent = current.desc || 'Tidak ada deskripsi.';
                $('lb-date').textContent = current.date;
                $('lb-views').textContent = fmt(current.views);
                show(0);
                lightbox.classList.remove('hidden');
                lightbox.classList.add('flex');
                document.body.classList.add('overflow-hidden');
                recordView();
            };

            const close = () => {
                lightbox.classList.add('hidden');
                lightbox.classList.remove('flex');
                video.removeAttribute('src'); // hentikan pemutaran
                document.body.classList.remove('overflow-hidden');
                current = null;
            };

            document.querySelectorAll('.karya-card').forEach(card => {
                card.addEventListener('click', () => open(card));
                card.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); open(card); }
                });
            });
            prev.addEventListener('click', () => show(index - 1));
            next.addEventListener('click', () => show(index + 1));
            $('lightbox-close').addEventListener('click', close);
            lightbox.addEventListener('click', (e) => { if (e.target === lightbox) close(); });

            document.addEventListener('keydown', (e) => {
                if (!current) return;
                if (e.key === 'Escape') close();
                if (e.key === 'ArrowLeft') show(index - 1);
                if (e.key === 'ArrowRight') show(index + 1);
            });

            // Geser (swipe) di layar sentuh.
            let touchX = null;
            img.parentElement.addEventListener('touchstart', (e) => { touchX = e.touches[0].clientX; }, { passive: true });
            img.parentElement.addEventListener('touchend', (e) => {
                if (touchX === null || !current) return;
                const dx = e.changedTouches[0].clientX - touchX;
                if (Math.abs(dx) > 40) show(index + (dx < 0 ? 1 : -1));
                touchX = null;
            });
        });
    </script>
@endsection