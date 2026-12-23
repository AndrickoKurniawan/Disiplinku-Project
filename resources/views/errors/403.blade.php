@php
    $rawMsg = isset($exception) ? trim((string) $exception->getMessage()) : '';
    $pesan403 = ($rawMsg !== '' && ! in_array(strtolower($rawMsg), ['this action is unauthorized.', 'forbidden'], true))
        ? $rawMsg
        : 'Akun Anda tidak memiliki kewenangan untuk membuka halaman atau mengakses data tersebut. Silakan kembali ke Dashboard sesuai peran Anda.';
@endphp
@extends('errors.layout', ['tone' => 'red'])
@section('title', '403 - Akses Ditolak')
@section('badge', 'KODE 403')
@section('heading', 'Akses Tidak Diizinkan')
@section('message', $pesan403)
@section('illustration')
<svg width="110" height="86" viewBox="0 0 110 86" fill="none" xmlns="http://www.w3.org/2000/svg">
    <ellipse cx="55" cy="78" rx="34" ry="5" fill="#E2E8F0"/>
    <path d="M55 12L83 23V43C83 58 71 68.5 55 73.5C39 68.5 27 58 27 43V23L55 12Z" fill="#FEF2F2" stroke="#0B254D" stroke-width="2.5" stroke-linejoin="round"/>
    <circle cx="55" cy="43" r="13" fill="#FFFFFF" stroke="#B91C1C" stroke-width="2.5"/>
    <line x1="46" y1="52" x2="64" y2="34" stroke="#B91C1C" stroke-width="2.5" stroke-linecap="round"/>
</svg>
@endsection