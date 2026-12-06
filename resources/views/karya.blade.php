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
                    <div class="karya-card bg-white rounded-[32px] overflow-hidden shadow-sm border border-charcoal/5 hover:-translate-y-2 hover:shadow-xl hover:shadow-charcoal/10 transition-all duration-300 group cursor-pointer"
                         data-title="{{ $karya->judul_karya }}"
                         data-desc="{{ $karya->deskripsi_karya }}"
                         data-img="{{ $karya->foto_karya ? asset('storage/' . $karya->foto_karya) : 'https://images.unsplash.com/photo-1497366216548-37526070297c?q=80&w=800&auto=format&fit=crop' }}"
                         data-video="{{ $karya->link_video }}"
                         data-author="{{ $karya->user->nama_user ?? 'Unknown' }}"
                         data-date="{{ $karya->created_at->format('d M Y') }}">
                        
                        <div class="relative h-64 w-full overflow-hidden bg-charcoal/5">
                            <img src="{{ $karya->foto_karya ? asset('storage/' . $karya->foto_karya) : 'https://images.unsplash.com/photo-1497366216548-37526070297c?q=80&w=800&auto=format&fit=crop' }}"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" alt="{{ $karya->judul_karya }}">
                            
                            @if($karya->link_video)
                                <span class="absolute top-4 right-4 bg-charcoal/80 backdrop-blur text-broken-white px-3 py-1.5 rounded-full flex items-center gap-1.5 text-[10px] font-bold shadow-sm">
                                    <span class="material-symbols-outlined text-[14px]">play_circle</span> Video
                                </span>
                            @endif
                        </div>
                        
                        <div class="p-6">
                            <h3 class="font-headline font-extrabold text-xl text-charcoal leading-snug mb-1 group-hover:text-merah-jcc transition-colors line-clamp-1">{{ $karya->judul_karya }}</h3>
                            <p class="text-xs text-secondary mb-4">By {{ $karya->user->nama_user ?? 'Unknown' }}</p>
                            
                            <div class="flex items-center justify-between pt-4 border-t border-charcoal/10">
                                <span class="text-[10px] font-bold text-secondary uppercase tracking-widest">{{ $karya->created_at->format('d M Y') }}</span>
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

    <!-- LIGHTBOX / MODAL UNTUK LIHAT DETAIL KARYA -->
    <div id="lightbox" class="hidden fixed inset-0 z-[100] bg-charcoal/95 backdrop-blur-md flex items-center justify-center p-4 lg:p-10">
        <button id="lightbox-close" class="absolute top-6 right-6 w-12 h-12 bg-white/10 hover:bg-white/20 text-white rounded-full flex items-center justify-center transition-colors z-50">
            <span class="material-symbols-outlined">close</span>
        </button>
        
        <div class="w-full max-w-5xl bg-white rounded-[32px] overflow-hidden shadow-2xl flex flex-col md:flex-row h-full max-h-[800px]">
            <!-- Image/Video Area -->
            <div class="w-full md:w-2/3 bg-charcoal relative flex items-center justify-center">
                <img id="lb-img" src="" class="w-full h-full object-contain" alt="Karya">
                
                <!-- Iframe Video (Hidden by default) -->
                <div id="lb-video-container" class="hidden w-full h-full aspect-video">
                    <iframe id="lb-video" src="" class="w-full h-full" frameborder="0" allow="autoplay; encrypted-media" allowfullscreen></iframe>
                </div>
            </div>
            
            <!-- Details Area -->
            <div class="w-full md:w-1/3 p-6 md:p-8 overflow-y-auto">
                <span class="inline-block bg-merah-jcc/10 text-merah-jcc px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-widest mb-4">Karya Kreator</span>
                <h2 id="lb-title" class="font-headline font-extrabold text-2xl text-charcoal mb-2">Judul</h2>
                <p id="lb-author" class="text-sm text-secondary mb-6">By Penulis</p>
                
                <p id="lb-desc" class="font-body text-sm text-charcoal/80 leading-relaxed mb-8 whitespace-pre-line">Deskripsi</p>
                
                <div class="mt-auto pt-6 border-t border-charcoal/10">
                    <p class="text-[10px] font-bold text-secondary uppercase tracking-widest mb-1">Tanggal Unggah</p>
                    <p id="lb-date" class="font-headline font-bold text-sm text-charcoal">Date</p>
                </div>
            </div>
        </div>
    </div>

    <!-- SCRIPT LIGHTBOX -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const cards = document.querySelectorAll('.karya-card');
            const lightbox = document.getElementById('lightbox');
            const lbTitle = document.getElementById('lb-title');
            const lbAuthor = document.getElementById('lb-author');
            const lbDesc = document.getElementById('lb-desc');
            const lbDate = document.getElementById('lb-date');
            const lbImg = document.getElementById('lb-img');
            const lbVideoContainer = document.getElementById('lb-video-container');
            const lbVideo = document.getElementById('lb-video');

            // Helper to get Google Drive ID
            const getDriveId = (url) => {
                if (!url) return null;
                const regex = /\/file\/d\/([a-zA-Z0-9_-]+)/;
                const match = url.match(regex);
                return match ? match[1] : null;
            };

            cards.forEach(card => {
                card.addEventListener('click', () => {
                    // Populate data
                    lbTitle.textContent = card.dataset.title;
                    lbAuthor.textContent = 'By ' + card.dataset.author;
                    lbDesc.textContent = card.dataset.desc || 'Tidak ada deskripsi.';
                    lbDate.textContent = card.dataset.date;

                    // Check if there is a video
                    const driveId = getDriveId(card.dataset.video);

                    if (driveId) {
                        // Show Video
                        lbVideo.src = `https://drive.google.com/file/d/${driveId}/preview`;
                        lbVideoContainer.classList.remove('hidden');
                        lbImg.classList.add('hidden');
                    } else {
                        // Show Image
                        lbVideo.src = ''; // Clear video
                        lbVideoContainer.classList.add('hidden');
                        lbImg.src = card.dataset.img;
                        lbImg.classList.remove('hidden');
                    }

                    // Show Lightbox
                    lightbox.classList.remove('hidden');
                    document.body.classList.add('overflow-hidden');
                });
            });

            document.getElementById('lightbox-close').addEventListener('click', () => {
                lightbox.classList.add('hidden');
                lbVideo.src = ''; // Stop video playback
                document.body.classList.remove('overflow-hidden');
            });

            // Close on backdrop click
            lightbox.addEventListener('click', (e) => {
                if (e.target === lightbox) {
                    lightbox.classList.add('hidden');
                    lbVideo.src = ''; 
                    document.body.classList.remove('overflow-hidden');
                }
            });
        });
    </script>
@endsection