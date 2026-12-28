<!doctype html>
<html lang="id"><head><meta charset="utf-8"><style>@page{margin:24px 26px}body{font:10px/1.4 DejaVu Sans,sans-serif;color:#1f2824;margin:0}h1,h2,header{text-align:center;margin:2px}h1{font-size:16px}h2{font-size:14px}header{border-bottom:2px solid #172a20;padding-bottom:7px;margin-bottom:10px}table{width:100%;border-collapse:collapse}.jadwal{margin-top:10px}.jadwal th,.jadwal td{border:1px solid #9fafa5;text-align:center;padding:4px 0;font-size:9px}.jadwal .nama{text-align:left;padding:4px 6px}.jadwal th{background:#e1eee6}.jadwal small{font-size:7px;font-weight:normal;display:block}.jadwal .libur{color:#af3724}.P{background:#fff2cf}.S{background:#dcebfa}.M{background:#2f4a7c;color:#fff}.L{background:#e4e9e5}.jadwal tr{page-break-inside:avoid}.ket{margin-top:9px}.ttd{page-break-inside:avoid;text-align:center;margin-top:16px}.ttd td{width:50%;vertical-align:top}</style></head><body>
<header>KEMENTERIAN KESEHATAN REPUBLIK INDONESIA<h2>POLTEKKES KEMENKES MANADO</h2></header>
<h1>Jadwal Jaga Security</h1>
<center>{{ $pos->nama }} · {{ $bulan->locale('id')->translatedFormat('F Y') }}</center>
@php($hari=$bulan->daysInMonth)
<table class="jadwal">
<thead><tr><th style="width:3%">No</th><th class="nama" style="width:19%">Nama petugas</th>
@for($t=1;$t<=$hari;$t++)@php($tanggal=$bulan->setDay($t))<th style="width:{{ 74 / $hari }}%" @class(['libur'=>$tanggal->isWeekend()])><small>{{ $tanggal->locale('id')->translatedFormat('D') }}</small>{{ $t }}</th>@endfor
<th style="width:4%">Jaga</th></tr></thead>
<tbody>
@forelse($daftar as $baris)
<tr><td>{{ $loop->iteration }}</td><td class="nama">{{ $baris->nama }}</td>
@for($t=1;$t<=$hari;$t++)@php($kode=$baris->kode($t))<td class="{{ $kode==='-'?'':$kode }}">{{ $kode==='-'?'':$kode }}</td>@endfor
<td>{{ strlen(preg_replace('/[^PSM]/','',$baris->pola)) }}</td></tr>
@empty
@for($i=1;$i<=12;$i++)<tr><td>{{ $i }}</td><td class="nama">&nbsp;</td>@for($t=0;$t<=$hari;$t++)<td></td>@endfor</tr>@endfor
@endforelse
</tbody>
</table>
<div class="ket"><b>Keterangan:</b> @foreach($shift as $kode=>$s){{ $kode }} = {{ $s['nama'] }} {{ \App\Domain\Keamanan\ShiftJaga::jam($s) }} WITA, @endforeach L = Libur</div>
<table class="ttd"><tr><td>Mengetahui,<br>Ketua Tim Umum, Humas dan Kerja Sama<br><br><br><br><br>.............................................</td><td>Manado, .............................................<br>Kepala Keamanan<br><br><br><br><br>.............................................</td></tr></table>
</body></html>
