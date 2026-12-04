-- Fitur tambahan pemasok:
--   * Akun pemasok terhubung ke satu baris tabel `pemasok`.
--   * Pemasok hanya melihat pesanan/faktur miliknya.
--   * Konfirmasi pengiriman + nomor faktur oleh pemasok.
-- Jalankan sekali sebagai root:
--   /opt/lampp/bin/mysql -u root sinar_mart < database/migrasi_fitur_pemasok.sql

USE sinar_mart;

-- 1. Hubungan akun pengguna (role pemasok) dengan data pemasok.
ALTER TABLE pengguna
    ADD COLUMN pemasok_id INT(10) UNSIGNED NULL AFTER aktif,
    ADD KEY ix_pengguna_pemasok (pemasok_id),
    ADD CONSTRAINT fk_pengguna_pemasok
        FOREIGN KEY (pemasok_id) REFERENCES pemasok (id) ON DELETE SET NULL;

-- 2. Kolom konfirmasi pengiriman oleh pemasok pada pesanan pembelian.
ALTER TABLE pesanan_pembelian
    ADD COLUMN konfirmasi_pemasok ENUM('belum', 'dikonfirmasi') NOT NULL DEFAULT 'belum' AFTER status,
    ADD COLUMN dikonfirmasi_pada DATETIME NULL AFTER konfirmasi_pemasok,
    ADD COLUMN faktur_pemasok VARCHAR(50) NULL AFTER dikonfirmasi_pada,
    ADD COLUMN catatan_pemasok VARCHAR(255) NULL AFTER faktur_pemasok;

-- 3. Akun uji pemasok (password: uji12345), masing-masing melihat data berbeda.
INSERT INTO pengguna (nama, username, password_hash, peran, jenis_kelamin, aktif, pemasok_id)
VALUES
    ('Pemasok CV Tirta Makmur', 'pemasok_tirta',
     'ce6a7ecb9ee3c6d2b1c1d77fca97eb3afcd8aa8e226dfb2b71895c33a9888c97',
     'pemasok', 'L', 1, 1),
    ('Pemasok PT Sumber Pangan', 'pemasok_sumber',
     'ce6a7ecb9ee3c6d2b1c1d77fca97eb3afcd8aa8e226dfb2b71895c33a9888c97',
     'pemasok', 'L', 1, 2)
ON DUPLICATE KEY UPDATE
    nama = VALUES(nama),
    password_hash = VALUES(password_hash),
    peran = VALUES(peran),
    aktif = 1,
    pemasok_id = VALUES(pemasok_id);

-- Akun pemasok lama diarahkan ke CV Tirta Makmur supaya tetap kompatibel.
UPDATE pengguna SET pemasok_id = 1 WHERE username = 'pemasok' AND pemasok_id IS NULL;
