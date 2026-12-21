@extends('kunjungan.base')
@section('title','Status booking')
@section('content')
<div class="mobile">
    <header class="row between">
        <img class="logo" src="/brand/logo.png" alt="Poltekkes Kemenkes Manado">
        <span class="brand">TINUTUAN</span>
    </header>
    <main class="stack">
        @if($booking)
        <h1>{{ $booking->status==='menunggu'?'Permintaan terkirim':'Status janji temu' }}</h1>
        <div class="card stack center">
            <div class="pill" style="background:#E3F1E8;color:#1F6B4A">{{ ucfirst(str_replace('_',' ',$booking->status)) }}</div>
            @if(!in_array($booking->status,['ditolak','hadir']))
            {!! kode_qr(url('/booking/status').'?kode='.$booking->kode, 200) !!}
            @endif
            <div><p>Kode booking</p><h2>{{ $booking->kode }}</h2></div>
            <strong>{{ \App\Domain\Kunjungan\Layanan::waktu($booking->jadwal_final??$booking->jadwal_usulan,'l, j F Y · H.i') }} WITA</strong>
            @if($booking->alasan)<p>{{ $booking->alasan }}</p>@endif
        </div>
        @if($booking->status==='menunggu')
        <p>Simpan kode ini. Admin layanan terpadu akan mengonfirmasi permintaan Anda melalui WhatsApp.</p>
        @elseif(in_array($booking->status,['disetujui','dijadwalkan_ulang']))
        <p>Pada hari janji temu, pindai QR ini di kiosk resepsionis untuk mencatat kedatangan.</p>
        @endif
        @else
        <h1>Cek status booking</h1>
        <form class="card stack">
            <label>Kode booking<input required name="kode" placeholder="BK-…" maxlength="60"></label>
            @if(request('kode'))<p class="error">Kode booking tidak ditemukan.</p>@endif
            <button class="btn">Periksa status</button>
        </form>
        @endif
    </main>
    <footer><a href="/booking" class="btn secondary">Buat janji lain</a></footer>
</div>
@endsection
