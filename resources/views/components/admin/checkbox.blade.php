@props(['name', 'label', 'checked' => false, 'hint' => null])

<div {{ $attributes->only('class') }}>
    <input type="hidden" name="{{ $name }}" value="0">
    <label class="inline-flex cursor-pointer items-start gap-2.5">
        <input type="checkbox" id="{{ $name }}" name="{{ $name }}" value="1"
               @checked(filter_var(old($name, $checked), FILTER_VALIDATE_BOOLEAN))
               class="mt-0.5 h-4 w-4 rounded border-slate-300 text-zamrud accent-[#0F5132] focus:ring-zamrud">
        <span>
            <span class="text-sm font-medium text-slate-700">{{ $label }}</span>
            @if ($hint)
                <span class="block text-xs text-slate-500">{{ $hint }}</span>
            @endif
        </span>
    </label>
</div>
