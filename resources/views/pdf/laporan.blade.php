<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judulLaporan }} - {{ $pengaturan->nama_sekolah ?: 'SMP Negeri 2 Sungai Apit' }}</title>
    <style>
        /* Pengaturan kertas dan margin halaman (urutan: atas kanan bawah kiri) */
        @page {
            size: {{ $jenis === 'absensi_mapel' ? '330mm 215mm' : '215mm 330mm' }};
            margin: {{ $jenis === 'absensi_mapel' ? '1.2cm 1.5cm 1.5cm 1.5cm' : '1.5cm 2cm 2cm 2.5cm' }};
        }

        @page :first {
            margin-top: {{ $jenis === 'absensi_mapel' ? '1.2cm' : '1.5cm' }};
        }

        /* Huruf dan jarak baris dasar seluruh isi dokumen */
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

        /* Pembungkus judul laporan */
        .judul-laporan {
            text-align: center;
            margin: 0 0 13.5pt 0;
            padding: 0;
        }

        .judul-laporan h1 {
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
            margin: 0;
            padding: 0;
        }

        /* Tabel informasi Semester / T.A., Cakupan Kelas, Rentang Tanggal, dan Tanggal Cetak */
        .meta-box {
            width: 100%;
            table-layout: fixed;
            margin: 0 0 10px 0;
            font-size: 9.5pt;
        }
        .meta-box td {
            padding: 1px 2px;
            vertical-align: top;
        }

        /* Tabel data terkunci 100% mengikuti lebar area margin halaman */
        .tabel-data {
            width: 100%;
            table-layout: fixed;
            border-collapse: collapse;
        }

        .tabel-data thead {
            display: table-header-group;
        }

        .tabel-data tr {
            page-break-inside: avoid;
        }

        .tabel-data th {
            background-color: #FFFFFF;
            color: #000000;
            border: 1px solid #000000;
            border-bottom: 2px solid #000000;
            padding: {{ $jenis === 'absensi_mapel' ? '4.5px 4px' : '4px 3px' }};
            font-size: {{ $jenis === 'absensi_mapel' ? '8.5pt' : '8pt' }};
            font-weight: bold;
            text-align: center !important;
            vertical-align: middle;
            box-sizing: border-box;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .tabel-data td {
            background-color: #FFFFFF;
            color: #000000;
            border: 1px solid #000000;
            padding: {{ $jenis === 'absensi_mapel' ? '4px 4px' : '3.5px 3px' }};
            font-size: {{ $jenis === 'absensi_mapel' ? '8.5pt' : '8pt' }};
            line-height: 1.28;
            vertical-align: top;
            box-sizing: border-box;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }

        .text-center {
            text-align: center !important;
        }
        .text-right {
            text-align: right !important;
        }

        /* Subjudul bagian A & B pada laporan SP dan Surat Panggilan */
        .subjudul-seksi {
            font-size: 10.5pt;
            font-weight: bold;
            color: #000000;
            margin: 12px 0 5px 0;
            page-break-after: avoid;
        }

        /* Tabel pembungkus area tanda tangan */
        .tabel-ttd {
            width: 100%;
            margin-top: 20px;
            page-break-inside: avoid;
        }

        .tabel-ttd td.kolom-ttd {
            width: 100%;
            padding: 0;
            text-align: right;
            vertical-align: top;
        }

        .isi-ttd {
            display: inline-block;
            text-align: left;
            white-space: nowrap;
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

    @include('pdf.partials.kop-surat', ['pengaturan' => $pengaturan, 'landscapeKop' => $jenis === 'absensi_mapel'])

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
                    <th style="width: 3.5%;">No.</th>
                    <th style="width: 6%;">Kelas</th>
                    <th style="width: 8%;">NIS</th>
                    <th style="width: 18.5%;">Nama Siswa</th>
                    <th style="width: 3.5%;">L/P</th>
                    <th style="width: 16%;">Mata Pelajaran</th>
                    <th style="width: 16%;">Guru Pengampu</th>
                    <th style="width: 4.5%;">Sesi</th>
                    <th style="width: 5%;">Hadir</th>
                    <th style="width: 3.5%;">S</th>
                    <th style="width: 3.5%;">I</th>
                    <th style="width: 3.5%;">A</th>
                    <th style="width: 8.5%;">% Hadir</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataAbsensi as $idx => $row)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td class="text-center">{{ $row->nama_kelas }}</td>
                        <td class="text-center">{{ $row->nis }}</td>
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
                    <th style="width: 4%;">No.</th>
                    <th style="width: 7%;">Kelas</th>
                    <th style="width: 10%;">NIS</th>
                    <th style="width: 27%;">Nama Peserta Didik</th>
                    <th style="width: 5%;">L/P</th>
                    <th style="width: 7%;">Kasus</th>
                    <th style="width: 11%;">Total Poin</th>
                    <th style="width: 9%;">Sisa Poin</th>
                    <th style="width: 20%;">Status Kedisiplinan</th>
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
                        <td class="text-center">{{ $row->nama_kelas }}</td>
                        <td class="text-center">{{ $row->nis }}</td>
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
                    <th style="width: 4%;">No.</th>
                    <th style="width: 23%;">Nomor Surat</th>
                    <th style="width: 9.5%;">Tanggal</th>
                    <th style="width: 18.5%;">Nama Siswa &amp; NIS</th>
                    <th style="width: 6%;">Kelas</th>
                    <th style="width: 9.5%;">Tingkat</th>
                    <th style="width: 18.5%;">Dasar Penerbitan</th>
                    <th style="width: 11%;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataSpPanggilan['sp'] as $idx => $sp)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $sp->nomor_surat }}</td>
                        <td class="text-center">{{ $sp->tanggal_terbit?->format('d/m/Y') }}</td>
                        <td>{{ $sp->siswa?->nama_siswa ?? '-' }} ({{ $sp->siswa?->nis ?? '-' }})</td>
                        <td class="text-center">{{ $sp->kelas?->nama_kelas ?? '-' }}</td>
                        <td class="text-center">{{ $sp->tingkat_sp ? 'SP '.$sp->tingkat_sp : 'Peringatan' }} ({{ strtoupper($sp->jalur) }})</td>
                        <td>
                            @if ($sp->jalur === 'alfa')
                                {{ $sp->jumlah_alfa_saat_terbit ?? 0 }} Alfa {{ $sp->mapel ? '- '.$sp->mapel->nama_mapel : '' }}
                            @else
                                {{ $sp->total_poin_saat_terbit ?? 0 }} Poin
                            @endif
                        </td>
                        <td class="text-center">{{ $sp->labelStatus() }}</td>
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
                    <th style="width: 4%;">No.</th>
                    <th style="width: 23%;">Nomor Surat</th>
                    <th style="width: 9.5%;">Tgl. Surat</th>
                    <th style="width: 15.5%;">Nama Siswa &amp; NIS</th>
                    <th style="width: 6%;">Kelas</th>
                    <th style="width: 12%;">Jadwal Pertemuan</th>
                    <th style="width: 20%;">Tempat &amp; Keperluan Umum</th>
                    <th style="width: 10%;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dataSpPanggilan['panggilan'] as $idx => $pg)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $pg->nomor_surat }}</td>
                        <td class="text-center">{{ $pg->tanggal_surat?->format('d/m/Y') }}</td>
                        <td>{{ $pg->siswa?->nama_siswa ?? '-' }} ({{ $pg->siswa?->nis ?? '-' }})</td>
                        <td class="text-center">{{ $pg->kelas?->nama_kelas ?? '-' }}</td>
                        <td>{{ $pg->tanggal_pertemuan?->format('d/m/Y') }}<br>{{ $pg->jam_pertemuan }}</td>
                        <td>{{ $pg->tempat_pertemuan }} — {{ $pg->keperluan_umum }}</td>
                        <td class="text-center">{{ $pg->labelStatus() }}</td>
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
            <td class="kolom-ttd">
                <div class="isi-ttd">
                    <div>{{ $kotaSurat }}, {{ $tanggalCetakIndo }}</div>
                    <div>Mengetahui,</div>
                    <div>Kepala {{ $namaSekolahFormal }}</div>
                    <div class="ruang-ttd"></div>
                    <div class="nama-pejabat">{{ $namaKepsek }}</div>
                    <div>NIP. {{ $nipKepsek }}</div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>