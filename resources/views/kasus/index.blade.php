@extends('layouts.app')

@section('title', 'Daftar Kasus Pelanggaran')
@section('page_title', 'Daftar Kasus Pelanggaran Siswa')

@section('breadcrumb')
    <a href="{{ route($konteks['prefixRute'].'.dashboard') }}" class="hover:text-zamrud">{{ $konteks['labelPeran'] }}</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Kasus Pelanggaran</span>
@endsection

@section('content')
    @php
        $bisaCatatKasus = $konteks['bisaCatatKasus'] ?? true;
        $bisaTindakLanjut = $konteks['bisaTindakLanjut'] ?? false;
        $isReadOnly = $konteks['isReadOnly'] ?? false;
    @endphp

    <x-admin.header
        judul="Daftar Kasus & Pelanggaran Siswa"
        :subjudul="$isReadOnly
            ? 'Mode pantau (hanya lihat) untuk Administrator: melihat riwayat kasus, lampiran bukti, dan perkembangan pembinaan dari Guru BK atau Wali Kelas.'
            : 'Pencatatan kejadian pelanggaran tata tertib, lampiran bukti, dan riwayat tindak lanjut pembinaan.'">
        @if ($konteks['bisaMonitoringPoin'])
            <x-admin.button :href="route($konteks['prefixRute'].'.monitoring-poin.index')" variant="emas">
                Monitoring Poin & Sanksi
            </x-admin.button>
        @endif
        @if ($bisaCatatKasus)
            <x-admin.button :href="route($konteks['prefixRute'].'.kasus.create')">
                + Catat Pelanggaran Baru
            </x-admin.button>
        @endif
    </x-admin.header>

    <x-admin.card>
        <form method="GET" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
            <x-admin.select
                name="semester_id"
                label="Semester"
                :value="$semesterId"
                :options="$daftarSemester->pluck('nama_semester', 'id')->toArray()"
                placeholder="Semua semester"
            />
            <x-admin.select
                name="status"
                label="Status Kasus"
                :value="$status"
                :options="[
                    'baru' => 'Baru',
                    'diproses' => 'Diproses',
                    'selesai' => 'Selesai',
                    'dibatalkan' => 'Dibatalkan',
                ]"
                placeholder="Semua status"
            />
            <x-admin.select
                name="lokasi_kejadian"
                label="Lokasi"
                :value="$lokasi"
                :options="[
                    'dalam_kelas' => 'Dalam Kelas',
                    'luar_kelas' => 'Luar Kelas',
                    'luar_sekolah' => 'Luar Sekolah',
                ]"
                placeholder="Semua lokasi"
            />
            <x-admin.input
                name="q"
                label="Cari Kasus / Siswa"
                :value="$kataKunci"
                placeholder="Kode kasus, nama siswa, NIS..."
            />
            <div class="flex gap-2">
                <x-admin.button type="submit" class="w-full sm:w-auto">Filter</x-admin.button>
                <x-admin.button :href="route($konteks['prefixRute'].'.kasus.index')" variant="secondary">Reset</x-admin.button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.tabel>
        <thead>
            <tr>
                <th>Kode & Tanggal</th>
                <th>Pasal Pelanggaran</th>
                <th>Siswa Terlibat</th>
                <th>Lokasi</th>
                <th class="text-center">Tindak Lanjut & Bukti</th>
                <th class="text-center">Status</th>
                <th class="text-right">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarKasus as $kasus)
                @php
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
                @endphp
                <tr>
                    <td>
                        <p class="font-mono text-xs font-bold text-zamrud">{{ $kasus->kode_kasus }}</p>
                        <p class="text-xs text-slate-600">{{ $kasus->tanggal_kejadian?->translatedFormat('d M Y') }}</p>
                        @if ($kasus->waktu_kejadian)
                            <p class="text-[11px] text-slate-400">Pukul {{ substr($kasus->waktu_kejadian, 0, 5) }} WIB</p>
                        @endif
                    </td>
                    <td>
                        <div class="flex items-center gap-1.5">
                            <span class="font-mono text-xs font-bold text-slate-800">{{ $kasus->jenisPelanggaran?->kode }}</span>
                            <x-admin.badge :warna="$warnaKriteria">
                                {{ strtoupper($kasus->jenisPelanggaran?->kriteria ?? 'ringan') }} (+{{ $kasus->jenisPelanggaran?->bobot_poin ?? 0 }})
                            </x-admin.badge>
                        </div>
                        <p class="mt-1 text-xs font-medium text-slate-700">{{ $kasus->jenisPelanggaran?->nama_jenis }}</p>
                    </td>
                    <td>
                        <div class="space-y-1">
                            @foreach ($kasus->kasusSiswa->take(3) as $ks)
                                <div class="text-xs">
                                    <span class="font-semibold text-slate-800">{{ $ks->siswa?->nama_siswa }}</span>
                                    <span class="text-slate-500">({{ $ks->kelas?->nama_kelas ?? '-' }})</span>
                                    <span class="ml-1 rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-700">
                                        {{ ucfirst($ks->peran) }} · {{ $ks->poin_dikenakan }}p
                                    </span>
                                </div>
                            @endforeach
                            @if ($kasus->kasusSiswa->count() > 3)
                                <p class="text-[11px] font-medium text-zamrud">+{{ $kasus->kasusSiswa->count() - 3 }} siswa lainnya</p>
                            @endif
                        </div>
                    </td>
                    <td class="text-xs text-slate-600">
                        <p class="font-medium text-slate-800">{{ str_replace('_', ' ', ucfirst($kasus->lokasi_kejadian)) }}</p>
                        @if ($kasus->detail_lokasi)
                            <p class="text-[11px] text-slate-500">{{ $kasus->detail_lokasi }}</p>
                        @endif
                    </td>
                    <td class="text-center text-xs">
                        <div class="inline-flex flex-col items-center gap-1">
                            <span class="rounded bg-emerald-50 px-2 py-0.5 font-medium text-zamrud">
                                {{ $kasus->tindak_lanjut_count }} Tindak Lanjut
                            </span>
                            <span class="rounded bg-amber-50 px-2 py-0.5 font-medium text-amber-800">
                                {{ $kasus->lampiran_count }} Lampiran
                            </span>
                        </div>
                    </td>
                    <td class="text-center">
                        <x-admin.badge :warna="$warnaStatus">
                            {{ ucfirst($kasus->status) }}
                        </x-admin.badge>
                    </td>
                    <td class="text-right">
                        <x-admin.button :href="route($konteks['prefixRute'].'.kasus.show', $kasus)" size="sm" variant="secondary">
                            {{ $bisaTindakLanjut ? 'Detail & Tindak Lanjut' : 'Lihat Detail' }}
                        </x-admin.button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="py-10 text-center text-slate-500">
                        Belum ada data kasus pelanggaran yang tercatat pada filter ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </x-admin.tabel>

    {{ $daftarKasus->links() }}
@endsection