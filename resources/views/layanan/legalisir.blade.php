@extends('layouts.app')
@section('title','Legalisir')
@section('content')
@include('layanan.gaya')
<div class="lt flow">
<div><h1>Legalisir</h1><p class="muted">Periksa data lulusan, terima permohonan, lalu catat setiap tahap hingga dokumen diambil.</p></div>
<div class="split">
<section class="flow">
@forelse($daftar as $r)
<article class="card flow">
<div class="between"><strong>{{ $r->nomor }}</strong><span class="pill">{{ ucfirst(str_replace('_',' ',$r->status)) }}</span></div>
<div><h3>{{ $r->nama }} · {{ $r->nim }}</h3><p>{{ ucfirst($r->jenis_dokumen) }} · {{ $r->jumlah_lembar }} lembar</p>
<small>Nomor ijazah {{ $r->nomor_ijazah }} · {{ strtoupper($r->sumber_nomor_ijazah) }}</small></div>
@if($r->diambil_oleh)
<small>Diambil oleh {{ $r->diambil_oleh }} · {{ \Illuminate\Support\Carbon::parse($r->diambil_pada)->tz('Asia/Makassar')->format('d M Y H.i') }} WITA</small>
@else
@if($r->status==='siap_diambil')
@include('layanan.wa',['url'=>whatsapp('legalisir',$r->id,$r->no_wa,['nama'=>$r->nama,'nomor'=>$r->nomor])])
@endif
<form class="row" method="post" action="/panel/legalisir/{{ $r->id }}">@csrf
<input type="hidden" name="status" value="{{ $r->status }}">
@if($r->status==='siap_diambil')<label>Nama pengambil<input name="diambil_oleh" required></label>@endif
<button class="btn">{{ ['diterima'=>'Mulai proses','diproses'=>'Sudah ditandatangani','ditandatangani'=>'Siap diambil','siap_diambil'=>'Catat pengambilan'][$r->status] }}</button>
</form>
@endif
</article>
@empty
<div class="kosong">Belum ada permohonan legalisir.</div>
@endforelse
{{ $daftar->links() }}
</section>
<aside class="card flow">
<h2>Permohonan baru</h2>
<form class="flow" method="get"><label>NIM alumni<input name="nim" value="{{ $nim }}" required></label><button class="btn secondary">Periksa ijazah</button></form>
@if($alumni)
<div><h3>{{ $alumni->nama }}</h3><small>{{ $alumni->prodi_kode }} · {{ $alumni->tahap_ijazah??'Periksa ijazah secara manual' }}</small></div>
<form method="post" action="/panel/legalisir" class="flow">@csrf
<input type="hidden" name="nim" value="{{ $nim }}">
<label>Nomor ijazah<input name="nomor_ijazah" required value="{{ old('nomor_ijazah',$alumni->nomor_ijazah) }}"></label>
<label>Jenis dokumen<select name="jenis_dokumen"><option value="ijazah">Ijazah</option><option value="transkrip">Transkrip</option><option value="lainnya">Lainnya</option></select></label>
<label>Jumlah lembar<input name="jumlah_lembar" type="number" min="1" max="1000" value="1" required></label>
<label>Kode kunjungan (opsional)<input name="kunjungan"></label>
<label><input name="terbit" type="checkbox" required> Ijazah telah terbit dan nomor sudah benar.</label>
<button class="btn">Terima permohonan</button>
</form>
@elseif($nim)
<p>NIM belum ada di data lulusan. Impor data alumni terlebih dahulu.</p>
@endif
</aside>
</div>
</div>
@endsection