function terbilang(n) {
    const kata=['nol','satu','dua','tiga','empat','lima','enam','tujuh','delapan','sembilan','sepuluh','sebelas'];
    n=Number(n);
    if(!Number.isSafeInteger(n)||n<0||n>=1000000)return String(n);
    if(n<12)return kata[n];
    if(n<20)return kata[n-10]+' belas';
    const bagian=(pembagi,satuan,awalan)=> {
        const utama=Math.floor(n/pembagi);
        return (utama===1 && awalan?awalan:terbilang(utama)+' '+satuan)+(n%pembagi?' '+terbilang(n%pembagi):'');
    };
    if(n<100)return bagian(10,'puluh');
    if(n<1000)return bagian(100,'ratus','seratus');
    return bagian(1000,'ribu','seribu');
}

function ucapan(p) {
    const huruf=[...p.kode.split('-')[0]].join(' ');
    return 'Nomor antrian, '+huruf+', '+terbilang(p.nomor)+'. Silakan menuju '+p.loket.replace(/\d+/g,n=>terbilang(n))+'.';
}

function suaraIndonesia(){
    return window.speechSynthesis?.getVoices().find(v=>/^id\b/i.test(v.lang));
}

class PengerasSuara {
    aktif=false;
    urutan=Promise.resolve();

    constructor(tampil){
        this.tampil=tampil;
    }

    async aktifkan(){
        if(!window.speechSynthesis){
            this.tampil('Peramban ini tidak mendukung panggilan suara.');
            return false;
        }
        try{
            this.audio=new AudioContext();
            await this.audio.resume();
        }catch{}
        speechSynthesis.resume();
        this.aktif=true;
        this.tampil(suaraIndonesia()?'':'Suara bahasa Indonesia belum tersedia. Menggunakan suara bawaan.');
        return true;
    }

    async bel(){
        const ac=this.audio;
        if(!ac)return;
        for(const [frekuensi,jeda] of [[880,0],[660,.38]]){
            const o=ac.createOscillator(),g=ac.createGain(),t=ac.currentTime+jeda;
            o.frequency.value=frekuensi;
            g.gain.setValueAtTime(.0001,t);
            g.gain.exponentialRampToValueAtTime(.35,t+.03);
            g.gain.exponentialRampToValueAtTime(.0001,t+.7);
            o.connect(g).connect(ac.destination);
            o.start(t);
            o.stop(t+.75);
        }
        await new Promise(r=>setTimeout(r,1200));
    }

    ucap(p){
        return new Promise(resolve=>{
            const pesan=new SpeechSynthesisUtterance(ucapan(p));
            pesan.lang='id-ID';
            pesan.rate=Number(p.kecepatan);
            const v=suaraIndonesia();
            if(v)pesan.voice=v;
            const timeout=setTimeout(resolve,18000);
            pesan.onend=()=>{clearTimeout(timeout);resolve()};
            pesan.onerror=()=>{
                clearTimeout(timeout);
                this.tampil('Panggilan suara gagal. Periksa suara bahasa Indonesia dan izin audio.');
                resolve();
            };
            speechSynthesis.speak(pesan);
        });
    }

    antrikan(p){
        if(!this.aktif)return;
        this.urutan=this.urutan.then(async()=>{
            if(p.bel)await this.bel();
            await this.ucap(p);
            if(p.dua){
                await new Promise(r=>setTimeout(r,600));
                await this.ucap(p);
            }
        }).catch(()=>this.tampil('Periksa izin suara perangkat.'));
    }
}
