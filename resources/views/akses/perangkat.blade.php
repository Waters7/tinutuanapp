@extends('layouts.app')
@section('title','Buku tamu')
@section('publik','1')
@section('content')
<main class="tn-access"><div class="tn-mid">
<div class="card stack">
<img src="/brand/logo.png" alt="Kemenkes Poltekkes Manado">
<div class="stack"><h1>Buku tamu ada di resepsionis</h1><p class="muted">Pendaftaran kunjungan dan pengambilan nomor antrian dilakukan di perangkat resepsionis. Silakan datang ke meja resepsionis, atau booking jadwal kedatangan dari sini.</p></div>
<a class="btn" href="/booking">Booking kedatangan</a>
<a href="/">Kembali ke layanan</a>
<details @if($errors->has('kode')) open @endif><summary>Petugas: daftarkan perangkat ini</summary>
<form method="post" action="{{ route('perangkat.aktifkan') }}" class="stack" style="margin-top:14px">@csrf
<label>Kode aktivasi<input name="kode" required maxlength="20" autocomplete="off" autocapitalize="characters" placeholder="Contoh ABCD-2345"></label>
<p class="muted">Kode dibuat super admin di menu Pengaturan dan hanya berlaku untuk satu perangkat.</p>
<button class="btn">Daftarkan perangkat</button>
</form></details>
</div></div></main>
@endsection
