<!doctype html>
<html lang="id"><head><meta charset="utf-8"><style>body{font:12px/1.55 DejaVu Sans,sans-serif;color:#1f2824}h1,h2,header{text-align:center;margin:3px}header{border-bottom:2px solid #172a20;padding-bottom:9px;margin-bottom:17px}td{vertical-align:top;padding:4px 10px}table{width:100%}.foto{max-width:270px;max-height:210px;margin:8px}.ttd{page-break-inside:avoid;text-align:center}</style></head><body>
<header>KEMENTERIAN KESEHATAN REPUBLIK INDONESIA<h2>POLTEKKES KEMENKES MANADO</h2></header>
<h1>Berita Acara Kejadian</h1><center>Nomor {{ $item->berita->nomor }}</center>
<table><tr><td>Hari dan waktu</td><td>{{ $item->waktu_kejadian->tz('Asia/Makassar')->locale('id')->translatedFormat('l, d F Y H.i') }} WITA</td></tr>
<tr><td>Lokasi</td><td>{{ $item->lokasi }} {{ $item->lat }} {{ $item->lng }}</td></tr>
<tr><td>Pelapor</td><td>{{ $item->nama_petugas }} · {{ $pos->nama }}</td></tr>
<tr><td>Jenis kejadian</td><td>{{ \App\Domain\Keamanan\Laporan::KATEGORI[$item->kategori] }} · {{ ucfirst($item->tingkat) }}</td></tr></table>
<h3>Kronologi dan keterangan</h3>
<div style="white-space:pre-wrap">{{ $item->berita->isi }}</div>
<h3>Tindakan yang telah diambil</h3>
@forelse($item->tindakan as $t)
<p><strong>{{ $t->petugas->name }} · {{ $t->created_at->tz('Asia/Makassar')->locale('id')->translatedFormat('d F Y H.i') }} WITA</strong><br>{{ $t->catatan }}</p>
@empty<p>.............................................................................................................</p>@endforelse
<table class="ttd"><tr><td>Petugas jaga<br><br><br><br>{{ $item->nama_petugas }}</td><td>Kepala keamanan<br><br><br><br>.............................</td><td>Mengetahui<br><br><br><br>.............................</td></tr></table>
<h3>Lampiran foto</h3>
@foreach($item->foto as $foto)
@php($disk=Storage::disk('local'))
@if($disk->exists($foto->path))
<img class="foto" src="data:{{ $disk->mimeType($foto->path) }};base64,{{ base64_encode($disk->get($foto->path)) }}">
@endif
@endforeach
</body></html>
