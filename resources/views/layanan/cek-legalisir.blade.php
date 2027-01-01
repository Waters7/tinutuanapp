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
@if(count($hasil) > 1)<p>Nomor antrian dipakai ulang setiap hari. Cocokkan dengan tanggal Anda mengambil nomor.</p>@endif
@foreach($hasil as $h)
<article class="card flow">
<div class="between"><b>{{ $h['tanggal'] ? 'Antrian ' : '' }}{{ $h['nomor'] }}</b><span class="pill {{ $h['status']==='siap_diambil'?'kuning':'' }}">{{ ucfirst(str_replace('_',' ',$h['status'])) }}</span></div>
@if($h['tanggal'])<p><b>{{ $h['tanggal'] }}</b></p>@endif
<p>{{ ucfirst($h['jenis_dokumen']) }} · {{ $h['jumlah_lembar'] }} lembar</p>
<ol style="margin:0;padding-left:20px">
@foreach($tahapan as $tahap)
<li @if($tahap->value===$h['status']) aria-current="step" style="font-weight:800;color:var(--hijau)" @endif>{{ ucfirst(str_replace('_',' ',$tahap->value)) }}</li>
@endforeach
</ol>
@if($h['status']==='siap_diambil')<p><b>Silakan ambil di Layanan Terpadu dengan menyebutkan nomor ini{{ $h['tanggal'] ? ' dan tanggalnya' : '' }}.</b></p>@endif
<small>Diperbarui {{ $h['diperbarui'] }} WITA</small>
</article>
@endforeach
@endif
<form class="card flow" method="post" action="{{ route('legalisir.cek') }}">@csrf
<label>Nomor antrian<input name="nomor" required maxlength="255" value="{{ old('nomor') }}" placeholder="Contoh L-001" autocomplete="off" autocapitalize="characters" aria-describedby="bantuan-nomor"></label>
<button class="btn">Cek status</button>
<small id="bantuan-nomor">Tulis nomor antrian saat Anda menyerahkan permohonan. Nomor legalisir juga bisa dipakai.</small>
</form>
</div></section></div>
@endsection
