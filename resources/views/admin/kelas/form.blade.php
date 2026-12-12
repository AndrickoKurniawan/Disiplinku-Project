@extends('layouts.app')

@php($mode = $kelas->exists ? 'Ubah' : 'Tambah')

@section('title', $mode.' Kelas')
@section('page_title', $mode.' Kelas')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <a href="{{ route('admin.kelas.index') }}" class="hover:text-zamrud">Kelas</a>
    <span>/</span>
    <span class="font-medium text-zamrud">{{ $mode }}</span>
@endsection

@section('content')
    <x-admin.card :judul="$mode.' Kelas'" class="max-w-2xl">
        <form method="POST" action="{{ $kelas->exists ? route('admin.kelas.update', $kelas) : route('admin.kelas.store') }}" class="space-y-4">
            @csrf
            @if ($kelas->exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.select name="tahun_ajaran" label="Tahun Ajaran" :value="$kelas->tahun_ajaran" :options="$opsiTahun" placeholder="Pilih tahun ajaran" required
                    hint="Daftar diambil dari data semester." />
                <x-admin.select name="tingkat" label="Tingkat" :value="$kelas->tingkat" :options="[7 => 'Kelas 7', 8 => 'Kelas 8', 9 => 'Kelas 9']" placeholder="Pilih tingkat" required />
                <x-admin.input name="nama_kelas" label="Nama Kelas" :value="$kelas->nama_kelas" placeholder="7A" required />
                <x-admin.select name="wali_kelas_id" label="Wali Kelas" :value="$kelas->wali_kelas_id" :options="$opsiGuru" placeholder="— Belum ditentukan —" />
            </div>

            <x-admin.checkbox name="aktif" label="Kelas aktif" :checked="$kelas->aktif" />

            <div class="flex gap-2 border-t border-slate-100 pt-4">
                <x-admin.button>Simpan</x-admin.button>
                <x-admin.button :href="route('admin.kelas.index')" variant="secondary">Batal</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection
