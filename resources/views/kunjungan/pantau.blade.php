<script>
(() => {
    const el = document.getElementById('posisi'), url = {{ Js::from($url) }};
    let terakhir = '';
    setInterval(async () => {
        if (document.hidden || el.querySelector('form[action$="survei"]')) return;
        try {
            const r = await fetch(url);
            if (!r.ok) return;
            const isi = await r.text();
            if (isi !== terakhir) el.innerHTML = terakhir = isi;
        } catch {}
    }, {{ $jeda }});
})();
</script>
