@extends('layouts.app')

@section('title', 'Surat Resmi Saya')
@section('page_title', 'Arsip Surat Peringatan & Panggilan Orang Tua')

@section('breadcrumb')
    <a href="{{ route('siswa.dashboard') }}" class="hover:text-zamrud">Beranda Siswa</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Surat Resmi</span>
@endsection

@section('content')
    <x-admin.header
        judul="Surat Resmi Sekolah"
        subjudul="Informasi Surat Peringatan (SP) dan Surat Panggilan Orang Tua/Wali yang diterbitkan untukmu.">
    </x-admin.header>

    {{-- Navigasi Tab SP vs Surat Panggilan --}}
    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-2">
        <a href="{{ route('siswa.surat', ['tab' => 'sp']) }}"
           class="rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tab === 'sp' ? 'bg-zamrud text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100' }}">
            Surat Peringatan / SP ({{ $daftarSp->total() }})
        </a>
        <a href="{{ route('siswa.surat', ['tab' => 'panggilan']) }}"
           class="rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tab === 'panggilan' ? 'bg-zamrud text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100' }}">
            Surat Panggilan Orang Tua ({{ $daftarPanggilan->total() }})
        </a>
    </div>

    @if ($tab === 'panggilan')
        <div class="space-y-4">
            @forelse ($daftarPanggilan as $panggilan)
                <x-admin.card>
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <p class="font-mono text-xs font-bold text-zamrud">{{ $panggilan->nomor_surat }}</p>
                            <h3 class="mt-0.5 text-base font-bold text-slate-900">Surat Panggilan Orang Tua / Wali</h3>
                            <p class="mt-0.5 text-xs text-slate-500">
                                Diterbitkan: {{ $panggilan->tanggal_surat?->format('d/m/Y') ?? '-' }}
                                @if ($panggilan->kelas)
                                    &bull; Kelas {{ $panggilan->kelas->nama_kelas }}
                                @endif
                            </p>
                        </div>
                        <x-admin.badge :warna="$panggilan->warnaBadgeStatus()">
                            {{ $panggilan->labelStatus() }}
                        </x-admin.badge>
                    </div>

                    <dl class="mt-4 grid gap-3 border-t border-slate-100 pt-3.5 text-xs sm:grid-cols-3">
                        <div>
                            <dt class="font-semibold text-slate-500 uppercase">Jadwal Pertemuan</dt>
                            <dd class="mt-0.5 font-bold text-slate-800">
                                {{ $panggilan->tanggal_pertemuan?->format('d/m/Y') ?? '-' }} &bull; {{ $panggilan->jam_pertemuan }}
                            </dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-500 uppercase">Tempat</dt>
                            <dd class="mt-0.5 font-medium text-slate-800">{{ $panggilan->tempat_pertemuan }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-500 uppercase">Menghadap Kepada</dt>
                            <dd class="mt-0.5 font-medium text-slate-800">{{ $panggilan->menghadap_kepada ?: '-' }}</dd>
                        </div>
                    </dl>

                    <div class="mt-3 rounded-lg bg-slate-50 p-3 text-xs">
                        <p class="font-semibold text-slate-700">Keperluan Pertemuan</p>
                        <p class="mt-1 leading-relaxed text-slate-700">{{ $panggilan->keperluan_umum }}</p>
                    </div>

                    @if ($panggilan->hasil_pertemuan)
                        <div class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50/70 p-3 text-xs">
                            <p class="font-semibold text-emerald-900">Ringkasan Hasil Pertemuan</p>
                            <p class="mt-1 leading-relaxed text-slate-800">{{ $panggilan->hasil_pertemuan }}</p>
                        </div>
                    @endif
                </x-admin.card>
            @empty
                <x-admin.card>
                    <p class="py-8 text-center text-sm text-slate-500">
                        Belum ada Surat Panggilan Orang Tua/Wali yang diterbitkan untukmu.
                    </p>
                </x-admin.card>
            @endforelse

            {{ $daftarPanggilan->links() }}
        </div>
    @else
        <div class="space-y-4">
            @forelse ($daftarSp as $sp)
                <x-admin.card>
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold text-zamrud">{{ $sp->nomor_surat }}</span>
                                <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 uppercase">
                                    Jalur {{ $sp->jalur }}
                                </span>
                            </div>
                            <h3 class="mt-1 text-base font-bold text-slate-900">{{ $sp->judulDokumen() }}</h3>
                            <p class="mt-0.5 text-xs text-slate-500">
                                Tanggal Terbit: {{ $sp->tanggal_terbit?->format('d/m/Y') ?? '-' }}
                                &bull; TA {{ $sp->tahun_ajaran }}
                                @if ($sp->kelas)
                                    &bull; Kelas {{ $sp->kelas->nama_kelas }}
                                @endif
                            </p>
                        </div>
                        <x-admin.badge :warna="$sp->warnaBadgeStatus()">
                            {{ $sp->labelStatus() }}
                        </x-admin.badge>
                    </div>

                    <div class="mt-3 border-t border-slate-100 pt-3 text-xs text-slate-700">
                        <p class="font-semibold text-slate-600">Dasar Penerbitan:</p>
                        <p class="mt-0.5">
                            @if ($sp->jalur === 'alfa')
                                Ketidakhadiran tanpa keterangan ({{ $sp->jumlah_alfa_saat_terbit }} Alfa) pada mata pelajaran <strong>{{ $sp->mapel?->nama_mapel ?? '-' }}</strong>.
                            @else
                                Akumulasi poin pelanggaran tahunan mencapai <strong>{{ $sp->total_poin_saat_terbit }} Poin</strong>
                                @if ($sp->aturanSanksiPoin)
                                    ({{ $sp->aturanSanksiPoin->nama_sanksi }}).
                                @endif
                            @endif
                        </p>
                    </div>

                    @if ($sp->alasan_ringkas)
                        <div class="mt-3 rounded-lg bg-slate-50 p-3 text-xs">
                            <p class="font-semibold text-slate-700">Uraian Surat</p>
                            <p class="mt-1 leading-relaxed whitespace-pre-line text-slate-700">{{ $sp->alasan_ringkas }}</p>
                        </div>
                    @endif

                    @if ($sp->skorsing_mulai && $sp->skorsing_selesai)
                        <div class="mt-3 rounded-lg border border-red-200 bg-red-50 p-3 text-xs text-red-800">
                            <strong>Masa Pembinaan Skorsing:</strong> {{ $sp->skorsing_mulai->format('d/m/Y') }} s.d. {{ $sp->skorsing_selesai->format('d/m/Y') }}
                        </div>
                    @endif
                </x-admin.card>
            @empty
                <x-admin.card>
                    <p class="py-8 text-center text-sm text-slate-500">
                        Belum ada Surat Peringatan (SP) yang diterbitkan untukmu. Pertahankan kedisiplinanmu!
                    </p>
                </x-admin.card>
            @endforelse

            {{ $daftarSp->links() }}
        </div>
    @endif
@endsection
