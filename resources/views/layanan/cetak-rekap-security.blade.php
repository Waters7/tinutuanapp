<!doctype html>
<html lang="id"><head><meta charset="utf-8"><style>@page{margin:30px 34px}body{font:10px/1.45 DejaVu Sans,sans-serif;color:#1f2824;margin:0}h1,h2,header{text-align:center;margin:2px}h1{font-size:16px}h2{font-size:14px}h3{font-size:12px;margin:16px 0 5px}header{border-bottom:2px solid #172a20;padding-bottom:7px;margin-bottom:10px}table{width:100%;border-collapse:collapse}.isi th,.isi td{border:1px solid #9fafa5;padding:4px 6px;text-align:left;vertical-align:top}.isi th{background:#e1eee6}.isi tr{page-break-inside:avoid}.ttd{page-break-inside:avoid;text-align:center;margin-top:24px}.ttd td{width:50%;vertical-align:top}</style></head><body>
<header>KEMENTERIAN KESEHATAN REPUBLIK INDONESIA<h2>POLTEKKES KEMENKES MANADO</h2></header>
<h1>Laporan Security {{ $periode === 'bulan' ? 'Bulanan' : 'Mingguan' }}</h1>
<center>{{ $judul }}</center>
<h3>Ringkasan</h3>
<table class="isi"><tr><th>Semua laporan</th><th>Berat</th><th>Sedang</th><th>Ringan</th><th>Belum selesai</th><th>{{ ucfirst($periode) }} sebelumnya</th></tr>
<tr><td>{{ $laporan->count() }}</td><td>{{ $tingkat->get('berat', 0) }}</td><td>{{ $tingkat->get('sedang', 0) }}</td><td>{{ $tingkat->get('ringan', 0) }}</td><td>{{ $belumSelesai }}</td><td>{{ $jumlahLalu }}</td></tr></table>
<h3>Menurut pos</h3>
<table class="isi"><tr><th>Pos</th><th>Laporan</th><th>Berat</th><th>Jaga malam</th><th>Tamu malam</th><th>Belum selesai</th></tr>
@foreach($perPos as $p)<tr><td>{{ $p['nama'] }}</td><td>{{ $p['jumlah'] }}</td><td>{{ $p['berat'] }}</td><td>{{ $p['jaga_malam'] }}</td><td>{{ $p['tamu'] }}</td><td>{{ $p['belum'] }}</td></tr>@endforeach</table>
<h3>Menurut jenis</h3>
<table class="isi"><tr>@foreach(\App\Domain\Keamanan\Laporan::KATEGORI as $label)<th>{{ $label }}</th>@endforeach</tr>
<tr>@foreach(\App\Domain\Keamanan\Laporan::KATEGORI as $jenis => $label)<td>{{ $kategori->get($jenis, 0) }}</td>@endforeach</tr></table>
<h3>Daftar laporan</h3>
<table class="isi"><thead><tr><th style="width:12%">Waktu</th><th style="width:17%">Pos dan petugas</th><th style="width:43%">Kejadian</th><th style="width:28%">Status dan tindak lanjut</th></tr></thead><tbody>
@forelse($laporan as $l)
<tr><td>{{ $l->waktu_kejadian->tz('Asia/Makassar')->format('d/m/Y H.i') }}</td><td>{{ $l->pos->nama }}<br>{{ $l->nama_petugas }}</td>
<td><b>{{ \App\Domain\Keamanan\Laporan::KATEGORI[$l->kategori] }}, {{ $l->lokasi }}</b><br>{{ \Illuminate\Support\Str::limit($l->kronologi, 400) }}@if($l->ringkasanTamu())<br>Tamu eksternal: {{ $l->ringkasanTamu() }}@endif</td>
<td>{{ ucfirst($l->tingkat) }}, {{ $l->status }}@if($l->tindakan->isNotEmpty())<br>{{ \Illuminate\Support\Str::limit($l->tindakan->last()->catatan, 200) }}@endif @if($l->berita)<br>Berita acara {{ $l->berita->nomor }}@endif</td></tr>
@empty<tr><td colspan="4">Tidak ada laporan pada {{ $periode }} ini.</td></tr>@endforelse
</tbody></table>
<table class="ttd"><tr><td>Mengetahui,<br>Ketua Tim Umum, Humas dan Kerja Sama<br><br><br><br><br>.............................................</td><td>Manado, {{ $kini->translatedFormat('j F Y') }}<br>Kepala Keamanan<br><br><br><br><br>.............................................</td></tr></table>
</body></html>
