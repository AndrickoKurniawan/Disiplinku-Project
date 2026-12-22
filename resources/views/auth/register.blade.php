<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Aktivasi Akun Siswa (Langkah 1/2) — {{ config('app.name', 'Disiplinku') }} {{ $pengaturanSekolah?->nama_sekolah ?? 'SMP Negeri 2 Sungai Apit' }}</title>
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
        <div class="flex w-full max-w-[430px] flex-col items-center">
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

                @if ($semesterAktifGlobal)
                    <span class="mt-2 inline-flex items-center gap-1.5 rounded-full border border-disiplin-terang bg-disiplin-gelap px-3 py-0.5 text-[11px] font-medium text-disiplin-langit shadow-xs">
                        <span class="h-1.5 w-1.5 rounded-full bg-disiplin-emas"></span>
                        <span class="font-mono text-[11px] font-semibold">TA {{ $semesterAktifGlobal->tahun_ajaran }}</span>
                        <span>&bull; Semester {{ ucfirst($semesterAktifGlobal->semester) }}</span>
                    </span>
                @endif
            </div>

            {{-- Kartu Aktivasi Langkah 1 --}}
            <div class="mt-4 w-full overflow-hidden rounded-2xl border border-disiplin-garis bg-white shadow-2xl">
                <div class="h-1.5 w-full bg-gradient-to-r from-disiplin-aksi via-disiplin-emas to-disiplin-biru"></div>

                <div class="px-6 py-5">
                    {{-- Indikator 2 Langkah --}}
                    <div class="mb-4 flex items-center justify-center gap-2 text-[11px] font-semibold">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-disiplin-aksi px-3 py-1 text-white">
                            <span class="flex h-4 w-4 items-center justify-center rounded-full bg-disiplin-emas text-[10px] font-extrabold text-disiplin-gelap">1</span>
                            Verifikasi NIS &amp; NISN
                        </span>
                        <span class="h-px w-4 bg-disiplin-garis"></span>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-disiplin-garis bg-disiplin-input px-3 py-1 text-disiplin-subteks">
                            <span class="flex h-4 w-4 items-center justify-center rounded-full bg-slate-300 text-[10px] font-bold text-slate-700">2</span>
                            Buat Sandi
                        </span>
                    </div>

                    <div class="text-center">
                        <h2 class="text-lg font-bold tracking-tight text-disiplin-teks">Aktivasi Akun Siswa</h2>
                        <p class="mt-1 text-xs leading-relaxed text-disiplin-subteks">
                            Masukkan Nomor Induk Siswa (NIS) dan NISN resmi yang terdaftar di sekolah untuk mengaktifkan akun portalmu.
                        </p>
                    </div>

                    @if (session('status'))
                        <div class="mt-3 rounded-xl border border-green-300 bg-green-100 px-3 py-2 text-xs font-medium text-green-900">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if (session('warning'))
                        <div class="mt-3 rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-900">
                            {{ session('warning') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mt-3 rounded-xl border border-status-bahaya-aksen/30 bg-status-bahaya-bg px-3 py-2.5 text-xs text-status-bahaya-teks">
                            <div class="flex items-start gap-2">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-status-bahaya-aksen" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z" clip-rule="evenodd" />
                                </svg>
                                <div>
                                    <p class="font-semibold">Verifikasi Belum Berhasil</p>
                                    <p class="mt-0.5 leading-relaxed">{{ $errors->first() }}</p>
                                </div>
                            </div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('register.verify') }}" class="mt-4 space-y-3.5">
                        @csrf

                        <div>
                            <label for="nis" class="mb-1 block text-xs font-semibold text-disiplin-teks">
                                1. Nomor Induk Siswa (<span class="font-mono text-disiplin-aksi">NIS</span>)
                            </label>
                            <input id="nis"
                                   name="nis"
                                   type="text"
                                   inputmode="numeric"
                                   value="{{ old('nis') }}"
                                   required
                                   autofocus
                                   autocomplete="off"
                                   placeholder="Contoh: 26001"
                                   class="block w-full rounded-xl border border-disiplin-garis bg-disiplin-input px-3.5 py-2.5 font-mono text-xs text-disiplin-teks placeholder-disiplin-subteks/65 transition focus:border-disiplin-aksi focus:bg-white focus:ring-2 focus:ring-disiplin-aksi/20 focus:outline-none">
                        </div>

                        <div>
                            <label for="nisn" class="mb-1 block text-xs font-semibold text-disiplin-teks">
                                2. Nomor Induk Siswa Nasional (<span class="font-mono text-disiplin-aksi">NISN</span>)
                            </label>
                            <input id="nisn"
                                   name="nisn"
                                   type="text"
                                   inputmode="numeric"
                                   value="{{ old('nisn') }}"
                                   required
                                   autocomplete="off"
                                   placeholder="Masukkan 10 digit NISN"
                                   class="block w-full rounded-xl border border-disiplin-garis bg-disiplin-input px-3.5 py-2.5 font-mono text-xs text-disiplin-teks placeholder-disiplin-subteks/65 transition focus:border-disiplin-aksi focus:bg-white focus:ring-2 focus:ring-disiplin-aksi/20 focus:outline-none">
                            <p class="mt-1 text-[11px] text-disiplin-subteks">
                                Pastikan NIS dan NISN sesuai kartu pelajar atau rapor sekolah.
                            </p>
                        </div>

                        <button type="submit"
                                class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-disiplin-aksi px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition hover:bg-disiplin-biru focus:ring-2 focus:ring-disiplin-emas focus:ring-offset-2 focus:outline-none">
                            <span>Lanjut Verifikasi Data</span>
                            <svg class="h-3.5 w-3.5 text-disiplin-emas" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </form>

                    <div class="mt-4 border-t border-disiplin-garis/60 pt-3.5 text-center text-xs text-disiplin-subteks">
                        Sudah mengaktifkan akun?
                        <a href="{{ route('login') }}" class="font-bold text-disiplin-aksi hover:text-disiplin-biru hover:underline">
                            Masuk ke Sistem
                        </a>
                    </div>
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
