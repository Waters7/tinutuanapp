@extends('layouts.app')
@section('title','Masuk staf')
@section('publik','1')
@section('content')
<main class="tn-access"><div class="tn-mid">
<form method="post" action="/login" class="card">@csrf
<img src="/brand/logo.png" alt="Kemenkes Poltekkes Manado">
<div><h1>TINUTUAN</h1><p class="muted">Macam-macam urusan dapat kami tangani</p></div>
<h2>Masuk sebagai staf</h2>
<label>Alamat email<input type="email" required name="email" value="{{ old('email') }}" autocomplete="username" placeholder="nama@kampus.ac.id"></label>
<label>Kata sandi<input type="password" name="password" required autocomplete="current-password" placeholder="Masukkan kata sandi"></label>
<button class="btn">Masuk ke dasbor <x-heroicon-o-arrow-right width="18"/></button>
<a href="/">Kembali ke layanan</a>
</form></div></main>
@endsection
