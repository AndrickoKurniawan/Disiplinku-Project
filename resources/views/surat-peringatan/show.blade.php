@extends('layouts.app')

@section('title', 'Detail Surat Peringatan ' . $surat->nomor_surat)
@section('page_title', 'Detail & Pelacakan Surat Peringatan')

@section('breadcrumb')
    <a href="{{ route($konteks['prefixRute'].'.dashboard') }}" class="hover:text-zamrud">{{ $konteks['labelPeran'] }}</a>
    <span>/</span>
    <a href="{{ route($konteks['prefixRute'].'.surat-peringatan.index') }}" class="hover:text-zamrud">Surat Peringatan</a>
    <span>/</span>
    <span class="font-medium text-zamrud">{{ $surat->nomor_surat }}</span>
@endsection

@section('content')
    <x-admin.header
        :judul="$surat->judulDokumen() . ' — ' . ($surat->siswa?->nama_siswa ?? '-')"
        :subjudul="'Nomor Resmi: ' . $surat->nomor_surat . ' • Diterbitkan pada ' . ($surat->tanggal_terbit?->format('d/m/Y') ?? '-')">
        <x-admin.button :href="route($konteks['prefixRute'].'.surat-peringatan.index')" variant="secondary">
            Kembali
        </x-admin.button>
        <x-admin.button
            :href="route($konteks['prefixRute'].'.surat-panggilan.create', ['siswa_id' => $surat->siswa_id, 'surat_peringatan_id' => $surat->id])"
            variant="emas">
            + Buat Surat Panggilan Ortu
        </x-admin.button>
        <x-admin.button :href="route($konteks['prefixRute'].'.surat-peringatan.pdf', $surat)" target="_blank">
            Lihat / Cetak PDF
        </x-admin.button>
        <x-admin.button :href="route($konteks['prefixRute'].'.surat-peringatan.pdf', ['suratPeringatan' => $surat, 'unduh' => 1])" variant="secondary">
            Unduh PDF
        </x-admin.button>
    </x-admin.header>

    <div class="grid gap-6 lg:grid-cols-3">
        {{-- Kolom Kiri: Rincian Dokumen SP --}}
        <div class="space-y-6 lg:col-span-2">
            <x-admin.card judul="Informasi Peserta Didik & Dasar Penerbitan">
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium text-slate-500 uppercase">Nomor Surat</dt>
                        <dd class="mt-0.5 font-mono font-bold text-zamrud">{{ $surat->nomor_surat }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500 uppercase">Status Pelacakan Saat Ini</dt>
                        <dd class="mt-1">
                            <x-admin.badge :warna="$surat->warnaBadgeStatus()">
                                {{ $surat->labelStatus() }}
                            </x-admin.badge>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500 uppercase">Nama Peserta Didik</dt>
                        <dd class="mt-0.5 font-semibold text-slate-800">{{ $surat->siswa?->nama_siswa ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500 uppercase">NIS / NISN &amp; Kelas</dt>
                        <dd class="mt-0.5 text-slate-700">
                            {{ $surat->siswa?->nis ?? '-' }} / {{ $surat->siswa?->nisn ?: '-' }} &bull; Kelas {{ $surat->kelas?->nama_kelas ?? '-' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500 uppercase">Orang Tua / Wali</dt>
                        <dd class="mt-0.5 text-slate-700">
                            {{ $surat->siswa?->nama_ortu ?: '-' }}
                            @if ($surat->siswa?->no_hp_ortu)
                                <span class="text-xs text-slate-500">({{ $surat->siswa->no_hp_ortu }})</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500 uppercase">Jalur &amp; Dasar Sanksi</dt>
                        <dd class="mt-0.5 font-medium text-slate-800">
                            @if ($surat->jalur === 'alfa')
                                Jalur Alfa Mapel ({{ $surat->jumlah_alfa_saat_terbit }} Alfa pada {{ $surat->mapel?->nama_mapel ?? '-' }})
                            @else
                                Jalur Poin Tahunan ({{ $surat->total_poin_saat_terbit }} Poin — {{ $surat->aturanSanksiPoin?->nama_sanksi ?? '-' }})
                            @endif
                        </dd>
                    </div>
                    @if ($surat->skorsing_mulai && $surat->skorsing_selesai)
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-medium text-slate-500 uppercase">Masa Pembinaan Skorsing</dt>
                            <dd class="mt-0.5 font-semibold text-red-700">
                                {{ $surat->skorsing_mulai->format('d/m/Y') }} s.d. {{ $surat->skorsing_selesai->format('d/m/Y') }}
                            </dd>
                        </div>
                    @endif
                </dl>

                <div class="mt-5 border-t border-slate-100 pt-4">
                    <p class="text-xs font-semibold text-slate-500 uppercase">Uraian Resmi pada Surat (Tercetak di PDF)</p>
                    <div class="mt-2 rounded-lg border border-slate-200 bg-slate-50 p-3.5 text-sm leading-relaxed text-slate-800">
                        {!! nl2br(e($surat->alasan_ringkas ?: '-')) !!}
                    </div>
                </div>

                @if ($surat->catatan_internal)
                    <div class="mt-4">
                        <p class="text-xs font-semibold text-amber-700 uppercase">Catatan Internal Sekolah (Tidak Tercetak di PDF)</p>
                        <div class="mt-1.5 rounded-lg border border-amber-200 bg-amber-50/60 p-3 text-xs text-amber-950">
                            {!! nl2br(e($surat->catatan_internal)) !!}
                        </div>
                    </div>
                @endif
            </x-admin.card>

            {{-- Riwayat Surat Panggilan Terkait --}}
            <x-admin.card judul="Surat Panggilan Orang Tua Terkait SP Ini">
                @if ($surat->suratPanggilan->isNotEmpty())
                    <ul class="divide-y divide-slate-100 text-sm">
                        @foreach ($surat->suratPanggilan as $panggilan)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-2.5">
                                <div>
                                    <p class="font-mono text-xs font-bold text-zamrud">{{ $panggilan->nomor_surat }}</p>
                                    <p class="text-xs text-slate-600">
                                        Jadwal: {{ $panggilan->tanggal_pertemuan?->format('d/m/Y') }} &bull; {{ $panggilan->jam_pertemuan }} &bull; {{ $panggilan->tempat_pertemuan }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <x-admin.badge :warna="$panggilan->warnaBadgeStatus()">{{ $panggilan->labelStatus() }}</x-admin.badge>
                                    <x-admin.button size="sm" variant="secondary" :href="route($konteks['prefixRute'].'.surat-panggilan.show', $panggilan)">
                                        Lihat
                                    </x-admin.button>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-xs text-slate-500">Belum ada Surat Panggilan Orang Tua yang ditautkan dengan SP ini.</p>
                @endif
            </x-admin.card>
        </div>

        {{-- Kolom Kanan: Pembaruan Status Pelacakan --}}
        <div class="space-y-6">
            <x-admin.card judul="Pelacakan Penyerahan & Tanda Tangan">
                @php
                    $tahapan = [
                        'diterbitkan' => '1. Diterbitkan oleh Sekolah',
                        'diserahkan' => '2. Diserahkan ke Orang Tua/Wali',
                        'ditandatangani' => '3. Ditandatangani Orang Tua/Wali',
                    ];
                    $urutanAktif = match ($surat->status) {
                        'ditandatangani' => 3,
                        'diserahkan', 'disampaikan' => 2,
                        'diterbitkan' => 1,
                        default => 0,
                    };
                @endphp

                <ol class="mb-5 space-y-2.5 text-xs">
                    @foreach ($tahapan as $kode => $teks)
                        @php($langkahKe = $loop->iteration)
                        <li class="flex items-center gap-2.5 rounded-lg border px-3 py-2 {{ $urutanAktif >= $langkahKe ? 'border-zamrud/30 bg-zamrud-soft font-semibold text-zamrud' : 'border-slate-200 bg-slate-50 text-slate-500' }}">
                            <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[11px] font-bold {{ $urutanAktif >= $langkahKe ? 'bg-zamrud text-white' : 'bg-slate-200 text-slate-600' }}">
                                {{ $urutanAktif >= $langkahKe ? '✓' : $langkahKe }}
                            </span>
                            <span>{{ $teks }}</span>
                        </li>
                    @endforeach
                </ol>

                <form method="POST" action="{{ route($konteks['prefixRute'].'.surat-peringatan.status.update', $surat) }}" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <x-admin.select
                        name="status"
                        label="Perbarui Status Surat"
                        :value="$surat->status === 'disampaikan' ? 'diserahkan' : $surat->status"
                        :options="array_merge($opsiStatusPelacakan, ['dibatalkan' => 'Dibatalkan'])"
                        required
                    />

                    <x-admin.textarea
                        name="catatan_internal"
                        label="Catatan Pelacakan Internal"
                        rows="3"
                        :value="$surat->catatan_internal"
                        placeholder="Contoh: Diserahkan melalui siswa / diterima langsung oleh ayah siswa..."
                    />

                    <x-admin.button type="submit" class="w-full">
                        Simpan Status Pelacakan
                    </x-admin.button>
                </form>

                <div class="mt-4 border-t border-slate-100 pt-3 text-xs text-slate-500">
                    <p>Diterbitkan oleh: <strong class="text-slate-700">{{ $surat->pembuat?->nama_lengkap ?? '-' }}</strong></p>
                    <p class="mt-0.5">Terakhir diperbarui: {{ $surat->updated_at?->format('d/m/Y H:i') }}</p>
                </div>
            </x-admin.card>
        </div>
    </div>
@endsection
