@extends('layouts.app')
@section('title','Booking janji temu')
@push('styles')
<style>
.janji-filter input[type=search]{flex:1 1 220px;max-width:360px}
.janji-filter select{width:auto}
.janji-table td{vertical-align:top;overflow-wrap:anywhere;max-width:280px}
.janji-table td small,.janji-table td a:not(.btn){display:block;margin-top:5px}
.janji-table .badge{white-space:nowrap}
.janji-table .menunggu{color:#6b4e10;background:#fff6e3}
.janji-table :is(.ditolak,.dibatalkan){color:#8a2814;background:#fee2e2}
.janji-table tr:target{background:#f4faf6}
.janji-table details{min-width:200px;margin-bottom:10px}
.janji-table summary{font-weight:700;color:var(--green)}
.janji-table form{display:grid;gap:12px;margin-top:14px}
.janji-table select,.janji-table input,.janji-table textarea{font-size:14px}
@media(max-width:1100px){
    .janji-table thead{display:none}
    .janji-table :is(tbody,table,tr,td){display:block;width:100%;max-width:none}
    .janji-table td{border:0;padding:6px 0}
    .janji-table td::before{content:attr(data-label);display:block;font-size:12px;color:var(--muted)}
    .janji-table tr{padding:14px 0;border-bottom:1px solid var(--line);scroll-margin-top:12px}
    .janji-table tr:last-child{border:0}
}
</style>
@endpush
@section('content')
<div class="row between" style="justify-content:space-between">
    <h1>{{ $kelola?'Booking kedatangan':'Janji temu saya' }}</h1>
    <a class="btn" href="{{ route('booking.form') }}">Buat booking</a>
</div>
<form class="row janji-filter" action="{{ route('booking.panel') }}">
    <input type="search" name="cari" maxlength="100" value="{{ request('cari') }}" aria-label="Cari booking" placeholder="Kode, nama pemohon atau tujuan">
    <select name="status" aria-label="Status">
        <option value="">Semua status</option>
        @foreach(['menunggu','disetujui','dijadwalkan_ulang','ditolak','dibatalkan','hadir'] as $s)
            <option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
        @endforeach
    </select>
    <input type="date" name="tanggal" aria-label="Tanggal janji temu" value="{{ request('tanggal') }}">
    <button class="btn secondary">Saring</button>
    @include('layouts.unduh')
    @if(request()->anyFilled(['pilih','cari','status','tanggal']))<a href="{{ route('booking.panel') }}">Semua janji temu</a>@endif
</form>
@if(session('booking_url') && !$data->contains('id',session('booking_id')))
    <a href="{{ session('booking_url') }}">Lihat booking yang baru diperbarui</a>
@endif
<div class="card janji-table" style="overflow:auto">
<table>
    <thead><tr><th>Pemohon</th><th>Tujuan</th><th>Jadwal WITA</th><th>Status</th>@if($kelola)<th>Tindakan</th>@endif</tr></thead>
    <tbody>
    @forelse($data as $b)
    @php
        $saat = $b->jadwal_final ?? $b->jadwal_usulan;
        $tautan = route('booking.status', ['kode' => $b->kode]);
        $fokus = request()->integer('pilih') === $b->id;
        $gagal = (int) old('booking_id') === $b->id;
        $ubah = $gagal ? old('status') : ($b->status === 'menunggu' && ! $fokus ? 'disetujui' : 'dijadwalkan_ulang');
    @endphp
    <tr id="janji-{{ $b->id }}">
        <td data-label="Pemohon"><strong>{{ $b->nama }}</strong><a href="{{ $tautan }}">{{ $b->kode }}</a></td>
        <td data-label="Tujuan">{{ $b->jenis_layanan_id ? 'Layanan '.$b->tujuan : $b->tujuan }}<small>{{ $b->keperluan }}</small></td>
        <td data-label="Jadwal WITA">
            <strong>{{ \App\Domain\Kunjungan\Layanan::waktu($saat,'d M Y · H.i') }}</strong>
            @if($saat !== $b->jadwal_usulan)<small>Usulan awal {{ \App\Domain\Kunjungan\Layanan::waktu($b->jadwal_usulan,'d M Y · H.i') }}</small>@endif
        </td>
        <td data-label="Status"><span class="badge {{ $b->status }}">{{ ucfirst(str_replace('_',' ',$b->status)) }}</span>
            @if($b->alasan)<small>{{ $b->alasan }}</small>@endif
        </td>
        @if($kelola)
        <td>
            @if(!in_array($b->status,['ditolak','dibatalkan','hadir']))
            <details @if(($fokus && !session('booking_id')) || $gagal) open @endif>
                <summary>Tinjau booking</summary>
                <form method="post" action="{{ route('booking.keputusan', $b->id) }}" data-jadwal="{{ $b->jenis_layanan_id ? route('booking.jadwal.layanan', $b->jenis_layanan_id) : ($b->pegawai_tujuan_id ? route('booking.jadwal', $b->pegawai_tujuan_id) : route('booking.jadwal.umum')) }}">
                    @csrf
                    <input type="hidden" name="booking_id" value="{{ $b->id }}">
                    <input type="hidden" name="status_awal" value="{{ $b->status }}">
                    <input type="hidden" name="jadwal_awal" value="{{ \App\Domain\Kunjungan\Layanan::waktu($saat,'Y-m-d\TH:i') }}">
                    <label>Keputusan
                        <select name="status">
                            @if($b->status==='menunggu')<option value="disetujui" @selected($ubah==='disetujui')>Setujui</option>@endif
                            <option value="dijadwalkan_ulang" @selected($ubah==='dijadwalkan_ulang')>Jadwalkan ulang</option>
                            <option value="ditolak" @selected($ubah==='ditolak')>Tolak</option>
                        </select>
                    </label>
                    <div data-manual>
                        <label>Jadwal baru (WITA)<input name="jadwal_final" type="datetime-local" value="{{ $gagal ? old('jadwal_final') : '' }}"></label>
                        <small class="muted">{{ implode('. ', \App\Domain\Master\JamOperasional::ringkas()) }}</small>
                    </div>
                    <div class="stack" data-ulang hidden>
                        <label>Tanggal baru<input type="date" min="{{ \App\Domain\Kunjungan\Layanan::hari() }}"></label>
                        <label>Jam baru (WITA)<select aria-label="Jam baru (WITA)"></select></label>
                        <small role="status"></small>
                    </div>
                    <label>Alasan perubahan atau penolakan<textarea name="alasan" maxlength="255" rows="2">{{ $gagal ? old('alasan') : '' }}</textarea></label>
                    <button class="btn">Simpan keputusan</button>
                </form>
            </details>
            @endif
            @php($wa=whatsapp('booking',$b->id,$b->no_wa,['nama'=>$b->nama,'kode'=>$b->kode,'status'=>str_replace('_',' ',$b->status),'tautan'=>$tautan]))
            @if($wa)<a class="btn secondary" href="{{ $wa }}" target="tinutuan_whatsapp">Kirim WhatsApp</a>
            @else<small>Nomor WhatsApp tidak valid</small>@endif
        </td>
        @endif
    </tr>
    @empty
    <tr><td colspan="5">Belum ada janji temu yang sesuai.</td></tr>
    @endforelse
    </tbody>
</table>
{{ $data->links() }}
</div>
@if($kelola)
@push('scripts')
<script>
document.querySelectorAll('.janji-table form[data-jadwal]').forEach(form => {
    const keputusan = form.elements.status;
    const alasan = form.elements.alasan;
    const hasil = form.elements.jadwal_final;
    const rincian = form.closest('details');
    const ulang = form.querySelector('[data-ulang]');
    const tanggal = ulang.querySelector('input');
    const jam = ulang.querySelector('select');
    const pesan = ulang.querySelector('small');
    const simpan = form.querySelector('button');
    const lama = hasil.value;
    let permintaan = 0;

    async function muatJam() {
        const id = ++permintaan;
        simpan.disabled = jam.disabled = true;
        hasil.value = '';
        jam.replaceChildren(new Option('Pilih jam',''));
        pesan.textContent = '';
        if (!tanggal.value || !tanggal.validity.valid) return;
        pesan.textContent = 'Memeriksa ketersediaan…';
        try {
            const respons = await fetch(form.dataset.jadwal+'?tanggal='+tanggal.value, {headers:{Accept:'application/json'}, cache:'no-store'});
            if (!respons.ok) throw new Error();
            const [hari] = await respons.json();
            if (id !== permintaan) return;
            for (const [waktu, bisa] of Object.entries(hari.jam)) {
                const opsi = new Option(waktu + (bisa ? '' : ' · Tidak tersedia'), hari.tanggal + 'T' + waktu);
                opsi.disabled = !bisa;
                jam.add(opsi);
                if (bisa && lama === opsi.value) jam.value = lama;
            }
            const tersedia = Object.values(hari.jam).some(Boolean);
            pesan.textContent = tersedia ? 'Pilih jam yang tersedia.' : 'Tidak ada jam tersedia. Pilih hari lain.';
            simpan.disabled = jam.disabled = !tersedia;
            hasil.value = jam.value;
        } catch {
            if (id !== permintaan) return;
            pesan.textContent = 'Gagal memuat jadwal. Pilih tanggal lain atau buka kembali formulir.';
        }
    }
    function perbarui() {
        permintaan++;
        const jadwal = keputusan.value === 'dijadwalkan_ulang';
        ulang.hidden = !jadwal;
        hasil.disabled = tanggal.disabled = jam.disabled = !jadwal;
        tanggal.required = jam.required = jadwal;
        alasan.disabled = alasan.closest('label').hidden = keputusan.value === 'disetujui';
        alasan.required = !alasan.disabled;
        simpan.disabled = jadwal;
        if (jadwal && rincian.open) muatJam();
    }

    form.querySelector('[data-manual]').hidden = true;
    tanggal.value = lama.slice(0,10) || [tanggal.min, form.elements.jadwal_awal.value.slice(0,10)].sort().pop();
    tanggal.onchange = muatJam;
    jam.onchange = () => hasil.value = jam.value;
    keputusan.onchange = perbarui;
    rincian.ontoggle = perbarui;
    perbarui();
});
</script>
@endpush
@endif
@endsection
