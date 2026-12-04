-- Migrasi 4 aktor: Pemilik, Admin Gudang, Kasir, Pemasok
-- Jalankan dari terminal (bukan phpMyAdmin):
--   /opt/lampp/bin/mysql -u root sinar_mart < database/migrasi_4_aktor.sql

USE sinar_mart;

ALTER TABLE pengguna
    MODIFY COLUMN peran ENUM('pemilik', 'kasir', 'admin_gudang', 'pemasok') NOT NULL;

ALTER TABLE pengguna
    DROP CONSTRAINT IF EXISTS ck_pengguna_peran;

ALTER TABLE pengguna
    ADD CONSTRAINT ck_pengguna_peran
    CHECK (peran IN ('pemilik', 'kasir', 'admin_gudang', 'pemasok'));

INSERT INTO pengguna (id, nama, username, password_hash, peran, jenis_kelamin, aktif)
VALUES (
    6,
    'Pemasok',
    'pemasok',
    'ce6a7ecb9ee3c6d2b1c1d77fca97eb3afcd8aa8e226dfb2b71895c33a9888c97',
    'pemasok',
    'L',
    1
)
ON DUPLICATE KEY UPDATE
    nama = VALUES(nama),
    username = VALUES(username),
    password_hash = VALUES(password_hash),
    peran = VALUES(peran),
    aktif = 1;
