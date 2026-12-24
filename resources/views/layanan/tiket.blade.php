@extends('layouts.app')
@section('title',$staf?'Tiket bantuan pegawai':'Tiket bantuan saya')
@if(!$staf)
@section('publik','1')
@endif
@section('content')
@include('layanan.gaya')
<div class="lt">
@php($buat=!$staf&&request()->boolean('baru'))
@php($statuses=['belum'=>'Belum','proses'=>'Proses','selesai'=>'Selesai'])
@if(isset($kontak))
<section class="flow" style="max-width:960px;margin:auto">
<a href="{{ route($staf?'tiket.panel':'tiket.saya') }}">← Kembali ke daftar tiket</a>
<h1>{{ $item->status==='selesai'?'Hasil panggilan':'Daftar panggilan' }} · {{ $item->kode }}</h1>
@include('layanan.kartu-tiket',['status'=>$item->status,'teks'=>$statuses[$item->status]])
</section>
@elseif($staf)
<section class="flow">
<div><h1>Tiket bantuan pegawai</h1><p class="muted">Permintaan dari unit dan jurusan. Ambil tiket, perbarui progres, pemohon melihat statusnya langsung.</p></div>
<form class="row" method="get">
<input type="hidden" name="jenis" value="{{ request('jenis') }}">
<input type="hidden" name="saya" value="{{ (int)request()->boolean('saya') }}">
<label style="flex:1 1 220px">Cari tiket<input type="search" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Kode, pemohon, atau rincian"></label>
<label>Prioritas dan tenggat<select name="prioritas">
@foreach([''=>'Semua','mendesak'=>'Mendesak','hari_ini'=>'Tenggat hari ini','terlambat'=>'Lewat tenggat'] as $nilai=>$label)
<option value="{{ $nilai }}" @selected(request('prioritas')===$nilai)>{{ $label }}</option>
@endforeach
</select></label>
<button class="btn" style="align-self:end">Terapkan</button>
<a href="{{ route('tiket.panel') }}">Atur ulang</a>
</form>
<nav class="tabs">
@foreach([''=>'Semua']+$jenis as $k=>$judul)
<a href="{{ request()->fullUrlWithQuery(['jenis'=>$k]) }}" class="{{ (request('jenis')??'')===$k?'on':'' }}">{{ $judul }}</a>
@endforeach
<a href="{{ request()->fullUrlWithQuery(['saya'=>!request()->boolean('saya')]) }}" class="{{ request()->boolean('saya')?'on':'' }}" style="margin-left:auto">Milik saya</a>
</nav>
<div class="papan">
@foreach($statuses as $status=>$teks)
<div class="kolom flow">
<h2>{{ $teks }} <span class="pill">{{ count($daftar[$status]??[]) }}</span></h2>
@forelse($daftar[$status]??[] as $item)
@include('layanan.kartu-tiket')
@empty
<div class="kosong">Belum ada tiket.</div>
@endforelse
</div>
@endforeach
</div></section>
@else
<section class="hp">
<header class="tiket"><div class="between">
@if($buat)<a href="/tiket" aria-label="Kembali ke tiket saya"><x-heroicon-o-arrow-left width="24"/></a>@else<img src="/brand/logo.png" alt="Kemenkes Poltekkes Manado">@endif
<b>TINUTUAN</b></div>
<h1>{{ $buat?'Buat tiket bantuan':'Tiket bantuan saya' }}</h1>
<span class="muted">{{ auth()->user()->name }} · {{ auth()->user()->pegawai?->jabatan }}</span></header>
@if($buat)
<form method="post" action="/tiket" enctype="multipart/form-data" class="flow">@csrf

<h3>Pilih jenis bantuan</h3>
@foreach($jenis as $id=>$nama)
<label class="pilihan"><input required type="radio" name="jenis" value="{{ $id }}" @checked(old('jenis')===$id)>{{ $nama }}</label>
@endforeach
<label>Rincian<textarea name="rincian" placeholder="Jelaskan bantuan yang dibutuhkan" required>{{ old('rincian') }}</textarea></label>
<label>Jumlah pekerjaan atau lembar<input type="number" min="1" name="progres_total" value="{{ old('progres_total',1) }}"></label>
<label>Lampiran (opsional)<input type="file" name="lampiran" accept=".xlsx,.pdf,.png,.jpg,.jpeg,.webp"></label>
<small>Untuk menghubungi beberapa orang, unggah XLSX dengan kolom <b>nama, nim_atau_kode, no_wa</b>. Maksimal 5.000 kontak dalam satu lembar. Gunakan format teks untuk nomor WhatsApp dan NIM.</small>
<h3>Dibutuhkan kapan?</h3>
<div class="row">
@foreach(['hari_ini'=>'Hari ini','besok'=>'Besok','minggu_ini'=>'Minggu ini'] as $id=>$label)
<label class="pilihan"><input type="radio" name="tenggat" required value="{{ $id }}" @checked(old('tenggat','hari_ini')===$id)>{{ $label }}</label>
@endforeach
</div>
<label><input type="checkbox" name="mendesak" value="1" @checked(old('mendesak'))> Mendesak</label>
<div class="sticky"><button class="btn">Kirim tiket</button></div>
</form>
@else
<div class="flow">
<nav class="tiga">
@foreach($statuses as $id=>$label)
<a href="{{ request('status')===$id?'/tiket':'?status='.$id }}" class="{{ request('status')===$id?'on':'' }}">{{ $label }}<strong>{{ count($daftar[$id]??[]) }}</strong></a>
@endforeach
</nav>
@if(request('status'))<a href="/tiket">Tampilkan semua tiket</a>@endif
@foreach($statuses as $status=>$teks)
@if(!request('status')||request('status')===$status)
@foreach($daftar[$status]??[] as $item)
@include('layanan.kartu-tiket')
@endforeach
@endif
@endforeach
@if($daftar->isEmpty()||(request('status')&&!isset($daftar[request('status')])))<div class="kosong">Belum ada tiket.</div>@endif
<a href="/panel">← Kembali ke panel</a>
<div class="sticky"><a class="btn" href="?baru=1">＋ Buat tiket bantuan</a></div>
</div>
@endif
</section>
@endif
</div>
@endsection
