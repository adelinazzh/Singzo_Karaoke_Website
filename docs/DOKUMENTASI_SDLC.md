# Dokumentasi SDLC SINGZO KARAOKE

## 1. Identitas proyek

| Item | Keterangan |
|---|---|
| Nama | SINGZO KARAOKE |
| Jenis | Sistem Informasi Reservasi Karaoke Berbasis Web |
| Pengguna | Pengunjung, pelanggan, dan admin |
| Bahasa antarmuka | Bahasa Indonesia |
| Platform | Web desktop |
| Teknologi | PHP Native, MySQL/MariaDB, HTML, CSS, JavaScript, Bootstrap 5 |
| Zona waktu | Asia/Jakarta |

## 2. Analisis kebutuhan

### Kebutuhan fungsional

1. Pengunjung dapat melihat halaman utama, daftar dan detail ruangan, serta FAQ.
2. Pelanggan dapat mendaftar, login, mengelola profil, dan hanya melihat reservasi miliknya.
3. Pelanggan dapat melihat ketersediaan berdasarkan ruangan dan tanggal, mengajukan reservasi, melihat kode booking/status, dan membatalkan reservasi sesuai aturan.
4. Sistem memeriksa jadwal dan kapasitas di server serta menghitung harga dari tarif ruangan dan durasi.
5. Admin dapat mengelola ruangan, reservasi, jadwal, FAQ, serta melihat data pelanggan dan riwayatnya.
6. Admin dapat mengubah status reservasi melalui transisi yang diizinkan.
7. Pembayaran dilakukan di tempat; aplikasi tidak menyediakan pembayaran online.

### Kebutuhan nonfungsional dan batasan

- Data disimpan dalam MySQL/MariaDB dengan koneksi PDO.
- Waktu aplikasi menggunakan `Asia/Jakarta`; operasional 10.00–23.00.
- Mata uang adalah Rupiah, dan nilai tersimpan sebagai angka desimal.
- Framework backend tidak digunakan. Aset Bootstrap dan Bootstrap Icons disimpan lokal.
- Fitur dibatasi pada ruang lingkup tugas; tidak ada payment gateway, email, SMS, atau integrasi eksternal.
- Antarmuka ditujukan untuk desktop; tata letak mobile/tablet bukan target proyek.

## 3. Rancangan sistem

### Pembagian modul

- `auth/` dan `actions/auth_action.php`: registrasi, login pelanggan/admin, dan logout.
- `rooms.php`, `room_detail.php`, `faq.php`: informasi publik.
- `user/` dan `actions/reservation_action.php`: dashboard, profil, pemeriksaan jadwal, pemesanan, dan reservasi pelanggan.
- `admin/`: dashboard dan pengelolaan ruangan, reservasi, jadwal, pelanggan, serta FAQ.
- `includes/`: fungsi bersama, validasi akses, session, CSRF, layout, dan helper.
- `config/`: pengaturan zona waktu, batas operasional, serta koneksi PDO.
- `database/singzo_karaoke_db.sql`: definisi tabel dan data awal.

### Ringkasan model data

| Tabel | Tujuan dan relasi utama |
|---|---|
| `customers` | Akun pelanggan. Satu pelanggan dapat memiliki banyak reservasi. |
| `admins` | Akun admin, terpisah dari akun pelanggan. |
| `room_types` | Master tipe ruangan. Satu tipe dapat digunakan beberapa ruangan. |
| `rooms` | Kapasitas, tarif, deskripsi, status aktif, dan tipe ruangan. |
| `facilities` | Master fasilitas ruangan. |
| `room_facilities` | Tabel penghubung many-to-many antara ruangan dan fasilitas. |
| `reservations` | Kode booking, jadwal, harga, jumlah orang, catatan, status, serta relasi ke pengguna dan ruangan. |
| `faqs` | Konten FAQ dan status tampilnya. |

### Aturan penting pemesanan

- Jam mulai harus berada dalam jam operasional; waktu selesai tidak boleh melewati pukul 23.00.
- Durasi yang tersedia adalah 1–4 jam. Tanggal tidak boleh lampau atau lebih dari 30 hari ke depan.
- Untuk hari ini, waktu mulai minimal satu jam dari waktu pengajuan.
- Jumlah orang harus memenuhi kapasitas ruangan.
- Bentrok ditentukan dengan overlap waktu, bukan hanya kecocokan jam mulai. Slot yang berdampingan tepat setelah reservasi lama berakhir diperbolehkan.
- Proses penyimpanan mengunci data ruangan dan memeriksa ulang ketersediaan di dalam transaksi. Status `menunggu` dan `dikonfirmasi` memblokir jadwal.
- Harga total dihitung di backend dari tarif ruangan dikalikan durasi; total kiriman browser tidak dipercaya.
- Kode booking memiliki constraint unik di database.
- Reservasi menunggu dapat dibatalkan sebelum waktu mulai. Reservasi terkonfirmasi dapat dibatalkan paling lambat tiga jam sebelum waktu mulai.
- Admin tidak dapat mengonfirmasi jadwal yang sudah lewat atau yang menjadi bentrok. Status akhir tidak dapat diubah kembali.

## 4. Tahapan pengembangan

