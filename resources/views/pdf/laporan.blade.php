<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $judulLaporan }} - {{ $pengaturan->nama_sekolah ?: 'SMP Negeri 2 Sungai Apit' }}</title>
    <style>
        /* Pengaturan kertas dan margin halaman (urutan: atas kanan bawah kiri) */
        @page {
            size: {{ $jenis === 'absensi_mapel' ? '330mm 215mm' : '215mm 330mm' }};
            /* Urutan: atas kanan bawah kiri */
            margin: {{ $jenis === 'absensi_mapel' ? '1.2cm 1.5cm 1.5cm 1.5cm' : '1.5cm 2cm 2cm 2.5cm' }};
        }

        @page :first {
            margin-top: {{ $jenis === 'absensi_mapel' ? '1.2cm' : '1.5cm' }};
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
            /* Lebar 18cm pada mode landscape, 100% area cetak pada mode portrait */
            width: {{ $jenis === 'absensi_mapel' ? '18cm' : '100%' }};
            height: auto;
            display: block;
            /* Posisi tengah horizontal; jika file gambar punya ruang putih bawaan di tepi atas/bawah,
               bisa diganti misalnya: margin: -0.3cm auto -0.2cm auto; */
            margin: 0 auto;
        }

        /* Pembungkus judul laporan */
        .judul-laporan {
            text-align: center;
            /* Atas 0 agar tidak menambah jarak dari kop surat; bawah 13.5pt (1 spasi) ke blok Semester/Cakupan Kelas */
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

        /* Tabel informasi Semester / T.A., Cakupan Kelas, Rentang Tanggal, dan Tanggal Cetak */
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
            border-bottom: 2px solid #000000; /* Garis bawah header sedikit lebih tebal */
            padding: 5px 6px;
            font-size: 9pt;
            font-weight: bold;
            text-align: center !important;
            vertical-align: middle;
        }

        /* Baris isi tabel data — format hitam putih */
        .tabel-data td {
            background-color: #FFFFFF;
            color: #000000;
            border: 1px solid #000000;
            padding: 4px 6px;
            font-size: 9pt;
            vertical-align: top;
        }

        /* Perataan teks bantu untuk kolom tertentu */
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
            margin: 12px 0 5px 0; /* Atas 12px, kanan 0, bawah 5px, kiri 0 */
        }

        /* Tabel pembungkus area tanda tangan */
        .tabel-ttd {
            width: 100%;
            margin-top: 20px; /* Jarak vertikal dari baris terakhir tabel data */
            page-break-inside: avoid; /* Mencegah blok tanda tangan terpotong antar halaman */
        }

        /* Sel yang mendorong blok tanda tangan mentok ke tepi kanan tabel */
        .tabel-ttd td.kolom-ttd {
            width: 100%;
            padding: 0; /* Tambah padding-right (mis. 1cm) jika ingin digeser sedikit ke kiri */
            text-align: right;
            vertical-align: top;
        }

        /* Isi teks tanda tangan (tetap lurus rata kiri di dalam kotak yang menempel kanan) */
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
                    <th class="text-center" style="width: 48px;">Kelas</th>
                    <th class="text-center" style="width: 72px;">NIS</th>
                    <th class="text-center">Nama Siswa</th>
                    <th class="text-center" style="width: 26px;">L/P</th>
                    <th class="text-center">Mata Pelajaran</th>
                    <th class="text-center">Guru Pengampu</th>
                    <th class="text-center" style="width: 36px;">Sesi</th>
                    <th class="text-center" style="width: 36px;">Hadir</th>
                    <th class="text-center" style="width: 28px;">S</th>
                    <th class="text-center" style="width: 28px;">I</th>
                    <th class="text-center" style="width: 28px;">A</th>
                    <th class="text-center" style="width: 52px;">% Hadir</th>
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
                    <th class="text-center" style="width: 48px;">Kelas</th>
                    <th class="text-center" style="width: 78px;">NIS</th>
                    <th class="text-center">Nama Peserta Didik</th>
                    <th class="text-center" style="width: 28px;">L/P</th>
                    <th class="text-center" style="width: 54px;">Kasus</th>
                    <th class="text-center" style="width: 68px;">Total Poin</th>
                    <th class="text-center" style="width: 56px;">Sisa Poin</th>
                    <th class="text-center" style="width: 110px;">Status Kedisiplinan</th>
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
                    <th class="text-center" style="width: 118px;">Nomor Surat</th>
                    <th class="text-center" style="width: 64px;">Tanggal</th>
                    <th class="text-center">Nama Siswa &amp; NIS</th>
                    <th class="text-center" style="width: 44px;">Kelas</th>
                    <th class="text-center" style="width: 64px;">Tingkat</th>
                    <th class="text-center">Dasar Penerbitan</th>
                    <th class="text-center" style="width: 90px;">Status</th>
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
                    <th class="text-center" style="width: 118px;">Nomor Surat</th>
                    <th class="text-center" style="width: 64px;">Tgl. Surat</th>
                    <th class="text-center">Nama Siswa &amp; NIS</th>
                    <th class="text-center" style="width: 44px;">Kelas</th>
                    <th class="text-center" style="width: 90px;">Jadwal Pertemuan</th>
                    <th class="text-center">Tempat &amp; Keperluan Umum</th>
                    <th class="text-center" style="width: 82px;">Status</th>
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