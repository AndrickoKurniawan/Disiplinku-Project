@extends('layouts.app')

@section('title', 'Pengaturan Sekolah')
@section('page_title', 'Pengaturan Sekolah')

@section('breadcrumb')
    <a href="{{ route('admin.dashboard') }}" class="hover:text-zamrud">Admin</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Pengaturan Sekolah</span>
@endsection

@section('content')
    @php
        $defaultLogoKiriUrl = is_file(public_path('images/Lambang_Kabupaten_Siak.png'))
            ? asset('images/Lambang_Kabupaten_Siak.png')
            : null;
        $logoKiriKustomAda = filled($pengaturan->logo_kabupaten_path) && is_file(public_path($pengaturan->logo_kabupaten_path));
        $logoKiriUrl = $logoKiriKustomAda ? asset($pengaturan->logo_kabupaten_path) : $defaultLogoKiriUrl;

        $logoKananAda = filled($pengaturan->logo_sekolah_path) && is_file(public_path($pengaturan->logo_sekolah_path));
        $logoKananUrl = $logoKananAda ? asset($pengaturan->logo_sekolah_path) : null;
    @endphp

    <style>
        .kop-logo-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 1rem;
        }
        @media (min-width: 640px) {
            .kop-logo-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        .kop-logo-card {
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            background: #f8fafc;
            padding: 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .kop-logo-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .kop-logo-badge {
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.15rem 0.6rem;
            border-radius: 9999px;
            background: #e2e8f0;
            color: #334155;
        }
        .kop-logo-badge.aktif {
            background: #d1fae5;
            color: #065f46;
        }
        .kop-logo-preview {
            height: 120px;
            border: 1.5px dashed #cbd5e1;
            border-radius: 0.5rem;
            background: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0.5rem;
            overflow: hidden;
        }
        .kop-logo-preview img {
            max-height: 96px;
            max-width: 100%;
            width: auto;
            height: auto;
            object-fit: contain;
        }
        .kop-logo-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
        }
        .kop-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.45rem 0.9rem;
            border-radius: 0.5rem;
            font-size: 0.8125rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.15s ease, opacity 0.15s ease;
            border: 1px solid transparent;
            user-select: none;
        }
        .kop-btn-primary {
            background: #0f766e;
            color: #ffffff;
        }
        .kop-btn-primary:hover {
            background: #115e59;
        }
        .kop-btn-danger {
            background: #ffffff;
            color: #dc2626;
            border-color: #fca5a5;
        }
        .kop-btn-danger:hover:not(:disabled) {
            background: #fef2f2;
        }
        .kop-btn-danger:disabled {
            opacity: 0.45;
            cursor: not-allowed;
        }
        .kop-logo-info {
            font-size: 0.75rem;
            color: #64748b;
            min-height: 1rem;
        }
        .kop-logo-info.warn {
            color: #b45309;
            font-weight: 500;
        }
    </style>

    <form method="POST" action="{{ route('admin.pengaturan.update') }}" enctype="multipart/form-data" class="space-y-6">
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

            <div class="mt-6 border-t border-slate-200 pt-5">
                <div class="mb-4">
                    <h3 class="text-sm font-semibold text-slate-800">Logo Kop Surat (PDF)</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Format PNG/JPG/WEBP maksimal 5 MB. Logo kanan bersifat opsional dan dapat dibiarkan kosong apabila kop surat hanya memakai satu logo di sisi kiri. Klik <strong>Simpan Pengaturan</strong> di bawah setelah mengubah atau menghapus logo.</p>
                </div>

                <div class="kop-logo-grid">
                    {{-- Logo Kiri --}}
                    <div class="kop-logo-card">
                        <div class="kop-logo-head">
                            <span class="text-sm font-semibold text-slate-800">Logo Kiri (Utama)</span>
                            <span class="kop-logo-badge {{ $logoKiriKustomAda ? 'aktif' : '' }}">
                                {{ $logoKiriKustomAda ? 'Logo Kustom' : 'Default' }}
                            </span>
                        </div>

                        <div class="kop-logo-preview">
                            <img id="preview-logo-kiri"
                                 src="{{ $logoKiriUrl ?? '' }}"
                                 alt="Pratinjau Logo Kiri"
                                 style="{{ $logoKiriUrl ? '' : 'display:none;' }}">
                            <span id="placeholder-logo-kiri" class="text-xs text-slate-400" style="{{ $logoKiriUrl ? 'display:none;' : '' }}">
                                Belum ada logo kiri
                            </span>
                        </div>

                        <input type="file" name="logo_kiri" id="input-logo-kiri" accept="image/png,image/jpeg,image/webp" style="display:none;">
                        <input type="hidden" name="hapus_logo_kiri" id="hapus-logo-kiri" value="0">

                        <div class="kop-logo-actions">
                            <label for="input-logo-kiri" class="kop-btn kop-btn-primary">Ubah Logo</label>
                            <button type="button"
                                    id="btn-hapus-logo-kiri"
                                    class="kop-btn kop-btn-danger"
                                    {{ $logoKiriKustomAda ? '' : 'disabled' }}>
                                Hapus / Default
                            </button>
                        </div>

                        <div id="info-logo-kiri" class="kop-logo-info">
                            {{ $logoKiriKustomAda ? 'Menggunakan logo kustom yang diunggah.' : 'Menggunakan logo default kabupaten.' }}
                        </div>
                        @error('logo_kiri')
                            <p class="text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Logo Kanan (Opsional) --}}
                    <div class="kop-logo-card">
                        <div class="kop-logo-head">
                            <span class="text-sm font-semibold text-slate-800">Logo Kanan (Opsional)</span>
                            <span class="kop-logo-badge {{ $logoKananAda ? 'aktif' : '' }}">
                                {{ $logoKananAda ? 'Aktif' : 'Kosong' }}
                            </span>
                        </div>

                        <div class="kop-logo-preview">
                            <img id="preview-logo-kanan"
                                 src="{{ $logoKananUrl ?? '' }}"
                                 alt="Pratinjau Logo Kanan"
                                 style="{{ $logoKananUrl ? '' : 'display:none;' }}">
                            <span id="placeholder-logo-kanan" class="text-center text-xs text-slate-400" style="{{ $logoKananUrl ? 'display:none;' : '' }}">
                                Kosong (tidak ditampilkan di kop surat)
                            </span>
                        </div>

                        <input type="file" name="logo_kanan" id="input-logo-kanan" accept="image/png,image/jpeg,image/webp" style="display:none;">
                        <input type="hidden" name="hapus_logo_kanan" id="hapus-logo-kanan" value="0">

                        <div class="kop-logo-actions">
                            <label for="input-logo-kanan" class="kop-btn kop-btn-primary">
                                {{ $logoKananAda ? 'Ubah Logo' : 'Unggah Logo' }}
                            </label>
                            <button type="button"
                                    id="btn-hapus-logo-kanan"
                                    class="kop-btn kop-btn-danger"
                                    {{ $logoKananAda ? '' : 'disabled' }}>
                                Hapus Logo
                            </button>
                        </div>

                        <div id="info-logo-kanan" class="kop-logo-info">
                            {{ $logoKananAda ? 'Logo kanan aktif tampil di kop surat PDF.' : 'Dibiarkan kosong (hanya 1 logo di kiri).' }}
                        </div>
                        @error('logo_kanan')
                            <p class="text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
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

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            function aturKontrolLogo(opsi) {
                var input = document.getElementById(opsi.inputId);
                var hapusInput = document.getElementById(opsi.hapusInputId);
                var btnHapus = document.getElementById(opsi.btnHapusId);
                var img = document.getElementById(opsi.imgId);
                var placeholder = document.getElementById(opsi.placeholderId);
                var info = document.getElementById(opsi.infoId);
                if (!input || !hapusInput || !btnHapus || !img || !placeholder || !info) return;

                input.addEventListener('change', function () {
                    var file = input.files && input.files[0];
                    if (!file) return;
                    hapusInput.value = '0';
                    var reader = new FileReader();
                    reader.onload = function (e) {
                        img.src = e.target.result;
                        img.style.display = '';
                        placeholder.style.display = 'none';
                        btnHapus.disabled = false;
                        info.textContent = 'File dipilih: ' + file.name + ' (klik Simpan Pengaturan).';
                        info.classList.add('warn');
                    };
                    reader.readAsDataURL(file);
                });

                btnHapus.addEventListener('click', function () {
                    input.value = '';
                    if (opsi.punyaKustom) {
                        hapusInput.value = '1';
                        if (opsi.fallbackUrl) {
                            img.src = opsi.fallbackUrl;
                            img.style.display = '';
                            placeholder.style.display = 'none';
                        } else {
                            img.src = '';
                            img.style.display = 'none';
                            placeholder.style.display = '';
                        }
                        info.textContent = opsi.pesanHapus;
                        info.classList.add('warn');
                        btnHapus.disabled = true;
                    } else {
                        hapusInput.value = '0';
                        if (opsi.fallbackUrl) {
                            img.src = opsi.fallbackUrl;
                            img.style.display = '';
                            placeholder.style.display = 'none';
                        } else {
                            img.src = '';
                            img.style.display = 'none';
                            placeholder.style.display = '';
                        }
                        info.textContent = opsi.pesanDefault;
                        info.classList.remove('warn');
                        btnHapus.disabled = true;
                    }
                });
            }

            aturKontrolLogo({
                inputId: 'input-logo-kiri',
                hapusInputId: 'hapus-logo-kiri',
                btnHapusId: 'btn-hapus-logo-kiri',
                imgId: 'preview-logo-kiri',
                placeholderId: 'placeholder-logo-kiri',
                infoId: 'info-logo-kiri',
                punyaKustom: {{ $logoKiriKustomAda ? 'true' : 'false' }},
                fallbackUrl: @json($defaultLogoKiriUrl),
                pesanHapus: 'Logo kustom akan dihapus & kembali ke default setelah klik Simpan Pengaturan.',
                pesanDefault: 'Menggunakan logo default kabupaten.'
            });

            aturKontrolLogo({
                inputId: 'input-logo-kanan',
                hapusInputId: 'hapus-logo-kanan',
                btnHapusId: 'btn-hapus-logo-kanan',
                imgId: 'preview-logo-kanan',
                placeholderId: 'placeholder-logo-kanan',
                infoId: 'info-logo-kanan',
                punyaKustom: {{ $logoKananAda ? 'true' : 'false' }},
                fallbackUrl: null,
                pesanHapus: 'Logo kanan akan dikosongkan setelah klik Simpan Pengaturan.',
                pesanDefault: 'Dibiarkan kosong (hanya 1 logo di kiri).'
            });
        });
    </script>
@endsection