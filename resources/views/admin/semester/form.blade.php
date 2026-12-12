@extends('layouts.app')

@php($mode = $semester->exists ? 'Ubah' : 'Tambah')

@section('title', $mode.' Semester')
@section('page_title', $mode.' Semester')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <a href="{{ route('admin.semester.index') }}" class="hover:text-zamrud">Semester</a>
    <span>/</span>
    <span class="font-medium text-zamrud">{{ $mode }}</span>
@endsection

@section('content')
    <x-admin.card :judul="$mode.' Semester'" class="max-w-2xl">
        <form method="POST" action="{{ $semester->exists ? route('admin.semester.update', $semester) : route('admin.semester.store') }}" class="space-y-4">
            @csrf
            @if ($semester->exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.input name="tahun_ajaran" label="Tahun Ajaran" :value="$semester->tahun_ajaran" placeholder="2026/2027" required />
                <x-admin.select name="semester" label="Semester" :value="$semester->semester"
                    :options="['ganjil' => 'Ganjil', 'genap' => 'Genap']" placeholder="Pilih semester" required />
                <x-admin.input name="tanggal_mulai" type="date" label="Tanggal Mulai" :value="$semester->tanggal_mulai?->format('Y-m-d')" required />
                <x-admin.input name="tanggal_selesai" type="date" label="Tanggal Selesai" :value="$semester->tanggal_selesai?->format('Y-m-d')" required />
            </div>

            @unless ($semester->aktif)
                <x-admin.checkbox name="aktifkan" label="Langsung jadikan semester aktif" hint="Semester aktif lain akan dinonaktifkan otomatis." />
            @endunless

            <div class="flex gap-2 border-t border-slate-100 pt-4">
                <x-admin.button>Simpan</x-admin.button>
                <x-admin.button :href="route('admin.semester.index')" variant="secondary">Batal</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection
