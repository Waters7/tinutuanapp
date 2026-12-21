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
.kal select{width:auto}
@media(max-width:1000px){.kal .agenda{grid-template-columns:1fr}.kal{padding:14px;gap:14px}.kal .tabs a{font-size:12px}}
</style>
@php
$sebelum = $bulan ? $tanggal->subMonthNoOverflow() : $tanggal->subWeek();
$sesudah = $bulan ? $tanggal->addMonthNoOverflow() : $tanggal->addWeek();
$mode = fn ($d) => request()->fullUrlWithQuery(['tanggal'=>$d->toDateString()]);
@endphp
<div class="kal">
<header class="row">
<a class="row" style="align-items:center;text-decoration:none" href="/"><img src="/brand/logo.png" height="40" alt="Poltekkes Manado"><b style="letter-spacing:1px;font-size:20px;border-left:1px solid #c9d3cc;padding-left:16px;color:#1f6b4a">TINUTUAN</b></a>
<div class="tabs"><a href="/kalender" class="{{ !$akademik?'aktif':'' }}">Kalender ruangan</a><a href="/kalender?tab=akademik" class="{{ $akademik?'aktif':'' }}">Kalender akademik</a></div>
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
<a class="btn secondary" href="/kalender/semester.pdf?tanggal={{ $tanggal->toDateString() }}">Unduh PDF semester</a>
<a class="btn" href="/kalender/akademik.ics">Ikuti kalender · iCal</a>
</div>
@else
<form class="row">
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
<a href="/pinjam" class="btn">+ Ajukan peminjaman</a></div>
@endif
<div class="{{ $akademik?'agenda':'' }}"><div class="bungkus">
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
<td><div class="nama">{{ $a->nama }}</div><small>{{ $a->lokasi }}</small><small><a href="/kalender/ruangan/{{ $a->kode }}.ics">Ikuti · iCal</a></small></td>
@endif
@foreach($minggu as $d)
@php
$key=$d->toDateString();
$agendaHari=$agenda->filter(fn($e)=>$e->mulai<=$key && $e->selesai>=$key);
$libur=$agendaHari->firstWhere('memblokir_layanan',true);
@endphp
<td class="{{ $libur?'libur':'' }}">
@if($bulan)<b style="color:{{ $key===now('Asia/Makassar')->toDateString()?'#1f6b4a':($d->month===$tanggal->month?'#14211b':'#95a29b') }}">{{ $d->day }}</b>@endif
@if($akademik)
@foreach($agendaHari as $e)
<div class="acara" style="border-left-color:{{ $e->warna }};background:{{ $e->warna }}15;color:#14211b">{{ $e->judul }}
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
@if($mulai->isFuture() && !$slot->contains(fn($p)=>$p->mulai<$selesai && $p->selesai>$mulai))
@if($pinjam && $a->bisa_dipinjam)
<a href="/pinjam?aset={{ $a->id }}&tanggal={{ $key }}&sesi={{ $s }}" class="kosong">+ {{ ucfirst($s) }} kosong</a>
@else<span class="kosong">{{ ucfirst($s) }} kosong</span>@endif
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
<div class="card"><h2>Agenda terdekat</h2>
@forelse($dekat as $e)
<div style="padding:14px 0;border-bottom:1px solid #e4e9e5">
<b>{{ $e->judul }}</b><p class="muted">{{ $e->mulai }} · {{ $e->sumber }} · {{ $e->prodi_kode ?: 'Semua prodi' }}</p>
@if($e->memblokir_layanan)<span class="badge">Layanan tutup</span>@endif
</div>
@empty<p>Belum ada agenda mendatang.</p>@endforelse
</div>
@endif
</div>
@if(!$akademik)<p class="muted">Kalender publik menampilkan kegiatan dan unit. Pegawai yang masuk dapat memilih slot kosong untuk mengajukan peminjaman.</p>@endif
</div>
@endsection
