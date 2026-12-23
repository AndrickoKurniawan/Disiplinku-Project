@extends('errors.layout', ['tone' => 'blue'])
@section('title', '404 - Halaman Tidak Ditemukan')
@section('badge', 'KODE 404')
@section('heading', 'Halaman Tidak Ditemukan')
@section('message', 'Alamat halaman yang Anda tuju tidak tersedia, telah dipindahkan, atau data yang dimaksud sudah dihapus dari sistem. Silakan kembali ke Dashboard untuk melanjutkan aktivitas.')
@section('illustration')
<svg width="116" height="90" viewBox="0 0 116 90" fill="none" xmlns="http://www.w3.org/2000/svg">
    <ellipse cx="58" cy="81" rx="36" ry="5" fill="#E2E8F0"/>
    <rect x="24" y="14" width="54" height="62" rx="10" fill="#F8FAFC" stroke="#CBD5E1" stroke-width="2"/>
    <line x1="35" y1="30" x2="66" y2="30" stroke="#94A3B8" stroke-width="3" stroke-linecap="round"/>
    <line x1="35" y1="41" x2="58" y2="41" stroke="#CBD5E1" stroke-width="3" stroke-linecap="round"/>
    <line x1="35" y1="52" x2="52" y2="52" stroke="#CBD5E1" stroke-width="3" stroke-linecap="round"/>
    <g class="float-subtle">
        <circle cx="72" cy="48" r="17" fill="#FFFFFF" stroke="#0B254D" stroke-width="3.2"/>
        <circle cx="72" cy="48" r="10.5" fill="#EFF6FF"/>
        <line x1="85" y1="61" x2="96" y2="72" stroke="#D4A039" stroke-width="5" stroke-linecap="round"/>
    </g>
</svg>
@endsection