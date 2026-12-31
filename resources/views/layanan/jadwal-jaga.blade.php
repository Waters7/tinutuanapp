@extends('layouts.app')
@section('title','Jadwal jaga')
@section('content')
@include('layanan.gaya')
@php
    $hari = $bulan->daysInMonth;
    $tujuan = ['pos' => $pos->id, 'bulan' => $bulan->format('Y-m')];
    $aktif = array_filter($shift, fn (array $s): bool => $s['aktif']);
    $hariIni = $sekarang->format('Y-m') === $bulan->format('Y-m') ? $sekarang->day : 0;
    $namaShift = collect($berlangsung)->keys()->map(fn (string $kode): string => $shift[$kode]['nama'].' '.\App\Domain\Keamanan\ShiftJaga::jam($shift[$kode]))->implode(' dan ');
@endphp
<div class="lt"><div class="flow">
<div class="between">
<h1>Jadwal jaga</h1>
<div class="row">
@if($bisaUbah)<a class="btn secondary" href="{{ route('jaga.petugas') }}"><x-heroicon-o-user-group width="17"/>Petugas</a>@endif
<a class="btn secondary" href="{{ route('jaga.pdf',$tujuan) }}" target="_blank" rel="noopener"><x-heroicon-o-printer width="17"/>Cetak PDF</a>
<a class="btn secondary" href="{{ route('jaga.excel',$tujuan) }}"><x-heroicon-o-arrow-down-tray width="17"/>Unduh format Excel</a>
</div>
</div>

<section class="flow" aria-labelledby="judul-tugas">
<h2 id="judul-tugas">Bertugas sekarang{{ $namaShift ? ', shift '.$namaShift.' WITA' : '' }}</h2>
<div class="papan">
@foreach($semuaPos as $satu)
<div class="card"><small>{{ $satu->nama }}</small>
@if($bertugas->get($satu->id))<strong class="nama-tugas">{{ $bertugas->get($satu->id)->implode(', ') }}</strong>
@else<span class="muted">Belum ada di jadwal</span>@endif
</div>
@endforeach
</div>
</section>

<div class="between">
<nav class="tabs" aria-label="Pos jaga">
@foreach($semuaPos as $satu)<a href="{{ route('jaga.index',['pos'=>$satu->id]+$tujuan) }}" @class(['on'=>$satu->id===$pos->id]) @if($satu->id===$pos->id) aria-current="page" @endif>{{ $satu->nama }}</a>@endforeach
</nav>
<nav class="row" aria-label="Bulan jadwal" style="gap:8px">
<a class="btn secondary" href="{{ route('jaga.index',['bulan'=>$bulan->subMonth()->format('Y-m')]+$tujuan) }}" aria-label="Bulan sebelumnya"><x-heroicon-o-chevron-left width="17"/></a>
<strong class="bulan">{{ $bulan->locale('id')->translatedFormat('F Y') }}</strong>
<a class="btn secondary" href="{{ route('jaga.index',['bulan'=>$bulan->addMonth()->format('Y-m')]+$tujuan) }}" aria-label="Bulan berikutnya"><x-heroicon-o-chevron-right width="17"/></a>
</nav>
</div>

@if($bisaUbah && $versi === hash('sha256', '') && ! $belumDisimpan && $daftar->isNotEmpty())<div class="kosong">Bulan ini belum ada jadwal. Nama petugas diambil dari {{ $namaDari ? $namaDari->locale('id')->translatedFormat('F Y') : 'daftar petugas '.$pos->nama }}, tinggal isi shiftnya.</div>@endif
@if($bisaUbah)<datalist id="nama-petugas">@foreach($petugas as $nama)<option value="{{ $nama }}"></option>@endforeach</datalist>@endif

