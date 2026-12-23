@extends('errors.layout', ['tone' => 'red'])
@section('title', '500 - Kendala Pemrosesan Sistem')
@section('badge', 'KODE 500')
@section('heading', 'Kendala Pemrosesan Sistem')
@section('message', 'Mohon maaf, server mengalami kendala teknis saat memproses permintaan Anda. Silakan muat ulang halaman atau coba kembali beberapa saat lagi.')
@section('note', 'Data yang telah tersimpan sebelumnya tetap aman di sistem.')
@section('illustration')
<svg width="116" height="90" viewBox="0 0 116 90" fill="none" xmlns="http://www.w3.org/2000/svg">
    <ellipse cx="56" cy="81" rx="36" ry="5" fill="#E2E8F0"/>
    <rect x="20" y="28" width="64" height="20" rx="6" fill="#F8FAFC" stroke="#29569B" stroke-width="2"/>
    <rect x="20" y="54" width="64" height="20" rx="6" fill="#FFFFFF" stroke="#0B254D" stroke-width="2"/>
    <circle cx="32" cy="38" r="3" fill="#D4A039"/>
    <circle cx="32" cy="64" r="3" fill="#16A34A"/>
    <line x1="42" y1="38" x2="72" y2="38" stroke="#94A3B8" stroke-width="3" stroke-linecap="round"/>
    <line x1="42" y1="64" x2="72" y2="64" stroke="#CBD5E1" stroke-width="3" stroke-linecap="round"/>
    <g class="spin-gentle">
        <circle cx="84" cy="34" r="13" fill="#FEF3C7" stroke="#D4A039" stroke-width="2.5"/>
        <circle cx="84" cy="34" r="4.5" fill="#FFFFFF" stroke="#B45309" stroke-width="2"/>
        <line x1="84" y1="17" x2="84" y2="21" stroke="#D4A039" stroke-width="3" stroke-linecap="round"/>
        <line x1="84" y1="47" x2="84" y2="51" stroke="#D4A039" stroke-width="3" stroke-linecap="round"/>
        <line x1="67" y1="34" x2="71" y2="34" stroke="#D4A039" stroke-width="3" stroke-linecap="round"/>
        <line x1="97" y1="34" x2="101" y2="34" stroke="#D4A039" stroke-width="3" stroke-linecap="round"/>
    </g>
</svg>
@endsection
@section('actions')
    <button type="button" onclick="window.location.reload()" class="btn btn-primary">Muat Ulang Halaman</button>
    <a href="{{ url('/dashboard') }}" class="btn btn-secondary">Kembali ke Dashboard</a>
@endsection