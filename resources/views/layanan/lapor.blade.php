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
<span>@if($akun)Dicatat atas nama {{ $akun->name }}. <a href="/panel" style="color:#f7d48b">Kembali ke dasbor</a>@else Masuk dengan PIN pos jaga, tanpa akun @endif</span>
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
@unless($akun)
<label>Petugas jaga<input name="nama_petugas" id="nama-petugas" required maxlength="100" autocomplete="name" value="{{ old('nama_petugas',$daftar->count()===1?$daftar->first():'') }}" placeholder="Tulis nama Anda"></label>
@if($daftar->count()>1 || $petugas->isNotEmpty())<div><small>{{ $petugas->isEmpty() ? 'Yang bertugas sekarang menurut jadwal:' : 'Pilih nama Anda:' }}</small><div class="tabs" style="margin-top:6px">@foreach($petugas->isEmpty() ? $daftar : $petugas as $nama)<button type="button" class="nama-jaga">{{ $nama }}</button>@endforeach</div></div>@endif
@endunless
<strong>Jenis kejadian</strong><div class="tiga" style="grid-template-columns:1fr 1fr">
@foreach(\App\Domain\Keamanan\Laporan::KATEGORI as $id=>$label)
<label class="pilihan"><input type="radio" name="kategori" value="{{ $id }}" @checked(old('kategori')===$id) required>{{ $label }}</label>
@endforeach
</div>
<fieldset id="jaga-malam" class="flow" style="border:0;margin:0;padding:0" @if(old('kategori')!=='jaga_malam') hidden disabled @endif>
<strong>Apakah ada tamu atau orang eksternal yang datang?</strong>
<div class="tiga" style="grid-template-columns:1fr 1fr">
@foreach(['0'=>'Tidak ada','1'=>'Ada'] as $nilai=>$label)<label class="pilihan"><input type="radio" name="ada_tamu" value="{{ $nilai }}" required @checked(old('ada_tamu')===(string)$nilai)>{{ $label }}</label>@endforeach
</div>
<fieldset id="daftar-tamu" class="flow" style="border:0;margin:0;padding:0" @if(old('ada_tamu')!=='1') hidden disabled @endif>
@foreach(array_values((array) old('tamu',[[]])) as $i=>$t)
<div class="card flow tamu" style="padding:14px">
<div class="between"><b class="urutan">Tamu {{ $i+1 }}</b><button type="button" class="btn secondary hapus" @if(!$i) hidden @endif>Hapus</button></div>
<label>Nama tamu<input name="tamu[{{ $i }}][nama]" maxlength="150" required value="{{ $t['nama']??'' }}"></label>
<label>Dari mana<input name="tamu[{{ $i }}][asal]" maxlength="150" required value="{{ $t['asal']??'' }}" placeholder="Instansi, alamat atau daerah asal"></label>
<label>Identitas<select name="tamu[{{ $i }}][identitas]" required><option value="">Pilih</option><option value="1" @selected(($t['identitas']??'')==='1')>Sudah dicek (KTP, SIM atau kartu lain)</option><option value="0" @selected(($t['identitas']??'')==='0')>Belum dicek</option></select></label>
</div>
@endforeach
<button type="button" class="btn secondary" id="tambah-tamu">Tambah tamu</button>
</fieldset>
</fieldset>
<label>Tingkat kejadian<select name="tingkat" required>@foreach(['ringan','sedang','berat'] as $id)<option value="{{ $id }}" @selected(old('tingkat')===$id)>{{ ucfirst($id) }}</option>@endforeach</select></label>
<label>Waktu kejadian (WITA)<input type="datetime-local" name="waktu_kejadian" required value="{{ old('waktu_kejadian',now('Asia/Makassar')->format('Y-m-d\TH:i')) }}"></label>
<strong>Foto kejadian · maksimal 5 foto<span id="foto-opsional" hidden> (opsional)</span></strong>
<div class="tiga" id="pratinjau"><label class="kamera"><x-heroicon-o-camera width="24"/>Buka kamera<input id="kamera" type="file" name="foto[]" accept="image/*" capture="environment" multiple required></label></div>
<small id="status-kamera" role="status"></small>
<label>Lokasi<input name="lokasi" placeholder="Contoh, gardu Gedung C" required value="{{ old('lokasi') }}"></label>
<input type="hidden" name="lat" id="lat"><input type="hidden" name="lng" id="lng">
<small id="gps">Meminta lokasi GPS…</small>
<label>Kronologi<textarea name="kronologi" required>{{ old('kronologi') }}</textarea></label>
<label>NIM / nama pihak terlibat (opsional)<input name="pihak_terlibat" value="{{ old('pihak_terlibat') }}"></label>
<div class="sticky"><button class="btn">Kirim laporan</button><small style="text-align:center;margin-top:8px">Kejadian berat otomatis dibuatkan draf berita acara</small></div>
</form>
@unless($akun)<form method="post" action="/lapor/keluar" style="padding:16px">@csrf<button class="btn secondary">Keluar dari pos</button></form>@endunless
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
 const malam=document.getElementById('jaga-malam'), tamu=document.getElementById('daftar-tamu'), tambah=document.getElementById('tambah-tamu');
 const buka=(el,ya)=>{el.hidden=el.disabled=!ya};
 function sesuaikan(){
   const ya=document.querySelector('[name=kategori]:checked')?.value==='jaga_malam';
   buka(malam,ya);buka(tamu,document.querySelector('[name=ada_tamu]:checked')?.value==='1');
   kamera.required=!ya;document.getElementById('foto-opsional').hidden=!ya;
 }
 function urutkan(){
   const baris=[...tamu.querySelectorAll('.tamu')];
   baris.forEach((el,i)=>{
     el.querySelector('.urutan').textContent='Tamu '+(i+1);el.querySelector('.hapus').hidden=baris.length===1;
     el.querySelectorAll('[name]').forEach(x=>x.name=x.name.replace(/\[\d+\]/,'['+i+']'));
   });
   tambah.hidden=baris.length>=10;
 }
 document.querySelectorAll('[name=kategori],[name=ada_tamu]').forEach(el=>el.addEventListener('change',sesuaikan));
 tambah.onclick=()=>{
   const baru=tamu.querySelector('.tamu').cloneNode(true);
   baru.querySelectorAll('input,select').forEach(x=>x.value='');
   tambah.before(baru);urutkan();baru.querySelector('input').focus();
 };
 tamu.addEventListener('click',e=>{const el=e.target.closest('.hapus');if(el){el.closest('.tamu').remove();urutkan()}});
 document.querySelectorAll('.nama-jaga').forEach(el=>el.onclick=()=>{document.getElementById('nama-petugas').value=el.textContent});
 sesuaikan();urutkan();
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