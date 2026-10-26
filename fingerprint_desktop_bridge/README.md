# MKDC Fingerprint Bridge Desktop App

Aplikasi Desktop Windows native (C# .NET WinForms) untuk menghubungkan mesin absensi sidik jari (Fingerspot / Revo / EasyLink Series) ke Server API Presensi MKDC via **FService WebService**.

---

## 📌 Fitur Utama

1. **Sinkronisasi Log Presensi ke API MKDC**:
   - Menarik data scanlog absensi dari endpoint FService (`POST /scanlog/all/paging` atau `POST /scanlog/new`).
   - Meneruskan data log dalam batch/chunk ke API MKDC (`POST /api/presensi/sync`).
   - Dilengkapi penjadwal **Auto-Sync** berkala (interval dapat diatur: 1 - 120 menit).
   - Console monitor real-time dengan status detail (`inserted`, `overwrite`, `ignored`).

2. **Manajemen Pengguna Mesin**:
   - Membaca daftar pengguna langsung dari mesin melalui endpoint FService (`POST /user/all/paging` dengan pagination limit 1 per request sesuai spesifikasi SDK agar tidak terputus).
   - Pencarian cepat pengguna berdasarkan PIN (NIPD/NIY) atau Nama.
   - Mengedit data pengguna (Nama maks 15 karakter, Hak Akses / Privilege Administrator atau User biasa, Password, dan Kartu RFID) dan mengunggahnya langsung ke mesin (`POST /user/set`).

3. **Kebijakan Keamanan (Strict No-Delete Policy)**:
   - Sesuai instruksi dan SOP keamanan data, **aplikasi bridge desktop ini TIDAK MEMILIKI fitur hapus log maupun hapus pengguna**.
   - Penghapusan log dan pengguna dinonaktifkan secara permanen pada level kode aplikasi dan hanya dapat dilakukan secara manual langsung melalui antarmuka layar mesin fisik.

4. **Integrasi System Tray**:
   - Dapat diminimize ke System Tray di pojok kanan bawah taskbar Windows.
   - Sinkronisasi otomatis tetap berjalan di latar belakang tanpa mengganggu aktivitas pengguna.
   - Dilengkapi menu klik kanan dan notifikasi balloon saat sinkronisasi selesai.

---

## 🛠️ Persyaratan Sistem

- **Sistem Operasi**: Windows 7 / 8 / 10 / 11 (32-bit atau 64-bit).
- **Runtime**: Microsoft .NET Framework 4.0 atau lebih tinggi (sudah terpasang secara bawaan di Windows 10 & 11).
- **Service Pendukung**: **FService.exe** (EasyLink SDK Service) aktif berjalan pada PC lokal (port default `8081`).

---

## 🚀 Cara Menjalankan Aplikasi

1. Pastikan **FService** EasyLink SDK sedang aktif berjalan di komputer (port 8081).
2. Jalankan `start.bat` atau langsung buka file `MKDC_Fingerprint_Bridge.exe`.
3. Buka tab **Pengaturan & Koneksi API** untuk menyesuaikan:
   - IP FService (default: `127.0.0.1` atau IP komputer FService).
   - Port FService (default: `8081`).
   - Serial Number Mesin (contoh: `616202024171114`).
   - Environment API MKDC (`Production` atau `Development`).
4. Klik tombol **Uji Koneksi FService** dan **Uji Koneksi Server MKDC** untuk memastikan konektivitas.
5. Pada tab **Log & Sinkronisasi**, klik **Tarik Log & Kirim ke MKDC** untuk sinkronisasi manual, atau aktifkan centang **Auto-Sync** untuk berjalan otomatis.

---

## ⚙️ Kompilasi Ulang & Pembuatan Setup Installer

1. **Kompilasi Aplikasi Desktop**:
   - Jalankan `build.bat` untuk mengompilasi `FingerprintBridgeApp.cs` menjadi `MKDC_Fingerprint_Bridge.exe`.

2. **Membangun Installer Mandiri (SFX Setup)**:
   - Jalankan `build_setup.bat` (atau `php generate_sfx_installer.php`).
   - Berkas setup mandiri `MKDC_Fingerprint_Bridge_Setup.exe` akan dibuat otomatis dan disalin ke:
     `assets/downloads/MKDC_Fingerprint_Bridge_Setup.exe`.
   - Menu download otomatis tersedia di **Sidebar Web MKDC** (khusus akun Administrator).
