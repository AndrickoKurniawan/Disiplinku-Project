@props(['name', 'label' => null, 'options' => [], 'value' => null, 'required' => false, 'hint' => null, 'placeholder' => null])

<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $name }}" class="mb-1 block text-sm font-medium text-slate-700">
            {{ $label }} @if ($required)<span class="text-red-500">*</span>@endif
        </label>
    @endif
    @php
        $terpilih = (string) old($name, $value);
        $placeholderNonOpsi = $placeholder !== null && ($required || preg_match('/^(--\s*)?pilih\b/iu', trim((string) $placeholder)) === 1);
    @endphp
    <select id="{{ $name }}" name="{{ $name }}" @required($required)
            {{ $attributes->except('class')->merge(['class' => 'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-zamrud focus:outline-none focus:ring-2 focus:ring-zamrud/20']) }}>
        @if ($placeholder !== null)
            @if ($placeholderNonOpsi)
                <option value="" disabled hidden @selected($terpilih === '')>{{ $placeholder }}</option>
            @else
                <option value="">{{ $placeholder }}</option>
            @endif
        @endif
        @foreach ($options as $kunci => $teks)
            <option value="{{ $kunci }}" @selected($terpilih === (string) $kunci)>{{ $teks }}</option>
        @endforeach
    </select>
    @if ($hint)
        <p class="mt-1 text-xs text-slate-500">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>
