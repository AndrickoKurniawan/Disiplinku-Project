@php
    /** @var \App\Models\User|null $authUser */
    $authUser = auth()->user();
    $activeRole = $authUser?->activeRole() ?? 'guru_mapel';

    $menuPerPeran = [
        'admin' => [
            [
                'group' => 'Ringkasan',
                'items' => [
                    ['label' => 'Dashboard Admin', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard', 'icon' => 'home'],
                ],
            ],
            [
                'group' => 'Data Master Akademik',
                'items' => [
                    ['label' => 'Tahun Ajaran & Semester', 'route' => 'admin.semester.index', 'active' => 'admin.semester.*', 'icon' => 'calendar'],
                    ['label' => 'Data Guru', 'route' => 'admin.guru.index', 'active' => 'admin.guru.*', 'icon' => 'academic'],
                    ['label' => 'Akun & Multi-Role', 'route' => 'admin.users.index', 'active' => 'admin.users.*', 'icon' => 'users'],
                    ['label' => 'Kelas & Rombel', 'route' => 'admin.kelas.index', 'active' => 'admin.kelas.*', 'icon' => 'building'],
                    ['label' => 'Data Siswa & Dapodik', 'route' => 'admin.siswa.index', 'active' => 'admin.siswa.*', 'icon' => 'identification'],
                    ['label' => 'Mata Pelajaran', 'route' => 'admin.mapel.index', 'active' => 'admin.mapel.*', 'icon' => 'book'],
                    ['label' => 'Penugasan Pengampu', 'route' => 'admin.pengampu.index', 'active' => 'admin.pengampu.*', 'icon' => 'clipboard'],
                ],
            ],
            [
                'group' => 'Tata Tertib & Pengaturan',
                'items' => [
                    ['label' => '31 Pasal Pelanggaran', 'route' => 'admin.jenis-pelanggaran.index', 'active' => 'admin.jenis-pelanggaran.*', 'icon' => 'scale'],
                    ['label' => 'Aturan SP & Sanksi Poin', 'route' => 'admin.aturan-sanksi.index', 'active' => 'admin.aturan-sanksi.*', 'icon' => 'shield'],
                    ['label' => 'Kasus Pelanggaran', 'route' => 'admin.kasus.index', 'active' => 'admin.kasus.*', 'icon' => 'flag'],
                    ['label' => 'Monitoring Poin Tahunan', 'route' => 'admin.monitoring-poin.index', 'active' => 'admin.monitoring-poin.*', 'icon' => 'table'],
                    ['label' => 'Laporan & Export', 'route' => 'admin.laporan.index', 'active' => 'admin.laporan.*', 'icon' => 'document'],
                    ['label' => 'Log Aktivitas Sistem', 'route' => 'admin.log-aktivitas.index', 'active' => 'admin.log-aktivitas.*', 'icon' => 'clipboard'],
                    ['label' => 'Pengaturan Sekolah', 'route' => 'admin.pengaturan.index', 'active' => 'admin.pengaturan.*', 'icon' => 'cog'],
                ],
            ],
        ],
        'guru_mapel' => [
            [
                'group' => 'Ringkasan',
                'items' => [
                    ['label' => 'Dashboard Guru Mapel', 'route' => 'guru-mapel.dashboard', 'active' => 'guru-mapel.dashboard', 'icon' => 'home'],
                ],
            ],
            [
                'group' => 'Absensi & Kedisiplinan',
                'items' => [
                    ['label' => 'Absensi Kelas Ampu', 'route' => 'guru-mapel.absensi.index', 'active' => 'guru-mapel.absensi.*', 'icon' => 'clipboard'],
                    ['label' => 'Rekap Kehadiran', 'route' => 'guru-mapel.rekap.index', 'active' => 'guru-mapel.rekap.index', 'icon' => 'table'],
                    ['label' => 'Matriks Bulanan', 'route' => 'guru-mapel.rekap.matriks', 'active' => 'guru-mapel.rekap.matriks', 'icon' => 'calendar'],
                    ['label' => 'Kasus & Lapor Pelanggaran', 'route' => 'guru-mapel.kasus.index', 'active' => 'guru-mapel.kasus.*', 'icon' => 'flag'],
                ],
            ],
        ],
        'wali_kelas' => [
            [
                'group' => 'Ringkasan',
                'items' => [
                    ['label' => 'Dashboard Wali Kelas', 'route' => 'wali-kelas.dashboard', 'active' => 'wali-kelas.dashboard', 'icon' => 'home'],
                ],
            ],
            [
                'group' => 'Pembinaan Kelas Binaan',
                'items' => [
                    ['label' => 'Monitoring Kehadiran', 'route' => 'wali-kelas.monitoring.index', 'active' => 'wali-kelas.monitoring.*', 'icon' => 'building'],
                    ['label' => 'Saldo Awal Pindahan', 'route' => 'wali-kelas.saldo-awal.index', 'active' => 'wali-kelas.saldo-awal.*', 'icon' => 'users'],
                    ['label' => 'Daftar Perlu SP Alfa', 'route' => 'wali-kelas.perlu-sp.index', 'active' => 'wali-kelas.perlu-sp.*', 'icon' => 'shield'],
                    ['label' => 'Verifikasi Absensi Susulan', 'route' => 'wali-kelas.verifikasi.index', 'active' => 'wali-kelas.verifikasi.*', 'icon' => 'check'],
                    ['label' => 'Kasus & Tindak Lanjut', 'route' => 'wali-kelas.kasus.index', 'active' => 'wali-kelas.kasus.*', 'icon' => 'flag'],
                    ['label' => 'Monitoring Poin & Sanksi', 'route' => 'wali-kelas.monitoring-poin.index', 'active' => 'wali-kelas.monitoring-poin.*', 'icon' => 'scale'],
                    ['label' => 'Surat Peringatan (SP)', 'route' => 'wali-kelas.surat-peringatan.index', 'active' => 'wali-kelas.surat-peringatan.*', 'icon' => 'document'],
                    ['label' => 'Surat Panggilan Ortu', 'route' => 'wali-kelas.surat-panggilan.index', 'active' => 'wali-kelas.surat-panggilan.*', 'icon' => 'users'],
                    ['label' => 'Laporan & Export', 'route' => 'wali-kelas.laporan.index', 'active' => 'wali-kelas.laporan.*', 'icon' => 'document'],
                    ['label' => 'Rekap Bulanan e-Rapor', 'route' => 'wali-kelas.rekap.index', 'active' => 'wali-kelas.rekap.*', 'icon' => 'table'],
                ],
            ],
        ],
        'bk' => [
            [
                'group' => 'Ringkasan',
                'items' => [
                    ['label' => 'Dashboard Konseling BK', 'route' => 'bk.dashboard', 'active' => 'bk.dashboard', 'icon' => 'home'],
                ],
            ],
            [
                'group' => 'Absensi & SP Jalur Alfa',
                'items' => [
                    ['label' => 'Monitoring Kehadiran', 'route' => 'bk.monitoring.index', 'active' => 'bk.monitoring.*', 'icon' => 'table'],
                    ['label' => 'Saldo Awal Pindahan', 'route' => 'bk.saldo-awal.index', 'active' => 'bk.saldo-awal.*', 'icon' => 'users'],
                    ['label' => 'Daftar Perlu SP Alfa', 'route' => 'bk.perlu-sp.index', 'active' => 'bk.perlu-sp.*', 'icon' => 'shield'],
                ],
            ],
            [
                'group' => 'Kasus & Penerbitan Surat',
                'items' => [
                    ['label' => 'Kasus & Tindak Lanjut', 'route' => 'bk.kasus.index', 'active' => 'bk.kasus.*', 'icon' => 'clipboard'],
                    ['label' => 'Monitoring Poin & Sanksi', 'route' => 'bk.monitoring-poin.index', 'active' => 'bk.monitoring-poin.*', 'icon' => 'scale'],
                    ['label' => 'Surat Peringatan (SP)', 'route' => 'bk.surat-peringatan.index', 'active' => 'bk.surat-peringatan.*', 'icon' => 'document'],
                    ['label' => 'Surat Panggilan Ortu', 'route' => 'bk.surat-panggilan.index', 'active' => 'bk.surat-panggilan.*', 'icon' => 'users'],
                    ['label' => 'Laporan & Export', 'route' => 'bk.laporan.index', 'active' => 'bk.laporan.*', 'icon' => 'document'],
                ],
            ],
        ],
        'kepala_sekolah' => [
            [
                'group' => 'Ringkasan Eksekutif',
                'items' => [
                    ['label' => 'Dashboard Kepala Sekolah', 'route' => 'kepala-sekolah.dashboard', 'active' => 'kepala-sekolah.dashboard', 'icon' => 'home'],
                ],
            ],
            [
                'group' => 'Evaluasi & Pengawasan',
                'items' => [
                    ['label' => 'Kepatuhan Input Absensi', 'route' => 'kepala-sekolah.kepatuhan.index', 'active' => 'kepala-sekolah.kepatuhan.*', 'icon' => 'check'],
                    ['label' => 'Persetujuan SP Lanjut', 'route' => 'kepala-sekolah.persetujuan-sp.index', 'active' => 'kepala-sekolah.persetujuan-sp.*', 'icon' => 'shield'],
                    ['label' => 'Laporan Periodik Sekolah', 'route' => 'kepala-sekolah.laporan.index', 'active' => 'kepala-sekolah.laporan.*', 'icon' => 'document'],
                    ['label' => 'Log Aktivitas Sistem', 'route' => 'kepala-sekolah.log-aktivitas.index', 'active' => 'kepala-sekolah.log-aktivitas.*', 'icon' => 'clipboard'],
                ],
            ],
        ],
    ];

    $grupNavigasi = $menuPerPeran[$activeRole] ?? $menuPerPeran['guru_mapel'];
@endphp

<aside id="app-sidebar" class="fixed inset-y-0 left-0 z-40 flex w-[260px] -translate-x-full flex-col bg-gradient-to-b from-zamrud to-zamrud-dark text-white shadow-xl transition-transform duration-200 ease-in-out lg:translate-x-0">
    {{-- Brand Identitas Sekolah --}}
    <div class="flex h-16 shrink-0 items-center justify-between border-b border-white/10 px-5">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-emas/40 bg-emas/15 text-emas shadow-inner">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4.5 6.75v5.625c0 4.56 3.195 8.816 7.5 9.875 4.305-1.059 7.5-5.315 7.5-9.875V6.75L12 3Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="m9.5 12.25 1.75 1.75 3.5-3.75" />
                </svg>
            </div>
            <div class="min-w-0">
                <p class="truncate text-base font-bold tracking-tight text-white">Disiplinku</p>
                <p class="truncate text-[11px] font-medium text-emas-light/90">
                    {{ $pengaturanSekolah?->nama_sekolah ?? 'SMP Negeri 2 Sungai Apit' }}
                </p>
            </div>
        </a>

        <button type="button" data-sidebar-close class="rounded-lg p-1.5 text-emerald-100/80 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Tutup navigasi">
            <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
            </svg>
        </button>
    </div>

    {{-- Label Peran Aktif di Sidebar --}}
    <div class="border-b border-white/10 bg-black/15 px-5 py-3">
        <p class="text-[10px] font-semibold tracking-wider text-emerald-200/75 uppercase">Mode Peran Aktif</p>
        <div class="mt-1 flex items-center gap-2">
            <span class="inline-block h-2 w-2 rounded-full bg-emas"></span>
            <p class="truncate text-xs font-semibold text-emas-light">{{ \App\Models\User::labelForRole($activeRole) }}</p>
        </div>
    </div>

    {{-- Navigasi Dinamis Sesuai active_role --}}
    <nav class="sidebar-scroll flex-1 space-y-6 overflow-y-auto px-3 py-4" aria-label="Navigasi Utama">
        @foreach ($grupNavigasi as $grup)
            <div>
                <p class=" mb-2 px-3 text-[11px] font-semibold tracking-wider text-emerald-200/70 uppercase">
                    {{ $grup['group'] }}
                </p>
                <ul class="space-y-1">
                    @foreach ($grup['items'] as $item)
                        @php
                            $routeTersedia = \Illuminate\Support\Facades\Route::has($item['route']);
                            $sedangAktif = $routeTersedia && request()->routeIs($item['active']);
                            $targetUrl = $routeTersedia ? route($item['route']) : '#';
                        @endphp
                        <li>
                            @if ($routeTersedia)
                                <a href="{{ $targetUrl }}"
                                   class="group flex items-center gap-3 rounded-r-lg px-3 py-2.5 text-sm transition {{ $sedangAktif ? 'border-l-4 border-emas bg-white/12 font-semibold text-white shadow-xs' : 'border-l-4 border-transparent text-emerald-100/85 hover:border-emas/50 hover:bg-white/8 hover:text-white' }}">
                                    <span class="{{ $sedangAktif ? 'text-emas' : 'text-emerald-200/80 group-hover:text-emas-light' }}">
                                        @include('layouts.partials.nav-icon', ['name' => $item['icon']])
                                    </span>
                                    <span class="truncate">{{ $item['label'] }}</span>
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
                Akun Pengguna
            </p>
            <ul class="space-y-1">
                @php
                    $profilAktif = request()->routeIs('profil.*');
                @endphp
                <li>
                    <a href="{{ route('profil.edit') }}"
                       class="group flex items-center gap-3 rounded-r-lg px-3 py-2.5 text-sm transition {{ $profilAktif ? 'border-l-4 border-emas bg-white/12 font-semibold text-white shadow-xs' : 'border-l-4 border-transparent text-emerald-100/85 hover:border-emas/50 hover:bg-white/8 hover:text-white' }}">
                        <span class="{{ $profilAktif ? 'text-emas' : 'text-emerald-200/80 group-hover:text-emas-light' }}">
                            @include('layouts.partials.nav-icon', ['name' => 'user'])
                        </span>
                        <span class="truncate">Profil &amp; Ubah Sandi</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    {{-- Footer Identitas Instansi --}}
    <div class="border-t border-white/10 bg-black/20 px-5 py-3.5 text-[11px] text-emerald-100/75">
        <p class="font-semibold text-emas-light">NPSN {{ $pengaturanSekolah?->npsn ?? '10403473' }}</p>
        <p class="mt-0.5 truncate">{{ $pengaturanSekolah?->kecamatan ? 'Kec. '.$pengaturanSekolah->kecamatan.', '.$pengaturanSekolah->kabupaten_kota : 'Kec. Sungai Apit, Kab. Siak' }}</p>
    </div>
</aside>
