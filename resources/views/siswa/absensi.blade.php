@extends('layouts.app')

@section('title', 'Kehadiran Saya')
@section('page_title', 'Rekap & Riwayat Kehadiran Saya')

@section('breadcrumb')
    <a href="{{ route('siswa.dashboard') }}" class="hover:text-zamrud">Beranda Siswa</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Kehadiran Saya</span>
@endsection

@section('content')
    <x-admin.header
        judul="Kehadiran Belajar Saya"
        subjudul="Rekap kehadiran per mata pelajaran serta catatan kehadiran pada setiap pertemuan tatap muka (batas minimum kehadiran {{ $batas['batas_hadir_min'] }}%).">
    </x-admin.header>

    {{-- Filter Semester, Mapel, dan Status --}}
    <x-admin.card>
        <form method="GET" action="{{ route('siswa.absensi') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
            <x-admin.select
                name="semester_id"
                label="Semester"
                :value="$semesterId"
                :options="$daftarSemester->pluck('nama_semester', 'id')->all()"
            />
            <x-admin.select
                name="mapel_id"
                label="Mata Pelajaran"
                :value="$mapelId ?: null"
                :options="$opsiMapel"
                placeholder="Semua mata pelajaran"
            />
            <x-admin.select
                name="status"
                label="Status Pertemuan"
                :value="$filterStatus"
                :options="[
                    'H' => 'Hadir (H)',
                    'T' => 'Terlambat (T)',
                    'S' => 'Sakit (S)',
                    'I' => 'Izin (I)',
                    'A' => 'Alfa / Tanpa Keterangan (A)',
                ]"
                placeholder="Semua status"
            />
            <div class="flex gap-2">
                <x-admin.button type="submit">Tampilkan</x-admin.button>
                <x-admin.button :href="route('siswa.absensi')" variant="secondary">Reset</x-admin.button>
            </div>
        </form>
    </x-admin.card>

    {{-- Tabel Rekap per Mata Pelajaran (v_rekap_mapel_semester) --}}
    <div class="space-y-2.5">
        <h3 class="text-sm font-bold text-slate-800">
            Rekap Kehadiran per Mata Pelajaran
            @if ($semesterTerpilih)
                <span class="font-normal text-slate-500">({{ $semesterTerpilih->nama_semester }})</span>
            @endif
        </h3>

        <x-admin.tabel>
            <thead>
                <tr>
                    <th>Mata Pelajaran</th>
                    <th>Guru Pengampu</th>
                    <th class="text-center">Pertemuan</th>
                    <th class="text-center">Hadir</th>
                    <th class="text-center">Sakit</th>
                    <th class="text-center">Izin</th>
                    <th class="text-center">Alfa</th>
                    <th class="text-right">Persentase</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rekapMapel as $baris)
                    @php
                        $persen = (float) $baris->persentase_hadir;
                        $rendah = (int) $baris->total_pertemuan > 0 && $persen < $batas['batas_hadir_min'];
                    @endphp
                    <tr>
                        <td>
                            <p class="font-semibold text-slate-800">{{ $baris->nama_mapel }}</p>
                            <p class="font-mono text-xs text-slate-500">{{ $baris->kode_mapel }} &bull; Kelas {{ $baris->nama_kelas }}</p>
                        </td>
                        <td class="text-slate-700">{{ $baris->nama_guru }}</td>
                        <td class="text-center font-mono">{{ $baris->total_pertemuan }}</td>
                        <td class="text-center font-mono font-semibold text-emerald-700">{{ $baris->total_hadir }}</td>
                        <td class="text-center font-mono text-amber-700">{{ $baris->total_sakit }}</td>
                        <td class="text-center font-mono text-sky-700">{{ $baris->total_izin }}</td>
                        <td class="text-center font-mono {{ (int) $baris->total_alfa > 0 ? 'font-bold text-red-600' : 'text-slate-500' }}">{{ $baris->total_alfa }}</td>
                        <td class="text-right">
                            <x-admin.badge :warna="$rendah ? 'merah' : 'hijau'">
                                {{ number_format($persen, 1) }}%
                            </x-admin.badge>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="py-10 text-center text-slate-500">
                            Belum ada data rekap kehadiran mata pelajaran untuk filter yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin.tabel>
    </div>

    {{-- Riwayat Pertemuan Tatap Muka --}}
    <div class="space-y-2.5">
        <h3 class="text-sm font-bold text-slate-800">Riwayat Pertemuan Tatap Muka</h3>

        <x-admin.tabel>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Mata Pelajaran</th>
                    <th class="text-center">Pertemuan</th>
                    <th>Materi / Topik</th>
                    <th class="text-center">Status</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($riwayatPertemuan as $pt)
                    @php
                        [$labelHadir, $warnaHadir] = match ($pt->status_kehadiran) {
                            'S' => ['Sakit', 'kuning'],
                            'I' => ['Izin', 'emas'],
                            'A' => ['Alfa', 'merah'],
                            'T' => ['Terlambat', 'oranye'],
                            default => ['Hadir', 'hijau'],
                        };
                    @endphp
                    <tr>
                        <td class="whitespace-nowrap">
                            <p class="font-medium text-slate-800">{{ \Illuminate\Support\Carbon::parse($pt->tanggal)->format('d/m/Y') }}</p>
                            @if ($pt->jam_ke)
                                <p class="text-xs text-slate-500">Jam ke-{{ $pt->jam_ke }}</p>
                            @endif
                        </td>
                        <td>
                            <p class="font-semibold text-slate-800">{{ $pt->nama_mapel }}</p>
                            <p class="text-xs text-slate-500">{{ $pt->nama_guru }}</p>
                        </td>
                        <td class="text-center font-mono text-xs font-semibold text-slate-700">Ke-{{ $pt->pertemuan_ke }}</td>
                        <td class="text-xs text-slate-700">{{ $pt->materi ?: '-' }}</td>
                        <td class="text-center">
                            <x-admin.badge :warna="$warnaHadir">{{ $labelHadir }}</x-admin.badge>
                        </td>
                        <td class="text-xs text-slate-600">{{ $pt->keterangan ?: '-' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-10 text-center text-slate-500">
                            Belum ada pertemuan tatap muka tercatat untuk filter yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin.tabel>

        {{ $riwayatPertemuan->links() }}
    </div>
@endsection
