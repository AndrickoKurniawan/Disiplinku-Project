@extends('errors.layout', ['tone' => 'amber'])
@section('title', '405 - Akses Halaman Tidak Sesuai')
@section('badge', 'KODE 405')
@section('heading', 'Permintaan Tidak Dapat Dibuka Langsung')
@section('message', 'Tautan ini hanya digunakan untuk memproses pengiriman formulir dari dalam aplikasi dan tidak dapat dibuka langsung melalui bilah alamat browser.')
@section('illustration')
<svg width="110" height="86" viewBox="0 0 110 86" fill="none" xmlns="http://www.w3.org/2000/svg">
    <ellipse cx="55" cy="78" rx="34" ry="5" fill="#E2E8F0"/>
    <rect x="23" y="20" width="64" height="48" rx="10" fill="#F8FAFC" stroke="#0B254D" stroke-width="2.5"/>
    <line x1="23" y1="33" x2="87" y2="33" stroke="#CBD5E1" stroke-width="2"/>
    <path d="M47 46L63 58M63 46L47 58" stroke="#D4A039" stroke-width="3" stroke-linecap="round"/>
</svg>
@endsection