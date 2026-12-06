@if ($errors->any())
    <div class="bg-red-100 text-red-500 p-4 rounded-xl mb-4 text-xs font-bold">
        <ul class="list-disc pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@php
    $editing = $editing ?? false;
    $karya = $karya ?? new \App\Models\Karya();
    $owners = $owners ?? null; // hanya diisi untuk Admin JCC
    $existingMedia = $editing ? $karya->media : collect();
    $maxGambar = \App\Models\Karya::MAX_GAMBAR;
    $maxDeskripsi = \App\Models\Karya::MAX_DESKRIPSI;
    $hapusLama = array_map('intval', old('hapus_media', []));
@endphp

<form method="POST" id="karya-form"
      action="{{ $editing ? route('karya.update', $karya->id_karya) : route('karya.store') }}"
      enctype="multipart/form-data">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">

        <!-- FORM KIRI -->
        <div class="reveal revealed space-y-5 min-w-0">
            <div class="bg-white border border-charcoal/10 rounded-[24px] p-6 shadow-sm">
                <h2 class="font-headline font-bold text-sm text-charcoal mb-4">Informasi Karya</h2>
                <div class="space-y-4">
                    @if ($owners !== null)
                        <!-- Pemilik Karya (khusus Admin JCC) -->
                        <div>
                            <label for="input-owner" class="block text-[10px] font-bold uppercase tracking-widest text-secondary mb-1.5">
                                Pemilik Karya
                            </label>
                            @php $selectedOwner = (int) old('user_id_user', $karya->user_id_user ?? auth()->id()); @endphp
                            <select name="user_id_user" id="input-owner"
                                class="w-full bg-cream-dark/50 border border-charcoal/10 rounded-xl px-4 py-2.5 text-xs text-charcoal focus:outline-none focus:border-merah-jcc focus:ring-1 focus:ring-merah-jcc transition-all">
                                <option value="{{ auth()->id() }}" @selected($selectedOwner === (int) auth()->id())>Admin JCC (saya sendiri)</option>
                                @foreach ($owners as $owner)
                                    <option value="{{ $owner->id_user }}" @selected($selectedOwner === (int) $owner->id_user)>
                                        {{ $owner->nama_user }} ({{ ucfirst($owner->user_role) }})
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-[10px] text-secondary mt-1.5">Karya akan tampil di /karya atas nama pemilik yang dipilih.</p>
                            @error('user_id_user') <p class="text-red-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <!-- Judul Karya -->
                    <div>
                        <label for="input-judul" class="block text-[10px] font-bold uppercase tracking-widest text-secondary mb-1.5">
                            Judul Karya
                        </label>
                        <input type="text" name="judul_karya" id="input-judul" maxlength="150"
                            value="{{ old('judul_karya', $karya->judul_karya) }}"
                            placeholder="cth. Ilustrasi Nusantara"
                            class="w-full bg-cream-dark/50 border border-charcoal/10 rounded-xl px-4 py-2.5 text-xs text-charcoal placeholder-charcoal/40 focus:outline-none focus:border-merah-jcc focus:ring-1 focus:ring-merah-jcc transition-all" />
                        @error('judul_karya') <p class="text-red-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Deskripsi -->
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="input-deskripsi" class="block text-[10px] font-bold uppercase tracking-widest text-secondary">
                                Deskripsi Karya
                            </label>
                            <span id="deskripsi-counter" class="text-[10px] font-bold text-secondary">0 / {{ $maxDeskripsi }}</span>
                        </div>
                        <textarea name="deskripsi_karya" id="input-deskripsi" rows="6" maxlength="{{ $maxDeskripsi }}"
                            placeholder="Ceritakan tentang karya Anda: ide, proses, alat yang dipakai..."
                            class="w-full bg-cream-dark/50 border border-charcoal/10 rounded-xl px-4 py-2.5 text-xs text-charcoal placeholder-charcoal/40 focus:outline-none focus:border-merah-jcc focus:ring-1 focus:ring-merah-jcc transition-all resize-none break-words">{{ old('deskripsi_karya', $karya->deskripsi_karya) }}</textarea>
                        @error('deskripsi_karya') <p class="text-red-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Link Video -->
                    <div>
                        <label for="input-video" class="block text-[10px] font-bold uppercase tracking-widest text-secondary mb-1.5">
                            Link Video (Opsional)
                        </label>
                        <input type="url" name="link_video" id="input-video"
                            value="{{ old('link_video', $karya->link_video) }}"
                            placeholder="https://youtu.be/xxxx atau https://drive.google.com/file/d/xxxx/view"
                            class="w-full bg-cream-dark/50 border border-charcoal/10 rounded-xl px-4 py-2.5 text-xs text-charcoal placeholder-charcoal/40 focus:outline-none focus:border-merah-jcc focus:ring-1 focus:ring-merah-jcc transition-all" />
                        <p class="text-[10px] text-secondary mt-1.5">
                            Maks. 1 video, tampil setelah gambar di slideshow. <strong>YouTube lebih disarankan</strong> karena lebih lancar diputar.
                            Untuk Google Drive, atur akses ke "Siapa saja yang memiliki link".
                        </p>
                        <p id="video-status" class="hidden text-[10px] font-bold mt-1"></p>
                        @error('link_video') <p class="text-red-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <!-- Galeri Gambar -->
            <div class="bg-white border border-charcoal/10 rounded-[24px] p-6 shadow-sm">
                <div class="flex items-center justify-between mb-1">
                    <h2 class="font-headline font-bold text-sm text-charcoal">Galeri Gambar</h2>
                    <span id="gambar-counter" class="text-[10px] font-bold text-secondary">0 / {{ $maxGambar }}</span>
                </div>
                <p class="text-[10px] text-secondary mb-4">Maks. {{ $maxGambar }} gambar (JPG, PNG, WEBP, maks. 5 MB per gambar). Gambar pertama menjadi cover.</p>

                @if ($existingMedia->isNotEmpty())
                    <div class="grid grid-cols-3 sm:grid-cols-5 gap-2 mb-4" id="existing-media">
                        @foreach ($existingMedia as $i => $media)
                            <label class="existing-item relative block aspect-square rounded-xl overflow-hidden border border-charcoal/10 cursor-pointer group">
                                <img src="{{ $media->url() }}" class="w-full h-full object-cover" alt="Gambar {{ $i + 1 }}">
                                <input type="checkbox" name="hapus_media[]" value="{{ $media->id_media }}" class="hapus-media peer sr-only" @checked(in_array($media->id_media, $hapusLama, true))>
                                <span class="absolute inset-0 bg-red-600/70 text-white text-[10px] font-bold flex-col items-center justify-center hidden peer-checked:flex">
                                    <span class="material-symbols-outlined text-lg">delete</span> Dihapus
                                </span>
                                <span class="absolute top-1 right-1 w-6 h-6 rounded-full bg-white/90 text-red-600 flex items-center justify-center shadow opacity-80 group-hover:opacity-100 peer-checked:hidden" title="Tandai untuk dihapus">
                                    <span class="material-symbols-outlined text-sm">close</span>
                                </span>
                                @if ($i === 0)
                                    <span class="absolute bottom-1 left-1 bg-charcoal/80 text-broken-white text-[9px] font-bold px-1.5 py-0.5 rounded-full">Cover</span>
                                @endif
                            </label>
                        @endforeach
                    </div>
                    <p class="text-[10px] text-secondary -mt-2 mb-4">Klik gambar untuk menandai/membatalkan penghapusan. Gambar baru ditambahkan setelah gambar lama.</p>
                @endif

                <input type="file" name="gambar[]" id="input-gambar" accept="image/jpeg,image/png,image/webp" multiple
                    class="w-full bg-cream-dark/50 border border-charcoal/10 rounded-xl px-4 py-2.5 text-xs text-charcoal focus:outline-none focus:border-merah-jcc focus:ring-1 focus:ring-merah-jcc transition-all" />
                <div id="new-media" class="grid grid-cols-3 sm:grid-cols-5 gap-2 mt-3"></div>
                <p id="gambar-warning" class="hidden text-red-500 text-[10px] font-bold mt-2"></p>
                @error('gambar') <p class="text-red-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                @error('gambar.*') <p class="text-red-500 text-[10px] mt-1">{{ $message }}</p> @enderror
            </div>
        </div>

        <!-- PREVIEW KANAN -->
        <div class="lg:sticky lg:top-24 space-y-4 min-w-0">
            <div class="bg-white border border-charcoal/10 rounded-[32px] p-5 shadow-lg">
                <p class="text-[10px] font-bold uppercase tracking-widest text-secondary mb-3">Pratinjau Karya</p>

                <div class="relative aspect-[16/9] rounded-[20px] overflow-hidden border border-charcoal/10 bg-charcoal mb-3">
                    <img id="preview-img" src="{{ $karya->coverUrl() }}" class="w-full h-full object-contain" alt="Pratinjau Karya">
                    <div id="preview-video-wrap" class="hidden absolute inset-0">
                        <iframe id="preview-video" src="" class="w-full h-full" frameborder="0"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                            referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>
                    </div>
                    <button type="button" id="preview-prev" class="absolute left-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-white/80 text-charcoal flex items-center justify-center shadow hover:bg-white">
                        <span class="material-symbols-outlined text-lg">chevron_left</span>
                    </button>
                    <button type="button" id="preview-next" class="absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-white/80 text-charcoal flex items-center justify-center shadow hover:bg-white">
                        <span class="material-symbols-outlined text-lg">chevron_right</span>
                    </button>
                    <span id="preview-pos" class="absolute bottom-2 right-2 bg-charcoal/80 text-broken-white text-[10px] font-bold px-2 py-0.5 rounded-full">1 / 1</span>
                </div>

                <h3 id="preview-title" class="font-headline font-bold text-lg text-charcoal break-words">
                    {{ $karya->judul_karya ?? 'Judul Karya' }}
                </h3>

                <p id="preview-deskripsi" class="font-body text-xs text-secondary leading-relaxed mt-1.5 line-clamp-3 break-words whitespace-pre-line">{{ $karya->deskripsi_karya ?? 'Deskripsi karya akan muncul di sini.' }}</p>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('karya.index') }}"
                   class="flex-1 text-center bg-cream-dark text-charcoal hover:bg-charcoal/10 px-5 py-3 rounded-full font-headline font-bold text-xs transition-colors">
                    Batal
                </a>
                <button type="submit" id="karya-submit"
                    class="flex-1 bg-merah-jcc hover:bg-rose-700 text-broken-white px-5 py-3 rounded-full font-headline font-bold text-xs shadow-lg shadow-merah-jcc/25 transition-all disabled:opacity-50 disabled:cursor-not-allowed">
                    {{ $editing ? 'Perbarui Karya' : 'Simpan Karya' }}
                </button>
            </div>
        </div>
    </div>
