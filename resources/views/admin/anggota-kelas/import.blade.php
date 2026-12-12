@extends('layouts.app')

@section('title', 'Impor Anggota Kelas')
@section('page_title', 'Impor Anggota Kelas (Excel)')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <a href="{{ route('admin.anggota-kelas.index') }}" class="hover:text-zamrud">Anggota Kelas</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Impor</span>
@endsection

@section('content')
    <x-admin.header judul="Impor Penempatan Anggota Kelas" subjudul="Tempatkan banyak siswa ke kelas sekaligus berdasarkan NIS dan nama kelas.">
        <x-admin.button :href="route('admin.anggota-kelas.template')" variant="emas">&#8681; Unduh Template .xlsx</x-admin.button>
    </x-admin.header>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-admin.card judul="Unggah Berkas" class="lg:col-span-2">
            <form method="POST" action="{{ route('admin.anggota-kelas.import.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <x-admin.select name="tahun_ajaran" label="Tahun Ajaran Penempatan" :value="$tahunAktif" :options="$opsiTahun" placeholder="Pilih tahun ajaran" required />
                <div>
                    <label for="berkas" class="mb-1 block text-sm font-medium text-slate-700">Berkas Excel <span class="text-red-500">*</span></label>
                    <input id="berkas" type="file" name="berkas" accept=".xlsx,.xls" required
                           class="block w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-700 file:mr-3 file:border-0 file:bg-zamrud file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-zamrud-light">
                    <p class="mt-1 text-xs text-slate-500">Maksimal 5 MB.</p>
                    @error('berkas') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="flex gap-2 border-t border-slate-100 pt-4">
                    <x-admin.button>Mulai Impor</x-admin.button>
                    <x-admin.button :href="route('admin.anggota-kelas.index')" variant="secondary">Kembali</x-admin.button>
                </div>
            </form>
        </x-admin.card>

        <x-admin.card judul="Ketentuan Impor">
            <ul class="list-disc space-y-1.5 pl-4 text-xs text-slate-600">
                <li>Kolom: <strong>{{ implode(', ', $kolom) }}</strong>.</li>
                <li>Siswa harus sudah terdaftar; gunakan NIS (atau NISN).</li>
                <li>Nama kelas harus sama dengan data Kelas pada tahun ajaran terpilih.</li>
                <li>Siswa yang sudah berkelas pada tahun ajaran tersebut akan ditolak dan dilaporkan.</li>
            </ul>
        </x-admin.card>
    </div>

    @include('admin.partials.laporan-import')
@endsection
