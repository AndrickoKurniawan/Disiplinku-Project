<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Buat Kata Sandi Baru — {{ config('app.name', 'Disiplinku') }}</title>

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

        <h1 class="mt-5 text-2xl font-extrabold tracking-tight text-disiplin-teks">Buat Kata Sandi Baru</h1>
        <p class="mt-2 text-sm leading-relaxed text-disiplin-subteks">
            Masukkan kata sandi baru minimal 8 karakter untuk mengamankan kembali akun Anda.
        </p>

        <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="block text-sm font-semibold text-disiplin-teks">Email Pengguna</label>
                <input id="email"
                       name="email"
                       type="email"
                       value="{{ old('email', $email) }}"
                       readonly
                       class="mt-1.5 block w-full rounded-xl border border-disiplin-garis bg-disiplin-input px-4 py-3 text-sm text-disiplin-subteks">
                @error('email')
                    <p class="mt-1.5 text-xs font-medium text-status-bahaya-teks">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-disiplin-teks">Kata Sandi Baru</label>
                <div class="relative mt-1.5">
                    <input id="password"
                           name="password"
                           type="password"
                           required
                           autofocus
                           autocomplete="new-password"
                           placeholder="Minimal 8 karakter"
                           class="block w-full rounded-xl border border-disiplin-garis bg-white py-3 pr-10 pl-4 text-sm text-disiplin-teks placeholder-disiplin-subteks/65 transition focus:border-disiplin-aksi focus:ring-2 focus:ring-disiplin-aksi/20 focus:outline-none">
                    <button type="button"
                            data-password-toggle="password"
                            class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-disiplin-subteks transition hover:text-disiplin-aksi"
                            aria-label="Tampilkan atau sembunyikan kata sandi">
                        <svg data-icon-show class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <svg data-icon-hide class="hidden h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>
                @error('password')
                    <p class="mt-1.5 text-xs font-medium text-status-bahaya-teks">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-semibold text-disiplin-teks">Konfirmasi Kata Sandi Baru</label>
                <div class="relative mt-1.5">
                    <input id="password_confirmation"
                           name="password_confirmation"
                           type="password"
                           required
                           autocomplete="new-password"
                           placeholder="Ulangi kata sandi baru"
                           class="block w-full rounded-xl border border-disiplin-garis bg-white py-3 pr-10 pl-4 text-sm text-disiplin-teks placeholder-disiplin-subteks/65 transition focus:border-disiplin-aksi focus:ring-2 focus:ring-disiplin-aksi/20 focus:outline-none">
                    <button type="button"
                            data-password-toggle="password_confirmation"
                            class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-disiplin-subteks transition hover:text-disiplin-aksi"
                            aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi">
                        <svg data-icon-show class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <svg data-icon-hide class="hidden h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit"
                    class="mt-2 w-full cursor-pointer rounded-xl bg-disiplin-aksi px-4 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-disiplin-biru focus:ring-2 focus:ring-disiplin-aksi/30 focus:outline-none">
                Simpan Kata Sandi Baru
            </button>
        </form>
    </main>
</body>
</html>