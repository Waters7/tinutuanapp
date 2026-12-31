/*
 * Menawarkan nama pegawai di bawah isian bertanda data-saran. Isinya tetap boleh diketik bebas, jadi tawaran ini boleh
 * diabaikan dan pencarian yang gagal tidak menghalangi pengisian.
 */
for (const isian of document.querySelectorAll('[data-saran]')) {
    const daftar = document.createElement('ul');
    let tunda, permintaan = 0, sorot = -1, terpilih = '';

    daftar.id = isian.id + '-saran';
    daftar.className = 'saran';
    daftar.hidden = true;
    daftar.setAttribute('role', 'listbox');
    daftar.setAttribute('aria-label', 'Saran nama pegawai');
    isian.setAttribute('role', 'combobox');
    isian.setAttribute('aria-autocomplete', 'list');
    isian.setAttribute('aria-controls', daftar.id);
    isian.setAttribute('aria-expanded', 'false');

    function tutup() {
        clearTimeout(tunda);
        permintaan++;
        sorot = -1;
        daftar.hidden = true;
        isian.setAttribute('aria-expanded', 'false');
        isian.removeAttribute('aria-activedescendant');
    }

    function pilih(baris) {
        terpilih = isian.value = baris.dataset.nama;
        tutup();
        isian.dispatchEvent(new Event('input', {bubbles: true}));
    }

    function sorotkan(ke) {
        const baris = [...daftar.children];
        sorot = (ke + baris.length) % baris.length;
        baris.forEach((satu, i) => satu.setAttribute('aria-selected', String(i === sorot)));
        isian.setAttribute('aria-activedescendant', baris[sorot].id);
        baris[sorot].scrollIntoView({block: 'nearest'});
    }

    function tampilkan(pegawai) {
        sorot = -1;
        isian.removeAttribute('aria-activedescendant');
        daftar.replaceChildren(...pegawai.map((satu, i) => {
            const baris = document.createElement('li'), keterangan = document.createElement('small');
            baris.id = daftar.id + '-' + i;
            baris.dataset.nama = satu.nama;
            baris.setAttribute('role', 'option');
            baris.setAttribute('aria-selected', 'false');
            keterangan.textContent = satu.keterangan;
            baris.append(satu.nama, keterangan);
            return baris;
        }));
        isian.offsetParent.append(daftar);
        daftar.hidden = false;
        daftar.style.left = isian.offsetLeft + 'px';
        daftar.style.top = isian.offsetTop + isian.offsetHeight + 'px';
        daftar.style.width = isian.offsetWidth + 'px';
        daftar.scrollTop = 0;
        isian.setAttribute('aria-expanded', 'true');
        daftar.scrollIntoView({block: 'nearest'});
    }

    async function cari(kata) {
        const id = ++permintaan;
        try {
            const respons = await fetch(isian.dataset.saran + '?q=' + encodeURIComponent(kata), {headers: {Accept: 'application/json'}, cache: 'no-store'});
            const pegawai = respons.ok ? await respons.json() : [];
            if (id !== permintaan) return;
            if (pegawai.length && isian.offsetParent) tampilkan(pegawai);
            else tutup();
        } catch {
            if (id === permintaan) tutup();
        }
    }

    isian.addEventListener('input', () => {
        const kata = isian.value.trim();
        clearTimeout(tunda);
        if (kata.length < 3 || kata === terpilih) tutup();
        else tunda = setTimeout(cari, 250, kata);
    });
    isian.addEventListener('keydown', event => {
        if (daftar.hidden) return;
        if (event.key === 'ArrowDown') sorotkan(sorot + 1);
        else if (event.key === 'ArrowUp') sorotkan(sorot < 0 ? -1 : sorot - 1);
        else if (event.key === 'Enter' && sorot >= 0) pilih(daftar.children[sorot]);
        else if (event.key === 'Escape') tutup();
        else return;
        event.preventDefault();
    });
    isian.addEventListener('blur', tutup);
    // Tanpa ini sentuhan pada saran lebih dulu menutup daftarnya karena isian kehilangan fokus.
    daftar.addEventListener('mousedown', event => event.preventDefault());
    daftar.addEventListener('click', event => {
        const baris = event.target.closest('li');
        if (baris) pilih(baris);
    });
}
