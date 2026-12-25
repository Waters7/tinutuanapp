@extends('kunjungan.base')
@section('title','Cek antrian')
@section('content')
<div class="wrap" style="max-width:1200px;margin:auto">
    <div class="row between"><a class="btn secondary" href="{{ session('mode_kiosk')?'/kiosk':'/' }}">← Kembali</a><span class="brand">@include('layouts.tanda')</span></div>
    <h1>Cek antrian</h1>
    <div class="columns" style="display:flex;gap:24px;align-items:flex-start">
        <form class="card stack" style="width:39%" action="/antrian/cek">
            <label>Kode kunjungan<input id="kode" required maxlength="60" name="kode" placeholder="KJ-…" value="{{ request('kode') }}"></label>
            <button class="btn">Cek posisi antrian</button>
            @include('kunjungan.kamera')
        </form>
        <div class="card grow stack" id="posisi">
            @if($kunjungan)
                @include('kunjungan.posisi')
            @elseif(request('kode'))
                <p role="alert">Kode kunjungan tidak ditemukan. Periksa kembali kode Anda.</p>
            @else
                <h2>Sudah punya nomor antrian?</h2><p>Masukkan kode di samping atau pindai QR kunjungan untuk melihat posisi dan perkiraan waktu tunggu.</p>
            @endif
        </div>
    </div>
</div>
@if($kunjungan && $nomor && $hariIni && $nomor->status!=='selesai')
<script>
setInterval(async()=>{
    const el=document.getElementById('posisi');
    if(el.querySelector('form[action$="survei"]')) return;
    const u=new URL(location.href);u.searchParams.set('ringkas','1');
    try{
        const r=await fetch(u);
        if(r.ok)el.innerHTML=await r.text();
    }catch{}
},2000);
</script>
@endif
@endsection
