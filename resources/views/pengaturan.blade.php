@extends('layouts.app')
@section('title','Pengaturan')
@section('content')
<div class="row" style="justify-content:space-between"><div><h1>Pengaturan</h1></div>
<a class="btn" href="/panel/master/pegawai">Kelola data master</a></div>
<nav class="bagian" aria-label="Bagian pengaturan">@foreach(\App\Http\Controllers\MasterController::BAGIAN as $id=>$label)<a href="/panel/pengaturan?bagian={{ $id }}" @if($bagian===$id) aria-current="page" @endif>{{ $label }}</a>@endforeach</nav>
@push('styles')
<style>
.bagian{display:flex;flex-wrap:wrap;gap:8px;margin:18px 0}
.bagian a{padding:11px 16px;border-radius:12px;background:#fff;border:1px solid #dbe3dd;font-weight:700;font-size:14px;color:#33463b}
.bagian a:hover{border-color:#1f6b4a}
.bagian [aria-current]{background:#1f6b4a;border-color:#1f6b4a;color:#fff}
@media(max-width:650px){.bagian{display:grid;grid-template-columns:1fr 1fr}.bagian a{text-align:center;padding:12px 8px}}
.jam-loket fieldset{border:0;margin:0;padding:12px 0;display:grid;grid-template-columns:120px repeat(2,minmax(105px,1fr)) minmax(230px,2fr);gap:12px;align-items:end;border-bottom:1px solid #e2e8e2}
.jam-loket legend{position:absolute;width:1px;height:1px;overflow:hidden;clip-path:inset(50%)}
.jam-loket .hari{padding:12px 0;font-weight:700}
.jam-loket .istirahat{display:grid;grid-template-columns:1fr 1fr;gap:12px}
.jam-loket fieldset:has([type=checkbox]:not(:checked)) label:not(.hari){opacity:.45}
.sambungan{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.2fr) auto;gap:14px 24px;align-items:start;padding:20px 0;border-top:1px solid #e2e8e2}.sambungan h3{font-size:18px}.sambungan p{margin:6px 0 0}
.sambungan .badge.belum{background:#eceff0;color:#46525a}.sambungan .badge.gagal{background:#fdece8;color:#8a2814}
.sambungan details{grid-column:1/-1}.sambungan summary{width:max-content;list-style:none}.sambungan summary::-webkit-details-marker{display:none}
.isi-token{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,1fr);gap:20px 40px;margin-top:14px;padding:20px;border-radius:14px;background:#f4f7f3}
.isi-token ol{margin:0;padding-left:20px;display:grid;gap:10px;align-content:start}.isi-token ul{margin:4px 0;padding-left:18px}.isi-token code{font-weight:700;user-select:all}
.isi-token form{display:grid;gap:10px;justify-items:start}.isi-token label{width:100%}.isi-token form p{margin:0}.isi-token .salah{color:#8a2814;font-weight:650}
.isi-token .tersimpan{padding-top:16px;border-top:1px solid #dbe3dd}
@media(max-width:760px){.sambungan,.isi-token{grid-template-columns:minmax(0,1fr)}.isi-token{padding:16px}}
@media(max-width:760px){.jam-loket fieldset{grid-template-columns:1fr 1fr;gap:8px 12px}.jam-loket .hari,.jam-loket .istirahat{grid-column:1/-1}.jam-loket .hari{padding:4px 0}}
</style>
@endpush
@if($bagian==='jam')
<section class="card stack" id="jam"><h2>Jam operasional loket</h2><p class="muted">Berlaku untuk semua loket, dalam WITA. Booking hanya menawarkan jadwal saat loket buka. Kosongkan jam istirahat bila tidak ada.</p>
<form method="post" action="/panel/pengaturan/jam" class="jam-loket">@csrf
@foreach(\App\Domain\Master\JamOperasional::HARI as $h=>$nama)
@php($isi = fn (string $kolom) => old("hari.$h.$kolom", old('hari') ? null : $jam[$h][$kolom]))
<fieldset><legend>{{ $nama }}</legend>
<label class="hari"><input type="checkbox" name="hari[{{ $h }}][aktif]" value="1" @checked($isi('aktif'))> {{ $nama }}</label>
<label>Buka<input type="time" name="hari[{{ $h }}][buka]" value="{{ $isi('buka') }}" required></label>
<label>Tutup<input type="time" name="hari[{{ $h }}][tutup]" value="{{ $isi('tutup') }}" required></label>
<div class="istirahat"><label>Istirahat mulai<input type="time" name="hari[{{ $h }}][istirahat_mulai]" value="{{ $isi('istirahat_mulai') }}"></label>
<label>Istirahat selesai<input type="time" name="hari[{{ $h }}][istirahat_selesai]" value="{{ $isi('istirahat_selesai') }}"></label></div>
</fieldset>
@endforeach
<button class="btn" style="margin-top:16px">Simpan jam operasional</button></form>
</section>
@endif
@if($bagian==='impor')
<section class="card stack">
<h2>Impor Excel</h2><p class="muted">Gunakan templat sesuai jenis data. Impor unit dan prodi sebelum pegawai dan mahasiswa. Pertahankan format teks untuk NIP dan NIM.</p>
<div class="row">@foreach($jenisImpor as $jenis=>$nama)<a class="btn secondary" href="/panel/contoh/{{ $jenis }}"><x-heroicon-o-arrow-down-tray width="17"/>{{ $nama }}</a>@endforeach</div>
<form method="post" class="row" style="align-items:end" enctype="multipart/form-data" action="/panel/pengaturan/impor">@csrf
<label>Jenis data<select name="tabel">@foreach($jenisImpor as $jenis=>$nama)<option value="{{ $jenis }}">{{ $nama }}</option>@endforeach</select></label>
<label style="flex:1;min-width:180px">Berkas XLSX hingga 10 MB<input name="file" type="file" accept=".xlsx" required></label>
<button class="btn">Impor data</button></form>
</section>
@endif
@if($bagian==='nomor')
<section class="card stack"><h2>Format penomoran</h2><p class="muted">Gunakan {no} dan {tahun} di setiap format. Tambahkan {prefix}, {bulan_romawi} atau {tanggal} bila perlu. Pada surat keluar, kode klasifikasi menjadi awalan.</p>
@foreach($format as $item)
<form action="/panel/pengaturan/nomor" method="post" class="row" style="align-items:end">@csrf
<input type="hidden" name="jenis" value="{{ $item->jenis }}">
<label style="flex:1 1 130px">{{ ucfirst(str_replace('_',' ',$item->jenis)) }}<input name="prefix" value="{{ $item->prefix }}" required></label>
<label style="flex:3 1 240px">Format<input name="format" value="{{ $item->format }}" required></label>
<button class="btn secondary">Simpan</button></form>
@endforeach
</section>
@endif
@if($bagian==='perangkat')
<section class="card stack" id="perangkat"><h2>Perangkat buku tamu</h2><p class="muted">Buku tamu hanya terbuka di perangkat yang terdaftar di sini, misalnya komputer resepsionis.</p>
@if($baru=session('kode_perangkat'))
<div role="status" class="stack" style="background:#eaf5ee;border-radius:16px;padding:18px"><span>Kode aktivasi untuk {{ $baru['nama'] }}</span><strong style="font-size:30px;letter-spacing:.08em">{{ $baru['kode'] }}</strong>
<span>Di perangkat resepsionis, buka <strong>{{ url('/kiosk') }}</strong>, pilih “Petugas: daftarkan perangkat ini”, lalu masukkan kode. Berlaku {{ \App\Domain\Master\Perangkat::MENIT_KODE }} menit untuk satu perangkat dan hanya ditampilkan sekali.</span></div>
@endif
@foreach($perangkat as $p)
<form method="post" action="/panel/pengaturan/perangkat" class="row" style="align-items:end">@csrf
<input type="hidden" name="id" value="{{ $p->id }}">
<label style="flex:2 1 180px">Nama perangkat<input name="nama" value="{{ $p->nama }}" maxlength="180" required></label>
<span style="flex:1 1 130px;padding:12px 0" class="muted">{{ !$p->aktif?'Dinonaktifkan':(!$p->menungguAktivasi()?'Terdaftar':($p->kodeKedaluwarsa()?'Kode kedaluwarsa':'Menunggu kode dimasukkan')) }}</span>
<label style="padding:12px 0"><input type="checkbox" name="aktif" value="1" @checked($p->aktif)> Aktif</label>
<button class="btn secondary">Simpan</button>
<button class="btn secondary" name="kode_baru" value="1" @if(!$p->menungguAktivasi()) onclick="return confirm('Perangkat yang sekarang terdaftar akan langsung kehilangan akses. Buat kode baru?')" @endif>Buat kode baru</button></form>
@endforeach
<form method="post" action="/panel/pengaturan/perangkat" class="row" style="align-items:end">@csrf
<label style="flex:2 1 180px">Nama perangkat<input name="nama" placeholder="Komputer resepsionis" maxlength="180" required></label>
<button class="btn">Tambah dan buat kode</button></form>
</section>
@endif
@if($bagian==='pos')
<section class="card stack"><h2>Pos jaga</h2><p class="muted">PIN berisi 4–6 digit. Beri PIN yang berbeda untuk tiap pos. Biarkan kosong untuk mempertahankan PIN yang sudah terdaftar. PIN dipakai untuk melapor tanpa akun. QR masuk petugas dicetak di <a href="{{ route('jaga.petugas') }}">daftar petugas security</a>.</p>
@foreach([...$pos,null] as $p)
<form method="post" action="/panel/pengaturan/pos" class="row" style="align-items:end">@csrf
<input type="hidden" name="id" value="{{ $p?->id }}">
<label style="flex:2 1 180px">Nama pos<input name="nama" type="text" placeholder="Pos baru" value="{{ $p?->nama }}" required></label>
<label style="flex:1 1 150px">{{ $p && !$p->pin_hash?'PIN belum diisi':'PIN baru' }}<input type="password" name="pin" inputmode="numeric" pattern="[0-9]{4,6}" autocomplete="new-password" @required(!$p)></label>
<label style="padding:12px 0"><input type="checkbox" name="aktif" value="1" @checked($p?->aktif??true)> Aktif</label>
<button class="btn {{ $p?'secondary':'' }}">{{ $p?'Simpan':'Tambah pos' }}</button></form>
@endforeach
</section>
@endif
@if($bagian==='integrasi')
<section class="card stack" id="integrasi"><h2>Integrasi aplikasi</h2><p class="muted" style="max-width:75ch">TINUTUAN hanya membaca data dari aplikasi lain, tidak mengubahnya. Data yang sudah terhubung diambil otomatis setiap jam. Bila pengambilan gagal, data yang sudah ada tetap dipakai.</p>
@foreach($sambungan as $s)
@php($salah = old('aplikasi') === $s['kode'] ? $errors->first('token') : null)
<article class="sambungan" aria-labelledby="app-{{ $s['kode'] }}">
<div><h3 id="app-{{ $s['kode'] }}">{{ $s['nama'] }}</h3><p class="muted">{{ $s['isi'] }}</p></div>
<div><span class="badge {{ $s['keadaan'] }}">{{ ['belum' => 'Belum terhubung', 'gagal' => 'Gagal diambil', 'terhubung' => 'Terhubung'][$s['keadaan']] }}</span>
<p>@if($s['keadaan'] === 'belum')Tempel token dari {{ $s['nama'] }} untuk menghubungkannya.
@elseif($s['waktu']){{ $s['catatan'] }}<br><span class="muted">{{ $s['waktu'] }}</span>
@else Belum pernah diambil.@endif</p></div>
@if($s['keadaan'] !== 'belum')
<form method="post" action="/panel/pengaturan/integrasi">@csrf<input type="hidden" name="aplikasi" value="{{ $s['kode'] }}"><button class="btn secondary">Ambil sekarang</button></form>
@endif
<details @if($salah) open @endif>
<summary @class(['btn', 'secondary' => $s['keadaan'] !== 'belum'])>{{ $s['keadaan'] === 'belum' ? 'Isi token' : 'Ganti token' }}</summary>
<div class="isi-token">
<ol>
<li>Masuk ke <a href="{{ $s['alamat'] }}" target="_blank" rel="noopener">{{ $s['nama'] }}</a> sebagai admin, lalu buka menu {{ $s['petunjuk']['menu'] }}.</li>
<li>Buat token dengan nama aplikasi TINUTUAN dan centang:<ul>@foreach($s['petunjuk']['izin'] as $izin)<li>{{ $izin }}</li>@endforeach</ul>
@if($s['petunjuk']['batas_ip'])Isi kolom alamat IP dengan <code>{{ config('tinutuan.jaringan') }}</code> supaya token hanya berlaku dari server TINUTUAN.@endif</li>
<li>Salin token yang muncul, lalu tempel di sini. {{ $s['nama'] }} hanya menampilkannya sekali.</li>
</ol>
<div class="stack">
<form method="post" action="/panel/pengaturan/token">@csrf<input type="hidden" name="aplikasi" value="{{ $s['kode'] }}">
<label>Token {{ $s['nama'] }}<input type="password" name="token" autocomplete="off" spellcheck="false" required aria-describedby="ket-{{ $s['kode'] }}" @if($salah) aria-invalid="true" autofocus @endif></label>
<p id="ket-{{ $s['kode'] }}" @class(['muted' => ! $salah, 'salah' => $salah])>{{ $salah ?? 'Disimpan terenkripsi dan tidak ditampilkan lagi.' }}</p>
<button class="btn">Simpan dan hubungkan</button></form>
@if($s['tersimpan'])
<form method="post" action="/panel/pengaturan/putus" class="tersimpan">@csrf<input type="hidden" name="aplikasi" value="{{ $s['kode'] }}">
<small>Token sekarang disimpan {{ $s['tersimpan'] }}.</small>
<button class="btn danger" onclick="return confirm('Hapus token {{ $s['nama'] }}? Data yang sudah diambil tetap ada, tetapi tidak diperbarui lagi.')">Hapus token</button></form>
@endif
</div></div></details>
</article>
@endforeach
</section>
@endif
@if($bagian==='aktivitas')
<section class="card stack"><div class="row" style="justify-content:space-between"><h2>Aktivitas terbaru</h2><a href="{{ route('riwayat') }}">Semua aktivitas dan notifikasi →</a></div><div class="overflow"><table><thead><tr><th>Waktu (WITA)</th><th>Pengguna</th><th>Aktivitas</th></tr></thead>
<tbody>@foreach($aktivitas as $log)<tr><td>{{ \Carbon\Carbon::parse($log->created_at,'UTC')->timezone('Asia/Makassar')->format('d/m/Y H.i') }}</td><td>{{ $log->name ?? 'Sistem' }}</td><td>{{ $log->description }}</td></tr>@endforeach</tbody></table></div></section>
@endif
@endsection
