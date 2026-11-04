-- ============================================================================
-- SCRIPT UPDATE DATABASE PRODUCTION (SHARED HOSTING / phpMyAdmin)
-- Tanggal: 2026-10-21
-- Lingkup: 
--   1. Kolom rekening bank di tabel ptk & sinkronisasi data
--   2. Normalisasi penamaan bank ke standar perbankan nasional
--   3. Pemisahan literasi pagi & siang (ceklis, slip, tarif)
--   4. Sinkronisasi data historis literasi & total pengeluaran periode
-- ============================================================================

-- ----------------------------------------------------------------------------
-- BAGIAN 1: KOLOM REKENING PADA TABEL ptk (JIKA BELUM ADA)
-- ----------------------------------------------------------------------------
-- Catatan: Jika kolom sudah ada, phpMyAdmin akan mengabaikan/beri pesan 'Duplicate column'
-- MariaDB 10.2+ mendukung klausa IF NOT EXISTS:
ALTER TABLE `ptk` 
  ADD COLUMN IF NOT EXISTS `nama_bank` VARCHAR(50) DEFAULT NULL AFTER `status_keaktifan`,
  ADD COLUMN IF NOT EXISTS `nomor_rekening` VARCHAR(50) DEFAULT NULL AFTER `nama_bank`,
  ADD COLUMN IF NOT EXISTS `atas_nama` VARCHAR(100) DEFAULT NULL AFTER `nomor_rekening`;

-- Sinkronkan data rekening yang pernah tersimpan di gaji_ptk_setting ke ptk:
UPDATE `ptk` p
JOIN `gaji_ptk_setting` g ON g.id_ptk = p.id_ptk
SET 
  p.nama_bank = COALESCE(NULLIF(p.nama_bank, ''), NULLIF(g.nama_bank, '')),
  p.nomor_rekening = COALESCE(NULLIF(p.nomor_rekening, ''), NULLIF(g.nomor_rekening, '')),
  p.atas_nama = COALESCE(NULLIF(p.atas_nama, ''), NULLIF(g.atas_nama, ''))
WHERE (p.nama_bank IS NULL OR p.nama_bank = '')
   OR (p.nomor_rekening IS NULL OR p.nomor_rekening = '')
   OR (p.atas_nama IS NULL OR p.atas_nama = '');

-- ----------------------------------------------------------------------------
-- BAGIAN 2: NORMALISASI NAMA BANK SESUAI LIST PERBANKAN BARU
-- ----------------------------------------------------------------------------
UPDATE `ptk` 
SET `nama_bank` = 'BSI' 
WHERE `nama_bank` = 'Bank Syariah Indonesia (BSI)';

UPDATE `gaji_ptk_setting` 
SET `nama_bank` = 'BSI' 
WHERE `nama_bank` = 'Bank Syariah Indonesia (BSI)';

-- ----------------------------------------------------------------------------
-- BAGIAN 3: KOLOM CEKLIS LITERASI PAGI & SIANG PADA gaji_ceklis_harian_kehadiran
-- ----------------------------------------------------------------------------
ALTER TABLE `gaji_ceklis_harian_kehadiran` 
  ADD COLUMN IF NOT EXISTS `hadir_literasi_pagi` TINYINT(1) NOT NULL DEFAULT 0 AFTER `hadir_piket`,
  ADD COLUMN IF NOT EXISTS `hadir_literasi_siang` TINYINT(1) NOT NULL DEFAULT 0 AFTER `hadir_literasi_pagi`;

-- ----------------------------------------------------------------------------
-- BAGIAN 4: KOLOM RINCIAN LITERASI PAGI & SIANG PADA gaji_slip
-- ----------------------------------------------------------------------------
ALTER TABLE `gaji_slip` 
  ADD COLUMN IF NOT EXISTS `total_hari_literasi_pagi` INT(11) NOT NULL DEFAULT 0 AFTER `honor_piket`,
  ADD COLUMN IF NOT EXISTS `rate_literasi_pagi` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `total_hari_literasi_pagi`,
  ADD COLUMN IF NOT EXISTS `honor_literasi_pagi` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `rate_literasi_pagi`,
  ADD COLUMN IF NOT EXISTS `total_hari_literasi_siang` INT(11) NOT NULL DEFAULT 0 AFTER `honor_literasi_pagi`,
  ADD COLUMN IF NOT EXISTS `rate_literasi_siang` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `total_hari_literasi_siang`,
  ADD COLUMN IF NOT EXISTS `honor_literasi_siang` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `rate_literasi_siang`;

