@extends('layouts.app')
@section('title','Laporan kunjungan')
@section('content')
<h1>Rekap kunjungan</h1>
<form class="card row" style="align-items:flex-end">
    <label>Periode<select name="periode">
        @foreach(['harian','bulanan','tahunan'] as $p)<option @selected($periode===$p) value="{{ $p }}">{{ ucfirst($p) }}</option>@endforeach
    </select></label>
    <label>Tanggal acuan<input type="date" name="tanggal" value="{{ $tanggal }}"></label>
    <label>Kelompok<select name="kelompok">
        @foreach(['kategori','keperluan','tujuan'] as $k)<option @selected($kelompok===$k) value="{{ $k }}">{{ ucfirst($k) }}</option>@endforeach
    </select></label>
    <button class="btn">Tampilkan</button>
    <button class="btn secondary" name="format" value="xlsx">Unduh XLSX</button>
    <button class="btn secondary" name="format" value="pdf">Unduh PDF</button>
</form>
<div class="card" style="overflow:auto">@include('kunjungan.tabel')</div>
@endsection
