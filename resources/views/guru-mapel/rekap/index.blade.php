@extends('layouts.app')

@section('title', 'Rekap Kehadiran Per Mapel')
@section('page_title', 'Rekap Kehadiran Per Mapel')

@section('breadcrumb')
    <a href="{{ route('guru-mapel.dashboard') }}" class="hover:text-zamrud">Guru Mapel</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Rekap Kehadiran</span>
@endsection

@section('content')
    <x-admin.header judul="Rekap Kehadiran Semester" subjudul="Data dihitung dari view v_rekap_mapel_semester termasuk saldo awal siswa pindahan. Penanda merah otomatis jika kehadiran < {{ $batasHadirMin }}%.">
        @if ($pengampuTerpilih)
            <x-admin.button
                :href="route('guru-mapel.rekap.cetak-pdf', ['pengampu_id' => $pengampuTerpilih->id])"
                target="_blank"
                rel="noopener"
                variant="secondary">
                Cetak PDF
            </x-admin.button>
            <x-admin.button
                :href="route('guru-mapel.rekap.export-excel', ['pengampu_id' => $pengampuTerpilih->id])">
                Export Excel
            </x-admin.button>
        @endif
        <x-admin.button :href="route('guru-mapel.rekap.matriks', ['semester_id' => $semesterId, 'pengampu_id' => $pengampuId])" variant="emas">
            Lihat Matriks Bulanan
        </x-admin.button>
    </x-admin.header>

    <x-admin.card>
        <form method="GET" class="grid gap-3 sm:grid-cols-3 sm:items-end">
            <x-admin.select
                name="semester_id"
                label="Semester"
                :value="$semesterId"
                :options="$daftarSemester->pluck('nama_semester', 'id')->toArray()"
                placeholder="Pilih semester"
            />
            <x-admin.select
                name="pengampu_id"
                label="Kelas & Mata Pelajaran"
                :value="$pengampuId"
                :options="$daftarPengampu->mapWithKeys(fn ($p) => [$p->id => ($p->kelas?->nama_kelas ?? '').' — '.($p->mapel?->nama_mapel ?? '')])->toArray()"
                placeholder="Pilih kelas & mapel"
            />
            <x-admin.button type="submit">Tampilkan Rekap</x-admin.button>
        </form>
    </x-admin.card>

    @if ($pengampuTerpilih)
        <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">
                        {{ $pengampuTerpilih->mapel?->nama_mapel }} — Kelas {{ $pengampuTerpilih->kelas?->nama_kelas }}
                    </h2>
                    <p class="text-xs text-slate-500">
                        Semester {{ $pengampuTerpilih->semester?->nama_semester }} &middot; Batas minimal hadir: <strong class="text-red-600">{{ $batasHadirMin }}%</strong>
                    </p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-3 py-1 text-xs font-semibold text-red-700">
                    <span class="h-2 w-2 rounded-full bg-red-600"></span>
                    Merah = Kehadiran &lt; {{ $batasHadirMin }}%
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-600 uppercase">
                        <tr>
                            <th class="px-4 py-3 text-center">No</th>
                            <th class="px-4 py-3">NIS</th>
                            <th class="px-4 py-3">Nama Siswa</th>
                            <th class="px-4 py-3 text-center">Pertemuan</th>
                            <th class="px-4 py-3 text-center">Hadir</th>
                            <th class="px-4 py-3 text-center">S</th>
                            <th class="px-4 py-3 text-center">I</th>
                            <th class="px-4 py-3 text-center">A</th>
                            <th class="px-4 py-3 text-center">Saldo Awal (S/I/A)</th>
                            <th class="px-4 py-3 text-center">% Hadir</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($rekapSiswa as $index => $row)
                            @php
                                $diBawahBatas = (float) $row->persentase_hadir < $batasHadirMin;
                            @endphp
                            <tr class="{{ $diBawahBatas ? 'bg-red-50/80 text-red-900 hover:bg-red-100/70' : 'bg-white hover:bg-slate-50/70' }}">
                                <td class="px-4 py-2.5 text-center text-xs">{{ $index + 1 }}</td>
                                <td class="px-4 py-2.5 font-mono text-xs">{{ $row->nis }}</td>
                                <td class="px-4 py-2.5 font-semibold">
                                    {{ $row->nama_siswa }}
                                    @if ($diBawahBatas)
                                        <span class="ml-1.5 inline-flex items-center rounded bg-red-600 px-1.5 py-0.5 text-[10px] font-bold text-white">RENDAH</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-center">{{ $row->total_pertemuan }}</td>
                                <td class="px-4 py-2.5 text-center font-semibold text-zamrud">{{ $row->total_hadir }}</td>
                                <td class="px-4 py-2.5 text-center">{{ $row->total_sakit }}</td>
                                <td class="px-4 py-2.5 text-center">{{ $row->total_izin }}</td>
                                <td class="px-4 py-2.5 text-center font-semibold {{ (int) $row->total_alfa > 0 ? 'text-red-700' : '' }}">{{ $row->total_alfa }}</td>
                                <td class="px-4 py-2.5 text-center text-xs text-slate-500">
                                    {{ $row->saldo_sakit }}/{{ $row->saldo_izin }}/{{ $row->saldo_alfa }}
                                </td>
                                <td class="px-4 py-2.5 text-center">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-bold {{ $diBawahBatas ? 'bg-red-600 text-white' : 'bg-emerald-100 text-zamrud' }}">
                                        {{ number_format((float) $row->persentase_hadir, 1) }}%
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="py-10 text-center text-slate-500">Belum ada data siswa untuk kelas &amp; mapel ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <x-admin.card>
            <p class="py-6 text-center text-sm text-slate-500">Tidak ada kelas &amp; mata pelajaran yang diampu pada semester terpilih.</p>
        </x-admin.card>
    @endif
@endsection