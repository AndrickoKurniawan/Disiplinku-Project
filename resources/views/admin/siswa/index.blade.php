@extends('layouts.app')

@section('title', 'Data Siswa')
@section('page_title', 'Data Siswa')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Siswa</span>
@endsection

@section('content')
    <x-admin.header judul="Data Siswa" subjudul="Kelola data induk siswa dan impor massal dari Excel (Dapodik).">
        <x-admin.button :href="route('admin.siswa.import')" variant="secondary">Impor Excel</x-admin.button>
        <x-admin.button :href="route('admin.siswa.create')" variant="emas">+ Tambah Siswa</x-admin.button>
    </x-admin.header>

    <x-admin.card>
        <form method="GET" class="grid gap-3 sm:grid-cols-4 sm:items-end">
            <x-admin.input name="q" label="Pencarian" :value="$cari" placeholder="Nama, NIS, atau NISN" class="sm:col-span-2" />
            <x-admin.select name="kelas_id" label="Kelas" :value="$kelasId" :options="$opsiKelas" placeholder="Semua kelas" />
            <div class="flex gap-2">
                <x-admin.select name="status" label="Status" :value="$status" class="flex-1"
                    :options="['aktif' => 'Aktif', 'pindah' => 'Pindah', 'lulus' => 'Lulus', 'keluar' => 'Keluar']" placeholder="Semua" />
                <x-admin.button class="self-end">Cari</x-admin.button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.tabel>
        <thead>
            <tr>
                <th>NIS / NISN</th>
                <th>Nama Siswa</th>
                <th>L/P</th>
                <th>Kelas {{ $tahunAjaran }}</th>
                <th>Orang Tua</th>
                <th>Status</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarSiswa as $item)
                <tr>
                    <td class="font-mono text-xs text-slate-600">{{ $item->nis }}<br>{{ $item->nisn ?? '-' }}</td>
                    <td class="font-semibold text-slate-800">{{ $item->nama_siswa }}</td>
                    <td>{{ $item->jenis_kelamin }}</td>
                    <td>
                        @if ($item->anggotaKelas->first())
                            <x-admin.badge warna="hijau">{{ $item->anggotaKelas->first()->kelas?->nama_kelas }}</x-admin.badge>
                        @else
                            <span class="text-xs text-slate-400">Belum ditempatkan</span>
                        @endif
                    </td>
                    <td class="text-xs text-slate-600">{{ $item->nama_ortu ?? '-' }}<br>{{ $item->no_hp_ortu ?? '' }}</td>
                    <td><x-admin.badge :warna="$item->status_siswa === 'aktif' ? 'hijau' : 'slate'">{{ ucfirst($item->status_siswa) }}</x-admin.badge></td>
                    <td>
                        <div class="flex items-center justify-end gap-1.5">
                            <x-admin.button :href="route('admin.siswa.edit', $item)" variant="secondary" size="sm">Ubah</x-admin.button>
                            <x-admin.hapus :action="route('admin.siswa.destroy', $item)" :pesan="'Hapus siswa '.$item->nama_siswa.'?'" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-10 text-center text-slate-500">Data siswa tidak ditemukan.</td></tr>
            @endforelse
        </tbody>
    </x-admin.tabel>

    {{ $daftarSiswa->links() }}
@endsection
