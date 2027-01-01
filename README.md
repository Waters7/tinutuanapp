# TINUTUAN

Aplikasi Layanan Terpadu Poltekkes Kemenkes Manado. Antarmuka menggunakan bahasa Indonesia dan waktu layanan WITA. Laravel 13, PHP 8.4, MySQL 8.4, Blade, Livewire dan Filament 5.

## Membuka aplikasi lokal

Jalankan MySQL dari Laragon. Di Windows dengan Laragon di C:, jalankan `mulai-lokal.cmd` dari folder aplikasi. Saat server sudah berjalan buka [halaman utama](http://127.0.0.1:8000/).

| Halaman | Alamat | Akses |
| --- | --- | --- |
| Buku tamu dan pengambilan nomor | [/kiosk](http://127.0.0.1:8000/kiosk) | Perangkat resepsionis yang terdaftar |
| Layar antrian | [/display](http://127.0.0.1:8000/display) | Publik tanpa token. Tekan Aktifkan suara sekali |
| Posisi antrian | [/antrian/cek](http://127.0.0.1:8000/antrian/cek) | Kode kunjungan |
| Booking antrian dan janji dengan pegawai | [/booking](http://127.0.0.1:8000/booking) | Publik |
| Kalender ruangan dan akademik | [/kalender](http://127.0.0.1:8000/kalender) | Publik |
| Sewa aset | [/sewa](http://127.0.0.1:8000/sewa) | Publik |
| Laporan kejadian | [/lapor](http://127.0.0.1:8000/lapor) | PIN pos jaga, atau petugas security yang sudah masuk |
| Masuk security | [/security](http://127.0.0.1:8000/security) | QR pos jaga dan nomor HP petugas |
| Minta bantuan layanan terpadu | [/bantuan](http://127.0.0.1:8000/bantuan) | Pegawai, tanpa login |
| Dasbor staf | [/panel](http://127.0.0.1:8000/panel) | Login dan peran |
| Pusat informasi | [/panel/informasi](http://127.0.0.1:8000/panel/informasi) | Resepsionis atau super admin |
| Dasbor security | [/panel/security](http://127.0.0.1:8000/panel/security) | Security, kepala keamanan atau super admin |
| Akun dan kata sandi | [/panel/akun](http://127.0.0.1:8000/panel/akun) | Semua staf |
| Panggilan antrian | [/panel/loket](http://127.0.0.1:8000/panel/loket) | Petugas loket, admin layanan atau super admin |
| Data master | [/panel/master](http://127.0.0.1:8000/panel/master) | Super admin |
| Impor Excel, penomoran, PIN | [/panel/pengaturan](http://127.0.0.1:8000/panel/pengaturan) | Super admin |
| Peminjaman dan bantuan | [/pinjam](http://127.0.0.1:8000/pinjam), [/tiket](http://127.0.0.1:8000/tiket) | Pegawai atau super admin |

## Instalasi baru

1. Sediakan PHP 8.4 CLI dengan GD, intl, fileinfo, zip, mbstring, XML, PDO MySQL dan SQLite, Composer 2 serta Node.js 22.12+ dan npm.
2. Buat basis data kosong `tinutuan_local` di MySQL. Salin `.env.example` menjadi `.env` dan sesuaikan koneksi. Isi `TINUTUAN_SANDI_LOKAL` dengan kata sandi simulasi unik dan `TINUTUAN_PIN_LOKAL` dengan 4–6 digit. Nilai ini hanya dipakai saat data contoh pertama kali dibuat.
3. Jalankan perintah berikut dari akar proyek.

```sh
composer install
php artisan key:generate
php artisan migrate --seed
npm ci
npm run build
php artisan serve --host=127.0.0.1 --port=8000
```

Masuk dengan `admin@tinutuan.test` atau akun berdasarkan nama peran seperti `pegawai@tinutuan.test` dan `admin_layanan@tinutuan.test`. Admin layanan dengan loket tugas 1, 2 dan 3 menggunakan `admin_layanan1@tinutuan.test`, `admin_layanan2@tinutuan.test` dan `admin_layanan3@tinutuan.test`. Gunakan sandi simulasi yang diisi saat instalasi. NIM contoh mahasiswa `2024001` dan alumni `2020001`. Data pegawai, aset dan tarif hanya untuk simulasi. Nomor WhatsApp pegawai contoh dikosongkan.

Server lokal hanya menerima sambungan pada komputer ini. Kode QR berisi alamat origin server. Pemindaian dari telepon lain memerlukan alamat HTTPS yang bisa dijangkau telepon. Kamera dan GPS memerlukan dukungan serta izin peramban. Pemindaian memakai BarcodeDetector bila tersedia, dan kode dapat dimasukkan manual.

## Pengujian dan integrasi

- Jalankan `php artisan test` dengan konfigurasi SQLite dalam memori pada phpunit.xml. Tes paralel nomor memakai file SQLite sementara. Jalankan `node --test tests/terbilang.test.cjs` untuk pengucapan nomor.
- Mode lokal memakai polling. Jadwal dan pekerja latar bisa dijalankan dari terminal terpisah dengan `php artisan schedule:work` dan `php artisan queue:work`. Pastikan `MYSQLDUMP_PATH` sesuai sebelum menjadwalkan pencadangan.
- WhatsApp hanya membuka pesan yang sudah disiapkan. Petugas menentukan pengiriman. Email kejadian berat dicatat sebagai notifikasi tertunda. Tidak ada pengiriman ke sistem kampus dalam konfigurasi contoh.
- PANADA, BRUDEL dan Info SPMB baru dibaca setelah super admin menempel tokennya di Pengaturan bagian Integrasi. Setelah PANADA terhubung, legalisir dan buku tamu membaca lulusan menurut NIM, kalender mengambil agenda yudisium, sumpah profesi dan wisuda, dan `php artisan tinutuan:sinkron-prodi` menambahkan prodi. Langkahnya ada di halaman itu dan di [panduan pemasangan](docs/DEPLOY.md). Kalender dapat diisi manual atau melalui impor.
- Halaman layanan memakai Blade khusus dan Filament untuk data master. Lihat [spesifikasi](docs/SPEC.md) dan [panduan produksi](docs/DEPLOY.md). Data simulasi dan rahasia lokal harus tetap terpisah dari server produksi.
