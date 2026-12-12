@extends('layouts.app')

@section('title', 'Aturan SP & Sanksi Poin')
@section('page_title', 'Aturan SP & Sanksi Poin')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Aturan SP &amp; Sanksi</span>
@endsection

@section('content')
    <section class="space-y-3">
        <x-admin.header judul="Jalur A — Aturan SP Alfa (per Mapel, per Semester)" subjudul="Batas jumlah alfa pada satu mata pelajaran yang memicu Surat Peringatan.">
            <x-admin.button :href="route('admin.aturan-sanksi.sp.create')" variant="emas">+ Tambah Tingkat SP</x-admin.button>
        </x-admin.header>

        <x-admin.tabel>
            <thead>
                <tr><th>Tingkat</th><th>Nama SP</th><th class="text-center">Batas Alfa</th><th>Panggil Ortu</th><th>Tindakan</th><th>Status</th><th class="text-right">Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($daftarSp as $item)
                    <tr>
                        <td class="font-bold">{{ $item->tingkat_sp }}</td>
                        <td class="font-semibold text-slate-800">{{ $item->nama_sp }}</td>
                        <td class="text-center font-bold text-zamrud">{{ $item->batas_alfa }}</td>
                        <td>{{ $item->perlu_panggilan_ortu ? 'Ya' : 'Tidak' }}</td>
                        <td class="max-w-xs text-xs text-slate-600">{{ \Illuminate\Support\Str::limit($item->tindakan, 80) ?: '-' }}</td>
                        <td><x-admin.badge :warna="$item->aktif ? 'hijau' : 'slate'">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</x-admin.badge></td>
                        <td>
                            <div class="flex items-center justify-end gap-1.5">
                                <x-admin.button :href="route('admin.aturan-sanksi.sp.edit', $item)" variant="secondary" size="sm">Ubah</x-admin.button>
                                <x-admin.hapus :action="route('admin.aturan-sanksi.sp.destroy', $item)" :pesan="'Hapus aturan '.$item->nama_sp.'?'" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-8 text-center text-slate-500">Belum ada aturan SP.</td></tr>
                @endforelse
            </tbody>
        </x-admin.tabel>
    </section>

    <section class="space-y-3 pt-4">
        <x-admin.header judul="Jalur B — Jenjang Sanksi Akumulasi Poin (per Tahun Ajaran)" subjudul="Ambang poin kumulatif pelanggaran beserta sanksi yang dikenakan.">
            <x-admin.button :href="route('admin.aturan-sanksi.poin.create')" variant="emas">+ Tambah Jenjang</x-admin.button>
        </x-admin.header>

        <x-admin.tabel>
            <thead>
                <tr><th>Jenjang</th><th class="text-center">Batas Poin</th><th>Sanksi</th><th>Penanggung Jawab</th><th>Ketentuan</th><th>Status</th><th class="text-right">Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($daftarSanksiPoin as $item)
                    <tr>
                        <td class="font-bold">{{ $item->jenjang }}</td>
                        <td class="text-center text-lg font-extrabold text-emas-dark">{{ $item->batas_poin }}</td>
                        <td>
                            <p class="font-semibold text-slate-800">{{ $item->nama_sanksi }}</p>
                            <p class="mt-0.5 max-w-sm text-xs text-slate-500">{{ \Illuminate\Support\Str::limit($item->tindakan, 100) }}</p>
                        </td>
                        <td>{{ ['wali_kelas' => 'Wali Kelas', 'bk' => 'Guru BK', 'kepala_sekolah' => 'Kepala Sekolah'][$item->penanggung_jawab] ?? $item->penanggung_jawab }}</td>
                        <td>
                            <div class="flex max-w-[200px] flex-wrap gap-1">
                                @if ($item->tingkat_sp) <x-admin.badge warna="oranye">SP {{ $item->tingkat_sp }}</x-admin.badge> @endif
                                @if ($item->perlu_panggilan_ortu) <x-admin.badge warna="kuning">Panggil Ortu</x-admin.badge> @endif
                                @if ($item->perlu_perjanjian) <x-admin.badge warna="slate">Perjanjian</x-admin.badge> @endif
                                @if ($item->perlu_materai) <x-admin.badge warna="slate">Materai</x-admin.badge> @endif
                                @if ($item->durasi_skorsing_hari > 0) <x-admin.badge warna="merah">Skorsing {{ $item->durasi_skorsing_hari }} hr</x-admin.badge> @endif
                                @if ($item->perlu_persetujuan_kepsek) <x-admin.badge warna="emas">Setuju Kepsek</x-admin.badge> @endif
                            </div>
                        </td>
                        <td><x-admin.badge :warna="$item->aktif ? 'hijau' : 'slate'">{{ $item->aktif ? 'Aktif' : 'Nonaktif' }}</x-admin.badge></td>
                        <td>
                            <div class="flex items-center justify-end gap-1.5">
                                <x-admin.button :href="route('admin.aturan-sanksi.poin.edit', $item)" variant="secondary" size="sm">Ubah</x-admin.button>
                                <x-admin.hapus :action="route('admin.aturan-sanksi.poin.destroy', $item)" :pesan="'Hapus jenjang '.$item->batas_poin.' poin?'" />
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-8 text-center text-slate-500">Belum ada jenjang sanksi poin.</td></tr>
                @endforelse
            </tbody>
        </x-admin.tabel>
    </section>
@endsection
