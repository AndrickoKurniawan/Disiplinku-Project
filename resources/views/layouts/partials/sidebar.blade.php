@php
    /** @var \App\Models\User|null $authUser */
    $authUser = auth()->user();
    $daftarPeranSidebar = $authUser?->availableRoles() ?? ['guru_mapel'];
    $peranUtamaSidebar = $authUser?->primaryRole() ?? 'guru_mapel';

    $punyaPeran = fn (string $role): bool => $authUser ? $authUser->hasRole($role) : ($role === 'guru_mapel');
    $punyaSalahSatuPeran = fn (array $roles): bool => $authUser ? $authUser->hasAnyRole($roles) : in_array('guru_mapel', $roles, true);
    $isSiswaSidebar = $authUser !== null && $authUser->isSiswa();
    $isAdminMurniSidebar = $punyaPeran('admin') && ! $punyaSalahSatuPeran(['bk', 'wali_kelas', 'kepala_sekolah', 'guru_mapel']);

    // Hitung badge hanya untuk peran yang memiliki antrean tindak lanjut (BK / Wali Kelas)
    $sidebarRingkasan = $isAdminMurniSidebar ? null : ($ringkasanKasusSp ?? null);

    if ($sidebarRingkasan === null && $authUser !== null && ! $isAdminMurniSidebar && $punyaSalahSatuPeran(['bk', 'wali_kelas'])) {
        try {
            $semAktifSidebar = \App\Models\Semester::query()->aktif()->first()
                ?? \App\Models\Semester::query()->orderByDesc('tahun_ajaran')->orderByDesc('semester')->first();

            $analitikSidebar = app(\App\Services\DashboardAnalitikService::class);
            $cakupanPenuhSidebar = $punyaSalahSatuPeran(['kepala_sekolah', 'bk']);

            if ($cakupanPenuhSidebar) {
                $sidebarRingkasan = $analitikSidebar->ringkasanKasusDanSp(
                    $semAktifSidebar?->id,
                    $semAktifSidebar?->tahun_ajaran
                );
            } else {
                $pengampuSidebar = ($punyaPeran('guru_mapel') && $authUser->guru_id !== null && $semAktifSidebar !== null)
                    ? \App\Models\Pengampu::query()
                        ->where('guru_id', $authUser->guru_id)
                        ->where('semester_id', $semAktifSidebar->id)
                        ->where('aktif', true)
                        ->get(['id', 'kelas_id'])
                    : collect();

                $kelasBinaanIdsSidebar = ($punyaPeran('wali_kelas') && $authUser->guru_id !== null)
                    ? \App\Models\Kelas::query()
                        ->where('wali_kelas_id', $authUser->guru_id)
                        ->where('aktif', true)
                        ->when($semAktifSidebar !== null, fn ($q) => $q->where('tahun_ajaran', $semAktifSidebar->tahun_ajaran))
                        ->pluck('id')
                        ->all()
                    : null;

                $pengampuIdsSidebar = $punyaPeran('guru_mapel') ? $pengampuSidebar->pluck('id')->all() : null;
                $kelasAmpuIdsSidebar = $punyaPeran('guru_mapel') ? $pengampuSidebar->pluck('kelas_id')->unique()->values()->all() : [];
                $gabunganKelasSidebar = array_values(array_unique(array_merge($kelasBinaanIdsSidebar ?? [], $kelasAmpuIdsSidebar)));

                $sidebarRingkasan = $analitikSidebar->ringkasanKasusDanSp(
                    $semAktifSidebar?->id,
                    $semAktifSidebar?->tahun_ajaran,
                    $gabunganKelasSidebar,
                    $authUser->id,
                    $pengampuIdsSidebar,
                    $kelasBinaanIdsSidebar
                );
            }
        } catch (\Throwable) {
            $sidebarRingkasan = null;
        }
    }

    $badgePerluSpAlfa = (int) ($sidebarRingkasan['sp']['antrean_alfa'] ?? 0);
    $badgePerluSpPoin = (int) ($sidebarRingkasan['sp']['antrean_poin'] ?? 0);
    $badgeTotalAntreanSp = $badgePerluSpAlfa + $badgePerluSpPoin;
    $badgeKasusAktif = (int) ($sidebarRingkasan['kasus']['baru'] ?? 0) + (int) ($sidebarRingkasan['kasus']['diproses'] ?? 0);
    $badgePanggilanAktif = (int) ($sidebarRingkasan['panggilan']['diterbitkan'] ?? 0)
        + (int) ($sidebarRingkasan['panggilan']['tidak_hadir'] ?? 0)
        + (int) ($sidebarRingkasan['panggilan']['dijadwalkan_ulang'] ?? 0);

    $labelDashboard = count($daftarPeranSidebar) > 1
        ? 'Dashboard Terpadu'
        : match ($peranUtamaSidebar) {
            'admin' => 'Dashboard Admin',
            'kepala_sekolah' => 'Dashboard Kepala Sekolah',
            'bk' => 'Dashboard Konseling BK',
            'wali_kelas' => 'Dashboard Wali Kelas',
            default => 'Dashboard Guru Mapel',
        };

    $ruteDashboard = $authUser
        ? $authUser->dashboardRoute()
        : \App\Models\User::dashboardRouteForRole($peranUtamaSidebar);

    if ($isSiswaSidebar) {
        $grupNavigasi = [
            [
                'group' => 'Portal Siswa',
                'items' => [
                    [
                        'label' => 'Beranda Siswa',
                        'route' => 'siswa.dashboard',
                        'active' => ['dashboard', 'siswa.dashboard'],
                        'icon' => 'home',
                    ],
                    [
                        'label' => 'Kehadiran Saya',
                        'route' => 'siswa.absensi',
                        'active' => 'siswa.absensi',
                        'icon' => 'clipboard',
                    ],
                    [
                        'label' => 'Catatan Kedisiplinan',
                        'route' => 'siswa.pelanggaran',
                        'active' => 'siswa.pelanggaran',
                        'icon' => 'shield',
                    ],
                    [
                        'label' => 'Surat Resmi',
                        'route' => 'siswa.surat',
                        'active' => 'siswa.surat',
                        'icon' => 'document',
                    ],
                ],
            ],
        ];
    } else {
        $grupNavigasi = [
            [
                'group' => 'Ringkasan',
                'items' => [
                    [
                        'label' => $labelDashboard,
                        'route' => $ruteDashboard,
                        'active' => [
                            'dashboard',
                            'admin.dashboard',
                            'kepala-sekolah.dashboard',
                            'bk.dashboard',
                            'wali-kelas.dashboard',
                            'guru-mapel.dashboard',
                        ],
                        'icon' => 'home',
                    ],
                ],
            ],
        ];
    }

    if ($punyaPeran('admin')) {
        $grupNavigasi[] = [
            'group' => 'Data Master Akademik',
            'items' => [
                ['label' => 'Tahun Ajaran & Semester', 'route' => 'admin.semester.index', 'active' => 'admin.semester.*', 'icon' => 'calendar'],
                ['label' => 'Data Guru', 'route' => 'admin.guru.index', 'active' => 'admin.guru.*', 'icon' => 'academic'],
                ['label' => 'Mata Pelajaran', 'route' => 'admin.mapel.index', 'active' => 'admin.mapel.*', 'icon' => 'book'],
                ['label' => 'Kelas & Rombel', 'route' => 'admin.kelas.index', 'active' => 'admin.kelas.*', 'icon' => 'building'],
                ['label' => 'Data Siswa', 'route' => 'admin.siswa.index', 'active' => 'admin.siswa.*', 'icon' => 'identification'],
                ['label' => 'Anggota Kelas', 'route' => 'admin.anggota-kelas.index', 'active' => 'admin.anggota-kelas.*', 'icon' => 'users'],
                ['label' => 'Penugasan Pengampu', 'route' => 'admin.pengampu.index', 'active' => 'admin.pengampu.*', 'icon' => 'clipboard'],
            ],
        ];

        $grupNavigasi[] = [
            'group' => 'Aturan Kedisiplinan',
            'items' => [
                ['label' => 'Pasal Tata Tertib', 'route' => 'admin.jenis-pelanggaran.index', 'active' => 'admin.jenis-pelanggaran.*', 'icon' => 'scale'],
                ['label' => 'Aturan SP & Sanksi Poin', 'route' => 'admin.aturan-sanksi.index', 'active' => 'admin.aturan-sanksi.*', 'icon' => 'shield'],
            ],
        ];
    }

    if ($punyaPeran('guru_mapel')) {
        $grupNavigasi[] = [
            'group' => 'Pengajaran',
            'items' => [
                ['label' => 'Absensi Kelas Ampu', 'route' => 'guru-mapel.absensi.index', 'active' => 'guru-mapel.absensi.*', 'icon' => 'clipboard'],
                ['label' => 'Rekap Kehadiran', 'route' => 'guru-mapel.rekap.index', 'active' => 'guru-mapel.rekap.index', 'icon' => 'table'],
                ['label' => 'Matriks Bulanan', 'route' => 'guru-mapel.rekap.matriks', 'active' => 'guru-mapel.rekap.matriks', 'icon' => 'calendar'],
            ],
        ];
    }

    if ($punyaPeran('bk')) {
        $grupNavigasi[] = [
            'group' => 'Kehadiran Sekolah',
            'items' => [
                ['label' => 'Monitoring Kehadiran', 'route' => 'bk.monitoring.index', 'active' => ['bk.monitoring.*', 'wali-kelas.monitoring.*'], 'icon' => 'eye'],
                ['label' => 'Daftar Perlu SP Alfa', 'route' => 'bk.perlu-sp.index', 'active' => ['bk.perlu-sp.*', 'wali-kelas.perlu-sp.*'], 'icon' => 'exclamation'],
            ],
        ];
    }

    if ($punyaPeran('wali_kelas') && ! $punyaPeran('bk')) {
        $grupNavigasi[] = [
            'group' => 'Perwalian',
            'items' => [
                ['label' => 'Monitoring Kehadiran', 'route' => 'wali-kelas.monitoring.index', 'active' => ['wali-kelas.monitoring.*', 'bk.monitoring.*'], 'icon' => 'eye'],
                ['label' => 'Daftar Perlu SP Alfa', 'route' => 'wali-kelas.perlu-sp.index', 'active' => ['wali-kelas.perlu-sp.*', 'bk.perlu-sp.*'], 'icon' => 'exclamation'],
            ],
        ];
    }

    if ($punyaPeran('kepala_sekolah')) {
        $grupNavigasi[] = [
            'group' => 'Evaluasi & Pengawasan',
            'items' => [
                ['label' => 'Kepatuhan Input Absensi', 'route' => 'kepala-sekolah.kepatuhan.index', 'active' => 'kepala-sekolah.kepatuhan.*', 'icon' => 'check'],
                ['label' => 'Daftar SP Terbit', 'route' => 'kepala-sekolah.daftar-sp.index', 'active' => 'kepala-sekolah.daftar-sp.*', 'icon' => 'document'],
            ],
        ];
    }

    // Kedisiplinan & Surat (BK / Wali Kelas) atau Pelanggaran Siswa (Guru Mapel murni tanpa badge merah)
    if ($punyaSalahSatuPeran(['bk', 'wali_kelas'])) {
        $prefixSurat = $punyaPeran('bk') ? 'bk' : 'wali-kelas';

        $grupNavigasi[] = [
            'group' => 'Kedisiplinan & Surat',
            'items' => [
                [
                    'label' => 'Kasus & Tindak Lanjut',
                    'route' => $prefixSurat.'.kasus.index',
                    'active' => ['bk.kasus.*', 'wali-kelas.kasus.*', 'guru-mapel.kasus.*'],
                    'icon' => 'flag',
                    'badge' => $badgeKasusAktif,
                    'badge_tone' => 'merah',
                ],
                [
                    'label' => 'Monitoring Poin & Sanksi',
                    'route' => $prefixSurat.'.monitoring-poin.index',
                    'active' => ['bk.monitoring-poin.*', 'wali-kelas.monitoring-poin.*'],
                    'icon' => 'chart',
                ],
                [
                    'label' => 'Surat Peringatan (SP)',
                    'route' => $prefixSurat.'.surat-peringatan.index',
                    'active' => ['bk.surat-peringatan.*', 'wali-kelas.surat-peringatan.*'],
                    'icon' => 'document',
                    'badge' => $badgeTotalAntreanSp,
                    'badge_tone' => 'merah',
                ],
                [
                    'label' => 'Surat Panggilan Ortu',
                    'route' => $prefixSurat.'.surat-panggilan.index',
                    'active' => ['bk.surat-panggilan.*', 'wali-kelas.surat-panggilan.*'],
                    'icon' => 'envelope',
                    'badge' => $badgePanggilanAktif,
                    'badge_tone' => 'oranye',
                ],
            ],
        ];
    } elseif ($punyaPeran('guru_mapel')) {
        $grupNavigasi[] = [
            'group' => 'Pelanggaran Siswa',
            'items' => [
                [
                    'label' => 'Kasus & Lapor Pelanggaran',
                    'route' => 'guru-mapel.kasus.index',
                    'active' => 'guru-mapel.kasus.*',
                    'icon' => 'flag',
                ],
            ],
        ];
    }

    // Pelaporan (BK / Wali Kelas / Kepala Sekolah) & Audit Log Kepala Sekolah (bila bukan Admin)
    if ($punyaSalahSatuPeran(['kepala_sekolah', 'bk', 'wali_kelas'])) {
        $ruteLaporan = match (true) {
            $punyaPeran('kepala_sekolah') => 'kepala-sekolah.laporan.index',
            $punyaPeran('bk') => 'bk.laporan.index',
            default => 'wali-kelas.laporan.index',
        };

        $itemPelaporan = [
            [
                'label' => 'Laporan & Export',
                'route' => $ruteLaporan,
                'active' => ['kepala-sekolah.laporan.*', 'bk.laporan.*', 'wali-kelas.laporan.*'],
                'icon' => 'printer',
            ],
        ];

        if ($punyaPeran('kepala_sekolah') && ! $punyaPeran('admin')) {
            $itemPelaporan[] = [
                'label' => 'Riwayat Aktivitas',
                'route' => 'kepala-sekolah.log-aktivitas.index',
                'active' => ['kepala-sekolah.log-aktivitas.*', 'admin.log-aktivitas.*'],
                'icon' => 'clock',
            ];
        }

        $grupNavigasi[] = [
            'group' => $punyaPeran('kepala_sekolah') ? 'Laporan & Audit' : 'Pelaporan',
            'items' => $itemPelaporan,
        ];
    }

    if ($punyaPeran('admin')) {
        $grupNavigasi[] = [
            'group' => 'Sistem & Keamanan',
            'items' => [
                ['label' => 'Akun & Peran Pengguna', 'route' => 'admin.users.index', 'active' => 'admin.users.*', 'icon' => 'key'],
                ['label' => 'Pengaturan Sekolah', 'route' => 'admin.pengaturan.index', 'active' => 'admin.pengaturan.*', 'icon' => 'cog'],
                ['label' => 'Riwayat Aktivitas', 'route' => 'admin.log-aktivitas.index', 'active' => ['admin.log-aktivitas.*', 'kepala-sekolah.log-aktivitas.*'], 'icon' => 'clock'],
            ],
        ];
    }
