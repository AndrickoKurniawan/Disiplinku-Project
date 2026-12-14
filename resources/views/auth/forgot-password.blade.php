<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Reset Kata Sandi — {{ config('app.name', 'Disiplinku') }}</title>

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

        <h1 class="mt-5 text-2xl font-extrabold tracking-tight text-disiplin-teks">Reset Kata Sandi</h1>
        <p class="mt-2 text-sm leading-relaxed text-disiplin-subteks">
            Silakan masukkan alamat email Google yang terdaftar pada akun Anda. Kami akan mengirimkan tautan konfirmasi untuk mengatur ulang kata sandi.
        </p>

        @if (session('status'))
            <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" autocomplete="off" class="mt-6 space-y-5">
            @csrf

            <div>
                <label for="email" class="block text-sm font-semibold text-disiplin-teks">
                    Email Pengguna
                </label>
                <input id="email"
                       name="email"
                       type="email"
                       value="{{ old('email') }}"
                       placeholder="nama@gmail.com"
                       required
                       autofocus
                       autocomplete="off"
                       class="mt-2 block w-full rounded-xl border border-disiplin-garis bg-white px-4 py-3 text-sm text-disiplin-teks placeholder-disiplin-subteks/65 transition focus:border-disiplin-aksi focus:ring-2 focus:ring-disiplin-aksi/20 focus:outline-none">
                @error('email')
                    <p class="mt-1.5 text-xs font-medium text-status-bahaya-teks">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit"
                    class="w-full cursor-pointer rounded-xl bg-disiplin-aksi px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-disiplin-biru focus:ring-2 focus:ring-disiplin-aksi/30 focus:outline-none">
                Kirim
            </button>
        </form>
    </main>
</body>
</html>