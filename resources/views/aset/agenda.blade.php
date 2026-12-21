@extends('layouts.app')
@section('title','Agenda akademik')
@section('content')
<h1>Agenda akademik</h1>
<div class="grid2">
<div class="card" style="overflow:auto">
<table><tr><th>Judul</th><th>Tanggal</th><th>Sumber</th></tr>
@foreach($agenda as $item)
<tr><td>@if(in_array($item->sumber,['manual','impor']))<a href="?id={{ $item->id }}">{{ $item->judul }}</a>@else{{ $item->judul }}@endif</td><td>{{ $item->mulai }} – {{ $item->selesai }}</td><td>{{ $item->sumber }}</td></tr>
@endforeach
</table><p><a href="/panel/kalender">+ Tambah agenda</a></p>
</div>
<form class="card" method="post">@csrf
<input type="hidden" name="id" value="{{ $a->id }}">
<label>Judul<input name="judul" required value="{{ old('judul',$a->judul) }}"></label>
<label>Jenis<select name="jenis">@foreach(\App\Domain\Kalender\Agenda::JENIS as $j)<option @selected($a->jenis===$j)>{{ $j }}</option>@endforeach</select></label>
<div class="grid2">
@foreach(['mulai','selesai'] as $k)<label>{{ ucfirst($k) }}<input type="date" name="{{ $k }}" value="{{ old($k,$a->$k) }}" required></label>@endforeach
<label>Kode prodi<input name="prodi_kode" value="{{ $a->prodi_kode }}" placeholder="Semua prodi"></label>
<label>Warna<input name="warna" type="color" value="{{ $a->warna ?? '#1f6b4a' }}"></label>
</div>
<label><input type="checkbox" name="memblokir_layanan" style="width:auto" value="1" @checked($a->memblokir_layanan)> Tutup booking dan peminjaman</label>
<button class="btn">Simpan</button>
@if($a->exists)<button name="hapus" value="1" class="btn danger" onclick="return confirm('Hapus agenda ini?')">Hapus</button>@endif
</form></div>
<form class="card" method="post" enctype="multipart/form-data">@csrf
<label>Impor XLSX<input type="file" name="excel" accept=".xlsx" required></label>
<p>Urutan kolom setelah baris judul adalah judul, jenis, mulai, selesai, tutup layanan (1/0), kode prodi. Gunakan tanggal YYYY-MM-DD.</p><button class="btn">Impor agenda</button>
</form>
@endsection
