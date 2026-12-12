@extends('layouts.app')

@section('title', 'Terbitkan Surat Peringatan')
@section('page_title', 'Terbitkan Surat Peringatan Baru')

@section('breadcrumb')
    <a href="{{ route($konteks['prefixRute'].'.dashboard') }}" class="hover:text-zamrud">{{ $konteks['labelPeran'] }}</a>
    <span>/</span>
    <a href="{{ route($konteks['prefixRute'].'.surat-peringatan.index') }}" class="hover:text-zamrud">Surat Peringatan</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Terbitkan Baru</span>
@endsection

@section('content')
    <x-admin.header
        judul="Form Penerbitan Surat Peringatan (SP 1 / SP 2 / SP 3)"
        subjudul="Nomor surat dihasilkan otomatis secara berurutan per tahun tanpa bentrok (Estimasi nomor berikutnya: {{ $estimasiNomor }}).">
        <x-admin.button :href="route($konteks['prefixRute'].'.surat-peringatan.index')" variant="secondary">
            Kembali ke Daftar SP
        </x-admin.button>
    </x-admin.header>

    {{-- Pilihan Jalur & Filter Kelas Kandidat --}}
    <x-admin.card judul="1. Pilih Jalur Penerbitan & Filter Kelas Siswa Memenuhi Syarat">
        <form method="GET" action="{{ route($konteks['prefixRute'].'.surat-peringatan.create') }}" class="grid gap-4 sm:grid-cols-3 sm:items-end">
            <x-admin.select
                name="jalur"
                label="Jalur Penerbitan SP"
                :value="$jalur"
                :options="[
                    'alfa' => 'Jalur Ketidakhadiran Alfa (v_perlu_sp)',
                    'poin' => 'Jalur Akumulasi Poin Sanksi (v_perlu_sanksi_poin)',
                ]"
            />
            <x-admin.select
                name="kelas_id"
                label="Filter Kelas"
                :value="$filterKelasId"
                :options="$daftarKelas->pluck('nama_kelas', 'id')->toArray()"
                :placeholder="$konteks['isWaliKelas'] ? 'Semua kelas binaan' : 'Semua kelas'"
            />
            <div class="flex gap-2">
                <x-admin.button type="submit" variant="emas">Muat Siswa Memenuhi Syarat</x-admin.button>
            </div>
        </form>
    </x-admin.card>

    @php
        $prefillKey = '';
        $prefillTingkat = 1;
        $prefillAlasan = '';
        $prefillMaterai = false;

        if ($jalur === 'alfa' && $prefillKandidat) {
            $prefillKey = $prefillKandidat->siswa_id . ':' . $prefillKandidat->mapel_id . ':' . $prefillKandidat->semester_id;
            $prefillTingkat = (int) $prefillKandidat->tingkat_sp;
            $prefillAlasan = "Berdasarkan rekapitulasi kehadiran tatap muka Semester " . ucfirst((string) $prefillKandidat->semester) . " Tahun Ajaran {$prefillKandidat->tahun_ajaran}, peserta didik tercatat tidak hadir tanpa keterangan (Alfa) sebanyak {$prefillKandidat->total_alfa} kali pertemuan pada mata pelajaran {$prefillKandidat->nama_mapel} (melampaui batas minimal {$prefillKandidat->batas_alfa} Alfa untuk {$prefillKandidat->nama_sp}).";
        } elseif ($jalur === 'poin' && $prefillKandidat) {
            $prefillKey = $prefillKandidat->siswa_id . '|' . $prefillKandidat->tahun_ajaran;
            $prefillTingkat = (int) ($prefillKandidat->tingkat_sp ?: 1);
            $prefillMaterai = (bool) $prefillKandidat->perlu_materai;
            $prefillAlasan = "Berdasarkan rekam jejak kedisiplinan Tahun Ajaran {$prefillKandidat->tahun_ajaran}, peserta didik telah mengakumulasikan {$prefillKandidat->total_poin} poin pelanggaran tata tertib (mencapai ambang Jenjang {$prefillKandidat->jenjang}: {$prefillKandidat->nama_sanksi}). " . ($prefillKandidat->tindakan ?: '');
        }
    @endphp

    <x-admin.card judul="2. Detail Penerbitan Surat Peringatan">
        <form method="POST" action="{{ route($konteks['prefixRute'].'.surat-peringatan.store') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="jalur" value="{{ $jalur }}">

            <div class="rounded-xl border border-emas/40 bg-emas-soft/60 px-4 py-3 text-xs text-slate-700">
                <span class="font-bold text-zamrud">Nomor Surat Otomatis:</span>
                Sistem akan mengunci counter dan menerbitkan nomor resmi berformat
                <code class="rounded bg-white px-1.5 py-0.5 font-mono font-bold text-zamrud">{{ $estimasiNomor }}</code>
                saat tombol simpan ditekan.
            </div>

            @if ($jalur === 'alfa')
                <div>
                    <label for="kandidat_key" class="mb-1 block text-sm font-medium text-slate-700">
                        Siswa Memenuhi Syarat SP Jalur Alfa (<code class="text-xs">v_perlu_sp</code>) <span class="text-red-500">*</span>
                    </label>
                    <select id="kandidat_key" name="kandidat_key" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-zamrud focus:outline-none focus:ring-2 focus:ring-zamrud/20">
                        <option value="">-- Pilih Siswa &amp; Mata Pelajaran Pemicu --</option>
                        @foreach ($kandidatAlfa as $row)
                            @php
                                $key = $row->siswa_id . ':' . $row->mapel_id . ':' . $row->semester_id;
                                $alasanOtomatis = "Berdasarkan rekapitulasi kehadiran tatap muka Semester " . ucfirst((string) $row->semester) . " Tahun Ajaran {$row->tahun_ajaran}, peserta didik tercatat tidak hadir tanpa keterangan (Alfa) sebanyak {$row->total_alfa} kali pertemuan pada mata pelajaran {$row->nama_mapel} (melampaui batas minimal {$row->batas_alfa} Alfa untuk {$row->nama_sp}).";
                            @endphp
                            <option value="{{ $key }}"
                                    data-tingkat="{{ $row->tingkat_sp }}"
                                    data-alasan="{{ $alasanOtomatis }}"
                                    @selected(old('kandidat_key', $prefillKey) === $key)>
                                [{{ $row->nama_kelas }}] {{ $row->nama_siswa }} (NIS {{ $row->nis }}) — {{ $row->nama_mapel }}: {{ $row->total_alfa }} Alfa &rarr; {{ $row->nama_sp }}
                            </option>
                        @endforeach
                    </select>
                    @if ($kandidatAlfa->isEmpty())
                        <p class="mt-1.5 text-xs font-medium text-amber-700">
                            Saat ini belum ada kandidat siswa di <code>v_perlu_sp</code> pada filter kelas/semester ini.
                        </p>
                    @endif
                    @error('kandidat_key')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            @else
                <div>
                    <label for="kandidat_key" class="mb-1 block text-sm font-medium text-slate-700">
                        Siswa Memenuhi Syarat Jalur Poin Sanksi (<code class="text-xs">v_perlu_sanksi_poin</code>) <span class="text-red-500">*</span>
                    </label>
                    <select id="kandidat_key" name="kandidat_key" required
                            class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-zamrud focus:outline-none focus:ring-2 focus:ring-zamrud/20">
                        <option value="">-- Pilih Siswa Memenuhi Ambang Poin --</option>
                        @foreach ($kandidatPoin as $row)
                            @php
                                $key = $row->siswa_id . '|' . $row->tahun_ajaran;
                                $alasanOtomatis = "Berdasarkan rekam jejak kedisiplinan Tahun Ajaran {$row->tahun_ajaran}, peserta didik telah mengakumulasikan {$row->total_poin} poin pelanggaran tata tertib (mencapai ambang Jenjang {$row->jenjang}: {$row->nama_sanksi}). " . ($row->tindakan ?: '');
                            @endphp
                            <option value="{{ $key }}"
                                    data-tingkat="{{ $row->tingkat_sp ?: 1 }}"
                                    data-materai="{{ $row->perlu_materai ? '1' : '0' }}"
                                    data-alasan="{{ $alasanOtomatis }}"
                                    @selected(old('kandidat_key', $prefillKey) === $key)>
                                [{{ $row->nama_kelas }}] {{ $row->nama_siswa }} (NIS {{ $row->nis }}) — {{ $row->total_poin }} Poin &rarr; Jenjang {{ $row->jenjang }} ({{ $row->nama_sanksi }})
                            </option>
                        @endforeach
                    </select>
                    @if ($kandidatPoin->isEmpty())
                        <p class="mt-1.5 text-xs font-medium text-amber-700">
                            Saat ini belum ada kandidat siswa di <code>v_perlu_sanksi_poin</code> pada filter kelas/tahun ajaran ini.
                        </p>
                    @endif
                    @error('kandidat_key')
                        <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                    @enderror
                </div>
            @endif

            <div class="grid gap-4 sm:grid-cols-3">
                <x-admin.select
                    name="tingkat_sp"
                    label="Tingkat Surat Peringatan"
                    :value="old('tingkat_sp', $prefillTingkat)"
                    :options="[
                        1 => 'Surat Peringatan 1 (SP 1)',
                        2 => 'Surat Peringatan 2 (SP 2)',
                        3 => 'Surat Peringatan 3 (SP 3)',
                    ]"
                    required
                />
                <x-admin.input
                    name="tanggal_terbit"
                    type="date"
                    label="Tanggal Terbit Surat"
                    :value="old('tanggal_terbit', now()->toDateString())"
                    required
                />
                <x-admin.select
                    name="status"
                    label="Status Pelacakan Awal"
                    :value="old('status', 'diterbitkan')"
                    :options="\App\Models\SuratPeringatan::STATUS_PELACAKAN"
                    required
                />
            </div>

            <x-admin.textarea
                name="alasan_ringkas"
                label="Uraian Resmi Pelanggaran / Ketidakhadiran (Tercetak di PDF)"
                rows="4"
                :value="old('alasan_ringkas', $prefillAlasan)"
                placeholder="Tuliskan uraian formal dasar penerbitan Surat Peringatan..."
                required
            />

            <div class="grid gap-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4 sm:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Opsi Perjanjian Bermaterai</label>
                    <label class="mt-2 inline-flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" id="perlu_materai" name="perlu_materai" value="1"
                               @checked(old('perlu_materai', $prefillMaterai))
                               class="h-4 w-4 rounded border-slate-300 text-zamrud focus:ring-zamrud">
                        <span>Sertakan kotak Materai Rp10.000</span>
                    </label>
                </div>
                <x-admin.input
                    name="skorsing_mulai"
                    type="date"
                    label="Tanggal Mulai Skorsing (Opsional)"
                    :value="old('skorsing_mulai')"
                    hint="Khusus sanksi skorsing (mis. Jenjang 100 Poin)"
                />
                <x-admin.input
                    name="skorsing_selesai"
                    type="date"
                    label="Tanggal Selesai Skorsing (Opsional)"
                    :value="old('skorsing_selesai')"
                />
            </div>

            <x-admin.textarea
                name="catatan_internal"
                label="Catatan Internal Guru BK / Wali Kelas (Tidak Tercetak di PDF)"
                rows="2"
                :value="old('catatan_internal')"
                placeholder="Catatan pembinaan internal sekolah..."
            />

            <div class="flex flex-wrap items-center justify-end gap-3 border-t border-slate-200 pt-4">
                <x-admin.button :href="route($konteks['prefixRute'].'.surat-peringatan.index')" variant="secondary">
                    Batal
                </x-admin.button>
                <x-admin.button type="submit">
                    Terbitkan &amp; Simpan Surat Peringatan
                </x-admin.button>
            </div>
        </form>
    </x-admin.card>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const selectKandidat = document.getElementById('kandidat_key');
        const selectTingkat = document.getElementById('tingkat_sp');
        const textareaAlasan = document.getElementById('alasan_ringkas');
        const checkboxMaterai = document.getElementById('perlu_materai');

        if (!selectKandidat) return;

        selectKandidat.addEventListener('change', function () {
            const opt = selectKandidat.options[selectKandidat.selectedIndex];
            if (!opt || !opt.value) return;

            if (opt.dataset.tingkat && selectTingkat) {
                selectTingkat.value = opt.dataset.tingkat;
            }
            if (opt.dataset.alasan && textareaAlasan) {
                textareaAlasan.value = opt.dataset.alasan;
            }
            if (checkboxMaterai && typeof opt.dataset.materai !== 'undefined') {
                checkboxMaterai.checked = opt.dataset.materai === '1';
            }
        });
    });
</script>
@endpush
