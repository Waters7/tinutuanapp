# TINUTUAN · Spesifikasi fungsional

Ringkasan rancangan Layanan Terpadu Poltekkes Kemenkes Manado per 21 Desember 2026. Dokumen ini menjabarkan sasaran dan kriteria pemeriksaan. Status implementasi setiap lingkungan perlu dibuktikan melalui pengujian.

TINUTUAN melayani satu kampus dengan satu basis kode dan satu basis data. Slogan “Macam-macam urusan dapat kami tangani” tampil di kiosk, layar antrian, dan halaman masuk. Antarmuka menggunakan bahasa Indonesia. Sistem menyimpan waktu dalam UTC serta menghitung hari layanan dan menampilkan jadwal dalam WITA (Asia/Makassar).

## Arsitektur dan tampilan

- Laravel, PHP 8.3 atau lebih baru sesuai berkas kunci dependensi, MySQL 8.4, Blade, Livewire, Tailwind dan Filament. Versi lokal memakai halaman Blade khusus untuk alur layanan di `/panel` dan Filament untuk data master di `/panel/master`.
- Logika bisnis dikelompokkan dalam `app/Domain`. Nama tabel dan kolom bisnis berbahasa Indonesia. Gunakan status terdefinisi, transaksi dan penguncian baris pada nomor urut, serta indeks untuk pencarian menurut kode, status, waktu dan relasi.
- Penomoran dikelola terpusat. Awalan dan format disimpan di pengaturan. Perubahan format harus dapat diaudit. Pengujian perlu mencakup permintaan bersamaan dan pergantian hari atau tahun.
- Logo TINUTUAN berupa mangkuk berisi labu, daun dan jagung, tersimpan di `public/brand` dalam versi berwarna, putih dan ikon. Logo Kemenkes Poltekkes Manado tetap ditampilkan.
- Halaman awal mengelompokkan layanan menurut keperluan: datang dan sewa, cek status, serta catatan petugas berisi terima paket, surat, tamu VIP dan laporan kejadian. Terima paket dapat diisi tanpa login. Catatan petugas lainnya memerlukan login atau PIN. Halaman awal tersedia dalam Bahasa Indonesia sebagai bawaan dan English, dengan terjemahan di `lang/en.json`. Halaman lain berbahasa Indonesia. Tombol booking antrian selalu tersedia, sedangkan buku tamu hanya muncul di perangkat resepsionis yang terdaftar. Halaman awal berlatar putih dengan maket 3D gedung direktorat Poltekkes Kemenkes Manado. Bayangan matahari dan daun palem bergerak pelan, sudut pandang bergeser mengikuti kursor, animasi dapat dijeda dan diam bila pengguna memilih gerakan minimal. Menu staf dikelompokkan per jenis pekerjaan sesuai hak akses.
- Plus Jakarta Sans, hijau `#1F6B4A`, aksen `#F2B33D`, teks `#14211B`, latar `#F2F4F1`, radius kartu 16–24 px. Halaman awal dan buku tamu menampilkan penanda Buka, Istirahat atau Tutup menurut jam operasional dan hari libur. Kiosk memakai tombol kategori putih bergaris halus yang berubah hijau saat disentuh dan maket gedung yang sama dengan halaman awal, mulai 1024 × 768 dengan target sentuh minimal 64 px dan kembali otomatis setelah idle 60 detik. Layar lobi 16∶9 memakai latar gelap dan nomor panggilan minimal 180 px. Halaman ponsel diuji pada lebar 390 px dengan tombol utama mudah dijangkau di bawah.

## Peran dan batas akses

| Peran | Tanggung jawab |
| --- | --- |
| super_admin | Seluruh modul, pengguna, izin, master dan penomoran |
| admin_layanan | Booking, legalisir, paket, surat, tiket, agenda akademik dan laporan terkait |
| resepsionis | Kunjungan, tamu VIP, paket dan surat |
| petugas_loket | Antrian loket penugasan dan proses legalisir |
| admin_umum | Aset, tarif, verifikasi peminjaman internal, serah terima dan pengembalian |
| keuangan | Verifikasi pembayaran sewa |
| kepala_keamanan | Jadwal jaga, tindak lanjut laporan, cetak berita acara dan pemberian akses CCTV |
| pegawai | Tiket bantuan, pengajuan pinjam, booking dan paket miliknya |
| pimpinan | Dashboard eksekutif dan laporan agregat, hanya baca |
| pejabat_penyetuju | Keputusan untuk jenis aset yang ditugaskan |
| unit_bisnis | Verifikasi, tarif awal, tawaran jadwal dan penolakan permohonan sewa dari pihak luar |
| security | Terima dan serahkan paket, membaca jadwal jaga dan laporan kejadian, mencatat pemberian akses CCTV yang disetujui |
| ketua_tim | Ketua tim umum, humas dan kerja sama. Memutuskan pengajuan akses CCTV, dashboard eksekutif, laporan semua layanan dan data kunjungan |

