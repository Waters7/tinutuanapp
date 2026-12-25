@extends('layouts.app')
@section('title','Lapor kejadian')
@section('publik','1')
@section('content')
@include('layanan.gaya')
<div class="lt">
<section class="hp">
<header>
<div class="between"><div class="logo"><img src="/brand/logo.png" alt="Kemenkes Poltekkes Manado"></div><span class="pos">{{ $pos->nama??'Pos keamanan' }}</span></div>
@include('layouts.tanda', ['putih' => true, 'tinggi' => '26px'])
<h1>Lapor kejadian</h1>
<span>Masuk dengan PIN pos jaga · tanpa akun</span>
</header>
@if(!$pos)
<form method="post" action="/lapor/pin" class="flow">@csrf
@if(session('terkirim'))<div class="pill">Laporan berhasil dikirim ke kepala keamanan.</div>@endif
<label>Pos jaga<select name="pos_jaga_id" required>@foreach($daftar as $id=>$nama)<option value="{{ $id }}">{{ $nama }}</option>@endforeach</select></label>
<label>PIN pos jaga<input type="password" inputmode="numeric" pattern="[0-9]{4,6}" name="pin" required autocomplete="off" placeholder="4–6 digit"></label>
<button class="btn">Masuk</button>
<a href="/">Kembali ke beranda</a>
</form>
@else
<form method="post" action="/lapor" enctype="multipart/form-data" class="flow">@csrf
<label>Petugas jaga<select name="petugas_id" required>@foreach($daftar as $id=>$nama)<option value="{{ $id }}" @selected(old('petugas_id')==$id)>{{ $nama }}</option>@endforeach</select></label>
<strong>Jenis kejadian</strong><div class="tiga">
@foreach(['pelanggaran'=>'Pelanggaran tata tertib','fasilitas'=>'Gangguan fasilitas','keamanan'=>'Kejadian keamanan'] as $id=>$label)
<label class="pilihan"><input type="radio" name="kategori" value="{{ $id }}" @checked(old('kategori')===$id) required>{{ $label }}</label>
@endforeach
</div><label>Tingkat kejadian<select name="tingkat" required>@foreach(['ringan','sedang','berat'] as $id)<option value="{{ $id }}" @selected(old('tingkat')===$id)>{{ ucfirst($id) }}</option>@endforeach</select></label>
<label>Waktu kejadian (WITA)<input type="datetime-local" name="waktu_kejadian" required value="{{ old('waktu_kejadian',now('Asia/Makassar')->format('Y-m-d\TH:i')) }}"></label>
<strong>Foto kejadian · maksimal 5 foto</strong>
<div class="tiga" id="pratinjau"><label class="kamera"><x-heroicon-o-camera width="24"/>Buka kamera<input id="kamera" type="file" name="foto[]" accept="image/*" capture="environment" multiple required></label></div>
<small id="status-kamera" role="status"></small>
<label>Lokasi<input name="lokasi" placeholder="Contoh, gardu Gedung C" required value="{{ old('lokasi') }}"></label>
<input type="hidden" name="lat" id="lat"><input type="hidden" name="lng" id="lng">
<small id="gps">Meminta lokasi GPS…</small>
<label>Kronologi<textarea name="kronologi" required>{{ old('kronologi') }}</textarea></label>
<label>NIM / nama pihak terlibat (opsional)<input name="pihak_terlibat" value="{{ old('pihak_terlibat') }}"></label>
<div class="sticky"><button class="btn">Kirim laporan</button><small style="text-align:center;margin-top:8px">Kejadian berat otomatis dibuatkan draf berita acara</small></div>
</form>
<form method="post" action="/lapor/keluar" style="padding:16px">@csrf<button class="btn secondary">Keluar dari pos</button></form>
@push('scripts')
<script>
{
 const pesan=document.getElementById('gps'), gagal=()=>pesan.textContent='GPS tidak tersedia. Pastikan lokasi ditulis dengan jelas.';
 if(navigator.geolocation)navigator.geolocation.getCurrentPosition(({coords})=>{
 document.getElementById('lat').value=coords.latitude.toFixed(7);
 document.getElementById('lng').value=coords.longitude.toFixed(7);
 pesan.textContent='GPS tercatat otomatis · '+coords.latitude.toFixed(5)+', '+coords.longitude.toFixed(5);
 },gagal,{timeout:12000});else gagal();
 const box=document.getElementById('pratinjau'), kamera=document.getElementById('kamera'), status=document.getElementById('status-kamera');
 let files=[];
 function tampil(){
   box.querySelectorAll('.foto').forEach(el=>{URL.revokeObjectURL(el.querySelector('img').src);el.remove()});
   files.forEach((file,i)=>{
     const tile=document.createElement('div'), gambar=new Image(), hapus=document.createElement('button');
     tile.className='foto';gambar.src=URL.createObjectURL(file);gambar.alt='Foto '+(i+1);
     hapus.type='button';hapus.textContent='×';hapus.setAttribute('aria-label','Hapus foto '+(i+1));
     hapus.onclick=()=>{files.splice(i,1);tampil()};
     tile.append(gambar,hapus);box.append(tile)
   });
   if(typeof DataTransfer==='function'){
     const data=new DataTransfer();files.forEach(file=>data.items.add(file));kamera.files=data.files
   }
   status.textContent=files.length+' foto dipilih'
 }
 kamera.onchange=()=>{
   const semua=typeof DataTransfer==='function'?[...files,...kamera.files]:[...kamera.files];
   files=semua.slice(0,5);
   tampil();
   if(semua.length>5)status.textContent='Batas lima foto tercapai. Foto berikutnya tidak ditambahkan.'
 };
}
</script>
@endpush
@endif
</section>
</div>
@endsection