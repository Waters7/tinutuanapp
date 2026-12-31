/*
 * Memperbarui bagian halaman bertanda data-segar tanpa memuat ulang. Bagian yang sedang dipakai, misalnya tombolnya
 * terpilih atau rinciannya terbuka, dibiarkan sampai selesai.
 */
(() => {
    const info = document.getElementById('diperbarui');
    const jeda = Number(document.currentScript.dataset.jeda) * 1000;
    let memuat = false;

    async function segarkan() {
        if (memuat || document.hidden) return;
        memuat = true;
        try {
            const hasil = await fetch(location.href, {headers: {Accept: 'text/html'}, cache: 'no-store'});
            if (!hasil.ok || hasil.redirected) throw new Error();
            const baru = new DOMParser().parseFromString(await hasil.text(), 'text/html');
            for (const lama of document.querySelectorAll('[data-segar]')) {
                const ganti = baru.querySelector('[data-segar="' + lama.dataset.segar + '"]');
                if (!ganti || lama.innerHTML === ganti.innerHTML || lama.contains(document.activeElement) || lama.querySelector('[open]')) continue;
                lama.replaceChildren(...ganti.childNodes);
            }
            info.textContent = 'Diperbarui ' + new Date().toLocaleTimeString('id-ID', {hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Makassar'}) + ' WITA';
        } catch {
            info.textContent = 'Pembaruan tertunda';
        } finally {
            memuat = false;
        }
    }
    setInterval(segarkan, jeda);
    document.addEventListener('visibilitychange', segarkan);
})();
