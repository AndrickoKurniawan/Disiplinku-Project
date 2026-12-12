@extends('layouts.app')

@section('title', '31 Pasal Pelanggaran')
@section('page_title', 'Jenis Pelanggaran (Tata Tertib)')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Pasal Pelanggaran</span>
@endsection

@section('content')
    <x-admin.header judul="Pasal Tata Tertib (P01–P31)" :subjudul="$totalAktif.' dari '.$totalSemua.' pasal berstatus aktif. Pasal nonaktif tidak muncul pada form pencatatan kasus.'">
        <x-admin.button :href="route('admin.jenis-pelanggaran.create')" variant="emas">+ Tambah Pasal</x-admin.button>
    </x-admin.header>

    <x-admin.card>
        <form method="GET" class="grid gap-3 sm:grid-cols-4 sm:items-end">
            <x-admin.input name="q" label="Pencarian" :value="$cari" placeholder="Kode atau nama pelanggaran" />
            <x-admin.select name="kriteria" label="Kriteria" :value="$kriteria" :options="$opsiKriteria" placeholder="Semua kriteria" />
            <x-admin.select name="status" label="Status" :value="$status" :options="['1' => 'Aktif', '0' => 'Nonaktif']" placeholder="Semua" />
            <x-admin.button>Terapkan</x-admin.button>
        </form>
    </x-admin.card>

    <x-admin.tabel>
        <thead>
            <tr><th>Kode</th><th>Pelanggaran</th><th>Kriteria</th><th class="text-center">Poin</th><th>Status</th><th class="text-right">Aksi</th></tr>
        </thead>
        <tbody>
            @forelse ($daftarPasal as $item)
                @php($warnaKriteria = ['ringan' => 'hijau', 'sedang' => 'kuning', 'berat' => 'oranye', 'do' => 'merah'][$item->kriteria] ?? 'slate')
                <tr class="{{ $item->aktif ? '' : 'bg-slate-50 text-slate-400' }}">
                    <td class="font-mono font-bold">{{ $item->kode }}</td>
                    <td>
                        <p class="font-semibold {{ $item->aktif ? 'text-slate-800' : '' }}">{{ $item->nama_jenis }}</p>
                        @if ($item->hukuman_tambahan)
                            <p class="mt-0.5 text-xs text-slate-500">Hukuman: {{ \Illuminate\Support\Str::limit($item->hukuman_tambahan, 90) }}</p>
                        @endif
                    </td>
                    <td><x-admin.badge :warna="$warnaKriteria">{{ strtoupper($item->kriteria) }}</x-admin.badge></td>
                    <td class="text-center font-bold">{{ $item->bobot_poin }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.jenis-pelanggaran.toggle', $item) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" role="switch" aria-checked="{{ $item->aktif ? 'true' : 'false' }}" title="{{ $item->aktif ? 'Klik untuk menonaktifkan' : 'Klik untuk mengaktifkan' }}"
                                    class="relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full transition {{ $item->aktif ? 'bg-zamrud' : 'bg-slate-300' }}">
                                <span class="inline-block h-5 w-5 transform rounded-full bg-white shadow transition {{ $item->aktif ? 'translate-x-5' : 'translate-x-0.5' }}"></span>
                            </button>
                        </form>
                    </td>
                    <td>
                        <div class="flex items-center justify-end gap-1.5">
                            <x-admin.button :href="route('admin.jenis-pelanggaran.edit', $item)" variant="secondary" size="sm">Ubah</x-admin.button>
                            <x-admin.hapus :action="route('admin.jenis-pelanggaran.destroy', $item)" :pesan="'Hapus pasal '.$item->kode.'?'" />
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="py-10 text-center text-slate-500">Pasal pelanggaran tidak ditemukan.</td></tr>
            @endforelse
        </tbody>
    </x-admin.tabel>

    {{ $daftarPasal->links() }}
@endsection
