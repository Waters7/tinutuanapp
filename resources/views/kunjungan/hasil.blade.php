@extends('kunjungan.base')
@section('title','Kode kunjungan')
@section('content')
<div class="wrap">
    <header class="row between">
        <span class="brand">@include('layouts.tanda')</span>
        <span class="muted">Kunjungan tercatat · {{ \App\Domain\Kunjungan\Layanan::waktu($kunjungan->waktu_masuk) }} WITA</span>
    </header>
    <div><h1>Terima kasih, {{ $orang->nama }}</h1><p>{{ ucfirst($orang->kategori) }} · {{ $kunjungan->keperluan }}</p></div>
    <div style="display:flex;gap:24px" class="columns grow">
        <div class="stack grow">
            <section class="stack center grow" style="background:#1F6B4A;color:white;border-radius:28px;padding:32px">
            @if($nomor)
                <strong class="kicker">Nomor antrian Anda</strong>
                <strong class="num">{{ $nomor->kode_tampil }}</strong>
                <span class="pill" style="background:#F2B33D;color:#14211B">{{ $nomor->loket }} · {{ $depan }} antrian di depan Anda @if($menit!==null) · ± {{ $menit }} menit @endif</span>
            @else
                <h2>Kunjungan berhasil dicatat</h2><span>Silakan hubungi petugas resepsionis.</span>
            @endif
            </section>
            <p class="card">Foto layar ini atau simpan kode kunjungan. @if($nomor)Jika nomor Anda terlewat, cek lagi dengan kode ini untuk mengambil nomor baru.@endif</p>
        </div>
        <aside class="card stack center" style="width:36%">
            {!! kode_qr(url('/antrian/cek').'?kode='.$kunjungan->kode, 220) !!}
            <p>Kode kunjungan</p>
            <strong style="font-size:clamp(24px,2.4vw,40px)">{{ $kunjungan->kode }}</strong>
            <a class="btn secondary" style="width:100%" href="/antrian/cek?kode={{ $kunjungan->kode }}">Cek posisi antrian</a>
            <a class="btn" style="width:100%" href="/kiosk">Selesai</a>
        </aside>
    </div>
</div>
@endsection
