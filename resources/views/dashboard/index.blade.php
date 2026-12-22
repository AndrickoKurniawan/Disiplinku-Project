@extends('layouts.app')

@section('title', $judulHalaman)
@section('page_title', $judulHalaman)

@section('breadcrumb')
    <span>Beranda</span>
    <span>/</span>
    <span class="font-medium text-disiplin-aksi">{{ $judulHalaman }}</span>
@endsection

@section('content')
    @php
        /** @var \App\Models\User $authUser */
        $authUser = auth()->user();
        $batasHadirMin = $batasParameter['batas_hadir_min'] ?? 75;
        $batasPoinMaks = $batasParameter['poin_maksimal'] ?? 125;

        $isAdminMurni = $isAdminMurni ?? ($authUser->hasRole('admin') && ! $authUser->hasAnyRole(['bk', 'wali_kelas', 'guru_mapel', 'kepala_sekolah']));
        $isGuruMapelMurni = $isGuruMapelMurni ?? ($authUser->hasRole('guru_mapel') && ! $authUser->hasAnyRole(['admin', 'bk', 'wali_kelas', 'kepala_sekolah']));
        $tampilkanPeringatanDini = $tampilkanPeringatanDini ?? $authUser->hasRole('bk');
        $punyaAksesPembinaan = $authUser->hasAnyRole(['bk', 'kepala_sekolah', 'wali_kelas']);
        $bisaTerbitkanSurat = $authUser->hasAnyRole(['bk', 'wali_kelas']);
        $prefixSurat = $authUser->hasRole('bk') ? 'bk' : ($authUser->hasRole('wali_kelas') ? 'wali-kelas' : null);

        $statKasus = $ringkasanKasusSp['kasus'] ?? [
            'total' => 0,
            'baru' => 0,
            'diproses' => 0,
            'selesai' => 0,
            'ringan' => 0,
            'sedang' => 0,
            'berat' => 0,
            'do' => 0,
        ];
        $statSp = $ringkasanKasusSp['sp'] ?? [
            'total' => 0,
            'sp1' => 0,
            'sp2' => 0,
            'sp3' => 0,
            'jalur_alfa' => 0,
            'jalur_poin' => 0,
            'diterbitkan' => 0,
            'diserahkan' => 0,
            'ditandatangani' => 0,
            'antrean_alfa' => 0,
            'antrean_poin' => 0,
        ];
        $statPanggilan = $ringkasanKasusSp['panggilan'] ?? [
            'total' => 0,
            'diterbitkan' => 0,
            'hadir' => 0,
            'tidak_hadir' => 0,
            'dijadwalkan_ulang' => 0,
        ];

        $totalKasus = max(0, (int) $statKasus['total']);
        $persenBaru = $totalKasus > 0 ? round(($statKasus['baru'] / $totalKasus) * 100) : 0;
        $persenDiproses = $totalKasus > 0 ? round(($statKasus['diproses'] / $totalKasus) * 100) : 0;
        $persenSelesai = $totalKasus > 0 ? max(0, 100 - $persenBaru - $persenDiproses) : 0;

        $antreanAlfa = (int) $statSp['antrean_alfa'];
        $antreanPoin = (int) $statSp['antrean_poin'];
        $totalAntreanSp = $antreanAlfa + $antreanPoin;
        $totalPanggilanTertunda = (int) $statPanggilan['diterbitkan']
            + (int) $statPanggilan['tidak_hadir']
            + (int) $statPanggilan['dijadwalkan_ulang'];
        $jumlahPeringatanHadir = (int) ($peringatanKehadiran['total_baris'] ?? 0);
        $jumlahSiswaHadirRendah = (int) ($peringatanKehadiran['total_siswa_unik'] ?? 0);
        $jumlahPeringatanPoin = count($peringatanPoin['daftar'] ?? []);
        $jumlahPoinTinggi = (int) ($peringatanPoin['total_mendekati'] ?? 0);

        // Ringkasan item mendesak untuk Banner Peringatan Atas (khusus Guru BK)
        $daftarIsuMendesak = [];
        if ($tampilkanPeringatanDini) {
            if ($jumlahSiswaHadirRendah > 0) {
                $daftarIsuMendesak[] = $jumlahSiswaHadirRendah . ' Siswa Kritis Kehadiran (< ' . $batasHadirMin . '%)';
            }
            if ($antreanAlfa > 0) {
                $daftarIsuMendesak[] = $antreanAlfa . ' Wajib Terbit SP Jalur Alfa';
            }
            if ($antreanPoin > 0) {
                $daftarIsuMendesak[] = $antreanPoin . ' Mencapai Ambang SP/Sanksi Poin';
            } elseif ($jumlahPoinTinggi > 0) {
                $daftarIsuMendesak[] = $jumlahPoinTinggi . ' Siswa Poin Tinggi (>= 75)';
            }
            if ($totalPanggilanTertunda > 0) {
                $daftarIsuMendesak[] = $totalPanggilanTertunda . ' Panggilan Ortu Menunggu/Tidak Hadir';
            }
        }

        $adaIsuMendesak = count($daftarIsuMendesak) > 0;
        $adaPeringatanDini = $jumlahPeringatanHadir > 0 || $jumlahPeringatanPoin > 0;
        $tabAwalPeringatan = ($jumlahPeringatanHadir === 0 && $jumlahPeringatanPoin > 0) ? 'poin' : 'kehadiran';

        // Tautan tombol aksi utama pada Banner Peringatan Atas (Guru BK)
        $aksiBannerUrl = '#pusat-peringatan-dini';
        $aksiBannerLabel = 'Lihat Peringatan Dini →';
        if ($tampilkanPeringatanDini && $bisaTerbitkanSurat && $prefixSurat) {
            if ($antreanAlfa > 0 && \Illuminate\Support\Facades\Route::has($prefixSurat . '.surat-peringatan.index')) {
                $aksiBannerUrl = route($prefixSurat . '.surat-peringatan.index', ['tab' => 'alfa']);
                $aksiBannerLabel = 'Tindak Lanjuti SP Alfa →';
            } elseif ($antreanPoin > 0 && \Illuminate\Support\Facades\Route::has($prefixSurat . '.surat-peringatan.index')) {
                $aksiBannerUrl = route($prefixSurat . '.surat-peringatan.index', ['tab' => 'poin']);
                $aksiBannerLabel = 'Tindak Lanjuti SP Poin →';
            } elseif ($totalPanggilanTertunda > 0 && \Illuminate\Support\Facades\Route::has($prefixSurat . '.surat-panggilan.index')) {
                $aksiBannerUrl = route($prefixSurat . '.surat-panggilan.index');
                $aksiBannerLabel = 'Cek Panggilan Ortu →';
            } elseif (\Illuminate\Support\Facades\Route::has($prefixSurat . '.monitoring.index')) {
                $aksiBannerUrl = route($prefixSurat . '.monitoring.index');
                $aksiBannerLabel = 'Lihat Monitoring Kehadiran →';
            }
        }
    @endphp

    <div class="space-y-4">
        {{-- 1. Strip Sambutan Ringkas --}}
        <div class="relative overflow-hidden rounded-2xl border border-disiplin-biru/20 bg-gradient-to-r from-disiplin-biru to-disiplin-gelap px-5 py-3 text-white shadow-xs">
            <div class="pointer-events-none absolute -top-12 -right-12 h-36 w-36 rounded-full bg-emas/15 blur-2xl"></div>

            <div class="relative z-10 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('profil.edit') }}" class="shrink-0">
                        <img src="{{ $authUser->avatar_url }}"
                             alt="Foto profil {{ $authUser->nama_lengkap }}"
                             class="h-10 w-10 rounded-full border-2 border-emas/70 bg-zamrud object-cover shadow-xs">
                    </a>
                    <div class="flex flex-wrap items-center gap-2.5">
                        <h2 class="text-base font-bold tracking-tight text-white sm:text-lg">
                            Selamat bertugas, {{ $authUser->nama_lengkap }}
                        </h2>
                        <div class="inline-flex flex-wrap items-center gap-1.5">
                            @foreach (($daftarPeran ?? $authUser->availableRoles()) as $kodePeranBadge)
                                <span class="inline-flex items-center rounded-full bg-emas px-2.5 py-0.5 text-[11px] font-bold text-emas-teks">
                                    {{ \App\Models\User::labelForRole($kodePeranBadge) }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    @if ($authUser->hasRole('kepala_sekolah') && $daftarSemester->isNotEmpty())
                        <form method="GET" action="{{ url()->current() }}" class="flex items-center gap-1.5 rounded-xl border border-disiplin-terang/30 bg-disiplin-gelap/70 px-2.5 py-1.5">
                            <label for="filter_semester_kepsek" class="text-[11px] font-semibold text-emas-muda">Periode:</label>
                            <select id="filter_semester_kepsek"
                                    name="semester_id"
                                    onchange="this.form.submit()"
                                    class="rounded-md bg-disiplin-gelap px-1.5 py-0.5 text-xs font-semibold text-white focus:outline-none">
                                @foreach ($daftarSemester as $sem)
                                    <option value="{{ $sem->id }}" @selected($semesterAktif?->id === $sem->id)>
                                        {{ $sem->tahun_ajaran }} - {{ ucfirst($sem->semester) }}{{ $sem->aktif ? ' (Aktif)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif

                    @if ($isAdminMurni && \Illuminate\Support\Facades\Route::has('admin.pengaturan.index'))
                        <a href="{{ route('admin.pengaturan.index') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-sky-100 px-3.5 py-2 text-xs font-bold text-disiplin-biru ring-1 ring-sky-200/80 shadow-xs transition hover:bg-sky-200">
                            <span>Pengaturan Sekolah</span>
                        </a>
                    @elseif (($isGuruMapelMurni || ($prefixRute === 'wali-kelas' && $authUser->hasRole('guru_mapel'))) && \Illuminate\Support\Facades\Route::has('guru-mapel.absensi.index'))
                        <a href="{{ route('guru-mapel.absensi.index') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-sky-100 px-3.5 py-2 text-xs font-bold text-disiplin-biru ring-1 ring-sky-200/80 shadow-xs transition hover:bg-sky-200">
                            <span>Input Absensi</span>
                        </a>
                    @elseif ($punyaAksesPembinaan && \Illuminate\Support\Facades\Route::has($prefixRute.'.laporan.index'))
                        <a href="{{ route($prefixRute.'.laporan.index') }}"
                        class="inline-flex items-center gap-1.5 rounded-xl bg-sky-100 px-3.5 py-2 text-xs font-bold text-disiplin-biru ring-1 ring-sky-200/80 shadow-xs transition hover:bg-sky-200">
                            <span>Laporan & Export</span>
                        </a>
                    @endif
                </div>
            </div>
        </div>

        {{-- 1B. Banner Peringatan Mendesak (Khusus Guru BK) --}}
        @if ($adaIsuMendesak)
            <div class="relative overflow-hidden rounded-2xl border border-red-700 bg-gradient-to-r from-red-600 via-red-600 to-rose-700 px-4 py-3.5 text-white shadow-md sm:px-5">
                <div class="flex flex-col justify-between gap-3 md:flex-row md:items-center">
                    <div class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/25">
                            <svg class="h-5 w-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                            </svg>
                        </span>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 text-xs font-extrabold tracking-wider uppercase text-rose-100">
                                    <span class="h-2 w-2 animate-pulse rounded-full bg-white"></span>
                                    Perhatian Segera
                                </span>
                            </div>
                            <p class="mt-0.5 text-sm font-bold leading-snug text-white">
                                {{ implode('  •  ', $daftarIsuMendesak) }}
                            </p>
                        </div>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <a href="{{ $aksiBannerUrl }}"
                           class="inline-flex items-center justify-center rounded-xl bg-white px-4 py-2 text-xs font-extrabold text-red-700 shadow-xs transition hover:bg-rose-50">
                            {{ $aksiBannerLabel }}
                        </a>
                    </div>
                </div>
            </div>
        @endif

        {{-- 2. Kartu Ringkasan KPI --}}
        <div class="grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($kartuStatistik as $kartu)
                @php
                    $prioritas = $kartu['prioritas'] ?? 'normal';
                    $urlKartu = $kartu['url'] ?? null;
                    $ctaKartu = $kartu['cta'] ?? null;

                    $kelasKartu = match ($prioritas) {
                        'kritis' => 'border-red-700 bg-gradient-to-br from-red-600 to-red-700 text-white shadow-md hover:from-red-700 hover:to-rose-800',
                        'bahaya' => 'border-red-200 border-l-4 border-l-red-600 bg-rose-50/80 shadow-xs hover:border-red-300',
                        'peringatan' => 'border-amber-200 border-l-4 border-l-amber-500 bg-amber-50/75 shadow-xs hover:border-amber-300',
                        default => 'border-disiplin-garis bg-white shadow-xs hover:border-disiplin-aksi/40',
                    };

                    $kelasLabel = match ($prioritas) {
                        'kritis' => 'text-rose-100',
                        'bahaya' => 'text-red-800',
                        'peringatan' => 'text-amber-900',
                        default => 'text-disiplin-subteks',
                    };

                    $kelasNilai = match ($prioritas) {
                        'kritis' => 'text-white',
                        'bahaya' => 'text-red-700',
                        'peringatan' => 'text-amber-800',
                        default => 'text-disiplin-teks',
                    };

                    $kelasKet = match ($prioritas) {
                        'kritis' => 'text-rose-100/95',
                        'bahaya' => 'text-red-700/85',
                        'peringatan' => 'text-amber-800/85',
                        default => 'text-disiplin-subteks',
                    };

                    $kelasCta = match ($prioritas) {
                        'kritis' => 'text-white underline decoration-white/70 underline-offset-4 hover:text-rose-100',
                        'bahaya' => 'text-red-700 hover:text-red-900',
                        'peringatan' => 'text-amber-800 hover:text-amber-950',
                        default => 'text-disiplin-aksi hover:underline',
                    };
                @endphp

                <div class="flex flex-col justify-between rounded-xl border px-4 py-3.5 transition {{ $kelasKartu }}">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <p class="text-[11px] font-bold tracking-wide uppercase {{ $kelasLabel }}">
                                {{ $kartu['label'] }}
                            </p>
                            @if ($prioritas === 'kritis')
                                <svg class="h-4 w-4 shrink-0 text-rose-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                                </svg>
                            @elseif ($prioritas === 'bahaya')
                                <span class="mt-0.5 h-2.5 w-2.5 shrink-0 rounded-full bg-red-600"></span>
                            @endif
                        </div>

                        <p class="mt-1.5 font-mono text-2xl font-extrabold tracking-tight {{ $kelasNilai }}">
                            {{ $kartu['nilai'] }}
                        </p>
                        <p class="mt-0.5 truncate text-xs font-medium {{ $kelasKet }}" title="{{ $kartu['keterangan'] }}">
                            {{ $kartu['keterangan'] }}
                        </p>
                    </div>

                    @if ($urlKartu && $ctaKartu)
                        <div class="mt-2.5 pt-1">
                            <a href="{{ $urlKartu }}" class="inline-flex items-center text-xs font-bold transition {{ $kelasCta }}">
                                {{ $ctaKartu }}
                            </a>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>

        @if ($isAdminMurni)
            {{-- AREA KHUSUS ADMINISTRATOR MURNI: Log Aktivitas & Pintasan Data Master --}}
            @php
                $pintasanAdmin = [
                    ['label' => 'Tahun Ajaran & Semester', 'ket' => 'Aktifkan semester berjalan', 'route' => 'admin.semester.index'],
                    ['label' => 'Data Siswa', 'ket' => 'Kelola data & impor siswa', 'route' => 'admin.siswa.index'],
                    ['label' => 'Data Guru', 'ket' => 'Biodata pendidik & NIP', 'route' => 'admin.guru.index'],
                    ['label' => 'Akun & Peran Pengguna', 'ket' => 'Hak akses login pengguna', 'route' => 'admin.users.index'],
                    ['label' => 'Kelas & Rombel', 'ket' => 'Rombel & wali kelas', 'route' => 'admin.kelas.index'],
                    ['label' => 'Penugasan Pengampu', 'ket' => 'Relasi guru, mapel & kelas', 'route' => 'admin.pengampu.index'],
                    ['label' => 'Pasal Tata Tertib', 'ket' => 'Bobot poin & kategori', 'route' => 'admin.jenis-pelanggaran.index'],
                    ['label' => 'Aturan SP & Sanksi', 'ket' => 'Ambang Alfa & jenjang poin', 'route' => 'admin.aturan-sanksi.index'],
                ];
            @endphp

            <div class="grid gap-4 lg:grid-cols-12">
                {{-- Kolom Kiri: Riwayat Aktivitas Sistem Terbaru --}}
                <div class="lg:col-span-7 overflow-hidden rounded-xl border border-disiplin-garis bg-white shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-disiplin-garis/70 px-4 py-3">
                        <div class="border-l-4 border-disiplin-aksi pl-2.5">
                            <h3 class="text-sm font-bold text-disiplin-teks">Riwayat Aktivitas Sistem Terbaru</h3>
                        </div>
                        @if (\Illuminate\Support\Facades\Route::has('admin.log-aktivitas.index'))
                            <a href="{{ route('admin.log-aktivitas.index') }}" class="text-xs font-semibold text-disiplin-aksi hover:underline">
                                Lihat Semua Log →
                            </a>
                        @endif
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-disiplin-garis/60 text-xs">
                            <thead class="bg-disiplin-input text-left font-semibold tracking-wider text-disiplin-subteks uppercase">
                                <tr>
                                    <th class="px-4 py-2.5">Waktu</th>
                                    <th class="px-3 py-2.5">Pengguna</th>
                                    <th class="px-3 py-2.5">Modul</th>
                                    <th class="px-4 py-2.5">Aktivitas</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @forelse ($logTerbaru as $log)
                                    @php
                                        $namaPenggunaLog = $log->user?->nama_lengkap ?: ($log->user?->name ?: 'Sistem');
                                    @endphp
                                    <tr class="hover:bg-disiplin-input/50">
                                        <td class="px-4 py-2.5 font-mono text-[11px] whitespace-nowrap text-disiplin-subteks">
                                            {{ $log->created_at?->format('d/m H:i') ?? '-' }}
                                        </td>
                                        <td class="px-3 py-2.5 font-semibold whitespace-nowrap text-disiplin-teks">
                                            {{ $namaPenggunaLog }}
                                        </td>
                                        <td class="px-3 py-2.5 whitespace-nowrap">
                                            <span class="rounded bg-disiplin-input px-2 py-0.5 font-mono text-[10px] font-semibold text-disiplin-aksi uppercase">
                                                {{ str_replace('_', ' ', (string) ($log->modul ?? '-')) }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-2.5 text-disiplin-subteks">
                                            {{ $log->deskripsi }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-8 text-center text-disiplin-subteks">
                                            Belum ada catatan aktivitas sistem.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                {{-- Kolom Kanan: Status Semester & Pintasan Cepat Data Master --}}
                <div class="lg:col-span-5 space-y-4">
                    <div class="rounded-xl border border-disiplin-garis bg-white p-4 shadow-xs">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <p class="text-[11px] font-semibold tracking-wider text-disiplin-subteks uppercase">Periode Akademik Aktif</p>
                                <p class="mt-1 text-sm font-bold text-disiplin-teks">
                                    @if ($semesterAktif)
                                        Tahun Ajaran {{ $semesterAktif->tahun_ajaran }} &bull; Semester {{ ucfirst($semesterAktif->semester) }}
                                    @else
                                        Belum ada semester aktif
                                    @endif
                                </p>
                            </div>
                            @if (\Illuminate\Support\Facades\Route::has('admin.semester.index'))
                                <a href="{{ route('admin.semester.index') }}"
                                   class="shrink-0 rounded-lg border border-disiplin-garis bg-disiplin-input px-3 py-1.5 text-xs font-semibold text-disiplin-aksi transition hover:border-disiplin-aksi/40">
                                    Kelola
                                </a>
                            @endif
                        </div>
                    </div>

                    <div class="rounded-xl border border-disiplin-garis bg-white shadow-xs">
                        <div class="border-b border-disiplin-garis/70 px-4 py-3">
                            <div class="border-l-4 border-emas pl-2.5">
                                <h3 class="text-sm font-bold text-disiplin-teks">Pintasan Data Master & Pengaturan</h3>
                            </div>
                        </div>
                        <div class="grid gap-2.5 p-4 sm:grid-cols-2">
                            @foreach ($pintasanAdmin as $item)
                                @if (\Illuminate\Support\Facades\Route::has($item['route']))
                                    <a href="{{ route($item['route']) }}"
                                       class="group rounded-xl border border-disiplin-garis bg-disiplin-input/60 px-3.5 py-2.5 transition hover:border-disiplin-aksi/50 hover:bg-white">
                                        <p class="text-xs font-bold text-disiplin-teks group-hover:text-disiplin-aksi">{{ $item['label'] }}</p>
                                        <p class="mt-0.5 text-[11px] text-disiplin-subteks">{{ $item['ket'] }}</p>
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @else
            {{-- 3A. Prioritas Operasional: Guru Mapel --}}
            @if ($authUser->hasRole('guru_mapel'))
                <div class="rounded-xl border border-disiplin-garis bg-white shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-disiplin-garis/70 px-4 py-3">
                        <div class="border-l-4 border-disiplin-aksi pl-2.5">
                            <h3 class="text-sm font-bold text-disiplin-teks">Penugasan Mengajar Semester Aktif</h3>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <x-admin.button :href="route('guru-mapel.absensi.index')" size="sm">Input Absensi</x-admin.button>
                            <x-admin.button :href="route('guru-mapel.rekap.index')" variant="secondary" size="sm">Rekap Kehadiran</x-admin.button>
                            <x-admin.button :href="route('guru-mapel.rekap.matriks')" variant="secondary" size="sm">Matriks Bulanan</x-admin.button>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-disiplin-garis/60 text-xs">
                            <thead class="bg-disiplin-input text-left font-semibold tracking-wider text-disiplin-subteks uppercase">
                                <tr>
                                    <th class="px-4 py-2.5">Kelas</th>
                                    <th class="px-4 py-2.5">Mata Pelajaran</th>
                                    <th class="px-4 py-2.5">Beban</th>
                                    <th class="px-4 py-2.5">Pertemuan</th>
                                    <th class="px-4 py-2.5 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @forelse ($daftarPengampu as $pengampu)
                                    <tr class="hover:bg-disiplin-input/50">
                                        <td class="px-4 py-2.5 font-semibold text-disiplin-teks">{{ $pengampu->kelas?->nama_kelas ?? '-' }}</td>
                                        <td class="px-4 py-2.5 text-disiplin-teks">
                                            <span class="font-medium">{{ $pengampu->mapel?->nama_mapel ?? '-' }}</span>
                                            <span class="ml-1 rounded bg-disiplin-input px-1.5 py-0.5 font-mono text-[10px] text-disiplin-subteks">{{ $pengampu->mapel?->kode_mapel }}</span>
                                        </td>
                                        <td class="px-4 py-2.5 text-disiplin-subteks">{{ $pengampu->jam_per_minggu }} JP</td>
                                        <td class="px-4 py-2.5">
                                            <span class="inline-flex items-center rounded-full bg-status-info-bg px-2 py-0.5 font-mono text-[11px] font-semibold text-status-info-teks">
                                                {{ $pengampu->pertemuan_count }} Sesi
                                            </span>
                                        </td>
                                        <td class="px-4 py-2.5 text-right">
                                            <a href="{{ route('guru-mapel.absensi.create', $pengampu) }}" class="font-semibold text-disiplin-aksi hover:underline">+ Sesi Baru</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-6 text-center text-disiplin-subteks">
                                            Belum ada penugasan pengampu mata pelajaran pada semester aktif.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            {{-- 3B. Prioritas Operasional: Wali Kelas --}}
            @if ($authUser->hasRole('wali_kelas'))
                <div class="rounded-xl border border-disiplin-garis bg-white shadow-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-disiplin-garis/70 px-4 py-3">
                        <div class="border-l-4 border-emas pl-2.5">
                            <h3 class="text-sm font-bold text-disiplin-teks">Kelas Binaan Perwalian</h3>
                        </div>
                        <div class="flex gap-2">
                            <x-admin.button :href="route('wali-kelas.monitoring.index')" variant="secondary" size="sm">Monitoring Mapel</x-admin.button>
                            <x-admin.button :href="route('wali-kelas.monitoring-poin.index')" size="sm">Monitoring Poin</x-admin.button>
                        </div>
                    </div>
                    <div class="p-4">
                        @if ($kelasBinaan->isNotEmpty())
                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ($kelasBinaan as $kelas)
                                    <div class="flex items-center justify-between rounded-xl border border-disiplin-garis bg-disiplin-input px-3.5 py-2.5">
                                        <div>
                                            <span class="inline-block rounded-md bg-disiplin-aksi px-2 py-0.5 text-xs font-bold text-emas-muda">
                                                Kelas {{ $kelas->nama_kelas }}
                                            </span>
                                            <p class="mt-1 text-[11px] text-disiplin-subteks">Tingkat {{ $kelas->tingkat }} &bull; {{ $kelas->tahun_ajaran }}</p>
                                        </div>
                                        <div class="text-right">
                                            <p class="font-mono text-base font-extrabold text-disiplin-teks">{{ $kelas->siswa_aktif_count }}</p>
                                            <p class="text-[11px] text-disiplin-subteks">Siswa Aktif</p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-center text-xs text-disiplin-subteks">Akun Anda belum ditugaskan sebagai Wali Kelas pada tahun ajaran berjalan.</p>
                        @endif
                    </div>
                </div>
            @endif

            {{-- 4. Area Inti: Pusat Peringatan Dini (Khusus Guru BK) + Ringkasan Pembinaan --}}
            @if ($tampilkanPeringatanDini || $punyaAksesPembinaan)
                <div id="pusat-peringatan-dini" class="{{ ($tampilkanPeringatanDini && $punyaAksesPembinaan) ? 'grid gap-4 lg:grid-cols-12' : '' }}">
                    {{-- Kolom Kiri: Pusat Peringatan Dini (Hanya Guru BK) --}}
                    @if ($tampilkanPeringatanDini)
                        <div class="{{ $punyaAksesPembinaan ? 'lg:col-span-7' : '' }} overflow-hidden rounded-xl border bg-white shadow-xs {{ $adaPeringatanDini ? 'border-red-200 ring-1 ring-red-100' : 'border-disiplin-garis' }}" data-tab-group data-tab-style="{{ $adaPeringatanDini ? 'urgent' : 'default' }}">
                            <div class="flex flex-wrap items-center justify-between gap-2.5 border-b px-4 py-3 {{ $adaPeringatanDini ? 'border-red-200/80 bg-rose-50/80' : 'border-disiplin-garis/70 bg-white' }}">
                                <div class="flex items-center gap-2">
                                    @if ($adaPeringatanDini)
                                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-red-600 text-[11px] font-extrabold text-white">!</span>
                                        <h3 class="text-sm font-extrabold text-red-800">Pusat Peringatan Dini</h3>
                                    @else
                                        <div class="border-l-4 border-emas pl-2.5">
                                            <h3 class="text-sm font-bold text-disiplin-teks">Pusat Peringatan Dini</h3>
                                        </div>
                                    @endif
                                </div>

                                <div class="inline-flex rounded-lg border p-0.5 {{ $adaPeringatanDini ? 'border-red-200 bg-white/90' : 'border-disiplin-garis bg-disiplin-input' }}" role="tablist">
                                    <button type="button"
                                            role="tab"
                                            aria-selected="{{ $tabAwalPeringatan === 'kehadiran' ? 'true' : 'false' }}"
                                            data-tab-btn="kehadiran"
                                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-md px-2.5 py-1 text-xs transition {{ $tabAwalPeringatan === 'kehadiran' ? ($adaPeringatanDini ? 'bg-red-600 font-bold text-white shadow-xs' : 'bg-white font-bold text-disiplin-aksi shadow-xs') : 'font-semibold text-disiplin-subteks hover:text-disiplin-teks' }}">
                                        <span>Hadir &lt; {{ $batasHadirMin }}%</span>
                                        <span data-tab-badge class="rounded-full px-1.5 py-0.5 font-mono text-[10px] font-bold {{ $tabAwalPeringatan === 'kehadiran' && $adaPeringatanDini ? 'bg-white/20 text-white' : ($jumlahPeringatanHadir > 0 ? 'bg-red-100 text-red-700' : 'bg-slate-200 text-slate-600') }}">
                                            {{ $jumlahPeringatanHadir }}
                                        </span>
                                    </button>
                                    <button type="button"
                                            role="tab"
                                            aria-selected="{{ $tabAwalPeringatan === 'poin' ? 'true' : 'false' }}"
                                            data-tab-btn="poin"
                                            class="inline-flex cursor-pointer items-center gap-1.5 rounded-md px-2.5 py-1 text-xs transition {{ $tabAwalPeringatan === 'poin' ? ($adaPeringatanDini ? 'bg-red-600 font-bold text-white shadow-xs' : 'bg-white font-bold text-disiplin-aksi shadow-xs') : 'font-semibold text-disiplin-subteks hover:text-disiplin-teks' }}">
                                        <span>Poin</span>
                                        <span data-tab-badge class="rounded-full px-1.5 py-0.5 font-mono text-[10px] font-bold {{ $tabAwalPeringatan === 'poin' && $adaPeringatanDini ? 'bg-white/20 text-white' : ($jumlahPeringatanPoin > 0 ? 'bg-amber-100 text-amber-800' : 'bg-slate-200 text-slate-600') }}">
                                            {{ $jumlahPeringatanPoin }}
                                        </span>
                                    </button>
                                </div>
                            </div>

                            {{-- Tab 1: Kehadiran / Alfa --}}
                            <div data-tab-panel="kehadiran" class="{{ $tabAwalPeringatan === 'kehadiran' ? '' : 'hidden' }} overflow-x-auto">
                                <table class="min-w-full divide-y divide-red-100 text-xs">
                                    <thead class="bg-slate-50 text-left font-semibold tracking-wider text-disiplin-subteks uppercase">
                                        <tr>
                                            <th class="px-4 py-2.5">Siswa & Kelas</th>
                                            <th class="px-4 py-2.5">Mapel</th>
                                            <th class="px-3 py-2.5 text-center">Alfa / S-I</th>
                                            <th class="px-3 py-2.5 text-center">Hadir</th>
                                            @if ($bisaTerbitkanSurat && $prefixSurat && \Illuminate\Support\Facades\Route::has($prefixSurat . '.surat-peringatan.create'))
                                                <th class="px-4 py-2.5 text-right">Tindakan</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-red-100/80 bg-white">
                                        @forelse ($peringatanKehadiran['daftar'] as $item)
                                            @php
                                                $isKritisHadir = ((float) $item->persentase_hadir < 60) || ((int) $item->total_alfa >= 3);
                                                $paramSpAlfa = array_filter([
                                                    'jalur' => 'alfa',
                                                    'semester_id' => data_get($item, 'semester_id', $semesterAktif?->id),
                                                    'siswa_id' => data_get($item, 'siswa_id'),
                                                    'mapel_id' => data_get($item, 'mapel_id'),
                                                ], fn ($v) => $v !== null && $v !== '');
                                            @endphp
                                            <tr class="transition {{ $isKritisHadir ? 'border-l-4 border-l-red-600 bg-rose-50/70 hover:bg-rose-50' : 'border-l-4 border-l-amber-400 bg-amber-50/35 hover:bg-amber-50/60' }}">
                                                <td class="px-4 py-2.5">
                                                    <p class="font-bold text-disiplin-teks">{{ $item->nama_siswa }}</p>
                                                    <p class="text-[11px] text-disiplin-subteks">
                                                        <span class="font-mono">{{ $item->nis }}</span> &bull; {{ $item->nama_kelas }}
                                                    </p>
                                                </td>
                                                <td class="px-4 py-2.5">
                                                    <p class="font-semibold text-disiplin-teks">{{ $item->nama_mapel }}</p>
                                                    <p class="text-[11px] text-disiplin-subteks">{{ $item->total_hadir }}/{{ $item->total_pertemuan }} sesi</p>
                                                </td>
                                                <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                                    @if ((int) $item->total_alfa > 0)
                                                        <span class="inline-flex items-center rounded-full bg-red-600 px-2.5 py-0.5 font-mono text-[11px] font-extrabold text-white shadow-xs">
                                                            {{ $item->total_alfa }} Alfa
                                                        </span>
                                                        @if ((int) $item->total_sakit > 0 || (int) $item->total_izin > 0)
                                                            <p class="mt-0.5 font-mono text-[10px] text-disiplin-subteks">
                                                                S:{{ $item->total_sakit }} I:{{ $item->total_izin }}
                                                            </p>
                                                        @endif
                                                    @else
                                                        <span class="font-mono text-[11px] text-disiplin-subteks">
                                                            S:{{ $item->total_sakit }} / I:{{ $item->total_izin }}
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 font-mono text-[11px] font-extrabold {{ (float) $item->persentase_hadir < 60 ? 'bg-red-700 text-white' : 'bg-amber-500 text-white' }}">
                                                        {{ number_format((float) $item->persentase_hadir, 1) }}%
                                                    </span>
                                                </td>
                                                @if ($bisaTerbitkanSurat && $prefixSurat && \Illuminate\Support\Facades\Route::has($prefixSurat . '.surat-peringatan.create'))
                                                    <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                                        <a href="{{ route($prefixSurat . '.surat-peringatan.create', $paramSpAlfa) }}"
                                                           class="inline-flex items-center rounded-lg bg-red-600 px-2.5 py-1.5 text-[11px] font-bold text-white shadow-xs transition hover:bg-red-700">
                                                            Terbitkan SP
                                                        </a>
                                                    </td>
                                                @endif
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ $bisaTerbitkanSurat ? 5 : 4 }}" class="px-4 py-7 text-center text-disiplin-subteks">
                                                    Semua siswa di atas batas minimum kehadiran ({{ $batasHadirMin }}%).
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>

                            {{-- Tab 2: Akumulasi Poin & Ambang SP/Panggilan --}}
                            <div data-tab-panel="poin" class="{{ $tabAwalPeringatan === 'poin' ? '' : 'hidden' }} overflow-x-auto">
                                <table class="min-w-full divide-y divide-red-100 text-xs">
                                    <thead class="bg-slate-50 text-left font-semibold tracking-wider text-disiplin-subteks uppercase">
                                        <tr>
                                            <th class="px-4 py-2.5">Siswa & Kelas</th>
                                            <th class="w-40 px-3 py-2.5">Poin (Maks {{ $batasPoinMaks }})</th>
                                            <th class="px-3 py-2.5 text-center">Status</th>
                                            @if ($bisaTerbitkanSurat && $prefixSurat && \Illuminate\Support\Facades\Route::has($prefixSurat . '.surat-peringatan.create'))
                                                <th class="px-4 py-2.5 text-right">Tindakan</th>
                                            @endif
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 bg-white">
                                        @forelse ($peringatanPoin['daftar'] as $poin)
                                            @php
                                                $persenPoin = $batasPoinMaks > 0 ? min(100, round(($poin->total_poin / $batasPoinMaks) * 100)) : 0;
                                                $kelasBarisPoin = match ($poin->kategori_status) {
                                                    'kritis' => 'border-l-4 border-l-red-600 bg-rose-50/80 hover:bg-rose-50',
                                                    'sp1' => 'border-l-4 border-l-orange-500 bg-orange-50/70 hover:bg-orange-50',
                                                    'perhatian' => 'border-l-4 border-l-amber-400 bg-amber-50/40 hover:bg-amber-50/70',
                                                    default => 'hover:bg-disiplin-input/60',
                                                };
                                                $warnaBar = match ($poin->kategori_status) {
                                                    'kritis' => 'bg-red-600',
                                                    'sp1' => 'bg-orange-500',
                                                    'perhatian' => 'bg-amber-500',
                                                    default => 'bg-disiplin-aksi',
                                                };
                                                $kelasBadge = match ($poin->kategori_status) {
                                                    'kritis' => 'bg-red-600 text-white',
                                                    'sp1' => 'bg-orange-600 text-white',
                                                    'perhatian' => 'bg-amber-100 text-amber-900',
                                                    default => 'bg-status-info-bg text-status-info-teks',
                                                };
                                                $labelKategori = match ($poin->kategori_status) {
                                                    'kritis' => 'Kritis / SP Lanjut',
                                                    'sp1' => 'Wajib SP 1',
                                                    'perhatian' => 'Perhatian',
                                                    default => 'Aman',
                                                };
                                                $wajibTindakanPoin = in_array($poin->kategori_status, ['kritis', 'sp1'], true);
                                                $siswaIdPoin = data_get($poin, 'siswa_id');
                                                $paramSpPoin = array_filter([
                                                    'jalur' => 'poin',
                                                    'tahun_ajaran' => data_get($poin, 'tahun_ajaran', $semesterAktif?->tahun_ajaran),
                                                    'siswa_id' => $siswaIdPoin,
                                                ], fn ($v) => $v !== null && $v !== '');
                                                $paramPanggilan = array_filter([
                                                    'siswa_id' => $siswaIdPoin,
                                                ], fn ($v) => $v !== null && $v !== '');
                                            @endphp
                                            <tr class="transition {{ $kelasBarisPoin }}">
                                                <td class="px-4 py-2.5">
                                                    <p class="font-bold text-disiplin-teks">{{ $poin->nama_siswa }}</p>
                                                    <p class="text-[11px] text-disiplin-subteks">
                                                        {{ $poin->nama_kelas }} &bull; {{ $poin->jumlah_kasus }} kasus &bull; Sisa {{ $poin->sisa_poin }} poin
                                                    </p>
                                                </td>
                                                <td class="px-3 py-2.5">
                                                    <div class="flex items-center justify-between font-mono text-[11px] font-bold">
                                                        <span class="{{ $wajibTindakanPoin ? 'text-red-700' : 'text-disiplin-teks' }}">{{ $poin->total_poin }}/{{ $batasPoinMaks }}</span>
                                                        <span class="text-disiplin-subteks">{{ $persenPoin }}%</span>
                                                    </div>
                                                    <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-slate-200/80">
                                                        <div class="h-full rounded-full {{ $warnaBar }}" style="width: {{ $persenPoin }}%"></div>
                                                    </div>
                                                </td>
                                                <td class="px-3 py-2.5 text-center whitespace-nowrap">
                                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-extrabold {{ $kelasBadge }}">
                                                        {{ $labelKategori }}
                                                    </span>
                                                </td>
                                                @if ($bisaTerbitkanSurat && $prefixSurat && \Illuminate\Support\Facades\Route::has($prefixSurat . '.surat-peringatan.create'))
                                                    <td class="px-4 py-2.5 text-right whitespace-nowrap">
                                                        <div class="inline-flex items-center justify-end gap-1.5">
                                                            @if ($wajibTindakanPoin)
                                                                <a href="{{ route($prefixSurat . '.surat-peringatan.create', $paramSpPoin) }}"
                                                                   class="inline-flex items-center rounded-lg bg-red-600 px-2.5 py-1.5 text-[11px] font-bold text-white shadow-xs transition hover:bg-red-700">
                                                                    Terbitkan SP
                                                                </a>
                                                            @endif
                                                            @if (\Illuminate\Support\Facades\Route::has($prefixSurat . '.surat-panggilan.create'))
                                                                <a href="{{ route($prefixSurat . '.surat-panggilan.create', $paramPanggilan) }}"
                                                                   class="inline-flex items-center rounded-lg border border-red-200 bg-white px-2 py-1.5 text-[11px] font-bold text-red-700 transition hover:bg-rose-50">
                                                                    Panggil Ortu
                                                                </a>
                                                            @endif
                                                        </div>
                                                    </td>
                                                @endif
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="{{ $bisaTerbitkanSurat ? 4 : 3 }}" class="px-4 py-7 text-center text-disiplin-subteks">
                                                    Belum ada siswa yang melampaui 30 poin pada tahun ajaran ini.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    {{-- Kolom Kanan (atau Lebar Penuh untuk Non-BK): Ringkasan Pembinaan --}}
                    @if ($punyaAksesPembinaan)
                        <div class="{{ $tampilkanPeringatanDini ? 'lg:col-span-5' : '' }} rounded-xl border border-disiplin-garis bg-white shadow-xs" data-tab-group data-tab-style="default">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-disiplin-garis/70 px-4 py-3">
                                <div class="border-l-4 border-disiplin-aksi pl-2.5">
                                    <h3 class="text-sm font-bold text-disiplin-teks">Ringkasan Pembinaan</h3>
                                </div>

                                <div class="inline-flex rounded-lg border border-disiplin-garis bg-disiplin-input p-0.5" role="tablist">
                                    <button type="button"
                                            role="tab"
                                            aria-selected="true"
                                            data-tab-btn="kasus"
                                            class="cursor-pointer rounded-md bg-white px-2.5 py-1 text-xs font-bold text-disiplin-aksi shadow-xs transition">
                                        Kasus ({{ $statKasus['total'] }})
                                    </button>
                                    <button type="button"
                                            role="tab"
                                            aria-selected="false"
                                            data-tab-btn="sp"
                                            class="inline-flex cursor-pointer items-center gap-1 rounded-md px-2.5 py-1 text-xs font-semibold text-disiplin-subteks transition hover:text-disiplin-teks">
                                        <span>SP & Ortu ({{ $statSp['total'] }})</span>
                                        @if ($tampilkanPeringatanDini && ($totalPanggilanTertunda > 0 || $totalAntreanSp > 0))
                                            <span class="h-1.5 w-1.5 rounded-full bg-red-600"></span>
                                        @endif
                                    </button>
                                </div>
                            </div>

                            {{-- Tab A: Kasus Pelanggaran --}}
                            <div data-tab-panel="kasus" class="p-4">
                                <div class="flex h-2 w-full overflow-hidden rounded-full bg-disiplin-input">
                                    @if ($totalKasus > 0)
                                        @if ($statKasus['baru'] > 0)
                                            <div class="bg-red-600" style="width: {{ $persenBaru }}%" title="Baru: {{ $statKasus['baru'] }}"></div>
                                        @endif
                                        @if ($statKasus['diproses'] > 0)
                                            <div class="bg-emas" style="width: {{ $persenDiproses }}%" title="Diproses: {{ $statKasus['diproses'] }}"></div>
                                        @endif
                                        @if ($statKasus['selesai'] > 0)
                                            <div class="bg-disiplin-aksi" style="width: {{ $persenSelesai }}%" title="Selesai: {{ $statKasus['selesai'] }}"></div>
                                        @endif
                                    @endif
                                </div>

                                <div class="mt-3 grid grid-cols-3 gap-2">
                                    <div class="rounded-lg px-3 py-2 {{ ($tampilkanPeringatanDini && $statKasus['baru'] > 0) ? 'border border-red-200 bg-rose-50/70' : 'bg-disiplin-input' }}">
                                        <p class="text-[11px] {{ ($tampilkanPeringatanDini && $statKasus['baru'] > 0) ? 'font-semibold text-red-700' : 'text-disiplin-subteks' }}">Baru</p>
                                        <p class="mt-0.5 font-mono text-lg {{ $statKasus['baru'] > 0 ? ($tampilkanPeringatanDini ? 'font-extrabold text-red-600' : 'font-extrabold text-disiplin-teks') : 'font-medium text-slate-400' }}">
                                            {{ $statKasus['baru'] }}
                                        </p>
                                    </div>
                                    <div class="rounded-lg bg-disiplin-input px-3 py-2">
                                        <p class="text-[11px] text-disiplin-subteks">Diproses</p>
                                        <p class="mt-0.5 font-mono text-lg {{ $statKasus['diproses'] > 0 ? 'font-extrabold text-emas-teks' : 'font-medium text-slate-400' }}">
                                            {{ $statKasus['diproses'] }}
                                        </p>
                                    </div>
                                    <div class="rounded-lg bg-disiplin-input px-3 py-2">
                                        <p class="text-[11px] text-disiplin-subteks">Selesai</p>
                                        <p class="mt-0.5 font-mono text-lg {{ $statKasus['selesai'] > 0 ? 'font-extrabold text-disiplin-aksi' : 'font-medium text-slate-400' }}">
                                            {{ $statKasus['selesai'] }}
                                        </p>
                                    </div>
                                </div>

                                <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2.5 text-xs text-disiplin-subteks">
                                    <span>Ringan: <strong class="font-mono {{ $statKasus['ringan'] > 0 ? 'text-disiplin-teks' : 'font-normal text-slate-400' }}">{{ $statKasus['ringan'] }}</strong></span>
                                    <span>Sedang: <strong class="font-mono {{ $statKasus['sedang'] > 0 ? 'text-emas-teks' : 'font-normal text-slate-400' }}">{{ $statKasus['sedang'] }}</strong></span>
                                    <span>Berat: <strong class="font-mono {{ $statKasus['berat'] > 0 ? 'text-orange-700' : 'font-normal text-slate-400' }}">{{ $statKasus['berat'] }}</strong></span>
                                    <span>DO: <strong class="font-mono {{ $statKasus['do'] > 0 ? 'text-red-600' : 'font-normal text-slate-400' }}">{{ $statKasus['do'] }}</strong></span>
                                </div>
                            </div>

                            {{-- Tab B: Progres SP & Panggilan Ortu --}}
                            <div data-tab-panel="sp" class="hidden space-y-2 p-4 text-xs">
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg bg-disiplin-input px-3 py-2">
                                    <div>
                                        <p class="font-semibold text-disiplin-teks">Distribusi SP</p>
                                        <p class="text-[11px] text-disiplin-subteks">Alfa: {{ $statSp['jalur_alfa'] }} &bull; Poin: {{ $statSp['jalur_poin'] }}</p>
                                    </div>
                                    <div class="flex items-center gap-1.5 font-mono text-[11px]">
                                        <span class="rounded bg-white px-1.5 py-0.5 {{ $statSp['sp1'] > 0 ? 'font-bold text-disiplin-aksi' : 'text-slate-400' }}">SP1: {{ $statSp['sp1'] }}</span>
                                        <span class="rounded bg-white px-1.5 py-0.5 {{ $statSp['sp2'] > 0 ? 'font-bold text-emas-teks' : 'text-slate-400' }}">SP2: {{ $statSp['sp2'] }}</span>
                                        <span class="rounded bg-white px-1.5 py-0.5 {{ $statSp['sp3'] > 0 ? 'font-bold text-red-700' : 'text-slate-400' }}">SP3: {{ $statSp['sp3'] }}</span>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg px-3 py-2 {{ ($tampilkanPeringatanDini && $statSp['diterbitkan'] > 0) ? 'border border-amber-200 bg-amber-50/70' : 'bg-disiplin-input' }}">
                                    <div>
                                        <p class="font-semibold text-disiplin-teks">Penyerahan SP</p>
                                        <p class="text-[11px] text-disiplin-subteks">Serah: {{ $statSp['diserahkan'] }} &bull; TTD: {{ $statSp['ditandatangani'] }}</p>
                                    </div>
                                    <span class="rounded-full px-2 py-0.5 font-mono text-[11px] font-bold {{ ($tampilkanPeringatanDini && $statSp['diterbitkan'] > 0) ? 'bg-amber-500 text-white' : 'bg-white text-disiplin-subteks' }}">
                                        {{ $statSp['diterbitkan'] }} Belum Diserahkan
                                    </span>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg px-3 py-2 {{ ($tampilkanPeringatanDini && ($totalAntreanSp > 0 || $totalPanggilanTertunda > 0)) ? 'border border-red-200 bg-rose-50/75' : 'bg-disiplin-input' }}">
                                    <div>
                                        <p class="font-semibold text-disiplin-teks">Panggilan Orang Tua{{ $tampilkanPeringatanDini ? ' & Antrean SP' : '' }}</p>
                                        <p class="text-[11px] text-disiplin-subteks">Hadir: {{ $statPanggilan['hadir'] }} &bull; Menunggu/Tunda: {{ $totalPanggilanTertunda }}</p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-1.5 font-mono text-[11px]">
                                        @if ($tampilkanPeringatanDini && $totalPanggilanTertunda > 0)
                                            <span class="rounded-full bg-amber-500 px-2 py-0.5 font-bold text-white">
                                                {{ $totalPanggilanTertunda }} Panggilan Aktif
                                            </span>
                                        @else
                                            <span class="rounded-full px-2 py-0.5 font-bold {{ $statPanggilan['total'] > 0 ? 'bg-status-info-bg text-status-info-teks' : 'bg-white text-slate-400' }}">
                                                {{ $statPanggilan['total'] }} Panggilan
                                            </span>
                                        @endif
                                        @if ($tampilkanPeringatanDini && $totalAntreanSp > 0)
                                            <span class="rounded-full bg-red-600 px-2 py-0.5 font-bold text-white">
                                                {{ $totalAntreanSp }} Wajib SP
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        @endif

        {{-- 5. Analitik Eksekutif Kepala Sekolah --}}
        @if ($authUser->hasRole('kepala_sekolah') && $analitikEksekutif !== null)
            @php
                $trenBulanan = $analitikEksekutif['tren_bulanan'];
                $maksAlfaBulan = max(1, collect($trenBulanan)->max('alfa') ?? 1);
                $maksKasusBulan = max(1, collect($trenBulanan)->max('kasus') ?? 1);
            @endphp

            <div class="rounded-xl border border-disiplin-garis bg-white shadow-xs" data-tab-group data-tab-style="default">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-disiplin-garis/70 px-4 py-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <div class="border-l-4 border-emas pl-2.5">
                            <h3 class="text-sm font-bold text-disiplin-teks">Analitik Eksekutif Sekolah</h3>
                        </div>

                        <div class="inline-flex rounded-lg border border-disiplin-garis bg-disiplin-input p-0.5" role="tablist">
                            <button type="button"
                                    role="tab"
                                    aria-selected="true"
                                    data-tab-btn="lintas-kelas"
                                    class="cursor-pointer rounded-md bg-white px-2.5 py-1 text-xs font-bold text-disiplin-aksi shadow-xs transition">
                                Lintas Kelas
                            </button>
                            <button type="button"
                                    role="tab"
                                    aria-selected="false"
                                    data-tab-btn="tren"
                                    class="cursor-pointer rounded-md px-2.5 py-1 text-xs font-semibold text-disiplin-subteks transition hover:text-disiplin-teks">
                                Tren & Pasal
                            </button>
                            <button type="button"
                                    role="tab"
                                    aria-selected="false"
                                    data-tab-btn="dokumen"
                                    class="cursor-pointer rounded-md px-2.5 py-1 text-xs font-semibold text-disiplin-subteks transition hover:text-disiplin-teks">
                                SP & Panggilan Terbaru
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        @if (\Illuminate\Support\Facades\Route::has('kepala-sekolah.kepatuhan.index'))
                            <x-admin.button :href="route('kepala-sekolah.kepatuhan.index', ['semester_id' => $semesterAktif?->id])" variant="secondary" size="sm">
                                Pantau Kepatuhan
                            </x-admin.button>
                        @endif
                        @if (\Illuminate\Support\Facades\Route::has('kepala-sekolah.daftar-sp.index'))
                            <x-admin.button :href="route('kepala-sekolah.daftar-sp.index')" variant="emas" size="sm">
                                Daftar SP Terbit
                            </x-admin.button>
                        @endif
                    </div>
                </div>

                {{-- Tab 1 Kepsek: Rekap Lintas Kelas --}}
                <div data-tab-panel="lintas-kelas" class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-disiplin-garis/60 text-xs">
                        <thead class="bg-disiplin-input text-left font-semibold tracking-wider text-disiplin-subteks uppercase">
                            <tr>
                                <th class="px-4 py-2.5">Kelas</th>
                                <th class="px-3 py-2.5">Wali Kelas</th>
                                <th class="px-3 py-2.5 text-center">Siswa</th>
                                <th class="px-3 py-2.5 text-center">Rata Hadir</th>
                                <th class="px-3 py-2.5 text-center">Alfa</th>
                                <th class="px-3 py-2.5 text-center">&lt; {{ $batasHadirMin }}%</th>
                                <th class="px-3 py-2.5 text-center">Kasus</th>
                                <th class="px-3 py-2.5 text-center">Poin &ge; 75</th>
                                <th class="px-4 py-2.5 text-center">SP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @forelse ($analitikEksekutif['rekap_lintas_kelas'] as $rk)
                                <tr class="hover:bg-disiplin-input/60">
                                    <td class="px-4 py-2.5 font-bold text-disiplin-teks">{{ $rk['nama_kelas'] }}</td>
                                    <td class="px-3 py-2.5 text-disiplin-subteks">{{ $rk['wali_kelas'] }}</td>
                                    <td class="px-3 py-2.5 text-center font-mono font-semibold text-disiplin-teks">{{ $rk['jumlah_siswa'] }}</td>
                                    <td class="px-3 py-2.5 text-center">
                                        <x-admin.badge :warna="$rk['rata_hadir'] < $batasHadirMin ? 'merah' : 'hijau'">
                                            {{ number_format($rk['rata_hadir'], 1) }}%
                                        </x-admin.badge>
                                    </td>
                                    <td class="px-3 py-2.5 text-center font-mono font-semibold {{ $rk['total_alfa'] > 0 ? 'text-status-bahaya-aksen' : 'text-slate-400' }}">
                                        {{ $rk['total_alfa'] }}
                                    </td>
                                    <td class="px-3 py-2.5 text-center">
                                        @if ($rk['siswa_hadir_rendah'] > 0)
                                            <x-admin.badge warna="oranye">{{ $rk['siswa_hadir_rendah'] }}</x-admin.badge>
                                        @else
                                            <span class="font-mono text-slate-400">0</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 text-center font-mono font-semibold {{ $rk['jumlah_kasus'] > 0 ? 'text-disiplin-teks' : 'text-slate-400' }}">
                                        {{ $rk['jumlah_kasus'] }}
                                    </td>
                                    <td class="px-3 py-2.5 text-center">
                                        @if ($rk['siswa_poin_tinggi'] > 0)
                                            <x-admin.badge warna="merah">{{ $rk['siswa_poin_tinggi'] }}</x-admin.badge>
                                        @else
                                            <span class="font-mono text-slate-400">0</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 text-center font-mono font-bold {{ $rk['jumlah_sp'] > 0 ? 'text-disiplin-aksi' : 'text-slate-400' }}">
                                        {{ $rk['jumlah_sp'] }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-4 py-6 text-center text-disiplin-subteks">
                                        Belum ada data rombongan belajar aktif pada tahun ajaran terpilih.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                {{-- Tab 2 Kepsek: Tren Bulanan & Top Pasal --}}
                <div data-tab-panel="tren" class="hidden grid gap-5 p-4 lg:grid-cols-2">
                    <div>
                        <div class="flex items-center justify-between pb-2.5">
                            <h4 class="text-xs font-bold tracking-wide text-disiplin-teks uppercase">Tren Bulanan Alfa & Kasus</h4>
                            <div class="flex items-center gap-3 text-[11px] text-disiplin-subteks">
                                <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-xs bg-disiplin-aksi"></span> Alfa</span>
                                <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-xs bg-emas"></span> Kasus</span>
                            </div>
                        </div>
                        <div class="space-y-2.5">
                            @foreach ($trenBulanan as $itemBulan)
                                @php
                                    $lebarAlfa = round(($itemBulan['alfa'] / $maksAlfaBulan) * 100);
                                    $lebarKasus = round(($itemBulan['kasus'] / $maksKasusBulan) * 100);
                                @endphp
                                <div class="flex items-center gap-2.5 text-xs">
                                    <div class="w-9 shrink-0 font-bold text-disiplin-teks">{{ $itemBulan['label'] }}</div>
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <div class="h-2 w-full overflow-hidden rounded-full bg-disiplin-input">
                                            <div class="h-full rounded-full bg-disiplin-aksi" style="width: {{ $itemBulan['alfa'] > 0 ? max(6, $lebarAlfa) : 0 }}%"></div>
                                        </div>
                                        <div class="h-2 w-full overflow-hidden rounded-full bg-disiplin-input">
                                            <div class="h-full rounded-full bg-emas" style="width: {{ $itemBulan['kasus'] > 0 ? max(6, $lebarKasus) : 0 }}%"></div>
                                        </div>
                                    </div>
                                    <div class="shrink-0 font-mono text-[11px] whitespace-nowrap text-disiplin-subteks">
                                        <span class="font-semibold text-disiplin-aksi">{{ $itemBulan['alfa'] }}A</span> &bull;
                                        <span class="font-semibold text-emas-teks">{{ $itemBulan['kasus'] }}K</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <div class="flex items-center justify-between pb-2.5">
                            <h4 class="text-xs font-bold tracking-wide text-disiplin-teks uppercase">Pasal Paling Sering Dilanggar</h4>
                            <span class="font-mono text-[11px] text-disiplin-subteks">Top {{ $analitikEksekutif['tren_pasal']->count() }}</span>
                        </div>
                        @if ($analitikEksekutif['tren_pasal']->isNotEmpty())
                            <div class="divide-y divide-slate-100">
                                @foreach ($analitikEksekutif['tren_pasal'] as $pasal)
                                    @php
                                        $warnaKriteria = match ($pasal->kriteria) {
                                            'do' => 'merah',
                                            'berat' => 'oranye',
                                            'sedang' => 'kuning',
                                            default => 'hijau',
                                        };
                                    @endphp
                                    <div class="flex items-center justify-between gap-2 py-2 text-xs">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <span class="rounded bg-disiplin-aksi px-1.5 py-0.5 font-mono text-[10px] font-bold text-emas-muda">{{ $pasal->kode }}</span>
                                                <p class="truncate font-semibold text-disiplin-teks">{{ $pasal->nama_jenis }}</p>
                                            </div>
                                            <p class="mt-0.5 text-[11px] text-disiplin-subteks">{{ $pasal->bobot_poin }} poin &bull; {{ $pasal->jumlah_pelaku }} siswa</p>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-1.5">
                                            <x-admin.badge :warna="$warnaKriteria">{{ strtoupper($pasal->kriteria) }}</x-admin.badge>
                                            <span class="rounded bg-disiplin-input px-2 py-0.5 font-mono font-bold text-disiplin-teks">{{ $pasal->jumlah_kasus }}x</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="py-6 text-center text-xs text-disiplin-subteks">Belum ada pelanggaran tercatat pada periode ini.</p>
                        @endif
                    </div>
                </div>

                {{-- Tab 3 Kepsek: SP & Panggilan Terbaru --}}
                <div data-tab-panel="dokumen" class="hidden grid gap-4 p-4 lg:grid-cols-2">
                    <div class="overflow-x-auto rounded-lg border border-disiplin-garis/70">
                        <div class="border-b border-disiplin-garis/60 bg-disiplin-input px-3.5 py-2 text-xs font-bold text-disiplin-teks">
                            Surat Peringatan (SP) Terbaru
                        </div>
                        <table class="min-w-full divide-y divide-slate-100 text-xs">
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @forelse ($analitikEksekutif['sp_terbaru'] as $spItem)
                                    <tr class="hover:bg-disiplin-input/50">
                                        <td class="px-3.5 py-2">
                                            <p class="font-semibold text-disiplin-teks">{{ $spItem->siswa?->nama_siswa ?? '-' }}</p>
                                            <p class="font-mono text-[11px] text-disiplin-subteks">{{ $spItem->nomor_surat }} &bull; {{ $spItem->kelas?->nama_kelas ?? '-' }}</p>
                                        </td>
                                        <td class="px-3 py-2 whitespace-nowrap">
                                            <span class="font-semibold text-disiplin-aksi">SP {{ $spItem->tingkat_sp ?? '-' }}</span>
                                            <span class="text-[11px] text-disiplin-subteks">({{ strtoupper($spItem->jalur) }})</span>
                                        </td>
                                        <td class="px-3.5 py-2 text-right">
                                            <x-admin.badge :warna="$spItem->warnaBadgeStatus()">{{ $spItem->labelStatus() }}</x-admin.badge>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="px-3.5 py-5 text-center text-disiplin-subteks">Belum ada SP diterbitkan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="overflow-x-auto rounded-lg border border-disiplin-garis/70">
                        <div class="border-b border-disiplin-garis/60 bg-disiplin-input px-3.5 py-2 text-xs font-bold text-disiplin-teks">
                            Surat Panggilan Orang Tua Terbaru
                        </div>
                        <table class="min-w-full divide-y divide-slate-100 text-xs">
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @forelse ($analitikEksekutif['panggilan_terbaru'] as $pgItem)
                                    <tr class="hover:bg-disiplin-input/50">
                                        <td class="px-3.5 py-2">
                                            <p class="font-semibold text-disiplin-teks">{{ $pgItem->siswa?->nama_siswa ?? '-' }}</p>
                                            <p class="font-mono text-[11px] text-disiplin-subteks">{{ $pgItem->tanggal_pertemuan?->format('d/m/Y') }} &bull; {{ $pgItem->jam_pertemuan }}</p>
                                        </td>
                                        <td class="px-3.5 py-2 text-right">
                                            <x-admin.badge :warna="$pgItem->warnaBadgeStatus()">{{ $pgItem->labelStatus() }}</x-admin.badge>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="px-3.5 py-5 text-center text-disiplin-subteks">Belum ada surat panggilan diterbitkan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Script Tunggal untuk Semua Kartu Ber-Tab --}}
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('[data-tab-group]').forEach((group) => {
                const isUrgent = group.getAttribute('data-tab-style') === 'urgent';
                const buttons = group.querySelectorAll('[data-tab-btn]');
                const panels = group.querySelectorAll('[data-tab-panel]');

                buttons.forEach((btn) => {
                    btn.addEventListener('click', () => {
                        const target = btn.getAttribute('data-tab-btn');

                        buttons.forEach((b) => {
                            const active = b.getAttribute('data-tab-btn') === target;
                            b.setAttribute('aria-selected', active ? 'true' : 'false');

                            if (isUrgent) {
                                b.classList.toggle('bg-red-600', active);
                                b.classList.toggle('text-white', active);
                                b.classList.toggle('font-bold', active);
                                b.classList.toggle('shadow-xs', active);
                                b.classList.toggle('font-semibold', !active);
                                b.classList.toggle('text-disiplin-subteks', !active);

                                const badge = b.querySelector('[data-tab-badge]');
                                if (badge) {
                                    badge.classList.toggle('bg-white/20', active);
                                    badge.classList.toggle('text-white', active);
                                    if (!active) {
                                        const isKehadiran = b.getAttribute('data-tab-btn') === 'kehadiran';
                                        badge.classList.toggle('bg-red-100', isKehadiran);
                                        badge.classList.toggle('text-red-700', isKehadiran);
                                        badge.classList.toggle('bg-amber-100', !isKehadiran);
                                        badge.classList.toggle('text-amber-800', !isKehadiran);
                                    } else {
                                        badge.classList.remove('bg-red-100', 'text-red-700', 'bg-amber-100', 'text-amber-800');
                                    }
                                }
                            } else {
                                b.classList.toggle('bg-white', active);
                                b.classList.toggle('font-bold', active);
                                b.classList.toggle('text-disiplin-aksi', active);
                                b.classList.toggle('shadow-xs', active);
                                b.classList.toggle('font-semibold', !active);
                                b.classList.toggle('text-disiplin-subteks', !active);
                            }
                        });

                        panels.forEach((panel) => {
                            panel.classList.toggle('hidden', panel.getAttribute('data-tab-panel') !== target);
                        });
                    });
                });
            });
        });
    </script>
@endsection