<form method="post" action="{{ route('jaga.simpan') }}" class="card flow" id="jaga" data-hari="{{ $hari }}" data-batas="{{ \App\Domain\Keamanan\JadwalJaga::BATAS }}" data-aktif="{{ implode('',array_keys($aktif)) }}" data-ubah="{{ (int) $bisaUbah }}" data-baru="{{ (int) $belumDisimpan }}">@csrf
<input type="hidden" name="pos" value="{{ $pos->id }}"><input type="hidden" name="bulan" value="{{ $tujuan['bulan'] }}"><input type="hidden" name="versi" value="{{ $versi }}">
<div class="between">
@if($bisaUbah)
<fieldset class="kuas"><legend>Pilih kode, lalu klik tanggalnya</legend>
@foreach(\App\Domain\Keamanan\JadwalJaga::KODE as $kode=>$nama)
@continue(isset($shift[$kode]) && ! $shift[$kode]['aktif'])
<label><input type="radio" name="kuas" value="{{ $kode }}" @checked($loop->first || $kode===array_key_first($aktif))><b class="kode" data-kode="{{ $kode }}">{{ $kode }}</b>{{ $nama }}@isset($shift[$kode]) <small>{{ \App\Domain\Keamanan\ShiftJaga::jam($shift[$kode]) }}</small>@endisset</label>
@endforeach
<label><input type="radio" name="kuas" value="-"><b class="kode" data-kode="-">·</b>Kosongkan</label>
</fieldset>
@else
<div class="row kuas">
@foreach(\App\Domain\Keamanan\JadwalJaga::KODE as $kode=>$nama)
@continue(isset($shift[$kode]) && ! $shift[$kode]['aktif'])
<span><b class="kode" data-kode="{{ $kode }}">{{ $kode }}</b>{{ $nama }}@isset($shift[$kode]) <small>{{ \App\Domain\Keamanan\ShiftJaga::jam($shift[$kode]) }}</small>@endisset</span>
@endforeach
</div>
@endif
</div>

@if($bisaUbah || $daftar->isNotEmpty())
<div class="lembar" tabindex="0" role="region" aria-label="Tabel jadwal jaga {{ $pos->nama }}">
<table>
<thead><tr><th scope="col" class="nama">Nama petugas</th>
@for($t=1;$t<=$hari;$t++)
@php($tanggal=$bulan->setDay($t))
<th scope="col" @class(['akhir-pekan'=>$tanggal->isWeekend(),'hari-ini'=>$t===$hariIni])><small>{{ $tanggal->locale('id')->translatedFormat('D') }}</small>{{ $t }}</th>
@endfor
<th scope="col">Jaga</th>@if($bisaUbah)<th scope="col"><span class="sr">Hapus</span></th>@endif</tr></thead>
<tbody id="petugas">
@foreach($daftar as $baris)
@include('layanan.baris-jaga')
@endforeach
@if($bisaUbah && $daftar->isEmpty())
@for($i=0;$i<4;$i++)@include('layanan.baris-jaga',['baris'=>new \App\Domain\Keamanan\JadwalJaga(['nama'=>'','pola'=>''])])@endfor
@endif
</tbody>
<tfoot>
@foreach($aktif as $kode=>$s)
<tr data-jumlah="{{ $kode }}"><th scope="row" class="nama">Jumlah {{ strtolower($s['nama']) }}</th>@for($t=1;$t<=$hari;$t++)<td @class(['hari-ini'=>$t===$hariIni])>0</td>@endfor<td></td>@if($bisaUbah)<td></td>@endif</tr>
@endforeach
</tfoot>
</table>
</div>
<div id="periksa" class="periksa" role="status"></div>
@else
<div class="kosong">Jadwal {{ $pos->nama }} bulan ini belum dibuat.</div>
@endif

@if($bisaUbah)
<template id="baris-baru">@include('layanan.baris-jaga',['baris'=>new \App\Domain\Keamanan\JadwalJaga(['nama'=>'','pola'=>''])])</template>
<div class="between">
<button type="button" class="btn secondary" id="tambah">Tambah petugas</button>
<div class="row"><small id="status" role="status"></small><button class="btn">Simpan jadwal</button></div>
</div>
<details><summary>Isi otomatis dengan pola berulang</summary>
<div class="row">
<label>Urutan shift<input id="pola" maxlength="31" value="{{ collect($aktif)->keys()->map(fn (string $k): string => $k.$k)->implode('') }}LL" autocomplete="off" spellcheck="false"></label>
<label>Jarak antarpetugas (hari)<input id="geser" type="number" min="0" max="31" value="2"></label>
<button type="button" class="btn secondary" id="isi" style="align-self:end">Isi semua petugas</button>
</div>
<small>Contoh, PPSSMMLL berarti dua hari pagi, dua siang, dua malam, lalu dua hari libur. Petugas berikutnya memakai urutan yang sama dengan jarak dua hari.</small>
</details>
@endif
</form>

