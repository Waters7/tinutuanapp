@extends('layouts.app')
@section('title','Cek permintaan bantuan')
@section('publik','1')
@section('content')
@include('layanan.gaya')
<div class="lt"><section class="hp">
<header class="tiket"><div class="between"><a href="/" aria-label="Kembali ke beranda"><x-heroicon-o-arrow-left width="24"/></a><b>@include('layouts.tanda')</b></div>
<h1>{{ $tiket ? 'Hasil bantuan' : 'Cek permintaan bantuan' }}</h1><span>{{ $tiket ? 'Tautan ini hanya untuk '.$tiket->nama_pemohon.' dan berlaku 7 hari.' : 'Lihat apakah permintaan Anda sudah dikerjakan layanan terpadu.' }}</span></header>
<div class="flow">
@if($hasil)
<article class="card flow">
<div class="between"><b>{{ $hasil['kode'] }}</b><span class="pill {{ ['belum' => 'kuning', 'proses' => 'kuning'][$hasil['status']] ?? '' }}">{{ ['belum' => 'Menunggu petugas', 'proses' => 'Sedang dikerjakan', 'selesai' => 'Selesai'][$hasil['status']] }}</span></div>
<p><b>{{ \App\Domain\Tiket\Tiket::JENIS[$hasil['jenis']] }}</b><small>Dibutuhkan {{ $hasil['tenggat'] }}</small></p>
@if($hasil['status'] === 'proses')
<div><progress aria-label="Kemajuan" value="{{ $hasil['selesai'] }}" max="{{ max(1, $hasil['total']) }}"></progress><small>{{ $hasil['selesai'] }} dari {{ $hasil['total'] }} {{ $hasil['satuan'] }}</small></div>
@elseif($hasil['status'] === 'belum' && $hasil['jenis'] === 'scan')
<p>Antarkan dokumennya ke meja layanan terpadu dan sebutkan kode ini.</p>
@elseif($hasil['status'] === 'selesai' && ! $tiket)
<p>Tautan hasilnya dikirim petugas ke WhatsApp Anda. Belum menerimanya? Hubungi layanan terpadu dan sebutkan kode ini.</p>
@endif
@if($tiket)
@if($tiket->catatan_hasil)<div><small>Catatan petugas</small><p style="white-space:pre-wrap">{{ $tiket->catatan_hasil }}</p></div>@endif
@if($tiket->hasil_path)<a class="btn" href="{{ $tiket->tautanHasil('pdf') }}">Unduh hasil PDF</a>@endif
@if($tiket->kontak_count)<a class="btn {{ $tiket->hasil_path ? 'secondary' : '' }}" href="{{ $tiket->tautanHasil('xlsx') }}">Unduh hasil panggilan (Excel)</a>@endif
@endif
</article>
@endif
@unless($tiket)
<form class="card flow" method="post" action="{{ route('bantuan.cek') }}">@csrf
<label>Kode permintaan<input name="kode" required maxlength="60" value="{{ old('kode', request('kode', $hasil['kode'] ?? '')) }}" placeholder="Contoh TK-0001" autocomplete="off" autocapitalize="characters"></label>
<label>Nomor WhatsApp<input name="no_wa" type="tel" inputmode="tel" required maxlength="20" value="{{ old('no_wa') }}" placeholder="081234567890" autocomplete="tel"></label>
<button class="btn">Cek kemajuan</button>
<a href="{{ route('bantuan') }}">Belum mengajukan? Isi formulirnya</a>
</form>
@endunless
</div></section></div>
@endsection
