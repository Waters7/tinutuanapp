@extends('layouts.app')
@section('title','Lupa kata sandi')
@section('publik','1')
@section('content')
@include('layanan.gaya')
<div class="lt"><section class="hp">
<header class="tiket"><div class="between"><a href="{{ route('login') }}" aria-label="Kembali ke halaman masuk"><x-heroicon-o-arrow-left width="24"/></a><b>@include('layouts.tanda')</b></div>
<h1>Lupa kata sandi</h1><span>{{ $pertanyaan ? 'Jawab pertanyaan keamanan, lalu buat kata sandi baru.' : 'Masukkan akun Anda untuk melihat pertanyaan keamanannya.' }}</span></header>
<div class="flow">
@if($pertanyaan)
<form class="card flow" method="post" action="{{ route('sandi.ganti') }}">@csrf
<p><small>Akun {{ session('pulihkan') }}</small></p>
<label>{{ $pertanyaan }}<input name="jawaban" required maxlength="100" autocomplete="off" autocapitalize="off" autofocus></label>
<label>Kata sandi baru<input type="password" name="sandi_baru" required minlength="10" maxlength="128" autocomplete="new-password"></label>
<label>Ulangi kata sandi baru<input type="password" name="sandi_baru_confirmation" required minlength="10" maxlength="128" autocomplete="new-password"></label>
<button class="btn">Simpan kata sandi baru</button>
<small>Minimal 10 karakter. Huruf besar dan kecil pada jawaban tidak dibedakan.</small>
</form>
<form method="post" action="{{ route('sandi.batal') }}">@csrf<button class="btn secondary">Pakai akun lain</button></form>
@else
<form class="card flow" method="post" action="{{ route('sandi.akun') }}">@csrf
<label>Nama pengguna atau email<input name="akun" required maxlength="255" autocomplete="username" autocapitalize="off" autofocus></label>
<button class="btn">Lanjutkan</button>
<small>Belum pernah mengisi pertanyaan keamanan? Minta super admin mengganti kata sandi Anda.</small>
</form>
@endif
</div></section></div>
@endsection
