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
<label style="flex:1 1 215px">Nomor, perihal atau instansi<input type="search" name="q" value="{{ request('q') }}"></label>
<label>{{ $masuk?'Tanggal surat atau terima':'Tanggal surat' }}<input type="date" name="tanggal" value="{{ request('tanggal') }}"></label>
@if($masuk)
<label>Disposisi<select name="disposisi">
@foreach([''=>'Semua status','belum'=>'Belum didisposisikan','baru'=>'Baru','diproses'=>'Diproses','selesai'=>'Selesai'] as $id=>$label)
<option value="{{ $id }}" @selected(request('disposisi')===$id)>{{ $label }}</option>
@endforeach
</select></label>
<label>Unit tujuan<select name="unit">
<option value="">Semua unit</option>
@foreach($unit as $id=>$nama)<option value="{{ $id }}" @selected(request('unit')==$id)>{{ $nama }}</option>@endforeach
</select></label>
@endif
<button class="btn" style="align-self:end">Cari</button>
<a href="{{ route('surat.index',['jenis'=>$masuk?'masuk':'keluar']) }}">Atur ulang</a></form>
@forelse($daftar as $r)
<article class="card flow">
<div class="between"><b>{{ $r->nomor_surat }}</b><span class="pill">{{ $r->tanggal_surat }}</span></div>
<div><h3>{{ $r->perihal }}</h3><p>{{ $r->asal??$r->tujuan }}</p>
<small>{{ $masuk?'Agenda '.$r->nomor_agenda.' · Diterima '.$r->tanggal_terima:'Ditandatangani '.$r->penandatangan }}</small></div>
@if($r->file_path)<a href="{{ berkas($r->file_path) }}">Buka surat PDF</a>@endif
@if($masuk)
@forelse($r->disposisi as $d)
<div class="pilihan">
<div class="between"><b>{{ $unit[$d->ke_unit_id] }}</b>
<span class="pill {{ $d->status==='selesai'?'':'kuning' }}">{{ ucfirst($d->status) }}</span></div>
<p style="white-space:pre-wrap">{{ $d->catatan }}</p>
<div class="between"><small>Diperbarui {{ $d->updated_at?->tz('Asia/Makassar')->format('d M Y H.i') }} WITA</small>
@if($d->status!=='selesai')
<form method="post" action="{{ route('surat.tahap',[$r,$d->id]) }}">@csrf
<input type="hidden" name="status" value="{{ $d->status }}">
<button class="btn secondary">{{ $d->status==='baru'?'Mulai proses':'Selesaikan disposisi' }}</button>
</form>
@endif
</div></div>
@empty
<small>Belum didisposisikan</small>
@endforelse
@php($tersedia=$unit->except($r->disposisi->where('status','!=','selesai')->pluck('ke_unit_id')->all()))
@php($ulangi=old('surat_id')==$r->id)
@if($tersedia->isNotEmpty())
<details @if($ulangi) open @endif><summary>Tambah disposisi</summary><form class="flow" method="post" action="{{ route('surat.disposisi',$r) }}">@csrf
<input type="hidden" name="surat_id" value="{{ $r->id }}">
<label>Unit tujuan<select name="ke_unit_id" required><option value="">Pilih unit</option>@foreach($tersedia as $id=>$nama)<option value="{{ $id }}" @selected($ulangi && old('ke_unit_id')==$id)>{{ $nama }}</option>@endforeach</select></label>
<label>Catatan<textarea name="catatan" maxlength="6000" required>{{ $ulangi?old('catatan'):'' }}</textarea></label><button class="btn">Catat disposisi</button></form></details>
@endif
@endif
</article>
@empty
<div class="kosong">Belum ada surat yang sesuai.</div>
@endforelse
{{ $daftar->links() }}
</section>
<aside class="card"><form method="post" class="flow" enctype="multipart/form-data" action="{{ route($masuk?'surat.masuk':'surat.keluar') }}">@csrf
<h2>Catat surat {{ $masuk?'masuk':'keluar' }}</h2>
@if($masuk)
<label>Nomor surat<input name="nomor_surat" value="{{ old('nomor_surat') }}" required></label><label>Asal surat<input name="asal" value="{{ old('asal') }}" required></label>
<label>Tanggal diterima<input type="date" name="tanggal_terima" value="{{ old('tanggal_terima',now('Asia/Makassar')->toDateString()) }}" required></label>
@else
<label>Kode klasifikasi<input name="kode_klasifikasi" value="{{ old('kode_klasifikasi') }}" required></label>
<label>Tujuan<input name="tujuan" value="{{ old('tujuan') }}" required></label>
<label>Penandatangan<input name="penandatangan" value="{{ old('penandatangan') }}" required></label>
@endif
<label>Tanggal surat<input type="date" name="tanggal_surat" value="{{ old('tanggal_surat',now('Asia/Makassar')->toDateString()) }}" required></label>
<label>Perihal<input name="perihal" value="{{ old('perihal') }}" required></label>
<label>Surat PDF (opsional)<input type="file" accept=".pdf" name="file"></label>
<button class="btn">Simpan dan buat nomor</button></form></aside>
</div></div>
@endsection
