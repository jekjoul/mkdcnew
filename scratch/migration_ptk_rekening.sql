-- =========================================================================
-- Migration: Penambahan Kolom Rekening Bank pada Tabel ptk & Sinkronisasi
-- File: scratch/migration_ptk_rekening.sql
-- Aman dijalankan berulang kali (idempotent) di server lokal maupun production
-- =========================================================================

SET @dbname = DATABASE();

-- 1. Tambah kolom nama_bank jika belum ada
SET @col_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = @dbname 
      AND TABLE_NAME = 'ptk' 
      AND COLUMN_NAME = 'nama_bank'
);
SET @sql_cmd = IF(@col_exists = 0, 
    'ALTER TABLE `ptk` ADD COLUMN `nama_bank` VARCHAR(50) DEFAULT NULL AFTER `status_keaktifan`', 
    'SELECT "Kolom nama_bank sudah ada di tabel ptk" AS info'
);
PREPARE stmt FROM @sql_cmd;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 2. Tambah kolom nomor_rekening jika belum ada
SET @col_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = @dbname 
      AND TABLE_NAME = 'ptk' 
      AND COLUMN_NAME = 'nomor_rekening'
);
SET @sql_cmd = IF(@col_exists = 0, 
    'ALTER TABLE `ptk` ADD COLUMN `nomor_rekening` VARCHAR(50) DEFAULT NULL AFTER `nama_bank`', 
    'SELECT "Kolom nomor_rekening sudah ada di tabel ptk" AS info'
);
PREPARE stmt FROM @sql_cmd;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 3. Tambah kolom atas_nama jika belum ada
SET @col_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.COLUMNS 
    WHERE TABLE_SCHEMA = @dbname 
      AND TABLE_NAME = 'ptk' 
      AND COLUMN_NAME = 'atas_nama'
);
SET @sql_cmd = IF(@col_exists = 0, 
    'ALTER TABLE `ptk` ADD COLUMN `atas_nama` VARCHAR(100) DEFAULT NULL AFTER `nomor_rekening`', 
    'SELECT "Kolom atas_nama sudah ada di tabel ptk" AS info'
);
PREPARE stmt FROM @sql_cmd;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- 4. Sinkronisasi data rekening yang sudah ada di tabel gaji_ptk_setting ke tabel ptk jika ada
SET @gaji_table_exists = (
    SELECT COUNT(*) 
    FROM INFORMATION_SCHEMA.TABLES 
    WHERE TABLE_SCHEMA = @dbname 
      AND TABLE_NAME = 'gaji_ptk_setting'
);
SET @sql_sync = IF(@gaji_table_exists > 0,
    'UPDATE `ptk` p JOIN `gaji_ptk_setting` g ON g.id_ptk = p.id_ptk SET p.nama_bank = COALESCE(NULLIF(p.nama_bank, ""), NULLIF(g.nama_bank, "")), p.nomor_rekening = COALESCE(NULLIF(p.nomor_rekening, ""), NULLIF(g.nomor_rekening, "")), p.atas_nama = COALESCE(NULLIF(p.atas_nama, ""), NULLIF(g.atas_nama, "")) WHERE (p.nama_bank IS NULL OR p.nama_bank = "") OR (p.nomor_rekening IS NULL OR p.nomor_rekening = "") OR (p.atas_nama IS NULL OR p.atas_nama = "")',
    'SELECT "Tabel gaji_ptk_setting tidak ditemukan, lewati sinkronisasi" AS info'
);
PREPARE stmt_sync FROM @sql_sync;
EXECUTE stmt_sync;
DEALLOCATE PREPARE stmt_sync;
