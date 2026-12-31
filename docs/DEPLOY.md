# Panduan produksi TINUTUAN di Domainesia

Panduan ini untuk tahap setelah uji lokal dan persetujuan kampus. Domain tujuan adalah `tinutuan.poltekkes-manado.ac.id`. Pastikan paket hosting, akses DNS, jam pemeliharaan dan penanggung jawab pemulihan telah ditentukan.

| Pilihan | Proses dan jadwal |
| --- | --- |
| VPS atau Cloud VPS, perkiraan awal 2–4 vCPU dan RAM 4–8 GB | Nginx, PHP-FPM, MySQL 8.4, Supervisor, Reverb dan cron |
| Hosting bersama dengan cPanel | PHP, MySQL, polling dan cron untuk scheduler serta pekerja antrean. Konfirmasikan ketersediaan cron per menit dan direktori web khusus ke penyedia. |

## Persiapan kedua lingkungan

1. Uji kandidat rilis di lingkungan terpisah dengan data fiktif. Jalankan `php artisan test` dengan basis data pengujian. Jangan jalankan pengujian yang mengubah tabel pada database produksi.
2. Gunakan PHP 8.4 dengan ekstensi sesuai `composer.lock`, termasuk PDO MySQL, GD, intl, mbstring, fileinfo, XML dan ZIP. Gunakan Composer 2 serta Node.js yang sesuai dengan Vite untuk membangun aset. Cocokkan versi PHP CLI dan FPM.
3. Buat basis data MySQL 8.4 dengan utf8mb4 dan pengguna khusus aplikasi. Atur zona waktu penyimpanan UTC. Pisahkan akun operator, pekerja layanan dan akses database sesuai kebutuhan. Batasi hak tulis aplikasi ke `storage` dan `bootstrap/cache`.
4. Tempatkan kode di luar direktori yang diakses publik. Contoh direktori rilis aktif pada VPS adalah `/srv/tinutuan/current`. Pertahankan `.env` dan `storage/app/private` saat berganti rilis. Publikasikan hanya `public/`. Gunakan akses berkas bertanda tangan.
5. Buat `.env` produksi dari `.env.example` saat instalasi pertama. Isi konfigurasi database dan nilai rahasia dari penyimpanan rahasia kampus. Tinggalkan kredensial demo kosong. Jangan menyalin database, kunci atau akun lokal.

```dotenv
APP_NAME=TINUTUAN
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tinutuan.poltekkes-manado.ac.id
APP_LOCALE=id
DB_CONNECTION=mysql
SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
```

Pilih konfigurasi realtime di bawah sebelum membangun aset. PANADA, BRUDEL dan Info SPMB dihubungkan dari halaman Integrasi setelah aplikasi berjalan. Gunakan impor lokal selama layanan belum tersedia. Konfigurasi email awal memakai log. Uji alur pengiriman terpisah bila kampus memerlukan email keluar.

## Instalasi rilis

Jalankan dari direktori rilis dengan akun aplikasi. Saat pemasangan pertama dan hanya bila `APP_KEY` belum tersedia, jalankan `php artisan key:generate --force` setelah Composer selesai. Simpan kunci bersama bahan pemulihan rahasia.

```sh
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
npm ci
npm run build
php artisan filament:assets
php artisan migrate --force
php artisan db:seed --force
php artisan config:cache
php artisan view:cache
php artisan schedule:list
```

Setelah super admin masuk, pasang tanggal merah dari Agenda akademik dan cocokkan jam operasional di Pengaturan.

Jalankan seeder hanya pada pemasangan awal atau pembaruan master yang telah ditinjau. Dalam mode produksi seeder dasar mengisi peran, unit, prodi, penomoran dan layanan awal. Periksa contoh unit dan loket sebelum digunakan. Akun demo khusus lokal atau pengujian. Siapkan akun awal dari terminal server dengan `php artisan tinutuan:admin email@kampus --nama="Nama Lengkap"`. Kata sandi diminta secara tersembunyi. Perintah yang sama memulihkan akun super admin yang terkunci setelah konfirmasi. Uji akses ke `/panel`. Daftarkan pegawai, pos dan PIN produksi. Di `/panel/pengaturan`, tambahkan perangkat buku tamu lalu masukkan kodenya di `/kiosk` pada komputer resepsionis dalam 30 menit. Jangan memakai mode privat atau menghapus kuki di komputer itu karena pendaftarannya ikut hilang. Buka `/display` langsung tanpa login. Isi data master di `/panel/master`, cek format nomor di `/panel/pengaturan` dan lengkapi tarif serta pejabat penyetuju.

## VPS dengan Docker

Cara ini memasang aplikasi, MySQL 8.4, antrean kerja dan penjadwal dalam kontainer. Hanya port lokal yang dibuka, lalu Nginx di server meneruskan domain ke port itu, sehingga situs lain di server yang sama tidak terganggu. Kode berada di `/srv/tinutuan/kode`, sedangkan `/srv/tinutuan/.env` dan data tersimpan di luar kode.

Kirim kode yang sudah di-commit dari komputer pengembang melalui Git Bash. Perintah yang sama dipakai untuk memperbarui.

```sh
git archive HEAD | ssh -i ~/.ssh/tinutuan_deploy root@ALAMAT_SERVER "rm -rf /srv/tinutuan/kode && mkdir -p /srv/tinutuan/kode && tar -x -C /srv/tinutuan/kode && sh /srv/tinutuan/kode/docker/pasang.sh tinutuan.poltekkes-manado.ac.id"
```

`docker/pasang.sh` memasang Docker bila belum ada, membuat `.env` dengan kunci dan kata sandi acak pada pemasangan pertama, mencadangkan basis data sebelum migrasi pada pembaruan, dan menambahkan konfigurasi Nginx untuk domain ini saja. Setelah itu pasang HTTPS dan akun pertama di server.

```sh
certbot --nginx -d tinutuan.poltekkes-manado.ac.id --redirect
cd /srv/tinutuan/kode && export TINUTUAN_ENV=/srv/tinutuan/.env
docker compose --env-file $TINUTUAN_ENV exec web php artisan tinutuan:admin email@kampus --username=admin --nama="Nama Lengkap"
```

Simpan salinan `/srv/tinutuan/.env` di tempat rahasia kampus. Tanpa `APP_KEY` dan kata sandi di dalamnya, data tidak dapat dipulihkan. Cadangan harian berada di volume `berkas`, jadi salin juga ke penyimpanan lain. Jangan menjalankan `docker compose down -v` karena perintah itu menghapus basis data dan berkas.

### Petugas security dan QR pos

1. Siapkan daftar petugas, satu baris untuk tiap orang dengan susunan `kampus;nama;nomor HP`. Berkas ini berisi data pribadi, jadi simpan di luar folder kode.
2. Kirim isinya langsung ke perintah di server supaya salinannya tidak tertinggal di sana. Perintah ini aman diulang.
3. Masuk sebagai kepala keamanan atau super admin, buka **Jadwal jaga**, menu **Petugas**, lalu cetak QR dan tempel lembar tiap kampus di dalam posnya. QR dibuat dari `APP_KEY`, jadi cetak ulang bila kunci itu berubah.

```sh
cat petugas.csv | ssh -i ~/.ssh/tinutuan_deploy root@ALAMAT_SERVER 'cd /srv/tinutuan/kode && export TINUTUAN_ENV=/srv/tinutuan/.env && docker compose --env-file $TINUTUAN_ENV exec -T web php artisan tinutuan:petugas-security'
```

### Menghubungkan PANADA, BRUDEL dan Info SPMB

1. Masuk ke TINUTUAN sebagai super admin, buka **Pengaturan**, bagian **Integrasi**, lalu tekan **Isi token** pada aplikasi yang akan dihubungkan.
2. Buat token bernama TINUTUAN di aplikasi asalnya sesuai tabel. Di PANADA dan Info SPMB, isi kolom alamat IP dengan `172.27.0.0/16` (jaringan kontainer TINUTUAN di server yang sama). Bila jaringannya berubah, isi `TINUTUAN_JARINGAN` supaya petunjuk di halaman Integrasi ikut benar.
3. Tempel token itu, lalu tekan **Simpan dan hubungkan**. TINUTUAN mencoba token tersebut, menyimpannya, dan langsung mengambil datanya. Setelah itu data diambil setiap jam.

| Aplikasi | Menu di aplikasi asal | Izin |
| --- | --- | --- |
| PANADA | Pengaturan, Integrasi Aplikasi | `prodi.baca`, `agenda.baca`, `lulusan.baca` |
| BRUDEL | Pengelolaan Sistem, Integrasi Aplikasi | `pegawai.baca`, `mahasiswa.baca` |
| Info SPMB | Integrasi aplikasi | `agenda.read` |

