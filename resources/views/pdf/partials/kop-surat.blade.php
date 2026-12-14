@php
    $kopPath = collect([
        public_path('images/kop-surat.png'),
        public_path('images/kop-surat.jpg'),
        public_path('images/kop-surat.jpeg'),
    ])->first(fn ($path) => is_file($path) && is_readable($path));

    $kopBase64 = null;

    if ($kopPath) {
        $mime = mime_content_type($kopPath) ?: 'image/png';
        $konten = file_get_contents($kopPath);
        if ($konten !== false) {
            $kopBase64 = 'data:' . $mime . ';base64,' . base64_encode($konten);
        }
    }
@endphp

<div class="kop-foto-wrapper">
    @if ($kopBase64)
        <img src="{{ $kopBase64 }}" alt="Kop Surat {{ $pengaturan->nama_sekolah ?: 'SMP Negeri 2 Sungai Apit' }}" class="kop-foto-img">
    @else
        <div style="border: 1px dashed #dc2626; color: #dc2626; padding: 10px; font-size: 10pt; text-align: center;">
            Foto kop surat belum ditemukan. Simpan gambar di <strong>public/images/kop-surat.png</strong> (atau .jpg).
        </div>
    @endif
</div>