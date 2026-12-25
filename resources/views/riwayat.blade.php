@extends('layouts.app')
@section('title','Riwayat aktivitas')
@push('styles')
<style>
.hist-filter{display:flex;gap:14px;align-items:end;flex-wrap:wrap}
.hist-filter label{flex:1 1 135px;min-width:0}.hist-filter label:first-of-type{flex:2 1 200px}
.hist-filter input,.hist-filter select{height:46px;min-width:0}
.hist-list{padding:0;overflow:hidden}.hist-head{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:19px 22px}
.hist-list td{overflow-wrap:anywhere}.hist-list .buruk{color:#8d270c;background:#feeee8}
.hist-list .netral{color:#774d0a;background:#fef5df}.hist-list .kosong{padding:36px 20px;text-align:center;color:var(--muted)}
@media(max-width:700px){
.hist-filter label:first-of-type{flex-basis:100%}
.hist-filter label{flex-basis:calc(50% - 8px)}.hist-filter input,.hist-filter select{padding:8px;font-size:14px}
.hist-list thead{position:absolute;clip-path:inset(50%);width:1px;height:1px;overflow:hidden}
.hist-list table,.hist-list tbody,.hist-list tr{display:block}.hist-list tr{padding:12px 18px;border-top:1px solid var(--line)}
.hist-list td{display:flex;justify-content:space-between;align-items:center;gap:12px;text-align:right;padding:5px 0;border:0;white-space:normal}
.hist-list td[data-label]::before{content:attr(data-label);font-weight:500;color:var(--muted);flex-shrink:0}
.hist-list td:first-child{font-weight:700}.hist-list .kosong{display:block}
}
</style>
@endpush
@section('content')
@php($pesan = $tab === 'notifikasi')
<header>
    <h1>Riwayat aktivitas</h1>
    <p class="muted">Telusuri perubahan layanan dan pemberitahuan berdasarkan waktu WITA.</p>
</header>
<nav class="row" aria-label="Jenis riwayat">
    @foreach(['aktivitas'=>'Aktivitas', 'notifikasi'=>'Notifikasi'] as $jenis=>$label)
        <a @class(['btn','secondary'=>$jenis!==$tab]) @if($jenis===$tab) aria-current="page" @endif
           href="{{ route('riwayat', ['tab'=>$jenis] + array_intersect_key($filter, array_flip(['mulai','sampai']))) }}">{{ $label }}</a>
    @endforeach
</nav>
<form action="{{ route('riwayat') }}" method="get" class="card stack">
    <input type="hidden" name="tab" value="{{ $tab }}">
    <div class="hist-filter">
        <label>{{ $pesan ? 'Layanan atau ID data' : 'Aktivitas atau nama staf' }}
            <input type="search" name="cari" maxlength="80" value="{{ $filter['cari'] ?? '' }}" placeholder="{{ $pesan ? 'Contoh, paket' : 'Contoh, login' }}">
        </label>
        <label>Dari tanggal<input type="date" name="mulai" value="{{ $filter['mulai'] ?? '' }}"></label>
        <label>Sampai tanggal<input type="date" name="sampai" value="{{ $filter['sampai'] ?? '' }}"></label>
        @if($pesan)
            @foreach(['kanal'=>$kanal,'status'=>$status] as $nama=>$pilihan)
                <label>{{ ucfirst($nama) }}
                    <select name="{{ $nama }}">
                        <option value="">Semua</option>
                        @foreach($pilihan as $nilai=>$judul)
                            <option value="{{ $nilai }}" @selected(($filter[$nama]??null)===$nilai)>{{ $judul }}</option>
                        @endforeach
                    </select>
                </label>
            @endforeach
        @endif
        <div class="row">
            <button class="btn"><x-heroicon-o-funnel width="17"/>Terapkan</button>
            <a href="{{ route('riwayat',['tab'=>$tab]) }}">Reset</a>
        </div>
    </div>
    @if($pesan)
        <p class="muted">Tujuan disamarkan. WhatsApp mencatat saat tautan dibuka. Pengiriman dan penerimaan pesan tidak dapat dipastikan.</p>
    @endif
</form>
<section class="card hist-list">
    <div class="hist-head"><h2>{{ $pesan ? 'Riwayat notifikasi' : 'Aktivitas sistem' }}</h2><span class="badge">{{ number_format($daftar->total(),0,',','.') }} catatan</span></div>
    <div class="overflow">
    <table>
        <thead><tr>
            <th>Waktu · WITA</th>
            @if($pesan)
                <th>Kanal</th><th>Layanan</th><th>Tujuan</th><th>Status</th>
            @else
                <th>Pelaku</th><th>Aktivitas</th><th>Rincian</th>
            @endif
        </tr></thead>
        <tbody>
        @forelse($daftar as $baris)
            <tr>
                <td>{{ \App\Domain\Kunjungan\Layanan::waktu($baris['waktu'], 'j M Y · H.i.s') }}</td>
                @if($pesan)
                    <td data-label="Kanal">{{ $baris['kanal'] }}</td>
                    <td data-label="Layanan">{{ $baris['layanan'] }}</td>
                    <td data-label="Tujuan">{{ $baris['tujuan'] }}</td>
                    <td data-label="Status"><span @class(['badge','buruk'=>in_array($baris['status'],['gagal','batal']),'netral'=>in_array($baris['status'],['menunggu','simulasi'])])>{{ $status[$baris['status']] ?? 'Tidak diketahui' }}</span></td>
                @else
                    <td data-label="Pelaku">{{ $baris['pelaku'] }}</td>
                    <td data-label="Aktivitas">{{ $baris['aktivitas'] }}</td>
                    <td data-label="Rincian">{{ $baris['rincian'] }}</td>
                @endif
            </tr>
        @empty
            <tr><td class="kosong" colspan="{{ $pesan ? 5 : 4 }}">Tidak ada catatan yang sesuai dengan filter.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</section>
{{ $daftar->links() }}
@endsection
