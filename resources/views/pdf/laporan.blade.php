<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judulLaporan }} - {{ $pengaturan->nama_sekolah ?: 'SMP Negeri 2 Sungai Apit' }}</title>
    <style>
        @page {
            margin: 1.5cm 1.8cm 1.5cm 1.8cm;
        }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 10pt;
            line-height: 1.35;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        table {
            border-collapse: collapse;
            width: 100%;
        }
        .kop-table {
            width: 100%;
            margin-bottom: 4px;
        }
        .kop-logo-cell {
            width: 72px;
            vertical-align: middle;
            text-align: center;
        }
        .kop-logo {
            width: 60px;
            height: auto;
        }
        .kop-text-cell {
            text-align: center;
            vertical-align: middle;
            padding: 0 6px;
        }
        .kop-instansi {
            font-size: 12.5pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            line-height: 1.2;
        }
        .kop-dinas {
            font-size: 12.5pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            line-height: 1.2;
        }
        .kop-sekolah {
            font-size: 15pt;
            font-weight: bold;
            letter-spacing: 0.6px;
            line-height: 1.25;
            margin-top: 1px;
        }
        .kop-alamat {
            font-size: 9pt;
            line-height: 1.25;
            margin-top: 2px;
        }
        .kop-kontak {
            font-size: 8.5pt;
            line-height: 1.25;
        }
        .kop-garis-tebal {
            border-bottom: 3px solid #000000;
            margin-top: 4px;
        }
        .kop-garis-tipis {
            border-bottom: 1px solid #000000;
            margin-top: 2px;
            margin-bottom: 12px;
        }
        .judul-laporan {
            text-align: center;
            margin-bottom: 10px;
        }
        .judul-laporan h1 {
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
            margin: 0;
        }
        .meta-box {
            margin-bottom: 10px;
            font-size: 9.5pt;
        }
        .meta-box td {
            padding: 1px 4px;
        }
        .tabel-data th {
            background-color: #0F5132;
            color: #FFFFFF;
            border: 1px solid #0F5132;
            border-bottom: 2px solid #D4AF37;
            padding: 5px 6px;
            font-size: 9pt;
            text-align: left;
        }
        .tabel-data td {
            border: 1px solid #888888;
            padding: 4px 6px;
            font-size: 9pt;
            vertical-align: top;
        }
        .text-center {
            text-align: center !important;
        }
        .text-right {
            text-align: right !important;
        }
        .subjudul-seksi {
            font-size: 10.5pt;
            font-weight: bold;
            color: #0F5132;
            margin: 12px 0 5px 0;
        }
        .tabel-ttd {
            width: 100%;
            margin-top: 20px;
            page-break-inside: avoid;
        }
        .ruang-ttd {
            height: 56px;
        }
        .nama-pejabat {
            font-weight: bold;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    @php
        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $sekarang = now();
        $tanggalCetakIndo = $sekarang->day.' '.($namaBulan[(int) $sekarang->month] ?? '').' '.$sekarang->year;
        $kotaSurat = $pengaturan->kota_surat ?: 'Sungai Apit';
        $namaSekolahFormal = $pengaturan->nama_sekolah ?: 'SMP Negeri 2 Sungai Apit';
        $namaKepsek = $pengaturan->nama_kepala_sekolah ?: '........................................';
        $nipKepsek = $pengaturan->nip_kepala_sekolah ?: '-';
    @endphp

    @include('pdf.partials.kop-surat', ['pengaturan' => $pengaturan])

    <div class="judul-laporan">
        <h1>{{ $judulLaporan }}</h1>
    </div>

    <table class="meta-box">
        <tr>
            <td style="width: 18%;"><strong>Semester / T.A.</strong></td>
            <td style="width: 2%;">:</td>
            <td style="width: 32%;">{{ $metaFilter['semester_label'] }}</td>
            <td style="width: 18%;"><strong>Cakupan Kelas</strong></td>
            <td style="width: 2%;">:</td>
            <td style="width: 28%;">{{ $metaFilter['kelas_label'] }}</td>
        </tr>
        <tr>
            <td><strong>Rentang Tanggal</strong></td>
            <td>:</td>
            <td>{{ $metaFilter['rentang_label'] }}</td>
            <td><strong>Tanggal Cetak</strong></td>
            <td>:</td>
            <td>{{ $tanggalCetakIndo }}</td>
        </tr>
    </table>

    @if ($jenis === 'absensi_mapel')
        <table class="tabel-data">
            <thead>
                <tr>
                    <th class="text-center" style="width: 28px;">No.</th>
                    <th style="width: 48px;">Kelas</th>
                    <th style="width: 72px;">NIS</th>
                    <th>Nama Siswa</th>
                    <th class="text-center" style="width: 26px;">L/P</th>
                    <th>Mata Pelajaran</th>
                    <th>Guru Pengampu</th>
                    <th class="text-center" style="width: 36px;">Sesi</th>
                    <th class="text-center" style="width: 36px;">Hadir</th>
                    <th class="text-center" style="width: 28px;">S</th>
                    <th class="text-center" style="width: 28px;">I</th>
                    <th class="text-center" style="width: 28px;">A</th>
                    <th class="text-right" style="width: 52px;">% Hadir</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataAbsensi as $idx => $row)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $row->nama_kelas }}</td>
                        <td>{{ $row->nis }}</td>
                        <td>{{ $row->nama_siswa }}</td>
                        <td class="text-center">{{ $row->jenis_kelamin }}</td>
                        <td>{{ $row->nama_mapel }}</td>
                        <td>{{ $row->nama_guru }}</td>
                        <td class="text-center">{{ $row->total_pertemuan }}</td>
                        <td class="text-center">{{ $row->total_hadir }}</td>
                        <td class="text-center">{{ $row->total_sakit }}</td>
                        <td class="text-center">{{ $row->total_izin }}</td>
                        <td class="text-center"><strong>{{ $row->total_alfa }}</strong></td>
                        <td class="text-right">{{ number_format((float) $row->persentase_hadir, 1) }}%</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="13" class="text-center">Tidak ada data rekap absensi per mata pelajaran pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @elseif ($jenis === 'poin_tahunan')
        <table class="tabel-data">
            <thead>
                <tr>
                    <th class="text-center" style="width: 28px;">No.</th>
                    <th style="width: 48px;">Kelas</th>
                    <th style="width: 78px;">NIS</th>
                    <th>Nama Peserta Didik</th>
                    <th class="text-center" style="width: 28px;">L/P</th>
                    <th class="text-center" style="width: 54px;">Kasus</th>
                    <th class="text-center" style="width: 68px;">Total Poin</th>
                    <th class="text-center" style="width: 56px;">Sisa Poin</th>
                    <th style="width: 110px;">Status Kedisiplinan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataPoin as $idx => $row)
                    @php
                        $labelStatus = match ($row->kategori_status) {
                            'kritis' => 'Kritis (>= 100 Poin)',
                            'sp1' => 'SP 1 (75 - 99 Poin)',
                            'perhatian' => 'Perhatian (30 - 74)',
                            default => 'Aman (< 30 Poin)',
                        };
                    @endphp
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $row->nama_kelas }}</td>
                        <td>{{ $row->nis }}</td>
                        <td>{{ $row->nama_siswa }}</td>
                        <td class="text-center">{{ $row->jenis_kelamin }}</td>
                        <td class="text-center">{{ $row->jumlah_kasus }}</td>
                        <td class="text-center"><strong>{{ $row->total_poin }}</strong> / {{ $row->batas_poin_maksimal }}</td>
                        <td class="text-center">{{ $row->sisa_poin }}</td>
                        <td>{{ $labelStatus }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="text-center">Tidak ada data poin pelanggaran tahunan siswa pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @else
        <div class="subjudul-seksi">A. Rekapitulasi Penerbitan Surat Peringatan (SP)</div>
        <table class="tabel-data">
            <thead>
                <tr>
                    <th class="text-center" style="width: 26px;">No.</th>
                    <th style="width: 118px;">Nomor Surat</th>
                    <th class="text-center" style="width: 64px;">Tanggal</th>
                    <th>Nama Siswa &amp; NIS</th>
                    <th style="width: 44px;">Kelas</th>
                    <th style="width: 64px;">Tingkat</th>
                    <th>Dasar Penerbitan</th>
                    <th style="width: 90px;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataSpPanggilan['sp'] as $idx => $sp)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $sp->nomor_surat }}</td>
                        <td class="text-center">{{ $sp->tanggal_terbit?->format('d/m/Y') }}</td>
                        <td>{{ $sp->siswa?->nama_siswa ?? '-' }} ({{ $sp->siswa?->nis ?? '-' }})</td>
                        <td>{{ $sp->kelas?->nama_kelas ?? '-' }}</td>
                        <td>{{ $sp->tingkat_sp ? 'SP '.$sp->tingkat_sp : 'Peringatan' }} ({{ strtoupper($sp->jalur) }})</td>
                        <td>
                            @if ($sp->jalur === 'alfa')
                                {{ $sp->jumlah_alfa_saat_terbit ?? 0 }} Alfa {{ $sp->mapel ? '- '.$sp->mapel->nama_mapel : '' }}
                            @else
                                {{ $sp->total_poin_saat_terbit ?? 0 }} Poin
                            @endif
                        </td>
                        <td>{{ $sp->labelStatus() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center">Tidak ada dokumen Surat Peringatan pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div class="subjudul-seksi">B. Rekapitulasi Penerbitan Surat Panggilan Orang Tua</div>
        <table class="tabel-data">
            <thead>
                <tr>
                    <th class="text-center" style="width: 26px;">No.</th>
                    <th style="width: 118px;">Nomor Surat</th>
                    <th class="text-center" style="width: 64px;">Tgl. Surat</th>
                    <th>Nama Siswa &amp; NIS</th>
                    <th style="width: 44px;">Kelas</th>
                    <th style="width: 90px;">Jadwal Pertemuan</th>
                    <th>Tempat &amp; Keperluan Umum</th>
                    <th style="width: 82px;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataSpPanggilan['panggilan'] as $idx => $pg)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $pg->nomor_surat }}</td>
                        <td class="text-center">{{ $pg->tanggal_surat?->format('d/m/Y') }}</td>
                        <td>{{ $pg->siswa?->nama_siswa ?? '-' }} ({{ $pg->siswa?->nis ?? '-' }})</td>
                        <td>{{ $pg->kelas?->nama_kelas ?? '-' }}</td>
                        <td>{{ $pg->tanggal_pertemuan?->format('d/m/Y') }}<br>{{ $pg->jam_pertemuan }}</td>
                        <td>{{ $pg->tempat_pertemuan }} — {{ $pg->keperluan_umum }}</td>
                        <td>{{ $pg->labelStatus() }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center">Tidak ada dokumen Surat Panggilan Orang Tua pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    @endif

    <table class="tabel-ttd">
        <tr>
            <td style="width: 60%;"></td>
            <td style="width: 40%; text-align: left;">
                <div>{{ $kotaSurat }}, {{ $tanggalCetakIndo }}</div>
                <div>Mengetahui,</div>
                <div>Kepala {{ $namaSekolahFormal }}</div>
                <div class="ruang-ttd"></div>
                <div class="nama-pejabat">{{ $namaKepsek }}</div>
                <div>NIP. {{ $nipKepsek }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
