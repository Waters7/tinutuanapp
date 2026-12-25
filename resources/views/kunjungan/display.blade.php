@extends('kunjungan.base')
@section('title','Layar antrian')
@push('styles')
<style>
body{background:#0F1A15;color:#fff}
.wrap{gap:24px;padding:clamp(20px,3vw,48px)}
.lencana{display:flex;align-items:center;padding:8px 12px;border-radius:12px;background:white}
.logo{height:34px}
.brand{font-size:26px;color:#F2B33D}
.hero{background:#1F6B4A;flex:1.2;min-width:0;padding:24px 8px;border-radius:28px}
.hero .kicker{font-size:22px}
#nomor{font-size:clamp(180px,14.2vw,260px);font-weight:800;line-height:1.1;letter-spacing:-.02em;white-space:nowrap}
#tujuan{font-size:clamp(20px,2.4vw,42px);color:#14211B;background:#F2B33D;padding:12px 32px}
#loket>div,.foot{background:#1D2B24;padding:20px 24px;border-radius:22px}
#loket>div{flex:1}
#loket span{display:block;font-size:clamp(20px,2vw,38px);font-weight:700}
#loket small{color:#B5C2BA;font-size:clamp(14px,1.3vw,25px)}
#loket strong{font-size:clamp(32px,4.1vw,86px);font-weight:800}
.foot b{color:#F2B33D}
#lewat{font-size:clamp(18px,2vw,32px);font-weight:800;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
#agenda{flex:1;min-width:0;white-space:nowrap;text-overflow:ellipsis;overflow:hidden}
#slogan{color:#B5C2BA;font-size:14px;font-style:italic}
#suara{position:fixed;bottom:18px;right:18px;box-shadow:0 8px 24px #0005}
@media(min-width:751px) and (max-width:1200px){
    .wrap{gap:14px;padding:16px}.hero{flex:1.55;gap:12px;padding:16px 8px}
    #loket{gap:12px}#loket>div,.foot{padding:12px 16px}#loket>div{gap:8px}
    #loket strong{font-size:3.8vw;white-space:nowrap}
    #nomor{font-size:min(180px,18vw)}
    .foot{font-size:14px}
}
@media(max-width:750px){.layar{flex-direction:column}.hero{min-height:260px}.foot{flex-wrap:wrap}.foot span:last-child{width:100%}#nomor{font-size:23vw}#jam{font-size:14px!important}}
</style>
@endpush
@section('content')
<div class="wrap">
    <header class="row between">
        <div class="row"><div class="lencana"><img src="/brand/logo.png" class="logo" alt="Kemenkes Poltekkes Manado"></div>
            <div><span class="brand">@include('layouts.tanda', ['putih' => true])</span><div id="slogan" class="desktop">Macam-macam urusan dapat kami tangani</div></div>
        </div>
        <div class="row">
            <div class="lencana desktop"><img class="logo" src="/brand/slogan.png" alt="Bergerak, Inovatif, Berdampak"></div>
            <b id="jam" style="font-size:22px">{{ now('Asia/Makassar')->format('H.i') }} WITA</b>
        </div>
    </header>
    <div class="layar grow" style="display:flex;gap:24px">
        <main class="stack center hero" aria-live="polite">
            <span class="kicker">Nomor dipanggil</span>
            <span id="nomor">{{ $aktif?->kode_tampil ?? "—" }}</span>
            <span class="pill" id="tujuan">{{ $aktif ? "Menuju ".$aktif->nama : ($operasional['buka'] ? "Menunggu panggilan" : $operasional['pesan']) }}</span>
        </main>
        <aside class="stack grow" id="loket">
            @foreach($loket as $l)
            <div class="row between"><div><span>{{ $l->nama }}</span><small>{{ $l->layanan }} · {{ $l->sisa }} menunggu</small></div><strong>{{ $l->nomor ?? "—" }}</strong></div>
            @endforeach
        </aside>
    </div>
    <div class="row foot between">
        <b>Nomor terlewat</b><span id="lewat" class="grow">{{ $terlewat->implode(" · ") ?: "—" }}</span>
        <span style="color:#B5C2BA">Cek ulang dengan kode kunjungan di kiosk</span>
    </div>
    <div class="row" style="padding-right:165px;flex-wrap:nowrap"><b id="jenis-agenda" style="color:#F2B33D">Agenda</b><span id="agenda"></span></div>
    <div id="peringatan" role="status" hidden style="color:#F2B33D"></div>
    <button class="btn amber" id="suara">Aktifkan suara</button>
</div>
@if(config('app.realtime')==='reverb')
    @vite('resources/js/app.js')
@endif
<script src="/kunjungan-suara.js"></script>
<script>
const el=id=>document.getElementById(id);
const audio=new PengerasSuara(teks=>{el('peringatan').textContent=teks;el('peringatan').hidden=!teks});
el('suara').onclick=async()=>{if(await audio.aktifkan())el('suara').hidden=true};
let terakhir={{ (int)$terakhir }},sibuk=false,ulang=false;
const teks=(tag,isi)=>{const item=document.createElement(tag);item.textContent=isi;return item};
let terlewat = @js($terlewat), agenda = @js($agenda), kegiatan = @js($kegiatan), halaman = 0;
function tampilkanInfo() {
    const daftar = el('lewat');
    const lebarNomor = parseFloat(getComputedStyle(daftar).fontSize) * 4.5;
    const kapasitas = Math.max(1, Math.floor(daftar.clientWidth / lebarNomor));
    const awal = halaman % Math.max(1, Math.ceil(terlewat.length / kapasitas)) * kapasitas;
    daftar.textContent = terlewat.slice(awal, awal + kapasitas).join(' · ') || '—';
    const bergantian = agenda.length && kegiatan.length;
    const tampilRuangan = kegiatan.length && (!bergantian || halaman % 2 === 0);
    const urutan = bergantian ? Math.floor(halaman / 2) : halaman;
    const daftarAcara = tampilRuangan ? kegiatan : agenda;
    const acara = daftarAcara[urutan % Math.max(1, daftarAcara.length)];
    el('jenis-agenda').textContent = tampilRuangan ? 'Kegiatan hari ini' : 'Agenda';
    el('agenda').textContent = tampilRuangan
        ? acara.jam + ' · ' + acara.ruangan + ' · ' + acara.judul
        : acara ? acara.mulai.split('-').reverse().join('/') + ' · ' + acara.judul : 'Belum ada agenda akademik terdekat';
}
tampilkanInfo();
window.addEventListener('resize', tampilkanInfo);
setInterval(() => { halaman++; tampilkanInfo(); }, 6000);
async function perbarui(){
    if(sibuk){ulang=true;return}
    sibuk=true;
    try{
        const r=await fetch('/display/status?setelah='+terakhir,{headers:{Accept:'application/json'}});
        if(!r.ok)throw Error();
        const data=await r.json();
        el('jam').textContent=new Date().toLocaleTimeString('id-ID',{hour:'2-digit',minute:'2-digit',timeZone:'Asia/Makassar'})+' WITA';
        el('nomor').textContent=data.aktif?.kode_tampil||'—';
        el('tujuan').textContent=data.aktif?'Menuju '+data.aktif.nama:data.operasional.buka?'Menunggu panggilan':data.operasional.pesan;
        const daftar=[];
        for(const l of data.loket){
            const nama=document.createElement('div');
            nama.append(teks('span',l.nama),teks('small',l.layanan+' · '+l.sisa+' menunggu'));
            const baris=document.createElement('div');
            baris.className='row between';
            baris.append(nama,teks('strong',l.nomor||'—'));
            daftar.push(baris);
        }
        el('loket').replaceChildren(...daftar);
        terlewat = data.terlewat;
        agenda = data.agenda;
        kegiatan = data.kegiatan;
        tampilkanInfo();
        for(const p of data.panggilan){
            if(p.id<=terakhir)continue;
            terakhir=p.id;audio.antrikan(p);
        }
    }catch{el('jam').textContent='Menyambungkan…'}
    finally{
        sibuk=false;
        if(ulang){ulang=false;perbarui()}
    }
}
perbarui();
setInterval(perbarui,2000);
window.addEventListener('load',()=>window.Echo?.channel('antrian').listen('.AntrianDipanggil',perbarui));
</script>
@endsection
