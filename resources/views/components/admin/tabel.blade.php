<div class="w-full max-w-full overflow-x-auto overscroll-x-contain rounded-xl border border-slate-200 bg-white shadow-sm">
    <table {{ $attributes->merge(['class' => 'min-w-full divide-y divide-slate-200 text-sm [&_thead]:bg-zamrud [&_thead]:text-left [&_thead]:text-xs [&_thead]:font-semibold [&_thead]:uppercase [&_thead]:tracking-wider [&_thead]:text-white [&_th]:whitespace-nowrap [&_th]:px-3 [&_th]:py-2.5 sm:[&_th]:px-4 sm:[&_th]:py-3 [&_td]:px-3 [&_td]:py-2.5 sm:[&_td]:px-4 sm:[&_td]:py-3 [&_td]:align-middle [&_tbody]:divide-y [&_tbody]:divide-slate-100 [&_tbody_tr:hover]:bg-emas-soft/60']) }}>
        {{ $slot }}
    </table>
</div>
