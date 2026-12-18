@extends('layouts.app')

@section('title', 'Pengaturan Sekolah')
@section('page_title', 'Pengaturan Sekolah')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Pengaturan Sekolah</span>
@endsection

@section('content')
    <form method="POST" action="{{ route('admin.pengaturan.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <x-admin.card judul="Identitas Sekolah">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-admin.input name="nama_sekolah" label="Nama Sekolah" :value="$pengaturan->nama_sekolah" required class="sm:col-span-2" />
                <x-admin.input name="jenjang" label="Jenjang" :value="$pengaturan->jenjang ?? 'SMP'" required />
                <x-admin.input name="npsn" label="NPSN" :value="$pengaturan->npsn" required />
                <x-admin.input name="nss" label="NSS" :value="$pengaturan->nss" />
                <x-admin.input name="nis" label="NIS" :value="$pengaturan->nis" placeholder="200120" />
                <x-admin.input name="alamat_sekolah" label="Alamat" :value="$pengaturan->alamat_sekolah" required class="sm:col-span-2" />
                <x-admin.input name="kode_pos" label="Kode Pos" :value="$pengaturan->kode_pos" />
                <x-admin.input name="kelurahan_kampung" label="Kelurahan/Kampung" :value="$pengaturan->kelurahan_kampung" required />
                <x-admin.input name="kecamatan" label="Kecamatan" :value="$pengaturan->kecamatan" required />
                <x-admin.input name="kabupaten_kota" label="Kabupaten/Kota" :value="$pengaturan->kabupaten_kota" required />
                <x-admin.input name="provinsi" label="Provinsi" :value="$pengaturan->provinsi" required />
                <x-admin.input name="telepon" label="Telepon" :value="$pengaturan->telepon" />
                <x-admin.input name="faksimile" label="Faksimile" :value="$pengaturan->faksimile" />
                <x-admin.input name="email_sekolah" type="email" label="Email Sekolah (Pos-el)" :value="$pengaturan->email_sekolah" />
                <x-admin.input name="website" label="Website / Laman" :value="$pengaturan->website" class="sm:col-span-2" />
            </div>
        </x-admin.card>

        <x-admin.card judul="Kop Surat & Penomoran">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.input name="nama_instansi_induk" label="Instansi Induk (baris 1 kop)" :value="$pengaturan->nama_instansi_induk" required />
                <x-admin.input name="nama_dinas" label="Nama Dinas (opsional)" :value="$pengaturan->nama_dinas" hint="Kosongkan agar kop surat langsung menampilkan Nama Sekolah di bawah Instansi Induk." />
                <x-admin.input name="kota_surat" label="Kota Penerbitan Surat" :value="$pengaturan->kota_surat" required />
                <x-admin.input name="kode_surat" label="Kode Surat" :value="$pengaturan->kode_surat" required hint="Contoh: SMPN2SA" />
                <x-admin.input name="kode_klasifikasi_surat" label="Kode Klasifikasi Surat" :value="$pengaturan->kode_klasifikasi_surat" required hint="Contoh: 421.3" />
            </div>
        </x-admin.card>

        <x-admin.card judul="Kepala Sekolah">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.input name="nama_kepala_sekolah" label="Nama Kepala Sekolah (beserta gelar)" :value="$pengaturan->nama_kepala_sekolah" />
                <x-admin.input name="nip_kepala_sekolah" label="NIP Kepala Sekolah" :value="$pengaturan->nip_kepala_sekolah" />
            </div>
        </x-admin.card>

        <x-admin.card judul="Parameter Kedisiplinan">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-admin.input name="batas_hadir_min_persen" type="number" label="Batas Kehadiran Minimum (%)" :value="$pengaturan->batas_hadir_min_persen ?? 75" min="1" max="100" required
                    hint="Siswa di bawah persentase ini disorot pada rekap bulanan." />
                <x-admin.input name="poin_maksimal_tahunan" type="number" label="Poin Maksimal per Tahun Ajaran" :value="$pengaturan->poin_maksimal_tahunan ?? 125" min="1" required
                    hint="Akumulasi poin kembali ke 0 setiap tahun ajaran baru." />
            </div>
        </x-admin.card>

        <div class="flex justify-end">
            <x-admin.button>Simpan Pengaturan</x-admin.button>
        </div>
    </form>
@endsection
