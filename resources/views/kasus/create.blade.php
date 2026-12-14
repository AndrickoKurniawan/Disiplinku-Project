@extends('layouts.app')

@section('title', 'Catat Pelanggaran Siswa')
@section('page_title', 'Form Pencatatan Kejadian Pelanggaran')

@section('breadcrumb')
    <a href="{{ route($konteks['prefixRute'].'.dashboard') }}" class="hover:text-zamrud">{{ $konteks['labelPeran'] }}</a>
    <span>/</span>
    <a href="{{ route($konteks['prefixRute'].'.kasus.index') }}" class="hover:text-zamrud">Kasus Pelanggaran</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Catat Baru</span>
@endsection

@section('content')
    <x-admin.header
        judul="Pencatatan Kejadian Pelanggaran Siswa"
        subjudul="Catat kejadian pelanggaran untuk satu atau beberapa siswa sekaligus beserta unggahan bukti kejadian.">
        <x-admin.button :href="route($konteks['prefixRute'].'.kasus.index')" variant="secondary">
            Kembali ke Daftar Kasus
        </x-admin.button>
    </x-admin.header>

    @if ($errors->any())
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <p class="font-semibold">Mohon periksa kembali isian formulir:</p>
            <ul class="mt-1 list-disc pl-5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route($konteks['prefixRute'].'.kasus.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        {{-- Bagian 1: Pasal Pelanggaran & Waktu/Lokasi --}}
        <x-admin.card judul="1. Informasi Pasal Pelanggaran &amp; Kejadian">
            <div class="grid gap-4 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label for="jenis_pelanggaran_id" class="mb-1.5 block text-xs font-semibold text-slate-700">
                        Pasal Tata Tertib (Hanya Pasal Aktif) <span class="text-red-500">*</span>
                    </label>
                    <select id="jenis_pelanggaran_id" name="jenis_pelanggaran_id" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-xs focus:border-zamrud focus:ring-2 focus:ring-zamrud/20 focus:outline-none">
                        <option value="">-- Pilih Pasal Pelanggaran --</option>
                        @foreach ($daftarPasal as $pasal)
                            <option value="{{ $pasal->id }}"
                                    data-kode="{{ $pasal->kode }}"
                                    data-kriteria="{{ strtoupper($pasal->kriteria) }}"
                                    data-poin="{{ $pasal->bobot_poin }}"
                                    data-hukuman="{{ $pasal->hukuman_tambahan ?? '-' }}"
                                    data-deskripsi="{{ $pasal->deskripsi ?? '' }}"
                                    @selected((string) old('jenis_pelanggaran_id') === (string) $pasal->id)>
                                [{{ $pasal->kode }}] {{ $pasal->nama_jenis }} — {{ $pasal->bobot_poin }} Poin ({{ ucfirst($pasal->kriteria) }})
                            </option>
                        @endforeach
                    </select>

                    {{-- Panel Info Otomatis Bobot Poin & Hukuman Tambahan --}}
                    <div id="info-pasal-box" class="mt-3 hidden rounded-xl border border-emas/40 bg-emas-soft/60 p-4 text-xs text-slate-800">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span id="info-kode" class="rounded bg-zamrud px-2 py-0.5 font-mono font-bold text-white"></span>
                                <span id="info-kriteria" class="rounded bg-emas px-2 py-0.5 font-bold text-zamrud-dark"></span>
                            </div>
                            <span class="text-sm font-bold text-zamrud">Bobot: <span id="info-poin">0</span> Poin</span>
                        </div>
                        <p id="info-deskripsi" class="mt-2 text-slate-600"></p>
                        <div class="mt-2 rounded-lg border border-amber-200 bg-white/80 px-3 py-2">
                            <span class="font-semibold text-amber-900">Hukuman Tambahan / Edukatif:</span>
                            <span id="info-hukuman" class="text-slate-700">-</span>
                        </div>
                    </div>
                </div>

                <x-admin.input
                    type="date"
                    name="tanggal_kejadian"
                    label="Tanggal Kejadian"
                    :value="old('tanggal_kejadian', now()->toDateString())"
                    required
                />

                <x-admin.input
                    type="time"
                    name="waktu_kejadian"
                    label="Waktu Kejadian (Opsional)"
                    :value="old('waktu_kejadian', now()->format('H:i'))"
                />

                <x-admin.select
                    name="lokasi_kejadian"
                    label="Lokasi Kejadian"
                    :value="old('lokasi_kejadian', $konteks['defaultLokasi'])"
                    :options="[
                        'dalam_kelas' => 'Dalam Kelas (Jam Pelajaran)',
                        'luar_kelas' => 'Luar Kelas (Lingkungan Sekolah)',
                        'luar_sekolah' => 'Luar Sekolah',
                    ]"
                    required
                />

                <x-admin.input
                    name="detail_lokasi"
                    label="Detail Lokasi (Opsional)"
                    :value="old('detail_lokasi')"
                    placeholder="Contoh: Ruang Kelas VIII-A, Lapangan Upacara, Kantin"
                />

                @if ($daftarPengampu->isNotEmpty())
                    <div class="md:col-span-2">
                        <x-admin.select
                            name="pengampu_id"
                            label="Kelas &amp; Mata Pelajaran Terkait (Jika Terjadi Saat Jam Pelajaran)"
                            :value="old('pengampu_id')"
                            :options="$daftarPengampu->mapWithKeys(fn ($pg) => [$pg->id => ($pg->kelas?->nama_kelas ?? '-') . ' — ' . ($pg->mapel?->nama_mapel ?? '-')])->toArray()"
                            placeholder="Tidak terikat mapel tertentu"
                        />
                    </div>
                @endif

                <div class="md:col-span-2">
                    <x-admin.textarea
                        name="kronologi"
                        label="Kronologi Kejadian"
                        :value="old('kronologi')"
                        rows="3"
                        placeholder="Uraikan kronologi kejadian pelanggaran secara objektif dan jelas..."
                        required
                    />
                </div>

                <div class="md:col-span-2">
                    <x-admin.textarea
                        name="hukuman_langsung_diberikan"
                        label="Tindakan / Hukuman Edukatif Langsung (Opsional)"
                        :value="old('hukuman_langsung_diberikan')"
                        rows="2"
                        placeholder="Contoh: Teguran lisan, membersihkan halaman, atau diamankan barang bukti..."
                    />
                </div>
            </div>
        </x-admin.card>

        {{-- Bagian 2: Multi-Siswa Terlibat --}}
        <x-admin.card judul="2. Daftar Siswa Terlibat (Mendukung Lebih Dari 1 Siswa)">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
                <p>
                    Peran <strong class="text-zamrud">Pelaku / Provokator / Terlibat</strong> otomatis menerima bobot poin penuh.
                    Peran <strong>Korban / Saksi</strong> menerima <strong>0 poin</strong>.
                </p>
                <button type="button" id="btn-tambah-siswa"
                        class="inline-flex items-center gap-1.5 rounded-lg bg-zamrud px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-zamrud-light">
                    + Tambah Baris Siswa
                </button>
            </div>

            <div id="daftar-siswa-container" class="space-y-3"></div>
        </x-admin.card>

        {{-- Bagian 3: Unggah File Bukti Kejadian --}}
        <x-admin.card judul="3. Unggah Bukti Kejadian (Opsional)">
            <div class="grid gap-4 md:grid-cols-2">
                <x-admin.select
                    name="jenis_lampiran"
                    label="Jenis Lampiran"
                    :value="old('jenis_lampiran', 'bukti_kejadian')"
                    :options="[
                        'bukti_kejadian' => 'Foto / Bukti Kejadian',
                        'berita_acara' => 'Berita Acara',
                        'surat_perjanjian' => 'Surat Perjanjian',
                        'surat_perjanjian_bermaterai' => 'Surat Perjanjian Bermaterai',
                        'lainnya' => 'Dokumen Lainnya',
                    ]"
                />
                <x-admin.input
                    name="keterangan_lampiran"
                    label="Keterangan Lampiran (Opsional)"
                    :value="old('keterangan_lampiran')"
                    placeholder="Contoh: Foto dokumentasi kejadian di lapangan"
                />
                <div class="md:col-span-2">
                    <label for="lampiran" class="mb-1.5 block text-xs font-semibold text-slate-700">
                        Pilih File Bukti (JPG, PNG, WEBP, PDF, DOC, DOCX — Maks. 5 MB per file, maks. 5 file)
                    </label>
                    <input id="lampiran" name="lampiran[]" type="file" multiple
                           accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx"
                           class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-zamrud-soft file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-zamrud hover:file:bg-emerald-100">
                </div>
            </div>
        </x-admin.card>

        <div class="flex items-center justify-end gap-3">
            <x-admin.button :href="route($konteks['prefixRute'].'.kasus.index')" variant="secondary">Batal</x-admin.button>
            <x-admin.button type="submit">Simpan Kasus Pelanggaran</x-admin.button>
        </div>
    </form>
@endsection

@push('scripts')
@php
    $oldSiswa = old('siswa', [
        ['siswa_id' => '', 'peran' => 'pelaku', 'catatan' => ''],
    ]);
@endphp
<script>
document.addEventListener('DOMContentLoaded', () => {
    const daftarSiswa = @json($daftarSiswa);
    const oldSiswa = @json($oldSiswa);
    
    const selectPasal = document.getElementById('jenis_pelanggaran_id');
    const infoBox = document.getElementById('info-pasal-box');
    const infoKode = document.getElementById('info-kode');
    const infoKriteria = document.getElementById('info-kriteria');
    const infoPoin = document.getElementById('info-poin');
    const infoDeskripsi = document.getElementById('info-deskripsi');
    const infoHukuman = document.getElementById('info-hukuman');

    const containerSiswa = document.getElementById('daftar-siswa-container');
    const btnTambahSiswa = document.getElementById('btn-tambah-siswa');

    const peranBerpoin = ['pelaku', 'provokator', 'terlibat'];

    function poinSaatIni() {
        const opt = selectPasal.options[selectPasal.selectedIndex];
        return opt && opt.value ? parseInt(opt.dataset.poin || '0', 10) : 0;
    }

    function perbaruiInfoPasal() {
        const opt = selectPasal.options[selectPasal.selectedIndex];
        if (!opt || !opt.value) {
            infoBox.classList.add('hidden');
        } else {
            infoBox.classList.remove('hidden');
            infoKode.textContent = opt.dataset.kode || '-';
            infoKriteria.textContent = opt.dataset.kriteria || '-';
            infoPoin.textContent = opt.dataset.poin || '0';
            infoDeskripsi.textContent = opt.dataset.deskripsi || '';
            infoHukuman.textContent = opt.dataset.hukuman || '-';
        }
        perbaruiBadgePoinSemuaBaris();
    }

    function perbaruiBadgePoinSemuaBaris() {
        const poin = poinSaatIni();
        containerSiswa.querySelectorAll('[data-siswa-row]').forEach((row) => {
            const selectPeran = row.querySelector('[data-peran-select]');
            const badgePoin = row.querySelector('[data-poin-badge]');
            if (!selectPeran || !badgePoin) return;
            const kenaPoin = peranBerpoin.includes(selectPeran.value);
            badgePoin.textContent = kenaPoin ? `+${poin} Poin` : '0 Poin';
            badgePoin.className = kenaPoin
                ? 'inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-bold text-red-700'
                : 'inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600';
        });
    }

    function buatOpsiSiswa(selectedId) {
        let html = '<option value="">-- Pilih Siswa --</option>';
        daftarSiswa.forEach((s) => {
            const selected = String(selectedId) === String(s.id) ? 'selected' : '';
            html += `<option value="${s.id}" ${selected}>${s.nama_siswa} (${s.nis}) — ${s.nama_kelas}</option>`;
        });
        return html;
    }

    function buatBarisSiswa(index, data = {}) {
        const row = document.createElement('div');
        row.setAttribute('data-siswa-row', '');
        row.className = 'grid gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3 md:grid-cols-12 md:items-end';

        const peran = data.peran || 'pelaku';
        const catatan = data.catatan || '';

        row.innerHTML = `
            <div class="md:col-span-5">
                <label class="mb-1 block text-xs font-semibold text-slate-700">Nama Siswa <span class="text-red-500">*</span></label>
                <select name="siswa[${index}][siswa_id]" required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-zamrud focus:ring-2 focus:ring-zamrud/20 focus:outline-none">
                    ${buatOpsiSiswa(data.siswa_id || '')}
                </select>
            </div>
            <div class="md:col-span-3">
                <label class="mb-1 block text-xs font-semibold text-slate-700">Peran <span class="text-red-500">*</span></label>
                <select name="siswa[${index}][peran]" data-peran-select required
                        class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-zamrud focus:ring-2 focus:ring-zamrud/20 focus:outline-none">
                    <option value="pelaku" ${peran === 'pelaku' ? 'selected' : ''}>Pelaku</option>
                    <option value="provokator" ${peran === 'provokator' ? 'selected' : ''}>Provokator</option>
                    <option value="terlibat" ${peran === 'terlibat' ? 'selected' : ''}>Terlibat</option>
                    <option value="korban" ${peran === 'korban' ? 'selected' : ''}>Korban</option>
                    <option value="saksi" ${peran === 'saksi' ? 'selected' : ''}>Saksi</option>
                </select>
            </div>
            <div class="md:col-span-3">
                <label class="mb-1 block text-xs font-semibold text-slate-700">Catatan (Opsional)</label>
                <input type="text" name="siswa[${index}][catatan]" value="${catatan.replace(/"/g, '&quot;')}"
                       placeholder="Keterangan singkat..."
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-zamrud focus:ring-2 focus:ring-zamrud/20 focus:outline-none">
            </div>
            <div class="flex items-center justify-between gap-2 md:col-span-1 md:flex-col md:items-end">
                <span data-poin-badge class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">0 Poin</span>
                <button type="button" data-hapus-baris
                        class="rounded-lg border border-red-200 bg-white px-2.5 py-1 text-xs font-semibold text-red-600 hover:bg-red-50">
                    Hapus
                </button>
            </div>
        `;

        row.querySelector('[data-peran-select]').addEventListener('change', perbaruiBadgePoinSemuaBaris);
        row.querySelector('[data-hapus-baris]').addEventListener('click', () => {
            if (containerSiswa.querySelectorAll('[data-siswa-row]').length <= 1) {
                alert('Minimal satu siswa harus dipilih dalam satu kasus.');
                return;
            }
            row.remove();
            susunUlangIndeks();
        });

        return row;
    }

    function susunUlangIndeks() {
        containerSiswa.querySelectorAll('[data-siswa-row]').forEach((row, idx) => {
            row.querySelector('select[name*="[siswa_id]"]').name = `siswa[${idx}][siswa_id]`;
            row.querySelector('select[name*="[peran]"]').name = `siswa[${idx}][peran]`;
            row.querySelector('input[name*="[catatan]"]').name = `siswa[${idx}][catatan]`;
        });
    }

    let nextIndex = 0;
    (Array.isArray(oldSiswa) && oldSiswa.length > 0 ? oldSiswa : [{}]).forEach((item) => {
        containerSiswa.appendChild(buatBarisSiswa(nextIndex++, item));
    });

    btnTambahSiswa.addEventListener('click', () => {
        const currentCount = containerSiswa.querySelectorAll('[data-siswa-row]').length;
        containerSiswa.appendChild(buatBarisSiswa(currentCount, { peran: 'pelaku' }));
        perbaruiBadgePoinSemuaBaris();
    });

    selectPasal.addEventListener('change', perbaruiInfoPasal);
    perbaruiInfoPasal();
});
</script>
@endpush
