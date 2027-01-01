@extends('layouts.app')
@section('title','Katalog aset')
@section('content')
<h1>Katalog aset dan tarif</h1>
<form class="row" method="get">
<input style="width:auto" type="search" name="q" maxlength="100" aria-label="Cari aset" placeholder="Kode, nama atau lokasi" value="{{ request('q') }}">
<select style="width:auto" name="jenis" aria-label="Jenis aset"><option value="">Semua jenis</option>@foreach(\App\Domain\Aset\Aset::JENIS as $j)<option value="{{ $j }}" @selected(request('jenis')===$j)>{{ ucfirst($j) }}</option>@endforeach</select>
<select style="width:auto" name="keadaan" aria-label="Keadaan aset"><option value="">Aktif dan nonaktif</option><option value="aktif" @selected(request('keadaan')==='aktif')>Aktif</option><option value="nonaktif" @selected(request('keadaan')==='nonaktif')>Nonaktif</option></select>
<button class="btn secondary">Saring</button>
@if(request()->anyFilled(['q','jenis','keadaan']))<a href="{{ route('aset.master') }}">Atur ulang</a>@endif
@include('layouts.unduh')
</form>
<div class="grid2">
<div class="card" style="overflow:auto">
<table><tr><th>Kode</th><th>Nama</th><th>Lokasi</th></tr>
@forelse($daftar as $item)
<tr @if($item->is($a)) style="background:#eaf5ee" @endif><td><a href="{{ request()->fullUrlWithQuery(['id'=>$item->id]) }}">{{ $item->kode }}</a></td><td>{{ $item->nama }} {{ $item->aktif?'':'(nonaktif)' }}<br><span class="muted">{{ $item->dipakai }} dari {{ $item->unit_jumlah }} dipakai</span></td><td>{{ $item->lokasi }}</td></tr>
@empty<tr><td colspan="3">Tidak ada aset yang sesuai.</td></tr>@endforelse
</table>
<p><a href="/panel/aset">+ Tambah aset</a></p>
</div>
<form class="card" method="post" enctype="multipart/form-data">@csrf
<input type="hidden" name="id" value="{{ $a->id }}">
<h2>{{ $a->exists?'Ubah':'Tambah' }} aset</h2>
<div class="grid2">
@foreach(['kode'=>'Kode','nama'=>'Nama','lokasi'=>'Lokasi','kapasitas'=>'Kapasitas','unit_jumlah'=>'Jumlah unit'] as $k=>$label)
<label>{{ $label }}<input name="{{ $k }}" value="{{ old($k,$a->$k ?? ($k==='unit_jumlah'?1:'')) }}" @required($k!=='kapasitas')></label>
@endforeach
<label>Jenis<select name="jenis">@foreach(\App\Domain\Aset\Aset::JENIS as $j)<option @selected($a->jenis===$j)>{{ $j }}</option>@endforeach</select></label>
<label>Foto<input type="file" name="foto" accept="image/*"></label>
@foreach(['aktif'=>'Aktif','bisa_dipinjam'=>'Bisa dipinjam','bisa_disewa'=>'Bisa disewa','tanya_kapasitas'=>'Tanyakan kapasitas yang dibutuhkan'] as $flag=>$label)
<label><input style="width:auto" type="checkbox" name="{{ $flag }}" value="1" @checked($a->$flag ?? (! in_array($flag,['bisa_disewa','tanya_kapasitas'])))> {{ $label }}</label>
@endforeach
<label>Tarif sewa (Rp)<input name="harga" type="number" value="{{ old('harga',$a->tarif?->harga) }}"></label>
<label>Per<select name="satuan"><option>hari</option><option @selected($a->tarif?->satuan==='jam')>jam</option></select></label>
<label>Dasar penetapan<input name="dasar_penetapan" value="{{ old('dasar_penetapan',$a->tarif?->dasar_penetapan) }}"></label>
<p class="muted" style="grid-column:1/-1">Tarif boleh dikosongkan. Ketua Tim Umum mengisinya saat memeriksa permohonan sewa pertama.</p>
<button class="btn">Simpan aset</button>
</div></form>
</div>
@if($a->exists)
<section class="card" style="overflow:auto">
<h2>Riwayat pemakaian {{ $a->nama }}</h2>
<table><tr><th>Kode</th><th>Pemakai</th><th>Mulai · WITA</th><th>Kondisi kembali</th></tr>
@forelse($pemakaian as $pakai)
<tr><td>{{ $pakai->kode }}</td><td>{{ $pakai->pemohon }}<br><span class="muted">{{ $pakai->instansi }}</span></td>
<td>{{ \App\Domain\Kunjungan\Layanan::waktu($pakai->mulai,'d M Y H.i') }}</td>
<td>@if($pakai->kondisi)<span class="badge">{{ ucfirst($pakai->kondisi) }}</span> {{ $pakai->catatan }} @if($pakai->km_akhir)<span class="muted">Km akhir {{ number_format($pakai->km_akhir,0,',','.') }}</span>@endif @else <span class="muted">Belum kembali</span>@endif</td></tr>
@empty<tr><td colspan="4">Belum pernah dipakai.</td></tr>@endforelse
</table></section>
@endif
@if($bolehMenugaskan)
<form class="card" method="post">@csrf
<h2>Penyetuju peminjaman</h2>
<p class="muted">Jenis yang tidak dicentang untuk siapa pun dapat disetujui semua ketua tim.</p>
@foreach(\App\Domain\Aset\Aset::JENIS as $j)
<b>{{ ucfirst($j) }}</b>
@foreach($pejabat as $u)<label><input type="checkbox" style="width:auto" name="{{ $j }}[]" value="{{ $u->id }}" @checked($tugas->get($j,collect())->contains('user_id',$u->id))>{{ $u->name }}</label>@endforeach
@endforeach
<button name="penugasan" value="1" class="btn">Simpan penugasan</button>
</form>
@endif
@endsection