Buku tamu di `/kiosk` hanya terbuka di perangkat resepsionis yang didaftarkan super admin melalui kode sekali pakai yang berlaku 30 menit. Perangkat dapat dinonaktifkan kapan saja di `/panel/pengaturan`. Layar antrian terbuka tanpa login. Halaman hasil kunjungan pribadi hanya bisa dibuka dari sesi yang mendaftarkan kunjungan terakhir. Panel petugas loket tetap memerlukan login dan izin. Form keamanan memakai PIN pos. Halaman publik lain meliputi booking, cek antrian, kalender, sewa dan pemantauan permohonan terkait. Pemeriksaan akses dilakukan pada server, termasuk hak atas catatan dan berkas tertentu.

## Alur dan kriteria penerimaan

### A. Kunjungan, janji dan antrian

- `/kiosk` menerima mahasiswa, alumni, camaba, mitra kerja, orang tua atau wali, dan tamu. Alur memuat identitas, keperluan dan foto opsional. Resepsionis mencatat VIP beserta foto. Kode kunjungan harian berbentuk `KJ-YYMMDD-NNN`.
- Layanan legalisir, ijazah dan umum memiliki nomor harian terpisah dengan awalan L, I, U. Tampilkan kode, QR dan nomor tanpa struk. `/antrian/cek` menampilkan posisi, panggilan aktif, jumlah di depan dan estimasi tunggu. Nomor terlewat dapat diganti sekali di belakang antrian pada kunjungan yang sama.
- `/panel/loket` mendukung panggil, ulang, lewati, panggil kembali dan selesai. `/display` menampilkan loket, nomor serta yang terlewat tanpa identitas. Setelah pengguna mengaktifkan audio, bel 880 dan 660 Hz diikuti panggilan suara bahasa Indonesia. Uji Reverb dan polling secara terpisah.
- Libur nasional dan cuti bersama tersimpan di `config/libur.php` dan dipasang sekali dari Agenda akademik sebagai hari tutup. Pengelola dapat mengubah atau menghapusnya.
- Jam operasional loket diatur per hari di `/panel/pengaturan`. Awalnya Senin–Jumat 08.00–16.00, istirahat Senin–Kamis 12.00–13.00 dan Jumat 11.30–13.00. Booking menawarkan jadwal setiap 30 menit di luar istirahat dan hari tutup. Halaman awal, kiosk, loket dan layar antrian menampilkan keadaan loket, tetapi pemanggilan nomor tidak dikunci.
- Buku tamu dan janji temu menjadi satu alur. Di perangkat resepsionis pengunjung mendaftar langsung atau memindai QR booking. Dari luar, `/booking` menjadwalkan kedatangan untuk layanan terpadu atau untuk bertemu pegawai. Nama, jabatan atau unit yang dituju diketik bebas di booking, buku tamu dan tamu VIP. Tujuan yang diketik tidak dihubungkan ke data pegawai dan tidak dibatasi jumlahnya per jadwal. Booking layanan langsung disetujui dengan batas tiga kedatangan per jam yang ditawarkan untuk tiap layanan, dan nomor antrian diberikan saat QR dipindai. Nomor dari booking memakai awalan B dan urutan sendiri, misalnya BL-001. Petugas loket dan admin layanan melihat booking yang sudah check-in di panel loket dan dapat mendahulukannya, dan tiap pilihan tercatat di riwayat. Halaman booking di ponsel pemohon lalu menampilkan nomor dan posisi antriannya. Pengajuan dibatasi lima per jam untuk tiap peramban dan 60 per jam untuk tiap jaringan. Janji dengan pegawai menunggu konfirmasi. Petugas menyetujui, menjadwal ulang atau menolak dengan alasan. Pemohon dapat membatalkan sebelum jadwal dimulai dengan mencocokkan nomor WhatsApp pengajuan, lalu jadwal dibuka kembali. Kode status dan QR memudahkan check-in. Resepsionis mencatat waktu keluar tamu pada hari kunjungan bila tidak ada nomor antrian yang masih aktif. Survei 1–5 dan rekap harian, bulanan, tahunan meliputi kategori, tujuan, waktu tunggu, durasi pelayanan dan nomor terlewat. Sediakan ekspor XLSX dan PDF. Panel kunjungan dapat disaring per tanggal WITA. Komentar survei hanya tampil di laporan bagi pengelola layanan, tidak bagi pimpinan dan tidak ikut ekspor. Petugas loket dapat meneruskan pengunjung ke loket lain dengan nomor baru pada kunjungan yang sama. Booking dapat disaring per tanggal jadwal.
- QR booking, kunjungan dan peminjaman aset dapat dipindai langsung dengan kamera atau dibaca dari foto. Pemindaian kamera diproses di perangkat melalui `public/qr-baca.js`, termasuk di browser tanpa pembaca QR bawaan. Kamera hanya dapat dibuka lewat HTTPS atau localhost.

