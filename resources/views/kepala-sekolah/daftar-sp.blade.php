@extends('layouts.app')

@section('title', 'Daftar SP Terbit')
@section('page_title', 'Daftar Surat Peringatan (SP) Terbit')

@section('breadcrumb')
    <a href="{{ route('kepala-sekolah.dashboard') }}" class="hover:text-zamrud">Kepala Sekolah</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Daftar SP Terbit</span>
@endsection

@section('content')
    <x-admin.header
        judul="Daftar Surat Peringatan (SP) Terbit"
        subjudul="Pantauan seluruh Surat Peringatan (SP 1, SP 2, dan SP 3) yang diterbitkan oleh Wali Kelas atau Guru BK.">
    </x-admin.header>

    <x-admin.card>
        <form method="GET" action="{{ route('kepala-sekolah.daftar-sp.index') }}" class="grid gap-3 sm:grid-cols-3 lg:items-end">
            <x-admin.select
                name="tahun_ajaran"
                label="Tahun Ajaran"
                :value="$tahunAjaran"
                :options="$daftarTahunAjaran->mapWithKeys(fn ($ta) => [$ta => $ta])->toArray()"
            />
            <x-admin.select
                name="tingkat_sp"
                label="Tingkat SP"
                :value="$tingkatSp"
                :options="[1 => 'SP 1', 2 => 'SP 2', 3 => 'SP 3']"
                placeholder="Semua"
            />
            <div class="flex gap-2">
                <x-admin.button type="submit">Tampilkan</x-admin.button>
                <x-admin.button :href="route('kepala-sekolah.daftar-sp.index')" variant="secondary">Reset</x-admin.button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.tabel>
        <thead>
            <tr>
                <th>Nomor &amp; Tanggal</th>
                <th>Siswa &amp; Kelas</th>
                <th>Tingkat &amp; Dasar</th>
                <th>Penerbit</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarSp as $sp)
                <tr>
                    <td class="whitespace-nowrap text-xs">
                        <p class="font-mono font-bold text-slate-900">{{ $sp->nomor_surat }}</p>
                        <p class="text-slate-500">{{ $sp->tanggal_terbit?->format('d/m/Y') }}</p>
                    </td>
                    <td>
                        <p class="font-semibold text-slate-900">{{ $sp->siswa?->nama_siswa ?? '-' }}</p>
                        <p class="whitespace-nowrap text-xs text-slate-500">NIS {{ $sp->siswa?->nis ?? '-' }} &bull; Kelas {{ $sp->kelas?->nama_kelas ?? '-' }}</p>
                    </td>
                    <td class="text-xs">
                        <p class="font-bold text-zamrud">{{ $sp->tingkat_sp ? 'SP '.$sp->tingkat_sp : 'Peringatan' }} ({{ strtoupper($sp->jalur) }})</p>
                        <p class="text-slate-600">
                            @if ($sp->jalur === 'alfa')
                                {{ $sp->jumlah_alfa_saat_terbit ?? 0 }} Alfa
                                @if ($sp->mapel) &bull; {{ $sp->mapel->nama_mapel }} @endif
                            @else
                                {{ $sp->total_poin_saat_terbit ?? 0 }} Poin
                                @if ($sp->aturanSanksiPoin) &bull; {{ $sp->aturanSanksiPoin->nama_sanksi }} @endif
                            @endif
                        </p>
                    </td>
                    <td class="text-xs font-medium text-slate-800">
                        {{ $sp->pembuat?->nama_lengkap ?? '-' }}
                    </td>
                    <td class="text-center text-xs">
                        <x-admin.badge :warna="$sp->warnaBadgeStatus()">{{ $sp->labelStatus() }}</x-admin.badge>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-10 text-center text-xs text-slate-500">
                        @if ($tingkatSp > 0)
                            Belum ada dokumen SP {{ $tingkatSp }} yang diterbitkan pada periode ini.
                        @else
                            Belum ada dokumen Surat Peringatan yang diterbitkan pada periode ini.
                        @endif
                    </td>
                </tr>
            @endforelse
        </tbody>
    </x-admin.tabel>

    @if ($daftarSp->hasPages())
        <div>{{ $daftarSp->links() }}</div>
    @endif
@endsection
