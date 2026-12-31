<style>.btn{min-height:64px}</style>
<script>
(() => {
    const sisa = document.querySelector('[data-sisa]');
    let timer, akhir;
    function resetIdle() {
        clearTimeout(timer);
        timer = setTimeout(() => location.replace('/kiosk'), 60000);
        akhir = Date.now() + 60000;
        tampilkan();
    }
    function tampilkan() {
        if (sisa) sisa.textContent = Math.max(0, Math.ceil((akhir - Date.now()) / 1000));
    }
    for (const event of ['keydown','pointerdown','input','scroll']) {
        document.addEventListener(event, resetIdle, {capture:true, passive:true});
    }
    window.addEventListener('pageshow', resetIdle);
    resetIdle();
    if (sisa) setInterval(tampilkan, 1000);
})();
</script>
