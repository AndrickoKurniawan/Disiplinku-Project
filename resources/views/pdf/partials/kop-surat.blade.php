@php
    $muatLogoBase64 = static function (array $kandidat): ?string {
        $path = collect(array_filter($kandidat))->first(fn ($p) => is_file($p) && is_readable($p));
        if (! $path) {
            return null;
        }
        $mime = mime_content_type($path) ?: 'image/png';
        $konten = file_get_contents($path);
        return $konten !== false ? ('data:' . $mime . ';base64,' . base64_encode($konten)) : null;
    };

    // Logo Kiri: utamakan unggahan Admin (logo_kabupaten_path), fallback ke logo default
    $logoKiriBase64 = $muatLogoBase64([
        $pengaturan->logo_kabupaten_path ? public_path($pengaturan->logo_kabupaten_path) : null,
        $pengaturan->logo_kabupaten_path ? storage_path('app/public/' . ltrim($pengaturan->logo_kabupaten_path, '/')) : null,
        public_path('images/lambang-kabupaten-siak.png'),
        public_path('images/Lambang_Kabupaten_Siak.png'),
        public_path('images/Lambang_Kabupaten_Siak.jpg'),
    ]);

    // Logo Kanan: opsional, hanya tampil jika Admin mengunggah logo kanan (logo_sekolah_path)
    $logoKananBase64 = $muatLogoBase64([
        $pengaturan->logo_sekolah_path ? public_path($pengaturan->logo_sekolah_path) : null,
        $pengaturan->logo_sekolah_path ? storage_path('app/public/' . ltrim($pengaturan->logo_sekolah_path, '/')) : null,
    ]);

    $pakaiDuaLogo = $logoKananBase64 !== null;

    $fontFileUrl = static function (string $filename): ?string {
        $path = public_path('fonts/' . $filename);
        if (! is_file($path) || ! is_readable($path)) {
            return null;
        }
        return 'file:///' . ltrim(str_replace('\\', '/', $path), '/');
    };

    $fontGothicReg  = $fontFileUrl('gothic.ttf');
    $fontGothicBold = $fontFileUrl('gothicb.ttf');
    $fontSegoeReg   = $fontFileUrl('segoeui.ttf');
    $fontSegoeBold  = $fontFileUrl('segoeuib.ttf');

    $lebarKop = ($landscapeKop ?? false) ? '18cm' : '100%';

    $instansiInduk = strtoupper(trim((string) ($pengaturan->nama_instansi_induk ?: 'PEMERINTAH KABUPATEN SIAK')));
    $namaDinas = trim((string) ($pengaturan->nama_dinas ?? ''));
    $namaSekolah = strtoupper(trim((string) ($pengaturan->nama_sekolah ?: 'SMP NEGERI 2 SUNGAI APIT')));

    $alamat = trim((string) ($pengaturan->alamat_sekolah ?: 'Jalan Nurdin Kampung Lalang'));
    $kecamatanRaw = trim((string) ($pengaturan->kecamatan ?: 'Sungai Apit'));
    $kecamatan = preg_match('/^kec\.?\s+/i', $kecamatanRaw) ? $kecamatanRaw : 'Kec. ' . $kecamatanRaw;
    $kabupatenRaw = trim((string) ($pengaturan->kabupaten_kota ?: 'Kabupaten Siak'));
    $kabupaten = preg_replace('/^kabupaten\s+/i', 'Kab. ', $kabupatenRaw);
    $provinsi = trim((string) ($pengaturan->provinsi ?: 'Riau'));
    $kodePos = trim((string) ($pengaturan->kode_pos ?? ''));

    $barisAlamat = trim(implode(', ', array_filter([$alamat, $kecamatan, $kabupaten, $provinsi])));
    if ($kodePos !== '') {
        $barisAlamat .= ' ' . $kodePos;
    }

    $teksTelepon   = filled($pengaturan->telepon) ? 'Telepon ' . trim((string) $pengaturan->telepon) : 'Telepon_____';
    $teksFaksimile = filled($pengaturan->faksimile) ? 'Faksimile ' . trim((string) $pengaturan->faksimile) : 'Faksimile____';
    $teksLaman     = filled($pengaturan->website) ? 'Laman ' . trim((string) $pengaturan->website) : 'Laman_____';
    $teksPosEl     = filled($pengaturan->email_sekolah) ? 'Pos-el ' . trim((string) $pengaturan->email_sekolah) : 'Pos-el_____';

    $bagianKode = [];
    if (filled($pengaturan->nss)) {
        $bagianKode[] = 'NSS : ' . trim((string) $pengaturan->nss);
    }
    if (filled($pengaturan->npsn)) {
        $bagianKode[] = 'NPSN : ' . trim((string) $pengaturan->npsn);
    }
    if (filled($pengaturan->nis)) {
        $bagianKode[] = 'NIS : ' . trim((string) $pengaturan->nis);
    }
    $barisKode = implode(' ', $bagianKode);
@endphp

