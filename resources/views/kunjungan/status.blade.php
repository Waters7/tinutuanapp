@extends('kunjungan.base')
@section('title','Status booking')
@push('styles')
<style>
.status-janji .card{padding:18px;gap:12px}
.status-janji h1{font-size:25px}
.status-janji h2{font-size:18px}
.status-janji .pill{font-size:13px;padding:7px 13px;background:#e3f1e8;color:#1f6b4a;align-self:flex-start}
.status-janji .menunggu{background:#fff2d6;color:#744800}
.status-janji :is(.ditolak,.dibatalkan){background:#fee2e2;color:#902a24}
.status-janji .bukti{display:flex;gap:12px;align-items:center}
.status-janji svg{flex:0 0 auto;width:clamp(108px,32vw,146px);height:auto}
.status-janji .bukti>div{min-width:0;overflow-wrap:anywhere}
.status-janji .kode{display:block;font-size:18px}
.status-janji ol{margin:0;padding:0;display:grid;gap:12px;list-style:none}
.status-janji li{display:flex;align-items:center;gap:10px;font-size:14px}
.status-janji li span{width:22px;height:22px;flex:none;border-radius:50%;display:grid;place-items:center;background:#eef2ef;font-weight:700;color:#55655d}
.status-janji .selesai span{background:#1f6b4a;color:#fff}
.status-janji [aria-current] span{background:#f2b33d;color:#14211b}
@media(max-width:380px){.status-janji .bukti{flex-direction:column;text-align:center}}
</style>
@endpush
@section('content')
<div class="mobile status-janji">
    <header class="row between">
        <img class="logo" src="/brand/logo.png" alt="Poltekkes Kemenkes Manado">
        <span class="brand">@include('layouts.tanda')</span>
    </header>
    <main class="stack">
        @if($booking)
            @php
                $status = $booking->status;
                $menunggu = $status === 'menunggu';
                $selesai = in_array($status, ['hadir','ditolak','dibatalkan']);
                $diubah = $booking->jadwal_final && $booking->jadwal_final !== $booking->jadwal_usulan;
                $waktu = $booking->jadwal_final ?? $booking->jadwal_usulan;
                $lewat = ! $selesai && \App\Domain\Kunjungan\Layanan::waktu($waktu, 'Y-m-d') < \App\Domain\Kunjungan\Layanan::hari();
                $tautan = route('booking.status', ['kode' => $booking->kode]);
                $antri = $status === 'hadir' && ($posisi['nomor'] ?? null) && $posisi['hariIni'];
                $hariH = in_array($status, ['disetujui','dijadwalkan_ulang']) && \App\Domain\Kunjungan\Layanan::waktu($waktu, 'Y-m-d') === \App\Domain\Kunjungan\Layanan::hari();
            @endphp
            <div class="stack" style="gap:10px">
                <span class="pill {{ $status }}">{{ $menunggu ? 'Menunggu konfirmasi' : ucfirst(str_replace('_',' ',$status)) }}</span>
                <h1>{{ $antri ? 'Antrian Anda' : ($menunggu ? 'Permintaan terkirim' : 'Jadwal kedatangan Anda') }}</h1>
                @if($lewat)
                    <p>Tanggal kedatangan telah lewat. Hubungi petugas untuk menjadwalkan ulang.</p>
                @elseif($menunggu)
                    <p>Admin layanan terpadu akan mengonfirmasi permintaan Anda melalui WhatsApp.</p>
                @elseif($antri)
                    <p>Kedatangan Anda sudah tercatat. Posisi di bawah diperbarui otomatis.</p>
                @elseif($status==='hadir')
                    <p>Kedatangan Anda sudah tercatat di resepsionis.</p>
                @elseif($status==='dibatalkan')
                    <p>Booking ini sudah dibatalkan. Anda bisa membuat jadwal baru.</p>
                @elseif($status==='ditolak')
                    <p>Permintaan belum dapat disetujui. Anda bisa mengajukan janji baru.</p>
                @else
                    <p>Pada hari kedatangan, pindai QR ini di perangkat resepsionis. {{ $booking->layanan ? 'Nomor antrian '.$booking->layanan.' langsung diberikan.' : 'Kedatangan Anda langsung tercatat.' }}</p>
                @endif
            </div>
            @if($antri)
            <section class="card stack" id="posisi" aria-label="Posisi antrian" aria-live="polite">
                @include('kunjungan.posisi', $posisi)
            </section>
            @endif
            <section class="card stack" aria-label="Rincian booking">
                <div class="bukti">
                    @unless($selesai || $lewat)
                        {!! kode_qr($tautan, 200) !!}
                    @endunless
                    <div>
                        <p class="tiny">Kode booking</p>
                        <strong class="kode">{{ $booking->kode }}</strong>
                        <p>{{ $booking->layanan ? 'Layanan '.$booking->layanan : ($booking->jabatan ?: $booking->nama ?? $booking->tujuan_lain) }}</p>
                        <p class="tiny">{{ $booking->jabatan ? $booking->nama : '' }}{{ $booking->unit ? ($booking->jabatan ? ' · ' : '').$booking->unit : '' }}</p>
                    </div>
                </div>
                <div>
                    <p class="tiny">{{ $diubah ? 'Jadwal baru' : ($menunggu || in_array($status, ['ditolak','dibatalkan']) ? 'Jadwal usulan' : 'Jadwal kedatangan') }}</p>
                    <strong>{{ \App\Domain\Kunjungan\Layanan::waktu($waktu,'l, j F Y · H.i') }} WITA</strong>
                    @if($diubah)
                        <p class="tiny">Usulan awal <s>{{ \App\Domain\Kunjungan\Layanan::waktu($booking->jadwal_usulan,'j F Y · H.i') }} WITA</s></p>
                    @endif
                </div>
                @if($booking->alasan)<div><p class="tiny">{{ $status==='dibatalkan' ? 'Keterangan' : 'Catatan petugas' }}</p><p>{{ $booking->alasan }}</p></div>@endif
            </section>
            @unless($selesai || $lewat)
                <section class="card stack">
                    <h2>Langkah berikutnya</h2>
                    <ol>
                        <li class="selesai"><span>✓</span>{{ $booking->layanan ? 'Jadwal kedatangan disimpan' : 'Permintaan diajukan' }}</li>
                        @unless($booking->layanan)<li @if($menunggu) aria-current="step" @else class="selesai" @endif><span>{{ $menunggu ? '2' : '✓' }}</span>{{ $menunggu ? 'Tunggu konfirmasi admin' : 'Dikonfirmasi admin' }}</li>@endunless
                        <li @unless($menunggu) aria-current="step" @endunless><span>{{ $booking->layanan ? 2 : 3 }}</span>{{ $booking->layanan ? 'Pindai QR di perangkat resepsionis, nomor antrian muncul di halaman ini' : 'Datang dan pindai QR di perangkat resepsionis' }}</li>
                    </ol>
                </section>
                <p class="tiny">Simpan halaman atau kode ini untuk memeriksa status booking.</p>
                <a href="{{ $tautan }}" class="btn">Perbarui status</a>
                <details class="card" @if($errors->hasAny(['no_wa','kode'])) open @endif>
                    <summary>Batalkan kedatangan</summary>
                    <form class="stack" style="margin-top:14px" method="post" action="{{ route('booking.batal') }}">@csrf
                        <input type="hidden" name="kode" value="{{ $booking->kode }}">
                        <p class="tiny">Masukkan nomor WhatsApp yang dipakai saat mengajukan. Jadwal akan dibuka untuk orang lain dan pembatalan tidak dapat diurungkan.</p>
                        <label>Nomor WhatsApp<input type="tel" name="no_wa" required maxlength="20" autocomplete="tel" placeholder="Contoh 0812…"></label>
                        <button class="btn secondary" style="color:#902a24">Batalkan kedatangan</button>
                    </form>
                </details>
            @endunless
            <a href="{{ route('booking.status') }}">Periksa kode lain</a>
        @else
            <h1>Cek status booking</h1>
            <form class="card stack" action="{{ route('booking.status') }}">
                <label>Kode booking<input required name="kode" placeholder="BK-…" maxlength="60" value="{{ request('kode') }}" autocapitalize="characters"></label>
                @if(request('kode'))<p class="error" role="alert">Kode booking tidak ditemukan.</p>@endif
                <button class="btn">Periksa status</button>
            </form>
        @endif
    </main>
    <footer><a href="{{ route('booking.form') }}" class="btn secondary">Buat jadwal lain</a></footer>
</div>
@endsection
@push('scripts')
@if($booking && $antri && $posisi['nomor']->status !== 'selesai')
@include('kunjungan.pantau', ['url' => '/antrian/cek?ringkas=1&kode='.urlencode($posisi['kunjungan']->kode), 'jeda' => 5000])
@elseif($booking && $hariH)
<script>
setInterval(async () => {
    if (document.hidden) return;
    try {
        const r = await fetch({{ Js::from(route('booking.status', ['kode' => $booking->kode, 'ringkas' => 1], false)) }});
        if (r.ok && (await r.json()).status === 'hadir') location.reload();
    } catch {}
}, 5000);
</script>
@endif
@endpush
