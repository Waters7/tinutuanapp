<!doctype html><html lang="id"><meta charset="utf-8"><style>body{font:14px/1.6 DejaVu Sans}h1{font-size:21px;color:#1f6b4a}td{padding:8px;border-bottom:1px solid #ccc}table{width:100%}</style>
<body><b>POLTEKKES KEMENKES MANADO</b><hr>
@isset($p)
<h1>Surat perjanjian sewa · {{ $p->kode }}</h1>
<p>Poltekkes Kemenkes Manado dan {{ $p->pemohon }} dari {{ $p->instansi }} menyepakati sewa {{ $p->aset->nama }} untuk {{ $p->keperluan }} pada {{ $p->mulai->setTimezone('Asia/Makassar')->format('d-m-Y H:i') }} hingga {{ $p->selesai->setTimezone('Asia/Makassar')->format('H:i') }} WITA.</p>
<p>Tagihan {{ $p->tagihan->kode_tagihan }} sebesar Rp{{ number_format($p->tagihan->jumlah,0,',','.') }} telah diverifikasi. Penyewa bertanggung jawab atas penggunaan dan pengembalian aset dalam kondisi baik sesuai jadwal.</p>
<br><table><tr><td>Poltekkes Kemenkes Manado<br><br><br><br>Pejabat berwenang</td><td>Penyewa<br><br><br><br>{{ $p->pemohon }}</td></tr></table>
@else
<h1>Kalender akademik · {{ $awal->translatedFormat('F') }} – {{ $akhir->translatedFormat('F Y') }}</h1>
<p>{{ $kodeProdi ? 'Prodi '.$kodeProdi.' dan agenda umum' : 'Semua program studi' }}</p>
@if($agenda->isEmpty())<p>Belum ada agenda pada semester ini.</p>@endif
<table>@foreach($agenda as $a)<tr><td>{{ $a->mulai }} – {{ $a->selesai }}</td><td>{{ $a->judul }} · {{ $a->prodi_kode ?: 'Semua prodi' }} {{ $a->memblokir_layanan ? '· Layanan tutup' : '' }}</td></tr>@endforeach</table>
@endisset
</body></html>
