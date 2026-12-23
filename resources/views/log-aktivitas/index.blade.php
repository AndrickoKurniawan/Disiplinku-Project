@extends('layouts.app')

@section('title', 'Riwayat Aktivitas Sistem')
@section('page_title', 'Riwayat Aktivitas Sistem')

@section('breadcrumb')
    <a href="{{ route($prefixRute.'.dashboard') }}" class="hover:text-zamrud">{{ $labelPeran }}</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Riwayat Aktivitas</span>
@endsection

@section('content')
    <x-admin.header
        judul="Riwayat Aktivitas Sistem"
        subjudul="Catatan aktivitas pengguna di sistem, mulai dari masuk akun, perubahan data akademik, pengisian absensi, hingga penerbitan surat dan unduhan laporan.">
        <x-admin.badge warna="hijau">Total {{ number_format($daftarLog->total()) }} Rekaman</x-admin.badge>
    </x-admin.header>

    {{-- Filter Pengguna, Modul, Kata Kunci & Rentang Tanggal --}}
    <x-admin.card judul="Filter Audit Log">
        <form method="GET" action="{{ route($prefixRute.'.log-aktivitas.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
            <x-admin.select
                name="user_id"
                label="Pengguna"
                :value="$userId"
                :options="$daftarPengguna->mapWithKeys(fn ($u) => [$u->id => $u->nama_lengkap . ' (' . $u->rolesSummaryLabel(' • ') . ')'])->toArray()"
                placeholder="Semua pengguna"
            />

            <x-admin.select
                name="modul"
                label="Modul"
                :value="$modul"
                :options="$daftarModul->mapWithKeys(fn ($m) => [$m => ucwords(str_replace('_', ' ', $m))])->toArray()"
                placeholder="Semua modul"
            />

            <x-admin.input
                name="tanggal_mulai"
                type="date"
                label="Dari Tanggal"
                :value="$tanggalMulai"
            />

            <x-admin.input
                name="tanggal_selesai"
                type="date"
                label="Sampai Tanggal"
                :value="$tanggalSelesai"
            />

            <x-admin.input
                name="q"
                label="Kata Kunci"
                :value="$kataKunci"
                :placeholder="$tampilkanLogSensitif ? 'Aksi, deskripsi, atau IP...' : 'Aksi atau deskripsi...'"
            />

            <div class="flex gap-2">
                <x-admin.button type="submit">Cari</x-admin.button>
                <x-admin.button :href="route($prefixRute.'.log-aktivitas.index')" variant="secondary">Reset</x-admin.button>
            </div>
        </form>
    </x-admin.card>

    {{-- Perawatan Kapasitas Log (Manual Khusus Admin) --}}
    @if ($tampilkanLogSensitif)
        <x-admin.card judul="Perawatan Kapasitas Log Aktivitas">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
                <div class="space-y-1 text-xs text-slate-600">
                    <p>
                        Gunakan pembersihan manual ini di akhir tahun ajaran setelah mencadangkan basis data agar tabel <span class="font-mono font-semibold text-slate-800">log_aktivitas</span> tetap ringan.
                    </p>
                    <p class="text-[11px] text-slate-500">
                        Log tertua: <strong class="text-slate-700">{{ $tanggalLogTertua ?? '-' }}</strong>
                        &bull; Lebih dari 1 tahun ajaran (365 hari): <strong class="text-slate-700">{{ number_format($jumlahLogLebih1Tahun) }} rekaman</strong>
                        &bull; Lebih dari 6 bulan: <strong class="text-slate-700">{{ number_format($jumlahLogLebih6Bulan) }} rekaman</strong>
                    </p>
                </div>

                <form
                    method="POST"
                    action="{{ route('admin.log-aktivitas.bersihkan') }}"
                    onsubmit="return confirm('Yakin ingin menghapus permanen rekaman log aktivitas lama sesuai batas usia yang dipilih? Pastikan basis data sudah dicadangkan terlebih dahulu.');"
                    class="flex flex-col gap-2 sm:flex-row sm:items-end"
                >
                    @csrf
                    @method('DELETE')

                    <div class="min-w-[230px]">
                        <x-admin.select
                            name="rentang_hari"
                            label="Batas Usia Log yang Dihapus"
                            :value="365"
                            :options="[
                                365 => 'Lebih dari 1 Tahun Ajaran (365 hari)',
                                180 => 'Lebih dari 6 Bulan (180 hari)',
                                730 => 'Lebih dari 2 Tahun (730 hari)',
                            ]"
                        />
                    </div>

                    <button
                        type="submit"
                        class="inline-flex cursor-pointer items-center justify-center rounded-xl border border-red-200 bg-red-50 px-4 py-2 text-xs font-semibold whitespace-nowrap text-red-700 shadow-xs hover:bg-red-100"
                    >
                        Bersihkan Log Lama
                    </button>
                </form>
            </div>
        </x-admin.card>
    @endif

    {{-- Tabel Riwayat Log Aktivitas --}}
    <x-admin.tabel>
        <thead>
            <tr>
                <th class="w-40">Waktu</th>
                <th class="w-52">Pengguna</th>
                <th class="w-44">Modul &amp; Aksi</th>
                <th>Deskripsi Aktivitas &amp; Perubahan Data</th>
                @if ($tampilkanLogSensitif)
                <th class="w-32">Alamat IP</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse ($daftarLog as $log)
                <tr>
                    <td class="text-xs whitespace-nowrap text-slate-600">
                        <p class="font-semibold text-slate-800">{{ $log->created_at?->format('d/m/Y') }}</p>
                        <p class="font-mono text-slate-500">{{ $log->created_at?->format('H:i:s') }} WIB</p>
                    </td>
                    <td>
                        @if ($log->user)
                            <p class="text-xs font-bold text-slate-900">{{ $log->user->nama_lengkap }}</p>
                            <p class="text-[11px] text-slate-500">{{ $log->user->rolesSummaryLabel(' • ') }}</p>
                        @else
                            <span class="text-xs font-medium text-slate-500">Sistem Otomatis</span>
                        @endif
                    </td>
                    <td>
                        @if ($log->modul)
                            <p class="mb-1 text-[11px] font-semibold tracking-wide text-slate-500 uppercase">{{ str_replace('_', ' ', $log->modul) }}</p>
                        @endif
                        <span class="inline-flex rounded-md border border-zamrud/20 bg-zamrud-soft px-2 py-0.5 font-mono text-[11px] font-semibold text-zamrud">
                            {{ $log->aksi }}
                        </span>
                    </td>
                    <td class="text-xs text-slate-700">
                        <p>{{ $log->deskripsi ?: '-' }}</p>
                        @if ($log->tabel_referensi)
                            <p class="mt-0.5 text-[11px] text-slate-400">
                                Referensi: <span class="font-mono">{{ $log->tabel_referensi }}{{ $log->referensi_id ? ' #'.$log->referensi_id : '' }}</span>
                            </p>
                        @endif
                        @if (! empty($log->data_lama) || ! empty($log->data_baru))
                            <details class="mt-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5">
                                <summary class="cursor-pointer text-[11px] font-semibold text-zamrud select-none">Lihat Rincian Perubahan Data</summary>
                                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                    @if (! empty($log->data_lama))
                                        <div>
                                            <p class="text-[10px] font-bold text-slate-500 uppercase">Data Lama</p>
                                            <pre class="mt-0.5 overflow-x-auto rounded bg-white p-2 font-mono text-[11px] text-slate-700">{{ json_encode($log->data_lama, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                        </div>
                                    @endif
                                    @if (! empty($log->data_baru))
                                        <div>
                                            <p class="text-[10px] font-bold text-zamrud uppercase">Data Baru</p>
                                            <pre class="mt-0.5 overflow-x-auto rounded bg-white p-2 font-mono text-[11px] text-slate-700">{{ json_encode($log->data_baru, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                        </div>
                                    @endif
                                </div>
                            </details>
                        @endif
                    </td>
                    @if ($tampilkanLogSensitif)
                    <td class="font-mono text-xs text-slate-500">
                        {{ $log->ip_address ?: '-' }}
                    </td>
                    @endif
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $tampilkanLogSensitif ? 5 : 4 }}" class="py-10 text-center text-xs text-slate-500">
                        Tidak ditemukan riwayat aktivitas sistem yang sesuai dengan kriteria filter.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </x-admin.tabel>

    @if ($daftarLog->hasPages())
        <div>{{ $daftarLog->links() }}</div>
    @endif
@endsection