Token disimpan terenkripsi dengan `APP_KEY`. Bila kunci itu diganti, tempel ulang token ketiga aplikasi. Tombol **Hapus token** memutus sambungan tanpa menghapus data yang sudah diambil.

Alamat ketiga aplikasi sudah terisi. Bila alamatnya berubah, isi `PANADA_URL`, `BRUDEL_URL` atau `INFO_SPMB_URL` di `/srv/tinutuan/.env`, lalu buat ulang kontainer. Token juga boleh ditulis di berkas itu sebagai `PANADA_TOKEN`, `BRUDEL_TOKEN` dan `INFO_SPMB_TOKEN`, tetapi token dari halaman Integrasi selalu didahulukan.

```sh
cd /srv/tinutuan/kode && export TINUTUAN_ENV=/srv/tinutuan/.env
docker compose --env-file $TINUTUAN_ENV up -d --wait --force-recreate web antrean penjadwal
docker compose --env-file $TINUTUAN_ENV exec web php artisan tinutuan:sinkron
```

## VPS tanpa Docker

Gunakan koneksi internal untuk penerbit peristiwa dan koneksi WSS melalui HTTPS bagi peramban. Isi `REVERB_APP_ID`, `REVERB_APP_KEY` dan `REVERB_APP_SECRET` dengan nilai unik lingkungan. Hanya variabel berawalan `VITE_` yang ditujukan untuk kode klien.

```dotenv
TINUTUAN_REALTIME=reverb
BROADCAST_CONNECTION=reverb
REVERB_SERVER_HOST=127.0.0.1
REVERB_SERVER_PORT=8080
REVERB_HOST=127.0.0.1
REVERB_PORT=8080
REVERB_SCHEME=http
VITE_REVERB_APP_KEY="${REVERB_APP_KEY}"
VITE_REVERB_HOST=tinutuan.poltekkes-manado.ac.id
VITE_REVERB_PORT=443
VITE_REVERB_SCHEME=https
```

Arahkan DNS ke VPS. Buat virtual host HTTP dengan nama domain yang sesuai, aktifkan sertifikat Let's Encrypt melalui Certbot Nginx, pengalihan HTTPS dan pembaruan otomatis. Periksa `certbot renew --dry-run`. Sesuaikan soket FPM. Contoh bagian dalam blok HTTPS Nginx setelah sertifikat siap mengikuti tata letak berikut.

```nginx
server_name tinutuan.poltekkes-manado.ac.id;
root /srv/tinutuan/current/public;
index index.php;
client_max_body_size 55m;

location / {
    try_files $uri $uri/ /index.php?$query_string;
}
location = /index.php {
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $realpath_root/index.php;
    fastcgi_param HTTPS on;
    fastcgi_pass unix:/run/php/php8.4-fpm.sock;
}
location ~ \.php$ { return 404; }
location ~ /\.(?!well-known).* { deny all; }
location /app/ {
    proxy_pass http://127.0.0.1:8080;
    proxy_http_version 1.1;
    proxy_set_header Upgrade $http_upgrade;
    proxy_set_header Connection "Upgrade";
    proxy_set_header Host $host;
    proxy_read_timeout 120s;
}
```

Jalankan `nginx -t` sebelum memuat ulang. Batasi asal koneksi yang diizinkan Reverb ke domain kampus di `config/reverb.php`. Samakan batas unggahan PHP dan Nginx untuk menampung hingga lima foto 10 MB beserta metadata. Contoh batas FPM ialah `upload_max_filesize=10M` dan `post_max_size=55M`.

Contoh konfigurasi Supervisor untuk satu proses per layanan menggunakan akun sistem `tinutuan`.

```ini
[program:tinutuan-queue]
directory=/srv/tinutuan/current
command=/usr/bin/php artisan queue:work database --sleep=3 --tries=3 --timeout=60
user=tinutuan
autostart=true
autorestart=true
stopwaitsecs=90
redirect_stderr=true
stdout_logfile=/srv/tinutuan/current/storage/logs/queue.log

[program:tinutuan-reverb]
directory=/srv/tinutuan/current
command=/usr/bin/php artisan reverb:start --host=127.0.0.1 --port=8080
user=tinutuan
autostart=true
autorestart=true
redirect_stderr=true
stdout_logfile=/srv/tinutuan/current/storage/logs/reverb.log
```

