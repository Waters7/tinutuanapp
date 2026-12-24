@extends('layouts.app')
@section('title','Permintaan peminjaman')
@section('content')
<style>
.permintaan{display:grid;grid-template-columns: minmax(0,1.85fr) minmax(310px,1fr);gap:18px;align-items:start}
.permintaan td{vertical-align:top}.permintaan small{display:block;margin-top:5px;color:#55655d}.permintaan form{display:grid;gap:10px}
@media(max-width:1120px){.permintaan{display:flex;flex-direction:column}.permintaan>.card{width:100%}}
</style>
<div class="row" style="justify-content:space-between"><div><h1>Permintaan peminjaman</h1><p class="muted">Periksa jadwal, lalu setujui atau tawarkan jadwal lain. Pemohon dikabari lewat WhatsApp.</p></div>
<form class="row"><input name="q" style="width:230px" placeholder="Cari kode, nama, atau aset" value="{{ request('q') }}"><button class="btn secondary">Cari</button><a href="/kalender" class="btn">Kalender aset</a></form></div>
<div class="row" style="margin:16px 0">
@foreach($kelompok as $nama=>$items)
<a class="btn {{ $tab===$nama?'':'secondary' }}" href="{{ request()->fullUrlWithQuery(['tab'=>$nama,'pilih'=>null]) }}">{{ $nama }} {{ $items->count() }}</a>
@endforeach
@if(request('q'))<a href="/panel/peminjaman">Hapus filter</a>@endif
</div>
<div class="permintaan">
<div class="card" style="overflow:auto;padding:0">
<table>
<thead><tr><th>Pemohon</th><th>Aset dan jadwal</th><th>Keperluan</th><th>Cek jadwal</th></tr></thead>
@forelse($daftar as $item)
@php($mulai=$item->mulai->setTimezone('Asia/Makassar'))
@php($bentrok=\App\Domain\Aset\Peminjaman::terisi($item->mulai,$item->selesai)->where('aset_id',$item->aset_id)->whereKeyNot($item->id)->value('kode'))
<tr style="background:{{ $item->id===$p->id?'#eaf5ee':'white' }}">
<td><a href="{{ request()->fullUrlWithQuery(['pilih'=>$item->id]) }}#detail"><strong>{{ $item->pemohon }}</strong></a><small>{{ $item->instansi }} · {{ $item->kode }}</small></td>
<td><b>{{ $item->aset->nama }}</b><small>{{ $mulai->translatedFormat('D j M · H:i') }}–{{ $item->selesai->setTimezone('Asia/Makassar')->format('H:i') }}</small></td>
<td>{{ $item->keperluan }}<small>{{ $item->jumlah_peserta }} peserta</small></td>
<td><span class="badge">{{ $item->terlambat()?'Terlambat':($bentrok?'Bentrok dengan '.$bentrok:'Kosong') }}</span>@if($item->tawaran)<small>Menunggu jawaban</small>@endif</td></tr>
@empty<tr><td colspan="4">Belum ada permintaan.</td></tr>@endforelse
</table>
</div>
@if($p)
<div class="card" id="detail">
<div class="row" style="justify-content:space-between"><strong>{{ $p->kode }}</strong><span class="badge">{{ ucfirst($p->status->value) }}</span></div>
<h2>{{ $p->aset->nama }}</h2>
<p>{{ $p->mulai->setTimezone('Asia/Makassar')->translatedFormat('l, j F Y · H:i') }}–{{ $p->selesai->setTimezone('Asia/Makassar')->format('H:i') }} WITA</p>
<p>{{ $p->pemohon }} · {{ $p->instansi }}</p><p>{{ $p->keperluan }} · {{ $p->jumlah_peserta }} peserta</p>
@if($p->surat_path)<a href="{{ berkas($p->surat_path) }}">Lihat surat permohonan</a>@endif
<p>{{ $p->alasan }}</p>
@if($p->tawaran)
<strong>Menunggu jawaban pemohon</strong>
<p>{{ $p->jadwalTawaran() }}<br>{{ $p->tawaran['alasan'] }}</p>
@endif
@if($t=$p->tagihan)
<b>Rp{{ number_format($t->jumlah,0,',','.') }} · {{ $t->status }}</b>
@if($t->bukti_path)<p><a href="{{ berkas($t->bukti_path) }}">Lihat bukti pembayaran</a></p>@endif
@endif
@if($p->status->value==='diajukan' && in_array('verifikasi',$aksi))
@php($hari=now('Asia/Makassar')->toImmutable())
<details style="margin:16px 0" @if(old('aksi')==='tawarkan') open @endif>
<summary class="btn secondary">{{ $p->tawaran?'Ganti tawaran jadwal':'Tawarkan jadwal lain' }}</summary>
<form method="post" action="/panel/peminjaman/{{ $p->id }}">@csrf
<small>Jadwal awal tetap tercatat sampai pemohon menerima tawaran ini.</small>
<label>Tanggal alternatif<input type="date" name="tanggal" required min="{{ $hari->toDateString() }}" max="{{ $hari->addYear()->subDay()->toDateString() }}" value="{{ old('tanggal',$p->mulai->setTimezone('Asia/Makassar')->toDateString()) }}"></label>
<label>Sesi<select name="sesi" required>
<option value="">Pilih sesi</option>
@foreach(\App\Domain\Aset\KelolaPinjaman::SESI as $sesi=>$jam)
<option value="{{ $sesi }}" @selected(old('sesi')===$sesi)>{{ ucfirst($sesi) }} · {{ implode('–',$jam) }} WITA</option>
@endforeach
</select></label>
<label>Alasan perubahan<textarea name="alasan" required maxlength="500">{{ old('aksi')==='tawarkan'?old('alasan'):'' }}</textarea></label>
<button class="btn" name="aksi" value="tawarkan">Simpan tawaran</button>
</form>
</details>
@endif
<form method="post" action="/panel/peminjaman/{{ $p->id }}" enctype="multipart/form-data">@csrf
@if(($p->status->value==='diajukan' && in_array('verifikasi',$aksi)) || ($p->status->value==='diverifikasi' && in_array('setujui',$aksi)))
@if($p->status->value==='diajukan')
@unless($p->tawaran)<button name="aksi" value="verifikasi" class="btn">Verifikasi permohonan</button>@endunless
@else
<button name="aksi" value="setujui" class="btn">Setujui {{ $p->jenis==='sewa'?'sewa':'peminjaman' }}</button>
@endif
<textarea name="alasan" placeholder="Alasan penolakan" maxlength="500"></textarea>
<button class="btn danger" name="aksi" value="tolak">Tolak</button>
@elseif($p->status->value==='disetujui')
@if($t?->bukti_path && $t->status==='menunggu' && in_array('bayar',$aksi))
<button name="aksi" value="bayar" class="btn">Verifikasi pembayaran</button>
<textarea name="alasan" placeholder="Alasan penolakan"></textarea><button name="aksi" value="tolak_bukti" class="btn danger">Tolak bukti</button>
@elseif((!$t || $t->status==='terverifikasi') && in_array('verifikasi',$aksi))
<button name="aksi" value="pakai" class="btn">Serahkan aset</button>
@endif
@elseif($p->status->value==='dipakai' && in_array('verifikasi',$aksi))
<h3>Catat pengembalian</h3>
<label>Kondisi<select name="kondisi"><option value="baik">Baik</option><option value="rusak">Rusak</option><option value="hilang">Hilang</option></select></label>
@if($p->aset->jenis==='kendaraan')<label>Km akhir<input name="km_akhir" type="number" min="0" required></label>@endif
<label>Foto kondisi<input name="foto" type="file" accept="image/*" capture="environment" required></label>
<label>Catatan<textarea name="catatan"></textarea></label>
<button name="aksi" value="kembali" class="btn">Simpan pengembalian</button>
@endif
</form>
@php($statusPesan=$p->tawaran?'menunggu konfirmasi jadwal alternatif pada '.$p->jadwalTawaran():trim($p->status->value.' '.$p->alasan))
@php($wa=whatsapp('peminjaman',$p->id,$p->no_wa,['nama'=>$p->pemohon,'kode'=>$p->kode,'status'=>$statusPesan,'tautan'=>\App\Domain\Aset\KelolaPinjaman::tautan($p)]))
@if($wa)<p><a class="btn secondary" href="{{ $wa }}" target="tinutuan_whatsapp">Kirim WhatsApp</a></p>@else <small>Nomor WhatsApp tidak valid</small> @endif
</div>
@endif
</div>
@endsection
