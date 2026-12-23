@extends('errors.layout', ['tone' => 'amber'])
@section('title', '503 - Sistem Dalam Pemeliharaan')
@section('badge', 'PEMELIHARAAN SISTEM')
@section('heading', 'Sistem Dalam Pemeliharaan')
@section('message', 'Layanan Disiplinku sedang menjalani pembaruan berkala untuk menjaga stabilitas dan kinerja sistem. Mohon menunggu beberapa saat dan muat ulang halaman ini kembali.')
@section('illustration')
<svg width="110" height="86" viewBox="0 0 110 86" fill="none" xmlns="http://www.w3.org/2000/svg">
    <ellipse cx="55" cy="78" rx="34" ry="5" fill="#E2E8F0"/>
    <path d="M55 12L84 23V43C84 58.5 71.5 69 55 74C38.5 69 26 58.5 26 43V23L55 12Z" fill="#EFF6FF" stroke="#0B254D" stroke-width="2.5" stroke-linejoin="round"/>
    <circle cx="55" cy="43" r="13" fill="#FEF3C7" stroke="#D4A039" stroke-width="2.5"/>
    <path d="M55 37V43L59 46" stroke="#0B254D" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
@endsection
@section('actions')
    <button type="button" onclick="window.location.reload()" class="btn btn-primary">Muat Ulang Halaman</button>
@endsection