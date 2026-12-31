@extends('layouts.app')
@section('title','Minta bantuan')
@section('publik','1')
@section('content')
@include('layanan.gaya')
<div class="lt"><section class="hp">
<header class="tiket"><div class="between"><a href="/" aria-label="Kembali ke beranda"><x-heroicon-o-arrow-left width="24"/></a><b>@include('layouts.tanda')</b></div>
<h1>Minta bantuan</h1><span>Khusus pegawai Poltekkes Kemenkes Manado, tanpa login. <a href="{{ route('bantuan.cek') }}">Cek permintaan saya</a></span></header>
@if($terkirim = session('terkirim'))
<div class="flow"><section class="card flow" role="status">
<div><h2>Permintaan {{ $terkirim['kode'] }} terkirim</h2>
<p>{{ $terkirim['jenis'] === 'scan' ? 'Antarkan dokumennya ke meja layanan terpadu dan sebutkan kode ini.' : 'Petugas layanan terpadu akan mengerjakannya.' }}</p>
<p class="muted">Simpan kode ini untuk mengecek kemajuannya. Hasilnya dikirim ke nomor WhatsApp Anda.</p></div>
<a class="btn" href="{{ route('bantuan.cek', ['kode' => $terkirim['kode']]) }}">Cek kemajuan</a>
<a href="{{ route('bantuan') }}">Buat permintaan lain</a>
</section></div>
@else
@include('layanan.form-tiket', ['publik' => true])
@endif
</section></div>
@endsection
