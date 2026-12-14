@extends('layouts.app')

@section('title', 'Detail Kasus ' . $kasus->kode_kasus)
@section('page_title', $bisaTindakLanjut ? 'Detail Kasus & Tindak Lanjut' : 'Detail Kasus Pelanggaran')

@section('breadcrumb')
    <a href="{{ route($konteks['prefixRute'].'.dashboard') }}" class="hover:text-zamrud">{{ $konteks['labelPeran'] }}</a>
    <span>/</span>
    <a href="{{ route($konteks['prefixRute'].'.kasus.index') }}" class="hover:text-zamrud">Kasus Pelanggaran</a>
    <span>/</span>
    <span class="font-medium text-zamrud">{{ $kasus->kode_kasus }}</span>
@endsection

@section('content')
    @php
        $bisaKelolaLampiran = $konteks['bisaKelolaLampiran'] ?? $bisaTindakLanjut;
        $isReadOnly = $konteks['isReadOnly'] ?? false;

        $warnaStatus = match ($kasus->status) {
            'selesai' => 'hijau',
            'diproses' => 'emas',
            'dibatalkan' => 'slate',
            default => 'merah',
        };
        $warnaKriteria = match ($kasus->jenisPelanggaran?->kriteria) {
            'do' => 'merah',
            'berat' => 'oranye',
            'sedang' => 'emas',
            default => 'hijau',
        };

        $namaPelapor = $kasus->pelapor?->nama_lengkap ?: ($kasus->pelapor?->name ?: '-');
        $namaPenangan = $kasus->penangan?->nama_lengkap ?: ($kasus->penangan?->name ?: 'Belum ditangani');
    @endphp

    <x-admin.header
        :judul="'Kasus ' . $kasus->kode_kasus"
        :subjudul="($kasus->jenisPelanggaran?->kode ?? '-') . ' — ' . ($kasus->jenisPelanggaran?->nama_jenis ?? '-')">
        @if ($isReadOnly)
            <x-admin.badge warna="slate" class="px-3 py-1 text-xs">
                Mode Pantau (Read-Only)
            </x-admin.badge>
        @endif
        <x-admin.badge :warna="$warnaStatus" class="px-3 py-1 text-xs">
            Status: {{ ucfirst($kasus->status) }}
        </x-admin.badge>
        <x-admin.button :href="route($konteks['prefixRute'].'.kasus.index')" variant="secondary">
            Kembali
        </x-admin.button>
    </x-admin.header>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Kolom Kiri & Tengah (2/3): Informasi Kasus, Siswa Terlibat & Tindak Lanjut --}}
        <div class="space-y-6 lg:col-span-2">
            {{-- Informasi Kejadian & Pasal --}}
            <x-admin.card judul="Informasi Kejadian & Pasal Pelanggaran">
                <div class="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <p class="text-xs font-semibold text-slate-500 uppercase">Tanggal &amp; Waktu Kejadian</p>
                        <p class="mt-1 font-medium text-slate-800">
                            {{ $kasus->tanggal_kejadian?->translatedFormat('d F Y') }}
                            @if ($kasus->waktu_kejadian)
                                · {{ substr($kasus->waktu_kejadian, 0, 5) }} WIB
                            @endif
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-500 uppercase">Lokasi Kejadian</p>
                        <p class="mt-1 font-medium text-slate-800">
                            {{ str_replace('_', ' ', ucfirst($kasus->lokasi_kejadian)) }}
                            @if ($kasus->detail_lokasi)
                                <span class="text-slate-500">({{ $kasus->detail_lokasi }})</span>
                            @endif
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-500 uppercase">Pelapor</p>
                        <p class="mt-1 font-medium text-slate-800">{{ $namaPelapor }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-slate-500 uppercase">Penangan Terakhir</p>
                        <p class="mt-1 font-medium text-slate-800">{{ $namaPenangan }}</p>
                    </div>
                    @if ($kasus->pengampu)
                        <div class="sm:col-span-2">
                            <p class="text-xs font-semibold text-slate-500 uppercase">Kelas &amp; Mapel Terkait</p>
                            <p class="mt-1 font-medium text-slate-800">
                                {{ $kasus->pengampu->kelas?->nama_kelas ?? '-' }} — {{ $kasus->pengampu->mapel?->nama_mapel ?? '-' }}
                            </p>
                        </div>
                    @endif
                </div>

                <div class="mt-4 rounded-xl border border-emas/40 bg-emas-soft/50 p-4 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="rounded bg-zamrud px-2 py-0.5 font-mono font-bold text-white">{{ $kasus->jenisPelanggaran?->kode }}</span>
                            <x-admin.badge :warna="$warnaKriteria">{{ strtoupper($kasus->jenisPelanggaran?->kriteria ?? 'ringan') }}</x-admin.badge>
                        </div>
                        <span class="text-sm font-bold text-zamrud">Bobot: {{ $kasus->jenisPelanggaran?->bobot_poin ?? 0 }} Poin</span>
                    </div>
                    <p class="mt-2 font-semibold text-slate-800">{{ $kasus->jenisPelanggaran?->nama_jenis }}</p>
                    @if ($kasus->jenisPelanggaran?->hukuman_tambahan)
                        <p class="mt-1 text-amber-900">
                            <strong>Hukuman Tambahan:</strong> {{ $kasus->jenisPelanggaran->hukuman_tambahan }}
                        </p>
                    @endif
                </div>

                <div class="mt-4 space-y-3 text-sm">
                    <div>
                        <p class="text-xs font-semibold text-slate-500 uppercase">Kronologi Kejadian</p>
                        <p class="mt-1 whitespace-pre-line rounded-lg bg-slate-50 p-3 text-slate-700">{{ $kasus->kronologi }}</p>
                    </div>
                    @if ($kasus->hukuman_langsung_diberikan)
                        <div>
                            <p class="text-xs font-semibold text-slate-500 uppercase">Tindakan / Hukuman Langsung</p>
                            <p class="mt-1 whitespace-pre-line rounded-lg bg-slate-50 p-3 text-slate-700">{{ $kasus->hukuman_langsung_diberikan }}</p>
                        </div>
                    @endif
                </div>
            </x-admin.card>

            {{-- Daftar Siswa Terlibat --}}
            <x-admin.card judul="Siswa Terlibat & Poin Dikenakan">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase">
                            <tr>
                                <th class="pb-2 pr-3">Siswa</th>
                                <th class="px-3 pb-2">Kelas</th>
                                <th class="px-3 pb-2">Peran</th>
                                <th class="px-3 pb-2 text-center">Poin</th>
                                <th class="pb-2 pl-3">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($kasus->kasusSiswa as $ks)
                                <tr>
                                    <td class="py-2.5 pr-3">
                                        <p class="font-semibold text-slate-800">{{ $ks->siswa?->nama_siswa }}</p>
                                        <p class="font-mono text-[11px] text-slate-500">NIS {{ $ks->siswa?->nis }}</p>
                                    </td>
                                    <td class="px-3 py-2.5 text-xs text-slate-700">{{ $ks->kelas?->nama_kelas ?? '-' }}</td>
                                    <td class="px-3 py-2.5">
                                        <x-admin.badge :warna="in_array($ks->peran, ['pelaku', 'provokator', 'terlibat'], true) ? 'emas' : 'slate'">
                                            {{ ucfirst($ks->peran) }}
                                        </x-admin.badge>
                                    </td>
                                    <td class="px-3 py-2.5 text-center">
                                        @if ($ks->poin_dikenakan > 0)
                                            <span class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-bold text-red-700">
                                                +{{ $ks->poin_dikenakan }}
                                            </span>
                                        @else
                                            <span class="text-xs text-slate-400">0</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 pl-3 text-xs text-slate-600">{{ $ks->catatan ?: '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-admin.card>

            {{-- Riwayat Tindak Lanjut (Pembinaan & Konseling BK) --}}
            <x-admin.card judul="Riwayat Tindak Lanjut & Konseling">
                @if ($kasus->tindakLanjut->isEmpty())
                    <p class="py-4 text-center text-sm text-slate-500">Belum ada catatan tindak lanjut atau konseling untuk kasus ini.</p>
                @else
                    <div class="space-y-4">
                        @foreach ($kasus->tindakLanjut as $tl)
                            @php
                                $namaPenanganTl = $tl->penangan?->nama_lengkap ?: ($tl->penangan?->name ?: '-');
                            @endphp
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <x-admin.badge warna="hijau">{{ str_replace('_', ' ', ucfirst($tl->jenis_tindakan)) }}</x-admin.badge>
                                        <span class="text-xs font-semibold text-slate-700">{{ $tl->tanggal_tindakan?->translatedFormat('d M Y') }}</span>
                                    </div>
                                    <span class="text-xs text-slate-500">Oleh: {{ $namaPenanganTl }}</span>
                                </div>
                                <p class="mt-2 whitespace-pre-line text-sm text-slate-800">{{ $tl->uraian_tindakan }}</p>
                                @if ($tl->hasil_tindakan)
                                    <p class="mt-2 text-xs text-slate-600">
                                        <strong>Hasil:</strong> {{ $tl->hasil_tindakan }}
                                    </p>
                                @endif
                                @if ($tl->tindak_lanjut_berikutnya)
                                    <p class="mt-1 text-xs font-medium text-zamrud">
                                        Rencana Berikutnya: {{ $tl->tindak_lanjut_berikutnya }}
                                    </p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($bisaTindakLanjut)
                    <div class="mt-6 border-t border-slate-200 pt-5">
                        <h4 class="text-sm font-bold text-zamrud">Tambah Catatan Tindak Lanjut / Konseling</h4>
                        <form method="POST" action="{{ route($konteks['prefixRute'].'.kasus.tindak-lanjut.store', $kasus) }}" class="mt-3 grid gap-3 sm:grid-cols-2">
                            @csrf
                            <x-admin.input
                                type="date"
                                name="tanggal_tindakan"
                                label="Tanggal Tindakan"
                                :value="old('tanggal_tindakan', now()->toDateString())"
                                required
                            />
                            <x-admin.select
                                name="jenis_tindakan"
                                label="Jenis Tindakan"
                                :value="old('jenis_tindakan', 'konseling_individu')"
                                :options="[
                                    'teguran_lisan' => 'Teguran Lisan',
                                    'peringatan_tertulis' => 'Peringatan Tertulis',
                                    'konseling_individu' => 'Konseling Individu',
                                    'konseling_kelompok' => 'Konseling Kelompok',
                                    'pemanggilan_ortu' => 'Pemanggilan Orang Tua',
                                    'perjanjian_tertulis' => 'Perjanjian Tertulis',
                                    'skorsing' => 'Skorsing',
                                    'home_visit' => 'Home Visit',
                                    'musyawarah' => 'Musyawarah Sekolah',
                                    'lainnya' => 'Lainnya',
                                ]"
                                required
                            />
                            <div class="sm:col-span-2">
                                <x-admin.textarea
                                    name="uraian_tindakan"
                                    label="Uraian Tindakan / Pembinaan"
                                    :value="old('uraian_tindakan')"
                                    rows="3"
                                    placeholder="Catat proses pembinaan atau sesi konseling..."
                                    required
                                />
                            </div>
                            <div class="sm:col-span-2">
                                <x-admin.textarea
                                    name="hasil_tindakan"
                                    label="Hasil Tindakan (Opsional)"
                                    :value="old('hasil_tindakan')"
                                    rows="2"
                                    placeholder="Respons siswa / kesepakatan yang dicapai..."
                                />
                            </div>
                            <x-admin.input
                                name="tindak_lanjut_berikutnya"
                                label="Rencana Tindak Lanjut Berikutnya (Opsional)"
                                :value="old('tindak_lanjut_berikutnya')"
                                placeholder="Contoh: Pantau kedisiplinan selama 2 minggu"
                            />
                            <x-admin.select
                                name="status_kasus"
                                label="Perbarui Status Kasus"
                                :value="old('status_kasus', $kasus->status === 'baru' ? 'diproses' : $kasus->status)"
                                :options="[
                                    'baru' => 'Baru',
                                    'diproses' => 'Diproses',
                                    'selesai' => 'Selesai',
                                    'dibatalkan' => 'Dibatalkan',
                                ]"
                            />
                            <div class="flex justify-end sm:col-span-2">
                                <x-admin.button type="submit">Simpan Tindak Lanjut</x-admin.button>
                            </div>
                        </form>
                    </div>
                @endif
            </x-admin.card>
        </div>

        {{-- Kolom Kanan (1/3): Status / Info Read-Only & Lampiran Bukti --}}
        <div class="space-y-6">
            @if ($bisaTindakLanjut)
                <x-admin.card judul="Status Penyelesaian Kasus">
                    <form method="POST" action="{{ route($konteks['prefixRute'].'.kasus.status.update', $kasus) }}" class="space-y-3">
                        @csrf
                        @method('PATCH')
                        <x-admin.select
                            name="status"
                            label="Ubah Status Kasus"
                            :value="$kasus->status"
                            :options="[
                                'baru' => 'Baru',
                                'diproses' => 'Diproses',
                                'selesai' => 'Selesai',
                                'dibatalkan' => 'Dibatalkan',
                            ]"
                            required
                        />
                        <x-admin.button type="submit" variant="emas" class="w-full">
                            Perbarui Status
                        </x-admin.button>
                    </form>
                </x-admin.card>
            @elseif ($isReadOnly)
                <x-admin.card judul="Status & Wewenang Akses">
                    <div class="space-y-2.5 text-xs text-slate-600">
                        <div class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-2">
                            <span class="font-medium text-slate-500">Status Saat Ini</span>
                            <x-admin.badge :warna="$warnaStatus">{{ ucfirst($kasus->status) }}</x-admin.badge>
                        </div>
                        <p class="leading-relaxed">
                            Akun <strong>Administrator</strong> berada pada mode pantau (<em>read-only</em>). Perubahan status kasus, pencatatan tindak lanjut, dan pengelolaan lampiran bukti dilakukan oleh <strong>Guru BK</strong> atau <strong>Wali Kelas</strong>.
                        </p>
                    </div>
                </x-admin.card>
            @endif

            <x-admin.card judul="Lampiran Bukti & Dokumen">
                @if ($kasus->lampiran->isEmpty())
                    <p class="py-3 text-center text-xs text-slate-500">Belum ada lampiran bukti diunggah.</p>
                @else
                    <ul class="space-y-2.5">
                        @foreach ($kasus->lampiran as $lampiran)
                            <li class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-xs">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="truncate font-semibold text-slate-800" title="{{ $lampiran->nama_file }}">
                                            {{ $lampiran->nama_file }}
                                        </p>
                                        <p class="mt-0.5 text-[11px] text-slate-500">
                                            {{ str_replace('_', ' ', ucfirst($lampiran->jenis_lampiran)) }}
                                            @if ($lampiran->ukuran_byte)
                                                · {{ number_format($lampiran->ukuran_byte / 1024, 1) }} KB
                                            @endif
                                        </p>
                                        @if ($lampiran->keterangan)
                                            <p class="mt-1 text-[11px] text-slate-600">{{ $lampiran->keterangan }}</p>
                                        @endif
                                    </div>
                                </div>
                                <div class="mt-2.5 flex flex-wrap items-center gap-2">
                                    <a href="{{ route($konteks['prefixRute'].'.kasus.lampiran.preview', [$kasus, $lampiran]) }}"
                                       target="_blank" rel="noopener"
                                       class="rounded border border-zamrud/30 bg-white px-2.5 py-1 text-[11px] font-semibold text-zamrud hover:bg-zamrud-soft">
                                        Preview
                                    </a>
                                    <a href="{{ route($konteks['prefixRute'].'.kasus.lampiran.download', [$kasus, $lampiran]) }}"
                                       class="rounded border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-100">
                                        Unduh
                                    </a>
                                    @if ($bisaTindakLanjut || ($bisaKelolaLampiran && (int) $lampiran->diunggah_oleh === (int) auth()->id()))
                                        <form method="POST" action="{{ route($konteks['prefixRute'].'.kasus.lampiran.destroy', [$kasus, $lampiran]) }}"
                                              onsubmit="return confirm('Hapus lampiran ini?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded border border-red-200 bg-white px-2.5 py-1 text-[11px] font-semibold text-red-600 hover:bg-red-50">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if ($bisaKelolaLampiran)
                    <div class="mt-4 border-t border-slate-200 pt-4">
                        <h4 class="text-xs font-bold text-slate-700">Unggah Lampiran Tambahan</h4>
                        <form method="POST" action="{{ route($konteks['prefixRute'].'.kasus.lampiran.store', $kasus) }}" enctype="multipart/form-data" class="mt-2.5 space-y-2.5">
                            @csrf
                            <x-admin.select
                                name="jenis_lampiran"
                                label="Jenis Lampiran"
                                value="bukti_kejadian"
                                :options="[
                                    'bukti_kejadian' => 'Bukti Kejadian',
                                    'berita_acara' => 'Berita Acara',
                                    'surat_perjanjian' => 'Surat Perjanjian',
                                    'surat_perjanjian_bermaterai' => 'Surat Perjanjian Bermaterai',
                                    'lainnya' => 'Lainnya',
                                ]"
                                required
                            />
                            <x-admin.input
                                name="keterangan"
                                label="Keterangan (Opsional)"
                                placeholder="Catatan berkas..."
                            />
                            <div>
                                <label class="mb-1 block text-xs font-semibold text-slate-700">Pilih File (Maks 5 MB)</label>
                                <input type="file" name="file" required accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx"
                                       class="block w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-700 file:mr-2 file:rounded file:border-0 file:bg-zamrud-soft file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-zamrud">
                            </div>
                            <x-admin.button type="submit" size="sm" class="w-full">Unggah Lampiran</x-admin.button>
                        </form>
                    </div>
                @endif
            </x-admin.card>
        </div>
    </div>
@endsection