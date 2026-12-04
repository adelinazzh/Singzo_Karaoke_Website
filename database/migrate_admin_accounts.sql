USE singzo_karaoke_db;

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

INSERT INTO admins (nama_lengkap, email, no_telepon, password, created_at, updated_at)
SELECT nama_lengkap, email, no_telepon, password, created_at, updated_at
FROM users
WHERE role = 'admin'
ON DUPLICATE KEY UPDATE
  nama_lengkap = VALUES(nama_lengkap),
  no_telepon = VALUES(no_telepon),
  password = VALUES(password),
  updated_at = VALUES(updated_at);

INSERT INTO customers (id_user, nama_lengkap, email, no_telepon, password, created_at, updated_at)
SELECT id_user, nama_lengkap, email, no_telepon, password, created_at, updated_at
FROM users
WHERE role = 'user'
ON DUPLICATE KEY UPDATE
  nama_lengkap = VALUES(nama_lengkap),
  no_telepon = VALUES(no_telepon),
  password = VALUES(password),
  updated_at = VALUES(updated_at);

ALTER TABLE reservations
  DROP FOREIGN KEY fk_reservations_user,
  DROP INDEX idx_reservations_user,
  ADD KEY idx_reservations_customer (id_user),
  ADD CONSTRAINT fk_reservations_customer FOREIGN KEY (id_user)
    REFERENCES customers (id_user)
    ON UPDATE CASCADE ON DELETE RESTRICT;

DROP TABLE users;
