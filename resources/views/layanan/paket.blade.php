@extends('layouts.app')
@section('title',$staf?'Monitoring paket masuk':'Paket saya')
@section('content')
@include('layanan.gaya')
<div class="lt flow">
<div><h1>{{ $staf?'Monitoring paket masuk':'Paket saya' }}</h1>
<p class="muted">{{ $staf?'Setiap paket tercatat dengan foto. Kabari pemilik lewat WhatsApp dan ingatkan jika paket belum diambil.':'Sebutkan kode paket saat pengambilan di Layanan Terpadu.' }}</p></div>
@php($ringkasan=['belum_diambil'=>'Belum diambil','hari_ini'=>'Tiba hari ini','lewat'=>'Lewat 3 hari','minggu_ini'=>'Diambil minggu ini'])
<section class="stats">@foreach($ringkasan as $filter=>$judul)
<a href="?status={{ $filter }}" class="card {{ $filter==='lewat'&&$statistik[$filter]?'lewat':'' }}" @if($filter===$status) aria-current="page" style="outline:2px solid var(--hijau)" @endif>{{ $judul }}<strong>{{ $statistik[$filter] }}</strong></a>
@endforeach</section>
<div class="{{ $staf?'split':'' }}">
<section class="card flow">
<nav class="tabs">@foreach(['belum_diambil'=>'Belum diambil','lewat'=>'Lewat 3 hari','diambil'=>'Sudah diambil','semua'=>'Semua'] as $k=>$label)
<a href="{{ request()->fullUrlWithQuery(['status'=>$k,'page'=>1]) }}" class="{{ $status===$k?'on':'' }}">{{ $label }}</a>
@endforeach</nav>
@if(in_array($status,['hari_ini','minggu_ini']))<h2>{{ $ringkasan[$status] }}</h2>@endif
<form class="row" method="get">
<input type="hidden" name="status" value="{{ $status }}">
<label style="flex:1 1 210px">Cari paket<input name="q" type="search" maxlength="100" value="{{ request('q') }}" placeholder="Kode, resi, kurir, atau nama"></label>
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
@if($p->foto_serah_path)<a href="{{ berkas($p->foto_serah_path) }}">Bukti serah terima</a>@endif
@elseif($staf)
<div class="flow" style="min-width:112px">
@include('layanan.wa',['url'=>whatsapp($lama?'pengingat':'paket',$p->id,$p->no_wa,$p->only('nama','kurir','resi','kode')),'teks'=>$lama?'Ingatkan lagi':'WhatsApp'])
<details @if(old('paket_id')==$p->id) open @endif><summary>Serahkan</summary>
<form class="flow" method="post" action="{{ route('paket.serah',$p->id) }}" enctype="multipart/form-data" style="width:240px" data-serah>@csrf
<input type="hidden" name="paket_id" value="{{ $p->id }}">
<small>Cocokkan kode {{ $p->kode }} dan catat nama orang yang menerima paket.</small>
<label>Nama pengambil<input name="diambil_oleh" maxlength="255" value="{{ old('paket_id')==$p->id?old('diambil_oleh'):$p->nama }}" required></label>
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
<label>Kurir<input name="kurir" maxlength="255" value="{{ $p->kurir }}" required></label>
<label>No. resi<input name="resi" maxlength="255" value="{{ $p->resi }}" required></label>
<label>NIP pemilik<input name="nip" list="nip-pegawai" value="{{ $p->nip }}" required autocomplete="off"></label>
<small>Ketik nama atau NIP lalu pilih pegawai.</small>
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
<datalist id="nip-pegawai">@foreach($pegawai as $p)<option value="{{ $p->nip }}">{{ $p->nama }} · {{ $p->unit }}</option>@endforeach</datalist>
<aside class="card">
<form class="flow" action="{{ route('paket.baru') }}" method="post" id="masuk-paket" enctype="multipart/form-data">@csrf
<h2>Catat paket masuk</h2>
<label>Foto paket dan label resi<input type="file" name="foto" required accept="image/jpeg,image/png,image/webp"></label>
<img id="foto-paket" alt="Pratinjau label resi" style="display:none;width:100%;max-height:200px;object-fit:contain;border-radius:12px">
<div class="grid2">
<label>Kurir<input name="kurir" list="kurir" required value="{{ old('kurir') }}"><datalist id="kurir"><option>J&amp;T</option><option>JNE</option><option>SiCepat</option><option>Pos Indonesia</option></datalist></label>
<label>No. resi<input name="resi" required value="{{ old('resi') }}"></label></div>
<label>Pemilik<input id="cari" type="search" placeholder="Cari nama, NIP, atau unit"></label>
<select name="pemilik_pegawai_id" id="pemilik" aria-label="Pilih pemilik" required size="5">
@foreach($pegawai as $p)<option data-nama="{{ $p->nama }}" data-unit="{{ $p->unit }}" data-wa="{{ $p->wa }}" data-nip="{{ $p->nip }}" value="{{ $p->id }}" @selected(old('pemilik_pegawai_id')==$p->id)>{{ $p->nama }} · {{ $p->unit }} · {{ $p->nip }}</option>@endforeach
</select>
<small id="pilihan-pegawai" role="status">Pilih nama pemilik paket.</small>
<div class="pilihan"><b>Pesan WhatsApp ke pemilik</b>
<p id="pratinjau-pesan" style="margin:8px 0;white-space:pre-wrap"></p>
<small>Kode ambil dibuat saat paket disimpan. Kirim pesan dari tab WhatsApp yang terbuka.</small></div>
<button class="btn" name="kirim" id="simpan-wa" value="1">Simpan dan kirim WhatsApp</button>
<button class="btn secondary" name="kirim" value="0">Simpan tanpa mengirim</button>
</form>
</aside>
@push('scripts')
<script>
{
    const form = document.getElementById('masuk-paket');
    const daftar = document.getElementById('pemilik'), semua = Array.from(daftar.options);
    const pesan = {{ Illuminate\Support\Js::from(config('pesan.paket')) }};
    function pratinjau() {
        const data = daftar.selectedOptions[0]?.dataset;
        const isi = { nama: data?.nama || '[nama]', kurir: form.elements.kurir.value.trim() || '[kurir]', resi: form.elements.resi.value.trim() || '[resi]', kode: '[kode ambil]' };
        document.getElementById('pilihan-pegawai').textContent = data
            ? [data.nama, data.unit, data.wa ? 'WA '+data.wa : 'Nomor WhatsApp tidak valid. Simpan tanpa mengirim.'].filter(Boolean).join(' · ')
            : (daftar.options.length ? 'Pilih nama pemilik paket.' : 'Pegawai tidak ditemukan.');
        document.getElementById('simpan-wa').disabled = !data?.wa;
        document.getElementById('pratinjau-pesan').textContent = pesan.replace(/\{(\w+)\}/g, (_, k) => isi[k] ?? '');
    }
    document.getElementById('cari').oninput = function() {
        const cari = this.value.trim().toLowerCase();
        daftar.replaceChildren(...semua.filter(opsi => opsi.textContent.toLowerCase().includes(cari)));
        daftar.selectedIndex = -1;
        pratinjau();
    };
    form.addEventListener('input', pratinjau);
    pratinjau();
    const foto = document.getElementById('foto-paket');
    form.elements.foto.onchange = function() {
        if (foto.src) URL.revokeObjectURL(foto.src);
        foto.style.display = this.files.length ? 'block' : 'none';
        if (this.files.length) foto.src = URL.createObjectURL(this.files[0]);
    };
}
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
</div>
@endsection
