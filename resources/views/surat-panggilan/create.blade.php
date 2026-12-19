@extends('layouts.app')

@section('title', 'Terbitkan Surat Panggilan Orang Tua')
@section('page_title', 'Terbitkan Surat Panggilan Orang Tua / Wali')

@section('breadcrumb')
    <a href="{{ route($konteks['prefixRute'].'.dashboard') }}" class="hover:text-zamrud">{{ $konteks['labelPeran'] }}</a>
    <span>/</span>
    <a href="{{ route($konteks['prefixRute'].'.surat-panggilan.index') }}" class="hover:text-zamrud">Surat Panggilan</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Buat Baru</span>
@endsection

@section('content')
    <x-admin.header
        judul="Form Penerbitan Surat Panggilan Orang Tua / Wali"
        subjudul="Perkiraan nomor surat otomatis berikutnya: {{ $estimasiNomor }}. Catatan internal dan detail kasus hanya tersimpan di sistem dan tidak dicetak pada surat.">
        <x-admin.button :href="route($konteks['prefixRute'].'.surat-panggilan.index')" variant="secondary">
            Kembali ke Daftar
        </x-admin.button>
    </x-admin.header>

    <x-admin.card judul="Rincian Pemanggilan Orang Tua / Wali Siswa">
        <form method="POST" action="{{ route($konteks['prefixRute'].'.surat-panggilan.store') }}" class="space-y-5">
            @csrf

            @if ($suratPeringatanTerkait)
                <input type="hidden" name="surat_peringatan_id" value="{{ $suratPeringatanTerkait->id }}">
                <div class="rounded-xl border border-emas/40 bg-emas-soft px-4 py-3 text-xs text-slate-800">
                    Ditautkan dengan Surat Peringatan: <strong class="font-mono text-zamrud">{{ $suratPeringatanTerkait->nomor_surat }}</strong>
                    ({{ $suratPeringatanTerkait->siswa?->nama_siswa }}).
                </div>
            @endif

            @if ($kasusTerkait)
                <input type="hidden" name="kasus_id" value="{{ $kasusTerkait->id }}">
            @endif

            <div>
                <label for="siswa_id" class="mb-1 block text-sm font-medium text-slate-700">
                    Peserta Didik <span class="text-red-500">*</span>
                </label>
                <select id="siswa_id" name="siswa_id" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-zamrud focus:outline-none focus:ring-2 focus:ring-zamrud/20">
                    <option value="" disabled hidden selected>-- Pilih Siswa --</option>
                    @foreach ($daftarSiswa as $s)
                        <option value="{{ $s['id'] }}" @selected((int) old('siswa_id', $prefillSiswaId) === (int) $s['id'])>
                            [{{ $s['nama_kelas'] }}] {{ $s['nama_siswa'] }} (NIS {{ $s['nis'] }}) — Ortu/Wali: {{ $s['nama_ortu'] }}
                        </option>
                    @endforeach
                </select>
                @error('siswa_id')
                    <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <x-admin.input
                    name="tanggal_surat"
                    type="date"
                    label="Tanggal Terbit Surat"
                    :value="old('tanggal_surat', now()->toDateString())"
                    required
                />
                <x-admin.input
                    name="tanggal_pertemuan"
                    type="date"
                    label="Hari / Tanggal Pertemuan"
                    :value="old('tanggal_pertemuan', now()->addDay()->toDateString())"
                    hint="Nama hari dihitung otomatis di PDF"
                    required
                />
                <x-admin.input
                    name="jam_pertemuan"
                    label="Waktu / Pukul Pertemuan"
                    :value="old('jam_pertemuan', '09.00 WIB s.d. Selesai')"
                    placeholder="Contoh: 09.00 WIB s.d. Selesai"
                    required
                />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.input
                    name="tempat_pertemuan"
                    label="Tempat Pertemuan"
                    :value="old('tempat_pertemuan', 'Ruang BK SMP Negeri 2 Sungai Apit')"
                    required
                />
                <div>
                    <label for="menghadap_kepada" class="mb-1 block text-sm font-medium text-slate-700">
                        Pejabat Sekolah yang Menemui <span class="text-red-500">*</span>
                    </label>
                    <input id="menghadap_kepada" name="menghadap_kepada" type="text" list="list-pejabat"
                           value="{{ old('menghadap_kepada', $daftarPejabat[0] ?? 'Guru BK & Wali Kelas') }}"
                           required
                           placeholder="Nama & jabatan guru/pejabat sekolah..."
                           class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 placeholder-slate-400 focus:border-zamrud focus:outline-none focus:ring-2 focus:ring-zamrud/20">
                    <datalist id="list-pejabat">
                        @foreach ($daftarPejabat as $pejabat)
                            <option value="{{ $pejabat }}"></option>
                        @endforeach
                    </datalist>
                    @error('menghadap_kepada')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <x-admin.input
                name="keperluan_umum"
                label="Keperluan Menghadap (Bersifat Umum & Formal di PDF)"
                :value="old('keperluan_umum', 'Konsultasi dan Pembinaan Perkembangan Peserta Didik')"
                hint="Gunakan kalimat umum yang santun; jangan mencantumkan rincian kasus sensitif di kolom ini."
                required
            />

            <x-admin.textarea
                name="catatan_internal"
                label="Catatan Internal Sekolah (DILARANG & TIDAK AKAN Muncul di PDF)"
                rows="3"
                :value="old('catatan_internal')"
                placeholder="Catatan khusus internal untuk pegangan Guru BK / Wali Kelas saat pertemuan berlangsung..."
            />

            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-200 pt-4">
                <x-admin.button :href="route($konteks['prefixRute'].'.surat-panggilan.index')" variant="secondary">
                    Batal
                </x-admin.button>
                <x-admin.button type="submit">
                    Terbitkan Surat Panggilan
                </x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection
