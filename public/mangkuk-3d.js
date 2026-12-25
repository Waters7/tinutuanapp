/* Mangkuk tinutuan 3D di halaman awal dan halaman masuk. WebGL murni tanpa pustaka tambahan. */
(() => {
    const wadah = document.getElementById('mangkuk');
    const kanvas = wadah?.querySelector('canvas');
    const gl = kanvas?.getContext('webgl', {alpha: true, antialias: true});
    if (!gl) return;

    const diam = matchMedia('(prefers-reduced-motion: reduce)');
    const VS = `attribute vec3 p,n;uniform mat4 vp,m;varying vec3 P,N;
        void main(){vec4 w=m*vec4(p,1.);P=w.xyz;N=mat3(m)*n;gl_Position=vp*w;}`;
    const FS = `precision mediump float;varying vec3 P,N;uniform vec3 warna,mata;uniform float kilap,bayang;
        void main(){
            if(bayang>0.){float a=smoothstep(1.,.1,length(N.xz));gl_FragColor=vec4(vec3(.24,.13,0.)*a*bayang,a*bayang);return;}
            vec3 n=normalize(N),v=normalize(mata-P);if(dot(n,v)<0.)n=-n;
            vec3 l=normalize(vec3(-.55,.9,.6));
            float d=max(dot(n,l),0.),s=pow(max(dot(n,normalize(l+v)),0.),42.);
            float tepi=pow(1.-max(dot(n,v),0.),3.);
            gl_FragColor=vec4(warna*(.6+.13*n.y+.42*d)+s*kilap+tepi*.1,1.);}`;
    const program = gl.createProgram();
    for (const [jenis, isi] of [[gl.VERTEX_SHADER, VS], [gl.FRAGMENT_SHADER, FS]]) {
        const s = gl.createShader(jenis);
        gl.shaderSource(s, isi);
        gl.compileShader(s);
        gl.attachShader(program, s);
    }
    gl.linkProgram(program);
    if (!gl.getProgramParameter(program, gl.LINK_STATUS)) return;
    gl.useProgram(program);
    const u = {};
    for (const nama of ['vp', 'm', 'warna', 'mata', 'kilap', 'bayang']) u[nama] = gl.getUniformLocation(program, nama);
    const aP = gl.getAttribLocation(program, 'p'), aN = gl.getAttribLocation(program, 'n');
    gl.enableVertexAttribArray(aP);
    gl.enableVertexAttribArray(aN);

    /* Bentuk dibangun dari fungsi permukaan f(u,v) dengan normal dari selisih hingga. */
    function jala(nu, nv, f, normal) {
        const data = [], indeks = [], e = 1e-3;
        for (let i = 0; i <= nu; i++) for (let j = 0; j <= nv; j++) {
            const a = Math.min(Math.max(i / nu, 2 * e), 1 - 2 * e), b = j / nv, p = f(i / nu, b);
            let n;
            if (normal) n = normal(i / nu, b);
            else {
                const [x1, x2, y1, y2] = [f(a - e, b), f(a + e, b), f(a, b - e), f(a, b + e)];
                const s = x2.map((x, k) => x - x1[k]), t = y2.map((y, k) => y - y1[k]);
                n = [s[1] * t[2] - s[2] * t[1], s[2] * t[0] - s[0] * t[2], s[0] * t[1] - s[1] * t[0]];
                const pj = Math.hypot(...n) || 1;
                n = n.map(x => x / pj);
            }
            data.push(...p, ...n);
            if (i < nu && j < nv) {
                const k = i * (nv + 1) + j;
                indeks.push(k, k + 1, k + nv + 1, k + 1, k + nv + 2, k + nv + 1);
            }
        }
        const vb = gl.createBuffer(), ib = gl.createBuffer();
        gl.bindBuffer(gl.ARRAY_BUFFER, vb);
        gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(data), gl.STATIC_DRAW);
        gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, ib);
        gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, new Uint16Array(indeks), gl.STATIC_DRAW);
        return {vb, ib, jumlah: indeks.length};
    }
    const TAU = Math.PI * 2;
    const putar = profil => (a, b) => {
        const t = a * (profil.length - 1), i = Math.min(Math.floor(t), profil.length - 2), f = t - i;
        const q = k => profil[Math.min(Math.max(k, 0), profil.length - 1)];
        const [r, y] = [0, 1].map(k => {
            const [p0, p1, p2, p3] = [q(i - 1)[k], q(i)[k], q(i + 1)[k], q(i + 2)[k]];
            return .5 * (2 * p1 + (p2 - p0) * f + (2 * p0 - 5 * p1 + 4 * p2 - p3) * f * f + (3 * p1 - p0 - 3 * p2 + p3) * f * f * f);
        });
        return [r * Math.cos(b * TAU), y, r * Math.sin(b * TAU)];
    };
    const pangkat = (x, e) => Math.sign(x) * Math.pow(Math.abs(x), e);
    const elips = (e, sx, sy, sz, lancip = 0) => (a, b) => {
        const t = (a - .5) * Math.PI, w = b * TAU, y = pangkat(Math.sin(t), e), c = pangkat(Math.cos(t), e) * (1 - lancip * y);
        return [sx * c * pangkat(Math.cos(w), e), sy * y, sz * c * pangkat(Math.sin(w), e)];
    };
    const bentuk = {
        luar: jala(60, 64, putar([[0, -1.3], [.7, -1.3], [.8, -1.24], [.76, -1.02], [1.15, -.86], [1.72, -.36], [2.06, .3], [2.16, .72], [2.1, .8], [2.02, .74]])),
        dalam: jala(24, 64, putar([[2.04, .77], [1.95, .4], [1.7, 0], [1.2, -.3], [0, -.4]])),
        bubur: jala(18, 64, (a, b) => {
            const r = a * 1.94, w = b * TAU;
            return [r * Math.cos(w), .46 + .07 * a * Math.sin(3 * w + 4 * a) + .05 * Math.cos(9 * a) * (1 - a), r * Math.sin(w)];
        }),
        jagung: jala(16, 20, elips(.8, .2, .27, .16, .32)),
        labu: jala(24, 32, elips(.38, .33, .3, .31)),
        daun: jala(18, 10, (a, b) => {
            const l = .36 * Math.pow(Math.sin(Math.PI * Math.min(a * .97 + .015, 1)), .8) * (1 - .35 * a), x = (b - .5) * 2;
            return [x * l, .34 * Math.sin(a * 2.3) + .16 * Math.abs(x) * l * 2.4, (a - .5) * 1.5];
        }),
        cabai: jala(24, 12, (a, b) => {
            const r = .13 * Math.pow(Math.sin(Math.PI * Math.min(.12 + a * .87, .995)), .7) * (1.15 - a * .55), w = b * TAU, s = (a - .5) * 1.5;
            return [Math.sin(s) * .75 + Math.sin(s) * r * Math.cos(w), Math.cos(s) * .55 + Math.cos(s) * r * Math.cos(w) - .4, r * Math.sin(w)];
        }),
        bayang: jala(1, 40, (a, b) => [a * Math.cos(b * TAU), 0, a * Math.sin(b * TAU)], (a, b) => [a * Math.cos(b * TAU), 0, a * Math.sin(b * TAU)]),
    };

    const rgb = h => [1, 3, 5].map(i => parseInt(h.slice(i, i + 2), 16) / 255);
    /* jenis, warna, letak akhir, putaran, ukuran */
    const bahan = [
        ['labu', '#F08A24', [-.95, .72, .7], [.4, .5, .2], 1.05], ['labu', '#F59A2E', [-1.55, 1.7, -.1], [.7, .2, .5], .95],
        ['labu', '#F08A24', [.35, .66, -.95], [.2, .9, .4], .95], ['labu', '#F59A2E', [.62, 2.35, -.35], [.9, .3, .1], .78],
        ['jagung', '#FFE88A', [.62, .7, .95], [1.2, .2, .5], 1], ['jagung', '#FFE169', [1.25, .72, .15], [.9, .8, 1.1], 1.05],
        ['jagung', '#FFE88A', [-.25, 1.45, .75], [.4, .1, .9], 1.05], ['jagung', '#FFE169', [1.72, 1.62, .35], [.3, .5, .4], 1.1],
        ['jagung', '#FFE88A', [-.75, 2.55, -.2], [1, .4, .2], .95], ['jagung', '#FFE169', [-1.35, .7, -.55], [1.4, .3, .8], 1],
        ['daun', '#3E9145', [-.1, .9, .1], [-.5, .5, .1], 1.15], ['daun', '#57A93F', [.75, 1.4, -.2], [-1, -.7, .3], 1.05],
        ['daun', '#3E9145', [-2.15, 1.05, .45], [-.7, 1.4, .2], .85], ['daun', '#57A93F', [-.1, 2.15, .1], [-1.1, .3, -.3], .9],
        ['cabai', '#D93A2B', [1.0, .95, .75], [.2, -.5, .3], .95], ['cabai', '#D93A2B', [1.5, 2.3, -.1], [.3, .6, -.7], .85],
    ].map(([jenis, warna, tujuan, putaran, ukuran], i) => ({
        jenis, tujuan, putaran, ukuran, warna: rgb(warna), fase: i * 1.7,
        p: [tujuan[0] * .5, 7 + i * .55, tujuan[2] * .5], v: [0, 0, 0], sp: 5 + i * .3, sv: 0,
    }));

    const kali = (a, b) => {
        const o = new Float32Array(16);
        for (let i = 0; i < 4; i++) for (let j = 0; j < 4; j++) for (let k = 0; k < 4; k++) o[i * 4 + j] += b[i * 4 + k] * a[k * 4 + j];
        return o;
    };
    const geser = (x, y, z) => [1, 0, 0, 0, 0, 1, 0, 0, 0, 0, 1, 0, x, y, z, 1];
    const skala = s => [s, 0, 0, 0, 0, s, 0, 0, 0, 0, s, 0, 0, 0, 0, 1];
    const rx = a => [1, 0, 0, 0, 0, Math.cos(a), Math.sin(a), 0, 0, -Math.sin(a), Math.cos(a), 0, 0, 0, 0, 1];
    const ry = a => [Math.cos(a), 0, -Math.sin(a), 0, 0, 1, 0, 0, Math.sin(a), 0, Math.cos(a), 0, 0, 0, 0, 1];
    const rz = a => [Math.cos(a), Math.sin(a), 0, 0, -Math.sin(a), Math.cos(a), 0, 0, 0, 0, 1, 0, 0, 0, 0, 1];

    const mata = [0, 3.5, 8.6];
    let vp, tunjuk = [0, 0], dekat = null, arah = [0, 0], sorot = '', akhir = performance.now(), lalu = 0, bingkai = 0, tampak = true;

    function ukur() {
        const s = Math.min(devicePixelRatio || 1, 2), k = kanvas.getBoundingClientRect();
        kanvas.width = Math.max(1, Math.round(k.width * s));
        kanvas.height = Math.max(1, Math.round(k.height * s));
        gl.viewport(0, 0, kanvas.width, kanvas.height);
        const rasio = kanvas.width / kanvas.height, f = 1 / Math.tan(.29) * Math.min(1, rasio * .88), a = .1, b = 40;
        vp = kali(kali([f / rasio, 0, 0, 0, 0, f, 0, 0, 0, 0, (b + a) / (a - b), -1, 0, 0, 2 * a * b / (a - b), 0], rx(Math.atan2(mata[1] - .62, mata[2]))), geser(-mata[0], -mata[1], -mata[2]));
    }
    function gambar(b, m, warna, kilap = 0, bayang = 0) {
        gl.bindBuffer(gl.ARRAY_BUFFER, b.vb);
        gl.vertexAttribPointer(aP, 3, gl.FLOAT, false, 24, 0);
        gl.vertexAttribPointer(aN, 3, gl.FLOAT, false, 24, 12);
        gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, b.ib);
        gl.uniformMatrix4fv(u.m, false, m);
        gl.uniform3fv(u.warna, warna);
        gl.uniform1f(u.kilap, kilap);
        gl.uniform1f(u.bayang, bayang);
        gl.drawElements(gl.TRIANGLES, b.jumlah, gl.UNSIGNED_SHORT, 0);
    }
    function lukis(t, dt) {
        const hidup = Math.min(1, Math.max(0, (akhir + 4500 - t) / 1500));
        arah = arah.map((a, i) => a + (tunjuk[i] - a) * Math.min(1, dt * 5));
        const grup = kali(ry(arah[0] * .7), kali(rx(arah[1] * .17), rz(-arah[0] * .06)));
        let gerak = Math.abs(arah[0] - tunjuk[0]) + Math.abs(arah[1] - tunjuk[1]);

        gl.clearColor(0, 0, 0, 0);
        gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
        gl.enable(gl.DEPTH_TEST);
        gl.uniformMatrix4fv(u.vp, false, vp);
        gl.uniform3fv(u.mata, mata);
        gl.depthMask(false);
        gl.enable(gl.BLEND);
        gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
        gambar(bentuk.bayang, kali(geser(arah[0] * -.25, -1.42, .15), skala(2.7)), [0, 0, 0], 0, .42);
        gl.disable(gl.BLEND);
        gl.depthMask(true);
        gambar(bentuk.luar, grup, rgb('#1F6B4A'), .45);
        gambar(bentuk.dalam, grup, rgb('#FFF4D6'), .1);
        gambar(bentuk.bubur, grup, rgb('#FFB52B'), .22);

        for (const b of bahan) {
            const angkat = sorot === b.jenis, sasar = [...b.tujuan];
            sasar[1] += hidup * .07 * Math.sin(t / 700 + b.fase) + (angkat ? .75 : 0);
            if (dekat) {
                const w = kali(grup, geser(...b.p)), q = [12, 13, 14].map(i => w[i]);
                const W = vp[3] * q[0] + vp[7] * q[1] + vp[11] * q[2] + vp[15];
                const dx = (vp[0] * q[0] + vp[4] * q[1] + vp[8] * q[2] + vp[12]) / W - dekat[0];
                const dy = (vp[1] * q[0] + vp[5] * q[1] + vp[9] * q[2] + vp[13]) / W - dekat[1];
                const j = Math.hypot(dx, dy), dorong = Math.max(0, .42 - j) * 3.2;
                sasar[0] += dx / (j || 1) * dorong;
                sasar[1] = Math.max(b.tujuan[1] - .1, sasar[1] + dy / (j || 1) * dorong);
            }
            for (let i = 0; i < 3; i++) {
                b.v[i] += ((sasar[i] - b.p[i]) * 42 - b.v[i] * 7.5) * dt;
                b.p[i] += b.v[i] * dt;
                gerak += Math.abs(b.v[i]);
            }
            b.sv += (((angkat ? 1.6 : 0) - b.sp) * 26 - b.sv * 7) * dt;
            b.sp += b.sv * dt;
            gerak += Math.abs(b.sv);
            const [px, py, pz] = b.putaran;
            const m = kali(kali(kali(grup, geser(...b.p)), kali(ry(py + b.sp), kali(rx(px + b.sp * .4), rz(pz)))), skala(b.ukuran * (angkat ? 1.12 : 1)));
            gambar(bentuk[b.jenis], m, b.warna, b.jenis === 'daun' ? .18 : .4);
        }
        return hidup > 0 || gerak > .02;
    }
    function langkah(t) {
        bingkai = 0;
        if (!tampak || document.hidden) return;
        const dt = Math.min(.032, (t - (lalu || t - 16)) / 1000);
        lalu = t;
        if (lukis(t, dt)) bingkai = requestAnimationFrame(langkah);
        else lalu = 0;
    }
    function bangun(aktif = true) {
        if (diam.matches) return gambarDiam();
        if (aktif) akhir = performance.now();
        if (!bingkai) bingkai = requestAnimationFrame(langkah);
    }
    function gambarDiam() {
        for (const b of bahan) Object.assign(b, {p: [...b.tujuan], v: [0, 0, 0], sp: 0, sv: 0});
        tunjuk = arah = [-.25, 0];
        dekat = null;
        lukis(1e9, 0);
    }

    addEventListener('pointermove', e => {
        if (e.pointerType === 'touch' || diam.matches) return;
        const k = kanvas.getBoundingClientRect();
        const x = ((e.clientX - k.left) / k.width) * 2 - 1, y = 1 - ((e.clientY - k.top) / k.height) * 2;
        tunjuk = [Math.max(-1, Math.min(1, x * .55)), Math.max(-1, Math.min(1, -y * .55))];
        dekat = Math.abs(x) < 1.2 && Math.abs(y) < 1.2 ? [x, y] : null;
        bangun();
    }, {passive: true});
    document.documentElement.addEventListener('pointerleave', () => {
        tunjuk = [-.25, 0];
        dekat = null;
        bangun();
    });
    kanvas.addEventListener('click', () => {
        if (diam.matches) return;
        for (const b of bahan) {
            b.v[1] += 6 + 5 * Math.abs(Math.sin(b.fase));
            b.sv += 9;
        }
        bangun();
    });
    for (const el of document.querySelectorAll('[data-bahan]')) {
        for (const [masuk, keluar] of [['pointerenter', 'pointerleave'], ['focusin', 'focusout']]) {
            el.addEventListener(masuk, e => { if (e.pointerType !== 'touch') { sorot = el.dataset.bahan; bangun(); } });
            el.addEventListener(keluar, () => { sorot = ''; bangun(); });
        }
    }
    new IntersectionObserver(([e]) => { tampak = e.isIntersecting; if (tampak) bangun(false); }).observe(kanvas);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) bangun(false); });
    diam.addEventListener('change', () => bangun());
    new ResizeObserver(() => { ukur(); bangun(false); }).observe(kanvas);
    kanvas.addEventListener('webglcontextlost', () => { wadah.hidden = true; });

    wadah.hidden = false;
    tunjuk = arah = [-.25, 0];
    ukur();
    bangun();
})();
