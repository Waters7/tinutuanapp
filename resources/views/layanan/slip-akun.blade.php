<!doctype html>
<html lang="id"><head><meta charset="utf-8"><title>Slip akun security</title>
<style>@page{margin:28px 30px}body{font:11px/1.45 DejaVu Sans,sans-serif;color:#1f2824;margin:0}table{width:100%;border-collapse:collapse}.lembar td.slip{width:50%;border:1px dashed #7d8f84;padding:12px 14px;vertical-align:top}.lembar tr{page-break-inside:avoid}h1{font-size:13px;margin:0 0 2px}.kampus{color:#55655d;margin-bottom:7px}.isi td{padding:1px 0;vertical-align:top}.isi td:first-child{color:#55655d;width:94px}.isi b{font-size:13px}.qr{width:74px;text-align:right}.ket{font-size:9px;color:#55655d;margin-top:7px}</style></head><body>
@php($qr = kode_qr_png(route('security')))
<table class="lembar">
@foreach(array_chunk($slip, 2) as $sebaris)
<tr>@foreach($sebaris as $s)<td class="slip"><table><tr><td><h1>{{ $s['nama'] }}</h1><div class="kampus">Security {{ $s['pos'] }}</div>
<table class="isi"><tr><td>Nama pengguna</td><td><b>{{ $s['akun'] }}</b></td></tr><tr><td>Kata sandi awal</td><td><b>{{ $s['sandi'] }}</b></td></tr></table></td>
<td class="qr"><img src="{{ $qr }}" width="70" height="70" alt=""></td></tr></table>
<div class="ket">Buka {{ preg_replace('~^https?://~', '', route('security')) }} atau pindai QR, lalu pilih Masuk dengan kata sandi. Saat pertama masuk, ganti kata sandi, isi pertanyaan keamanan dan unggah foto. Jangan bagikan slip ini.</div></td>@endforeach
@if(count($sebaris) === 1)<td></td>@endif</tr>
@endforeach
</table>
</body></html>
