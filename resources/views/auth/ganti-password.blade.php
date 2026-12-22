<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pembaruan Kata Sandi Wajib &mdash; {{ config('app.name', 'Disiplinku') }}</title>
    <meta name="description" content="Sistem informasi kedisiplinan dan absensi SMP Negeri 2 Sungai Apit.">

    <link rel="icon" type="image/x-icon" sizes="48x48" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('favicon-48x48.png') }}">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('favicon-96x96.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon-192x192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-full items-center justify-center bg-slate-50 px-4 py-10 font-sans text-slate-800 antialiased">
    <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b-4 border-emas bg-gradient-to-r from-zamrud to-zamrud-dark px-6 py-6 text-white">
            <p class="text-xs font-semibold tracking-wider text-emas-light uppercase">Keamanan Akun Pertama Kali</p>
            <h1 class="mt-1 text-xl font-bold text-white">Wajib Perbarui Kata Sandi</h1>
            <p class="mt-1 text-xs text-emerald-100/85">
                Halo, <strong>{{ $user->nama_lengkap }}</strong>. Silakan buat kata sandi pribadi baru sebelum mengakses sistem.
            </p>
        </div>

        <div class="p-6">
            @if (session('warning'))
                <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-medium text-amber-900">
                    {{ session('warning') }}
                </div>
            @endif

            <form method="POST" action="{{ route('password.force.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="block text-xs font-semibold text-slate-700">
                        Kata Sandi Saat Ini / Bawaan
                    </label>
                    <div class="relative mt-1.5">
                        <input id="current_password"
                               name="current_password"
                               type="password"
                               required
                               autofocus
                               class="block w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-11 pl-4 text-sm text-slate-900 focus:border-zamrud focus:ring-2 focus:ring-zamrud/20 focus:outline-none [&::-ms-clear]:hidden [&::-ms-reveal]:hidden">
                        <button type="button"
                                onclick="togglePassword(this)"
                                aria-label="Tampilkan kata sandi"
                                aria-pressed="false"
                                title="Tampilkan kata sandi"
                                class="absolute inset-y-0 right-0 flex items-center rounded-r-xl px-3 text-slate-400 transition hover:text-slate-600 focus:text-zamrud focus:outline-none">
                            <svg data-eye-open class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <svg data-eye-closed class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                            </svg>
                        </button>
                    </div>
                    @error('current_password')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-700">
                        Kata Sandi Baru (Minimal 8 Karakter)
                    </label>
                    <div class="relative mt-1.5">
                        <input id="password"
                               name="password"
                               type="password"
                               required
                               class="block w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-11 pl-4 text-sm text-slate-900 focus:border-zamrud focus:ring-2 focus:ring-zamrud/20 focus:outline-none [&::-ms-clear]:hidden [&::-ms-reveal]:hidden">
                        <button type="button"
                                onclick="togglePassword(this)"
                                aria-label="Tampilkan kata sandi"
                                aria-pressed="false"
                                title="Tampilkan kata sandi"
                                class="absolute inset-y-0 right-0 flex items-center rounded-r-xl px-3 text-slate-400 transition hover:text-slate-600 focus:text-zamrud focus:outline-none">
                            <svg data-eye-open class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <svg data-eye-closed class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                            </svg>
                        </button>
                    </div>
                    @error('password')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-slate-700">
                        Ulangi Kata Sandi Baru
                    </label>
                    <div class="relative mt-1.5">
                        <input id="password_confirmation"
                               name="password_confirmation"
                               type="password"
                               required
                               class="block w-full rounded-xl border border-slate-300 bg-white py-2.5 pr-11 pl-4 text-sm text-slate-900 focus:border-zamrud focus:ring-2 focus:ring-zamrud/20 focus:outline-none [&::-ms-clear]:hidden [&::-ms-reveal]:hidden">
                        <button type="button"
                                onclick="togglePassword(this)"
                                aria-label="Tampilkan kata sandi"
                                aria-pressed="false"
                                title="Tampilkan kata sandi"
                                class="absolute inset-y-0 right-0 flex items-center rounded-r-xl px-3 text-slate-400 transition hover:text-slate-600 focus:text-zamrud focus:outline-none">
                            <svg data-eye-open class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                            </svg>
                            <svg data-eye-closed class="hidden h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit"
                        class="mt-2 flex w-full items-center justify-center rounded-xl bg-zamrud px-4 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-zamrud-light">
                    Simpan Kata Sandi &amp; Lanjutkan
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="mt-4 border-t border-slate-100 pt-4 text-center">
                @csrf
                <button type="submit" class="text-xs font-semibold text-slate-500 hover:text-red-600">
                    Keluar dari Akun ({{ '@'.$user->username }})
                </button>
            </form>
        </div>
    </div>

    <script>
        function togglePassword(btn) {
            const input = btn.closest('.relative')?.querySelector('input');
            if (!input) return;

            const tampilkan = input.type === 'password';
            input.type = tampilkan ? 'text' : 'password';

            btn.querySelector('[data-eye-open]')?.classList.toggle('hidden', tampilkan);
            btn.querySelector('[data-eye-closed]')?.classList.toggle('hidden', !tampilkan);

            const label = tampilkan ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi';
            btn.setAttribute('aria-label', label);
            btn.setAttribute('aria-pressed', String(tampilkan));
            btn.setAttribute('title', label);
        }
    </script>
</body>
</html>