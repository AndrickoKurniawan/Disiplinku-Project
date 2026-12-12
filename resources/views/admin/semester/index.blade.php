@extends('layouts.app')

@section('title', 'Tahun Ajaran & Semester')
@section('page_title', 'Tahun Ajaran & Semester')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Semester</span>
@endsection

@section('content')
    <x-admin.header judul="Daftar Semester" subjudul="Hanya satu semester yang dapat berstatus aktif pada satu waktu.">
        <x-admin.button :href="route('admin.semester.create')" variant="emas">+ Tambah Semester</x-admin.button>
    </x-admin.header>

    <x-admin.tabel>
        <thead>
            <tr>
                <th>Tahun Ajaran</th>
                <th>Semester</th>
                <th>Periode</th>
                <th>Status</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarSemester as $item)
                <tr>
                    <td class="font-semibold text-slate-800">{{ $item->tahun_ajaran }}</td>
                    <td>{{ ucfirst($item->semester) }}</td>
                    <td class="text-slate-600">{{ $item->tanggal_mulai->translatedFormat('d M Y') }} &ndash; {{ $item->tanggal_selesai->translatedFormat('d M Y') }}</td>
                    <td>
                        @if ($item->aktif)
                            <x-admin.badge warna="emas">&#9733; Semester Aktif</x-admin.badge>
                        @else
                            <x-admin.badge>Tidak aktif</x-admin.badge>
                        @endif
                    </td>
                    <td>
                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                            @unless ($item->aktif)
                                <form method="POST" action="{{ route('admin.semester.aktifkan', $item) }}" class="inline"
                                      onsubmit="return confirm('Jadikan {{ $item->nama_semester }} sebagai semester aktif?')">
                                    @csrf
                                    @method('PATCH')
                                    <x-admin.button variant="emas" size="sm">Aktifkan</x-admin.button>
                                </form>
                            @endunless
                            <x-admin.button :href="route('admin.semester.edit', $item)" variant="secondary" size="sm">Ubah</x-admin.button>
                            @unless ($item->aktif)
                                <x-admin.hapus :action="route('admin.semester.destroy', $item)" :pesan="'Hapus semester '.$item->nama_semester.'?'" />
                            @endunless
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-10 text-center text-slate-500">Belum ada data semester.</td></tr>
            @endforelse
        </tbody>
    </x-admin.tabel>

    {{ $daftarSemester->links() }}
@endsection
