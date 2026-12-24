<button type="button" class="btn secondary" id="pilih-qr" hidden>Baca foto QR</button>
<input id="foto-qr" type="file" hidden accept="image/png,image/jpeg,image/webp" aria-label="Pilih gambar kode QR">
<p id="status-qr" role="status" style="flex-basis:100%;font-size:14px" hidden></p>
@push('scripts')
<script>
(() => {
    const pilih = document.getElementById('pilih-qr');
    const fileInput = document.getElementById('foto-qr');
    const status = document.getElementById('status-qr');
    const form = pilih.form;
    const kode = form.elements.namedItem('kode');
    if (!window.fetch || !HTMLCanvasElement.prototype.toBlob) return;
    pilih.hidden = false;
    pilih.onclick = () => {
        document.getElementById('kamera')?.srcObject?.getTracks().forEach(track => track.stop());
        if (window.stopCamera) stopCamera();
        const video = document.getElementById('video-aset');
        if (video && !video.hidden) document.getElementById('pindai-aset').click();
        fileInput.click();
    };
    fileInput.onchange = async () => {
        const file = fileInput.files[0];
        if (!file) return;
        fileInput.value = '';
        status.hidden = false;
        if (file.size > 10 * 1024 * 1024 || !['image/jpeg','image/png','image/webp'].includes(file.type)) {
            status.textContent = 'Gunakan gambar JPG, PNG atau WEBP hingga 10 MB.';
            return;
        }
        pilih.disabled = true;
        status.textContent = 'Membaca QR…';
        const url = URL.createObjectURL(file);
        try {
            const gambar = new Image();
            gambar.src = url;
            await gambar.decode();
            const rasio = Math.min(1, 960 / Math.max(gambar.naturalWidth, gambar.naturalHeight));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(gambar.naturalWidth * rasio);
            canvas.height = Math.round(gambar.naturalHeight * rasio);
            const ctx = canvas.getContext('2d');
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(gambar, 0, 0, canvas.width, canvas.height);
            const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
            if (!blob) throw new Error();
            const data = new FormData();
            data.append('gambar', blob, 'qr.png');
            data.append('tujuan', @js($tujuanQr));
            const hasil = await fetch(@js(route('qr.baca')), {
                method:'POST',
                headers:{Accept:'application/json', 'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},
                body:data
            });
            if (hasil.status === 429) {
                status.textContent = 'Terlalu banyak percobaan. Tunggu sebentar atau masukkan kode.';
                return;
            }
            const jawaban = await hasil.json();
            if (!hasil.ok || !jawaban.kode) {
                status.textContent = jawaban.errors?.gambar?.[0] || 'QR belum terbaca. Masukkan kode secara manual.';
                return;
            }
            kode.value = jawaban.kode;
            status.textContent = 'Kode berhasil dibaca.';
            form.requestSubmit();
        } catch {
            status.textContent = 'Gambar tidak terbaca. Coba foto lain atau masukkan kode.';
        } finally {
            URL.revokeObjectURL(url);
            pilih.disabled = false;
        }
    };
})();
</script>
@endpush
