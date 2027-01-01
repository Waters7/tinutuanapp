@extends('layouts.app')
@section('title', $sewa ? 'Sewa aset' : 'Peminjaman')
@section('publik','1')
@section('content')
<style>
#pj{max-width:530px;margin:auto;background:#f6f7f3;font-size:14px;display:flex;flex-direction:column;min-height:100dvh}
#pj [hidden]{display:none}#pj header,#pj footer{padding:16px 20px;background:white}#pj header{border-bottom:1px solid #e4e9e5}
#pj section{padding:18px 20px;display:grid;gap:14px}#pj footer{position:sticky;bottom:0;margin-top:auto;border-top:1px solid #e4e9e5}
#pj .pilih{display:flex;align-items:center;padding:16px;gap:12px;border:2px solid transparent;cursor:pointer;border-radius:16px;background:white;box-shadow:0 0 0 1px #e4e9e5}
#pj .pilih:has(:checked){border-color:#1f6b4a;background:#eef7ee}
#pj .pilih:has(:disabled){opacity:.48}
#pj small{display:block;color:#55655d;margin-top:4px}#pj .pilih input{width:18px;margin-left:auto;accent-color:#1f6b4a}
#pj .simbol{display:grid;place-items:center;width:58px;height:52px;border-radius:12px;background:#e6f0e9;color:#1f6b4a;font-size:11px;font-weight:800;overflow:hidden}
#pj h1{font-size:24px;margin:10px 0 0}#pj progress{width:100%;accent-color:#1f6b4a}
#pj #tanggalPilih{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:4px;margin-top:12px;text-align:center}
#pj #tanggalPilih button{background:white;color:#14211b;border:0;border-radius:11px;font:inherit;font-weight:700;cursor:pointer;height:40px}
#pj #tanggalPilih button:disabled{background:#f2f4f1;color:#9da8a2;text-decoration:line-through;cursor:default}
#pj #tanggalPilih button[aria-pressed=true]:enabled{background:#1f6b4a;color:white}
#pj #tanggalPilih small{font-weight:700}
#pj section{grid-template-columns:minmax(0,1fr)}
</style>
<form id="pj" action="{{ $sewa ? '/sewa' : '/pinjam' }}" method="post" enctype="multipart/form-data">@csrf
<header>
<div class="row" style="justify-content:space-between"><a id="awal" href="/"><img src="/brand/logo.png" height="30" alt="Poltekkes Manado"></a><button type="button" id="balik" class="btn secondary" hidden>← Kembali</button>@include('layouts.tanda', ['tinggi' => '28px'])</div>
<small id="langkah"></small><progress max="3" value="1"></progress><h1></h1>
</header>
<section>
<div class="grid2" style="grid-template-columns:1fr 1fr;gap:4px;background:#e4e9e5;border-radius:14px;padding:4px">
@if(auth()->guest() || auth()->user()->can('kelola pinjam'))<a class="btn {{ $sewa?'secondary':'' }}" href="/pinjam">Pinjam (internal)</a>@endif<a class="btn {{ $sewa?'':'secondary' }}" href="/sewa">Sewa (pihak luar)</a>
</div>
@forelse($aset as $a)
<label class="pilih">
<span class="simbol">@if($a->foto_path)<img width="58" alt="" src="{{ berkas($a->foto_path) }}">@else{{ $a->kode }}@endif</span>
<span><strong>{{ $a->nama }}</strong><small>{{ $a->lokasi }} {{ $a->kapasitas?'· '.$a->kapasitas.' orang':($a->tanya_kapasitas?'· Kapasitas sesuai kebutuhan':'') }}@if($a->unit_jumlah>1) · {{ $a->unit_jumlah }} unit @endif</small>
@if($sewa && $a->tarif)<small>Rp{{ number_format($a->tarif->harga,0,',','.') }} / {{ $a->tarif->satuan }} · {{ $a->tarif->dasar_penetapan }}</small>@elseif($sewa)<small>Tarif ditetapkan Ketua Tim Umum</small>@endif
<small class="tersedia"></small></span>
<input type="radio" name="aset_id" required value="{{ $a->id }}" data-nama="{{ $a->nama }}" data-unit="{{ $a->unit_jumlah }}" data-tanya="{{ (int) $a->tanya_kapasitas }}"
   @if($sewa && $a->tarif) data-biaya="{{ json_encode($a->tarif->biayaSesi($hari->toDateString())) }}" @endif
   @checked(old('aset_id',request('aset'))==$a->id)>