### B. Legalisir

Di `/panel/legalisir`, petugas memeriksa kelulusan dan penerbitan ijazah. Catat nomor ijazah saat menerima dokumen, sumber nomor dan koreksi manual. Penomoran tahunan awal mengikuti `{no}/LGL/PKK/{bulan_romawi}/{tahun}`. Status berurutan dari diterima, diproses, ditandatangani, siap diambil hingga diambil. Sediakan tautan WhatsApp saat siap dan catat penerima serta waktu pengambilan. Penyerahan ijazah asli tetap dicatat di PANADA. Jenis dokumen dan jumlah lembar dapat diperbaiki sebelum ditandatangani, dan permohonan dapat dibatalkan selama belum diproses. Alumni mengecek status di `/legalisir/cek` dengan mencocokkan nomor legalisir dan NIM, tanpa menampilkan nama atau nomor ijazah.

### C. Paket dan surat

`/terima-paket` mencatat paket tanpa login dengan foto, nama, nomor HP, lokasi (Kampus Malalayang, Kampus Parigi 7 atau Kampus Perkamil) dan penerimanya, security atau resepsionis. Halaman ini tidak menampilkan nama pegawai maupun daftar paket. Staf memakai `/panel/terima-paket` dengan isian yang sama. Jam datang dan kode ambil dibuat otomatis saat disimpan. Nomor HP boleh dikosongkan bila nama penerima cocok dengan satu pegawai yang nomornya tersimpan. `/panel/paket` memuat daftar paket. Catat pembukaan WhatsApp, tandai paket yang melewati tiga hari dan sediakan pengingat bertahap. Serah terima memuat penerima, waktu dan bukti. `/paket` hanya memuat paket yang terhubung ke pegawai yang masuk. `/panel/surat` memuat agenda otomatis surat masuk, disposisi, penomoran surat keluar menurut klasifikasi dan pencarian menurut nomor, instansi, perihal atau tanggal. Data paket dapat diperbaiki sebelum diserahkan. Data surat dapat diubah dan PDF dilampirkan menyusul tanpa mengubah nomor. Surat masuk memuat pengirim dan tujuan, menghasilkan tanda terima PDF, dan memiliki ceklist penyerahan ke arsiparis yang mencatat waktu serta petugasnya.

### D. Laporan keamanan

Di `/lapor`, verifikasi PIN pos 4–6 digit, nama petugas yang ditulis sendiri, jenis dan tingkat kejadian, foto, waktu, lokasi, GPS jika diizinkan, kronologi serta pihak terkait. Pos kampus adalah Malalayang, Parigi 7 dan Perkamil dengan PIN masing-masing yang diisi di Pengaturan. Kategori jaga malam menanyakan tamu atau orang eksternal, asal dan pemeriksaan identitasnya, dan fotonya opsional. Batasi sepuluh laporan per jam per pos dan perangkat. Kejadian berat menghasilkan draf PDF yang bisa disunting, lampiran foto dan notifikasi kepala keamanan. Di `/panel/laporan-kejadian`, simpan catatan dari status baru melalui ditindaklanjuti hingga selesai. Kepala keamanan dapat mencari dan menyaring laporan, mencatat perkembangan tanpa menutup laporan, serta membuat berita acara untuk kejadian ringan atau sedang.

