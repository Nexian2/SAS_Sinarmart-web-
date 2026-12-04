-- Migrasi penyesuaian UAT "Aplikasi Kasir Toko Sinar Mart"
-- Menyesuaikan aplikasi web dengan seluruh skenario pada file Excel UAT.
-- Jalankan sebagai root:
--   /opt/lampp/bin/mysql -u root sinar_mart < database/migrasi_uat_excel.sql

USE sinar_mart;

-- ---------------------------------------------------------------------------
-- 1. Akun uji sesuai Excel: kasir1, gudang1, owner (password: uji12345)
-- ---------------------------------------------------------------------------
INSERT INTO pengguna (nama, username, password_hash, peran, jenis_kelamin, aktif)
VALUES
    ('Kasir 1', 'kasir1', 'ce6a7ecb9ee3c6d2b1c1d77fca97eb3afcd8aa8e226dfb2b71895c33a9888c97', 'kasir', 'P', 1),
    ('Admin Gudang 1', 'gudang1', 'ce6a7ecb9ee3c6d2b1c1d77fca97eb3afcd8aa8e226dfb2b71895c33a9888c97', 'admin_gudang', 'L', 1),
    ('Owner', 'owner', 'ce6a7ecb9ee3c6d2b1c1d77fca97eb3afcd8aa8e226dfb2b71895c33a9888c97', 'pemilik', 'L', 1)
ON DUPLICATE KEY UPDATE
    nama = VALUES(nama),
    password_hash = VALUES(password_hash),
    peran = VALUES(peran),
    aktif = 1;

-- ---------------------------------------------------------------------------
-- 2. Data uji 12 pemasok tetap
-- ---------------------------------------------------------------------------
INSERT INTO pemasok (id, nama, kontak) VALUES
    (2,  'PT Sumber Pangan Sejahtera', '0812-0000-0002'),
    (3,  'UD Berkah Jaya',             '0812-0000-0003'),
    (4,  'CV Aneka Minuman Nusantara', '0812-0000-0004'),
    (5,  'PT Sinar Tani Makmur',       '0812-0000-0005'),
    (6,  'UD Sumber Rejeki',           '0812-0000-0006'),
    (7,  'CV Global Distribusi',       '0812-0000-0007'),
    (8,  'PT Prima Consumer Goods',    '0812-0000-0008'),
    (9,  'UD Makmur Sentosa',          '0812-0000-0009'),
    (10, 'CV Pangan Mandiri',          '0812-0000-0010'),
    (11, 'PT Nusantara Supply',        '0812-0000-0011'),
    (12, 'UD Sahabat Grosir',          '0812-0000-0012')
ON DUPLICATE KEY UPDATE
    nama = VALUES(nama),
    kontak = VALUES(kontak);

-- ---------------------------------------------------------------------------
-- 3. Shift: pilihan Shift 1/2 dan pengeluaran kas laci
-- ---------------------------------------------------------------------------
ALTER TABLE shift
    ADD COLUMN IF NOT EXISTS shift_ke TINYINT NOT NULL DEFAULT 1 AFTER kasir_id,
    ADD COLUMN IF NOT EXISTS pengeluaran DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER modal_awal,
    ADD COLUMN IF NOT EXISTS pengeluaran_catatan VARCHAR(255) DEFAULT NULL AFTER pengeluaran;

ALTER TABLE shift
    ADD CONSTRAINT ck_shift_ke CHECK (shift_ke IN (1, 2)),
    ADD CONSTRAINT ck_shift_pengeluaran CHECK (pengeluaran >= 0);

-- Kasus 5: modal Rp200.000 + penjualan tunai Rp113.050 - pengeluaran Rp5.000
-- = uang seharusnya Rp308.050, sehingga fisik Rp308.050 menghasilkan selisih Rp0.
UPDATE shift
SET shift_ke = 1,
    pengeluaran = 5000.00,
    pengeluaran_catatan = 'Pengeluaran Rp5.000 untuk kebutuhan toko, disetujui Pemilik',
    selisih = 0.00
WHERE id = 1;

UPDATE shift SET shift_ke = 2 WHERE id = 2;

-- ---------------------------------------------------------------------------
-- 4. Nomor referensi pembayaran non-tunai (QRIS / transfer)
-- ---------------------------------------------------------------------------
ALTER TABLE transaksi
    ADD COLUMN IF NOT EXISTS referensi_bayar VARCHAR(100) DEFAULT NULL AFTER nominal_bayar;

