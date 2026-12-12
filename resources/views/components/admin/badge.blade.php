@props(['warna' => 'slate'])

@php
    $peta = [
        'hijau' => 'border-zamrud/20 bg-zamrud-soft text-zamrud',
        'emas' => 'border-emas/40 bg-emas-soft text-emas-dark',
        'merah' => 'border-red-200 bg-red-50 text-red-700',
        'oranye' => 'border-orange-200 bg-orange-50 text-orange-700',
        'kuning' => 'border-amber-200 bg-amber-50 text-amber-700',
        'slate' => 'border-slate-200 bg-slate-100 text-slate-600',
    ][$warna] ?? 'border-slate-200 bg-slate-100 text-slate-600';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold {$peta}"]) }}>{{ $slot }}</span>
