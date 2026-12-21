@extends('layouts.app')
@section('title','Katalog aset')
@section('content')
<h1>Katalog aset dan tarif</h1>
<div class="grid2">
<div class="card" style="overflow:auto">
<table><tr><th>Kode</th><th>Nama</th><th>Lokasi</th></tr>
@foreach($daftar as $item)
<tr><td><a href="?id={{ $item->id }}">{{ $item->kode }}</a></td><td>{{ $item->nama }} {{ $item->aktif?'':'(nonaktif)' }}</td><td>{{ $item->lokasi }}</td></tr>
@endforeach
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
@foreach(['aktif'=>'Aktif','bisa_dipinjam'=>'Bisa dipinjam','bisa_disewa'=>'Bisa disewa'] as $flag=>$label)
<label><input style="width:auto" type="checkbox" name="{{ $flag }}" value="1" @checked($a->$flag ?? ($flag!=='bisa_disewa'))> {{ $label }}</label>
@endforeach
<label>Tarif sewa (Rp)<input name="harga" type="number" value="{{ $a->tarif?->harga }}"></label>
<label>Per<select name="satuan"><option>hari</option><option @selected($a->tarif?->satuan==='jam')>jam</option></select></label>
<label>Dasar penetapan<input name="dasar_penetapan" value="{{ $a->tarif?->dasar_penetapan }}"></label>
<button class="btn">Simpan aset</button>
</div></form>
</div>
@if($bolehMenugaskan)
<form class="card" method="post">@csrf
<h2>Pejabat penyetuju</h2>
@foreach(\App\Domain\Aset\Aset::JENIS as $j)
<b>{{ ucfirst($j) }}</b>
@foreach($pejabat as $u)<label><input type="checkbox" style="width:auto" name="{{ $j }}[]" value="{{ $u->id }}" @checked($tugas->get($j,collect())->contains('user_id',$u->id))>{{ $u->name }}</label>@endforeach
@endforeach
<button name="penugasan" value="1" class="btn">Simpan penugasan</button>
</form>
@endif
@endsection
