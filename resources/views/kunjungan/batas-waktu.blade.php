<style>.btn{min-height:64px}</style>
<script>
(() => {
    let timer;
    function resetIdle() {
        clearTimeout(timer);
        timer = setTimeout(() => location.replace('/kiosk'), 60000);
    }
    for (const event of ['keydown','pointerdown','input','scroll']) {
        document.addEventListener(event, resetIdle, {capture:true, passive:true});
    }
    window.addEventListener('pageshow', resetIdle);
    resetIdle();
})();
</script>
