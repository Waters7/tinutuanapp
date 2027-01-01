@extends('layouts.app')
@section('title','Dasbor security')
@push('styles')
<style>
.jaga{background:#14211b;color:#fff;border-radius:22px;overflow:hidden}
.jaga::before{content:'';display:block;height:10px;background:repeating-linear-gradient(-58deg,#f2b33d 0 18px,#fff 18px 36px)}
.jaga>div{display:grid;gap:24px;padding:26px clamp(18px,3vw,34px) 28px}
.jaga h1{font-size:clamp(28px,3.2vw,40px);line-height:1.15;overflow-wrap:anywhere}.jaga .nama-pos{margin-bottom:6px;font-size:16px;font-weight:700;color:#f2b33d}
.jaga .ket{margin-top:8px;max-width:62ch;font-size:15px;color:#d5e2da}.jaga :focus-visible{outline-color:#f2b33d}
.pekan{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:8px;margin:0;padding:0;list-style:none}
.pekan li{padding:9px 5px 6px;border-radius:12px;background:#20352b;text-align:center;font-size:13px;color:#d5e2da}
.pekan strong{display:block;font-size:20px;line-height:1.3;color:#fff;font-variant-numeric:tabular-nums}.pekan .ini{outline:2px solid #f2b33d}
.pekan em{display:block;margin-top:5px;padding:4px 0;border-radius:8px;font-style:normal;font-size:12px;font-weight:700;background:#2b4438;color:#d5e2da}
.pekan [data-kode=P]{background:#fff2cf;color:#6f4408}.pekan [data-kode=S]{background:#dcebfa;color:#173f6f}.pekan [data-kode=M]{background:#4a69a6;color:#fff}.pekan [data-kode=L]{background:#e4e9e5;color:#42564a}
.semua-pos{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,230px),1fr));gap:10px;margin:0;padding:0;list-style:none}
.semua-pos li{padding:15px 18px;border-radius:14px;background:#20352b;overflow-wrap:anywhere}.semua-pos strong{font-size:16px}.semua-pos p{margin:4px 0 8px;font-size:15px}.semua-pos small{color:#bfd0c6}
.semua-pos .kosong{background:none;box-shadow:inset 0 0 0 2px #f2b33d}.semua-pos .kosong p{color:#f7d48b;font-weight:700}
.tugas-cepat{display:grid;grid-template-columns:1.3fr 1fr 1fr;gap:10px}.tugas-cepat:has(a:nth-child(4)){grid-template-columns:1.3fr 1fr 1fr 1fr}
.tugas-cepat a{display:flex;align-items:center;gap:13px;min-height:72px;padding:13px 18px;border-radius:14px;background:#20352b;color:#fff;font-size:16px;font-weight:700;line-height:1.3}
.tugas-cepat a:hover{background:#2b4438;text-decoration:none}.tugas-cepat a:first-child{background:#f2b33d;color:#14211b}.tugas-cepat a:first-child:hover{background:#ffc65a}
.tugas-cepat small{display:block;font-size:13px;font-weight:500;color:inherit;opacity:.85}
.daftar-jaga{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,360px),1fr));gap:20px;align-items:start}
.daftar-jaga .judul{display:flex;flex-wrap:wrap;justify-content:space-between;gap:4px 14px;align-items:baseline;margin-bottom:6px}
.daftar-jaga .baris{display:flex;justify-content:space-between;align-items:center;gap:14px;padding:13px 0;border-top:1px solid var(--line);color:var(--ink);font-weight:600;overflow-wrap:anywhere}
.daftar-jaga .baris small{display:block;margin-top:2px;font-size:13px;font-weight:450}.daftar-jaga .baris .badge{flex-shrink:0}.daftar-jaga a.baris:hover{text-decoration:none;color:var(--green)}
.daftar-jaga .muted{font-size:14px}.badge.berat{background:#fdece8;color:#8a2814}.badge.perlu{background:#fff2cf;color:#6f4408}
@media(max-width:680px){.jaga{border-radius:18px}.jaga>div{gap:20px}.pekan{gap:4px}.pekan li{padding-inline:2px;font-size:12px}.pekan strong{font-size:18px}.pekan em{font-size:11px}
.tugas-cepat,.tugas-cepat:has(a:nth-child(4)){grid-template-columns:1fr 1fr}.tugas-cepat a:nth-child(4){grid-column:1/-1}.tugas-cepat a{min-height:64px;padding:11px 13px;font-size:15px;gap:10px}.tugas-cepat a:first-child{grid-column:1/-1}.tugas-cepat svg{width:22px}.daftar-jaga{gap:14px}}
</style>
@endpush
@section('content')
@php
    $jam = fn ($saat): string => $saat->tz('Asia/Makassar')->format('H.i');
    $kapan = fn ($saat): string => $saat->isSameDay($kini) ? 'hari ini' : ($saat->isSameDay($kini->addDay()) ? 'besok' : $saat->translatedFormat('l, j F'));
    if ($kepala) {
        $terjaga = collect($penjagaan)->filter(fn (array $p): bool => $p['sekarang'] !== '')->count();
        $judul = $terjaga ? $terjaga.' dari '.count($penjagaan).' pos terjaga sekarang' : 'Belum ada petugas di jadwal saat ini';
    } else {
        $judul = match (true) {
            $tugas['sedang'] !== null => 'Sedang jaga sampai '.$jam($tugas['sedang']['selesai']),
            $tugas['berikut'] !== null => 'Jaga berikutnya '.$kapan($tugas['berikut']['mulai']).' pukul '.$jam($tugas['berikut']['mulai']),
            in_array('L', $pekan, true) => 'Tidak ada shift dalam tujuh hari ini',
            default => 'Nama Anda belum ada di jadwal jaga',
        };
        $shiftnya = $tugas['sedang'] ?? $tugas['berikut'];
    }
@endphp
<section class="jaga" data-segar="jaga"><div>
<header>
<p class="nama-pos">{{ $kepala ? 'Semua pos jaga' : ($pos->nama ?? 'Pos belum ditentukan') }}</p>
<h1>{{ $judul }}</h1>
<p class="ket">@if($kepala){{ $kini->translatedFormat('l, j F Y') }}
@else{{ $nama }}{{ $shiftnya ? ', shift '.$shiftnya['nama'] : '' }}. {{ $kini->translatedFormat('l, j F Y') }}.
@if(!$shiftnya && !in_array('L', $pekan, true)) Hubungi kepala keamanan bila Anda seharusnya bertugas.@endif @endif</p>
</header>
@if($kepala)
<ul class="semua-pos">
@foreach($penjagaan as $p)
<li @class(['kosong' => $p['sekarang'] === ''])><strong>{{ $p['pos'] }}</strong><p>{{ $p['sekarang'] ?: 'Belum ada petugas' }}</p>
@if($p['mulai'])<small>Berikutnya pukul {{ $jam($p['mulai']) }}, {{ $p['berikut'] ?: 'belum ada petugas' }}</small>@endif</li>
@endforeach
</ul>
@else
<ol class="pekan" aria-label="Jadwal jaga Anda tujuh hari ke depan">
@foreach($pekan as $tanggal => $kode)
@php($hari = \Carbon\CarbonImmutable::parse($tanggal))
<li @class(['ini' => $loop->first]) @if($loop->first) aria-current="date" @endif>{{ $hari->translatedFormat('D') }}<strong>{{ $hari->day }}</strong><em data-kode="{{ $kode }}">{{ \App\Domain\Keamanan\JadwalJaga::KODE[$kode] ?? 'Kosong' }}</em></li>
@endforeach
</ol>
@endif
<nav class="tugas-cepat" aria-label="Tugas security">
@if($kepala)
<a href="{{ route('lapor.panel', ['status' => 'baru']) }}"><x-heroicon-o-shield-exclamation width="27"/><span>Laporan baru<small>{{ $jumlahLaporan ? $jumlahLaporan.' menunggu, '.$jumlahBerat.' kejadian berat' : 'Semua sudah ditindaklanjuti' }}</small></span></a>
<a href="{{ route('security.rekap') }}"><x-heroicon-o-document-chart-bar width="27"/><span>Laporan mingguan<small>Dan bulanan</small></span></a>
<a href="{{ route('jaga.index') }}"><x-heroicon-o-table-cells width="27"/><span>Jadwal jaga</span></a>
<a href="{{ route('jaga.petugas') }}"><x-heroicon-o-qr-code width="27"/><span>Petugas dan QR</span></a>
@else
<a href="/lapor"><x-heroicon-o-megaphone width="27"/><span>Buat laporan<small>Kejadian atau jaga malam</small></span></a>
<a href="{{ route('paket.terima') }}"><x-heroicon-o-camera width="27"/><span>Terima paket</span></a>
<a href="{{ route('paket.panel') }}"><x-heroicon-o-cube width="27"/><span>Serahkan paket</span></a>
@endif
</nav>
</div></section>

<div class="daftar-jaga">
@if($kepala)
<section class="card" data-segar="jadwal"><div class="judul"><h2>Jadwal yang perlu diisi</h2><a href="{{ route('jaga.index') }}">Buka jadwal</a></div>
@forelse($belumTerisi as $b)
<a class="baris" href="{{ route('jaga.index', ['pos' => $b['pos'], 'bulan' => $b['bulan']]) }}"><span>{{ $b['nama'] }}<small>{{ $b['catatan'] }}</small></span><x-heroicon-o-chevron-right width="18"/></a>
@empty<p class="muted">Semua shift tujuh hari ke depan sudah ada petugasnya.</p>@endforelse</section>
@else
<section class="card" data-segar="rekan"><div class="judul"><h2>Petugas di pos ini</h2><a href="{{ route('jaga.index', array_filter(['pos' => $pos?->id])) }}">Jadwal lengkap</a></div>
@forelse($penjagaan as $p)
<div class="baris"><span>Sekarang<small>{{ $p['sekarang'] ?: 'Belum ada petugas di jadwal' }}</small></span></div>
@if($p['mulai'])<div class="baris"><span>Berikutnya, shift {{ $p['shift'] }} pukul {{ $jam($p['mulai']) }}<small>{{ $p['berikut'] ?: 'Belum ada petugas di jadwal' }}</small></span></div>@endif
@empty<p class="muted">Pindai QR di pos jaga saat masuk supaya petugas pos itu tampil di sini.</p>@endforelse</section>
<section class="card" data-segar="paket"><div class="judul"><h2>Paket belum diambil</h2>@if($jumlahPaket > count($paket))<a href="{{ route('paket.panel') }}">Lihat semua {{ $jumlahPaket }}</a>@endif</div>
@forelse($paket as $p)
<a class="baris" href="{{ route('paket.panel', ['q' => $p->kode]) }}"><span>{{ $p->nama_penerima }}<small>{{ $p->kode }}, tiba {{ $p->tiba_pada->tz('Asia/Makassar')->translatedFormat('j M H.i') }}</small></span>
@if($p->lewatTigaHari())<span class="badge perlu">Lewat 3 hari</span>@else<x-heroicon-o-chevron-right width="18"/>@endif</a>
@empty<p class="muted">Tidak ada paket yang menunggu di kampus ini.</p>@endforelse</section>
@endif
<section class="card" data-segar="laporan"><div class="judul"><h2>{{ $kepala ? 'Laporan menunggu tindak lanjut' : 'Laporan pos ini' }}</h2><a href="{{ route('lapor.panel') }}">Semua laporan</a></div>
@forelse($laporan as $l)
<a class="baris" href="{{ route('lapor.panel', ['laporan' => $l->id]) }}"><span>{{ \App\Domain\Keamanan\Laporan::KATEGORI[$l->kategori] }}, {{ $l->lokasi }}<small>{{ $kepala ? $l->pos->nama.', ' : '' }}{{ $l->waktu_kejadian->tz('Asia/Makassar')->translatedFormat('j M H.i') }}, {{ $l->nama_petugas }}</small>@if($kepala && $l->berita)<small>Draf berita acara siap</small>@endif</span>
@if($kepala)<span @class(['badge', 'berat' => $l->tingkat === 'berat'])>{{ ucfirst($l->tingkat) }}</span>
@else<span @class(['badge', 'perlu' => $l->status === 'baru'])>{{ $l->status === 'baru' ? 'Menunggu' : ucfirst($l->status) }}</span>@endif</a>
@empty<p class="muted">{{ $kepala ? 'Tidak ada laporan yang menunggu.' : 'Belum ada laporan dari pos ini.' }}</p>@endforelse</section>
<section class="card" data-segar="cctv"><div class="judul"><h2>Akses CCTV perlu diserahkan</h2><a href="{{ route('cctv.panel') }}">Buka daftar</a></div>
@forelse($cctv as $c)
<a class="baris" href="{{ route('cctv.panel', ['status' => 'disetujui']) }}#cctv-{{ $c->id }}"><span>{{ $c->nama }}, {{ $c->instansi }}<small>{{ $c->lokasi }}, {{ $c->titik }}</small></span><x-heroicon-o-chevron-right width="18"/></a>
@empty<p class="muted">Tidak ada pengajuan yang menunggu diserahkan.</p>@endforelse</section>
@if($kepala)
<section class="card" data-segar="petugas"><div class="judul"><h2>Petugas security</h2><a href="{{ route('jaga.petugas') }}">Kelola petugas</a></div>
<div class="baris"><span>{{ $jumlahPetugas }} petugas aktif<small>{{ $belumMasuk ? $belumMasuk.' belum pernah masuk aplikasi' : 'Semua sudah pernah masuk aplikasi' }}</small></span></div>
@if($tanpaNomor)<div class="baris"><span>{{ $tanpaNomor }} petugas tanpa nomor HP<small>Isi nomornya supaya dapat masuk lewat QR pos.</small></span><span class="badge perlu">Perlu diisi</span></div>@endif</section>
@endif
</div>
<small id="diperbarui" role="status">Diperbarui {{ $kini->format('H.i') }} WITA</small>
<script src="/segar.js?v={{ config('tinutuan.versi') }}" data-jeda="30"></script>
@endsection
