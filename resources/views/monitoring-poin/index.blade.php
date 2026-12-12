@extends('layouts.app')

@section('title', 'Monitoring Poin Tahunan & Wajib Sanksi')
@section('page_title', 'Monitoring Poin Pelanggaran Tahunan (Maks 125)')

@section('breadcrumb')
    <a href="{{ route($prefixRute.'.dashboard') }}" class="hover:text-zamrud">{{ $labelPeran }}</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Monitoring Poin &amp; Sanksi</span>
@endsection

@section('content')
    <x-admin.header
        judul="Monitoring Poin Pelanggaran Tahunan &amp; Sanksi Bertahap"
        subjudul="Akumulasi poin tahun ajaran dari v_poin_pelanggaran_tahunan (batas maks {{ $batasPoinMaks }} poin) dan antrean wajib sanksi dari v_perlu_sanksi_poin.">
        <x-admin.button :href="route($prefixRute.'.kasus.index')" variant="secondary">Daftar Kasus</x-admin.button>
        <x-admin.button :href="route($prefixRute.'.kasus.create')">+ Catat Pelanggaran</x-admin.button>
    </x-admin.header>

    {{-- Referensi 5 Jenjang Sanksi Poin --}}
    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
        @foreach ($aturanSanksi as $aturan)
            @php
                $borderWarna = match (true) {
                    $aturan->batas_poin >= 125 => 'border-red-300 bg-red-50/70',
                    $aturan->batas_poin >= 100 => 'border-orange-300 bg-orange-50/70',
                    $aturan->batas_poin >= 75 => 'border-amber-300 bg-amber-50/70',
                    default => 'border-emas/50 bg-emas-soft/50',
                };
            @endphp
            <div class="rounded-xl border {{ $borderWarna }} p-3.5 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-800">Jenjang {{ $aturan->jenjang }}</span>
                    <span class="rounded-full bg-white px-2 py-0.5 text-xs font-bold text-zamrud shadow-2xs">&ge; {{ $aturan->batas_poin }} Poin</span>
                </div>
                <p class="mt-1.5 text-xs font-semibold text-slate-800">{{ $aturan->nama_sanksi }}</p>
                <p class="mt-1 text-[11px] text-slate-600">PJ: {{ str_replace('_', ' ', ucfirst($aturan->penanggung_jawab)) }}</p>
            </div>
        @endforeach
    </div>

    {{-- Filter Pencarian --}}
    <x-admin.card>
        <form method="GET" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <x-admin.select
                name="tahun_ajaran"
                label="Tahun Ajaran"
                :value="$tahunAjaran"
                :options="$daftarTahunAjaran->mapWithKeys(fn ($ta) => [$ta => $ta])->toArray()"
            />
            <x-admin.select
                name="kelas_id"
                label="Kelas"
                :value="$kelasId"
                :options="$daftarKelas->pluck('nama_kelas', 'id')->toArray()"
                :placeholder="$isWaliKelas ? 'Semua kelas binaan' : 'Semua kelas'"
            />
            <x-admin.select
                name="kategori_status"
                label="Status Poin"
                :value="$kategoriStatus"
                :options="[
                    'aman' => 'Aman (< 30)',
                    'perhatian' => 'Perhatian (30-74)',
                    'sp1' => 'SP 1 (75-99)',
                    'kritis' => 'Kritis (>= 100)',
                ]"
                placeholder="Semua status"
            />
            <x-admin.select
                name="jenjang"
                label="Jenjang Sanksi"
                :value="$jenjang"
                :options="$aturanSanksi->mapWithKeys(fn ($a) => [$a->jenjang => 'Jenjang ' . $a->jenjang . ' (' . $a->batas_poin . ' Poin)'])->toArray()"
                placeholder="Semua jenjang"
            />
            <x-admin.input
                name="q"
                label="Cari Siswa / NIS"
                :value="$kataKunci"
                placeholder="Nama siswa atau NIS..."
            />
            <div class="flex gap-2">
                <x-admin.button type="submit">Tampilkan</x-admin.button>
                <x-admin.button :href="route($prefixRute.'.monitoring-poin.index', ['tab' => $tab])" variant="secondary">Reset</x-admin.button>
            </div>
        </form>
    </x-admin.card>

    {{-- Navigasi Tab --}}
    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-2">
        <a href="{{ route($prefixRute.'.monitoring-poin.index', array_merge(request()->except('page_poin', 'page_sanksi'), ['tab' => 'monitoring'])) }}"
           class="rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tab !== 'sanksi' ? 'bg-zamrud text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100' }}">
            Monitoring Poin Tahunan ({{ $daftarPoinTahunan->total() }})
        </a>
        <a href="{{ route($prefixRute.'.monitoring-poin.index', array_merge(request()->except('page_poin', 'page_sanksi'), ['tab' => 'sanksi'])) }}"
           class="rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tab === 'sanksi' ? 'bg-zamrud text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100' }}">
            Wajib Sanksi Bertahap ({{ $daftarPerluSanksi->total() }})
        </a>
    </div>

    @if ($tab !== 'sanksi')
        {{-- Tab 1: v_poin_pelanggaran_tahunan --}}
        <x-admin.tabel>
            <thead>
                <tr>
                    <th>Kelas</th>
                    <th>Siswa</th>
                    <th class="text-center">Jumlah Kasus</th>
                    <th class="w-64">Progres Poin ({{ $batasPoinMaks }} Maks)</th>
                    <th class="text-center">Sisa Poin</th>
                    <th class="text-center">Kategori Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftarPoinTahunan as $row)
                    @php
                        $persen = $row->batas_poin_maksimal > 0
                            ? min(100, round(($row->total_poin / $row->batas_poin_maksimal) * 100))
                            : 0;
                        $warnaBar = match (true) {
                            $row->total_poin >= 100 => 'bg-red-600',
                            $row->total_poin >= 75 => 'bg-orange-500',
                            $row->total_poin >= 30 => 'bg-emas',
                            default => 'bg-zamrud',
                        };
                        $warnaBadge = match ($row->kategori_status) {
                            'kritis' => 'merah',
                            'sp1' => 'oranye',
                            'perhatian' => 'emas',
                            default => 'hijau',
                        };
                    @endphp
                    <tr>
                        <td class="font-semibold text-slate-800">{{ $row->nama_kelas }}</td>
                        <td>
                            <p class="font-semibold text-slate-800">{{ $row->nama_siswa }}</p>
                            <p class="font-mono text-[11px] text-slate-500">NIS {{ $row->nis }}</p>
                        </td>
                        <td class="text-center text-sm font-semibold text-slate-700">{{ $row->jumlah_kasus }}</td>
                        <td>
                            <div class="flex items-center justify-between text-xs font-semibold">
                                <span class="text-slate-800">{{ $row->total_poin }} / {{ $row->batas_poin_maksimal }} Poin</span>
                                <span class="text-slate-500">{{ $persen }}%</span>
                            </div>
                            <div class="mt-1.5 h-2.5 w-full overflow-hidden rounded-full bg-slate-200">
                                <div class="h-full rounded-full {{ $warnaBar }} transition-all" style="width: {{ $persen }}%"></div>
                            </div>
                        </td>
                        <td class="text-center font-mono text-xs font-semibold text-slate-700">
                            {{ $row->sisa_poin }}
                        </td>
                        <td class="text-center">
                            <x-admin.badge :warna="$warnaBadge">
                                {{ strtoupper($row->kategori_status) }}
                            </x-admin.badge>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-10 text-center text-slate-500">
                            Tidak ada data poin siswa untuk tahun ajaran dan filter yang dipilih.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin.tabel>

        {{ $daftarPoinTahunan->links() }}
    @else
        {{-- Tab 2: v_perlu_sanksi_poin --}}
        <x-admin.tabel>
            <thead>
                <tr>
                    <th>Kelas</th>
                    <th>Siswa</th>
                    <th class="text-center">Total Poin</th>
                    <th>Jenjang &amp; Sanksi Wajib</th>
                    <th>Penanggung Jawab</th>
                    <th>Kewajiban Tindak Lanjut</th>
                    @if ($prefixRute !== 'admin')
                        <th class="text-right">Aksi</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @forelse ($daftarPerluSanksi as $item)
                    @php
                        $warnaSanksi = match (true) {
                            (int) $item->batas_poin >= 125 => 'merah',
                            (int) $item->batas_poin >= 100 => 'oranye',
                            (int) $item->batas_poin >= 75 => 'emas',
                            default => 'kuning',
                        };
                    @endphp
                    <tr>
                        <td class="font-semibold text-slate-800">{{ $item->nama_kelas }}</td>
                        <td>
                            <p class="font-semibold text-slate-800">{{ $item->nama_siswa }}</p>
                            <p class="font-mono text-[11px] text-slate-500">NIS {{ $item->nis }}</p>
                        </td>
                        <td class="text-center">
                            <span class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-bold text-red-700">
                                {{ $item->total_poin }} / {{ $item->batas_poin_maksimal }} Poin
                            </span>
                            <p class="mt-0.5 text-[11px] text-slate-500">Ambang &ge; {{ $item->batas_poin }}</p>
                        </td>
                        <td>
                            <x-admin.badge :warna="$warnaSanksi">
                                Jenjang {{ $item->jenjang }} ({{ $item->batas_poin }} Poin)
                            </x-admin.badge>
                            <p class="mt-1 text-xs font-semibold text-slate-800">{{ $item->nama_sanksi }}</p>
                        </td>
                        <td class="text-xs font-medium text-slate-700">
                            {{ str_replace('_', ' ', ucfirst($item->penanggung_jawab)) }}
                        </td>
                        <td class="text-xs text-slate-700">
                            <p>{{ $item->tindakan ?: '-' }}</p>
                            <div class="mt-1.5 flex flex-wrap gap-1">
                                @if ($item->perlu_panggilan_ortu)
                                    <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-semibold text-amber-800">Panggilan Ortu</span>
                                @endif
                                @if ($item->perlu_perjanjian)
                                    <span class="rounded bg-blue-100 px-1.5 py-0.5 text-[10px] font-semibold text-blue-800">Surat Perjanjian</span>
                                @endif
                                @if ($item->perlu_materai)
                                    <span class="rounded bg-purple-100 px-1.5 py-0.5 text-[10px] font-semibold text-purple-800">Materai Rp10.000</span>
                                @endif
                                @if ($item->durasi_skorsing_hari)
                                    <span class="rounded bg-red-100 px-1.5 py-0.5 text-[10px] font-semibold text-red-800">Skorsing {{ $item->durasi_skorsing_hari }} Hari</span>
                                @endif
                                @if ($item->perlu_persetujuan_kepsek)
                                    <span class="rounded bg-slate-200 px-1.5 py-0.5 text-[10px] font-semibold text-slate-800">Persetujuan Kepsek</span>
                                @endif
                            </div>
                        </td>
                        @if ($prefixRute !== 'admin')
                            <td class="text-right">
                                <x-admin.button
                                    size="sm"
                                    variant="emas"
                                    :href="route($prefixRute.'.surat-peringatan.create', [
                                        'jalur' => 'poin',
                                        'tahun_ajaran' => $item->tahun_ajaran,
                                        'siswa_id' => $item->siswa_id,
                                    ])">
                                    Terbitkan SP
                                </x-admin.button>
                            </td>
                        @endif
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $prefixRute !== 'admin' ? 7 : 6 }}" class="py-10 text-center text-slate-500">
                            Tidak ada siswa yang wajib sanksi poin bertahap pada filter ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin.tabel>

        {{ $daftarPerluSanksi->links() }}
    @endif
@endsection
