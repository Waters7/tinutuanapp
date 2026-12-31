@extends('kunjungan.base')
@section('title','Kunjungan disetujui')
@push('styles')
<style>
.hari{display:flex;gap:10px;flex-wrap:wrap}.hari a{display:flex;align-items:center;min-height:64px;padding:0 22px;border-radius:14px;border:1px solid #C9D3CC;background:#fff;color:#14211B;font-weight:700}.hari [aria-current]{background:#17523C;border-color:#17523C;color:#fff}
.janji{list-style:none;margin:0;padding:0}
.janji li{display:grid;grid-template-columns:120px minmax(0,1fr) auto;gap:6px 20px;align-items:center;padding:18px 4px;border-top:1px solid #E1E8E3}.janji li:first-child{border:0}
.janji time{font-size:22px;font-weight:800;font-variant-numeric:tabular-nums}.janji strong{font-size:19px}
.janji .cap{padding:8px 14px;border-radius:99px;font-size:14px;font-weight:700;background:#E3F3E8;color:#17523C}.janji .cap.datang{background:#17523C;color:#fff}.janji .cap.ulang{background:#FFF2CF;color:#6F450B}
@media(max-width:600px){.hari a{flex:1;justify-content:center;padding:0 12px;text-align:center}.janji li{grid-template-columns:72px minmax(0,1fr)}.janji .cap{grid-column:2;justify-self:start}}
</style>
@endpush
@section('content')
<div class="wrap" style="max-width:1000px;margin:auto">
    <div class="row between"><a class="btn secondary" href="/kiosk">← Kembali</a><span class="brand">@include('layouts.tanda')</span></div>
    <div><h1>Kunjungan disetujui</h1><p>Booking yang sudah dikonfirmasi{{ $mendatang ? ' untuk tujuh hari ke depan' : ' untuk hari ini' }}.</p></div>
    <nav class="hari" aria-label="Waktu kunjungan">
        <a href="{{ route('kiosk.disetujui') }}" @unless($mendatang) aria-current="page" @endunless>Hari ini</a>
        <a href="{{ route('kiosk.disetujui',['waktu'=>'mendatang']) }}" @if($mendatang) aria-current="page" @endif>Tujuh hari ke depan</a>
    </nav>
    <section class="card">
        @if($janji->isEmpty())
        <h2>Belum ada kunjungan yang disetujui</h2><p>{{ $mendatang ? 'Booking baru muncul di sini setelah disetujui.' : 'Lihat tujuh hari ke depan, atau isi buku tamu untuk tamu tanpa booking.' }}</p>
        @else
        <ul class="janji">
            @foreach($janji as $b)
            <li><time datetime="{{ \Carbon\CarbonImmutable::parse($b->jadwal,'UTC')->toIso8601String() }}">@if($mendatang)<span class="tiny" style="display:block">{{ \App\Domain\Kunjungan\Layanan::waktu($b->jadwal,'D, j M') }}</span>@endif{{ \App\Domain\Kunjungan\Layanan::waktu($b->jadwal) }}</time>
                <div><strong>{{ $b->nama }}</strong><p>{{ $b->instansi ? $b->instansi.', ke ' : 'Ke ' }}{{ $b->tujuan }}</p></div>
                <span @class(['cap','datang'=>$b->status==='hadir','ulang'=>$b->status==='dijadwalkan_ulang'])>{{ ['disetujui'=>'Disetujui','dijadwalkan_ulang'=>'Jadwal baru','hadir'=>'Sudah datang'][$b->status] }}</span></li>
            @endforeach
        </ul>
        @endif
    </section>
    @unless($mendatang)<a class="btn" href="/kiosk/booking">Catat kedatangan dengan QR booking</a>@endunless
</div>
@endsection
