@extends('layouts.app')

@section('title', 'Saldo Awal Absensi Siswa Pindahan')
@section('page_title', 'Kelola Saldo Awal Absensi')

@section('breadcrumb')
    <a href="{{ route($prefixRute.'.dashboard') }}" class="hover:text-zamrud">{{ $labelPeran }}</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Saldo Awal Absensi</span>
@endsection

@section('content')
    <x-admin.header
        judul="Saldo Awal Absensi Siswa Pindahan"
        subjudul="Catat rekap S/I/A bawaan bagi siswa pindahan di tengah semester per mata pelajaran agar perhitungan v_rekap_mapel_semester & v_perlu_sp akurat.">
        <x-admin.button :href="route($prefixRute.'.monitoring.index', ['semester_id' => $semesterId])" variant="secondary">Monitoring Kehadiran</x-admin.button>
        <x-admin.button :href="route($prefixRute.'.perlu-sp.index', ['semester_id' => $semesterId])" variant="emas">Daftar Perlu SP</x-admin.button>
    </x-admin.header>

    <x-admin.card judul="Tambah / Perbarui Saldo Awal Siswa Pindahan">
        <form method="POST" action="{{ route($prefixRute.'.saldo-awal.store') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
            <x-admin.select
                name="semester_id"
                label="Semester"
                required
                :value="$semesterId"
                :options="$daftarSemester->pluck('nama_semester', 'id')->toArray()"
            />
            <x-admin.select
                name="siswa_id"
                label="Siswa"
                required
                :options="$daftarAnggota->mapWithKeys(fn ($a) => [$a->siswa_id => ($a->kelas?->nama_kelas ?? '-').' — '.$a->siswa->nama_siswa.' ('.$a->siswa->nis.')'])->toArray()"
                placeholder="Pilih siswa"
            />
            <x-admin.select
                name="mapel_id"
                label="Mata Pelajaran"
                required
                :options="$daftarMapel->pluck('nama_mapel', 'id')->toArray()"
                placeholder="Pilih mapel"
            />
            <x-admin.input name="catatan" label="Catatan (Opsional)" placeholder="Misal: Pindahan dari SMPN ..." />

            <x-admin.input name="sakit" label="Saldo Sakit (S)" type="number" min="0" value="0" required />
            <x-admin.input name="izin" label="Saldo Izin (I)" type="number" min="0" value="0" required />
            <x-admin.input name="alfa" label="Saldo Alfa (A)" type="number" min="0" value="0" required />

            <div class="flex items-end">
                <x-admin.button type="submit" variant="primary" class="w-full">Simpan Saldo Awal</x-admin.button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.card>
        <form method="GET" class="flex flex-wrap items-end gap-3">
            <div class="w-64">
                <x-admin.select
                    name="semester_id"
                    label="Filter Semester"
                    :value="$semesterId"
                    :options="$daftarSemester->pluck('nama_semester', 'id')->toArray()"
                />
            </div>
            <x-admin.button type="submit" variant="secondary">Tampilkan</x-admin.button>
        </form>
    </x-admin.card>

    <x-admin.tabel>
        <thead>
            <tr>
                <th>Siswa</th>
                <th>Mata Pelajaran</th>
                <th class="text-center">Sakit</th>
                <th class="text-center">Izin</th>
                <th class="text-center">Alfa</th>
                <th>Catatan</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarSaldo as $saldo)
                <tr>
                    <td>
                        <p class="font-semibold text-slate-800">{{ $saldo->siswa?->nama_siswa }}</p>
                        <p class="text-xs text-slate-500">
                            NIS {{ $saldo->siswa?->nis }} &middot; Kelas {{ $saldo->siswa?->anggotaKelas->firstWhere('aktif', true)?->kelas?->nama_kelas ?? '-' }}
                        </p>
                    </td>
                    <td class="font-medium text-slate-700">{{ $saldo->mapel?->nama_mapel }}</td>
                    <td colspan="4">
                        <form method="POST" action="{{ route($prefixRute.'.saldo-awal.update', $saldo) }}" class="flex flex-wrap items-center gap-2">
                            @csrf
                            @method('PUT')
                            <input type="number" name="sakit" min="0" value="{{ $saldo->sakit }}" class="w-16 rounded-lg border border-slate-300 px-2 py-1 text-center text-xs" title="Sakit">
                            <input type="number" name="izin" min="0" value="{{ $saldo->izin }}" class="w-16 rounded-lg border border-slate-300 px-2 py-1 text-center text-xs" title="Izin">
                            <input type="number" name="alfa" min="0" value="{{ $saldo->alfa }}" class="w-16 rounded-lg border border-red-300 px-2 py-1 text-center text-xs font-semibold text-red-700" title="Alfa">
                            <input type="text" name="catatan" value="{{ $saldo->catatan }}" placeholder="Catatan..." class="min-w-[160px] flex-1 rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                            <x-admin.button type="submit" variant="secondary" size="sm">Simpan</x-admin.button>
                        </form>
                    </td>
                    <td class="text-right">
                        <x-admin.hapus :action="route($prefixRute.'.saldo-awal.destroy', $saldo)" pesan="Hapus saldo awal absensi siswa ini?" />
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="py-10 text-center text-slate-500">Belum ada data saldo awal absensi pada semester ini.</td>
                </tr>
            @endforelse
        </tbody>
    </x-admin.tabel>

    {{ $daftarSaldo->links() }}
@endsection
