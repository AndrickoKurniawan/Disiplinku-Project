@extends('layouts.app')

@section('title', 'Pemantauan & Persetujuan SP Tingkat Lanjut')
@section('page_title', 'Pemantauan & Pengesahan SP Tingkat Lanjut')

@section('breadcrumb')
    <a href="{{ route('kepala-sekolah.dashboard') }}" class="hover:text-zamrud">Kepala Sekolah</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Persetujuan SP Lanjut</span>
@endsection

@section('content')
    <x-admin.header
        judul="Pemantauan &amp; Pengesahan SP Tingkat Lanjut (SP 2 / SP 3)"
        subjudul="Tinjauan eksekutif terhadap Surat Peringatan tingkat lanjut, skorsing edukatif, dan musyawarah orang tua.">
    </x-admin.header>

    <x-admin.card>
        <form method="GET" action="{{ route('kepala-sekolah.persetujuan-sp.index') }}" class="grid gap-3 sm:grid-cols-3 lg:items-end">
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
                placeholder="SP 2 & SP 3 (Default)"
            />
            <div class="flex gap-2">
                <x-admin.button type="submit">Tampilkan</x-admin.button>
                <x-admin.button :href="route('kepala-sekolah.persetujuan-sp.index')" variant="secondary">Reset</x-admin.button>
            </div>
        </form>
    </x-admin.card>

    <x-admin.tabel>
        <thead>
            <tr>
                <th>Nomor &amp; Tanggal</th>
                <th>Siswa &amp; Kelas</th>
                <th>Tingkat &amp; Dasar</th>
                <th>Status &amp; Pengesahan</th>
                <th class="w-80">Catatan &amp; Pengesahan Kepala Sekolah</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarSp as $sp)
                <tr>
                    <td class="text-xs">
                        <p class="font-mono font-bold text-slate-900">{{ $sp->nomor_surat }}</p>
                        <p class="text-slate-500">{{ $sp->tanggal_terbit?->format('d/m/Y') }}</p>
                    </td>
                    <td>
                        <p class="font-semibold text-slate-900">{{ $sp->siswa?->nama_siswa ?? '-' }}</p>
                        <p class="text-xs text-slate-500">NIS {{ $sp->siswa?->nis ?? '-' }} • Kelas {{ $sp->kelas?->nama_kelas ?? '-' }}</p>
                    </td>
                    <td class="text-xs">
                        <p class="font-bold text-zamrud">{{ $sp->tingkat_sp ? 'SP '.$sp->tingkat_sp : 'Peringatan' }} ({{ strtoupper($sp->jalur) }})</p>
                        <p class="text-slate-600">
                            @if ($sp->jalur === 'alfa')
                                {{ $sp->jumlah_alfa_saat_terbit ?? 0 }} Alfa {{ $sp->mapel ? '• '.$sp->mapel->nama_mapel : '' }}
                            @else
                                {{ $sp->total_poin_saat_terbit ?? 0 }} Poin {{ $sp->aturanSanksiPoin ? '• '.$sp->aturanSanksiPoin->nama_sanksi : '' }}
                            @endif
                        </p>
                    </td>
                    <td class="text-xs">
                        <x-admin.badge :warna="$sp->warnaBadgeStatus()">{{ $sp->labelStatus() }}</x-admin.badge>
                        @if ($sp->disetujui_pada)
                            <p class="mt-1 text-[11px] font-medium text-zamrud">
                                Disahkan {{ $sp->disetujui_pada->format('d/m/Y H:i') }}
                            </p>
                        @endif
                    </td>
                    <td>
                        <form method="POST" action="{{ route('kepala-sekolah.persetujuan-sp.approve', $sp) }}" class="flex flex-col gap-2">
                            @csrf
                            @method('PATCH')
                            <input type="text"
                                   name="catatan_kepsek"
                                   value="{{ $sp->catatan_kepsek }}"
                                   placeholder="Catatan arahan Kepala Sekolah..."
                                   class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs text-slate-800 focus:border-zamrud focus:outline-none">
                            <x-admin.button type="submit" size="sm" :variant="$sp->disetujui_pada ? 'secondary' : 'emas'">
                                {{ $sp->disetujui_pada ? 'Perbarui Catatan' : 'Sahkan Dokumen SP' }}
                            </x-admin.button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="py-10 text-center text-xs text-slate-500">
                        Belum ada dokumen Surat Peringatan tingkat lanjut pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </x-admin.tabel>

    @if ($daftarSp->hasPages())
        <div>{{ $daftarSp->links() }}</div>
    @endif
@endsection