-- ----------------------------------------------------------------------------
-- BAGIAN 5: TARIF DEFAULT LITERASI PAGI & SIANG PADA gaji_pengaturan
-- ----------------------------------------------------------------------------
INSERT INTO `gaji_pengaturan` (`key_name`, `value`, `keterangan`)
VALUES 
  ('rate_literasi_pagi_default', '7000', 'Tarif honor literasi pagi per sesi/kehadiran'),
  ('rate_literasi_siang_default', '7000', 'Tarif honor literasi siang per sesi/kehadiran')
ON DUPLICATE KEY UPDATE `keterangan` = VALUES(`keterangan`);

-- ----------------------------------------------------------------------------
-- BAGIAN 6: MIGRASI DATA HISTORIS LITERASI (BACKWARD COMPATIBILITY)
-- ----------------------------------------------------------------------------
-- Migrasi kehadiran harian: jika sebelumnya ada hadir_literasi=1, arahkan ke literasi_pagi
UPDATE `gaji_ceklis_harian_kehadiran`
SET `hadir_literasi_pagi` = 1
WHERE `hadir_literasi` = 1 
  AND `hadir_literasi_pagi` = 0 
  AND `hadir_literasi_siang` = 0;

-- Migrasi slip: jika slip lama sudah ada hitungan literasi, arahkan ke literasi_pagi
UPDATE `gaji_slip` 
SET 
  `total_hari_literasi_pagi` = `total_hari_literasi`,
  `rate_literasi_pagi`        = `rate_literasi`,
  `honor_literasi_pagi`       = `honor_literasi`
WHERE `total_hari_literasi` > 0 
  AND `total_hari_literasi_pagi` = 0 
  AND `total_hari_literasi_siang` = 0;

-- ----------------------------------------------------------------------------
-- BAGIAN 7: SINKRONISASI TOTAL PENGELUARAN PERIODE PENGGAJIAN
-- ----------------------------------------------------------------------------
UPDATE `gaji_periode` p
SET p.total_pengeluaran = COALESCE(
  (SELECT SUM(s.gaji_bersih) FROM gaji_slip s WHERE s.id_periode = p.id_periode), 
  0
);

-- ----------------------------------------------------------------------------
-- BAGIAN 8: INISIALISASI CAPAIAN RAPOR PTS UNTUK NILAI SISWA YANG SUDAH TERISI
-- ----------------------------------------------------------------------------
-- Mengisi rapor_pts_capaian dengan narasi default capaian pembelajaran bagi siswa
-- aktif yang sudah memiliki nilai di nilai_siswa namun belum memiliki record capaian.
INSERT INTO `rapor_pts_capaian` (`id_pembelajaran`, `id_pembelajaran_mapel`, `id_siswa`, `capaian_kompetensi`, `created_at`, `updated_at`)
SELECT 
    pm.id_pembelajaran,
    ns.id_pembelajaran_mapel,
    ns.id_siswa,
    CASE 
        WHEN COALESCE(ns.nilai_rapor, ns.nilai_psts, ns.nilai_harian, 0) >= 85 THEN 
            CONCAT('Sangat baik dalam penguasaan seluruh materi pembelajaran ', m.nama_mapel, ' dan menunjukkan pemahaman konsep yang mendalam.')
        WHEN COALESCE(ns.nilai_rapor, ns.nilai_psts, ns.nilai_harian, 0) >= 75 THEN 
            CONCAT('Mampu memahami materi pembelajaran ', m.nama_mapel, ' dengan baik, perlu sedikit penguatan pada latihan terapan.')
        WHEN COALESCE(ns.nilai_rapor, ns.nilai_psts, ns.nilai_harian, 0) >= 65 THEN 
            CONCAT('Cukup menguasai materi pokok pembelajaran ', m.nama_mapel, ', disarankan meningkatkan frekuensi latihan mandiri.')
        ELSE 
            CONCAT('Perlu bimbingan dan pendampingan berkelanjutan dalam menguasai konsep dasar materi ', m.nama_mapel, '.')
    END AS capaian_kompetensi,
    NOW(),
    NOW()
