@extends('errors.layout', ['tone' => 'amber'])
@section('title', '429 - Terlalu Banyak Permintaan')
@section('badge', 'KODE 429')
@section('heading', 'Terlalu Banyak Permintaan')
@section('message', 'Sistem mendeteksi terlalu banyak permintaan dalam waktu singkat. Mohon tunggu sekitar satu menit sebelum mencoba kembali.')
@section('illustration')
<svg width="110" height="86" viewBox="0 0 110 86" fill="none" xmlns="http://www.w3.org/2000/svg">
    <ellipse cx="55" cy="78" rx="34" ry="5" fill="#E2E8F0"/>
    <circle cx="55" cy="44" r="26" fill="#FFFBEB" stroke="#D4A039" stroke-width="2.5"/>
    <path d="M55 31V47" stroke="#0B254D" stroke-width="3.2" stroke-linecap="round"/>
    <circle cx="55" cy="56" r="2.2" fill="#0B254D"/>
</svg>
@endsection
@section('actions')
    <button type="button" onclick="window.location.reload()" class="btn btn-primary">Coba Lagi</button>
    <a href="{{ url('/dashboard') }}" class="btn btn-secondary">Kembali ke Dashboard</a>
@endsection