@php
    $instansiInduk = strtoupper($pengaturan->nama_instansi_induk ?: 'PEMERINTAH KABUPATEN SIAK');
    $namaDinas = strtoupper($pengaturan->nama_dinas ?: 'DINAS PENDIDIKAN DAN KEBUDAYAAN');
    $namaSekolah = strtoupper($pengaturan->nama_sekolah ?: 'SMP NEGERI 2 SUNGAI APIT');
    $alamatBaris1 = trim(
        ($pengaturan->alamat_sekolah ?: 'Jl. Nurdin Kampung Lelang')
        . ($pengaturan->kelurahan_kampung ? ', ' . $pengaturan->kelurahan_kampung : '')
        . ($pengaturan->kecamatan ? ', Kec. ' . $pengaturan->kecamatan : ', Kec. Sungai Apit')
        . ($pengaturan->kabupaten_kota ? ', ' . $pengaturan->kabupaten_kota : ', Kabupaten Siak')
    );
    $infoBaris2Parts = [];
    if ($pengaturan->npsn) {
        $infoBaris2Parts[] = 'NPSN: ' . $pengaturan->npsn;
    }
    if ($pengaturan->nss) {
        $infoBaris2Parts[] = 'NSS: ' . $pengaturan->nss;
    }
    if ($pengaturan->kode_pos) {
        $infoBaris2Parts[] = 'Kode Pos: ' . $pengaturan->kode_pos;
    }
    if ($pengaturan->email_sekolah) {
        $infoBaris2Parts[] = 'Pos-el: ' . $pengaturan->email_sekolah;
    }
    if ($pengaturan->telepon) {
        $infoBaris2Parts[] = 'Telp: ' . $pengaturan->telepon;
    }
    $infoBaris2 = implode(' | ', $infoBaris2Parts);
@endphp

<table class="kop-table" cellspacing="0" cellpadding="0">
    <tr>
        <td class="kop-logo-cell">
            @if (!empty($logoKabupatenBase64))
                <img src="{{ $logoKabupatenBase64 }}" alt="Logo Kabupaten" class="kop-logo">
            @endif
        </td>
        <td class="kop-text-cell">
            <div class="kop-instansi">{{ $instansiInduk }}</div>
            <div class="kop-dinas">{{ $namaDinas }}</div>
            <div class="kop-sekolah">{{ $namaSekolah }}</div>
            <div class="kop-alamat">{{ $alamatBaris1 }}</div>
            @if ($infoBaris2 !== '')
                <div class="kop-kontak">{{ $infoBaris2 }}</div>
            @endif
        </td>
        <td class="kop-logo-cell">
            @if (!empty($logoSekolahBase64))
                <img src="{{ $logoSekolahBase64 }}" alt="Logo Sekolah" class="kop-logo">
            @endif
        </td>
    </tr>
</table>
<div class="kop-garis-tebal"></div>
<div class="kop-garis-tipis"></div>
