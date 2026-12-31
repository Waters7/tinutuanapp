@extends('layouts.app')
@section('title','Dasbor')
@push('styles')
<style>
.d-head,.d-title,.d-rit,.d-between{display:flex;align-items:center;gap:12px;justify-content:space-between;flex-wrap:wrap}
.d-head p{margin-top:5px}.d-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(195px,100%),1fr));gap:16px}
.d-stat{display:grid;align-content:start;gap:7px;color:var(--muted);font-size:13px;font-weight:500}
.d-stat strong{line-height:1.25;font-size:32px;font-weight:800;color:var(--ink)}.d-stat:hover,.d-quick:hover{text-decoration:none;box-shadow:0 3px 15px #14211b0b}
.d-stat.amber{background:#fff6e3;border-color:#f2d9a0;color:#6b4e10}.d-stat.red{background:#fdece8;border-color:#f4c2b6;color:#8a2814}
.d-book{padding:0;overflow:hidden}.d-title{padding:18px 20px}.d-book td{font-size:13px;overflow-wrap:anywhere;max-width:250px}.d-book td:last-child{max-width:none}
.d-aksi{display:flex;align-items:center;gap:7px;flex-wrap:wrap}.d-aksi .btn,.d-rit .btn{min-height:38px;padding:8px 11px;font-size:13px;border-radius:10px}
.d-rit{background:#f6f7f3;padding:14px;border-radius:14px;color:var(--ink);font-weight:500}.d-rit .btn{background:#14211b}.d-rit b{font-size:22px;min-width:58px;font-variant-numeric:tabular-nums}.d-rit>div{flex:1;min-width:110px;overflow-wrap:anywhere}
.d-rit small,.d-book small,.d-item small{display:block;margin-top:3px;font-size:12px}
.d-loket{gap:10px}.d-list{gap:14px}.d-list .muted{font-size:13px}.d-item{display:flex;align-items:center;justify-content:space-between;gap:12px;color:var(--ink);overflow-wrap:anywhere}
.d-item+.d-item{border-top:1px solid var(--line);padding-top:13px}.d-item small{font-weight:450}.d-item .badge{flex-shrink:0}
.d-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(370px,100%),1fr));gap:20px}
.d-angka{grid-template-columns:repeat(var(--rapat),minmax(0,1fr))}@media(min-width:1500px){.d-angka{grid-template-columns:repeat(var(--n),minmax(0,1fr))}}
.d-empty{padding:20px;color:var(--muted);font-size:14px}.d-quick{font-size:15px;display:flex;gap:14px;align-items:center}.d-quick svg:last-child{margin-left:auto}
.d-alert{background:#fdece8;color:#8a2814}.d-result{background:#f2fbf4;border-color:#bfdfc7}
.d-dialog{padding:24px;border:0;border-radius:20px;background:#fff;color:var(--ink);width:min(440px,94vw)}.d-dialog::backdrop{background:#14211b70}
@media(max-width:750px){
.d-book thead{position:absolute;clip-path:inset(50%);width:1px;height:1px;overflow:hidden}
.d-book table,.d-book tr,.d-book tbody{display:block}.d-book tr{padding:12px 17px;border-top:1px solid var(--line)}
.d-book td{display:flex;justify-content:space-between;gap:14px;max-width:none;border:0;text-align:right;padding:6px 0}
.d-book td:first-child{display:block;text-align:left;font-size:16px}.d-book td[data-label]::before{content:attr(data-label);color:var(--muted);flex-shrink:0}
.d-book .d-aksi{margin-top:5px}.d-cards{grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}.d-stat,.d-quick{padding:14px;font-size:12px}.d-stat strong{font-size:27px}.d-quick{gap:6px}.d-quick svg{width:18px}
.d-rit form,.d-rit .btn{width:100%}.d-grid{gap:14px}.d-head .btn{font-size:13px;padding:10px 12px}
}
</style>
@endpush
@section('content')
<header class="d-head">
    <div><h1>Dasbor hari ini</h1><p class="muted">{{ $hari->translatedFormat('l, j F Y') }} · {{ $peran }}</p>
        <small id="diperbarui" role="status">Diperbarui {{ $hari->format('H.i') }} WITA</small></div>
    @can('lihat laporan')
    <div class="row">
        @php($laporan = ['modul' => 'ringkasan', 'periode' => 'bulanan'])
        <a href="{{ route('laporan', $laporan) }}">Lihat laporan</a>
        <a class="btn" href="{{ route('laporan', $laporan + ['format' => 'xlsx']) }}"><x-heroicon-o-arrow-down-tray width="18"/>Unduh rekap bulan ini</a>
    </div>
    @endcan
</header>
@if($keputusan)
    @php($wa = whatsapp('booking', $keputusan->id, $keputusan->no_wa, ['nama' => $keputusan->nama, 'kode' => $keputusan->kode, 'status' => str_replace('_', ' ', $keputusan->status), 'tautan' => route('booking.status', ['kode' => $keputusan->kode])]))
    <div class="card d-between d-result">
        <div><b>{{ $keputusan->kode }} · {{ $keputusan->nama }}</b><p>Kabari pemohon tentang keputusan janji temu.</p></div>
        <div class="row"><a href="{{ session('booking_url') }}">Detail booking</a>@include('layanan.wa', ['url' => $wa])</div>
    </div>
@endif
@if(count($kartu))
<div class="d-cards d-angka" style="--n:{{ count($kartu) }};--rapat:{{ count($kartu) > 4 ? 3 : count($kartu) }}" data-segar="kartu">
    @foreach($kartu as [$judul, $nilai, $catatan, $warna, $url])
    <a class="card d-stat {{ $warna }}" href="{{ $url }}">
        <span>{{ $judul }}</span><strong>{{ $nilai }}</strong><span>{{ $catatan }}</span>
    </a>
    @endforeach
</div>
@endif
@if(count($kartu)<3)
<div class="d-cards">
    @foreach(config('menu') as [$url,$label,$ikon,$izin])
        @if($izin && auth()->user()->can($izin))
            <a class="card d-quick" href="{{ $url }}"><x-dynamic-component :component="'heroicon-o-'.$ikon" width="25"/>{{ $label }}<x-heroicon-o-chevron-right width="18"/></a>
        @endif
    @endforeach
</div>
@endif
@if(isset($lencana['/panel/booking']))
<section class="card d-book" data-segar="booking">
    <div class="d-title"><h2>Booking menunggu konfirmasi</h2><a href="{{ route('booking.panel',['status'=>'menunggu']) }}">Lihat semua</a></div>
    <div class="overflow"><table>
        <thead><tr><th>Pengunjung</th><th>Bertemu</th><th>Keperluan</th><th>Jadwal usulan</th><th>Aksi</th></tr></thead>
        <tbody>
        @forelse($janji as $j)
            @php($awal = \App\Domain\Kunjungan\Layanan::waktu($j->jadwal_usulan,'Y-m-d\TH:i'))
            @php($detail = route('booking.panel',['pilih'=>$j->id]).'#janji-'.$j->id)
            <tr>
                <td><b>{{ $j->nama }}</b><small>{{ \App\Domain\Kunjungan\FormKunjungan::KATEGORI[$j->kategori] ?? ucfirst($j->kategori) }}{{ $j->instansi ? ' · '.$j->instansi : '' }}</small></td>
                <td data-label="Bertemu"><span>{{ $j->jabatan ?: $j->tujuan }} @if($j->jabatan)<small>{{ $j->tujuan }}</small>@endif</span></td>
                <td data-label="Keperluan">{{ $j->keperluan }}</td>
                <td data-label="Jadwal usulan">{{ \App\Domain\Kunjungan\Layanan::waktu($j->jadwal_usulan,'j M, H.i') }} WITA</td>
                <td>
                    @can('kelola booking')
                    <div class="d-aksi">
                        @if($j->jadwal_usulan > $hari->utc()->toDateTimeString())
                        <form method="post" action="{{ route('booking.keputusan', $j->id) }}">
                            @csrf
                            <input type="hidden" name="status_awal" value="menunggu">
                            <input type="hidden" name="jadwal_awal" value="{{ $awal }}">
                            <button class="btn" name="status" value="disetujui">Setujui</button>
                        </form>
                        @else<span class="badge d-alert">Terlewat</span>@endif
                        <a class="btn secondary" href="{{ $detail }}">Jadwal ulang</a>
                        <button class="btn danger" type="button" onclick="document.getElementById('tolak-{{ $j->id }}').showModal()">Tolak</button>
                    </div>
                    <dialog id="tolak-{{ $j->id }}" class="d-dialog">
                        <form class="stack" method="post" action="{{ route('booking.keputusan', $j->id) }}">
                            @csrf
                            <input type="hidden" name="status_awal" value="menunggu">
                            <input type="hidden" name="jadwal_awal" value="{{ $awal }}">
                            <h2>Tolak janji temu {{ $j->nama }}?</h2>
                            <label>Alasan penolakan<textarea name="alasan" maxlength="255" required rows="3" placeholder="Jelaskan alasannya kepada pemohon"></textarea></label>
                            <div class="row">
                                <button type="button" class="btn secondary" onclick="this.closest('dialog').close()">Batal</button>
                                <button class="btn danger" name="status" value="ditolak">Tolak booking</button>
                            </div>
                        </form>
                    </dialog>
                    @else
                        <a href="{{ $detail }}">Lihat detail</a>
                    @endcan
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="d-empty">Belum ada janji temu yang menunggu konfirmasi.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</section>
@endif
<div class="d-grid">
    @if($loket->isNotEmpty() && !$ringkas)
    <section class="card stack d-list" data-segar="loket">
        <div class="d-between"><h2>Antrian loket</h2><a href="/display">Layar antrian</a></div>
        @include('kunjungan.panel-loket')
    </section>
    @endif
    @if($jadwal !== null)
    <section class="card stack d-list" data-segar="jadwal">
        <div class="d-between"><h2>Jadwal kunjungan hari ini</h2>@can('kelola booking')<a href="{{ route('booking.panel') }}">Semua booking</a>@endcan</div>
        @if($jadwal->isNotEmpty())<p class="muted">{{ $jadwal->where('status', 'hadir')->count() }} dari {{ $jadwal->count() }} tamu yang disetujui sudah datang.</p>@endif
        @forelse($jadwal->sortBy(fn ($k) => $k->status === 'hadir')->take(8) as $k)
            <div class="d-item"><span>{{ $k->nama }}{{ $k->instansi ? ', '.$k->instansi : '' }}<small>{{ \App\Domain\Kunjungan\Layanan::waktu($k->jadwal) }} WITA, ke {{ $k->tujuan }}</small></span>
                <span class="badge">{{ ['disetujui' => 'Disetujui', 'dijadwalkan_ulang' => 'Jadwal baru', 'hadir' => 'Sudah datang'][$k->status] }}</span></div>
        @empty<p class="muted">Belum ada kunjungan yang disetujui untuk hari ini.</p>@endforelse
    </section>
    @endif
    @if($jaga !== null)
    <section class="card stack d-list" data-segar="jaga">
        <div class="d-between"><h2>Petugas jaga sekarang</h2><a href="{{ route('jaga.index') }}">Jadwal jaga</a></div>
        @foreach($jaga as [$pos, $petugas])
            <div class="d-item"><span>{{ $pos }}<small>{{ $petugas ?: 'Belum ada di jadwal' }}</small></span></div>
        @endforeach
    </section>
    @endif
    @canany(['lihat keamanan','lihat peminjaman','lihat pinjam'])
    <section class="card stack d-list" data-segar="laporan">
        @can('lihat keamanan')
        <div class="d-between"><h2>Laporan security terbaru</h2><a href="{{ route('lapor.panel') }}">Lihat semua</a></div>
        @forelse($kejadian as $k)
            <a href="{{ route('lapor.panel',['laporan'=>$k->id]) }}" class="d-rit">
                <span @class(['badge','d-alert'=>$k->tingkat==='berat'])>{{ ucfirst($k->tingkat) }}</span>
                <div>{{ ucfirst(str_replace('_',' ',$k->kategori)) }} · {{ $k->lokasi }}
                    <small>{{ $k->pos }} · {{ \App\Domain\Kunjungan\Layanan::waktu($k->waktu_kejadian, 'j M H.i') }} · {{ $k->nomor ? 'Draf berita acara siap' : $k->foto.' foto' }}</small>
                </div>
                <x-heroicon-o-chevron-right width="16"/>
            </a>
        @empty<p class="muted">Tidak ada laporan baru.</p>@endforelse
        @endcan
        @canany(['lihat peminjaman','lihat pinjam'])
        <h2>Peminjaman hari ini</h2>
        @forelse($pinjam as $p)
            @php($lewat = $p->status === 'dipakai' && $p->selesai < $hari->utc()->toDateTimeString())
            <a class="d-item" href="{{ auth()->user()->can('lihat peminjaman') ? url('/panel/peminjaman').'?q='.urlencode($p->kode) : url('/permohonan/'.rawurlencode($p->kode)) }}">
                <span>{{ $p->nama }} · {{ $p->instansi }}<small>{{ \App\Domain\Kunjungan\Layanan::waktu($p->mulai,'j M H.i') }} – {{ \App\Domain\Kunjungan\Layanan::waktu($p->selesai) }} WITA</small></span>
                <span @class(['badge','d-alert'=>$lewat])>{{ $lewat ? 'Belum kembali' : ucfirst(str_replace('_',' ',$p->status)) }}</span>
            </a>
        @empty<p class="muted">Belum ada aset yang dijadwalkan hari ini.</p>@endforelse
        @endcanany
    </section>
    @endcanany
    @if($pekerjaan->isNotEmpty())
    <section class="card stack d-list" data-segar="pekerjaan">
        <h2>Perlu ditindaklanjuti</h2>
        @foreach($pekerjaan as [$url,$judul,$ikon])
        <a class="d-item" href="{{ $url }}"><span class="row"><x-dynamic-component :component="'heroicon-o-'.$ikon" width="18"/>{{ $judul }}</span><span class="badge">{{ $lencana[$url] }}</span></a>
        @endforeach
    </section>
    @endif
    @if($sambungan)
    <section class="card stack d-list" data-segar="sambungan">
        <div class="d-between"><h2>Data dari aplikasi lain</h2><a href="/panel/pengaturan?bagian=integrasi">Integrasi</a></div>
        @foreach($sambungan as $s)
            <div class="d-item"><span>{{ $s['nama'] }}<small>{{ $s['waktu'] && $s['keadaan'] !== 'belum' ? $s['catatan'].', '.$s['waktu'] : $s['isi'] }}</small></span>
                <span @class(['badge', 'd-alert' => $s['keadaan'] === 'gagal'])>{{ ['belum' => 'Belum terhubung', 'gagal' => 'Gagal diambil', 'terhubung' => 'Terhubung'][$s['keadaan']] }}</span></div>
        @endforeach
    </section>
    @endif
    <section class="card stack d-list" data-segar="agenda">
        <div class="d-between"><h2>Agenda kampus</h2><a href="{{ route('kalender',['tab'=>'akademik']) }}">Buka kalender</a></div>
        @forelse($agenda as $item)
            <a class="d-item" href="{{ route('kalender',['tab'=>'akademik','tanggal'=>$item->mulai]) }}#agenda-hari">
                <span>{{ $item->judul }}<small>{{ $item->prodi_kode ?: 'Semua prodi' }}{{ $item->memblokir_layanan ? ' · Layanan tutup' : '' }}</small></span>
                <span class="badge">{{ $item->mulai <= $hari->toDateString() ? 'Hari ini' : \Carbon\CarbonImmutable::parse($item->mulai)->translatedFormat('j M') }}</span>
            </a>
        @empty<p class="muted">Belum ada agenda mendatang.</p>@endforelse
    </section>
</div>
@can('kelola pengaturan')
<div id="cek-suara" hidden class="flash error">Suara bahasa Indonesia belum tersedia di browser ini. Periksa pengaturan suara pada perangkat display.</div>
<script>function cekSuara(){let s=window.speechSynthesis?.getVoices();document.getElementById('cek-suara').hidden=!!s && (!s.length||s.some(v=>v.lang.startsWith('id')))}cekSuara();window.speechSynthesis?.addEventListener('voiceschanged',cekSuara)</script>
@endcan
<script src="/segar.js?v={{ config('tinutuan.versi') }}" data-jeda="20"></script>
@endsection