@endphp

<aside id="app-sidebar" aria-label="Sidebar Navigasi" class="fixed inset-y-0 left-0 z-40 flex w-[260px] max-w-[85vw] -translate-x-full flex-col bg-gradient-to-b from-zamrud to-zamrud-dark text-white shadow-xl transition-transform duration-200 ease-in-out lg:max-w-none lg:translate-x-0">
    {{-- Brand Identitas Sekolah --}}
    <div class="flex h-16 shrink-0 items-center justify-between gap-2 border-b border-white/10 px-4 sm:px-5">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-emas/80 bg-white p-1 shadow-xs">
                <img src="{{ asset('images/Logo_SMPN2SungaiApit.png') }}"
                     alt="Logo SMP Negeri 2 Sungai Apit"
                     class="h-full w-full object-contain">
            </div>
            <div class="min-w-0">
                <p class="truncate text-base font-bold tracking-tight text-white">Disiplinku</p>
                <p class="truncate text-[11px] font-medium text-emas-light/90">
                    {{ $pengaturanSekolah?->nama_sekolah ?? 'SMP Negeri 2 Sungai Apit' }}
                </p>
            </div>
        </a>

        <button type="button" data-sidebar-close class="shrink-0 rounded-lg p-1.5 text-emerald-100/80 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Tutup navigasi">
            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
            </svg>
        </button>
    </div>

    {{-- Profil Singkat & Daftar Peran Akun di Sidebar --}}
    <div class="border-b border-white/10 bg-black/15 px-5 py-3">
        @if ($authUser)
            <a href="{{ route('profil.edit') }}" class="group mb-2.5 flex items-center gap-3">
                <img src="{{ $authUser->avatar_url }}"
                     alt="Foto profil {{ $authUser->nama_lengkap }}"
                     class="h-10 w-10 shrink-0 rounded-full border-2 border-emas/70 bg-zamrud object-cover shadow-xs transition group-hover:border-emas">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-xs font-bold text-white group-hover:text-emas-light">{{ $authUser->nama_lengkap }}</p>
                    <p class="truncate text-[11px] text-emerald-200/80">{{ '@'.$authUser->username }}</p>
                </div>
            </a>
        @endif
        <p class="text-[10px] font-semibold tracking-wider text-emerald-200/75 uppercase">Peran Akun</p>
        <div class="mt-1.5 flex flex-wrap gap-1.5">
            @foreach ($daftarPeranSidebar as $kodePeranItem)
                <span class="inline-flex items-center gap-1.5 rounded-md border border-emas/35 bg-emas/15 px-2 py-0.5 text-[11px] font-semibold text-emas-light">
                    <span class="h-1.5 w-1.5 rounded-full bg-emas"></span>
                    {{ \App\Models\User::labelForRole($kodePeranItem) }}
                </span>
            @endforeach
        </div>
    </div>

    {{-- Navigasi Multi-Role Simultan --}}
    <nav id="sidebar-nav" class="sidebar-scroll flex-1 space-y-6 overflow-y-auto px-3 py-4" aria-label="Navigasi Utama">
        @foreach ($grupNavigasi as $grup)
            <div>
                <p class="mb-2 px-3 text-[11px] font-semibold tracking-wider text-emerald-200/70 uppercase">
                    {{ $grup['group'] }}
                </p>
                <ul class="space-y-1">
                    @foreach ($grup['items'] as $item)
                        @php
                            $routeTersedia = \Illuminate\Support\Facades\Route::has($item['route']);
                            $polaAktif = (array) $item['active'];
                            $sedangAktif = $routeTersedia && request()->routeIs(...$polaAktif);
                            $targetUrl = $routeTersedia ? route($item['route']) : '#';
                            $jumlahBadge = (int) ($item['badge'] ?? 0);
                            $warnaBadge = ($item['badge_tone'] ?? 'merah') === 'oranye'
                                ? 'bg-amber-500 text-white'
                                : 'bg-red-500 text-white';
                        @endphp
                        <li>
                            @if ($routeTersedia)
                                <a href="{{ $targetUrl }}"
                                   @if ($sedangAktif) aria-current="page" @endif
                                   class="group flex items-center justify-between gap-2 rounded-r-lg px-3 py-2.5 text-sm transition {{ $sedangAktif ? 'border-l-4 border-emas bg-white/12 font-semibold text-white shadow-xs' : 'border-l-4 border-transparent text-emerald-100/85 hover:border-emas/50 hover:bg-white/8 hover:text-white' }}">
                                    <span class="flex min-w-0 items-center gap-3">
                                        <span class="{{ $sedangAktif ? 'text-emas' : 'text-emerald-200/80 group-hover:text-emas-light' }}">
                                            @include('layouts.partials.nav-icon', ['name' => $item['icon']])
                                        </span>
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </span>
                                    @if ($jumlahBadge > 0)
                                        <span class="inline-flex h-5 min-w-5 shrink-0 items-center justify-center rounded-full px-1.5 font-mono text-[11px] font-extrabold shadow-xs {{ $warnaBadge }}">
                                            {{ $jumlahBadge > 99 ? '99+' : $jumlahBadge }}
                                        </span>
                                    @endif
                                </a>
                            @else
                                <span title="Modul dijadwalkan pada tahap pengembangan berikutnya"
                                      class="flex cursor-not-allowed items-center justify-between gap-2 rounded-r-lg border-l-4 border-transparent px-3 py-2 text-sm text-emerald-200/45 select-none">
                                    <span class="flex min-w-0 items-center gap-3">
                                        <span class="text-emerald-200/40">
                                            @include('layouts.partials.nav-icon', ['name' => $item['icon']])
                                        </span>
                                        <span class="truncate">{{ $item['label'] }}</span>
                                    </span>
                                    <span class="shrink-0 rounded bg-white/10 px-1.5 py-0.5 text-[10px] font-medium text-emerald-100/60">Segera</span>
                                </span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach

        {{-- Pengaturan Akun Pribadi --}}
        <div>
            <p class="mb-2 px-3 text-[11px] font-semibold tracking-wider text-emerald-200/70 uppercase">
                Akun
            </p>
            <ul class="space-y-1">
                @php
                    $profilAktif = request()->routeIs('profil.*');
                @endphp
                <li>
                    <a href="{{ route('profil.edit') }}"
                       @if ($profilAktif) aria-current="page" @endif
                       class="group flex items-center gap-3 rounded-r-lg px-3 py-2.5 text-sm transition {{ $profilAktif ? 'border-l-4 border-emas bg-white/12 font-semibold text-white shadow-xs' : 'border-l-4 border-transparent text-emerald-100/85 hover:border-emas/50 hover:bg-white/8 hover:text-white' }}">
                        <span class="{{ $profilAktif ? 'text-emas' : 'text-emerald-200/80 group-hover:text-emas-light' }}">
                            @include('layouts.partials.nav-icon', ['name' => 'user'])
                        </span>
                        <span class="truncate">Profil & Ubah Sandi</span>
                    </a>
                </li>
                @if ($isSiswaSidebar)
                @endif
            </ul>
        </div>
    </nav>

    {{-- Footer Identitas Instansi --}}
    <div class="border-t border-white/10 bg-black/20 px-5 py-3.5 text-[11px] text-emerald-100/75">
        <p class="font-semibold text-emas-light">NPSN {{ $pengaturanSekolah?->npsn ?? '10403473' }}</p>
        <p class="mt-0.5 truncate">{{ $pengaturanSekolah?->kecamatan ? 'Kec. '.$pengaturanSekolah->kecamatan.', '.$pengaturanSekolah->kabupaten_kota : 'Kec. Sungai Apit, Kab. Siak' }}</p>
    </div>
