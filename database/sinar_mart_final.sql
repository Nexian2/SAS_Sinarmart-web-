-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Linux (x86_64)
--
-- Host: localhost    Database: sinar_mart
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `sinar_mart`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `sinar_mart` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `sinar_mart`;

--
-- Table structure for table `barang`
--

DROP TABLE IF EXISTS `barang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `barang` (
  `kode` varchar(10) NOT NULL,
  `nama` varchar(150) NOT NULL,
  `kategori` varchar(50) NOT NULL,
  `satuan` varchar(20) NOT NULL,
  `harga_beli` decimal(12,2) NOT NULL,
  `harga_jual` decimal(12,2) NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `stok_minimum` int(11) NOT NULL DEFAULT 0,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`kode`),
  UNIQUE KEY `uq_barang_kode` (`kode`),
  CONSTRAINT `ck_barang_harga_beli` CHECK (`harga_beli` >= 0),
  CONSTRAINT `ck_barang_harga_jual` CHECK (`harga_jual` >= `harga_beli`),
  CONSTRAINT `ck_barang_stok` CHECK (`stok` >= 0),
  CONSTRAINT `ck_barang_stok_min` CHECK (`stok_minimum` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `barang`
--

LOCK TABLES `barang` WRITE;
/*!40000 ALTER TABLE `barang` DISABLE KEYS */;
INSERT INTO `barang` VALUES ('B001','Beras 5 kg','Sembako','kantong',62000.00,68000.00,38,10,1),('B002','Minyak 1 L','Sembako','botol',16000.00,18000.00,60,15,1),('B003','Teh Botol','Minuman','botol',3800.00,5000.00,116,24,1),('B004','Air Mineral 600 ml','Minuman','botol',2000.00,3000.00,32,24,1),('B005','Gula 1 kg','Sembako','kantong',14000.00,16000.00,8,12,1);
/*!40000 ALTER TABLE `barang` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`127.0.0.1`*/ /*!50003 TRIGGER tg_barang_au AFTER UPDATE ON barang
FOR EACH ROW
BEGIN
  IF NOT (OLD.harga_beli <=> NEW.harga_beli AND OLD.harga_jual <=> NEW.harga_jual) THEN
    INSERT INTO jejak_perubahan (pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
    VALUES (@pengguna_id, 'barang', 'UBAH_HARGA',
            CONCAT('beli=', OLD.harga_beli, ';jual=', OLD.harga_jual),
            CONCAT('beli=', NEW.harga_beli, ';jual=', NEW.harga_jual),
            @alasan_ubah);
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `detail_penerimaan`
--

DROP TABLE IF EXISTS `detail_penerimaan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detail_penerimaan` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `penerimaan_id` int(10) unsigned NOT NULL,
  `kode_barang` varchar(10) NOT NULL,
  `jumlah_faktur` int(11) NOT NULL,
  `jumlah_baik` int(11) NOT NULL,
  `jumlah_rusak` int(11) NOT NULL DEFAULT 0,
  `catatan` varchar(255) DEFAULT NULL,
  `status_klaim` enum('belum_diklaim','diklaim') NOT NULL DEFAULT 'belum_diklaim',
  PRIMARY KEY (`id`),
  KEY `ix_dp_penerimaan` (`penerimaan_id`),
  KEY `fk_dp_barang` (`kode_barang`),
  CONSTRAINT `fk_dp_barang` FOREIGN KEY (`kode_barang`) REFERENCES `barang` (`kode`),
  CONSTRAINT `fk_dp_penerimaan` FOREIGN KEY (`penerimaan_id`) REFERENCES `penerimaan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ck_dp_faktur` CHECK (`jumlah_faktur` >= 0),
  CONSTRAINT `ck_dp_baik` CHECK (`jumlah_baik` >= 0),
  CONSTRAINT `ck_dp_rusak` CHECK (`jumlah_rusak` >= 0),
  CONSTRAINT `ck_dp_total` CHECK (`jumlah_baik` + `jumlah_rusak` <= `jumlah_faktur`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_penerimaan`
