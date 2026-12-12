@extends('layouts.app')

@php($mode = $mapel->exists ? 'Ubah' : 'Tambah')

@section('title', $mode.' Mapel')
@section('page_title', $mode.' Mata Pelajaran')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <a href="{{ route('admin.mapel.index') }}" class="hover:text-zamrud">Mapel</a>
    <span>/</span>
    <span class="font-medium text-zamrud">{{ $mode }}</span>
@endsection

@section('content')
    <x-admin.card :judul="$mode.' Mata Pelajaran'" class="max-w-2xl">
        <form method="POST" action="{{ $mapel->exists ? route('admin.mapel.update', $mapel) : route('admin.mapel.store') }}" class="space-y-4">
            @csrf
            @if ($mapel->exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.input name="kode_mapel" label="Kode Mapel" :value="$mapel->kode_mapel" placeholder="MTK" required />
                <x-admin.input name="nama_mapel" label="Nama Mata Pelajaran" :value="$mapel->nama_mapel" required />
                <x-admin.input name="kelompok" label="Kelompok" :value="$mapel->kelompok" placeholder="Umum / Muatan Lokal" />
                <x-admin.input name="kkm" type="number" label="KKM" :value="$mapel->kkm" min="0" max="100" />
            </div>

            <x-admin.checkbox name="aktif" label="Mapel aktif" :checked="$mapel->aktif" />

            <div class="flex gap-2 border-t border-slate-100 pt-4">
                <x-admin.button>Simpan</x-admin.button>
                <x-admin.button :href="route('admin.mapel.index')" variant="secondary">Batal</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection
