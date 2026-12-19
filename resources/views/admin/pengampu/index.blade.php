@extends('layouts.app')

@section('title', 'Penugasan Pengampu')
@section('page_title', 'Penugasan Pengampu')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Pengampu</span>
@endsection

@section('content')
    <x-admin.header judul="Penugasan Guru Pengampu" subjudul="Atur penugasan guru pada setiap mata pelajaran dan kelas. Satu mata pelajaran di satu kelas hanya diampu oleh satu guru.">
        <x-admin.button :href="route('admin.pengampu.create', ['semester_id' => $semesterId])" variant="emas">+ Tambah Penugasan</x-admin.button>
    </x-admin.header>

    <x-admin.card>
        <form method="GET" class="grid gap-3 sm:grid-cols-4 sm:items-end">
            <x-admin.select name="semester_id" label="Semester" :value="$semesterId" :options="$opsiSemester" placeholder="Semua semester" />
            <x-admin.select name="kelas_id" label="Kelas" :value="$kelasId" :options="$opsiKelas" placeholder="Semua kelas" />
            <x-admin.select name="guru_id" label="Guru" :value="$guruId" :options="$opsiGuru" placeholder="Semua guru" />
            <x-admin.button>Tampilkan</x-admin.button>
        </form>
    </x-admin.card>

    <x-admin.tabel>
        <thead>
            <tr><th>Kelas</th><th>Mata Pelajaran</th><th>Guru Pengampu</th><th>Semester</th><th class="text-center">JP/Minggu</th><th>Status</th><th class="text-right">Aksi</th></tr>
        </thead>
        <tbody>
            @forelse ($daftarPengampu as $item)
                <tr>
                    <td class="font-semibold text-slate-800">{{ $item->kelas?->nama_kelas }}</td>
                    <td>{{ $item->mapel?->nama_mapel }}</td>
                    <td>{{ $item->guru?->nama_lengkap }}</td>
                    <td class="text-xs text-slate-600">{{ $item->semester?->nama_semester }}</td>
                    <td class="text-center">{{ $item->jam_per_minggu ?? '-' }}</td>
                    <td><x-admin.badge :warna="$item->aktif ? 'hijau' : 'slate'">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</x-admin.badge></td>
                    <td>
                        <div class="flex items-center justify-end gap-1.5">
                            <x-admin.button :href="route('admin.pengampu.edit', $item)" variant="secondary" size="sm">Ubah</x-admin.button>
                            <x-admin.hapus :action="route('admin.pengampu.destroy', $item)" pesan="Hapus penugasan pengampu ini?" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-10 text-center text-slate-500">Belum ada penugasan pengampu.</td></tr>
            @endforelse
        </tbody>
    </x-admin.tabel>

    {{ $daftarPengampu->links() }}
@endsection
