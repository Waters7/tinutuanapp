@extends('layouts.app')
@section('title','Permintaan peminjaman')
@section('content')
<style>
.permintaan{display:grid;grid-template-columns: minmax(0,1.85fr) minmax(310px,1fr);gap:18px;align-items:start}
.permintaan td{vertical-align:top}.permintaan small{display:block;margin-top:5px;color:#55655d}.permintaan form{display:grid;gap:10px}
.permintaan.hasil-pindai{grid-template-columns:minmax(0,680px);justify-content:center}
#detail{display:grid;gap:12px;overflow-wrap:anywhere;scroll-margin-top:12px}
#detail form,#detail label{min-width:0}
.pindai-aset{display:grid;gap:12px}
.pindai-aset .row{justify-content:space-between}
.pindai-aset form{flex:1 1 300px;max-width:550px;gap:8px}
.pindai-aset input{flex:1 1 175px}
.pindai-aset video{width:min(100%,440px);max-height:36dvh;justify-self:center;background:var(--ink);border-radius:12px}
.kondisi{padding:0;margin:0;min-width:0;border:0}
.kondisi legend{font-weight:700;font-size:13px;margin-bottom:6px}
.kondisi .row{gap:6px}.kondisi label{padding:8px;flex:1;gap:5px;font-size:13px}
.kondisi label:has(:checked){background:var(--green);color:white}
.kondisi input{accent-color:var(--green)}
.terlambat{background:#fff6e3;color:#6b4e10}
@media(max-width:1120px){.permintaan{display:flex;flex-direction:column}.permintaan>.card{width:100%}}
</style>
<div class="row" style="justify-content:space-between"><div><h1>Permintaan peminjaman</h1><p class="muted">Periksa jadwal, lalu setujui atau tawarkan jadwal lain. Pemohon dikabari lewat WhatsApp.</p></div>
<form class="row"><input name="q" style="width:230px" placeholder="Cari kode, nama, atau aset" value="{{ request('q') }}"><button class="btn secondary">Cari</button><a href="/kalender" class="btn">Kalender aset</a></form></div>
@if($petugasAset)
<section class="card pindai-aset" aria-labelledby="judul-pindai">
    <div class="row">
        <div>
            <h2 id="judul-pindai">Serah terima dan pengembalian</h2>
            <p class="muted" id="petunjuk-pindai">Masukkan kode peminjaman atau buka QR pemohon dengan kamera ponsel.</p>
        </div>
        <form class="row" action="/panel/peminjaman#detail" method="get" id="form-pindai">
            <button type="button" class="btn" id="pindai-aset" hidden>
                <x-heroicon-o-qr-code width="20" aria-hidden="true"/><span>Pindai QR</span>
            </button>
            @include('kunjungan.unggah-qr', ['tujuanQr' => 'aset'])
            <input type="text" aria-label="Kode peminjaman" name="kode" maxlength="100" id="kode-aset" autocomplete="off"
                   required value="{{ request('kode') }}" placeholder="Contoh PJ-261221-001">
            <button type="submit" class="btn secondary">Buka</button>
        </form>
    </div>
    <video id="video-aset" aria-label="Pemindai QR peminjaman" muted playsinline hidden></video>
    <p class="muted" id="pesan-pindai" role="status" hidden></p>
</section>
@push('scripts')
<script src="/qr-baca.js?v={{ config('tinutuan.versi') }}"></script>
<script src="/aset-pindai.js?v={{ config('tinutuan.versi') }}"></script>
@endpush
@endif
@if(request()->has('kode'))
<a href="/panel/peminjaman">← Semua permintaan</a>
@unless($p)
<p class="flash error" role="alert" id="detail">Kode tidak ditemukan dalam daftar aset yang siap diserahkan atau sedang dipakai. Periksa kembali kode dan status permohonan.</p>
@endunless
@else
<div class="row">
@foreach($kelompok as $nama=>$jumlah)
<a class="btn {{ $tab===$nama?'':'secondary' }}" href="{{ request()->fullUrlWithQuery(['tab'=>$nama,'pilih'=>null,'page'=>null]) }}">{{ $nama }} {{ $jumlah }}</a>
@endforeach
@if(request('q'))<a href="/panel/peminjaman">Hapus filter</a>@endif
<a class="btn secondary" href="{{ request()->fullUrlWithQuery(['tab'=>$tab,'format'=>'xlsx','page'=>null,'pilih'=>null]) }}"><x-heroicon-o-arrow-down-tray width="17"/>Unduh Excel</a>
</div>
@endif
<div @class(['permintaan','hasil-pindai'=>request()->has('kode')])>
@unless(request()->has('kode'))
<div class="card" style="overflow:auto;padding:0">
<table>
<thead><tr><th>Pemohon</th><th>Aset dan jadwal</th><th>Keperluan</th><th>Cek jadwal</th></tr></thead>
@forelse($daftar as $item)
@php($mulai=$item->mulai->setTimezone('Asia/Makassar'))
@php($bentrok=$konflik[$item->id])
<tr style="background:{{ $item->id===$p->id?'#eaf5ee':'white' }}">
<td><a href="{{ request()->fullUrlWithQuery(['pilih'=>$item->id]) }}#detail"><strong>{{ $item->pemohon }}</strong></a><small>{{ $item->instansi }} · {{ $item->kode }}{{ $item->jenis==='sewa'?' · Sewa':'' }}</small></td>
<td><b>{{ $item->aset->nama }}</b><small>{{ $mulai->translatedFormat('D j M · H:i') }}–{{ $item->selesai->setTimezone('Asia/Makassar')->format('H:i') }}</small></td>
<td>{{ $item->keperluan }}<small>{{ $item->jumlah_peserta }} peserta</small></td>
<td><span class="badge">{{ $item->terlambat()?'Terlambat':($bentrok?'Bentrok dengan '.$bentrok:'Kosong') }}</span>@if($item->tawaran)<small>Menunggu jawaban</small>@endif</td></tr>
@empty<tr><td colspan="4">Belum ada permintaan.</td></tr>@endforelse
</table>
@if($daftar->hasPages())<div style="padding:14px 16px">{{ $daftar->links() }}</div>@endif
</div>
@endunless
@if($p)
<div class="card" id="detail">
<div class="row" style="justify-content:space-between"><strong>{{ $p->kode }}</strong><span class="badge">{{ ucfirst($p->status->value) }}</span></div>
<h2>{{ $p->aset->nama }}</h2>
@if($p->aset->unit_jumlah>1)<small>1 dari {{ $p->aset->unit_jumlah }} unit</small>@endif
<p>{{ $p->mulai->setTimezone('Asia/Makassar')->translatedFormat('l, j F Y · H:i') }}–{{ $p->selesai->setTimezone('Asia/Makassar')->format('H:i') }} WITA</p>
<p>{{ $p->pemohon }} · {{ $p->instansi }}</p><p>{{ $p->keperluan }} · {{ $p->aset->tanya_kapasitas?'Butuh kapasitas '.$p->jumlah_peserta.' orang':$p->jumlah_peserta.' peserta' }}</p>
@if($p->jenis==='sewa' && $p->tentatif() && ! auth()->user()->hasAnyRole(['ketua_tim','super_admin']))<p class="flash terlambat">Sewa dari pihak luar. Permohonan ini diperiksa Ketua Tim Umum.</p>@endif
@if($p->surat_path)<a href="{{ berkas($p->surat_path) }}">Lihat surat permohonan</a>@endif
@if($p->alasan)<p>{{ $p->alasan }}</p>@endif
@if($p->tawaran)
<strong>Menunggu jawaban pemohon</strong>
<p>{{ $p->jadwalTawaran() }}<br>{{ $p->tawaran['alasan'] }}</p>
@endif
@if($t=$p->tagihan)
<b>{{ $t->kode_tagihan }} · Rp{{ number_format($t->jumlah,0,',','.') }}</b>
<small>{{ $t->keterangan() }} · Batas bayar {{ $t->jatuh_tempo->setTimezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA</small>
@if($t->bukti_path)<p><a href="{{ berkas($t->bukti_path) }}">Lihat bukti pembayaran</a></p>@endif
@endif
@if($pengembalian)
@php($waktuKembali=\Carbon\CarbonImmutable::parse($pengembalian->dikembalikan_pada)->setTimezone('Asia/Makassar'))
<h3>Hasil pengembalian</h3>
<div>
    <b>{{ ucfirst($pengembalian->kondisi) }}</b>
    @if($waktuKembali->greaterThan($p->selesai))<span class="badge terlambat">Terlambat</span>@endif
    <small>{{ $waktuKembali->translatedFormat('j F Y · H:i') }} WITA</small>
    @if($pengembalian->km_akhir!==null)<small>Km akhir {{ number_format($pengembalian->km_akhir,0,',','.') }}</small>@endif
    @if($pengembalian->catatan)<p>{{ $pengembalian->catatan }}</p>@endif
    @if($pengembalian->foto_path)<a href="{{ berkas($pengembalian->foto_path) }}">Lihat foto kondisi</a>@endif
</div>
@if(in_array($pengembalian->kondisi,['rusak','hilang']))
<div class="flash terlambat">Periksa ketersediaan unit sebelum penyerahan berikutnya. Jumlah unit di katalog tidak berubah otomatis.
@can('kelola aset')<a href="{{ route('aset.master',['id'=>$p->aset_id]) }}">Periksa katalog aset</a>@endcan</div>
@endif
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
@unless($p->tawaran)
@if($p->jenis==='sewa' && ! $p->aset->tarif)
<p class="muted">Tarif {{ $p->aset->nama }} belum ada. Isi sekali di sini, lalu berlaku untuk sewa berikutnya.</p>
<label>Tarif sewa (Rp)<input type="number" name="harga" min="1" value="{{ old('harga') }}"></label>
<label>Per<select name="satuan"><option value="hari">hari</option><option value="jam" @selected(old('satuan')==='jam')>jam</option></select></label>
<label>Dasar penetapan<input name="dasar_penetapan" maxlength="250" value="{{ old('dasar_penetapan') }}" placeholder="Contoh, SK Direktur"></label>
@endif
<button name="aksi" value="verifikasi" class="btn">Verifikasi permohonan</button>@endunless
@else
<button name="aksi" value="setujui" class="btn">Setujui {{ $p->jenis==='sewa'?'sewa':'peminjaman' }}</button>
@endif
<textarea name="alasan" placeholder="Alasan penolakan" maxlength="500"></textarea>
<button class="btn danger" name="aksi" value="tolak">Tolak</button>
@elseif($p->status->value==='disetujui')
@if($t?->bukti_path && $t->status==='menunggu' && in_array('bayar',$aksi))
<button name="aksi" value="bayar" class="btn">Verifikasi pembayaran</button>
<textarea name="alasan" placeholder="Alasan penolakan"></textarea><button name="aksi" value="tolak_bukti" class="btn danger">Tolak bukti</button>
@elseif(($p->jenis==='pinjam' || $t?->status==='terverifikasi') && in_array('pakai',$aksi))
@if($p->aset->siapDiserahkan()>0)
<p class="muted">Cocokkan pemohon, aset, dan jadwal sebelum serah terima.</p>
<button name="aksi" value="pakai" class="btn">Serahkan aset</button>
@else
<p class="flash terlambat">Belum ada unit yang bisa diserahkan. Periksa aset dan pengembalian sebelumnya.</p>
@endif
@endif
@elseif($p->status->value==='dipakai' && in_array('pakai',$aksi))
<div class="row">
    <h3>Catat pengembalian</h3>
    @if($p->terlambat())<span class="badge terlambat">Terlambat {{ $p->selesai->locale('id')->diffForHumans(null,true) }}</span>@endif
</div>
<p class="muted">Batas pengembalian {{ $p->selesai->setTimezone('Asia/Makassar')->translatedFormat('j F Y · H:i') }} WITA</p>
<fieldset class="kondisi">
    <legend>Kondisi</legend>
    <div class="row">
        @foreach(['baik','rusak','hilang'] as $kondisi)
        <label class="btn secondary">
            <input type="radio" name="kondisi" value="{{ $kondisi }}" required @checked(old('kondisi')===$kondisi)>{{ ucfirst($kondisi) }}
        </label>
        @endforeach
    </div>
</fieldset>
@if($p->aset->jenis==='kendaraan')<label>Km akhir<input name="km_akhir" type="number" min="0" max="99999999" value="{{ old('km_akhir') }}" required></label>@endif
<label>Foto kondisi<input name="foto" type="file" accept="image/jpeg,image/png,image/webp" required></label>
<label>Catatan<textarea name="catatan" maxlength="500">{{ old('catatan') }}</textarea></label>
<button name="aksi" value="kembali" class="btn">Simpan pengembalian</button>
@endif
</form>
@if($p->status->value==='disetujui' && in_array('verifikasi',$aksi) && $p->dapatDibatalkan())
<details style="margin:16px 0" @if(old('aksi')==='batalkan') open @endif>
<summary>Batalkan {{ $p->jenis==='sewa'?'sewa':'peminjaman' }}</summary>
<form method="post" action="/panel/peminjaman/{{ $p->id }}">@csrf
<small>Jadwal dibuka kembali. Kabari pemohon lewat WhatsApp setelah pembatalan.</small>
<label>Alasan pembatalan<textarea name="alasan" required maxlength="500">{{ old('aksi')==='batalkan'?old('alasan'):'' }}</textarea></label>
<button class="btn danger" name="aksi" value="batalkan">Batalkan</button>
</form>
</details>
@endif
@php($statusPesan=$p->tawaran?'menunggu konfirmasi jadwal alternatif pada '.$p->jadwalTawaran():trim($p->status->value.' '.$p->alasan))
@php($wa=whatsapp('peminjaman',$p->id,$p->no_wa,['nama'=>$p->pemohon,'kode'=>$p->kode,'status'=>$statusPesan,'tautan'=>\App\Domain\Aset\KelolaPinjaman::tautan($p)]))
@if($wa)<p><a class="btn secondary" href="{{ $wa }}" target="tinutuan_whatsapp">Kirim WhatsApp</a></p>@else <small>Nomor WhatsApp tidak valid</small> @endif
</div>
@endif
</div>
@endsection
