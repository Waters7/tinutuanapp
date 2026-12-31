@extends('kunjungan.base')
@section('title','Survei layanan')
@section('content')
<div class="mobile">
    <header class="row between"><img class="logo" src="/brand/logo.png" alt="Kemenkes Poltekkes Manado"><span class="brand">@include('layouts.tanda')</span></header>
    <main class="stack">
        @if(session('survei_terkirim'))
        <h1>Terima kasih atas penilaian Anda</h1>
        <p>Penilaian Anda membantu kami memperbaiki layanan.</p>
        <a class="btn" href="{{ session('mode_kiosk') ? '/kiosk' : '/' }}">Selesai</a>
        <a class="btn secondary" href="{{ route('survei') }}">Isi untuk nomor lain</a>
        @else
        <div><h1>Bagaimana layanan kami?</h1><p>Isi setelah Anda selesai dilayani hari ini.</p></div>
        <form action="{{ route('survei.kirim') }}" method="post" class="stack">@csrf
            <label>Nomor antrian<input name="nomor" required maxlength="20" autocomplete="off" autocapitalize="characters" placeholder="L-001" value="{{ old('nomor') }}" style="font-size:24px;font-weight:800;text-transform:uppercase"></label>
            <p class="tiny" style="margin-top:-8px">Menemui orang atau unit? Tulis kode kunjungan Anda, misalnya KJ-{{ now('Asia/Makassar')->format('ymd') }}-001.</p>
            @include('kunjungan.form-survei')
        </form>
        @endif
    </main>
</div>
@endsection
