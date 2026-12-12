@extends('layouts.app')

@section('title', 'Penempatan Anggota Kelas')
@section('page_title', 'Penempatan Anggota Kelas')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <a href="{{ route('admin.kelas.index') }}" class="hover:text-zamrud">Kelas</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Anggota Kelas</span>
@endsection

@section('content')
    <x-admin.header judul="Penempatan Anggota Kelas" subjudul="Satu siswa hanya dapat berada di satu kelas pada satu tahun ajaran.">
        <x-admin.button :href="route('admin.anggota-kelas.import')" variant="secondary">Impor Excel</x-admin.button>
    </x-admin.header>

    <x-admin.card>
        <form method="GET" class="flex flex-col gap-3 sm:flex-row sm:items-end">
            <x-admin.select name="tahun_ajaran" label="Tahun Ajaran" :value="$tahunAjaran" :options="$opsiTahun" required />
            <x-admin.select name="kelas_id" label="Kelas" :value="$kelasTerpilih?->id" :options="$opsiKelas" placeholder="Semua kelas" />
            <x-admin.button>Tampilkan</x-admin.button>
        </form>
    </x-admin.card>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-admin.card judul="Tempatkan Siswa ke Kelas">
            <form method="POST" action="{{ route('admin.anggota-kelas.store') }}" class="space-y-3">
                @csrf
                <x-admin.select name="kelas_id" label="Kelas Tujuan" :value="$kelasTerpilih?->id" :options="$opsiKelas" placeholder="Pilih kelas" required />
                <div>
                    <label for="siswa_id" class="mb-1 block text-sm font-medium text-slate-700">Siswa belum berkelas ({{ count($siswaBelumDitempatkan) }}) <span class="text-red-500">*</span></label>
                    <select id="siswa_id" name="siswa_id[]" multiple size="8" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-zamrud focus:outline-none focus:ring-2 focus:ring-zamrud/20">
                        @foreach ($siswaBelumDitempatkan as $id => $label)
                            <option value="{{ $id }}" @selected(in_array($id, (array) old('siswa_id', [])))>{{ $label }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Tahan Ctrl/Shift untuk memilih beberapa siswa.</p>
                    @error('siswa_id') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                </div>
                <x-admin.button>Tempatkan</x-admin.button>
            </form>
        </x-admin.card>

        <x-admin.card judul="Salin / Naik Kelas Massal">
            <form method="POST" action="{{ route('admin.anggota-kelas.salin') }}" class="space-y-3"
                  onsubmit="return confirm('Salin seluruh anggota kelas asal ke kelas tujuan?')">
                @csrf
                <x-admin.select name="kelas_asal_id" label="Kelas Asal" :options="$opsiKelasSemua" placeholder="Pilih kelas asal" required />
                <x-admin.select name="kelas_tujuan_id" label="Kelas Tujuan (tahun ajaran berbeda)" :options="$opsiKelasSemua" placeholder="Pilih kelas tujuan" required
                    hint="Siswa tidak aktif atau yang sudah berkelas di tahun ajaran tujuan akan dilewati." />
                <x-admin.button variant="emas">Salin Anggota</x-admin.button>
            </form>
        </x-admin.card>
    </div>

    <x-admin.tabel>
        <thead>
            <tr>
                <th>NIS</th>
                <th>Nama Siswa</th>
                <th>L/P</th>
                <th>Kelas</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($anggota as $item)
                <tr>
                    <td class="font-mono text-xs text-slate-600">{{ $item->siswa->nis }}</td>
                    <td class="font-semibold text-slate-800">{{ $item->siswa->nama_siswa }}</td>
                    <td>{{ $item->siswa->jenis_kelamin }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.anggota-kelas.update', $item) }}" class="flex items-center gap-1.5">
                            @csrf
                            @method('PUT')
                            <select name="kelas_id" class="rounded-lg border border-slate-300 px-2 py-1 text-xs focus:border-zamrud focus:outline-none">
                                @foreach ($daftarKelas as $k)
                                    <option value="{{ $k->id }}" @selected($k->id === $item->kelas_id)>{{ $k->nama_kelas }}</option>
                                @endforeach
                            </select>
                            <x-admin.button variant="ghost" size="sm">Pindahkan</x-admin.button>
                        </form>
                    </td>
                    <td class="text-right">
                        <x-admin.hapus :action="route('admin.anggota-kelas.destroy', $item)" :pesan="'Keluarkan '.$item->siswa->nama_siswa.' dari kelas?'" label="Keluarkan" />
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="py-10 text-center text-slate-500">Belum ada anggota kelas pada filter ini.</td></tr>
            @endforelse
        </tbody>
    </x-admin.tabel>

    {{ $anggota->links() }}
@endsection
