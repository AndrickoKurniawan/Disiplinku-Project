@php
    $kode = (isset($exception) && method_exists($exception, 'getStatusCode')) ? $exception->getStatusCode() : 500;
@endphp
@extends('errors.layout', ['tone' => 'red'])
@section('title', $kode . ' - Gangguan Layanan Server')
@section('badge', 'KODE ' . $kode)
@section('heading', 'Gangguan Layanan Server')
@section('message', 'Mohon maaf, layanan server sedang mengalami kendala sementara. Silakan muat ulang halaman beberapa saat lagi.')
@section('note', 'Data yang telah tersimpan sebelumnya tetap aman di sistem.')
@section('actions')
    <button type="button" onclick="window.location.reload()" class="btn btn-primary">Muat Ulang Halaman</button>
    <a href="{{ url('/dashboard') }}" class="btn btn-secondary">Kembali ke Dashboard</a>
@endsection