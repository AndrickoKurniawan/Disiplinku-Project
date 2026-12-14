@props(['judul', 'subjudul' => null])

<div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between sm:gap-4">
    <div class="min-w-0 border-l-4 border-emas pl-3">
        <h2 class="text-base leading-snug font-bold text-zamrud sm:text-lg">{{ $judul }}</h2>
        @if ($subjudul)
            <p class="mt-0.5 text-xs leading-relaxed text-slate-500 sm:text-sm">{{ $subjudul }}</p>
        @endif
    </div>
    @if (! $slot->isEmpty())
        <div class="flex w-full flex-wrap items-center gap-2 sm:w-auto sm:justify-end">{{ $slot }}</div>
    @endif
</div>
