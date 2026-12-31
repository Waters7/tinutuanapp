@extends('kunjungan.base')
@section('title','QR survei layanan')
@push('styles')
<style>
.lembar-qr{width:min(100%,620px);margin:24px auto;padding:44px 32px;background:#fff;border-radius:18px;display:flex;flex-direction:column;align-items:center;gap:22px;text-align:center}
.lembar-qr h1{font-size:clamp(30px,6vw,46px);max-width:14ch}
.lembar-qr>p{font-size:19px;max-width:34ch}
.lembar-qr>svg{width:min(100%,380px);height:auto}
.lembar-qr ul{display:flex;flex-wrap:wrap;justify-content:center;gap:8px 22px;margin:0;padding:0;list-style:none;font-weight:700}
.lembar-qr .row{flex-wrap:wrap;justify-content:center}
.alat{display:flex;justify-content:center;gap:12px;padding:20px 16px 0}
@page{size:A4;margin:14mm}
@media print{body{background:#fff}.alat{display:none}.lembar-qr{margin:0 auto;padding:12mm 0;gap:9mm}.lembar-qr>svg{width:110mm}}
</style>
@endpush
@section('content')
<div class="alat"><a class="btn secondary" href="/panel">← Kembali</a><button type="button" class="btn" onclick="print()">Cetak QR survei</button></div>
<main class="lembar-qr">
    <div class="row"><img class="logo" src="/brand/logo.png" alt="Kemenkes Poltekkes Manado"><span class="brand">@include('layouts.tanda')</span></div>
    <h1>Bagaimana layanan kami?</h1>
    <p>Pindai dengan kamera HP, masukkan nomor antrian Anda, lalu beri nilai 1 sampai 5.</p>
    {!! kode_qr(route('survei'), 380) !!}
    <ul>@foreach(\App\Domain\Kunjungan\Survei::ASPEK as $nama)<li>{{ $nama }}</li>@endforeach</ul>
    <p class="muted">{{ preg_replace('~^https?://~', '', route('survei')) }}</p>
</main>
@endsection
