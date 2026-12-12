@extends('layouts.app')

@section('title', 'Data Guru')
@section('page_title', 'Data Guru')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Guru</span>
@endsection

@section('content')
    <x-admin.header judul="Data Guru" subjudul="Kelola data guru dan buat akun pengguna dari data guru.">
        <x-admin.button :href="route('admin.guru.create')" variant="emas">+ Tambah Guru</x-admin.button>
    </x-admin.header>

    <x-admin.card>
        <form method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <x-admin.input name="q" label="Pencarian" :value="$cari" placeholder="Nama, NIP, atau NUPTK" class="flex-1" />
            <x-admin.select name="status" label="Status" :value="$status" :options="['1' => 'Aktif', '0' => 'Nonaktif']" placeholder="Semua" />
            <x-admin.button>Cari</x-admin.button>
        </form>
    </x-admin.card>

    <x-admin.tabel>
        <thead>
            <tr>
                <th>Nama Lengkap</th>
                <th>NIP / NUPTK</th>
                <th>Jabatan</th>
                <th>Akun</th>
                <th>Status</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarGuru as $guru)
                <tr>
                    <td class="font-semibold text-slate-800">{{ $guru->nama_lengkap }}</td>
                    <td class="font-mono text-xs text-slate-600">{{ $guru->nip ?? '-' }}<br>{{ $guru->nuptk ?? '-' }}</td>
                    <td>{{ $guru->jabatan ?? '-' }}</td>
                    <td>
                        @if ($guru->user)
                            <x-admin.badge warna="hijau">{{ '@'.$guru->user->username }}</x-admin.badge>
                        @else
                            <a href="{{ route('admin.users.create', ['guru_id' => $guru->id]) }}" class="text-xs font-semibold text-emas-dark hover:underline">+ Buat akun</a>
                        @endif
                    </td>
                    <td><x-admin.badge :warna="$guru->aktif ? 'hijau' : 'slate'">{{ $guru->aktif ? 'Aktif' : 'Nonaktif' }}</x-admin.badge></td>
                    <td>
                        <div class="flex items-center justify-end gap-1.5">
                            <x-admin.button :href="route('admin.guru.edit', $guru)" variant="secondary" size="sm">Ubah</x-admin.button>
                            <x-admin.hapus :action="route('admin.guru.destroy', $guru)" :pesan="'Hapus data guru '.$guru->nama_lengkap.'?'" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center text-slate-500">Data guru tidak ditemukan.</td></tr>
            @endforelse
        </tbody>
    </x-admin.tabel>

    {{ $daftarGuru->links() }}
@endsection
