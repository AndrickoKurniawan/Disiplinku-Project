<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 Akses Dibatasi — {{ config('app.name', 'Disiplinku') }}</title>

    <link rel="icon" type="image/x-icon" sizes="48x48" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('favicon-48x48.png') }}">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('favicon-96x96.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon-192x192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full items-center justify-center bg-slate-50 px-4 py-12 font-sans text-slate-800 antialiased">
    @php
        /** @var \App\Models\User|null $authUser */
        $authUser = auth()->user();
    @endphp
    <div class="w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b-4 border-emas bg-gradient-to-r from-zamrud to-zamrud-dark px-6 py-6 text-white">
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-emas/20 text-emas-light">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                </span>
                <div>
                    <p class="text-xs font-semibold tracking-wider text-emas-light uppercase">Kode Kesalahan 403</p>
                    <h1 class="text-xl font-bold text-white">Akses Halaman Dibatasi</h1>
                </div>
            </div>
        </div>

        <div class="space-y-4 px-6 py-6">
            <p class="text-sm leading-relaxed text-slate-600">
                {{ $exception->getMessage() ?: 'Akun Anda tidak memiliki kewenangan untuk membuka halaman atau menjalankan tindakan tersebut.' }}
            </p>

            @if ($authUser)
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs text-slate-600">
                    <p>
                        Peran akun Anda:
                        <strong class="font-bold text-zamrud">{{ $authUser->rolesSummaryLabel(' • ') }}</strong>
                    </p>
                </div>
            @endif

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <a href="{{ route('dashboard') }}"
                   class="inline-flex items-center gap-2 rounded-xl bg-zamrud px-4 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-zamrud-light">
                    <span>Kembali ke Dashboard</span>
                </a>
                @if (! $authUser)
                    <a href="{{ route('login') }}"
                       class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50">
                        <span>Halaman Masuk</span>
                    </a>
                @endif
            </div>
        </div>
    </div>
</body>
</html>
