@extends('layouts.app')

@section('title', 'Mata Pelajaran')
@section('page_title', 'Mata Pelajaran')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Mapel</span>
@endsection

@section('content')
    <x-admin.header judul="Mata Pelajaran" subjudul="Daftar mata pelajaran sekolah yang dapat ditugaskan kepada guru pengampu.">
        <x-admin.button :href="route('admin.pengampu.index')" variant="secondary">Penugasan Pengampu</x-admin.button>
        <x-admin.button :href="route('admin.mapel.create')" variant="emas">+ Tambah Mapel</x-admin.button>
    </x-admin.header>

    <x-admin.card>
        <form method="GET" class="flex items-end gap-3">
            <x-admin.input name="q" label="Pencarian" :value="$cari" placeholder="Kode atau nama mapel" class="flex-1" />
            <x-admin.button>Cari</x-admin.button>
        </form>
    </x-admin.card>

    <x-admin.tabel>
        <thead>
            <tr><th>Kode</th><th>Nama Mata Pelajaran</th><th>Kelompok</th><th class="text-center">KKM</th><th>Status</th><th class="text-right">Aksi</th></tr>
        </thead>
        <tbody>
            @forelse ($daftarMapel as $item)
                <tr>
                    <td class="font-mono text-xs">{{ $item->kode_mapel }}</td>
                    <td class="font-semibold text-slate-800">{{ $item->nama_mapel }}</td>
                    <td>{{ $item->kelompok ?? '-' }}</td>
                    <td class="text-center">{{ $item->kkm ?? '-' }}</td>
                    <td><x-admin.badge :warna="$item->aktif ? 'hijau' : 'slate'">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</x-admin.badge></td>
                    <td>
                        <div class="flex items-center justify-end gap-1.5">
                            <x-admin.button :href="route('admin.mapel.edit', $item)" variant="secondary" size="sm">Ubah</x-admin.button>
                            <x-admin.hapus :action="route('admin.mapel.destroy', $item)" :pesan="'Hapus mapel '.$item->nama_mapel.'?'" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center text-slate-500">Belum ada data mata pelajaran.</td></tr>
            @endforelse
        </tbody>
    </x-admin.tabel>

    {{ $daftarMapel->links() }}
@endsection
