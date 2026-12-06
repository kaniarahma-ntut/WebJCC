@extends('layouts.app')

@section('title', 'Tentang Kami - Jember Creative Center')

@section('content')
    <!-- CSS Khusus Animasi (Tanpa merusak layout) -->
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

        @keyframes floaty {

            0%,
            100% {
                transform: translateY(0) rotate(0deg);
            }

            50% {
                transform: translateY(-10px) rotate(3deg);
            }
        }

        .animate-floaty {
            animation: floaty 6s ease-in-out infinite;
        }
    </style>

    <div class="bg-[#FBF9F6] min-h-screen overflow-hidden pt-32 pb-24 font-body text-charcoal">

        <!-- 1. HERO SECTION -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div
                class="reveal relative w-full h-[500px] md:h-[600px] rounded-[40px] md:rounded-[64px] overflow-hidden shadow-2xl shadow-charcoal/10 group">
                <!-- Image -->
                <img src="{{ asset('tentang.jpg') }}"
                    class="absolute inset-0 w-full h-full object-cover scale-105 group-hover:scale-100 transition-transform duration-[2s] ease-out"
                    alt="Tim Kreatif JCC">

                <!-- Overlay Gradient -->
                <div class="absolute inset-0 bg-gradient-to-t from-charcoal/90 via-charcoal/40 to-transparent"></div>
                <div class="absolute inset-0 bg-gradient-to-r from-charcoal/70 to-transparent"></div>

                <!-- Content -->
                <div class="absolute inset-0 p-8 md:p-16 flex flex-col justify-end">
                    <div class="max-w-3xl">
                        <span
                            class="inline-block bg-white/20 backdrop-blur-md border border-white/30 text-broken-white px-5 py-2 rounded-full text-[10px] font-bold uppercase tracking-widest mb-6">
                            Tentang JCC
                        </span>
                        <h1
                            class="font-headline text-4xl md:text-5xl lg:text-7xl font-extrabold text-broken-white leading-[1.1] tracking-tight">
                            Titik Temu untuk <br>
                            <span class="text-merah-jcc italic pr-2">Kreativitas</span> & Inovasi.
                        </h1>
                        <p class="font-body text-broken-white/80 mt-6 text-sm md:text-lg max-w-xl leading-relaxed">
                            Kami percaya bahwa ide-ide hebat lahir dari ruang yang mendukung kolaborasi tanpa batas. Jember
                            Creative Center adalah rumah bagi para kreator, inovator, dan pemimpi.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- 2. CERITA KAMI (Layout Split 50:50 yang Rapi) -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-24 md:mt-32">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 lg:gap-20 items-center">

                <!-- Gambar & Badge (Dikunci tingginya agar tidak memanjang aneh) -->
                <div class="reveal order-2 lg:order-1 relative">
                    <div class="w-full  h-[200px] rounded-[32px] md:rounded-[48px] overflow-hidden shadow-xl"
                        style="height:200px;">
                        <img src="{{ asset('tentang.jpg') }}"
                            class="w-full h-[200px] object-cover hover:scale-105 transition-transform duration-700"
                            alt="Ruang Kolaborasi">
                    </div>

                    <!-- Badge Floating di Kanan Bawah -->
                    <div
                        class="absolute -bottom-8 right-4 md:-right-8 bg-white p-5 md:p-6 rounded-[24px] shadow-2xl border border-charcoal/5 animate-floaty flex items-center gap-4">
                        <h3 class="font-headline font-extrabold text-4xl text-merah-jcc">{{ $stats['ruangan'] }}</h3>
                        <div class="h-10 w-px bg-charcoal/10"></div>
                        <p class="text-[10px] font-bold text-charcoal leading-tight uppercase tracking-widest">
                            Ruang<br>Siap Dipakai</p>
                    </div>
                </div>

                <!-- Teks -->
                <div class="reveal reveal-delay-1 order-1 lg:order-2 space-y-6">
                    <h2
                        class="font-headline text-4xl md:text-5xl font-extrabold text-charcoal tracking-tight leading-tight">
                        Dari Jember,<br>Untuk Para Kreator.
                    </h2>
                    <p class="text-secondary leading-relaxed text-sm md:text-base">
                        {{-- TODO: ganti dengan sejarah singkat resmi JCC bila sudah tersedia. --}}
                        Jember Creative Center hadir sebagai ruang bersama bagi pelaku ekonomi kreatif di Jember. Bukan
                        sekadar tempat, JCC ingin menjadi <strong>titik temu</strong> tempat talent, tenant, komunitas, dan
                        masyarakat umum berkumpul, berkarya, dan berkolaborasi.
                    </p>
                    <p class="text-secondary leading-relaxed text-sm md:text-base pb-4">
                        Melalui situs ini kamu bisa melihat jadwal dan meminjam ruangan secara online, mengikuti acara
                        publik di kalender Event, serta menjelajahi karya para kreator Jember.
                    </p>
                    <a href="#fasilitas"
                        class="inline-block bg-merah-jcc text-white px-8 py-3.5 rounded-full font-headline font-bold text-sm hover:bg-rose-700 hover:scale-105 transition-all shadow-lg shadow-merah-jcc/30">
                        Jelajahi Fasilitas
                    </a>
                </div>

            </div>
        </section>

        <!-- 3. VISI & MISI (Bento Grid Simetris) -->
        {{-- TODO: sesuaikan visi & misi dengan dokumen resmi JCC / Disporabudpar. --}}
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-24 md:mt-40">
            <div class="reveal text-center max-w-2xl mx-auto space-y-4 mb-12">
                <h2 class="font-headline text-3xl md:text-5xl font-extrabold text-charcoal">Kompas Kami</h2>
                <p class="text-secondary text-sm md:text-base">Fondasi utama yang menggerakkan setiap langkah dan inovasi di
                    Jember Creative Center.</p>
            </div>

            <div class="flex flex-col gap-6">
                <!-- VISI: Full Width / Lebar Penuh -->
                <div
                    class="reveal reveal-delay-1 bg-charcoal text-broken-white p-10 md:p-16 rounded-[40px] md:rounded-[48px] relative overflow-hidden group shadow-xl">
                    <div
                        class="absolute top-0 right-0 w-[500px] h-[500px] bg-merah-jcc/20 rounded-full blur-3xl -translate-y-1/2 translate-x-1/3 group-hover:scale-110 transition-transform duration-1000">
                    </div>
                    <div class="relative z-10 max-w-4xl">
                        <span
                            class="inline-block bg-white/10 px-4 py-1.5 rounded-full text-[10px] font-bold uppercase tracking-widest mb-6 border border-white/10">Visi
                            Kami</span>
                        <h3 class="font-headline text-2xl md:text-4xl lg:text-5xl font-extrabold leading-snug">
                            Menjadi pusat inkubasi ide <span class="text-merah-jcc">terkemuka</span> yang mencetak kreator
                            berdaya saing global dari daerah.
                        </h3>
                    </div>
                </div>

                <!-- MISI: 3 Kolom Sejajar -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div
                        class="reveal reveal-delay-2 bg-white border border-charcoal/10 p-8 rounded-[32px] shadow-sm hover:-translate-y-2 transition-transform duration-300">
                        <div
                            class="w-14 h-14 bg-merah-jcc/10 text-merah-jcc rounded-2xl flex items-center justify-center mb-6">
                            <span class="material-symbols-outlined text-3xl">architecture</span>
                        </div>
                        <h4 class="font-headline font-bold text-xl text-charcoal mb-3">Fasilitas Kelas Satu</h4>
                        <p class="text-secondary text-sm leading-relaxed">Menyediakan infrastruktur ruang fisik dan digital
                            yang canggih, inklusif, dan adaptif untuk berbagai disiplin ilmu.</p>
                    </div>

                    <div
                        class="reveal reveal-delay-2 bg-white border border-charcoal/10 p-8 rounded-[32px] shadow-sm hover:-translate-y-2 transition-transform duration-300">
                        <div
                            class="w-14 h-14 bg-emerald-500/10 text-emerald-600 rounded-2xl flex items-center justify-center mb-6">
                            <span class="material-symbols-outlined text-3xl">hub</span>
                        </div>
                        <h4 class="font-headline font-bold text-xl text-charcoal mb-3">Sinergi Komunitas</h4>
                        <p class="text-secondary text-sm leading-relaxed">Membangun jembatan kolaborasi yang erat antara
                            akademisi, pelaku industri, pemerintah, dan komunitas lokal.</p>
                    </div>

                    <div
                        class="reveal reveal-delay-2 bg-white border border-charcoal/10 p-8 rounded-[32px] shadow-sm hover:-translate-y-2 transition-transform duration-300">
                        <div
                            class="w-14 h-14 bg-amber-500/10 text-amber-600 rounded-2xl flex items-center justify-center mb-6">
                            <span class="material-symbols-outlined text-3xl">rocket_launch</span>
                        </div>
                        <h4 class="font-headline font-bold text-xl text-charcoal mb-3">Akselerasi Karya</h4>
                        <p class="text-secondary text-sm leading-relaxed">Mendukung pertumbuhan bisnis dan karya UMKM serta
                            kreator melalui program bimbingan dan eksposur publik.</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- 4. DAMPAK DALAM ANGKA (Pill Tebal) -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16 md:mt-24">
            <div
                class="reveal bg-merah-jcc rounded-[40px] md:rounded-[64px] p-10 md:p-16 text-broken-white relative overflow-hidden shadow-2xl">
                <!-- Elemen Hiasan -->
                <div class="absolute -left-24 -top-24 w-80 h-80 border-[40px] border-white/10 rounded-full"></div>
                <div class="absolute -right-16 -bottom-16 w-64 h-64 bg-rose-700 rounded-full blur-3xl"></div>

                <div
                    class="relative z-10 grid grid-cols-2 md:grid-cols-4 gap-10 md:gap-8 text-center divide-x-0 md:divide-x divide-white/20">
                    @foreach ([
                        ['ruangan', 'Ruang Aktif'],
                        ['kreator', 'Kreator Terverifikasi'],
                        ['karya', 'Karya Dipamerkan'],
                        ['acara', 'Acara Terlaksana'],
                    ] as [$key, $label])
                        <div class="space-y-3">
                            <h3 class="font-headline text-5xl md:text-6xl font-extrabold counter" data-target="{{ $stats[$key] }}">{{ $stats[$key] }}</h3>
                            <p class="text-[10px] md:text-xs font-bold uppercase tracking-widest text-white/80">{{ $label }}</p>
                        </div>
                    @endforeach
                </div>
                <p class="relative z-10 text-center text-[11px] text-white/60 mt-8">Angka diperbarui otomatis dari data sistem JCC.</p>
            </div>
        </section>

        <!-- 5. FASILITAS -->
        <section id="fasilitas" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-24 md:mt-32 scroll-mt-28">
            <div class="reveal flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                <div class="max-w-2xl space-y-3">
                    <span class="text-[10px] font-bold uppercase tracking-widest text-merah-jcc">Fasilitas</span>
                    <h2 class="font-headline text-3xl md:text-5xl font-extrabold text-charcoal">Ruang untuk Setiap Ide</h2>
                    <p class="text-secondary text-sm md:text-base">Ruangan yang bisa kamu pinjam untuk rapat, kelas, pameran, hingga acara komunitas.</p>
                </div>
                <a href="{{ route('jelajahi') }}" class="text-sm font-bold text-merah-jcc hover:underline shrink-0">Lihat semua & cek jadwal →</a>
            </div>

            @if ($ruangans->isEmpty())
                <p class="text-secondary text-sm">Daftar ruangan akan segera tersedia.</p>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach ($ruangans as $r)
                        <a href="{{ route('jelajahi') }}" class="reveal group bg-white border border-charcoal/10 rounded-[32px] overflow-hidden shadow-sm hover:-translate-y-1 hover:shadow-xl transition-all">
                            <div class="h-48 bg-charcoal/5 overflow-hidden">
                                @if ($r->gambar_ruangan)
                                    <img src="{{ asset('storage/' . $r->gambar_ruangan) }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" alt="{{ $r->nama_ruangan }}">
                                @else
                                    <div class="w-full h-full flex items-center justify-center text-charcoal/20"><span class="material-symbols-outlined text-6xl">meeting_room</span></div>
                                @endif
                            </div>
                            <div class="p-6">
                                <h3 class="font-headline font-bold text-lg text-charcoal group-hover:text-merah-jcc transition-colors">{{ $r->nama_ruangan }}</h3>
                                <div class="flex flex-wrap gap-2 mt-3 text-[11px] font-bold text-secondary">
                                    @if ($r->kapasitas_ruangan)
                                        <span class="bg-[#FBF9F6] px-3 py-1 rounded-full flex items-center gap-1"><span class="material-symbols-outlined text-sm">group</span> {{ $r->kapasitas_ruangan }} orang</span>
                                    @endif
                                    @if ($r->luas_ruangan)
                                        <span class="bg-[#FBF9F6] px-3 py-1 rounded-full flex items-center gap-1"><span class="material-symbols-outlined text-sm">square_foot</span> {{ $r->luas_ruangan }} m²</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </section>

        <!-- 6. KARYA TERBARU -->
        @if ($karyas->isNotEmpty())
            <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-24 md:mt-32">
                <div class="reveal flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
                    <div class="max-w-2xl space-y-3">
                        <span class="text-[10px] font-bold uppercase tracking-widest text-merah-jcc">Etalase</span>
                        <h2 class="font-headline text-3xl md:text-5xl font-extrabold text-charcoal">Karya Terbaru Kreator</h2>
                    </div>
                    <a href="{{ route('karya.public') }}" class="text-sm font-bold text-merah-jcc hover:underline shrink-0">Lihat semua karya →</a>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach ($karyas as $k)
                        <a href="{{ route('karya.public') }}" class="reveal group bg-white rounded-[32px] overflow-hidden border border-charcoal/5 shadow-sm hover:-translate-y-1 hover:shadow-xl transition-all min-w-0">
                            <div class="h-56 overflow-hidden bg-charcoal/5">
                                <img src="{{ $k->coverUrl() }}" loading="lazy" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700" alt="{{ $k->judul_karya }}">
                            </div>
                            <div class="p-6">
                                <h3 class="font-headline font-bold text-lg text-charcoal group-hover:text-merah-jcc transition-colors line-clamp-1 [overflow-wrap:anywhere]">{{ $k->judul_karya }}</h3>
                                <p class="text-xs text-secondary mt-1 truncate">By {{ $k->user->nama_user ?? 'Kreator JCC' }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        <!-- 7. FAQ + KONTAK -->
        <section id="faq" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-24 md:mt-32 scroll-mt-28">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <div class="lg:col-span-7 min-w-0">
                    <div class="reveal space-y-3 mb-8">
                        <span class="text-[10px] font-bold uppercase tracking-widest text-merah-jcc">FAQ</span>
                        <h2 class="font-headline text-3xl md:text-5xl font-extrabold text-charcoal">Pertanyaan yang Sering Diajukan</h2>
                    </div>
                    <div class="space-y-3">
                        @foreach ($faqs as $i => $faq)
                            <details class="reveal group bg-white border border-charcoal/10 rounded-[24px] shadow-sm open:shadow-md transition-shadow" @if ($i === 0) open @endif>
                                <summary class="flex items-center justify-between gap-4 cursor-pointer list-none px-6 py-5 font-headline font-bold text-sm md:text-base text-charcoal [&::-webkit-details-marker]:hidden">
                                    {{ $faq['q'] }}
                                    <span class="material-symbols-outlined text-merah-jcc transition-transform group-open:rotate-45 shrink-0">add</span>
                                </summary>
                                <p class="px-6 pb-6 -mt-1 text-sm text-secondary leading-relaxed">{{ $faq['a'] }}</p>
                            </details>
                        @endforeach
                    </div>
                </div>

                <!-- Kontak -->
                <aside id="kontak" class="lg:col-span-5 lg:sticky lg:top-28 scroll-mt-28">
                    <div class="reveal bg-charcoal text-broken-white rounded-[32px] p-8 md:p-10 relative overflow-hidden shadow-2xl">
                        <div class="absolute -top-16 -right-16 w-56 h-56 bg-emerald-500/20 rounded-full blur-3xl"></div>
                        <div class="relative z-10">
                            <span class="inline-block bg-white/10 border border-white/10 px-4 py-1.5 rounded-full text-[10px] font-bold uppercase tracking-widest mb-5">Hubungi Kami</span>
                            <h3 class="font-headline text-2xl md:text-3xl font-extrabold leading-tight mb-2">Masih ada pertanyaan?</h3>
                            <p class="text-sm text-broken-white/70 mb-6">Chat langsung dengan {{ config('jcc.whatsapp_nama') }} lewat WhatsApp.</p>

                            <a href="{{ $waUrl }}" target="_blank" rel="noopener"
                                class="flex items-center gap-4 bg-emerald-500 hover:bg-emerald-400 text-white rounded-2xl p-4 transition-colors shadow-lg shadow-emerald-500/20 group">
                                <span class="w-12 h-12 rounded-full bg-white/20 flex items-center justify-center shrink-0">
                                    <svg viewBox="0 0 24 24" class="w-6 h-6 fill-current" aria-hidden="true"><path d="M17.47 14.38c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.96-.94 1.16-.17.2-.35.22-.64.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.6.13-.14.3-.35.45-.52.15-.18.2-.3.3-.5.1-.2.05-.37-.03-.52-.07-.15-.67-1.6-.92-2.2-.24-.58-.49-.5-.67-.5h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48 0 1.46 1.07 2.88 1.21 3.08.15.2 2.1 3.2 5.08 4.49.71.3 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.76-.72 2-1.41.25-.7.25-1.29.18-1.41-.08-.13-.27-.2-.57-.35M12.05 21.5h-.01a9.4 9.4 0 0 1-4.8-1.32l-.34-.2-3.57.94.95-3.48-.22-.36a9.42 9.42 0 0 1-1.44-5.02c0-5.2 4.24-9.44 9.45-9.44a9.38 9.38 0 0 1 6.68 2.77 9.38 9.38 0 0 1 2.76 6.68c0 5.21-4.24 9.44-9.46 9.44m8.04-17.48A11.3 11.3 0 0 0 12.04.7C5.78.7.68 5.8.68 12.06c0 2 .52 3.96 1.52 5.68L.6 23.6l6-1.57a11.33 11.33 0 0 0 5.43 1.38h.01c6.26 0 11.36-5.1 11.36-11.36a11.3 11.3 0 0 0-3.33-8.03"/></svg>
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-[10px] font-bold uppercase tracking-widest text-white/80">WhatsApp</span>
                                    <span class="block font-headline font-extrabold text-lg">{{ $waLabel }}</span>
                                </span>
                                <span class="material-symbols-outlined ml-auto group-hover:translate-x-1 transition-transform">arrow_forward</span>
                            </a>

                            <ul class="mt-6 space-y-3 text-sm text-broken-white/80">
                                @if (config('jcc.alamat'))
                                    <li class="flex gap-3"><span class="material-symbols-outlined text-lg text-merah-jcc">location_on</span> {{ config('jcc.alamat') }}</li>
                                @endif
                                @if (config('jcc.jam_operasional'))
                                    <li class="flex gap-3"><span class="material-symbols-outlined text-lg text-merah-jcc">schedule</span> {{ config('jcc.jam_operasional') }}</li>
                                @endif
                                @if (config('jcc.email'))
                                    <li class="flex gap-3"><span class="material-symbols-outlined text-lg text-merah-jcc">mail</span> <a href="mailto:{{ config('jcc.email') }}" class="hover:text-white underline-offset-2 hover:underline">{{ config('jcc.email') }}</a></li>
                                @endif
                                @if (config('jcc.instagram'))
                                    <li class="flex gap-3"><span class="material-symbols-outlined text-lg text-merah-jcc">photo_camera</span> <a href="https://instagram.com/{{ ltrim(config('jcc.instagram'), '@') }}" target="_blank" rel="noopener" class="hover:text-white hover:underline">{{ '@' . ltrim(config('jcc.instagram'), '@') }}</a></li>
                                @endif
                            </ul>
                        </div>
                    </div>

                    @if (config('jcc.maps_embed'))
                        <div class="reveal mt-4 rounded-[32px] overflow-hidden border border-charcoal/10 shadow-sm h-64">
                            <iframe src="{{ config('jcc.maps_embed') }}" class="w-full h-full" style="border:0" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Peta lokasi JCC"></iframe>
                        </div>
                    @endif
                </aside>
            </div>
        </section>

        <!-- 8. CTA (Kotak Dark Mode yang elegan) -->
        <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-16 md:mt-32">
            <div
                class="reveal bg-charcoal rounded-[40px] md:rounded-[64px] p-20 md:p-24 text-center relative overflow-hidden shadow-2xl">
                <!-- Noise Texture Overlay (Opsional untuk estetika) -->
                <div
                    class="absolute inset-0 opacity-[0.03] bg-[url('data:image/svg+xml,%3Csvg viewBox=%220 0 200 200%22 xmlns=%22http://www.w3.org/2000/svg%22%3E%3Cfilter id=%22noiseFilter%22%3E%3CfeTurbulence type=%22fractalNoise%22 baseFrequency=%220.65%22 numOctaves=%223%22 stitchTiles=%22stitch%22/%3E%3C/filter%3E%3Crect width=%22100%25%22 height=%22100%25%22 filter=%22url(%23noiseFilter)%22/%3E%3C/svg%3E')]">
                </div>

                <div class="relative z-10 max-w-3xl mx-auto flex flex-col items-center">
                    <span
                        class="inline-block bg-merah-jcc/20 text-merah-jcc px-5 py-2 rounded-full text-[10px] font-bold uppercase tracking-widest border border-merah-jcc/30 mb-8">
                        Bergabung Bersama Kami
                    </span>
                    <h2 class="font-headline text-4xl md:text-6xl font-extrabold text-broken-white leading-[1.1] mb-6">
                        Punya Ide Besar? <br>
                        Mari Cari Ruangnya Di Sini.
                    </h2>
                    <p class="font-body text-broken-white/70 text-sm md:text-lg mb-10 max-w-xl">
                        Daftar menjadi anggota komunitas JCC dan nikmati akses eksklusif ke fasilitas, event, dan jaringan
                        profesional terbaik di Jember.
                    </p>
                    <a href="{{ auth()->check() ? route('jelajahi') : route('register') }}"
                        class="bg-merah-jcc hover:bg-broken-white hover:text-merah-jcc text-broken-white px-10 py-4 rounded-full font-headline font-bold text-sm transition-all duration-300 shadow-xl shadow-merah-jcc/30 hover:scale-105">
                        {{ auth()->check() ? 'Booking Ruangan Sekarang' : 'Buat Akun JCC Sekarang' }}
                    </a>
                </div>
            </div>
        </section>

    </div>

    <!-- Script Animasi Scroll & Counter Angka -->
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('revealed');

                        const counters = entry.target.querySelectorAll('.counter');
                        counters.forEach(counter => {
                            if (!counter.classList.contains('counted')) {
                                animateCounter(counter);
                                counter.classList.add('counted');
                            }
                        });

                        observer.unobserve(entry.target);
                    }
                });
            }, {
                threshold: 0.15,
                rootMargin: "0px 0px -50px 0px"
            });

            document.querySelectorAll('.reveal').forEach(el => observer.observe(el));

            const animateCounter = el => {
                const target = +el.dataset.target;
                const duration = 2500;
                const start = performance.now();

                const step = now => {
                    const progress = Math.min((now - start) / duration, 1);
                    const eased = 1 - Math.pow(1 - progress, 4); // ease-out quart
                    el.textContent = Math.ceil(eased * target);

                    if (progress < 1) requestAnimationFrame(step);
                };
                requestAnimationFrame(step);
            };
        });
    </script>
@endsection
