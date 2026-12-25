@extends('layouts.app')
@section('title','Pengaturan')
@section('content')
<div class="row" style="justify-content:space-between"><div><h1>Pengaturan</h1><p class="muted">Data kampus, format dokumen dan akses pos jaga</p></div>
<a class="btn" href="/panel/master/pegawai">Kelola data master</a></div>
<section class="card stack">
<h2>Impor Excel</h2><p class="muted">Gunakan templat sesuai jenis data. Impor unit dan prodi sebelum pegawai dan mahasiswa. Pertahankan format teks untuk NIP dan NIM.</p>
<div class="row">@foreach($jenisImpor as $jenis=>$nama)<a class="btn secondary" href="/panel/contoh/{{ $jenis }}"><x-heroicon-o-arrow-down-tray width="17"/>{{ $nama }}</a>@endforeach</div>
<form method="post" class="row" style="align-items:end" enctype="multipart/form-data" action="/panel/pengaturan/impor">@csrf
<label>Jenis data<select name="tabel">@foreach($jenisImpor as $jenis=>$nama)<option value="{{ $jenis }}">{{ $nama }}</option>@endforeach</select></label>
<label style="flex:1;min-width:180px">Berkas XLSX hingga 10 MB<input name="file" type="file" accept=".xlsx" required></label>
<button class="btn">Impor data</button></form>
</section>
<section class="card stack"><h2>Format penomoran</h2><p class="muted">Gunakan {no} dan {tahun} di setiap format. Tambahkan {prefix}, {bulan_romawi} atau {tanggal} bila perlu. Pada surat keluar, kode klasifikasi menjadi awalan.</p>
@foreach($format as $item)
<form action="/panel/pengaturan/nomor" method="post" class="row" style="align-items:end">@csrf
<input type="hidden" name="jenis" value="{{ $item->jenis }}">
<label style="flex:1 1 130px">{{ ucfirst(str_replace('_',' ',$item->jenis)) }}<input name="prefix" value="{{ $item->prefix }}" required></label>
<label style="flex:3 1 240px">Format<input name="format" value="{{ $item->format }}" required></label>
<button class="btn secondary">Simpan</button></form>
@endforeach
</section>
<section class="card stack"><h2>Pos jaga</h2><p class="muted">PIN berisi 4–6 digit. Biarkan kosong untuk mempertahankan PIN pos yang sudah terdaftar.</p>
@foreach([...$pos,null] as $p)
<form method="post" action="/panel/pengaturan/pos" class="row" style="align-items:end">@csrf
<input type="hidden" name="id" value="{{ $p?->id }}">
<label style="flex:2 1 180px">Nama pos<input name="nama" type="text" placeholder="Pos baru" value="{{ $p?->nama }}" required></label>
<label style="flex:1 1 150px">PIN baru<input type="password" name="pin" inputmode="numeric" pattern="[0-9]{4,6}" autocomplete="new-password" @required(!$p)></label>
<label style="padding:12px 0"><input type="checkbox" name="aktif" value="1" @checked($p?->aktif??true)> Aktif</label>
<button class="btn {{ $p?'secondary':'' }}">{{ $p?'Simpan':'Tambah pos' }}</button></form>
@endforeach
</section>
<section class="card stack"><div class="row" style="justify-content:space-between"><h2>Aktivitas terbaru</h2><a href="{{ route('riwayat') }}">Semua aktivitas dan notifikasi →</a></div><div class="overflow"><table><thead><tr><th>Waktu (WITA)</th><th>Pengguna</th><th>Aktivitas</th></tr></thead>
<tbody>@foreach($aktivitas as $log)<tr><td>{{ \Carbon\Carbon::parse($log->created_at,'UTC')->timezone('Asia/Makassar')->format('d/m/Y H.i') }}</td><td>{{ $log->name ?? 'Sistem' }}</td><td>{{ $log->description }}</td></tr>@endforeach</tbody></table></div></section>
@endsection