</label>
@empty <p>Belum ada aset yang tersedia.</p> @endforelse
<a href="/kalender">Lihat kalender aset →</a>
@if($milik->isNotEmpty())<b>Permohonan saya</b>@foreach($milik as $item)<a href="/permohonan/{{ $item->kode }}">{{ $item->kode }} · {{ $item->tawaran?'Konfirmasi jadwal':ucfirst($item->status->value) }}</a>@endforeach @endif
</section>
<section hidden>
<strong class="nama"></strong>
<div class="card">
<div class="row" style="justify-content:space-between">
<button type="button" id="mundur" aria-label="Bulan sebelumnya" class="btn secondary">←</button>
<strong id="bulanPilih"></strong>
<button type="button" id="maju" aria-label="Bulan berikutnya" class="btn secondary">→</button>
</div>
<div id="tanggalPilih"></div>
<input type="hidden" name="tanggal" value="{{ old('tanggal',request('tanggal',$hari->addDay()->toDateString())) }}">
<small>Tanggal dicoret sudah penuh, tutup, atau lewat.</small>
</div>
<div><b>Pilih waktu</b><small id="info-unit" hidden>Satu permohonan berlaku untuk satu unit.</small></div>
@foreach(\App\Domain\Aset\KelolaPinjaman::SESI as $nama=>$jam)
<label class="pilih"><span>{{ ucfirst($nama) }}<small>{{ implode('–',$jam) }} WITA</small></span><span class="muted"></span><input type="radio" required name="sesi" value="{{ $nama }}" @checked(old('sesi',request('sesi'))===$nama)></label>
@endforeach
</section>
<section hidden>
<div class="card"><b class="nama"></b><small id="jadwal"></small>
@if($sewa)<p id="biaya"></p><small>Permohonan diteruskan ke Ketua Tim Umum. Tagihan terbit setelah persetujuan. Batas pembayaran tiga hari kerja.</small>@endif</div>
<label>Untuk kegiatan apa?<input name="keperluan" required maxlength="250" value="{{ old('keperluan') }}" placeholder="Judul kegiatan di kalender publik"></label>
<label><span id="tanya-peserta">Perkiraan peserta</span><input type="number" required name="jumlah_peserta" min="1" max="99999" inputmode="numeric" value="{{ old('jumlah_peserta') }}" placeholder="Jumlah orang"></label>
<label>Surat permohonan (PDF atau foto)<input type="file" name="surat" required accept=".pdf,.png,.jpg,.jpeg,.webp"></label>
@if($sewa)
<label>Penanggung jawab<input required name="pemohon" value="{{ old('pemohon') }}"></label>
@else
<div class="card">Penanggung jawab<br><b>{{ auth()->user()->name }}</b><small>Terisi dari akun Anda</small></div>
@endif
<label>Unit atau instansi<input name="instansi" required value="{{ old('instansi',$unit) }}" placeholder="Tampil di kalender publik"></label>
<label>Nomor WhatsApp<input type="tel" name="no_wa" required value="{{ old('no_wa',$sewa?'':auth()->user()?->pegawai?->no_wa) }}" placeholder="08…"></label>
</section>
<footer><button class="btn" style="min-height:52px;width:100%" type="button" id="lanjut">Lanjut</button></footer>
</form>
<script>
(()=>{
const f=document.querySelector('#pj'), isi=@json($isi), libur=@json($libur), halaman=[...f.querySelectorAll('section')], tombol=f.querySelector('#lanjut');
const tgl=f.elements.tanggal, sesi=f.elements.sesi, aset=f.elements.aset_id;
const jumlah=Object.fromEntries([...f.querySelectorAll('[name=aset_id]')].map(el=>[el.value,Number(el.dataset.unit)]));
const jam=@json(\App\Domain\Aset\KelolaPinjaman::SESI);
const sisa=(id,t,nama)=>Math.max(0,jumlah[id]-(isi[id+'-'+t]?.[nama]??0));
function cek(id,t,nama) {
 if(!t||libur.some(l=>l.mulai<=t&&l.selesai>=t))return 'Tutup';
 if(new Date(t+'T'+jam[nama][0]+':00+08:00')<=new Date())return 'Lewat';
 return sisa(id,t,nama)>0?'':'Penuh';
}
let n=0;
const pertama='{{ $hari->toDateString() }}', terakhir='{{ $hari->addYear()->subDay()->toDateString() }}';
if(!/^\d{4}-\d\d-\d\d$/.test(tgl.value)||tgl.value<pertama||tgl.value>terakhir)tgl.value=pertama;
let bulan=new Date(tgl.value.slice(0,7)+'-01T00:00:00Z');
const geser = j => {bulan.setUTCMonth(bulan.getUTCMonth()+j);tgl.value='';periksa()};
f.querySelector('#mundur').onclick=()=>geser(-1);
f.querySelector('#maju').onclick=()=>geser(1);
function kalender(){
 const wadah=f.querySelector('#tanggalPilih'), tahunBulan=bulan.toISOString().slice(0,7);
 f.querySelector('#bulanPilih').textContent=bulan.toLocaleDateString('id-ID',{month:'long',year:'numeric',timeZone:'UTC'});
 f.querySelector('#mundur').disabled=tahunBulan<=pertama.slice(0,7);
 f.querySelector('#maju').disabled=tahunBulan>=terakhir.slice(0,7);
 wadah.replaceChildren();
 for(const h of ['Sen','Sel','Rab','Kam','Jum','Sab','Min']){let el=document.createElement('small');el.textContent=h;wadah.append(el)}
 for(let d=new Date(bulan);d.getUTCMonth()===bulan.getUTCMonth();d.setUTCDate(d.getUTCDate()+1)){
  const el=document.createElement('button'), t=d.toISOString().slice(0,10);
  el.textContent=d.getUTCDate(); el.type='button';
  if(d.getUTCDate()===1)el.style.gridColumnStart=(d.getUTCDay()||7);
  el.disabled=t<pertama||t>terakhir||!!(cek(aset?.value,t,'pagi')&&cek(aset?.value,t,'siang'));
  el.setAttribute('aria-pressed',String(t===tgl.value));
  el.setAttribute('aria-label',d.toLocaleDateString('id-ID',{day:'numeric',month:'long',year:'numeric',timeZone:'UTC'}));
  el.onclick=()=>{tgl.value=t;periksa()}; wadah.append(el);
 }
}
function tampil(i) {
 n=i; halaman.forEach((e,j)=>{e.hidden=i!==j;e.querySelectorAll('input').forEach(x=>x.disabled=j>i)});
 f.querySelector('#awal').hidden=i>0;f.querySelector('#balik').hidden=!i;
 f.querySelector('progress').value=i+1;
 f.querySelector('#langkah').textContent='Langkah '+(i+1)+' dari 3';
 f.querySelector('h1').textContent=['Pilih aset','Pilih jadwal','Detail permohonan'][i];
 tombol.textContent=['Pilih jadwal →','Lanjut →','Kirim permohonan'][i];
 f.querySelectorAll('.nama').forEach(e=>e.textContent=f.querySelector('[name=aset_id]:checked')?.dataset.nama||'');
 f.querySelector('#tanya-peserta').textContent=f.querySelector('[name=aset_id]:checked')?.dataset.tanya==='1'?'Butuh kapasitas berapa orang?':'Perkiraan peserta';
 f.querySelector('#jadwal').textContent=tgl.value+' · '+sesi.value;
 if(i===2 && f.querySelector('#biaya')){
  const tarif=JSON.parse(f.querySelector('[name=aset_id]:checked').dataset.biaya||'{}');
  f.querySelector('#biaya').textContent=tarif[sesi.value]?'Perkiraan biaya Rp'+tarif[sesi.value].toLocaleString('id-ID'):'Tarif ditetapkan Ketua Tim Umum setelah permohonan diperiksa';
 }
 periksa();window.scrollTo(0,0);
}
function periksa(){
 if(n===1)kalender();
 f.querySelectorAll('[name=aset_id]').forEach(x=>{
  const status=cek(x.value,tgl.value,'pagi')&&cek(x.value,tgl.value,'siang');
  x.closest('label').querySelector('.tersedia').textContent=tgl.value?(status||'Tersedia')+' · '+tgl.value:'Pilih tanggal untuk melihat ketersediaan';
 });
 if(n){
  f.querySelector('#info-unit').hidden=jumlah[aset.value]<=1;
  [...sesi].forEach(x=>{
   const alasan=cek(aset.value,tgl.value,x.value);
   x.disabled=!!alasan;
   if(alasan)x.checked=false;
   x.previousElementSibling.textContent=alasan||(jumlah[aset.value]>1?'Sisa '+sisa(aset.value,tgl.value,x.value)+' unit':'');
  });
 }
 tombol.disabled=n===0?!f.querySelector('[name=aset_id]:checked'):n===1?!tgl.value||!sesi.value:false;
}
f.addEventListener('change',periksa);
f.querySelector('#balik').onclick=()=>tampil(n-1);
tombol.onclick=()=>{if(f.reportValidity()){if(n===2)f.requestSubmit();else tampil(n+1)}};
f.onsubmit=e=>{if(n!==2)e.preventDefault()};
tampil(aset?.value&&sesi.value?1:0);
})();
</script>
@endsection
