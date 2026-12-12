@extends('layouts.app')

@php($mode = $aturan->exists ? 'Ubah' : 'Tambah')

@section('title', $mode.' Jenjang Sanksi Poin')
@section('page_title', $mode.' Jenjang Sanksi Poin')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <a href="{{ route('admin.aturan-sanksi.index') }}" class="hover:text-zamrud">Aturan SP &amp; Sanksi</a>
    <span>/</span>
    <span class="font-medium text-zamrud">{{ $mode }} Jenjang</span>
@endsection

@section('content')
    <x-admin.card :judul="$mode.' Jenjang Sanksi Poin'" class="max-w-3xl">
        <form method="POST" action="{{ $aturan->exists ? route('admin.aturan-sanksi.poin.update', $aturan) : route('admin.aturan-sanksi.poin.store') }}" class="space-y-4">
            @csrf
            @if ($aturan->exists) @method('PUT') @endif

            <div class="grid gap-4 sm:grid-cols-3">
                <x-admin.input name="jenjang" type="number" label="Nomor Jenjang" :value="$aturan->jenjang" min="1" max="9" required />
                <x-admin.input name="batas_poin" type="number" label="Batas Poin" :value="$aturan->batas_poin" min="1" required />
                <x-admin.input name="tingkat_sp" type="number" label="Tingkat SP (opsional)" :value="$aturan->tingkat_sp" min="1" max="9" hint="Kosongkan bila bukan SP." />
                <x-admin.input name="nama_sanksi" label="Nama Sanksi" :value="$aturan->nama_sanksi" required class="sm:col-span-2" />
                <x-admin.select name="penanggung_jawab" label="Penanggung Jawab" :value="$aturan->penanggung_jawab" :options="$opsiPenanggungJawab" required />
                <x-admin.textarea name="tindakan" label="Uraian Tindakan" :value="$aturan->tindakan" class="sm:col-span-3" rows="3" required />
                <x-admin.input name="durasi_skorsing_hari" type="number" label="Durasi Skorsing (hari)" :value="$aturan->durasi_skorsing_hari" min="0" max="60" required hint="0 = tanpa skorsing." />
            </div>

            <fieldset class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                <legend class="px-2 text-sm font-semibold text-zamrud">Ketentuan Tambahan</legend>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-admin.checkbox name="perlu_panggilan_ortu" label="Panggil orang tua" :checked="$aturan->perlu_panggilan_ortu" />
                    <x-admin.checkbox name="perlu_perjanjian" label="Surat perjanjian tertulis" :checked="$aturan->perlu_perjanjian" />
                    <x-admin.checkbox name="perlu_materai" label="Perjanjian bermaterai" :checked="$aturan->perlu_materai" />
                    <x-admin.checkbox name="perlu_persetujuan_kepsek" label="Perlu persetujuan Kepala Sekolah" :checked="$aturan->perlu_persetujuan_kepsek" />
                    <x-admin.checkbox name="aktif" label="Jenjang aktif" :checked="$aturan->aktif" />
                </div>
            </fieldset>

            <div class="flex gap-2 border-t border-slate-100 pt-4">
                <x-admin.button>Simpan</x-admin.button>
                <x-admin.button :href="route('admin.aturan-sanksi.index')" variant="secondary">Batal</x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection
