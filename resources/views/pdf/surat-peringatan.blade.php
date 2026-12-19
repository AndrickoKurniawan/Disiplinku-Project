<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $surat->judulDokumen() }} - {{ $surat->nomor_surat }}</title>
    <style>
        /* Pengaturan kertas F4 Portrait dengan margin kiri & kanan sama (2cm) */
        @page {
            size: 215mm 330mm;
            margin: 1.3cm 2cm 1.4cm 2cm;
        }

        @page :first {
            margin-top: 1.3cm;
        }

        /* Huruf dan jarak baris dasar isi surat */
        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11.5pt;
            line-height: 1.4;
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
            margin: 0 0 11pt 0;
            padding: 0;
        }

        /* Ukuran dan posisi gambar kop surat pada mode portrait */
        .kop-foto-img {
            width: 100%;
            height: auto;
            display: block;
            margin: 0 auto;
        }

        /* Pembungkus judul dan nomor surat di tengah halaman */
        .judul-surat {
            width: 100%;
            text-align: center;
            margin: 0 0 11pt 0;
            padding: 0;
        }
        .judul-surat h1 {
            font-size: 13.5pt;
            font-weight: bold;
            text-decoration: underline;
            margin: 0;
            padding: 0;
            letter-spacing: 0.4px;
        }
        .judul-surat .nomor {
            font-size: 11.5pt;
            margin-top: 2px;
        }

        /* Paragraf isi surat rata kiri-kanan */
        .paragraf {
            text-align: justify;
            margin: 0 0 8.5px 0;
        }

        /* Tabel identitas peserta didik berbingkai rapi */
        .tabel-identitas {
            width: 100%;
            margin: 6px 0 11px 0;
            border: 1px solid #333333;
        }
        .tabel-identitas td {
            border: 1px solid #666666;
            padding: 3.5px 7px;
            vertical-align: top;
            font-size: 11pt;
        }
        .tabel-identitas td.label {
            width: 168px;
            background-color: #f8fafc;
        }

        /* Kotak uraian pembinaan — format hitam putih penuh */
        .kotak-uraian {
            border: 1px solid #333333;
            padding: 8px 11px;
            margin: 5px 0 11px 0;
            text-align: justify;
            background-color: #FFFFFF;
            color: #000000;
        }

        /* Tabel pembungkus area tanda tangan */
        .tabel-ttd {
            width: 100%;
            table-layout: fixed;
            margin-top: 20px;
            page-break-inside: avoid; /* Mencegah blok tanda tangan terpotong antar halaman */
        }
        .tabel-ttd td {
            padding: 0;
            vertical-align: top;
            font-size: 11pt;
        }

        /* Kolom tanda tangan kiri berjarak 1cm dari margin kiri (total 3cm dari tepi kiri kertas) */
        .tabel-ttd td.kolom-ttd-kiri {
            width: 50%;
            padding-left: 1cm;
            text-align: left;
        }

        /* Kolom tanda tangan kanan berjarak 1cm dari margin kanan (total 3cm dari tepi kanan kertas) */
        .tabel-ttd td.kolom-ttd-kanan {
            width: 50%;
            padding-right: 1cm;
            text-align: right;
        }

        /* Tabel kecil perata titik dua pada baris Ditetapkan di & Pada tanggal */
        .tabel-tanggal-ttd {
            width: auto;
            border-collapse: collapse;
            margin: 0;
        }
        .tabel-tanggal-ttd td {
            padding: 0 2px 0 0;
            font-size: 11pt;
            text-align: left;
            white-space: nowrap;
        }

        /* Isi teks tanda tangan (tetap lurus rata kiri di dalam masing-masing blok) */
        .isi-ttd {
            display: inline-block;
            text-align: left;
            white-space: nowrap;
        }

        /* Ruang kosong tanda tangan pejabat (kanan & tengah) */
        .ruang-ttd {
            height: 54px;
        }

        /* Ruang kosong tanda tangan orang tua (lebih tinggi 1 baris agar nama sejajar dengan Guru BK) */
        .ruang-ttd-ortu {
            position: relative;
            width: 100%;
            height: 75px;
        }

        /* Kotak materai bentuk tegak (portrait) — terpisah agar jaraknya mudah diatur sendiri */
        .kotak-materai {
            position: absolute;
            top: 11px;   /* Geser vertikal (atas/bawah) di dalam ruang tanda tangan */
            left: 0px;   /* Geser horizontal; gunakan nilai minus (mis. -18px) jika ingin menjorok ke kiri */
            width: 42px;
            border: 1px dashed #444444;
            padding: 13px 2px;
            font-size: 7.5pt;
            line-height: 1.25;
            color: #222222;
            text-align: center;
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
        $formatTanggalIndo = function (?\Carbon\CarbonInterface $tgl) use ($namaBulan): string {
            if (!$tgl) {
                return '-';
            }
            return $tgl->day . ' ' . ($namaBulan[(int) $tgl->month] ?? '') . ' ' . $tgl->year;
        };

        $kotaSurat = $pengaturan->kota_surat ?: 'Sungai Apit';
        $namaSekolahFormal = $pengaturan->nama_sekolah ?: 'SMP Negeri 2 Sungai Apit';

        $userPembuat = $surat->pembuat;
        $namaPejabatPenerbit = $userPembuat?->guru?->nama_lengkap
            ?: ($userPembuat?->nama_lengkap ?: '........................................');
        $nipPejabatPenerbit = $userPembuat?->guru?->nip ?: '-';

        $rolePembuat = strtolower(trim((string) (
            $userPembuat?->role
            ?? $userPembuat?->peran
            ?? $userPembuat?->jenis_akun
            ?? $userPembuat?->guru?->jabatan
            ?? ''
        )));
        if ($rolePembuat === '' && $userPembuat && method_exists($userPembuat, 'getRoleNames')) {
            $rolePembuat = strtolower((string) ($userPembuat->getRoleNames()->first() ?? ''));
        }

        $labelPenandaTangan = match (true) {
            $userPembuat && method_exists($userPembuat, 'hasRole') && $userPembuat->hasRole('bk') => 'Guru BK,',
            $userPembuat && method_exists($userPembuat, 'hasRole') && $userPembuat->hasRole('wali_kelas') => 'Wali Kelas,',
            in_array($rolePembuat, ['bk', 'guru_bk', 'guru bk', 'konselor'], true)
                || str_contains($rolePembuat, 'bk') => 'Guru BK,',
            in_array($rolePembuat, ['wali_kelas', 'wali kelas'], true)
                || str_contains($rolePembuat, 'wali') => 'Wali Kelas,',
            default => 'Guru BK / Wali Kelas,',
        };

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
            <td>: <strong>{{ $surat->siswa?->nama_siswa ?? '-' }}</strong></td>
        </tr>
        <tr>
            <td class="label">NIS / NISN</td>
            <td>: {{ $surat->siswa?->nis ?? '-' }} / {{ $surat->siswa?->nisn ?: '-' }}</td>
        </tr>
        <tr>
            <td class="label">Kelas</td>
            <td>: {{ $surat->kelas?->nama_kelas ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Nama Orang Tua / Wali</td>
            <td>: {{ $surat->siswa?->nama_ortu ?: '-' }}</td>
        </tr>
        @if ($surat->jalur === 'alfa')
            <tr>
                <td class="label">Dasar Penerbitan</td>
                <td>:
                    Ketidakhadiran Tanpa Keterangan (Alfa) sebanyak <strong>{{ $surat->jumlah_alfa_saat_terbit ?? 0 }} kali pertemuan</strong>
                    @if ($surat->mapel)
                        pada mata pelajaran <strong>{{ $surat->mapel->nama_mapel }}</strong>
                    @endif
                </td>
            </tr>
        @else
            <tr>
                <td class="label">Dasar Penerbitan</td>
                <td>:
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
            <td class="kolom-ttd-kiri">
                <div class="isi-ttd">
                    <div>Mengetahui / Menerima,</div>
                    <div>Orang Tua / Wali Peserta Didik</div>
                    <div class="ruang-ttd-ortu">
                        @if ($surat->perlu_materai)
                            <div class="kotak-materai">Materai<br>Rp10.000</div>
                        @endif
                    </div>
                    <div class="nama-pejabat">{{ $surat->siswa?->nama_ortu ?: '........................................' }}</div>
                </div>
            </td>
            <td class="kolom-ttd-kanan">
                <div class="isi-ttd">
                    <table class="tabel-tanggal-ttd">
                        <tr>
                            <td>Ditetapkan di</td>
                            <td>: {{ $kotaSurat }}</td>
                        </tr>
                        <tr>
                            <td>Pada tanggal</td>
                            <td>: {{ $formatTanggalIndo($surat->tanggal_terbit) }}</td>
                        </tr>
                    </table>
                    <div style="margin-top: 2px;">{{ $labelPenandaTangan }}</div>
                    <div class="ruang-ttd"></div>
                    <div class="nama-pejabat">{{ $namaPejabatPenerbit }}</div>
                    <div>NIP. {{ $nipPejabatPenerbit }}</div>
                </div>
            </td>
        </tr>
        <tr>
            <td colspan="2" style="padding-top: 18px; text-align: center;">
                <div class="isi-ttd">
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