{{--
    Tampilkan harga. Saat reservasi gratis, harga dicoret dan (opsional) diberi label
    dari config('payment.free_label'), mis. "Gratis s.d. Desember 2027".

    Props:
      amount  int|float   nominal rupiah
      suffix  string      teks setelah nominal, mis. "/hari"
      free    bool|null   paksa mode gratis; default: pembayaran nonaktif
      label   bool        tampilkan label gratis (default true)
--}}
@props([
    'amount' => 0,
    'suffix' => '',
    'free' => null,
    'label' => true,
])

@php
    $isFree = $free ?? ! \App\Support\Payment::enabled();
    $formatted = 'Rp ' . number_format((float) $amount, 0, ',', '.') . $suffix;
@endphp

@if ($isFree)
    <span {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-baseline gap-x-2 gap-y-1']) }} data-harga-gratis>
        <span class="line-through opacity-50">{{ $formatted }}</span>
        @if ($label)
            <span class="inline-block text-[10px] font-headline font-bold uppercase tracking-wider px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 no-underline">{{ \App\Support\Payment::freeLabel() }}</span>
        @endif
    </span>
@else
    <span {{ $attributes }}>{{ $formatted }}</span>
@endif
