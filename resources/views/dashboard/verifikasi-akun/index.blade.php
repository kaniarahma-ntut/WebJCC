@extends('dashboard.layouts.app')

@section('title', 'Verifikasi Akun - JCC')

@section('dashboard-content')
    <div class="max-w-6xl mx-auto space-y-6 md:space-y-8 pb-12 w-full">
        <div class="reveal revealed">
            <h1 class="font-headline text-3xl md:text-4xl font-extrabold text-charcoal tracking-tight">Verifikasi Akun Kreator</h1>
            <p class="font-body text-secondary text-sm md:text-base mt-2">Tinjau permintaan verifikasi dari Talent, Tenant, dan Komunitas.</p>
        </div>

        @if (session('success'))
            <div class="bg-emerald-500/10 border border-emerald-500/30 text-emerald-700 rounded-2xl px-5 py-3.5 flex items-center gap-3">
                <span class="material-symbols-outlined text-lg">check_circle</span>
                <p class="font-headline font-bold text-xs uppercase tracking-wider">{{ session('success') }}</p>
            </div>
        @endif

        <div class="bg-white border border-charcoal/10 rounded-[24px] shadow-sm overflow-hidden">
            <table class="w-full text-left">
                <thead class="bg-cream-dark/50 border-b border-charcoal/10 text-[10px] font-bold uppercase tracking-widest text-secondary/70">
                    <tr>
                        <th class="px-5 py-4">Nama Kreator</th>
                        <th class="px-5 py-4">Tipe Akun</th>
                        <th class="px-5 py-4">Status</th>
                        <th class="px-5 py-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-charcoal/5 text-xs">
                    @forelse ($users as $u)
                        <tr class="hover:bg-cream-dark/30 transition-colors">
                            <td class="px-5 py-4 font-headline font-bold text-charcoal">{{ $u->nama_user }}</td>
                            <td class="px-5 py-4 uppercase font-bold text-[10px] text-merah-jcc">{{ $u->user_role }}</td>
                            <td class="px-5 py-4">
                                @if($u->verification_status === 'pending')
                                    <span class="inline-flex items-center gap-1 bg-amber-500/10 text-amber-600 px-2 py-1 rounded-full font-bold uppercase tracking-wider">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span> Menunggu Review
                                    </span>
                                @elseif($u->verification_status === 'rejected')
                                    <span class="bg-red-500/10 text-red-600 px-2 py-1 rounded-full font-bold uppercase tracking-wider">Ditolak</span>
                                @else
                                    <span class="bg-charcoal/5 text-charcoal/60 px-2 py-1 rounded-full font-bold uppercase tracking-wider">Belum Mengajukan</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                <a href="{{ route('verifikasi-akun.show', $u->id_user) }}" class="inline-flex items-center gap-1.5 bg-charcoal/5 text-charcoal/70 hover:bg-merah-jcc hover:text-white px-3 py-2 rounded-xl text-[10px] font-bold transition-all">
                                    <span class="material-symbols-outlined text-[14px]">visibility</span> Tinjau
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-12 text-center text-secondary">Tidak ada pengajuan verifikasi saat ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection