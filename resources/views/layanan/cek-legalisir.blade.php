@extends('layouts.app')
@section('title','Cek legalisir')
@section('publik','1')
@section('content')
@include('layanan.gaya')
<div class="lt"><section class="hp">
<header class="tiket"><div class="between"><a href="/" aria-label="Kembali ke beranda"><x-heroicon-o-arrow-left width="24"/></a><b>@include('layouts.tanda')</b></div>
<h1>Cek legalisir</h1><span>Lihat apakah dokumen Anda sudah siap diambil.</span></header>
<div class="flow">
@if($hasil = session('hasil'))
<article class="card flow">
<div class="between"><b>{{ $hasil['nomor'] }}</b><span class="pill {{ $hasil['status']==='siap_diambil'?'kuning':'' }}">{{ ucfirst(str_replace('_',' ',$hasil['status'])) }}</span></div>
<p>{{ ucfirst($hasil['jenis_dokumen']) }} · {{ $hasil['jumlah_lembar'] }} lembar</p>
<ol style="margin:0;padding-left:20px">
@foreach($tahapan as $tahap)
<li @if($tahap->value===$hasil['status']) aria-current="step" style="font-weight:800;color:var(--hijau)" @endif>{{ ucfirst(str_replace('_',' ',$tahap->value)) }}</li>
@endforeach
</ol>
@if($hasil['status']==='siap_diambil')<p><b>Silakan ambil di Layanan Terpadu dengan menyebutkan nomor ini.</b></p>@endif
<small>Diperbarui {{ $hasil['diperbarui'] }} WITA</small>
</article>
@endif
<form class="card flow" method="post" action="{{ route('legalisir.cek') }}">@csrf
<label>Nomor legalisir<input name="nomor" required maxlength="255" value="{{ old('nomor') }}" placeholder="Contoh 001/LGL/PKK/XII/2026" autocomplete="off"></label>
<label>NIM<input name="nim" required maxlength="30" value="{{ old('nim') }}" autocomplete="off"></label>
<button class="btn">Cek status</button>
<small>Nomor legalisir diberikan petugas saat permohonan diterima.</small>
</form>
</div></section></div>
@endsection
