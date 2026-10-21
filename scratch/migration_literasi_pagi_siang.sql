-- ============================================================================
-- MIGRASI DATABASE: CEKLIS LITERASI PAGI & LITERASI SIANG, TARIF, DAN SLIP
-- Idempoten: Aman dijalankan berulang kali di lingkungan lokal dan production
-- ============================================================================

DROP PROCEDURE IF EXISTS tmp_add_column_if_not_exists;

DELIMITER //
CREATE PROCEDURE tmp_add_column_if_not_exists(
    IN tbl_name VARCHAR(64),
    IN col_name VARCHAR(64),
    IN col_definition VARCHAR(255)
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS 
        WHERE TABLE_SCHEMA = DATABASE() 
          AND TABLE_NAME = tbl_name 
          AND COLUMN_NAME = col_name
    ) THEN
        SET @sql_cmd = CONCAT('ALTER TABLE `', tbl_name, '` ADD COLUMN `', col_name, '` ', col_definition);
        PREPARE stmt FROM @sql_cmd;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END //
DELIMITER ;

-- 1. Tambah kolom di tabel gaji_ceklis_harian_kehadiran
CALL tmp_add_column_if_not_exists('gaji_ceklis_harian_kehadiran', 'hadir_literasi_pagi', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER `hadir_piket`');
CALL tmp_add_column_if_not_exists('gaji_ceklis_harian_kehadiran', 'hadir_literasi_siang', 'TINYINT(1) NOT NULL DEFAULT 0 AFTER `hadir_literasi_pagi`');

-- 2. Tambah kolom di tabel gaji_slip
CALL tmp_add_column_if_not_exists('gaji_slip', 'total_hari_literasi_pagi', 'INT(11) NOT NULL DEFAULT 0 AFTER `honor_piket`');
CALL tmp_add_column_if_not_exists('gaji_slip', 'rate_literasi_pagi', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `total_hari_literasi_pagi`');
CALL tmp_add_column_if_not_exists('gaji_slip', 'honor_literasi_pagi', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `rate_literasi_pagi`');
CALL tmp_add_column_if_not_exists('gaji_slip', 'total_hari_literasi_siang', 'INT(11) NOT NULL DEFAULT 0 AFTER `honor_literasi_pagi`');
CALL tmp_add_column_if_not_exists('gaji_slip', 'rate_literasi_siang', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `total_hari_literasi_siang`');
CALL tmp_add_column_if_not_exists('gaji_slip', 'honor_literasi_siang', 'DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `rate_literasi_siang`');

-- Bersihkan procedure temporary
DROP PROCEDURE IF EXISTS tmp_add_column_if_not_exists;

-- 3. Inisialisasi tarif default literasi pagi & siang di tabel gaji_pengaturan
INSERT INTO `gaji_pengaturan` (`key_name`, `value`, `keterangan`)
VALUES 
    ('rate_literasi_pagi_default', '7000', 'Tarif honor literasi pagi per sesi/kehadiran')
ON DUPLICATE KEY UPDATE `keterangan` = VALUES(`keterangan`);

INSERT INTO `gaji_pengaturan` (`key_name`, `value`, `keterangan`)
VALUES 
    ('rate_literasi_siang_default', '7000', 'Tarif honor literasi siang per sesi/kehadiran')
ON DUPLICATE KEY UPDATE `keterangan` = VALUES(`keterangan`);

-- 4. Sinkronisasi data historis (backward-compatibility)
-- Jika ada record ceklis lama yang sudah hadir_literasi=1 tapi pagi & siang masih 0, set ke pagi:
UPDATE `gaji_ceklis_harian_kehadiran`
SET `hadir_literasi_pagi` = 1
WHERE `hadir_literasi` = 1 
  AND `hadir_literasi_pagi` = 0 
  AND `hadir_literasi_siang` = 0;

-- Jika ada slip lama yang memiliki total_hari_literasi tapi pagi & siang masih 0:
UPDATE `gaji_slip` 
SET 
    `total_hari_literasi_pagi` = `total_hari_literasi`,
    `rate_literasi_pagi`        = `rate_literasi`,
    `honor_literasi_pagi`       = `honor_literasi`
WHERE `total_hari_literasi` > 0 
  AND `total_hari_literasi_pagi` = 0 
  AND `total_hari_literasi_siang` = 0;
