# SINGZO KARAOKE

Sistem informasi reservasi karaoke berbasis web untuk pelanggan dan admin. Dibuat sebagai proyek pembelajaran PHP Native, MySQL, HTML, CSS, JavaScript, dan Bootstrap 5.

> **Sing It. Feel It.**

## Fitur

### Pengunjung dan pelanggan

- Melihat halaman utama, daftar/detail ruangan, fasilitas, dan FAQ.
- Melihat galeri hingga tiga foto ruangan yang dapat digeser di beranda, daftar, halaman detail, dan formulir pemesanan.
- Mendaftar dan masuk sebagai pelanggan.
- Memeriksa jadwal ruangan sebelum membuat reservasi.
- Melihat kode booking, status, dan riwayat reservasi miliknya.
- Membatalkan reservasi sesuai batas waktu.
- Memperbarui profil dan password.

### Admin

- Melihat ringkasan operasional.
- Mengelola ruangan dan fasilitasnya.
- Mengonfirmasi, menolak, atau membatalkan reservasi serta menandai reservasi selesai.
- Melihat jadwal, data pelanggan, dan riwayat reservasi.
- Mengelola FAQ.

Pembayaran dilakukan langsung di kasir saat pelanggan datang. Aplikasi tidak memproses pembayaran online.

## Teknologi

- PHP Native (kompatibel dengan PHP 5.6)
- MySQL/MariaDB dan PDO
- HTML5, CSS3, JavaScript
- Bootstrap 5 dan Bootstrap Icons lokal
- Zona waktu aplikasi: `Asia/Jakarta`

### Foto galeri ruangan

Simpan foto JPG di `assets/images/rooms/` dengan nama `small-1.jpg` sampai `small-3.jpg`, `medium-1.jpg` sampai `medium-3.jpg`, dan `vip-1.jpg` sampai `vip-3.jpg`. Galeri memakai gambar yang tersedia, dengan kontrol panah dan swipe pada perangkat sentuh. Di formulir pemesanan, galeri mengikuti ruangan yang dipilih.

## Menjalankan dengan XAMPP

1. Pasang dan jalankan Apache serta MySQL dari XAMPP. Jika Apache dikonfigurasi pada port 8090, gunakan `:8090` pada URL di bawah; URL tanpa port memakai port HTTP standar 80.
2. Salin **isi** folder proyek ke `C:\xampp\htdocs\singzo-karaoke\`, sehingga `index.php` berada di `C:\xampp\htdocs\singzo-karaoke\index.php`.
   - Workspace pengembangan saat ini berada di `D:\xampp\htdocs\singzo`, sedangkan Apache XAMPP yang tersedia menggunakan `C:\xampp\htdocs` sebagai DocumentRoot.
   - Alternatifnya, atur Apache agar folder proyek di drive D dapat diakses melalui `/singzo-karaoke`. Jangan menganggap URL tersebut sudah aktif sebelum konfigurasi Apache diterapkan.
   - `APP_BASE_URL` dibuat berdasarkan nama folder aplikasi; gunakan nama folder `singzo-karaoke` untuk URL yang ditentukan.
3. Buka phpMyAdmin pada port Apache yang digunakan, misalnya `http://localhost:8090/phpmyadmin/` untuk port 8090, pilih **Import**, lalu impor `database/singzo_karaoke_db.sql`. Skrip membuat database `singzo_karaoke_db` beserta tabel dan data awal.
4. Periksa `config/database.php`. Nilai bawaan adalah host `localhost`, database `singzo_karaoke_db`, user `root`, dan password kosong. Sesuaikan jika konfigurasi MySQL lokal berbeda.
5. Buka `http://localhost/singzo-karaoke/` jika Apache mendengarkan pada port 80. Jika menggunakan port 8090, buka `http://localhost:8090/singzo-karaoke/`.
6. Daftarkan akun pelanggan dari halaman Daftar. Akun admin tersedia terpisah di tabel `admins` dengan email `admin@singzo.test`; SQL hanya menyimpan hash password, bukan password teks.

### Mengatur password admin untuk demo

Jika password akun admin seed tidak diketahui, buat hash lokal menggunakan PHP CLI:

```powershell
C:\xampp\php\php.exe -r "echo password_hash('GANTI_DENGAN_PASSWORD_PILIHAN', PASSWORD_DEFAULT), PHP_EOL;"
```

Salin hash hasil perintah ke phpMyAdmin dan jalankan query berikut setelah mengganti placeholder:

```sql
UPDATE admins
SET password = 'TEMPEL_HASH_HASIL_PERINTAH'
WHERE email = 'admin@singzo.test';
```

Untuk database lama, ekspor cadangan terlebih dahulu lalu impor **satu** skrip migrasi melalui phpMyAdmin:

- Jika tabel lama `users` masih memiliki kolom `role`, impor `database/migrate_admin_accounts.sql`. Skrip memindahkan akun admin ke `admins` dan akun pelanggan ke `customers`.
- Jika kamu sudah menjalankan migrasi pemisahan admin sebelumnya dan tabel `users` sudah tidak memiliki kolom `role`, impor `database/migrate_users_to_customers.sql`.

Kedua skrip memindahkan ID pelanggan agar riwayat reservasi tetap terhubung, lalu menghapus tabel `users`. Jalankan hanya skrip yang sesuai, satu kali. Jangan menyimpan password asli atau hash demo pribadi ke repositori.

## Aturan reservasi utama

- Jam operasional setiap hari pukul 10.00–23.00 WIB.
- Durasi yang dapat dipilih: 1, 2, 3, atau 4 jam.
- Reservasi dapat dibuat sampai 30 hari ke depan. Reservasi hari ini harus dimulai sekurang-kurangnya satu jam dari waktu saat ini.
- Jumlah orang harus sesuai kapasitas ruangan.
- Harga dihitung ulang di server dari tarif ruangan dan durasi; nilai dari browser tidak menjadi sumber harga.
- Reservasi yang menunggu konfirmasi atau sudah dikonfirmasi memblokir slot yang bertabrakan.
- Reservasi menunggu dapat dibatalkan sebelum mulai. Reservasi terkonfirmasi harus dibatalkan paling lambat 3 jam sebelum mulai.
- Status reservasi: menunggu, dikonfirmasi, ditolak, dibatalkan, dan selesai.

## Struktur penting

```text
actions/       Pemrosesan autentikasi, profil, ruangan, ketersediaan, dan reservasi
admin/         Dashboard dan halaman pengelolaan admin
assets/        CSS, JavaScript, gambar, dan pustaka frontend lokal
auth/          Login, registrasi, dan logout
config/        Konfigurasi aplikasi dan koneksi database
database/      Skrip pembuatan database dan data awal
docs/          Dokumentasi SDLC dan hasil pengujian
includes/      Helper, pemeriksaan akses, navigasi, dan layout bersama
user/          Dashboard, profil, pemesanan, dan reservasi pelanggan
```

Dokumen proses pengembangan dan hasil pengujian terdapat di [docs/DOKUMENTASI_SDLC.md](docs/DOKUMENTASI_SDLC.md).

## Catatan validasi

Pemeriksaan dan uji fitur pada tahap pengembangan dijalankan menggunakan PHP 5.6.12, MySQL 5.6.26, serta PHP built-in server di lingkungan lokal. Apache XAMPP pada URL `http://localhost/singzo-karaoke/` belum diverifikasi karena DocumentRoot Apache berada di drive C, sedangkan workspace berada di drive D; Apache lokal juga dikonfigurasi pada port 8090. Lihat dokumen SDLC untuk skenario yang belum diuji dan rincian hasil yang benar-benar diperoleh.
