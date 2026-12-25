@extends('kunjungan.base')
@section('title','Pilih kategori')
@push('styles')
<style>
.wrap{gap:20px;padding-bottom:30px}
.judul{border-left:1px solid #C9D3CC;padding-left:18px}
.judul p{font-size:12px;font-weight:600}
.kategori{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));grid-auto-rows:1fr;gap:16px}
.kategori a,.tautan{color:#14211B;transition:transform .15s}
.kategori a{display:flex;flex-direction:column;justify-content:space-between;padding:22px;gap:24px;text-align:left}
.kategori strong{font-size:clamp(18px,1.7vw,24px)}
.kategori p{font-size:14px;margin-top:4px}
.ikon{width:56px;height:56px;display:grid;place-items:center;border-radius:18px;flex:none}
aside{width:clamp(300px,26.6vw,400px);gap:16px!important}
.layan{background:#14211B;color:white;gap:14px}
.layan .kicker{font-size:13px;color:#C8D4CD}
.layan .kicker:before{content:'';display:inline-block;border-radius:50%;background:#5FD08A;width:8px;height:8px;margin-right:8px}
.layan p{color:#A9B8B0;font-size:12px}
.layanan{padding:11px 0;font-size:15px;border-bottom:1px solid #ffffff1f}
.layanan:last-of-type{border:0}
.layanan strong{font-size:30px;font-weight:800}
.layanan:first-child strong{color:#F2B33D}
.stat{margin-top:auto;gap:10px}
.stat>div{padding:14px;background:#ffffff14;border-radius:16px;font-size:21px;font-weight:800}
.tautan{padding:20px;border-radius:24px}
.tautan b{font-size:19px}
@media(hover:hover) and (prefers-reduced-motion:no-preference){.kategori a:hover,.tautan:hover{transform:translateY(-3px)}}
@media(max-width:1120px){.wrap{padding:18px 24px 30px;gap:16px}.kategori a{padding:16px}.kategori{gap:12px}.judul p{max-width:270px}.tautan{padding:16px}.stat>div{padding:10px}.layan{padding:18px}.layanan{padding:8px 0}.judul p{font-size:11px}.tautan b{font-size:17px}}
@media(max-width:900px){.kategori{grid-template-columns:repeat(2,minmax(0,1fr))}.wrap{padding:16px}.kategori strong{font-size:16px}.kategori p{font-size:12px}.judul{padding-left:10px}.ikon{width:44px;height:44px;border-radius:14px}.kategori a{padding:14px;border-radius:18px}.judul p{display:none}}
</style>
@endpush
@section('content')
@php
$kartu = [
    ['mahasiswa','Surat dan layanan akademik','#E3F1E8'],
    ['alumni','Legalisir, ambil ijazah','#DDF1F0'],
    ['camaba','Pendaftaran dan info SPMB','#E2ECF7'],
    ['mitra','Instansi dan kerja sama','#FBF0D6'],
    ['wali','Keluarga mahasiswa','#ECE8F6'],
    ['tamu','Tamu undangan dan lainnya','#ECEFED'],
];
@endphp
<div class="wrap">
    <header class="row between">
        <div class="row">
            <img class="logo" src="/brand/logo.png" alt="Kemenkes Poltekkes Manado">
            <div class="judul"><span class="brand">@include('layouts.tanda')</span><p>Macam-macam urusan dapat kami tangani</p></div>
        </div>
        <div class="row">
            <img class="logo desktop" src="/brand/slogan.png" alt="Bergerak, Inovatif, Berdampak">
            <div class="pill"><span style="font-size:20px" id="waktu"></span><span class="muted tiny phone-hide">{{ now('Asia/Makassar')->locale('id')->translatedFormat('l, j M') }}</span></div>
        </div>
    </header>
    <div class="columns grow" style="display:flex;gap:24px">
        <main class="grow stack" style="gap:24px">
            <div><h1>Ada keperluan apa hari ini?</h1><p style="margin-top:8px;font-size:clamp(15px,1.4vw,20px)">Sentuh kategori Anda. Mahasiswa dan alumni cukup masukkan NIM.</p></div>
            <div class="kategori grow">
                @foreach($kartu as $i=>[$kategori,$ket,$warna])
                <a href="/kiosk/daftar/{{ $kategori }}" class="card">
                    <div class="row between" style="align-items:start">
                        <span class="ikon" style="background:{{ $warna }}">@include('kunjungan.ikon',['ikon'=>$i])</span>
                        @include('kunjungan.ikon',['ikon'=>8])
                    </div>
                    <div><strong>{{ \App\Domain\Kunjungan\FormKunjungan::KATEGORI[$kategori] }}</strong><p>{{ $ket }}</p></div>
                </a>
                @endforeach
            </div>
        </main>
        <aside class="stack">
            <section class="card layan stack grow">
                <div><span class="kicker">Sedang dilayani</span><p>{{ $operasional['pesan'] }}</p></div>
                <div>
                    @foreach($loket as $l)
                    <div class="row between layanan">
                        <div><b>{{ $l->nama }}</b><p>{{ $l->layanan }}</p></div><strong>{{ $l->nomor ?? '—' }}</strong>
                    </div>
                    @endforeach
                </div>
                <div class="grid stat">
                    <div><p>Menunggu</p>{{ $total }} orang</div>
                    <div><p>Rata-rata tunggu</p>{{ $rata===null?'—':'± '.round($rata).' mnt' }}</div>
                </div>
            </section>
            <a href="/antrian/cek" class="row card tautan"><span class="ikon dark">@include('kunjungan.ikon',['ikon'=>6])</span>
                <span><b>Cek antrian</b><p class="tiny">Pakai kode atau QR kunjungan</p></span>
            </a>
            <a href="/kiosk/booking" class="row amber tautan"><span class="ikon" style="background:#ffffff8c">@include('kunjungan.ikon',['ikon'=>7])</span>
                <span><b>Sudah booking?</b><div class="tiny">Pindai QR dan langsung dapat nomor</div></span>
            </a>
        </aside>
    </div>
    <div class="row between" style="margin:-16px 0 -28px"><a href="{{ route('kalender', ['tab' => 'akademik', 'kiosk' => 1]) }}" style="display:flex;align-items:center;height:64px;font-size:14px;font-weight:700">Kalender akademik ↗</a><a href="/" style="display:flex;align-items:center;height:64px;font-size:14px;font-weight:700">Beranda layanan</a></div>
</div>
<script>
const jam=()=>document.getElementById('waktu').textContent=new Date().toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit',timeZone:'Asia/Makassar'});
jam();setInterval(jam,10000);
setInterval(async()=>{
    try {
        const r=await fetch('/kiosk?ringkas=1');
        if(!r.ok)return;
        const doc=new DOMParser().parseFromString(await r.text(),'text/html');
        const info=doc.querySelector('.layan');
        if(info)document.querySelector('.layan').replaceWith(info);
    }catch{}
},5000);
</script>
@endsection
