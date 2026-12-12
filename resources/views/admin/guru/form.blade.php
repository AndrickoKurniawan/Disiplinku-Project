@extends('layouts.app')

@php($mode = $guru->exists ? 'Ubah' : 'Tambah')

@section('title', $mode.' Guru')
@section('page_title', $mode.' Guru')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <a href="{{ route('admin.guru.index') }}" class="hover:text-zamrud">Guru</a>
    <span>/</span>
    <span class="font-medium text-zamrud">{{ $mode }}</span>
@endsection

@section('content')
    <x-admin.card :judul="$mode.' Data Guru'" class="max-w-3xl">
        <form method="POST" action="{{ $guru->exists ? route('admin.guru.update', $guru) : route('admin.guru.store') }}" class="space-y-4">
            @csrf
            @if ($guru->exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.input name="nama_lengkap" label="Nama Lengkap (beserta gelar)" :value="$guru->nama_lengkap" required class="sm:col-span-2" />
                <x-admin.input name="nip" label="NIP" :value="$guru->nip" />
                <x-admin.input name="nuptk" label="NUPTK" :value="$guru->nuptk" />
                <x-admin.select name="jenis_kelamin" label="Jenis Kelamin" :value="$guru->jenis_kelamin" :options="['L' => 'Laki-laki', 'P' => 'Perempuan']" placeholder="-" />
                <x-admin.input name="jabatan" label="Jabatan" :value="$guru->jabatan" placeholder="Guru Mapel / Guru BK / Kepala Sekolah" />
                <x-admin.input name="no_hp" label="Nomor HP" :value="$guru->no_hp" />
                <x-admin.input name="email" type="email" label="Email" :value="$guru->email" />
            </div>

            <x-admin.checkbox name="aktif" label="Guru aktif mengajar" :checked="$guru->aktif" />

            <div class="flex gap-2 border-t border-slate-100 pt-4">
                <x-admin.button>Simpan</x-admin.button>
                <x-admin.button :href="route('admin.guru.index')" variant="secondary">Batal</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection
