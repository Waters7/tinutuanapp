@extends('layouts.app')
@section('publik','1')
@section('title','Layanan Terpadu')
@push('styles')
<link href="/beranda.css" rel="stylesheet">
@endpush
@section('content')
@php
$kiosk = \App\Domain\Master\Perangkat::kiosk(request());
$bukuTamu = ['/kiosk', 'Buku tamu', 'Daftar kunjungan dan ambil nomor antrian'];
$petugas = auth()->user();
$boleh = fn (bool $izin): bool => ! $petugas || $izin;
$catatan = [
    ...($boleh((bool) $petugas?->can('kelola paket')) ? [['/panel/terima-paket', 'Terima paket', 'Foto, nama penerima dan nomor HP']] : []),
    ...($boleh((bool) $petugas?->can('kelola surat')) ? [['/panel/surat#catat', 'Catat surat', 'Surat masuk dan surat keluar']] : []),
    ...($boleh((bool) $petugas?->hasAnyRole(['resepsionis', 'super_admin'])) ? [['/panel/kunjungan/vip', 'Tamu VIP', 'Data tamu, tujuan dan foto']] : []),
    ['/lapor', 'Lapor kejadian', 'Petugas pos jaga, masuk dengan PIN'],
];
$kelompok = [
    ['jagung', 'Datang dan sewa', [
        ...($kiosk ? [$bukuTamu] : []),
        ['/booking', 'Booking antrian', 'Pilih jadwal dari HP untuk legalisir, ijazah, urusan umum atau bertemu pegawai'],
        ['/sewa', 'Sewa aset', 'Ruangan, kendaraan atau peralatan kampus'],
        ['/kalender', 'Kalender kampus', 'Jadwal ruangan dan agenda akademik'],
    ]],
    ['daun', 'Cek status', [
        ['/antrian/cek', 'Nomor antrian', 'Posisi dan perkiraan waktu tunggu'],
        ['/booking/status', 'Booking antrian', 'QR kedatangan, nomor antrian dan pembatalan'],
        ['/legalisir/cek', 'Legalisir', 'Apakah dokumen sudah siap diambil'],
    ]],
    ['labu', 'Catatan petugas', $catatan],
];
@endphp
<header class="bar"><div class="wrap">
    <img src="/brand/logo.png" alt="Kemenkes Poltekkes Manado" class="logo">
    <picture class="nama"><source media="(max-width:760px)" srcset="/brand/tinutuan-ikon.svg">@include('layouts.tanda')</picture>
    <img src="/brand/slogan.png" alt="Bergerak Inovatif Berdampak" class="slogan">
    <a class="btn secondary" href="/panel">@auth Dasbor saya @else Masuk staf @endauth</a>
</div></header>
<main>
    <section class="pembuka"><div class="wrap">
        <div class="sapa">
            <h1>Mau urus apa hari&nbsp;ini?</h1>
            <p>Macam-macam urusan di Layanan Terpadu dapat kami tangani.</p>
            <div class="utama">
                @if($kiosk)<a class="btn" href="/kiosk">Isi buku tamu</a>@endif
                <a class="btn {{ $kiosk ? 'putih' : '' }}" href="/booking">Booking antrian</a>
                @unless($kiosk)<a class="btn putih" href="/antrian/cek">Cek nomor antrian</a>@endunless
            </div>
            <p class="jam"><strong id="waktu">{{ now('Asia/Makassar')->format('H.i') }} WITA</strong> {{ now('Asia/Makassar')->translatedFormat('l, j F Y') }}<br>{{ \App\Domain\Master\JamOperasional::keadaan()['pesan'] }}</p>
        </div>
        <div class="mangkuk" id="mangkuk" hidden><canvas aria-hidden="true"></canvas></div>
    </div></section>
    <div class="wrap isi">
        <div class="kelompok">
            @foreach($kelompok as [$bahan, $judul, $tautan])
            <section data-bahan="{{ $bahan }}">
                <h2><svg viewBox="0 0 24 24" width="22" aria-hidden="true">
                    @if($bahan === 'jagung')<path fill="#e2a60f" d="M5 22V9a7 7 0 0 1 14 0v13Z"/>
                    @elseif($bahan === 'daun')<path fill="#5fa83a" d="M6 22V12C6 6 11 3 18 1c2 6 1 11-5 14v7Z"/>
                    @else<path fill="#ee8a24" d="M3 22V14A12 12 0 0 1 15 2h6v20Z"/>@endif
                </svg>{{ $judul }}</h2>
                @foreach($tautan as [$url, $nama, $teks])
                <a href="{{ $url }}"><strong>{{ $nama }}</strong><span>{{ $teks }}</span></a>
                @endforeach
            </section>
            @endforeach
        </div>
        <aside><livewire:antrian-lobi/></aside>
    </div>
</main>
<script>
const formatter=new Intl.DateTimeFormat('id-ID',{hour:'2-digit',minute:'2-digit',hour12:false,timeZone:'Asia/Makassar'});
setInterval(()=>document.getElementById('waktu').textContent=formatter.format(new Date())+' WITA',10000);
</script>
<script src="/mangkuk-3d.js" defer></script>
@endsection
