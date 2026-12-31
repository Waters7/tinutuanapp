@extends('layouts.app')
@section('title','Pusat informasi')
@push('styles')
<style>
.meja{display:grid;grid-template-columns:auto minmax(0,1fr);gap:18px 22px;align-items:center;padding:28px clamp(18px,3vw,34px) 24px;border-radius:22px;background:#17523c;color:#fff}
.meja .tanda-i{width:78px;height:78px}.meja h1{font-size:clamp(26px,3vw,36px)}.meja header p{margin-top:4px;font-size:15px;color:#d5e9dd}
.meja form,.meja nav{grid-column:1/-1}.meja form{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px 10px}.meja label{grid-column:1/-1;font-size:15px}
.meja input{min-height:60px;padding-inline:20px;border:0;border-radius:14px;font-size:18px;color:#14211b}.meja form .btn{min-height:60px;padding-inline:30px;border-radius:14px;background:#f2b33d;color:#14211b;font-size:16px}.meja form .btn:hover{background:#ffc65a}
.meja nav{display:flex;flex-wrap:wrap;gap:8px 24px}.meja nav a{display:inline-flex;align-items:center;gap:8px;min-height:36px;color:#fff;font-size:15px}.meja :focus-visible{outline-color:#f2b33d}
.info-loket{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,210px),1fr));margin:0;padding:0;list-style:none;border:1px solid var(--line);border-radius:18px;background:#fff;overflow:hidden}
.info-loket li{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:15px 20px;box-shadow:-1px -1px 0 var(--line);font-weight:650}.info-loket strong{font-size:23px;font-variant-numeric:tabular-nums;white-space:nowrap}
.info-loket small{display:block;font-size:13px;font-weight:450}.info-loket .sepi{color:#8b9a92}
.info-kisi{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(0,1fr);gap:20px;align-items:start}.info-kisi>div{display:grid;gap:20px}
.info .judul{display:flex;flex-wrap:wrap;justify-content:space-between;gap:4px 14px;align-items:baseline;margin-bottom:6px}
.info .baris{display:flex;justify-content:space-between;align-items:center;gap:14px;padding:13px 0;border-top:1px solid var(--line);color:var(--ink);font-weight:600;overflow-wrap:anywhere}
.info a.baris:hover{text-decoration:none;color:var(--green)}.info .baris small{display:block;margin-top:2px;font-size:13px;font-weight:450}.info .baris>span:first-child{flex:1;min-width:0}.info .baris .badge{flex-shrink:0}
.info .berjam{display:grid;grid-template-columns:62px minmax(0,1fr) auto}.info .berjam time{font-size:17px;font-weight:800;font-variant-numeric:tabular-nums}
.info .btn.kecil{min-height:40px;padding:8px 14px}.info .muted{font-size:14px}.badge.perlu{background:#fff2cf;color:#6f4408}
.temuan{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,340px),1fr));gap:8px 34px;align-items:start}.temuan h3{margin:12px 0 4px}
@media(max-width:1100px){.info-kisi{grid-template-columns:minmax(0,1fr)}}
@media(max-width:680px){.meja{border-radius:18px;gap:16px;padding-block:22px 20px}.meja .tanda-i{width:56px;height:56px}.meja form{grid-template-columns:minmax(0,1fr)}.meja input,.meja form .btn{min-height:54px}.info-loket li{padding:12px 16px}.info .berjam{grid-template-columns:52px minmax(0,1fr)}.info .berjam>:last-child:not(span:first-of-type){grid-column:2;justify-self:start}}
</style>
@endpush
@section('content')
@php
    $wita = fn (?string $utc, string $pola = 'H.i'): string => \App\Domain\Kunjungan\Layanan::waktu($utc, $pola);
    $keadaan = ['menunggu' => 'Belum dikonfirmasi', 'disetujui' => 'Disetujui', 'dijadwalkan_ulang' => 'Jadwal baru', 'hadir' => 'Sudah datang'];
    $antrian = ['menunggu' => 'menunggu', 'dipanggil' => 'sedang dipanggil', 'dilayani' => 'sedang dilayani', 'selesai' => 'selesai dilayani', 'terlewat' => 'terlewat'];
@endphp
<section class="meja">
<svg class="tanda-i" viewBox="0 0 80 80" aria-hidden="true"><rect width="80" height="80" rx="20" fill="#fff"/><circle cx="40" cy="21" r="7.5" fill="#17523c"/><path d="M30 35h16v24h7v8H28v-8h7V43h-5z" fill="#17523c"/></svg>
<header><h1>Pusat informasi</h1><p>{{ $kini->translatedFormat('l, j F Y') }}. {{ $operasional['pesan'] }}.</p></header>
<form method="get" action="{{ route(request()->routeIs('informasi') ? 'informasi' : 'panel') }}" role="search">
<label for="cari">Cari tamu, nomor antrian, paket, surat atau pegawai</label>
<input id="cari" type="search" name="cari" maxlength="100" value="{{ $cari }}" placeholder="Contoh, Ferry atau L-012" autocomplete="off">
<button class="btn">Cari</button>
</form>
<nav aria-label="Tugas resepsionis">
@if($kiosk)<a href="/kiosk"><x-heroicon-o-book-open width="20"/>Buka buku tamu</a>@endif
<a href="/panel/kunjungan/vip"><x-heroicon-o-user-plus width="20"/>Catat tamu VIP</a>
<a href="{{ route('paket.terima') }}"><x-heroicon-o-cube width="20"/>Terima paket</a>
<a href="{{ route('surat.index') }}"><x-heroicon-o-envelope width="20"/>Catat surat</a>
<a href="{{ route('legalisir.cek') }}"><x-heroicon-o-academic-cap width="20"/>Cek legalisir</a>
<a href="{{ route('kalender') }}"><x-heroicon-o-calendar-days width="20"/>Kalender ruangan</a>
</nav>
</section>

<div class="info stack">
@if($hasil !== null)
<section class="card" aria-label="Hasil pencarian" id="hasil"><div class="judul"><h2>Hasil untuk “{{ $cari }}”</h2><a href="{{ url()->current() }}">Hapus pencarian</a></div>
@if($hasil === [])<p class="muted">Tidak ada yang cocok. Coba nama depan saja, nomor antrian hari ini, atau nomor HP penerima paket.</p>@endif
<div class="temuan">
@isset($hasil['booking'])<div><h3>Booking</h3>
@foreach($hasil['booking'] as $b)<div class="baris"><span>{{ $b->nama }}{{ $b->instansi ? ', '.$b->instansi : '' }}<small>{{ $wita($b->jadwal, 'l, j M H.i') }}, ke {{ $b->tujuan }}</small></span><span @class(['badge', 'perlu' => $b->status === 'menunggu'])>{{ $keadaan[$b->status] }}</span></div>@endforeach</div>@endisset
@isset($hasil['kunjungan'])<div><h3>Tamu hari ini</h3>
@foreach($hasil['kunjungan'] as $k)<a class="baris" href="{{ route('kunjungan.panel', ['cari' => $k->kode]) }}"><span>{{ $k->nama }}<small>Masuk {{ $wita($k->waktu_masuk) }}{{ $k->waktu_keluar ? ', keluar '.$wita($k->waktu_keluar) : '' }}, {{ $k->tujuan }}</small>
@if($k->kode_tampil)<small>{{ $k->loket }}, {{ $antrian[$k->status] ?? $k->status }}</small>@endif</span>@if($k->kode_tampil)<span class="badge">{{ $k->kode_tampil }}</span>@endif</a>@endforeach</div>@endisset
@isset($hasil['paket'])<div><h3>Paket belum diambil</h3>
@foreach($hasil['paket'] as $p)<a class="baris" href="{{ route('paket.panel', ['q' => $p->kode]) }}"><span>{{ $p->nama_penerima }}<small>{{ $p->lokasi ?? 'Layanan Terpadu' }}, tiba {{ $p->tiba_pada->tz('Asia/Makassar')->translatedFormat('j M H.i') }}</small></span><span class="badge">{{ $p->kode }}</span></a>@endforeach</div>@endisset
@isset($hasil['surat'])<div><h3>Surat masuk</h3>
@foreach($hasil['surat'] as $s)<a class="baris" href="{{ route('surat.index', ['q' => $s->nomor_agenda]) }}"><span>{{ $s->perihal }}<small>Dari {{ $s->asal }}, untuk {{ $s->kepada ?: 'belum ditulis' }}</small></span><span @class(['badge', 'perlu' => ! $s->diarsipkan_pada])>{{ $s->diarsipkan_pada ? 'Di arsiparis' : 'Belum diserahkan' }}</span></a>@endforeach</div>@endisset
@isset($hasil['pegawai'])<div><h3>Pegawai</h3>
@foreach($hasil['pegawai'] as $p)<div class="baris"><span>{{ $p->nama }}<small>{{ collect([$p->jabatan, $p->unitKerja?->nama])->filter()->implode(', ') ?: 'Unit belum diisi' }}</small></span></div>@endforeach</div>@endisset
</div></section>
@endif

<ul class="info-loket" aria-label="Loket" data-segar="loket">
@foreach($loket as $l)
<li><span>{{ $l->nama }}<small>{{ $l->layanan }}, {{ $l->sisa ? $l->sisa.' menunggu' : 'tidak ada antrian' }}</small></span><strong @class(['sepi' => ! $l->nomor])>{{ $l->nomor ?? 'Kosong' }}</strong></li>
@endforeach
</ul>

<div class="info-kisi">
<div>
<section class="card" data-segar="tamu"><div class="judul"><h2>Tamu yang sudah booking hari ini</h2><a href="{{ route('kunjungan.panel') }}">Semua kunjungan</a></div>
@forelse($tamu as $b)
<div class="baris berjam"><time datetime="{{ \Carbon\CarbonImmutable::parse($b->jadwal, 'UTC')->toIso8601String() }}">{{ $wita($b->jadwal) }}</time><span>{{ $b->nama }}{{ $b->instansi ? ', '.$b->instansi : '' }}<small>Ke {{ $b->tujuan }}</small></span>
@if(in_array($b->status, ['disetujui', 'dijadwalkan_ulang'], true))<form method="post" action="{{ route('informasi.datang', $b->id) }}">@csrf<button class="btn secondary kecil" aria-label="Catat {{ $b->nama }} sudah datang">Catat datang</button></form>
@else<span @class(['badge', 'perlu' => $b->status === 'menunggu'])>{{ $keadaan[$b->status] }}</span>@endif</div>
@empty<p class="muted">Belum ada booking untuk hari ini. Tamu tanpa booking mengisi buku tamu.</p>@endforelse</section>
<section class="card"><div class="judul"><h2>Jam layanan</h2></div>
@forelse($jam as $satu)<div class="baris"><span>{{ $satu }}</span></div>@empty<p class="muted">Jam layanan belum diatur.</p>@endforelse
@foreach($agenda->where('memblokir_layanan', true) as $a)<div class="baris"><span>{{ $a->judul }}<small>{{ \Carbon\CarbonImmutable::parse($a->mulai)->translatedFormat('l, j F') }}{{ $a->selesai > $a->mulai ? ' sampai '.\Carbon\CarbonImmutable::parse($a->selesai)->translatedFormat('l, j F') : '' }}</small></span><span class="badge perlu">Layanan tutup</span></div>@endforeach</section>
</div>
<div>
<section class="card" data-segar="perlu"><div class="judul"><h2>Perlu diselesaikan</h2></div>
<a class="baris" href="{{ route('paket.panel', $paketLama ? ['status' => 'lewat'] : []) }}"><span>Paket belum diambil<small>{{ $paketLama ? $paketLama.' sudah lewat tiga hari' : 'Tidak ada yang lewat tiga hari' }}</small></span><span @class(['badge', 'perlu' => $paketLama])>{{ $jumlahPaket }}</span></a>
<a class="baris" href="{{ route('surat.index', ['arsip' => 'belum']) }}"><span>Surat belum diserahkan ke arsiparis</span><span @class(['badge', 'perlu' => $suratBelumArsip])>{{ $suratBelumArsip }}</span></a>
<a class="baris" href="{{ route('kunjungan.panel', ['status' => 'berkunjung']) }}"><span>Tamu belum dicatat keluar</span><span class="badge">{{ $berkunjung }}</span></a></section>
<section class="card" data-segar="ruangan"><div class="judul"><h2>Ruangan dipakai hari ini</h2><a href="{{ route('kalender') }}">Kalender</a></div>
@forelse($ruangan as $r)<div class="baris"><span>{{ $r['ruangan'] }}<small>{{ $r['judul'] }}</small></span><span class="badge">{{ $r['jam'] }}</span></div>
@empty<p class="muted">Tidak ada ruangan yang dipakai lagi hari ini.</p>@endforelse</section>
<section class="card" data-segar="agenda"><div class="judul"><h2>Agenda kampus</h2><a href="{{ route('kalender', ['tab' => 'akademik']) }}">Semua agenda</a></div>
@forelse($agenda as $a)<div class="baris"><span>{{ $a->judul }}</span><span class="badge">{{ $a->mulai <= $kini->toDateString() ? 'Hari ini' : \Carbon\CarbonImmutable::parse($a->mulai)->translatedFormat('j M') }}</span></div>
@empty<p class="muted">Belum ada agenda mendatang.</p>@endforelse</section>
</div>
</div>
<small id="diperbarui" role="status">Diperbarui {{ $kini->format('H.i') }} WITA</small>
</div>
<script src="/segar.js?v={{ config('tinutuan.versi') }}" data-jeda="20"></script>
@endsection
