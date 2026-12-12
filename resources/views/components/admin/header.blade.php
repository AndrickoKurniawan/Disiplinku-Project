@props(['judul', 'subjudul' => null])

<div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div class="border-l-4 border-emas pl-3">
        <h2 class="text-lg font-bold text-zamrud">{{ $judul }}</h2>
        @if ($subjudul)
            <p class="text-sm text-slate-500">{{ $subjudul }}</p>
        @endif
    </div>
    <div class="flex flex-wrap items-center gap-2">{{ $slot }}</div>
</div>