<style>
    @if ($fontGothicReg)
    @font-face {
        font-family: 'KopGothic';
        src: url('{{ $fontGothicReg }}') format('truetype');
        font-weight: 400;
        font-style: normal;
    }
    @endif
    @if ($fontGothicBold)
    @font-face {
        font-family: 'KopGothic';
        src: url('{{ $fontGothicBold }}') format('truetype');
        font-weight: 700;
        font-style: normal;
    }
    @endif
    @if ($fontSegoeReg)
    @font-face {
        font-family: 'KopBody';
        src: url('{{ $fontSegoeReg }}') format('truetype');
        font-weight: 400;
        font-style: normal;
    }
    @endif
    @if ($fontSegoeBold)
    @font-face {
        font-family: 'KopBody';
        src: url('{{ $fontSegoeBold }}') format('truetype');
        font-weight: 700;
        font-style: normal;
    }
    @endif

    .kop-surat-wrap {
        width: {{ $lebarKop }};
        margin: 0 auto 12pt auto;
        padding: 0;
        color: #000000;
    }
    .kop-surat-tabel {
        width: 100%;
        border-collapse: collapse;
        table-layout: fixed;
    }
    .kop-surat-tabel td {
        padding: 0;
        vertical-align: middle;
    }
    .kop-surat-logo-td {
        width: 13%;
        text-align: left;
        padding: 0 2pt 3.5pt 1pt !important;
    }
    .kop-surat-logo {
        display: block;
        width: 2.08cm;
        height: auto;
    }
    .kop-surat-logo-kanan {
        margin-left: auto;
    }
    .kop-surat-teks-td {
        width: {{ $pakaiDuaLogo ? '74%' : '81%' }};
        text-align: center;
        padding: 0 0 3.5pt 0 !important;
    }
    .kop-surat-kanan-td {
        width: {{ $pakaiDuaLogo ? '13%' : '6%' }};
        text-align: right;
        padding: {{ $pakaiDuaLogo ? '0 1pt 3.5pt 2pt' : '0' }} !important;
    }
    .kop-baris-instansi {
        font-family: 'KopGothic', 'Century Gothic', Helvetica, Arial, sans-serif;
        font-size: 16pt;
        font-weight: 400;
        line-height: 1.06;
        letter-spacing: 0.2pt;
        text-transform: uppercase;
        margin: 0;
        padding: 0;
    }
    .kop-baris-dinas {
        font-family: 'KopGothic', 'Century Gothic', Helvetica, Arial, sans-serif;
        font-size: 13pt;
        font-weight: 400;
        line-height: 1.08;
        text-transform: uppercase;
        margin: 1pt 0 0 0;
        padding: 0;
    }
    .kop-baris-sekolah {
        font-family: 'KopGothic', 'Century Gothic', Helvetica, Arial, sans-serif;
        font-size: 22.5pt;
        font-weight: 700;
        line-height: 1.06;
        letter-spacing: 0.2pt;
        text-transform: uppercase;
        margin: 0.5pt 0 2.5pt 0;
        padding: 0;
    }
    .kop-baris-detail {
        font-family: 'KopBody', 'Segoe UI', Arial, Helvetica, sans-serif;
        font-size: 10.2pt;
        font-weight: 400;
        line-height: 1.24;
        margin: 0;
        padding: 0;
    }
    .kop-baris-kontak {
        white-space: nowrap;
    }
    .kop-garis-atas {
        border-top: 1.2pt solid #000000;
        height: 0;
        font-size: 0;
        line-height: 0;
        margin: 1pt 0 1.8pt 0;
    }
    .kop-garis-bawah {
        border-top: 3pt solid #000000;
        height: 0;
        font-size: 0;
        line-height: 0;
        margin: 0;
    }
</style>

<div class="kop-surat-wrap">
    <table class="kop-surat-tabel">
        <tr>
            <td class="kop-surat-logo-td">
                @if ($logoKiriBase64)
                    <img src="{{ $logoKiriBase64 }}" alt="Logo Kiri Kop Surat" class="kop-surat-logo">
                @else
                    <div style="border: 1px dashed #dc2626; color: #dc2626; padding: 6px; font-size: 7pt; text-align: center;">
                        Logo kiri belum<br>diunggah di<br>Pengaturan Sekolah
                    </div>
                @endif
            </td>
            <td class="kop-surat-teks-td">
                <div class="kop-baris-instansi">{{ $instansiInduk }}</div>
                @if ($namaDinas !== '')
                    <div class="kop-baris-dinas">{{ strtoupper($namaDinas) }}</div>
                @endif
                <div class="kop-baris-sekolah">{{ $namaSekolah }}</div>
                <div class="kop-baris-detail">{{ $barisAlamat }}</div>
                <div class="kop-baris-detail kop-baris-kontak">
                    {{ $teksTelepon }}&nbsp;&nbsp;{{ $teksFaksimile }}&nbsp;&nbsp;{{ $teksLaman }}&nbsp;&nbsp;{{ $teksPosEl }}
                </div>
                @if ($barisKode !== '')
                    <div class="kop-baris-detail">{{ $barisKode }}</div>
                @endif
            </td>
            <td class="kop-surat-kanan-td">
                @if ($logoKananBase64)
                    <img src="{{ $logoKananBase64 }}" alt="Logo Kanan Kop Surat" class="kop-surat-logo kop-surat-logo-kanan">
                @endif
            </td>
        </tr>
    </table>
    <div class="kop-garis-atas"></div>
    <div class="kop-garis-bawah"></div>
</div>