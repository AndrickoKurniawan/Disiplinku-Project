@extends('layouts.app')

@section('title', 'Daftar Siswa Perlu SP Jalur Alfa')
@section('page_title', 'Siswa Memenuhi Syarat SP Jalur Alfa')

@section('breadcrumb')
    <a href="{{ route($prefixRute.'.dashboard') }}" class="hover:text-zamrud">{{ $labelPeran }}</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Perlu SP Jalur Alfa</span>
@endsection

@section('content')
    <x-admin.header
        judul="Daftar Siswa Memenuhi Syarat SP (Jalur Alfa)"
        subjudul="Sumber data langsung dari view v_perlu_sp berdasarkan akumulasi Alfa per mata pelajaran (termasuk saldo awal siswa pindahan).">
        <x-admin.button :href="route($prefixRute.'.monitoring.index', ['semester_id' => $semesterId])" variant="secondary">Monitoring Kehadiran</x-admin.button>
        <x-admin.button :href="route($prefixRute.'.saldo-awal.index', ['semester_id' => $semesterId])" variant="emas">Kelola Saldo Awal</x-admin.button>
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
                name="kelas_id"
                label="Kelas"
                :value="$kelasId"
                :options="$daftarKelas->pluck('nama_kelas', 'id')->toArray()"
                placeholder="{{ $isWaliKelas ? 'Semua kelas binaan' : 'Semua kelas' }}"
            />
            <x-admin.button type="submit">Tampilkan</x-admin.button>
        </form>
    </x-admin.card>

    <x-admin.tabel>
        <thead>
            <tr>
                <th>Kelas</th>
                <th>Siswa</th>
                <th>Mata Pelajaran &amp; Guru</th>
                <th class="text-center">Total Alfa</th>
                <th class="text-center">Batas Aturan</th>
                <th class="text-center">Rekomendasi SP</th>
                <th>Tindakan &amp; Panggilan Ortu</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarPerluSp as $item)
                <tr>
                    <td class="font-semibold text-slate-800">{{ $item->nama_kelas }}</td>
                    <td>
                        <p class="font-semibold text-slate-800">{{ $item->nama_siswa }}</p>
                        <p class="font-mono text-[11px] text-slate-500">NIS {{ $item->nis }}</p>
                    </td>
                    <td>
                        <p class="font-medium text-slate-800">{{ $item->nama_mapel }}</p>
                        <p class="text-xs text-slate-500">{{ $item->nama_guru }}</p>
                    </td>
                    <td class="text-center">
                        <span class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-bold text-red-700">
                            {{ $item->total_alfa }} Alfa
                        </span>
                    </td>
                    <td class="text-center text-xs text-slate-600">&ge; {{ $item->batas_alfa }}</td>
                    <td class="text-center">
                        <x-admin.badge warna="{{ (int) $item->tingkat_sp >= 3 ? 'merah' : ((int) $item->tingkat_sp === 2 ? 'emas' : 'hijau') }}">
                            {{ $item->nama_sp }}
                        </x-admin.badge>
                    </td>
                    <td class="text-xs text-slate-700">
                        <p>{{ $item->tindakan ?: '-' }}</p>
                        @if ($item->perlu_panggilan_ortu)
                            <span class="mt-1 inline-flex items-center rounded bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">
                                Perlu Panggilan Orang Tua
                            </span>
                        @endif
                    </td>
                    <td class="text-right">
                        <x-admin.button
                            size="sm"
                            variant="emas"
                            :href="route($prefixRute.'.surat-peringatan.create', [
                                'jalur' => 'alfa',
                                'semester_id' => $item->semester_id,
                                'siswa_id' => $item->siswa_id,
                                'mapel_id' => $item->mapel_id,
                            ])">
                            Terbitkan SP
                        </x-admin.button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="py-10 text-center text-slate-500">
                        Tidak ada siswa yang memenuhi syarat SP jalur Alfa pada filter ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </x-admin.tabel>

    {{ $daftarPerluSp->links() }}
@endsection