</form>

<!-- SCRIPT FORM & PRATINJAU -->
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const MAX_GAMBAR = {{ $maxGambar }};
        const MAX_DESKRIPSI = {{ $maxDeskripsi }};
        const existing = @json($existingMedia->map(fn ($m) => ['id' => $m->id_media, 'url' => $m->url()])->values());
        const fallbackImg = @json($karya->coverUrl());

        const $ = (id) => document.getElementById(id);
        const inputJudul = $('input-judul'), inputDesk = $('input-deskripsi'), inputGambar = $('input-gambar'), inputVideo = $('input-video');
        const previewImg = $('preview-img'), videoWrap = $('preview-video-wrap'), previewVideo = $('preview-video');
        const pos = $('preview-pos'), prev = $('preview-prev'), next = $('preview-next');
        const submit = $('karya-submit'), warning = $('gambar-warning');

        // Sama dengan Karya::parseVideo() di server.
        const parseVideo = (url) => {
            if (!url) return null;
            let m = url.match(/^https?:\/\/(?:www\.|m\.)?youtube\.com\/watch\?(?:.*&)?v=([A-Za-z0-9_-]{11})/)
                || url.match(/^https?:\/\/(?:www\.)?youtu\.be\/([A-Za-z0-9_-]{11})/)
                || url.match(/^https?:\/\/(?:www\.)?youtube\.com\/(?:shorts|embed|live)\/([A-Za-z0-9_-]{11})/);
            if (m) return { label: 'YouTube', embed: `https://www.youtube-nocookie.com/embed/${m[1]}?rel=0` };
            m = url.match(/^https:\/\/drive\.google\.com\/file\/d\/([A-Za-z0-9_-]+)/);
            if (m) return { label: 'Google Drive', embed: `https://drive.google.com/file/d/${m[1]}/preview` };
            return null;
        };

        let newUrls = [];
        let index = 0;

        const slides = () => {
            const removed = new Set([...document.querySelectorAll('.hapus-media:checked')].map(c => +c.value));
            const list = existing.filter(m => !removed.has(m.id)).map(m => ({ type: 'img', src: m.url }))
                .concat(newUrls.map(src => ({ type: 'img', src })));
            const video = parseVideo(inputVideo.value.trim());
            if (video) list.push({ type: 'video', src: video.embed });
            return list.length ? list : [{ type: 'img', src: fallbackImg }];
        };

        const render = () => {
            const list = slides();
            index = Math.min(index, list.length - 1);
            const slide = list[index];
            if (slide.type === 'video') {
                if (previewVideo.src !== slide.src) previewVideo.src = slide.src;
                videoWrap.classList.remove('hidden');
                previewImg.classList.add('hidden');
            } else {
                previewVideo.src = '';
                videoWrap.classList.add('hidden');
                previewImg.classList.remove('hidden');
                previewImg.src = slide.src;
            }
            pos.textContent = `${index + 1} / ${list.length}`;
            prev.classList.toggle('hidden', list.length < 2);
            next.classList.toggle('hidden', list.length < 2);
        };

        const updateCount = () => {
            const removed = document.querySelectorAll('.hapus-media:checked').length;
            const total = existing.length - removed + newUrls.length;
            $('gambar-counter').textContent = `${total} / ${MAX_GAMBAR}`;
            let msg = '';
            if (total > MAX_GAMBAR) msg = `Maksimal ${MAX_GAMBAR} gambar. Kurangi ${total - MAX_GAMBAR} gambar.`;
            else if (total < 1) msg = 'Karya harus memiliki minimal 1 gambar.';
            warning.textContent = msg;
            warning.classList.toggle('hidden', !msg);
            submit.disabled = !!msg;
        };

        prev.addEventListener('click', () => { const n = slides().length; index = (index - 1 + n) % n; render(); });
        next.addEventListener('click', () => { const n = slides().length; index = (index + 1) % n; render(); });

        inputGambar.addEventListener('change', () => {
            newUrls.forEach(u => URL.revokeObjectURL(u));
            newUrls = [...inputGambar.files].map(f => URL.createObjectURL(f));
            $('new-media').innerHTML = newUrls.map(u =>
                `<div class="relative aspect-square rounded-xl overflow-hidden border-2 border-emerald-500/50"><img src="${u}" class="w-full h-full object-cover" alt=""><span class="absolute bottom-1 left-1 bg-emerald-600 text-white text-[9px] font-bold px-1.5 py-0.5 rounded-full">Baru</span></div>`
            ).join('');
            updateCount(); render();
        });

        document.querySelectorAll('.hapus-media').forEach(c => c.addEventListener('change', () => { updateCount(); render(); }));

        inputVideo.addEventListener('input', () => {
            const url = inputVideo.value.trim();
            const status = $('video-status');
            const video = parseVideo(url);
            status.classList.toggle('hidden', !url);
            status.className = `text-[10px] font-bold mt-1 ${url ? '' : 'hidden'} ${video ? 'text-emerald-600' : 'text-red-500'}`;
            status.textContent = video ? `✓ Video ${video.label} terdeteksi. Muncul sebagai slide terakhir.` : 'Link belum dikenali. Gunakan link YouTube atau file Google Drive.';
            render();
        });

        const updateDesk = () => {
            const n = inputDesk.value.length;
            const counter = $('deskripsi-counter');
            counter.textContent = `${n} / ${MAX_DESKRIPSI}`;
            counter.classList.toggle('text-red-500', n >= MAX_DESKRIPSI);
            $('preview-deskripsi').textContent = inputDesk.value || 'Deskripsi karya akan muncul di sini.';
        };
        inputDesk.addEventListener('input', updateDesk);
        inputJudul.addEventListener('input', () => { $('preview-title').textContent = inputJudul.value || 'Judul Karya'; });

        updateDesk(); updateCount(); render();
        if (inputVideo.value) inputVideo.dispatchEvent(new Event('input'));
    });
</script>
