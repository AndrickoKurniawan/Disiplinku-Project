<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Buat Kata Sandi Siswa (Langkah 2/2) — {{ config('app.name', 'Disiplinku') }} {{ $pengaturanSekolah?->nama_sekolah ?? 'SMP Negeri 2 Sungai Apit' }}</title>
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
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-full overflow-x-hidden bg-disiplin-gelap bg-gradient-to-br from-disiplin-biru to-disiplin-gelap font-sans text-disiplin-teks antialiased">
    {{-- Efek Cahaya Latar --}}
    <div class="pointer-events-none fixed -top-24 -right-24 h-96 w-96 rounded-full bg-disiplin-terang/12 blur-3xl"></div>
    <div class="pointer-events-none fixed -bottom-24 -left-20 h-80 w-80 rounded-full bg-disiplin-emas/10 blur-3xl"></div>

    <main class="relative z-10 flex min-h-screen flex-col items-center justify-center px-4 py-6">
        <div class="flex w-full max-w-[440px] flex-col items-center">
            {{-- Identitas Sekolah --}}
            <div class="flex flex-col items-center text-center">
                <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white p-1.5 shadow-lg ring-2 ring-disiplin-emas/80">
                    <img src="{{ asset('images/Logo_SMPN2SungaiApit.png') }}"
                         alt="Logo SMP Negeri 2 Sungai Apit"
                         class="h-full w-full object-contain">
                </div>

                <h1 class="mt-2.5 text-2xl font-extrabold tracking-tight text-white">
                    {{ config('app.name', 'Disiplinku') }}
                </h1>
                <p class="mt-0.5 text-xs font-semibold text-disiplin-langit">
                    {{ $pengaturanSekolah?->nama_sekolah ?? 'SMP Negeri 2 Sungai Apit' }}
                </p>
            </div>

            {{-- Kartu Aktivasi Langkah 2 --}}
            <div class="mt-4 w-full overflow-hidden rounded-2xl border border-disiplin-garis bg-white shadow-2xl">
                <div class="h-1.5 w-full bg-gradient-to-r from-disiplin-aksi via-disiplin-emas to-disiplin-biru"></div>

                <div class="px-6 py-5">
                    {{-- Indikator 2 Langkah --}}
                    <div class="mb-4 flex items-center justify-center gap-2 text-[11px] font-semibold">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-green-300 bg-green-100 px-3 py-1 text-green-900">
                            <span>&#10003;</span>
                            Verifikasi Berhasil
                        </span>
                        <span class="h-px w-4 bg-disiplin-garis"></span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-disiplin-aksi px-3 py-1 text-white">
                            <span class="flex h-4 w-4 items-center justify-center rounded-full bg-disiplin-emas text-[10px] font-extrabold text-disiplin-gelap">2</span>
                            Buat Sandi
                        </span>
                    </div>

                    <div class="text-center">
                        <h2 class="text-lg font-bold tracking-tight text-disiplin-teks">Konfirmasi Data &amp; Buat Kata Sandi</h2>
                        <p class="mt-1 text-xs text-disiplin-subteks">
                            Pastikan identitas di bawah ini benar milikmu sebelum membuat kata sandi.
                        </p>
                    </div>

                    {{-- Kartu Konfirmasi Identitas Siswa --}}
                    <div class="mt-3.5 rounded-xl border border-disiplin-terang bg-disiplin-langit/65 p-3.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-[10px] font-bold tracking-wider text-disiplin-aksi uppercase">Identitas Peserta Didik</p>
                                <p class="mt-0.5 text-sm font-extrabold text-disiplin-teks">{{ $siswa->nama_siswa }}</p>
                            </div>
                            <span class="shrink-0 rounded-full border border-disiplin-aksi/20 bg-white px-2.5 py-0.5 text-[11px] font-bold text-disiplin-aksi">
                                Kelas {{ $namaKelas }}
                            </span>
                        </div>

                        <dl class="mt-2.5 grid grid-cols-2 gap-2 border-t border-disiplin-terang/70 pt-2 text-xs">
                            <div>
                                <dt class="text-[10px] font-medium text-disiplin-subteks uppercase">NIS (Username Login)</dt>
                                <dd class="font-mono font-bold text-disiplin-teks">{{ $siswa->nis }}</dd>
                            </div>
                            <div class="flex items-end justify-end">
                                <form method="POST" action="{{ route('register.cancel') }}">
                                    @csrf
                                    <button type="submit"
                                            class="cursor-pointer text-right text-[11px] font-semibold text-red-700 underline decoration-red-400 hover:text-red-800">
                                        Bukan data saya / Ganti NIS
                                    </button>
                                </form>
                            </div>
                        </dl>
                    </div>

                    @if ($errors->any())
                        <div class="mt-3 rounded-xl border border-status-bahaya-aksen/30 bg-status-bahaya-bg px-3 py-2.5 text-xs text-status-bahaya-teks">
                            <div class="flex items-start gap-2">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-status-bahaya-aksen" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z" clip-rule="evenodd" />
                                </svg>
                                <div>
                                    <p class="font-semibold">Periksa Kembali Isian</p>
                                    <p class="mt-0.5">{{ $errors->first() }}</p>
                                </div>
                            </div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('register.complete') }}" class="mt-4 space-y-3">
                        @csrf

                        <div>
                            <label for="email" class="mb-1 block text-xs font-semibold text-disiplin-teks">
                                Email Aktif <span class="font-normal text-disiplin-subteks">(Opsional)</span>
                            </label>
                            <input id="email"
                                   name="email"
                                   type="email"
                                   value="{{ old('email') }}"
                                   autocomplete="email"
                                   placeholder="contoh@email.com (boleh dikosongkan)"
                                   class="block w-full rounded-xl border border-disiplin-garis bg-disiplin-input px-3 py-2 text-xs text-disiplin-teks placeholder-disiplin-subteks/65 transition focus:border-disiplin-aksi focus:bg-white focus:ring-2 focus:ring-disiplin-aksi/20 focus:outline-none">
                        </div>

                        <div>
                            <label for="password" class="mb-1 block text-xs font-semibold text-disiplin-teks">
                                Buat Kata Sandi <span class="font-normal text-disiplin-subteks">(Minimal 8 karakter)</span>
                            </label>
                            <div class="relative">
                                <input id="password"
                                       name="password"
                                       type="password"
                                       required
                                       autofocus
                                       autocomplete="new-password"
                                       placeholder="Minimal 8 karakter"
                                       class="block w-full rounded-xl border border-disiplin-garis bg-disiplin-input py-2 pr-9 pl-3 text-xs text-disiplin-teks placeholder-disiplin-subteks/65 transition focus:border-disiplin-aksi focus:bg-white focus:ring-2 focus:ring-disiplin-aksi/20 focus:outline-none">
                                <button type="button"
                                        data-password-toggle="password"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-disiplin-subteks transition hover:text-disiplin-aksi"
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
                        </div>

                        <div>
                            <label for="password_confirmation" class="mb-1 block text-xs font-semibold text-disiplin-teks">
                                Ulangi Kata Sandi
                            </label>
                            <div class="relative">
                                <input id="password_confirmation"
                                       name="password_confirmation"
                                       type="password"
                                       required
                                       autocomplete="new-password"
                                       placeholder="Ketik ulang kata sandi"
                                       class="block w-full rounded-xl border border-disiplin-garis bg-disiplin-input py-2 pr-9 pl-3 text-xs text-disiplin-teks placeholder-disiplin-subteks/65 transition focus:border-disiplin-aksi focus:bg-white focus:ring-2 focus:ring-disiplin-aksi/20 focus:outline-none">
                                <button type="button"
                                        data-password-toggle="password_confirmation"
                                        class="absolute inset-y-0 right-0 flex items-center pr-3 text-disiplin-subteks transition hover:text-disiplin-aksi"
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

                        <div class="rounded-xl border border-disiplin-garis bg-disiplin-input px-3 py-2 text-[11px] leading-relaxed text-disiplin-subteks">
                            Setelah aktif, kamu bisa masuk kapan saja menggunakan <strong class="font-mono text-disiplin-teks">NIS {{ $siswa->nis }}</strong> dan kata sandi ini.
                        </div>

                        <button type="submit"
                                class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-disiplin-aksi px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-disiplin-biru focus:ring-2 focus:ring-disiplin-emas focus:ring-offset-2 focus:outline-none">
                            <span>Aktifkan Akun &amp; Masuk ke Portal</span>
                            <svg class="h-3.5 w-3.5 text-disiplin-emas" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>

            <footer class="mt-4 text-center text-[11px] leading-snug text-disiplin-langit">
                <p class="font-medium text-white">
                    Portal Kehadiran &amp; Kedisiplinan Siswa &bull; <span class="font-mono">NPSN {{ $pengaturanSekolah?->npsn ?? '10403473' }}</span>
                </p>
            </footer>
        </div>
    </main>
</body>
</html>
