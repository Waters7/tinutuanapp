@extends('layouts.app')
@section('title','Dasbor')
@push('styles')
<style>
.d-head,.d-title,.d-rit{display:flex;align-items:center;gap:14px;justify-content:space-between;flex-wrap:wrap}.d-head p{margin-top:4px}.d-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(195px,100%),1fr));gap:16px}
.d-stat{display:grid;gap:6px;color:var(--muted);font-size:13px;font-weight:500}.d-stat strong{line-height:1.25;font-size:32px;font-weight:800;color:var(--ink)}.d-stat:hover{text-decoration:none;box-shadow:0 3px 15px #14211b0b}
.d-stat.amber{background:#fff6e3;border-color:#f2d9a0;color:#6b4e10}.d-stat.red{background:#fdece8;border-color:#f4c2b6;color:#8a2814}.d-book{padding:0;overflow:hidden}.d-title{padding:18px 20px}
.d-rit{background:#f6f7f3;padding:14px;border-radius:14px}.d-rit .btn{background:#14211b;min-height:38px;padding:8px 12px;font-size:13px}.d-rit b{font-size:22px}.d-rit>div{flex:1}.d-rit small{display:block}.d-list{gap:14px}.d-list .muted{font-size:13px}.d-list .row{justify-content:space-between;border-bottom:1px solid var(--line);padding:8px 0}.d-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(370px,100%),1fr));gap:20px}.d-empty{padding:20px;color:var(--muted);font-size:14px}.d-quick{font-size:16px;display:flex;gap:14px;align-items:center}.d-quick svg:last-child{margin-left:auto}
</style>
@endpush
@section('content')
<header class="d-head"><div><h1>Dasbor hari ini</h1><p class="muted">{{ $hari->translatedFormat('l, j F Y') }} · {{ $peran }}</p></div>
@can('lihat laporan')<a class="btn" href="{{ route('laporan', ['modul' => 'ringkasan', 'periode' => 'bulanan']) }}"><x-heroicon-o-chart-bar width="18"/>Laporan bulan ini</a>@endcan</header>
@if(count($kartu))<div class="d-cards">
@foreach($kartu as [$judul,$nilai,$catatan,$warna,$url])
<a class="card d-stat {{ $warna }}" href="{{ $url }}"><span>{{ $judul }}</span><strong>{{ $nilai }}</strong><span>{{ $catatan }}</span></a>
@endforeach
</div>@endif
@if(count($kartu)<2)
<div class="d-cards">
@foreach(config('menu') as [$url,$label,$ikon,$izin])
@if($izin && auth()->user()->can($izin))<a class="card d-quick" href="{{ $url }}"><x-dynamic-component :component="'heroicon-o-'.$ikon" width="26"/>{{ $label }}<x-heroicon-o-chevron-right width="18"/></a>@endif
@endforeach
</div>
@endif
@if(auth()->user()->can('kelola booking') || auth()->user()->can('lihat booking sendiri'))
<section class="card d-book"><div class="d-title"><h2>Booking menunggu konfirmasi</h2><a href="/panel/booking">Lihat semua</a></div>
<div class="overflow"><table><thead><tr><th>Pengunjung</th><th>Bertemu</th><th>Keperluan</th><th>Jadwal usulan</th><th></th></tr></thead><tbody>
@forelse($janji as $j)
<tr><td><b>{{ $j->nama }}</b><br><small>{{ ucfirst($j->kategori) }}</small></td><td>{{ $j->tujuan }}</td><td>{{ $j->keperluan }}</td><td>{{ \Carbon\Carbon::parse($j->jadwal_usulan,'UTC')->timezone('Asia/Makassar')->translatedFormat('j M, H.i') }} WITA</td><td><a href="/panel/booking?status=menunggu">Tinjau</a></td></tr>
@empty<tr><td colspan="5" class="d-empty">Belum ada janji temu yang menunggu konfirmasi.</td></tr>@endforelse
</tbody></table></div></section>
@endif
<div class="d-grid">
@if($loket->count() && !$ringkas)
<section class="card stack d-list"><h2>Antrian loket</h2>
@foreach($loket as $l)
@php($baris=$antrian->where('loket_id',$l->id))
<div class="d-rit"><b>{{ $baris->whereIn('status',['dipanggil','dilayani'])->first()?->kode_tampil ?? '—' }}</b><div><strong>{{ $l->nama }} · {{ $l->layanan }}</strong><small>{{ $baris->where('status','menunggu')->count() }} menunggu · {{ $baris->where('status','terlewat')->count() }} terlewat</small></div>
@can('kelola loket')<a class="btn" href="/panel/loket?id={{ $l->id }}">Buka loket</a>@endcan
</div>
@endforeach
</section>
@endif
@if(auth()->user()->can('lihat keamanan') || auth()->user()->can('lihat peminjaman') || auth()->user()->can('lihat pinjam'))
<section class="card stack d-list">
@can('lihat keamanan')<h2>Laporan security terbaru</h2>
@forelse($kejadian as $k)
<a href="/panel/laporan-kejadian" class="d-rit"><span class="badge">{{ ucfirst($k->tingkat) }}</span>{{ ucfirst($k->kategori) }} · {{ $k->lokasi }}</a>
@empty<p class="muted">Tidak ada laporan baru.</p>@endforelse
@endcan
@if(auth()->user()->can('lihat peminjaman') || auth()->user()->can('lihat pinjam'))
<h2>Peminjaman hari ini</h2>
@forelse($pinjam as $p)
<div class="row"><span>{{ $p->nama }} · {{ $p->instansi }}</span><span class="badge">{{ ucfirst(str_replace('_',' ',$p->status)) }}</span></div>
@empty<p class="muted">Belum ada aset yang dijadwalkan hari ini.</p>@endforelse
@endif
</section>
@endif
</div>
@if(count($lain))<section class="card stack"><h2>Urusan yang masih berjalan</h2><div class="row">
@foreach($lain as [$judul,$n,$url])<a href="{{ $url }}" class="btn secondary">{{ $judul }} <span class="badge">{{ $n }}</span></a>@endforeach
</div></section>@endif
@can('kelola pengaturan')
<div id="cek-suara" hidden class="flash error">Suara bahasa Indonesia belum tersedia di browser ini. Periksa pengaturan suara pada perangkat display.</div>
<script>function cekSuara(){let s=window.speechSynthesis?.getVoices();document.getElementById('cek-suara').hidden=!!s && (!s.length||s.some(v=>v.lang.startsWith('id')))}cekSuara();window.speechSynthesis?.addEventListener('voiceschanged',cekSuara)</script>
@endcan
@endsection
