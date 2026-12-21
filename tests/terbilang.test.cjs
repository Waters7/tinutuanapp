const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const suara = {};
vm.runInNewContext(fs.readFileSync(path.resolve(__dirname, '../public/kunjungan-suara.js'), 'utf8'), suara);

test('terbilang mencakup bilangan khusus dan pergantian satuan', () => {
    for (const [n, hasil] of [
        [0, 'nol'], [10, 'sepuluh'], [11, 'sebelas'], [16, 'enam belas'],
        [20, 'dua puluh'], [45, 'empat puluh lima'], [101, 'seratus satu'],
        [218, 'dua ratus delapan belas'], [1000, 'seribu'], [2034, 'dua ribu tiga puluh empat']
    ]) assert.equal(suara.terbilang(n), hasil);
});
test('panggilan menggunakan awalan, nomor dan nama loket', () => {
    assert.equal(suara.ucapan({kode:'L-016', nomor:16, loket:'Loket 1'}),
        'Nomor antrian, L, enam belas. Silakan menuju Loket satu.');
});
