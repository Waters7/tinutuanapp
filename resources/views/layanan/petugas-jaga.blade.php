@extends('layouts.app')
@section('title','Petugas security')
@section('content')
@include('layanan.gaya')
@php($super = auth()->user()->hasRole('super_admin'))
<div class="lt"><div class="flow">
<a href="{{ route('jaga.index') }}">Kembali ke jadwal jaga</a>
<div class="between"><h1>Petugas security</h1><a class="btn secondary" href="#tambah">Tambah petugas</a></div>

<section class="card stack" aria-labelledby="qr-pos">
<div class="between"><h2 id="qr-pos">QR masuk di tiap pos</h2><a class="btn" href="{{ route('jaga.qr') }}" target="_blank" rel="noopener"><x-heroicon-o-printer width="17"/>Cetak semua QR</a></div>
<p class="muted ajakan">Tempel di dalam pos. Petugas memindainya lalu menulis nomor HP, tanpa kata sandi. Ganti QR bila sempat difoto atau tersebar.</p>
@if($tanpaNomor)<p class="ajakan" style="color:#855613">{{ $tanpaNomor }} petugas belum punya nomor HP, jadi belum dapat masuk lewat QR.</p>@endif
<ul class="qr-pos">
@foreach($semuaPos->where('aktif', true) as $pos)
<li><strong>{{ $pos->nama }}</strong><a href="{{ route('jaga.qr', ['pos' => $pos->id]) }}" target="_blank" rel="noopener">Cetak QR</a>
<details><summary>Ganti QR</summary>
<form method="post" action="{{ route('jaga.qr.ganti') }}">@csrf<input type="hidden" name="pos" value="{{ $pos->id }}">
<p>QR lama langsung tidak berlaku. Petugas yang sedang masuk dengan QR itu harus memindai QR baru.</p>
<button class="btn danger">Ya, ganti QR {{ $pos->nama }}</button></form></details></li>
@endforeach
</ul>
</section>

@foreach($semuaPos as $pos)
<section class="card" aria-labelledby="pos-{{ $pos->id }}">
<div class="between"><h2 id="pos-{{ $pos->id }}">{{ $pos->nama }}</h2><span class="muted">{{ $petugas->get($pos->id, collect())->where('aktif', true)->count() }} petugas aktif</span></div>
@forelse($petugas->get($pos->id, []) as $p)
@php($diubah = (string) old('id') === (string) $p->id)
@php([$keterangan, $warna] = $p->keadaanAkun())
<details class="petugas" @if($diubah) open @endif>
<summary><span class="siapa"><strong>{{ $p->nama }}</strong><small>{{ $p->no_wa ? trim(chunk_split($p->no_wa, 4, ' ')) : 'Nomor HP belum diisi' }}</small></span>
<span class="akun">{{ $p->user?->username }}</span>
<span class="pill {{ $p->aktif ? $warna : 'merah' }}">{{ $p->aktif ? $keterangan : 'Tidak bertugas lagi' }}</span><span class="ubah">Ubah</span></summary>
<form method="post" action="{{ route('jaga.petugas.simpan') }}" class="isian">@csrf<input type="hidden" name="id" value="{{ $p->id }}">
<label>Nama<input name="nama" maxlength="100" required value="{{ $diubah ? old('nama') : $p->nama }}"></label>
<label>Nomor HP<input name="no_wa" type="tel" inputmode="tel" maxlength="20" value="{{ $diubah ? old('no_wa') : $p->no_wa }}"></label>
<label>Kampus<select name="pos_jaga_id" required>@foreach($semuaPos as $satu)<option value="{{ $satu->id }}" @selected((int) ($diubah ? old('pos_jaga_id') : $p->pos_jaga_id) === $satu->id)>{{ $satu->nama }}</option>@endforeach</select></label>
<label class="centang"><input type="checkbox" name="aktif" value="1" @checked($diubah ? old('aktif') : $p->aktif)> Masih bertugas</label>
<button class="btn">Simpan</button>
</form>
@if($super && $p->aktif && $p->akunSecurity()?->aktif)
<form method="post" action="{{ route('jaga.petugas.akun') }}" target="_blank" data-slip>@csrf<input type="hidden" name="petugas" value="{{ $p->id }}">
<button class="btn secondary">Cetak slip baru untuk {{ $p->nama }}</button> <small>Kata sandi yang dipakai sekarang tidak berlaku lagi.</small></form>
@endif
</details>
@empty
<p class="muted" style="padding-top:10px">Belum ada petugas di kampus ini.</p>
@endforelse
</section>
@endforeach

