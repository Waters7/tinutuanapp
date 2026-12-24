@extends('layouts.app')
@section('title','Laporan layanan')
@push('styles')
<style>
.rekap-atas,.rekap-judul{display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap}
.rekap-atas p,.rekap-judul p{margin-top:5px}
.rekap-pilihan{display:flex;flex-wrap:wrap;align-items:end;gap:14px}
.rekap-pilihan label{flex:1 1 134px;min-width:0}
.rekap-pilihan label:first-child{flex:1.4 1 180px}
.rekap-pilihan label:has(:disabled){opacity:.55}
.rekap-isi{padding:0;overflow:hidden}
.rekap-judul{padding:22px}
.rekap-judul small{font-size:13px}
.rekap-periode{display:flex;align-items:center;gap:14px}
.rekap-periode a{padding:8px;min-height:36px;border-radius:10px}
.rekap-periode b{min-width:105px;text-align:center}
.rekap-isi table{min-width:590px;font-variant-numeric:tabular-nums}
.rekap-isi th,.rekap-isi td{padding:16px 22px}
.rekap-isi td:first-child{max-width:340px;font-weight:650;overflow-wrap:anywhere}
.rekap-isi tr:hover{background:#fafcf9}
.rekap-angka{display:flex;align-items:center;gap:12px;color:var(--green);font-weight:750}
.rekap-grafik{width:clamp(48px,7vw,100px);height:7px;background:#e8efe9;overflow:hidden;border-radius:8px}
.rekap-grafik span{height:100%;display:block;background:var(--green);border-radius:inherit}
.rekap-catatan{padding:16px 22px;border-top:1px solid var(--line);font-size:13px}
.rekap-isi td.rekap-kosong{padding:40px 18px;text-align:center;font-weight:500}
.rekap-kosong svg{display:block;margin:0 auto 14px;color:var(--green)}
@media(max-width:680px){
    .rekap-isi table{display:block;min-width:0}
    .rekap-isi thead{position:absolute;clip-path:inset(50%);width:1px;height:1px;overflow:hidden}
    .rekap-isi tbody,.rekap-isi tr{display:block}
    .rekap-isi tr{padding:10px 16px;border-top:1px solid var(--line)}
    .rekap-isi td[data-label]{padding:6px 0;border:0;display:flex;align-items:center;justify-content:space-between;gap:12px;text-align:right;max-width:none}
    .rekap-isi td[data-label]::before{content:attr(data-label);color:var(--muted);font-size:13px;font-weight:500;flex-shrink:0}
    .rekap-isi td[data-label]:first-child{color:var(--green);font-size:16px}
    .rekap-isi td.rekap-kosong{display:block;max-width:none}
}
@media(max-width:600px){.rekap-atas .row,.rekap-pilihan button,.rekap-periode{width:100%}.rekap-periode{justify-content:space-between}.rekap-atas .btn{flex:1}.rekap-pilihan label:first-child{flex-basis:100%}.rekap-judul,.rekap-pilihan{padding:16px}}
</style>
@endpush
@section('content')
@php($parameter = compact('modul', 'periode', 'tanggal', 'kelompok'))
<header class="rekap-atas">
    <div><h1>Laporan layanan</h1><p class="muted">Rekap kegiatan berdasarkan waktu Manado (WITA).</p></div>
    <div class="row">
        <a class="btn secondary" href="{{ route('laporan', $parameter + ['format' => 'pdf']) }}"><x-heroicon-o-document-text width="18"/>Unduh PDF</a>
        <a class="btn" href="{{ route('laporan', $parameter + ['format' => 'xlsx']) }}"><x-heroicon-o-arrow-down-tray width="18"/>Unduh XLSX</a>
    </div>
</header>
<form class="card rekap-pilihan" method="get" action="{{ route('laporan') }}">
    <label>Layanan<select id="rekap-modul" name="modul">
        @foreach($pilihan as $id => $nama)<option value="{{ $id }}" @selected($id === $modul)>{{ $nama }}</option>@endforeach
    </select></label>
    <label>Periode<select name="periode">
        @foreach(['harian','bulanan','tahunan'] as $opsi)<option @selected($periode === $opsi) value="{{ $opsi }}">{{ ucfirst($opsi) }}</option>@endforeach
    </select></label>
    <label>Tanggal acuan<input type="date" name="tanggal" value="{{ $tanggal }}" required></label>
    <label>Kelompok kunjungan<select id="rekap-kelompok" name="kelompok">
        @foreach(['kategori','keperluan','tujuan'] as $opsi)<option @selected($kelompok === $opsi) value="{{ $opsi }}">{{ ucfirst($opsi) }}</option>@endforeach
    </select></label>
    <button class="btn"><x-heroicon-o-funnel width="17"/>Tampilkan</button>
</form>
<section class="card rekap-isi">
    <div class="rekap-judul">
        <div>
            <h2>{{ $pilihan[$modul] }}</h2>
            <p class="muted">{{ ucfirst($periode) }} @if($jumlah) · {{ number_format($jumlah, 0, ',', '.') }} {{ $modul === 'kunjungan' ? 'kunjungan' : 'catatan' }} ditampilkan @endif</p>
        </div>
        <div class="rekap-periode">
            <a class="btn secondary" href="{{ route('laporan', ['tanggal' => $sebelum] + $parameter) }}" aria-label="Periode sebelumnya"><x-heroicon-o-chevron-left width="17"/></a>
            <b>{{ $judul }}</b>
            <a class="btn secondary" href="{{ route('laporan', ['tanggal' => $sesudah] + $parameter) }}" aria-label="Periode berikutnya"><x-heroicon-o-chevron-right width="17"/></a>
        </div>
    </div>
    @include('kunjungan.tabel')
</section>
@endsection
@push('scripts')
<script>
const modulRekap = document.getElementById('rekap-modul');
function kelompokKunjungan() {
    document.getElementById('rekap-kelompok').disabled = modulRekap.value !== 'kunjungan';
}
modulRekap.addEventListener('change', kelompokKunjungan);
kelompokKunjungan();
</script>
@endpush
