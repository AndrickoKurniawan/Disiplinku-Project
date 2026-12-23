@extends('errors.layout', ['tone' => 'amber'])
@section('title', '401 - Autentikasi Diperlukan')
@section('badge', 'KODE 401')
@section('heading', 'Autentikasi Diperlukan')
@section('message', 'Anda perlu masuk menggunakan akun Disiplinku yang aktif terlebih dahulu untuk mengakses halaman ini.')
@section('illustration')
<svg width="110" height="86" viewBox="0 0 110 86" fill="none" xmlns="http://www.w3.org/2000/svg">
    <ellipse cx="55" cy="78" rx="34" ry="5" fill="#E2E8F0"/>
    <rect x="33" y="38" width="44" height="32" rx="8" fill="#EFF6FF" stroke="#0B254D" stroke-width="2.5"/>
    <path d="M43 38V28C43 21.4 48.4 16 55 16C61.6 16 67 21.4 67 28V38" stroke="#D4A039" stroke-width="3" stroke-linecap="round"/>
    <circle cx="55" cy="52" r="4" fill="#0B254D"/>
    <line x1="55" y1="56" x2="55" y2="62" stroke="#0B254D" stroke-width="2.5" stroke-linecap="round"/>
</svg>
@endsection
@section('actions')
    <a href="{{ url('/login') }}" class="btn btn-primary">Masuk ke Akun</a>
    <button type="button" onclick="window.history.back()" class="btn btn-secondary">Halaman Sebelumnya</button>
@endsection