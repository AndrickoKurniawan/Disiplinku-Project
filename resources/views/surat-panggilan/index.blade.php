@extends('layouts.app')

@section('title', 'Surat Panggilan Orang Tua / Wali')
@section('page_title', 'Surat Panggilan Orang Tua / Wali Siswa')

@section('breadcrumb')
    <a href="{{ route($konteks['prefixRute'].'.dashboard') }}" class="hover:text-zamrud">{{ $konteks['labelPeran'] }}</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Surat Panggilan Orang Tua</span>
@endsection

@section('content')
    <x-admin.header
        judul="Surat Panggilan Orang Tua / Wali Siswa"
        subjudul="Kelola jadwal pemanggilan resmi orang tua/wali siswa lengkap dengan cetak PDF berkop SMP Negeri 2 Sungai Apit.">
        <x-admin.button :href="route($konteks['prefixRute'].'.surat-peringatan.index')" variant="secondary">
            Surat Peringatan (SP)
        </x-admin.button>
        <x-admin.button :href="route($konteks['prefixRute'].'.surat-panggilan.create')" variant="emas">
            + Buat Surat Panggilan
        </x-admin.button>
    </x-admin.header>

    <x-admin.card>
        <form method="GET" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
            <x-admin.select
                name="semester_id"
                label="Semester"
                :value="$semesterId"
                :options="$daftarSemester->pluck('nama_semester', 'id')->toArray()"
            />
            <x-admin.select
                name="kelas_id"
                label="Kelas"
                :value="$kelasId"
                :options="$daftarKelas->pluck('nama_kelas', 'id')->toArray()"
                :placeholder="$konteks['isWaliKelas'] ? 'Semua kelas binaan' : 'Semua kelas'"
            />
            <x-admin.select
                name="status"
                label="Status Kehadiran"
                :value="$status"
                :options="[
                    'diterbitkan' => 'Diterbitkan',
                    'hadir' => 'Orang Tua Hadir',
                    'tidak_hadir' => 'Tidak Hadir',
                    'dijadwalkan_ulang' => 'Dijadwalkan Ulang',
                    'dibatalkan' => 'Dibatalkan',
                ]"
                placeholder="Semua status"
            />
            <x-admin.input
                name="q"
                label="Cari Nomor / Siswa"
                :value="$kataKunci"
                placeholder="Nomor surat / nama siswa..."
            />
            <div class="flex gap-2">
                <x-admin.button type="submit">Filter</x-admin.button>
                <x-admin.button :href="route($konteks['prefixRute'].'.surat-panggilan.index')" variant="secondary">Reset</x-admin.button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.tabel>
        <thead>
            <tr>
                <th>Nomor &amp; Tgl Surat</th>
                <th>Siswa &amp; Orang Tua</th>
                <th>Jadwal &amp; Tempat Pertemuan</th>
                <th>Keperluan &amp; Pejabat Penemu</th>
                <th class="text-center">Status</th>
                <th class="text-right">Aksi &amp; PDF</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarPanggilan as $item)
                <tr>
                    <td>
                        <p class="font-mono text-xs font-bold text-zamrud">{{ $item->nomor_surat }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">Tgl Surat: {{ $item->tanggal_surat?->format('d/m/Y') }}</p>
                    </td>
                    <td>
                        <p class="font-semibold text-slate-800">{{ $item->siswa?->nama_siswa ?? '-' }}</p>
                        <p class="text-xs text-slate-500">
                            Kelas {{ $item->kelas?->nama_kelas ?? '-' }} &bull; Ortu: {{ $item->siswa?->nama_ortu ?: '-' }}
                        </p>
                    </td>
                    <td>
                        <p class="text-xs font-bold text-slate-800">{{ $item->tanggal_pertemuan?->format('d/m/Y') }} &bull; {{ $item->jam_pertemuan }}</p>
                        <p class="mt-0.5 text-xs text-slate-600">{{ $item->tempat_pertemuan }}</p>
                    </td>
                    <td>
                        <p class="text-xs font-medium text-slate-800">{{ $item->keperluan_umum }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-500">Menghadap: {{ $item->menghadap_kepada ?: '-' }}</p>
                    </td>
                    <td class="text-center">
                        <x-admin.badge :warna="$item->warnaBadgeStatus()">
                            {{ $item->labelStatus() }}
                        </x-admin.badge>
                    </td>
                    <td class="text-right">
                        <div class="inline-flex flex-wrap justify-end gap-1.5">
                            <x-admin.button size="sm" variant="secondary" :href="route($konteks['prefixRute'].'.surat-panggilan.show', $item)">
                                Detail
                            </x-admin.button>
                            <x-admin.button size="sm" variant="primary" target="_blank" :href="route($konteks['prefixRute'].'.surat-panggilan.pdf', $item)">
                                PDF
                            </x-admin.button>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="py-10 text-center text-slate-500">
                        Belum ada riwayat Surat Panggilan Orang Tua pada filter ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </x-admin.tabel>

    {{ $daftarPanggilan->links() }}
@endsection
