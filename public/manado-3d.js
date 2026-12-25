/* Panorama Teluk Manado 3D di halaman awal: Manado Tua, Bunaken dan perahu bercadik. WebGL 2 tanpa pustaka tambahan. */
(() => {
    const wadah = document.getElementById('pemandangan');
    const kanvas = wadah?.querySelector('canvas');
    const tombol = document.getElementById('jeda');
    const gl = kanvas?.getContext('webgl2', {alpha: false, antialias: true});
    if (!gl) return;

    /* Permukaan laut di y = 0, kamera menghadap -z. Gunung dan pulau berada di jarak JAUH. */
    const FOKUS = 3.1, UFUK = -.12, JAUH = 60;
    const TUA = {x: 5, z: -JAUH, jari: 16, tinggi: 9}, BUNAKEN = {x: 25, z: -JAUH + 6, jari: 13, tinggi: 1.3};
    const UMUM = `#version 300 es
        precision highp float;
        const vec3 SURYA=normalize(vec3(.4,.085,-1.));
        const vec3 KABUT=vec3(.975,.925,.83);
        float acak(vec2 p){p=fract(p*vec2(123.34,456.21));p+=dot(p,p+45.32);return fract(p.x*p.y);}
        /* Nilai derau beserta kemiringannya. */
        vec3 derau(vec2 x){
            vec2 i=floor(x),f=fract(x),u=f*f*(3.-2.*f),du=6.*f*(1.-f);
            float a=acak(i),b=acak(i+vec2(1,0)),c=acak(i+vec2(0,1)),d=acak(i+vec2(1,1));
            return vec3(a+(b-a)*u.x+(c-a)*u.y+(a-b-c+d)*u.x*u.y,du*(vec2(b-a,c-a)+(a-b-c+d)*u.yx));
        }`;
    const VS_LAYAR = `#version 300 es
        in vec2 a;out vec2 q;void main(){q=a;gl_Position=vec4(a,1.,1.);}`;
    const FS_LAYAR = UMUM + `
        in vec2 q;out vec4 o;
        uniform float t,rasio,energi;uniform vec3 mata;uniform vec2 riak;
        float profil(float x){
            float g=clamp(1.-abs(x-${TUA.x}.)/${TUA.jari}.,0.,1.),b=clamp(1.-abs(x-${BUNAKEN.x}.)/${BUNAKEN.jari}.,0.,1.);
            return max(${TUA.tinggi}.*(.9*pow(g,1.5)+.1*g),${BUNAKEN.tinggi}*smoothstep(0.,.3,b));
        }
        vec3 langit(vec3 d){
            float e=clamp(d.y/.36,0.,1.);
            vec3 c=mix(KABUT,vec3(.70,.85,.905),pow(e,.62));
            float s=max(dot(d,SURYA),0.);
            return c+vec3(1.,.70,.32)*(.17*pow(s,60.)+.34*pow(s,700.));
        }
        void main(){
            vec3 r=vec3(q.x*rasio/${FOKUS},(q.y-(${UFUK}))/${FOKUS},-1.),d=normalize(r);
            if(r.y>=0.){
                vec3 c=langit(d);
                vec2 k=vec2(r.x*2.2,r.y*9.)/(r.y*1.6+.25)+vec2(t*.006,0.);
                float w=derau(k*1.3).x*.55+derau(k*2.9+7.).x*.28+derau(k*6.1+3.).x*.17;
                w=smoothstep(.5,.82,w)*smoothstep(.02,.12,r.y);
                c=mix(c,vec3(1.,.985,.955),w*.75);
                c+=vec3(1.,.93,.75)*smoothstep(.99985,.99995,dot(d,SURYA));
                o=vec4(c,1.);return;
            }
            float T=mata.y/max(-r.y,1e-4);
            vec3 P=mata+r*T;
            float jauh=exp(-T*.022);
            vec2 g=derau(P.xz*vec2(.42,.8)+vec2(t*.16,t*.24)).yz*.13
                +derau(P.xz*vec2(1.25,2.1)+vec2(-t*.3,t*.38)).yz*.085*exp(-T*.012)
                +derau(P.xz*vec2(3.6,5.2)+vec2(t*.5,-t*.42)).yz*.05*jauh;
            vec2 a=P.xz-riak;float j=length(a);
            g+=energi*a/(j+.2)*cos(j*3.4-t*5.)*exp(-j*.42)*.22;
            g*=mix(.4,1.,jauh);
            vec3 n=normalize(vec3(-g.x,1.,-g.y)),m=reflect(d,n);m.y=abs(m.y)+.002;
            float kaca=.03+.97*pow(1.-max(dot(-d,n),0.),5.);
            vec3 pantul=langit(m);
            float s=(${JAUH}.+P.z)/max(-m.z,.05);
            vec3 h=P+m*max(s,0.);
            float gunung=smoothstep(.5,-.5,h.y-profil(h.x));
            pantul=mix(pantul,vec3(.33,.47,.43),gunung*.8);
            vec3 dalam=mix(vec3(.02,.235,.235),vec3(.07,.40,.385),smoothstep(-.1,.14,g.y+g.x*.4));
            vec3 c=mix(dalam,pantul,clamp(kaca*1.05+.06,0.,1.));
            float k=max(dot(m,SURYA),0.);
            c+=vec3(1.,.80,.46)*(pow(k,420.)*.95+pow(k,50.)*.16);
            c=mix(c,KABUT*.97,(1.-exp(-T*.0045))*.55);
            o=vec4(c,1.);
        }`;
    const VS_BENDA = `#version 300 es
        in vec3 p,n;in vec4 w;
        uniform float rasio,cermin;uniform vec3 mata,letak;uniform vec2 olah;
        out vec3 P,N;out vec4 W;
        mat3 ry(float a){float c=cos(a),s=sin(a);return mat3(c,0,-s,0,1,0,s,0,c);}
        mat3 rx(float a){float c=cos(a),s=sin(a);return mat3(1,0,0,0,c,s,0,-s,c);}
        void main(){
            mat3 m=ry(olah.x)*rx(olah.y);
            P=m*p+letak;N=m*n;P.y*=cermin;W=w;
            vec3 v=P-mata;
            gl_Position=vec4(v.x*${FOKUS}/rasio,v.y*${FOKUS}+(${UFUK})*-v.z,-v.z*1.002-.4,-v.z);
        }`;
    const FS_BENDA = UMUM + `
        in vec3 P,N;in vec4 W;out vec4 o;
        uniform float cermin;uniform vec3 mata;
        void main(){
            if(P.y*cermin<-.02)discard;
            vec3 n=normalize(N),warna=W.rgb;
            float hutan=W.a;
            if(hutan>.5){
                float f=derau(P.xy*2.3+P.z).x*.5+derau(P.xy*6.1+P.zx*2.).x*.5;
                warna*=.78+.44*f;
                warna=mix(vec3(.80,.74,.55),warna,smoothstep(.08,.3,P.y+f*.12));
                warna=mix(mix(warna,vec3(.34,.47,.22),.45),warna,smoothstep(.3,1.6,P.y));
            }else if(dot(n,mata-P)<0.)n=-n;
            float d=max(dot(n,normalize(vec3(.78,.42,.42))),0.);
            vec3 c=warna*(vec3(.40,.47,.52)+vec3(1.05,.92,.72)*d);
            float jarak=length(P-mata);
            float kabut=(1.-exp(-jarak*.0092))*mix(1.12,.78,smoothstep(0.,8.,P.y));
            c=mix(c,mix(KABUT,vec3(.74,.85,.87),smoothstep(0.,9.,P.y)),clamp(kabut,0.,1.)*step(.5,hutan));
            o=cermin<0.?vec4(mix(c,vec3(.04,.27,.26),.45),.5):vec4(c,1.);
        }`;
    function rakit(vs, fs, atribut) {
        const pr = gl.createProgram();
        for (const [jenis, isi] of [[gl.VERTEX_SHADER, vs], [gl.FRAGMENT_SHADER, fs]]) {
            const s = gl.createShader(jenis);
            gl.shaderSource(s, isi);
            gl.compileShader(s);
            gl.attachShader(pr, s);
        }
        atribut.forEach((nama, i) => gl.bindAttribLocation(pr, i, nama));
        gl.linkProgram(pr);
        if (!gl.getProgramParameter(pr, gl.LINK_STATUS)) {
            console.warn('Pemandangan 3D tidak dapat ditampilkan.', gl.getProgramInfoLog(pr), ...gl.getAttachedShaders(pr).map(s => gl.getShaderInfoLog(s)));
            return null;
        }
        const u = {};
        for (let i = 0; i < gl.getProgramParameter(pr, gl.ACTIVE_UNIFORMS); i++) {
            const {name} = gl.getActiveUniform(pr, i);
            u[name] = gl.getUniformLocation(pr, name);
        }
        return {pr, u};
    }
    const layar = rakit(VS_LAYAR, FS_LAYAR, ['a']), benda = rakit(VS_BENDA, FS_BENDA, ['p', 'n', 'w']);
    if (!layar || !benda) return;

    /* Kumpulan segitiga: letak, normal, warna, dan tanda hutan. */
    function kumpul() {
        const data = [], indeks = [];
        const jala = (nu, nv, f, warna, hutan = 0) => {
            const awal = data.length / 10, e = 1e-3;
            for (let i = 0; i <= nu; i++) for (let j = 0; j <= nv; j++) {
                const a = Math.min(Math.max(i / nu, 2 * e), 1 - 2 * e), b = j / nv;
                const [p, x1, x2, y1, y2] = [f(i / nu, b), f(a - e, b), f(a + e, b), f(a, b - e), f(a, b + e)];
                const s = x2.map((x, k) => x - x1[k]), t = y2.map((y, k) => y - y1[k]);
                let n = [s[1] * t[2] - s[2] * t[1], s[2] * t[0] - s[0] * t[2], s[0] * t[1] - s[1] * t[0]];
                const pj = Math.hypot(...n) || 1;
                n = n.map(x => x / pj * (hutan && n[1] < 0 ? -1 : 1));
                data.push(...p, ...n, ...warna, hutan);
                if (i < nu && j < nv) {
                    const k = awal + i * (nv + 1) + j;
                    indeks.push(k, k + 1, k + nv + 1, k + 1, k + nv + 2, k + nv + 1);
                }
            }
        };
        return {
            jala,
            pipa(a, b, r, warna) {
                const d = b.map((x, i) => x - a[i]), pj = Math.hypot(...d), [dx, dy, dz] = d.map(x => x / pj);
                const s = Math.abs(dy) > .9 ? [1, 0, 0] : [-dz, 0, dx], l = Math.hypot(...s), v = s.map(x => x / l);
                const w = [dy * v[2] - dz * v[1], dz * v[0] - dx * v[2], dx * v[1] - dy * v[0]];
                jala(1, 8, (u, k) => a.map((x, i) => x + d[i] * u + r * (Math.cos(k * 2 * Math.PI) * v[i] + Math.sin(k * 2 * Math.PI) * w[i])), warna);
            },
            selesai() {
                const vao = gl.createVertexArray();
                gl.bindVertexArray(vao);
                gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
                gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(data), gl.STATIC_DRAW);
                gl.bindBuffer(gl.ELEMENT_ARRAY_BUFFER, gl.createBuffer());
                gl.bufferData(gl.ELEMENT_ARRAY_BUFFER, new Uint16Array(indeks), gl.STATIC_DRAW);
                [[3, 0], [3, 12], [4, 24]].forEach(([n, geser], i) => {
                    gl.enableVertexAttribArray(i);
                    gl.vertexAttribPointer(i, n, gl.FLOAT, false, 40, geser);
                });
                return {vao, jumlah: indeks.length};
            },
        };
    }
    const TAU = Math.PI * 2;
    const darat = kumpul();
    /* Kerucut Manado Tua dengan lereng cekung dan alur air yang turun dari puncak. */
    darat.jala(110, 240, (a, b) => {
        const w = b * TAU, tengah = Math.sin(Math.PI * Math.min(1, a * 1.05)) ** .8;
        const alur = .5 * Math.sin(w * 13 + 2.2 * Math.sin(a * 5 + w * 2)) + .32 * Math.sin(w * 23 - a * 6 + Math.sin(w * 5)) + .18 * Math.sin(w * 41 + a * 11);
        const tepi = 1 + .07 * Math.sin(w * 3 + 1) + .035 * Math.sin(w * 7);
        const g = 1 - Math.sqrt(a * a + .0016), y = TUA.tinggi * (.9 * Math.pow(Math.max(g, 0), 1.5) + .1 * g) + alur * tengah * .42 * (.35 + g);
        return [TUA.x + TUA.jari * a * tepi * Math.cos(w), Math.max(y, 0) - .04, TUA.z + TUA.jari * a * tepi * Math.sin(w)];
    }, [.13, .34, .21], 1);
    darat.jala(40, 200, (a, b) => {
        const w = b * TAU, g = 1 - a, naik = Math.min(1, g / .22), tepi = 1 + .1 * Math.sin(w * 2 + .6) + .05 * Math.sin(w * 5);
        const y = BUNAKEN.tinggi * naik * naik * (3 - 2 * naik) * (.78 + .14 * Math.sin(w * 3 + a * 5) + .1 * Math.sin(w * 11 + a * 17));
        return [BUNAKEN.x + BUNAKEN.jari * a * tepi * Math.cos(w), y - .04, BUNAKEN.z + 4.5 * a * tepi * Math.sin(w)];
    }, [.15, .37, .22], 1);
    const daratan = darat.selesai();

    const kapal = kumpul();
    const naik = x => .2 + .34 * x ** 4, lebar = x => .3 * Math.max(0, 1 - x * x) ** .62;
    kapal.jala(36, 14, (a, b) => {
        const x = a * 2 - 1, w = b * Math.PI;
        return [1.7 * x, naik(x) - (.36 + .06 * (1 - x * x)) * Math.sin(w) * (1 - .55 * x ** 6), lebar(x) * Math.cos(w)];
    }, [.95, .94, .90]);
    kapal.jala(36, 6, (a, b) => { const x = a * 2 - 1; return [1.71 * x, naik(x) - .1 + .12 * b, (lebar(x) + .012)]; }, [.12, .42, .29]);
    kapal.jala(36, 6, (a, b) => { const x = a * 2 - 1; return [1.71 * x, naik(x) - .1 + .12 * b, -(lebar(x) + .012)]; }, [.12, .42, .29]);
    kapal.jala(24, 2, (a, b) => { const x = (a * 2 - 1) * .93; return [1.7 * x, naik(x) - .07, lebar(x) * .94 * (b * 2 - 1)]; }, [.62, .45, .28]);
    const [kayu, atap] = [[.70, .53, .33], [.90, .69, .25]];
    for (const s of [-1, 1]) {
        kapal.pipa([-1.25, .03, s * 1.12], [1.35, .06, s * 1.12], .045, [.93, .91, .84]);
        for (const x of [-.72, .72]) {
            kapal.pipa([x, .27, 0], [x, .3, s * .7], .024, kayu);
            kapal.pipa([x, .3, s * .7], [x, .05, s * 1.12], .024, kayu);
        }
        for (const x of [-.62, .5]) kapal.pipa([x, .18, s * .22], [x, .78, s * .22], .016, kayu);
    }
    kapal.jala(10, 10, (a, b) => { const z = b * 2 - 1; return [-.78 + a * 1.44, .86 - .1 * z * z, z * .34]; }, atap);
    const perahu = kapal.selesai();

    const bidang = gl.createVertexArray();
    gl.bindVertexArray(bidang);
    gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), gl.STATIC_DRAW);
    gl.enableVertexAttribArray(0);
    gl.vertexAttribPointer(0, 2, gl.FLOAT, false, 0, 0);

    const diam = matchMedia('(prefers-reduced-motion: reduce)');
    let rasio = 1, waktu = 20, buka = 0, energi = 0, dorong = 0, arah = [0, 0], tunjuk = [0, 0];
    let riak = [0, -12], sasar = [0, -12], lalu = 0, bingkai = 0, tampak = true, jeda = false;

    function ukur() {
        const s = Math.min(devicePixelRatio || 1, 1.5), k = kanvas.getBoundingClientRect();
        kanvas.width = Math.max(1, Math.round(k.width * s));
        kanvas.height = Math.max(1, Math.round(k.height * s));
        gl.viewport(0, 0, kanvas.width, kanvas.height);
        rasio = kanvas.width / kanvas.height;
    }
    function gambar(b, mata, letak, olah, cermin = 1) {
        gl.bindVertexArray(b.vao);
        gl.uniform1f(benda.u.rasio, rasio);
        gl.uniform1f(benda.u.cermin, cermin);
        gl.uniform3fv(benda.u.mata, mata);
        gl.uniform3fv(benda.u.letak, letak);
        gl.uniform2fv(benda.u.olah, olah);
        gl.drawElements(gl.TRIANGLES, b.jumlah, gl.UNSIGNED_SHORT, 0);
    }
    function lukis() {
        const turun = Math.pow(1 - buka, 3);
        const mata = [arah[0] * 1.5, 1.75 + arah[1] * .35 + turun * 1.6, 0];
        gl.disable(gl.DEPTH_TEST);
        gl.useProgram(layar.pr);
        gl.uniform1f(layar.u.t, waktu);
        gl.uniform1f(layar.u.rasio, rasio);
        gl.uniform1f(layar.u.energi, energi);
        gl.uniform3fv(layar.u.mata, mata);
        gl.uniform2fv(layar.u.riak, riak);
        gl.bindVertexArray(bidang);
        gl.drawArrays(gl.TRIANGLES, 0, 3);

        gl.enable(gl.DEPTH_TEST);
        gl.clear(gl.DEPTH_BUFFER_BIT);
        gl.useProgram(benda.pr);
        gambar(daratan, mata, [0, 0, 0], [0, 0]);
        const letak = [Math.min(3.1, rasio * 2.1), .04 * Math.sin(waktu * .9), -17], olah = [.5 + .03 * Math.sin(waktu * .4), .035 * Math.sin(waktu * .8 + 1)];
        gl.enable(gl.BLEND);
        gl.blendFunc(gl.SRC_ALPHA, gl.ONE_MINUS_SRC_ALPHA);
        gambar(perahu, mata, letak, olah, -1);
        gl.disable(gl.BLEND);
        gambar(perahu, mata, letak, olah);
    }
    function langkah(t) {
        bingkai = 0;
        if (!tampak || document.hidden || jeda) { lalu = 0; return; }
        bingkai = requestAnimationFrame(langkah);
        /* Saat hanya beriak pelan, 30 gambar per detik sudah cukup halus. */
        const bergerak = Math.abs(arah[0] - tunjuk[0]) + Math.abs(arah[1] - tunjuk[1]);
        if (lalu && buka >= 1 && energi < .02 && bergerak < .01 && t - lalu < 30) return;
        const dt = Math.min(.05, lalu ? (t - lalu) / 1000 : .016), dekat = (x, y, laju) => x + (y - x) * Math.min(1, dt * laju);
        lalu = t;
        waktu += dt;
        buka = Math.min(1, buka + dt / 2);
        dorong *= Math.exp(-dt * 1.2);
        energi = dekat(energi, dorong, 3.5);
        arah = arah.map((x, i) => dekat(x, tunjuk[i], 1.8));
        riak = riak.map((x, i) => dekat(x, sasar[i], 5));
        lukis();
    }
    function jalan() {
        if (diam.matches) {
            buka = 1;
            energi = 0;
            lukis();
        } else if (!bingkai) {
            bingkai = requestAnimationFrame(langkah);
        }
    }

    wadah.closest('section').addEventListener('pointermove', e => {
        if (e.pointerType === 'touch' || diam.matches || jeda) return;
        const k = kanvas.getBoundingClientRect();
        const x = ((e.clientX - k.left) / k.width) * 2 - 1, y = 1 - ((e.clientY - k.top) / k.height) * 2;
        tunjuk = [Math.max(-1, Math.min(1, x)), Math.max(-1, Math.min(1, y))];
        /* Riak muncul di titik laut yang ditunjuk kursor. */
        if (y < UFUK - .06) {
            const z = 1.75 * FOKUS / (UFUK - y);
            sasar = [x * rasio / FOKUS * z, -z];
            if (energi < .02) riak = [...sasar];
            dorong = Math.min(1, dorong + Math.hypot(e.movementX, e.movementY) / 220);
        }
    }, {passive: true});
    document.documentElement.addEventListener('pointerleave', () => { tunjuk = [0, 0]; });
    tombol?.addEventListener('click', () => {
        jeda = !jeda;
        tombol.setAttribute('aria-pressed', jeda);
        tombol.textContent = jeda ? tombol.dataset.putar : tombol.dataset.jeda;
        jalan();
    });
    new IntersectionObserver(([e]) => { tampak = e.isIntersecting; if (tampak) jalan(); }).observe(kanvas);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) jalan(); });
    new ResizeObserver(() => { ukur(); lukis(); jalan(); }).observe(kanvas);
    kanvas.addEventListener('webglcontextlost', () => { wadah.hidden = true; });
    const sesuaikan = () => { if (tombol) tombol.hidden = diam.matches; jalan(); };
    diam.addEventListener('change', sesuaikan);

    wadah.hidden = false;
    ukur();
    sesuaikan();
})();
