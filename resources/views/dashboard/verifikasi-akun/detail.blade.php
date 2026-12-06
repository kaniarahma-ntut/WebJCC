@extends('dashboard.layouts.app')

@section('title', 'Tinjau Verifikasi - JCC')

@section('dashboard-content')
    @php
        $statusMap = [
            'not_requested' => ['label' => 'Belum Mengajukan', 'bg' => 'bg-charcoal/5', 'text' => 'text-charcoal/60', 'border' => 'border-charcoal/10', 'dot' => 'bg-charcoal/30', 'pulse' => false],
            'pending'       => ['label' => 'Menunggu Review', 'bg' => 'bg-amber-500/10', 'text' => 'text-amber-600', 'border' => 'border-amber-500/20', 'dot' => 'bg-amber-500', 'pulse' => true],
            'verified'      => ['label' => 'Terverifikasi',    'bg' => 'bg-emerald-500/10', 'text' => 'text-emerald-600', 'border' => 'border-emerald-500/20', 'dot' => 'bg-emerald-500', 'pulse' => false],
            'rejected'      => ['label' => 'Ditolak',          'bg' => 'bg-red-500/10', 'text' => 'text-red-600', 'border' => 'border-red-500/20', 'dot' => 'bg-red-500', 'pulse' => false],
        ];
        $status = $statusMap[$user->verification_status] ?? $statusMap['not_requested'];
    @endphp

    <div class="max-w-6xl mx-auto space-y-6 md:space-y-8 pb-12 w-full">

        @if (session('success'))
            <div class="reveal revealed bg-emerald-50 border border-emerald-500/30 rounded-2xl p-4 flex items-center gap-3">
                <span class="material-symbols-outlined text-emerald-600">check_circle</span>
                <p class="text-sm text-emerald-700 font-headline font-bold">{{ session('success') }}</p>
            </div>
        @endif

        <!-- HEADER -->
        <div class="reveal revealed flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <a href="{{ route('verifikasi-akun.index') }}"
                    class="inline-flex items-center gap-1.5 text-xs font-bold text-secondary hover:text-merah-jcc transition-colors mb-3">
                    <span class="material-symbols-outlined text-[16px]">arrow_back</span> Kembali ke Daftar
                </a>
                <div class="flex items-center gap-3 flex-wrap">
                    <h1 class="font-headline text-3xl md:text-4xl font-extrabold text-charcoal tracking-tight">
                        {{ $user->nama_user }}
                    </h1>
                    <span class="{{ $status['bg'] }} {{ $status['text'] }} px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-widest border {{ $status['border'] }} shadow-sm flex items-center gap-1.5">
                        <span class="w-1.5 h-1.5 rounded-full {{ $status['dot'] }} {{ $status['pulse'] ? 'animate-pulse' : '' }}"></span>
                        {{ $status['label'] }}
                    </span>
                </div>
                <p class="font-body text-secondary text-sm md:text-base mt-2 max-w-2xl">
                    Tipe akun: <strong class="text-merah-jcc uppercase">{{ $user->user_role }}</strong>
                </p>
            </div>
        </div>

        <!-- DETAIL GRID -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8">

            <!-- INFO KIRI -->
            <div class="reveal reveal-delay-2 bg-white border border-charcoal/10 rounded-[32px] p-6 md:p-8 shadow-sm">
                <div class="flex justify-between items-start mb-6 pb-6 border-b border-charcoal/5">
                    <div>
                        <p class="text-[9px] font-bold text-secondary/60 uppercase tracking-widest mb-1">Informasi Akun</p>
                        <h2 class="font-headline font-extrabold text-2xl text-charcoal">@ {{ $user->username }}</h2>
                    </div>
                    <div class="bg-charcoal/5 p-2 rounded-xl text-charcoal/50">
                        <span class="material-symbols-outlined">badge</span>
                    </div>
                </div>

                <div class="space-y-5">
                    <div class="flex gap-4">
                        <div class="w-11 h-11 rounded-2xl bg-merah-jcc/5 text-merah-jcc flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined">person</span>
                        </div>
                        <div>
                            <p class="text-[9px] font-bold text-secondary/60 uppercase tracking-widest mb-0.5">Nama Lengkap</p>
                            <p class="font-headline font-bold text-base text-charcoal">{{ $user->nama_user }}</p>
                            <p class="text-xs text-secondary mt-0.5">{{ $user->email }}</p>
                        </div>
                    </div>

                    <div class="flex gap-4">
                        <div class="w-11 h-11 rounded-2xl bg-blue-500/10 text-blue-600 flex items-center justify-center shrink-0">
                            <span class="material-symbols-outlined">link</span>
                        </div>
                        <div>
                            <p class="text-[9px] font-bold text-secondary/60 uppercase tracking-widest mb-0.5">Website / Portofolio</p>
                            @if($user->website)
                                <a href="{{ $user->website }}" target="_blank" class="text-sm font-headline font-bold text-merah-jcc hover:underline break-all">
                                    {{ $user->website }}
                                </a>
                            @else
                                <span class="inline-flex items-center gap-1.5 bg-red-500/10 text-red-600 px-2.5 py-1 rounded-md text-xs font-bold mt-1">
                                    <span class="material-symbols-outlined text-[14px]">warning</span>
                                    Tidak ada website/portofolio!
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- ACTIONS KANAN -->
            <div class="flex flex-col gap-6">
                <div class="reveal reveal-delay-3 bg-white border border-charcoal/10 rounded-[32px] p-6 md:p-8 shadow-sm">
                    <h2 class="font-headline font-bold text-lg text-charcoal mb-6 flex items-center gap-2">
                        <span class="material-symbols-outlined text-merah-jcc text-xl">gavel</span>
                        Keputusan Verifikasi
                    </h2>

                    <form method="POST" action="{{ route('verifikasi-akun.update', $user->id_user) }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <!-- Status Selector -->
                        <div>
                            <label class="text-[10px] font-bold text-secondary uppercase tracking-widest mb-1 block">Ubah Status Menjadi:</label>
                            <select name="verification_status" class="w-full border border-charcoal/10 rounded-2xl px-4 py-3 text-sm text-charcoal focus:outline-none focus:border-merah-jcc">
                                <option value="not_requested" {{ $user->verification_status == 'not_requested' ? 'selected' : '' }}>Belum Mengajukan</option>
                                <option value="pending" {{ $user->verification_status == 'pending' ? 'selected' : '' }}>Menunggu Review</option>
                                <option value="verified" {{ $user->verification_status == 'verified' ? 'selected' : '' }}>Terverifikasi</option>
                                <option value="rejected" {{ $user->verification_status == 'rejected' ? 'selected' : '' }}>Ditolak</option>
                            </select>
                        </div>

                        <button type="submit" class="w-full py-3 rounded-2xl font-headline font-bold text-xs uppercase tracking-wider bg-charcoal text-broken-white hover:bg-charcoal/80 transition-colors flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined text-[16px]">save</span> Simpan Perubahan
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection