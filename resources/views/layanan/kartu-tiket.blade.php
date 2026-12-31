@php
    $aktif = $status !== 'selesai';
    $terlambat = $aktif && $item->tenggat->toDateString() < now('Asia/Makassar')->toDateString();
    $edit = $status === 'proses' && $staf && auth()->id() === $item->petugas_id;
    $tautan = route($staf ? 'tiket.panel.kontak' : 'tiket.kontak', $item->id);
    $labelKontak = ['belum'=>'Belum','terhubung'=>'Terhubung','tidak_aktif'=>'Tidak aktif'];
    $versi = $item->versi(isset($kontak) ? $kontak->getCollection() : null);
    $ulangi = old('versi') === $versi;
@endphp
<article class="card flow ringkas">
<div class="between">
<span class="pill {{ $terlambat || ($aktif && $item->mendesak) ? 'merah' : ($status==='proses'?'kuning':'') }}">
{{ $aktif && $item->mendesak?'Mendesak · ':'' }}{{ $terlambat?'Lewat tenggat':$teks }}
</span><small>{{ $item->kode }} · @if($aktif)Tenggat {{ $item->tenggat->locale('id')->translatedFormat('d M Y') }}@else Selesai {{ $item->updated_at?->tz('Asia/Makassar')->locale('id')->translatedFormat('d M Y H.i') }} WITA @endif</small>
</div>
<div><h3>{{ $jenis[$item->jenis] }}</h3><p>{{ $item->rincian }}</p>
@if($staf)<small>{{ $item->namaPemohon() }} · {{ $item->unitPemohon() }}</small>
@unless($item->pemohon_id)<small>Diajukan tanpa login. Nomornya <a href="tel:+{{ $item->no_wa }}">0{{ substr($item->no_wa, 2) }}</a></small>@endunless
@endif
@if($item->lampiran_path)<a href="{{ berkas($item->lampiran_path) }}">Buka lampiran</a>@endif
</div>
@if($status==='belum')
@if($staf)
<form method="post" action="{{ route('tiket.ambil',$item->id) }}">@csrf<button class="btn" style="width:100%">Ambil tiket</button></form>
@if(!$item->pemohon_id && $item->dapatDibatalkan())
<details><summary>Hapus permintaan</summary>
<form method="post" action="{{ route('tiket.hapus',$item->id) }}" class="flow">@csrf
<small>Untuk permintaan ganda atau yang bukan dari pegawai. Pemohon tidak dapat mengecek kodenya lagi.</small>
<button class="btn danger">Ya, hapus {{ $item->kode }}</button></form></details>
@endif
@else
<small>{{ $item->jenis==='scan'?'Antarkan dokumen fisik ke meja layanan terpadu dan sebutkan kode tiket ini.':'Menunggu diambil petugas layanan terpadu' }}</small>
@if($item->dapatDibatalkan())
<details><summary>Batalkan permintaan</summary>
<form method="post" action="{{ route('tiket.batal',$item->id) }}" class="flow">@csrf
<small>Tiket akan hilang dari daftar petugas dan tidak dapat dikembalikan.</small>
<button class="btn danger">Ya, batalkan {{ $item->kode }}</button></form></details>
@endif
@endif
@else
<div>
<small>{{ $item->progres_selesai }} dari {{ $item->progres_total }} {{ $item->satuan() }} · dikerjakan {{ $item->petugas?->name }}</small>
<progress aria-label="Progres" value="{{ $item->progres_selesai }}" max="{{ max(1,$item->progres_total) }}"></progress>
@if($item->kontak_count)
<small>{{ $item->terhubung }} terhubung · {{ $item->tidak_aktif }} tidak aktif · {{ $item->kontak_count - $item->terhubung - $item->tidak_aktif }} belum</small>
@endif
</div>
@if($aktif && isset($rekan) && ($edit || ($staf && auth()->user()->hasRole('super_admin'))))
<details><summary>Lepas atau alihkan tiket</summary>
<form method="post" action="{{ route('tiket.alih',$item->id) }}" class="flow">@csrf
<label>Diteruskan kepada<select name="petugas_id">
<option value="">Lepas, siapa saja dapat mengambil</option>
@foreach($rekan->except($item->petugas_id) as $id=>$nama)<option value="{{ $id }}">{{ $nama }}</option>@endforeach
</select></label>
<small>Progres dan catatan yang sudah disimpan tetap ada.</small>
<button class="btn secondary">Simpan perubahan petugas</button></form></details>
@endif
@if(!$aktif)
@if($item->catatan_hasil)<div><b>Catatan hasil</b><p style="white-space:pre-wrap">{{ $item->catatan_hasil }}</p></div>@endif
@if($item->hasil_path)<a href="{{ berkas($item->hasil_path) }}">Unduh hasil PDF</a>@endif
@if($staf)
@include('layanan.wa',['teks'=>'Kirim hasil lewat WhatsApp','url'=>whatsapp($item->pemohon_id?'tiket':'bantuan',$item->id,$item->nomorPemohon(),['nama'=>$item->namaPemohon(),'kode'=>$item->kode]+($item->pemohon_id?[]:['tautan'=>$item->tautanHasil()]))])
@endif
@endif
@if($item->kontak_count && !isset($kontak) && ($edit || !$aktif))
<a class="btn secondary" href="{{ $tautan }}">{{ $aktif?'Perbarui daftar panggilan':'Lihat hasil panggilan' }}</a>
@elseif($edit || isset($kontak))
@if(isset($kontak))
@if(!$aktif)<div><a class="btn secondary" href="{{ $tautan }}?unduh=1">Unduh semua hasil XLSX</a></div>@endif
<form method="get" class="row">
<label style="flex:1 1 210px">Cari kontak<input type="search" name="q" value="{{ request('q') }}" maxlength="100" placeholder="Nama, nomor, atau NIM"></label>
<label>Status<select name="filter">
@foreach([''=>'Semua']+$labelKontak as $nilai=>$label)
<option value="{{ $nilai }}" @selected(request('filter')===$nilai)>{{ $label }}</option>
@endforeach
</select></label>
<button class="btn secondary" style="align-self:end">Tampilkan</button>
<a href="{{ $tautan }}">Atur ulang</a>
</form>
<small>{{ $kontak->total() }} kontak · Halaman {{ $kontak->currentPage() }} dari {{ $kontak->lastPage() }}{{ $edit?' · Simpan perubahan sebelum berpindah halaman.':'' }}</small>
@else
<details @if($ulangi) open @endif><summary>Perbarui progres atau selesaikan</summary>
@endif
@if($edit)
<form action="{{ route('tiket.progres',$item->id) }}" method="post" enctype="multipart/form-data" class="flow" data-progres>@csrf
<input type="hidden" name="versi" value="{{ $versi }}">
@endif
@if(isset($kontak))
@forelse($kontak as $k)
<div class="row" style="border-top:1px solid var(--garis);padding-top:10px">
<div style="flex:1 1 180px"><b>{{ $k->nama }}</b><small>{{ $k->nim_atau_kode }}</small>
<a href="tel:{{ preg_replace('/[^0-9+]/','',$k->no_wa) }}">{{ $k->no_wa }}</a></div>
@if($edit)
<label style="flex:1 1 130px">Status<select name="kontak[{{ $k->id }}][status]" aria-label="Status {{ $k->nama }}">
@foreach($labelKontak as $nilai=>$label)
<option value="{{ $nilai }}" @selected($nilai===($ulangi?old("kontak.$k->id.status",$k->status):$k->status))>{{ $label }}</option>
@endforeach</select></label>
<label style="flex:2 1 180px">Catatan<input name="kontak[{{ $k->id }}][catatan]" maxlength="255" aria-label="Catatan {{ $k->nama }}" value="{{ $ulangi?old("kontak.$k->id.catatan",$k->catatan):$k->catatan }}"></label>
@else
<span class="pill">{{ $labelKontak[$k->status] }}</span><span style="flex:2 1 180px">{{ $k->catatan }}</span>
@endif
</div>
@empty
<div class="kosong">Tidak ada kontak yang cocok.</div>
@endforelse
@else
<label>Sudah dikerjakan<input type="number" min="0" name="progres_selesai" value="{{ $ulangi?old('progres_selesai'):$item->progres_selesai }}"></label>
<label>Total<input type="number" min="1" name="progres_total" value="{{ $ulangi?old('progres_total'):$item->progres_total }}"></label>
@endif
@if($edit)
<label>Catatan hasil<textarea maxlength="6000" name="catatan_hasil">{{ $ulangi?old('catatan_hasil'):$item->catatan_hasil }}</textarea></label>
@if($item->hasil_path)<a href="{{ berkas($item->hasil_path) }}">Lihat PDF tersimpan</a>@endif
<label>Hasil PDF<input type="file" name="hasil" accept=".pdf"></label>
<div class="row" style="position:sticky;bottom:0;background:white;padding:12px 0"><button class="btn secondary">{{ isset($kontak)?'Simpan status panggilan':'Perbarui' }}</button><button name="selesai" value="1" class="btn">Selesaikan tiket</button></div>
</form>
@once
@push('scripts')
<script>
{
    const berubah = new Set();
    for (const form of document.querySelectorAll('[data-progres]')) {
        form.addEventListener('input', () => berubah.add(form));
        form.addEventListener('submit', () => berubah.delete(form));
    }
    window.addEventListener('beforeunload', event => {
        if (berubah.size) {
            event.preventDefault();
            event.returnValue = true;
        }
    });
}
</script>
@endpush
@endonce
@endif
@if(isset($kontak))
{{ $kontak->links() }}
@else
</details>
@endif
@endif
@endif
</article>
