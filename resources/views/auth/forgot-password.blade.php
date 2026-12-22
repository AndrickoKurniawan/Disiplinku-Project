<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Lupa Kata Sandi &mdash; {{ config('app.name', 'Disiplinku') }}</title>
    <meta name="description" content="Sistem informasi kedisiplinan dan absensi SMP Negeri 2 Sungai Apit.">

    <meta property="og:site_name" content="Disiplinku">
    <meta property="og:title" content="Disiplinku">
    <meta property="og:description" content="Sistem informasi kedisiplinan dan absensi SMP Negeri 2 Sungai Apit.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset('favicon-192x192.png') }}">

    <link rel="icon" type="image/x-icon" sizes="48x48" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('favicon-48x48.png') }}">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('favicon-96x96.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon-192x192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full items-center justify-center bg-white px-4 py-10 font-sans text-disiplin-teks antialiased">
    <main class="w-full max-w-md">
        <a href="{{ route('login') }}"
           class="inline-flex items-center gap-1.5 text-sm font-medium text-disiplin-subteks transition hover:text-disiplin-aksi">
            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M17 10a.75.75 0 0 1-.75.75H5.612l4.158 3.96a.75.75 0 1 1-1.04 1.08l-5.5-5.25a.75.75 0 0 1 0-1.08l5.5-5.25a.75.75 0 1 1 1.04 1.08L5.612 9.25H16.25A.75.75 0 0 1 17 10Z" clip-rule="evenodd" />
            </svg>
            Kembali ke Login
        </a>

        <h1 class="mt-5 text-2xl font-extrabold tracking-tight text-disiplin-teks">Lupa Kata Sandi</h1>
        <p class="mt-2 text-sm leading-relaxed text-disiplin-subteks">
            Untuk menjaga keamanan akun sekolah, pengaturan ulang kata sandi dilakukan secara manual oleh Administrator Disiplinku.
        </p>

        <div class="mt-6 rounded-xl border border-zamrud/25 bg-status-info-bg px-4 py-4 text-sm text-status-info-teks">
            <p class="font-bold">Langkah Reset Kata Sandi:</p>
            <ol class="mt-2 list-decimal space-y-1.5 pl-5 leading-relaxed">
                <li>Hubungi <strong>Administrator Sistem / Tata Usaha</strong> dengan menyebutkan nama lengkap dan username atau NIS akun Anda.</li>
                <li>Administrator akan memberikan <strong>kata sandi sementara</strong>.</li>
                <li>Masuk menggunakan kata sandi sementara tersebut, lalu segera buat kata sandi pribadi baru pada halaman pembaruan wajib.</li>
            </ol>
        </div>

        <a href="{{ route('login') }}"
           class="mt-6 flex w-full items-center justify-center rounded-xl bg-disiplin-aksi px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-disiplin-biru focus:ring-2 focus:ring-disiplin-aksi/30 focus:outline-none">
            Kembali ke Halaman Login
        </a>
    </main>
</body>
</html>