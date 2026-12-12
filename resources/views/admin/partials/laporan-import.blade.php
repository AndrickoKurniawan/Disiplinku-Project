@php($laporan = session('laporan_import'))

@if ($laporan)
    <x-admin.card judul="Laporan Hasil Impor">
        <div class="grid gap-3 sm:grid-cols-3">
            <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-3">
                <p class="text-xs font-semibold text-slate-500 uppercase">Total Baris</p>
                <p class="text-2xl font-bold text-slate-800">{{ $laporan['total'] }}</p>
            </div>
            <div class="rounded-lg border border-zamrud/20 bg-zamrud-soft px-4 py-3">
                <p class="text-xs font-semibold text-zamrud uppercase">Berhasil</p>
                <p class="text-2xl font-bold text-zamrud">{{ $laporan['berhasil'] }}</p>
            </div>
            <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3">
                <p class="text-xs font-semibold text-red-600 uppercase">Gagal</p>
                <p class="text-2xl font-bold text-red-600">{{ $laporan['gagal'] }}</p>
            </div>
        </div>

        @if ($laporan['gagal'] > 0)
            <h4 class="mt-5 mb-2 text-sm font-semibold text-red-600">Baris yang Gagal Diimpor</h4>
            <x-admin.tabel>
                <thead><tr><th>Baris</th><th>NIS</th><th>Nama</th><th>Alasan</th></tr></thead>
                <tbody>
                    @foreach ($laporan['baris_gagal'] as $gagal)
                        <tr>
                            <td class="font-mono">{{ $gagal['baris'] }}</td>
                            <td class="font-mono text-xs">{{ $gagal['nis'] ?? '-' }}</td>
                            <td>{{ $gagal['nama'] ?? '-' }}</td>
                            <td class="text-red-600">{{ $gagal['alasan'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-admin.tabel>
        @endif

        @if ($laporan['berhasil'] > 0)
            <details class="mt-5 rounded-lg border border-slate-200">
                <summary class="cursor-pointer px-4 py-2.5 text-sm font-semibold text-zamrud">Lihat {{ $laporan['berhasil'] }} baris yang berhasil</summary>
                <div class="max-h-72 overflow-y-auto border-t border-slate-100">
                    <x-admin.tabel>
                        <thead><tr><th>Baris</th><th>NIS</th><th>Nama</th><th>Keterangan</th></tr></thead>
                        <tbody>
                            @foreach ($laporan['baris_berhasil'] as $ok)
                                <tr>
                                    <td class="font-mono">{{ $ok['baris'] }}</td>
                                    <td class="font-mono text-xs">{{ $ok['nis'] }}</td>
                                    <td>{{ $ok['nama'] }}</td>
                                    <td class="text-zamrud">{{ $ok['keterangan'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-admin.tabel>
                </div>
            </details>
        @endif
    </x-admin.card>
@endif