@php($baru = old('id') === null && old('nama') !== null)
<section class="card" id="tambah"><h2>Tambah petugas</h2>
<form method="post" action="{{ route('jaga.petugas.simpan') }}" class="isian">@csrf
<label>Nama<input name="nama" maxlength="100" required value="{{ $baru ? old('nama') : '' }}"></label>
<label>Nomor HP<input name="no_wa" type="tel" inputmode="tel" maxlength="20" placeholder="081234567890" value="{{ $baru ? old('no_wa') : '' }}" aria-describedby="ket-nomor"></label>
<label>Kampus<select name="pos_jaga_id" required><option value="">Pilih kampus</option>@foreach($semuaPos->where('aktif', true) as $satu)<option value="{{ $satu->id }}" @selected($baru && (int) old('pos_jaga_id') === $satu->id)>{{ $satu->nama }}</option>@endforeach</select></label>
<button class="btn">Tambah petugas</button>
</form>
<small id="ket-nomor">Nomor HP dipakai untuk masuk lewat QR pos. Akunnya dibuat sendiri saat petugas pertama kali masuk.</small>
</section>

@if($super)
<section class="card between">
<div class="ajakan"><h2>Masuk dengan kata sandi</h2>
<p class="muted">Hanya cadangan bila petugas tidak dapat memindai QR. {{ $menunggu ? 'Slip berisi nama pengguna dan kata sandi awal. Slip yang dicetak sebelumnya tidak berlaku lagi.' : 'Slip baru untuk satu petugas dibuat lewat tombol Ubah.' }}</p></div>
@if($menunggu)<form method="post" action="{{ route('jaga.petugas.akun') }}" target="_blank" data-slip>@csrf<button class="btn secondary">Cetak slip untuk {{ $menunggu }} petugas</button></form>@endif
</section>
@endif
</div></div>
@endsection
@push('styles')
<style>
.lt .ajakan{flex:1 1 420px;max-width:75ch}
.lt .qr-pos{list-style:none;margin:0;padding:0}.lt .qr-pos li{display:grid;grid-template-columns:minmax(0,1fr) auto auto;gap:6px 26px;align-items:start;padding:14px 4px;border-top:1px solid var(--garis)}
.lt .qr-pos details{margin:0}.lt .qr-pos summary{margin:0}.lt .qr-pos details[open]{grid-column:1/-1}.lt .qr-pos details p{margin:8px 0 12px;max-width:62ch}
.lt .petugas{border-top:1px solid var(--garis);margin-top:12px}.lt .petugas+.petugas{margin-top:0}
.lt .petugas>summary{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,1fr) 160px 44px;gap:6px 16px;align-items:center;padding:12px 4px;margin:0;color:inherit;font-weight:500;list-style:none}
.lt .petugas>summary::-webkit-details-marker{display:none}
.lt .petugas>summary:hover{background:#f7f9f6}.lt .petugas .siapa strong{font-size:15px}.lt .petugas .akun{color:#42564a;overflow-wrap:anywhere}
.lt .petugas .pill{justify-self:start}.lt .petugas .ubah{color:var(--hijau);font-weight:700;text-align:right}
.lt .petugas>form{padding:4px 4px 16px}
.lt .isian{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,170px),1fr));gap:12px;align-items:end;margin:8px 0}
.lt .isian .centang{display:flex;align-items:center;gap:8px;min-height:43px}
@media(max-width:650px){.lt .petugas>summary{grid-template-columns:minmax(0,1fr) auto}.lt .petugas .akun{grid-row:2}.lt .petugas .akun:empty{display:none}.lt .petugas .pill{justify-self:end}}
</style>
@endpush
@push('scripts')
<script>
/* Slip dibuka di tab baru. Muat ulang saat kembali supaya keadaan akun terbaru terlihat dan slip tidak dicetak dua kali. */
document.querySelectorAll('[data-slip]').forEach(form => form.addEventListener('submit', () => {
    form.querySelector('button').disabled = true;
    document.addEventListener('visibilitychange', () => { if (!document.hidden) location.replace(location.pathname); });
}));
</script>
@endpush
