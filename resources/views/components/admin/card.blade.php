@props(['judul' => null])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white shadow-sm']) }}>
    @if ($judul)
        <div class="border-b border-slate-100 px-5 py-3">
            <h3 class="text-sm font-semibold text-slate-800">{{ $judul }}</h3>
        </div>
    @endif
    <div class="p-5">{{ $slot }}</div>
</div>
