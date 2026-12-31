@extends('layouts.app')
@section('title','Dashboard eksekutif')
@push('styles')
<style>
.ek{--onsite:#1f8a5b;--online:#eda100;display:grid;grid-template-columns:minmax(0,1fr);gap:20px}
.ek-atas,.ek-judul{display:flex;justify-content:space-between;align-items:center;gap:14px;flex-wrap:wrap}.ek-atas p,.ek-judul p{margin-top:5px}
.ek-saring{display:flex;flex-wrap:wrap;align-items:center;gap:10px}.ek-saring .pilih{display:flex;background:#fff;border:1px solid var(--line);border-radius:12px;padding:3px}
.ek-saring .pilih a{padding:8px 14px;border-radius:9px;color:var(--muted)}.ek-saring .pilih a:hover{text-decoration:none;background:#eef7f0}.ek-saring .pilih [aria-current]{background:var(--green);color:#fff}
.ek-saring .btn{padding:8px;min-width:42px}.ek-saring b{min-width:130px;text-align:center}.ek-saring .btn[aria-disabled]{opacity:.4;pointer-events:none}
.ek-angka{display:grid;grid-template-columns:minmax(260px,1.5fr) repeat(2,minmax(0,1fr));gap:0;padding:0;overflow:hidden}
.ek-angka>div{padding:22px}.ek-angka>div+div{border-left:1px solid var(--line)}
.ek-angka dt{color:var(--muted);font-weight:600;font-size:13px;display:flex;align-items:center;gap:8px}.ek-angka dd{margin:4px 0 0;font-size:30px;font-weight:800;line-height:1.2;letter-spacing:-.02em}
.ek-angka .besar dd{font-size:52px}.ek-angka small{display:block;font-size:13px;font-weight:500;letter-spacing:0;margin-top:4px}
.ek-angka .dua{display:grid;gap:18px;align-content:center;margin:0}.ek-angka dl{margin:0}
.ek-aspek{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:18px 26px;margin:18px 0 0}.ek-aspek dt{color:var(--muted);font-weight:600;font-size:13px}.ek-aspek dd{margin:2px 0 8px;font-size:28px;font-weight:800;line-height:1.2}
.ek-aspek i{display:block;height:8px;border-radius:4px;background:linear-gradient(90deg,var(--onsite) var(--isi),#e4ebe6 0)}
.ek i.warna{width:11px;height:11px;border-radius:3px;background:var(--onsite);flex:none;display:inline-block}.ek i.online{background:var(--online)}
.ek-legenda{display:flex;gap:18px;font-size:13px;font-weight:600;color:var(--muted)}.ek-legenda span{display:flex;align-items:center;gap:7px}
.ek-plot{position:relative;display:grid;grid-template-columns:34px minmax(0,1fr);gap:8px;margin-top:20px}
.ek-sumbu{position:relative;height:220px;font-size:12px;color:var(--muted);text-align:right;font-variant-numeric:tabular-nums}.ek-sumbu span{position:absolute;right:0;transform:translateY(50%)}
.ek-kolom{position:relative;display:flex;height:220px;border-bottom:1px solid #b9c6be}
.ek-kolom .garis{position:absolute;left:0;right:0;border-top:1px solid #e8eeea}
.ek-kolom .satu{position:relative;flex:1;min-width:0;display:flex;flex-direction:column;justify-content:flex-end;align-items:center;gap:2px;outline-offset:-2px;border-radius:6px}
.ek-kolom .satu:hover,.ek-kolom .satu:focus{background:#1f6b4a0d}
.ek-kolom u{display:block;width:min(24px,72%);background:var(--onsite)}.ek-kolom u.online{background:var(--online)}.ek-kolom u.gabung{background:#8aa598}.ek-kolom u:first-of-type{border-radius:4px 4px 0 0}
.ek-kolom .rincian{position:absolute;bottom:calc(100% - 26px);left:50%;transform:translateX(-50%);z-index:3;display:none;width:max-content;max-width:210px;padding:10px 13px;border-radius:10px;background:var(--ink);color:#fff;font-size:13px;line-height:1.55;pointer-events:none}
.ek-kolom .rincian span{display:flex;align-items:center;gap:7px}.ek-kolom .satu:is(:hover,:focus) .rincian{display:block}
.ek-kolom .satu:nth-last-child(-n+4) .rincian{left:auto;right:0;transform:none}.ek-kolom .satu:nth-of-type(-n+4) .rincian{left:0;transform:none}
.ek-label{grid-column:2;display:flex;font-size:12px;color:var(--muted);font-variant-numeric:tabular-nums}.ek-label span{flex:1;min-width:0;text-align:center;white-space:nowrap}
.ek details{margin-top:16px}.ek summary{cursor:pointer;font-weight:650;color:var(--green)}.ek details .overflow{margin-top:10px;max-height:340px;overflow:auto}
.ek-tabel{padding:0;overflow:hidden}.ek-tabel .ek-judul{padding:20px 22px}.ek table{font-variant-numeric:tabular-nums}.ek :is(th,td):not(:first-child){text-align:right}
.ek-tabel :is(th,td){padding:13px 22px}.ek-tabel td:first-child{font-weight:650}.ek-tabel td small{display:block;font-weight:450}
.ek-pita{display:flex;gap:2px;height:8px;margin-top:7px;max-width:260px}.ek-pita u{background:var(--onsite);border-radius:4px;min-width:3px}.ek-pita u.online{background:var(--online)}
.ek-kosong{padding:42px 20px;text-align:center;color:var(--muted)}
@media(max-width:900px){.ek-angka{grid-template-columns:1fr 1fr}.ek-angka .besar{grid-column:1/-1;border-bottom:1px solid var(--line)}.ek-angka .besar+div{border-left:0}}
@media(max-width:700px){
.ek-aspek{grid-template-columns:1fr 1fr}
.ek-saring .pilih{width:100%}.ek-saring .pilih a{flex:1;text-align:center}.ek-saring b{min-width:0;flex:1}.ek-angka>div{padding:18px}.ek-angka dd{font-size:25px}.ek-angka .besar dd{font-size:44px}
.ek-kolom u{width:78%}.ek-label.rapat span:not(:nth-child(5n+1)){visibility:hidden}
.ek-tabel table,.ek-tabel tbody,.ek-tabel tr{display:block}.ek-tabel thead{position:absolute;clip-path:inset(50%);width:1px;height:1px;overflow:hidden}
.ek-tabel tr{padding:12px 18px;border-top:1px solid var(--line)}.ek-tabel td{display:flex;justify-content:space-between;border:0;padding:4px 0}.ek-tabel td:first-child{display:block;font-size:15px}
.ek-tabel td[data-label]::before{content:attr(data-label);color:var(--muted)}
}
@media print{.tn-nav,.tn-top,.ek-saring,.ek-atas .btn,.ek details{display:none}.tn-shell{display:block}.ek *{print-color-adjust:exact}}
</style>
@endpush
@section('content')
@php
$angka = fn (int|float|null $n): string => $n === null ? '< 5' : number_format($n, is_float($n) ? 1 : 0, ',', '.');
$tutup = fn (?int $n): string => $n === null ? '•' : number_format($n, 0, ',', '.');
$menit = fn (?float $n): string => $n === null ? '—' : str_replace('.', ',', (string) $n).' mnt';
$persen = fn (?int $n): ?string => $n === null || ! $jumlah['total'] ? null : round(100 * $n / $jumlah['total']).'% dari semua kunjungan';
$rinci = $jumlah['online'] !== null && collect($grafik)->every(fn (array $g): bool => $g['online'] !== null);
$puncak = max(1, ...array_map(fn (array $g): int => (int) $g['total'], $grafik));
$dasar = 10 ** floor(log10($puncak));
$langkah = (int) max(1, collect([.5, 1, 2, 5])->map(fn (float $x): float => $x * $dasar)->first(fn (float $x): bool => $x >= 1 && $puncak / $x <= 5) ?? $dasar * 5);
$atas = (int) ceil($puncak / $langkah) * $langkah;
$beda = $jumlah['total'] !== null && $lalu ? round(100 * ($jumlah['total'] - $lalu) / $lalu) : null;
@endphp
<div class="ek">
<header class="ek-atas">
    <div><h1>Dashboard eksekutif</h1><p class="muted">Kunjungan dan kinerja semua layanan, waktu Manado (WITA)</p>
        @if($berjalan)<small id="diperbarui" role="status">Diperbarui {{ now('Asia/Makassar')->format('H.i') }} WITA</small>@endif</div>
    <a class="btn" href="{{ route('eksekutif', compact('periode', 'tanggal') + ['format' => 'xlsx']) }}"><x-heroicon-o-arrow-down-tray width="18"/>Unduh Excel</a>
</header>
<nav class="ek-saring" aria-label="Periode dashboard">
    <div class="pilih">@foreach(['harian' => 'Hari', 'bulanan' => 'Bulan', 'tahunan' => 'Tahun'] as $id => $nama)<a href="{{ route('eksekutif', ['periode' => $id, 'tanggal' => $tanggal]) }}" @if($periode === $id) aria-current="true" @endif>{{ $nama }}</a>@endforeach</div>
    <a class="btn secondary" href="{{ route('eksekutif', ['periode' => $periode, 'tanggal' => $sebelum]) }}" aria-label="Periode sebelumnya"><x-heroicon-o-chevron-left width="18"/></a>
    <b>{{ $judul }}</b>
    <a class="btn secondary" @if($sesudah) href="{{ route('eksekutif', ['periode' => $periode, 'tanggal' => $sesudah]) }}" @else aria-disabled="true" @endif aria-label="Periode berikutnya"><x-heroicon-o-chevron-right width="18"/></a>
</nav>
<section class="card ek-angka" aria-label="Ringkasan kunjungan" data-segar="angka">
    <div class="besar"><dl><dt>Semua kunjungan</dt><dd>{{ $angka($jumlah['total']) }}
        <small>@if($beda !== null){{ $beda > 0 ? 'Naik '.$beda.'%' : ($beda < 0 ? 'Turun '.abs($beda).'%' : 'Sama') }} dibanding {{ $pembanding }} ({{ $angka($lalu) }})@else Belum ada pembanding dari {{ $pembanding }}@endif</small></dd></dl></div>
    <div><dl class="dua">
        <div><dt><i class="warna online"></i>Antrian online</dt><dd>{{ $jumlah['online'] === null ? '•' : $angka($jumlah['online']) }}<small>{{ $persen($jumlah['online']) ?? 'Booking yang sudah check-in' }}</small></dd></div>
        <div><dt><i class="warna"></i>Datang langsung</dt><dd>{{ $jumlah['onsite'] === null ? '•' : $angka($jumlah['onsite']) }}<small>{{ $persen($jumlah['onsite']) ?? 'Daftar di lokasi' }}</small></dd></div>
    </dl></div>
    <div><dl class="dua">
        <div><dt>Rata-rata tunggu</dt><dd>{{ $menit($tunggu) }}<small>Dari ambil nomor sampai dilayani</small></dd></div>
        <div><dt>Nilai kepuasan</dt><dd>{{ $nilai === null ? '—' : str_replace('.', ',', (string) $nilai).' / 5' }}<small>Survei pengunjung</small></dd></div>
    </dl></div>
</section>
<section class="card" data-segar="survei">
    <div class="ek-judul"><h2>Survei layanan</h2><p class="muted">{{ $penilaian ? $penilaian.' penilaian, skala 1 sampai 5' : ($ringkas ? 'Belum ada atau kurang dari lima penilai' : 'Belum ada penilaian') }}</p></div>
    @if($aspek)<dl class="ek-aspek">@foreach(\App\Domain\Kunjungan\Survei::ASPEK as $kolom => $nama)
        <div><dt>{{ $nama }}</dt><dd>{{ $aspek[$kolom] === null ? '–' : number_format($aspek[$kolom], 1, ',') }}</dd><i style="--isi:{{ 20 * (float) $aspek[$kolom] }}%"></i></div>
    @endforeach</dl>@endif
</section>
<section class="card" data-segar="grafik">
    <div class="ek-judul"><h2>Kunjungan {{ ['harian' => 'per jam', 'bulanan' => 'per hari', 'tahunan' => 'per bulan'][$periode] }}</h2>
        @if($rinci)<div class="ek-legenda"><span><i class="warna online"></i>Antrian online</span><span><i class="warna"></i>Datang langsung</span></div>@endif</div>
    @if($jumlah['total'] === 0)
    <p class="ek-kosong">Belum ada kunjungan pada {{ $judul }}.</p>
    @else
    <div class="ek-plot">
        <div class="ek-sumbu" aria-hidden="true">@for($i = 0; $i <= $atas; $i += $langkah)<span style="bottom:{{ 100 * $i / $atas }}%">{{ number_format($i, 0, ',', '.') }}</span>@endfor</div>
        <div class="ek-kolom">
            @for($i = $langkah; $i <= $atas; $i += $langkah)<i class="garis" style="bottom:{{ 100 * $i / $atas }}%"></i>@endfor
            @foreach($grafik as $g)
            <div class="satu" tabindex="0" role="img" aria-label="{{ $g['lengkap'] }}, {{ $angka($g['total']) }} kunjungan{{ $rinci ? ', '.$g['online'].' online dan '.$g['onsite'].' datang langsung' : '' }}">
                @if($rinci)
                @if($g['online'])<u class="online" style="height:{{ 100 * $g['online'] / $atas }}%"></u>@endif
                @if($g['onsite'])<u style="height:{{ 100 * $g['onsite'] / $atas }}%"></u>@endif
                @elseif($g['total'])<u class="gabung" style="height:{{ 100 * $g['total'] / $atas }}%"></u>@endif
                <div class="rincian"><strong>{{ $g['lengkap'] }}</strong><span>{{ $angka($g['total']) }} kunjungan</span>@if($rinci && $g['total'])<span><i class="warna online"></i>{{ $g['online'] }} online</span><span><i class="warna"></i>{{ $g['onsite'] }} langsung</span>@endif</div>
            </div>
            @endforeach
        </div>
        <div @class(['ek-label', 'rapat' => count($grafik) > 14]) aria-hidden="true">@foreach($grafik as $g)<span>{{ $g['label'] }}</span>@endforeach</div>
    </div>
    <details><summary>Lihat sebagai tabel</summary><div class="overflow"><table>
        <thead><tr><th>Waktu</th><th>Online</th><th>Langsung</th><th>Jumlah</th></tr></thead>
        <tbody>@foreach($grafik as $g)<tr><td>{{ $g['lengkap'] }}</td><td>{{ $tutup($g['online']) }}</td><td>{{ $tutup($g['onsite']) }}</td><td>{{ $angka($g['total']) }}</td></tr>@endforeach</tbody>
    </table></div></details>
    @endif
</section>
<section class="card ek-tabel" data-segar="loket">
    <div class="ek-judul"><div><h2>Kunjungan per layanan loket</h2><p class="muted">Pengunjung yang dialihkan ke loket lain dihitung di setiap layanan yang didatangi.</p></div></div>
    @php($terbanyak = max(1, ...array_map(fn (array $l): int => (int) $l['total'], $loket)))
    <table>
        <thead><tr><th>Layanan</th><th>Antrian online</th><th>Datang langsung</th><th>Jumlah</th><th>Tunggu</th><th>Lama layanan</th></tr></thead>
        <tbody>@foreach($loket as $l)<tr>
            <td>{{ $l['nama'] }}@if($l['total'] && $l['online'] !== null)<div class="ek-pita" aria-hidden="true" style="width:{{ 100 * $l['total'] / $terbanyak }}%">@if($l['online'])<u class="online" style="flex:{{ $l['online'] }}"></u>@endif @if($l['onsite'])<u style="flex:{{ $l['onsite'] }}"></u>@endif</div>@endif</td>
            <td data-label="Antrian online">{{ $tutup($l['online']) }}</td><td data-label="Datang langsung">{{ $tutup($l['onsite']) }}</td><td data-label="Jumlah"><strong>{{ $angka($l['total']) }}</strong></td>
            <td data-label="Tunggu">{{ $menit($l['tunggu']) }}</td><td data-label="Lama layanan">{{ $menit($l['lama']) }}</td>
        </tr>@endforeach</tbody>
    </table>
</section>
<section class="card ek-tabel" data-segar="modul">
    <div class="ek-judul"><div><h2>Semua layanan</h2><p class="muted">Permohonan dan catatan pada {{ $judul }}, dibanding {{ $pembanding }}.</p></div><a href="{{ route('laporan', ['modul' => 'ringkasan', 'periode' => $periode, 'tanggal' => $tanggal]) }}">Rincian per status</a></div>
    <table>
        <thead><tr><th>Layanan</th><th>Masuk</th><th>Selesai</th><th>Berjalan</th><th>Ditolak atau batal</th><th>Sebelumnya</th></tr></thead>
        <tbody>@foreach($modul as $m)<tr>
            <td><a href="{{ route('laporan', ['modul' => $m['modul'], 'periode' => $periode, 'tanggal' => $tanggal]) }}">{{ $m['nama'] }}</a><small>{{ $m['acuan'] }}</small></td>
            <td data-label="Masuk"><strong>{{ $angka($m['masuk']) }}</strong></td><td data-label="Selesai">{{ $tutup($m['selesai']) }}</td><td data-label="Berjalan">{{ $tutup($m['berjalan']) }}</td>
            <td data-label="Ditolak atau batal">{{ $tutup($m['batal']) }}</td><td data-label="Sebelumnya">{{ $angka($m['lalu']) }}</td>
        </tr>@endforeach</tbody>
    </table>
</section>
@if($ringkas)<p class="muted">Hitungan yang mewakili kurang dari lima orang ditulis &lt; 5. Tanda • berarti rinciannya disembunyikan agar orangnya tidak dapat dikenali.</p>@endif
</div>
@if($berjalan)<script src="/segar.js?v={{ config('tinutuan.versi') }}" data-jeda="60"></script>@endif
@endsection
