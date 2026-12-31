<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>QR masuk security</title>
<style>@page{margin:0}body{margin:0;font-family:DejaVu Sans,sans-serif;color:#14211b;text-align:center}.lembar{page-break-after:always}.lembar.akhir{page-break-after:auto}.belang{width:100%;border-collapse:collapse}.belang td{height:28px;padding:0}.isi{padding:46px 56px 0}h1{font-size:46px;line-height:1.1;margin:0 0 8px}.pos{font-size:28px;font-weight:bold;color:#1f6b4a;margin:0 0 24px}.qr{width:430px;height:430px}.langkah{width:520px;margin:24px auto 0;text-align:left;font-size:19px;line-height:1.45}.langkah td{padding:6px 0;vertical-align:top}.langkah td:first-child{width:38px;font-weight:bold;color:#1f6b4a}.ket{font-size:13px;color:#55655d;margin-top:26px}</style></head><body>
@foreach($semuaPos as $pos)
<div class="lembar {{ $loop->last ? 'akhir' : '' }}">
<table class="belang"><tr>@for($i = 0; $i < 22; $i++)<td style="background:{{ $i % 2 ? '#14211b' : '#f2b33d' }}"></td>@endfor</tr></table>
<div class="isi"><h1>Masuk security</h1><p class="pos">{{ $pos->nama }}</p>
<img class="qr" src="{{ kode_qr_png($pos->tautanQr(), 14) }}" alt="">
<table class="langkah"><tr><td>1</td><td>Buka kamera HP dan arahkan ke QR ini</td></tr><tr><td>2</td><td>Tulis nomor HP Anda yang terdaftar</td></tr><tr><td>3</td><td>Dasbor security terbuka</td></tr></table>
<p class="ket">Tempel di dalam pos. Jangan difoto atau dibagikan, karena QR ini adalah kunci masuk petugas.</p></div>
</div>
@endforeach
</body></html>