--

LOCK TABLES `detail_penerimaan` WRITE;
/*!40000 ALTER TABLE `detail_penerimaan` DISABLE KEYS */;
INSERT INTO `detail_penerimaan` VALUES (1,1,'B004',24,22,2,'2 botol penyok','belum_diklaim');
/*!40000 ALTER TABLE `detail_penerimaan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detail_pesanan_pembelian`
--

DROP TABLE IF EXISTS `detail_pesanan_pembelian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detail_pesanan_pembelian` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `po_id` int(10) unsigned NOT NULL,
  `kode_barang` varchar(10) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `harga_beli` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_dpo_po` (`po_id`),
  KEY `ix_dpo_barang` (`kode_barang`),
  CONSTRAINT `fk_dpo_barang` FOREIGN KEY (`kode_barang`) REFERENCES `barang` (`kode`),
  CONSTRAINT `fk_dpo_po` FOREIGN KEY (`po_id`) REFERENCES `pesanan_pembelian` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ck_dpo_jumlah` CHECK (`jumlah` > 0),
  CONSTRAINT `ck_dpo_harga` CHECK (`harga_beli` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_pesanan_pembelian`
--

LOCK TABLES `detail_pesanan_pembelian` WRITE;
/*!40000 ALTER TABLE `detail_pesanan_pembelian` DISABLE KEYS */;
/*!40000 ALTER TABLE `detail_pesanan_pembelian` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detail_transaksi`
--

DROP TABLE IF EXISTS `detail_transaksi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detail_transaksi` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `transaksi_id` int(10) unsigned NOT NULL,
  `kode_barang` varchar(10) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `harga_satuan` decimal(12,2) NOT NULL,
  `harga_beli` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_dt_transaksi` (`transaksi_id`),
  KEY `fk_dt_barang` (`kode_barang`),
  CONSTRAINT `fk_dt_barang` FOREIGN KEY (`kode_barang`) REFERENCES `barang` (`kode`),
  CONSTRAINT `fk_dt_transaksi` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ck_dt_jumlah` CHECK (`jumlah` > 0),
  CONSTRAINT `ck_dt_harga_satuan` CHECK (`harga_satuan` >= 0),
  CONSTRAINT `ck_dt_harga_beli` CHECK (`harga_beli` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detail_transaksi`
--

LOCK TABLES `detail_transaksi` WRITE;
/*!40000 ALTER TABLE `detail_transaksi` DISABLE KEYS */;
INSERT INTO `detail_transaksi` VALUES (1,1,'B001',1,68000.00,62000.00),(2,1,'B002',2,18000.00,16000.00),(3,1,'B003',3,5000.00,3800.00),(4,2,'B001',1,68000.00,62000.00),(5,2,'B002',2,18000.00,16000.00),(6,2,'B003',3,5000.00,3800.00),(7,3,'B001',2,68000.00,62000.00),(8,4,'B003',4,5000.00,3800.00);
/*!40000 ALTER TABLE `detail_transaksi` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`127.0.0.1`*/ /*!50003 TRIGGER trg_detail_stok_cek
BEFORE INSERT ON detail_transaksi
FOR EACH ROW
BEGIN
  DECLARE v_stok INT;
  SELECT stok INTO v_stok FROM barang WHERE kode = NEW.kode_barang FOR UPDATE;
  IF v_stok IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Barang tidak ditemukan';
  END IF;
  IF v_stok < NEW.jumlah THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Stok tidak mencukupi untuk transaksi ini';
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`127.0.0.1`*/ /*!50003 TRIGGER trg_detail_stok_kurangi
AFTER INSERT ON detail_transaksi
FOR EACH ROW
BEGIN
  UPDATE barang SET stok = stok - NEW.jumlah WHERE kode = NEW.kode_barang;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `jejak_perubahan`
--

DROP TABLE IF EXISTS `jejak_perubahan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jejak_perubahan` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `waktu` datetime NOT NULL DEFAULT current_timestamp(),
  `pengguna_id` int(10) unsigned NOT NULL,
  `tabel` varchar(50) NOT NULL,
  `aksi` varchar(50) NOT NULL,
  `nilai_lama` varchar(255) DEFAULT NULL,
  `nilai_baru` varchar(255) DEFAULT NULL,
  `alasan` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_jejak_tabel` (`tabel`),
  KEY `ix_jejak_pengguna` (`pengguna_id`),
  CONSTRAINT `fk_jejak_pengguna` FOREIGN KEY (`pengguna_id`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jejak_perubahan`
--

LOCK TABLES `jejak_perubahan` WRITE;
/*!40000 ALTER TABLE `jejak_perubahan` DISABLE KEYS */;
INSERT INTO `jejak_perubahan` VALUES (1,'2026-12-02 15:43:36',1,'transaksi','TANDAI_DUPLIKAT','lunas','diduga_duplikat','TRX-20261205-0008: Q4: shift sama, total sama, rincian identik, selisih 60 detik, salah satu tanpa kunci idempoten'),(2,'2026-12-02 15:43:36',1,'barang','PENERIMAAN',NULL,'+22 unit baik dari penerimaan #1','Verifikasi penerimaan disetujui');
/*!40000 ALTER TABLE `jejak_perubahan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pemasok`
--

DROP TABLE IF EXISTS `pemasok`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pemasok` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(150) NOT NULL,
  `kontak` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pemasok`
--

LOCK TABLES `pemasok` WRITE;
/*!40000 ALTER TABLE `pemasok` DISABLE KEYS */;
INSERT INTO `pemasok` VALUES (1,'CV Tirta Makmur','0812-0000-0001'),(2,'PT Sumber Pangan Sejahtera','0812-0000-0002'),(3,'UD Berkah Jaya','0812-0000-0003'),(4,'CV Aneka Minuman Nusantara','0812-0000-0004'),(5,'PT Sinar Tani Makmur','0812-0000-0005'),(6,'UD Sumber Rejeki','0812-0000-0006'),(7,'CV Global Distribusi','0812-0000-0007'),(8,'PT Prima Consumer Goods','0812-0000-0008'),(9,'UD Makmur Sentosa','0812-0000-0009'),(10,'CV Pangan Mandiri','0812-0000-0010'),(11,'PT Nusantara Supply','0812-0000-0011'),(12,'UD Sahabat Grosir','0812-0000-0012');
/*!40000 ALTER TABLE `pemasok` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `penerimaan`
--

DROP TABLE IF EXISTS `penerimaan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `penerimaan` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `no_faktur` varchar(30) NOT NULL,
  `pemasok_id` int(10) unsigned NOT NULL,
  `tanggal` datetime NOT NULL DEFAULT current_timestamp(),
  `status_verifikasi` enum('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  `status_bayar` enum('tunai','utang') NOT NULL,
  `status_pelunasan` enum('belum_lunas','lunas') NOT NULL DEFAULT 'belum_lunas',
  `dibayar_pada` datetime DEFAULT NULL,
  `po_id` int(10) unsigned DEFAULT NULL,
  `jatuh_tempo` date DEFAULT NULL,
  `dibuat_oleh` int(10) unsigned NOT NULL,
  `diverifikasi_oleh` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_penerimaan_faktur` (`no_faktur`),
  KEY `fk_penerimaan_pemasok` (`pemasok_id`),
  KEY `fk_penerimaan_dibuat` (`dibuat_oleh`),
  KEY `fk_penerimaan_verif` (`diverifikasi_oleh`),
  KEY `ix_penerimaan_pelunasan` (`status_pelunasan`),
  KEY `ix_penerimaan_tempo` (`jatuh_tempo`),
  KEY `ix_penerimaan_po` (`po_id`),
  CONSTRAINT `fk_penerimaan_dibuat` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id`),
  CONSTRAINT `fk_penerimaan_pemasok` FOREIGN KEY (`pemasok_id`) REFERENCES `pemasok` (`id`),
  CONSTRAINT `fk_penerimaan_po` FOREIGN KEY (`po_id`) REFERENCES `pesanan_pembelian` (`id`),
  CONSTRAINT `fk_penerimaan_verif` FOREIGN KEY (`diverifikasi_oleh`) REFERENCES `pengguna` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `penerimaan`
--

LOCK TABLES `penerimaan` WRITE;
/*!40000 ALTER TABLE `penerimaan` DISABLE KEYS */;
INSERT INTO `penerimaan` VALUES (1,'FKT-20261205-001',1,'2026-12-05 00:00:00','disetujui','utang','belum_lunas',NULL,NULL,'2026-12-19',3,1);
/*!40000 ALTER TABLE `penerimaan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pengguna`
--

DROP TABLE IF EXISTS `pengguna`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pengguna` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` char(64) NOT NULL,
  `peran` enum('pemilik','kasir','admin_gudang','pemasok') NOT NULL,
  `jenis_kelamin` enum('L','P') NOT NULL DEFAULT 'L',
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pengguna_username` (`username`),
  CONSTRAINT `ck_pengguna_peran` CHECK (`peran` in ('pemilik','kasir','admin_gudang','pemasok'))
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pengguna`
--

LOCK TABLES `pengguna` WRITE;
/*!40000 ALTER TABLE `pengguna` DISABLE KEYS */;
INSERT INTO `pengguna` VALUES (1,'Pemilik','pemilik','ce6a7ecb9ee3c6d2b1c1d77fca97eb3afcd8aa8e226dfb2b71895c33a9888c97','pemilik','L',1),(2,'Rina','rina','ce6a7ecb9ee3c6d2b1c1d77fca97eb3afcd8aa8e226dfb2b71895c33a9888c97','kasir','P',1),(3,'Admin Gudang','admin_gudang','ce6a7ecb9ee3c6d2b1c1d77fca97eb3afcd8aa8e226dfb2b71895c33a9888c97','admin_gudang','L',1),(6,'Pemasok','pemasok','ce6a7ecb9ee3c6d2b1c1d77fca97eb3afcd8aa8e226dfb2b71895c33a9888c97','pemasok','L',1),(7,'Kasir 1','kasir1','ce6a7ecb9ee3c6d2b1c1d77fca97eb3afcd8aa8e226dfb2b71895c33a9888c97','kasir','P',1),(8,'Admin Gudang 1','gudang1','ce6a7ecb9ee3c6d2b1c1d77fca97eb3afcd8aa8e226dfb2b71895c33a9888c97','admin_gudang','L',1),(9,'Owner','owner','ce6a7ecb9ee3c6d2b1c1d77fca97eb3afcd8aa8e226dfb2b71895c33a9888c97','pemilik','L',1);
/*!40000 ALTER TABLE `pengguna` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pesanan_pembelian`
--

DROP TABLE IF EXISTS `pesanan_pembelian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pesanan_pembelian` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `no_po` varchar(30) NOT NULL,
  `pemasok_id` int(10) unsigned NOT NULL,
  `tanggal` date NOT NULL,
  `status` enum('menunggu_penerimaan','diterima','dibatalkan') NOT NULL DEFAULT 'menunggu_penerimaan',
  `catatan` varchar(255) DEFAULT NULL,
  `dibuat_oleh` int(10) unsigned NOT NULL,
  `dibuat_pada` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_po_no` (`no_po`),
  KEY `ix_po_pemasok` (`pemasok_id`),
  KEY `ix_po_status` (`status`),
  KEY `ix_po_dibuat` (`dibuat_oleh`),
  CONSTRAINT `fk_po_dibuat` FOREIGN KEY (`dibuat_oleh`) REFERENCES `pengguna` (`id`),
  CONSTRAINT `fk_po_pemasok` FOREIGN KEY (`pemasok_id`) REFERENCES `pemasok` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pesanan_pembelian`
--

LOCK TABLES `pesanan_pembelian` WRITE;
/*!40000 ALTER TABLE `pesanan_pembelian` DISABLE KEYS */;
/*!40000 ALTER TABLE `pesanan_pembelian` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `retur`
--

DROP TABLE IF EXISTS `retur`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `retur` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `no_retur` varchar(30) NOT NULL,
  `transaksi_id` int(10) unsigned NOT NULL,
  `kode_barang` varchar(10) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `alasan` varchar(255) NOT NULL,
  `tindakan` enum('uang_kembali','tukar_barang') NOT NULL,
  `layak_jual` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  `disetujui_oleh` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_retur_no` (`no_retur`),
  KEY `fk_retur_transaksi` (`transaksi_id`),
  KEY `fk_retur_barang` (`kode_barang`),
  KEY `fk_retur_penyetuju` (`disetujui_oleh`),
  CONSTRAINT `fk_retur_barang` FOREIGN KEY (`kode_barang`) REFERENCES `barang` (`kode`),
  CONSTRAINT `fk_retur_penyetuju` FOREIGN KEY (`disetujui_oleh`) REFERENCES `pengguna` (`id`),
  CONSTRAINT `fk_retur_transaksi` FOREIGN KEY (`transaksi_id`) REFERENCES `transaksi` (`id`),
  CONSTRAINT `ck_retur_jumlah` CHECK (`jumlah` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `retur`
--

LOCK TABLES `retur` WRITE;
/*!40000 ALTER TABLE `retur` DISABLE KEYS */;
INSERT INTO `retur` VALUES (1,'RTR-20261206-0001',1,'B003',1,'Botol bocor','uang_kembali',0,'menunggu',NULL);
/*!40000 ALTER TABLE `retur` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `shift`
--

DROP TABLE IF EXISTS `shift`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `shift` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `kasir_id` int(10) unsigned NOT NULL,
  `shift_ke` tinyint(4) NOT NULL DEFAULT 1,
  `waktu_buka` datetime NOT NULL,
  `waktu_tutup` datetime DEFAULT NULL,
  `modal_awal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `pengeluaran` decimal(14,2) NOT NULL DEFAULT 0.00,
  `pengeluaran_catatan` varchar(255) DEFAULT NULL,
  `uang_fisik` decimal(14,2) DEFAULT NULL,
  `selisih` decimal(14,2) DEFAULT NULL,
  `terkunci` tinyint(1) NOT NULL DEFAULT 0,
  `catatan_klarifikasi` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ix_shift_kasir` (`kasir_id`),
  CONSTRAINT `fk_shift_kasir` FOREIGN KEY (`kasir_id`) REFERENCES `pengguna` (`id`),
  CONSTRAINT `ck_shift_modal` CHECK (`modal_awal` >= 0),
  CONSTRAINT `ck_shift_ke` CHECK (`shift_ke` in (1,2)),
  CONSTRAINT `ck_shift_pengeluaran` CHECK (`pengeluaran` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `shift`
--

LOCK TABLES `shift` WRITE;
/*!40000 ALTER TABLE `shift` DISABLE KEYS */;
INSERT INTO `shift` VALUES (1,2,1,'2026-12-05 07:00:00','2026-12-05 14:00:00',200000.00,5000.00,'Pengeluaran Rp5.000 untuk kebutuhan toko, disetujui Pemilik',308050.00,0.00,1,'Catatan laci: \"ambil Rp5.000\" tanpa waktu, tujuan, dan persetujuan pemilik'),(2,2,2,'2026-12-06 07:00:00',NULL,150000.00,0.00,NULL,NULL,NULL,0,NULL);
/*!40000 ALTER TABLE `shift` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`127.0.0.1`*/ /*!50003 TRIGGER trg_shift_unik_before_insert
BEFORE INSERT ON shift
FOR EACH ROW
BEGIN
  IF NEW.terkunci = 0 AND NEW.waktu_tutup IS NULL THEN
    IF EXISTS (SELECT 1 FROM shift
               WHERE kasir_id = NEW.kasir_id AND terkunci = 0 AND waktu_tutup IS NULL) THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Kasir masih memiliki shift terbuka';
    END IF;
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`127.0.0.1`*/ /*!50003 TRIGGER trg_shift_unik_before_update
BEFORE UPDATE ON shift
FOR EACH ROW
BEGIN
  IF NEW.terkunci = 0 AND NEW.waktu_tutup IS NULL THEN
    IF EXISTS (SELECT 1 FROM shift
               WHERE kasir_id = NEW.kasir_id AND terkunci = 0 AND waktu_tutup IS NULL
                 AND id <> NEW.id) THEN
      SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Kasir masih memiliki shift terbuka';
    END IF;
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `transaksi`
--

DROP TABLE IF EXISTS `transaksi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transaksi` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `no_transaksi` varchar(30) NOT NULL,
  `kunci_idempoten` varchar(64) DEFAULT NULL,
  `shift_id` int(10) unsigned NOT NULL,
  `waktu` datetime NOT NULL,
  `subtotal` decimal(14,2) NOT NULL,
  `diskon` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total` decimal(14,2) NOT NULL,
  `metode_bayar` enum('tunai','qris','transfer') NOT NULL DEFAULT 'tunai',
  `nominal_bayar` decimal(14,2) NOT NULL,
  `referensi_bayar` varchar(100) DEFAULT NULL,
  `kembalian` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status` enum('lunas','diduga_duplikat') NOT NULL DEFAULT 'lunas',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_transaksi_no` (`no_transaksi`),
  UNIQUE KEY `uq_transaksi_kunci` (`kunci_idempoten`),
  KEY `ix_transaksi_shift_waktu` (`shift_id`,`waktu`),
  KEY `ix_transaksi_status` (`status`),
  CONSTRAINT `fk_transaksi_shift` FOREIGN KEY (`shift_id`) REFERENCES `shift` (`id`),
  CONSTRAINT `ck_transaksi_subtotal` CHECK (`subtotal` >= 0),
  CONSTRAINT `ck_transaksi_diskon` CHECK (`diskon` >= 0),
  CONSTRAINT `ck_transaksi_total` CHECK (`total` >= 0),
  CONSTRAINT `ck_transaksi_bayar` CHECK (`nominal_bayar` >= `total`),
  CONSTRAINT `ck_transaksi_kembalian` CHECK (`kembalian` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transaksi`
--

LOCK TABLES `transaksi` WRITE;
/*!40000 ALTER TABLE `transaksi` DISABLE KEYS */;
INSERT INTO `transaksi` VALUES (1,'TRX-20261205-0007','KUNCI-RINA-0007',1,'2026-12-05 09:41:00',119000.00,5950.00,113050.00,'tunai',120000.00,NULL,6950.00,'lunas'),(2,'TRX-20261205-0008',NULL,1,'2026-12-05 09:42:00',119000.00,5950.00,113050.00,'tunai',120000.00,NULL,6950.00,'diduga_duplikat'),(3,'TRX-20261206-0001','KUNCI-UJI-001',2,'2026-12-06 08:15:00',136000.00,6800.00,129200.00,'tunai',130000.00,NULL,800.00,'lunas'),(4,'TRX-20261206-0002','KUNCI-UJI-004',2,'2026-12-06 09:10:00',20000.00,0.00,20000.00,'tunai',25000.00,NULL,5000.00,'lunas');
/*!40000 ALTER TABLE `transaksi` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`127.0.0.1`*/ /*!50003 TRIGGER tg_transaksi_bu BEFORE UPDATE ON transaksi
FOR EACH ROW
BEGIN
  IF NOT (OLD.status = 'lunas' AND NEW.status = 'diduga_duplikat'
          AND NEW.no_transaksi <=> OLD.no_transaksi
          AND NEW.kunci_idempoten <=> OLD.kunci_idempoten
          AND NEW.shift_id <=> OLD.shift_id
          AND NEW.waktu <=> OLD.waktu
          AND NEW.subtotal <=> OLD.subtotal
          AND NEW.diskon <=> OLD.diskon
          AND NEW.total <=> OLD.total
          AND NEW.metode_bayar <=> OLD.metode_bayar
          AND NEW.nominal_bayar <=> OLD.nominal_bayar
          AND NEW.kembalian <=> OLD.kembalian) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transaksi lunas tidak boleh diubah; koreksi melalui retur';
  END IF;
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`root`@`127.0.0.1`*/ /*!50003 TRIGGER tg_transaksi_bd BEFORE DELETE ON transaksi
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Transaksi tidak boleh dihapus';
END */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Dumping routines for database 'sinar_mart'
--
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP FUNCTION IF EXISTS `fn_hitung_diskon` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`127.0.0.1` FUNCTION `fn_hitung_diskon`(p_subtotal DECIMAL(14,2)) RETURNS decimal(14,2)
    DETERMINISTIC
