@extends('layouts.app')

@section('title', 'Matriks Bulanan Kehadiran')
@section('page_title', 'Matriks Bulanan Per Mapel')

@section('breadcrumb')
    <a href="{{ route('guru-mapel.dashboard') }}" class="hover:text-zamrud">Guru Mapel</a>
    <span>/</span>
    <a href="{{ route('guru-mapel.rekap.index', ['semester_id' => $semesterId, 'pengampu_id' => $pengampuId]) }}" class="hover:text-zamrud">Rekap Kehadiran</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Matriks Bulanan</span>
@endsection

@section('content')
    <x-admin.header judul="Matriks Ketidakhadiran Bulanan" subjudul="Ringkasan ketidakhadiran siswa per bulan dalam satu semester. Penanda merah muncul otomatis jika persentase kehadiran di bawah {{ $batasHadirMin }}%.">
        @if ($pengampuTerpilih)
            <x-admin.button
                :href="route('guru-mapel.rekap.matriks.cetak-pdf', ['pengampu_id' => $pengampuTerpilih->id])"
                target="_blank"
                rel="noopener"
                variant="emas">
                Cetak PDF
            </x-admin.button>
            <x-admin.button
                :href="route('guru-mapel.rekap.matriks.export-excel', ['pengampu_id' => $pengampuTerpilih->id])">
                Export Excel
            </x-admin.button>
        @endif
        <x-admin.button :href="route('guru-mapel.rekap.index', ['semester_id' => $semesterId, 'pengampu_id' => $pengampuId])" variant="secondary">
            Kembali ke Rekap Semester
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
            <x-admin.button type="submit">Tampilkan Matriks</x-admin.button>
        </form>
    </x-admin.card>

    @if ($pengampuTerpilih)
        <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">
                        {{ $pengampuTerpilih->mapel?->nama_mapel }} — Kelas {{ $pengampuTerpilih->kelas?->nama_kelas }}
                    </h2>
                    <p class="text-xs text-slate-500">Semester {{ $pengampuTerpilih->semester?->nama_semester }}</p>
                </div>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-red-200 bg-red-50 px-3 py-1 text-xs font-semibold text-red-700">
                    Batas Min Hadir: {{ $batasHadirMin }}%
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full border-collapse text-xs">
                    <thead class="bg-slate-100 text-slate-700">
                        <tr>
                            <th rowspan="3" class="border border-slate-200 px-2.5 py-2 text-center">No</th>
                            <th rowspan="3" class="min-w-[180px] border border-slate-200 px-3 py-2 text-left">Nama Siswa</th>
                            <th colspan="{{ count($bulanSemester) * 3 }}" class="border border-slate-200 bg-zamrud/10 px-3 py-1.5 text-center font-bold text-zamrud">
                                Ketidakhadiran / Bulan / Alasan
                            </th>
                            <th colspan="3" rowspan="2" class="border border-slate-200 bg-emas/20 px-3 py-1.5 text-center font-bold text-slate-800">
                                Total Semester
                            </th>
                            <th rowspan="3" class="border border-slate-200 bg-slate-200/70 px-3 py-2 text-center font-bold">% Hadir</th>
                        </tr>
                        <tr>
                            @foreach ($bulanSemester as $namaBulan)
                                <th colspan="3" class="border border-slate-200 px-2 py-1 text-center font-semibold">{{ $namaBulan }}</th>
                            @endforeach
                        </tr>
                        <tr>
                            @foreach ($bulanSemester as $namaBulan)
                                <th class="border border-slate-200 px-1.5 py-1 text-center text-sky-700">S</th>
                                <th class="border border-slate-200 px-1.5 py-1 text-center text-amber-700">I</th>
                                <th class="border border-slate-200 px-1.5 py-1 text-center text-red-700">A</th>
                            @endforeach
                            <th class="border border-slate-200 bg-emas/10 px-2 py-1 text-center text-sky-700">S</th>
                            <th class="border border-slate-200 bg-emas/10 px-2 py-1 text-center text-amber-700">I</th>
                            <th class="border border-slate-200 bg-emas/10 px-2 py-1 text-center text-red-700">A</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($barisMatriks as $index => $siswa)
                            @php
                                $diBawahBatas = (float) $siswa->persentase_hadir < $batasHadirMin;
                            @endphp
                            <tr class="{{ $diBawahBatas ? 'bg-red-50/90 text-red-900' : 'bg-white hover:bg-slate-50/80' }}">
                                <td class="border border-slate-200 px-2.5 py-2 text-center">{{ $index + 1 }}</td>
                                <td class="border border-slate-200 px-3 py-2 font-semibold whitespace-nowrap">
                                    {{ $siswa->nama_siswa }}
                                </td>
                                @foreach ($bulanSemester as $nomorBulan => $namaBulan)
                                    @php $b = $siswa->per_bulan[$nomorBulan] ?? ['sakit' => 0, 'izin' => 0, 'alfa' => 0]; @endphp
                                    <td class="border border-slate-200 px-1.5 py-2 text-center {{ $b['sakit'] > 0 ? 'font-semibold text-sky-700' : 'text-slate-300' }}">{{ $b['sakit'] }}</td>
                                    <td class="border border-slate-200 px-1.5 py-2 text-center {{ $b['izin'] > 0 ? 'font-semibold text-amber-700' : 'text-slate-300' }}">{{ $b['izin'] }}</td>
                                    <td class="border border-slate-200 px-1.5 py-2 text-center {{ $b['alfa'] > 0 ? 'font-bold text-red-700' : 'text-slate-300' }}">{{ $b['alfa'] }}</td>
                                @endforeach
                                <td class="border border-slate-200 bg-amber-50/40 px-2 py-2 text-center font-semibold">{{ $siswa->total_sakit }}</td>
                                <td class="border border-slate-200 bg-amber-50/40 px-2 py-2 text-center font-semibold">{{ $siswa->total_izin }}</td>
                                <td class="border border-slate-200 bg-amber-50/40 px-2 py-2 text-center font-bold {{ (int) $siswa->total_alfa > 0 ? 'text-red-700' : '' }}">{{ $siswa->total_alfa }}</td>
                                <td class="border border-slate-200 px-2.5 py-2 text-center">
                                    <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-bold {{ $diBawahBatas ? 'bg-red-600 text-white' : 'bg-emerald-100 text-zamrud' }}">
                                        {{ number_format((float) $siswa->persentase_hadir, 1) }}%
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ (count($bulanSemester) * 3) + 6 }}" class="border border-slate-200 py-10 text-center text-slate-500">
                                    Belum ada data absensi untuk ditampilkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <x-admin.card>
            <p class="py-6 text-center text-sm text-slate-500">Tidak ada kelas & mata pelajaran yang diampu pada semester terpilih.</p>
        </x-admin.card>
    @endif
@endsection