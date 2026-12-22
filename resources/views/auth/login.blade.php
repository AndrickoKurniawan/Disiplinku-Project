<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    @php
        $siteRootUrl = rtrim(url('/'), '/') . '/';
        $websiteSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => 'Disiplinku',
            'url' => $siteRootUrl,
        ];
    @endphp
    <meta name="google-site-verification" content="Reem3uy9uOPrSjYFgI9gKqlmsS3S2a-IbL18HAJzSOk" />
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Disiplinku</title>
    <meta name="description" content="Sistem informasi kedisiplinan dan absensi SMP Negeri 2 Sungai Apit.">

    <link rel="canonical" href="{{ $siteRootUrl }}">

    <meta property="og:site_name" content="Disiplinku">
    <meta property="og:title" content="Disiplinku">
    <meta property="og:description" content="Sistem informasi kedisiplinan dan absensi SMP Negeri 2 Sungai Apit.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ $siteRootUrl }}">
    <meta property="og:image" content="{{ asset('favicon-192x192.png') }}">

    <link rel="icon" type="image/x-icon" sizes="48x48" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('favicon-48x48.png') }}">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('favicon-96x96.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon-192x192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">

    <script type="application/ld+json">{!! json_encode($websiteSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        /* Pengaman ukuran dasar agar tetap rapi di semua layar & tidak bergantung pada build ulang */
        #login-card {
            width: 100%;
            max-width: 400px;
        }
        #login-form {
            display: flex;
            flex-direction: column;
            gap: 0.625rem;
        }
        #login-activation {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            column-gap: 6px;
            row-gap: 2px;
        }
        #login-status {
            background-color: #f0fdf4;
            border-color: rgba(74, 222, 128, 0.7);
            color: #166534;
        }
        #login-school-name {
            text-transform: uppercase;
            letter-spacing: 0.025em;
            color: #ffffff;
        }

        /* Layar cukup tinggi (laptop standar >= 760px) */
        @media (min-height: 760px) {
            #login-logo {
                width: 3.75rem;
                height: 3.75rem;
            }
            #login-title {
                font-size: 1.5rem;
                margin-top: 0.625rem;
            }
            #login-school-name {
                font-size: 0.75rem;
            }
            #login-ta-badge {
                font-size: 0.75rem;
                padding: 0.25rem 0.875rem;
                margin-top: 0.5rem;
            }
            #login-ta-badge .font-mono {
                font-size: 0.75rem;
            }
            #login-card {
                margin-top: 1.125rem;
            }
            #login-card-body {
                padding: 1.375rem 1.5rem;
            }
            #login-card-title {
                font-size: 1.2rem;
            }
            #login-card-subtitle {
                font-size: 0.8rem;
                margin-top: 0.25rem;
            }
            #login-status,
            #login-error {
                margin-top: 0.875rem;
                padding: 0.5rem 0.875rem;
                font-size: 0.8rem;
            }
            #login-form {
                margin-top: 1rem;
                gap: 0.875rem;
            }
            #login-form label {
                font-size: 0.8125rem;
            }
            #login-form input[name="username"],
            #login-form input[name="password"] {
                font-size: 0.875rem;
                padding: 0.625rem 0.875rem;
            }
            #login-form input[name="password"] {
                padding-right: 2.5rem;
            }
            #login-options a {
                font-size: 0.8125rem;
            }
            #login-submit {
                font-size: 0.875rem;
                padding: 0.65rem 1rem;
            }
            #login-activation {
                margin-top: 0.75rem;
                padding: 0.625rem 0.875rem;
            }
            #login-activation span,
            #login-activation a {
                font-size: 0.75rem;
            }
            #login-notice {
                margin-top: 0.75rem;
                padding: 0.625rem 0.875rem;
                font-size: 0.75rem;
            }
            #login-footer {
                margin-top: 1.125rem;
                font-size: 0.75rem;
            }
        }

        /* Layar sangat tinggi (HP portrait / monitor tinggi >= 860px) */
        @media (min-height: 860px) {
            #login-logo {
                width: 4.5rem;
                height: 4.5rem;
            }
            #login-title {
                font-size: 1.75rem;
            }
            #login-card {
                margin-top: 1.5rem;
            }
            #login-card-body {
                padding: 1.75rem 1.5rem;
            }
            #login-form {
                gap: 1rem;
            }
            #login-form input[name="username"],
            #login-form input[name="password"] {
                padding: 0.75rem 0.875rem;
            }
            #login-form input[name="password"] {
                padding-right: 2.5rem;
            }
            #login-submit {
                padding: 0.75rem 1rem;
            }
            #login-footer {
                margin-top: 1.5rem;
            }
        }

        /* Tambahan ruang horizontal jika layar sekaligus lebar dan tinggi */
        @media (min-height: 860px) and (min-width: 480px) {
            #login-card {
                max-width: 420px;
            }
        }
    </style>
