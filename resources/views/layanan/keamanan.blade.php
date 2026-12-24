@extends('layouts.app')
@section('title','Laporan kejadian')
@section('content')
@include('layanan.gaya')
<div class="lt"><div class="flow">
<div class="between">
<h1>Laporan kejadian</h1>
@if($jumlahBerat)
<a class="btn {{ $berat?'':'secondary' }}" href="{{ route('lapor.panel',['status'=>'baru','berat'=>1]) }}">Berat · {{ $jumlahBerat }} perlu ditindaklanjuti</a>
@endif
</div>
<nav aria-label="Status laporan" class="tabs">
<a href="{{ route('lapor.panel') }}" @class(['on'=>!$status && !request()->filled('laporan')])>Semua</a>
@foreach(\App\Domain\Keamanan\StatusLaporan::cases() as $pilihan)
<a href="{{ route('lapor.panel',['status'=>$pilihan->value]) }}" @class(['on'=>!$berat && $status===$pilihan])>{{ ucfirst($pilihan->value) }}</a>
@endforeach
</nav>
@forelse($daftar as $item)
<article class="card flow">
<div class="between"><h2>#{{ $item->id }} · {{ ucfirst($item->kategori) }} di {{ $item->lokasi }}</h2>
<span class="pill {{ $item->status==='selesai'?'':($item->tingkat==='berat'?'merah':'kuning') }}">{{ ucfirst($item->tingkat) }} · {{ $item->status }}</span></div>
<div><small>{{ $item->nama_petugas }} · {{ $item->pos->nama }} · {{ $item->waktu_kejadian->tz('Asia/Makassar')->translatedFormat('d M Y H.i') }} WITA @if($item->lat!==null) · GPS {{ $item->lat }}, {{ $item->lng }} @endif</small>
<p>{{ $item->kronologi }}</p>
@if($item->pihak_terlibat)<small>Pihak terlibat · {{ $item->pihak_terlibat }}</small>@endif</div>
<div class="row">@foreach($item->foto as $foto)<a href="{{ berkas($foto->path) }}"><img class="thumb" alt="Foto kejadian" src="{{ berkas($foto->path) }}"></a>@endforeach</div>
@foreach($item->tindakan as $t)
<div>
<small>{{ $loop->first?'Tindak lanjut':'Penyelesaian' }} · {{ $t->petugas->name }} · {{ $t->created_at->tz('Asia/Makassar')->translatedFormat('d M Y H.i') }} WITA</small>
<p>{{ $t->catatan }}</p>
</div>
@endforeach
@if($item->status!=='selesai')
<form method="post" action="{{ route('lapor.tindak',$item->id) }}" class="row">@csrf
<input type="hidden" name="status" value="{{ $item->status }}">
<label style="flex:1">Catatan tindak lanjut<input name="catatan" required></label>
<button class="btn">{{ $item->status==='baru'?'Tindak lanjuti':'Tandai selesai' }}</button></form>
@endif
@if($item->berita)
<div class="between">
<strong>Berita acara · {{ $item->berita->nomor }}</strong>
<a class="btn secondary" href="{{ route('lapor.pdf',$item) }}" target="_blank" rel="noopener">Buka PDF tersimpan</a>
</div>
<details><summary style="cursor:pointer">Sunting draf berita acara</summary>
<form class="flow" method="post" target="_blank" action="{{ route('lapor.draf',$item) }}">@csrf
<label>Isi berita acara<textarea rows="9" name="isi" required maxlength="15000">{{ $item->berita->isi }}</textarea></label>
<button class="btn">Simpan dan cetak PDF</button></form></details>
@endif
</article>
@empty
<div class="kosong">Belum ada laporan kejadian.</div>
@endforelse
{{ $daftar->links() }}
</div></div>
@endsection
