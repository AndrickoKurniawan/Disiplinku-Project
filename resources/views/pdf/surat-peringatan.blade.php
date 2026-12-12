<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $surat->judulDokumen() }} - {{ $surat->nomor_surat }}</title>
    <style>
        @page {
            size: A4 portrait;
            margin: 1.8cm 2.1cm 1.8cm 2.3cm;
        }
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11.5pt;
            line-height: 1.45;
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
        .judul-surat {
            text-align: center;
            margin-bottom: 16px;
        }
        .judul-surat h1 {
            font-size: 13.5pt;
            font-weight: bold;
            text-decoration: underline;
            margin: 0;
            letter-spacing: 0.5px;
        }
        .judul-surat .nomor {
            font-size: 11.5pt;
            margin-top: 2px;
        }
        .paragraf {
            text-align: justify;
            margin: 0 0 10px 0;
        }
        .tabel-identitas {
            width: 100%;
            margin: 6px 0 12px 18px;
        }
        .tabel-identitas td {
            padding: 2px 4px;
            vertical-align: top;
            font-size: 11.5pt;
        }
        .tabel-identitas td.label {
            width: 175px;
        }
        .tabel-identitas td.titik {
            width: 14px;
            text-align: center;
        }
        .kotak-uraian {
            border: 1px solid #333333;
            padding: 8px 11px;
            margin: 8px 0 12px 0;
            text-align: justify;
            background-color: #fafafa;
        }
        .tabel-ttd {
            width: 100%;
            margin-top: 18px;
            page-break-inside: avoid;
        }
        .tabel-ttd td {
            vertical-align: top;
            font-size: 11pt;
        }
        .ruang-ttd {
            height: 62px;
        }
        .kotak-materai {
            display: inline-block;
            border: 1px dashed #555555;
            padding: 6px 10px;
            font-size: 8.5pt;
            color: #444444;
            margin: 10px 0;
            text-align: center;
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
        $formatTanggalIndo = function (?\Carbon\CarbonInterface $tgl) use ($namaBulan): string {
            if (!$tgl) {
                return '-';
            }
            return $tgl->day . ' ' . ($namaBulan[(int) $tgl->month] ?? '') . ' ' . $tgl->year;
        };

        $kotaSurat = $pengaturan->kota_surat ?: 'Sungai Apit';
        $namaSekolahFormal = $pengaturan->nama_sekolah ?: 'SMP Negeri 2 Sungai Apit';
        $waliKelas = $surat->kelas?->waliKelas;
        $namaWaliKelas = $waliKelas?->nama_lengkap ?: '........................................';
        $nipWaliKelas = $waliKelas?->nip ?: '-';

        $namaPejabatPenerbit = $surat->pembuat?->guru?->nama_lengkap
            ?: ($surat->pembuat?->nama_lengkap ?: '........................................');
        $nipPejabatPenerbit = $surat->pembuat?->guru?->nip ?: '-';

        $namaKepsek = $pengaturan->nama_kepala_sekolah ?: '........................................';
        $nipKepsek = $pengaturan->nip_kepala_sekolah ?: '-';
        $tingkatLabel = $surat->tingkat_sp ? 'Surat Peringatan Ke-' . $surat->tingkat_sp . ' (SP ' . $surat->tingkat_sp . ')' : 'Surat Peringatan Tertulis';
    @endphp

    @include('pdf.partials.kop-surat', ['pengaturan' => $pengaturan])

    <div class="judul-surat">
        <h1>{{ $surat->judulDokumen() }}</h1>
        <div class="nomor">Nomor: {{ $surat->nomor_surat }}</div>
    </div>

    <p class="paragraf">
        Berdasarkan hasil pemantauan kehadiran, evaluasi tata tertib, dan pembinaan kedisiplinan peserta didik pada {{ $namaSekolahFormal }} Tahun Ajaran {{ $surat->tahun_ajaran }}, dengan ini pihak sekolah menerbitkan <strong>{{ $tingkatLabel }}</strong> kepada peserta didik:
    </p>

    <table class="tabel-identitas">
        <tr>
            <td class="label">Nama Peserta Didik</td>
            <td class="titik">:</td>
            <td><strong>{{ $surat->siswa?->nama_siswa ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="label">NIS / NISN</td>
            <td class="titik">:</td>
            <td>{{ $surat->siswa?->nis ?? '-' }} / {{ $surat->siswa?->nisn ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">Kelas</td>
            <td class="titik">:</td>
            <td>{{ $surat->kelas?->nama_kelas ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Nama Orang Tua / Wali</td>
            <td class="titik">:</td>
            <td>{{ $surat->siswa?->nama_ortu ?: '-' }}</td>
        </tr>
        @if ($surat->jalur === 'alfa')
            <tr>
                <td class="label">Dasar Penerbitan</td>
                <td class="titik">:</td>
                <td>
                    Ketidakhadiran Tanpa Keterangan (Alfa) sebanyak <strong>{{ $surat->jumlah_alfa_saat_terbit ?? 0 }} kali pertemuan</strong>
                    @if ($surat->mapel)
                        pada mata pelajaran <strong>{{ $surat->mapel->nama_mapel }}</strong>
                    @endif
                </td>
            </tr>
        @else
            <tr>
                <td class="label">Dasar Penerbitan</td>
                <td class="titik">:</td>
                <td>
                    Akumulasi Poin Pelanggaran Tata Tertib sebesar <strong>{{ $surat->total_poin_saat_terbit ?? 0 }} Poin</strong>
                    @if ($surat->aturanSanksiPoin)
                        ({{ $surat->aturanSanksiPoin->nama_sanksi }})
                    @endif
                </td>
            </tr>
        @endif
    </table>

    @if ($surat->alasan_ringkas)
        <p class="paragraf" style="margin-bottom: 4px;"><strong>Uraian dan Ketentuan Pembinaan:</strong></p>
        <div class="kotak-uraian">
            {!! nl2br(e($surat->alasan_ringkas)) !!}
        </div>
    @endif

    @if ($surat->skorsing_mulai && $surat->skorsing_selesai)
        <p class="paragraf">
            Sehubungan dengan ketentuan tata tertib yang berlaku, peserta didik tersebut dikenakan masa pembinaan terstruktur (skorsing edukatif) terhitung mulai tanggal <strong>{{ $formatTanggalIndo($surat->skorsing_mulai) }}</strong> sampai dengan tanggal <strong>{{ $formatTanggalIndo($surat->skorsing_selesai) }}</strong> di bawah pengawasan Orang Tua/Wali.
        </p>
    @endif

    <p class="paragraf">
        Surat peringatan ini disampaikan sebagai bentuk pembinaan agar peserta didik yang bersangkutan segera memperbaiki sikap, kehadiran, dan kedisiplinannya serta tidak mengulangi pelanggaran tata tertib sekolah. Apabila di kemudian hari masih terjadi pelanggaran lebih lanjut, maka pihak sekolah akan menindaklanjuti ke tahapan sanksi berikutnya sesuai peraturan {{ $namaSekolahFormal }}.
    </p>

    <p class="paragraf">
        Demikian Surat Peringatan ini dibuat dengan sebenarnya untuk menjadi perhatian dan dilaksanakan sebagaimana mestinya.
    </p>

    <table class="tabel-ttd">
        <tr>
            <td style="width: 48%; text-align: left;">
                <div>Mengetahui / Menerima,</div>
                <div>Orang Tua / Wali Peserta Didik</div>
                @if ($surat->perlu_materai)
                    <div class="kotak-materai">Materai<br>Rp10.000</div>
                @else
                    <div class="ruang-ttd"></div>
                @endif
                <div class="nama-pejabat">{{ $surat->siswa?->nama_ortu ?: '........................................' }}</div>
            </td>
            <td style="width: 4%;"></td>
            <td style="width: 48%; text-align: left;">
                <div>Ditetapkan di : {{ $kotaSurat }}</div>
                <div>Pada tanggal : {{ $formatTanggalIndo($surat->tanggal_terbit) }}</div>
                <div style="margin-top: 2px;">Guru BK / Wali Kelas,</div>
                <div class="ruang-ttd" style="height: 52px;"></div>
                <div class="nama-pejabat">{{ $namaPejabatPenerbit }}</div>
                <div>NIP. {{ $nipPejabatPenerbit }}</div>
            </td>
        </tr>
        <tr>
            <td colspan="3" style="padding-top: 18px; text-align: center;">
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
