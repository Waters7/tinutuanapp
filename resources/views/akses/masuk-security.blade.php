@extends('layouts.app')
@section('title','Masuk security')
@section('publik','1')
@push('styles')
<style>
body{background:#14211b}.tn-public>.flash{display:none}
.pos-masuk{min-height:100dvh;display:flex;flex-direction:column;align-items:center;gap:18px;padding:22px 20px 24px;color:#fff}
.pos-masuk>*{width:min(400px,100%)}
.pos-masuk .atas{display:flex;align-items:center;justify-content:space-between;gap:16px}
.pos-masuk .atas .logo{display:block;box-sizing:content-box;height:28px;width:auto;padding:6px 10px;border-radius:10px;background:#fff}
.pos-masuk h1{font-size:32px}.pos-masuk .nama-pos{margin-top:4px;font-size:18px;font-weight:700;color:#f2b33d}
.pos-masuk .teks{margin-top:8px;font-size:15px;color:#d5e2da}
.palang{display:block;height:auto;margin:auto 0 6px;overflow:visible}
.palang .lengan{transform-box:view-box;transform-origin:41px 73px;transition:transform .7s cubic-bezier(.3,.9,.3,1)}
.pos-masuk.terbuka .lengan{transform:rotate(-11deg)}
.pos-masuk form{display:grid;gap:14px}.pos-masuk label{font-size:15px}
.pos-masuk input{color:#14211b}.pos-masuk input:focus-visible,.pos-masuk .btn:focus-visible,.pos-masuk :is(a,summary):focus-visible{outline-color:#f2b33d}
.pos-masuk #no-hp{min-height:60px;margin-top:8px;padding-inline:18px;border-radius:14px;font-size:22px;font-weight:700;font-variant-numeric:tabular-nums;letter-spacing:.02em}
.pos-masuk .btn{min-height:56px;font-size:17px;border-radius:14px;background:#f2b33d;color:#14211b}.pos-masuk .btn:hover{background:#ffc65a}
.pos-masuk .btn.polos{background:transparent;border-color:#5b7466;color:#fff}.pos-masuk .btn.polos:hover{background:#20352b}
.pos-masuk .salah{font-weight:600;color:#ffbcab}.pos-masuk .kabar{font-weight:600;color:#bfe3cc}
.pos-masuk .dipakai{padding:14px 16px;border-radius:14px;background:#20352b;font-size:14px}
.pos-masuk a{color:#f7d48b}
.pos-masuk .bidik{overflow:hidden;border-radius:16px;background:#000;aspect-ratio:1}.pos-masuk video{display:block;width:100%;height:100%;object-fit:cover}
.pos-masuk details{margin-top:auto;border-top:1px solid #33493e;padding-top:14px}.pos-masuk summary{font-weight:650;color:#f7d48b}.pos-masuk details form{padding-top:14px}
.pos-masuk .bawah{display:flex;flex-wrap:wrap;justify-content:space-between;gap:4px 16px;font-size:14px}.pos-masuk .bawah small{color:#a9bbb1}
@media(prefers-reduced-motion:reduce){.palang .lengan{transition:none}}
</style>
@endpush
@section('content')
<main class="pos-masuk" id="pos-masuk">
<header class="atas"><img class="logo" src="/brand/logo.png" alt="Kemenkes Poltekkes Manado">@include('layouts.tanda', ['putih' => true, 'tinggi' => '30px'])</header>
<svg class="palang" viewBox="0 0 400 128" aria-hidden="true">
<defs><pattern id="belang" width="40" height="14" patternUnits="userSpaceOnUse" patternTransform="skewX(-32)"><path fill="#fff" d="M0 0h40v14H0z"/><path fill="#f2b33d" d="M0 0h20v14H0z"/></pattern></defs>
<path d="M0 126h400" stroke="#33493e" stroke-width="2"/><path d="M362 126V82" stroke="#33493e" stroke-width="9"/><rect x="27" y="60" width="28" height="66" rx="5" fill="#33493e"/>
<g class="lengan"><rect x="22" y="66" width="352" height="14" rx="7" fill="url(#belang)"/><circle cx="41" cy="73" r="10" fill="#14211b" stroke="#f2b33d" stroke-width="4"/></g>
</svg>
<div><h1>Masuk security</h1>
@if($pos)<p class="nama-pos">{{ $pos->nama }}</p>
@else<p class="teks">Pindai QR yang ditempel di pos jaga, lalu tulis nomor HP Anda.</p>@endif
@if(session('pesan'))<p class="kabar" role="status">{{ session('pesan') }}</p>@endif
</div>
@if($pos)
@if($masuk)<p class="dipakai">Perangkat ini sedang dipakai {{ $masuk->name }}. <a href="/panel">Lanjut sebagai {{ $masuk->name }}</a>, atau tulis nomor HP petugas lain.</p>@endif
<form method="post" action="{{ route('security.masuk') }}">@csrf
<label>Nomor HP Anda<input id="no-hp" name="no_hp" type="tel" inputmode="tel" autocomplete="tel" required maxlength="20" placeholder="0812 3456 7890" value="{{ old('no_hp') }}" @error('no_hp') aria-invalid="true" aria-describedby="salah-hp" @enderror autofocus></label>
@error('no_hp')<p class="salah" id="salah-hp" role="alert">{{ $message }}</p>@enderror
<button class="btn">Masuk</button>
</form>
@else
@error('no_hp')<p class="salah" role="alert">{{ $message }}</p>@enderror
<div class="stack" id="pemindai" hidden>
<div class="bidik" id="bidik" hidden><video id="kamera" playsinline muted aria-label="Gambar kamera untuk memindai QR"></video></div>
<button type="button" class="btn" id="pindai">Pindai QR pos</button>
<p class="teks" id="petunjuk" role="status"></p>
</div>
@endif
<details @error('email') open @enderror><summary>Masuk dengan kata sandi</summary>
<form method="post" action="{{ route('security.sandi') }}">@csrf
<label>Nama pengguna<input name="email" required maxlength="255" autocomplete="username" autocapitalize="off" spellcheck="false" value="{{ old('email') }}"></label>
<label>Kata sandi<input type="password" name="password" required autocomplete="current-password"></label>
@error('email')<p class="salah" role="alert">{{ $message }}</p>@enderror
<button class="btn polos">Masuk dengan kata sandi</button>
</form>
</details>
<footer class="bawah"><a href="/">Halaman utama</a><a href="{{ route('login') }}">Masuk staf lain</a><small>Versi {{ config('tinutuan.versi') }}</small></footer>
</main>
@endsection
@push('scripts')
@if($pos)
<script>
{
    /* Palang terangkat saat nomor sudah lengkap. */
    const nomor = document.getElementById('no-hp');
    const periksa = () => document.getElementById('pos-masuk').classList.toggle('terbuka', /^(\+?62|0)8\d{8,11}$/.test(nomor.value.replace(/[\s()-]/g, '')));
    nomor.addEventListener('input', periksa);
    periksa();
}
</script>
@else
<script src="/qr-baca.js?v={{ config('tinutuan.versi') }}"></script>
<script>
{
    const el = id => document.getElementById(id), video = el('kamera');
    let sesi = 0;
    const tutup = teks => {
        sesi++;
        video.srcObject?.getTracks().forEach(jalur => jalur.stop());
        video.srcObject = null;
        el('bidik').hidden = true;
        el('pindai').textContent = 'Pindai QR pos';
        el('petunjuk').textContent = teks;
    };
    const jalurPos = isi => {
        try {
            const jalur = new URL(isi).pathname;
            return /^\/security\/pos\/\d+\/[0-9a-f]{32}$/.test(jalur) ? jalur : '';
        } catch {
            return '';
        }
    };
    const buka = async () => {
        const ini = ++sesi;
        el('pindai').textContent = 'Tutup kamera';
        el('petunjuk').textContent = 'Menunggu izin kamera…';
        try {
            const aliran = await navigator.mediaDevices.getUserMedia({audio: false, video: {facingMode: {ideal: 'environment'}, width: {ideal: 1280}}});
            if (ini !== sesi) return aliran.getTracks().forEach(jalur => jalur.stop());
            video.srcObject = aliran;
            el('bidik').hidden = false;
            await video.play();
            el('petunjuk').textContent = 'Arahkan kamera ke QR pos jaga.';
            while (ini === sesi) {
                const isi = await bacaQr(video);
                if (ini !== sesi) return;
                if (isi && jalurPos(isi)) {
                    tutup('QR terbaca.');
                    location.href = jalurPos(isi);
                    return;
                }
                if (isi) el('petunjuk').textContent = 'Ini bukan QR pos jaga.';
                await new Promise(lanjut => setTimeout(lanjut, 150));
            }
        } catch (galat) {
            if (ini === sesi) tutup(galat?.name === 'NotAllowedError' ? 'Izin kamera ditolak. Izinkan kamera di pengaturan situs, atau pindai dengan aplikasi kamera HP.' : 'Kamera tidak dapat dibuka. Pindai dengan aplikasi kamera HP Anda.');
        }
    };
    el('pemindai').hidden = !(window.isSecureContext && navigator.mediaDevices?.getUserMedia);
    el('pindai').onclick = () => el('pindai').textContent === 'Tutup kamera' ? tutup('') : buka();
    document.addEventListener('visibilitychange', () => { if (document.hidden && video.srcObject) tutup(''); });
}
</script>
@endif
@endpush
