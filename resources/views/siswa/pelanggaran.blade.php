@extends('layouts.app')

@section('title', 'Catatan Kedisiplinan')
@section('page_title', 'Catatan Kedisiplinan & Poin Tahunan')

@section('breadcrumb')
    <a href="{{ route('siswa.dashboard') }}" class="hover:text-zamrud">Beranda Siswa</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Catatan Kedisiplinan</span>
@endsection

@section('content')
    @php
        $persenPoin = $ringkasanPoin['batas_poin'] > 0
            ? min(100, round(($ringkasanPoin['total_poin'] / $ringkasanPoin['batas_poin']) * 100))
            : 0;
        [$labelKategori, $warnaKategori] = match ($ringkasanPoin['kategori_status']) {
            'kritis' => ['Perlu Pembinaan Serius', 'merah'],
            'sp1' => ['Tahap Pembinaan SP', 'oranye'],
            'perhatian' => ['Perlu Perhatian', 'emas'],
            default => ['Tertib & Aman', 'hijau'],
        };
    @endphp

    <x-admin.header
        judul="Catatan Kedisiplinan & Poin Saya"
        subjudul="Ringkasan akumulasi poin tata tertib tahunan dan riwayat pembinaan pribadimu.">
        @if ($daftarTahunAjaran->count() > 1)
            <form method="GET" action="{{ route('siswa.pelanggaran') }}" class="flex items-center gap-2">
                <select name="tahun_ajaran"
                        onchange="this.form.submit()"
                        class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 focus:border-zamrud focus:outline-none">
                    @foreach ($daftarTahunAjaran as $ta)
                        <option value="{{ $ta }}" @selected($ta === $tahunAjaran)>TA {{ $ta }}</option>
                    @endforeach
                </select>
            </form>
        @endif
    </x-admin.header>

    {{-- Kartu Ringkasan Poin Tahunan (v_poin_pelanggaran_tahunan) --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Akumulasi Poin ({{ $tahunAjaran ?: '-' }})</p>
                <x-admin.badge :warna="$warnaKategori">{{ $labelKategori }}</x-admin.badge>
            </div>
            <p class="mt-2 text-2xl font-extrabold text-slate-900">
                {{ $ringkasanPoin['total_poin'] }} <span class="text-sm font-semibold text-slate-400">/ {{ $ringkasanPoin['batas_poin'] }} Poin</span>
            </p>
            <div class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full rounded-full {{ $ringkasanPoin['total_poin'] >= 75 ? 'bg-red-500' : ($ringkasanPoin['total_poin'] >= 30 ? 'bg-amber-500' : 'bg-zamrud') }}"
                     style="width: {{ $persenPoin }}%"></div>
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Sisa Batas Poin Tahunan</p>
            <p class="mt-2 text-2xl font-extrabold text-zamrud">{{ $ringkasanPoin['sisa_poin'] }} Poin</p>
            <p class="mt-1 text-xs text-slate-500">Dari batas maksimal {{ $ringkasanPoin['batas_poin'] }} poin per tahun ajaran</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-xs">
            <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Jumlah Catatan Kejadian</p>
            <p class="mt-2 text-2xl font-extrabold text-slate-900">{{ $ringkasanPoin['jumlah_kasus'] }} Catatan</p>
            <p class="mt-1 text-xs text-slate-500">Kejadian pelanggaran aktif yang tercatat</p>
        </div>
    </div>

    {{-- Daftar Riwayat Catatan Pribadi --}}
    <div class="space-y-4">
        @forelse ($daftarCatatan as $item)
            @php
                $kasus = $item->kasus;
                $pasal = $kasus?->jenisPelanggaran;
                $warnaStatusKasus = match ($kasus?->status) {
                    'selesai' => 'hijau',
                    'diproses' => 'emas',
                    default => 'oranye',
                };
            @endphp
            <x-admin.card>
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded bg-zamrud px-2 py-0.5 font-mono text-xs font-bold text-white">
                                {{ $pasal?->kode ?? 'PASAL' }}
                            </span>
                            <span class="font-mono text-xs font-semibold text-slate-500">{{ $kasus?->kode_kasus }}</span>
                            <x-admin.badge :warna="$warnaStatusKasus">
                                Status: {{ ucfirst((string) ($kasus?->status ?? 'tercatat')) }}
                            </x-admin.badge>
                        </div>
                        <h3 class="text-base font-bold text-slate-900">{{ $pasal?->nama_jenis ?? 'Catatan Tata Tertib' }}</h3>
                        <p class="text-xs text-slate-500">
                            Tanggal: <strong>{{ $kasus?->tanggal_kejadian?->format('d/m/Y') ?? '-' }}</strong>
                            @if ($kasus?->waktu_kejadian)
                                &bull; {{ substr($kasus->waktu_kejadian, 0, 5) }} WIB
                            @endif
                            @if ($kasus?->lokasi_kejadian)
                                &bull; Lokasi: {{ str_replace('_', ' ', ucfirst($kasus->lokasi_kejadian)) }}
                            @endif
                            @if ($item->kelas)
                                &bull; Kelas {{ $item->kelas->nama_kelas }}
                            @endif
                        </p>
                    </div>

                    <div class="flex shrink-0 items-center gap-2">
                        <x-admin.badge warna="slate">Peran: {{ ucfirst($item->peran) }}</x-admin.badge>
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-extrabold {{ $item->poin_dikenakan > 0 ? 'bg-red-100 text-red-700' : 'bg-slate-100 text-slate-600' }}">
                            {{ $item->poin_dikenakan > 0 ? '+'.$item->poin_dikenakan.' Poin' : '0 Poin' }}
                        </span>
                    </div>
                </div>

                @if ($item->catatan || $kasus?->hukuman_langsung_diberikan)
                    <div class="mt-3 grid gap-3 border-t border-slate-100 pt-3 text-xs sm:grid-cols-2">
                        @if ($item->catatan)
                            <div class="rounded-lg bg-slate-50 p-3">
                                <p class="font-semibold text-slate-700">Catatan untuk Kamu</p>
                                <p class="mt-1 text-slate-600">{{ $item->catatan }}</p>
                            </div>
                        @endif
                        @if ($kasus?->hukuman_langsung_diberikan)
                            <div class="rounded-lg bg-slate-50 p-3">
                                <p class="font-semibold text-slate-700">Pembinaan Langsung</p>
                                <p class="mt-1 text-slate-600">{{ $kasus->hukuman_langsung_diberikan }}</p>
                            </div>
                        @endif
                    </div>
                @endif

                @if ($kasus && $kasus->tindakLanjut->isNotEmpty())
                    <div class="mt-3 border-t border-slate-100 pt-3">
                        <p class="text-xs font-bold tracking-wide text-zamrud uppercase">Riwayat Pembinaan &amp; Konseling</p>
                        <div class="mt-2 space-y-2">
                            @foreach ($kasus->tindakLanjut as $tl)
                                <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 text-xs">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <span class="font-semibold text-slate-800">{{ str_replace('_', ' ', ucfirst($tl->jenis_tindakan)) }}</span>
                                        <span class="font-mono text-[11px] text-slate-500">{{ $tl->tanggal_tindakan?->format('d/m/Y') }}</span>
                                    </div>
                                    <p class="mt-1 text-slate-700">{{ $tl->uraian_tindakan }}</p>
                                    @if ($tl->tindak_lanjut_berikutnya)
                                        <p class="mt-1 font-medium text-zamrud">Arahan berikutnya: {{ $tl->tindak_lanjut_berikutnya }}</p>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </x-admin.card>
        @empty
            <x-admin.card>
                <div class="py-8 text-center">
                    <p class="text-sm font-bold text-zamrud">Tidak Ada Catatan Pelanggaran</p>
                    <p class="mt-1 text-xs text-slate-500">
                        Alhamdulillah, belum ada catatan pelanggaran tata tertib untuk tahun ajaran {{ $tahunAjaran ?: 'ini' }}. Terus pertahankan!
                    </p>
                </div>
            </x-admin.card>
        @endforelse

        {{ $daftarCatatan->links() }}
    </div>
@endsection
