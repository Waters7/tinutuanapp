{{-- Jalan kembali: dari buku tamu ke halaman petugas yang sedang masuk, dan dari halaman publik lain ke buku tamu. --}}
@php($kembali = match (true) {
    request()->is('kiosk') => auth()->check() ? [route('panel'), auth()->user()->halamanSendiri() === '/panel/informasi' ? 'Pusat informasi' : 'dasbor'] : null,
    session('mode_kiosk') && ! request()->is('/', 'kiosk/*', 'antrian/cek', 'display', 'panel/*') && ! request()->boolean('kiosk') => ['/kiosk', 'buku tamu'],
    default => null,
})
@if($kembali)
<style>.bilah-kembali{position:sticky;top:0;z-index:30;display:flex;align-items:center;gap:9px;min-height:56px;padding:0 clamp(16px,3vw,40px);background:#17523c;color:#fff;font-size:16px;font-weight:700;text-decoration:none}.bilah-kembali:focus-visible{outline:3px solid #f2b33d;outline-offset:-5px}@media print{.bilah-kembali{display:none}}</style>
<a class="bilah-kembali" href="{{ $kembali[0] }}"><span aria-hidden="true">←</span>Kembali ke {{ $kembali[1] }}</a>
@endif
