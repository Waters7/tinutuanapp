@extends('layouts.app')
@section('title','Terima paket')
@section('content')
@include('layanan.gaya')
@push('styles')
<style>
.lt.terima{max-width:520px}
.terima .kamera{height:auto;min-height:150px;font-size:15px;overflow:hidden}
.terima .kamera img{display:none;width:100%;height:220px;object-fit:contain}
.terima .kamera.isi img{display:block}.terima .kamera.isi svg{display:none}
.terima .kamera span{padding-bottom:10px}
.terima form input:not([type=file]){min-height:50px;font-size:16px}
.terima .btn{min-height:52px;font-size:16px}
</style>
@endpush
<div class="lt flow terima">
<div class="between"><h1>Terima paket</h1><a href="{{ route('paket.panel') }}">Lihat daftar paket</a></div>
@if($baru)
<section class="card flow" aria-label="Paket yang baru dicatat">
<div><h2>{{ $baru->kode }} untuk {{ $baru->nama_penerima }}</h2>
<p class="muted">Datang {{ $baru->waktuTiba() }}. Tulis kode ini pada paket.</p></div>
@include('layanan.wa', ['url' => whatsapp('paket', $baru->id, $baru->nomor(), $baru->isiPesan()), 'teks' => 'Kabari lewat WhatsApp'])
</section>
@endif
<form class="card flow" action="{{ route('paket.baru') }}" method="post" id="terima" enctype="multipart/form-data">@csrf
<label class="kamera"><x-heroicon-o-camera width="30"/><img alt="Pratinjau foto paket"><span>Foto paket</span><input type="file" name="foto" required accept="image/*" capture="environment"></label>
<label>Nama penerima<input name="nama" list="nama-pegawai" maxlength="255" required autocomplete="off" value="{{ old('nama') }}"></label>
<datalist id="nama-pegawai">@foreach($pegawai as $p)<option value="{{ $p->nama }}">{{ $p->unit }}</option>@endforeach</datalist>
<label>Nomor HP<input name="no_hp" type="tel" inputmode="tel" maxlength="20" required autocomplete="off" value="{{ old('no_hp') }}" placeholder="081234567890" aria-describedby="info-hp"></label>
<small id="info-hp" role="status"></small>
<button class="btn">Simpan paket</button>
<small>Jam datang tercatat otomatis saat disimpan.</small>
</form>
@if($hariIni->isNotEmpty())
<section class="card flow"><h2>Tiba hari ini</h2>
@foreach($hariIni as $p)
<div class="between"><span><b>{{ $p->nama_penerima }}</b><small>{{ $p->kode }}</small></span><span>{{ $p->tiba_pada->tz('Asia/Makassar')->format('H.i') }}</span></div>
@endforeach
</section>
@endif
</div>
@push('scripts')
<script>
{
    const form = document.getElementById('terima'), info = document.getElementById('info-hp');
    const nomor = {{ Illuminate\Support\Js::from($nomor) }};
    const { foto, nama, no_hp: hp } = form.elements, tombol = form.querySelector('button');
    const kotak = foto.closest('.kamera'), gambar = kotak.querySelector('img'), teks = kotak.querySelector('span');
    function periksaNama() {
        const dikenal = nomor[nama.value.trim().toLowerCase()];
        hp.required = !dikenal;
        info.textContent = dikenal ? 'Boleh dikosongkan. Nomor pegawai ini sudah ada, ' + dikenal + '.' : '';
    }
    nama.addEventListener('input', periksaNama);
    periksaNama();
    foto.addEventListener('change', () => {
        if (gambar.src) URL.revokeObjectURL(gambar.src);
        kotak.classList.toggle('isi', foto.files.length > 0);
        teks.textContent = foto.files.length ? 'Ganti foto' : 'Foto paket';
        if (foto.files.length) gambar.src = URL.createObjectURL(foto.files[0]);
    });
    form.addEventListener('submit', () => {
        tombol.disabled = true;
        tombol.textContent = 'Menyimpan…';
    });
    addEventListener('pageshow', () => {
        tombol.disabled = false;
        tombol.textContent = 'Simpan paket';
    });
}
</script>
@endpush
@endsection
