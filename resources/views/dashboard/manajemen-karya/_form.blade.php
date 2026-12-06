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
@endphp

<form method="POST"
      action="{{ $editing ? route('karya.update', $karya->id_karya) : route('karya.store') }}"
      enctype="multipart/form-data">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">

        <!-- FORM KIRI -->
        <div class="reveal revealed space-y-5">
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
                        <label class="block text-[10px] font-bold uppercase tracking-widest text-secondary mb-1.5">
                            Judul Karya
                        </label>
                        <input type="text" name="judul_karya" id="input-judul"
                            value="{{ old('judul_karya', $karya->judul_karya) }}"
                            placeholder="cth. Ilustrasi Nusantara"
                            class="w-full bg-cream-dark/50 border border-charcoal/10 rounded-xl px-4 py-2.5 text-xs text-charcoal placeholder-charcoal/40 focus:outline-none focus:border-merah-jcc focus:ring-1 focus:ring-merah-jcc transition-all" />
                        @error('judul_karya') <p class="text-red-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Deskripsi -->
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-widest text-secondary mb-1.5">
                            Deskripsi Karya
                        </label>
                        <textarea name="deskripsi_karya" id="input-deskripsi" rows="5"
                            placeholder="Ceritakan tentang karya Anda..."
                            class="w-full bg-cream-dark/50 border border-charcoal/10 rounded-xl px-4 py-2.5 text-xs text-charcoal placeholder-charcoal/40 focus:outline-none focus:border-merah-jcc focus:ring-1 focus:ring-merah-jcc transition-all resize-none">{{ old('deskripsi_karya', $karya->deskripsi_karya) }}</textarea>
                        @error('deskripsi_karya') <p class="text-red-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>

                    <!-- Link Video (Google Drive) -->
                    <div>
                        <label class="block text-[10px] font-bold uppercase tracking-widest text-secondary mb-1.5">
                            Link Video (Opsional)
                        </label>
                        <input type="url" name="link_video" id="input-video"
                            value="{{ old('link_video', $karya->link_video) }}"
                            placeholder="https://drive.google.com/file/d/xxxx/view?usp=sharing"
                            class="w-full bg-cream-dark/50 border border-charcoal/10 rounded-xl px-4 py-2.5 text-xs text-charcoal placeholder-charcoal/40 focus:outline-none focus:border-merah-jcc focus:ring-1 focus:ring-merah-jcc transition-all" />
                        <p class="text-[10px] text-secondary mt-1.5">Pastikan video di Google Drive sudah diatur ke "Siapa saja yang memiliki link".</p>
                        @error('link_video') <p class="text-red-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            <!-- Cover Image -->
            <div class="bg-white border border-charcoal/10 rounded-[24px] p-6 shadow-sm">
                <h2 class="font-headline font-bold text-sm text-charcoal mb-4">Foto Utama (Cover)</h2>
                <input type="file" name="foto_karya" id="input-gambar" accept="image/*"
                    class="w-full bg-cream-dark/50 border border-charcoal/10 rounded-xl px-4 py-2.5 text-xs text-charcoal focus:outline-none focus:border-merah-jcc focus:ring-1 focus:ring-merah-jcc transition-all" />
                @error('foto_karya') <p class="text-red-500 text-[10px] mt-1">{{ $message }}</p> @enderror
                @if ($editing && $karya->foto_karya)
                    <p class="text-[10px] text-secondary mt-1.5">Biarkan kosong jika tidak ingin mengganti gambar.</p>
                @endif
            </div>
        </div>

        <!-- PREVIEW KANAN -->
        <div class="lg:sticky lg:top-24 space-y-4">
            <div class="bg-white border border-charcoal/10 rounded-[32px] p-5 shadow-lg">
                <p class="text-[10px] font-bold uppercase tracking-widest text-secondary mb-3">Pratinjau Karya</p>

                <!-- Image / Video Area -->
                <div class="relative aspect-[16/9] rounded-[20px] overflow-hidden border border-charcoal/10 bg-cream-dark/30 mb-3">
                    <!-- Image Preview -->
                    <img id="preview-img" src="{{ $karya->foto_karya
                                ? asset('storage/' . $karya->foto_karya)
                                : 'https://images.unsplash.com/photo-1497366216548-37526070297c?q=80&w=800&auto=format&fit=crop' }}"
                         class="w-full h-full object-cover {{ $karya->link_video ? 'hidden' : '' }}" alt="Pratinjau Karya">
                    
                    <!-- Video Preview (Google Drive Iframe) -->
                    <div id="video-container" class="w-full h-full {{ $karya->link_video ? '' : 'hidden' }}">
                        <iframe id="preview-video" src="{{ $karya->link_video ? 'https://drive.google.com/file/d/' . (preg_match('/\/file\/d\/([a-zA-Z0-9_-]+)/', $karya->link_video, $m) ? $m[1] : '') . '/preview' : '' }}" class="w-full h-full" frameborder="0" allow="autoplay; encrypted-media" allowfullscreen></iframe>
                    </div>
                </div>

                <h3 id="preview-title" class="font-headline font-bold text-lg text-charcoal">
                    {{ $karya->judul_karya ?? 'Judul Karya' }}
                </h3>

                <p id="preview-deskripsi" class="font-body text-xs text-secondary leading-relaxed mt-1.5 line-clamp-3">
                    {{ $karya->deskripsi_karya ?? 'Deskripsi karya akan muncul di sini.' }}
                </p>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('karya.index') }}"
                   class="flex-1 text-center bg-cream-dark text-charcoal hover:bg-charcoal/10 px-5 py-3 rounded-full font-headline font-bold text-xs transition-colors">
                    Batal
                </a>
                <button type="submit"
                    class="flex-1 bg-merah-jcc hover:bg-rose-700 text-broken-white px-5 py-3 rounded-full font-headline font-bold text-xs shadow-lg shadow-merah-jcc/25 transition-all">
                    {{ $editing ? 'Perbarui Karya' : 'Simpan Karya' }}
                </button>
            </div>
        </div>
    </div>
