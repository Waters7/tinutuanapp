@extends('layouts.app')
@section('title','Status permohonan')
@section('publik','1')
@section('content')
<div style="max-width:520px;margin:32px auto;padding:16px">
<a href="/"><img src="/brand/logo.png" height="34" alt="Poltekkes Manado"></a>
<h1>{{ $p->kode }}</h1>
<div class="card">
<span class="badge">{{ ucfirst($p->status->value) }}</span>
<h2>{{ $p->aset->nama }}</h2>
<p>{{ $p->mulai->setTimezone('Asia/Makassar')->translatedFormat('l, j F Y · H:i') }}–{{ $p->selesai->setTimezone('Asia/Makassar')->format('H:i') }} WITA</p>
<p>{{ $p->keperluan }} · {{ $p->aset->tanya_kapasitas?'Butuh kapasitas '.$p->jumlah_peserta.' orang':$p->jumlah_peserta.' peserta' }}</p>
@if($p->jenis==='sewa' && $p->tentatif())
<p>Permohonan ini ditangani Ketua Tim Umum. {{ $p->aset->tarif?'Perkiraan biaya Rp'.number_format($p->aset->tarif->biaya($p->mulai,$p->selesai),0,',','.').'.':'Tarif akan ditetapkan setelah permohonan diperiksa.' }}</p>
@endif
<p>{{ $p->alasan }}</p>
@if($p->tawaran)
<h3>Tawaran jadwal lain</h3>
<p><strong>{{ $p->jadwalTawaran() }}</strong><br>{{ $p->tawaran['alasan'] }}</p>
<p>Jika Anda menerima, kami akan memeriksa ketersediaan kembali dan mengganti jadwal awal. Permohonan tetap perlu diverifikasi.</p>
<form class="row" method="post" action="{{ route('permohonan.jadwal',['kode'=>$p->kode,'akses'=>request('akses')]) }}">@csrf
<input type="hidden" name="tawaran_id" value="{{ $p->tawaran['id'] }}">
<button class="btn" name="jawaban" value="terima">Terima jadwal baru</button>
<button class="btn secondary" name="jawaban" value="tolak">Tetap di jadwal awal</button>
</form>
@endif
@if(in_array($p->status->value,['disetujui','dipakai']) && ($p->jenis==='pinjam' || $p->tagihan?->status==='terverifikasi'))
<div style="text-align:center">
{!! kode_qr(url('/panel/peminjaman?kode='.urlencode($p->kode)).'#detail', 186) !!}
<p>Tunjukkan kode ini saat serah terima dan pengembalian.</p>
</div>
@endif
@if($p->dapatDibatalkan())
<details style="margin:16px 0">
<summary>Batalkan permohonan</summary>
<p class="muted">Jadwal akan dibuka untuk pemohon lain. Pembatalan tidak dapat diurungkan.</p>
<form method="post" action="{{ route('permohonan.batal',['kode'=>$p->kode,'akses'=>request('akses')]) }}">@csrf
<button class="btn danger">Ya, batalkan {{ $p->kode }}</button>
</form>
</details>
@endif
@if($p->jenis==='sewa')<p>Simpan tautan ini untuk memeriksa status dan pembayaran. Jaga kerahasiaannya.</p>@endif
@if($t=$p->tagihan)
<h3>{{ $t->kode_tagihan }} · Rp{{ number_format($t->jumlah,0,',','.') }}</h3>
<p>{{ $t->keterangan() }}</p>
@if($t->status==='terverifikasi')
<a class="btn" href="{{ request()->fullUrlWithQuery(['pdf'=>1]) }}">Unduh perjanjian PDF</a>
@elseif($p->status->value==='disetujui' && $t->dapatDiunggah())
<p>Batas pembayaran {{ $t->jatuh_tempo->setTimezone('Asia/Makassar')->format('d/m/Y H:i') }} WITA</p>
<form method="post" enctype="multipart/form-data">@csrf
<label>Bukti bayar (PDF, JPG, PNG, atau WebP, maksimal 10 MB)<input type="file" name="bukti" accept=".pdf,.jpg,.jpeg,.png,.webp" required></label><button class="btn">Kirim bukti</button></form>
@endif
@endif
</div>
<p><a href="/{{ $p->jenis }}">Ajukan lagi</a> · <a href="/kalender">Kalender</a></p>
</div>
@endsection
