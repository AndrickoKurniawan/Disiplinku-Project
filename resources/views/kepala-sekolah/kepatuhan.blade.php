@extends('layouts.app')

@section('title', 'Pemantauan Kepatuhan Input Absensi Guru')
@section('page_title', 'Kepatuhan Input Absensi Guru Mata Pelajaran')

@section('breadcrumb')
    <a href="{{ route('kepala-sekolah.dashboard') }}" class="hover:text-zamrud">Kepala Sekolah</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Kepatuhan Input Absensi</span>
@endsection

@section('content')
    @php
        $totalPenugasan = $daftarPengampu->count();
        $sudahInput = $daftarPengampu->where('pertemuan_count', '>', 0)->count();
        $belumInput = $totalPenugasan - $sudahInput;
    @endphp

    <x-admin.header
        judul="Pemantauan Kepatuhan Input Absensi Guru"
        subjudul="Pantau jumlah pertemuan yang telah diisi serta tanggal pencatatan absensi terakhir dari setiap guru dan kelas yang diampu.">
        <x-admin.badge warna="hijau">{{ $sudahInput }} Aktif Mencatat</x-admin.badge>
        <x-admin.badge :warna="$belumInput > 0 ? 'merah' : 'hijau'">{{ $belumInput }} Belum Input</x-admin.badge>
    </x-admin.header>

    <x-admin.card>
        <form method="GET" action="{{ route('kepala-sekolah.kepatuhan.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 lg:items-end">
            <x-admin.select
                name="semester_id"
                label="Semester"
                :value="$semesterId"
                :options="$daftarSemester->mapWithKeys(fn ($s) => [$s->id => $s->tahun_ajaran . ' - ' . ucfirst($s->semester) . ($s->aktif ? ' (Aktif)' : '')])->toArray()"
            />
            <x-admin.select
                name="guru_id"
                label="Guru Pengampu"
                :value="$guruId"
                :options="$daftarGuru->pluck('nama_lengkap', 'id')->toArray()"
                placeholder="Semua guru"
            />
            <x-admin.select
                name="kelas_id"
                label="Kelas"
                :value="$kelasId"
                :options="$daftarKelas->pluck('nama_kelas', 'id')->toArray()"
                placeholder="Semua kelas"
            />
            <div class="flex gap-2">
                <x-admin.button type="submit">Tampilkan</x-admin.button>
                <x-admin.button :href="route('kepala-sekolah.kepatuhan.index')" variant="secondary">Reset</x-admin.button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.tabel>
        <thead>
            <tr>
                <th class="w-12 text-center">No.</th>
                <th>Guru Pengampu</th>
                <th>Kelas</th>
                <th>Mata Pelajaran</th>
                <th class="text-center">Beban Jam</th>
                <th class="text-center">Pertemuan Tercatat</th>
                <th class="text-right">Tanggal Input Terakhir</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarPengampu as $idx => $pg)
                <tr>
                    <td class="text-center text-xs text-slate-500">{{ $idx + 1 }}</td>
                    <td class="font-semibold text-slate-900">{{ $pg->guru?->nama_lengkap ?? '-' }}</td>
                    <td class="font-semibold text-slate-800">Kelas {{ $pg->kelas?->nama_kelas ?? '-' }}</td>
                    <td>
                        <span class="font-medium text-slate-800">{{ $pg->mapel?->nama_mapel ?? '-' }}</span>
                        <span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[11px] text-slate-600">{{ $pg->mapel?->kode_mapel }}</span>
                    </td>
                    <td class="text-center text-xs text-slate-600">{{ $pg->jam_per_minggu }} JP</td>
                    <td class="text-center">
                        <x-admin.badge :warna="$pg->pertemuan_count > 0 ? 'hijau' : 'merah'">
                            {{ $pg->pertemuan_count }} Sesi
                        </x-admin.badge>
                    </td>
                    <td class="text-right text-xs text-slate-600">
                        {{ $pg->tanggal_pertemuan_terakhir ? date('d/m/Y', strtotime($pg->tanggal_pertemuan_terakhir)) : 'Belum ada sesi' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="py-10 text-center text-xs text-slate-500">Belum ada data penugasan pengampu pada filter terpilih.</td>
                </tr>
            @endforelse
        </tbody>
    </x-admin.tabel>
@endsection
