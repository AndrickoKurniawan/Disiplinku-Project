<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Panggilan Orang Tua - {{ $panggilan->nomor_surat }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 1.8cm 2.1cm 1.8cm 2.3cm;
        }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11.5pt;
            line-height: 1.5;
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
            width: 64px;
            height: auto;
        }
        .kop-text-cell {
            text-align: center;
            vertical-align: middle;
            padding: 0 6px;
        }
        .kop-instansi {
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            line-height: 1.2;
        }
        .kop-dinas {
            font-size: 13pt;
            font-weight: bold;
            letter-spacing: 0.4px;
            line-height: 1.2;
        }
        .kop-sekolah {
            font-size: 16pt;
            font-weight: bold;
            letter-spacing: 0.6px;
            line-height: 1.25;
            margin-top: 1px;
        }
        .kop-alamat {
            font-size: 9.5pt;
            line-height: 1.3;
            margin-top: 2px;
        }
        .kop-kontak {
            font-size: 9pt;
            line-height: 1.25;
        }
        .kop-garis-tebal {
            border-bottom: 3px solid #000000;
            margin-top: 4px;
        }
        .kop-garis-tipis {
            border-bottom: 1px solid #000000;
            margin-top: 2px;
            margin-bottom: 16px;
        }
        .tabel-meta {
            width: 100%;
            margin-bottom: 16px;
        }
        .tabel-meta td {
            vertical-align: top;
            padding: 1px 0;
            font-size: 11.5pt;
        }
        .tujuan-box {
            margin: 12px 0 18px 0;
        }
        .paragraf {
            text-align: justify;
            margin: 0 0 10px 0;
        }
        .tabel-rincian {
            width: 100%;
            margin: 6px 0 12px 22px;
        }
        .tabel-rincian td {
            padding: 2.5px 4px;
            vertical-align: top;
            font-size: 11.5pt;
        }
        .tabel-rincian td.label {
            width: 165px;
        }
        .tabel-rincian td.titik {
            width: 14px;
            text-align: center;
        }
        .tabel-ttd {
            width: 100%;
            margin-top: 26px;
            page-break-inside: avoid;
        }
        .tabel-ttd td {
            vertical-align: top;
            font-size: 11.5pt;
        }
        .ruang-ttd {
            height: 68px;
        }
        .nama-pejabat {
            font-weight: bold;
            text-decoration: underline;
        }
    </style>
