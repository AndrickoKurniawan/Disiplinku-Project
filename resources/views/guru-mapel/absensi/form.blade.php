@extends('layouts.app')

@php
    $isEdit = $pertemuan !== null;
    $judulForm = $isEdit ? 'Edit Pertemuan ke-'.$pertemuan->pertemuan_ke : 'Input Pertemuan & Absensi Cepat';
@endphp

@section('title', $judulForm)
@section('page_title', $judulForm)

@section('breadcrumb')
    <a href="{{ route('guru-mapel.dashboard') }}" class="hover:text-zamrud">Guru Mapel</a>
    <span>/</span>
    <a href="{{ route('guru-mapel.absensi.index') }}" class="hover:text-zamrud">Absensi Kelas Ampu</a>
    <span>/</span>
    <a href="{{ route('guru-mapel.absensi.riwayat', $pengampu) }}" class="hover:text-zamrud">{{ $pengampu->kelas?->nama_kelas }}</a>
    <span>/</span>
    <span class="font-medium text-zamrud">{{ $isEdit ? 'Edit' : 'Input Baru' }}</span>
@endsection

@section('content')
    <x-admin.header
        judul="{{ $pengampu->mapel?->nama_mapel }} — Kelas {{ $pengampu->kelas?->nama_kelas }}"
        subjudul="{{ $isEdit ? 'Perbarui detail pertemuan dan status kehadiran siswa.' : 'Seluruh siswa otomatis berstatus Hadir (H). Ubah hanya siswa yang S, I, A, atau T.' }}">
        <x-admin.button :href="route('guru-mapel.absensi.riwayat', $pengampu)" variant="secondary">Kembali ke Riwayat</x-admin.button>
    </x-admin.header>

    <form method="POST" action="{{ $isEdit ? route('guru-mapel.absensi.update', [$pengampu, $pertemuan]) : route('guru-mapel.absensi.store', $pengampu) }}" class="space-y-6">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <x-admin.card judul="Informasi Pertemuan">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-admin.input
                    name="pertemuan_ke"
                    label="Pertemuan Ke-"
                    type="number"
                    min="1"
                    required
                    :value="$pertemuan?->pertemuan_ke ?? $pertemuanBerikutnya"
                />
                <x-admin.input
                    name="tanggal"
                    label="Tanggal Tatap Muka"
                    type="date"
                    required
                    :value="$pertemuan?->tanggal?->format('Y-m-d') ?? now()->format('Y-m-d')"
                />
                <x-admin.input
                    name="jam_ke"
                    label="Jam Ke-"
                    placeholder="Contoh: 1-2"
                    :value="$pertemuan?->jam_ke ?? ''"
                />
                <x-admin.input
                    name="materi"
                    label="Topik / Materi"
                    placeholder="Ringkasan topik pembelajaran"
                    :value="$pertemuan?->materi ?? ''"
                />
            </div>
        </x-admin.card>

        <div class="rounded-xl border border-slate-200 bg-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 class="text-sm font-bold text-slate-800">Daftar Hadir Siswa ({{ $daftarSiswa->count() }} Siswa)</h2>
                    <p class="text-xs text-slate-500">Keterangan: <strong>H</strong> = Hadir, <strong>S</strong> = Sakit, <strong>I</strong> = Izin, <strong>A</strong> = Alfa, <strong>T</strong> = Terlambat</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="rounded-md bg-emerald-50 px-2.5 py-1 font-semibold text-zamrud">H: <span id="hitung-H">0</span></span>
                    <span class="rounded-md bg-sky-50 px-2.5 py-1 font-semibold text-sky-700">S: <span id="hitung-S">0</span></span>
                    <span class="rounded-md bg-amber-50 px-2.5 py-1 font-semibold text-amber-700">I: <span id="hitung-I">0</span></span>
                    <span class="rounded-md bg-red-50 px-2.5 py-1 font-semibold text-red-700">A: <span id="hitung-A">0</span></span>
                    <span class="rounded-md bg-purple-50 px-2.5 py-1 font-semibold text-purple-700">T: <span id="hitung-T">0</span></span>
                    <button type="button" id="btn-semua-hadir" class="ml-2 rounded-lg border border-zamrud/30 bg-emerald-50 px-3 py-1.5 font-semibold text-zamrud hover:bg-emerald-100">
                        Tandai Semua Hadir
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-600 uppercase">
                        <tr>
                            <th class="w-12 px-4 py-3 text-center">No</th>
                            <th class="w-28 px-4 py-3">NIS</th>
                            <th class="px-4 py-3">Nama Siswa</th>
                            <th class="w-72 px-4 py-3 text-center">Status Kehadiran</th>
                            <th class="w-64 px-4 py-3">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($daftarSiswa as $index => $siswa)
                            @php
                                $dataTersimpan = $absensiTersimpan->get($siswa->id);
                                $statusAwal = old('absensi.'.$siswa->id.'.status', $dataTersimpan?->status ?? 'H');
                                $ketAwal = old('absensi.'.$siswa->id.'.keterangan', $dataTersimpan?->keterangan ?? '');
                            @endphp
                            <tr class="absensi-baris hover:bg-slate-50/70" data-siswa-id="{{ $siswa->id }}">
                                <td class="px-4 py-2.5 text-center text-xs text-slate-500">{{ $index + 1 }}</td>
                                <td class="px-4 py-2.5 font-mono text-xs text-slate-600">{{ $siswa->nis }}</td>
                                <td class="px-4 py-2.5 font-medium text-slate-800">{{ $siswa->nama_siswa }}</td>
                                <td class="px-4 py-2.5">
                                    <input type="hidden" name="absensi[{{ $siswa->id }}][status]" value="{{ $statusAwal }}" class="absensi-status-input">
                                    <div class="inline-flex rounded-lg border border-slate-200 bg-slate-100 p-0.5" role="group">
                                        @foreach (['H', 'S', 'I', 'A', 'T'] as $opsiStatus)
                                            <button
                                                type="button"
                                                data-status-btn="{{ $opsiStatus }}"
                                                class="status-btn rounded-md px-2.5 py-1 text-xs font-bold transition"
                                            >
                                                {{ $opsiStatus }}
                                            </button>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-4 py-2.5">
                                    <input
                                        type="text"
                                        name="absensi[{{ $siswa->id }}][keterangan]"
                                        value="{{ $ketAwal }}"
                                        placeholder="Catatan opsional..."
                                        class="absensi-ket-input w-full rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs text-slate-700 focus:border-zamrud focus:ring-1 focus:ring-zamrud focus:outline-none"
                                    >
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-10 text-center text-slate-500">Belum ada siswa aktif terdaftar di kelas ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($daftarSiswa->isNotEmpty())
                <div class="flex items-center justify-end gap-3 border-t border-slate-200 bg-slate-50 px-5 py-4">
                    <x-admin.button :href="route('guru-mapel.absensi.riwayat', $pengampu)" variant="secondary">Batal</x-admin.button>
                    <x-admin.button type="submit" variant="primary">Simpan Absensi Pertemuan</x-admin.button>
                </div>
            @endif
        </div>
    </form>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const gayaAktif = {
        H: ['bg-zamrud', 'text-white', 'shadow-xs'],
        S: ['bg-sky-600', 'text-white', 'shadow-xs'],
        I: ['bg-amber-500', 'text-white', 'shadow-xs'],
        A: ['bg-red-600', 'text-white', 'shadow-xs'],
        T: ['bg-purple-600', 'text-white', 'shadow-xs'],
    };
    const semuaKelasAktif = Object.values(gayaAktif).flat();
    const semuaBaris = document.querySelectorAll('.absensi-baris');

    const perbaruiRingkasan = () => {
        const hitungan = { H: 0, S: 0, I: 0, A: 0, T: 0 };
        semuaBaris.forEach((baris) => {
            const nilai = baris.querySelector('.absensi-status-input').value;
            if (hitungan[nilai] !== undefined) {
                hitungan[nilai] += 1;
            }
        });
        Object.entries(hitungan).forEach(([kode, jumlah]) => {
            const el = document.getElementById('hitung-' + kode);
            if (el) el.textContent = jumlah;
        });
    };

    const terapkanStatusBaris = (baris, status) => {
        const input = baris.querySelector('.absensi-status-input');
        input.value = status;

        baris.querySelectorAll('.status-btn').forEach((btn) => {
            const kode = btn.getAttribute('data-status-btn');
            btn.classList.remove(...semuaKelasAktif, 'text-slate-600', 'hover:bg-white');
            if (kode === status) {
                btn.classList.add(...gayaAktif[kode]);
            } else {
                btn.classList.add('text-slate-600', 'hover:bg-white');
            }
        });
    };

    semuaBaris.forEach((baris) => {
        const statusAwal = baris.querySelector('.absensi-status-input').value || 'H';
        terapkanStatusBaris(baris, statusAwal);

        baris.querySelectorAll('.status-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                terapkanStatusBaris(baris, btn.getAttribute('data-status-btn'));
                perbaruiRingkasan();
            });
        });
    });

    const btnSemuaHadir = document.getElementById('btn-semua-hadir');
    if (btnSemuaHadir) {
        btnSemuaHadir.addEventListener('click', () => {
            semuaBaris.forEach((baris) => {
                terapkanStatusBaris(baris, 'H');
            });
            perbaruiRingkasan();
        });
    }

    perbaruiRingkasan();
});
</script>
@endpush
