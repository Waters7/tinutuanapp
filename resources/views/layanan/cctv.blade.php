@extends('layouts.app')
@section('title','Ajukan akses CCTV')
@section('content')
@include('layanan.gaya')
@push('styles')
<style>
.lt.cctv{max-width:680px}.tn-public .cctv{margin:auto;padding:20px 18px 40px}
.cctv fieldset{border:0;margin:0;padding:0}.cctv legend{font-weight:700;font-size:13px;padding:0;margin-bottom:6px}
.cctv .opsi{display:grid;gap:8px;grid-template-columns:repeat(auto-fit,minmax(min(100%,190px),1fr))}
.cctv .opsi .pilihan{display:flex;align-items:center;min-height:52px;padding:10px 12px;font-size:14px}.cctv .opsi input{min-height:0;flex:none}
.cctv .grid2{gap:14px}.cctv .setuju{display:flex;gap:10px;align-items:flex-start;font-weight:500}.cctv .setuju input{flex:none;margin-top:2px}
.cctv .btn{min-height:50px;font-size:16px}
</style>
@endpush
<div class="lt flow cctv">
@guest<a href="/"><img src="/brand/logo.png" height="34" alt="Kemenkes Poltekkes Manado, kembali ke beranda"></a>@endguest
<div class="between"><h1>Ajukan akses CCTV</h1><a href="{{ route('cctv.cek') }}">Cek status pengajuan</a></div>
@if($kode = session('terkirim'))
<section class="card flow" role="status"><div><h2>Pengajuan {{ $kode }} terkirim</h2>
<p>Simpan kode ini. Pengajuan menunggu konfirmasi Ketua Tim Umum, Humas dan Kerja Sama sebagai penanggung jawab.</p>
<p class="muted">Cek hasilnya dengan kode ini dan nomor WhatsApp yang Anda isi.</p></div>
<div class="row"><a class="btn" href="{{ route('cctv.cek', ['kode' => $kode]) }}">Cek status</a><a href="{{ route('cctv.form') }}">Buat pengajuan lain</a></div></section>
@else
<p class="muted">Untuk melihat rekaman, meminta salinan atau memantau kamera kampus. Akses diberikan security setelah disetujui ketua tim.</p>
<form class="card flow" method="post" action="{{ route('cctv.kirim') }}" enctype="multipart/form-data">@csrf
<label>Nama lengkap<input name="nama" maxlength="255" required autocomplete="name" value="{{ old('nama', $pegawai?->nama) }}"></label>
<div class="grid2">
<label>Unit atau instansi<input name="instansi" maxlength="255" required autocomplete="organization" value="{{ old('instansi', $pegawai?->unitKerja?->nama) }}"></label>
<label>Nomor WhatsApp<input name="no_wa" type="tel" inputmode="tel" maxlength="20" required autocomplete="tel" placeholder="081234567890" value="{{ old('no_wa', $pegawai?->no_wa) }}"></label>
</div>
<fieldset><legend>Bentuk akses</legend><div class="opsi">@foreach(\App\Domain\Keamanan\AksesCctv::BENTUK as $id => $nama)<label class="pilihan"><input type="radio" name="bentuk" value="{{ $id }}" required @checked(old('bentuk', 'lihat') === $id)>{{ $nama }}</label>@endforeach</div></fieldset>
<fieldset><legend>Lokasi kampus</legend><div class="opsi">@foreach(\App\Domain\Paket\Paket::LOKASI as $nama)<label class="pilihan"><input type="radio" name="lokasi" value="{{ $nama }}" required @checked(old('lokasi') === $nama)>{{ $nama }}</label>@endforeach</div></fieldset>
<label>Titik kamera<input name="titik" maxlength="255" required placeholder="Contoh, parkiran depan gedung direktorat" value="{{ old('titik') }}"></label>
<div class="grid2">
<label>Mulai (WITA)<input type="datetime-local" name="mulai" required value="{{ old('mulai') }}"></label>
<label>Selesai (WITA)<input type="datetime-local" name="selesai" required value="{{ old('selesai') }}"></label>
</div>
<label>Keperluan<textarea name="keperluan" required minlength="10" maxlength="2000" rows="4" placeholder="Apa yang terjadi dan mengapa rekaman ini diperlukan">{{ old('keperluan') }}</textarea></label>
<label>Surat pengantar, bila ada<input type="file" name="surat" accept=".pdf,image/*"></label>
<label class="setuju"><input type="checkbox" name="setuju" value="1" required><span>Rekaman hanya saya pakai untuk keperluan di atas dan tidak saya sebarkan.</span></label>
<button class="btn">Kirim pengajuan</button>
</form>
@endif
</div>
@endsection
@push('scripts')
<script>document.querySelector('.cctv form')?.addEventListener('submit', e => { e.target.querySelector('.btn').disabled = true; });</script>
@endpush
