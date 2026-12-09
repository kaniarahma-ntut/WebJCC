@php
    $editing = $editing ?? false;
    $user = $user ?? null;
    $nama = old('nama_user', $user->nama_user ?? '');
    $username = old('username', $user->username ?? '');
    $email = old('email', $user->email ?? '');
    $role = old('user_role', $user->user_role ?? 'user');
    $website = old('website', $user->website ?? '');
    $adminRole = old('admin_role', $user->admin_role ?? 'none');
@endphp

<form method="POST" action="{{ $editing ? route('manajemen-pengguna.update', $user->id_user) : route('manajemen-pengguna.store') }}"
    class="bg-white border border-charcoal/10 rounded-[32px] p-6 md:p-8 shadow-sm space-y-5">
    @csrf
    @if ($editing)
        @method('PUT')
    @endif

    @if ($errors->any())
        <div class="bg-red-500/10 text-red-600 border border-red-500/20 rounded-2xl px-4 py-3 text-xs font-bold space-y-1">
            @foreach ($errors->all() as $e)
                <p>{{ $e }}</p>
            @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="md:col-span-2">
            <label class="block text-[10px] font-bold uppercase tracking-widest text-secondary mb-1.5">Nama Lengkap</label>
            <input type="text" name="nama_user" value="{{ $nama }}" placeholder="cth. Rafi Ahmad"
                class="w-full bg-cream-dark/50 border border-charcoal/10 rounded-xl px-4 py-2.5 text-xs text-charcoal placeholder-charcoal/40 focus:outline-none focus:border-merah-jcc focus:ring-1 focus:ring-merah-jcc transition-all" />
        </div>
        <div>
            <label class="block text-[10px] font-bold uppercase tracking-widest text-secondary mb-1.5">Username</label>
            <input type="text" name="username" value="{{ $username }}" placeholder="cth. rafiahmad"
                class="w-full bg-cream-dark/50 border border-charcoal/10 rounded-xl px-4 py-2.5 text-xs text-charcoal placeholder-charcoal/40 focus:outline-none focus:border-merah-jcc focus:ring-1 focus:ring-merah-jcc transition-all" />
        </div>
        <div>
            <label class="block text-[10px] font-bold uppercase tracking-widest text-secondary mb-1.5">Email</label>
            <input type="email" name="email" value="{{ $email }}" placeholder="cth. rafi@mail.com"
                class="w-full bg-cream-dark/50 border border-charcoal/10 rounded-xl px-4 py-2.5 text-xs text-charcoal placeholder-charcoal/40 focus:outline-none focus:border-merah-jcc focus:ring-1 focus:ring-merah-jcc transition-all" />
        </div>

        <!-- Role Selection -->
        <div>
            <label class="block text-[10px] font-bold uppercase tracking-widest text-secondary mb-1.5">Peran (User Role)</label>
            <select name="user_role"
                class="w-full bg-cream-dark/50 border border-charcoal/10 rounded-xl px-4 py-2.5 text-xs text-charcoal focus:outline-none focus:border-merah-jcc focus:ring-1 focus:ring-merah-jcc transition-all">
                <option value="user" {{ $role === 'user' ? 'selected' : '' }}>Anggota Umum</option>
                <option value="komunitas" {{ $role === 'komunitas' ? 'selected' : '' }}>Komunitas</option>
                <option value="talent" {{ $role === 'talent' ? 'selected' : '' }}>Talent / Kreator</option>
                <option value="tenant" {{ $role === 'tenant' ? 'selected' : '' }}>Tenant</option>
            </select>
        </div>

        <!-- Admin Role (Only visible to Admin JCC), saat tambah maupun edit -->
        @if(auth()->user()->admin_role === 'admin_JCC')
            @php $akunSendiri = $editing && $user && (int) $user->id_user === (int) auth()->id(); @endphp
            <div>
                <label class="block text-[10px] font-bold uppercase tracking-widest text-merah-jcc mb-1.5">Akses Sistem (Admin Role)</label>
                <select name="admin_role" {{ $akunSendiri ? 'disabled' : '' }}
                    class="w-full bg-merah-jcc/5 border border-merah-jcc/20 rounded-xl px-4 py-2.5 text-xs text-charcoal focus:outline-none focus:border-merah-jcc focus:ring-1 focus:ring-merah-jcc transition-all disabled:opacity-60 disabled:cursor-not-allowed">
                    <option value="none" {{ $adminRole === 'none' ? 'selected' : '' }}>Bukan Admin (Akses Biasa)</option>
                    <option value="admin_JCC" {{ $adminRole === 'admin_JCC' ? 'selected' : '' }}>Admin JCC (Akses Penuh)</option>
                    <option value="admin_Disporabudpar" {{ $adminRole === 'admin_Disporabudpar' ? 'selected' : '' }}>Admin Disporabudpar (Review & Upload)</option>
                </select>
                @if ($akunSendiri)
                    <p class="mt-1.5 text-[10px] text-secondary">Anda tidak dapat mengubah akses admin akun Anda sendiri.</p>
                @endif
            </div>
        @else
            <!-- Empty div to keep the grid layout balanced if not admin -->
            <div></div>
        @endif

        <!-- Website (Full Width) -->
        <div class="md:col-span-2">
            <label class="block text-[10px] font-bold uppercase tracking-widest text-secondary mb-1.5">Website / Portofolio (opsional)</label>
            <input type="url" name="website" value="{{ $website }}" placeholder="https://portofoliomu.com"
                class="w-full bg-cream-dark/50 border border-charcoal/10 rounded-xl px-4 py-2.5 text-xs text-charcoal placeholder-charcoal/40 focus:outline-none focus:border-merah-jcc focus:ring-1 focus:ring-merah-jcc transition-all" />
        </div>

        <!-- Verification Status -->
        @if($editing && $user && in_array($user->user_role, ['talent', 'tenant', 'komunitas']))
            <div class="md:col-span-2 pt-4 border-t border-charcoal/10">
                <label class="block text-[10px] font-bold uppercase tracking-widest text-secondary mb-1.5">Status Verifikasi Akun</label>
                <select name="verification_status"
                    class="w-full bg-cream-dark/50 border border-charcoal/10 rounded-xl px-4 py-2.5 text-xs text-charcoal focus:outline-none focus:border-merah-jcc focus:ring-1 focus:ring-merah-jcc transition-all">
                    <option value="not_requested" {{ $user->verification_status === 'not_requested' ? 'selected' : '' }}>Belum Mengajukan</option>
                    <option value="pending" {{ $user->verification_status === 'pending' ? 'selected' : '' }}>Menunggu Review</option>
                    <option value="verified" {{ $user->verification_status === 'verified' ? 'selected' : '' }}>Terverifikasi</option>
                    <option value="rejected" {{ $user->verification_status === 'rejected' ? 'selected' : '' }}>Ditolak</option>
                </select>
            </div>
        @endif

        <!-- Password -->
        <div class="md:col-span-2">
            <label class="block text-[10px] font-bold uppercase tracking-widest text-secondary mb-1.5">
                Password <span class="text-charcoal/40 normal-case">{{ $editing ? '(kosongkan jika tidak diubah)' : '' }}</span>
            </label>
            <input type="password" name="password" placeholder="Minimal 6 karakter"
                class="w-full bg-cream-dark/50 border border-charcoal/10 rounded-xl px-4 py-2.5 text-xs text-charcoal placeholder-charcoal/40 focus:outline-none focus:border-merah-jcc focus:ring-1 focus:ring-merah-jcc transition-all" />
        </div>
    </div>

    <div class="flex items-center gap-3 pt-2">
        <a href="{{ route('manajemen-pengguna') }}"
            class="flex-1 md:flex-none text-center bg-cream-dark text-charcoal hover:bg-charcoal/10 px-6 py-3 rounded-full font-headline font-bold text-xs transition-colors">Batal</a>
        <button type="submit"
            class="flex-1 md:flex-none bg-merah-jcc hover:bg-rose-700 text-broken-white px-6 py-3 rounded-full font-headline font-bold text-xs shadow-lg shadow-merah-jcc/25 transition-all">
            {{ $editing ? 'Perbarui Pengguna' : 'Simpan Pengguna' }}
        </button>
    </div>
</form>