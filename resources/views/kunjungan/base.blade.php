<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="referrer" content="no-referrer">
    <title>@yield('title') · TINUTUAN</title>
    <link rel="stylesheet" href="/kunjungan.css">
    @stack('styles')
</head>
<body>
    @if ($errors->any())<div role="alert" class="error">{{ $errors->first() }}</div>@endif
    @if (session('pesan'))<div role="status" class="pill">{{ session('pesan') }}</div>@endif
    @yield('content')
    @stack('scripts')
    @if(request()->is('kiosk/*') || (request()->is('antrian/cek') && session('mode_kiosk')))
    <style>.btn{min-height:64px}</style>
    <script>
    let timer;
    function resetIdle(){clearTimeout(timer);timer=setTimeout(()=>location.replace('/kiosk'),60000)}
    for(const e of ['keydown','pointerdown','input','scroll']) document.addEventListener(e,resetIdle);
    resetIdle();
    </script>
    @endif
</body>
</html>
