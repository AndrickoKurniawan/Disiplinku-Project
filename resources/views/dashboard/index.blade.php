@extends('layouts.app')

@section('title', $judulHalaman)
@section('page_title', $judulHalaman)

@section('breadcrumb')
    <span>Beranda</span>
    <span>/</span>
    <span class="font-medium text-disiplin-aksi">{{ $judulHalaman }}</span>
@endsection

@section('content')
    @php
        /** @var \App\Models\User $authUser */
        $authUser = auth()->user();
        $batasHadirMin = $batasParameter['batas_hadir_min'] ?? 75;
        $batasPoinMaks = $batasParameter['poin_maksimal'] ?? 125;

        $statKasus = $ringkasanKasusSp['kasus'] ?? [
            'total' => 0, 'baru' => 0, 'diproses' => 0, 'selesai' => 0,
            'ringan' => 0, 'sedang' => 0, 'berat' => 0, 'do' => 0,
        ];
        $statSp = $ringkasanKasusSp['sp'] ?? [
            'total' => 0, 'sp1' => 0, 'sp2' => 0, 'sp3' => 0,
            'jalur_alfa' => 0, 'jalur_poin' => 0, 'menunggu_kepsek' => 0,
            'diterbitkan' => 0, 'diserahkan' => 0, 'ditandatangani' => 0,
            'antrean_alfa' => 0, 'antrean_poin' => 0,
        ];
        $statPanggilan = $ringkasanKasusSp['panggilan'] ?? [
            'total' => 0, 'diterbitkan' => 0, 'hadir' => 0,
            'tidak_hadir' => 0, 'dijadwalkan_ulang' => 0,
        ];

        $totalKasus = max(0, (int) $statKasus['total']);
        $persenBaru = $totalKasus > 0 ? round(($statKasus['baru'] / $totalKasus) * 100) : 0;
        $persenDiproses = $totalKasus > 0 ? round(($statKasus['diproses'] / $totalKasus) * 100) : 0;
        $persenSelesai = $totalKasus > 0 ? max(0, 100 - $persenBaru - $persenDiproses) : 0;

        $totalAntreanSp = (int) $statSp['antrean_alfa'] + (int) $statSp['antrean_poin'];
        $totalPanggilanTertunda = (int) $statPanggilan['diterbitkan']
            + (int) $statPanggilan['tidak_hadir']
            + (int) $statPanggilan['dijadwalkan_ulang'];
        $jumlahPeringatanHadir = (int) ($peringatanKehadiran['total_baris'] ?? 0);
        $jumlahPeringatanPoin = count($peringatanPoin['daftar'] ?? []);
    @endphp

    {{-- 1. Spanduk Sambutan --}}
    <div class="relative overflow-hidden rounded-2xl border border-disiplin-biru/20 bg-gradient-to-r from-disiplin-biru to-disiplin-gelap p-6 text-white shadow-sm sm:p-7">
        <div class="pointer-events-none absolute -top-16 -right-16 h-56 w-56 rounded-full bg-emas/15 blur-2xl"></div>

        <div class="relative z-10 flex flex-col justify-between gap-5 lg:flex-row lg:items-center">
            <div class="max-w-2xl">
                <div class="inline-flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 rounded-full bg-emas px-3 py-1 text-xs font-bold text-emas-teks">
                        <span class="h-1.5 w-1.5 rounded-full bg-emas-teks"></span>
                        Peran Aktif: {{ \App\Models\User::labelForRole($peranKode) }}
                    </span>
                    @if ($semesterAktif)
                        <span class="inline-flex items-center rounded-full border border-disiplin-terang/40 bg-disiplin-gelap/60 px-3 py-1 font-mono text-xs font-medium text-disiplin-langit">
                            Semester {{ ucfirst($semesterAktif->semester) }} &bull; {{ $semesterAktif->tahun_ajaran }}
                        </span>
                    @endif
                </div>
                <h2 class="mt-3 text-xl font-bold tracking-tight text-white sm:text-2xl">
                    Selamat bertugas, {{ $authUser->nama_lengkap }}
                </h2>
                <p class="mt-1.5 text-sm leading-relaxed text-disiplin-langit/90">
                    {{ $deskripsiPeran }}
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                @if ($peranKode === 'kepala_sekolah' && $daftarSemester->isNotEmpty())
                    <form method="GET" action="{{ route('kepala-sekolah.dashboard') }}" class="flex items-center gap-2 rounded-xl border border-disiplin-terang/30 bg-disiplin-gelap/60 px-3 py-2">
                        <label for="filter_semester_kepsek" class="text-xs font-semibold text-emas-muda">Periode:</label>
                        <select id="filter_semester_kepsek"
                                name="semester_id"
                                onchange="this.form.submit()"
                                class="rounded-lg border border-disiplin-terang/30 bg-disiplin-gelap px-2.5 py-1 text-xs font-semibold text-white focus:border-emas focus:outline-none">
                            @foreach ($daftarSemester as $sem)
                                <option value="{{ $sem->id }}" @selected($semesterAktif?->id === $sem->id)>
                                    {{ $sem->tahun_ajaran }} - {{ ucfirst($sem->semester) }}{{ $sem->aktif ? ' (Aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif

                @if (in_array($peranKode, ['admin', 'bk', 'wali_kelas', 'kepala_sekolah'], true) && \Illuminate\Support\Facades\Route::has($prefixRute.'.laporan.index'))
                    <a href="{{ route($prefixRute.'.laporan.index') }}"
                       class="inline-flex items-center gap-1.5 rounded-xl bg-emas px-4 py-2.5 text-xs font-bold text-emas-teks shadow-xs transition hover:bg-emas-muda">
                        <span>Laporan &amp; Export</span>
                    </a>
                @endif

                <a href="{{ route('profil.edit') }}"
                   class="inline-flex items-center gap-1.5 rounded-xl border border-disiplin-terang/40 bg-disiplin-gelap px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-disiplin-biru">
                    <span>Profil Akun</span>
                </a>
            </div>
        </div>
    </div>

    {{-- 2. Kartu Ringkasan KPI --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($kartuStatistik as $kartu)
            <div class="rounded-xl border border-disiplin-garis bg-white p-5 shadow-xs transition hover:border-disiplin-aksi/40">
                <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-semibold tracking-wide text-disiplin-subteks uppercase">{{ $kartu['label'] }}</p>
                    <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $kartu['aksen'] === 'emas' ? 'bg-emas' : 'bg-disiplin-aksi' }}"></span>
                </div>
                <p class="mt-3 font-mono text-2xl font-extrabold tracking-tight text-disiplin-teks">{{ $kartu['nilai'] }}</p>
                <p class="mt-1 text-xs text-disiplin-subteks">{{ $kartu['keterangan'] }}</p>
            </div>
        @endforeach
    </div>

    {{-- 3. Pusat Peringatan Dini (1 Kartu Lebar Ber-Tab) --}}
    <div class="rounded-xl border border-disiplin-garis bg-white shadow-xs" data-ews-container>
        <div class="flex flex-col justify-between gap-3 border-b border-disiplin-garis/70 px-5 py-4 sm:flex-row sm:items-center">
            <div class="border-l-4 border-emas pl-3">
                <h3 class="text-sm font-bold text-disiplin-teks">Pusat Peringatan Dini Siswa</h3>
                <p class="text-xs text-disiplin-subteks">Siswa yang memerlukan perhatian segera pada kehadiran atau akumulasi poin</p>
            </div>

            <div class="inline-flex rounded-xl border border-disiplin-garis bg-disiplin-input p-1" role="tablist">
                <button type="button"
                        role="tab"
                        aria-selected="true"
                        data-ews-tab="kehadiran"
                        class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-white px-3.5 py-1.5 text-xs font-bold text-disiplin-aksi shadow-xs transition">
                    <span>Kehadiran &lt; {{ $batasHadirMin }}%</span>
                    <span class="rounded-full px-1.5 py-0.5 font-mono text-[11px] {{ $jumlahPeringatanHadir > 0 ? 'bg-status-bahaya-bg text-status-bahaya-teks' : 'bg-slate-200 text-slate-600' }}">
                        {{ $jumlahPeringatanHadir }}
                    </span>
                </button>
                <button type="button"
                        role="tab"
                        aria-selected="false"
                        data-ews-tab="poin"
                        class="inline-flex cursor-pointer items-center gap-2 rounded-lg px-3.5 py-1.5 text-xs font-semibold text-disiplin-subteks transition hover:text-disiplin-teks">
                    <span>Akumulasi Poin</span>
                    <span class="rounded-full px-1.5 py-0.5 font-mono text-[11px] {{ $jumlahPeringatanPoin > 0 ? 'bg-status-peringatan-bg text-status-peringatan-teks' : 'bg-slate-200 text-slate-600' }}">
                        {{ $jumlahPeringatanPoin }}
                    </span>
                </button>
            </div>
        </div>

        {{-- Panel Tab 1: Kehadiran --}}
        <div data-ews-panel="kehadiran" class="overflow-x-auto">
            <table class="min-w-full divide-y divide-disiplin-garis/60 text-sm">
                <thead class="bg-disiplin-input text-left text-xs font-semibold tracking-wider text-disiplin-subteks uppercase">
                    <tr>
                        <th class="px-5 py-3">Siswa &amp; Kelas</th>
                        <th class="px-5 py-3">Mata Pelajaran</th>
                        <th class="px-5 py-3 text-center">Rincian (S / I / A)</th>
                        <th class="px-5 py-3 text-right">Kehadiran</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($peringatanKehadiran['daftar'] as $item)
                        <tr class="hover:bg-disiplin-input/60">
                            <td class="px-5 py-3">
                                <p class="font-semibold text-disiplin-teks">{{ $item->nama_siswa }}</p>
                                <p class="text-xs text-disiplin-subteks">
                                    NIS <span class="font-mono">{{ $item->nis }}</span> &bull; Kelas {{ $item->nama_kelas }}
                                </p>
                            </td>
                            <td class="px-5 py-3 text-xs">
                                <p class="font-semibold text-disiplin-teks">{{ $item->nama_mapel }}</p>
                                <p class="text-disiplin-subteks">{{ $item->total_hadir }} dari {{ $item->total_pertemuan }} pertemuan</p>
                            </td>
                            <td class="px-5 py-3 text-center font-mono text-xs whitespace-nowrap">
                                <span class="{{ $item->total_sakit > 0 ? 'font-semibold text-disiplin-teks' : 'text-slate-400' }}">{{ $item->total_sakit }}</span>
                                <span class="mx-1 text-slate-300">/</span>
                                <span class="{{ $item->total_izin > 0 ? 'font-semibold text-disiplin-teks' : 'text-slate-400' }}">{{ $item->total_izin }}</span>
                                <span class="mx-1 text-slate-300">/</span>
                                <span class="{{ $item->total_alfa > 0 ? 'font-bold text-status-bahaya-aksen' : 'text-slate-400' }}">{{ $item->total_alfa }}</span>
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 font-mono text-xs font-bold {{ $item->persentase_hadir < 60 ? 'bg-status-bahaya-bg text-status-bahaya-teks' : 'bg-status-peringatan-bg text-status-peringatan-teks' }}">
                                    {{ number_format((float) $item->persentase_hadir, 1) }}%
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-xs text-disiplin-subteks">
                                Semua siswa berada di atas batas minimum kehadiran ({{ $batasHadirMin }}%).
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Panel Tab 2: Akumulasi Poin --}}
        <div data-ews-panel="poin" class="hidden overflow-x-auto">
            <table class="min-w-full divide-y divide-disiplin-garis/60 text-sm">
                <thead class="bg-disiplin-input text-left text-xs font-semibold tracking-wider text-disiplin-subteks uppercase">
                    <tr>
                        <th class="px-5 py-3">Siswa &amp; Kelas</th>
                        <th class="w-64 px-5 py-3">Akumulasi Poin (Maks {{ $batasPoinMaks }})</th>
                        <th class="px-5 py-3 text-center">Sisa Poin</th>
                        <th class="px-5 py-3 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse ($peringatanPoin['daftar'] as $poin)
                        @php
                            $persenPoin = $batasPoinMaks > 0 ? min(100, round(($poin->total_poin / $batasPoinMaks) * 100)) : 0;
                            $warnaBar = match ($poin->kategori_status) {
                                'kritis' => 'bg-status-bahaya-aksen',
                                'sp1' => 'bg-orange-500',
                                'perhatian' => 'bg-emas',
                                default => 'bg-disiplin-aksi',
                            };
                            $kelasBadge = match ($poin->kategori_status) {
                                'kritis' => 'bg-status-bahaya-bg text-status-bahaya-teks',
                                'sp1' => 'bg-orange-100 text-orange-800',
                                'perhatian' => 'bg-status-peringatan-bg text-status-peringatan-teks',
                                default => 'bg-status-info-bg text-status-info-teks',
                            };
                            $labelKategori = match ($poin->kategori_status) {
                                'kritis' => 'Kritis (>=100)',
                                'sp1' => 'SP 1 (75–99)',
                                'perhatian' => 'Perhatian (30–74)',
                                default => 'Aman',
                            };
                        @endphp
                        <tr class="hover:bg-disiplin-input/60">
                            <td class="px-5 py-3">
                                <p class="font-semibold text-disiplin-teks">{{ $poin->nama_siswa }}</p>
                                <p class="text-xs text-disiplin-subteks">
                                    NIS <span class="font-mono">{{ $poin->nis }}</span> &bull; Kelas {{ $poin->nama_kelas }} ({{ $poin->jumlah_kasus }} kasus)
                                </p>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-between font-mono text-xs font-semibold">
                                    <span class="text-disiplin-teks">{{ $poin->total_poin }} / {{ $batasPoinMaks }}</span>
                                    <span class="text-disiplin-subteks">{{ $persenPoin }}%</span>
                                </div>
                                <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-disiplin-input">
                                    <div class="h-full rounded-full {{ $warnaBar }}" style="width: {{ $persenPoin }}%"></div>
                                </div>
                            </td>
                            <td class="px-5 py-3 text-center font-mono text-xs font-bold text-disiplin-teks">
                                {{ $poin->sisa_poin }}
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $kelasBadge }}">
                                    {{ $labelKategori }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-5 py-8 text-center text-xs text-disiplin-subteks">
                                Belum ada siswa yang melampaui ambang peringatan 30 poin pada tahun ajaran ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const container = document.querySelector('[data-ews-container]');
                if (!container) return;

                const tabs = container.querySelectorAll('[data-ews-tab]');
                const panels = container.querySelectorAll('[data-ews-panel]');

                tabs.forEach((tab) => {
                    tab.addEventListener('click', () => {
                        const target = tab.getAttribute('data-ews-tab');

                        tabs.forEach((t) => {
                            const active = t.getAttribute('data-ews-tab') === target;
                            t.setAttribute('aria-selected', active ? 'true' : 'false');
                            t.classList.toggle('bg-white', active);
                            t.classList.toggle('font-bold', active);
                            t.classList.toggle('text-disiplin-aksi', active);
                            t.classList.toggle('shadow-xs', active);
                            t.classList.toggle('font-semibold', !active);
                            t.classList.toggle('text-disiplin-subteks', !active);
                        });

                        panels.forEach((panel) => {
                            panel.classList.toggle('hidden', panel.getAttribute('data-ews-panel') !== target);
                        });
                    });
                });
            });
        </script>
    </div>

    {{-- 4. Ringkasan Kedisiplinan (2 Kartu) --}}
    <div class="grid gap-4 lg:grid-cols-2">
        {{-- Kartu Kiri: Distribusi Kasus Pelanggaran --}}
        <div class="rounded-xl border border-disiplin-garis bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3.5">
                <div>
                    <h3 class="text-sm font-bold text-disiplin-teks">Statistik Kasus Pelanggaran</h3>
                    <p class="text-xs text-disiplin-subteks">Status penanganan &amp; sebaran tingkat pelanggaran</p>
                </div>
                <span class="rounded-lg bg-status-info-bg px-2.5 py-1 font-mono text-xs font-bold text-status-info-teks">
                    {{ $statKasus['total'] }} Kasus
                </span>
            </div>

            <div class="mt-4">
                <div class="flex h-2.5 w-full overflow-hidden rounded-full bg-disiplin-input">
                    @if ($totalKasus > 0)
                        @if ($statKasus['baru'] > 0)
                            <div class="bg-status-bahaya-aksen" style="width: {{ $persenBaru }}%" title="Baru: {{ $statKasus['baru'] }}"></div>
                        @endif
                        @if ($statKasus['diproses'] > 0)
                            <div class="bg-emas" style="width: {{ $persenDiproses }}%" title="Diproses: {{ $statKasus['diproses'] }}"></div>
                        @endif
                        @if ($statKasus['selesai'] > 0)
                            <div class="bg-disiplin-aksi" style="width: {{ $persenSelesai }}%" title="Selesai: {{ $statKasus['selesai'] }}"></div>
                        @endif
                    @endif
                </div>

                <div class="mt-3.5 grid grid-cols-3 gap-2">
                    <div class="rounded-lg bg-disiplin-input px-3 py-2.5">
                        <div class="flex items-center gap-1.5 text-xs text-disiplin-subteks">
                            <span class="h-2 w-2 rounded-full bg-status-bahaya-aksen"></span>
                            <span>Baru</span>
                        </div>
                        <p class="mt-1 font-mono text-lg {{ $statKasus['baru'] > 0 ? 'font-extrabold text-disiplin-teks' : 'font-medium text-slate-400' }}">
                            {{ $statKasus['baru'] }}
                        </p>
                    </div>
                    <div class="rounded-lg bg-disiplin-input px-3 py-2.5">
                        <div class="flex items-center gap-1.5 text-xs text-disiplin-subteks">
                            <span class="h-2 w-2 rounded-full bg-emas"></span>
                            <span>Diproses</span>
                        </div>
                        <p class="mt-1 font-mono text-lg {{ $statKasus['diproses'] > 0 ? 'font-extrabold text-emas-teks' : 'font-medium text-slate-400' }}">
                            {{ $statKasus['diproses'] }}
                        </p>
                    </div>
                    <div class="rounded-lg bg-disiplin-input px-3 py-2.5">
                        <div class="flex items-center gap-1.5 text-xs text-disiplin-subteks">
                            <span class="h-2 w-2 rounded-full bg-disiplin-aksi"></span>
                            <span>Selesai</span>
                        </div>
                        <p class="mt-1 font-mono text-lg {{ $statKasus['selesai'] > 0 ? 'font-extrabold text-disiplin-aksi' : 'font-medium text-slate-400' }}">
                            {{ $statKasus['selesai'] }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3 text-xs text-disiplin-subteks">
                <span>Ringan: <strong class="font-mono {{ $statKasus['ringan'] > 0 ? 'text-disiplin-teks' : 'font-normal text-slate-400' }}">{{ $statKasus['ringan'] }}</strong></span>
                <span>Sedang: <strong class="font-mono {{ $statKasus['sedang'] > 0 ? 'text-emas-teks' : 'font-normal text-slate-400' }}">{{ $statKasus['sedang'] }}</strong></span>
                <span>Berat: <strong class="font-mono {{ $statKasus['berat'] > 0 ? 'text-orange-700' : 'font-normal text-slate-400' }}">{{ $statKasus['berat'] }}</strong></span>
                <span>DO: <strong class="font-mono {{ $statKasus['do'] > 0 ? 'text-status-bahaya-aksen' : 'font-normal text-slate-400' }}">{{ $statKasus['do'] }}</strong></span>
            </div>
        </div>

        {{-- Kartu Kanan: Progres Surat Peringatan & Panggilan Ortu --}}
        <div class="rounded-xl border border-disiplin-garis bg-white p-5 shadow-xs">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3.5">
                <div>
                    <h3 class="text-sm font-bold text-disiplin-teks">Progres SP &amp; Panggilan Orang Tua</h3>
                    <p class="text-xs text-disiplin-subteks">Status dokumen surat peringatan dan kehadiran wali</p>
                </div>
                <span class="rounded-lg bg-status-peringatan-bg px-2.5 py-1 font-mono text-xs font-bold text-status-peringatan-teks">
                    {{ $statSp['total'] }} SP Terbit
                </span>
            </div>

            <div class="mt-4 space-y-2.5 text-xs">
                <div class="flex items-center justify-between rounded-lg bg-disiplin-input px-3.5 py-2.5">
                    <div>
                        <p class="font-semibold text-disiplin-teks">Distribusi Tingkat SP</p>
                        <p class="text-[11px] text-disiplin-subteks">
                            Jalur Alfa: {{ $statSp['jalur_alfa'] }} &bull; Jalur Poin: {{ $statSp['jalur_poin'] }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2 font-mono">
                        <span class="rounded-md bg-white px-2 py-0.5 {{ $statSp['sp1'] > 0 ? 'font-bold text-disiplin-aksi' : 'text-slate-400' }}">SP1: {{ $statSp['sp1'] }}</span>
                        <span class="rounded-md bg-white px-2 py-0.5 {{ $statSp['sp2'] > 0 ? 'font-bold text-emas-teks' : 'text-slate-400' }}">SP2: {{ $statSp['sp2'] }}</span>
                        <span class="rounded-md bg-white px-2 py-0.5 {{ $statSp['sp3'] > 0 ? 'font-bold text-status-bahaya-teks' : 'text-slate-400' }}">SP3: {{ $statSp['sp3'] }}</span>
                    </div>
                </div>

                <div class="flex items-center justify-between rounded-lg bg-disiplin-input px-3.5 py-2.5">
                    <div>
                        <p class="font-semibold text-disiplin-teks">Status Penyerahan SP</p>
                        <p class="text-[11px] text-disiplin-subteks">
                            Diserahkan: {{ $statSp['diserahkan'] }} &bull; Selesai TTD: {{ $statSp['ditandatangani'] }}
                        </p>
                    </div>
                    <span class="rounded-full px-2.5 py-1 font-mono font-bold {{ $statSp['diterbitkan'] > 0 ? 'bg-status-peringatan-bg text-status-peringatan-teks' : 'bg-white text-slate-400' }}">
                        {{ $statSp['diterbitkan'] }} Belum Diserahkan
                    </span>
                </div>

                <div class="flex items-center justify-between rounded-lg bg-disiplin-input px-3.5 py-2.5">
                    <div>
                        <p class="font-semibold text-disiplin-teks">Panggilan Orang Tua &amp; Antrean SP</p>
                        <p class="text-[11px] text-disiplin-subteks">
                            Hadir: {{ $statPanggilan['hadir'] }} &bull; Menunggu/Ulang: {{ $totalPanggilanTertunda }}
                        </p>
                    </div>
                    <div class="flex items-center gap-1.5 font-mono">
                        <span class="rounded-full px-2.5 py-1 font-bold {{ $statPanggilan['total'] > 0 ? 'bg-status-info-bg text-status-info-teks' : 'bg-white text-slate-400' }}">
                            {{ $statPanggilan['total'] }} Panggilan
                        </span>
                        @if ($totalAntreanSp > 0)
                            <span class="rounded-full bg-status-bahaya-bg px-2.5 py-1 font-bold text-status-bahaya-teks">
                                {{ $totalAntreanSp }} Antrean
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Konten Kontekstual: Kepala Sekolah --}}
    @if ($peranKode === 'kepala_sekolah' && $analitikEksekutif !== null)
        @php
            $trenBulanan = $analitikEksekutif['tren_bulanan'];
            $maksAlfaBulan = max(1, collect($trenBulanan)->max('alfa') ?? 1);
            $maksKasusBulan = max(1, collect($trenBulanan)->max('kasus') ?? 1);
        @endphp

        <div class="grid gap-6 xl:grid-cols-2">
            {{-- Grafik Tren Bulanan --}}
            <div class="rounded-xl border border-disiplin-garis bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="border-l-4 border-emas pl-3">
                        <h3 class="text-sm font-bold text-disiplin-teks">Tren Bulanan Ketidakhadiran &amp; Kasus</h3>
                        <p class="text-xs text-disiplin-subteks">Perbandingan total Alfa mapel dan kasus pelanggaran tiap bulan</p>
                    </div>
                    <div class="flex items-center gap-3 text-xs">
                        <span class="inline-flex items-center gap-1.5 font-medium text-disiplin-subteks">
                            <span class="h-2.5 w-2.5 rounded-xs bg-disiplin-aksi"></span> Alfa
                        </span>
                        <span class="inline-flex items-center gap-1.5 font-medium text-disiplin-subteks">
                            <span class="h-2.5 w-2.5 rounded-xs bg-emas"></span> Kasus
                        </span>
                    </div>
                </div>

                <div class="mt-4 space-y-3">
                    @foreach ($trenBulanan as $itemBulan)
                        @php
                            $lebarAlfa = round(($itemBulan['alfa'] / $maksAlfaBulan) * 100);
                            $lebarKasus = round(($itemBulan['kasus'] / $maksKasusBulan) * 100);
                        @endphp
                        <div class="flex items-center gap-3 text-xs">
                            <div class="w-10 shrink-0 font-bold text-disiplin-teks">{{ $itemBulan['label'] }}</div>
                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="h-2.5 w-full overflow-hidden rounded-full bg-disiplin-input">
                                    <div class="h-full rounded-full bg-disiplin-aksi" style="width: {{ $itemBulan['alfa'] > 0 ? max(6, $lebarAlfa) : 0 }}%"></div>
                                </div>
                                <div class="h-2.5 w-full overflow-hidden rounded-full bg-disiplin-input">
                                    <div class="h-full rounded-full bg-emas" style="width: {{ $itemBulan['kasus'] > 0 ? max(6, $lebarKasus) : 0 }}%"></div>
                                </div>
                            </div>
                            <div class="shrink-0 text-right font-mono whitespace-nowrap text-disiplin-subteks">
                                <span class="font-semibold text-disiplin-aksi">{{ $itemBulan['alfa'] }} A</span> &bull;
                                <span class="font-semibold text-emas-teks">{{ $itemBulan['kasus'] }} Kasus</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Tren Pelanggaran per Kategori & Pasal Terbanyak --}}
            <div class="rounded-xl border border-disiplin-garis bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div class="border-l-4 border-emas pl-3">
                        <h3 class="text-sm font-bold text-disiplin-teks">Tren Pelanggaran per Kategori &amp; Pasal</h3>
                        <p class="text-xs text-disiplin-subteks">Pasal tata tertib paling sering dilanggar pada periode terpilih</p>
                    </div>
                    <span class="font-mono text-xs font-semibold text-disiplin-subteks">
                        Top {{ $analitikEksekutif['tren_pasal']->count() }} Pasal
                    </span>
                </div>

                @if ($analitikEksekutif['tren_pasal']->isNotEmpty())
                    <div class="mt-4 divide-y divide-slate-100">
                        @foreach ($analitikEksekutif['tren_pasal'] as $pasal)
                            @php
                                $warnaKriteria = match ($pasal->kriteria) {
                                    'do' => 'merah',
                                    'berat' => 'oranye',
                                    'sedang' => 'kuning',
                                    default => 'hijau',
                                };
                            @endphp
                            <div class="flex items-center justify-between gap-3 py-2.5 text-xs">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <span class="rounded bg-disiplin-aksi px-1.5 py-0.5 font-mono text-[11px] font-bold text-emas-muda">{{ $pasal->kode }}</span>
                                        <p class="truncate font-semibold text-disiplin-teks">{{ $pasal->nama_jenis }}</p>
                                    </div>
                                    <p class="mt-0.5 text-disiplin-subteks">
                                        Bobot {{ $pasal->bobot_poin }} poin &bull; {{ $pasal->jumlah_pelaku }} siswa terlibat
                                    </p>
                                </div>
                                <div class="flex shrink-0 items-center gap-2">
                                    <x-admin.badge :warna="$warnaKriteria">{{ strtoupper($pasal->kriteria) }}</x-admin.badge>
                                    <span class="rounded-lg bg-disiplin-input px-2.5 py-1 font-mono font-bold text-disiplin-teks">{{ $pasal->jumlah_kasus }}x</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="py-10 text-center text-xs text-disiplin-subteks">Belum ada data pelanggaran pasal tata tertib pada periode ini.</p>
                @endif
            </div>
        </div>

        {{-- Rekap Kedisiplinan Sekolah Lintas Kelas --}}
        <div class="rounded-xl border border-disiplin-garis bg-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-disiplin-garis/70 px-5 py-4">
                <div class="border-l-4 border-emas pl-3">
                    <h3 class="text-sm font-bold text-disiplin-teks">Rekap Kedisiplinan Sekolah Lintas Kelas</h3>
                    <p class="text-xs text-disiplin-subteks">Perbandingan kehadiran per mapel, jumlah kasus, poin kritis, dan penerbitan SP antar rombongan belajar</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @if (\Illuminate\Support\Facades\Route::has('kepala-sekolah.kepatuhan.index'))
                        <x-admin.button :href="route('kepala-sekolah.kepatuhan.index', ['semester_id' => $semesterAktif?->id])" variant="secondary" size="sm">
                            Audit Kepatuhan Guru
                        </x-admin.button>
                    @endif
                    @if (\Illuminate\Support\Facades\Route::has('kepala-sekolah.persetujuan-sp.index'))
                        <x-admin.button :href="route('kepala-sekolah.persetujuan-sp.index')" variant="emas" size="sm">
                            Persetujuan SP Lanjut
                        </x-admin.button>
                    @endif
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-disiplin-garis/60 text-sm">
                    <thead class="bg-disiplin-gelap text-left text-xs font-semibold tracking-wider text-white uppercase">
                        <tr>
                            <th class="px-5 py-3">Kelas</th>
                            <th class="px-4 py-3">Wali Kelas</th>
                            <th class="px-4 py-3 text-center">Siswa</th>
                            <th class="px-4 py-3 text-center">Rata-Rata Hadir</th>
                            <th class="px-4 py-3 text-center">Total Alfa Mapel</th>
                            <th class="px-4 py-3 text-center">Siswa &lt; {{ $batasHadirMin }}%</th>
                            <th class="px-4 py-3 text-center">Kasus</th>
                            <th class="px-4 py-3 text-center">Poin &ge; 75</th>
                            <th class="px-5 py-3 text-center">SP Terbit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($analitikEksekutif['rekap_lintas_kelas'] as $rk)
                            <tr class="hover:bg-disiplin-input/60">
                                <td class="px-5 py-3 font-bold text-disiplin-teks">Kelas {{ $rk['nama_kelas'] }}</td>
                                <td class="px-4 py-3 text-xs text-disiplin-subteks">{{ $rk['wali_kelas'] }}</td>
                                <td class="px-4 py-3 text-center font-mono font-semibold text-disiplin-teks">{{ $rk['jumlah_siswa'] }}</td>
                                <td class="px-4 py-3 text-center">
                                    <x-admin.badge :warna="$rk['rata_hadir'] < $batasHadirMin ? 'merah' : 'hijau'">
                                        {{ number_format($rk['rata_hadir'], 1) }}%
                                    </x-admin.badge>
                                </td>
                                <td class="px-4 py-3 text-center font-mono font-semibold {{ $rk['total_alfa'] > 0 ? 'text-status-bahaya-aksen' : 'text-slate-400' }}">
                                    {{ $rk['total_alfa'] }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if ($rk['siswa_hadir_rendah'] > 0)
                                        <x-admin.badge warna="oranye">{{ $rk['siswa_hadir_rendah'] }} Siswa</x-admin.badge>
                                    @else
                                        <span class="font-mono text-xs text-slate-400">0</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-center font-mono font-semibold {{ $rk['jumlah_kasus'] > 0 ? 'text-disiplin-teks' : 'text-slate-400' }}">
                                    {{ $rk['jumlah_kasus'] }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    @if ($rk['siswa_poin_tinggi'] > 0)
                                        <x-admin.badge warna="merah">{{ $rk['siswa_poin_tinggi'] }} Siswa</x-admin.badge>
                                    @else
                                        <span class="font-mono text-xs text-slate-400">0</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-center font-mono font-bold {{ $rk['jumlah_sp'] > 0 ? 'text-disiplin-aksi' : 'text-slate-400' }}">
                                    {{ $rk['jumlah_sp'] }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-5 py-8 text-center text-xs text-disiplin-subteks">
                                    Belum ada data rombongan belajar aktif pada tahun ajaran terpilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Pemantauan Status SP & Surat Panggilan Terbaru --}}
        <div class="grid gap-6 xl:grid-cols-2">
            <div class="rounded-xl border border-disiplin-garis bg-white shadow-xs">
                <div class="border-b border-disiplin-garis/70 px-5 py-4">
                    <h3 class="text-sm font-bold text-disiplin-teks">Penerbitan Surat Peringatan (SP) Terbaru</h3>
                    <p class="text-xs text-disiplin-subteks">Status pengesahan dan penyampaian SP lintas kelas</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-disiplin-garis/60 text-sm">
                        <thead class="bg-disiplin-input text-left text-xs font-semibold text-disiplin-subteks uppercase">
                            <tr>
                                <th class="px-5 py-2.5">Nomor &amp; Tanggal</th>
                                <th class="px-4 py-2.5">Siswa</th>
                                <th class="px-4 py-2.5">Jalur / Tingkat</th>
                                <th class="px-5 py-2.5 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($analitikEksekutif['sp_terbaru'] as $spItem)
                                <tr class="hover:bg-disiplin-input/50">
                                    <td class="px-5 py-2.5 text-xs">
                                        <p class="font-mono font-semibold text-disiplin-teks">{{ $spItem->nomor_surat }}</p>
                                        <p class="text-disiplin-subteks">{{ $spItem->tanggal_terbit?->format('d/m/Y') }}</p>
                                    </td>
                                    <td class="px-4 py-2.5 text-xs">
                                        <p class="font-semibold text-disiplin-teks">{{ $spItem->siswa?->nama_siswa ?? '-' }}</p>
                                        <p class="text-disiplin-subteks">Kelas {{ $spItem->kelas?->nama_kelas ?? '-' }}</p>
                                    </td>
                                    <td class="px-4 py-2.5 text-xs">
                                        <span class="font-semibold text-disiplin-aksi">SP {{ $spItem->tingkat_sp ?? '-' }}</span>
                                        <span class="text-disiplin-subteks">({{ strtoupper($spItem->jalur) }})</span>
                                    </td>
                                    <td class="px-5 py-2.5 text-right">
                                        <x-admin.badge :warna="$spItem->warnaBadgeStatus()">{{ $spItem->labelStatus() }}</x-admin.badge>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-6 text-center text-xs text-disiplin-subteks">
                                        Belum ada Surat Peringatan diterbitkan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-xl border border-disiplin-garis bg-white shadow-xs">
                <div class="border-b border-disiplin-garis/70 px-5 py-4">
                    <h3 class="text-sm font-bold text-disiplin-teks">Surat Panggilan Orang Tua Terbaru</h3>
                    <p class="text-xs text-disiplin-subteks">Pemantauan jadwal pertemuan dan kehadiran orang tua/wali</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-disiplin-garis/60 text-sm">
                        <thead class="bg-disiplin-input text-left text-xs font-semibold text-disiplin-subteks uppercase">
                            <tr>
                                <th class="px-5 py-2.5">Nomor Surat</th>
                                <th class="px-4 py-2.5">Siswa</th>
                                <th class="px-4 py-2.5">Jadwal Pertemuan</th>
                                <th class="px-5 py-2.5 text-right">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($analitikEksekutif['panggilan_terbaru'] as $pgItem)
                                <tr class="hover:bg-disiplin-input/50">
                                    <td class="px-5 py-2.5 font-mono text-xs font-semibold text-disiplin-teks">{{ $pgItem->nomor_surat }}</td>
                                    <td class="px-4 py-2.5 text-xs">
                                        <p class="font-semibold text-disiplin-teks">{{ $pgItem->siswa?->nama_siswa ?? '-' }}</p>
                                        <p class="text-disiplin-subteks">Kelas {{ $pgItem->kelas?->nama_kelas ?? '-' }}</p>
                                    </td>
                                    <td class="px-4 py-2.5 font-mono text-xs text-disiplin-subteks">
                                        {{ $pgItem->tanggal_pertemuan?->format('d/m/Y') }} &bull; {{ $pgItem->jam_pertemuan }}
                                    </td>
                                    <td class="px-5 py-2.5 text-right">
                                        <x-admin.badge :warna="$pgItem->warnaBadgeStatus()">{{ $pgItem->labelStatus() }}</x-admin.badge>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-6 text-center text-xs text-disiplin-subteks">
                                        Belum ada Surat Panggilan Orang Tua diterbitkan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- Konten Kontekstual: Guru Mapel --}}
    @if ($peranKode === 'guru_mapel')
        <div class="rounded-xl border border-disiplin-garis bg-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-disiplin-garis/70 px-5 py-4">
                <div>
                    <h3 class="text-sm font-bold text-disiplin-teks">Daftar Penugasan Mengajar Semester Aktif</h3>
                    <p class="text-xs text-disiplin-subteks">Kelas dan mata pelajaran yang terhubung dengan akun guru Anda</p>
                </div>
                <div class="flex gap-2">
                    <x-admin.button :href="route('guru-mapel.absensi.index')" size="sm">Input Absensi</x-admin.button>
                    <x-admin.button :href="route('guru-mapel.rekap.matriks')" variant="secondary" size="sm">Matriks Bulanan</x-admin.button>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-disiplin-garis/60 text-sm">
                    <thead class="bg-disiplin-input text-left text-xs font-semibold tracking-wider text-disiplin-subteks uppercase">
                        <tr>
                            <th class="px-5 py-3">Kelas</th>
                            <th class="px-5 py-3">Mata Pelajaran</th>
                            <th class="px-5 py-3">Beban Jam</th>
                            <th class="px-5 py-3">Pertemuan Tercatat</th>
                            <th class="px-5 py-3 text-right">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @forelse ($daftarPengampu as $pengampu)
                            <tr class="hover:bg-disiplin-input/50">
                                <td class="px-5 py-3.5 font-semibold text-disiplin-teks">{{ $pengampu->kelas?->nama_kelas ?? '-' }}</td>
                                <td class="px-5 py-3.5 text-disiplin-teks">
                                    <span class="font-medium">{{ $pengampu->mapel?->nama_mapel ?? '-' }}</span>
                                    <span class="ml-1.5 rounded bg-disiplin-input px-1.5 py-0.5 font-mono text-[11px] text-disiplin-subteks">{{ $pengampu->mapel?->kode_mapel }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-disiplin-subteks">{{ $pengampu->jam_per_minggu }} JP / Minggu</td>
                                <td class="px-5 py-3.5">
                                    <span class="inline-flex items-center rounded-full bg-status-info-bg px-2.5 py-0.5 font-mono text-xs font-semibold text-status-info-teks">
                                        {{ $pengampu->pertemuan_count }} Pertemuan
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right">
                                    <a href="{{ route('guru-mapel.absensi.create', $pengampu) }}" class="text-xs font-semibold text-disiplin-aksi hover:underline">+ Sesi Baru</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-8 text-center text-xs text-disiplin-subteks">
                                    Belum ada penugasan pengampu mata pelajaran pada semester aktif.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- Konten Kontekstual: Wali Kelas --}}
    @if ($peranKode === 'wali_kelas')
        <div class="rounded-xl border border-disiplin-garis bg-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-disiplin-garis/70 px-5 py-4">
                <div>
                    <h3 class="text-sm font-bold text-disiplin-teks">Rombongan Belajar Kelas Binaan</h3>
                    <p class="text-xs text-disiplin-subteks">Daftar kelas yang berada di bawah tanggung jawab perwalian Anda</p>
                </div>
                <div class="flex gap-2">
                    <x-admin.button :href="route('wali-kelas.monitoring.index')" variant="secondary" size="sm">Monitoring Mapel</x-admin.button>
                    <x-admin.button :href="route('wali-kelas.monitoring-poin.index')" size="sm">Monitoring Poin</x-admin.button>
                </div>
            </div>
            <div class="p-5">
                @if ($kelasBinaan->isNotEmpty())
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($kelasBinaan as $kelas)
                            <div class="rounded-xl border border-disiplin-garis bg-disiplin-input p-4">
                                <div class="flex items-center justify-between">
                                    <span class="rounded-lg bg-disiplin-aksi px-2.5 py-1 text-xs font-bold text-emas-muda">
                                        Kelas {{ $kelas->nama_kelas }}
                                    </span>
                                    <span class="text-xs font-medium text-disiplin-subteks">Tingkat {{ $kelas->tingkat }}</span>
                                </div>
                                <p class="mt-3 font-mono text-lg font-bold text-disiplin-teks">{{ $kelas->siswa_aktif_count }} Siswa Aktif</p>
                                <p class="mt-0.5 text-xs text-disiplin-subteks">Tahun Ajaran {{ $kelas->tahun_ajaran }}</p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-center text-xs text-disiplin-subteks">Akun Anda belum ditugaskan sebagai Wali Kelas pada tahun ajaran berjalan.</p>
                @endif
            </div>
        </div>
    @endif
@endsection