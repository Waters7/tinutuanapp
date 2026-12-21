@extends('kunjungan.base')
@section('title','Booking janji temu')
@push('styles')
<style>
.pilihan{display:grid;gap:10px}
.pilihan label{display:flex;gap:12px;align-items:center;border:1.5px solid #E4E9E5;border-radius:16px;background:white;padding:14px}
.pilihan label:has(input:checked){border-color:#1F6B4A;box-shadow:inset 0 0 0 1px #1F6B4A}
.pilihan b{display:grid;place-items:center;width:48px;height:48px;background:#E8F1EC;color:#1F6B4A;border-radius:14px}
.pilihan label:has(input:checked) b{background:#1F6B4A;color:#fff}
.pilihan input{margin-left:auto;accent-color:#1F6B4A}
.pilihan small{display:block;font-weight:500;color:#55655D}
#hari,#jam{display:grid;grid-template-columns:repeat(5,1fr);gap:6px}
#jam{grid-template-columns:repeat(3,1fr)}
#hari button,#jam button{padding:10px 3px;font-size:13px;font-weight:700}
#hari button:disabled,#jam button:disabled{background:#E3E7E4;text-decoration:line-through}
#hari button.on,#jam button.on{background:#1F6B4A;color:#fff}
#back{border:0;font-size:22px;padding:5px}
.progress{display:flex;gap:6px;margin-top:8px}
.progress span{flex:1;background:#DCE3DE;height:6px;border-radius:6px}
.progress span.on{background:#1F6B4A}
</style>
@endpush
@section('content')
<form class="mobile" action="/booking" method="post" id="booking">
    @csrf
    <header>
        <div class="row between" style="margin-bottom:12px">
            <img class="logo" src="/brand/logo.png" alt="Poltekkes Kemenkes Manado" id="logo">
            <button type="button" id="back" hidden aria-label="Kembali ke langkah sebelumnya">←</button>
            <span class="brand">TINUTUAN</span>
        </div>
        <p class="tiny">Janji temu · langkah <span id="langkah">1</span> dari 3</p>
        <div class="progress"><span class="on"></span><span></span><span></span></div>
    </header>
    <main>
        <section id="s1" class="stack">
            <h1>Mau bertemu siapa?</h1>
            <input type="search" placeholder="Cari pejabat atau unit" id="cari" aria-label="Cari pejabat atau unit">
            <div class="pilihan">
                @forelse($tujuan as $t)
                <label>
                    <b>{{ strtoupper(implode('',array_map(fn($s)=>mb_substr($s,0,1),array_slice(explode(' ',$t->jabatan ?: $t->nama),0,3)))) }}</b>
                    <span>{{ $t->jabatan ?: 'Pegawai' }}<small>{{ $t->nama }}</small></span>
                    <input type="radio" name="pegawai_tujuan_id" value="{{ $t->id }}" data-nama="{{ $t->jabatan }} · {{ $t->nama }}" @checked(old('pegawai_tujuan_id')==$t->id)>
                </label>
                @empty
                <p>Belum ada pegawai yang tersedia.</p>
                @endforelse
                <p id="kosong" hidden>Pegawai tidak ditemukan.</p>
            </div>
            <a href="/booking/status">Sudah punya kode? Cek status booking →</a>
        </section>
        <section id="s2" class="stack" hidden>
            <h1>Kapan Anda datang?</h1>
            <div class="card" id="tujuan"></div>
            <b>Pilih tanggal</b>
            <div id="hari"></div>
            <p class="tiny">Hanya hari kerja. Tanggal dicoret saat libur atau tidak tersedia.</p>
            <b>Pilih jam · WITA</b>
            <div id="jam"></div>
            <p class="tiny">Setiap janji 30 menit. Jam dicoret sudah terisi atau telah lewat.</p>
            <input type="hidden" name="jadwal_usulan" id="jadwal">
        </section>
        <section id="s3" class="stack" hidden>
            <h1>Data Anda</h1>
            <div class="card" id="konfirmasi"></div>
            <label>Anda datang sebagai<select name="kategori" id="kategori">
                @foreach(\App\Domain\Kunjungan\FormKunjungan::KATEGORI as $k=>$n)
                <option value="{{ $k }}" @selected(old('kategori','mitra')===$k)>{{ $n }}</option>
                @endforeach
            </select></label>
            <label>Nama lengkap<input required name="nama" maxlength="150" value="{{ old('nama') }}"></label>
            <label><span id="label"></span><input id="instansi" name="instansi" value="{{ old('instansi',old('nim',old('kode_pendaftar'))) }}"></label>
            <label>Nomor WhatsApp<input type="tel" required name="no_wa" placeholder="08…" value="{{ old('no_wa') }}"></label>
            <label>Keperluan<textarea required name="keperluan" rows="3" maxlength="255">{{ old('keperluan') }}</textarea></label>
        </section>
    </main>
    <footer>
        <p class="tiny" role="status" id="ringkas" style="margin-bottom:8px"></p>
        <button class="btn" type="button" id="next">Lanjut pilih jadwal</button>
    </footer>
</form>
<script>
const el=id=>document.getElementById(id),next=el('next'),form=el('booking'),ringkas=el('ringkas');
let step=1,pegawai=null;
const aktif=(container,btn)=>{for(const b of container.children)b.classList.toggle('on',b===btn)};
function pilih(){
    pegawai=form.querySelector('input[name=pegawai_tujuan_id]:checked');
    next.disabled=!pegawai;
    ringkas.textContent=pegawai?.dataset.nama||'';
    el('tujuan').textContent='Bertemu '+ringkas.textContent;
}
document.querySelectorAll('.pilihan input').forEach(i=>i.onchange=pilih);
pilih();
el('cari').oninput=e=>{
    const cari=e.target.value.trim().toLowerCase();
    document.querySelectorAll('.pilihan label').forEach(l=>l.hidden=!l.textContent.toLowerCase().includes(cari));
    el('kosong').hidden=!!document.querySelector('.pilihan label:not([hidden])');
};
function tombol(parent,text,disabled,klik){
    const b=document.createElement('button');
    b.textContent=text;b.type='button';b.disabled=disabled;
    b.onclick=()=>{aktif(parent,b);klik()};
    parent.appendChild(b);
}
function waktu(d){
    next.disabled=true;el('jam').replaceChildren();el('jadwal').value='';
    ringkas.textContent='Pilih waktu kedatangan';
    Object.entries(d.jam).forEach(([j,bisa])=>tombol(el('jam'),j.replace(':','.'),!bisa,()=>{
        el('jadwal').value=d.tanggal+'T'+j;
        ringkas.textContent=d.label+' · '+j+' WITA';
        el('konfirmasi').textContent=pegawai.dataset.nama+' · '+ringkas.textContent;
        next.disabled=false;
    }));
}
async function jadwal(){
    el('hari').replaceChildren();el('jam').replaceChildren();next.disabled=true;
    ringkas.textContent='Memeriksa ketersediaan jadwal…';
    try{
        const r=await fetch('/booking/jadwal/'+pegawai.value);
        if(!r.ok)throw Error();
        const data=await r.json();
        data.forEach(d=>tombol(el('hari'),d.label,!Object.values(d.jam).some(Boolean),()=>waktu(d)));
        ringkas.textContent='Pilih tanggal kedatangan';
        el('hari').querySelector('button:enabled')?.click();
    }catch{ringkas.textContent='Jadwal belum dapat dimuat. Kembali dan coba lagi.'}
}
function tampil(n){
    step=n;
    [1,2,3].forEach(i=>el('s'+i).hidden=i!==n);
    document.querySelectorAll('.progress span').forEach((bar,i)=>bar.classList.toggle('on',i<n));
    el('back').hidden=n===1;el('logo').hidden=n!==1;
    next.textContent=['','Lanjut pilih jadwal','Lanjut isi data','Kirim permintaan'][n];
    el('langkah').textContent=n;
    if(n===1)pilih();
    if(n===2)jadwal();
    if(n===3)ringkas.textContent='';
    window.scrollTo(0,0);
}
function kategori(){
    const kat=el('kategori').value;
    el('label').textContent=({mitra:'Instansi',tamu:'Instansi atau asal (opsional)',wali:'Nama dan NIM mahasiswa',camaba:'Kode pendaftar (opsional)'})[kat]||'NIM';
    el('instansi').name=['mahasiswa','alumni'].includes(kat)?'nim':kat==='camaba'?'kode_pendaftar':'instansi';
    el('instansi').required=el('instansi').name==='nim';
}
el('kategori').onchange=()=>{el('instansi').value='';kategori()};
kategori();
el('back').onclick=()=>tampil(step-1);
next.onclick=()=>step===3?form.requestSubmit():tampil(step+1);
form.onsubmit=e=>{if(step!==3)e.preventDefault();else next.disabled=true};
</script>
@endsection
