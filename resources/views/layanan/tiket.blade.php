@extends('layouts.app')
@section('title',$staf?'Tiket bantuan pegawai':'Tiket bantuan saya')
@if(!$staf)
@section('publik','1')
@endif
@section('content')
@include('layanan.gaya')
<div class="lt">
@php
    $buat = !$staf && request()->boolean('baru');
    $statuses = ['belum'=>'Belum','proses'=>'Proses','selesai'=>'Selesai'];
@endphp
@if(isset($kontak))
<section class="flow" style="max-width:960px;margin:auto">
<a href="{{ route($staf?'tiket.panel':'tiket.saya') }}">← Kembali ke daftar tiket</a>
<h1>{{ $item->status==='selesai'?'Hasil panggilan':'Daftar panggilan' }} · {{ $item->kode }}</h1>
@include('layanan.kartu-tiket',['status'=>$item->status,'teks'=>$statuses[$item->status]])
</section>
@elseif($staf)
<section class="flow">
<div><h1>Tiket bantuan pegawai</h1><p class="muted">Permintaan dari unit dan jurusan. Ambil tiket, perbarui progres, pemohon melihat statusnya langsung.</p></div>
<form class="row" method="get">
<input type="hidden" name="jenis" value="{{ request('jenis') }}">
<input type="hidden" name="saya" value="{{ (int)request()->boolean('saya') }}">
<label style="flex:1 1 220px">Cari tiket<input type="search" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Kode, pemohon, atau rincian"></label>
<label>Prioritas dan tenggat<select name="prioritas">
@foreach([''=>'Semua','mendesak'=>'Mendesak','hari_ini'=>'Tenggat hari ini','terlambat'=>'Lewat tenggat'] as $nilai=>$label)
<option value="{{ $nilai }}" @selected(request('prioritas')===$nilai)>{{ $label }}</option>
@endforeach
</select></label>
<button class="btn" style="align-self:end">Terapkan</button>
<a href="{{ route('tiket.panel') }}">Atur ulang</a>
@include('layouts.unduh')
</form>
<nav class="tabs">
@foreach([''=>'Semua','kontak'=>'Hubungi kontak']+$jenis as $k=>$judul)
<a href="{{ request()->fullUrlWithQuery(['jenis'=>$k]) }}" class="{{ (request('jenis')??'')===$k?'on':'' }}">{{ $judul }}</a>
@endforeach
<a href="{{ request()->fullUrlWithQuery(['saya'=>!request()->boolean('saya')]) }}" class="{{ request()->boolean('saya')?'on':'' }}" style="margin-left:auto">Milik saya</a>
</nav>
<div class="papan">
@foreach($statuses as $status=>$teks)
<div class="kolom flow">
<h2>{{ $teks }} <span class="pill">{{ $status==='selesai'?$jumlahSelesai:count($daftar[$status]??[]) }}</span></h2>
@if($status==='selesai' && $jumlahSelesai>count($daftar[$status]??[]))<small>Menampilkan {{ count($daftar[$status]) }} tiket terbaru. Gunakan pencarian untuk tiket lama.</small>@endif
@forelse($daftar[$status]??[] as $item)
@include('layanan.kartu-tiket')
@empty
<div class="kosong">Belum ada tiket.</div>
@endforelse
</div>
@endforeach
</div></section>
@else
<section class="hp">
<header class="tiket"><div class="between">
@if($buat)<a href="{{ route('tiket.saya') }}" aria-label="Kembali ke tiket saya"><x-heroicon-o-arrow-left width="24"/></a>@else<img src="/brand/logo.png" alt="Kemenkes Poltekkes Manado">@endif
<b>@include('layouts.tanda')</b></div>
<h1>{{ $buat?'Minta bantuan':'Tiket bantuan saya' }}</h1>
<span>{{ auth()->user()->name }} · {{ auth()->user()->pegawai?->unitKerja?->nama ?? auth()->user()->pegawai?->jabatan }}</span></header>
@if($buat)
@push('styles')
<style>
.lt .opsi-bantuan{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:9px}
.lt .opsi-bantuan .pilihan{position:relative;display:flex;flex-direction:column;justify-content:center;gap:4px;min-height:82px;padding:12px;font-size:13px;line-height:1.35}
.lt .opsi-bantuan .pilihan input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer}
.lt .opsi-bantuan .pilihan:has(input:checked){background:#1f6b4a;color:white}
.lt .opsi-bantuan .pilihan small{font-size:11px;font-weight:500}
.lt .opsi-bantuan .pilihan:has(input:checked) small{color:#daf1e4}
.lt .opsi-bantuan .pilihan:focus-within{outline:3px solid #f2b33d}
.lt .hp .tiga .pilihan{padding:10px 4px}
.lt .hp .tiga .pilihan:has(input:checked){background:#14211b;border-color:#14211b;color:white}
.lt .hp .tiga .pilihan:has(input:checked) small{color:#e3f3e8}
.lt #buat-tiket [hidden]{display:none}
</style>
@endpush
@php
$panduan = [
    'scan'=>['Jadi PDF, dikirim ke Anda','Contoh: SK yudisium, 45 lembar, gabungkan menjadi satu PDF.','Lampiran pendukung (opsional)'],
    'hubungi_camaba'=>['Telepon atau WhatsApp','Contoh: konfirmasi jadwal wawancara dan beri tahu lokasi.','Daftar camaba (Excel)'],
    'hubungi_mahasiswa'=>['Telepon atau WhatsApp','Contoh: minta mahasiswa mengambil surat rekomendasi.','Daftar mahasiswa (Excel)'],
    'hubungi_alumni'=>['Telepon atau WhatsApp','Contoh: undang alumni untuk mengisi survei lulusan.','Daftar alumni (Excel)'],
    'telepon_keluar'=>['Ke instansi lain','Tulis nomor tujuan, nama instansi, dan maksud panggilan.','Ceklis dokumen (opsional)'],
    'lainnya'=>['Tulis kebutuhan Anda','Jelaskan bantuan yang dibutuhkan.','Lampiran (opsional)'],
];
@endphp
<form method="post" action="{{ route('tiket.baru') }}" enctype="multipart/form-data" class="flow" id="buat-tiket">@csrf
<h3>Pilih jenis bantuan</h3>
<div class="opsi-bantuan">
@foreach($jenis as $id=>$nama)
<label class="pilihan"><input required type="radio" name="jenis" value="{{ $id }}" data-contoh="{{ $panduan[$id][1] }}" data-judul="{{ $panduan[$id][2] }}" @checked(old('jenis','scan')===$id)>
<strong>{{ $nama }}</strong><small>{{ $panduan[$id][0] }}</small></label>
@endforeach
</div>
<label>Rincian<textarea name="rincian" maxlength="6000" placeholder="Jelaskan bantuan yang dibutuhkan" required>{{ old('rincian') }}</textarea></label>
<label id="jumlah"><span>Jumlah pekerjaan atau lembar</span><input type="number" min="1" max="1000000" name="progres_total" value="{{ old('progres_total',1) }}"></label>
<div id="fisik" class="pilihan"><b>Dokumen fisik</b><small>Antarkan ke meja layanan terpadu. Sebutkan kode tiket setelah mengirim permintaan ini.</small></div>
<label><span id="jenis-lampiran">Lampiran (opsional)</span><input type="file" name="lampiran" accept=".xlsx,.pdf,.png,.jpg,.jpeg,.webp"></label>
<div id="panduan-kontak">
<a href="{{ route('tiket.contoh-kontak') }}">Unduh templat kontak XLSX</a>
<small>Isi kolom nama, nim_atau_kode, dan no_wa. Maksimal 5.000 kontak dalam satu lembar. Jumlah pekerjaan dihitung dari isi Excel.</small>
</div>
<small>Lampiran maksimal 10 MB. Format XLSX, PDF, JPG, PNG, atau WebP.</small>
<h3>Dibutuhkan kapan?</h3>
<div class="tiga">
@foreach(['hari_ini'=>'Hari ini','besok'=>'Besok','minggu_ini'=>'Minggu ini'] as $id=>$label)
<label class="pilihan"><input type="radio" name="tenggat" required value="{{ $id }}" @checked(old('tenggat','besok')===$id)>{{ $label }}<small>{{ $tenggat[$id]->translatedFormat('d M') }}</small></label>
@endforeach
</div>
<label><input type="checkbox" name="mendesak" value="1" @checked(old('mendesak'))> Mendesak</label>
<div class="sticky"><button class="btn">Kirim ke layanan terpadu</button></div>
</form>
@push('scripts')
<script>
{
    const form = document.getElementById('buat-tiket');
    function petunjukTiket() {
        const jenis = form.querySelector('[name=jenis]:checked');
        if (!jenis) return;
        const kontak = jenis.value.startsWith('hubungi_');
        const excel = /\.xlsx$/i.test(form.elements.lampiran.files[0]?.name ?? '');
        form.elements.rincian.placeholder = jenis.dataset.contoh;
        form.querySelector('#jenis-lampiran').textContent = jenis.dataset.judul;
        form.querySelector('#panduan-kontak').hidden = !kontak;
        form.querySelector('#fisik').hidden = jenis.value !== 'scan';
        form.querySelector('#jumlah span').textContent = jenis.value === 'scan' ? 'Jumlah lembar' : (kontak ? 'Jumlah kontak' : 'Jumlah pekerjaan');
        form.querySelector('#jumlah').hidden = kontak && excel;
        form.elements.progres_total.disabled = kontak && excel;
    }
    form.addEventListener('change', petunjukTiket);
    petunjukTiket();
}
</script>
@endpush
@else
<div class="flow">
<nav class="tiga">
@foreach($statuses as $id=>$label)
<a href="{{ request('status')===$id?'/tiket':'?status='.$id }}" class="{{ request('status')===$id?'on':'' }}">{{ $label }}<strong>{{ $id==='selesai'?$jumlahSelesai:count($daftar[$id]??[]) }}</strong></a>
@endforeach
</nav>
@if(request('status'))<a href="/tiket">Tampilkan semua tiket</a>@endif
@if($daftar->isNotEmpty())<div>@include('layouts.unduh')</div>@endif
@foreach($statuses as $status=>$teks)
@if(!request('status')||request('status')===$status)
@foreach($daftar[$status]??[] as $item)
@include('layanan.kartu-tiket')
@endforeach
@endif
@endforeach
@if($daftar->isEmpty()||(request('status')&&!isset($daftar[request('status')])))<div class="kosong">Belum ada tiket.</div>@endif
<a href="/panel">← Kembali ke panel</a>
<div class="sticky"><a class="btn" href="{{ route('tiket.saya',['baru'=>1]) }}">＋ Minta bantuan</a></div>
</div>
@endif
</section>
@endif
</div>
@endsection
