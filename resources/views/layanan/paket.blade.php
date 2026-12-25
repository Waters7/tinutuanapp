@extends('layouts.app')
@section('title',$staf?'Daftar paket':'Paket saya')
@section('content')
@include('layanan.gaya')
@push('styles')
<style>
@media(max-width:650px){
.lt .daftar-paket thead{display:none}
.lt .daftar-paket tr{display:block;padding:14px 0;border-bottom:1px solid var(--garis)}
.lt .daftar-paket td{display:block;border:0;padding:4px 0}
}
</style>
@endpush
<div class="lt flow">
<div class="between"><h1>{{ $staf?'Daftar paket':'Paket saya' }}</h1>@if($staf)<a class="btn" href="{{ route('paket.terima') }}">Terima paket</a>@endif</div>
<p class="muted">{{ $staf?'Kabari penerima lewat WhatsApp, lalu catat serah terima saat paket diambil.':'Sebutkan kode paket saat mengambilnya di lokasi yang tertulis.' }}</p>
@if(!$staf && !auth()->user()->pegawai_id)
<div class="card"><b>Akun ini belum terhubung ke data pegawai</b>
@can('kelola paket')<p class="muted">Paket untuk Anda belum dapat ditampilkan. Semua paket yang diterima ada di <a href="{{ route('paket.panel') }}">Daftar paket</a>.</p>
@else<p class="muted">Paket untuk Anda belum dapat ditampilkan. Minta super admin mengisi Data pegawai pada akun Anda di menu Pengguna.</p>@endcan</div>
@endif
@php($ringkasan=['belum_diambil'=>'Belum diambil','hari_ini'=>'Tiba hari ini','lewat'=>'Lewat 3 hari','minggu_ini'=>'Diambil minggu ini'])
<section class="stats">@foreach($ringkasan as $filter=>$judul)
<a href="?status={{ $filter }}" class="card {{ $filter==='lewat'&&$statistik[$filter]?'lewat':'' }}" @if($filter===$status) aria-current="page" style="outline:2px solid var(--hijau)" @endif>{{ $judul }}<strong>{{ $statistik[$filter] }}</strong></a>
@endforeach</section>
<section class="card flow">
<nav class="tabs">@foreach(['belum_diambil'=>'Belum diambil','lewat'=>'Lewat 3 hari','diambil'=>'Sudah diambil','semua'=>'Semua'] as $k=>$label)
<a href="{{ request()->fullUrlWithQuery(['status'=>$k,'page'=>1]) }}" class="{{ $status===$k?'on':'' }}">{{ $label }}</a>
@endforeach</nav>
@if(in_array($status,['hari_ini','minggu_ini']))<h2>{{ $ringkasan[$status] }}</h2>@endif
<form class="row" method="get">
<input type="hidden" name="status" value="{{ $status }}">
<label style="flex:1 1 210px">Cari paket<input name="q" type="search" maxlength="100" value="{{ request('q') }}" placeholder="Kode, nama, nomor HP atau kampus"></label>
<button class="btn" style="align-self:end">Cari</button>
@if(request()->filled('q'))<a href="?status={{ $status }}">Hapus pencarian</a>@endif
@include('layouts.unduh')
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
<div class="overflow"><table class="ringkas daftar-paket">
<thead><tr><th>Paket</th>@if($staf)<th>Penerima</th>@endif<th>Tiba</th><th>Status</th><th>{{ $staf?'Aksi':'Serah terima' }}</th></tr></thead>
<tbody>
@forelse($daftar as $p)
@php($lama=$p->lewatTigaHari())
<tr>
<td><div class="row"><a href="{{ berkas($p->foto_path) }}"><img class="thumb" src="{{ berkas($p->foto_path) }}" alt="Foto paket"></a><div><b>{{ $p->kode }}</b>@if($p->resi)<small>{{ $p->kurir }} · {{ $p->resi }}</small>@endif</div></div></td>
@if($staf)<td><b>{{ $p->nama_penerima }}</b><small>{{ $wa->samar($p->nomor_wa) ?? 'Nomor HP belum ada' }}</small><small>{{ $p->unit }}</small></td>@endif
<td>{{ $p->tiba_pada->tz('Asia/Makassar')->translatedFormat('d M H.i') }} <small>{{ $p->tiba_pada->locale('id')->diffForHumans() }}</small>@if($p->lokasi)<small>{{ $p->lokasi }}, diterima {{ strtolower(\App\Domain\Paket\Paket::PENERIMA[$p->diterima_sebagai] ?? 'petugas') }}</small>@endif</td>
<td><span class="pill {{ $lama?'merah':(!$p->wa_dikirim_pada&&!$p->diambil_pada?'kuning':'') }}">{{ $p->diambil_pada?'Diambil':($lama?'Lewat 3 hari':($p->wa_dikirim_pada?'WA dibuka':'Belum diambil')) }}</span>
@if($p->wa_pengingat_terakhir)<small>Pengingat dibuka {{ $p->wa_pengingat_terakhir->locale('id')->diffForHumans() }}</small>@endif
</td>
<td>
@if($p->diambil_pada)
{{ $p->diambil_oleh }} <small>{{ $p->diambil_pada->tz('Asia/Makassar')->translatedFormat('d M H.i') }}</small>
@if($p->foto_serah_path)<a href="{{ berkas($p->foto_serah_path) }}">Bukti serah terima</a>@endif
@elseif($staf)
<div class="flow" style="min-width:112px">
@include('layanan.wa',['url'=>whatsapp($lama?'pengingat':'paket',$p->id,$p->nomor_wa,$p->isiPesan()),'teks'=>$lama?'Ingatkan lagi':'WhatsApp'])
<details @if(old('paket_id')==$p->id) open @endif><summary>Serahkan</summary>
<form class="flow" method="post" action="{{ route('paket.serah',$p->id) }}" enctype="multipart/form-data" style="width:240px" data-serah>@csrf
<input type="hidden" name="paket_id" value="{{ $p->id }}">
<small>Cocokkan kode {{ $p->kode }} dan catat nama orang yang menerima paket.</small>
<label>Nama pengambil<input name="diambil_oleh" maxlength="255" value="{{ old('paket_id')==$p->id?old('diambil_oleh'):$p->nama_penerima }}" required></label>
<label data-foto>Foto serah terima<input type="file" name="foto_serah" accept="image/jpeg,image/png,image/webp" required></label>
<button type="button" class="btn secondary" data-ganti style="display:none">Gunakan tanda tangan</button>
<div data-ttd style="display:none">
<small>Tanda tangan pengambil</small>
<canvas width="640" height="320" aria-label="Tanda tangan pengambil" style="width:100%;height:auto;border:1px dashed #788c80;border-radius:10px;touch-action:none"></canvas>
<button type="button" class="btn secondary" data-hapus>Ulangi</button>
<small data-status role="status"></small>
</div>
<button class="btn">Catat serah terima</button></form></details>
<details><summary>Perbaiki data</summary>
<form class="flow" method="post" action="{{ route('paket.koreksi',$p->id) }}" style="width:240px">@csrf
<label>Nama penerima<input name="nama" maxlength="255" value="{{ $p->nama_penerima }}" required autocomplete="off"></label>
<label>Nomor HP<input name="no_hp" type="tel" maxlength="20" value="{{ $p->no_hp }}" autocomplete="off" @if(!$p->no_hp) placeholder="Memakai nomor pegawai" @endif></label>
<label>Lokasi<select name="lokasi"><option value="">Belum dicatat</option>@foreach(\App\Domain\Paket\Paket::LOKASI as $lokasi)<option @selected($p->lokasi===$lokasi)>{{ $lokasi }}</option>@endforeach</select></label>
<button class="btn secondary">Simpan perbaikan</button></form></details></div>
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
@push('scripts')
<script>
if (window.PointerEvent && window.DataTransfer && window.File) {
    for (const form of document.querySelectorAll('[data-serah]')) {
        const ganti = form.querySelector('[data-ganti]'), pad = form.querySelector('[data-ttd]');
        const status = form.querySelector('[data-status]'), file = form.elements.foto_serah;
        const canvas = pad.querySelector('canvas'), ctx = canvas.getContext('2d');
        const simpan = form.querySelector('button:not([type=button])');
        if (!ctx || !canvas.toBlob) continue;
        let tanda = false, coretan = null, bergerak = false, revisi = 0;
        function reset() {
            revisi++;
            coretan = null;
            ctx.fillStyle = 'white';
            ctx.fillRect(0,0,canvas.width,canvas.height);
            ctx.lineWidth = 4;
            ctx.lineCap = 'round';
            ctx.strokeStyle = '#14211b';
            file.value = '';
            simpan.disabled = tanda;
            status.textContent = 'Goreskan tanda tangan pada bidang di atas.';
        }
        ganti.style.display = '';
        ganti.onclick = () => {
            tanda = !tanda;
            ganti.textContent = tanda ? 'Gunakan foto' : 'Gunakan tanda tangan';
            pad.style.display = tanda ? 'block' : 'none';
            form.querySelector('[data-foto]').style.display = tanda ? 'none' : 'block';
            reset();
        };
        pad.querySelector('[data-hapus]').onclick = reset;
        const titik = e => {
            const batas = canvas.getBoundingClientRect();
            return [(e.clientX-batas.left)*canvas.width/batas.width, (e.clientY-batas.top)*canvas.height/batas.height];
        };
        canvas.onpointerdown = e => {
            if (!e.isPrimary || e.button !== 0) return;
            canvas.setPointerCapture(e.pointerId);
            ctx.beginPath();
            ctx.moveTo(...titik(e));
            coretan = e.pointerId;
            bergerak = false;
        };
        canvas.onpointermove = e => {
            if (coretan !== e.pointerId) return;
            if (!bergerak) {
                revisi++;
                bergerak = true;
                file.value = '';
            }
            ctx.lineTo(...titik(e));
            ctx.stroke();
            simpan.disabled = true;
            status.textContent = '';
        };
        canvas.onpointerup = e => {
            if (coretan !== e.pointerId) return;
            coretan = null;
            if (!bergerak) return;
            const versi = ++revisi;
            canvas.toBlob(blob => {
                if (versi !== revisi) return;
                try {
                    if (!blob) throw new Error();
                    const transfer = new DataTransfer();
                    transfer.items.add(new File([blob], 'tanda-tangan.png', {type:'image/png'}));
                    file.files = transfer.files;
                    if (!file.files.length) throw new Error();
                    simpan.disabled = false;
                    status.textContent = 'Tanda tangan siap disimpan.';
                } catch {
                    status.textContent = 'Perangkat ini tidak mendukung tanda tangan. Gunakan foto.';
                }
            }, 'image/png');
        };
        canvas.onpointercancel = reset;
    }
}
</script>
@endpush
@endif
</div>
@endsection
