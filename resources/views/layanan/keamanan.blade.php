@extends('layouts.app')
@section('title','Laporan kejadian')
@section('content')
@include('layanan.gaya')
<div class="lt"><div class="flow">
<div class="between">
<h1>Laporan kejadian</h1>
<a class="btn secondary" href="/lapor">Buat laporan</a>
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
<form class="card row" method="get">
@if($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif
@if($berat)<input type="hidden" name="berat" value="1">@endif
<label style="flex:1 1 200px">Cari laporan<input type="search" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Lokasi, kronologi, atau petugas"></label>
<label>Jenis<select name="kategori"><option value="">Semua jenis</option>@foreach(\App\Domain\Keamanan\Laporan::KATEGORI as $jenis=>$label)<option value="{{ $jenis }}" @selected(request('kategori')===$jenis)>{{ $label }}</option>@endforeach</select></label>
<label>Pos<select name="pos"><option value="">Semua pos</option>@foreach($pos as $id=>$nama)<option value="{{ $id }}" @selected(request('pos')==$id)>{{ $nama }}</option>@endforeach</select></label>
<label>Dari<input type="date" name="mulai" value="{{ request('mulai') }}"></label>
<label>Sampai<input type="date" name="sampai" value="{{ request('sampai') }}"></label>
<button class="btn" style="align-self:end">Cari</button>
<a href="{{ route('lapor.panel') }}">Atur ulang</a>
@include('layouts.unduh')
</form>
@forelse($daftar as $item)
<article class="card flow">
<div class="between"><h2>#{{ $item->id }} · {{ \App\Domain\Keamanan\Laporan::KATEGORI[$item->kategori] }} di {{ $item->lokasi }}</h2>
<span class="pill {{ $item->status==='selesai'?'':($item->tingkat==='berat'?'merah':'kuning') }}">{{ ucfirst($item->tingkat) }} · {{ $item->status }}</span></div>
<div><small>{{ $item->nama_petugas }} · {{ $item->pos->nama }} · {{ $item->waktu_kejadian->tz('Asia/Makassar')->translatedFormat('d M Y H.i') }} WITA @if($item->lat!==null) · GPS {{ $item->lat }}, {{ $item->lng }} @endif</small>
<p>{{ $item->kronologi }}</p>
@if($item->ringkasanTamu())<small>Tamu eksternal · {{ $item->ringkasanTamu() }}</small>@endif
@if($item->pihak_terlibat)<small>Pihak terlibat · {{ $item->pihak_terlibat }}</small>@endif</div>
<div class="row">@foreach($item->foto as $foto)<a href="{{ berkas($foto->path) }}"><img class="thumb" alt="Foto kejadian" src="{{ berkas($foto->path) }}"></a>@endforeach</div>
@foreach($item->tindakan as $t)
<div>
<small>{{ $loop->first?'Tindak lanjut':($loop->last && $item->status==='selesai'?'Penyelesaian':'Perkembangan') }} · {{ $t->petugas->name }} · {{ $t->created_at->tz('Asia/Makassar')->translatedFormat('d M Y H.i') }} WITA</small>
<p>{{ $t->catatan }}</p>
</div>
@endforeach
@can('kelola keamanan')
@if($item->status!=='selesai')
<form method="post" action="{{ route('lapor.tindak',$item->id) }}" class="row">@csrf
<input type="hidden" name="status" value="{{ $item->status }}">
<label style="flex:1">Catatan tindak lanjut<input name="catatan" required></label>
@if($item->status==='ditindaklanjuti')<button class="btn secondary" name="catat" value="1">Catat perkembangan</button>@endif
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
@else
<form method="post" action="{{ route('lapor.berita',$item->id) }}">@csrf<button class="btn secondary">Buat berita acara</button></form>
@endif
@endcan
</article>
@empty
<div class="kosong">Belum ada laporan kejadian.</div>
@endforelse
{{ $daftar->links() }}
</div></div>
@endsection
