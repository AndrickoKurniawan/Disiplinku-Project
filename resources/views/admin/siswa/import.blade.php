@extends('layouts.app')

@section('title', 'Impor Data Siswa')
@section('page_title', 'Impor Data Siswa (Excel)')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <a href="{{ route('admin.siswa.index') }}" class="hover:text-zamrud">Siswa</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Impor</span>
@endsection

@section('content')
    <x-admin.header judul="Impor Data Siswa" subjudul="Unggah berkas Excel (.xlsx / .xls) sesuai template.">
        <x-admin.button :href="route('admin.siswa.template')" variant="emas">&#8681; Unduh Template .xlsx</x-admin.button>
    </x-admin.header>

    <div class="grid gap-6 lg:grid-cols-3">
        <x-admin.card judul="Unggah Berkas" class="lg:col-span-2">
            <form method="POST" action="{{ route('admin.siswa.import.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <div>
                    <label for="berkas" class="mb-1 block text-sm font-medium text-slate-700">Berkas Excel <span class="text-red-500">*</span></label>
                    <input id="berkas" type="file" name="berkas" accept=".xlsx,.xls" required
                           class="block w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-700 file:mr-3 file:border-0 file:bg-zamrud file:px-4 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-zamrud-light">
                    <p class="mt-1 text-xs text-slate-500">Maksimal 5 MB.</p>
                    @error('berkas') <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p> @enderror
                </div>

                <x-admin.select name="kelas_id" label="Tempatkan Langsung ke Kelas (opsional)" :options="$opsiKelas" placeholder="— Jangan tempatkan ke kelas —"
                    hint="Bila dipilih, setiap siswa yang berhasil diimpor langsung menjadi anggota kelas tersebut." />

                <div class="flex gap-2 border-t border-slate-100 pt-4">
                    <x-admin.button>Mulai Impor</x-admin.button>
                    <x-admin.button :href="route('admin.siswa.index')" variant="secondary">Kembali</x-admin.button>
                </div>
            </form>
        </x-admin.card>

        <x-admin.card judul="Ketentuan Impor">
            <ul class="list-disc space-y-1.5 pl-4 text-xs text-slate-600">
                <li>Kolom: <strong>{{ implode(', ', $kolom) }}</strong>.</li>
                <li>Wajib diisi: NIS, Nama Siswa, L/P.</li>
                <li>NIS/NISN yang sudah terdaftar atau ganda di dalam berkas akan <strong>ditolak</strong> dan dicatat pada laporan.</li>
                <li>Baris yang valid tetap disimpan meskipun baris lain gagal.</li>
                <li>Format tanggal lahir: DD/MM/YYYY.</li>
            </ul>
        </x-admin.card>
    </div>

    @include('admin.partials.laporan-import')
@endsection
