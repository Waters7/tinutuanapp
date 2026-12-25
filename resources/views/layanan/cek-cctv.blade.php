@extends('layouts.app')
@section('title','Cek akses CCTV')
@section('publik','1')
@section('content')
@include('layanan.gaya')
<div class="lt"><section class="hp">
<header class="tiket"><div class="between"><a href="/" aria-label="Kembali ke beranda"><x-heroicon-o-arrow-left width="24"/></a><b>@include('layouts.tanda')</b></div>
<h1>Cek akses CCTV</h1><span>Lihat apakah pengajuan Anda sudah dikonfirmasi ketua tim.</span></header>
<div class="flow">
@if($hasil = session('hasil'))
<article class="card flow">
<div class="between"><b>{{ $hasil['kode'] }}</b><span class="pill {{ ['diajukan' => 'kuning', 'ditolak' => 'merah'][$hasil['status']] ?? '' }}">{{ $hasil['label'] }}</span></div>
<p>{{ $hasil['titik'] }}, {{ $hasil['lokasi'] }}<small>{{ $hasil['rentang'] }}</small></p>
@if($hasil['catatan'])<p><small>Catatan ketua tim</small>{{ $hasil['catatan'] }}</p>@endif
@if($hasil['status'] === 'disetujui')<p><b>Datang ke pos security {{ $hasil['lokasi'] }} dengan menunjukkan kode ini dan kartu identitas.</b></p>@endif
</article>
@endif
<form class="card flow" method="post" action="{{ route('cctv.cek') }}">@csrf
<label>Kode pengajuan<input name="kode" required maxlength="60" value="{{ old('kode', request('kode')) }}" placeholder="Contoh CC-261225-001" autocomplete="off"></label>
<label>Nomor WhatsApp<input name="no_wa" type="tel" inputmode="tel" required maxlength="20" value="{{ old('no_wa') }}" placeholder="081234567890" autocomplete="tel"></label>
<button class="btn">Cek status</button>
<a href="{{ route('cctv.form') }}">Belum mengajukan? Isi formulirnya</a>
</form>
</div></section></div>
@endsection
