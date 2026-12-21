@extends('layouts.app')
@section('title',$staf?'Monitoring paket masuk':'Paket saya')
@section('content')
@include('layanan.gaya')
<div class="lt flow">
<div><h1>{{ $staf?'Monitoring paket masuk':'Paket saya' }}</h1>
<p class="muted">{{ $staf?'Setiap paket tercatat dengan foto. Kabari pemilik lewat WhatsApp dan ingatkan jika paket belum diambil.':'Sebutkan kode paket saat pengambilan di Layanan Terpadu.' }}</p></div>
<section class="stats">@foreach($statistik as $judul=>$n)
<div class="card {{ $judul==='Lewat 3 hari'&&$n?'lewat':'' }}">{{ $judul }}<strong>{{ $n }}</strong></div>
@endforeach</section>
<div class="{{ $staf?'split':'' }}">
<section class="card flow">
<nav class="tabs">@foreach(['belum_diambil'=>'Belum diambil','diambil'=>'Sudah diambil','semua'=>'Semua'] as $k=>$label)
<a href="?status={{ $k }}" class="{{ $status===$k?'on':'' }}">{{ $label }}</a>
@endforeach</nav>
@if($staf && $lewat->count())
@php($antrian=$lewat->map(fn($p)=>whatsapp('pengingat',$p->id,$p->no_wa,$p->only('nama','kurir','resi','kode')))->filter()->values())
@if($antrian->count())
<div><button type="button" class="btn secondary" id="ingatkan">Ingatkan semua yang lewat 3 hari ({{ $antrian->count() }})</button></div>
@push('scripts')
<script>
{const daftar=@json($antrian), btn=document.getElementById('ingatkan');
 btn.onclick=()=>{window.open(daftar.shift(),'tinutuan_whatsapp');btn.disabled=!daftar.length;btn.textContent=btn.disabled?'Semua pengingat sudah dibuka':'Buka pengingat berikutnya ('+daftar.length+')'}}
</script>
@endpush
@endif
@endif
@if(session('buka_wa'))
<div><a class="btn" href="{{ session('buka_wa') }}" target="tinutuan_whatsapp">Buka WhatsApp untuk paket baru</a></div>
@push('scripts')<script>window.open(@json(session('buka_wa')), 'tinutuan_whatsapp')</script>@endpush
@endif
<div class="overflow"><table class="ringkas">
<thead><tr><th>Paket</th>@if($staf)<th>Pemilik</th>@endif<th>Tiba</th><th>Status</th><th>{{ $staf?'Aksi':'Serah terima' }}</th></tr></thead>
<tbody>
@forelse($daftar as $p)
@php($lama=$lewat->contains('id',$p->id))
<tr>
<td><div class="row"><a href="{{ berkas($p->foto_path) }}"><img class="thumb" src="{{ berkas($p->foto_path) }}" alt="Foto paket"></a><div><b>{{ $p->kode }}</b><small>{{ $p->kurir }} · {{ $p->resi }}</small></div></div></td>
@if($staf)<td><b>{{ $p->nama }}</b><small>{{ $p->unit }}</small></td>@endif
<td>{{ $p->tiba_pada->tz('Asia/Makassar')->translatedFormat('d M H.i') }} <small>{{ $p->tiba_pada->locale('id')->diffForHumans() }}</small></td>
<td><span class="pill {{ $lama?'merah':(!$p->wa_dikirim_pada&&!$p->diambil_pada?'kuning':'') }}">{{ $p->diambil_pada?'Diambil':($lama?'Lewat 3 hari':($p->wa_dikirim_pada?'WA dibuka':'Belum diambil')) }}</span>
@if($p->wa_pengingat_terakhir)<small>Diingatkan {{ $p->wa_pengingat_terakhir->locale('id')->diffForHumans() }}</small>@endif
</td>
<td>
@if($p->diambil_pada)
{{ $p->diambil_oleh }} <small>{{ $p->diambil_pada->tz('Asia/Makassar')->translatedFormat('d M H.i') }}</small>
@if($staf && $p->foto_serah_path)<a href="{{ berkas($p->foto_serah_path) }}">Bukti foto</a>@endif
@elseif($staf)
<div class="flow" style="min-width:112px">
@include('layanan.wa',['url'=>whatsapp($lama?'pengingat':'paket',$p->id,$p->no_wa,$p->only('nama','kurir','resi','kode')),'teks'=>$lama?'Ingatkan lagi':'WhatsApp'])
<details><summary>Serahkan</summary>
<form class="flow" method="post" action="/panel/paket/{{ $p->id }}" enctype="multipart/form-data" style="width:205px">@csrf
<label>Nama pengambil<input name="diambil_oleh" value="{{ $p->nama }}" required></label>
<label>Foto serah terima<input type="file" name="foto_serah" accept="image/jpeg,image/png,image/webp" required></label>
<button class="btn">Catat serah terima</button></form></details></div>
@else
Belum diserahkan
@endif
</td></tr>
@empty
<tr><td colspan="5" class="kosong">Belum ada paket di kategori ini.</td></tr>
@endforelse
</tbody></table></div>
{{ $daftar->links() }}
</section>
@if($staf)
<aside class="card">
<form class="flow" action="/panel/paket" method="post" enctype="multipart/form-data">@csrf
<h2>Catat paket masuk</h2>
<label>Foto paket dan label resi<input type="file" name="foto" required accept="image/jpeg,image/png,image/webp"></label>
<div class="grid2">
<label>Kurir<input name="kurir" list="kurir" required value="{{ old('kurir') }}"><datalist id="kurir"><option>J&amp;T</option><option>JNE</option><option>SiCepat</option><option>Pos Indonesia</option></datalist></label>
<label>No. resi<input name="resi" required value="{{ old('resi') }}"></label></div>
<label>Pemilik<input id="cari" type="search" placeholder="Cari nama atau NIP"></label>
<select name="pemilik_pegawai_id" id="pemilik" aria-label="Pilih pemilik" required size="5">
@foreach($pegawai as $p)<option value="{{ $p->id }}" @selected(old('pemilik_pegawai_id')==$p->id)>{{ $p->nama }} · {{ $p->nip }}</option>@endforeach
</select>
<small>Pesan WhatsApp memuat nama pemilik, kurir, resi dan kode ambil.</small>
<button class="btn" name="kirim" value="1">Simpan dan kirim WhatsApp</button>
<button class="btn secondary" name="kirim" value="0">Simpan tanpa mengirim</button>
</form>
</aside>
@push('scripts')
<script>
document.getElementById('cari').oninput=function(){
 const daftar=document.getElementById('pemilik');
 daftar.selectedIndex=-1;
 for (const opsi of daftar.options) opsi.hidden=!opsi.textContent.toLowerCase().includes(this.value.toLowerCase());
}
</script>
@endpush
@endif
</div>
</div>
@endsection