@if($bisaUbah)
<div class="grid2">
<form method="post" action="{{ route('jaga.impor') }}" enctype="multipart/form-data" class="card flow" id="impor">@csrf
<h2>Isi lewat Excel</h2>
<input type="hidden" name="pos" value="{{ $pos->id }}"><input type="hidden" name="bulan" value="{{ $tujuan['bulan'] }}">
<small>Unduh format Excel, isi nama dan kode P, S, M atau L, lalu unggah di sini. Jadwal baru berlaku setelah disimpan.</small>
<label>Berkas Excel<input type="file" name="file" accept=".xlsx" required></label>
<div><button class="btn secondary">Baca berkas</button></div>
</form>
<form method="post" action="{{ route('jaga.shift') }}" class="card flow">@csrf
<h2>Jam shift</h2>
@foreach($shift as $kode=>$s)
<div class="row jam-shift">
<label class="pakai"><input type="hidden" name="shift[{{ $kode }}][aktif]" value="0"><input type="checkbox" name="shift[{{ $kode }}][aktif]" value="1" @checked($s['aktif'])> {{ $s['nama'] }}</label>
<label>Mulai<input type="time" name="shift[{{ $kode }}][mulai]" value="{{ $s['mulai'] }}" required></label>
<label>Selesai<input type="time" name="shift[{{ $kode }}][selesai]" value="{{ $s['selesai'] }}" required></label>
</div>
@endforeach
<small>Berlaku untuk semua kampus. Hilangkan centang pada shift yang tidak dipakai, misalnya bila hanya ada dua shift.</small>
<div><button class="btn secondary">Simpan jam shift</button></div>
</form>
</div>
@endif
</div></div>
@endsection
@push('styles')
<style>
.lt .sr{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
.lt .papan .card{padding:16px 18px}.lt .nama-tugas{display:block;font-size:17px;line-height:1.4;margin-top:4px}
.lt .bulan{min-width:138px;text-align:center;font-size:16px}
.lt .kuas{border:0;margin:0;padding:0;display:flex;flex-wrap:wrap;gap:8px 16px;font-size:13px}
.lt .kuas legend{padding:0;margin-bottom:8px;font-weight:700}
.lt .kuas label,.lt .kuas span{display:inline-flex;align-items:center;gap:7px;min-height:40px;cursor:pointer}
.lt .kuas span{cursor:default}.lt .kuas small{display:inline}
.lt .kuas input{position:absolute;opacity:0}
.lt .kuas label{border:1px solid var(--garis);border-radius:12px;padding:4px 12px 4px 6px;background:#fff}
.lt .kuas label:has(input:checked){border-color:#1f6b4a;box-shadow:inset 0 0 0 1px #1f6b4a}
.lt .kuas label:focus-within{outline:3px solid #389d76;outline-offset:1px}
.lt .kode,.lt .sel{display:grid;place-items:center;width:30px;height:30px;border-radius:8px;border:0;padding:0;font:inherit;font-weight:800;font-size:13px;background:#f1f4f1;color:#8a988f}
.lt [data-kode=P]{background:#fff2cf;color:#6f4408}.lt [data-kode=S]{background:#dcebfa;color:#173f6f}
.lt [data-kode=M]{background:#2f4a7c;color:#fff}.lt [data-kode=L]{background:#e4e9e5;color:#42564a}
.lt button.sel{cursor:pointer;touch-action:manipulation}.lt button.sel:hover{box-shadow:0 0 0 2px #1f6b4a66}
.lt button.sel:focus-visible{outline:3px solid #389d76;outline-offset:1px}
.lt .sel.rapat{box-shadow:0 0 0 2px #af3724}
.lt .lembar{position:relative;overflow-x:auto;padding-bottom:4px}
.lt .lembar table{width:max-content;border-collapse:separate;border-spacing:0}
.lt .lembar :is(th,td){padding:4px 2px;text-align:center;border-bottom:1px solid #eef1ee;background:#fff}
.lt .lembar thead th{font-size:13px;color:#14211b;font-weight:700}.lt .lembar thead small{font-size:11px;font-weight:600}
.lt .lembar .akhir-pekan,.lt .lembar .akhir-pekan small{color:#af3724}
.lt .lembar .hari-ini{background:#edf6ee}
.lt .lembar .nama{position:sticky;left:-2px;z-index:1;text-align:left;width:190px;min-width:190px;padding:4px 10px 4px 4px;font-weight:700}
.lt .lembar .nama input{margin:0;min-height:38px;padding:6px 10px}
.lt .lembar tfoot :is(th,td){font-size:12px;font-weight:600;color:#55655d}.lt .lembar tfoot .kurang{color:#af3724;font-weight:800}
.lt .lembar .hapus{border:0;background:none;color:#982c17;font:inherit;font-weight:700;font-size:13px;min-height:36px;padding:0 8px;cursor:pointer}
.lt .periksa{font-size:13px;color:#855613}.lt .periksa:empty{display:none}
.lt .jam-shift{align-items:end}.lt .jam-shift label{flex:1}.lt .jam-shift .pakai{display:flex;align-items:center;gap:8px;min-height:43px;flex:0 0 90px}
@media(max-width:650px){.lt .lembar .nama{width:128px;min-width:128px}.lt .kode,.lt .sel{width:34px;height:34px}}
</style>
@endpush
@push('scripts')
<script src="/jadwal-jaga.js?v={{ config('tinutuan.versi') }}"></script>
@endpush
