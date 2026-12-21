@extends('layouts.app')
@section('title','Aktivasi perangkat')
@section('publik','1')
@section('content')
<main class="tn-access"><div class="tn-mid">
<form method="post" action="/perangkat/{{ $jenis }}" class="card">@csrf
<img src="/brand/logo.png" alt="Kemenkes Poltekkes Manado">
<div class="stack"><h1>Aktivasi {{ $jenis }}</h1><p class="muted">Gunakan token {{ $jenis }} yang dibuat oleh administrator di menu Pengaturan.</p></div>
<label>Token perangkat<input type="password" required name="token" autocomplete="off"></label>
<button class="btn">Aktifkan perangkat</button>
<a href="/">Kembali ke layanan</a>
</form></div></main>
@endsection