`/panel/jadwal-jaga` memuat jadwal jaga per pos dan per bulan. Barisnya petugas, kolomnya tanggal, dan isinya P (pagi), S (siang), M (malam) atau L (libur). Nama petugas ditulis manual tanpa data pegawai. Kepala keamanan dan super admin mengisi langsung, dengan pola berulang, atau lewat format Excel yang diunduh lalu diunggah kembali. Hasil unggahan diperiksa dulu di tabel sebelum disimpan. Security dan ketua tim hanya melihat. Tolak orang yang sama berjaga di dua pos pada tanggal yang sama. Beri tahu shift tanpa petugas dan jaga malam yang langsung disusul pagi. Jam shift awal 07.00–15.00, 15.00–23.00 dan 23.00–07.00 dapat diubah atau dimatikan. Halaman ini menampilkan petugas yang sedang bertugas di setiap pos, dan `/lapor` menawarkan nama mereka setelah PIN benar. Jadwal dicetak sebagai PDF dengan kolom tanda tangan, dan jadwal kosong menjadi formulir isian tangan.

Akses CCTV diajukan di `/cctv` tanpa login untuk melihat rekaman, meminta salinan atau memantau langsung. Pengajuan memuat pemohon, instansi, WhatsApp, kampus, titik kamera, rentang waktu, keperluan dan surat pengantar opsional. Hanya ketua tim umum, humas dan kerja sama yang dapat menyetujui atau menolak, dan penolakan memerlukan alasan. Super admin melihat semua pengajuan tanpa dapat memutuskan. Security dan kepala keamanan hanya melihat pengajuan yang disetujui, lalu mencatat pemberian aksesnya di `/panel/cctv`. Pemohon mengecek hasil di `/cctv/cek` dengan kode dan nomor WhatsApp.

### E. Peminjaman dan sewa

- `/pinjam` dan `/sewa` mengikuti urutan aset, tanggal dan sesi, lalu rincian serta surat. Sesi pagi 08.00–12.00, siang 13.00–16.00 atau seharian. Tolak jadwal bentrok dan hari tutup. Aset bertanda tanya kapasitas, seperti Kelas, menanyakan kapasitas yang dibutuhkan.
- Permohonan `/sewa` dari pihak luar diteruskan ke Unit Bisnis. Aset tanpa tarif tetap dapat diajukan, lalu Unit Bisnis mengisi tarif dan dasar penetapannya saat verifikasi.
- `/panel/aset` memuat katalog ruangan, kendaraan dan peralatan, kapasitas, unit, tarif dan dasar penetapan. `/panel/peminjaman` memisahkan verifikasi umum, persetujuan per jenis aset, penolakan beralasan dan tawaran jadwal lain. Daftar permintaan dibagi 25 per halaman. Katalog menampilkan unit yang sedang dipakai serta riwayat pemakaian dan kondisi pengembalian.
- Sewa memerlukan tagihan, bukti bayar, verifikasi keuangan dan surat perjanjian PDF. Tagihan belum dibayar setelah tiga hari kerja dibatalkan dan jadwal dibuka. Pemohon atau admin umum dapat membatalkan sebelum aset dipakai. Pembatalan oleh admin umum memerlukan alasan. Sewa yang bukti bayarnya sedang diperiksa atau sudah terverifikasi tidak dapat dibatalkan lewat aplikasi. Serah terima memakai QR. Pengembalian memuat kondisi, foto, keterlambatan dan kilometer akhir kendaraan.

### F. Tiket bantuan

`/tiket` menerima permintaan scan, panggilan camaba, mahasiswa atau alumni, telepon keluar dan bantuan lain. Catat tenggat, prioritas, berkas dan progres. Untuk impor gunakan satu lembar XLSX dengan kolom `nama`, `nim_atau_kode`, `no_wa` dalam format teks. Versi lokal menerima maksimal 5.000 kontak. `/panel/tiket` memiliki kolom Belum, Proses dan Selesai. Satu petugas mengambil tiket. Progres kontak menghitung yang terhubung atau tidak aktif. Hasil berupa catatan, daftar panggilan atau PDF tersedia untuk pemohon. Petugas dapat melepas atau mengalihkan tiketnya tanpa menghilangkan progres, dan super admin dapat membantu saat petugas berhalangan. Pemohon dapat membatalkan tiket yang belum dikerjakan. Papan menampilkan 30 tiket selesai terbaru, tiket lama ditemukan lewat pencarian.

### G. Kalender

`/kalender` menyajikan ketersediaan ruangan mingguan dan bulanan dari permohonan, slot tentatif dan terkonfirmasi, tanpa nama pribadi atau telepon. Agenda akademik global atau per prodi dapat memblokir layanan booking dan peminjaman. Catat sumber agenda dan lindungi hasil sinkronisasi dari perubahan manual. Sediakan `/kalender/ruangan/{kode}.ics`, `/kalender/akademik.ics` dan `/kalender/semester.pdf`. Impor agenda melewati baris yang sudah ada.

