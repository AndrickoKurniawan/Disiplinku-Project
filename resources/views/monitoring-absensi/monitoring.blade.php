@extends('layouts.app')

@section('title', 'Monitoring Kehadiran Per Mapel')
@section('page_title', 'Monitoring Kehadiran Per Mapel')

@section('breadcrumb')
    <a href="{{ route($prefixRute.'.dashboard') }}" class="hover:text-zamrud">{{ $labelPeran }}</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Monitoring Kehadiran</span>
@endsection

@section('content')
    <x-admin.header
        judul="Monitoring Persentase Kehadiran Per Mapel"
        subjudul="{{ $isWaliKelas ? 'Pantau kehadiran siswa kelas binaan pada setiap mata pelajaran.' : 'Pantau kehadiran siswa seluruh sekolah per mata pelajaran.' }} Penanda merah otomatis jika < {{ $batasHadirMin }}%.">
        <x-admin.button :href="route($prefixRute.'.saldo-awal.index', ['semester_id' => $semesterId])" variant="secondary">Saldo Awal Pindahan</x-admin.button>
        <x-admin.button :href="route($prefixRute.'.perlu-sp.index', ['semester_id' => $semesterId])" variant="emas">Daftar Perlu SP Alfa</x-admin.button>
    </x-admin.header>

    <x-admin.card>
        <form method="GET" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
            <x-admin.select
                name="semester_id"
                label="Semester"
                :value="$semesterId"
                :options="$daftarSemester->pluck('nama_semester', 'id')->toArray()"
                placeholder="Pilih semester"
            />
            <x-admin.select
                name="kelas_id"
                label="Kelas"
                :value="$kelasId"
                :options="$daftarKelas->pluck('nama_kelas', 'id')->toArray()"
                placeholder="{{ $isWaliKelas ? 'Semua kelas binaan' : 'Semua kelas' }}"
            />
            <x-admin.select
                name="mapel_id"
                label="Mata Pelajaran"
                :value="$mapelId"
                :options="$daftarMapel->pluck('nama_mapel', 'id')->toArray()"
                placeholder="Semua mapel"
            />
            <div class="flex items-center gap-2 pb-2">
                <input
                    id="hanya_rendah"
                    type="checkbox"
                    name="hanya_rendah"
                    value="1"
                    @checked($hanyaRendah)
                    class="h-4 w-4 rounded border-slate-300 text-zamrud focus:ring-zamrud"
                >
                <label for="hanya_rendah" class="text-xs font-medium text-slate-700">Hanya &lt; {{ $batasHadirMin }}%</label>
            </div>
            <x-admin.button type="submit">Tampilkan</x-admin.button>
        </form>
    </x-admin.card>

    <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-600 uppercase">
                    <tr>
                        <th class="px-4 py-3">Kelas</th>
                        <th class="px-4 py-3">Siswa</th>
                        <th class="px-4 py-3">Mata Pelajaran</th>
                        <th class="px-4 py-3">Guru Pengampu</th>
                        <th class="px-4 py-3 text-center">Pertemuan</th>
                        <th class="px-4 py-3 text-center">Hadir</th>
                        <th class="px-4 py-3 text-center">S</th>
                        <th class="px-4 py-3 text-center">I</th>
                        <th class="px-4 py-3 text-center">A</th>
                        <th class="px-4 py-3 text-center">% Hadir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($rekapList as $row)
                        @php
                            $diBawahBatas = (float) $row->persentase_hadir < $batasHadirMin;
                        @endphp
                        <tr class="{{ $diBawahBatas ? 'bg-red-50/80 text-red-900 hover:bg-red-100/70' : 'bg-white hover:bg-slate-50/70' }}">
                            <td class="px-4 py-2.5 font-semibold">{{ $row->nama_kelas }}</td>
                            <td class="px-4 py-2.5">
                                <p class="font-semibold">{{ $row->nama_siswa }}</p>
                                <p class="font-mono text-[11px] text-slate-500">NIS {{ $row->nis }}</p>
                            </td>
                            <td class="px-4 py-2.5 font-medium">{{ $row->nama_mapel }}</td>
                            <td class="px-4 py-2.5 text-xs text-slate-600">{{ $row->nama_guru }}</td>
                            <td class="px-4 py-2.5 text-center">{{ $row->total_pertemuan }}</td>
                            <td class="px-4 py-2.5 text-center font-semibold text-zamrud">{{ $row->total_hadir }}</td>
                            <td class="px-4 py-2.5 text-center">{{ $row->total_sakit }}</td>
                            <td class="px-4 py-2.5 text-center">{{ $row->total_izin }}</td>
                            <td class="px-4 py-2.5 text-center font-bold {{ (int) $row->total_alfa > 0 ? 'text-red-700' : '' }}">{{ $row->total_alfa }}</td>
                            <td class="px-4 py-2.5 text-center">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-bold {{ $diBawahBatas ? 'bg-red-600 text-white' : 'bg-emerald-100 text-zamrud' }}">
                                    {{ number_format((float) $row->persentase_hadir, 1) }}%
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="py-10 text-center text-slate-500">Tidak ada data rekap kehadiran untuk filter yang dipilih.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{ $rekapList->links() }}
@endsection
