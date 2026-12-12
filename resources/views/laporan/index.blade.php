@extends('layouts.app')

@section('title', 'Laporan & Export Kedisiplinan')
@section('page_title', 'Modul Laporan & Export (Excel / PDF)')

@section('breadcrumb')
    <a href="{{ route($prefixRute.'.dashboard') }}" class="hover:text-zamrud">{{ $labelPeran }}</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Laporan &amp; Export</span>
@endsection

@section('content')
    @php
        $queryExport = array_filter([
            'jenis' => $jenis,
            'semester_id' => $semesterId,
            'kelas_id' => $kelasId ?: null,
            'mapel_id' => $jenis === 'absensi_mapel' && $mapelId ? $mapelId : null,
            'tanggal_mulai' => $tanggalMulai,
            'tanggal_selesai' => $tanggalSelesai,
        ]);
    @endphp

    <x-admin.header
        judul="Laporan &amp; Export Resmi Sekolah"
        subjudul="Unduh laporan dalam format Microsoft Excel (.xlsx) atau cetak dokumen PDF dengan Kop Surat resmi SMP Negeri 2 Sungai Apit.">
        <x-admin.button :href="route($prefixRute.'.laporan.excel', $queryExport)" variant="primary">
            Unduh Excel (.xlsx)
        </x-admin.button>
        <x-admin.button :href="route($prefixRute.'.laporan.pdf', $queryExport)" variant="emas" target="_blank">
            Cetak PDF (Kop Surat)
        </x-admin.button>
    </x-admin.header>

    {{-- Tab Pilihan 3 Jenis Laporan --}}
    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-2">
        @foreach ($opsiJenisLaporan as $kodeJenis => $namaJenis)
            @php
                $tabUrl = route($prefixRute.'.laporan.index', array_filter([
                    'jenis' => $kodeJenis,
                    'semester_id' => $semesterId,
                    'kelas_id' => $kelasId ?: null,
                    'tanggal_mulai' => $tanggalMulai,
                    'tanggal_selesai' => $tanggalSelesai,
                ]));
            @endphp
            <a href="{{ $tabUrl }}"
               class="rounded-lg px-4 py-2 text-sm font-semibold transition {{ $jenis === $kodeJenis ? 'bg-zamrud text-white shadow-xs' : 'border border-slate-200 bg-white text-slate-700 hover:bg-emas-soft/60' }}">
                {{ $namaJenis }}
            </a>
        @endforeach
    </div>

    {{-- Panel Filter Semester, Kelas, Mapel (Opsional), dan Rentang Tanggal --}}
    <x-admin.card judul="Filter Periode &amp; Cakupan Laporan">
        <form method="GET" action="{{ route($prefixRute.'.laporan.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
            <input type="hidden" name="jenis" value="{{ $jenis }}">

            <x-admin.select
                name="semester_id"
                label="Semester / Tahun Ajaran"
                :value="$semesterId"
                :options="$daftarSemester->mapWithKeys(fn ($s) => [$s->id => $s->tahun_ajaran . ' - ' . ucfirst($s->semester) . ($s->aktif ? ' (Aktif)' : '')])->toArray()"
            />

            <x-admin.select
                name="kelas_id"
                label="Kelas"
                :value="$kelasId"
                :options="$daftarKelas->pluck('nama_kelas', 'id')->toArray()"
                :placeholder="$isWaliKelas ? 'Semua kelas binaan' : 'Seluruh kelas'"
            />

            @if ($jenis === 'absensi_mapel')
                <x-admin.select
                    name="mapel_id"
                    label="Mata Pelajaran"
                    :value="$mapelId"
                    :options="$daftarMapel->pluck('nama_mapel', 'id')->toArray()"
                    placeholder="Semua mapel"
                />
            @endif

            <x-admin.input
                name="tanggal_mulai"
                type="date"
                label="Tanggal Mulai"
                :value="$tanggalMulai"
            />

            <x-admin.input
                name="tanggal_selesai"
                type="date"
                label="Tanggal Selesai"
                :value="$tanggalSelesai"
            />

            <div class="flex flex-wrap gap-2 {{ $jenis !== 'absensi_mapel' ? 'lg:col-span-2' : '' }}">
                <x-admin.button type="submit">Terapkan Filter</x-admin.button>
                <x-admin.button :href="route($prefixRute.'.laporan.index', ['jenis' => $jenis])" variant="secondary">Reset</x-admin.button>
            </div>
        </form>
    </x-admin.card>

    {{-- Pratinjau Laporan 1: Rekap Absensi per Mapel --}}
    @if ($jenis === 'absensi_mapel')
        <div class="flex items-center justify-between text-xs text-slate-600">
            <span>Menampilkan <strong>{{ $dataAbsensi->count() }}</strong> baris rekapitulasi kehadiran murni per mata pelajaran.</span>
            <span>Sorotan merah menandakan kehadiran &lt; {{ $batasHadirMin }}%.</span>
        </div>

        <x-admin.tabel>
            <thead>
                <tr>
                    <th class="w-12 text-center">No.</th>
                    <th>Kelas</th>
                    <th>Siswa</th>
                    <th>Mata Pelajaran &amp; Guru</th>
                    <th class="text-center">Sesi</th>
                    <th class="text-center">Hadir</th>
                    <th class="text-center">S</th>
                    <th class="text-center">I</th>
                    <th class="text-center">A</th>
                    <th class="text-right">% Hadir</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataAbsensi as $idx => $row)
                    @php
                        $rendah = (int) $row->total_pertemuan > 0 && (float) $row->persentase_hadir < $batasHadirMin;
                    @endphp
                    <tr class="{{ $rendah ? 'bg-red-50/50' : '' }}">
                        <td class="text-center text-xs text-slate-500">{{ $idx + 1 }}</td>
                        <td class="font-semibold text-slate-900">{{ $row->nama_kelas }}</td>
                        <td>
                            <p class="font-semibold text-slate-900">{{ $row->nama_siswa }}</p>
                            <p class="text-xs text-slate-500">NIS {{ $row->nis }} ({{ $row->jenis_kelamin }})</p>
                        </td>
                        <td>
                            <p class="font-medium text-slate-800">{{ $row->nama_mapel }}</p>
                            <p class="text-xs text-slate-500">{{ $row->nama_guru }}</p>
                        </td>
                        <td class="text-center font-semibold text-slate-700">{{ $row->total_pertemuan }}</td>
                        <td class="text-center text-zamrud font-semibold">{{ $row->total_hadir }}</td>
                        <td class="text-center text-slate-600">{{ $row->total_sakit }}</td>
                        <td class="text-center text-slate-600">{{ $row->total_izin }}</td>
                        <td class="text-center font-bold {{ $row->total_alfa > 0 ? 'text-red-600' : 'text-slate-500' }}">{{ $row->total_alfa }}</td>
                        <td class="text-right">
                            <x-admin.badge :warna="$rendah ? 'merah' : 'hijau'">
                                {{ number_format((float) $row->persentase_hadir, 1) }}%
                            </x-admin.badge>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="py-10 text-center text-xs text-slate-500">
                            Tidak ada data rekap absensi per mata pelajaran yang sesuai dengan filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin.tabel>
    @endif

    {{-- Pratinjau Laporan 2: Poin Pelanggaran Tahunan Siswa --}}
    @if ($jenis === 'poin_tahunan')
        <div class="flex items-center justify-between text-xs text-slate-600">
            <span>Menampilkan <strong>{{ $dataPoin->count() }}</strong> siswa untuk Tahun Ajaran <strong>{{ $tahunAjaran }}</strong>.</span>
            <span>Batas maksimal poin tahunan: <strong>{{ $batasPoinMaks }} Poin</strong>.</span>
        </div>

        <x-admin.tabel>
            <thead>
                <tr>
                    <th class="w-12 text-center">No.</th>
                    <th>Kelas</th>
                    <th>Siswa</th>
                    <th class="text-center">L/P</th>
                    <th class="text-center">Jumlah Kasus</th>
                    <th class="text-center">Total Poin</th>
                    <th class="text-center">Sisa Poin</th>
                    <th class="text-right">Status Kedisiplinan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataPoin as $idx => $row)
                    @php
                        $warnaBadge = match ($row->kategori_status) {
                            'kritis' => 'merah',
                            'sp1' => 'oranye',
                            'perhatian' => 'kuning',
                            default => 'hijau',
                        };
                        $labelStatus = match ($row->kategori_status) {
                            'kritis' => 'Kritis (>= 100)',
                            'sp1' => 'SP 1 (75 - 99)',
                            'perhatian' => 'Perhatian (30 - 74)',
                            default => 'Aman (< 30)',
                        };
                    @endphp
                    <tr>
                        <td class="text-center text-xs text-slate-500">{{ $idx + 1 }}</td>
                        <td class="font-semibold text-slate-900">{{ $row->nama_kelas }}</td>
                        <td>
                            <p class="font-semibold text-slate-900">{{ $row->nama_siswa }}</p>
                            <p class="text-xs text-slate-500">NIS {{ $row->nis }}{{ $row->nisn ? ' / NISN '.$row->nisn : '' }}</p>
                        </td>
                        <td class="text-center text-xs font-semibold text-slate-600">{{ $row->jenis_kelamin }}</td>
                        <td class="text-center font-semibold text-slate-700">{{ $row->jumlah_kasus }}</td>
                        <td class="text-center font-extrabold text-slate-900">{{ $row->total_poin }} / {{ $row->batas_poin_maksimal }}</td>
                        <td class="text-center font-semibold text-slate-700">{{ $row->sisa_poin }}</td>
                        <td class="text-right">
                            <x-admin.badge :warna="$warnaBadge">{{ $labelStatus }}</x-admin.badge>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-10 text-center text-xs text-slate-500">
                            Tidak ada data poin pelanggaran tahunan siswa yang sesuai dengan filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin.tabel>
    @endif

    {{-- Pratinjau Laporan 3: Rekap Penerbitan SP & Surat Panggilan --}}
    @if ($jenis === 'sp_panggilan')
        <div class="space-y-6">
            {{-- Tabel A: Surat Peringatan --}}
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-zamrud">A. Rekapitulasi Penerbitan Surat Peringatan ({{ $dataSpPanggilan['sp']->count() }} Dokumen)</h3>
                </div>
                <x-admin.tabel>
                    <thead>
                        <tr>
                            <th class="w-12 text-center">No.</th>
                            <th>Nomor Surat &amp; Tanggal</th>
                            <th>Siswa &amp; Kelas</th>
                            <th>Jalur / Tingkat</th>
                            <th>Dasar Penerbitan</th>
                            <th class="text-right">Status Pelacakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dataSpPanggilan['sp'] as $idx => $sp)
                            <tr>
                                <td class="text-center text-xs text-slate-500">{{ $idx + 1 }}</td>
                                <td>
                                    <p class="font-mono text-xs font-bold text-slate-900">{{ $sp->nomor_surat }}</p>
                                    <p class="text-xs text-slate-500">{{ $sp->tanggal_terbit?->format('d/m/Y') }}</p>
                                </td>
                                <td>
                                    <p class="font-semibold text-slate-900">{{ $sp->siswa?->nama_siswa ?? '-' }}</p>
                                    <p class="text-xs text-slate-500">NIS {{ $sp->siswa?->nis ?? '-' }} • Kelas {{ $sp->kelas?->nama_kelas ?? '-' }}</p>
                                </td>
                                <td>
                                    <span class="font-bold text-zamrud">{{ $sp->tingkat_sp ? 'SP '.$sp->tingkat_sp : 'Peringatan' }}</span>
                                    <span class="ml-1 text-xs text-slate-500">({{ strtoupper($sp->jalur) }})</span>
                                </td>
                                <td class="text-xs text-slate-700">
                                    @if ($sp->jalur === 'alfa')
                                        {{ $sp->jumlah_alfa_saat_terbit ?? 0 }} Alfa {{ $sp->mapel ? '• '.$sp->mapel->nama_mapel : '' }}
                                    @else
                                        {{ $sp->total_poin_saat_terbit ?? 0 }} Poin {{ $sp->aturanSanksiPoin ? '• '.$sp->aturanSanksiPoin->nama_sanksi : '' }}
                                    @endif
                                </td>
                                <td class="text-right">
                                    <x-admin.badge :warna="$sp->warnaBadgeStatus()">{{ $sp->labelStatus() }}</x-admin.badge>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-xs text-slate-500">Tidak ada dokumen Surat Peringatan pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-admin.tabel>
            </div>

            {{-- Tabel B: Surat Panggilan Orang Tua --}}
            <div class="space-y-2">
                <div class="flex items-center justify-between">
                    <h3 class="text-sm font-bold text-zamrud">B. Rekapitulasi Penerbitan Surat Panggilan Orang Tua ({{ $dataSpPanggilan['panggilan']->count() }} Dokumen)</h3>
                </div>
                <x-admin.tabel>
                    <thead>
                        <tr>
                            <th class="w-12 text-center">No.</th>
                            <th>Nomor &amp; Tanggal Surat</th>
                            <th>Siswa &amp; Kelas</th>
                            <th>Jadwal Pertemuan</th>
                            <th>Tempat &amp; Keperluan Umum</th>
                            <th class="text-right">Status Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($dataSpPanggilan['panggilan'] as $idx => $pg)
                            <tr>
                                <td class="text-center text-xs text-slate-500">{{ $idx + 1 }}</td>
                                <td>
                                    <p class="font-mono text-xs font-bold text-slate-900">{{ $pg->nomor_surat }}</p>
                                    <p class="text-xs text-slate-500">{{ $pg->tanggal_surat?->format('d/m/Y') }}</p>
                                </td>
                                <td>
                                    <p class="font-semibold text-slate-900">{{ $pg->siswa?->nama_siswa ?? '-' }}</p>
                                    <p class="text-xs text-slate-500">NIS {{ $pg->siswa?->nis ?? '-' }} • Kelas {{ $pg->kelas?->nama_kelas ?? '-' }}</p>
                                </td>
                                <td class="text-xs text-slate-700">
                                    <p class="font-semibold">{{ $pg->tanggal_pertemuan?->format('d/m/Y') }}</p>
                                    <p class="text-slate-500">Pukul {{ $pg->jam_pertemuan }}</p>
                                </td>
                                <td class="text-xs text-slate-700">
                                    <p class="font-semibold text-slate-800">{{ $pg->tempat_pertemuan }}</p>
                                    <p class="text-slate-500">{{ $pg->keperluan_umum }}</p>
                                </td>
                                <td class="text-right">
                                    <x-admin.badge :warna="$pg->warnaBadgeStatus()">{{ $pg->labelStatus() }}</x-admin.badge>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-xs text-slate-500">Tidak ada dokumen Surat Panggilan Orang Tua pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-admin.tabel>
            </div>
        </div>
    @endif
@endsection
