@extends('layouts.app')
@section('title','Legalisir')
@section('content')
@include('layanan.gaya')
<div class="lt flow">
<div><h1>Legalisir</h1><p class="muted">Periksa data lulusan, terima permohonan, lalu catat setiap tahap hingga dokumen diambil.</p></div>
<nav class="tabs" aria-label="Tahap legalisir">
<a href="{{ request()->fullUrlWithQuery(['status'=>null,'page'=>null]) }}" @class(['on'=>!request('status')])>Semua {{ $jumlah->sum() }}</a>
@foreach($tahapan as $tahap)
<a href="{{ request()->fullUrlWithQuery(['status'=>$tahap->value,'page'=>null]) }}" @class(['on'=>request('status')===$tahap->value])>{{ ucfirst(str_replace('_',' ',$tahap->value)) }} {{ $jumlah[$tahap->value]??0 }}</a>
@endforeach
</nav>
<div class="split">
<section class="flow">
<form class="card row" method="get">
<label style="flex:1 1 200px">Cari permohonan<input type="search" name="q" placeholder="Nama, NIM, nomor antrian, atau nomor legalisir" value="{{ request('q') }}"></label>
<input type="hidden" name="status" value="{{ request('status') }}">
<button class="btn" style="align-self:end">Cari</button>
<a href="{{ route('legalisir.index') }}">Atur ulang</a>
@include('layouts.unduh')
</form>
@forelse($daftar as $r)
<article class="card flow">
<div class="between"><strong>{{ $r->nomor }}</strong><span class="pill">{{ ucfirst(str_replace('_',' ',$r->status)) }}</span></div>
<div><h3>{{ $r->nama }} · {{ $r->nim }}</h3><p>{{ ucfirst($r->jenis_dokumen) }} · {{ $r->jumlah_lembar }} lembar</p>
<small>Nomor ijazah {{ $r->nomor_ijazah }} · {{ strtoupper($r->sumber_nomor_ijazah) }}</small>
<small>Diterima {{ $r->created_at?->tz('Asia/Makassar')->format('d M Y H.i') }} WITA @if($r->nomor_antrian) · Antrian {{ $r->nomor_antrian }} @endif @if($r->kode_kunjungan) · Kunjungan {{ $r->kode_kunjungan }} @endif</small></div>
@if($r->diambil_oleh)
<small>Diambil oleh {{ $r->diambil_oleh }} · {{ \Illuminate\Support\Carbon::parse($r->diambil_pada)->tz('Asia/Makassar')->format('d M Y H.i') }} WITA</small>
@else
@if($r->status==='siap_diambil')
@include('layanan.wa',['url'=>whatsapp('legalisir',$r->id,$r->no_wa,['nama'=>$r->nama,'nomor'=>$r->nomor])])
@endif
<form class="row" method="post" action="{{ route('legalisir.tahap',$r->id) }}">@csrf
<input type="hidden" name="status" value="{{ $r->status }}">
@if($r->status==='siap_diambil')<label>Nama pengambil<input name="diambil_oleh" required></label>@endif
<button class="btn">{{ ['diterima'=>'Mulai proses','diproses'=>'Sudah ditandatangani','ditandatangani'=>'Siap diambil','siap_diambil'=>'Catat pengambilan'][$r->status] }}</button>
</form>
@if($r->dapatDikoreksi())
<details><summary>Perbaiki{{ $r->status==='diterima'?' atau batalkan':'' }}</summary>
<form class="row" method="post" action="{{ route('legalisir.koreksi',$r->id) }}">@csrf
<label>Jenis dokumen<select name="jenis_dokumen">@foreach(['ijazah'=>'Ijazah','transkrip'=>'Transkrip','lainnya'=>'Lainnya'] as $nilai=>$label)<option value="{{ $nilai }}" @selected($r->jenis_dokumen===$nilai)>{{ $label }}</option>@endforeach</select></label>
<label>Jumlah lembar<input name="jumlah_lembar" type="number" min="1" max="1000" value="{{ $r->jumlah_lembar }}" required></label>
<button class="btn secondary" style="align-self:end">Simpan perbaikan</button></form>
@if($r->status==='diterima')
<form method="post" action="{{ route('legalisir.batal',$r->id) }}" style="margin-top:12px" onsubmit="return confirm('Batalkan permohonan {{ $r->nomor }}? Nomornya tidak dipakai ulang.')">@csrf<button class="btn danger">Batalkan permohonan</button></form>
@endif
</details>
@endif
@endif
</article>
@empty
<div class="kosong">Belum ada permohonan legalisir.</div>
@endforelse
{{ $daftar->links() }}
</section>
<aside class="card flow">
<h2>Permohonan baru</h2>
<form class="flow" method="get"><label>NIM alumni<input name="nim" maxlength="30" value="{{ $nim }}" required></label><button class="btn secondary">Periksa ijazah</button></form>
@if($nim)
@if($alumni)
<div><h3>{{ $alumni->nama }}</h3><small>{{ $alumni->prodi ?? 'Prodi belum tercatat' }} · {{ ucfirst($alumni->status) }} · {{ str_replace('_',' ',$alumni->tahap_ijazah??'Periksa ijazah secara manual') }}</small></div>
@else
<div><h3>Verifikasi manual</h3><p>Data NIM {{ $nim }} belum tersedia. Periksa ijazah asli sebelum mencatat data alumni.</p></div>
@endif
@if($boleh)
@php($ulangi=old('nim')===$nim && !$errors->has('nim'))
<form method="post" action="{{ route('legalisir.baru') }}" class="flow">@csrf
<input type="hidden" name="nim" value="{{ $nim }}">
@if(!$alumni)
<input type="hidden" name="manual" value="1">
<label>Nama sesuai ijazah<input name="nama" required maxlength="255" value="{{ $ulangi?old('nama'):'' }}"></label>
<label>Program studi<select name="prodi_kode"><option value="">Pilih jika tersedia</option>
@foreach($prodi as $kode=>$nama)<option value="{{ $kode }}" @selected($ulangi && old('prodi_kode')===$kode)>{{ $nama }}</option>@endforeach
</select></label>
@else
<input type="hidden" name="nomor_awal" value="{{ $alumni->nomor_ijazah }}">
@endif
@if(!$alumni?->no_wa)
<label>WhatsApp alumni (opsional)<input type="tel" name="no_wa" placeholder="08…" value="{{ $ulangi?old('no_wa'):'' }}"></label>
@endif
<label>Nomor ijazah<input name="nomor_ijazah" required maxlength="255" value="{{ $ulangi?old('nomor_ijazah'):$alumni?->nomor_ijazah }}"></label>
<small>Sumber nomor {{ strtoupper($alumni?->sumber_nomor_ijazah??'manual') }}. Perubahan nomor akan disimpan sebagai koreksi manual.</small>
<label>Jenis dokumen<select name="jenis_dokumen">
@foreach(['ijazah'=>'Ijazah','transkrip'=>'Transkrip','lainnya'=>'Lainnya'] as $nilai=>$label)
<option value="{{ $nilai }}" @selected($ulangi && old('jenis_dokumen')===$nilai)>{{ $label }}</option>
@endforeach
</select></label>
<label>Jumlah lembar<input name="jumlah_lembar" type="number" min="1" max="1000" value="{{ $ulangi?old('jumlah_lembar'):1 }}" required></label>
<label>Nomor antrian pemohon<input name="kunjungan" list="kode-kunjungan" autocomplete="off" placeholder="Contoh L-001" value="{{ $ulangi?old('kunjungan'):$antrian->firstWhere('nim',$nim)?->kode_tampil }}"></label>
<small>Pemohon memakai nomor ini untuk mengecek legalisirnya. Kosongkan hanya jika pemohon tidak mengambil antrian.</small>
<datalist id="kode-kunjungan">
@foreach($antrian as $a)<option value="{{ $a->kode_tampil }}">{{ $a->nama }}, hari ini</option>@endforeach
@foreach($kunjungan as $k)<option value="{{ $k->kode }}">{{ \Illuminate\Support\Carbon::parse($k->waktu_masuk)->tz('Asia/Makassar')->format('d M Y H.i') }} WITA</option>@endforeach
</datalist>
<label><input name="terbit" type="checkbox" required> Saya telah memeriksa kelulusan, penerbitan ijazah, dan kebenaran nomornya.</label>
<button class="btn">Terima permohonan</button>
</form>
@else
<p class="pilihan">Permohonan belum dapat diterima. Status harus lulus dan ijazah harus sudah terbit.</p>
@endif
@endif
</aside>
</div>
</div>
@endsection
