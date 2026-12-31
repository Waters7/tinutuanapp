<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title') · TINUTUAN</title>
    <link rel="icon" href="/brand/tinutuan-ikon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/kunjungan.css?v={{ config('tinutuan.versi') }}">
    @stack('styles')
</head>
<body>
    @include('kunjungan.bilah-kembali')
    @if ($errors->any())<div role="alert" class="error">{{ $errors->first() }}</div>@endif
    @if (session('pesan'))<div role="status" class="pill">{{ session('pesan') }}</div>@endif
    @yield('content')
    @stack('scripts')
    @if(request()->is('kiosk/*') || (request()->is('antrian/cek') && session('mode_kiosk')))
    @include('kunjungan.batas-waktu')
    @endif
</body>
</html>