### H. Dashboard eksekutif

`/panel/eksekutif` untuk ketua tim, pimpinan dan super admin menyajikan angka per hari, bulan atau tahun. Kunjungan dari booking yang check-in dihitung sebagai antrian online, selebihnya datang langsung, baik secara keseluruhan, menurut waktu maupun per layanan loket. Bagian semua layanan memuat jumlah masuk, selesai, berjalan dan ditolak atau batal serta pembanding periode sebelumnya. Periode berjalan dibandingkan dengan rentang yang sama. Bagi pimpinan, hitungan di bawah lima orang disembunyikan beserta rincian yang memungkinkannya dihitung balik.

## Integrasi dan tata kelola

- Sumber sementara pegawai dan mahasiswa adalah impor Excel dengan kunci NIP dan NIM. PANADA bersifat opsional dengan cache 10 menit dan cadangan lokal. Data yang diambil hanya nama, prodi, gelombang, kelulusan dan tahap ijazah. Status lulus berlaku sejak tanggal lulus di SK. PANADA tidak mengirim nomor ijazah, jadi petugas mencatatnya dari ijazah asli. Pertahankan nomor ijazah manual. Hindari penyimpanan NIK, PIN ijazah dan tanggal lahir. Integrasi PANGI ditunda. Agenda yudisium, sumpah profesi dan wisuda diambil dari PANADA. Agenda Info SPMB menunggu ketersediaan API resmi.
- WhatsApp memakai tautan ke satu tab bernama `tinutuan_whatsapp` di desktop atau `wa.me` di ponsel. Normalisasi nomor Indonesia. Pembukaan tautan dicatat dan petugas menekan kirim. Email lingkungan lokal tidak dikirim keluar.
- Validasi masukan, CSRF dan penyimpanan PIN dalam bentuk hash tetap berlaku. Batasi kiosk 30 permintaan, cek antrian 90 permintaan dan layar antrian 120 permintaan per menit per sesi. Setiap rute memakai penghitung sendiri. Pencarian NIM hanya mengembalikan nama serta kode prodi, maksimal 10 permintaan per menit per IP. Booking dan sewa masing-masing dibatasi lima pengajuan per jam per IP. Berkas privat beralamat acak dengan URL bertanda tangan, maksimal 10 MB per berkas, hanya JPG, PNG, WEBP, PDF dan XLSX. Batasi lebar foto 1.600 px.
- Setiap staf dapat mengganti kata sandi di `/panel/akun` dan sesi di perangkat lain dikeluarkan. Masuk memakai nama pengguna atau email.
- Saat pertama masuk, staf selain super admin wajib mengganti kata sandi, dan semua staf wajib mengisi pertanyaan keamanan. Admin layanan terpadu, resepsionis dan security juga wajib mengunggah foto. Menu lain terbuka setelah semuanya lengkap. Kewajiban ganti kata sandi berlaku lagi bila super admin mengaturnya.
- `/lupa-sandi` memulihkan kata sandi dengan jawaban pertanyaan keamanan. Jawaban disimpan dalam bentuk hash dan pemulihan ditutup sehari setelah lima jawaban salah untuk satu akun.
- Tombol masuk cepat sebagai super admin hanya ada saat `APP_ENV=local` dan halaman dibuka dari komputer yang menjalankan aplikasi. Server kampus wajib memakai `APP_ENV=production`.
- Audit login, penghapusan, perubahan status, data master dan format penomoran. Catatan data master hanya memuat nama kolom, bukan isinya. Hapus foto wajah dan kejadian setelah satu tahun kecuali yang terkait berita acara. Sembunyikan hitungan di bawah lima orang pada agregat pimpinan.
- Tiap daftar modul dapat diunduh ke Excel mengikuti hak akses, pencarian dan saringan yang dipakai, maksimal 5.000 baris. Setiap unduhan dicatat di riwayat.
- Target pembukaan kiosk dan panel di jaringan kampus kurang dari satu detik. Uji pemulihan cadangan harian dengan retensi 14 hari, scheduler, antrean kerja, HTTPS, kamera, audio dan GPS pada perangkat tujuan.

## Batas versi lokal

Data contoh hanya untuk pengembangan dan pengujian. Sebelum peluncuran, Subbag Umum perlu menetapkan aset, tarif resmi dan penyetuju. Tim kampus perlu memvalidasi format surat, akses publik, daftar petugas, sumber data, integrasi dan pilihan hosting. Lihat [panduan produksi](DEPLOY.md).
