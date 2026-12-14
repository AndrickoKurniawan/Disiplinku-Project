<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Masuk ke Sistem — {{ config('app.name', 'Disiplinku') }} {{ $pengaturanSekolah?->nama_sekolah ?? 'SMP Negeri 2 Sungai Apit' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="relative min-h-full overflow-x-hidden bg-disiplin-gelap bg-gradient-to-br from-disiplin-biru to-disiplin-gelap font-sans text-disiplin-teks antialiased">
    {{-- Efek Cahaya Latar --}}
    <div class="pointer-events-none fixed -top-24 -right-24 h-96 w-96 rounded-full bg-disiplin-terang/12 blur-3xl"></div>
    <div class="pointer-events-none fixed -bottom-24 -left-20 h-80 w-80 rounded-full bg-disiplin-emas/10 blur-3xl"></div>

    <main class="relative z-10 flex min-h-screen flex-col items-center justify-center px-4 py-2">
        {{-- Ubah satu angka zoom ini (misal 1.10, 1.15, 1.18) untuk mengatur ukuran semua konten sekaligus --}}
        <div style="zoom: 1.19;" class="flex w-full flex-col items-center">
            {{-- Identitas Sekolah di Atas Kartu --}}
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

                @if ($semesterAktifGlobal)
                    <span class="mt-2 inline-flex items-center gap-1.5 rounded-full border border-disiplin-terang bg-disiplin-gelap px-3 py-0.5 text-[11px] font-medium text-disiplin-langit shadow-xs">
                        <span class="h-1.5 w-1.5 rounded-full bg-disiplin-emas"></span>
                        <span class="font-mono text-[11px] font-semibold">TA {{ $semesterAktifGlobal->tahun_ajaran }}</span>
                        <span>&bull; Semester {{ ucfirst($semesterAktifGlobal->semester) }}</span>
                    </span>
                @endif
            </div>

            {{-- Kartu Form Login di Tengah --}}
            <div class="mt-4 w-full max-w-[390px] overflow-hidden rounded-2xl border border-disiplin-garis bg-white shadow-2xl">
                <div class="h-1.5 w-full bg-gradient-to-r from-disiplin-aksi via-disiplin-emas to-disiplin-biru"></div>

                <div class="px-6 py-5">
                    <div class="text-center">
                        <h2 class="text-lg font-bold tracking-tight text-disiplin-teks">Masuk ke Akun Sekolah</h2>
                        <p class="mt-1 text-xs text-disiplin-subteks">
                            Gunakan nama pengguna dan kata sandi resmi dari Administrator.
                        </p>
                    </div>

                    @if (session('status'))
                        <div class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-900">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mt-3 rounded-xl border border-status-bahaya-aksen/30 bg-status-bahaya-bg px-3 py-2 text-xs text-status-bahaya-teks">
                            <div class="flex items-start gap-2">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-status-bahaya-aksen" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z" clip-rule="evenodd" />
                                </svg>
                                <div>
                                    <p class="font-semibold">Autentikasi Gagal</p>
                                    <p class="mt-0.5 text-xs text-status-bahaya-teks">{{ $errors->first() }}</p>
                                </div>
                            </div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('login.attempt') }}" class="mt-4 space-y-3">
                        @csrf

                        <div>
                            <label for="username" class="mb-1 block text-xs font-semibold text-disiplin-teks">
                                Nama Pengguna (<span class="font-mono text-xs text-disiplin-aksi">username</span>)
                            </label>
                            <div class="relative">
                                <input id="username"
                                       name="username"
                                       type="text"
                                       value="{{ old('username') }}"
                                       required
                                       autofocus
                                       autocomplete="username"
                                       placeholder="Masukkan username Anda"
                                       class="block w-full rounded-xl border border-disiplin-garis bg-disiplin-input px-3 py-2 text-xs text-disiplin-teks placeholder-disiplin-subteks/65 transition focus:border-disiplin-aksi focus:bg-white focus:ring-2 focus:ring-disiplin-aksi/20 focus:outline-none">
                            </div>
                        </div>

                        <div>
                            <label for="password" class="mb-1 block text-xs font-semibold text-disiplin-teks">
                                Kata Sandi
                            </label>
                            <div class="relative">
                                <input id="password"
                                       name="password"
                                       type="password"
                                       required
                                       autocomplete="current-password"
                                       placeholder="Masukkan kata sandi"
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

                        <div class="flex items-center justify-between gap-2">
                            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-disiplin-subteks select-none">
                                <input type="checkbox"
                                       name="remember"
                                       value="1"
                                       {{ old('remember') ? 'checked' : '' }}
                                       class="h-3.5 w-3.5 rounded border-disiplin-garis text-disiplin-aksi focus:ring-disiplin-aksi">
                                <span>Ingat sesi perangkat ini</span>
                            </label>

                            <a href="{{ route('password.request') }}"
                               class="text-xs font-semibold text-disiplin-aksi transition hover:text-disiplin-biru hover:underline">
                                Lupa kata sandi?
                            </a>
                        </div>

                        <button type="submit"
                                class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-disiplin-aksi px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-disiplin-biru focus:ring-2 focus:ring-disiplin-emas focus:ring-offset-2 focus:outline-none">
                            <span>Masuk ke Sistem</span>
                            <svg class="h-3.5 w-3.5 text-disiplin-emas" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </form>

                    <div class="mt-4 rounded-xl border border-disiplin-garis bg-disiplin-input px-3.5 py-2.5 text-center text-[11px] leading-relaxed text-disiplin-subteks">
                        <span class="font-semibold text-disiplin-teks">Sistem Internal Tertutup</span> — Khusus pendidik &amp; tenaga kependidikan. Gunakan <span class="font-medium text-disiplin-teks">Lupa kata sandi</span> atau hubungi Administrator jika terkendala akses.
                    </div>
                </div>
            </div>

            {{-- Footer Alamat Sekolah --}}
            <footer class="mt-4 text-center text-[11px] leading-snug text-disiplin-langit">
                <p class="font-medium text-white">
                    Sistem Kehadiran &amp; Pembinaan Tata Tertib Siswa &bull; <span class="font-mono">NPSN {{ $pengaturanSekolah?->npsn ?? '10403473' }}</span>
                </p>
                <p class="mt-0.5 text-disiplin-langit">
                    {{ $pengaturanSekolah?->alamat_sekolah ?? 'Jalan Nurdin Kampung Lalang' }}, Kec. {{ $pengaturanSekolah?->kecamatan ?? 'Sungai Apit' }}, {{ $pengaturanSekolah?->kabupaten_kota ?? 'Kabupaten Siak' }}
                </p>
            </footer>
        </div>
    </main>
</body>
</html>