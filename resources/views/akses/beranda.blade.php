@extends('layouts.app')
@section('publik','1')
@section('title', __('Layanan Terpadu'))
@push('styles')
<link href="/loket-3d.css?v={{ config('tinutuan.versi') }}" rel="stylesheet">
<link href="/beranda.css?v={{ config('tinutuan.versi') }}" rel="stylesheet">
@endpush
@section('content')
@php
$kiosk = \App\Domain\Master\Perangkat::kiosk(request());
$petugas = auth()->user();
$boleh = fn (bool $izin): bool => ! $petugas || $izin;
$bukuTamu = ['/kiosk', 'book-open', __('Buku tamu'), __('Daftar kunjungan dan ambil nomor antrian')];
$booking = ['/booking', 'calendar-days', __('Booking antrian'), __('Pilih jadwal dari HP untuk legalisir, ijazah, urusan umum atau bertemu pegawai')];
$utama = $kiosk ? $bukuTamu : $booking;
$datang = [
    ...($kiosk ? [$booking] : []),
    ['/sewa', 'building-library', __('Sewa aset'), __('Ruangan, kendaraan atau peralatan kampus')],
    ['/kalender', 'calendar-date-range', __('Kalender kampus'), __('Jadwal ruangan dan agenda akademik')],
];
$status = [
    ['/antrian/cek', 'queue-list', __('Nomor antrian'), __('Posisi dan perkiraan waktu tunggu')],
    ['/booking/status', 'qr-code', __('Booking antrian'), __('QR kedatangan, nomor antrian dan pembatalan')],
    ['/survei', 'star', __('Survei layanan'), __('Nilai layanan yang baru Anda terima')],
    ['/cctv', 'video-camera', __('Akses CCTV'), __('Ajukan melihat rekaman atau cek pengajuan Anda')],
    ['/legalisir/cek', 'academic-cap', __('Legalisir'), __('Apakah dokumen sudah siap diambil')],
];
$catatan = [
    [$petugas?->can('kelola tiket sendiri') ? '/tiket?baru=1' : '/bantuan', 'lifebuoy', __('Minta bantuan'), __('Khusus pegawai: scan dokumen atau menelepon dibantu petugas, tanpa login')],
    [$petugas?->can('kelola paket') ? '/panel/terima-paket' : '/terima-paket', 'camera', __('Terima paket'), __('Foto, lokasi kampus dan penerima, tanpa login')],
    ...($boleh((bool) $petugas?->can('kelola surat')) ? [['/panel/surat#catat', 'envelope', __('Catat surat'), __('Surat masuk dan surat keluar')]] : []),
    ...($boleh((bool) $petugas?->hasAnyRole(['resepsionis', 'super_admin'])) ? [['/panel/kunjungan/vip', 'star', __('Tamu VIP'), __('Data tamu, tujuan dan foto')]] : []),
    ['/lapor', 'shield-check', __('Lapor kejadian'), __('Petugas pos jaga, masuk dengan PIN')],
];
@endphp
<header class="bar"><div class="wrap">
    <img src="/brand/logo.png" alt="Kemenkes Poltekkes Manado" class="logo">
    <picture class="nama"><source media="(max-width:760px)" srcset="/brand/tinutuan-ikon.svg">@include('layouts.tanda')</picture>
    <img src="/brand/slogan.png" alt="Bergerak Inovatif Berdampak" class="slogan">
    <nav class="bahasa" aria-label="{{ __('Pilih bahasa') }}">@foreach(\App\Http\Controllers\AksesController::BAHASA as $kode => $nama)<a href="{{ route('home', ['bahasa' => $kode]) }}" lang="{{ $kode }}" hreflang="{{ $kode }}" title="{{ $nama }}" aria-label="{{ $nama }}" @if($bahasa === $kode) aria-current="true" @endif>{{ strtoupper($kode) }}</a>@endforeach</nav>
    <a class="btn secondary" href="/panel">@auth {{ __('Dasbor saya') }} @else {{ __('Masuk staf') }} @endauth</a>
