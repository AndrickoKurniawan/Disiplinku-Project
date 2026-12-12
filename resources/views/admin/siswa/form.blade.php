@extends('layouts.app')

@php($mode = $siswa->exists ? 'Ubah' : 'Tambah')

@section('title', $mode.' Siswa')
@section('page_title', $mode.' Siswa')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <a href="{{ route('admin.siswa.index') }}" class="hover:text-zamrud">Siswa</a>
    <span>/</span>
    <span class="font-medium text-zamrud">{{ $mode }}</span>
@endsection

@section('content')
    <x-admin.card :judul="$mode.' Data Siswa'" class="max-w-4xl">
        <form method="POST" action="{{ $siswa->exists ? route('admin.siswa.update', $siswa) : route('admin.siswa.store') }}" class="space-y-4">
            @csrf
            @if ($siswa->exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-3">
                <x-admin.input name="nis" label="NIS" :value="$siswa->nis" required />
                <x-admin.input name="nisn" label="NISN" :value="$siswa->nisn" />
                <x-admin.select name="jenis_kelamin" label="Jenis Kelamin" :value="$siswa->jenis_kelamin" :options="['L' => 'Laki-laki', 'P' => 'Perempuan']" placeholder="Pilih" required />
                <x-admin.input name="nama_siswa" label="Nama Lengkap" :value="$siswa->nama_siswa" required class="sm:col-span-3" />
                <x-admin.input name="tempat_lahir" label="Tempat Lahir" :value="$siswa->tempat_lahir" class="sm:col-span-2" />
                <x-admin.input name="tanggal_lahir" type="date" label="Tanggal Lahir" :value="$siswa->tanggal_lahir?->format('Y-m-d')" />
                <x-admin.textarea name="alamat" label="Alamat" :value="$siswa->alamat" class="sm:col-span-3" rows="2" />
            </div>

            <div class="border-t border-slate-100 pt-4">
                <h4 class="mb-3 text-sm font-semibold text-zamrud">Data Orang Tua / Wali</h4>
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-admin.input name="nama_ortu" label="Nama Orang Tua/Wali" :value="$siswa->nama_ortu" class="sm:col-span-2" />
                    <x-admin.input name="hubungan_wali" label="Hubungan" :value="$siswa->hubungan_wali" placeholder="Ayah / Ibu / Wali" />
                    <x-admin.input name="no_hp_ortu" label="No. HP Orang Tua" :value="$siswa->no_hp_ortu" />
                    <x-admin.input name="pekerjaan_ortu" label="Pekerjaan" :value="$siswa->pekerjaan_ortu" />
                    <x-admin.select name="status_siswa" label="Status Siswa" :value="$siswa->status_siswa"
                        :options="['aktif' => 'Aktif', 'pindah' => 'Pindah', 'lulus' => 'Lulus', 'keluar' => 'Keluar']" required />
                </div>
            </div>

            <div class="flex gap-2 border-t border-slate-100 pt-4">
                <x-admin.button>Simpan</x-admin.button>
                <x-admin.button :href="route('admin.siswa.index')" variant="secondary">Batal</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection
