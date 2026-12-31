/* Gedung direktorat Poltekkes Kemenkes Manado 3D di halaman awal dan buku tamu. WebGL 2 tanpa pustaka tambahan. */
(() => {
    const wadah = document.getElementById('pemandangan');
    const kanvas = wadah?.querySelector('canvas');
    const tombol = document.getElementById('jeda');
    const gl = kanvas?.getContext('webgl2', {alpha: true, antialias: true});
    if (!gl) return;

    const POLOS = 0, PANEL = 1, KACA = 2, SIRIP = 3, NAMA = 4, DAUN = 5, TANAH = 6;
    const FOKUS = 2.7, BAYANG = 2048;
    /* Papan nama: x kiri, y bawah, lebar, tinggi. */
    const PAPAN = [-3.5, 11.6, 7, 2.1];

    /* ---- Model. Satuan kira-kira meter, muka gedung di z = 0, y ke atas. ---- */
    const titik = [];
    const rgb = h => [16, 8, 0].map(g => Math.pow((h >> g & 255) / 255, 2.2));
    const PUTIH = rgb(0xeef1f2), TOSKA = rgb(0x1a9aa5), ATAP = rgb(0xc3cacd), SENG = rgb(0xd3d8da), GELAP = rgb(0x3a545e), TIANG = rgb(0x27343a),
        LANTAI = rgb(0xe4e2da), PLAFON = rgb(0xe9e4d8), RUMPUT = rgb(0xbdd3ab), SEMAK = rgb(0x74a072), PALEM = rgb(0x5f9468), BATANG = rgb(0xb3a895), HALAMAN = rgb(0xf0f4f2);
    const kurang = (a, b) => a.map((x, i) => x - b[i]), skala = (a, k) => a.map(x => x * k);
    const silang = (a, b) => [a[1] * b[2] - a[2] * b[1], a[2] * b[0] - a[0] * b[2], a[0] * b[1] - a[1] * b[0]];
    const titikkan = (a, b) => a[0] * b[0] + a[1] * b[1] + a[2] * b[2], satuan = a => skala(a, 1 / (Math.hypot(...a) || 1));
    const taruh = (p, n, w, jenis, lentur = 0) => titik.push(...p, ...n, ...w, jenis, lentur);

    /* Bidang datar cembung yang normalnya selalu menjauhi pusat benda. */
    function bidang(sudut, pusat, w, jenis) {
        let n = satuan(silang(kurang(sudut[1], sudut[0]), kurang(sudut[2], sudut[0])));
        if (titikkan(n, kurang(sudut[0], pusat)) < 0) n = skala(n, -1);
        for (let i = 1; i < sudut.length - 1; i++) [sudut[0], sudut[i], sudut[i + 1]].forEach(p => taruh(p, n, w, jenis));
    }
    /* Bentuk pada bidang xy yang ditarik dari z0 ke z1. */
    function prisma(bentuk, z0, z1, w, jenis = POLOS) {
        const n = bentuk.length, pusat = [...[0, 1].map(k => bentuk.reduce((s, p) => s + p[k], 0) / n), (z0 + z1) / 2];
        bidang(bentuk.map(p => [...p, z1]), pusat, w, jenis);
        bidang(bentuk.map(p => [...p, z0]), pusat, w, jenis);
        bentuk.forEach((p, i) => { const q = bentuk[(i + 1) % n]; bidang([[...p, z0], [...q, z0], [...q, z1], [...p, z1]], pusat, w, jenis); });
    }
    const balok = (x0, x1, y0, y1, z0, z1, w, jenis) => prisma([[x0, y0], [x1, y0], [x1, y1], [x0, y1]], z0, z1, w, jenis);
    function bola(x, y, z, rx, ry, w, jenis = DAUN) {
        const N = 16, M = 9, di = (i, j) => { const a = i / N * 2 * Math.PI, b = j / M * Math.PI; return [Math.sin(b) * Math.cos(a), Math.cos(b), Math.sin(b) * Math.sin(a)]; };
        for (let i = 0; i < N; i++) for (let j = 0; j < M; j++) {
            [[i, j], [i + 1, j], [i + 1, j + 1], [i, j], [i + 1, j + 1], [i, j + 1]].forEach(([a, b]) => {
                const n = di(a, b);
                taruh([x + n[0] * rx, y + n[1] * ry, z + n[2] * rx], satuan([n[0] / rx, n[1] / ry, n[2] / rx]), w, jenis);
            });
        }
    }
    function palem(x, z, tinggi, putar) {
        const N = 9;
        for (let i = 0; i < N; i++) {
            const sisi = [i, i + 1].map(k => [Math.cos(k / N * 2 * Math.PI), Math.sin(k / N * 2 * Math.PI)]);
            const di = (s, atas) => [[x + s[0] * (atas ? .15 : .24), atas ? tinggi : 0, z + s[1] * (atas ? .15 : .24)], [s[0], 0, s[1]], BATANG, POLOS, atas ? .15 : 0];
            [[0, 0], [1, 0], [1, 1], [0, 0], [1, 1], [0, 1]].forEach(([s, a]) => taruh(...di(sisi[s], a)));
        }
        const PELEPAH = 11, RUAS = 7;
        for (let i = 0; i < PELEPAH; i++) {
            const a = putar + i / PELEPAH * 2 * Math.PI, naik = i % 2 ? 1.5 : .75, panjang = 2.9, arah = [Math.cos(a), Math.sin(a)];
            const tulang = k => { const s = k / RUAS; return [x + arah[0] * panjang * s, tinggi + naik * 1.7 * s - 2.9 * s * s, z + arah[1] * panjang * s]; };
            const lebar = k => .5 * Math.sin(Math.PI * Math.min(1, .16 + .84 * k / RUAS));
            for (let k = 0; k < RUAS; k++) for (const s of [-1, 1]) {
                const tepi = j => { const p = tulang(j), l = lebar(j); return [p[0] - arah[1] * l * s, p[1] - l * .55, p[2] + arah[0] * l * s]; };
                const p = [tulang(k), tulang(k + 1), tepi(k + 1), tepi(k)];
                let n = satuan(silang(kurang(p[1], p[0]), kurang(p[3], p[0])));
                if (n[1] < 0) n = skala(n, -1);
                [[0, k], [1, k + 1], [2, k + 1], [0, k], [2, k + 1], [3, k]].forEach(([j, r]) => taruh(p[j], n, PALEM, DAUN, .15 + r / RUAS));
            }
        }
    }

    /* Gedung simetris: setiap bagian samping dibuat untuk kedua sisi. */
    for (const s of [-1, 1]) {
        const b = (x0, x1, ...sisa) => balok(Math.min(s * x0, s * x1), Math.max(s * x0, s * x1), ...sisa);
        const miring = (x0, y0, x1, y1, tebal, ...sisa) => prisma([[s * x0, y0], [s * x1, y1], [s * x1, y1 + tebal], [s * x0, y0 + tebal]], ...sisa);
        /* Lantai bawah. */
        b(3.4, 13, 0, 8.2, -9, 0, PUTIH, PANEL);
        b(9.4, 12.6, .9, 3.5, -.2, .04, GELAP, KACA);
        b(3.4, 13, 0, .5, -.2, .12, TIANG);
        /* Sayap samping. */
        b(13, 18.4, 0, 7.4, -9, -1.6, PUTIH, PANEL);
        b(13.6, 17.8, .9, 6.6, -2, -1.55, GELAP, KACA);
        b(12.8, 19.8, 6.6, 7.05, -9.6, -.5, TOSKA);
        b(13, 18.4, 7.05, 8.3, -9, -1.8, GELAP, KACA);
        b(10, 19.4, 8.3, 8.95, -9.6, .7, TOSKA);
        prisma([[s * 11.4, 8.9], [s * 17.6, 8.9], [s * 17.6, 12], [s * 11.4, 9.75]], -8.4, -1.4, SENG, SIRIP);
        miring(10.9, 9.55, 19, 12.5, .42, -9.4, .1, ATAP);
        /* Lantai atas. */
        b(3.2, 9.3, 8.95, 9.9, -8.8, -.5, GELAP, KACA);
        b(3.2, 5, 8.2, 10, -8.8, 0, PUTIH, PANEL);
        b(3.2, 9.6, 9.9, 14.5, -9, 0, PUTIH, PANEL);
        b(5, 10, 8.3, 8.95, -9, .9, TOSKA);
        b(3, 9.8, 14.5, 15.2, -9.2, .3, TOSKA);
        [[4.3, 5], [6, 6.7]].forEach(([x0, x1]) => b(x0, x1, 11.3, 13.2, -.2, .05, GELAP, KACA));
        b(7.6, 9.65, 11.3, 13.2, -2, .05, GELAP, KACA);
        for (let i = 0; i < 5; i++) b(7.5, 9.95, 11.35 + i * .43, 11.45 + i * .43, -2, .4, ATAP);
        prisma([[s * 3.6, 15.1], [s * 8.4, 15.1], [s * 8.4, 17.75], [s * 3.6, 15.75]], -8, -.7, SENG, SIRIP);
        miring(2.5, 15.3, 9.9, 18.35, .45, -9.4, .9, ATAP);
        /* Bingkai toska di tengah dan tiang kanopi. */
        b(3, 3.45, 8.2, 14.5, -1, .3, TOSKA);
        b(4, 5, 1, 7.3, 5.6, 6.9, TIANG, KACA);
        b(4.1, 4.9, 1, 7.3, 1.6, 2.6, TIANG, KACA);
        /* Pegangan tangga. */
        prisma([[s * 3.5, 1.95], [s * 3.6, 1.95], [s * 3.6, 2.05], [s * 3.5, 2.05]], 7.2, 8.2, ATAP);
        for (let i = 0; i < 7; i++) { const z = 8.2 + i * .5, y = 1 - i / 6; b(3.5, 3.58, Math.max(0, y - .1), y + 1, z - .04, z + .04, ATAP); }
        for (let i = 0; i < 6; i++) { const z = 8.2 + i * .5, y = 2 - i / 6; b(3.48, 3.6, y - .2, y, z, z + .52, ATAP); }
        /* Taman. */
        b(6.8, 18.6, 0, .16, 2.2, 11.6, RUMPUT);
        [[8.2, 8.8, .95, .8], [10, 9.6, .8, .65], [7.8, 11, .6, .5]].forEach(([x, z, r, t]) => bola(s * x, .2 + t * .6, z, r, t, SEMAK));
        b(15.9, 16.1, .2, 3, 8.4, 8.6, BATANG);
        [[16, 3.9, 1.6, 1.15], [15.2, 2.2, .8, .55], [16.9, 2, .75, .5]].forEach(([x, y, r, t]) => bola(s * x, y, 8.5, r, t, SEMAK));
        palem(s * 8.3, 3.6, 7.1, .3 + s);
        palem(s * 11, 4.2, 8, 1.1 * s);
        palem(s * 13.6, 3.5, 7.4, .7);
    }
    /* Bagian tengah. */
    balok(-3.4, 3.4, 0, 8.2, -9, -.4, PUTIH, PANEL);
    balok(-3.2, 3.2, 8.2, 14, -9, -.5, PUTIH, PANEL);
    balok(-3, 3, 8.4, 9.6, -.8, -.42, GELAP, KACA);
    balok(-3.45, 3.45, 13.9, 14.6, -9, .2, TOSKA);
    balok(PAPAN[0], PAPAN[0] + PAPAN[2], PAPAN[1], PAPAN[1] + PAPAN[3], -.4, .55, TOSKA, NAMA);
    [11.35, 13.85].forEach(y => balok(-3.7, 3.7, y, y + .12, .1, .7, ATAP));
    balok(-3, 3, 1, 5.2, -.8, -.3, GELAP, KACA);
    [-3, -1, 1, 3].forEach(x => balok(x - .06, x + .06, 1, 5.2, -.4, -.2, ATAP));
    /* Kanopi, teras dan tangga. */
    balok(-5.5, 5.5, 7.5, 8.3, -.2, 7.6, TOSKA);
    balok(-5.1, 5.1, 7.2, 7.52, 0, 7.2, PLAFON);
    balok(-6.4, 6.4, 0, 1, -.4, 8.2, LANTAI);
    for (let i = 0; i < 5; i++) balok(-3.4, 3.4, 0, 1 - (i + 1) / 6, 8.2 + i * .6, 8.8 + i * .6, LANTAI);
    const jumlahBenda = titik.length / 11;
    [[-60, -60], [60, -60], [60, 60], [-60, -60], [60, 60], [-60, 60]].forEach(([x, z]) => taruh([x, 0, z], [0, 1, 0], HALAMAN, TANAH));

    /* ---- Program. ---- */
    const GERAK = `
        uniform float t;
        vec3 goyang(vec3 p,float l){float f=t*.9+p.x*.35;return p+vec3(sin(f),.35*sin(f*1.3+1.),.6*cos(f*.8))*l*l*.13;}`;
    const VS = `#version 300 es
        layout(location=0) in vec3 p;layout(location=1) in vec3 n;layout(location=2) in vec3 w;layout(location=3) in vec2 j;
        uniform mat4 pandang,surya;out vec3 vp,vn,vw,vs;flat out int jenis;` + GERAK + `
        void main(){vp=goyang(p,j.y);vn=n;vw=w;jenis=int(j.x+.5);vs=(surya*vec4(vp+n*.09,1.)).xyz*.5+.5;gl_Position=pandang*vec4(vp,1.);}`;
    const FS = `#version 300 es
        precision highp float;precision highp sampler2DShadow;
        in vec3 vp,vn,vw,vs;flat in int jenis;out vec4 o;
        uniform vec3 mata,arahSurya;uniform vec4 papan;uniform sampler2DShadow bayang;uniform sampler2D nama;
        float garis(float x,float jarak){float u=x/jarak,l=fwidth(u);float d=abs(fract(u-.5)-.5);return (1.-smoothstep(l*.5,l*1.6,d))*clamp(1.-l*7.,0.,1.);}
        float terang(){
            float s=0.;
            for(int x=-1;x<=1;x++)for(int y=-1;y<=1;y++)s+=texture(bayang,vec3(vs.xy+vec2(x,y)*1.3/${BAYANG}.,vs.z-.0009));
            return s/9.;
        }
        void main(){
            vec3 v=normalize(mata-vp),n=normalize(vn),w=vw;
            if(jenis==${DAUN}&&dot(n,v)<0.)n=-n;
            float datar=abs(n.z)>.5?vp.x:vp.z;
            if(jenis==${PANEL}&&abs(n.y)<.5)w*=1.-.2*max(garis(datar,1.6),garis(vp.y-.3,2.3));
            if(jenis==${SIRIP}&&abs(n.y)<.5){float r=datar*2.6,l=clamp(1.-fwidth(r)*1.6,0.,1.);w*=1.-.24*l*smoothstep(.45,.95,abs(fract(r)*2.-1.));}
            if(jenis==${NAMA}&&n.z>.5)w=mix(w,vec3(1.),texture(nama,vec2((vp.x-papan.x)/papan.z,1.-(vp.y-papan.y)/papan.w)).r);
            float cahaya=terang(),sudut=max(dot(n,arahSurya),0.);
            vec3 langit=mix(vec3(.50,.52,.50),vec3(.62,.70,.76),n.y*.5+.5);
            /* Lekukan dekat tanah menerima lebih sedikit cahaya langit. */
            float teduh=jenis==${TANAH}?1.:mix(.78,1.,smoothstep(0.,3.,vp.y));
            vec3 c=w*(langit*teduh+vec3(1.,.94,.84)*.72*sudut*cahaya);
            if(jenis==${KACA}){
                vec3 r=reflect(-v,n);
                float f=.12+.6*pow(1.-max(dot(n,v),0.),3.);
                c=mix(c,mix(vec3(.42,.55,.56),vec3(.78,.90,.96),smoothstep(-.25,.5,r.y)),f+.12*smoothstep(-.1,.4,r.y));
                c*=1.-.35*garis(datar,1.05);
                c+=vec3(1.,.95,.85)*pow(max(dot(r,arahSurya),0.),90.)*cahaya*.5;
            }
            float a=1.;
            if(jenis==${TANAH}){
                a=1.-smoothstep(13.,31.,length((vp.xz-vec2(0.,1.))*vec2(.82,1.)));
                c*=1.-.07*max(garis(vp.x,2.4),garis(vp.z,2.4));
            }
            o=vec4(pow(min(c,1.),vec3(1./2.2))*a,a);
        }`;
    const VS_BAYANG = `#version 300 es
        layout(location=0) in vec3 p;layout(location=3) in vec2 j;uniform mat4 surya;` + GERAK + `
        void main(){gl_Position=surya*vec4(goyang(p,j.y),1.);}`;
    const FS_BAYANG = `#version 300 es
        precision lowp float;void main(){}`;

    function program(vs, fs) {
        const pr = gl.createProgram();
        [[gl.VERTEX_SHADER, vs], [gl.FRAGMENT_SHADER, fs]].forEach(([jenis, sumber]) => {
            const s = gl.createShader(jenis);
            gl.shaderSource(s, sumber);
            gl.compileShader(s);
            gl.attachShader(pr, s);
        });
        gl.linkProgram(pr);
        if (!gl.getProgramParameter(pr, gl.LINK_STATUS)) return null;
        const u = {};
        for (let i = 0; i < gl.getProgramParameter(pr, gl.ACTIVE_UNIFORMS); i++) { const {name} = gl.getActiveUniform(pr, i); u[name] = gl.getUniformLocation(pr, name); }
        return {pr, u};
    }
    const utama = program(VS, FS), gelap = program(VS_BAYANG, FS_BAYANG);
    if (!utama || !gelap) return;

    gl.bindVertexArray(gl.createVertexArray());
    gl.bindBuffer(gl.ARRAY_BUFFER, gl.createBuffer());
    gl.bufferData(gl.ARRAY_BUFFER, new Float32Array(titik), gl.STATIC_DRAW);
    [[3, 0], [3, 3], [3, 6], [2, 9]].forEach(([n, mulai], i) => { gl.enableVertexAttribArray(i); gl.vertexAttribPointer(i, n, gl.FLOAT, false, 44, mulai * 4); });

    gl.activeTexture(gl.TEXTURE0);
    gl.bindTexture(gl.TEXTURE_2D, gl.createTexture());
    gl.texStorage2D(gl.TEXTURE_2D, 1, gl.DEPTH_COMPONENT24, BAYANG, BAYANG);
    [[gl.TEXTURE_MIN_FILTER, gl.LINEAR], [gl.TEXTURE_MAG_FILTER, gl.LINEAR], [gl.TEXTURE_WRAP_S, gl.CLAMP_TO_EDGE], [gl.TEXTURE_WRAP_T, gl.CLAMP_TO_EDGE],
        [gl.TEXTURE_COMPARE_MODE, gl.COMPARE_REF_TO_TEXTURE]].forEach(([k, n]) => gl.texParameteri(gl.TEXTURE_2D, k, n));
    const wadahBayang = gl.createFramebuffer();
    gl.bindFramebuffer(gl.FRAMEBUFFER, wadahBayang);
    gl.framebufferTexture2D(gl.FRAMEBUFFER, gl.DEPTH_ATTACHMENT, gl.TEXTURE_2D, gl.getParameter(gl.TEXTURE_BINDING_2D), 0);
    gl.bindFramebuffer(gl.FRAMEBUFFER, null);

    gl.activeTexture(gl.TEXTURE1);
    gl.bindTexture(gl.TEXTURE_2D, gl.createTexture());
    function tulisNama() {
        const k = document.createElement('canvas'), c = k.getContext('2d');
        k.width = 1024;
        k.height = 307;
        c.fillStyle = '#000';
        c.fillRect(0, 0, 1024, 307);
        c.fillStyle = '#fff';
        c.textAlign = 'center';
        c.textBaseline = 'middle';
        [['KEMENTERIAN KESEHATAN RI', 62, 64], ['POLITEKNIK KESEHATAN', 78, 157], ['MANADO', 62, 246]].forEach(([teks, ukuran, y]) => {
            c.font = `800 ${ukuran}px "Plus Jakarta Sans",Jakarta,sans-serif`;
            c.fillText(teks, 512, y, 960);
        });
        gl.activeTexture(gl.TEXTURE1);
        gl.texImage2D(gl.TEXTURE_2D, 0, gl.RGBA, gl.RGBA, gl.UNSIGNED_BYTE, k);
        gl.generateMipmap(gl.TEXTURE_2D);
        gl.texParameteri(gl.TEXTURE_2D, gl.TEXTURE_MIN_FILTER, gl.LINEAR_MIPMAP_LINEAR);
    }
    tulisNama();

    /* ---- Matriks, disimpan per kolom. ---- */
    const kali = (a, b) => Array.from({length: 16}, (_, i) => [0, 1, 2, 3].reduce((s, k) => s + a[k * 4 + i % 4] * b[(i >> 2) * 4 + k], 0));
    function lihat(mata, tuju) {
        const z = satuan(kurang(mata, tuju)), x = satuan(silang([0, 1, 0], z)), y = silang(z, x);
        return [x[0], y[0], z[0], 0, x[1], y[1], z[1], 0, x[2], y[2], z[2], 0, -titikkan(x, mata), -titikkan(y, mata), -titikkan(z, mata), 1];
    }

    const diam = matchMedia('(prefers-reduced-motion: reduce)');
    let rasio = 1, tepi = false, arah = [0, 0], tunjuk = [0, 0], buka = 0, waktu = 0, lalu = 0, bingkai = 0, berat = 0, tampak = true, jeda = false;

    function ukur() {
        const s = Math.min(devicePixelRatio || 1, 2), k = kanvas.getBoundingClientRect(), gaya = getComputedStyle(kanvas);
        kanvas.width = Math.max(1, Math.round(k.width * s));
        kanvas.height = Math.max(1, Math.round(k.height * s));
        rasio = kanvas.width / kanvas.height;
        /* Bila sisi kiri kanvas memudar di belakang judul, gedung digeser ke kanan. */
        tepi = (gaya.maskImage || gaya.webkitMaskImage || 'none') !== 'none';
    }
    function lukis() {
        const turun = Math.pow(1 - buka, 3), putar = -.3 + arah[0] * .3 + .05 * Math.sin(waktu * .16) - turun * .5, naik = .13 - arah[1] * .05 + turun * .12;
        const jauh = FOKUS * Math.max(20.5 / (rasio * (tepi ? .6 : .92)), 25 / 1.42), tuju = [0, 7, 0];
        const mata = [Math.sin(putar) * Math.cos(naik) * jauh, 7 + Math.sin(naik) * jauh, Math.cos(putar) * Math.cos(naik) * jauh];
        const dekat = Math.max(1, jauh - 34), ujung = jauh + 60, geser = [tepi ? .36 : 0, -.04];
        const lensa = [FOKUS / rasio, 0, 0, 0, 0, FOKUS, 0, 0, -geser[0], -geser[1], (ujung + dekat) / (dekat - ujung), -1, 0, 0, 2 * ujung * dekat / (dekat - ujung), 0];
        /* Matahari bergeser pelan sehingga bayangan kanopi dan palem ikut berjalan. */
        const siang = waktu * .09 + 1.2, surya = satuan([-.62 + .3 * Math.sin(siang), .86, .78]);
        const L = 27, cahaya = kali([1 / L, 0, 0, 0, 0, 1 / L, 0, 0, 0, 0, -1 / 45, 0, 0, 0, 0, 1], lihat([surya[0] * 5, 6 + surya[1] * 5, surya[2] * 5], [0, 6, 0]));

        gl.enable(gl.DEPTH_TEST);
        gl.disable(gl.BLEND);
        gl.bindFramebuffer(gl.FRAMEBUFFER, wadahBayang);
        gl.viewport(0, 0, BAYANG, BAYANG);
        gl.clear(gl.DEPTH_BUFFER_BIT);
        gl.useProgram(gelap.pr);
        gl.uniformMatrix4fv(gelap.u.surya, false, cahaya);
        gl.uniform1f(gelap.u.t, waktu);
        gl.drawArrays(gl.TRIANGLES, 0, jumlahBenda);

        gl.bindFramebuffer(gl.FRAMEBUFFER, null);
        gl.viewport(0, 0, kanvas.width, kanvas.height);
        gl.clear(gl.COLOR_BUFFER_BIT | gl.DEPTH_BUFFER_BIT);
        gl.useProgram(utama.pr);
        gl.uniformMatrix4fv(utama.u.pandang, false, kali(lensa, lihat(mata, tuju)));
        gl.uniformMatrix4fv(utama.u.surya, false, cahaya);
        gl.uniform1f(utama.u.t, waktu);
        gl.uniform3fv(utama.u.mata, mata);
        gl.uniform3fv(utama.u.arahSurya, surya);
        gl.uniform4fv(utama.u.papan, PAPAN);
        gl.uniform1i(utama.u.bayang, 0);
        gl.uniform1i(utama.u.nama, 1);
        gl.drawArrays(gl.TRIANGLES, 0, jumlahBenda);
        /* Halaman depan digambar terakhir karena tepinya memudar ke latar. */
        gl.enable(gl.BLEND);
        gl.blendFunc(gl.ONE, gl.ONE_MINUS_SRC_ALPHA);
        gl.drawArrays(gl.TRIANGLES, jumlahBenda, 6);
    }
    function langkah(t) {
        bingkai = 0;
        if (!tampak || document.hidden || jeda) { lalu = 0; return; }
        bingkai = requestAnimationFrame(langkah);
        /* Saat kursor diam, 30 gambar per detik sudah cukup halus. */
        const bergerak = Math.abs(arah[0] - tunjuk[0]) + Math.abs(arah[1] - tunjuk[1]);
        if (lalu && buka >= 1 && bergerak < .01 && t - lalu < 30) return;
        /* Perangkat yang terus-menerus tertinggal, misalnya TV lobi, cukup menampilkan gedung diam. */
        berat = lalu && t - lalu > 90 ? berat + 1 : 0;
        if (berat > 40) { buka = 1; lukis(); tombol ? tombol.click() : jeda = true; return; }
        const dt = Math.min(.05, lalu ? (t - lalu) / 1000 : .016);
        lalu = t;
        waktu += dt;
        buka = Math.min(1, buka + dt / 2.2);
        arah = arah.map((x, i) => x + (tunjuk[i] - x) * Math.min(1, dt * 2.2));
        lukis();
    }
    function jalan() {
        if (diam.matches) {
            buka = 1;
            lukis();
        } else if (!bingkai) {
            bingkai = requestAnimationFrame(langkah);
        }
    }

    wadah.closest('section').addEventListener('pointermove', e => {
        if (e.pointerType === 'touch' || diam.matches || jeda) return;
        const k = kanvas.getBoundingClientRect(), batas = x => Math.max(-1, Math.min(1, x));
        tunjuk = [batas(((e.clientX - k.left) / k.width) * 2 - 1), batas(1 - ((e.clientY - k.top) / k.height) * 2)];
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
    document.fonts?.ready.then(() => { tulisNama(); lukis(); });
})();
