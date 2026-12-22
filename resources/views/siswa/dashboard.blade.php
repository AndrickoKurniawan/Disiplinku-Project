@extends('layouts.app')

@section('title', 'Beranda Siswa')
@section('page_title', 'Beranda Portal Siswa')

@section('breadcrumb')
    <span class="font-medium text-zamrud">Beranda Siswa</span>
@endsection

@section('content')
    @php
        $namaKelas = $anggotaKelas?->kelas?->nama_kelas ?? 'Belum Ditempatkan';
        $namaWaliKelas = $anggotaKelas?->kelas?->waliKelas?->nama_lengkap ?? '-';
        $persenPoin = $ringkasanPoin['batas_poin'] > 0
            ? min(100, round(($ringkasanPoin['total_poin'] / $ringkasanPoin['batas_poin']) * 100))
            : 0;
        [$labelStatusPoin, $warnaBadgePoin, $pesanStatusPoin] = match ($ringkasanPoin['kategori_status']) {
            'kritis' => ['Perlu Pembinaan Serius', 'merah', 'Poin pelanggaranmu sudah mendekati batas maksimal. Segera konsultasi dengan Wali Kelas atau Guru BK.'],
            'sp1' => ['Tahap Pembinaan SP', 'oranye', 'Tetap jaga kedisiplinan dan ikuti arahan pembinaan dari Wali Kelas serta Guru BK.'],
            'perhatian' => ['Perlu Perhatian', 'emas', 'Yuk tingkatkan kedisiplinan agar catatan poinmu tidak bertambah lagi.'],
            default => ['Tertib & Aman', 'hijau', 'Pertahankan sikap tertib, hadir tepat waktu, dan patuhi peraturan sekolah!'],
        };
    @endphp

    {{-- Spanduk Sambutan Ramah Siswa --}}
    <div class="overflow-hidden rounded-2xl border border-zamrud/20 bg-gradient-to-r from-zamrud to-zamrud-dark p-5 text-white shadow-sm sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex min-w-0 items-center gap-4">
                @if (auth()->user())
                    <a href="{{ route('profil.edit') }}" class="shrink-0">
                        <img src="{{ auth()->user()->avatar_url }}"
                             alt="Foto profil {{ $siswa->nama_siswa }}"
                             class="h-14 w-14 rounded-full border-2 border-emas/75 bg-zamrud object-cover shadow-sm">
                    </a>
                @endif
                <div class="min-w-0">
                    <p class="text-xs font-semibold tracking-wider text-emas-light uppercase">
                        Portal Peserta Didik &bull; {{ $semesterAktif ? 'TA '.$semesterAktif->tahun_ajaran.' ('.ucfirst($semesterAktif->semester).')' : 'Tahun Ajaran Berjalan' }}
                    </p>
                    <h2 class="mt-1 text-xl font-extrabold tracking-tight text-white sm:text-2xl">
                        Halo, {{ $siswa->nama_siswa }}!
                    </h2>
                    <p class="mt-1 text-xs leading-relaxed text-emerald-100/90 sm:text-sm">
                        Pantau kehadiran belajar, catatan kedisiplinan, dan surat pemberitahuan sekolahmu secara mandiri di sini.
                    </p>
                </div>
            </div>

            <div class="flex shrink-0 flex-wrap gap-2 sm:flex-col sm:items-end">
                <span class="inline-flex items-center gap-1.5 rounded-xl border border-emas/40 bg-white/10 px-3 py-1.5 text-xs font-bold text-emas-light">
                    <span>Kelas {{ $namaKelas }}</span>
                    <span>&bull;</span>
                    <span class="font-mono">NIS {{ $siswa->nis }}</span>
                </span>
                <span class="text-xs text-emerald-100/85">
                    Wali Kelas: <strong class="text-white">{{ $namaWaliKelas }}</strong>
                </span>
            </div>
        </div>
    </div>

    {{-- Pemberitahuan Panggilan Orang Tua Aktif (bila ada) --}}
    @if ($panggilanTerdekat)
        <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-xs text-amber-950 shadow-xs sm:text-sm">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="font-bold text-amber-900">Pemberitahuan Jadwal Pertemuan Orang Tua / Wali</p>
                    <p class="mt-0.5 text-amber-800">
                        Nomor <span class="font-mono font-semibold">{{ $panggilanTerdekat->nomor_surat }}</span> &bull;
                        Jadwal: <strong>{{ $panggilanTerdekat->tanggal_pertemuan?->format('d/m/Y') }}</strong> pukul <strong>{{ $panggilanTerdekat->jam_pertemuan }}</strong> di <strong>{{ $panggilanTerdekat->tempat_pertemuan }}</strong>.
                    </p>
                </div>
                <x-admin.button :href="route('siswa.surat', ['tab' => 'panggilan'])" variant="emas" size="sm">
                    Lihat Detail Surat
                </x-admin.button>
            </div>
        </div>
    @endif

    {{-- 4 Kartu Ringkasan Utama --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Rata-Rata Kehadiran</p>
                <x-admin.badge :warna="$ringkasanAbsensi['rata_hadir'] >= $batas['batas_hadir_min'] ? 'hijau' : 'merah'">
                    Min {{ $batas['batas_hadir_min'] }}%
                </x-admin.badge>
            </div>
            <p class="mt-2 text-2xl font-extrabold text-zamrud">{{ number_format($ringkasanAbsensi['rata_hadir'], 1) }}%</p>
            <p class="mt-1 text-xs text-slate-500">
                {{ $ringkasanAbsensi['total_hadir'] }} hadir dari {{ $ringkasanAbsensi['total_pertemuan'] }} pertemuan tercatat
            </p>
            <a href="{{ route('siswa.absensi') }}" class="mt-3 inline-block text-xs font-bold text-zamrud hover:underline">
                Lihat Rincian Kehadiran &rarr;
            </a>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Ketidakhadiran Semester</p>
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">
                    {{ $ringkasanAbsensi['total_mapel'] }} Mapel
                </span>
            </div>
            <div class="mt-2 flex items-baseline gap-3">
                <div>
                    <span class="text-lg font-extrabold text-amber-600">{{ $ringkasanAbsensi['total_sakit'] }}</span>
                    <span class="text-xs text-slate-500">Sakit</span>
                </div>
                <div>
                    <span class="text-lg font-extrabold text-sky-600">{{ $ringkasanAbsensi['total_izin'] }}</span>
                    <span class="text-xs text-slate-500">Izin</span>
                </div>
                <div>
                    <span class="text-lg font-extrabold {{ $ringkasanAbsensi['total_alfa'] > 0 ? 'text-red-600' : 'text-slate-700' }}">{{ $ringkasanAbsensi['total_alfa'] }}</span>
                    <span class="text-xs text-slate-500">Alfa</span>
                </div>
            </div>
            <p class="mt-1.5 text-xs text-slate-500">
                @if ($ringkasanAbsensi['mapel_bawah_batas'] > 0)
                    <span class="font-semibold text-red-600">{{ $ringkasanAbsensi['mapel_bawah_batas'] }} mapel</span> di bawah batas hadir {{ $batas['batas_hadir_min'] }}%
                @else
                    Seluruh mata pelajaran memenuhi batas hadir
                @endif
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Poin Pelanggaran Tahunan</p>
                <x-admin.badge :warna="$warnaBadgePoin">{{ $labelStatusPoin }}</x-admin.badge>
            </div>
            <p class="mt-2 text-2xl font-extrabold text-slate-900">
                {{ $ringkasanPoin['total_poin'] }} <span class="text-sm font-semibold text-slate-400">/ {{ $ringkasanPoin['batas_poin'] }}</span>
            </p>
            <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full {{ $ringkasanPoin['total_poin'] >= 75 ? 'bg-red-500' : ($ringkasanPoin['total_poin'] >= 30 ? 'bg-amber-500' : 'bg-zamrud') }}"
                     style="width: {{ $persenPoin }}%"></div>
            </div>
            <p class="mt-1.5 text-xs text-slate-500">
                Sisa batas aman: <strong>{{ $ringkasanPoin['sisa_poin'] }} poin</strong> ({{ $ringkasanPoin['jumlah_kasus'] }} catatan)
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Dokumen Surat Resmi</p>
                <x-admin.badge :warna="($jumlahSp + $jumlahPanggilan) > 0 ? 'emas' : 'hijau'">
                    {{ ($jumlahSp + $jumlahPanggilan) > 0 ? ($jumlahSp + $jumlahPanggilan).' Surat' : 'Bersih' }}
                </x-admin.badge>
            </div>
            <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $jumlahSp }} SP &bull; {{ $jumlahPanggilan }} Panggilan</p>
            <p class="mt-1 text-xs text-slate-500">
                Surat Peringatan &amp; Panggilan Orang Tua tercatat
            </p>
            <a href="{{ route('siswa.surat') }}" class="mt-3 inline-block text-xs font-bold text-zamrud hover:underline">
                Buka Arsip Surat &rarr;
            </a>
        </div>
    </div>

    {{-- Pesan Status Kedisiplinan & Tabel Ringkas Kehadiran Mapel --}}
    <div class="grid gap-6 lg:grid-cols-12">
        <div class="lg:col-span-8">
            <x-admin.card judul="Ringkasan Kehadiran Mata Pelajaran Semester Ini">
                @if ($rekapMapel->isEmpty())
                    <p class="py-6 text-center text-sm text-slate-500">
                        Belum ada jadwal mata pelajaran atau pertemuan yang tercatat pada semester ini.
                    </p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-sm">
                            <thead>
                                <tr class="text-left text-xs font-semibold tracking-wider text-slate-500 uppercase">
                                    <th class="pb-2.5 pr-3">Mata Pelajaran</th>
                                    <th class="px-2 pb-2.5 text-center">Sesi</th>
                                    <th class="px-2 pb-2.5 text-center">H</th>
                                    <th class="px-2 pb-2.5 text-center">S</th>
                                    <th class="px-2 pb-2.5 text-center">I</th>
                                    <th class="px-2 pb-2.5 text-center">A</th>
                                    <th class="pb-2.5 pl-3 text-right">Kehadiran</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($rekapMapel as $baris)
                                    @php
                                        $persenMapel = (float) $baris->persentase_hadir;
                                        $diBawahBatas = (int) $baris->total_pertemuan > 0 && $persenMapel < $batas['batas_hadir_min'];
                                    @endphp
                                    <tr>
                                        <td class="py-2.5 pr-3">
                                            <p class="font-semibold text-slate-800">{{ $baris->nama_mapel }}</p>
                                            <p class="text-xs text-slate-500">{{ $baris->nama_guru }}</p>
                                        </td>
                                        <td class="px-2 py-2.5 text-center font-mono text-xs text-slate-600">{{ $baris->total_pertemuan }}</td>
                                        <td class="px-2 py-2.5 text-center font-mono text-xs font-semibold text-emerald-700">{{ $baris->total_hadir }}</td>
                                        <td class="px-2 py-2.5 text-center font-mono text-xs text-amber-700">{{ $baris->total_sakit }}</td>
                                        <td class="px-2 py-2.5 text-center font-mono text-xs text-sky-700">{{ $baris->total_izin }}</td>
                                        <td class="px-2 py-2.5 text-center font-mono text-xs {{ (int) $baris->total_alfa > 0 ? 'font-bold text-red-600' : 'text-slate-500' }}">{{ $baris->total_alfa }}</td>
                                        <td class="py-2.5 pl-3 text-right">
                                            <x-admin.badge :warna="$diBawahBatas ? 'merah' : 'hijau'">
                                                {{ number_format($persenMapel, 1) }}%
                                            </x-admin.badge>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-admin.card>
        </div>

        <div class="space-y-4 lg:col-span-4">
            <x-admin.card judul="Informasi Kedisiplinan">
                <p class="text-xs leading-relaxed text-slate-600">{{ $pesanStatusPoin }}</p>

                <dl class="mt-4 space-y-2.5 border-t border-slate-100 pt-3.5 text-xs">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">NIS / NISN</dt>
                        <dd class="font-mono font-semibold text-slate-800">{{ $siswa->nis }} / {{ $siswa->nisn ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Kelas Aktif</dt>
                        <dd class="font-semibold text-slate-800">{{ $namaKelas }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Batas Minimum Hadir</dt>
                        <dd class="font-semibold text-zamrud">{{ $batas['batas_hadir_min'] }}% per mapel</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Batas Maksimal Poin</dt>
                        <dd class="font-semibold text-slate-800">{{ $ringkasanPoin['batas_poin'] }} poin / tahun ajaran</dd>
                    </div>
                </dl>

                <div class="mt-4 flex flex-wrap gap-2 border-t border-slate-100 pt-4">
                    <x-admin.button :href="route('siswa.pelanggaran')" variant="secondary" size="sm">
                        Catatan Kedisiplinan
                    </x-admin.button>
                    <x-admin.button :href="route('profil.edit')" variant="ghost" size="sm">
                        Ubah Kata Sandi
                    </x-admin.button>
                </div>
            </x-admin.card>
        </div>
    </div>
@endsection
