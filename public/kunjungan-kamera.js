(() => {
    'use strict';

    const el = id => document.getElementById(id);
    const form = el('kunjungan');
    const sections = [...form.querySelectorAll('section.isian')];
    const steps = [...el('tahapan').children];
    const submit = el('lanjut');
    const previous = el('kembali');
    const nim = el('nim');
    const name = el('nama');
    const service = el('jenis');
    const purpose = el('keperluan');
    const photo = el('foto');
    const video = el('kamera');
    const preview = el('pratinjau');
    const message = el('status-foto');
    const help = message.textContent;
    const capture = el('ambil');
    const canCapture = !!(window.isSecureContext && navigator.mediaDevices?.getUserMedia &&
        window.DataTransfer && window.File && HTMLCanvasElement.prototype.toBlob);
    let stage = 0;
    let cameraSession = 0;
    let takingPhoto = false;
    let previewUrl;
    let lookupId = 0;
    let lookupTimer;
    let autofilled = '';

    function setMessage(text, error = false) {
        message.textContent = text;
        message.classList.toggle('peringatan-foto', error);
    }

    function stopCamera() {
        cameraSession++;
        takingPhoto = false;
        video.srcObject?.getTracks().forEach(track => track.stop());
        video.srcObject = null;
        video.hidden = true;
        capture.hidden = el('batal').hidden = true;
        capture.disabled = true;
        el('buka').hidden = !canCapture;
        el('unggah').hidden = false;
        submit.disabled = false;
    }

    function showPreview() {
        stopCamera();
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            preview.removeAttribute('src');
            previewUrl = null;
        }
        const file = photo.files[0];
        el('ikon-kamera').toggleAttribute('hidden', !!file);
        preview.hidden = el('hapus').hidden = !file;
        el('buka').textContent = file ? 'Foto ulang' : 'Buka kamera';
        el('unggah').textContent = file ? 'Ganti berkas' : 'Unggah foto';
        if (file) {
            previewUrl = URL.createObjectURL(file);
            preview.src = previewUrl;
            setMessage('Foto siap disimpan bersama data kunjungan.');
        } else {
            setMessage(canCapture ? help : 'Gunakan unggah foto. '+help);
        }
    }

    function selectPhoto() {
        const file = photo.files[0];
        if (file && (!['image/jpeg','image/png','image/webp'].includes(file.type) ||
            file.size > 10 * 1024 * 1024)) {
            photo.value = '';
            showPreview();
            setMessage('Foto tidak dapat digunakan. '+help, true);
            return;
        }
        showPreview();
    }

    photo.addEventListener('change', selectPhoto);
    el('unggah').onclick = () => photo.click();
    el('hapus').onclick = () => {
        photo.value = '';
        showPreview();
    };
    preview.onerror = () => {
        photo.value = '';
        showPreview();
        setMessage('Foto tidak terbaca. Pilih berkas lain.', true);
    };

    function cameraUnavailable() {
        showPreview();
        setMessage('Kamera tidak tersedia. Periksa izin kamera atau unggah foto dari perangkat.', true);
    }

    el('buka').onclick = async () => {
        const session = ++cameraSession;
        takingPhoto = true;
        submit.disabled = true;
        el('buka').hidden = el('unggah').hidden = el('hapus').hidden = true;
        el('batal').hidden = false;
        setMessage('Menunggu izin kamera…');
        try {
            const stream = await navigator.mediaDevices.getUserMedia({
                audio: false,
                video: {facingMode: {ideal:'user'},width: {ideal:1280},height: {ideal:960}},
            });
            if (session !== cameraSession) {
                stream.getTracks().forEach(track => track.stop());
                return;
            }
            stream.getVideoTracks()[0].onended = () => {
                if (session === cameraSession) cameraUnavailable();
            };
            el('ikon-kamera').setAttribute('hidden', '');
            preview.hidden = true;
            video.hidden = false;
            video.srcObject = stream;
            await video.play();
            if (session !== cameraSession) return;
            capture.disabled = capture.hidden = false;
            setMessage('Posisikan wajah di tengah bingkai.');
        } catch {
            if (session === cameraSession) cameraUnavailable();
        }
    };

    capture.onclick = () => {
        const session = cameraSession;
        capture.disabled = true;
        const canvas = document.createElement('canvas');
        const ratio = Math.min(1, 1600 / Math.max(video.videoWidth, video.videoHeight));
        canvas.width = Math.round(video.videoWidth * ratio);
        canvas.height = Math.round(video.videoHeight * ratio);
        try {
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            canvas.toBlob(blob => {
                if (session !== cameraSession) return;
                try {
                    if (!blob) throw new Error();
                    const transfer = new DataTransfer();
                    transfer.items.add(new File([blob], 'kunjungan.jpg', {type:'image/jpeg'}));
                    photo.files = transfer.files;
                    if (!photo.files.length) throw new Error();
                    selectPhoto();
                } catch {
                    cameraUnavailable();
                }
            }, 'image/jpeg', 0.88);
        } catch {
            cameraUnavailable();
        }
    };
    el('batal').onclick = showPreview;
    document.addEventListener('visibilitychange', () => {
        if (document.hidden && takingPhoto) showPreview();
    });
    window.addEventListener('pagehide', () => {
        stopCamera();
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        clearTimeout(lookupTimer);
        lookupId++;
    });
    window.addEventListener('pageshow', event => {
        if (event.persisted) location.reload();
    });

    nim?.addEventListener('input', () => {
        clearTimeout(lookupTimer);
        const request = ++lookupId;
        const code = nim.value.trim();
        if (name.value === autofilled) name.value = '';
        autofilled = '';
        el('cari').textContent = 'Nama akan terisi otomatis jika data NIM tersedia.';
        if (code.length < 4) return;
        lookupTimer = setTimeout(async () => {
            el('cari').textContent = 'Mencari data…';
            try {
                const response = await fetch('/kiosk/nim?nim='+encodeURIComponent(code), {
                    headers: {Accept:'application/json'}, cache:'no-store'
                });
                if (!response.ok) throw new Error();
                const data = await response.json();
                if (request !== lookupId) return;
                if (!data.nama) throw new Error();
                if (!name.value.trim() && stage === 0) {
                    autofilled = data.nama;
                    name.value = data.nama;
                }
                el('cari').textContent = 'Data ditemukan'+(data.prodi ? ' · '+data.prodi : '');
            } catch {
                if (request === lookupId) el('cari').textContent = 'Data belum tersedia. Silakan isi nama secara manual.';
            }
        }, 500);
    });

    const kinds = [...form.querySelectorAll('[name=maksud]')];
    const person = el('pegawai');
    let previousService = service?.value ? service.selectedOptions[0].text : '';

    /* Hanya isian yang sesuai pilihan yang tampil dan ikut terkirim. */
    function setKind() {
        const kind = kinds.find(input => input.checked)?.value;
        for (const [name, field] of [['layanan', service], ['bertemu', person]]) {
            field.closest('label').hidden = field.disabled = name !== kind;
            field.required = name === kind;
        }
        if (kind === 'bertemu' && purpose.value === previousService) purpose.value = previousService = service.value = '';
    }
    if (kinds.length) {
        kinds.forEach(input => input.addEventListener('change', setKind));
        setKind();
    }
    service?.addEventListener('change', () => {
        const value = service.value ? service.selectedOptions[0].text : '';
        if (!purpose.value.trim() || purpose.value === previousService) purpose.value = value;
        previousService = value;
    });

    function review() {
        el('cek-nama').textContent = name.value;
        el('cek-keperluan').textContent = purpose.value;
        for (const id of ['layanan', 'pegawai']) {
            const field = id === 'layanan' ? service : person;
            const filled = !!field?.value && !field.disabled;
            el('data-'+id).hidden = !filled;
            el('cek-'+id).textContent = filled ? (field.selectedOptions?.[0].text ?? field.value.trim()) : '';
        }
        showPreview();
    }

    function displayStage(index, focus = true) {
        if (takingPhoto) stopCamera();
        stage = index;
        sections.forEach((section, i) => {
            section.hidden = i !== stage;
            steps[i].classList.toggle('selesai', i < stage);
            if (i === stage) steps[i].setAttribute('aria-current','step');
            else steps[i].removeAttribute('aria-current');
        });
        previous.hidden = stage === 0;
        submit.textContent = ['Lanjut ke tujuan', 'Lanjut ke foto', 'Catat kunjungan'][stage];
        if (stage === 2) review();
        if (focus) {
            sections[stage].focus({preventScroll:true});
            window.scrollTo(0, 0);
        }
    }

    previous.onclick = () => displayStage(stage - 1);
    form.onsubmit = event => {
        if (takingPhoto || submit.disabled) {
            event.preventDefault();
            return;
        }
        for (let i = 0; i <= stage; i++) {
            const invalid = sections[i].querySelector(':invalid');
            if (!invalid) continue;
            event.preventDefault();
            if (stage !== i) displayStage(i);
            if (invalid === photo) {
                setMessage('Ambil atau unggah foto tamu VIP terlebih dahulu.', true);
                el('unggah').focus();
            } else {
                invalid.reportValidity();
            }
            return;
        }
        if (stage < 2) {
            event.preventDefault();
            displayStage(stage + 1);
            return;
        }
        submit.disabled = true;
        submit.textContent = 'Menyimpan…';
    };

    form.noValidate = true;
    photo.hidden = true;
    el('bingkai').hidden = el('opsi-foto').hidden = el('ringkasan').hidden = false;
    displayStage(0, false);
})();