</head>
<body>
    @php
        $namaHari = [
            0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu',
            4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu',
        ];
        $namaBulan = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $formatTanggalIndo = function (?\Carbon\CarbonInterface $tgl) use ($namaBulan): string {
            if (!$tgl) {
                return '-';
            }
            return $tgl->day . ' ' . ($namaBulan[(int) $tgl->month] ?? '') . ' ' . $tgl->year;
        };
        $formatHariTanggalIndo = function (?\Carbon\CarbonInterface $tgl) use ($namaHari, $formatTanggalIndo): string {
            if (!$tgl) {
                return '-';
            }
            $hari = $namaHari[(int) $tgl->dayOfWeek] ?? '';
            return $hari . ', ' . $formatTanggalIndo($tgl);
        };

        $kotaSurat = $pengaturan->kota_surat ?: 'Sungai Apit';
        $namaSekolahFormal = $pengaturan->nama_sekolah ?: 'SMP Negeri 2 Sungai Apit';
        $namaKepsek = $pengaturan->nama_kepala_sekolah ?: '........................................';
        $nipKepsek = $pengaturan->nip_kepala_sekolah ?: '-';

        $namaPejabatPenerbit = $panggilan->pembuat?->guru?->nama_lengkap
            ?: ($panggilan->pembuat?->nama_lengkap ?: '........................................');
        $nipPejabatPenerbit = $panggilan->pembuat?->guru?->nip ?: '-';
    @endphp

    @include('pdf.partials.kop-surat', ['pengaturan' => $pengaturan])

    <table class="tabel-meta">
        <tr>
            <td style="width: 62%;">
                <table>
                    <tr>
                        <td style="width: 82px;">Nomor</td>
                        <td style="width: 12px;">:</td>
                        <td>{{ $panggilan->nomor_surat }}</td>
                    </tr>
                    <tr>
                        <td>Lampiran</td>
                        <td>:</td>
                        <td>-</td>
                    </tr>
                    <tr>
                        <td>Perihal</td>
                        <td>:</td>
                        <td><strong>Undangan / Panggilan Orang Tua / Wali Siswa</strong></td>
                    </tr>
                </table>
            </td>
            <td style="width: 38%; text-align: right;">
                {{ $kotaSurat }}, {{ $formatTanggalIndo($panggilan->tanggal_surat) }}
            </td>
        </tr>
    </table>

    <div class="tujuan-box">
        <div>Kepada Yth.</div>
        <div><strong>Bapak/Ibu Orang Tua / Wali dari {{ $panggilan->siswa?->nama_siswa ?? '-' }}</strong></div>
        @if ($panggilan->siswa?->nama_ortu)
            <div>({{ $panggilan->siswa->nama_ortu }})</div>
        @endif
        <div>di —</div>
        <div style="padding-left: 20px;">Tempat</div>
    </div>

    <p class="paragraf">Dengan hormat,</p>

    <p class="paragraf">
        Dalam rangka menjalin komunikasi, kerja sama, serta pembinaan perkembangan peserta didik di {{ $namaSekolahFormal }}, bersama surat ini kami mengharapkan kehadiran Bapak/Ibu Orang Tua/Wali dari peserta didik:
    </p>

    <table class="tabel-rincian">
        <tr>
            <td class="label">Nama Peserta Didik</td>
            <td class="titik">:</td>
            <td><strong>{{ $panggilan->siswa?->nama_siswa ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="label">NIS / NISN</td>
            <td class="titik">:</td>
            <td>{{ $panggilan->siswa?->nis ?? '-' }} / {{ $panggilan->siswa?->nisn ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">Kelas</td>
            <td class="titik">:</td>
            <td>{{ $panggilan->kelas?->nama_kelas ?? '-' }}</td>
        </tr>
    </table>

    <p class="paragraf">
        Untuk dapat hadir di {{ $namaSekolahFormal }} pada jadwal yang telah ditetapkan sebagai berikut:
    </p>

    <table class="tabel-rincian">
        <tr>
            <td class="label">Hari, Tanggal</td>
            <td class="titik">:</td>
            <td><strong>{{ $formatHariTanggalIndo($panggilan->tanggal_pertemuan) }}</strong></td>
        </tr>
        <tr>
            <td class="label">Waktu / Pukul</td>
            <td class="titik">:</td>
            <td>{{ $panggilan->jam_pertemuan }}</td>
        </tr>
        <tr>
            <td class="label">Tempat</td>
            <td class="titik">:</td>
            <td>{{ $panggilan->tempat_pertemuan }}</td>
        </tr>
        <tr>
            <td class="label">Keperluan</td>
            <td class="titik">:</td>
            <td>{{ $panggilan->keperluan_umum }}</td>
        </tr>
        <tr>
            <td class="label">Menghadap Kepada</td>
            <td class="titik">:</td>
            <td>{{ $panggilan->menghadap_kepada ?: 'Guru BK / Wali Kelas' }}</td>
        </tr>
    </table>

    <p class="paragraf">
        Mengingat pentingnya pertemuan ini demi kelancaran pendidikan dan pembinaan putra/putri Bapak/Ibu, kami sangat mengharapkan kehadiran Bapak/Ibu tepat pada waktunya.
    </p>

    <p class="paragraf">
        Demikian surat panggilan ini kami sampaikan. Atas perhatian, kehadiran, dan kerja sama Bapak/Ibu, kami ucapkan terima kasih.
    </p>

    <table class="tabel-ttd">
        <tr>
            <td style="width: 52%;">
                <div>Mengetahui,</div>
                <div>Kepala {{ $namaSekolahFormal }}</div>
                <div class="ruang-ttd"></div>
                <div class="nama-pejabat">{{ $namaKepsek }}</div>
                <div>NIP. {{ $nipKepsek }}</div>
            </td>
            <td style="width: 48%;">
                <div>{{ $kotaSurat }}, {{ $formatTanggalIndo($panggilan->tanggal_surat) }}</div>
                <div>Guru BK / Wali Kelas,</div>
                <div class="ruang-ttd"></div>
                <div class="nama-pejabat">{{ $namaPejabatPenerbit }}</div>
                <div>NIP. {{ $nipPejabatPenerbit }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
