-- =============================================================================
-- MIGRASI IDEMPOTEN: PEMISAHAN MENU PENGGAJIAN & PENAMBAHAN FITUR PIKET
-- Tanggal: 2026-10-06
-- =============================================================================

-- 1. Tambah kolom hadir_piket di tabel ceklis harian kehadiran
SET @dbname = DATABASE();
SET @tablename = 'gaji_ceklis_harian_kehadiran';
SET @columnname = 'hadir_piket';
SET @preparedStatement = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (TABLE_SCHEMA = @dbname)
      AND (TABLE_NAME = @tablename)
      AND (COLUMN_NAME = @columnname)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename, ' ADD COLUMN ', @columnname, ' tinyint(1) NOT NULL DEFAULT 0 AFTER hadir_literasi')
));
PREPARE alterIfNotExists FROM @preparedStatement;
EXECUTE alterIfNotExists;
DEALLOCATE PREPARE alterIfNotExists;

-- 2. Tambah kolom piket pada tabel slip gaji (gaji_slip)
SET @tablename2 = 'gaji_slip';

-- 2a. total_hari_piket
SET @col_total_hari_piket = 'total_hari_piket';
SET @preparedStatement2a = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (TABLE_SCHEMA = @dbname)
      AND (TABLE_NAME = @tablename2)
      AND (COLUMN_NAME = @col_total_hari_piket)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename2, ' ADD COLUMN ', @col_total_hari_piket, ' int(11) NOT NULL DEFAULT 0 AFTER honor_transport')
));
PREPARE alterIfNotExists2a FROM @preparedStatement2a;
EXECUTE alterIfNotExists2a;
DEALLOCATE PREPARE alterIfNotExists2a;

-- 2b. rate_piket
SET @col_rate_piket = 'rate_piket';
SET @preparedStatement2b = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (TABLE_SCHEMA = @dbname)
      AND (TABLE_NAME = @tablename2)
      AND (COLUMN_NAME = @col_rate_piket)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename2, ' ADD COLUMN ', @col_rate_piket, ' decimal(15,2) NOT NULL DEFAULT 0.00 AFTER total_hari_piket')
));
PREPARE alterIfNotExists2b FROM @preparedStatement2b;
EXECUTE alterIfNotExists2b;
DEALLOCATE PREPARE alterIfNotExists2b;

-- 2c. honor_piket
SET @col_honor_piket = 'honor_piket';
SET @preparedStatement2c = (SELECT IF(
  (
    SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
    WHERE
      (TABLE_SCHEMA = @dbname)
      AND (TABLE_NAME = @tablename2)
      AND (COLUMN_NAME = @col_honor_piket)
  ) > 0,
  'SELECT 1',
  CONCAT('ALTER TABLE ', @tablename2, ' ADD COLUMN ', @col_honor_piket, ' decimal(15,2) NOT NULL DEFAULT 0.00 AFTER rate_piket')
));
PREPARE alterIfNotExists2c FROM @preparedStatement2c;
EXECUTE alterIfNotExists2c;
DEALLOCATE PREPARE alterIfNotExists2c;

-- 3. Pengaturan default tarif piket harian
INSERT INTO gaji_pengaturan (key_name, value, keterangan)
SELECT 'rate_piket_default', '7000', 'Tarif piket harian default (per hari)'
WHERE NOT EXISTS (
  SELECT 1 FROM gaji_pengaturan WHERE key_name = 'rate_piket_default'
);

-- 4. Permission menu baru: penggajian_transport_piket_literasi
INSERT INTO permissions (parent_id, level, title, code)
SELECT 152, 3, 'Transport, Piket & Literasi', 'penggajian_transport_piket_literasi'
WHERE NOT EXISTS (
  SELECT 1 FROM permissions WHERE code = 'penggajian_transport_piket_literasi'
);

-- 5. Hubungkan permission ke setiap role yang memiliki akses penggajian_ceklis
INSERT INTO role_permissions (role, permission)
SELECT DISTINCT rp.role, 'penggajian_transport_piket_literasi'
FROM role_permissions rp
WHERE rp.permission = 'penggajian_ceklis'
  AND NOT EXISTS (
    SELECT 1 FROM role_permissions rp2 
    WHERE rp2.role = rp.role AND rp2.permission = 'penggajian_transport_piket_literasi'
  );
