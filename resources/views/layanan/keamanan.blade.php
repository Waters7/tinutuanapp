@extends('layouts.app')
@section('title','Laporan kejadian')
@section('content')
@include('layanan.gaya')
<div class="lt flow">
<h1>Laporan kejadian</h1>
@forelse($daftar as $item)
<article class="card flow">
<div class="between"><h2>#{{ $item->id }} · {{ ucfirst($item->kategori) }} di {{ $item->lokasi }}</h2>
<span class="pill {{ $item->tingkat==='berat'?'merah':'kuning' }}">{{ ucfirst($item->tingkat) }} · {{ $item->status }}</span></div>
<div><small>{{ $item->nama_petugas }} · {{ $item->waktu_kejadian->tz('Asia/Makassar')->translatedFormat('d M Y H.i') }} WITA · {{ $item->lat }} {{ $item->lng }}</small>
<p>{{ $item->kronologi }}</p>
@if($item->pihak_terlibat)<small>Pihak terlibat · {{ $item->pihak_terlibat }}</small>@endif</div>
<div class="row">@foreach($item->foto as $foto)<a href="{{ berkas($foto->path) }}"><img class="thumb" alt="Foto kejadian" src="{{ berkas($foto->path) }}"></a>@endforeach</div>
@foreach($item->tindakan as $t)<p>Tindak lanjut · {{ $t->catatan }}</p>@endforeach
@if($item->status!=='selesai')
<form method="post" action="/panel/laporan-kejadian/{{ $item->id }}/tindak" class="row">@csrf
<input type="hidden" name="status" value="{{ $item->status }}">
<label style="flex:1">Catatan tindak lanjut<input name="catatan" required></label>
<button class="btn">{{ $item->status==='baru'?'Tindak lanjuti':'Tandai selesai' }}</button></form>
@endif
@if($item->berita)
<details><summary>Berita acara · {{ $item->berita->nomor }}</summary>
<form class="flow" method="post" target="_blank" action="/panel/laporan-kejadian/{{ $item->id }}/draf">@csrf
<label>Isi berita acara<textarea rows="9" name="isi" required>{{ $item->berita->isi }}</textarea></label>
<button class="btn">Simpan dan cetak PDF</button></form></details>
@endif
</article>
@empty
<div class="kosong">Belum ada laporan kejadian.</div>
@endforelse
{{ $daftar->links() }}
</div>
@endsection