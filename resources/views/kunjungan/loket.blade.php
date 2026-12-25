@extends('kunjungan.base')
@section('title','Panel loket')
@push('styles')
<style>
.wrap{max-width:1600px;margin:auto}
#daftar{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(320px,1fr);gap:24px}
.panggilan{background:#1F6B4A;color:white;border-radius:24px;padding:32px 18px}
.loketkanan{display:flex;flex-direction:column;gap:18px}
.opsi{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.opsi input{accent-color:#1F6B4A;width:18px;height:18px;margin:0}
.opsi label{display:flex;align-items:center;gap:8px;font-size:15px;border:1px solid #C9D3CC;padding:12px;border-radius:12px}
.opsi label:has(input:checked){background:#E3F1E8;border-color:#1F6B4A}
.list{border-bottom:1px solid #E4E9E5;padding:14px 0}
.list:last-child{border:none;padding-bottom:0}
.list strong{font-size:22px}
@media(max-width:850px){#daftar{grid-template-columns:1fr}header.row{flex-wrap:wrap}}
</style>
@endpush
@section('content')
<div class="wrap">
    <header class="row between">
        <div class="row">
            <a href="/panel" class="brand">@include('layouts.tanda')</a>
            <h2>{{ $loket->nama }} · {{ $jenis }}</h2>
        </div>
        <div class="row">
            <span class="muted">Petugas · {{ auth()->user()->name }}</span>
            @if($pilihan->count()>1)
            <select aria-label="Pilih loket" onchange="location.href='/panel/loket?id='+this.value" style="width:auto">
                @foreach($pilihan as $l)<option value="{{ $l->id }}" @selected($loket->id===$l->id)>{{ $l->nama }}</option>@endforeach
            </select>
            @endif
        </div>
    </header>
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
</div>
<script src="/kunjungan-suara.js"></script>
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
@endsection