BEGIN
  DECLARE v_diskon DECIMAL(14,2) DEFAULT 0;
  IF p_subtotal > 100000 THEN
    SET v_diskon = ROUND(p_subtotal * 0.05, 2);
  END IF;
  RETURN v_diskon;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_simpan_transaksi` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`127.0.0.1` PROCEDURE `sp_simpan_transaksi`(
  IN p_kunci        VARCHAR(64),
  IN p_shift_id     INT UNSIGNED,
  IN p_kode_barang  VARCHAR(10),
  IN p_jumlah       INT,
  IN p_nominal_bayar DECIMAL(14,2),
  IN p_waktu        DATETIME
)
BEGIN
  DECLARE v_id           INT UNSIGNED;
  DECLARE v_harga_jual   DECIMAL(12,2);
  DECLARE v_harga_beli   DECIMAL(12,2);
  DECLARE v_stok         INT;
  DECLARE v_subtotal     DECIMAL(14,2);
  DECLARE v_diskon       DECIMAL(14,2);
  DECLARE v_total        DECIMAL(14,2);
  DECLARE v_kembalian    DECIMAL(14,2);
  DECLARE v_waktu_tutup  DATETIME;
  DECLARE v_terkunci     TINYINT(1);
  DECLARE v_urut         INT;
  DECLARE v_no           VARCHAR(30);

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  
  SELECT id INTO v_id FROM transaksi WHERE kunci_idempoten = p_kunci LIMIT 1;
  IF v_id IS NOT NULL THEN
    SELECT * FROM transaksi WHERE id = v_id;
    SELECT * FROM detail_transaksi WHERE transaksi_id = v_id;
    COMMIT;
  ELSE
    
    SELECT waktu_tutup, terkunci INTO v_waktu_tutup, v_terkunci
      FROM shift WHERE id = p_shift_id FOR UPDATE;
    IF v_waktu_tutup IS NOT NULL OR v_terkunci = 1 THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Shift sudah ditutup atau terkunci';
    END IF;

    
    SELECT harga_jual, harga_beli, stok INTO v_harga_jual, v_harga_beli, v_stok
      FROM barang WHERE kode = p_kode_barang FOR UPDATE;
    IF v_harga_jual IS NULL THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Barang tidak ditemukan';
    END IF;
    IF v_stok < p_jumlah THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stok tidak mencukupi untuk transaksi ini';
    END IF;

    SET v_subtotal  = v_harga_jual * p_jumlah;
    SET v_diskon    = fn_hitung_diskon(v_subtotal);
    SET v_total     = v_subtotal - v_diskon;

    
    IF p_nominal_bayar < v_total THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Nominal pembayaran kurang dari total belanja';
    END IF;
    SET v_kembalian = p_nominal_bayar - v_total;

    
    SELECT COALESCE(MAX(CAST(SUBSTRING(no_transaksi, 14) AS UNSIGNED)), 0) + 1
      INTO v_urut
      FROM transaksi
      WHERE no_transaksi LIKE CONCAT('TRX-', DATE_FORMAT(p_waktu, '%Y%m%d'), '-%');
    SET v_no = CONCAT('TRX-', DATE_FORMAT(p_waktu, '%Y%m%d'), '-', LPAD(v_urut, 4, '0'));

    INSERT INTO transaksi
      (no_transaksi, kunci_idempoten, shift_id, waktu, subtotal, diskon, total,
       metode_bayar, nominal_bayar, kembalian, status)
    VALUES
      (v_no, p_kunci, p_shift_id, p_waktu, v_subtotal, v_diskon, v_total,
       'tunai', p_nominal_bayar, v_kembalian, 'lunas');

    SET v_id = LAST_INSERT_ID();

    INSERT INTO detail_transaksi (transaksi_id, kode_barang, jumlah, harga_satuan, harga_beli)
    VALUES (v_id, p_kode_barang, p_jumlah, v_harga_jual, v_harga_beli);

    COMMIT;
    SELECT * FROM transaksi WHERE id = v_id;
    SELECT * FROM detail_transaksi WHERE transaksi_id = v_id;
  END IF;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_tutup_shift` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_tutup_shift`(IN p_shift_id INT, IN p_uang_fisik DECIMAL(12,2), IN p_waktu_tutup DATETIME)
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
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
/*!50003 DROP PROCEDURE IF EXISTS `sp_verifikasi_penerimaan` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
DELIMITER ;;
CREATE DEFINER=`root`@`127.0.0.1` PROCEDURE `sp_verifikasi_penerimaan`(
  IN p_penerimaan_id INT UNSIGNED,
  IN p_pengguna_id   INT UNSIGNED,
  IN p_setuju        TINYINT
)
BEGIN
  DECLARE v_peran  VARCHAR(20);
  DECLARE v_status VARCHAR(20);
  DECLARE v_total_baik INT;

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  SELECT peran INTO v_peran FROM pengguna WHERE id = p_pengguna_id;
  IF v_peran IS NULL OR v_peran <> 'pemilik' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hanya pemilik yang boleh memverifikasi penerimaan';
  END IF;

  SELECT status_verifikasi INTO v_status FROM penerimaan WHERE id = p_penerimaan_id FOR UPDATE;
  IF v_status IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penerimaan tidak ditemukan';
  END IF;
  IF v_status <> 'menunggu' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Penerimaan sudah diverifikasi';
  END IF;

  IF p_setuju = 1 THEN
    UPDATE barang b
      JOIN detail_penerimaan d ON d.kode_barang = b.kode
       SET b.stok = b.stok + d.jumlah_baik
     WHERE d.penerimaan_id = p_penerimaan_id;

    SELECT COALESCE(SUM(jumlah_baik),0) INTO v_total_baik
      FROM detail_penerimaan WHERE penerimaan_id = p_penerimaan_id;

    UPDATE penerimaan
       SET status_verifikasi = 'disetujui',
           diverifikasi_oleh = p_pengguna_id
     WHERE id = p_penerimaan_id;

    INSERT INTO jejak_perubahan (pengguna_id, tabel, aksi, nilai_lama, nilai_baru, alasan)
    VALUES (p_pengguna_id, 'barang', 'PENERIMAAN', NULL,
            CONCAT('+', v_total_baik, ' unit baik dari penerimaan #', p_penerimaan_id),
            'Verifikasi penerimaan disetujui');
  ELSE
    UPDATE penerimaan
       SET status_verifikasi = 'ditolak',
           diverifikasi_oleh = p_pengguna_id
     WHERE id = p_penerimaan_id;
  END IF;

  COMMIT;
  SELECT * FROM penerimaan WHERE id = p_penerimaan_id;
END ;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-04  8:29:07
