@extends('dashboard.layouts.app')

@section('title', 'Statistik Karya - JCC')

@php
    $fmt = fn ($n) => number_format($n, 0, ',', '.');
    $rentang = $start->locale('id')->translatedFormat('j M') . ' – ' . $today->locale('id')->translatedFormat('j M Y');
    $query = fn (array $extra) => route('karya.statistik', array_filter(array_merge(
        ['periode' => $periode, 'karya' => $karyaId, 'kreator' => $kreatorId], $extra
    )));
    $maxRank = max(1, (int) $karyas->max('views_periode'));
    $maxHari = max(1, max(array_column($polaHari, 'value')));
    $hariRamai = collect($polaHari)->sortByDesc('value')->first();
@endphp

@section('dashboard-content')
    <div class="max-w-6xl mx-auto space-y-6 md:space-y-8 pb-12 w-full">

        <!-- HEADER -->
        <div class="reveal revealed flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div>
                <h1 class="font-headline text-3xl md:text-4xl font-extrabold text-charcoal tracking-tight">Statistik Karya</h1>
                <p class="font-body text-secondary text-sm md:text-base mt-2 max-w-2xl">
                    {{ $isAdmin ? 'Pantau penayangan seluruh karya kreator di JCC.' : 'Lihat seberapa banyak orang yang menikmati karyamu, dan kapan mereka paling aktif.' }}
                </p>
            </div>
            <a href="{{ route('karya.index') }}"
                class="inline-flex items-center justify-center gap-2 border border-charcoal/10 bg-white text-charcoal px-5 py-2.5 rounded-full font-headline font-bold text-xs hover:border-merah-jcc hover:text-merah-jcc transition-all shrink-0">
                <span class="material-symbols-outlined text-sm">palette</span> Kelola Karya
            </a>
        </div>

        @if ($karyas->isEmpty())
            <!-- EMPTY STATE -->
            <div class="text-center py-20 bg-white border border-charcoal/10 rounded-[32px] shadow-sm">
                <div class="w-24 h-24 mx-auto rounded-full bg-charcoal/5 text-charcoal/30 flex items-center justify-center mb-4">
                    <span class="material-symbols-outlined text-5xl">insights</span>
                </div>
                <h3 class="font-headline font-bold text-xl text-charcoal mb-1">Belum ada karya untuk dianalisis</h3>
                <p class="text-sm text-secondary mb-6">Statistik akan muncul setelah karya diunggah dan dilihat pengunjung.</p>
                <a href="{{ route('karya.create') }}" class="inline-flex items-center gap-2 bg-merah-jcc text-broken-white px-6 py-3 rounded-full font-headline font-bold text-xs shadow-lg hover:bg-rose-700 transition-all">
                    <span class="material-symbols-outlined text-sm">add</span> Tambah Karya
                </a>
            </div>
        @else

        <!-- FILTER (satu baris, berlaku untuk semua angka di bawahnya) -->
        <form method="GET" action="{{ route('karya.statistik') }}" id="stat-filter"
            class="reveal revealed flex flex-wrap items-center gap-3">
            <input type="hidden" name="periode" value="{{ $periode }}">
            <div class="inline-flex bg-white border border-charcoal/10 rounded-full p-1 shadow-sm" role="group" aria-label="Periode">
                @foreach (\App\Http\Controllers\KaryaStatistikController::PERIODE as $p)
                    <a href="{{ $query(['periode' => $p]) }}" @if ($p === $periode) aria-current="true" @endif
                        class="px-4 py-1.5 rounded-full font-headline font-bold text-[11px] transition-colors {{ $p === $periode ? 'bg-charcoal text-broken-white' : 'text-charcoal/60 hover:text-charcoal' }}">
                        {{ $p }} hari
                    </a>
                @endforeach
            </div>

            @if ($isAdmin && $kreators->isNotEmpty())
                <label class="sr-only" for="filter-kreator">Kreator</label>
                <select id="filter-kreator" name="kreator" onchange="this.form.karya.value=''; this.form.submit()"
                    class="bg-white border border-charcoal/10 rounded-full pl-4 pr-9 py-2 text-xs font-semibold text-charcoal shadow-sm focus:border-merah-jcc focus:ring-1 focus:ring-merah-jcc">
                    <option value="">Semua kreator</option>
                    @foreach ($kreators as $k)
                        <option value="{{ $k->id_user }}" @selected($kreatorId === $k->id_user)>{{ $k->nama_user }}</option>
                    @endforeach
                </select>
            @endif

            <label class="sr-only" for="filter-karya">Karya</label>
            <select id="filter-karya" name="karya" onchange="this.form.submit()"
                class="bg-white border border-charcoal/10 rounded-full pl-4 pr-9 py-2 text-xs font-semibold text-charcoal shadow-sm max-w-[260px] focus:border-merah-jcc focus:ring-1 focus:ring-merah-jcc">
                <option value="">Semua karya ({{ $karyas->count() }})</option>
                @foreach ($karyas as $k)
                    <option value="{{ $k->id_karya }}" @selected($karyaId === $k->id_karya)>{{ \Illuminate\Support\Str::limit($k->judul_karya, 40) }}</option>
                @endforeach
            </select>

            <span class="text-[11px] text-secondary font-semibold">{{ $rentang }}</span>
        </form>

        @if ($fokus)
            <div class="reveal revealed flex items-center gap-3 bg-white border border-charcoal/10 rounded-2xl p-3 pr-5 shadow-sm w-fit max-w-full">
                <img src="{{ $fokus->coverUrl() }}" alt="" class="w-12 h-12 rounded-xl object-cover shrink-0">
                <div class="min-w-0">
                    <p class="font-headline font-bold text-sm text-charcoal truncate">{{ $fokus->judul_karya }}</p>
                    <p class="text-[11px] text-secondary">
                        @if ($isAdmin) oleh {{ $fokus->user?->nama_user }} · @endif
                        diunggah {{ $fokus->created_at->locale('id')->translatedFormat('j F Y') }}
                    </p>
                </div>
                <a href="{{ $query(['karya' => null]) }}" class="ml-2 text-charcoal/40 hover:text-merah-jcc" aria-label="Tampilkan semua karya">
                    <span class="material-symbols-outlined text-base">close</span>
                </a>
            </div>
        @endif

        <!-- RINGKASAN -->
        <div class="reveal revealed grid grid-cols-2 lg:grid-cols-4 gap-3 md:gap-4" id="stat-tiles">
            <div class="col-span-2 lg:col-span-1 bg-white border border-charcoal/10 rounded-[24px] p-5 shadow-sm">
                <p class="text-xs font-semibold text-secondary">Penayangan {{ $periode }} hari</p>
                <p class="font-headline font-extrabold text-5xl text-charcoal mt-1" data-stat="periode">{{ $fmt($stats['periode']) }}</p>
                @if ($stats['delta'] === null)
                    <p class="text-[11px] text-secondary mt-2">Belum ada pembanding dari {{ $periode }} hari sebelumnya</p>
                @else
                    @php $naik = $stats['delta'] >= 0; @endphp
                    <p class="text-[11px] mt-2 leading-relaxed">
                        <span class="inline-flex items-center gap-1 font-bold whitespace-nowrap {{ $naik ? 'text-emerald-700' : 'text-red-700' }}">
                            <span class="material-symbols-outlined text-sm">{{ $naik ? 'trending_up' : 'trending_down' }}</span>
                            {{ $naik ? 'Naik' : 'Turun' }} {{ number_format(abs($stats['delta']), 1, ',', '.') }}%
                        </span>
                        <span class="block font-semibold text-secondary">vs {{ $periode }} hari sebelumnya ({{ $fmt($stats['sebelumnya']) }})</span>
                    </p>
                @endif
            </div>
            <div class="bg-white border border-charcoal/10 rounded-[24px] p-5 shadow-sm">
                <p class="text-xs font-semibold text-secondary">Pengunjung unik</p>
                <p class="font-headline font-extrabold text-3xl text-charcoal mt-1" data-stat="unik">{{ $fmt($stats['unik']) }}</p>
                <p class="text-[11px] text-secondary mt-2">orang berbeda dalam periode ini</p>
            </div>
            <div class="bg-white border border-charcoal/10 rounded-[24px] p-5 shadow-sm">
                <p class="text-xs font-semibold text-secondary">Rata-rata per hari</p>
                <p class="font-headline font-extrabold text-3xl text-charcoal mt-1">{{ number_format($stats['rataRata'], 1, ',', '.') }}</p>
                <p class="text-[11px] text-secondary mt-2">
                    @if ($stats['puncak'])
                        Tertinggi {{ $fmt($stats['puncak']['value']) }} pada {{ $stats['puncak']['label'] }}
                    @else
                        Belum ada penayangan
                    @endif
                </p>
            </div>
            <div class="bg-white border border-charcoal/10 rounded-[24px] p-5 shadow-sm">
                <p class="text-xs font-semibold text-secondary">Total sepanjang waktu</p>
                <p class="font-headline font-extrabold text-3xl text-charcoal mt-1" data-stat="total">{{ $fmt($stats['total']) }}</p>
                <p class="text-[11px] text-secondary mt-2">{{ $fokus ? 'sejak karya diunggah' : 'dari ' . $karyas->count() . ' karya' }}</p>
            </div>
        </div>

        <!-- TREN HARIAN -->
        <section class="reveal revealed bg-white border border-charcoal/10 rounded-[32px] p-5 md:p-7 shadow-sm">
            <div class="flex flex-wrap items-baseline justify-between gap-2 mb-4">
                <div>
                    <h2 class="font-headline font-bold text-lg text-charcoal">Penayangan harian</h2>
                    <p class="text-xs text-secondary">{{ $fokus ? $fokus->judul_karya : ($isAdmin && ! $kreatorId ? 'Semua karya' : 'Semua karyamu') }} · {{ $rentang }}</p>
                </div>
                @if ($stats['periode'] === 0)
                    <p class="text-xs text-secondary">Belum ada penayangan di periode ini. Bagikan link <a href="{{ route('karya.public') }}" target="_blank" class="font-bold text-merah-jcc hover:underline">/karya</a> agar lebih banyak orang melihatnya.</p>
                @endif
            </div>

            <div id="trend-chart" class="relative w-full h-[260px] select-none" data-series='@json($series)'></div>

            <details class="mt-4 group">
                <summary class="cursor-pointer text-xs font-bold text-charcoal/60 hover:text-merah-jcc inline-flex items-center gap-1">
                    <span class="material-symbols-outlined text-sm group-open:rotate-90 transition-transform">chevron_right</span>
                    Lihat sebagai tabel
                </summary>
                <div class="mt-3 max-h-64 overflow-y-auto border border-charcoal/10 rounded-2xl">
                    <table class="w-full text-xs">
                        <thead class="bg-charcoal/[0.03] text-secondary sticky top-0">
                            <tr><th class="text-left font-semibold px-4 py-2">Tanggal</th><th class="text-right font-semibold px-4 py-2">Penayangan</th></tr>
                        </thead>
                        <tbody class="divide-y divide-charcoal/5 tabular-nums">
                            @foreach (array_reverse($series) as $row)
                                <tr><td class="px-4 py-1.5 text-charcoal">{{ $row['full'] }}</td><td class="px-4 py-1.5 text-right font-semibold text-charcoal">{{ $fmt($row['value']) }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        </section>

        <div class="grid grid-cols-1 {{ $fokus ? '' : 'lg:grid-cols-2' }} gap-6">
            @unless ($fokus)
                <!-- PERINGKAT KARYA -->
                <section class="reveal revealed bg-white border border-charcoal/10 rounded-[32px] p-5 md:p-7 shadow-sm">
                    <h2 class="font-headline font-bold text-lg text-charcoal">Karya terpopuler</h2>
                    <p class="text-xs text-secondary mb-5">Penayangan dalam {{ $periode }} hari terakhir</p>

                    @if ($stats['terpopuler'])
                        <ol class="space-y-3" id="rank-list">
                            @foreach ($karyas->where('views_periode', '>', 0)->take(5) as $k)
                                <li>
                                    <a href="{{ $query(['karya' => $k->id_karya]) }}"
                                        class="stat-tip block rounded-xl p-1 -m-1 hover:bg-charcoal/[0.03] focus:outline-none focus-visible:ring-2 focus-visible:ring-merah-jcc"
                                        data-tip-value="{{ $fmt($k->views_periode) }} penayangan"
                                        data-tip-label="{{ $k->judul_karya }} · {{ $fmt($k->views_count) }} sepanjang waktu">
                                        <div class="flex items-center justify-between gap-3 text-xs mb-1">
                                            <span class="font-semibold text-charcoal truncate">{{ $loop->iteration }}. {{ $k->judul_karya }}</span>
                                            @if ($isAdmin)<span class="text-secondary truncate shrink-0 max-w-[40%]">{{ $k->user?->nama_user }}</span>@endif
                                        </div>
                                        {{-- Nilai di ujung batang; 3.5rem disisakan untuk label. --}}
                                        <div class="flex items-center gap-2">
                                            <div class="h-3 bg-merah-jcc rounded-r-[4px] shrink-0" style="width: calc((100% - 3.5rem) * {{ round(max(0.02, $k->views_periode / $maxRank), 4) }})"></div>
                                            <span class="text-xs font-bold text-charcoal tabular-nums">{{ $fmt($k->views_periode) }}</span>
                                        </div>
                                    </a>
                                </li>
                            @endforeach
                        </ol>
                        <p class="text-[11px] text-secondary mt-4">Klik karya untuk melihat statistiknya sendiri.</p>
                    @else
                        <p class="text-sm text-secondary py-8 text-center">Belum ada karya yang dilihat dalam {{ $periode }} hari terakhir.</p>
                    @endif
                </section>
            @endunless

            <!-- POLA HARI -->
            <section class="reveal revealed bg-white border border-charcoal/10 rounded-[32px] p-5 md:p-7 shadow-sm">
                <h2 class="font-headline font-bold text-lg text-charcoal">Hari paling ramai</h2>
                <p class="text-xs text-secondary mb-5">Total penayangan per hari dalam seminggu, 90 hari terakhir</p>

                @if ($hariRamai['value'] > 0)
                    <div class="flex items-end justify-between gap-2 h-40" id="weekday-chart">
                        @foreach ($polaHari as $h)
                            <div class="stat-tip flex-1 h-full flex flex-col items-center justify-end gap-1 rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-merah-jcc"
                                tabindex="0" data-tip-value="{{ $fmt($h['value']) }} penayangan" data-tip-label="{{ $h['label'] }}"
                                aria-label="{{ $h['label'] }}: {{ $h['value'] }} penayangan">
                                <span class="text-[11px] font-bold text-charcoal tabular-nums">{{ $h['value'] > 0 ? $fmt($h['value']) : '' }}</span>
                                <div class="w-full max-w-[24px] rounded-t-[4px] {{ $h['label'] === $hariRamai['label'] ? 'bg-merah-jcc' : 'bg-merah-jcc/35' }}"
                                    style="height: {{ $h['value'] > 0 ? max(4, $h['value'] / $maxHari * 100) : 0 }}%"></div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex justify-between gap-2 mt-2 border-t border-charcoal/10 pt-2">
                        @foreach ($polaHari as $h)
                            <span class="flex-1 text-center text-[11px] text-secondary font-semibold">{{ $h['short'] }}</span>
                        @endforeach
                    </div>
                    <p class="text-xs text-charcoal mt-4 bg-charcoal/[0.03] rounded-2xl px-4 py-3">
                        <span class="material-symbols-outlined text-sm align-middle text-merah-jcc">lightbulb</span>
                        Pengunjung paling aktif di hari <strong>{{ $hariRamai['label'] }}</strong>. Coba bagikan karya baru menjelang hari itu.
                    </p>
                @else
                    <p class="text-sm text-secondary py-8 text-center">Pola akan terlihat setelah ada penayangan.</p>
                @endif
            </section>
        </div>

        <!-- RINCIAN PER KARYA -->
        @unless ($fokus)
            <section class="reveal revealed bg-white border border-charcoal/10 rounded-[32px] p-5 md:p-7 shadow-sm">
                <h2 class="font-headline font-bold text-lg text-charcoal mb-4">Rincian per karya</h2>
                <div class="overflow-x-auto -mx-5 md:-mx-7 px-5 md:px-7">
                    <table class="w-full text-xs min-w-[640px]">
                        <thead class="text-secondary border-b border-charcoal/10">
                            <tr>
                                <th class="text-left font-semibold py-2 pr-3">Karya</th>
                                <th class="text-right font-semibold py-2 px-3">{{ $periode }} hari</th>
                                <th class="text-right font-semibold py-2 px-3">Perubahan</th>
                                <th class="text-right font-semibold py-2 px-3">Total</th>
                                <th class="text-right font-semibold py-2 pl-3">Rata-rata/hari sejak unggah</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-charcoal/5 tabular-nums">
                            @foreach ($karyas as $k)
                                @php
                                    $umur = max(1, (int) $k->created_at->copy()->startOfDay()->diffInDays($today) + 1);
                                    $selisih = $k->views_periode - $k->views_sebelumnya;
                                @endphp
                                <tr>
                                    <td class="py-2.5 pr-3">
                                        <a href="{{ $query(['karya' => $k->id_karya]) }}" class="flex items-center gap-3 group">
                                            <img src="{{ $k->coverUrl() }}" alt="" class="w-9 h-9 rounded-lg object-cover shrink-0">
                                            <span class="min-w-0">
                                                <span class="block font-semibold text-charcoal group-hover:text-merah-jcc truncate max-w-[260px]">{{ $k->judul_karya }}</span>
                                                @if ($isAdmin)<span class="block text-[11px] text-secondary truncate">{{ $k->user?->nama_user }}</span>@endif
                                            </span>
                                        </a>
                                    </td>
                                    <td class="text-right py-2.5 px-3 font-bold text-charcoal">{{ $fmt($k->views_periode) }}</td>
                                    <td class="text-right py-2.5 px-3 font-semibold {{ $selisih > 0 ? 'text-emerald-700' : ($selisih < 0 ? 'text-red-700' : 'text-secondary') }}">
                                        {{ $selisih > 0 ? '▲ +' . $fmt($selisih) : ($selisih < 0 ? '▼ ' . $fmt($selisih) : '—') }}
                                    </td>
                                    <td class="text-right py-2.5 px-3 text-charcoal">{{ $fmt($k->views_count) }}</td>
                                    <td class="text-right py-2.5 pl-3 text-charcoal">{{ number_format($k->views_count / $umur, 1, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endunless

        <p class="text-[11px] text-secondary">
            Penayangan dihitung saat pengunjung membuka karya di <a href="{{ route('karya.public') }}" class="font-bold text-merah-jcc hover:underline" target="_blank">/karya</a>,
            maksimal sekali per pengunjung per karya per hari. Kunjungan pemilik karya dan bot tidak dihitung.
            Pengunjung tanpa akun dikenali dari sesi browser-nya, jadi angka pengunjung unik adalah perkiraan.
        </p>
        @endif
    </div>

    <!-- TOOLTIP (dipakai bersama oleh grafik garis dan batang) -->
    <div id="stat-tooltip" role="status" aria-live="polite"
        class="pointer-events-none fixed z-[120] hidden bg-charcoal text-broken-white rounded-xl px-3 py-2 shadow-xl">
        <p class="font-headline font-extrabold text-sm" data-tip="value"></p>
        <p class="text-[11px] text-broken-white/70" data-tip="label"></p>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const tip = document.getElementById('stat-tooltip');
        const showTip = (value, label, x, y) => {
            tip.querySelector('[data-tip="value"]').textContent = value;
            tip.querySelector('[data-tip="label"]').textContent = label;
            tip.classList.remove('hidden');
            const r = tip.getBoundingClientRect();
            tip.style.left = Math.min(window.innerWidth - r.width - 8, Math.max(8, x - r.width / 2)) + 'px';
            tip.style.top = Math.max(8, y - r.height - 12) + 'px';
        };
        const hideTip = () => tip.classList.add('hidden');

        // Tooltip untuk batang (peringkat & pola hari): hover maupun fokus keyboard.
        document.querySelectorAll('.stat-tip').forEach(el => {
            const show = (x, y) => showTip(el.dataset.tipValue, el.dataset.tipLabel, x, y);
            el.addEventListener('pointermove', e => show(e.clientX, e.clientY));
            el.addEventListener('focus', () => { const r = el.getBoundingClientRect(); show(r.left + r.width / 2, r.top); });
            el.addEventListener('pointerleave', hideTip);
            el.addEventListener('blur', hideTip);
        });

        // ---------------------------------------------------- GRAFIK GARIS
        const box = document.getElementById('trend-chart');
        if (!box) return;
        const data = JSON.parse(box.dataset.series);
        const NS = 'http://www.w3.org/2000/svg';
        const RED = '#D62828', GRID = '#EBEBEA', INK = '#5f5e5a', SURFACE = '#ffffff';
        const fmt = n => n.toLocaleString('id-ID');

        const niceStep = raw => {
            const p = Math.pow(10, Math.floor(Math.log10(raw)));
            const f = raw / p;
            return (f <= 1 ? 1 : f <= 2 ? 2 : f <= 5 ? 5 : 10) * p;
        };

        const el = (name, attrs, parent) => {
            const n = document.createElementNS(NS, name);
            for (const k in attrs) n.setAttribute(k, attrs[k]);
            parent && parent.appendChild(n);
            return n;
        };
        const text = (parent, x, y, str, attrs = {}) => {
            const t = el('text', { x, y, fill: INK, 'font-size': 11, 'font-family': 'inherit', ...attrs }, parent);
            t.textContent = str;
            return t;
        };

        let active = data.length - 1;

        function render() {
            box.replaceChildren();
            const W = box.clientWidth, H = box.clientHeight;
            const pad = { l: 36, r: 16, t: 24, b: 28 };
            const n = data.length;
            const max = Math.max(...data.map(d => d.value));
            const step = max <= 4 ? 1 : niceStep(max / 4);
            const top = Math.max(4, Math.ceil(max / step) * step);
            const x = i => pad.l + (n === 1 ? 0 : i * (W - pad.l - pad.r) / (n - 1));
            const y = v => pad.t + (1 - v / top) * (H - pad.t - pad.b);

            const total = data.reduce((s, d) => s + d.value, 0);
            const svg = el('svg', {
                width: W, height: H, tabindex: 0, role: 'img', class: 'focus:outline-none',
                'aria-label': `Grafik penayangan harian, ${n} hari, total ${total} penayangan. Gunakan panah kiri dan kanan untuk membaca nilai per hari.`,
            }, box);

            // Grid & sumbu Y (hairline, solid, recessive)
            for (let v = 0; v <= top; v += step) {
                el('line', { x1: pad.l, x2: W - pad.r, y1: y(v), y2: y(v), stroke: GRID, 'stroke-width': 1 }, svg);
                text(svg, pad.l - 8, y(v) + 4, fmt(v), { 'text-anchor': 'end', 'font-variant-numeric': 'tabular-nums' });
            }

            // Label sumbu X, dihitung mundur dari hari ini
            const every = n <= 7 ? 1 : n <= 30 ? 7 : 15;
            data.forEach((d, i) => {
                if ((n - 1 - i) % every === 0) {
                    text(svg, x(i), H - 8, d.label, { 'text-anchor': i === 0 ? 'start' : i === n - 1 ? 'end' : 'middle' });
                }
            });

            // Area (~10%) + garis 2px
            const pts = data.map((d, i) => `${x(i)},${y(d.value)}`);
            el('path', { d: `M${x(0)},${y(0)} L${pts.join(' L')} L${x(n - 1)},${y(0)} Z`, fill: RED, 'fill-opacity': 0.1 }, svg);
            el('path', { d: `M${pts.join(' L')}`, fill: 'none', stroke: RED, 'stroke-width': 2, 'stroke-linejoin': 'round', 'stroke-linecap': 'round' }, svg);

            // Label selektif: hanya titik puncak
            if (max > 0) {
                const pi = data.reduce((b, d, i) => d.value > data[b].value ? i : b, 0);
                el('circle', { cx: x(pi), cy: y(max), r: 4, fill: RED, stroke: SURFACE, 'stroke-width': 2 }, svg);
                text(svg, x(pi), y(max) - 10, fmt(max), {
                    'text-anchor': pi === 0 ? 'start' : pi === n - 1 ? 'end' : 'middle', fill: '#2D2D2D', 'font-weight': 700,
                });
            }

            // Lapisan hover: crosshair yang menempel ke hari terdekat
            const cross = el('line', { y1: pad.t, y2: H - pad.b, stroke: '#2D2D2D', 'stroke-opacity': 0.25, 'stroke-width': 1, visibility: 'hidden' }, svg);
            const dot = el('circle', { r: 5, fill: RED, stroke: SURFACE, 'stroke-width': 2, visibility: 'hidden' }, svg);
            const hit = el('rect', { x: pad.l, y: 0, width: Math.max(0, W - pad.l - pad.r), height: H, fill: 'transparent' }, svg);

            const focusAt = i => {
                active = Math.max(0, Math.min(n - 1, i));
                const d = data[active];
                cross.setAttribute('x1', x(active)); cross.setAttribute('x2', x(active));
                dot.setAttribute('cx', x(active)); dot.setAttribute('cy', y(d.value));
                cross.setAttribute('visibility', 'visible'); dot.setAttribute('visibility', 'visible');
                const r = svg.getBoundingClientRect();
                showTip(`${fmt(d.value)} penayangan`, d.full, r.left + x(active), r.top + y(d.value));
            };
            const clear = () => { cross.setAttribute('visibility', 'hidden'); dot.setAttribute('visibility', 'hidden'); hideTip(); };

            hit.addEventListener('pointermove', e => {
                const r = svg.getBoundingClientRect();
                const step = n === 1 ? 1 : (W - pad.l - pad.r) / (n - 1);
                focusAt(Math.round((e.clientX - r.left - pad.l) / step));
            });
            hit.addEventListener('pointerleave', clear);
            svg.addEventListener('focus', () => focusAt(active));
            svg.addEventListener('blur', clear);
            svg.addEventListener('keydown', e => {
                if (e.key === 'ArrowLeft' || e.key === 'ArrowRight') {
                    e.preventDefault();
                    focusAt(active + (e.key === 'ArrowRight' ? 1 : -1));
                }
            });
        }

        render();
        new ResizeObserver(() => render()).observe(box);
    });
    </script>
@endsection
