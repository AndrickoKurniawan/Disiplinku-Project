<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') &mdash; {{ config('app.name', 'Disiplinku') }} {{ $pengaturanSekolah?->nama_sekolah ?? 'SMP Negeri 2 Sungai Apit' }}</title>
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

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-full overflow-x-clip bg-slate-50 font-sans text-slate-800 antialiased">
    <div id="sidebar-backdrop" aria-hidden="true" class="fixed inset-0 z-30 hidden bg-slate-900/60 backdrop-blur-xs transition-opacity duration-200 lg:hidden"></div>

    <div class="flex min-h-screen w-full overflow-x-clip">
        @include('layouts.partials.sidebar')

        <div class="flex min-w-0 flex-1 flex-col lg:pl-[260px]">
            @include('layouts.partials.topbar')

            <main class="min-w-0 flex-1 px-3.5 py-5 sm:px-6 sm:py-6 lg:px-8">
                <div class="w-full min-w-0 space-y-5 sm:space-y-6">
                    @if (session('success'))
                        <div data-alert-box class="flex items-start justify-between gap-3 rounded-xl border border-green-300 bg-green-100 px-4 py-3.5 text-sm text-green-900 shadow-xs">
                            <div class="flex min-w-0 items-start gap-3">
                                <svg class="mt-0.5 h-5 w-5 shrink-0 text-green-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" />
                                </svg>
                                <p class="min-w-0 break-words font-medium">{{ session('success') }}</p>
                            </div>
                            <button type="button" data-alert-dismiss class="rounded-lg p-1 text-green-700 hover:bg-green-200" aria-label="Tutup pemberitahuan">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                                </svg>
                            </button>
                        </div>
                    @endif

                    @if (session('warning'))
                        <div data-alert-box class="flex items-start justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-sm text-amber-900 shadow-xs">
                            <div class="flex min-w-0 items-start gap-3">
                                <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                                </svg>
                                <p class="min-w-0 break-words font-medium">{{ session('warning') }}</p>
                            </div>
                            <button type="button" data-alert-dismiss class="rounded-lg p-1 text-amber-700 hover:bg-amber-100" aria-label="Tutup pemberitahuan">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                                </svg>
                            </button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div data-alert-box class="flex items-start justify-between gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3.5 text-sm text-red-900 shadow-xs">
                            <div class="flex min-w-0 items-start gap-3">
                                <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16ZM8.28 7.22a.75.75 0 0 0-1.06 1.06L8.94 10l-1.72 1.72a.75.75 0 1 0 1.06 1.06L10 11.06l1.72 1.72a.75.75 0 1 0 1.06-1.06L11.06 10l1.72-1.72a.75.75 0 0 0-1.06-1.06L10 8.94 8.28 7.22Z" clip-rule="evenodd" />
                                </svg>
                                <p class="min-w-0 break-words font-medium">{{ session('error') }}</p>
                            </div>
                            <button type="button" data-alert-dismiss class="rounded-lg p-1 text-red-700 hover:bg-red-100" aria-label="Tutup pemberitahuan">
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                    <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                                </svg>
                            </button>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>

            <footer class="border-t border-slate-200 bg-white px-4 py-3.5 text-xs text-slate-500 sm:px-6 lg:px-8">
                <div class="flex w-full flex-col items-center justify-between gap-1.5 text-center sm:flex-row sm:gap-2 sm:text-left">
                    <span>
                        <strong class="font-semibold text-zamrud">Disiplinku</strong> &mdash; Sistem Manajemen Kehadiran &amp; Kedisiplinan Siswa
                    </span>
                    <span>
                        {{ $pengaturanSekolah?->nama_sekolah ?? 'SMP Negeri 2 Sungai Apit' }} (NPSN {{ $pengaturanSekolah?->npsn ?? '10403473' }})
                    </span>
                </div>
            </footer>
        </div>
    </div>

    <script>
        (function () {
            window.addEventListener('load', function () {
                const sidebar = document.getElementById('app-sidebar');
                const backdrop = document.getElementById('sidebar-backdrop');
                if (!sidebar || !backdrop) return;

                const syncDrawerState = function () {
                    const isOpen = !sidebar.classList.contains('-translate-x-full') && window.innerWidth < 1024;
                    document.body.classList.toggle('overflow-hidden', isOpen);
                    document.querySelectorAll('[data-sidebar-open]').forEach(function (btn) {
                        btn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                    });
                };

                const openDrawer = function () {
                    sidebar.classList.remove('-translate-x-full');
                    backdrop.classList.remove('hidden');
                    syncDrawerState();
                };

                const closeDrawer = function () {
                    sidebar.classList.add('-translate-x-full');
                    backdrop.classList.add('hidden');
                    syncDrawerState();
                };

                window.addEventListener('click', function (event) {
                    if (event.target.closest('[data-sidebar-open]')) {
                        if (sidebar.classList.contains('-translate-x-full')) {
                            openDrawer();
                        } else {
                            syncDrawerState();
                        }
                        return;
                    }

                    if (event.target.closest('[data-sidebar-close]') || event.target === backdrop) {
                        if (!sidebar.classList.contains('-translate-x-full')) {
                            closeDrawer();
                        } else {
                            syncDrawerState();
                        }
                    }
                });

                window.addEventListener('keydown', function (event) {
                    if (event.key === 'Escape' && !sidebar.classList.contains('-translate-x-full')) {
                        closeDrawer();
                    }
                });

                const lgMedia = window.matchMedia('(min-width: 1024px)');
                lgMedia.addEventListener('change', function (event) {
                    if (event.matches) {
                        closeDrawer();
                    }
                });
            });

            // Pengaman anti klik ganda global untuk seluruh form simpan/ubah/hapus
            document.addEventListener('submit', function (event) {
                const form = event.target;
                if (!(form instanceof HTMLFormElement) || event.defaultPrevented) return;

                const method = (form.getAttribute('method') || 'GET').toUpperCase();
                if (method === 'GET' || form.hasAttribute('data-allow-resubmit') || form.target === '_blank') {
                    return;
                }

                if (form.dataset.submitting === '1') {
                    event.preventDefault();
                    return;
                }

                form.dataset.submitting = '1';

                window.setTimeout(function () {
                    form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach(function (btn) {
                        if (btn.disabled) return;
                        btn.dataset.lockedBySubmit = '1';
                        btn.disabled = true;
                        btn.classList.add('opacity-60', 'cursor-not-allowed');
                    });
                }, 0);
            });

            window.addEventListener('pageshow', function (event) {
                if (!event.persisted) return;
                document.querySelectorAll('form[data-submitting="1"]').forEach(function (form) {
                    delete form.dataset.submitting;
                    form.querySelectorAll('[data-locked-by-submit="1"]').forEach(function (btn) {
                        btn.disabled = false;
                        btn.classList.remove('opacity-60', 'cursor-not-allowed');
                        delete btn.dataset.lockedBySubmit;
                    });
                });
            });
        })();
    </script>

    @stack('scripts')
</body>
</html>