@extends('layouts.app')

@section('title', 'Kelas & Rombel')
@section('page_title', 'Kelas & Rombel')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Kelas</span>
@endsection

@section('content')
    <x-admin.header judul="Daftar Kelas" subjudul="Setiap kelas terikat pada tahun ajaran dan seorang wali kelas.">
        <x-admin.button :href="route('admin.anggota-kelas.index', ['tahun_ajaran' => $tahunAjaran])" variant="secondary">Penempatan Siswa</x-admin.button>
        <x-admin.button :href="route('admin.kelas.create')" variant="emas">+ Tambah Kelas</x-admin.button>
    </x-admin.header>

    <x-admin.card>
        <form method="GET" class="flex items-end gap-3">
            <x-admin.select name="tahun_ajaran" label="Tahun Ajaran" :value="$tahunAjaran" :options="$opsiTahun" placeholder="Semua tahun ajaran" />
            <x-admin.button>Tampilkan</x-admin.button>
        </form>
    </x-admin.card>

    <x-admin.tabel>
        <thead>
            <tr>
                <th>Kelas</th>
                <th>Tahun Ajaran</th>
                <th>Wali Kelas</th>
                <th class="text-center">Jumlah Siswa</th>
                <th>Status</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarKelas as $item)
                <tr>
                    <td class="font-semibold text-slate-800">{{ $item->nama_kelas }} <span class="text-xs font-normal text-slate-400">(Tingkat {{ $item->tingkat }})</span></td>
                    <td>{{ $item->tahun_ajaran }}</td>
                    <td>{{ $item->waliKelas?->nama_lengkap ?? '-' }}</td>
                    <td class="text-center">
                        <a href="{{ route('admin.anggota-kelas.index', ['tahun_ajaran' => $item->tahun_ajaran, 'kelas_id' => $item->id]) }}" class="font-semibold text-zamrud hover:underline">{{ $item->anggota_kelas_count }}</a>
                    </td>
                    <td><x-admin.badge :warna="$item->aktif ? 'hijau' : 'slate'">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</x-admin.badge></td>
                    <td>
                        <div class="flex items-center justify-end gap-1.5">
                            <x-admin.button :href="route('admin.kelas.edit', $item)" variant="secondary" size="sm">Ubah</x-admin.button>
                            <x-admin.hapus :action="route('admin.kelas.destroy', $item)" :pesan="'Hapus kelas '.$item->nama_kelas.'?'" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center text-slate-500">Belum ada kelas pada tahun ajaran ini.</td></tr>
            @endforelse
        </tbody>
    </x-admin.tabel>

    {{ $daftarKelas->links() }}
@endsection
