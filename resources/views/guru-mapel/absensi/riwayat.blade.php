@extends('layouts.app')

@section('title', 'Riwayat Pertemuan')
@section('page_title', 'Riwayat Pertemuan & Absensi')

@section('breadcrumb')
    <a href="{{ route('guru-mapel.dashboard') }}" class="hover:text-zamrud">Guru Mapel</a>
    <span>/</span>
    <a href="{{ route('guru-mapel.absensi.index') }}" class="hover:text-zamrud">Absensi Kelas Ampu</a>
    <span>/</span>
    <span class="font-medium text-zamrud">{{ $pengampu->kelas?->nama_kelas }} — {{ $pengampu->mapel?->nama_mapel }}</span>
@endsection

@section('content')
    <x-admin.header
        judul="{{ $pengampu->mapel?->nama_mapel }} — Kelas {{ $pengampu->kelas?->nama_kelas }}"
        subjudul="Riwayat sesi pertemuan tatap muka pada {{ $pengampu->semester?->nama_semester }}.">
        <x-admin.button :href="route('guru-mapel.absensi.index')" variant="secondary">Kembali</x-admin.button>
        <x-admin.button :href="route('guru-mapel.rekap.index', ['pengampu_id' => $pengampu->id])" variant="emas">Lihat Rekap</x-admin.button>
        <x-admin.button :href="route('guru-mapel.absensi.create', $pengampu)" variant="primary">+ Input Pertemuan Baru</x-admin.button>
    </x-admin.header>

    <x-admin.tabel>
        <thead>
            <tr>
                <th class="text-center">Ke-</th>
                <th>Tanggal</th>
                <th>Jam Ke-</th>
                <th>Topik / Materi</th>
                <th class="text-center">S</th>
                <th class="text-center">I</th>
                <th class="text-center">A</th>
                <th class="text-center">T</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarPertemuan as $pertemuan)
                <tr>
                    <td class="text-center font-bold text-zamrud">{{ $pertemuan->pertemuan_ke }}</td>
                    <td class="whitespace-nowrap font-medium text-slate-800">{{ $pertemuan->tanggal?->format('d/m/Y') }}</td>
                    <td class="text-slate-600">{{ $pertemuan->jam_ke ?: '-' }}</td>
                    <td class="max-w-xs truncate text-slate-700" title="{{ $pertemuan->materi }}">{{ $pertemuan->materi ?: '-' }}</td>
                    <td class="text-center">
                        <span class="inline-flex min-w-6 justify-center rounded bg-sky-50 px-1.5 py-0.5 text-xs font-semibold text-sky-700">{{ $pertemuan->total_sakit }}</span>
                    </td>
                    <td class="text-center">
                        <span class="inline-flex min-w-6 justify-center rounded bg-amber-50 px-1.5 py-0.5 text-xs font-semibold text-amber-700">{{ $pertemuan->total_izin }}</span>
                    </td>
                    <td class="text-center">
                        <span class="inline-flex min-w-6 justify-center rounded bg-red-50 px-1.5 py-0.5 text-xs font-semibold text-red-700">{{ $pertemuan->total_alfa }}</span>
                    </td>
                    <td class="text-center">
                        <span class="inline-flex min-w-6 justify-center rounded bg-purple-50 px-1.5 py-0.5 text-xs font-semibold text-purple-700">{{ $pertemuan->total_terlambat }}</span>
                    </td>
                    <td>
                        <div class="flex items-center justify-end gap-1.5">
                            <x-admin.button :href="route('guru-mapel.absensi.edit', [$pengampu, $pertemuan])" variant="secondary" size="sm">Edit Absensi</x-admin.button>
                            <x-admin.hapus :action="route('guru-mapel.absensi.destroy', [$pengampu, $pertemuan])" pesan="Hapus pertemuan ke-{{ $pertemuan->pertemuan_ke }} beserta seluruh absensinya?" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="py-10 text-center text-slate-500">
                        Belum ada pertemuan yang dicatat. Klik <strong>+ Input Pertemuan Baru</strong> untuk memulai absensi.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </x-admin.tabel>

    {{ $daftarPertemuan->links() }}
@endsection
