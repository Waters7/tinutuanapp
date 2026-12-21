@extends('layouts.app')
@section('title','Surat dan disposisi')
@section('content')
@include('layanan.gaya')
<div class="lt flow">
<h1>Surat dan disposisi</h1>
<nav class="tabs"><a href="?jenis=masuk" class="{{ $masuk?'on':'' }}">Surat masuk</a><a href="?jenis=keluar" class="{{ !$masuk?'on':'' }}">Surat keluar</a></nav>
<div class="split">
<section class="flow">
<form class="card row" method="get">
<input type="hidden" name="jenis" value="{{ $masuk?'masuk':'keluar' }}">
<label style="flex:1">Nomor, perihal atau instansi<input name="q" value="{{ request('q') }}"></label>
<label>Tanggal<input type="date" name="tanggal" value="{{ request('tanggal') }}"></label><button class="btn">Cari</button></form>
@forelse($daftar as $r)
<article class="card flow">
<div class="between"><b>{{ $r->nomor_surat }}</b><span class="pill">{{ $r->tanggal_surat }}</span></div>
<div><h3>{{ $r->perihal }}</h3><p>{{ $r->asal??$r->tujuan }}</p>
<small>{{ $masuk?'Agenda '.$r->nomor_agenda.' · Diterima '.$r->tanggal_terima:'Ditandatangani '.$r->penandatangan }}</small></div>
@if($r->file_path)<a href="{{ berkas($r->file_path) }}">Buka surat PDF</a>@endif
@if($masuk)
@foreach($r->disposisi as $d)<p><b>{{ $unit[$d->ke_unit_id] }}</b> · {{ $d->catatan }}</p>@endforeach
<details><summary>Tambah disposisi</summary><form class="flow" method="post" action="/panel/surat/{{ $r->id }}/disposisi">@csrf
<label>Unit tujuan<select name="ke_unit_id">@foreach($unit as $id=>$nama)<option value="{{ $id }}">{{ $nama }}</option>@endforeach</select></label>
<label>Catatan<textarea name="catatan" required></textarea></label><button class="btn">Catat disposisi</button></form></details>
@endif
</article>
@empty
<div class="kosong">Belum ada surat yang sesuai.</div>
@endforelse
{{ $daftar->links() }}
</section>
<aside class="card"><form method="post" class="flow" enctype="multipart/form-data" action="/panel/surat/{{ $masuk?'masuk':'keluar' }}">@csrf
<h2>Catat surat {{ $masuk?'masuk':'keluar' }}</h2>
@if($masuk)
<label>Nomor surat<input name="nomor_surat" required></label><label>Asal surat<input name="asal" required></label>
<label>Tanggal diterima<input type="date" name="tanggal_terima" value="{{ now('Asia/Makassar')->toDateString() }}" required></label>
@else
<label>Kode klasifikasi<input name="kode_klasifikasi" required></label>
<label>Tujuan<input name="tujuan" required></label>
<label>Penandatangan<input name="penandatangan" required></label>
@endif
<label>Tanggal surat<input type="date" name="tanggal_surat" value="{{ now('Asia/Makassar')->toDateString() }}" required></label>
<label>Perihal<input name="perihal" required></label>
<label>Surat PDF (opsional)<input type="file" accept=".pdf" name="file"></label>
<button class="btn">Simpan dan buat nomor</button></form></aside>
</div></div>
@endsection