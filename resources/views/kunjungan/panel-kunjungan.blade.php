@extends('layouts.app')
@section('title','Kunjungan')
@section('content')
<h1>Daftar kunjungan</h1>
<div class="row">
    <form class="row"><input style="width:auto" type="search" name="cari" placeholder="Nama, NIM atau kode" maxlength="100" aria-label="Cari kunjungan" value="{{ request('cari') }}">
        <select style="width:auto" name="status" aria-label="Status kunjungan">
            <option value="">Semua kunjungan</option>
            <option value="berkunjung" @selected(request('status')==='berkunjung')>Masih berkunjung hari ini ({{ $berkunjung }})</option>
        </select>
        <input style="width:auto" type="date" name="tanggal" aria-label="Tanggal kunjungan" value="{{ request('tanggal') }}">
        <button class="btn secondary">Cari</button>
        @if(request()->anyFilled(['cari','status','tanggal']))<a href="{{ route('kunjungan.panel') }}">Atur ulang</a>@endif</form>
    @if($vip)<a class="btn" href="/panel/kunjungan/vip">Catat tamu VIP</a>@endif
    @include('layouts.unduh')
    <a class="btn secondary" href="{{ route('survei.poster') }}"><x-heroicon-o-qr-code width="17"/>QR survei</a>
    @if(\App\Domain\Master\Perangkat::kiosk(request()))<a class="btn secondary" href="/kiosk">Buka buku tamu</a>@endif
</div>
<div class="card" style="overflow:auto">
    <table>
        <thead><tr><th>Kode</th><th>Pengunjung</th><th>Keperluan</th><th>Tujuan</th><th>Masuk · WITA</th><th>Keluar · WITA</th></tr></thead>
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
            <td>
                @if($k->waktu_keluar)
                    {{ \App\Domain\Kunjungan\Layanan::waktu($k->waktu_keluar) }}
                @elseif(\App\Domain\Kunjungan\Layanan::waktu($k->waktu_masuk,'Y-m-d') !== \App\Domain\Kunjungan\Layanan::hari())
                    <span class="muted">Tidak tercatat</span>
                @elseif($k->nomor_aktif)
                    <span class="muted">Antrian {{ $k->nomor_aktif }} aktif</span>
                @elseif($vip)
                    <form method="post" action="{{ route('kunjungan.keluar', $k->id) }}">@csrf<button class="btn secondary" aria-label="Catat keluar {{ $k->nama }}">Catat keluar</button></form>
                @else
                    <span class="muted">Masih berkunjung</span>
                @endif
            </td>
        </tr>
        @empty
        <tr><td colspan="6">{{ request()->anyFilled(['cari','status','tanggal']) ? 'Tidak ada kunjungan yang sesuai.' : 'Belum ada kunjungan.' }}</td></tr>
        @endforelse
        </tbody>
    </table>
    {{ $data->links() }}
</div>
@endsection
