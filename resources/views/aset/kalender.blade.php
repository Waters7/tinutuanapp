@extends('layouts.app')
@section('title','Kalender kampus')
@section('publik','1')
@section('content')
<style>
.kal{padding:clamp(14px,3vw,40px);margin:auto;max-width:1800px;display:grid;gap:22px;background:#f2f4f1;min-width:0}
.kal>*{min-width:0}.kal .row{gap:12px}.kal>header,.kal .tools{justify-content:space-between}
.kal .tabs{display:flex;padding:4px;border-radius:14px;background:#e2e7e3}
.kal .tabs a{display:block;color:#14211b;padding:12px;border-radius:10px;font-size:14px;font-weight:700;text-decoration:none}
.kal .tabs .aktif{background:white;box-shadow:0px 2px 4px #13231b12}
.kal h1{font-size:clamp(16px,2vw,24px);margin:0}
.kal .bungkus{overflow:auto;border-radius:18px;background:white;border:1px solid #dce3de}
.kal .agenda{display:grid;grid-template-columns:minmax(0,1fr) 300px;gap:20px;align-items:start}
.kal .tabel{width:100%;border-collapse:collapse;min-width:980px;table-layout:fixed}
.kal .tabel td,.kal .tabel th{border:1px solid #e4e9e5;vertical-align:top;padding:9px;overflow-wrap:anywhere;text-align:left}
.kal .tabel td{height:110px;font-weight:500;font-size:13px}
.kal .tabel th{background:#fbfcfa;color:#55655d;font-weight:700;font-size:13px}
.kal .tabel th:first-child{width:150px}
.kal .nama{font-size:15px;font-weight:800}
.kal .tabel small{display:block;font-size:11px;margin-top:4px}
.kal .acara{background:#dff3e8;color:#155d40;display:grid;gap:5px;border-radius:10px;padding:10px;margin:6px 0;border-left:3px solid #1f6b4a}
.kal .tentatif{background:#fff1cd;color:#72500e;border-left-color:#f2b33d}
.kal .libur{background:#e6ebe8;color:#64756b}
.kal .kosong{display:block;margin:6px 0;color:#69796e;font-size:12px}
.kal a.kosong:hover{color:#1f6b4a;text-decoration:underline}
.kal select{width:auto;max-width:100%}.kal form{min-width:0}
.kal .kal-tgl{display:inline-grid;place-items:center;color:var(--ink);border-radius:50%;height:31px;width:31px}
.kal .kal-luar{color:#718176}
.kal .kal-hari,.kal .kal-tgl:hover{background:var(--green);color:white;text-decoration:none}
.kal .kal-akademik .tabel{min-width:0}
.kal .kal-akademik .tabel th:first-child{width:auto}
.kal .kal-akademik .tabel th{text-align:center}
.kal .kal-akademik .acara{padding:7px;font-size:12px}
@media(max-width:740px){.kal .kal-akademik .tabel td,.kal .kal-akademik .tabel th{padding:4px 1px;text-align:center}.kal .kal-akademik .tabel td{height:60px}.kal .kal-akademik .tabel th{font-size:10px;overflow:hidden}.kal .kal-akademik .tabel .acara{font-size:0;border:none;background:var(--warna-acara)!important;padding:0;margin:3px auto;width:7px;height:7px;border-radius:50%}.kal .kal-akademik .acara small{display:none}.kal .tools>.row{width:100%;gap:7px}.kal .tools form{max-width:100%}.kal .tools .btn{padding:10px 12px;font-size:13px}.kal .tabs{width:100%}.kal .tabs a{flex:1;text-align:center}.kal .kal-akademik .tabel th{white-space:nowrap;text-overflow:ellipsis}}
@media(max-width:1000px){.kal .agenda{grid-template-columns:1fr}.kal{padding:14px;gap:14px}.kal .tabs a{font-size:12px}}
</style>
@php
$kiosk = request()->boolean('kiosk') && session('mode_kiosk');
$konteks = $kiosk ? ['kiosk' => 1] : [];
$sebelum = $bulan ? $tanggal->subMonthNoOverflow() : $tanggal->subWeek();
$sesudah = $bulan ? $tanggal->addMonthNoOverflow() : $tanggal->addWeek();
$mode = fn ($d) => request()->fullUrlWithQuery(['tanggal'=>$d->toDateString()]);
@endphp
@if($kiosk)
    @include('kunjungan.batas-waktu')
    <style>
    .kal .tabs a,.kal .tools a,.kal .tools select,.kal .kal-tgl,.kal .agenda .card a{display:inline-flex;min-width:64px;min-height:64px;align-items:center;justify-content:center}
    .kal .agenda{grid-template-columns:minmax(0,1fr) 235px}
    .kal .kal-akademik .tabel td{padding:6px}
    @media(max-width:920px){.kal .agenda{grid-template-columns:minmax(0,1fr)}}
    </style>
@endif
<div class="kal">
<header class="row">
<a class="row" style="align-items:center;text-decoration:none" href="{{ $kiosk ? '/kiosk' : '/' }}"><img src="/brand/logo.png" height="40" alt="Poltekkes Manado"><span style="border-left:1px solid #c9d3cc;padding-left:16px">@include('layouts.tanda', ['tinggi' => '36px'])</span></a>
@if($kiosk)<a class="btn secondary" href="/kiosk">← Kembali ke buku tamu</a>@endif
<div class="tabs"><a href="{{ route('kalender', $konteks) }}" class="{{ !$akademik?'aktif':'' }}">Kalender ruangan</a><a href="{{ route('kalender', ['tab' => 'akademik'] + $konteks) }}" class="{{ $akademik?'aktif':'' }}">Kalender akademik</a></div>
</header>
<div class="row tools">
<div class="row">
<a href="{{ $mode($sebelum) }}" class="btn secondary" aria-label="Sebelumnya">←</a>
<h1>{{ $bulan?$tanggal->translatedFormat('F Y'):$awal->translatedFormat('j M').' – '.$akhir->translatedFormat('j F Y') }}</h1>
<a href="{{ $mode($sesudah) }}" class="btn secondary" aria-label="Berikutnya">→</a>
<a href="{{ $mode(now('Asia/Makassar')) }}">Hari ini</a>
</div>
@if($akademik)
<div class="row">
<form class="row" method="get" action="{{ route('kalender') }}">
    <input type="hidden" name="tab" value="akademik">
    @if($kiosk)<input type="hidden" name="kiosk" value="1">@endif
<input type="hidden" name="tanggal" value="{{ $tanggal->toDateString() }}">
    <select aria-label="Program studi" name="prodi" onchange="this.form.submit()">
        <option value="">Semua prodi</option>
        @foreach($prodi as $kode => $nama)<option value="{{ $kode }}" @selected($kodeProdi === (string) $kode)>{{ $nama }}</option>@endforeach
    </select>
    <noscript><button class="btn secondary">Tampilkan</button></noscript>
</form>
@unless($kiosk)
<a class="btn secondary" href="{{ route('kalender.semester',['tanggal' => $tanggal->toDateString(), 'prodi' => $kodeProdi]) }}"><x-heroicon-o-arrow-down-tray width="18"/>PDF semester</a>
<a class="btn" href="{{ route('kalender.akademik',['prodi' => $kodeProdi]) }}"><x-heroicon-o-calendar-days width="18"/>Ikuti kalender · iCal</a>
@endunless
</div>
@else
<form class="row">
@if($kiosk)<input type="hidden" name="kiosk" value="1">@endif
<input type="hidden" name="tanggal" value="{{ $tanggal->toDateString() }}">
<select aria-label="Jenis aset" name="jenis" onchange="this.form.submit()">
@foreach(\App\Domain\Aset\Aset::JENIS as $j)<option value="{{ $j }}" @selected(request('jenis')===$j)>{{ ucfirst($j) }}</option>@endforeach
</select>
<select aria-label="Gedung" name="lokasi" onchange="this.form.submit()"><option value="">Semua gedung</option>
@foreach($lokasi as $l)<option @selected(request('lokasi')===$l)>{{ $l }}</option>@endforeach
</select>
<select aria-label="Tampilan" name="mode" onchange="this.form.submit()"><option value="minggu">Minggu</option><option value="bulan" @selected($bulan)>Bulan</option></select>
</form>
@endif
</div>
@if(!$akademik)
<div class="row tools"><div class="row"><span class="acara">Disetujui</span><span class="acara tentatif">Tentatif</span><span class="acara libur">Libur</span></div>
@if(!$kiosk && ($pinjam || auth()->guest()))<a href="/pinjam" class="btn">+ Ajukan peminjaman</a>@endif
@if(!$kiosk && auth()->guest())<a href="/sewa" class="btn secondary">Sewa untuk umum</a>@endif</div>
@endif
<div class="{{ $akademik?'agenda':'' }}"><div class="bungkus {{ $akademik ? 'kal-akademik' : '' }}">
<table class="tabel">
<thead><tr>
@if(!$akademik)<th>{{ ucfirst(request('jenis','ruangan')) }}</th>@endif
@foreach(array_slice($hari,0,7) as $d)
<th>{{ $d->translatedFormat($bulan?'l':'D · d M') }}</th>
@endforeach
</tr></thead>
<tbody>
@foreach(array_chunk($hari,7) as $minggu)
@foreach($akademik?[null]:$aset as $a)
<tr>
@if(!$akademik)
<td><div class="nama">{{ $a->nama }}</div><small>{{ $a->lokasi }}</small>@unless($kiosk)<small><a href="{{ route('kalender.ruangan', $a->kode) }}">Ikuti · iCal</a></small>@endunless</td>
@endif
@foreach($minggu as $d)
@php
$key=$d->toDateString();
$agendaHari=$agenda->filter(fn($e)=>$e->mulai<=$key && $e->selesai>=$key);
$libur=$agendaHari->firstWhere('memblokir_layanan',true);
@endphp
<td class="{{ $libur?'libur':'' }}">
@if($akademik)
<a href="{{ $mode($d) }}#agenda-hari" @class(['kal-tgl', 'kal-hari' => $key === $tanggal->toDateString(), 'kal-luar' => $d->month !== $tanggal->month]) aria-label="{{ $d->translatedFormat('j F Y') }}">{{ $d->day }}</a>
@elseif($bulan)<b>{{ $d->day }}</b>@endif
@if($akademik)
@foreach($agendaHari as $e)
<div class="acara" style="--warna-acara:{{ $e->warna }};border-left-color:var(--warna-acara);background:{{ $e->warna }}15;color:#14211b">{{ $e->judul }}
@if($e->memblokir_layanan)<small>Layanan tutup</small>@endif
</div>
@endforeach
@elseif($libur)
<p>{{ $libur->judul }}</p>
@else
@php($slot=$jadwal->get($a->id.'-'.$key,collect()))
@foreach($slot as $p)
<div class="acara {{ $p->tentatif()?'tentatif':'' }}">
<small>{{ $p->mulai->setTimezone('Asia/Makassar')->format('H:i') }}–{{ $p->selesai->setTimezone('Asia/Makassar')->format('H:i') }} {{ $p->tentatif()?'· Tentatif':'' }}</small>
<b>{{ $p->keperluan }}</b>{{ $p->instansi }}
</div>
@endforeach
@foreach(['pagi','siang'] as $s)
@php([$mulai,$selesai]=\App\Domain\Aset\KelolaPinjaman::rentang($key,$s))
@php($sisa=$a->unit_jumlah-\App\Domain\Aset\KelolaPinjaman::pemakaianPuncak($slot,$mulai,$selesai)['jumlah'])
@if($mulai->isFuture() && $sisa>0)
@php($label=ucfirst($s).($a->unit_jumlah>1?' · Sisa '.$sisa.' unit':' kosong'))
@if(!$kiosk && $pinjam && $a->bisa_dipinjam)
<a href="/pinjam?aset={{ $a->id }}&tanggal={{ $key }}&sesi={{ $s }}" class="kosong">+ {{ $label }}</a>
@else<span class="kosong">{{ $label }}</span>@endif
@endif
@endforeach
@endif
</td>
@endforeach
</tr>
@endforeach
@endforeach
</tbody></table>
@if(!$akademik && $aset->isEmpty())<p style="padding:20px">Tidak ada aset yang sesuai.</p>@endif
</div>
@if($akademik)
<div class="stack">
@include('aset.aktivitas')
<div class="card"><h2>Agenda terdekat</h2>
@forelse($dekat as $e)
<div style="padding:14px 0;border-bottom:1px solid #e4e9e5">
<a href="{{ $mode(\Carbon\CarbonImmutable::parse($e->mulai)) }}">{{ $e->judul }}</a>
<p class="muted">{{ \Carbon\CarbonImmutable::parse($e->mulai)->translatedFormat('j M Y') }} · {{ \App\Domain\Kalender\SinkronAgenda::SUMBER[$e->sumber] ?? ucfirst($e->sumber) }} · {{ $e->prodi_kode ?: 'Semua prodi' }}</p>
@if($e->memblokir_layanan)<span class="badge">Layanan tutup</span>@endif
</div>
@empty<p>Belum ada agenda mendatang.</p>@endforelse
</div></div>
@endif
</div>
@if(!$akademik && !$kiosk)<p class="muted">Kalender publik menampilkan kegiatan dan unit. Pegawai yang masuk dapat memilih slot kosong untuk mengajukan peminjaman.</p>@endif
</div>
@endsection
