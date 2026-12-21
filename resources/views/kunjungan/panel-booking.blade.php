@extends('layouts.app')
@section('title','Booking janji temu')
@section('content')
<h1>{{ $kelola?'Booking janji temu':'Janji temu saya' }}</h1>
<div class="row">
    <form class="row"><select style="width:auto" name="status" aria-label="Status">
        <option value="">Semua status</option>
        @foreach(['menunggu','disetujui','dijadwalkan_ulang','ditolak','hadir'] as $s)
        <option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
        @endforeach
    </select><button class="btn secondary">Saring</button></form>
    <a class="btn" href="/booking">Buat janji temu</a>
</div>
<div class="card" style="overflow:auto">
<table>
    <thead><tr><th>Pemohon</th><th>Tujuan</th><th>Jadwal WITA</th><th>Status</th>@if($kelola)<th>Tindakan</th>@endif</tr></thead>
    <tbody>
    @forelse($data as $b)
    <tr>
        <td><strong>{{ $b->nama }}</strong><br><a href="/booking/status?kode={{ $b->kode }}">{{ $b->kode }}</a></td>
        <td>{{ $b->tujuan }}<br><span class="muted">{{ $b->keperluan }}</span></td>
        <td>{{ \App\Domain\Kunjungan\Layanan::waktu($b->jadwal_final??$b->jadwal_usulan,'d M Y H.i') }}</td>
        <td><span class="badge">{{ str_replace('_',' ',$b->status) }}</span><br>{{ $b->alasan }}</td>
        @if($kelola)
        <td>
            @if(!in_array($b->status,['ditolak','hadir']))
            <details>
                <summary style="cursor:pointer;color:#1F6B4A;font-weight:700">Tinjau booking</summary>
                <form method="post" action="/panel/booking/{{ $b->id }}" style="min-width:235px;display:grid;gap:10px;margin:10px 0">@csrf
                    <select name="status" aria-label="Keputusan">
                        <option value="disetujui">Setujui</option>
                        <option value="dijadwalkan_ulang">Jadwalkan ulang</option>
                        <option value="ditolak">Tolak</option>
                    </select>
                    <label>Jadwal baru (WITA)<input name="jadwal_final" type="datetime-local"></label>
                    <small class="muted">Senin–Jumat · {{ implode(', ',\App\Domain\Kunjungan\Janji::JAM) }}</small>
                    <label>Alasan perubahan atau penolakan<input name="alasan" maxlength="255"></label>
                    <button class="btn">Simpan keputusan</button>
                </form>
            </details>
            @endif
            @php($wa=whatsapp('booking',$b->id,$b->no_wa,['nama'=>$b->nama,'kode'=>$b->kode,'status'=>str_replace('_',' ',$b->status),'tautan'=>url('/booking/status').'?kode='.$b->kode]))
            @if($wa)<a class="btn secondary" href="{{ $wa }}" target="tinutuan_whatsapp">Kirim WhatsApp</a>
            @else<small>Nomor WhatsApp tidak valid</small>@endif
        </td>
        @endif
    </tr>
    @empty
    <tr><td colspan="5">Belum ada janji temu.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $data->links() }}
</div>
@endsection