FROM `nilai_siswa` ns
JOIN `pembelajaran_mapel` pm ON pm.id_pembelajaran_mapel = ns.id_pembelajaran_mapel
JOIN `mapel` m ON m.id_mapel = pm.id_mapel
JOIN `pembelajaran` p ON p.id_pembelajaran = pm.id_pembelajaran
JOIN `pembelajaran_tahun_pelajaran` tp ON tp.id_tahun_pelajaran = p.id_tahun_pelajaran
JOIN `siswa` s ON s.id_siswa = ns.id_siswa
LEFT JOIN `kelas_jauh_siswa` kjs ON kjs.id_siswa = ns.id_siswa
LEFT JOIN `rapor_pts_capaian` rpc ON rpc.id_pembelajaran_mapel = ns.id_pembelajaran_mapel AND rpc.id_siswa = ns.id_siswa
WHERE tp.status = 'Aktif'
  AND s.status_keaktifan = 'Aktif'
  AND kjs.id_siswa IS NULL
  AND (ns.nilai_harian IS NOT NULL OR ns.nilai_psts IS NOT NULL OR ns.nilai_rapor IS NOT NULL)
  AND rpc.id_rapor_capaian IS NULL;

-- ----------------------------------------------------------------------------
-- BAGIAN 9: PENGATURAN CEKLIS MAPEL RAPOR TENGAH SEMESTER (PTS)
-- ----------------------------------------------------------------------------
-- Kolom flag cetak_rapor_pts di master mapel & pembelajaran_mapel per rombel:
ALTER TABLE `mapel` 
  ADD COLUMN IF NOT EXISTS `cetak_rapor_pts` TINYINT(1) NOT NULL DEFAULT 1 AFTER `status`;

ALTER TABLE `pembelajaran_mapel` 
  ADD COLUMN IF NOT EXISTS `cetak_rapor_pts` TINYINT(1) NOT NULL DEFAULT 1 AFTER `id_ptk`;

-- Nonaktifkan pencetakan rapor PTS untuk Mapel Kepesantrenan / Diniyah secara default:
UPDATE `mapel` 
SET `cetak_rapor_pts` = 0 
WHERE `nama_mapel` LIKE '%Kepesantrenan%' 
   OR `nama_mapel` LIKE '%Diniyah%';

-- Sinkronkan setelan awal ke tabel pembelajaran_mapel seluruh rombel:
UPDATE `pembelajaran_mapel` pm
JOIN `mapel` m ON m.id_mapel = pm.id_mapel
SET pm.cetak_rapor_pts = m.cetak_rapor_pts;

-- ----------------------------------------------------------------------------
-- BAGIAN 10: PERBAIKAN KOLOM NILAI EKSTRAKURIKULER SISWA
-- ----------------------------------------------------------------------------
-- Perlebar kolom nilai agar predikat panjang (Sangat Baik) tidak terpotong (Sanga):
ALTER TABLE `ekstrakurikuler_siswa` 
  MODIFY COLUMN `nilai` VARCHAR(50) NULL;

UPDATE `ekstrakurikuler_siswa` 
SET `nilai` = 'Sangat Baik' 
WHERE `nilai` = 'Sanga';

-- ----------------------------------------------------------------------------
-- BAGIAN 11: PENGATURAN TANDA TANGAN & STEMPEL DIGITAL RAPOR PTS
-- ----------------------------------------------------------------------------
-- Kolom sakelar cetak tanda tangan digital dan stempel pada pengaturan rapor PTS:
ALTER TABLE `rapor_pts_setting` 
  ADD COLUMN IF NOT EXISTS `pakai_ttd` TINYINT(1) NOT NULL DEFAULT 1 AFTER `tanggal_rapor`,
  ADD COLUMN IF NOT EXISTS `pakai_stempel` TINYINT(1) NOT NULL DEFAULT 1 AFTER `pakai_ttd`;

