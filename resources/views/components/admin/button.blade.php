@props(['href' => null, 'variant' => 'primary', 'type' => 'submit', 'size' => 'md'])

@php
    $varian = [
        'primary' => 'bg-zamrud text-white hover:bg-zamrud-light focus:ring-zamrud/30',
        'emas' => 'bg-emas text-zamrud-dark hover:bg-emas-dark hover:text-white focus:ring-emas/40',
        'secondary' => 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 focus:ring-slate-200',
        'danger' => 'border border-red-200 bg-white text-red-600 hover:bg-red-50 focus:ring-red-200',
        'ghost' => 'text-zamrud hover:bg-zamrud-soft focus:ring-zamrud/20',
    ][$variant] ?? '';
    $ukuran = $size === 'sm' ? 'px-2.5 py-1.5 text-xs' : 'px-3.5 py-2 text-sm sm:px-4';
    $kelas = "inline-flex max-w-full items-center justify-center gap-1.5 rounded-lg font-semibold shadow-xs transition focus:outline-none focus:ring-2 {$varian} {$ukuran}";
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $kelas]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $kelas]) }}>{{ $slot }}</button>
@endif
