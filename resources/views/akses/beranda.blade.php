@extends('layouts.app')
@section('publik','1')
@section('title','Layanan Terpadu')
@push('styles')
<link href="/beranda.css" rel="stylesheet">
@endpush
@section('content')
<header class="brandbar">
<div class="wrap">
<div class="identitas"><img src="/brand/logo.png" alt="Kemenkes Poltekkes Manado" class="logo">
<div class="wordmark"><strong>TINUTUAN</strong><span>Macam-macam urusan dapat kami tangani</span></div></div>
<div class="row"><img src="/brand/slogan.png" alt="Bergerak Inovatif Berdampak" class="slogan">
<a class="btn secondary" href="/panel"><x-heroicon-o-user-circle width="20"/>@auth Dasbor saya @else Masuk staf @endauth</a></div>
</div></header>
<main class="wrap portal">
<div class="welcome"><div><h1>Selamat datang di Layanan Terpadu</h1><p>Layanan apa yang Anda perlukan hari ini?</p></div>
<div class="jam"><strong id="waktu">{{ now('Asia/Makassar')->format('H.i') }} WITA</strong>
<span>{{ now('Asia/Makassar')->translatedFormat('l, j F Y') }}</span></div></div>
<div class="layanan">
<div class="pilihan">
@foreach([
['/booking','Janji temu','Pilih pegawai dan jadwal kunjungan','calendar-days','#e1f2e5','#216949'],
['/kiosk','Buku tamu','Daftar kunjungan dan ambil nomor antrian','identification','#ddf1f0','#12746d'],
['/antrian/cek','Cek antrian','Lihat posisi dan perkiraan waktu tunggu','queue-list','#e2ecf7','#315d8d'],
['/kalender','Kalender kampus','Jadwal ruangan dan agenda akademik','calendar-date-range','#fbf0d6','#8a6212'],
['/sewa','Sewa aset','Ajukan sewa ruangan atau peralatan','building-office-2','#ece8f6','#68509a'],
['/lapor','Lapor security','Catat kejadian dari pos jaga','shield-check','#ecefed','#475c53']
] as [$url,$judul,$teks,$ikon,$dasar,$warna])
<a class="pilih" href="{{ $url }}">
<span class="baris"><span class="simbol" style="background:{{ $dasar }};color:{{ $warna }}"><x-dynamic-component :component="'heroicon-o-'.$ikon" width="30"/></span><x-heroicon-o-arrow-up-right width="22" stroke-width="2"/></span>
<span class="ket"><strong>{{ $judul }}</strong><span>{{ $teks }}</span></span>
</a>
@endforeach
</div>
<aside>
<livewire:antrian-lobi/>
<a href="/booking/status" class="pintas"><span class="simbol"><x-heroicon-o-calendar-days width="28"/></span><span><strong>Punya janji temu?</strong><span>Cek status booking</span></span><x-heroicon-o-chevron-right width="21"/></a>
<a href="{{ route('legalisir.cek') }}" class="pintas" style="background:#e1f2e5"><span class="simbol"><x-heroicon-o-document-check width="28"/></span><span><strong>Cek legalisir</strong><span>Lihat apakah siap diambil</span></span><x-heroicon-o-chevron-right width="21"/></a>
</aside>
</div>
</main>
<script>
const formatter=new Intl.DateTimeFormat('id-ID',{hour:'2-digit',minute:'2-digit',hour12:false,timeZone:'Asia/Makassar'});
setInterval(()=>document.getElementById('waktu').textContent=formatter.format(new Date())+' WITA',10000);
</script>
@endsection
