@extends('layouts.app')
@section('title','Masuk staf')
@section('publik','1')
@push('styles')
<style>
.tn-public{position:relative}
.tn-public>.flash{position:absolute;z-index:3;top:20px;left:50%;transform:translateX(-50%);margin:0;width:min(420px,calc(100% - 32px))}
.masuk{min-height:100dvh;display:grid;place-items:center;padding:84px 16px;background:#1f6b4a;overflow:hidden}
.masuk .bingkai{position:relative;width:min(420px,100%)}
.masuk .riak{position:absolute;inset:0;border:1.5px solid #f7c54f;border-radius:24px;opacity:0;pointer-events:none;animation:riak 12s linear infinite}
.masuk .riak:nth-child(2){animation-delay:-4s}.masuk .riak:nth-child(3){animation-delay:-8s}
@keyframes riak{0%{inset:0;border-radius:24px;opacity:0}12%{opacity:.85}100%{inset:-190px;border-radius:190px;opacity:0}}
.masuk form{position:relative;background:#fff;border-radius:24px;padding:32px 30px 24px;display:grid;gap:18px}
.masuk .tanda-dua{display:flex;align-items:center;gap:14px;margin-bottom:6px}
.masuk .tanda-dua>img{height:32px;width:auto}
.masuk .tanda-dua>span{border-left:1px solid #dae2dd;padding-left:14px}
.masuk h1{font-size:26px}
.masuk .btn{min-height:52px;font-size:16px;margin-top:4px}
.masuk .btn.secondary{margin-top:-6px;font-size:14px}
.masuk .tautan{display:flex;flex-wrap:wrap;justify-content:space-between;gap:0 16px}.masuk .tautan a{padding:8px 0}
.masuk .versi{text-align:center;margin-top:-8px}
@media(max-width:480px){.masuk form{padding:26px 20px 18px}.masuk .tanda-dua>img{height:28px}}
@media(prefers-reduced-motion:reduce){
.masuk .riak{animation:none;opacity:.4;inset:-28px;border-radius:52px}
.masuk .riak:nth-child(2){opacity:.22;inset:-64px;border-radius:88px}.masuk .riak:nth-child(3){opacity:.1;inset:-108px;border-radius:132px}
}
</style>
@endpush
@section('content')
<main class="masuk"><div class="bingkai">
<i class="riak"></i><i class="riak"></i><i class="riak"></i>
<form method="post" action="/login">@csrf
<div class="tanda-dua"><img src="/brand/logo.png" alt="Kemenkes Poltekkes Manado"><span>@include('layouts.tanda', ['tinggi' => '30px'])</span></div>
<h1>Masuk sebagai staf</h1>
<label>Nama pengguna atau email<input required name="email" maxlength="255" value="{{ old('email') }}" autocomplete="username" autocapitalize="off" spellcheck="false"></label>
<label>Kata sandi<input type="password" name="password" required autocomplete="current-password" placeholder="Masukkan kata sandi"></label>
<button class="btn">Masuk ke dasbor</button>
@if(\App\Http\Controllers\AksesController::bolehMasukLokal(request()))
<button class="btn secondary" formaction="{{ route('login.lokal') }}" formnovalidate title="Hanya muncul di komputer ini">Masuk sebagai super admin</button>
@endif
<div class="tautan"><a href="{{ route('security') }}">Petugas security</a><a href="{{ route('sandi.lupa') }}">Lupa kata sandi</a><a href="/">Kembali ke layanan</a></div>
<small class="versi">Versi {{ config('tinutuan.versi') }}</small>
</form></div></main>
@endsection
