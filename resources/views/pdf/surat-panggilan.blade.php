<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Surat Panggilan Orang Tua - {{ $panggilan->nomor_surat }}</title>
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

        /* Blok Nomor, Lampiran, Perihal, dan tanggal surat */
        .tabel-meta {
            width: 100%;
            margin: 0 0 11pt 0;
        }
        .tabel-meta td {
            vertical-align: top;
            padding: 1px 0;
            font-size: 11.5pt;
        }

        /* Blok alamat tujuan surat */
        .tujuan-box {
            margin: 10px 0 14px 0;
        }

        /* Paragraf isi surat rata kiri-kanan */
        .paragraf {
            text-align: justify;
            margin: 0 0 8.5px 0;
        }

        /* Tabel rincian identitas siswa dan jadwal pertemuan */
        .tabel-rincian {
            width: 100%;
            margin: 5px 0 10px 22px;
        }
        .tabel-rincian td {
            padding: 2px 4px;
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

        /* Tabel pembungkus area tanda tangan dua kolom simetris */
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

        /* Isi teks tanda tangan (tetap lurus rata kiri di dalam masing-masing blok) */
        .isi-ttd {
            display: inline-block;
            text-align: left;
            white-space: nowrap; /* Mencegah nama/NIP turun ke baris baru */
        }

        /* Ruang kosong untuk tanda tangan basah dan stempel */
        .ruang-ttd {
            height: 54px;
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

        $userPembuat = $panggilan->pembuat;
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
            <td class="kolom-ttd-kiri">
                <div class="isi-ttd">
                    <div>Mengetahui,</div>
                    <div>Kepala {{ $namaSekolahFormal }}</div>
                    <div class="ruang-ttd"></div>
                    <div class="nama-pejabat">{{ $namaKepsek }}</div>
                    <div>NIP. {{ $nipKepsek }}</div>
                </div>
            </td>
            <td class="kolom-ttd-kanan">
                <div class="isi-ttd">
                    <div>{{ $kotaSurat }}, {{ $formatTanggalIndo($panggilan->tanggal_surat) }}</div>
                    <div>{{ $labelPenandaTangan }}</div>
                    <div class="ruang-ttd"></div>
                    <div class="nama-pejabat">{{ $namaPejabatPenerbit }}</div>
                    <div>NIP. {{ $nipPejabatPenerbit }}</div>
                </div>
            </td>
        </tr>
    </table>
</body>
</html>