-- ---------------------------------------------------------------------------
-- 5. Purchase Order (PO) dan daftar kebutuhan pengadaan
-- ---------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pesanan_pembelian (
    id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    no_po VARCHAR(30) NOT NULL,
    pemasok_id INT(10) UNSIGNED NOT NULL,
    tanggal DATE NOT NULL,
    status ENUM('menunggu_penerimaan','diterima','dibatalkan') NOT NULL DEFAULT 'menunggu_penerimaan',
    catatan VARCHAR(255) DEFAULT NULL,
    dibuat_oleh INT(10) UNSIGNED NOT NULL,
    dibuat_pada DATETIME NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (id),
    UNIQUE KEY uq_po_no (no_po),
    KEY ix_po_pemasok (pemasok_id),
    KEY ix_po_status (status),
    KEY ix_po_dibuat (dibuat_oleh),
    CONSTRAINT fk_po_pemasok FOREIGN KEY (pemasok_id) REFERENCES pemasok (id),
    CONSTRAINT fk_po_dibuat FOREIGN KEY (dibuat_oleh) REFERENCES pengguna (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS detail_pesanan_pembelian (
    id INT(10) UNSIGNED NOT NULL AUTO_INCREMENT,
    po_id INT(10) UNSIGNED NOT NULL,
    kode_barang VARCHAR(10) NOT NULL,
    jumlah INT(11) NOT NULL,
    harga_beli DECIMAL(12,2) NOT NULL,
    PRIMARY KEY (id),
    KEY ix_dpo_po (po_id),
    KEY ix_dpo_barang (kode_barang),
    CONSTRAINT fk_dpo_po FOREIGN KEY (po_id) REFERENCES pesanan_pembelian (id) ON DELETE CASCADE,
    CONSTRAINT fk_dpo_barang FOREIGN KEY (kode_barang) REFERENCES barang (kode),
    CONSTRAINT ck_dpo_jumlah CHECK (jumlah > 0),
    CONSTRAINT ck_dpo_harga CHECK (harga_beli >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- 6. Penerimaan: status pelunasan utang dagang, tanggal bayar, dan tautan PO
-- ---------------------------------------------------------------------------
ALTER TABLE penerimaan
    ADD COLUMN IF NOT EXISTS status_pelunasan ENUM('belum_lunas','lunas') NOT NULL DEFAULT 'belum_lunas' AFTER status_bayar,
    ADD COLUMN IF NOT EXISTS dibayar_pada DATETIME DEFAULT NULL AFTER status_pelunasan,
    ADD COLUMN IF NOT EXISTS po_id INT(10) UNSIGNED DEFAULT NULL AFTER dibayar_pada;

ALTER TABLE penerimaan
    ADD KEY ix_penerimaan_pelunasan (status_pelunasan),
    ADD KEY ix_penerimaan_tempo (jatuh_tempo),
    ADD KEY ix_penerimaan_po (po_id),
    ADD CONSTRAINT fk_penerimaan_po FOREIGN KEY (po_id) REFERENCES pesanan_pembelian (id);

UPDATE penerimaan
SET status_pelunasan = IF(status_bayar = 'tunai', 'lunas', 'belum_lunas'),
    dibayar_pada = IF(status_bayar = 'tunai', tanggal, NULL)
WHERE status_pelunasan = 'belum_lunas' AND status_bayar = 'tunai';

-- Status klaim barang rusak pada daftar retur pemasok
ALTER TABLE detail_penerimaan
    ADD COLUMN IF NOT EXISTS status_klaim ENUM('belum_diklaim','diklaim') NOT NULL DEFAULT 'belum_diklaim' AFTER catatan;

-- ---------------------------------------------------------------------------
-- 7. Prosedur tutup shift: perhitungkan pengeluaran kas laci
-- ---------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS sp_tutup_shift;
DELIMITER ;;
CREATE PROCEDURE sp_tutup_shift(IN p_shift_id INT, IN p_uang_fisik DECIMAL(12,2), IN p_waktu_tutup DATETIME)
BEGIN
    DECLARE v_modal, v_pengeluaran, v_tunai, v_seharusnya, v_selisih DECIMAL(12,2);
    DECLARE v_buka INT;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET v_buka = (SELECT COUNT(*) FROM shift WHERE id = p_shift_id AND waktu_tutup IS NULL AND terkunci = 0);
    IF v_buka = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Shift tidak ditemukan atau sudah ditutup';
    END IF;
    START TRANSACTION;
    SET v_modal = (SELECT modal_awal FROM shift WHERE id = p_shift_id);
    SET v_pengeluaran = (SELECT pengeluaran FROM shift WHERE id = p_shift_id);
    SET v_tunai = (SELECT COALESCE(SUM(total), 0) FROM transaksi
                    WHERE shift_id = p_shift_id AND metode_bayar = 'tunai' AND status = 'lunas');
    SET v_seharusnya = v_modal + v_tunai - v_pengeluaran;
    SET v_selisih = p_uang_fisik - v_seharusnya;
    UPDATE shift SET waktu_tutup = p_waktu_tutup, uang_fisik = p_uang_fisik, selisih = v_selisih, terkunci = 1
     WHERE id = p_shift_id;
    COMMIT;
    SELECT p_shift_id AS shift_id, v_modal AS modal_awal, v_pengeluaran AS pengeluaran,
           v_tunai AS penjualan_tunai, v_seharusnya AS uang_seharusnya,
           p_uang_fisik AS uang_fisik, v_selisih AS selisih;
END ;;
DELIMITER ;