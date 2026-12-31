@extends('kunjungan.base')
@section('title','Booking antrian')
@push('styles')
<style>
.urusan{display:grid;gap:12px}
.urusan>div{border:1.5px solid #C9D3CC;border-radius:18px;background:#fff}
.urusan>.dipilih{border-color:#1F6B4A;box-shadow:inset 0 0 0 1px #1F6B4A}
.urusan .maksud{display:flex;gap:14px;align-items:center;padding:16px;font-weight:500;line-height:1.35;color:#55655D}
.urusan .maksud strong{display:block;font-size:18px;color:#14211B}
.urusan .maksud b{display:grid;place-items:center;width:48px;height:48px;flex:none;background:#E8F1EC;color:#1F6B4A;border-radius:14px}
.urusan .dipilih b{background:#1F6B4A;color:#fff}
.urusan .maksud input{width:22px;height:22px;flex:none;margin:0 0 0 auto;accent-color:#1F6B4A}
#booking .rincian{margin:0 16px;padding:14px 0 16px;border-top:1px solid #E4E9E5}
#booking .rincian legend{float:left;width:100%}
#booking .rincian legend+div{clear:both}
.layanan{display:grid;grid-template-columns:repeat(auto-fit,minmax(92px,1fr));gap:8px}
.layanan label{position:relative}
.layanan input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer}
.layanan span{display:grid;place-items:center;height:100%;min-height:52px;padding:8px 10px;border:1.5px solid #B9C6BE;border-radius:12px;text-align:center;overflow-wrap:anywhere}
.layanan input:checked+span{background:#1F6B4A;border-color:#1F6B4A;color:#fff}
.layanan input:focus-visible+span{outline:3px solid #F2B33D;outline-offset:3px}
#hari,#jam{display:grid;grid-template-columns:repeat(5,1fr);gap:6px}
#jam{grid-template-columns:repeat(3,1fr)}
#hari button,#jam button{padding:10px 3px;font-size:14px;font-weight:700;min-height:48px}
#hari button{font-size:12px}#hari strong{font-size:19px;display:block}
#hari button:disabled,#jam button:disabled{background:#E3E7E4;text-decoration:line-through}
#hari button.on,#jam button.on{background:#1F6B4A;color:#fff}
#back{border:0;font-size:22px;padding:5px}
.progress{display:flex;gap:6px;margin-top:8px}
.progress span{flex:1;background:#DCE3DE;height:6px;border-radius:6px}
.progress span.on{background:#1F6B4A}
#booking section{gap:16px;margin-bottom:20px}
#booking .card{padding:16px;overflow-wrap:anywhere;background:#e8f1ec}
#booking .card strong{display:block}
#booking footer{padding-bottom:max(15px,env(safe-area-inset-bottom))}
#booking fieldset{padding:0;border:0;min-width:0;margin:0}
#booking legend{font-size:15px;font-weight:700;margin-bottom:6px}
#kategori{display:flex;flex-wrap:wrap;gap:8px}
#kategori label{background:white;padding:10px 12px;border-radius:12px;border:1.5px solid #c9d3cc;font-size:14px;position:relative}
#kategori input{position:absolute;width:1px;height:1px;opacity:0}
#kategori label:has(:checked){background:#14211b;color:#fff;border-color:#14211b}
#kategori label:focus-within{outline:3px solid #f2b33d;outline-offset:2px}
#booking :is(input:not([type=radio]),textarea){font-size:16px}
#booking .tiny{line-height:1.45}
</style>
@endpush
@section('content')
<form class="mobile" action="{{ route('booking.kirim') }}" method="post" id="booking">
    @csrf
    <header>
        <div class="row between" style="margin-bottom:12px">
            <img class="logo" src="/brand/logo.png" alt="Poltekkes Kemenkes Manado" id="logo">
            <button type="button" id="back" hidden aria-label="Kembali ke langkah sebelumnya">←</button>
            <span class="brand">@include('layouts.tanda')</span>
        </div>
        <div id="tahapan" hidden>
            <p class="tiny">Booking, langkah <span id="langkah">1</span> dari 3</p>
            <div class="progress"><span class="on"></span><span></span><span></span></div>
        </div>
    </header>
    <main>
        <section id="s1" class="stack">
            <h1 id="judul-urusan">Datang untuk urusan apa?</h1>
            @php($maksud = old('maksud') ?? (old('tujuan_lain') ? 'bertemu' : (old('jenis_layanan_id') ? 'layanan' : null)))
            <div class="urusan" role="group" aria-labelledby="judul-urusan">
                <div>
                    <label class="maksud">
                        <b><x-heroicon-o-ticket width="26" aria-hidden="true"/></b>
                        <span><strong>Layanan di loket</strong>{{ $layanan->isEmpty() ? 'Belum ada loket yang dibuka untuk booking' : 'Nomor antrian diberikan saat Anda tiba' }}</span>
                        <input type="radio" name="maksud" value="layanan" @checked($maksud === 'layanan') @disabled($layanan->isEmpty())>
                    </label>
                    @if($layanan->isNotEmpty())
                    <fieldset class="rincian">
                        <legend>Pilih layanan</legend>
                        <div class="layanan">
                            @foreach($layanan as $l)
                            <label><input type="radio" name="jenis_layanan_id" value="{{ $l->id }}" data-jadwal="{{ route('booking.jadwal.layanan', $l->id) }}"
                                          data-nama="Layanan {{ $l->nama }}" @checked(old('jenis_layanan_id')==$l->id)><span>{{ $l->nama }}</span></label>
                            @endforeach
                        </div>
                    </fieldset>
                    @endif
                </div>
                <div>
                    <label class="maksud">
                        <b><x-heroicon-o-user width="26" aria-hidden="true"/></b>
                        <span><strong>Menemui orang atau unit</strong>Dikonfirmasi admin lebih dulu, tanpa nomor antrian</span>
                        <input type="radio" name="maksud" value="bertemu" @checked($maksud === 'bertemu')>
                    </label>
                    <fieldset class="rincian">
                        <label>Bertemu siapa?
                            <input name="tujuan_lain" id="tujuan-lain" maxlength="150" autocomplete="off" value="{{ old('tujuan_lain') }}"
                                   placeholder="Tulis nama, jabatan, atau unit" data-jadwal="{{ route('booking.jadwal.umum') }}" data-saran="{{ route('saran.pegawai') }}">
                        </label>
                    </fieldset>
                </div>
            </div>
            <a href="{{ route('booking.status') }}">Sudah punya kode? Cek status booking</a>
        </section>
        <section id="s2" class="stack">
            <h1>Kapan Anda datang?</h1>
            <p class="tiny">{{ implode('. ', \App\Domain\Master\JamOperasional::ringkas()) }}.</p>
            <div class="stack" id="pilih-jadwal" hidden>
                <div class="card" id="tujuan"></div>
                <b>Pilih tanggal</b>
                <div id="hari" role="group" aria-label="Pilih tanggal"></div>
                <p class="tiny">Tanggal dicoret saat libur atau tidak tersedia.</p>
                <b>Pilih jam · WITA</b>
                <div id="jam" role="group" aria-label="Pilih jam di zona WITA"></div>
                <p class="tiny">Jam yang dicoret sudah penuh atau telah lewat.</p>
                <button type="button" id="ulang" class="btn secondary" hidden>Muat ulang jadwal</button>
            </div>
            <label id="jadwal-manual">Tanggal dan jam (WITA)
                <input type="datetime-local" name="jadwal_usulan" id="jadwal" required value="{{ old('jadwal_usulan') }}">
                <small>Pilih saat loket buka, setiap 30 menit.</small>
            </label>
        </section>
        <section id="s3" class="stack">
            <h1>Data Anda</h1>
            <div class="card" id="konfirmasi" hidden><strong id="pegawai"></strong><span id="waktu"></span></div>
            <fieldset>
                <legend>Anda datang sebagai</legend>
                <div id="kategori">
                    @foreach(\App\Domain\Kunjungan\FormKunjungan::KATEGORI as $k=>$n)
                    <label><input name="kategori" type="radio" required value="{{ $k }}" @checked(old('kategori','alumni')===$k)>{{ $n }}</label>
                    @endforeach
                </div>
            </fieldset>
            <label>Nama lengkap<input required name="nama" maxlength="150" autocomplete="name" pattern=".*\S.*" placeholder="Sesuai identitas" value="{{ old('nama') }}"></label>
            <label>NIM mahasiswa atau alumni<input name="nim" maxlength="30" value="{{ old('nim') }}"></label>
            <label>Kode pendaftar (opsional)<input name="kode_pendaftar" maxlength="50" value="{{ old('kode_pendaftar') }}"></label>
            <label><span id="label">Instansi atau asal (opsional)</span><input name="instansi" maxlength="200" value="{{ old('instansi') }}"></label>
            <label>Nomor WhatsApp
                <input type="tel" required name="no_wa" autocomplete="tel" placeholder="081234567890" value="{{ old('no_wa') }}"
                       pattern="(?:\+?62|0)8[0-9]{8,11}" title="Contoh nomor Indonesia yang valid 081234567890">
                <small class="tiny">Dipakai untuk konfirmasi dan pembatalan booking.</small>
            </label>
            <label>Keperluan<textarea required name="keperluan" rows="3" maxlength="255" placeholder="Contoh, legalisir ijazah 5 lembar">{{ old('keperluan') }}</textarea></label>
        </section>
    </main>
    <footer>
        <p class="tiny" role="status" id="ringkas" style="margin-bottom:8px"></p>
        <button class="btn" type="submit" id="next">Simpan booking</button>
    </footer>
</form>
<script>
const el = id => document.getElementById(id);
const form = el('booking'), next = el('next'), ringkas = el('ringkas'), jadwal = el('jadwal');
let langkah = 1, tujuan, permintaan = 0;

const ketikan = el('tujuan-lain');
let kategoriDipilih = @js(old('kategori') !== null);

/* Hanya isian milik urusan yang dipilih yang tampil dan ikut terkirim. */
function pilihTujuan() {
    const maksud = form.elements.maksud.value;
    for (const satu of form.querySelectorAll('.urusan > div')) {
        const dipilih = satu.querySelector('[name=maksud]').checked;
        const rincian = satu.querySelector('.rincian');
        satu.classList.toggle('dipilih', dipilih);
        if (rincian) rincian.hidden = rincian.disabled = !dipilih;
    }
    const pilihan = maksud === 'layanan' ? form.querySelector('[name=jenis_layanan_id]:checked') : maksud && ketikan.value.trim() ? ketikan : null;
    if (tujuan && tujuan !== pilihan) jadwal.value = '';
    tujuan = pilihan;
    ketikan.dataset.nama = 'Bertemu ' + ketikan.value.trim();
    next.disabled = !tujuan;
    el('tujuan').textContent = el('pegawai').textContent = tujuan?.dataset.nama || '';
    ringkas.textContent = tujuan?.dataset.nama
        || {layanan: 'Pilih salah satu layanan di atas', bertemu: 'Tulis siapa yang ingin Anda temui'}[maksud] || 'Pilih salah satu urusan di atas';
    form.elements.keperluan.placeholder = maksud === 'bertemu' ? 'Contoh, membahas kerja sama praktik' : 'Contoh, legalisir ijazah 5 lembar';
    if (maksud && !kategoriDipilih) {
        form.elements.kategori.value = maksud === 'bertemu' ? 'tamu' : 'alumni';
        kategori();
    }
}
form.querySelector('.urusan').oninput = pilihTujuan;

function tombol(wadah, teks, tersedia, pilih) {
    const b = document.createElement('button');
    b.type = 'button';
    b.disabled = !tersedia;
    b.textContent = teks;
    b.setAttribute('aria-pressed', 'false');
    b.onclick = () => {
        for (const item of wadah.children) {
            item.classList.toggle('on', item === b);
            item.setAttribute('aria-pressed', String(item === b));
        }
        pilih();
    };
    wadah.appendChild(b);
    return b;
}

function pilihHari(hari, sebelumnya) {
    next.disabled = true;
    el('jam').replaceChildren();
    jadwal.value = '';
    ringkas.textContent = 'Pilih jam kedatangan';
    for (const [jam, bisa] of Object.entries(hari.jam)) {
        const waktu = hari.tanggal + 'T' + jam;
        const b = tombol(el('jam'), jam.replace(':','.'), bisa, () => {
            jadwal.value = waktu;
            ringkas.textContent = hari.label + ' · ' + jam + ' WITA';
            el('waktu').textContent = ringkas.textContent;
            next.disabled = false;
        });
        if (sebelumnya === waktu && bisa) b.click();
    }
}

async function muatJadwal(kembaliKeData = false) {
    const id = ++permintaan;
    const sebelumnya = jadwal.value;
    el('hari').replaceChildren();
    el('jam').replaceChildren();
    next.disabled = true;
    el('ulang').hidden = true;
    ringkas.textContent = 'Memeriksa ketersediaan jadwal…';
    try {
        const respons = await fetch(tujuan.dataset.jadwal, {headers:{Accept:'application/json'}, cache:'no-store'});
        if (!respons.ok) throw new Error();
        const daftar = await respons.json();
        if (id !== permintaan) return;
        let pertama, lama;
        for (const hari of daftar) {
            const bisa = Object.values(hari.jam).some(Boolean);
            const [namaHari, tanggal, bulan] = hari.label.replace(',', '').split(' ');
            const b = tombol(el('hari'), namaHari, bisa, () => pilihHari(hari, sebelumnya));
            b.setAttribute('aria-label', hari.label);
            const nomor = document.createElement('strong');
            nomor.textContent = tanggal;
            b.append(nomor, bulan);
            if (bisa && !pertama) pertama = b;
            if (bisa && sebelumnya.startsWith(hari.tanggal+'T')) lama = b;
        }
        if (!pertama) {
            jadwal.value = '';
            ringkas.textContent = 'Belum ada waktu tersedia. Pilih urusan lain atau coba lagi nanti.';
            el('ulang').hidden = false;
            return;
        }
        (lama || pertama).click();
        if (sebelumnya && !jadwal.value) ringkas.textContent = 'Jadwal tadi tidak tersedia lagi. Pilih waktu lain.';
        if (jadwal.value && kembaliKeData) tampil(3);
    } catch {
        if (id !== permintaan) return;
        ringkas.textContent = 'Jadwal belum dapat dimuat. Coba lagi atau pilih urusan lain.';
        el('ulang').hidden = false;
    }
}

function tampil(n, pulihkan = false) {
    permintaan++;
    langkah = n;
    for (const i of [1,2,3]) el('s'+i).hidden = i !== n;
    document.querySelectorAll('.progress span').forEach((bar,i) => bar.classList.toggle('on', i < n));
    el('back').hidden = n === 1;
    el('logo').hidden = n !== 1;
    next.textContent = ['','Lanjut pilih jadwal','Lanjut isi data','Simpan booking'][n];
    el('langkah').textContent = n;
    if (n === 1) pilihTujuan();
    if (n === 2) muatJadwal(pulihkan);
    if (n === 3) ringkas.textContent = '';
    window.scrollTo(0,0);
}

function kategori() {
    const kat = form.elements.kategori.value;
    const aktif = ['mahasiswa','alumni'].includes(kat) ? 'nim' : kat === 'camaba' ? 'kode_pendaftar' : 'instansi';
    el('label').textContent = kat === 'wali' ? 'Nama dan NIM mahasiswa (opsional)' : 'Instansi atau asal (opsional)';
    for (const nama of ['nim','kode_pendaftar','instansi']) {
        const input = form.elements[nama];
        input.closest('label').hidden = input.disabled = nama !== aktif;
        input.required = nama === 'nim' && aktif === nama;
    }
}
el('kategori').onchange = () => {
    kategoriDipilih = true;
    kategori();
};
el('back').onclick = () => tampil(langkah - 1);
el('ulang').onclick = () => muatJadwal();
form.onsubmit = event => {
    if (next.disabled || langkah < 3 || !form.reportValidity()) {
        event.preventDefault();
        if (!next.disabled && langkah < 3) tampil(langkah + 1);
        return;
    }
    next.disabled = el('back').disabled = true;
    next.textContent = 'Mengirim…';
};
window.addEventListener('pageshow', event => {
    if (event.persisted) location.reload();
});
form.noValidate = true;
el('jadwal-manual').hidden = true;
for (const id of ['tahapan','pilih-jadwal','konfirmasi']) el(id).hidden = false;
kategori();
tampil(1);
if (tujuan && jadwal.value) tampil(2, @js(!$errors->has('jadwal_usulan')));
</script>
<script src="/saran-pegawai.js?v={{ config('tinutuan.versi') }}"></script>
@endsection