Gunakan `supervisorctl reread`, `supervisorctl update` serta `supervisorctl status`. Setelah rilis baru, jalankan `php artisan queue:restart` dan `php artisan reverb:restart`. Pasang cron berikut untuk akun aplikasi.

```cron
* * * * * cd /srv/tinutuan/current && /usr/bin/php artisan schedule:run >> storage/logs/scheduler.log 2>&1
```

## Pilihan cPanel

Atur document root subdomain ke folder `public`. Aktifkan sertifikat SSL dan pengalihan HTTPS di panel. Bangun aset di mesin rilis bila Node.js tidak tersedia, lalu sertakan `public/build`. Gunakan PHP CLI sesuai versi hosting. Kosongkan `VITE_REVERB_APP_KEY` lalu bangun ulang aset untuk polling.

```dotenv
TINUTUAN_REALTIME=polling
BROADCAST_CONNECTION=null
VITE_REVERB_APP_KEY=
```

Di menu Cron Jobs tambahkan dua entri per menit. Sesuaikan lokasi PHP dan direktori aplikasi. Cegah pekerja tumpang tindih dengan penguncian cron jika didukung hosting.

```cron
* * * * * cd "$HOME/tinutuan" && php artisan schedule:run >> storage/logs/scheduler.log 2>&1
* * * * * cd "$HOME/tinutuan" && php artisan queue:work database --stop-when-empty --tries=3 --timeout=60 >> storage/logs/queue.log 2>&1
```

## Jadwal otomatis

Periksa jadwal di `routes/console.php` dan keluaran `php artisan schedule:list` setelah memasang cron.

| Perintah Artisan | Frekuensi | Pemeriksaan |
| --- | --- | --- |
| `tinutuan:tagihan` | Setiap jam | Permohonan sewa yang melewati batas pembayaran dibatalkan. |
| `tinutuan:sinkron` | Setiap jam | Data PANADA, BRUDEL dan Info SPMB diperbarui bila tokennya sudah diisi. Hasilnya tampil di Pengaturan bagian Integrasi. |
| `tinutuan:retensi-foto` | Setiap hari 00.15 WITA | Foto yang melewati satu tahun dibersihkan dengan pengecualian berita acara. |
| `tinutuan:cadangkan` | Setiap hari 01.00 WITA | Cadangan MySQL masuk ke folder `cadangan/` pada disk privat lokal. Retensi 14 hari. |

Pastikan `mysqldump` tersedia bagi akun cron. Sesuaikan lokasi program melalui konfigurasi `tinutuan.mysqldump_path` apabila diperlukan. Bila hosting membatasi eksekusi proses, gunakan pencadangan terjadwal dari penyedia dan pantau hasilnya.

## Pemeriksaan dan pemulihan

- Buka `/up`, `/`, `/login`, `/panel`, `/panel/master` dan `/kalender`. Di jendela privat, pastikan `/kiosk` ditolak, `/display` dan `/display/status` dapat dibuka tanpa login dan `/panel/loket` mengarahkan tamu ke halaman masuk. Pastikan hasil pencarian NIM hanya berisi nama dan kode prodi. Uji akun berbeda, pembatasan berkas, satu booking, pengambilan nomor dan panggilan dari loket ke display. Aktifkan audio di layar, uji GPS dan kamera pada perangkat sebenarnya. Uji kembali setelah putus sambungan.
- Periksa `php artisan schedule:list`, `php artisan queue:failed` serta log aplikasi. Cron hanya memicu tugas yang sudah terdaftar. Validasi pembatalan tagihan setelah tiga hari kerja dan pembersihan foto setelah satu tahun dengan pengecualian berita acara. Pastikan rotasi log aktif.
- Atur cadangan harian database dan berkas privat di penyimpanan terpisah dengan akses terbatas dan retensi 14 hari. Gunakan fasilitas backup penyedia atau proses terjadwal yang disetujui kampus. Uji pemulihan pada lingkungan terisolasi, termasuk kunci aplikasi dan keterkaitan lampiran.
- Sebelum migrasi berikutnya, cadangkan data dan catat versi aktif. Jika migrasi gagal, batasi akses, periksa kompatibilitas skema dengan rilis sebelumnya, pulihkan versi serta cadangan yang sesuai, kemudian ulangi pemeriksaan. Hindari reset database pada sistem operasional.
