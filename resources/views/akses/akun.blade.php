@extends('layouts.app')
@section('title','Akun saya')
@push('styles')
<style>
.akun-foto{display:flex;align-items:center;gap:16px}.akun-foto img,.akun-foto span{width:84px;height:84px;border-radius:50%;object-fit:cover;flex:none}.akun-foto span{display:grid;place-items:center;background:#e3f3e8;color:var(--green);font-size:30px;font-weight:800}
.akun-langkah{border-color:#f2d9a0;background:#fff9ec}.akun-langkah ul{margin:0;padding:0;list-style:none;display:grid;gap:8px}.akun-langkah li{display:flex;align-items:center;gap:9px;font-weight:600}.akun-langkah li svg{color:#96690f;flex:none}.akun-langkah li.sudah{color:var(--muted);font-weight:500}.akun-langkah li.sudah svg{color:var(--green)}
.akun-perlu{border-color:#e0b04a}
</style>
@endpush
@section('content')
@php($lengkapi = $belum !== [])
<div><h1>Akun saya</h1><p class="muted">Data akun, foto, kata sandi dan pertanyaan keamanan</p></div>
@if($lengkapi)
<section class="card stack akun-langkah" role="status">
    <div><h2>Lengkapi akun Anda dulu</h2><p>Menu lain terbuka setelah semuanya terisi.</p></div>
    <ul>
    @foreach(['sandi' => 'Ganti kata sandi yang diberikan super admin', 'pertanyaan' => 'Isi pertanyaan keamanan untuk memulihkan kata sandi', 'foto' => 'Unggah foto diri'] as $id => $teks)
    @if($id === 'foto' ? $pengguna->foto_path || in_array('foto', $belum, true) : ! $lewatQr)
    @php($kurang = in_array($id, $belum, true))
    <li @class(['sudah' => ! $kurang])><x-dynamic-component :component="$kurang ? 'heroicon-o-exclamation-circle' : 'heroicon-o-check-circle'" width="21"/>@if($kurang)<a href="#{{ $id }}">{{ $teks }}</a>@else{{ $teks }}, selesai @endif</li>
    @endif
    @endforeach
    </ul>
</section>
@endif
<div class="grid2" style="align-items:start">
<div class="stack">
<section class="card stack">
    <h2>Data akun</h2>
    <div><small>Nama</small><p><strong>{{ $pengguna->name }}</strong></p></div>
    <div><small>Masuk dengan</small><p>{{ $pengguna->username ? $pengguna->username.' atau ' : '' }}{{ $pengguna->email }}</p></div>
    <div><small>Peran</small><p>{{ $pengguna->namaPeran() ?: '—' }}</p></div>
    @if($pengguna->pegawai)
    <div><small>Pegawai</small><p>{{ $pengguna->pegawai->nama }}{{ $pengguna->pegawai->unitKerja ? ' · '.$pengguna->pegawai->unitKerja->nama : '' }}</p></div>
    @endif
    <p class="muted">Hubungi super admin untuk memperbaiki nama, email atau peran.</p>
</section>
<form @class(['card stack', 'akun-perlu' => in_array('foto', $belum, true)]) id="foto" method="post" action="{{ route('akun.foto') }}" enctype="multipart/form-data">@csrf
    <input type="hidden" name="melengkapi" value="{{ (int) $lengkapi }}">
    <h2>Foto diri</h2>
    <div class="akun-foto">@if($pengguna->foto_path)<img src="{{ berkas($pengguna->foto_path) }}" alt="Foto {{ $pengguna->name }}">@else<span aria-hidden="true">{{ mb_strtoupper(mb_substr($pengguna->name, 0, 1)) }}</span>@endif
    <p class="muted">Wajah terlihat jelas. JPG, PNG atau WEBP, maksimal 10 MB.</p></div>
    <label>{{ $pengguna->foto_path ? 'Pilih foto pengganti' : 'Pilih foto' }}<input type="file" name="foto" accept="image/jpeg,image/png,image/webp" required></label>
    <div><button class="btn">Simpan foto</button></div>
</form>
</div>
<div class="stack">
@if($lewatQr)
<section class="card stack"><h2>Cara Anda masuk</h2><p>Pindai QR di pos jaga, lalu tulis nomor HP Anda. Kata sandi tidak diperlukan.</p>
<p class="muted">Nomor HP berganti? Minta kepala keamanan memperbaruinya di daftar petugas.</p></section>
@else
<form @class(['card stack', 'akun-perlu' => in_array('sandi', $belum, true)]) id="sandi" method="post" action="{{ route('akun.sandi') }}">@csrf
    <input type="hidden" name="melengkapi" value="{{ (int) $lengkapi }}">
    <div><h2>Ganti kata sandi</h2><p class="muted">Minimal 10 karakter. Perangkat lain yang memakai akun ini akan diminta masuk kembali.</p></div>
    <input type="email" name="email" value="{{ $pengguna->email }}" autocomplete="username" hidden>
    <label>Kata sandi saat ini<input type="password" name="sandi_lama" required maxlength="128" autocomplete="current-password"></label>
    <label>Kata sandi baru<input type="password" name="sandi_baru" required minlength="10" maxlength="128" autocomplete="new-password"></label>
    <label>Ulangi kata sandi baru<input type="password" name="sandi_baru_confirmation" required minlength="10" maxlength="128" autocomplete="new-password"></label>
    <div><button class="btn">Simpan kata sandi</button></div>
</form>
<form @class(['card stack', 'akun-perlu' => in_array('pertanyaan', $belum, true)]) id="pertanyaan" method="post" action="{{ route('akun.pertanyaan') }}">@csrf
    <input type="hidden" name="melengkapi" value="{{ (int) $lengkapi }}">
    <div><h2>Pertanyaan keamanan</h2><p class="muted">Dipakai saat Anda lupa kata sandi. Pilih jawaban yang tidak mudah ditebak rekan kerja.</p></div>
    <label>Pertanyaan<select name="pertanyaan" required><option value="">Pilih pertanyaan</option>@foreach(\App\Models\User::PERTANYAAN as $id => $teks)<option value="{{ $id }}" @selected(old('pertanyaan', $pengguna->pertanyaan_keamanan) === $id)>{{ $teks }}</option>@endforeach</select></label>
    <label>Jawaban<input name="jawaban" required minlength="3" maxlength="100" autocomplete="off" autocapitalize="off"></label>
    <label>Kata sandi saat ini<input type="password" name="sandi_jawaban" required maxlength="128" autocomplete="current-password"></label>
    <div><button class="btn">Simpan pertanyaan</button></div>
</form>
@endif
</div>
</div>
@endsection
