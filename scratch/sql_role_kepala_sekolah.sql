-- Role Kepala Sekolah untuk aplikasi MKDC
-- Aman dijalankan ulang: tidak menggandakan role, permission, atau relasi.
-- Belum memberi role ini akses ke user tertentu.
-- Jalankan setelah backup database production.

START TRANSACTION;

-- 1. Buat role jika belum ada.
INSERT INTO roles (title)
SELECT 'Kepala Sekolah'
WHERE NOT EXISTS (
    SELECT 1 FROM roles WHERE title = 'Kepala Sekolah'
);

SET @role_kepala_sekolah = (
    SELECT id FROM roles
    WHERE title = 'Kepala Sekolah'
    ORDER BY id ASC
    LIMIT 1
);

-- 2. Permission khusus modul Kepala Sekolah.
INSERT INTO permissions (title, code)
SELECT 'Menu Kepala Sekolah', 'menu_kepala_sekolah'
WHERE NOT EXISTS (
    SELECT 1 FROM permissions WHERE code = 'menu_kepala_sekolah'
);

INSERT INTO permissions (title, code)
SELECT 'Kontroling Guru', 'kepala_sekolah_kontrol_guru'
WHERE NOT EXISTS (
    SELECT 1 FROM permissions WHERE code = 'kepala_sekolah_kontrol_guru'
);

INSERT INTO permissions (title, code)
SELECT 'Kontroling Siswa', 'kepala_sekolah_kontrol_siswa'
WHERE NOT EXISTS (
    SELECT 1 FROM permissions WHERE code = 'kepala_sekolah_kontrol_siswa'
);

INSERT INTO permissions (title, code)
SELECT 'Grafik & Statistik', 'kepala_sekolah_grafik'
WHERE NOT EXISTS (
    SELECT 1 FROM permissions WHERE code = 'kepala_sekolah_grafik'
);

-- Permission detail. Dipakai saat fitur dashboard mulai dibuat.
INSERT INTO permissions (title, code)
SELECT 'Kelengkapan Berkas Pembelajaran Guru', 'kepala_sekolah_guru_pembelajaran'
WHERE NOT EXISTS (
    SELECT 1 FROM permissions WHERE code = 'kepala_sekolah_guru_pembelajaran'
);

INSERT INTO permissions (title, code)
SELECT 'Pemenuhan Berkas Kepanitiaan Guru', 'kepala_sekolah_guru_kepanitiaan'
WHERE NOT EXISTS (
    SELECT 1 FROM permissions WHERE code = 'kepala_sekolah_guru_kepanitiaan'
);

INSERT INTO permissions (title, code)
SELECT 'Kelengkapan Profil Guru', 'kepala_sekolah_guru_profil'
WHERE NOT EXISTS (
    SELECT 1 FROM permissions WHERE code = 'kepala_sekolah_guru_profil'
);

INSERT INTO permissions (title, code)
SELECT 'Grafik Kehadiran Siswa', 'kepala_sekolah_siswa_kehadiran'
WHERE NOT EXISTS (
    SELECT 1 FROM permissions WHERE code = 'kepala_sekolah_siswa_kehadiran'
);

INSERT INTO permissions (title, code)
SELECT 'Data Kenakalan Siswa', 'kepala_sekolah_siswa_kedisiplinan'
WHERE NOT EXISTS (
    SELECT 1 FROM permissions WHERE code = 'kepala_sekolah_siswa_kedisiplinan'
);

INSERT INTO permissions (title, code)
SELECT 'Grafik Tren Nilai Siswa', 'kepala_sekolah_siswa_nilai'
WHERE NOT EXISTS (
    SELECT 1 FROM permissions WHERE code = 'kepala_sekolah_siswa_nilai'
);

INSERT INTO permissions (title, code)
SELECT 'Kelengkapan Berkas Siswa', 'kepala_sekolah_siswa_dokumen'
WHERE NOT EXISTS (
    SELECT 1 FROM permissions WHERE code = 'kepala_sekolah_siswa_dokumen'
);

-- 3. Beri semua permission khusus kepada role baru.
INSERT INTO role_permissions (role, permission)
SELECT @role_kepala_sekolah, p.code
FROM permissions p
WHERE p.code IN (
    'menu_kepala_sekolah',
    'kepala_sekolah_kontrol_guru',
    'kepala_sekolah_kontrol_siswa',
    'kepala_sekolah_grafik',
    'kepala_sekolah_guru_pembelajaran',
    'kepala_sekolah_guru_kepanitiaan',
    'kepala_sekolah_guru_profil',
    'kepala_sekolah_siswa_kehadiran',
    'kepala_sekolah_siswa_kedisiplinan',
    'kepala_sekolah_siswa_nilai',
    'kepala_sekolah_siswa_dokumen'
)
AND NOT EXISTS (
    SELECT 1
    FROM role_permissions rp
    WHERE rp.role = @role_kepala_sekolah
      AND rp.permission = p.code
);

-- 4. Hubungkan juga ke Role Admin (ID: 1) agar Administrator dapat memantau
INSERT INTO role_permissions (role, permission)
SELECT 1, p.code
FROM permissions p
WHERE p.code IN (
    'menu_kepala_sekolah',
    'kepala_sekolah_kontrol_guru',
    'kepala_sekolah_kontrol_siswa',
    'kepala_sekolah_grafik',
    'kepala_sekolah_guru_pembelajaran',
    'kepala_sekolah_guru_kepanitiaan',
    'kepala_sekolah_guru_profil',
    'kepala_sekolah_siswa_kehadiran',
    'kepala_sekolah_siswa_kedisiplinan',
    'kepala_sekolah_siswa_nilai',
    'kepala_sekolah_siswa_dokumen'
)
AND NOT EXISTS (
    SELECT 1 FROM role_permissions rp
    WHERE rp.role = 1 AND rp.permission = p.code
);

-- 5. Bersihkan orphan permission pada Role Kepala Sekolah jika ada mapping salah warisan lama
DELETE FROM role_permissions
WHERE role = @role_kepala_sekolah
  AND permission NOT IN (
    'menu_kepala_sekolah',
    'kepala_sekolah_kontrol_guru',
    'kepala_sekolah_kontrol_siswa',
    'kepala_sekolah_grafik',
    'kepala_sekolah_guru_pembelajaran',
    'kepala_sekolah_guru_kepanitiaan',
    'kepala_sekolah_guru_profil',
    'kepala_sekolah_siswa_kehadiran',
    'kepala_sekolah_siswa_kedisiplinan',
    'kepala_sekolah_siswa_nilai',
    'kepala_sekolah_siswa_dokumen'
  );

COMMIT;

-- Verifikasi setelah eksekusi:
-- SELECT id, title FROM roles WHERE title = 'Kepala Sekolah';
-- SELECT rp.role, r.title, rp.permission
-- FROM role_permissions rp
-- JOIN roles r ON r.id = rp.role
-- WHERE r.title = 'Kepala Sekolah'
-- ORDER BY rp.permission;
