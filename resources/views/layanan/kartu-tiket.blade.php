<article class="card flow ringkas">
<div class="between">
<span class="pill {{ $item->mendesak&&$status!=='selesai'?'merah':($status==='proses'?'kuning':'') }}">
{{ $item->mendesak&&$status!=='selesai'?'Mendesak · ':'' }}{{ $staf?$item->tenggat->locale('id')->translatedFormat('d M'):$teks }}
</span><small>{{ $item->kode }} @if(!$staf) · {{ $item->tenggat->translatedFormat('d M') }} @endif</small>
</div>
<div><h3>{{ $jenis[$item->jenis] }}</h3><p>{{ $item->rincian }}</p>
@if($staf)<small>{{ $item->pemohon->name }} · {{ $item->pemohon->pegawai?->jabatan }}</small>@endif
@if($item->lampiran_path)<a href="{{ berkas($item->lampiran_path) }}">Buka lampiran</a>@endif
</div>
@if($status==='belum')
@if($staf)
<form method="post" action="/panel/tiket/{{ $item->id }}/ambil">@csrf<button class="btn" style="width:100%">Ambil tiket</button></form>
@else
<small>Menunggu diambil petugas layanan terpadu</small>
@endif
@else
<div>
<small>{{ $item->progres_selesai }} dari {{ $item->progres_total }} · dikerjakan {{ $item->petugas?->name }}</small>
<progress value="{{ $item->progres_selesai }}" max="{{ max(1,$item->progres_total) }}"></progress>
@if($item->kontak->count())
<small>{{ $item->kontak->where('status','terhubung')->count() }} terhubung · {{ $item->kontak->where('status','tidak_aktif')->count() }} tidak aktif · {{ $item->kontak->where('status','belum')->count() }} belum</small>
@endif
</div>
@if($status==='proses'&&$staf&&auth()->id()==$item->petugas_id)
<details><summary>Perbarui progres atau selesaikan</summary>
@if($item->kontak->count())
@foreach($item->kontak->chunk(100) as $bagian)
@if($loop->count>1)
<details><summary>Daftar panggilan {{ $loop->iteration }}</summary>
@endif
<form action="/panel/tiket/{{ $item->id }}/progres" method="post" enctype="multipart/form-data" class="flow">@csrf
@foreach($bagian as $k)
<div><b>{{ $k->nama }}</b><small>{{ $k->nim_atau_kode }} · {{ $k->no_wa }}</small>
<select name="kontak[{{ $k->id }}][status]" aria-label="Status {{ $k->nama }}">@foreach(['belum'=>'Belum','terhubung'=>'Terhubung','tidak_aktif'=>'Tidak aktif'] as $nilai=>$label)
<option value="{{ $nilai }}" @selected($nilai===$k->status)>{{ $label }}</option>
@endforeach</select>
<input name="kontak[{{ $k->id }}][catatan]" placeholder="Catatan" value="{{ $k->catatan }}"></div>
@endforeach
<button class="btn secondary">Simpan status panggilan</button></form>
@if($loop->count>1)</details>@endif
@endforeach
@endif
<form action="/panel/tiket/{{ $item->id }}/progres" method="post" enctype="multipart/form-data" class="flow">@csrf
@if(!$item->kontak->count())
<label>Sudah dikerjakan<input type="number" min="0" name="progres_selesai" value="{{ $item->progres_selesai }}"></label>
<label>Total<input type="number" min="1" name="progres_total" value="{{ $item->progres_total }}"></label>
@endif
<label>Catatan hasil<textarea name="catatan_hasil">{{ $item->catatan_hasil }}</textarea></label>
<label>Hasil PDF<input type="file" name="hasil" accept=".pdf"></label>
<div class="row"><button class="btn secondary">Perbarui</button><button name="selesai" value="1" class="btn">Selesai</button></div>
</form></details>
@elseif($status==='selesai')
@if($item->catatan_hasil)<p>{{ $item->catatan_hasil }}</p>@endif
@if($item->hasil_path)<a href="{{ berkas($item->hasil_path) }}">Unduh hasil PDF</a>@endif
@if($item->kontak->count())
<details><summary>Lihat hasil panggilan</summary>
@foreach($item->kontak as $k)
<p>{{ $k->nama }} · {{ str_replace('_',' ',$k->status) }}<small>{{ $k->catatan }}</small></p>
@endforeach</details>
@endif
@if($staf)
@include('layanan.wa',['url'=>whatsapp('tiket',$item->id,$item->pemohon->pegawai?->no_wa,['nama'=>$item->pemohon->name,'kode'=>$item->kode])])
@endif
@endif
@endif
</article>