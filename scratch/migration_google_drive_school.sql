-- ==============================================================================
-- Migrasi Konfigurasi Sentralisasi Google Drive Sekolah (MKDC)
-- Idempotent: Aman dieksekusi berulang kali pada lokal maupun production.
-- ==============================================================================

-- 1. Insert default setting google_drive_central_enabled (1 = Sentralisasi Aktif)
INSERT INTO `settings` (`key`, `value`)
SELECT 'google_drive_central_enabled', '1'
WHERE NOT EXISTS (
    SELECT 1 FROM `settings` WHERE `key` = 'google_drive_central_enabled'
);

-- 2. Insert default setting nama folder root utama
INSERT INTO `settings` (`key`, `value`)
SELECT 'google_drive_school_root_folder_name', 'Datacenter Jangan dihapus'
WHERE NOT EXISTS (
    SELECT 1 FROM `settings` WHERE `key` = 'google_drive_school_root_folder_name'
);

-- 3. Insert default setting email akun Google Drive sekolah
INSERT INTO `settings` (`key`, `value`)
SELECT 'google_drive_school_account_email', ''
WHERE NOT EXISTS (
    SELECT 1 FROM `settings` WHERE `key` = 'google_drive_school_account_email'
);

-- 4. Insert default setting refresh token akun Google Drive sekolah
INSERT INTO `settings` (`key`, `value`)
SELECT 'google_drive_school_refresh_token', ''
WHERE NOT EXISTS (
    SELECT 1 FROM `settings` WHERE `key` = 'google_drive_school_refresh_token'
);

-- 5. Insert default setting access token akun Google Drive sekolah
INSERT INTO `settings` (`key`, `value`)
SELECT 'google_drive_school_access_token', ''
WHERE NOT EXISTS (
    SELECT 1 FROM `settings` WHERE `key` = 'google_drive_school_access_token'
);

-- 6. Insert default setting token expires at akun Google Drive sekolah
INSERT INTO `settings` (`key`, `value`)
SELECT 'google_drive_school_token_expires_at', ''
WHERE NOT EXISTS (
    SELECT 1 FROM `settings` WHERE `key` = 'google_drive_school_token_expires_at'
);

-- 7. Insert default setting root folder ID akun Google Drive sekolah
INSERT INTO `settings` (`key`, `value`)
SELECT 'google_drive_school_root_folder_id', ''
WHERE NOT EXISTS (
    SELECT 1 FROM `settings` WHERE `key` = 'google_drive_school_root_folder_id'
);
