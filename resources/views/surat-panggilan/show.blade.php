@extends('layouts.app')

@section('title', 'Detail Surat Panggilan ' . $panggilan->nomor_surat)
@section('page_title', 'Detail Surat Panggilan Orang Tua')

@section('breadcrumb')
    <a href="{{ route($konteks['prefixRute'].'.dashboard') }}" class="hover:text-zamrud">{{ $konteks['labelPeran'] }}</a>
    <span>/</span>
    <a href="{{ route($konteks['prefixRute'].'.surat-panggilan.index') }}" class="hover:text-zamrud">Surat Panggilan</a>
    <span>/</span>
    <span class="font-medium text-zamrud">{{ $panggilan->nomor_surat }}</span>
@endsection

@section('content')
    <x-admin.header
        :judul="'Surat Panggilan Orang Tua — ' . ($panggilan->siswa?->nama_siswa ?? '-')"
        :subjudul="'Nomor Surat: ' . $panggilan->nomor_surat . ' • Tanggal Surat: ' . ($panggilan->tanggal_surat?->format('d/m/Y') ?? '-')">
        <x-admin.button :href="route($konteks['prefixRute'].'.surat-panggilan.index')" variant="secondary">
            Kembali
        </x-admin.button>
        <x-admin.button :href="route($konteks['prefixRute'].'.surat-panggilan.pdf', $panggilan)" target="_blank">
            Lihat / Cetak PDF Resmi
        </x-admin.button>
        <x-admin.button :href="route($konteks['prefixRute'].'.surat-panggilan.pdf', ['suratPanggilan' => $panggilan, 'unduh' => 1])" variant="emas">
            Unduh PDF
        </x-admin.button>
    </x-admin.header>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <x-admin.card judul="Jadwal Pertemuan & Identitas Siswa">
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-xs font-medium text-slate-500 uppercase">Nomor Surat Resmi</dt>
                        <dd class="mt-0.5 font-mono font-bold text-zamrud">{{ $panggilan->nomor_surat }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500 uppercase">Status Kehadiran</dt>
                        <dd class="mt-1">
                            <x-admin.badge :warna="$panggilan->warnaBadgeStatus()">
                                {{ $panggilan->labelStatus() }}
                            </x-admin.badge>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500 uppercase">Nama Peserta Didik</dt>
                        <dd class="mt-0.5 font-semibold text-slate-800">
                            {{ $panggilan->siswa?->nama_siswa ?? '-' }} (NIS {{ $panggilan->siswa?->nis ?? '-' }})
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500 uppercase">Kelas &amp; Orang Tua/Wali</dt>
                        <dd class="mt-0.5 text-slate-700">
                            Kelas {{ $panggilan->kelas?->nama_kelas ?? '-' }} &bull; {{ $panggilan->siswa?->nama_ortu ?: '-' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500 uppercase">Hari / Tanggal &amp; Waktu Pertemuan</dt>
                        <dd class="mt-0.5 font-semibold text-slate-800">
                            {{ $panggilan->tanggal_pertemuan?->format('d/m/Y') }} &bull; {{ $panggilan->jam_pertemuan }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500 uppercase">Tempat Pertemuan</dt>
                        <dd class="mt-0.5 text-slate-800">{{ $panggilan->tempat_pertemuan }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500 uppercase">Pejabat Sekolah yang Menemui</dt>
                        <dd class="mt-0.5 font-medium text-slate-800">{{ $panggilan->menghadap_kepada ?: '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium text-slate-500 uppercase">Keperluan Menghadap (Umum)</dt>
                        <dd class="mt-0.5 text-slate-800">{{ $panggilan->keperluan_umum }}</dd>
                    </div>
                </dl>

                @if ($panggilan->suratPeringatan)
                    <div class="mt-4 rounded-lg border border-emas/40 bg-emas-soft/60 p-3 text-xs text-slate-800">
                        Terkait Surat Peringatan:
                        <a href="{{ route($konteks['prefixRute'].'.surat-peringatan.show', $panggilan->suratPeringatan) }}" class="font-mono font-bold text-zamrud underline">
                            {{ $panggilan->suratPeringatan->nomor_surat }}
                        </a>
                    </div>
                @endif

                @if ($panggilan->catatan_internal)
                    <div class="mt-4 border-t border-slate-100 pt-4">
                        <p class="text-xs font-semibold text-amber-700 uppercase">Catatan Internal (Hanya Tampil di Sistem, Tidak Dicetak di PDF)</p>
                        <div class="mt-1.5 rounded-lg border border-amber-200 bg-amber-50/70 p-3 text-xs text-amber-950">
                            {!! nl2br(e($panggilan->catatan_internal)) !!}
                        </div>
                    </div>
                @endif

                @if ($panggilan->hasil_pertemuan)
                    <div class="mt-4 border-t border-slate-100 pt-4">
                        <p class="text-xs font-semibold text-zamrud uppercase">Notula / Hasil Pertemuan Orang Tua</p>
                        <div class="mt-1.5 rounded-lg border border-emerald-200 bg-emerald-50/60 p-3 text-sm text-slate-800">
                            {!! nl2br(e($panggilan->hasil_pertemuan)) !!}
                        </div>
                    </div>
                @endif
            </x-admin.card>
        </div>

        <div>
            <x-admin.card judul="Pembaruan Status & Hasil Pertemuan">
                <form method="POST" action="{{ route($konteks['prefixRute'].'.surat-panggilan.status.update', $panggilan) }}" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <x-admin.select
                        name="status"
                        label="Status Kehadiran Orang Tua"
                        :value="$panggilan->status"
                        :options="$opsiStatus"
                        required
                    />

                    <x-admin.textarea
                        name="hasil_pertemuan"
                        label="Ringkasan Hasil Pertemuan"
                        rows="4"
                        :value="$panggilan->hasil_pertemuan"
                        placeholder="Catat hasil diskusi dan kesepakatan pembinaan dengan orang tua/wali..."
                    />

                    <x-admin.button type="submit" class="w-full">
                        Simpan Status &amp; Hasil
                    </x-admin.button>
                </form>

                <div class="mt-4 border-t border-slate-100 pt-3 text-xs text-slate-500">
                    <p>Dibuat oleh: <strong class="text-slate-700">{{ $panggilan->pembuat?->nama_lengkap ?? '-' }}</strong></p>
                </div>
            </x-admin.card>
        </div>
    </div>
@endsection
