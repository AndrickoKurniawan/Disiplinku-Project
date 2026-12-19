@extends('layouts.app')

@section('title', 'Surat Peringatan (SP1, SP2, SP3)')
@section('page_title', 'Manajemen Surat Peringatan (SP1, SP2, SP3)')

@section('breadcrumb')
    <a href="{{ route($konteks['prefixRute'].'.dashboard') }}" class="hover:text-zamrud">{{ $konteks['labelPeran'] }}</a>
    <span>/</span>
    <span class="font-medium text-zamrud">Surat Peringatan</span>
@endsection

@section('content')
    <x-admin.header
        judul="Surat Peringatan Siswa (SP 1, SP 2, SP 3)"
        subjudul="Kelola penerbitan Surat Peringatan dari jalur ketidakhadiran (Alfa) dan poin pelanggaran, pantau penyerahan kepada orang tua, serta cetak surat resmi.">
        <x-admin.button :href="route($konteks['prefixRute'].'.surat-panggilan.index')" variant="secondary">
            Surat Panggilan Ortu
        </x-admin.button>
        <x-admin.button :href="route($konteks['prefixRute'].'.surat-peringatan.create', ['jalur' => 'alfa', 'semester_id' => $semesterId])" variant="emas">
            + Terbitkan SP Baru
        </x-admin.button>
    </x-admin.header>

    {{-- Ringkasan Antrean Kandidat Memenuhi Syarat --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-xl border border-zamrud/20 bg-white p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Riwayat SP Terbit</p>
                <span class="rounded-lg bg-zamrud-soft px-2.5 py-1 text-xs font-bold text-zamrud">{{ $daftarSurat->total() }} Dokumen</span>
            </div>
            <p class="mt-2 text-2xl font-bold text-zamrud">{{ $daftarSurat->total() }}</p>
            <p class="mt-0.5 text-xs text-slate-500">Tahun Ajaran {{ $tahunAjaran ?: '-' }}</p>
        </div>

        <div class="rounded-xl border border-red-200 bg-white p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Antrean Jalur Alfa</p>
                <span class="rounded-lg bg-red-50 px-2.5 py-1 text-xs font-bold text-red-700">Jalur Alfa</span>
            </div>
            <p class="mt-2 text-2xl font-bold text-red-600">{{ $kandidatAlfa->count() }} Siswa/Mapel</p>
            <p class="mt-0.5 text-xs text-slate-500">Memenuhi ambang Alfa belum terbit SP</p>
        </div>

        <div class="rounded-xl border border-emas/50 bg-white p-4 shadow-xs">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">Antrean Jalur Poin</p>
                <span class="rounded-lg bg-emas-soft px-2.5 py-1 text-xs font-bold text-emas-dark">Jalur Poin</span>
            </div>
            <p class="mt-2 text-2xl font-bold text-amber-700">{{ $kandidatPoin->count() }} Siswa</p>
            <p class="mt-0.5 text-xs text-slate-500">Memenuhi ambang sanksi poin tahunan</p>
        </div>
    </div>

    {{-- Filter --}}
    <x-admin.card>
        <form method="GET" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
            <input type="hidden" name="tab" value="{{ $tab }}">
            <x-admin.select
                name="semester_id"
                label="Semester"
                :value="$semesterId"
                :options="$daftarSemester->pluck('nama_semester', 'id')->toArray()"
            />
            <x-admin.select
                name="kelas_id"
                label="Kelas"
                :value="$kelasId"
                :options="$daftarKelas->pluck('nama_kelas', 'id')->toArray()"
                :placeholder="$konteks['isWaliKelas'] ? 'Semua kelas binaan' : 'Semua kelas'"
            />
            <x-admin.select
                name="jalur"
                label="Jalur SP"
                :value="$jalur"
                :options="['alfa' => 'Jalur Alfa Mapel', 'poin' => 'Jalur Poin Sanksi']"
                placeholder="Semua jalur"
            />
            <x-admin.select
                name="status"
                label="Status Pelacakan"
                :value="$status"
                :options="[
                    'diterbitkan' => 'Diterbitkan',
                    'diserahkan' => 'Diserahkan ke Orang Tua',
                    'ditandatangani' => 'Ditandatangani',
                ]"
                placeholder="Semua status"
            />
            <x-admin.input
                name="q"
                label="Cari Nomor / Siswa"
                :value="$kataKunci"
                placeholder="Nomor surat / nama / NIS..."
            />
            <div class="flex gap-2">
                <x-admin.button type="submit">Filter</x-admin.button>
                <x-admin.button :href="route($konteks['prefixRute'].'.surat-peringatan.index', ['tab' => $tab])" variant="secondary">Reset</x-admin.button>
            </div>
        </form>
    </x-admin.card>

    {{-- Navigasi 3 Tab --}}
    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-2">
        <a href="{{ route($konteks['prefixRute'].'.surat-peringatan.index', array_merge(request()->except('page'), ['tab' => 'riwayat'])) }}"
           class="rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tab === 'riwayat' ? 'bg-zamrud text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100' }}">
            Riwayat Surat Peringatan ({{ $daftarSurat->total() }})
        </a>
        <a href="{{ route($konteks['prefixRute'].'.surat-peringatan.index', array_merge(request()->except('page'), ['tab' => 'alfa'])) }}"
           class="rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tab === 'alfa' ? 'bg-zamrud text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100' }}">
            Memenuhi Syarat Jalur Alfa ({{ $kandidatAlfa->count() }})
        </a>
        <a href="{{ route($konteks['prefixRute'].'.surat-peringatan.index', array_merge(request()->except('page'), ['tab' => 'poin'])) }}"
           class="rounded-lg px-4 py-2 text-sm font-semibold transition {{ $tab === 'poin' ? 'bg-zamrud text-white shadow-xs' : 'bg-white text-slate-600 hover:bg-slate-100' }}">
            Memenuhi Syarat Jalur Poin ({{ $kandidatPoin->count() }})
        </a>
    </div>

    @if ($tab === 'alfa')
        {{-- Antrean Kandidat Jalur Alfa (v_perlu_sp) --}}
        <x-admin.tabel>
            <thead>
                <tr>
                    <th>Kelas</th>
                    <th>Siswa</th>
                    <th>Mata Pelajaran</th>
                    <th class="text-center">Total Alfa</th>
                    <th class="text-center">Rekomendasi SP</th>
                    <th class="text-right">Aksi Penerbitan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kandidatAlfa as $item)
                    <tr>
                        <td class="font-semibold text-slate-800">{{ $item->nama_kelas }}</td>
                        <td>
                            <p class="font-semibold text-slate-800">{{ $item->nama_siswa }}</p>
                            <p class="font-mono text-[11px] text-slate-500">NIS {{ $item->nis }}</p>
                        </td>
                        <td>
                            <p class="font-medium text-slate-800">{{ $item->nama_mapel }}</p>
                            <p class="text-xs text-slate-500">{{ $item->nama_guru }}</p>
                        </td>
                        <td class="text-center">
                            <span class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-bold text-red-700">
                                {{ $item->total_alfa }} Alfa (Batas &ge; {{ $item->batas_alfa }})
                            </span>
                        </td>
                        <td class="text-center">
                            <x-admin.badge :warna="(int) $item->tingkat_sp >= 3 ? 'merah' : ((int) $item->tingkat_sp === 2 ? 'oranye' : 'emas')">
                                {{ $item->nama_sp }}
                            </x-admin.badge>
                        </td>
                        <td class="text-right">
                            <x-admin.button
                                size="sm"
                                variant="emas"
                                :href="route($konteks['prefixRute'].'.surat-peringatan.create', [
                                    'jalur' => 'alfa',
                                    'semester_id' => $item->semester_id,
                                    'siswa_id' => $item->siswa_id,
                                    'mapel_id' => $item->mapel_id,
                                ])">
                                Terbitkan SP {{ $item->tingkat_sp }}
                            </x-admin.button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-10 text-center text-slate-500">
                            Tidak ada siswa yang memenuhi syarat SP Jalur Alfa pada semester ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin.tabel>
    @elseif ($tab === 'poin')
        {{-- Antrean Kandidat Jalur Poin (v_perlu_sanksi_poin) --}}
        <x-admin.tabel>
            <thead>
                <tr>
                    <th>Kelas</th>
                    <th>Siswa</th>
                    <th class="text-center">Akumulasi Poin</th>
                    <th>Jenjang & Rekomendasi Sanksi</th>
                    <th class="text-right">Aksi Penerbitan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($kandidatPoin as $item)
                    <tr>
                        <td class="font-semibold text-slate-800">{{ $item->nama_kelas }}</td>
                        <td>
                            <p class="font-semibold text-slate-800">{{ $item->nama_siswa }}</p>
                            <p class="font-mono text-[11px] text-slate-500">NIS {{ $item->nis }}</p>
                        </td>
                        <td class="text-center">
                            <span class="inline-flex rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-bold text-red-700">
                                {{ $item->total_poin }} / {{ $item->batas_poin_maksimal }} Poin
                            </span>
                        </td>
                        <td>
                            <x-admin.badge :warna="(int) $item->batas_poin >= 100 ? 'merah' : ((int) $item->batas_poin >= 75 ? 'oranye' : 'emas')">
                                Jenjang {{ $item->jenjang }} (&ge; {{ $item->batas_poin }} Poin)
                            </x-admin.badge>
                            <p class="mt-1 text-xs font-medium text-slate-700">{{ $item->nama_sanksi }}</p>
                        </td>
                        <td class="text-right">
                            <x-admin.button
                                size="sm"
                                variant="emas"
                                :href="route($konteks['prefixRute'].'.surat-peringatan.create', [
                                    'jalur' => 'poin',
                                    'tahun_ajaran' => $item->tahun_ajaran,
                                    'siswa_id' => $item->siswa_id,
                                ])">
                                Terbitkan SP
                            </x-admin.button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-10 text-center text-slate-500">
                            Tidak ada siswa yang memenuhi syarat sanksi/SP Jalur Poin pada tahun ajaran ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin.tabel>
    @else
        {{-- Tab Riwayat Surat Peringatan --}}
        <x-admin.tabel>
            <thead>
                <tr>
                    <th>Nomor & Tanggal</th>
                    <th>Siswa & Kelas</th>
                    <th>Jalur & Tingkat</th>
                    <th>Status Pelacakan</th>
                    <th class="text-right">Aksi & Cetak</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($daftarSurat as $sp)
                    <tr>
                        <td>
                            <p class="font-mono text-xs font-bold text-zamrud">{{ $sp->nomor_surat }}</p>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $sp->tanggal_terbit?->format('d/m/Y') }}</p>
                        </td>
                        <td>
                            <p class="font-semibold text-slate-800">{{ $sp->siswa?->nama_siswa ?? '-' }}</p>
                            <p class="text-xs text-slate-500">
                                Kelas {{ $sp->kelas?->nama_kelas ?? '-' }} &bull; NIS {{ $sp->siswa?->nis ?? '-' }}
                            </p>
                        </td>
                        <td>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <x-admin.badge :warna="($sp->tingkat_sp ?? 1) >= 3 ? 'merah' : (($sp->tingkat_sp ?? 1) === 2 ? 'oranye' : 'emas')">
                                    {{ $sp->tingkat_sp ? 'SP ' . $sp->tingkat_sp : 'Peringatan Tertulis' }}
                                </x-admin.badge>
                                <span class="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-semibold text-slate-700 uppercase">
                                    {{ $sp->jalur }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs text-slate-600">
                                @if ($sp->jalur === 'alfa')
                                    {{ $sp->jumlah_alfa_saat_terbit }} Alfa &bull; {{ $sp->mapel?->nama_mapel ?? '-' }}
                                @else
                                    {{ $sp->total_poin_saat_terbit }} Poin &bull; {{ $sp->aturanSanksiPoin?->nama_sanksi ?? 'Akumulasi Poin' }}
                                @endif
                            </p>
                        </td>
                        <td>
                            <x-admin.badge :warna="$sp->warnaBadgeStatus()">
                                {{ $sp->labelStatus() }}
                            </x-admin.badge>
                            <form method="POST" action="{{ route($konteks['prefixRute'].'.surat-peringatan.status.update', $sp) }}" class="mt-1.5 flex items-center gap-1">
                                @csrf
                                @method('PATCH')
                                <select name="status" class="rounded border border-slate-300 bg-white px-2 py-1 text-[11px] text-slate-700 focus:border-zamrud focus:outline-none">
                                    @foreach (\App\Models\SuratPeringatan::STATUS_PELACAKAN as $kodeStatus => $labelStatus)
                                        <option value="{{ $kodeStatus }}" @selected($sp->status === $kodeStatus || ($sp->status === 'disampaikan' && $kodeStatus === 'diserahkan'))>
                                            {{ $labelStatus }}
                                        </option>
                                    @endforeach
                                </select>
                                <button type="submit" class="rounded bg-zamrud px-2 py-1 text-[11px] font-semibold text-white hover:bg-zamrud-light">
                                    Simpan
                                </button>
                            </form>
                        </td>
                        <td class="text-right">
                            <div class="inline-flex flex-wrap justify-end gap-1.5">
                                <x-admin.button size="sm" variant="secondary" :href="route($konteks['prefixRute'].'.surat-peringatan.show', $sp)">
                                    Detail
                                </x-admin.button>
                                <x-admin.button size="sm" variant="primary" target="_blank" :href="route($konteks['prefixRute'].'.surat-peringatan.pdf', $sp)">
                                    PDF
                                </x-admin.button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-10 text-center text-slate-500">
                            Belum ada riwayat Surat Peringatan yang diterbitkan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </x-admin.tabel>

        {{ $daftarSurat->links() }}
    @endif
@endsection
