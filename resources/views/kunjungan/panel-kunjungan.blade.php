@extends('layouts.app')
@section('title','Kunjungan')
@section('content')
<h1>Daftar kunjungan</h1>
<div class="row">
    <form class="row"><input style="width:auto" type="search" name="cari" placeholder="Nama, NIM atau kode" value="{{ request('cari') }}"><button class="btn secondary">Cari</button></form>
    @if($vip)<a class="btn" href="/panel/kunjungan/vip">Catat tamu VIP</a>@endif
    <a class="btn secondary" href="/kiosk">Buka kiosk</a>
</div>
<div class="card" style="overflow:auto">
    <table>
        <thead><tr><th>Kode</th><th>Pengunjung</th><th>Keperluan</th><th>Tujuan</th><th>Masuk · WITA</th><th>Keluar</th></tr></thead>
        <tbody>
        @forelse($data as $k)
        <tr>
            <td>{{ $k->kode }} @if($k->is_vip)<span class="badge">VIP</span>@endif</td>
            <td><strong>{{ $k->nama }}</strong><br><span class="muted">{{ ucfirst($k->kategori) }} {{ $k->nim }}</span>
                @if($k->foto_path && $vip)<a href="{{ berkas($k->foto_path) }}" target="_blank">Lihat foto</a>@endif
            </td>
            <td>{{ $k->keperluan }}</td>
            <td>{{ $k->tujuan??'—' }}</td>
            <td>{{ \App\Domain\Kunjungan\Layanan::waktu($k->waktu_masuk,'d M Y H.i') }}</td>
            <td>{{ \App\Domain\Kunjungan\Layanan::waktu($k->waktu_keluar) }}</td>
        </tr>
        @empty
        <tr><td colspan="6">Belum ada kunjungan.</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $data->links() }}
</div>
@endsection