-- Kolom file tanda tangan digital pada PTK (Kepala Sekolah & Guru / Wali Kelas):
ALTER TABLE `ptk` 
  ADD COLUMN IF NOT EXISTS `ttd_digital` VARCHAR(255) NULL AFTER `foto`;

-- Kolom file stempel resmi pada profil lembaga:
ALTER TABLE `lembaga` 
  ADD COLUMN IF NOT EXISTS `stempel` VARCHAR(255) NULL AFTER `logo`;

-- Inisialisasi pengaturan default global (id_pembelajaran = 0) jika belum ada:
INSERT INTO `rapor_pts_setting` (`id_pembelajaran`, `tempat_terbit`, `tanggal_rapor`, `pakai_ttd`, `pakai_stempel`, `created_at`, `updated_at`)
SELECT 0, 'Ciamis', CURDATE(), 1, 1, NOW(), NOW()
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `rapor_pts_setting` WHERE `id_pembelajaran` = 0);

-- =========================================================================
-- BAGIAN 12: PRESENSI PIKET, LITERASI DHUHA & LITERASI DZUHUR
-- Menambahkan kolom status dan keterangan kegiatan pada tabel gaji_ceklis_harian_kehadiran
-- Serta mendaftarkan permissions dan role_permissions untuk ketiga menu presensi kegiatan.
-- =========================================================================

ALTER TABLE `gaji_ceklis_harian_kehadiran`
  ADD COLUMN IF NOT EXISTS `status_piket` VARCHAR(20) NULL DEFAULT NULL AFTER `hadir_piket`,
  ADD COLUMN IF NOT EXISTS `keterangan_piket` VARCHAR(255) NULL DEFAULT NULL AFTER `status_piket`,
  ADD COLUMN IF NOT EXISTS `status_literasi_pagi` VARCHAR(20) NULL DEFAULT NULL AFTER `hadir_literasi_pagi`,
  ADD COLUMN IF NOT EXISTS `keterangan_literasi_pagi` VARCHAR(255) NULL DEFAULT NULL AFTER `status_literasi_pagi`,
  ADD COLUMN IF NOT EXISTS `status_literasi_siang` VARCHAR(20) NULL DEFAULT NULL AFTER `hadir_literasi_siang`,
  ADD COLUMN IF NOT EXISTS `keterangan_literasi_siang` VARCHAR(255) NULL DEFAULT NULL AFTER `status_literasi_siang`;

INSERT INTO `permissions` (`parent_id`, `level`, `title`, `code`)
SELECT 146, 2, 'Akses Presensi Piket', 'presensi_piket'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `code` = 'presensi_piket');

INSERT INTO `permissions` (`parent_id`, `level`, `title`, `code`)
SELECT 146, 2, 'Akses Presensi Literasi Dhuha', 'presensi_literasi_dhuha'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `code` = 'presensi_literasi_dhuha');

INSERT INTO `permissions` (`parent_id`, `level`, `title`, `code`)
SELECT 146, 2, 'Akses Presensi Literasi Dzuhur', 'presensi_literasi_dzuhur'
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM `permissions` WHERE `code` = 'presensi_literasi_dzuhur');

INSERT INTO `role_permissions` (`role`, `permission`)
SELECT r.id, 'presensi_piket'
FROM `roles` r
WHERE r.id IN (1, 2, 3, 5, 6, 7, 8, 9, 10)
  AND NOT EXISTS (SELECT 1 FROM `role_permissions` WHERE `role` = r.id AND `permission` = 'presensi_piket');

INSERT INTO `role_permissions` (`role`, `permission`)
SELECT r.id, 'presensi_literasi_dhuha'
FROM `roles` r
WHERE r.id IN (1, 2, 3, 5, 6, 7, 8, 9, 10)
  AND NOT EXISTS (SELECT 1 FROM `role_permissions` WHERE `role` = r.id AND `permission` = 'presensi_literasi_dhuha');

INSERT INTO `role_permissions` (`role`, `permission`)
SELECT r.id, 'presensi_literasi_dzuhur'
FROM `roles` r
WHERE r.id IN (1, 2, 3, 5, 6, 7, 8, 9, 10)
  AND NOT EXISTS (SELECT 1 FROM `role_permissions` WHERE `role` = r.id AND `permission` = 'presensi_literasi_dzuhur');





