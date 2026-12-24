<button type="button" class="btn secondary" id="baca">Pindai QR dengan kamera</button>
<video playsinline muted id="kamera" hidden style="width:100%;border-radius:16px"></video>
@include('kunjungan.unggah-qr', ['tujuanQr' => request()->is('kiosk/booking') ? 'booking' : 'kunjungan'])
<p class="tiny" role="status" id="petunjuk"></p>
<script>
const video=document.getElementById('kamera'),pesan=document.getElementById('petunjuk'),baca=document.getElementById('baca'),input=document.getElementById('kode');
function stopCamera(){
    video.srcObject?.getTracks().forEach(t=>t.stop());
    video.hidden=true;
    baca.textContent='Pindai QR dengan kamera';
}
window.addEventListener('pagehide',stopCamera);
baca.hidden = !window.isSecureContext || !window.BarcodeDetector || !navigator.mediaDevices?.getUserMedia;
baca.onclick=async()=>{
    if(!video.hidden){stopCamera();return}
    try{
        if(!window.BarcodeDetector) throw Error();
        const qr=new BarcodeDetector({formats:['qr_code']});
        video.srcObject=await navigator.mediaDevices.getUserMedia({video:{facingMode:'user'}});
        video.hidden=false;
        await video.play();
        pesan.textContent='Arahkan QR ke kamera.';
        baca.textContent='Matikan kamera';
        while(!video.hidden){
            const [hasil]=await qr.detect(video);
            if(hasil){
                let kode=hasil.rawValue;
                try{kode=new URL(kode).searchParams.get('kode')||''}catch{}
                if(/^[A-Z0-9-]{3,60}$/i.test(kode)){
                    stopCamera();
                    input.value=kode;
                    input.form.requestSubmit();
                    break;
                }
            }
            await new Promise(resolve=>setTimeout(resolve,300));
        }
    }catch{stopCamera();pesan.textContent='Kamera atau pemindai tidak tersedia di browser ini. Masukkan kode secara manual.'}
};
</script>
