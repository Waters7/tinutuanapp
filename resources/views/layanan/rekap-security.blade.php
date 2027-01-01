@extends('layouts.app')
@section('title','Laporan security')
@section('content')
@include('layanan.gaya')
@push('styles')<style>.rekap-jaga .overflow{overflow-x:auto}.rekap-jaga .lebar{min-width:560px}</style>@endpush
@php($tautan = fn (array $ubah): string => route('security.rekap', $ubah + ['periode' => $periode, 'tanggal' => $awal->toDateString()]))
<div class="lt flow rekap-jaga">
<div class="between"><div><h1>Laporan security {{ $periode === 'bulan' ? 'bulanan' : 'mingguan' }}</h1><p class="muted">{{ $judul }}</p></div>
<div class="row">
<a class="btn" href="{{ route('security.rekap.pdf', ['periode' => $periode, 'tanggal' => $awal->toDateString()]) }}" target="_blank" rel="noopener"><x-heroicon-o-printer width="17"/>Cetak PDF</a>
<a class="btn secondary" href="{{ route('lapor.panel', ['mulai' => $awal->toDateString(), 'sampai' => $akhir->toDateString(), 'format' => 'xlsx']) }}"><x-heroicon-o-arrow-down-tray width="17"/>Unduh Excel</a>
</div></div>
<div class="between">
<nav class="tabs" aria-label="Jenis laporan">
@foreach(['minggu' => 'Mingguan', 'bulan' => 'Bulanan'] as $nilai => $label)
<a href="{{ route('security.rekap', ['periode' => $nilai]) }}" @class(['on' => $periode === $nilai]) @if($periode === $nilai) aria-current="page" @endif>{{ $label }}</a>
@endforeach
</nav>
<nav class="row" aria-label="Pilih {{ $periode }}">
<a class="btn secondary" href="{{ $tautan(['tanggal' => $sebelum->toDateString()]) }}">{{ ucfirst($periode) }} sebelumnya</a>
@if($berikut)<a class="btn secondary" href="{{ $tautan(['tanggal' => $berikut->toDateString()]) }}">{{ ucfirst($periode) }} berikutnya</a>@endif
</nav>
</div>
<section class="stats" aria-label="Ringkasan">
<div class="card">Semua laporan<strong>{{ $laporan->count() }}</strong><small>{{ ucfirst($periode) }} sebelumnya {{ $jumlahLalu }}</small></div>
<div class="card {{ $tingkat->get('berat') ? 'lewat' : '' }}">Kejadian berat<strong>{{ $tingkat->get('berat', 0) }}</strong><small>Sedang {{ $tingkat->get('sedang', 0) }}, ringan {{ $tingkat->get('ringan', 0) }}</small></div>
<div class="card">Belum selesai<strong>{{ $belumSelesai }}</strong><small>Dari {{ $laporan->count() }} laporan</small></div>
<div class="card">Tamu malam<strong>{{ $perPos->sum('tamu') }}</strong><small>Dari {{ $kategori->get('jaga_malam', 0) }} laporan jaga malam</small></div>
</section>
<section class="card flow"><h2>Menurut pos</h2>
<div class="overflow"><table class="ringkas lebar"><thead><tr><th>Pos</th><th>Laporan</th><th>Berat</th><th>Jaga malam</th><th>Tamu</th><th>Belum selesai</th></tr></thead>
<tbody>@foreach($perPos as $p)<tr><td><b>{{ $p['nama'] }}</b></td><td>{{ $p['jumlah'] ?: 'Tidak ada' }}</td><td>{{ $p['berat'] }}</td><td>{{ $p['jaga_malam'] }}</td><td>{{ $p['tamu'] }}</td><td>{{ $p['belum'] }}</td></tr>@endforeach</tbody></table></div>
</section>
<section class="card flow"><h2>Menurut jenis</h2>
<div class="overflow"><table class="ringkas"><thead><tr><th>Jenis</th><th>Laporan</th></tr></thead>
<tbody>@foreach(\App\Domain\Keamanan\Laporan::KATEGORI as $jenis => $label)<tr><td>{{ $label }}</td><td>{{ $kategori->get($jenis, 0) }}</td></tr>@endforeach</tbody></table></div>
</section>
<section class="card flow"><h2>Daftar laporan</h2>
<div class="overflow"><table class="ringkas lebar"><thead><tr><th>Waktu</th><th>Kejadian</th><th>Petugas</th><th>Status</th></tr></thead><tbody>
@forelse($laporan as $l)
<tr><td>{{ $l->waktu_kejadian->tz('Asia/Makassar')->translatedFormat('j M H.i') }}</td>
<td><a href="{{ route('lapor.panel', ['laporan' => $l->id]) }}"><b>{{ \App\Domain\Keamanan\Laporan::KATEGORI[$l->kategori] }}, {{ $l->lokasi }}</b></a><small>{{ \Illuminate\Support\Str::limit($l->kronologi, 140) }}</small></td>
<td>{{ $l->nama_petugas }}<small>{{ $l->pos->nama }}</small></td>
<td><span class="pill {{ $l->status === 'selesai' ? '' : ($l->tingkat === 'berat' ? 'merah' : 'kuning') }}">{{ ucfirst($l->tingkat) }}, {{ $l->status }}</span></td></tr>
@empty<tr><td colspan="4" class="kosong">Tidak ada laporan pada {{ $periode }} ini.</td></tr>@endforelse
</tbody></table></div></section>
</div>
@endsection
