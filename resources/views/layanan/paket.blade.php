@extends('layouts.app')
@section('title',$staf?'Monitoring paket masuk':'Paket saya')
@section('content')
@include('layanan.gaya')
<div class="lt flow">
<div><h1>{{ $staf?'Monitoring paket masuk':'Paket saya' }}</h1>
<p class="muted">{{ $staf?'Setiap paket tercatat dengan foto. Kabari pemilik lewat WhatsApp dan ingatkan jika paket belum diambil.':'Sebutkan kode paket saat pengambilan di Layanan Terpadu.' }}</p></div>
<section class="stats">@foreach($statistik as $judul=>$n)
<div class="card {{ $judul==='Lewat 3 hari'&&$n?'lewat':'' }}">{{ $judul }}<strong>{{ $n }}</strong></div>
@endforeach</section>
<div class="{{ $staf?'split':'' }}">
<section class="card flow">
<nav class="tabs">@foreach(['belum_diambil'=>'Belum diambil','lewat'=>'Lewat 3 hari','diambil'=>'Sudah diambil','semua'=>'Semua'] as $k=>$label)
<a href="{{ request()->fullUrlWithQuery(['status'=>$k,'page'=>1]) }}" class="{{ $status===$k?'on':'' }}">{{ $label }}</a>
@endforeach</nav>
<form class="row" method="get">
<input type="hidden" name="status" value="{{ $status }}">
<label style="flex:1 1 210px">Cari paket<input name="q" type="search" maxlength="100" value="{{ request('q') }}" placeholder="Kode, resi, kurir, atau nama"></label>
<button class="btn" style="align-self:end">Cari</button>
@if(request()->filled('q'))<a href="?status={{ $status }}">Hapus pencarian</a>@endif
</form>
@if($staf && $antrian->count())
<div class="pilihan">
<b>Pengingat seluruh paket lewat 3 hari</b>
<small>Kirim pesan di WhatsApp sebelum beralih ke paket berikutnya. Tautan dibuka satu per satu, mulai dari paket tertua.</small>
<p id="tujuan" aria-live="polite"></p>
<button type="button" class="btn secondary" id="ingatkan">Buka pengingat WhatsApp</button>
<button type="button" class="btn" id="lanjut" style="display:none">Berikutnya</button>
</div>
@push('scripts')
<script>
{
    const daftar = {{ Illuminate\Support\Js::from($antrian) }};
    const buka = document.getElementById('ingatkan'), lanjut = document.getElementById('lanjut'), tujuan = document.getElementById('tujuan');
    let posisi = 0;
    function tampilkanTujuan() {
        const paket = daftar[posisi];
        tujuan.textContent = paket ? (posisi+1)+' dari '+daftar.length+' · '+paket.kode+' · '+paket.nama : 'Semua tautan pengingat sudah dibuka.';
        buka.textContent = 'Buka pengingat WhatsApp';
        buka.disabled = !paket;
        lanjut.style.display = 'none';
    }
    tampilkanTujuan();
    buka.onclick = () => {
        const jendela = window.open(daftar[posisi].url, 'tinutuan_whatsapp');
        tampilkanTujuan();
        if (!jendela) {
            tujuan.textContent += ' · Izinkan pop-up lalu coba lagi.';
            return;
        }
        buka.textContent = 'Buka ulang';
        lanjut.textContent = posisi+1 === daftar.length ? 'Selesai' : 'Berikutnya';
        lanjut.style.display = '';
    };
    lanjut.onclick = () => {
        posisi++;
        tampilkanTujuan();
    };
}
</script>
@endpush
@endif
@if(session('buka_wa'))
<div><a class="btn" href="{{ session('buka_wa') }}" target="tinutuan_whatsapp">Buka WhatsApp untuk paket baru</a></div>
@push('scripts')<script>window.open(@json(session('buka_wa')), 'tinutuan_whatsapp')</script>@endpush
@endif
<div class="overflow"><table class="ringkas">
<thead><tr><th>Paket</th>@if($staf)<th>Pemilik</th>@endif<th>Tiba</th><th>Status</th><th>{{ $staf?'Aksi':'Serah terima' }}</th></tr></thead>
<tbody>
@forelse($daftar as $p)
@php($lama=$p->lewatTigaHari())
<tr>
<td><div class="row"><a href="{{ berkas($p->foto_path) }}"><img class="thumb" src="{{ berkas($p->foto_path) }}" alt="Foto paket"></a><div><b>{{ $p->kode }}</b><small>{{ $p->kurir }} · {{ $p->resi }}</small></div></div></td>
@if($staf)<td><b>{{ $p->nama }}</b><small>{{ $p->unit }}</small></td>@endif
<td>{{ $p->tiba_pada->tz('Asia/Makassar')->translatedFormat('d M H.i') }} <small>{{ $p->tiba_pada->locale('id')->diffForHumans() }}</small></td>
<td><span class="pill {{ $lama?'merah':(!$p->wa_dikirim_pada&&!$p->diambil_pada?'kuning':'') }}">{{ $p->diambil_pada?'Diambil':($lama?'Lewat 3 hari':($p->wa_dikirim_pada?'WA dibuka':'Belum diambil')) }}</span>
@if($p->wa_pengingat_terakhir)<small>Pengingat dibuka {{ $p->wa_pengingat_terakhir->locale('id')->diffForHumans() }}</small>@endif
</td>
<td>
@if($p->diambil_pada)
{{ $p->diambil_oleh }} <small>{{ $p->diambil_pada->tz('Asia/Makassar')->translatedFormat('d M H.i') }}</small>
@if($staf && $p->foto_serah_path)<a href="{{ berkas($p->foto_serah_path) }}">Bukti foto</a>@endif
@elseif($staf)
<div class="flow" style="min-width:112px">
@include('layanan.wa',['url'=>whatsapp($lama?'pengingat':'paket',$p->id,$p->no_wa,$p->only('nama','kurir','resi','kode')),'teks'=>$lama?'Ingatkan lagi':'WhatsApp'])
<details @if(old('paket_id')==$p->id) open @endif><summary>Serahkan</summary>
<form class="flow" method="post" action="{{ route('paket.serah',$p->id) }}" enctype="multipart/form-data" style="width:205px">@csrf
<input type="hidden" name="paket_id" value="{{ $p->id }}">
<small>Cocokkan kode {{ $p->kode }} dan catat nama orang yang menerima paket.</small>
<label>Nama pengambil<input name="diambil_oleh" maxlength="255" value="{{ old('paket_id')==$p->id?old('diambil_oleh'):$p->nama }}" required></label>
<label>Foto serah terima<input type="file" name="foto_serah" accept="image/jpeg,image/png,image/webp" required></label>
<button class="btn">Catat serah terima</button></form></details></div>
@else
Belum diserahkan
@endif
</td></tr>
@empty
<tr><td colspan="5" class="kosong">Belum ada paket di kategori ini.</td></tr>
@endforelse
</tbody></table></div>
{{ $daftar->links() }}
</section>
@if($staf)
<aside class="card">
<form class="flow" action="/panel/paket" method="post" enctype="multipart/form-data">@csrf
<h2>Catat paket masuk</h2>
<label>Foto paket dan label resi<input type="file" name="foto" required accept="image/jpeg,image/png,image/webp"></label>
<div class="grid2">
<label>Kurir<input name="kurir" list="kurir" required value="{{ old('kurir') }}"><datalist id="kurir"><option>J&amp;T</option><option>JNE</option><option>SiCepat</option><option>Pos Indonesia</option></datalist></label>
<label>No. resi<input name="resi" required value="{{ old('resi') }}"></label></div>
<label>Pemilik<input id="cari" type="search" placeholder="Cari nama atau NIP"></label>
<select name="pemilik_pegawai_id" id="pemilik" aria-label="Pilih pemilik" required size="5">
@foreach($pegawai as $p)<option value="{{ $p->id }}" @selected(old('pemilik_pegawai_id')==$p->id)>{{ $p->nama }} · {{ $p->nip }}</option>@endforeach
</select>
<small>Pesan WhatsApp memuat nama pemilik, kurir, resi dan kode ambil.</small>
<button class="btn" name="kirim" value="1">Simpan dan kirim WhatsApp</button>
<button class="btn secondary" name="kirim" value="0">Simpan tanpa mengirim</button>
</form>
</aside>
@push('scripts')
<script>
document.getElementById('cari').oninput=function(){
 const daftar=document.getElementById('pemilik');
 daftar.selectedIndex=-1;
 for (const opsi of daftar.options) opsi.hidden=!opsi.textContent.toLowerCase().includes(this.value.toLowerCase());
}
</script>
@endpush
@endif
</div>
</div>
@endsection