</div></header>
<main>
    <section class="pembuka">
        <div class="pemandangan" id="pemandangan" hidden><canvas aria-hidden="true"></canvas><button type="button" class="jeda" id="jeda" aria-pressed="false" data-putar="{{ __('Putar animasi') }}" data-jeda="{{ __('Jeda animasi') }}">{{ __('Jeda animasi') }}</button></div>
        <div class="wrap"><div class="sapa">
            <h1>{{ __('Layanan Terpadu Poltekkes Kemenkes Manado') }}</h1>
            <p>{{ __('Macam-macam keperluan umum dilayani di satu tempat. Pilih jadwal kedatangan lebih dulu agar tidak perlu menunggu lama.') }}</p>
            <div class="utama">
                @if($kiosk)<a class="btn" href="/kiosk">{{ __('Isi buku tamu') }}</a>@endif
                <a class="btn {{ $kiosk ? 'secondary' : '' }}" href="/booking">{{ __('Booking antrian') }}</a>
                @unless($kiosk)<a class="btn secondary" href="/antrian/cek">{{ __('Cek nomor antrian') }}</a>@endunless
            </div>
            <p class="jam"><strong id="waktu">{{ now('Asia/Makassar')->format($bahasa === 'id' ? 'H.i' : 'H:i') }} WITA</strong> {{ now('Asia/Makassar')->locale($bahasa)->translatedFormat('l, j F Y') }}</p>
        </div></div>
    </section>
    <div id="panggung"><livewire:antrian-lobi/></div>
    <div class="menu"><div class="wrap">
        <section class="datang">
            <h2>{{ __('Datang dan sewa') }}</h2>
            <div class="ubin">
                <a class="unggulan" href="{{ $utama[0] }}">
                    <svg class="siluet" viewBox="0 0 600 210" preserveAspectRatio="xMidYMax slice" aria-hidden="true"><path d="M0 150C110 146 170 118 226 78c26-19 42-40 58-44 12-3 24 0 34 8 22 18 44 50 84 74 52 31 116 34 198 36v60H0z"/><path d="M0 170c50-9 100 9 150 0s100-9 150 0 100 9 150 0 100-9 150 0v40H0z"/><path d="M0 188c50-8 100 8 150 0s100-8 150 0 100 8 150 0 100-8 150 0v22H0z"/></svg>
                    <x-dynamic-component :component="'heroicon-o-'.$utama[1]" width="34" aria-hidden="true"/>
                    <strong>{{ $utama[2] }}</strong><span>{{ $utama[3] }}</span>
                </a>
                @foreach($datang as [$url, $ikon, $nama, $teks])
                <a class="kecil" href="{{ $url }}"><x-dynamic-component :component="'heroicon-o-'.$ikon" width="28" aria-hidden="true"/><strong>{{ $nama }}</strong><span>{{ $teks }}</span></a>
                @endforeach
            </div>
        </section>
        <section class="cek">
            <h2>{{ __('Pengajuan dan status') }}</h2>
            <div class="baris">
                @foreach($status as [$url, $ikon, $nama, $teks])
                <a href="{{ $url }}"><i><x-dynamic-component :component="'heroicon-o-'.$ikon" width="24" aria-hidden="true"/></i><span><strong>{{ $nama }}</strong>{{ $teks }}</span><x-heroicon-o-chevron-right class="lanjut" width="20" aria-hidden="true"/></a>
                @endforeach
            </div>
        </section>
        <section class="petugas">
            <h2>{{ __('Pegawai dan petugas') }}</h2>
            <div class="jajar">
                @foreach($catatan as [$url, $ikon, $nama, $teks])
                <a href="{{ $url }}"><x-dynamic-component :component="'heroicon-o-'.$ikon" width="26" aria-hidden="true"/><span><strong>{{ $nama }}</strong>{{ $teks }}</span></a>
                @endforeach
            </div>
        </section>
    </div></div>
</main>
<footer class="kaki"><div class="wrap">{{ __('Politeknik Kesehatan Kementerian Kesehatan Manado') }}@if($bahasa === 'en')<br>Only this page is available in English. The pages it links to are in Indonesian.@endif</div></footer>
<script>
const formatter=new Intl.DateTimeFormat({{ Js::from($bahasa === 'id' ? 'id-ID' : 'en-GB') }},{hour:'2-digit',minute:'2-digit',hour12:false,timeZone:'Asia/Makassar'});
setInterval(()=>document.getElementById('waktu').textContent=formatter.format(new Date())+' WITA',10000);
{
    /* Kemiringan disimpan di pembungkus agar tidak hilang saat antrian diperbarui. */
    const panggung=document.getElementById('panggung'), miring=(x,y)=>{panggung.style.setProperty('--ry',x.toFixed(2));panggung.style.setProperty('--rx',y.toFixed(2))};
    panggung.addEventListener('pointermove',e=>{
        if(e.pointerType==='touch'||matchMedia('(prefers-reduced-motion: reduce)').matches)return;
        const k=panggung.getBoundingClientRect();
        miring(((e.clientX-k.left)/k.width*2-1)*16,(1-(e.clientY-k.top)/k.height*2)*7);
    },{passive:true});
    panggung.addEventListener('pointerleave',()=>miring(0,0));
}
</script>
<script src="/gedung-3d.js?v={{ config('tinutuan.versi') }}" defer></script>
@endsection