</head>
<body class="relative min-h-full overflow-x-hidden bg-disiplin-gelap bg-gradient-to-br from-disiplin-biru to-disiplin-gelap font-sans text-disiplin-teks antialiased">
    {{-- Efek Cahaya Latar --}}
    <div class="pointer-events-none fixed -top-24 -right-24 h-96 w-96 rounded-full bg-disiplin-terang/12 blur-3xl"></div>
    <div class="pointer-events-none fixed -bottom-24 -left-20 h-80 w-80 rounded-full bg-disiplin-emas/10 blur-3xl"></div>

    <main class="relative z-10 flex min-h-screen flex-col items-center justify-center px-4 py-2">
        <div id="login-wrapper" class="flex w-full flex-col items-center">
            {{-- Identitas Sekolah di Atas Kartu --}}
            <div class="flex flex-col items-center text-center">
                <div id="login-logo" class="flex h-12 w-12 items-center justify-center rounded-2xl bg-white p-1.5 shadow-lg ring-2 ring-disiplin-emas/80">
                    <img src="{{ asset('images/Logo_SMPN2SungaiApit.png') }}"
                         alt="Logo SMP Negeri 2 Sungai Apit"
                         class="h-full w-full object-contain">
                </div>

                <h1 id="login-title" class="mt-2 text-xl font-extrabold leading-tight tracking-tight text-white">
                    {{ config('app.name', 'Disiplinku') }}
                </h1>
                <p id="login-school-name" class="mt-0.5 text-[11px] font-bold">
                    {{ $pengaturanSekolah?->nama_sekolah ?? 'SMP Negeri 2 Sungai Apit' }}
                </p>

                @if ($semesterAktifGlobal)
                    <span id="login-ta-badge" class="mt-1.5 inline-flex items-center gap-1.5 rounded-full border border-disiplin-terang bg-disiplin-gelap px-3 py-0.5 text-[11px] font-medium text-white shadow-xs">
                        <span class="h-1.5 w-1.5 rounded-full bg-disiplin-emas"></span>
                        <span class="font-mono text-[11px] font-semibold">TA {{ $semesterAktifGlobal->tahun_ajaran }}</span>
                        <span>&bull; Semester {{ ucfirst($semesterAktifGlobal->semester) }}</span>
                    </span>
                @endif
            </div>

            {{-- Kartu Form Login di Tengah --}}
            <div id="login-card" class="mt-3 overflow-hidden rounded-2xl border border-disiplin-garis bg-white shadow-2xl">
                <div class="h-1.5 w-full bg-gradient-to-r from-disiplin-aksi via-disiplin-emas to-disiplin-biru"></div>

                <div id="login-card-body" class="px-5 py-4">
                    <div class="text-center">
                        <h2 id="login-card-title" class="text-[17px] font-bold leading-snug tracking-tight text-disiplin-teks">Masuk ke Akun Sekolah</h2>
                        <p id="login-card-subtitle" class="mt-0.5 text-xs leading-snug text-disiplin-subteks">
                            Pendidik gunakan username resmi, siswa gunakan NIS yang sudah diaktifkan.
                        </p>
                    </div>

                    @if (session('status'))
                        <div id="login-status" class="mt-2.5 rounded-xl border border-green-300 bg-green-100 px-3 py-1.5 text-xs font-medium text-green-900">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if ($errors->any())
                        <div id="login-error" class="mt-2.5 rounded-xl border border-status-bahaya-aksen/30 bg-status-bahaya-bg px-3 py-1.5 text-xs text-status-bahaya-teks">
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

                    <form id="login-form" method="POST" action="{{ route('login.attempt') }}" class="mt-3">
                        @csrf

                        <div>
                            <label for="username" class="mb-1 block text-xs font-semibold text-disiplin-teks">
                                Nama Pengguna / NIS
                            </label>
                            <div class="relative">
                                <input id="username"
                                       name="username"
                                       type="text"
                                       value="{{ old('username') }}"
                                       required
                                       autofocus
                                       autocomplete="username"
                                       placeholder="Username / NIS"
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

                        <div id="login-options" class="flex items-center justify-between gap-2 pt-0.5">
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

                        <button id="login-submit"
                                type="submit"
                                class="flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-disiplin-aksi px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-disiplin-biru focus:ring-2 focus:ring-disiplin-emas focus:ring-offset-2 focus:outline-none">
                            <span>Masuk ke Sistem</span>
                            <svg class="h-3.5 w-3.5 text-disiplin-emas" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </form>

                    {{-- Baris Aktivasi Akun Siswa (1 baris rapi) --}}
                    <div id="login-activation" class="mt-2.5 rounded-xl border border-disiplin-terang/70 bg-disiplin-langit/65 px-3 py-1.5 text-center">
                        <span class="text-[11px] text-disiplin-subteks">Siswa belum punya kata sandi?</span>
                        <a href="{{ route('register') }}"
                           class="inline-flex items-center gap-1 whitespace-nowrap text-[11px] font-bold text-disiplin-aksi transition hover:text-disiplin-biru hover:underline">
                            <span>Aktivasi Akun Siswa</span>
                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M3 10a.75.75 0 0 1 .75-.75h10.638L10.23 5.29a.75.75 0 1 1 1.04-1.08l5.5 5.25a.75.75 0 0 1 0 1.08l-5.5 5.25a.75.75 0 1 1-1.04-1.08l4.158-3.96H3.75A.75.75 0 0 1 3 10Z" clip-rule="evenodd" />
                            </svg>
                        </a>
                    </div>

                    <div id="login-notice" class="mt-2 rounded-xl border border-disiplin-garis bg-disiplin-input px-3 py-1.5 text-center text-[11px] leading-snug text-disiplin-subteks">
                        <span class="font-semibold text-disiplin-teks">Sistem Resmi Sekolah</span> — Khusus pendidik, tenaga kependidikan, &amp; peserta didik aktif. Hubungi Administrator jika terkendala akses.
                    </div>
                </div>
            </div>

            {{-- Footer Alamat Sekolah --}}
            <footer id="login-footer" class="mt-2.5 text-center text-[11px] leading-snug text-disiplin-langit">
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