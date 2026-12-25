/*
 * Pembaca QR dari kamera: bacaQr(video) mengembalikan isi QR atau null.
 * Memakai BarcodeDetector bila ada. Chrome dan Edge di Windows, Firefox serta Safari tidak memilikinya,
 * sehingga QR versi 1 sampai 10 dibaca sendiri di perangkat. Gambar kamera tidak dikirim ke server.
 */
(akar => {
    'use strict';

    const jarak = (a, b) => Math.hypot(a.x - b.x, a.y - b.y);

    /* ---- Mencari QR di gambar. ---- */

    /* Piksel gelap ditentukan terhadap rata-rata sekitarnya agar tahan cahaya yang tidak merata. */
    function gelapkan(rgba, w, h) {
        const jumlah = new Uint32Array((w + 1) * (h + 1)), abu = new Uint8Array(w * h), gelap = new Uint8Array(w * h);
        for (let y = 0; y < h; y++) {
            let baris = 0;
            for (let x = 0; x < w; x++) {
                const i = y * w + x, k = i * 4;
                abu[i] = (rgba[k] * 77 + rgba[k + 1] * 150 + rgba[k + 2] * 29) >> 8;
                baris += abu[i];
                jumlah[(y + 1) * (w + 1) + x + 1] = jumlah[y * (w + 1) + x + 1] + baris;
            }
        }
        const r = Math.max(12, Math.min(w, h) >> 3);
        for (let y = 0; y < h; y++) {
            const y0 = Math.max(0, y - r), y1 = Math.min(h, y + r + 1);
            for (let x = 0; x < w; x++) {
                const x0 = Math.max(0, x - r), x1 = Math.min(w, x + r + 1);
                const total = jumlah[y1 * (w + 1) + x1] - jumlah[y0 * (w + 1) + x1] - jumlah[y1 * (w + 1) + x0] + jumlah[y0 * (w + 1) + x0];
                gelap[y * w + x] = abu[y * w + x] * (x1 - x0) * (y1 - y0) < total * .9 ? 1 : 0;
            }
        }
        return {w, h, di: (x, y) => x >= 0 && y >= 0 && x < w && y < h ? gelap[(y | 0) * w + (x | 0)] : 0};
    }

    /* Pola sudut QR selalu bergaris gelap, terang, gelap, terang, gelap dengan lebar 1:1:3:1:1. */
    function sesuai(r) {
        const m = (r[0] + r[1] + r[2] + r[3] + r[4]) / 7, t = m * .6;
        return m >= 1 && Math.abs(r[0] - m) < t && Math.abs(r[1] - m) < t && Math.abs(r[2] - 3 * m) < 3 * t && Math.abs(r[3] - m) < t && Math.abs(r[4] - m) < t;
    }
    function silang(g, x, y, dx, dy, batas) {
        const r = [0, 0, 0, 0, 0];
        if (!g.di(x, y)) return null;
        const hitung = (arah, urut) => {
            let k = arah > 0 ? 1 : 0;
            for (const [i, warna] of urut) {
                while (g.di(x + arah * k * dx, y + arah * k * dy) === warna) {
                    if (x + arah * k * dx < 0 || y + arah * k * dy < 0 || x + arah * k * dx >= g.w || y + arah * k * dy >= g.h || r[i] > batas) return false;
                    r[i]++;
                    k++;
                }
            }
            return k;
        };
        const mundur = hitung(-1, [[2, 1], [1, 0], [0, 1]]);
        if (mundur === false) return null;
        const kiri = r[2], maju = hitung(1, [[2, 1], [3, 0], [4, 1]]);
        if (maju === false || !sesuai(r)) return null;
        return {geser: (r[2] - kiri - kiri + 1) / 2, modul: (r[0] + r[1] + r[2] + r[3] + r[4]) / 7};
    }
    function sudut(g) {
        const temuan = [];
        const periksa = (r, ujung, y) => {
            if (!sesuai(r)) return;
            const batas = r[2] * 2, x = Math.floor(ujung - r[4] - r[3] - r[2] / 2);
            const tegak = silang(g, x, y, 0, 1, batas);
            if (!tegak) return;
            const cy = y + tegak.geser, datar = silang(g, x, Math.floor(cy), 1, 0, batas);
            if (!datar) return;
            const p = {x: x + datar.geser + .5, y: cy + .5, modul: (tegak.modul + datar.modul) / 2, kali: 1};
            const lama = temuan.find(t => jarak(t, p) < Math.max(t.modul, p.modul) * 2 && Math.max(t.modul, p.modul) < Math.min(t.modul, p.modul) * 1.6);
            if (!lama) return temuan.push(p);
            for (const k of ['x', 'y', 'modul']) lama[k] = (lama[k] * lama.kali + p[k]) / (lama.kali + 1);
            lama.kali++;
        };
        for (let y = 1; y < g.h; y += 2) {
            let r = [0, 0, 0, 0, 0], i = 0;
            for (let x = 0; x <= g.w; x++) {
                const gelap = x < g.w ? g.di(x, y) : 1 - (i % 2 ? 0 : 1);
                if (gelap === (i % 2 ? 0 : 1)) { r[i]++; continue; }
                if (i === 0 && !r[0]) continue;
                if (i < 4) { r[++i] = 1; continue; }
                periksa(r, x, y);
                r = [r[2], r[3], r[4], 1, 0];
                i = 3;
            }
        }
        return temuan.sort((a, b) => b.kali - a.kali).slice(0, 10);
    }
    /* Tiga pola yang membentuk siku-siku sama kaki, diurutkan dari yang paling pas. */
    function tigaSudut(p) {
        const hasil = [];
        for (let i = 0; i < p.length; i++) for (let j = i + 1; j < p.length; j++) for (let k = j + 1; k < p.length; k++) {
            const m = [p[i].modul, p[j].modul, p[k].modul];
            if (Math.max(...m) > Math.min(...m) * 1.8) continue;
            for (const [a, b, c] of [[p[i], p[j], p[k]], [p[j], p[i], p[k]], [p[k], p[i], p[j]]]) {
                const ab = jarak(a, b), ac = jarak(a, c), bc = jarak(b, c);
                if (bc < ab || bc < ac || Math.min(ab, ac) < 12 * Math.min(...m)) continue;
                const nilai = Math.abs(ab * ab + ac * ac - bc * bc) / (bc * bc) + Math.abs(ab - ac) / bc;
                if (nilai > .7) continue;
                const arah = (b.x - a.x) * (c.y - a.y) - (b.y - a.y) * (c.x - a.x);
                hasil.push({nilai: nilai - Math.min(a.kali, b.kali, c.kali) * .004, a, b: arah > 0 ? b : c, c: arah > 0 ? c : b});
            }
        }
        return hasil.sort((x, y) => x.nilai - y.nilai).slice(0, 6);
    }
    /* Lebar modul sepanjang garis antar sudut: pusat pola ke tepi luarnya 3,5 modul. */
    function modul(g, dari, ke) {
        const n = jarak(dari, ke), dx = (ke.x - dari.x) / n, dy = (ke.y - dari.y) / n;
        const telusur = arah => {
            let tahap = 0;
            for (let s = 0; s < n; s += .5) {
                if (g.di(dari.x + dx * s * arah, dari.y + dy * s * arah) === (tahap % 2 ? 1 : 0) && ++tahap === 3) return s;
            }
            return 0;
        };
        const maju = telusur(1), mundur = telusur(-1);
        return maju && mundur ? (maju + mundur) / 7 : (maju || mundur) / 3.5;
    }
    function polaBantu(g, a, u, v, n) {
        const x = a.x + (u.x + v.x) * (n - 10), y = a.y + (u.y + v.y) * (n - 10), m = Math.hypot(u.x, u.y), luas = 5 * m, langkah = Math.max(1, m / 4);
        let puncak = 0, titik = [];
        for (let dy = -luas; dy <= luas; dy += langkah) for (let dx = -luas; dx <= luas; dx += langkah) {
            let nilai = 0;
            for (let j = -2; j <= 2; j++) for (let i = -2; i <= 2; i++) {
                const harap = Math.max(Math.abs(i), Math.abs(j)) === 1 ? 0 : 1;
                if (g.di(x + dx + u.x * i + v.x * j, y + dy + u.y * i + v.y * j) === harap) nilai++;
            }
            if (nilai > puncak) { puncak = nilai; titik = []; }
            if (nilai === puncak) titik.push({x: x + dx, y: y + dy});
        }
        if (puncak < 22) return null;
        const dekat = titik.sort((p, q) => jarak(p, {x, y}) - jarak(q, {x, y})), inti = dekat.filter(p => jarak(p, dekat[0]) < m * 1.2);
        return {x: inti.reduce((s, p) => s + p.x, 0) / inti.length, y: inti.reduce((s, p) => s + p.y, 0) / inti.length};
    }
    function perspektif(dari, ke) {
        const m = [];
        dari.forEach(([x, y], i) => {
            m.push([x, y, 1, 0, 0, 0, -x * ke[i].x, -y * ke[i].x, ke[i].x], [0, 0, 0, x, y, 1, -x * ke[i].y, -y * ke[i].y, ke[i].y]);
        });
        for (let i = 0; i < 8; i++) {
            let p = i;
            for (let j = i + 1; j < 8; j++) if (Math.abs(m[j][i]) > Math.abs(m[p][i])) p = j;
            [m[i], m[p]] = [m[p], m[i]];
            if (Math.abs(m[i][i]) < 1e-9) return null;
            for (let j = 0; j < 8; j++) {
                if (j === i) continue;
                const f = m[j][i] / m[i][i];
                for (let k = i; k < 9; k++) m[j][k] -= f * m[i][k];
            }
        }
        const h = m.map((b, i) => b[8] / b[i]);
        return (x, y) => { const d = h[6] * x + h[7] * y + 1; return [(h[0] * x + h[1] * y + h[2]) / d, (h[3] * x + h[4] * y + h[5]) / d]; };
    }
    function petak(g, n, ubah) {
        const kisi = [];
        for (let y = 0; y < n; y++) {
            kisi.push([]);
            for (let x = 0; x < n; x++) {
                let suara = 0;
                for (const [i, j] of [[0, 0], [.2, 0], [-.2, 0], [0, .2], [0, -.2]]) suara += g.di(...ubah(x + .5 + i, y + .5 + j));
                kisi[y].push(suara > 2 ? 1 : 0);
            }
        }
        return kisi;
    }

    /* ---- Mengurai isi petak QR. ---- */

    const TOTAL = [26, 44, 70, 100, 134, 172, 196, 242, 292, 346];
    /* Jumlah kode koreksi per blok dan jumlah blok untuk versi 1 sampai 10. Kunci mengikuti dua bit tingkat koreksi. */
    const KOREKSI = {
        1: [[7, 1], [10, 1], [15, 1], [20, 1], [26, 1], [18, 2], [20, 2], [24, 2], [30, 2], [18, 4]],
        0: [[10, 1], [16, 1], [26, 1], [18, 2], [24, 2], [16, 4], [18, 4], [22, 4], [22, 5], [26, 5]],
        3: [[13, 1], [22, 1], [18, 2], [26, 2], [18, 4], [24, 4], [18, 6], [22, 6], [20, 8], [24, 8]],
        2: [[17, 1], [28, 1], [22, 2], [16, 4], [22, 4], [28, 4], [26, 5], [26, 6], [24, 8], [28, 8]],
    };
    const BANTU = [[], [6, 18], [6, 22], [6, 26], [6, 30], [6, 34], [6, 22, 38], [6, 24, 42], [6, 26, 46], [6, 28, 50]];
    const TOPENG = [
        (x, y) => (x + y) % 2 === 0, (x, y) => y % 2 === 0, x => x % 3 === 0, (x, y) => (x + y) % 3 === 0,
        (x, y) => ((y >> 1) + Math.floor(x / 3)) % 2 === 0, (x, y) => (x * y) % 2 + (x * y) % 3 === 0,
        (x, y) => ((x * y) % 2 + (x * y) % 3) % 2 === 0, (x, y) => ((x + y) % 2 + (x * y) % 3) % 2 === 0,
    ];
    const FORMAT = Array.from({length: 32}, (_, d) => {
        let s = d << 10;
        for (let i = 14; i >= 10; i--) if (s >> i & 1) s ^= 0x537 << (i - 10);
        return (d << 10 | s) ^ 0x5412;
    });
    const PANGKAT = new Uint8Array(512), LOG = new Uint8Array(256);
    for (let i = 0, x = 1; i < 255; i++) {
        PANGKAT[i] = PANGKAT[i + 255] = x;
        LOG[x] = i;
        x = x << 1 ^ (x & 128 ? 0x11d : 0);
    }
    const kali = (a, b) => a && b ? PANGKAT[LOG[a] + LOG[b]] : 0, balik = a => PANGKAT[255 - LOG[a]];

    /* Reed-Solomon: memperbaiki paling banyak setengah dari jumlah kode koreksi. */
    function perbaiki(blok, ec) {
        const n = blok.length, nilai = (p, x) => p.reduceRight((s, k) => kali(s, x) ^ k, 0);
        const sindrom = Array.from({length: ec}, (_, i) => blok.reduce((s, b) => kali(s, PANGKAT[i]) ^ b, 0));
        if (!sindrom.some(Boolean)) return blok;
        let c = [1], b = [1], l = 0, m = 1, d0 = 1;
        for (let i = 0; i < ec; i++) {
            let d = sindrom[i];
            for (let j = 1; j <= l; j++) d ^= kali(c[j] || 0, sindrom[i - j]);
            if (!d) { m++; continue; }
            const lama = [...c], f = kali(d, balik(d0));
            b.forEach((k, j) => { c[j + m] = (c[j + m] || 0) ^ kali(f, k); });
            c = Array.from(c, k => k || 0);
            if (2 * l <= i) { l = i + 1 - l; b = lama; d0 = d; m = 1; } else m++;
        }
        if (l * 2 > ec) return null;
        const letak = [];
        for (let i = 0; i < n; i++) if (nilai(c, PANGKAT[(255 - i) % 255]) === 0) letak.push(i);
        if (letak.length !== l) return null;
        const omega = Array.from({length: ec}, (_, i) => { let s = 0; for (let j = 0; j <= Math.min(i, l); j++) s ^= kali(c[j] || 0, sindrom[i - j]); return s; });
        const turunan = c.map((k, i) => i % 2 ? k : 0).slice(1), hasil = [...blok];
        for (const i of letak) {
            const x = PANGKAT[(255 - i) % 255], bawah = nilai(turunan, x);
            if (!bawah) return null;
            hasil[n - 1 - i] ^= kali(PANGKAT[i], kali(nilai(omega, x), balik(bawah)));
        }
        return hasil;
    }
    function fungsi(n, versi) {
        const p = BANTU[versi - 1], akhir = p[p.length - 1];
        return (x, y) => x === 6 || y === 6 || (x < 9 && y < 9) || (x >= n - 8 && y < 9) || (x < 9 && y >= n - 8)
            || (versi > 6 && ((x >= n - 11 && y < 6) || (y >= n - 11 && x < 6)))
            || p.some(a => p.some(b => !((a === 6 && b === 6) || (a === 6 && b === akhir) || (a === akhir && b === 6)) && Math.abs(x - a) < 3 && Math.abs(y - b) < 3));
    }
    function urai(kisi) {
        const n = kisi.length, versi = (n - 17) / 4;
        if (versi < 1 || versi > 10 || versi % 1) return null;
        const satu = [], dua = [];
        for (let i = 0; i < 15; i++) {
            satu.push(i < 6 ? kisi[8][i] : i === 6 ? kisi[8][7] : i === 7 ? kisi[8][8] : i === 8 ? kisi[7][8] : kisi[14 - i][8]);
            dua.push(i < 7 ? kisi[n - 1 - i][8] : kisi[8][n - 15 + i]);
        }
        let format = -1, beda = 4;
        for (const bit of [satu, dua]) {
            const nilai = bit.reduce((s, b) => s << 1 | b, 0);
            FORMAT.forEach((f, i) => { let x = f ^ nilai, k = 0; while (x) { k += x & 1; x >>= 1; } if (k < beda) { beda = k; format = i; } });
        }
        if (format < 0) return null;
        const topeng = TOPENG[format & 7], tetap = fungsi(n, versi), kode = [];
        let bita = 0, isi = 0, naik = true;
        for (let kanan = n - 1; kanan > 0; kanan -= 2) {
            if (kanan === 6) kanan = 5;
            for (let i = 0; i < n; i++) {
                const y = naik ? n - 1 - i : i;
                for (const x of [kanan, kanan - 1]) {
                    if (tetap(x, y)) continue;
                    bita = bita << 1 | (kisi[y][x] ^ (topeng(x, y) ? 1 : 0));
                    if (++isi === 8) { kode.push(bita); bita = isi = 0; }
                }
            }
            naik = !naik;
        }
        const total = TOTAL[versi - 1], [ec, banyak] = KOREKSI[format >> 3][versi - 1], pendek = Math.floor(total / banyak) - ec, panjang = total % banyak;
        if (kode.length < total) return null;
        const blok = Array.from({length: banyak}, () => []);
        let k = 0;
        for (let i = 0; i <= pendek; i++) for (let j = 0; j < banyak; j++) if (i < pendek || j >= banyak - panjang) blok[j].push(kode[k++]);
        for (let i = 0; i < ec; i++) for (let j = 0; j < banyak; j++) blok[j].push(kode[k++]);
        const data = [];
        for (const b of blok) {
            const baik = perbaiki(b, ec);
            if (!baik) return null;
            data.push(...baik.slice(0, -ec));
        }
        return teks(data, versi);
    }
    function teks(data, versi) {
        const ALNUM = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ $%*+-./:', bita = [];
        let letak = 0;
        const sisa = () => data.length * 8 - letak;
        const ambil = n => { let s = 0; while (n--) { s = s << 1 | (data[letak >> 3] >> (7 - letak % 8) & 1); letak++; } return s; };
        const tulis = s => { for (const c of s) bita.push(c.charCodeAt(0)); };
        while (sisa() >= 4) {
            const mode = ambil(4);
            if (!mode) break;
            if (mode === 7) { const a = ambil(8); if (a & 128) ambil(a & 64 ? 16 : 8); continue; }
            if (![1, 2, 4].includes(mode)) return null;
            let n = ambil(versi < 10 ? {1: 10, 2: 9, 4: 8}[mode] : {1: 12, 2: 11, 4: 16}[mode]);
            if (n * (mode === 4 ? 8 : 3) > sisa()) return null;
            if (mode === 4) while (n--) bita.push(ambil(8));
            else if (mode === 2) {
                for (; n > 1; n -= 2) { const s = ambil(11); tulis((ALNUM[Math.floor(s / 45)] || '') + ALNUM[s % 45]); }
                if (n) tulis(ALNUM[ambil(6)] || '');
            } else {
                for (; n > 2; n -= 3) tulis(String(ambil(10)).padStart(3, '0'));
                if (n) tulis(String(ambil(n === 2 ? 7 : 4)).padStart(n, '0'));
            }
        }
        return bita.length ? new TextDecoder().decode(new Uint8Array(bita)) : null;
    }

    /* Membaca QR dari piksel RGBA. */
    function baca(rgba, w, h) {
        const g = gelapkan(rgba, w, h);
        for (const {a, b, c} of tigaSudut(sudut(g))) {
            const m = [modul(g, a, b), modul(g, b, a), modul(g, a, c), modul(g, c, a)].filter(Boolean);
            if (!m.length) continue;
            const kira = (jarak(a, b) + jarak(a, c)) / 2 / (m.reduce((s, x) => s + x, 0) / m.length) + 7, versi = Math.round((kira - 17) / 4);
            for (const v of [versi, versi + 1, versi - 1]) {
                if (v < 1 || v > 10) continue;
                const n = v * 4 + 17, u = {x: (b.x - a.x) / (n - 7), y: (b.y - a.y) / (n - 7)}, t = {x: (c.x - a.x) / (n - 7), y: (c.y - a.y) / (n - 7)};
                const bantu = v > 1 ? polaBantu(g, a, u, t, n) : null, empat = {x: b.x + c.x - a.x, y: b.y + c.y - a.y};
                for (const [p, s] of bantu ? [[bantu, 6.5], [empat, 3.5]] : [[empat, 3.5]]) {
                    const ubah = perspektif([[3.5, 3.5], [n - 3.5, 3.5], [3.5, n - 3.5], [n - s, n - s]], [a, b, c, p]);
                    const isi = ubah && urai(petak(g, n, ubah));
                    if (isi) return isi;
                }
            }
        }
        return null;
    }

    let bawaan, kanvas, giliran = 0;
    akar.bacaQr = async video => {
        bawaan ??= (async () => {
            try {
                return (await akar.BarcodeDetector.getSupportedFormats()).includes('qr_code') ? new akar.BarcodeDetector({formats: ['qr_code']}) : null;
            } catch { return null; }
        })();
        const alat = await bawaan;
        if (alat) return (await alat.detect(video))[0]?.rawValue ?? null;
        const w = video.videoWidth, h = video.videoHeight;
        if (!w || !h) return null;
        /* Bergantian seluruh gambar dan bagian tengah yang diperbesar, supaya QR kecil di layar HP tetap terbaca. */
        const bagian = giliran++ % 2 ? .55 : 1, skala = Math.min(1, 720 / (Math.max(w, h) * bagian));
        kanvas ??= document.createElement('canvas');
        kanvas.width = Math.round(w * bagian * skala);
        kanvas.height = Math.round(h * bagian * skala);
        const c = kanvas.getContext('2d', {willReadFrequently: true});
        c.drawImage(video, w * (1 - bagian) / 2, h * (1 - bagian) / 2, w * bagian, h * bagian, 0, 0, kanvas.width, kanvas.height);
        return baca(c.getImageData(0, 0, kanvas.width, kanvas.height).data, kanvas.width, kanvas.height);
    };
})(window);
