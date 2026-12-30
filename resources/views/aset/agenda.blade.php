@extends('layouts.app')
@section('title','Agenda akademik')
@push('styles')
<style>
.ag-bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px}
.ag-grid{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(310px,1fr);gap:20px;align-items:start}
.ag-list{list-style:none;padding:0;margin:0}
.ag-list li{display:flex;align-items:center;gap:14px;padding:15px 0;border-bottom:1px solid var(--line)}
.ag-list li:last-child{border-bottom:0}
.ag-list time{background:#f1f5f1;display:grid;border-radius:12px;min-width:62px;text-align:center;font-weight:800;line-height:1.25;padding:9px;color:var(--green);font-size:20px}
.ag-list time small{font-size:12px;font-weight:600}
.ag-detail{flex:1;min-width:0;overflow-wrap:anywhere}
.ag-detail small{display:block;margin-top:4px}
.ag-detail i{display:inline-block;width:9px;height:9px;border-radius:50%;margin-right:6px}
.ag-edit{width:36px;height:36px;text-align:center;line-height:36px;background:#eef5ed;border-radius:10px}
.ag-source{border-top:1px solid var(--line);padding-top:12px}
.ag-source .btn{min-height:38px;font-size:13px;padding:9px 13px}
.ag-grid input[type=color]{height:46px}
.ag-grid .grid2{gap:12px}
@media(max-width:1080px){.ag-grid{grid-template-columns:minmax(0,1fr)}.ag-tools{order:-1}}
</style>
@endpush
@section('content')
@php($warna = \App\Domain\Kalender\Agenda::WARNA)
<header class="ag-bar">
    <div><h1>Agenda akademik</h1><p class="muted">Kelola jadwal prodi dan hari tutup layanan kampus.</p></div>
    <a class="btn secondary" href="{{ route('kalender', ['tab' => 'akademik']) }}"><x-heroicon-o-calendar-days width="18"/>Lihat kalender</a>
</header>
<div class="ag-grid">
    <section class="card stack">
        <div class="ag-bar"><h2>Daftar agenda <span class="badge">{{ $agenda->total() }}</span></h2>
            <a href="{{ route('kalender.kelola') }}#editor">+ Tambah agenda</a>
        </div>
        <form class="row" method="get" action="{{ route('kalender.kelola') }}">
            <input type="search" style="flex:1" name="cari" aria-label="Cari judul agenda" placeholder="Cari judul agenda" value="{{ request('cari') }}" maxlength="120">
            <select name="jenis" style="width:auto" aria-label="Jenis agenda"><option value="">Semua jenis</option>
                @foreach($warna as $jenis => $kode)<option value="{{ $jenis }}" @selected(request('jenis')===$jenis)>{{ ucfirst(str_replace('_',' ',$jenis)) }}</option>@endforeach
            </select>
            <select name="waktu" style="width:auto" aria-label="Waktu agenda">
                @foreach([''=>'Semua waktu','mendatang'=>'Berjalan dan mendatang','lewat'=>'Sudah lewat','tutup'=>'Layanan tutup'] as $nilai => $label)<option value="{{ $nilai }}" @selected(request('waktu','')===$nilai)>{{ $label }}</option>@endforeach
            </select>
            <button class="btn secondary">Cari</button>
            @include('layouts.unduh')
            @if(request()->anyFilled(['cari','jenis','waktu']))<a href="{{ route('kalender.kelola') }}">Atur ulang</a>@endif
        </form>
        <ul class="ag-list">
        @forelse($agenda as $item)
            @php($awal = \Carbon\CarbonImmutable::parse($item->mulai))
            <li>
                <time datetime="{{ $item->mulai }}">{{ $awal->format('d') }}<small>{{ $awal->translatedFormat('M Y') }}</small></time>
                <div class="ag-detail">
                    <strong><i style="background:{{ $item->warna }}"></i>{{ $item->judul }}</strong>
                    <small>{{ ucfirst(str_replace('_',' ', $item->jenis)) }} · {{ $item->prodi_kode ?: 'Semua prodi' }} · {{ \App\Domain\Kalender\SinkronAgenda::SUMBER[$item->sumber] ?? ucfirst($item->sumber) }}</small>
                    @if($item->mulai !== $item->selesai)<small>Sampai {{ \Carbon\CarbonImmutable::parse($item->selesai)->translatedFormat('j M Y') }}</small>@endif
                    @if($item->memblokir_layanan)<span class="badge" style="background:#fff0db;color:#864a10">Layanan tutup</span>@endif
                </div>
                @if($item->dapatDiubah())
                    <a class="ag-edit" aria-label="Ubah {{ $item->judul }}" href="{{ route('kalender.kelola',['id' => $item->id]) }}#editor"><x-heroicon-o-pencil-square width="18"/></a>
                @else
                    <span class="muted" title="Hanya dapat diubah di sumber" aria-label="Agenda hasil sinkronisasi"><x-heroicon-o-lock-closed width="18"/></span>
                @endif
            </li>
        @empty
            <li class="muted">Tidak ada agenda yang sesuai.</li>
        @endforelse
        </ul>
        @if($agenda->hasPages())
            <div class="ag-bar">
                @if($agenda->previousPageUrl())<a href="{{ $agenda->previousPageUrl() }}">← Sebelumnya</a>@endif
                <small>Halaman {{ $agenda->currentPage() }} dari {{ $agenda->lastPage() }}</small>
                @if($agenda->nextPageUrl())<a href="{{ $agenda->nextPageUrl() }}">Berikutnya →</a>@endif
            </div>
        @endif
    </section>
    <div class="stack ag-tools">
        <form class="card stack" action="{{ route('kalender.simpan') }}" method="post" id="editor">
            @csrf
            <div class="ag-bar"><h2>{{ $a->exists ? 'Ubah agenda' : 'Tambah agenda' }}</h2>
            @if($a->exists)<a href="{{ route('kalender.kelola') }}">Batal</a>@endif</div>
            <input type="hidden" name="id" value="{{ $a->id }}">
            <label>Judul agenda<input name="judul" required maxlength="200" value="{{ old('judul',$a->judul) }}"></label>
            <div class="grid2">
                <label>Jenis<select name="jenis" id="ag-jenis">
                @foreach($warna as $jenis => $kode)
                    <option value="{{ $jenis }}" data-warna="{{ $kode }}" @selected(old('jenis',$a->jenis)===$jenis)>{{ ucfirst(str_replace('_',' ',$jenis)) }}</option>
                @endforeach
                </select></label>
                <label>Warna<input name="warna" id="ag-warna" type="color" value="{{ old('warna', $a->warna ?? reset($warna)) }}"></label>
                @foreach(['mulai','selesai'] as $k)<label>{{ ucfirst($k) }}<input type="date" name="{{ $k }}" value="{{ old($k,$a->$k) }}" required></label>@endforeach
            </div>
            <label>Program studi<select name="prodi_kode"><option value="">Semua prodi</option>
                @foreach($prodi as $kode => $nama)<option value="{{ $kode }}" @selected(old('prodi_kode',$a->prodi_kode)===$kode)>{{ $nama }} · {{ $kode }}</option>@endforeach
            </select></label>
            <label><input type="checkbox" name="memblokir_layanan" value="1" @checked(old('memblokir_layanan',$a->memblokir_layanan))> Tutup booking dan peminjaman seluruh kampus</label>
            <div class="row">
                <button class="btn">Simpan agenda</button>
                @if($a->exists)<button name="hapus" value="1" formnovalidate class="btn danger" onclick="return confirm('Hapus agenda ini?')">Hapus</button>@endif
            </div>
        </form>
        <section class="card stack">
            <div class="ag-bar"><h2>Tanggal merah</h2><a href="{{ route('kalender.kelola', ['jenis' => 'libur']) }}">Lihat hari libur</a></div>
            <p class="muted">Libur nasional dan cuti bersama hingga {{ substr(collect(config('libur'))->max(0), 0, 4) }} menurut SKB 3 Menteri. Pada tanggal ini booking dan peminjaman ditutup. Ubah agendanya bila pemerintah menggeser Idulfitri atau Iduladha.</p>
            @if($merah)
            <form method="post" action="{{ route('kalender.libur') }}">@csrf<button class="btn">Pasang {{ $merah }} tanggal merah</button></form>
            @else
            <strong>Semua tanggal merah sudah terpasang.</strong>
            @endif
        </section>
        <section class="card stack">
            <div class="ag-bar"><h2>Impor Excel</h2><a href="{{ route('kalender.contoh') }}">Unduh templat</a></div>
            <form class="stack" method="post" action="{{ route('kalender.simpan') }}" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="aksi" value="impor">
                <label>Berkas XLSX<input type="file" name="excel" accept=".xlsx" required></label>
                <p class="muted">Isi tanggal dengan format YYYY-MM-DD. Gunakan 1 untuk menutup layanan atau 0 agar tetap buka. Kosongkan kode prodi untuk agenda umum.</p>
                <button class="btn secondary">Impor agenda</button>
            </form>
        </section>
        <section class="card stack">
            <h2>Sinkronisasi agenda</h2>
            <p class="muted">Jadwal dari sistem kampus hanya bisa diubah di sumbernya. Pembaruan otomatis dijadwalkan pukul 05.00 WITA.</p>
            @foreach(\App\Domain\Kalender\SinkronAgenda::SUMBER as $id => $nama)
                <form class="ag-bar ag-source" method="post" action="{{ route('kalender.sinkron', $id) }}">
                    @csrf
                    <div><strong>{{ $nama }}</strong><br><small>{{ $id === 'panada' ? 'Yudisium, sumpah profesi dan wisuda' : 'Penerimaan mahasiswa baru' }}</small></div>
                    @if($sinkron->tersedia($id))<button class="btn secondary">Sinkronkan</button>@else<small>Belum terhubung</small>@endif
                </form>
            @endforeach
        </section>
    </div>
</div>
@endsection
@push('scripts')
<script>
const jenisAgenda = document.getElementById('ag-jenis');
jenisAgenda.addEventListener('change', () => {
    document.getElementById('ag-warna').value = jenisAgenda.selectedOptions[0].dataset.warna;
});
const tanggalMulai = document.querySelector('#editor [name=mulai]');
const tanggalSelesai = document.querySelector('#editor [name=selesai]');
tanggalMulai.addEventListener('change', () => {
    tanggalSelesai.min = tanggalMulai.value;
    if (tanggalSelesai.value < tanggalMulai.value) tanggalSelesai.value = tanggalMulai.value;
});
</script>
@endpush