</form>

<!-- SCRIPT LIVE PREVIEW -->
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const inputJudul = document.getElementById('input-judul');
        const inputDeskripsi = document.getElementById('input-deskripsi');
        const inputGambar = document.getElementById('input-gambar');
        const inputVideo = document.getElementById('input-video');
        
        const previewTitle = document.getElementById('preview-title');
        const previewDeskripsi = document.getElementById('preview-deskripsi');
        const previewImg = document.getElementById('preview-img');
        const videoContainer = document.getElementById('video-container');
        const previewVideo = document.getElementById('preview-video');

        // Helper to extract Google Drive ID
        const getDriveId = (url) => {
            const regex = /\/file\/d\/([a-zA-Z0-9_-]+)/;
            const match = url.match(regex);
            return match ? match[1] : null;
        };

        if (inputJudul) {
            inputJudul.addEventListener('input', (e) => {
                previewTitle.textContent = e.target.value || 'Judul Karya';
            });
        }
        if (inputDeskripsi) {
            inputDeskripsi.addEventListener('input', (e) => {
                previewDeskripsi.textContent = e.target.value || 'Deskripsi karya akan muncul di sini.';
            });
        }
        if (inputGambar) {
            inputGambar.addEventListener('change', (e) => {
                const file = e.target.files[0];
                if (file) {
                    previewImg.src = URL.createObjectURL(file);
                    // If uploading image, hide video preview temporarily to show image
                    videoContainer.classList.add('hidden');
                    previewImg.classList.remove('hidden');
                }
            });
        }
        if (inputVideo) {
            inputVideo.addEventListener('input', (e) => {
                const url = e.target.value;
                const driveId = getDriveId(url);
                
                if (driveId) {
                    previewVideo.src = `https://drive.google.com/file/d/${driveId}/preview`;
                    previewImg.classList.add('hidden');
                    videoContainer.classList.remove('hidden');
                } else {
                    // Revert back to image if no valid link or empty
                    videoContainer.classList.add('hidden');
                    previewImg.classList.remove('hidden');
                }
            });
        }
    });
</script>