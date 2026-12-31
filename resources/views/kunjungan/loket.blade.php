@extends('layouts.app')
@section('title','Panggil antrian')
@push('styles')
<style>
.loket-atas{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px}.loket-atas select{width:auto}
.loket-dasbor{display:grid;grid-template-columns:repeat(auto-fit,minmax(136px,1fr));border:1px solid var(--line);border-radius:16px;background:#fff;overflow:hidden}
.loket-dasbor>*{display:grid;grid-row:span 3;grid-template-rows:subgrid;gap:2px;padding:11px 16px;box-shadow:-1px -1px 0 var(--line);color:var(--muted);font-size:13px;font-weight:600;line-height:1.35}
.loket-dasbor a:hover{background:#f1f7f3;text-decoration:none}.loket-dasbor strong{font-size:23px;font-weight:800;line-height:1.25;color:var(--ink);font-variant-numeric:tabular-nums}.loket-dasbor small{font-size:12px;font-weight:450}
.loket-dasbor .amber{background:#fff8e8}.loket-dasbor .red{background:#fdf0ed}.loket-dasbor .semua{display:flex;align-items:center;color:var(--green);font-size:14px;font-weight:700}
#formLoket{gap:18px}#daftar{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(290px,1fr);gap:16px 18px;align-items:start}
#daftar .panggilan{justify-items:center;text-align:center;gap:6px;padding:22px 18px;border-radius:20px;background:var(--green);color:#fff}
#daftar .kicker{font-size:15px;font-weight:700}#daftar .num{font-size:clamp(64px,7.6vw,116px);font-weight:800;line-height:1.08;font-variant-numeric:tabular-nums}
#daftar .grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}#daftar .grid .btn{min-height:56px;font-size:16px}
#formLoket .amber{background:#f2b33d;color:#14211b}#formLoket .amber:not(:disabled):hover{background:#ffc65a}
#formLoket .between{justify-content:space-between}#formLoket .grow{flex:1;min-width:0}#formLoket .tiny{color:var(--muted);font-size:13px}
.loketkanan{display:grid;gap:16px}.loketkanan .row{flex-wrap:nowrap}.loketkanan .btn{flex:none}.loketkanan .list{padding:11px 0;border-bottom:1px solid var(--line)}.loketkanan .list:last-child{border:0;padding-bottom:0}.loketkanan .list strong{font-size:20px;font-variant-numeric:tabular-nums}
.opsi{display:flex;align-items:center;gap:8px;flex-wrap:wrap}.opsi label{display:flex;align-items:center;gap:8px;padding:11px 13px;border:1px solid #ccd7d0;border-radius:12px;font-size:14px}.opsi label:has(input:checked){border-color:var(--green);background:#e3f1e8}
@media(max-width:1080px){#daftar{grid-template-columns:minmax(0,1fr)}}
@media(max-width:760px){.loket-dasbor{order:1;grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
@endpush
@section('content')
<header class="loket-atas">
    <div><h1>Panggil antrian</h1><p class="muted">{{ $loket->nama }}, {{ $jenis }}</p></div>
    @if($pilihan->count()>1)
    <select aria-label="Pilih loket" onchange="location.href='/panel/loket?id='+this.value">
        @foreach($pilihan as $l)<option value="{{ $l->id }}" @selected($loket->id===$l->id)>{{ $l->nama }}</option>@endforeach
    </select>
    @endif
</header>
<nav class="loket-dasbor" aria-label="Dasbor hari ini" data-segar="dasbor">
    @foreach($kartu as [$judul, $nilai, $catatan, $warna, $url])
    @php($tag = $url === route('loket') ? 'div' : 'a')
    <{{ $tag }} class="{{ $warna }}" @if($tag === 'a') href="{{ $url }}" @endif><span>{{ $judul }}</span><strong>{{ $nilai }}</strong><small>{{ $catatan }}</small></{{ $tag }}>
    @endforeach
    <a class="semua" href="{{ route('panel') }}">Buka dasbor</a>
</nav>
<form action="/panel/loket" method="post" class="stack" id="formLoket">
    @csrf
    <input type="hidden" name="id" value="{{ $loket->id }}">
    <div id="daftar">@include('kunjungan.daftar-antrian')</div>
    <div class="card stack">
        <div class="row between">
            <div><h2>Pengaturan suara</h2><p class="tiny">Suara keluar dari speaker TV antrian di lobi.</p></div>
            <button class="btn secondary" name="aksi" value="simpan">Simpan</button>
        </div>
        <div class="opsi">
            <strong>Kecepatan</strong>
            @foreach(['0.8'=>'Pelan','0.95'=>'Normal','1.15'=>'Cepat'] as $rate=>$label)
            <label><input type="radio" name="kecepatan" value="{{ $rate }}" @checked((float)($suara->kecepatan??0.95)==(float)$rate)>{{ $label }}</label>
            @endforeach
            <label><input type="checkbox" name="bel" @checked($suara->bel??true)>Bunyi bel</label>
            <label><input type="checkbox" name="dua" @checked($suara->dua??false)>Ulangi 2 kali</label>
            <button id="uji" class="btn secondary" type="button">Uji suara</button>
        </div>
        <p id="peringatan" role="status" class="tiny"></p>
    </div>
</form>
<small id="diperbarui" role="status">Diperbarui {{ now('Asia/Makassar')->format('H.i') }} WITA</small>
<script src="/kunjungan-suara.js?v={{ config('tinutuan.versi') }}"></script>
<script>
const form=document.getElementById('formLoket'),daftar=document.getElementById('daftar');
const audio=new PengerasSuara(t=>document.getElementById('peringatan').textContent=t);
document.getElementById('uji').onclick=async()=>{
    if(!audio.aktif)await audio.aktifkan();
    audio.antrikan({kode:'L-016',nomor:16,loket:@js($loket->nama),kecepatan:form.elements.kecepatan.value,bel:form.elements.bel.checked,dua:form.elements.dua.checked});
};
let terkirim=false,terakhir='';
form.onsubmit=()=>{terkirim=true};
setInterval(async()=>{
    if(terkirim || daftar.contains(document.activeElement))return;
    try{
        const r=await fetch('/panel/loket?id={{ $loket->id }}&ringkas=1',{headers:{Accept:'text/html'}});
        if(!r.ok || r.redirected)return;
        const html=await r.text();
        if(html!==terakhir && !terkirim && !daftar.contains(document.activeElement)){
            terakhir=html;daftar.innerHTML=html;
        }
    }catch{}
},2000);
</script>
<script src="/segar.js?v={{ config('tinutuan.versi') }}" data-jeda="20"></script>
@endsection
