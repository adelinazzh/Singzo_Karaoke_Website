CREATE DATABASE IF NOT EXISTS singzo_karaoke_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE singzo_karaoke_db;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS customers (
  id_user INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_lengkap VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL,
  no_telepon VARCHAR(20) NOT NULL,
  password VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_user),
  UNIQUE KEY uq_customers_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admins (
  id_admin INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_lengkap VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL,
  no_telepon VARCHAR(20) NOT NULL,
  password VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_admin),
  UNIQUE KEY uq_admins_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS room_types (
  id_type INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_type VARCHAR(50) NOT NULL,
  deskripsi TEXT NULL,
  PRIMARY KEY (id_type),
  UNIQUE KEY uq_room_types_nama (nama_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rooms (
  id_room INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_type INT UNSIGNED NOT NULL,
  nama_room VARCHAR(100) NOT NULL,
  kapasitas_min INT NOT NULL,
  kapasitas_max INT NOT NULL,
  harga_per_jam DECIMAL(12,2) NOT NULL,
  deskripsi TEXT NOT NULL,
  foto VARCHAR(255) NULL,
  status ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_room),
  UNIQUE KEY uq_rooms_nama (nama_room),
  KEY idx_rooms_id_type (id_type),
  CONSTRAINT chk_rooms_kapasitas CHECK (kapasitas_min >= 1 AND kapasitas_max >= kapasitas_min),
  CONSTRAINT chk_rooms_harga CHECK (harga_per_jam > 0),
  CONSTRAINT fk_rooms_type FOREIGN KEY (id_type)
    REFERENCES room_types (id_type)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS facilities (
  id_facility INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama_fasilitas VARCHAR(100) NOT NULL,
  ikon VARCHAR(50) NULL,
  PRIMARY KEY (id_facility),
  UNIQUE KEY uq_facilities_nama (nama_fasilitas)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS room_facilities (
  id_room INT UNSIGNED NOT NULL,
  id_facility INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_room, id_facility),
  KEY idx_room_facilities_id_facility (id_facility),
  CONSTRAINT fk_room_facilities_room FOREIGN KEY (id_room)
    REFERENCES rooms (id_room)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_room_facilities_facility FOREIGN KEY (id_facility)
    REFERENCES facilities (id_facility)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS reservations (
  id_reservation INT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_code VARCHAR(10) NOT NULL,
  id_user INT UNSIGNED NOT NULL,
  id_room INT UNSIGNED NOT NULL,
  tanggal_reservasi DATE NOT NULL,
  jam_mulai TIME NOT NULL,
  jam_selesai TIME NOT NULL,
  durasi_jam TINYINT UNSIGNED NOT NULL,
  jumlah_orang INT NOT NULL,
  harga_per_jam DECIMAL(12,2) NOT NULL,
  total_harga DECIMAL(12,2) NOT NULL,
  catatan_user TEXT NULL,
  catatan_admin TEXT NULL,
  status ENUM('menunggu', 'dikonfirmasi', 'ditolak', 'dibatalkan', 'selesai')
    NOT NULL DEFAULT 'menunggu',
  status_diubah_pada DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_reservation),
  UNIQUE KEY uq_reservations_booking_code (booking_code),
  KEY idx_reservations_room_date_time (id_room, tanggal_reservasi, jam_mulai, jam_selesai),
  KEY idx_reservations_customer (id_user),
  KEY idx_reservations_status (status),
  KEY idx_reservations_date (tanggal_reservasi),
  CONSTRAINT chk_reservations_time CHECK (jam_selesai > jam_mulai),
  CONSTRAINT chk_reservations_amounts CHECK (
    harga_per_jam > 0 AND total_harga > 0 AND jumlah_orang >= 1 AND durasi_jam >= 1
  ),
  CONSTRAINT fk_reservations_customer FOREIGN KEY (id_user)
    REFERENCES customers (id_user)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_reservations_room FOREIGN KEY (id_room)
    REFERENCES rooms (id_room)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS faqs (
  id_faq INT UNSIGNED NOT NULL AUTO_INCREMENT,
  pertanyaan VARCHAR(255) NOT NULL,
  jawaban TEXT NOT NULL,
  urutan INT NOT NULL DEFAULT 0,
  status ENUM('aktif', 'nonaktif') NOT NULL DEFAULT 'aktif',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_faq)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO admins (id_admin, nama_lengkap, email, no_telepon, password) VALUES
  (1, 'Admin SINGZO', 'admin@singzo.test', '081234567890', '$2y$10$KCs.pxEP3p5AfehM2nINxujLmhDCYjKgh9nl05DmTE2NzmvgjxGU.')
ON DUPLICATE KEY UPDATE
  nama_lengkap = VALUES(nama_lengkap),
  no_telepon = VALUES(no_telepon),
  password = VALUES(password);

INSERT INTO customers (id_user, nama_lengkap, email, no_telepon, password) VALUES
  (2, 'Adelina Nur Azizah', 'adelina@singzo.test', '081234567891', '$2y$10$xLGrTa5X2SYessgh6YELx.akqzQU1vCRgWK0ijFLzTz6X7kkXCY.O'),
  (3, 'Raka Pratama', 'raka@singzo.test', '081234567892', '$2y$10$xLGrTa5X2SYessgh6YELx.akqzQU1vCRgWK0ijFLzTz6X7kkXCY.O')
ON DUPLICATE KEY UPDATE
  nama_lengkap = VALUES(nama_lengkap),
  no_telepon = VALUES(no_telepon),
  password = VALUES(password);

INSERT INTO room_types (id_type, nama_type, deskripsi) VALUES
  (1, 'Small', 'Ruangan untuk kelompok kecil.'),
  (2, 'Medium', 'Ruangan untuk kelompok sedang.'),
  (3, 'VIP', 'Ruangan luas untuk kelompok besar dan acara.')
ON DUPLICATE KEY UPDATE deskripsi = VALUES(deskripsi);

INSERT INTO rooms
  (id_room, id_type, nama_room, kapasitas_min, kapasitas_max, harga_per_jam, deskripsi, status)
VALUES
  (1, 1, 'Small Room', 2, 4, 50000.00,
   'Ruangan nyaman untuk karaoke santai bersama teman dekat atau keluarga kecil.', 'aktif'),
  (2, 2, 'Medium Room', 5, 8, 75000.00,
   'Ruangan lebih luas untuk kumpul dan bernyanyi bersama teman-teman.', 'aktif'),
  (3, 3, 'VIP Room', 9, 15, 120000.00,
   'Ruangan terluas untuk acara kelompok, ulang tahun, atau kumpul keluarga besar.', 'aktif')
ON DUPLICATE KEY UPDATE
  id_type = VALUES(id_type),
  kapasitas_min = VALUES(kapasitas_min),
  kapasitas_max = VALUES(kapasitas_max),
  harga_per_jam = VALUES(harga_per_jam),
  deskripsi = VALUES(deskripsi),
  status = VALUES(status);

INSERT INTO facilities (id_facility, nama_fasilitas, ikon) VALUES
  (1, 'AC', 'bi-snow'),
  (2, 'Sound System Berkualitas', 'bi-speaker'),
  (3, 'Mikrofon Wireless', 'bi-mic'),
  (4, 'Layar TV Besar', 'bi-tv'),
  (5, 'Lampu Disko', 'bi-lightbulb'),
  (6, 'Sofa Nyaman', 'bi-house-heart'),
  (7, 'Wi-Fi', 'bi-wifi'),
  (8, 'Katalog Lagu Terbaru', 'bi-music-note-list')
ON DUPLICATE KEY UPDATE ikon = VALUES(ikon);

INSERT INTO room_facilities (id_room, id_facility) VALUES
  (1, 1), (1, 2), (1, 3), (1, 4), (1, 8),
  (2, 1), (2, 2), (2, 3), (2, 4), (2, 6), (2, 7), (2, 8),
  (3, 1), (3, 2), (3, 3), (3, 4), (3, 5), (3, 6), (3, 7), (3, 8)
ON DUPLICATE KEY UPDATE id_facility = VALUES(id_facility);

INSERT INTO faqs (id_faq, pertanyaan, jawaban, urutan, status) VALUES
  (1, 'Bagaimana cara melakukan reservasi?',
   'Masuk atau buat akun, pilih ruangan dan jadwal yang tersedia, lalu periksa ringkasan dan konfirmasi reservasi.', 1, 'aktif'),
  (2, 'Apakah saya harus memiliki akun?',
   'Ya. Anda perlu masuk ke akun pelanggan untuk membuat dan mengelola reservasi.', 2, 'aktif'),
  (3, 'Bagaimana cara mengetahui ruangan tersedia?',
   'Pilih ruangan dan tanggal pada formulir reservasi. Grid ketersediaan menampilkan jam yang tersedia dan terisi.', 3, 'aktif'),
  (4, 'Bagaimana cara melihat status reservasi?',
   'Masuk ke akun, buka menu Reservasi Saya, lalu pilih detail reservasi yang ingin dilihat.', 4, 'aktif'),
  (5, 'Di mana saya dapat menemukan kode booking?',
   'Kode booking ditampilkan setelah reservasi berhasil dan dapat dilihat kembali pada daftar atau detail Reservasi Saya.', 5, 'aktif'),
  (6, 'Bagaimana cara membatalkan reservasi?',
   'Pembatalan dilakukan dari halaman detail reservasi. Reservasi menunggu dapat dibatalkan sebelum mulai; reservasi dikonfirmasi harus dibatalkan paling lambat 3 jam sebelum mulai.', 6, 'aktif'),
  (7, 'Apa yang terjadi jika jadwal yang saya pilih sudah terisi?',
   'Reservasi tidak akan disimpan. Silakan pilih tanggal atau jam lain yang masih tersedia.', 7, 'aktif'),
  (8, 'Bagaimana saya tahu reservasi sudah dikonfirmasi?',
   'Periksa status reservasi di menu Reservasi Saya. Status berubah menjadi Dikonfirmasi setelah admin menyetujuinya.', 8, 'aktif'),
  (9, 'Bagaimana cara pembayarannya?',
   'Pembayaran dilakukan di tempat, di kasir saat Anda datang. Tidak ada pembayaran online melalui aplikasi.', 9, 'aktif'),
  (10, 'Kapan jam operasional SINGZO KARAOKE?',
   'Kami beroperasi setiap hari pukul 10.00 sampai 23.00.', 10, 'aktif')
ON DUPLICATE KEY UPDATE
  pertanyaan = VALUES(pertanyaan),
  jawaban = VALUES(jawaban),
  urutan = VALUES(urutan),
  status = VALUES(status);

INSERT INTO reservations
  (id_reservation, booking_code, id_user, id_room, tanggal_reservasi, jam_mulai,
   jam_selesai, durasi_jam, jumlah_orang, harga_per_jam, total_harga,
   catatan_user, catatan_admin, status, status_diubah_pada, created_at)
VALUES
  (1, 'S7K3MP', 2, 1, DATE_SUB(CURDATE(), INTERVAL 10 DAY), '14:00:00', '16:00:00',
   2, 3, 50000.00, 100000.00, 'Kumpul santai.', NULL, 'selesai',
   DATE_SUB(CURDATE(), INTERVAL 10 DAY), DATE_SUB(CURDATE(), INTERVAL 12 DAY)),
  (2, 'B5KL7M', 3, 2, DATE_SUB(CURDATE(), INTERVAL 6 DAY), '15:00:00', '17:00:00',
   2, 6, 75000.00, 150000.00, NULL, NULL, 'selesai',
   DATE_SUB(CURDATE(), INTERVAL 6 DAY), DATE_SUB(CURDATE(), INTERVAL 8 DAY)),
  (3, 'C8M4NP', 2, 3, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '17:00:00', '19:00:00',
   2, 10, 120000.00, 240000.00, 'Perayaan keluarga.', NULL, 'selesai',
   DATE_SUB(CURDATE(), INTERVAL 2 DAY), DATE_SUB(CURDATE(), INTERVAL 4 DAY)),
  (4, 'D6R9TW', 2, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:00:00', '16:00:00',
   2, 5, 75000.00, 150000.00, 'Demo jadwal aktif Medium.', NULL, 'dikonfirmasi',
   NOW(), DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (5, 'E3V7XY', 3, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '18:00:00', '20:00:00',
   2, 12, 120000.00, 240000.00, NULL, NULL, 'dikonfirmasi',
   NOW(), DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (6, 'F5Z8AB', 2, 1, DATE_ADD(CURDATE(), INTERVAL 2 DAY), '10:00:00', '11:00:00',
   1, 2, 50000.00, 50000.00, 'Reservasi untuk dua orang.', NULL, 'menunggu',
   NULL, NOW()),
  (7, 'G7C2DE', 3, 2, DATE_ADD(CURDATE(), INTERVAL 3 DAY), '10:00:00', '12:00:00',
   2, 7, 75000.00, 150000.00, NULL, NULL, 'menunggu',
   NULL, NOW()),
  (8, 'H4F6GH', 2, 3, DATE_ADD(CURDATE(), INTERVAL 4 DAY), '14:00:00', '16:00:00',
   2, 11, 120000.00, 240000.00, 'Acara bersama keluarga.', NULL, 'menunggu',
   NULL, NOW()),
  (9, 'J9K3LM', 3, 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '14:00:00', '16:00:00',
   2, 6, 75000.00, 150000.00, NULL, 'Contoh reservasi ditolak pada slot yang sudah aktif.',
   'ditolak', NOW(), DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (10, 'N2P5QR', 2, 3, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '18:00:00', '20:00:00',
   2, 10, 120000.00, 240000.00, NULL, 'Contoh slot yang dibatalkan tersedia kembali.',
   'dibatalkan', NOW(), DATE_SUB(NOW(), INTERVAL 2 DAY)),
  (11, 'S4T8VW', 3, 1, DATE_ADD(CURDATE(), INTERVAL 5 DAY), '13:00:00', '14:00:00',
   1, 4, 50000.00, 50000.00, NULL, NULL, 'dibatalkan',
   NOW(), DATE_SUB(NOW(), INTERVAL 1 DAY)),
  (12, 'X6Y9ZA', 2, 2, DATE_ADD(CURDATE(), INTERVAL 6 DAY), '17:00:00', '19:00:00',
   2, 8, 75000.00, 150000.00, NULL, 'Contoh reservasi ditolak.', 'ditolak',
   NOW(), DATE_SUB(NOW(), INTERVAL 1 DAY))
ON DUPLICATE KEY UPDATE booking_code = VALUES(booking_code);
