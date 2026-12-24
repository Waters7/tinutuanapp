(() => {
    'use strict';

    const form = document.getElementById('form-pindai');
    const code = document.getElementById('kode-aset');
    const button = document.getElementById('pindai-aset');
    const label = button.querySelector('span');
    const video = document.getElementById('video-aset');
    const message = document.getElementById('pesan-pindai');
    let scanning = false;
    let session = 0;

    function stop() {
        scanning = false;
        session++;
        video.srcObject?.getTracks().forEach(track => track.stop());
        video.srcObject = null;
        video.hidden = message.hidden = true;
        label.textContent = 'Pindai QR';
    }

    function unavailable() {
        stop();
        message.textContent = 'Pemindai kamera tidak tersedia. Masukkan kode peminjaman secara manual.';
        message.hidden = false;
        code.focus();
    }

    function readCode(raw) {
        let value = raw.trim();
        if (/^https?:\/\//i.test(value)) {
            const link = new URL(value);
            if (link.pathname !== '/panel/peminjaman') return '';
            value = link.searchParams.get('kode') ?? link.searchParams.get('q') ?? '';
        }
        return /^[a-z0-9._/-]{3,100}$/i.test(value) ? value : '';
    }

    if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia || !window.BarcodeDetector) return;
    document.getElementById('petunjuk-pindai').textContent = 'Pindai QR pemohon atau masukkan kode peminjaman.';
    button.hidden = false;
    button.addEventListener('click', async () => {
        if (scanning) return stop();
        const current = ++session;
        scanning = true;
        label.textContent = 'Batalkan';
        message.textContent = 'Menunggu izin kamera…';
        message.hidden = false;
        try {
            const detector = new BarcodeDetector({formats:['qr_code']});
            const stream = await navigator.mediaDevices.getUserMedia({
                video: {facingMode: {ideal:'environment'}}, audio:false
            });
            if (current !== session) {
                stream.getTracks().forEach(track => track.stop());
                return;
            }
            stream.getVideoTracks()[0].onended = () => {
                if (current === session) unavailable();
            };
            video.srcObject = stream;
            video.hidden = false;
            await video.play();
            if (current !== session) return;
            message.textContent = 'Arahkan kamera ke QR peminjaman.';
            while (current === session) {
                const [result] = await detector.detect(video);
                if (current !== session) return;
                if (result) {
                    const value = readCode(result.rawValue);
                    if (value) {
                        stop();
                        code.value = value;
                        form.requestSubmit();
                        return;
                    }
                    message.textContent = 'QR tidak sesuai. Pindai QR pada halaman status peminjaman.';
                }
                await new Promise(resolve => setTimeout(resolve, 300));
            }
        } catch {
            if (current === session) unavailable();
        }
    });
    form.addEventListener('submit', stop);
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) stop();
    });
    window.addEventListener('pagehide', stop);
})();
