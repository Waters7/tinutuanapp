@extends('kunjungan.base')
@section('title','Daftar kunjungan')
@section('content')
<div class="wrap" style="max-width:1100px;margin:auto">
    <div class="row between">
        <a class="btn secondary" href="{{ $vip?'/panel/kunjungan':'/kiosk' }}">← Kembali</a>
        <span class="brand">TINUTUAN</span>
    </div>
    <h1>{{ $vip?'Catat tamu VIP':'Kunjungan · '.\App\Domain\Kunjungan\FormKunjungan::KATEGORI[$kategori] }}</h1>
    <form autocomplete="off" method="post" enctype="multipart/form-data" action="{{ $vip?'/panel/kunjungan/vip':'/kiosk/kunjungan' }}" class="stack">
        @csrf
        <input type="hidden" name="kategori" value="{{ $kategori }}">
        <div class="grid collapse">
            <section class="stack card">
                <h2>Identitas pengunjung</h2>
                @if(in_array($kategori,['alumni','mahasiswa']))
                <label>NIM<input name="nim" id="nim" value="{{ old('nim') }}" required maxlength="30" inputmode="numeric"></label>
                <p class="tiny" id="cari">Masukkan NIM untuk mengisi data otomatis.</p>
                @elseif($kategori==='camaba')
                <label>Kode pendaftar (opsional)<input name="kode_pendaftar" value="{{ old('kode_pendaftar') }}"></label>
                @else
                <label>{{ $kategori==='wali'?'Nama dan NIM mahasiswa':'Instansi atau asal' }}<input name="instansi" value="{{ old('instansi') }}"></label>
                @endif
                <label>Nama lengkap<input id="nama" name="nama" required maxlength="150" value="{{ old('nama') }}"></label>
                <label>Nomor WhatsApp (opsional)<input type="tel" placeholder="08…" name="no_wa" value="{{ old('no_wa') }}"></label>
            </section>
            <section class="card stack">
                <h2>Tujuan kunjungan</h2>
                @unless($vip)
                <label>Jenis layanan<select name="jenis_layanan_id" id="jenis">
                    <option value="">Bertemu pegawai atau keperluan lain</option>
                    @foreach($jenis as $j)<option @selected(old('jenis_layanan_id')==$j->id) value="{{ $j->id }}">{{ $j->nama }}</option>@endforeach
                </select></label>
                @endunless
                <label>Pegawai tujuan (opsional)<select name="pegawai_tujuan_id">
                    <option value="">Pilih pegawai</option>
                    @foreach($pegawai as $p)<option @selected(old('pegawai_tujuan_id')==$p->id) value="{{ $p->id }}">{{ $p->nama }} · {{ $p->jabatan }}</option>@endforeach
                </select></label>
                <label>Keperluan<input id="keperluan" name="keperluan" value="{{ old('keperluan') }}" maxlength="255" required></label>
                <label>Foto {{ $vip?'tamu VIP':'(opsional)' }}<input name="foto" type="file" accept="image/jpeg,image/png,image/webp" capture="user" @required($vip)></label>
            </section>
        </div>
        <button class="btn">Catat kunjungan</button>
    </form>
</div>
<style>.btn,input,select{min-height:64px!important}</style>
<script>
const nim=document.getElementById('nim'),nama=document.getElementById('nama'),cari=document.getElementById('cari');
let t;
nim?.addEventListener('input',()=>{
    clearTimeout(t);
    nama.value='';
    const kode=nim.value.trim();
    if(kode.length<4)return;
    t=setTimeout(async()=>{
        cari.textContent='Mencari data…';
        try{
            const r=await fetch('/kiosk/nim?nim='+encodeURIComponent(kode),{headers:{Accept:'application/json'}});
            const d=await r.json();
            if(nim.value.trim()!==kode)return;
            if(!d.nama)throw Error();
            nama.value=d.nama;
            cari.textContent='Data ditemukan · '+(d.prodi||'');
        }catch{cari.textContent='Data belum ditemukan. Silakan isi nama secara manual.'}
    },500);
});
document.getElementById('jenis')?.addEventListener('change',function(){
    document.getElementById('keperluan').value=this.value?this.selectedOptions[0].text:'';
});
</script>
@endsection
