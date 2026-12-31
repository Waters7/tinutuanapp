@php
$tujuanQr = request()->is('kiosk/booking') ? 'booking' : 'kunjungan';
$diKiosk = request()->is('kiosk/*') || session('mode_kiosk');
@endphp
<style>
.bidik{position:relative;overflow:hidden;border-radius:14px;background:#14211B;aspect-ratio:4/3}
.bidik video{width:100%;height:100%;display:block;object-fit:cover}
.bidik.cermin video{transform:scaleX(-1)}
.bidik::after{content:'';position:absolute;inset:0;margin:auto;height:68%;aspect-ratio:1;border:3px solid #F2B33D;border-radius:16px;box-shadow:0 0 0 999px #0b1f1859}
</style>
<button type="button" class="btn secondary" id="baca" hidden>Pindai QR dengan kamera</button>
<div class="bidik" id="bidik" hidden><video playsinline muted id="kamera" aria-label="Gambar kamera untuk memindai QR"></video></div>
<button type="button" class="btn secondary" id="ganti-kamera" hidden>Ganti kamera</button>
@include('kunjungan.unggah-qr')
<p class="tiny" role="status" id="petunjuk"></p>
<script src="/qr-baca.js?v={{ config('tinutuan.versi') }}"></script>
<script>
const video=document.getElementById('kamera'),bidik=document.getElementById('bidik'),pesan=document.getElementById('petunjuk'),baca=document.getElementById('baca'),ganti=document.getElementById('ganti-kamera'),input=document.getElementById('kode');
const jalurQr=@js($tujuanQr === 'booking' ? '/booking/status' : '/antrian/cek'), namaQr=@js($tujuanQr === 'booking' ? 'QR booking' : 'QR kunjungan'), arahKamera=@js($diKiosk ? 'user' : 'environment');
let sesiKamera=0, kameraDipilih=null;
function stopCamera(){
    sesiKamera++;
    video.srcObject?.getTracks().forEach(t=>t.stop());
    video.srcObject=null;
    bidik.hidden=ganti.hidden=true;
    baca.textContent='Pindai QR dengan kamera';
}
function kodeQr(isi){
    isi=isi.trim();
    if(/^https?:\/\//i.test(isi)){
        const url=new URL(isi);
        isi=url.pathname===jalurQr?url.searchParams.get('kode')||'':'';
    }
    return /^[A-Z0-9-]{3,60}$/i.test(isi)?isi:'';
}
function sebabGagal(e){
    if(!window.isSecureContext) return 'Browser hanya mengizinkan kamera lewat alamat https atau localhost. Gunakan Baca foto QR atau masukkan kode.';
    return {
        NotAllowedError:'Izin kamera ditolak. Buka pengaturan situs di samping alamat halaman, izinkan kamera, lalu coba lagi.',
        NotFoundError:'Kamera tidak ditemukan. Sambungkan kamera, gunakan Baca foto QR, atau masukkan kode.',
        NotReadableError:'Kamera sedang dipakai aplikasi lain. Tutup aplikasi itu, lalu coba lagi.',
    }[e?.name]||'Kamera belum dapat dibuka. Gunakan Baca foto QR atau masukkan kode.';
}
async function bukaKamera(){
    stopCamera();
    const sesi=sesiKamera;
    baca.textContent='Matikan kamera';
    pesan.textContent='Menunggu izin kamera…';
    try{
        const aliran=await navigator.mediaDevices.getUserMedia({audio:false,video:{width:{ideal:1280},height:{ideal:960},...(kameraDipilih?{deviceId:{exact:kameraDipilih}}:{facingMode:{ideal:arahKamera}})}});
        if(sesi!==sesiKamera){aliran.getTracks().forEach(t=>t.stop());return}
        const jalur=aliran.getVideoTracks()[0],atur=jalur.getSettings();
        jalur.onended=()=>{if(sesi===sesiKamera){stopCamera();pesan.textContent='Kamera terputus. Coba lagi atau masukkan kode.'}};
        kameraDipilih=atur.deviceId||null;
        bidik.classList.toggle('cermin',atur.facingMode?atur.facingMode==='user':arahKamera==='user');
        video.srcObject=aliran;
        bidik.hidden=false;
        await video.play();
        ganti.hidden=(await navigator.mediaDevices.enumerateDevices()).filter(d=>d.kind==='videoinput').length<2;
        if(sesi!==sesiKamera){ganti.hidden=true;return}
        pesan.textContent='Arahkan '+namaQr+' ke dalam kotak.';
        while(sesi===sesiKamera){
            const isi=await bacaQr(video);
            if(sesi!==sesiKamera)return;
            if(isi){
                const kode=kodeQr(isi);
                if(kode){
                    stopCamera();
                    pesan.textContent='Kode '+kode+' terbaca.';
                    input.value=kode;
                    input.form.requestSubmit();
                    return;
                }
                pesan.textContent='QR ini bukan '+namaQr+'. Gunakan QR yang sesuai.';
            }
            await new Promise(resolve=>setTimeout(resolve,150));
        }
    }catch(e){
        if(sesi!==sesiKamera)return;
        stopCamera();
        kameraDipilih=null;
        pesan.textContent=sebabGagal(e);
    }
}
baca.hidden=false;
baca.onclick=()=>{
    if(video.srcObject||baca.textContent==='Matikan kamera'){stopCamera();pesan.textContent='';return}
    bukaKamera();
};
ganti.onclick=async()=>{
    const daftar=(await navigator.mediaDevices.enumerateDevices()).filter(d=>d.kind==='videoinput');
    const urut=daftar.findIndex(d=>d.deviceId===kameraDipilih);
    kameraDipilih=daftar[(urut+1)%daftar.length]?.deviceId||null;
    bukaKamera();
};
window.addEventListener('pagehide',stopCamera);
document.addEventListener('visibilitychange',()=>{if(document.hidden&&video.srcObject){stopCamera();pesan.textContent=''}});
@if(request()->is('kiosk/booking'))
/* Di perangkat resepsionis yang izinnya sudah diberikan, kamera langsung siap memindai. */
navigator.permissions?.query({name:'camera'}).then(izin=>{if(izin.state==='granted'&&!input.value)bukaKamera()}).catch(()=>{});
@endif
</script>
