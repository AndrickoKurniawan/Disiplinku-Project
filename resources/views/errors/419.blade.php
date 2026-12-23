@extends('errors.layout', ['tone' => 'amber'])
@section('title', '419 - Sesi Formulir Berakhir')
@section('badge', 'KODE 419')
@section('heading', 'Sesi Halaman Telah Berakhir')
@section('message', 'Demi keamanan akun Anda, sesi formulir telah kedaluwarsa karena halaman terlalu lama terbuka. Silakan muat ulang halaman dan ulangi kembali.')
@section('illustration')
<svg width="110" height="86" viewBox="0 0 110 86" fill="none" xmlns="http://www.w3.org/2000/svg">
    <ellipse cx="55" cy="78" rx="34" ry="5" fill="#E2E8F0"/>
    <circle cx="55" cy="44" r="26" fill="#EFF6FF" stroke="#0B254D" stroke-width="2.5"/>
    <circle cx="55" cy="44" r="18" fill="#FEF3C7" stroke="#D4A039" stroke-width="2"/>
    <path d="M55 34V44L62 48" stroke="#0B254D" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>
</svg>
@endsection
@section('actions')
    <button type="button" onclick="window.location.reload()" class="btn btn-primary">Muat Ulang Halaman</button>
    <a href="{{ url('/dashboard') }}" class="btn btn-secondary">Kembali ke Dashboard</a>
@endsection