@extends('layouts.app')

@php($mode = $aturan->exists ? 'Ubah' : 'Tambah')

@section('title', $mode.' Aturan SP Alfa')
@section('page_title', $mode.' Aturan SP Alfa')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <a href="{{ route('admin.aturan-sanksi.index') }}" class="hover:text-zamrud">Aturan SP &amp; Sanksi</a>
    <span>/</span>
    <span class="font-medium text-zamrud">{{ $mode }} SP</span>
@endsection

@section('content')
    <x-admin.card :judul="$mode.' Aturan SP Alfa'" class="max-w-2xl">
        <form method="POST" action="{{ $aturan->exists ? route('admin.aturan-sanksi.sp.update', $aturan) : route('admin.aturan-sanksi.sp.store') }}" class="space-y-4">
            @csrf
            @if ($aturan->exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-3">
                <x-admin.input name="tingkat_sp" type="number" label="Tingkat SP" :value="$aturan->tingkat_sp" min="1" max="9" required />
                <x-admin.input name="nama_sp" label="Nama SP" :value="$aturan->nama_sp" placeholder="SP 1" required />
                <x-admin.input name="batas_alfa" type="number" label="Batas Alfa (per mapel)" :value="$aturan->batas_alfa" min="1" required />
                <x-admin.textarea name="tindakan" label="Tindakan" :value="$aturan->tindakan" class="sm:col-span-3" rows="3" />
            </div>

            <div class="flex flex-wrap gap-6">
                <x-admin.checkbox name="perlu_panggilan_ortu" label="Perlu pemanggilan orang tua" :checked="$aturan->perlu_panggilan_ortu" />
                <x-admin.checkbox name="aktif" label="Aturan aktif" :checked="$aturan->aktif" />
            </div>

            <div class="flex gap-2 border-t border-slate-100 pt-4">
                <x-admin.button>Simpan</x-admin.button>
                <x-admin.button :href="route('admin.aturan-sanksi.index')" variant="secondary">Batal</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection
