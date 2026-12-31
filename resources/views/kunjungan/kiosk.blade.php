@extends('kunjungan.base')
@section('title','Pilih kategori')
@push('styles')
<link rel="stylesheet" href="/loket-3d.css?v={{ config('tinutuan.versi') }}">
<style>
body{background:#e9f2ef}
.wrap{padding:0;gap:0}
.sampul{position:relative;overflow:hidden;background:#fff;padding:22px 40px 54px}
.sampul>:not(.pemandangan){position:relative;z-index:1}
.pemandangan{position:absolute;inset:0 0 28px auto;width:70%}
.pemandangan canvas{width:100%;height:100%;display:block;background:linear-gradient(#cfe7ef,#eef7f8 62%,#fff);-webkit-mask-image:linear-gradient(90deg,transparent 8%,#0004 22%,#000 36%);mask-image:linear-gradient(90deg,transparent 8%,#0004 22%,#000 36%)}
.jeda{position:absolute;right:40px;bottom:44px;min-height:44px;padding:6px 14px;border:0;border-radius:10px;background:#0b3a36b3;color:#fff;font-size:13px;font-weight:600}
.sampul h1{margin-top:clamp(18px,3.4vh,40px);max-width:15ch;text-wrap:balance;font-size:clamp(34px,4vw,58px);font-weight:700;line-height:1.08}
.sampul h1+p{margin-top:12px;max-width:34ch;font-size:clamp(16px,1.4vw,20px);color:#3f4f47}
.jam-kiosk{background:#ffffffe0;box-shadow:0 4px 14px #0b3a3626}
.isi{position:relative;z-index:1;flex:1;display:grid;grid-template-columns:minmax(0,1fr) clamp(290px,25vw,390px);gap:24px;margin-top:-28px;padding:0 40px}
.isi main{display:flex;flex-direction:column;gap:14px}
.kategori{flex:1;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));grid-auto-rows:minmax(132px,1fr);gap:14px}
.tuts{display:flex;color:#14211B;border:1px solid #CFDCD5;border-radius:14px;background:#fff;box-shadow:0 1px 2px #0b3a360d,0 14px 28px -20px #0b3a3659;transition:background-color .16s,border-color .16s,color .16s;-webkit-tap-highlight-color:transparent}
.tuts strong{display:block;font-size:clamp(19px,1.7vw,25px);font-weight:700;letter-spacing:-.015em;line-height:1.25}
.tuts p{font-size:15px;margin-top:3px;color:#4A5B52;transition:color .16s}
.tuts:active,.tuts.utama{background:#17523C;border-color:#17523C;color:#fff}.tuts:active p,.tuts.utama p{color:#D3E6DC}.tuts.utama:active{background:#0F3F2E;border-color:#0F3F2E}
.kategori .tuts{flex-direction:column;justify-content:space-between;gap:12px;padding:20px 22px}
.kategori .ikon{align-self:flex-start;margin-left:-3px}
.ikon{flex:none;display:grid;place-items:center;color:#1F6B4A;transition:color .16s}.ikon svg{width:38px;height:38px;stroke:currentColor;stroke-width:1.4}.tuts:active .ikon,.utama .ikon{color:#F2B33D}
.pintas{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.pintas .tuts{align-items:center;gap:16px;min-height:88px;padding:14px 20px}
.layan{display:flex;flex-direction:column;gap:16px;padding:24px;border-radius:14px;color:#fff;background:#17523C;box-shadow:0 14px 28px -20px #0b3a3680}
.layan h2{font-size:22px;font-weight:700}.layan p{color:#d3e6dc;font-size:14px}
.layan ul{flex:1;display:flex;flex-direction:column;justify-content:space-evenly;list-style:none;margin:0;padding:0}
.layan li{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:9px 0;font-size:17px;font-weight:700}
.layan li+li{border-top:1px solid #ffffff2e}
.layan .layar{box-shadow:inset 0 4px 9px #000c,0 1px #ffffff4d;height:54px;min-width:108px}
.stat{gap:10px}.stat>div{padding:12px 14px;background:#0003;border-radius:12px;font-size:21px;font-weight:700}
.bawah{padding:12px 40px 8px}.bawah a{display:flex;align-items:center;min-height:64px;font-size:15px;font-weight:700}
@media(hover:hover){.tuts:not(.utama):hover{border-color:#1F6B4A;background:#F3F9F6}.tuts.utama:hover{background:#124532}.tuts:not(.utama):hover:active{background:#17523C}}
@media(prefers-reduced-motion:reduce){.tuts{transition:none}}
@media(max-width:1120px){.sampul{padding:16px 24px 38px}.layan h2{font-size:19px;white-space:nowrap}.sampul h1{margin-top:14px}.jeda{right:24px;bottom:38px}.isi{padding:0 24px;gap:18px}.bawah{padding:0 24px}.kategori{grid-auto-rows:minmax(116px,1fr)}.kategori .tuts{padding:14px 16px}.tuts p{font-size:14px}.layan{padding:18px;gap:12px}.pintas .tuts{padding:12px 16px}}
@media(max-width:900px){.isi{grid-template-columns:minmax(0,1fr)}.kategori{grid-template-columns:repeat(2,minmax(0,1fr))}.layan{margin-bottom:12px}}
@media(max-width:600px){.sampul{padding:14px 16px 210px}.pemandangan{inset:auto 0 0;width:100%;height:190px}.pemandangan canvas{-webkit-mask-image:none;mask-image:none}.isi{padding:0 16px}.pintas{grid-template-columns:minmax(0,1fr)}.bawah{padding:8px 16px 0}.kategori .tuts{padding:14px}}
</style>
@endpush
@section('content')
@php
$kartu = [
    ['mahasiswa','Surat dan layanan akademik'],
    ['alumni','Legalisir, ambil ijazah'],
    ['camaba','Pendaftaran dan info SPMB'],
    ['mitra','Instansi dan kerja sama'],
    ['wali','Keluarga mahasiswa'],
    ['tamu','Tamu undangan dan lainnya'],
];
@endphp
<div class="wrap">
    <section class="sampul">
        <div class="pemandangan" id="pemandangan" hidden><canvas aria-hidden="true"></canvas></div>
        <header class="row between">
            <div class="row">
                <img class="logo" src="/brand/logo.png" alt="Kemenkes Poltekkes Manado">
                <span class="brand">@include('layouts.tanda')</span>
                <img class="logo desktop" src="/brand/slogan.png" alt="Bergerak, Inovatif, Berdampak">
            </div>
            <div class="pill jam-kiosk"><span style="font-size:20px" id="waktu"></span><span class="muted tiny phone-hide">{{ now('Asia/Makassar')->locale('id')->translatedFormat('l, j M') }}</span></div>
        </header>
        <h1>Ada keperluan apa hari ini?</h1>
        <p>Sentuh kategori Anda. Mahasiswa dan alumni cukup masukkan NIM.</p>
        <button type="button" class="jeda" id="jeda" aria-pressed="false" data-putar="Putar animasi" data-jeda="Jeda animasi" style="position:absolute">Jeda animasi</button>
    </section>
    <div class="isi">
        <main>
            <div class="kategori">
                @foreach($kartu as $i=>[$kategori,$ket])
                <a href="/kiosk/daftar/{{ $kategori }}" class="tuts">
                    <span class="ikon">@include('kunjungan.ikon',['ikon'=>$i])</span>
                    <span><strong>{{ \App\Domain\Kunjungan\FormKunjungan::KATEGORI[$kategori] }}</strong><p>{{ $ket }}</p></span>
                </a>
                @endforeach
            </div>
            <div class="pintas">
                <a href="/kiosk/booking" class="tuts utama"><span class="ikon">@include('kunjungan.ikon',['ikon'=>7])</span>
                    <span><strong>Sudah booking?</strong><p>Pindai QR dan langsung dapat nomor</p></span></a>
                <a href="{{ route('kiosk.disetujui') }}" class="tuts"><span class="ikon">@include('kunjungan.ikon',['ikon'=>2])</span>
                    <span><strong>Kunjungan disetujui</strong><p>Daftar tamu yang sudah dikonfirmasi</p></span></a>
                <a href="/antrian/cek" class="tuts"><span class="ikon">@include('kunjungan.ikon',['ikon'=>6])</span>
                    <span><strong>Cek antrian</strong><p>Pakai kode atau QR kunjungan</p></span></a>
            </div>
        </main>
        <aside class="layan" aria-label="Antrian saat ini">
            <div data-bagian="keadaan" class="stack" style="gap:9px"><div class="row between"><h2>Sedang dilayani</h2>@include('kunjungan.keadaan')</div><p>{{ $operasional['pesan'] }}</p></div>
            <ul>
                @foreach($loket as $l)
                <li data-bagian="loket-{{ $l->id }}"><span>{{ $l->nama }}<p>{{ $l->layanan }}</p></span><span class="layar">@include('kunjungan.nomor',['kode'=>$l->nomor])</span></li>
                @endforeach
            </ul>
            <div class="grid stat" data-bagian="ringkasan">
                <div><p>Menunggu</p>{{ $total }} orang</div>
                <div><p>Rata-rata tunggu</p>{{ $rata===null?'—':'± '.round($rata).' mnt' }}</div>
            </div>
        </aside>
    </div>
    <div class="row between bawah"><a href="{{ route('kalender', ['tab' => 'akademik', 'kiosk' => 1]) }}">Kalender akademik</a><a href="/">Beranda layanan</a></div>
</div>
<script>
const jam=()=>document.getElementById('waktu').textContent=new Date().toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit',timeZone:'Asia/Makassar'});
jam();setInterval(jam,10000);
setInterval(async()=>{
    try {
        const r=await fetch('/kiosk?ringkas=1');
        if(!r.ok)return;
        const doc=new DOMParser().parseFromString(await r.text(),'text/html');
        /* Hanya bagian yang berubah yang diganti supaya keping nomor lain tidak ikut berputar. */
        const baru=[...doc.querySelectorAll('.layan [data-bagian]')], lama=[...document.querySelectorAll('.layan [data-bagian]')];
        if(!baru.length)return;
        if(baru.length!==lama.length||baru.some((el,i)=>el.dataset.bagian!==lama[i].dataset.bagian))return document.querySelector('.layan').replaceWith(doc.querySelector('.layan'));
        baru.forEach((el,i)=>{if(!el.isEqualNode(lama[i]))lama[i].replaceWith(el)});
    }catch{}
},5000);
</script>
<script src="/gedung-3d.js?v={{ config('tinutuan.versi') }}" defer></script>
@endsection
