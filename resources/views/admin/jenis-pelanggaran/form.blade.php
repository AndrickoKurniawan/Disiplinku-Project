@extends('layouts.app')

@php($mode = $pasal->exists ? 'Ubah' : 'Tambah')

@section('title', $mode.' Pasal Pelanggaran')
@section('page_title', $mode.' Pasal Pelanggaran')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <a href="{{ route('admin.jenis-pelanggaran.index') }}" class="hover:text-zamrud">Pasal Pelanggaran</a>
    <span>/</span>
    <span class="font-medium text-zamrud">{{ $mode }}</span>
@endsection

@section('content')
    <x-admin.card :judul="$mode.' Pasal Pelanggaran'" class="max-w-3xl">
        <form method="POST" action="{{ $pasal->exists ? route('admin.jenis-pelanggaran.update', $pasal) : route('admin.jenis-pelanggaran.store') }}" class="space-y-4">
            @csrf
            @if ($pasal->exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-3">
                <x-admin.input name="kode" label="Kode Pasal" :value="$pasal->kode" placeholder="P32" required />
                <x-admin.select name="kriteria" label="Kriteria" :value="$pasal->kriteria" :options="$opsiKriteria" placeholder="Pilih kriteria" required />
                <x-admin.input name="bobot_poin" type="number" label="Bobot Poin" :value="$pasal->bobot_poin" min="0" max="500" required />
                <x-admin.input name="nama_jenis" label="Nama Pelanggaran" :value="$pasal->nama_jenis" required class="sm:col-span-3" />
                <x-admin.textarea name="deskripsi" label="Deskripsi" :value="$pasal->deskripsi" class="sm:col-span-3" rows="2" />
                <x-admin.textarea name="hukuman_tambahan" label="Hukuman Tambahan (tindakan edukatif langsung)" :value="$pasal->hukuman_tambahan" class="sm:col-span-3" rows="2" />
            </div>

            <x-admin.checkbox name="aktif" label="Pasal aktif" hint="Pasal nonaktif tidak dapat dipilih saat mencatat kasus pelanggaran." :checked="$pasal->aktif" />

            <div class="flex gap-2 border-t border-slate-100 pt-4">
                <x-admin.button>Simpan</x-admin.button>
                <x-admin.button :href="route('admin.jenis-pelanggaran.index')" variant="secondary">Batal</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection
