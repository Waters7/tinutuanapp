@extends('layouts.app')
@section('title','Masuk staf')
@section('publik','1')
@push('styles')
<style>
.tn-public{position:relative}.tn-public>.flash{position:absolute;z-index:2;top:24px;right:24px;margin:0;max-width:min(400px,calc(100% - 48px))}
.masuk{min-height:100dvh;display:grid;grid-template-columns:minmax(0,1.15fr) minmax(400px,1fr);background:#fff}
.masuk .hias{background:#f7c54f;position:relative;min-height:0;overflow:hidden}
.masuk .hias p{position:absolute;left:clamp(24px,4vw,56px);right:24px;bottom:clamp(24px,5vh,48px);font-size:clamp(20px,2vw,28px);font-weight:800;line-height:1.2;letter-spacing:-.02em;max-width:16ch}
.masuk .mangkuk{position:absolute;inset:4% 0 20%}
.masuk canvas{position:absolute;inset:0;width:100%;height:100%;display:block}
.masuk form{align-self:center;justify-self:center;width:min(420px,100%);padding:32px 28px;display:grid;gap:18px}
.masuk .tanda-dua{display:flex;align-items:center;gap:16px;margin-bottom:10px}
.masuk .tanda-dua>img{height:34px;width:auto}
.masuk .tanda-dua>span{border-left:1px solid #dae2dd;padding-left:16px}
.masuk h1{font-size:30px}
.masuk .btn{min-height:52px;font-size:16px;margin-top:4px}
.masuk form>a{justify-self:center;padding:8px}
@media(max-width:800px){
.masuk{grid-template-columns:1fr;grid-template-rows:210px 1fr}
.masuk .hias p{display:none}.masuk .mangkuk{inset:0}
.masuk form{align-self:start;padding:24px 20px;gap:16px}.masuk .tanda-dua{margin-bottom:2px}.masuk h1{font-size:25px}
}
</style>
@endpush
@section('content')
<main class="masuk">
<div class="hias"><div class="mangkuk" id="mangkuk" hidden><canvas aria-hidden="true"></canvas></div><p>Macam-macam urusan dapat kami tangani</p></div>
<form method="post" action="/login">@csrf
<div class="tanda-dua"><img src="/brand/logo.png" alt="Kemenkes Poltekkes Manado"><span>@include('layouts.tanda', ['tinggi' => '32px'])</span></div>
<h1>Masuk sebagai staf</h1>
<label data-bahan="daun">Alamat email<input type="email" required name="email" value="{{ old('email') }}" autocomplete="username" placeholder="nama@kampus.ac.id"></label>
<label data-bahan="labu">Kata sandi<input type="password" name="password" required autocomplete="current-password" placeholder="Masukkan kata sandi"></label>
<button class="btn" data-bahan="jagung">Masuk ke dasbor</button>
@if(\App\Http\Controllers\AksesController::bolehMasukLokal(request()))
<button class="btn secondary" formaction="{{ route('login.lokal') }}" formnovalidate>Masuk sebagai super admin (hanya di komputer ini)</button>
@endif
<a href="/">Kembali ke layanan</a>
</form></main>
<script src="/mangkuk-3d.js" defer></script>
@endsection
