@props(['judul' => null])

<div {{ $attributes->merge(['class' => 'min-w-0 max-w-full rounded-xl border border-slate-200 bg-white shadow-sm']) }}>
    @if ($judul)
        <div class="border-b border-slate-100 px-4 py-3 sm:px-6 sm:py-3.5">
            <h3 class="text-sm font-semibold text-slate-800">{{ $judul }}</h3>
        </div>
    @endif
    <div class="p-4 sm:p-6">{{ $slot }}</div>
</div>
