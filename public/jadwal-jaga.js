{
const form = document.getElementById('jaga'), badan = document.getElementById('petugas');
const NAMA = {P: 'Pagi', S: 'Siang', M: 'Malam', L: 'Libur', '-': 'Belum diisi'};
const hari = Number(form.dataset.hari), aktif = [...form.dataset.aktif], ubah = form.dataset.ubah === '1';
const el = id => document.getElementById(id);
let berubah = form.dataset.baru === '1', melukis = false;

const baris = () => badan ? [...badan.rows] : [];
const sel = tr => [...tr.querySelectorAll('.sel')];
const namaDi = tr => ubah ? tr.querySelector('[data-isi=nama]').value.trim() : tr.cells[0].textContent.trim();

function pasang(tombol, kode) {
    tombol.dataset.kode = kode;
    tombol.textContent = kode === '-' ? '·' : kode;
}

function tandai() {
    berubah = true;
    if (el('status')) el('status').textContent = 'Ada perubahan yang belum disimpan';
}

function hitung() {
    if (!badan) return;
    const jumlah = Object.fromEntries(aktif.map(kode => [kode, Array(hari).fill(0)])), rapat = [];
    let terisi = false;
    baris().forEach(tr => {
        const nama = namaDi(tr) || 'Petugas tanpa nama';
        let total = 0;
        const semua = sel(tr);
        semua.forEach((tombol, i) => {
            const kode = tombol.dataset.kode, lelah = kode === 'P' && semua[i - 1]?.dataset.kode === 'M';
            if (jumlah[kode]) { jumlah[kode][i]++; total++; terisi = true; }
            tombol.classList.toggle('rapat', lelah);
            if (lelah) rapat.push(nama + ' tanggal ' + (i + 1));
            if (ubah) tombol.setAttribute('aria-label', nama + ', tanggal ' + (i + 1) + ', ' + NAMA[kode]);
        });
        tr.querySelector('.total').textContent = total;
    });
    const pesan = [];
    form.querySelectorAll('[data-jumlah]').forEach(tr => {
        const kode = tr.dataset.jumlah, kurang = [];
        jumlah[kode].forEach((n, i) => {
            tr.cells[i + 1].textContent = n;
            tr.cells[i + 1].classList.toggle('kurang', terisi && !n);
            if (!n) kurang.push(i + 1);
        });
        if (terisi && kurang.length) pesan.push('Shift ' + NAMA[kode].toLowerCase() + ' belum ada petugas pada tanggal ' + kurang.join(', ') + '.');
    });
    if (rapat.length) pesan.push('Jaga malam langsung disusul pagi: ' + rapat.join(', ') + '.');
    el('periksa').replaceChildren(...pesan.map(teks => Object.assign(document.createElement('div'), {textContent: teks})));
}

function tambah(fokus = true) {
    if (baris().length >= Number(form.dataset.batas)) {
        el('status').textContent = 'Batas ' + form.dataset.batas + ' petugas tercapai';
        return;
    }
    badan.append(el('baris-baru').content.cloneNode(true));
    hitung();
    if (fokus) baris().at(-1).querySelector('input').focus();
}

function lukis(tombol, kode) {
    if (tombol.dataset.kode === kode) return;
    pasang(tombol, kode);
    tandai();
    hitung();
}

if (ubah) {
    const kuas = () => form.querySelector('[name=kuas]:checked').value;

    // Dengan tetikus, kode dapat diseret ke beberapa tanggal. Di layar sentuh, geseran tetap menggulir tabel.
    badan.addEventListener('pointerdown', e => {
        const tombol = e.target.closest('.sel');
        if (tombol && e.pointerType === 'mouse' && e.button === 0) { melukis = true; lukis(tombol, kuas()); }
    });
    badan.addEventListener('pointerover', e => {
        const tombol = e.target.closest('.sel');
        if (melukis && tombol) lukis(tombol, kuas());
    });
    addEventListener('pointerup', () => { melukis = false; });
    addEventListener('blur', () => { melukis = false; });
    badan.addEventListener('click', e => {
        const tombol = e.target.closest('.sel'), hapus = e.target.closest('.hapus');
        if (tombol) lukis(tombol, kuas());
        if (hapus) {
            const tr = hapus.closest('tr'), isi = sel(tr).some(x => x.dataset.kode !== '-');
            if (isi && !confirm('Hapus ' + (namaDi(tr) || 'petugas ini') + ' beserta jadwalnya dari bulan ini?')) return;
            tr.remove();
            tandai();
            hitung();
            el('tambah').focus();
        }
    });
    badan.addEventListener('keydown', e => {
        const tombol = e.target.closest('.sel');
        if (!tombol || e.ctrlKey || e.metaKey || e.altKey) return;
        const semua = sel(tombol.closest('tr')), kolom = semua.indexOf(tombol), kode = e.key.toUpperCase();
        let tujuan;
        if (aktif.includes(kode) || kode === 'L') { lukis(tombol, kode); tujuan = semua[kolom + 1]; }
        else if (e.key === 'Backspace' || e.key === 'Delete') lukis(tombol, '-');
        else if (e.key === 'ArrowRight') tujuan = semua[kolom + 1];
        else if (e.key === 'ArrowLeft') tujuan = semua[kolom - 1];
        else if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            const tr = tombol.closest('tr')[e.key === 'ArrowDown' ? 'nextElementSibling' : 'previousElementSibling'];
            tujuan = tr && sel(tr)[kolom];
        } else return;
        e.preventDefault();
        tujuan?.focus();
    });
    badan.addEventListener('input', () => { tandai(); hitung(); });

    el('tambah').onclick = () => tambah();
    el('isi').onclick = () => {
        const pola = el('pola').value.toUpperCase().replace(/\s/g, ''), geser = Math.max(0, Number(el('geser').value) || 0);
        const boleh = [...aktif, 'L'];
        if (!pola || [...pola].some(kode => !boleh.includes(kode))) {
            el('pola').setCustomValidity('Tulis urutan dengan kode ' + boleh.join(', ') + '.');
            el('pola').reportValidity();
            return;
        }
        if (baris().some(tr => sel(tr).some(x => x.dataset.kode !== '-')) && !confirm('Isi otomatis mengganti semua kode yang sudah ada di tabel ini. Lanjutkan?')) return;
        baris().forEach((tr, i) => sel(tr).forEach((tombol, t) => pasang(tombol, pola[(t + i * geser) % pola.length])));
        tandai();
        hitung();
    };
    el('pola').oninput = () => el('pola').setCustomValidity('');

    form.addEventListener('submit', e => {
        form.querySelectorAll('[data-kirim]').forEach(x => x.remove());
        const kosong = baris().find(tr => !namaDi(tr) && sel(tr).some(x => x.dataset.kode !== '-'));
        if (kosong) {
            e.preventDefault();
            const input = kosong.querySelector('input');
            input.setCustomValidity('Tulis nama petugas untuk jadwal ini.');
            input.reportValidity();
            input.oninput = () => input.setCustomValidity('');
            return;
        }
        baris().filter(namaDi).forEach((tr, i) => {
            const isi = {nama: namaDi(tr), pola: sel(tr).map(x => x.dataset.kode).join('')};
            for (const kunci in isi) {
                const input = Object.assign(document.createElement('input'), {type: 'hidden', name: `baris[${i}][${kunci}]`, value: isi[kunci]});
                input.dataset.kirim = '';
                form.append(input);
            }
        });
        berubah = false;
    });
    addEventListener('beforeunload', e => { if (berubah) e.preventDefault(); });
    if (berubah) tandai();
}

hitung();
const kini = form.querySelector('thead .hari-ini'), lembar = form.querySelector('.lembar');
if (kini) lembar.scrollLeft = kini.offsetLeft - lembar.querySelector('.nama').offsetWidth - 40;
}