| Tahap | Hasil |
|---|---|
| 1. Perencanaan | Menentukan ruang lingkup, stack, role, dan tahapan pengerjaan. |
| 2. Fondasi proyek | Menyusun struktur folder, koneksi database, skema, dan seed data. |
| 3. Halaman publik dan autentikasi | Membuat landing page, registrasi/login, session, role, CSRF, dan tampilan dasar. |
| 4. Ruangan dan FAQ | Membuat daftar/detail ruangan dan FAQ publik serta pengelolaan ruangan admin. |
| 5. Reservasi pelanggan | Membuat pemeriksaan jadwal, transaksi booking, kode booking, detail, pembatalan, dan kedaluwarsa. |
| 6. Pengelolaan admin | Membuat dashboard, perubahan status, jadwal, data pelanggan, FAQ CRUD, dan profil pelanggan. |
| 7. Pengujian dan perbaikan | Menjalankan lint PHP, pengujian black-box, pemeriksaan akses/input, dan pengecekan tampilan; memperbaiki penanganan input bertipe array. |
| 8. Dokumentasi | Menyusun panduan menjalankan aplikasi, catatan deployment, ringkasan desain, dan hasil pengujian. |

## 5. Pengujian yang dijalankan

Pengujian fitur berikut dilakukan secara manual melalui request lokal dan browser, bukan melalui test suite otomatis. Pemeriksaan PHP lint dijalankan terhadap seluruh 43 file PHP.

| Area | Skenario yang benar-benar dijalankan | Hasil |
|---|---|---|
| PHP | Lint seluruh 43 file PHP | Lulus |
| Autentikasi | Registrasi valid; email duplikat dan nomor telepon tidak valid ditolak; login berhasil dan gagal; pembatasan role; logout | Lulus |
| Akses halaman | Halaman publik, dashboard sesuai role, dan akses pelanggan ke reservasi milik pengguna lain | Lulus; akses data milik pengguna lain ditolak |
| Ruangan | CRUD ruangan/fasilitas; ruangan nonaktif tidak tampil dan tidak dapat dipesan; penghapusan ruangan yang memiliki riwayat ditolak | Lulus |
| FAQ | CRUD, tampilan publik, dan payload HTML yang dirender sebagai teks | Lulus |
| Validasi booking | Tanggal lampau, lebih dari 30 hari, jam di luar operasional, selesai melewati pukul 23.00, kapasitas tidak sesuai, dan slot/bentrok ditolak | Lulus |
| Ketersediaan dan harga | Slot terisi/tersedia, overlap, slot tepat setelah jadwal lama, penghitungan harga dari server meskipun nilai browser dimanipulasi, dan kode booking | Lulus |
| Pembatalan dan kedaluwarsa | Pembatalan yang diizinkan, batas pembatalan reservasi terkonfirmasi, pembaruan reservasi menunggu yang sudah lewat, serta slot tersedia kembali setelah status tidak lagi memblokir | Lulus |
| Aksi admin | Konfirmasi; bentrok saat konfirmasi; catatan wajib untuk penolakan/pembatalan terkonfirmasi; penyelesaian hanya setelah waktu berakhir; status akhir dan reservasi lampau tidak dapat dikonfirmasi | Lulus |
| Profil | Pembaruan profil; perubahan password dengan password saat ini benar; password saat ini salah ditolak tanpa mengubah hash | Lulus |
| Perlindungan request | Mutasi tanpa token CSRF ditolak; input array abnormal ditolak tanpa PHP warning | Lulus |
| Tampilan browser | Dashboard/jadwal diperiksa pada viewport desktop; accordion FAQ dan modal aksi digunakan; tidak ditemukan error JavaScript pada pemeriksaan tersebut | Lulus untuk pemeriksaan yang disebutkan |
| Data setelah uji | Pemeriksaan baseline dan pembersihan data uji | 3 akun, 3 ruangan, 10 FAQ, 12 reservasi; tidak ada data uji tersisa, bentrok aktif, atau total harga salah |

## 6. Batas pengujian dan pekerjaan deployment

- Validasi reservasi hari ini yang dimulai kurang dari satu jam dari waktu sekarang **belum diuji langsung**. Pada waktu pengujian, waktu lokal masih sebelum jam buka pukul 10.00 sehingga tidak tersedia waktu mulai operasional yang valid untuk skenario tersebut.
- Pengujian request bersamaan/race-condition tidak dilakukan. Pengujian dilakukan melalui PHP built-in server yang melayani request secara serial.
- Pemeriksaan dilakukan dengan PHP 5.6.12 dan MySQL 5.6.26. Kesesuaian pada versi lain belum disertifikasi.
- Workspace berada di `D:\xampp\htdocs\singzo`, sedangkan Apache XAMPP yang tersedia menggunakan `C:\xampp\htdocs` sebagai DocumentRoot dan port 8090. Karena itu URL `http://localhost/singzo-karaoke/` belum diverifikasi melalui Apache. Salin isi proyek ke `C:\xampp\htdocs\singzo-karaoke\` atau atur Apache Alias/DocumentRoot sebelum menggunakan URL tersebut; jika port tetap 8090, alamatnya menjadi `http://localhost:8090/singzo-karaoke/`.
- Database lokal menggunakan kredensial bawaan `root` tanpa password pada konfigurasi pengembangan. Sesuaikan `config/database.php` dengan kredensial mesin tempat aplikasi dipasang.

## 7. Pemeliharaan

- Perubahan skema perlu disertai pembaruan pada skrip SQL dan kode yang mengakses tabel terkait.
- Perubahan tarif tetap harus mempertahankan penghitungan harga di server.
- Setelah perubahan modul, ulangi lint PHP dan skenario pengujian terkait, khususnya overlap jadwal, role/ownership, CSRF, dan status reservasi.
- Sebelum aplikasi digunakan di luar lingkungan lokal, ganti kredensial database, tetapkan password admin, dan konfigurasikan Apache untuk folder aplikasi yang benar.
