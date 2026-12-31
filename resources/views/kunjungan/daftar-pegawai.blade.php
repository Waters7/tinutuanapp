@extends('layouts.app')
@section('title','Daftar pegawai')
@push('styles')
<style>
.dp-kepala{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px}
.dp-cari{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:8px 10px}.dp-cari label{grid-column:1/-1;font-size:15px}
.dp-cari input{min-height:54px;padding-inline:18px;font-size:17px}.dp-cari .btn{min-height:54px;padding-inline:26px;font-size:16px}
.dp-unit{display:flex;flex-wrap:wrap;gap:8px}
.dp-unit a{display:inline-flex;align-items:center;gap:8px;min-height:44px;padding:8px 14px;border:1px solid #ccd9d0;border-radius:12px;background:#fff}
.dp-unit a:hover{background:#eef7f0;text-decoration:none}.dp-unit a[aria-current]{background:var(--green);border-color:var(--green);color:#fff}
.dp-unit span{font-weight:450;font-variant-numeric:tabular-nums}
.dp-kisi{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,320px),1fr));gap:20px;align-items:start}.dp-kisi>:only-child,.dp-kisi>.luas{grid-column:1/-1}
.dp-kisi ul{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,290px),1fr));gap:0 30px;margin:8px 0 0;padding:0;list-style:none}
.dp-kisi li{padding:12px 0;border-top:1px solid var(--line);font-size:15px;font-weight:650;overflow-wrap:anywhere}.dp-kisi li small{display:block;margin-top:2px;font-size:14px;font-weight:450}
</style>
@endpush
@section('content')
<div class="dp-kepala"><div><h1>Daftar pegawai</h1><p class="muted">{{ $jumlah }} pegawai aktif</p></div><a class="btn secondary" href="{{ route('informasi') }}">Kembali ke Pusat informasi</a></div>
<form method="get" action="{{ route('informasi.pegawai') }}" role="search" class="dp-cari">
<label for="cari">Cari nama, jabatan atau unit</label>
<input id="cari" type="search" name="cari" maxlength="100" value="{{ $cari }}" placeholder="Contoh, wadir atau kaprodi kebidanan" autocomplete="off">
<button class="btn">Cari</button>
</form>
@if($cari === '')
<nav class="dp-unit" aria-label="Unit">
<a href="{{ route('informasi.pegawai') }}" @if($unit === null) aria-current="page" @endif>Pimpinan <span>{{ $jumlahPimpinan }}</span></a>
@foreach($perUnit as $nama => $banyak)<a href="{{ route('informasi.pegawai', ['unit' => $nama]) }}" @if($unit === $nama) aria-current="page" @endif>{{ $nama }} <span>{{ $banyak }}</span></a>
@endforeach
</nav>
@else
<p role="status">{{ $kelompok->flatten()->count() }} pegawai cocok dengan “{{ $cari }}”. <a href="{{ route('informasi.pegawai') }}">Hapus pencarian</a></p>
@endif
<div class="dp-kisi">
@forelse($kelompok as $nama => $isi)
<section @class(['card', 'luas' => $isi->count() > 8])><h2>{{ $nama }}</h2>
<ul>@foreach($isi as $p)<li>{{ $p->nama }}<small>{{ $p->jabatanRingkas() ?: 'Jabatan belum diisi' }}</small></li>@endforeach</ul></section>
@empty<p class="card muted">{{ $cari === '' ? 'Belum ada pegawai yang tercatat.' : 'Coba satu kata saja, misalnya nama depan atau nama jurusannya.' }}</p>@endforelse
</div>
@endsection
