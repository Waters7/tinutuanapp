<!doctype html>
<html lang="{{ $bahasa ?? 'id' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#1F6B4A">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title','Layanan Terpadu') · TINUTUAN</title>
<link rel="icon" href="/brand/tinutuan-ikon.svg" type="image/svg+xml">
<link rel="preload" href="/brand/jakarta.woff2" as="font" type="font/woff2" crossorigin>
<link href="/app.css?v={{ config('tinutuan.versi') }}" rel="stylesheet">
@if(is_file(public_path('build/manifest.json'))) @vite('resources/css/app.css') @endif
@stack('styles')
</head>
<body>
@if(trim($__env->yieldContent('publik')) || !auth()->check())
<div class="tn-public">
@include('kunjungan.bilah-kembali')
@include('layouts.flash')
@yield('content')
</div>
@else
<div class="tn-shell">
<header class="tn-top"><a href="/">@include('layouts.tanda', ['putih' => true])</a><button type="button" aria-label="Buka menu" aria-controls="navigasi" aria-expanded="false" id="tombolMenu"><x-heroicon-o-bars-3 width="26"/></button></header>
<nav class="tn-nav" id="navigasi" aria-label="Menu utama">
<a href="/" class="tn-logo"><img src="/brand/logo.png" alt="Kemenkes Poltekkes Manado"></a>
<span class="tn-name">@include('layouts.tanda', ['putih' => true])</span>
@php($lencana = $lencana ?? app(\App\Domain\Laporan\RingkasanPanel::class)->lencana(auth()->user()))
<div class="tn-links">
@php($kelola = auth()->user()->can('kelola booking'))
@php($sendiri = auth()->user()->halamanSendiri())
@foreach(collect(config('menu'))->reject(fn (array $m): bool => $m[0] === $sendiri)->filter(fn (array $m): bool => ! $m[3] || auth()->user()->can($m[3]) || ($m[0] === '/panel/booking' && auth()->user()->can('lihat booking sendiri')))->groupBy(4) as $kelompok => $isi)
<div class="tn-group" @if($kelompok) role="group" aria-label="{{ $kelompok }}" @endif>
@if($kelompok)<span class="tn-grouplabel" aria-hidden="true">{{ $kelompok }}</span>@endif
@foreach($isi as [$url,$label,$ikon])
@php($aktif = request()->is(ltrim($url,'/')) || ($url !== '/' && $url !== '/panel' && request()->is(ltrim($url,'/').'/*')))
<a href="{{ $url }}" @class(['tn-link','current'=>$aktif]) @if($aktif) aria-current="page" @endif><x-dynamic-component :component="'heroicon-o-'.$ikon" width="18"/> {{ match (true) {
    $url === '/panel/booking' && ! $kelola => 'Janji temu saya',
    $url === '/panel' && $sendiri === '/panel/informasi' => 'Pusat informasi',
    default => $label,
} }}
@if(!empty($lencana[$url]))<span class="tn-count">{{ $lencana[$url] }}</span>@endif
</a>
@endforeach
</div>
@endforeach
</div>
<div class="tn-foot"><form method="post" action="/keluar">@csrf
<a href="{{ route('akun') }}" title="Akun dan kata sandi" @if(request()->routeIs('akun')) aria-current="page" @endif>@if(auth()->user()->foto_path)<img src="{{ berkas(auth()->user()->foto_path) }}" alt="" style="flex:none;width:36px;height:36px;border-radius:50%;object-fit:cover">@endif<span><strong>{{ auth()->user()->name }}</strong><small>{{ auth()->user()->namaPeran() }}</small><small>Akun saya</small></span></a>
<button title="Keluar" aria-label="Keluar"><x-heroicon-o-arrow-right-on-rectangle width="20"/></button></form></div>
</nav>
<main class="tn-main">
@include('layouts.flash')
@yield('content')
</main>
</div>
<script>
const tnNav=document.getElementById('navigasi'), tnBtn=document.getElementById('tombolMenu');
function tnActiveLink() {
    const current = tnNav.querySelector('[aria-current="page"]');
    if (current) current.scrollIntoView({block:'nearest'});
}
function tnMenu(show){
    tnNav.classList.toggle('open',show);
    tnBtn.setAttribute('aria-expanded',show);
    if (show) tnActiveLink();
}
tnActiveLink();
document.addEventListener('click',e=>{if(tnBtn.contains(e.target))tnMenu(!tnNav.classList.contains('open'));else if(!tnNav.contains(e.target))tnMenu(false)});
document.addEventListener('keydown',e=>{if(e.key==='Escape')tnMenu(false)});
</script>
@endif
@stack('scripts')
</body></html>
