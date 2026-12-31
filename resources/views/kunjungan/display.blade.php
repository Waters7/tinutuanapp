@extends('kunjungan.base')
@section('title','Layar antrian')
@push('styles')
<link rel="stylesheet" href="/loket-3d.css?v={{ config('tinutuan.versi') }}">
<style>
/* Tersusun untuk TV 16:9. Satu rem mengikuti ukuran layar, sehingga susunannya sama di TV kecil maupun besar. */
body{background:#fff}
.lobi{display:grid;grid-template-columns:minmax(0,1fr);min-height:100dvh;font-size:1.05rem}
.kepala{display:flex;align-items:center;gap:1.1rem;padding:.9rem 1rem;background:#fff}
.kepala .logo{height:1.9rem}.kepala .brand{padding-left:1.1rem;border-left:1px solid #D5E0DA}.kepala .tanda{height:1.4rem!important}
.kini{display:flex;align-items:center;gap:.8rem;margin-left:auto;text-align:right;white-space:nowrap}
.kini strong{display:block;font-size:1.25rem;line-height:1.1;font-variant-numeric:tabular-nums}.kini small{color:#4A5B52;font-size:.9rem}
.keadaan{min-height:0;padding:.3em .9em .3em .75em;gap:.5em;font-size:1rem;box-shadow:none}.keadaan::before{width:.62em;height:.62em}

.panggilan{position:relative;isolation:isolate;overflow:hidden;display:flex;flex-direction:column;color:#fff;background:linear-gradient(168deg,#1F6B4A,#17523C 46%,#0E3E33)}
.panggilan>svg{position:absolute;inset:auto 0 0;z-index:-1;width:100%;height:62%;fill:#fff}.panggilan>svg path{opacity:.05}
.sorot{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1.4rem;padding:2rem 1rem;text-align:center}
.sorot h1{font-size:1.6rem;font-weight:700;letter-spacing:-.01em}.sorot.kosong-panggil h1{font-size:2.3rem;line-height:1.15;max-width:18ch;text-wrap:balance}
/* --n banyaknya huruf, supaya nomor yang panjang tetap utuh. */
.nomor{--k:min(4.2rem,calc(76vw/var(--n,5)));display:flex;gap:calc(var(--k)*.09);padding:calc(var(--k)*.17);border-radius:calc(var(--k)*.2);background:#0A1F18;box-shadow:inset 0 .3em .7em #000a,0 1px #ffffff40;perspective:60rem}
.nomor .keping{min-width:var(--k);height:calc(var(--k)*1.42);padding:0;border-radius:calc(var(--k)*.12);font-size:calc(var(--k)*1.08);font-weight:800;box-shadow:0 .12em .16em #0008}
.menuju{margin:0;padding:.55em 1.3em;border-radius:.5em;background:#F2B33D;color:#14211B;font-size:1.45rem;font-weight:800;line-height:1.2;transform-origin:50% 0}
.kosong-panggil .menuju{padding:0;background:none;color:#DCEBE3;font-size:1.25rem;font-weight:600}
.baru .menuju{animation:turun .6s 1s cubic-bezier(.3,1.4,.5,1) both}@keyframes turun{from{opacity:0;transform:rotateX(-80deg)}}

.meja{list-style:none;margin:0;padding:0 1rem 1.4rem;display:grid;gap:.75rem}
.meja li{display:grid;grid-template-columns:minmax(0,1fr) auto auto;gap:.4rem .9rem;align-items:center;padding:.6rem .7rem .8rem 1rem;border-radius:.9rem;background:#fff;color:#14211B;box-shadow:inset 0 -.3rem #D6E3DB,0 .7rem 1.2rem -.5rem #04201799}
.meja li.aktif{box-shadow:inset 0 -.3rem #F2B33D,0 0 0 .22rem #F2B33D,0 .7rem 1.2rem -.5rem #04201799}
.meja strong{display:block;font-size:1.25rem;line-height:1.25;white-space:nowrap}.meja small{font-size:.95rem;color:#4A5B52}
.meja .layar{min-width:7.6rem;height:3.4rem;padding:0 .4rem;border-radius:.5rem;gap:.18rem}
.meja .keping{min-width:1.3rem;height:2.5rem;font-size:1.6rem;border-radius:.25rem}.meja .kosong{font-size:1rem}
.meja .sisa{font-size:.95rem;font-weight:700}

.jadwal{display:flex;flex-direction:column;min-width:0;background:#fff}
.sampul-jadwal{position:relative;overflow:hidden;flex:none;display:flex;flex-direction:column;justify-content:center;height:9.5rem;padding:0 1rem;background:linear-gradient(#CFE7EF,#EEF7F8 72%,#fff)}
.sampul-jadwal>:not(.pemandangan){position:relative}
.sampul-jadwal h2{font-size:1.6rem;line-height:1.12;max-width:9ch}.sampul-jadwal p{margin-top:.35rem;color:#33463C;font-size:1rem;font-weight:600;max-width:21ch}
.pemandangan{position:absolute;inset:0}.pemandangan canvas{width:100%;height:100%;display:block;-webkit-mask-image:linear-gradient(90deg,transparent 14%,#0004 30%,#000 44%);mask-image:linear-gradient(90deg,transparent 14%,#0004 30%,#000 44%)}
.janji{flex:1;list-style:none;margin:0;padding:0 1rem .5rem;perspective:50rem}
.janji li{display:grid;grid-template-columns:4.1rem minmax(0,1fr) auto;gap:0 1rem;align-items:center;min-height:4.9rem;padding:.6rem 0;border-top:1px solid #DDE7E1;transform-origin:50% 0;animation:balik .5s cubic-bezier(.3,1.1,.5,1) both;animation-delay:calc(var(--i)*70ms)}
.janji li:first-child{border-top:0}@keyframes balik{from{opacity:0;transform:rotateX(-75deg)}}
.janji time{font-size:1.45rem;font-weight:800;font-variant-numeric:tabular-nums;line-height:1.1}.janji time small{display:block;font-size:.85rem;font-weight:600;color:#4A5B52;margin-bottom:.15rem}
.janji strong,.janji .ke{display:-webkit-box;-webkit-box-orient:vertical;overflow:hidden;overflow-wrap:anywhere}
.janji strong{-webkit-line-clamp:1;line-clamp:1;font-size:1.2rem;line-height:1.3}.janji .ke{-webkit-line-clamp:2;line-clamp:2;font-size:1rem;line-height:1.3;color:#41544A}
.cap{padding:.35em .8em;border-radius:99px;font-size:.9rem;font-weight:700;white-space:nowrap;background:#E3F1E9;color:#17523C}.cap.ditunggu{background:#FFE2A6;color:#5F3C05}.cap.datang{background:#17523C;color:#fff}
.sepi{flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1rem;padding:1.5rem 1rem 2rem;text-align:center}
.sepi strong{font-size:1.35rem}.sepi p{max-width:32ch;font-size:1.05rem}.sepi svg{width:11rem;height:auto}

.kaki{display:flex;flex-wrap:wrap;align-items:center;gap:.7rem 2rem;padding:.9rem 1rem;background:#EAF2EE;font-size:1rem}
.kaki p{color:#14211B;min-width:0}.kaki b{margin-right:.5rem;color:#17523C}.kaki #acara{flex:1 1 14rem}
.kaki .btn{padding:.6em 1.1em;border-radius:.6em;font-size:1rem;white-space:nowrap}

@media(min-width:900px) and (orientation:landscape){
html{font-size:min(1vw,1.7778vh)}
.lobi{height:100dvh;overflow:hidden;grid-template:6rem minmax(0,1fr) 4.4rem/minmax(0,1.3fr) minmax(0,1fr)}
.kepala{grid-column:1/-1;padding:0 2.4rem;gap:1.6rem}.kepala .logo{height:3.1rem}.kepala .brand{padding-left:1.6rem}.kepala .tanda{height:2.9rem!important}
.kini{gap:1.8rem}.kini strong{font-size:2.5rem}.kini small{font-size:1.25rem}.keadaan{font-size:1.4rem}
.panggilan{border-radius:0 2.2rem 0 0}.sorot{gap:1.6rem;padding:1.2rem 2.4rem}
.sorot h1{font-size:2.7rem}.sorot.kosong-panggil h1{font-size:4.3rem}
.nomor{--k:min(8.2rem,calc(45rem/var(--n,5)))}.menuju{font-size:2.6rem}.kosong-panggil .menuju{font-size:2.1rem}
.meja{padding:0 2.4rem 2.2rem;gap:1.4rem;grid-template-columns:repeat(auto-fit,minmax(14.5rem,1fr))}.meja li{grid-template-columns:minmax(0,1fr) auto;padding:1.1rem 1.2rem 1.4rem;border-radius:1.1rem;gap:.9rem}.meja .sisa{grid-area:1/2;align-self:end;line-height:2rem}.meja .layar{grid-area:2/1/auto/-1}
.meja strong{font-size:1.9rem}.meja small{font-size:1.4rem}.meja .sisa{font-size:1.25rem}.meja .layar{height:5rem;gap:.28rem}.meja .keping{min-width:2.1rem;height:3.8rem;font-size:2.6rem}.meja .kosong{font-size:1.4rem}
.sampul-jadwal{height:13.4rem;padding:0 2.4rem}.sampul-jadwal h2{font-size:2.9rem}.sampul-jadwal p{font-size:1.35rem;margin-top:.6rem}
.janji{padding:0 2.4rem;overflow:hidden}.janji li{height:5.35rem;min-height:0;padding:0;grid-template-columns:6.4rem minmax(0,1fr) auto;gap:0 1.3rem}
.janji time{font-size:2.1rem}.janji time small{font-size:1.15rem}.janji strong{font-size:1.65rem;line-height:1.2}.janji .ke{font-size:1.24rem;line-height:1.2}.cap{font-size:1.12rem}
.sepi strong{font-size:1.9rem}.sepi p{font-size:1.45rem}.sepi svg{width:13rem}
.kaki{grid-column:1/-1;flex-wrap:nowrap;padding:0 2.4rem;gap:3rem;font-size:1.4rem}.kaki p{white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.kaki #acara{flex:1 1 0}.kaki .btn{font-size:1.25rem}
}
@media(max-width:899px){.kepala .slogan-layar{display:none}.kini small,.kepala .logo:first-child{display:none}.kepala .brand{padding:0;border:0}.janji li:nth-child(n+9){display:none}}
@media(prefers-reduced-motion:reduce){.janji li,.baru .menuju{animation:none}}
</style>
@endpush
@section('content')
<div class="lobi">
    <header class="kepala">
        <img class="logo" src="/brand/logo.png" alt="Kemenkes Poltekkes Manado">
        <span class="brand">@include('layouts.tanda')</span>
        <img class="logo slogan-layar" src="/brand/slogan.png" alt="Bergerak, Inovatif, Berdampak">
        <div class="kini"><span class="keadaan" id="keadaan"></span><div><strong id="jam"></strong><small id="tanggal"></small></div></div>
    </header>
    <main class="panggilan">
        <svg viewBox="0 0 600 210" preserveAspectRatio="xMidYMax slice" aria-hidden="true"><path d="M0 150C110 146 170 118 226 78c26-19 42-40 58-44 12-3 24 0 34 8 22 18 44 50 84 74 52 31 116 34 198 36v60H0z"/><path d="M0 170c50-9 100 9 150 0s100-9 150 0 100 9 150 0 100-9 150 0v40H0z"/><path d="M0 188c50-8 100 8 150 0s100-8 150 0 100 8 150 0 100-8 150 0v22H0z"/></svg>
        <div class="sorot" id="sorot" aria-live="polite"><h1 id="judul"></h1><div class="nomor" id="nomor" hidden></div><p class="menuju" id="menuju"></p></div>
        <ul class="meja" id="meja" aria-label="Nomor di tiap loket"></ul>
    </main>
    <section class="jadwal" aria-labelledby="judul-jadwal">
        <div class="sampul-jadwal">
            <div class="pemandangan" id="pemandangan" hidden><canvas aria-hidden="true"></canvas></div>
            <h2 id="judul-jadwal">Jadwal kunjungan</h2><p id="hari-jadwal"></p>
        </div>
        <ol class="janji" id="janji"></ol>
        <div class="sepi" id="sepi" hidden>
            <strong>Belum ada kunjungan terjadwal</strong>
            {!! kode_qr(route('booking.form'), 220) !!}
            <p>Ingin bertemu pimpinan atau unit? Pindai untuk membuat janji dari ponsel Anda.</p>
        </div>
    </section>
    <footer class="kaki">
        <p id="terlewat" hidden><b>Nomor terlewat</b><span id="lewat"></span></p>
        <p id="acara"><b id="jenis-acara"></b><span id="isi-acara"></span></p>
        <p id="peringatan" role="status" hidden></p>
        <button type="button" class="btn amber" id="suara">Aktifkan suara</button>
    </footer>
</div>
@if(config('app.realtime')==='reverb')
    @vite('resources/js/app.js')
@endif
<script src="/kunjungan-suara.js?v={{ config('tinutuan.versi') }}"></script>
<script>
const el = id => document.getElementById(id);
const tv = matchMedia('(min-width:900px) and (orientation:landscape)');
let data = @js($data), terakhir = {{ $terakhir }}, halaman = 0, sibuk = false, ulang = false;

function buat(tag, isi, kelas) {
    const item = document.createElement(tag);
    if (kelas) item.className = kelas;
    item.append(...[isi].flat());
    return item;
}
/* Keping hanya dibuat ulang saat nomornya berganti, supaya tidak terus berputar. */
function keping(wadah, kode) {
    if (wadah.dataset.kode === (kode ?? '')) return false;
    wadah.dataset.kode = kode ?? '';
    wadah.style.setProperty('--n', kode?.length || 5);
    wadah.replaceChildren(...(kode ? [buat('span', kode, 'baca'), ...[...kode].map((huruf, i) => {
        const satu = buat('span', huruf, 'keping');
        satu.setAttribute('aria-hidden', 'true');
        satu.style.setProperty('--i', i);
        return satu;
    })] : [buat('span', 'Belum ada', 'kosong')]));
    return true;
}
function gambarNomor() {
    const {aktif, operasional} = data;
    el('sorot').classList.toggle('kosong-panggil', !aktif);
    el('nomor').hidden = !aktif;
    el('judul').textContent = aktif ? 'Nomor dipanggil' : 'Selamat datang di Layanan Terpadu';
    el('menuju').textContent = aktif ? 'Silakan menuju ' + aktif.nama : operasional.buka ? 'Ambil nomor antrian di buku tamu resepsionis' : operasional.pesan;
    if (keping(el('nomor'), aktif?.kode_tampil)) {
        el('sorot').classList.remove('baru');
        void el('sorot').offsetWidth;
        el('sorot').classList.toggle('baru', !!aktif);
    }
    el('keadaan').className = 'keadaan ' + operasional.status;
    el('keadaan').textContent = {buka: 'Buka', istirahat: 'Istirahat'}[operasional.status] || 'Tutup';
}
function gambarMeja() {
    const lama = new Map([...el('meja').children].map(meja => [meja.dataset.id, meja]));
    el('meja').replaceChildren(...data.loket.map(loket => {
        let meja = lama.get(String(loket.id));
        if (!meja) {
            meja = buat('li', [buat('div', [buat('strong', loket.nama), buat('small', loket.layanan ?? '')]), buat('div', [], 'layar'), buat('span', '', 'sisa')]);
            meja.dataset.id = loket.id;
        }
        meja.classList.toggle('aktif', data.aktif?.nama === loket.nama);
        keping(meja.children[1], loket.nomor);
        meja.children[2].textContent = loket.sisa ? loket.sisa + ' menunggu' : '';
        return meja;
    }));
}
let janjiTampil = '';
function gambarJanji() {
    const semua = data.janji, daftar = el('janji');
    el('sepi').hidden = semua.length > 0;
    daftar.hidden = !semua.length;
    const muat = tv.matches && semua.length ? Math.max(1, Math.floor(daftar.clientHeight / (5.35 * parseFloat(getComputedStyle(document.documentElement).fontSize)))) : semua.length || 1;
    const jumlah = Math.max(1, Math.ceil(semua.length / muat)), bagian = halaman % jumlah;
    el('hari-jadwal').textContent = !semua.length ? '' : (semua[0].tanggal ? 'Tujuh hari ke depan' : 'Hari ini, sudah disetujui') + (jumlah > 1 ? ' (' + (bagian + 1) + ' dari ' + jumlah + ')' : '');
    const potongan = semua.slice(bagian * muat, (bagian + 1) * muat), kunci = JSON.stringify(potongan);
    if (kunci === janjiTampil) return;
    janjiTampil = kunci;
    daftar.replaceChildren(...potongan.map((janji, i) => {
        const jam = buat('time', janji.tanggal ? [buat('small', janji.tanggal), janji.jam] : janji.jam);
        const baris = buat('li', [jam, buat('div', [buat('strong', janji.nama), buat('span', 'Menemui ' + janji.tujuan, 'ke')]),
            buat('span', {disetujui: 'Disetujui', ditunggu: 'Ditunggu', datang: 'Sudah datang'}[janji.keadaan], 'cap ' + janji.keadaan)]);
        baris.style.setProperty('--i', i);
        return baris;
    }));
}
function gambarKaki() {
    const {terlewat, agenda, kegiatan} = data;
    el('terlewat').hidden = !terlewat.length;
    const awal = halaman % Math.max(1, Math.ceil(terlewat.length / 4)) * 4;
    el('lewat').textContent = terlewat.slice(awal, awal + 4).join(', ') + '. Ambil nomor baru dengan kode kunjungan.';
    const acara = [...kegiatan.map(k => ['Kegiatan hari ini', k.jam + ' di ' + k.ruangan + ', ' + k.judul]),
        ...agenda.map(a => ['Agenda', new Date(a.mulai + 'T00:00').toLocaleDateString('id-ID', {day: 'numeric', month: 'long'}) + ', ' + a.judul])];
    [el('jenis-acara').textContent, el('isi-acara').textContent] = acara[halaman % acara.length] || ['', ''];
}
function gambar() { gambarNomor(); gambarMeja(); gambarJanji(); gambarKaki(); }
function detak() {
    const kini = new Date(), zona = {timeZone: 'Asia/Makassar'};
    el('jam').textContent = kini.toLocaleTimeString('id-ID', {...zona, hour: '2-digit', minute: '2-digit'}) + ' WITA';
    el('tanggal').textContent = kini.toLocaleDateString('id-ID', {...zona, weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'});
}

const audio = new PengerasSuara(teks => { el('peringatan').textContent = teks; el('peringatan').hidden = !teks; });
/* Layar yang suaranya aktif dipakai di lobi, jadi dijaga tetap menyala. */
const jagaLayar = () => { if (audio.aktif && !document.hidden) navigator.wakeLock?.request('screen').catch(() => {}); };
el('suara').onclick = async () => { if (await audio.aktifkan()) { el('suara').hidden = true; jagaLayar(); } };
document.addEventListener('visibilitychange', jagaLayar);

async function perbarui() {
    if (sibuk) { ulang = true; return; }
    sibuk = true;
    try {
        const r = await fetch('/display/status?setelah=' + terakhir, {headers: {Accept: 'application/json'}});
        if (!r.ok) throw new Error();
        data = await r.json();
        detak();
        gambar();
        for (const p of data.panggilan) {
            if (p.id <= terakhir) continue;
            terakhir = p.id;
            audio.antrikan(p);
        }
    } catch {
        el('jam').textContent = 'Menyambungkan…';
    } finally {
        sibuk = false;
        if (ulang) { ulang = false; perbarui(); }
    }
}
detak();
gambar();
setInterval(perbarui, 2000);
setInterval(() => { halaman++; gambarJanji(); gambarKaki(); }, 9000);
window.addEventListener('resize', gambarJanji);
window.addEventListener('load', () => window.Echo?.channel('antrian').listen('.AntrianDipanggil', perbarui));
</script>
<script src="/gedung-3d.js?v={{ config('tinutuan.versi') }}" defer></script>
@endsection
