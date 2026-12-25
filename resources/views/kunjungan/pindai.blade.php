@extends('kunjungan.base')
@section('title','Pindai booking')
@section('content')
<div class="wrap" style="max-width:650px;margin:auto">
    <div class="row between"><a class="btn secondary" href="/kiosk">← Kembali</a><span class="brand">@include('layouts.tanda')</span></div>
    <h1>Sudah booking kedatangan?</h1>
    <form method="post" class="card stack" action="/kiosk/booking">@csrf
        <label>Kode booking<input name="kode" id="kode" required maxlength="60" placeholder="BK-…"></label>
        <button class="btn">Catat kedatangan</button>
        @include('kunjungan.kamera')
    </form>
</div>
@endsection
