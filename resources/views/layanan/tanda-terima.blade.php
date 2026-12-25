<!doctype html>
<html lang="id"><head><meta charset="utf-8"><style>body{font:12px/1.55 DejaVu Sans,sans-serif;color:#1f2824}h1,h2,header{text-align:center;margin:3px}h1{font-size:19px}h2{font-size:15px}header{border-bottom:2px solid #172a20;padding-bottom:9px;margin-bottom:17px}table{width:100%;border-collapse:collapse;margin-top:16px}td{vertical-align:top;padding:7px 10px}.isi td{border:1px solid #c9d3cc}.isi td:first-child{width:32%;color:#55655d}.ttd{page-break-inside:avoid;text-align:center;margin-top:30px}.ttd td{width:50%}</style></head><body>
<header>KEMENTERIAN KESEHATAN REPUBLIK INDONESIA<h2>POLTEKKES KEMENKES MANADO</h2></header>
<h1>Tanda Terima Surat</h1><center>Nomor agenda {{ $surat->nomor_agenda }}</center>
@php($tanggal=fn($nilai)=>\Carbon\CarbonImmutable::parse($nilai)->locale('id')->translatedFormat('l, j F Y'))
<table class="isi">
<tr><td>Dari</td><td><b>{{ $surat->asal }}</b></td></tr>
<tr><td>Kepada</td><td><b>{{ $surat->kepada ?: '—' }}</b></td></tr>
<tr><td>Nomor surat</td><td>{{ $surat->nomor_surat }}</td></tr>
<tr><td>Perihal</td><td>{{ $surat->perihal }}</td></tr>
<tr><td>Tanggal surat</td><td>{{ $tanggal($surat->tanggal_surat) }}</td></tr>
<tr><td>Diterima</td><td>{{ $tanggal($surat->tanggal_terima) }}</td></tr>
<tr><td>Dicatat</td><td>{{ $surat->created_at->tz('Asia/Makassar')->format('d/m/Y H.i') }} WITA</td></tr>
</table>
<table class="ttd"><tr><td>Yang menyerahkan<br><br><br><br><br>{{ $surat->pengantar ?: '.............................' }}</td><td>Yang menerima<br><br><br><br><br>{{ $surat->penerima?->name ?: '.............................' }}</td></tr></table>
</body></html>