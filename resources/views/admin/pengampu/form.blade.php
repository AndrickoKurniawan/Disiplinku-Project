@extends('layouts.app')

@php($mode = $pengampu->exists ? 'Ubah' : 'Tambah')

@section('title', $mode.' Penugasan Pengampu')
@section('page_title', $mode.' Penugasan Pengampu')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <a href="{{ route('admin.pengampu.index') }}" class="hover:text-zamrud">Pengampu</a>
    <span>/</span>
    <span class="font-medium text-zamrud">{{ $mode }}</span>
@endsection

@section('content')
    <x-admin.card :judul="$mode.' Penugasan Pengampu'" class="max-w-2xl">
        <form method="POST" action="{{ $pengampu->exists ? route('admin.pengampu.update', $pengampu) : route('admin.pengampu.store') }}" class="space-y-4">
            @csrf
            @if ($pengampu->exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.select name="semester_id" label="Semester" :value="$pengampu->semester_id" :options="$opsiSemester" placeholder="Pilih semester" required />
                <x-admin.select name="kelas_id" label="Kelas" :value="$pengampu->kelas_id" :options="$opsiKelas" placeholder="Pilih kelas" required
                    hint="Tahun ajaran kelas harus sama dengan semester." />
                <x-admin.select name="mapel_id" label="Mata Pelajaran" :value="$pengampu->mapel_id" :options="$opsiMapel" placeholder="Pilih mapel" required />
                <x-admin.select name="guru_id" label="Guru Pengampu" :value="$pengampu->guru_id" :options="$opsiGuru" placeholder="Pilih guru" required />
                <x-admin.input name="jam_per_minggu" type="number" label="Jam Pelajaran per Minggu" :value="$pengampu->jam_per_minggu" min="1" max="40" />
            </div>

            <x-admin.checkbox name="aktif" label="Penugasan aktif" :checked="$pengampu->aktif" />

            <div class="flex gap-2 border-t border-slate-100 pt-4">
                <x-admin.button>Simpan</x-admin.button>
                <x-admin.button :href="route('admin.pengampu.index')" variant="secondary">Batal</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection
