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

    <form id="form-catat-kasus" method="POST" action="{{ route($konteks['prefixRute'].'.kasus.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        {{-- Bagian 1: Pasal Pelanggaran & Waktu/Lokasi --}}
        <x-admin.card judul="1. Informasi Pasal Pelanggaran & Kejadian">
            <div class="grid gap-4 md:grid-cols-2">
                <div class="md:col-span-2">
                    <label for="jenis_pelanggaran_id" class="mb-1.5 block text-xs font-semibold text-slate-700">
                        Pasal Tata Tertib (Hanya Pasal Aktif) <span class="text-red-500">*</span>
                    </label>
                    <select id="jenis_pelanggaran_id" name="jenis_pelanggaran_id" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 shadow-xs focus:border-zamrud focus:ring-2 focus:ring-zamrud/20 focus:outline-none">
                        <option value="" disabled hidden selected>-- Pilih Pasal Pelanggaran --</option>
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
                            label="Kelas & Mata Pelajaran Terkait (Jika Terjadi Saat Jam Pelajaran)"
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

    const formKasus = document.getElementById('form-catat-kasus');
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

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatLabelSiswa(s) {
        return `${s.nama_siswa} (${s.nis}) — ${s.nama_kelas}`;
    }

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

    function filterSiswa(kataKunci) {
        const terms = kataKunci.trim().toLowerCase().split(/\s+/).filter(Boolean);
        if (terms.length === 0) {
            return daftarSiswa;
        }
        return daftarSiswa.filter((s) => {
            const gabungan = `${s.nama_siswa} ${s.nis} ${s.nama_kelas}`.toLowerCase();
            return terms.every((term) => gabungan.includes(term));
        });
    }

    function tutupSemuaDropdownKecuali(kecualiRow = null) {
        containerSiswa.querySelectorAll('[data-siswa-row]').forEach((r) => {
            if (r !== kecualiRow) {
                const dd = r.querySelector('[data-siswa-dropdown]');
                if (dd) dd.classList.add('hidden');
            }
        });
    }

    function buatBarisSiswa(index, data = {}) {
        const row = document.createElement('div');
        row.setAttribute('data-siswa-row', '');
        row.className = 'grid gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3 md:grid-cols-12 md:items-start';

        const peran = data.peran || 'pelaku';
        const catatan = data.catatan || '';
        const siswaAwal = data.siswa_id
            ? daftarSiswa.find((s) => String(s.id) === String(data.siswa_id))
            : null;

        row.innerHTML = `
            <div class="relative md:col-span-5" data-siswa-combobox>
                <label class="mb-1 block text-xs font-semibold text-slate-700">
                    Nama Siswa <span class="text-red-500">*</span>
                </label>
                <input type="hidden" name="siswa[${index}][siswa_id]" value="${siswaAwal ? siswaAwal.id : ''}" data-siswa-id-input>
                <div class="relative">
                    <input type="text"
                           value="${siswaAwal ? escapeHtml(formatLabelSiswa(siswaAwal)) : ''}"
                           data-siswa-search
                           autocomplete="off"
                           placeholder="Ketik nama siswa, NIS, atau kelas..."
                           class="w-full rounded-lg border ${siswaAwal ? 'border-zamrud bg-emerald-50/30' : 'border-slate-300 bg-white'} py-2 pr-8 pl-3 text-sm text-slate-800 focus:border-zamrud focus:ring-2 focus:ring-zamrud/20 focus:outline-none">
                    <button type="button"
                            data-clear-siswa
                            title="Hapus pilihan siswa"
                            class="${siswaAwal ? '' : 'hidden'} absolute top-1/2 right-2 -translate-y-1/2 rounded px-1.5 py-0.5 text-xs font-bold text-slate-400 hover:bg-slate-200/70 hover:text-slate-700">
                        &times;
                    </button>
                </div>
                <p data-siswa-error class="mt-1 hidden text-[11px] font-medium text-red-600">
                    Pilih salah satu siswa dari daftar saran yang muncul.
                </p>
                <div data-siswa-dropdown
                     class="absolute z-30 mt-1 hidden max-h-60 w-full overflow-y-auto rounded-xl border border-slate-200 bg-white py-1 shadow-lg">
                </div>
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
                <input type="text" name="siswa[${index}][catatan]" value="${escapeHtml(catatan)}"
                       placeholder="Keterangan singkat..."
                       class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-zamrud focus:ring-2 focus:ring-zamrud/20 focus:outline-none">
            </div>
            <div class="flex items-center justify-between gap-2 md:col-span-1 md:flex-col md:items-end md:pt-5">
                <span data-poin-badge class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600">0 Poin</span>
                <button type="button" data-hapus-baris
                        class="rounded-lg border border-red-200 bg-white px-2.5 py-1 text-xs font-semibold text-red-600 hover:bg-red-50">
                    Hapus
                </button>
            </div>
        `;

        const hiddenIdInput = row.querySelector('[data-siswa-id-input]');
        const searchInput = row.querySelector('[data-siswa-search]');
        const clearBtn = row.querySelector('[data-clear-siswa]');
        const errorText = row.querySelector('[data-siswa-error]');
        const dropdown = row.querySelector('[data-siswa-dropdown]');

        let activeIndex = -1;
        let currentMatches = [];

        function setTerpilih(siswa) {
            hiddenIdInput.value = siswa.id;
            searchInput.value = formatLabelSiswa(siswa);
            searchInput.classList.remove('border-slate-300', 'border-red-400', 'bg-white');
            searchInput.classList.add('border-zamrud', 'bg-emerald-50/30');
            clearBtn.classList.remove('hidden');
            errorText.classList.add('hidden');
            dropdown.classList.add('hidden');
            activeIndex = -1;
        }

        function resetPilihan(kosongkanTeks = false) {
            hiddenIdInput.value = '';
            if (kosongkanTeks) {
                searchInput.value = '';
                clearBtn.classList.add('hidden');
            }
            searchInput.classList.remove('border-zamrud', 'bg-emerald-50/30');
            searchInput.classList.add('border-slate-300', 'bg-white');
        }

        function renderDropdown() {
            const hasil = filterSiswa(searchInput.value);
            currentMatches = hasil.slice(0, 25);
            activeIndex = currentMatches.length > 0 ? 0 : -1;

            if (currentMatches.length === 0) {
                dropdown.innerHTML = `
                    <div class="px-3 py-2.5 text-xs text-slate-500">
                        Siswa tidak ditemukan untuk kata kunci "<span class="font-semibold text-slate-700">${escapeHtml(searchInput.value)}</span>".
                    </div>
                `;
            } else {
                let itemsHtml = currentMatches.map((s, idx) => {
                    const isSelected = String(hiddenIdInput.value) === String(s.id);
                    const isActive = idx === activeIndex;
                    return `
                        <button type="button"
                                data-siswa-option-idx="${idx}"
                                class="flex w-full items-center justify-between gap-2 px-3 py-2 text-left text-xs transition ${isActive ? 'bg-zamrud-soft text-zamrud-dark' : 'text-slate-700 hover:bg-slate-100'}">
                            <div>
                                <p class="font-semibold ${isSelected ? 'text-zamrud' : 'text-slate-900'}">${escapeHtml(s.nama_siswa)}</p>
                                <p class="text-[11px] text-slate-500">NIS ${escapeHtml(s.nis)} • Kelas ${escapeHtml(s.nama_kelas)}</p>
                            </div>
                            ${isSelected ? '<span class="rounded bg-zamrud px-1.5 py-0.5 text-[10px] font-bold text-white">Dipilih</span>' : ''}
                        </button>
                    `;
                }).join('');

                if (hasil.length > currentMatches.length) {
                    itemsHtml += `
                        <div class="border-t border-slate-100 px-3 py-1.5 text-[11px] text-slate-400">
                            Menampilkan ${currentMatches.length} dari ${hasil.length} siswa. Ketik lebih spesifik untuk mempersempit hasil.
                        </div>
                    `;
                }

                dropdown.innerHTML = itemsHtml;
            }

            dropdown.classList.remove('hidden');
        }

        function sorotItemAktif() {
            const buttons = dropdown.querySelectorAll('[data-siswa-option-idx]');
            buttons.forEach((btn, idx) => {
                if (idx === activeIndex) {
                    btn.classList.remove('text-slate-700', 'hover:bg-slate-100');
                    btn.classList.add('bg-zamrud-soft', 'text-zamrud-dark');
                    btn.scrollIntoView({ block: 'nearest' });
                } else {
                    btn.classList.remove('bg-zamrud-soft', 'text-zamrud-dark');
                    btn.classList.add('text-slate-700', 'hover:bg-slate-100');
                }
            });
        }

        searchInput.addEventListener('focus', () => {
            tutupSemuaDropdownKecuali(row);
            renderDropdown();
        });

        searchInput.addEventListener('input', () => {
            resetPilihan(false);
            clearBtn.classList.toggle('hidden', searchInput.value.length === 0);
            errorText.classList.add('hidden');
            tutupSemuaDropdownKecuali(row);
            renderDropdown();
        });

        searchInput.addEventListener('keydown', (e) => {
            if (dropdown.classList.contains('hidden')) {
                if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                    e.preventDefault();
                    renderDropdown();
                }
                return;
            }

            if (e.key === 'ArrowDown') {
                e.preventDefault();
                if (currentMatches.length > 0) {
                    activeIndex = (activeIndex + 1) % currentMatches.length;
                    sorotItemAktif();
                }
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                if (currentMatches.length > 0) {
                    activeIndex = (activeIndex - 1 + currentMatches.length) % currentMatches.length;
                    sorotItemAktif();
                }
            } else if (e.key === 'Enter') {
                if (activeIndex >= 0 && currentMatches[activeIndex]) {
                    e.preventDefault();
                    setTerpilih(currentMatches[activeIndex]);
                }
            } else if (e.key === 'Escape') {
                dropdown.classList.add('hidden');
            }
        });

        dropdown.addEventListener('mousedown', (e) => {
            const btn = e.target.closest('[data-siswa-option-idx]');
            if (!btn) return;
            e.preventDefault();
            const idx = parseInt(btn.getAttribute('data-siswa-option-idx'), 10);
            if (currentMatches[idx]) {
                setTerpilih(currentMatches[idx]);
            }
        });

        clearBtn.addEventListener('click', () => {
            resetPilihan(true);
            errorText.classList.add('hidden');
            searchInput.focus();
            renderDropdown();
        });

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
            row.querySelector('[data-siswa-id-input]').name = `siswa[${idx}][siswa_id]`;
            row.querySelector('[data-peran-select]').name = `siswa[${idx}][peran]`;
            row.querySelector('input[name*="[catatan]"]').name = `siswa[${idx}][catatan]`;
        });
    }

    document.addEventListener('click', (e) => {
        if (!e.target.closest('[data-siswa-combobox]')) {
            tutupSemuaDropdownKecuali(null);
        }
    });

    formKasus.addEventListener('submit', (e) => {
        let barisPertamaKosong = null;

        containerSiswa.querySelectorAll('[data-siswa-row]').forEach((row) => {
            const hiddenId = row.querySelector('[data-siswa-id-input]');
            const searchInput = row.querySelector('[data-siswa-search]');
            const errorText = row.querySelector('[data-siswa-error]');

            if (!hiddenId.value) {
                errorText.classList.remove('hidden');
                searchInput.classList.remove('border-slate-300', 'border-zamrud');
                searchInput.classList.add('border-red-400');
                if (!barisPertamaKosong) {
                    barisPertamaKosong = searchInput;
                }
            }
        });

        if (barisPertamaKosong) {
            e.preventDefault();
            barisPertamaKosong.focus();
            barisPertamaKosong.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    let nextIndex = 0;
    (Array.isArray(oldSiswa) && oldSiswa.length > 0 ? oldSiswa : [{}]).forEach((item) => {
        containerSiswa.appendChild(buatBarisSiswa(nextIndex++, item));
    });

    btnTambahSiswa.addEventListener('click', () => {
        const currentCount = containerSiswa.querySelectorAll('[data-siswa-row]').length;
        const barisBaru = buatBarisSiswa(currentCount, { peran: 'pelaku' });
        containerSiswa.appendChild(barisBaru);
        perbaruiBadgePoinSemuaBaris();
        barisBaru.querySelector('[data-siswa-search]').focus();
    });

    selectPasal.addEventListener('change', perbaruiInfoPasal);
    perbaruiInfoPasal();
});
</script>
@endpush