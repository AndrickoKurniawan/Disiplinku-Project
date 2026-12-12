<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Pembaruan Kata Sandi Wajib — {{ config('app.name', 'Disiplinku') }}</title>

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
                    <input id="current_password"
                           name="current_password"
                           type="password"
                           required
                           autofocus
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 focus:border-zamrud focus:ring-2 focus:ring-zamrud/20 focus:outline-none">
                    @error('current_password')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-slate-700">
                        Kata Sandi Baru (Minimal 8 Karakter)
                    </label>
                    <input id="password"
                           name="password"
                           type="password"
                           required
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 focus:border-zamrud focus:ring-2 focus:ring-zamrud/20 focus:outline-none">
                    @error('password')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-slate-700">
                        Ulangi Kata Sandi Baru
                    </label>
                    <input id="password_confirmation"
                           name="password_confirmation"
                           type="password"
                           required
                           class="mt-1.5 block w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-900 focus:border-zamrud focus:ring-2 focus:ring-zamrud/20 focus:outline-none">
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
</body>
</html>
