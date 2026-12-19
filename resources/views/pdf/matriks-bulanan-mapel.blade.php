<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Matriks Ketidakhadiran Bulanan - {{ $pengaturan->nama_sekolah ?: 'SMP Negeri 2 Sungai Apit' }}</title>
    <style>
        /* Pengaturan kertas F4 Landscape dan margin halaman (urutan: atas kanan bawah kiri) */
        @page {
            size: 330mm 215mm;
            margin: 1.2cm 1.5cm 1.5cm 1.5cm;
        }

        @page :first {
            margin-top: 1.2cm;
        }

        /* Huruf dan jarak baris dasar seluruh isi dokumen */
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 10pt;
            /* 1 spasi = 10pt x 1.35 = 13.5pt (sekitar 4.8mm) */
            line-height: 1.35;
            color: #000000;
            margin: 0;
            padding: 0;
        }

        /* Menyatukan garis antar sel tabel agar tidak dobel */
        table {
            border-collapse: collapse;
            width: 100%;
        }

        /* Pembungkus gambar kop surat */
        .kop-foto-wrapper {
            width: 100%;
            text-align: center;
            /* Jarak bawah kop surat ke judul = 13.5pt (1 spasi); atas/kanan/kiri = 0 */
            margin: 0 0 13.5pt 0;
            padding: 0;
        }

        /* Ukuran dan posisi gambar kop surat */
        .kop-foto-img {
            width: 18cm;
            height: auto;
            display: block;
            /* Posisi tengah horizontal; jika file gambar punya ruang putih bawaan di tepi atas/bawah,
               bisa diganti misalnya: margin: -0.3cm auto -0.2cm auto; */
            margin: 0 auto;
        }

        /* Pembungkus judul laporan */
        .judul-laporan {
            text-align: center;
            /* Atas 0 agar tidak menambah jarak dari kop surat; bawah 13.5pt (1 spasi) ke blok informasi */
            margin: 0 0 13.5pt 0;
            padding: 0;
        }

        /* Teks judul utama laporan */
        .judul-laporan h1 {
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            text-decoration: underline;
            /* Hilangkan margin bawaan tag h1 agar jarak tetap tepat 13.5pt */
            margin: 0;
            padding: 0;
        }

        /* Tabel informasi Mata Pelajaran, Semester / T.A., Kelas, Guru Pengampu, dan Tanggal Cetak */
        .meta-box {
            /* Atas 0 agar jarak dari judul mengikuti margin bawah .judul-laporan; bawah 10px ke tabel data */
            margin: 0 0 10px 0;
            font-size: 9.5pt;
        }
        .meta-box td {
            /* Ruang dalam tiap sel metadata (atas-bawah 1px, kiri-kanan 4px) */
            padding: 1px 4px;
        }

        /* Baris judul kolom (header) tabel data — format hitam putih, semua rata tengah */
        .tabel-data th {
            background-color: #FFFFFF; /* Ganti mis. #E5E7EB jika ingin latar abu-abu muda */
            color: #000000;
            border: 1px solid #000000;
            padding: 4px 3px;
            font-size: 8.5pt;
            font-weight: bold;
            text-align: center !important;
            vertical-align: middle;
        }

        /* Baris sub-header S, I, A */
        .tabel-data thead tr.baris-sub-header th {
            border-bottom: 2px solid #000000; /* Garis bawah header sedikit lebih tebal */
            font-size: 8pt;
            padding: 3px 2px;
        }

        /* Baris isi tabel data — format hitam putih */
        .tabel-data td {
            background-color: #FFFFFF;
            color: #000000;
            border: 1px solid #000000;
            padding: 3.5px 3px;
            font-size: 8.5pt;
            vertical-align: middle;
            text-align: center;
        }

        /* Perataan teks bantu untuk kolom tertentu */
        .text-left {
            text-align: left !important;
            padding-left: 6px !important;
            padding-right: 6px !important;
        }
        .text-center {
            text-align: center !important;
        }
        .text-right {
            text-align: right !important;
        }

        /* Penanda baris di bawah batas kehadiran minimum dan kolom total */
        .baris-rendah td {
            font-weight: bold;
        }
        .kolom-total {
            font-weight: bold;
        }

        /* Keterangan singkatan S, I, A di bawah tabel */
        .catatan-bawah {
            margin-top: 8px;
            font-size: 8.5pt;
            color: #000000;
        }

        /* Tabel pembungkus area tanda tangan dua kolom */
        .tabel-ttd {
            width: 100%;
            margin-top: 20px; /* Jarak vertikal dari catatan di bawah tabel */
            page-break-inside: avoid; /* Mencegah blok tanda tangan terpotong antar halaman */
        }
        .tabel-ttd td {
            padding: 0;
            vertical-align: top;
            font-size: 9.5pt;
        }

        /* Sel kanan yang mendorong blok tanda tangan guru rapat ke tepi kanan tabel */
        .tabel-ttd td.kolom-ttd-kanan {
            text-align: right;
        }

        /* Isi teks tanda tangan (tetap lurus rata kiri di dalam masing-masing blok) */
        .isi-ttd {
            display: inline-block;
            text-align: left;
            white-space: nowrap; /* Mencegah nama/NIP turun ke baris baru */
        }

        /* Ruang kosong untuk tanda tangan basah dan stempel */
        .ruang-ttd {
            height: 56px;
        }

        /* Nama pejabat bergaris bawah tebal */
        .nama-pejabat {
            font-weight: bold;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    @php
        $namaBulanIndo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $sekarang = now();
        $tanggalCetakIndo = $sekarang->day.' '.($namaBulanIndo[(int) $sekarang->month] ?? '').' '.$sekarang->year;

        $kotaSurat = $pengaturan->kota_surat ?: 'Sungai Apit';
        $namaSekolahFormal = $pengaturan->nama_sekolah ?: 'SMP Negeri 2 Sungai Apit';
        $namaKepsek = $pengaturan->nama_kepala_sekolah ?: '........................................';
        $nipKepsek = $pengaturan->nip_kepala_sekolah ?: '-';

        $namaGuru = $guru?->nama_lengkap ?: (auth()->user()?->nama_lengkap ?? '........................................');
        $nipGuru = $guru?->nip ?: '-';

        $semesterLabel = $pengampu->semester
            ? ucfirst($pengampu->semester->semester).' • T.A. '.$pengampu->semester->tahun_ajaran
            : '-';
    @endphp

    @include('pdf.partials.kop-surat', ['pengaturan' => $pengaturan, 'landscapeKop' => true])

    <div class="judul-laporan">
        <h1>Matriks Ketidakhadiran Bulanan Mata Pelajaran</h1>
    </div>

    <table class="meta-box">
        <tr>
            <td style="width: 16%;"><strong>Mata Pelajaran</strong></td>
            <td style="width: 2%;">:</td>
            <td style="width: 34%;">{{ $pengampu->mapel?->nama_mapel ?? '-' }}</td>
            <td style="width: 16%;"><strong>Semester / T.A.</strong></td>
            <td style="width: 2%;">:</td>
            <td style="width: 30%;">{{ $semesterLabel }}</td>
        </tr>
        <tr>
            <td><strong>Kelas / Rombel</strong></td>
            <td>:</td>
            <td>Kelas {{ $pengampu->kelas?->nama_kelas ?? '-' }}</td>
            <td><strong>Guru Pengampu</strong></td>
            <td>:</td>
            <td>{{ $namaGuru }}</td>
        </tr>
        <tr>
            <td><strong>Batas Min. Hadir</strong></td>
            <td>:</td>
            <td>{{ $batasHadirMin }}%</td>
            <td><strong>Tanggal Cetak</strong></td>
            <td>:</td>
            <td>{{ $tanggalCetakIndo }}</td>
        </tr>
    </table>

    <table class="tabel-data">
        <thead>
            <tr>
                <th rowspan="3" style="width: 26px;">No.</th>
                <th rowspan="3" style="width: 60px;">NIS</th>
                <th rowspan="3" style="width: 165px;">Nama Siswa</th>
                <th colspan="{{ count($bulanSemester) * 3 }}">Ketidakhadiran / Bulan / Alasan</th>
                <th colspan="3" rowspan="2">Total Semester</th>
                <th rowspan="3" style="width: 48px;">% Hadir</th>
            </tr>
            <tr>
                @foreach ($bulanSemester as $namaBulan)
                    <th colspan="3">{{ $namaBulan }}</th>
                @endforeach
            </tr>
            <tr class="baris-sub-header">
                @foreach ($bulanSemester as $namaBulan)
                    <th>S</th>
                    <th>I</th>
                    <th>A</th>
                @endforeach
                <th>S</th>
                <th>I</th>
                <th>A</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($barisMatriks as $index => $siswa)
                @php
                    $diBawahBatas = (float) $siswa->persentase_hadir < $batasHadirMin;
                @endphp
                <tr class="{{ $diBawahBatas ? 'baris-rendah' : '' }}">
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $siswa->nis ?? '-' }}</td>
                    <td class="text-left">{{ $siswa->nama_siswa }}</td>
                    @foreach ($bulanSemester as $nomorBulan => $namaBulan)
                        @php
                            $b = $siswa->per_bulan[$nomorBulan] ?? ['sakit' => 0, 'izin' => 0, 'alfa' => 0];
                        @endphp
                        <td>{{ $b['sakit'] }}</td>
                        <td>{{ $b['izin'] }}</td>
                        <td>
                            @if ($b['alfa'] > 0)
                                <strong>{{ $b['alfa'] }}</strong>
                            @else
                                0
                            @endif
                        </td>
                    @endforeach
                    <td class="kolom-total">{{ $siswa->total_sakit }}</td>
                    <td class="kolom-total">{{ $siswa->total_izin }}</td>
                    <td class="kolom-total">{{ $siswa->total_alfa }}</td>
                    <td><strong>{{ number_format((float) $siswa->persentase_hadir, 1) }}%</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ (count($bulanSemester) * 3) + 7 }}" class="text-center">
                        Belum ada data absensi untuk ditampilkan pada periode ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="catatan-bawah">
        Keterangan: <strong>S</strong> = Sakit, <strong>I</strong> = Izin, <strong>A</strong> = Alfa. Baris bercetak tebal menandakan persentase kehadiran di bawah {{ $batasHadirMin }}%.
    </div>

    <table class="tabel-ttd">
        <tr>
            <td style="width: 50%; text-align: left;">
                <div class="isi-ttd">
                    <div>&nbsp;</div>
                    <div>Mengetahui,</div>
                    <div>Kepala {{ $namaSekolahFormal }}</div>
                    <div class="ruang-ttd"></div>
                    <div class="nama-pejabat">{{ $namaKepsek }}</div>
                    <div>NIP. {{ $nipKepsek }}</div>
                </div>
            </td>
            <td class="kolom-ttd-kanan" style="width: 50%;">
                <div class="isi-ttd">
                    <div>{{ $kotaSurat }}, {{ $tanggalCetakIndo }}</div>
                    <div>Guru Mata Pelajaran,</div>
                    <div>&nbsp;</div>
                    <div class="ruang-ttd"></div>
                    <div class="nama-pejabat">{{ $namaGuru }}</div>
                    <div>NIP. {{ $nipGuru }}</div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>