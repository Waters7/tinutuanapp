@extends('kunjungan.base')
@section('title','Kode kunjungan')
@push('styles')
<style>
.hasil{min-height:calc(100dvh - 93px);padding-bottom:28px}
.lanjut{position:sticky;bottom:0;z-index:2;display:flex;align-items:center;justify-content:space-between;gap:10px 24px;padding:14px 40px;background:#fff;border-top:1px solid #C9D3CC}
.lanjut .btn{min-width:min(400px,50%);font-size:18px}.lanjut span{font-variant-numeric:tabular-nums}
@media(max-width:900px){.lanjut{padding:14px 20px}}
@media(max-width:600px){.hasil{min-height:calc(100dvh - 124px)}.lanjut{flex-direction:column;align-items:stretch;padding:10px 16px 14px;text-align:center}.lanjut .btn{min-width:0}}
</style>
@endpush
@section('content')
<div class="wrap hasil">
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
                <h2 style="font-size:clamp(28px,3.4vw,44px)">Kunjungan Anda sudah dicatat</h2><span style="font-size:20px;max-width:34ch">{{ $tujuan ? 'Sampaikan kepada petugas resepsionis bahwa Anda akan menemui '.$tujuan.'.' : 'Silakan hubungi petugas resepsionis.' }} Tidak perlu nomor antrian.</span>
            @endif
            </section>
            <p class="card">Foto layar ini atau simpan kode kunjungan. @if($nomor)Jika nomor Anda terlewat, cek lagi dengan kode ini untuk mengambil nomor baru.@endif</p>
        </div>
        <aside class="card stack center" style="width:36%">
            {!! kode_qr(url('/antrian/cek').'?kode='.$kunjungan->kode, 220) !!}
            <p>Kode kunjungan</p>
            <strong style="font-size:clamp(24px,2.4vw,40px)">{{ $kunjungan->kode }}</strong>
            @if($nomor)<a class="btn secondary" style="width:100%" href="/antrian/cek?kode={{ $kunjungan->kode }}">Cek posisi antrian</a>@endif
        </aside>
    </div>
</div>
<footer class="lanjut"><p>Layar ini berganti sendiri dalam <span data-sisa>60</span> detik.</p><a class="btn" href="/kiosk">Kembali ke buku tamu</a></footer>
@endsection