</aside>

<script>
    (function () {
        const storageKey = 'disiplinku_sidebar_scroll';
        let bolehSimpan = false;
        let userSudahScroll = false;

        const pulihkanPosisi = () => {
            const nav = document.getElementById('sidebar-nav');
            if (!nav) return;

            const savedScroll = sessionStorage.getItem(storageKey);
            if (savedScroll !== null) {
                nav.scrollTop = parseInt(savedScroll, 10) || 0;
            }

            const activeLink = nav.querySelector('a[aria-current="page"]');
            if (activeLink) {
                const navRect = nav.getBoundingClientRect();
                const linkRect = activeLink.getBoundingClientRect();
                const jarakAman = 20;

                if (navRect.height > 0) {
                    if (linkRect.bottom > navRect.bottom) {
                        nav.scrollTop += (linkRect.bottom - navRect.bottom) + jarakAman;
                    } else if (linkRect.top < navRect.top) {
                        nav.scrollTop -= (navRect.top - linkRect.top) + jarakAman;
                    }
                }
            }
        };

        const simpanPosisi = () => {
            if (!bolehSimpan) return;
            const nav = document.getElementById('sidebar-nav');
            if (!nav) return;
            sessionStorage.setItem(storageKey, String(nav.scrollTop));
        };

        pulihkanPosisi();

        document.addEventListener('DOMContentLoaded', () => {
            pulihkanPosisi();

            requestAnimationFrame(() => {
                pulihkanPosisi();
                bolehSimpan = true;

                const nav = document.getElementById('sidebar-nav');
                if (!nav) return;

                ['wheel', 'touchstart', 'pointerdown'].forEach((evt) => {
                    nav.addEventListener(evt, () => {
                        userSudahScroll = true;
                    }, { passive: true });
                });

                nav.addEventListener('scroll', simpanPosisi, { passive: true });
                nav.addEventListener('click', (event) => {
                    if (event.target.closest('a')) {
                        sessionStorage.setItem(storageKey, String(nav.scrollTop));
                    }
                });
            });
        });

        const pulihkanSetelahAsetSiap = () => {
            if (userSudahScroll) return;
            bolehSimpan = false;
            pulihkanPosisi();
            requestAnimationFrame(() => {
                bolehSimpan = true;
            });
        };

        window.addEventListener('load', pulihkanSetelahAsetSiap);
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(pulihkanSetelahAsetSiap);
        }
    })();
</script>