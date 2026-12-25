@extends('layouts.app')
@section('title','Akun saya')
@section('content')
<div><h1>Akun saya</h1><p class="muted">Data akun dan kata sandi untuk masuk ke TINUTUAN</p></div>
<div class="grid2" style="align-items:start">
<section class="card stack">
    <h2>Data akun</h2>
    <div><small>Nama</small><p><strong>{{ $pengguna->name }}</strong></p></div>
    <div><small>Email</small><p>{{ $pengguna->email }}</p></div>
    <div><small>Peran</small><p>{{ ucfirst(str_replace('_',' ',$pengguna->getRoleNames()->implode(', '))) ?: '—' }}</p></div>
    @if($pengguna->pegawai)
    <div><small>Pegawai</small><p>{{ $pengguna->pegawai->nama }}{{ $pengguna->pegawai->unitKerja ? ' · '.$pengguna->pegawai->unitKerja->nama : '' }}</p></div>
    @endif
    <p class="muted">Hubungi super admin untuk memperbaiki nama, email atau peran.</p>
</section>
<form class="card stack" method="post" action="{{ route('akun.sandi') }}">@csrf
    <div><h2>Ganti kata sandi</h2><p class="muted">Minimal 10 karakter. Perangkat lain yang memakai akun ini akan diminta masuk kembali.</p></div>
    <input type="email" name="email" value="{{ $pengguna->email }}" autocomplete="username" hidden>
    <label>Kata sandi saat ini<input type="password" name="sandi_lama" required maxlength="128" autocomplete="current-password"></label>
    <label>Kata sandi baru<input type="password" name="sandi_baru" required minlength="10" maxlength="128" autocomplete="new-password"></label>
    <label>Ulangi kata sandi baru<input type="password" name="sandi_baru_confirmation" required minlength="10" maxlength="128" autocomplete="new-password"></label>
    <div><button class="btn">Simpan kata sandi</button></div>
</form>
</div>
@endsection
