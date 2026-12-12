@extends('layouts.app')

@section('title', 'Absensi Kelas Ampu')
@section('page_title', 'Absensi Kelas & Mata Pelajaran')

@section('breadcrumb')
    <a href="{{ route('guru-mapel.dashboard') }}" class="hover:text-zamrud">Guru Mapel</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Absensi Kelas Ampu</span>
@endsection

@section('content')
    <x-admin.header judul="Daftar Kelas & Mapel Diampu" subjudul="{{ $semesterAktif ? 'Semester '.$semesterAktif->nama_semester.' ('.$semesterAktif->tahun_ajaran.')' : 'Belum ada semester aktif yang ditetapkan oleh Administrator.' }}">
        <x-admin.button :href="route('guru-mapel.rekap.index')" variant="secondary">Rekap Kehadiran</x-admin.button>
        <x-admin.button :href="route('guru-mapel.rekap.matriks')" variant="emas">Matriks Bulanan</x-admin.button>
    </x-admin.header>

    @if (! $semesterAktif)
        <x-admin.card>
            <p class="text-sm text-slate-600">Tidak ada semester aktif saat ini. Hubungi Administrator untuk mengaktifkan semester berjalan.</p>
        </x-admin.card>
    @elseif ($daftarPengampu->isEmpty())
        <x-admin.card>
            <p class="py-6 text-center text-sm text-slate-500">Anda belum memiliki penugasan kelas &amp; mata pelajaran pada semester aktif ini.</p>
        </x-admin.card>
    @else
        <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($daftarPengampu as $pengampu)
                <div class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 shadow-xs transition hover:border-zamrud/40 hover:shadow-sm">
                    <div>
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <span class="inline-flex items-center rounded-md bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-zamrud ring-1 ring-emerald-200">
                                    Kelas {{ $pengampu->kelas?->nama_kelas }}
                                </span>
                                <h3 class="mt-2 text-base font-bold text-slate-800">{{ $pengampu->mapel?->nama_mapel }}</h3>
                                <p class="text-xs text-slate-500">Kode: {{ $pengampu->mapel?->kode_mapel }} &middot; {{ $pengampu->jam_per_minggu ?? 0 }} JP/minggu</p>
                            </div>
                            <span class="rounded-lg bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 ring-1 ring-amber-200">
                                {{ $pengampu->jumlah_siswa }} Siswa
                            </span>
                        </div>

                        <div class="mt-4 grid grid-cols-2 gap-3 rounded-lg border border-slate-100 bg-slate-50 p-3 text-xs">
                            <div>
                                <p class="text-slate-500">Pertemuan Terlaksana</p>
                                <p class="mt-0.5 text-sm font-bold text-zamrud">{{ $pengampu->pertemuan_count }} Sesi</p>
                            </div>
                            <div>
                                <p class="text-slate-500">Pertemuan Terakhir</p>
                                <p class="mt-0.5 font-semibold text-slate-700">
                                    {{ $pengampu->pertemuan_max_tanggal ? \Illuminate\Support\Carbon::parse($pengampu->pertemuan_max_tanggal)->format('d/m/Y') : 'Belum ada' }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                        <x-admin.button :href="route('guru-mapel.absensi.create', $pengampu)" variant="primary" size="sm" class="flex-1">
                            + Input Absensi
                        </x-admin.button>
                        <x-admin.button :href="route('guru-mapel.absensi.riwayat', $pengampu)" variant="secondary" size="sm">
                            Riwayat
                        </x-admin.button>
                        <x-admin.button :href="route('guru-mapel.rekap.index', ['pengampu_id' => $pengampu->id])" variant="secondary" size="sm">
                            Rekap
                        </x-admin.button>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
