@php
    $kode = (isset($exception) && method_exists($exception, 'getStatusCode')) ? $exception->getStatusCode() : 400;
@endphp
@extends('errors.layout', ['tone' => 'blue'])
@section('title', $kode . ' - Permintaan Tidak Dapat Diproses')
@section('badge', 'KODE ' . $kode)
@section('heading', 'Permintaan Tidak Dapat Diproses')
@section('message', 'Permintaan yang dikirim tidak dapat diproses oleh sistem. Silakan kembali ke Dashboard atau ulangi langkah sebelumnya.')