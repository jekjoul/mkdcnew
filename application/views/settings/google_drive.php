<?php
defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <div class="row gy-4">
        
        <!-- Sidebar Menu Pengaturan -->
        <div class="col-lg-3">
            <?php include 'sidebar.php'; ?>
        </div>
        
        <!-- Form Pengaturan Google Drive Sekolah -->
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm radius-12">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3 bg-primary-600 radius-top-12 py-3 px-4">
                    <h6 class="text-light mb-0 d-flex align-items-center gap-2">
                        <iconify-icon icon="logos:google-drive" class="text-2xl"></iconify-icon>
                        Pengaturan Google Drive Terpusat Sekolah
                    </h6>
                    <?php if (!empty($school_status['connected'])): ?>
                        <span class="badge bg-success-600 text-white px-3 py-2 radius-6 font-semibold d-inline-flex align-items-center gap-1 shadow-xs">
                            <iconify-icon icon="solar:check-circle-bold" class="text-base"></iconify-icon> Terhubung ke Drive Sekolah
                        </span>
                    <?php else: ?>
                        <span class="badge bg-danger-600 text-white px-3 py-2 radius-6 font-semibold d-inline-flex align-items-center gap-1 shadow-xs">
                            <iconify-icon icon="solar:danger-triangle-bold" class="text-base"></iconify-icon> Belum Terhubung
                        </span>
                    <?php endif; ?>
                </div>
                
                <div class="card-body p-4">

                    <!-- Kartu Status Koneksi Terpusat -->
                    <div class="card border <?php echo !empty($school_status['connected']) ? 'border-success-200 bg-success-50' : 'border-danger-200 bg-danger-50'; ?> mb-4 radius-10 shadow-none">
                        <div class="card-body p-4">
                            <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 pb-3 mb-3 border-bottom <?php echo !empty($school_status['connected']) ? 'border-success-200' : 'border-danger-200'; ?>">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="w-48-px h-48-px radius-8 d-flex justify-content-center align-items-center flex-shrink-0 <?php echo !empty($school_status['connected']) ? 'bg-success-600 text-white' : 'bg-danger-600 text-white'; ?>">
                                        <iconify-icon icon="<?php echo !empty($school_status['connected']) ? 'solar:cloud-check-bold' : 'solar:cloud-cross-bold'; ?>" class="text-2xl"></iconify-icon>
                                    </div>
                                    <div>
                                        <h5 class="mb-1 font-bold <?php echo !empty($school_status['connected']) ? 'text-success-900' : 'text-danger-900'; ?>">
                                            <?php echo !empty($school_status['connected']) ? 'Google Drive Sekolah Berhasil Terhubung' : 'Google Drive Sekolah Belum Terhubung'; ?>
                                        </h5>
                                        <p class="mb-0 text-xs <?php echo !empty($school_status['connected']) ? 'text-success-800' : 'text-danger-800'; ?>">
                                            <?php echo html_escape($school_status['message'] ?? $school_status['description'] ?? ''); ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="text-md-end">
                                    <span class="badge <?php echo $school_status['badge_class'] ?? 'bg-secondary'; ?> text-white px-3 py-2 radius-6 font-bold text-xs">
                                        Status: <?php echo $school_status['badge_text'] ?? '-'; ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Detail Rincian Akun & Token -->
                            <div class="row g-3 text-xs mb-3">
                                <div class="col-md-6">
                                    <div class="p-3 bg-white radius-8 border">
                                        <div class="text-secondary mb-1 fw-semibold">Akun Google Sekolah:</div>
                                        <div class="fw-bold text-dark text-sm">
                                            <?php if (!empty($school_status['email'])): ?>
                                                <iconify-icon icon="logos:google-icon" class="align-middle me-1"></iconify-icon>
                                                <code><?php echo html_escape($school_status['email']); ?></code>
                                            <?php else: ?>
                                                <span class="text-danger">Belum ada akun yang terhubung</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 bg-white radius-8 border">
                                        <div class="text-secondary mb-1 fw-semibold">Folder Induk Sentral:</div>
                                        <div class="fw-bold text-dark text-sm">
                                            📁 <strong><?php echo html_escape($root_folder_name ?: 'Datacenter Jangan dihapus'); ?></strong>
                                            <?php if (!empty($root_folder_id)): ?>
                                                <span class="text-xs text-muted font-monospace">(ID: <?php echo html_escape($root_folder_id); ?>)</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 bg-white radius-8 border">
                                        <div class="text-secondary mb-1 fw-semibold">Otorisasi Offline (Refresh Token):</div>
                                        <div>
                                            <?php if (!empty($school_status['has_refresh_token'])): ?>
                                                <span class="badge bg-success-100 text-success-800 font-semibold px-2 py-1 radius-4">
                                                    <iconify-icon icon="solar:check-circle-bold" class="align-middle"></iconify-icon> Tersimpan (Otomatis Diperbarui)
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-danger-100 text-danger-800 font-semibold px-2 py-1 radius-4">
                                                    <iconify-icon icon="solar:close-circle-bold" class="align-middle"></iconify-icon> Kosong
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="p-3 bg-white radius-8 border">
                                        <div class="text-secondary mb-1 fw-semibold">Masa Berlaku Access Token:</div>
                                        <div>
                                            <?php if (!empty($school_status['access_token_valid'])): ?>
                                                <span class="badge bg-success-100 text-success-800 font-semibold px-2 py-1 radius-4">
                                                    <iconify-icon icon="solar:hourglass-bold" class="align-middle"></iconify-icon> Aktif (Sisa <?php echo $school_status['token_remaining_seconds'] ?? 0; ?> detik)
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-warning-100 text-warning-800 font-semibold px-2 py-1 radius-4">
                                                    <iconify-icon icon="solar:clock-circle-bold" class="align-middle"></iconify-icon> Akan diperbarui otomatis saat unggah
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tombol Aksi Hubungkan / Uji Koneksi -->
                            <div class="d-flex flex-wrap gap-2 pt-2">
                                <a href="<?php echo site_url('settings/google_drive_connect'); ?>" class="btn btn-primary btn-sm radius-6 px-3 py-2 font-semibold d-inline-flex align-items-center gap-2 shadow-xs" title="Hubungkan menggunakan Redirect URI https://datacenter.miftahulkhoer.org">
                                    <iconify-icon icon="logos:google-icon" class="text-base"></iconify-icon>
                                    <?php echo !empty($school_status['connected']) ? 'Hubungkan Ulang (https://datacenter.miftahulkhoer.org)' : 'Hubungkan via https://datacenter.miftahulkhoer.org'; ?>
                                </a>

                                <a href="<?php echo site_url('settings/google_drive_connect?mode=production'); ?>" class="btn btn-outline-primary btn-sm radius-6 px-3 py-2" title="Gunakan jika di Google Console didaftarkan https://datacenter.miftahulkhoer.org/login/google_callback">
                                    <iconify-icon icon="solar:global-bold" class="align-middle me-1"></iconify-icon>
                                    Hubungkan via .../login/google_callback
                                </a>

                                <a href="<?php echo site_url('settings/google_drive_connect?mode=localhost'); ?>" class="btn btn-outline-secondary btn-sm radius-6 px-3 py-2" title="Gunakan jika di Google Console didaftarkan http://localhost">
                                    <iconify-icon icon="solar:laptop-bold" class="align-middle me-1"></iconify-icon>
                                    Hubungkan via http://localhost
                                </a>

                                <?php if (!empty($school_status['connected'])): ?>
                                    <a href="<?php echo site_url('settings/google_drive_test_connection'); ?>" class="btn btn-outline-info btn-sm radius-6 px-3 py-2 font-semibold" title="Kirim panggilan live ke Google Drive API untuk menguji token dan kuota">
                                        <iconify-icon icon="solar:radar-bold" class="align-middle me-1"></iconify-icon>
                                        Uji Koneksi Live Google Drive
                                    </a>
                                    <a href="<?php echo site_url('settings/google_drive_test_folder'); ?>" class="btn btn-outline-success btn-sm radius-6 px-3 py-2 font-semibold" onclick="return confirm('Verifikasi dan buat struktur folder Datacenter di Google Drive sekarang?')">
                                        <iconify-icon icon="solar:refresh-circle-linear" class="align-middle me-1"></iconify-icon>
                                        Verifikasi Struktur Folder
                                    </a>
                                    <a href="<?php echo site_url('settings/google_drive_disconnect'); ?>" class="btn btn-outline-danger btn-sm radius-6 px-3 py-2 font-semibold ms-auto" onclick="return confirm('Yakin ingin memutuskan koneksi akun Google Drive sekolah? Sentralisasi berkas baru akan dinonaktifkan sementara.')">
                                        <iconify-icon icon="solar:trash-bin-trash-bold" class="align-middle me-1"></iconify-icon>
                                        Putuskan Koneksi
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Panel Opsi Penukaran Kode Manual (Sangat Membantu Jika Muncul Masalah Redirect) -->
                    <div class="card border border-info-200 bg-info-50 radius-10 mb-4 shadow-none">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <iconify-icon icon="solar:magic-stick-3-bold" class="text-xl text-info-600"></iconify-icon>
                                <h6 class="mb-0 font-bold text-dark">Solusi Praktis: Tukarkan Kode / Tempel URL Callback dari Google</h6>
                            </div>
                            <p class="text-xs text-secondary-light mb-3">
                                Jika setelah verifikasi akun Google Anda diarahkan ke halaman utama MKDC (<code>https://datacenter.miftahulkhoer.org/?code=4/0A...</code>) atau halaman lain, cukup <strong>salin seluruh alamat URL dari address bar browser</strong> dan tempelkan di bawah ini:
                            </p>
                            <?php echo form_open('settings/google_drive_exchange_code', ['method' => 'post', 'class' => 'd-flex flex-column flex-sm-row gap-2']); ?>
                                <input type="text" name="auth_code_or_url" class="form-control form-control-sm font-monospace text-xs" placeholder="Tempel URL lengkap (https://datacenter.miftahulkhoer.org/?code=...) atau kodenya di sini..." required />
                                <button type="submit" class="btn btn-info btn-sm text-white text-nowrap px-3 radius-6 font-semibold">
                                    <iconify-icon icon="solar:check-read-linear" class="align-middle me-1"></iconify-icon>
                                    Tukarkan Kode & Hubungkan
                                </button>
                            <?php echo form_close(); ?>
                        </div>
                    </div>

                    <?php echo form_open('settings/google_drive_update', ['class' => 'form-validate', 'autocomplete' => 'off', 'method' => 'post']); ?>

                    <!-- Konfigurasi Penyimpanan Sentral -->
                    <div class="mb-4">
                        <h6 class="text-primary-600 mb-2">
                            <iconify-icon icon="solar:folder-with-files-bold" class="align-middle me-1"></iconify-icon>
                            Struktur Penyimpanan & Folder Terpusat
                        </h6>
                        <hr class="mt-1 mb-3">

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold text-secondary-light">Aktifkan Sentralisasi Google Drive</label>
                                <div class="form-check form-switch mt-2">
                                    <input class="form-check-input" type="checkbox" name="google_drive_central_enabled" id="google_drive_central_enabled" value="1" <?php echo $central_enabled ? 'checked' : ''; ?>>
                                    <label class="form-check-label fw-medium" for="google_drive_central_enabled">
                                        Sentralisasikan semua berkas guru ke 1 Google Drive Sekolah
                                    </label>
                                </div>
                                <div class="text-xs text-secondary-light mt-1">Jika aktif, guru mengunggah berkas menggunakan akun masing-masing, namun file masuk ke Drive sekolah. Berkas lawas yang ada di Drive masing-masing tetap aman dan tidak dihapus.</div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold text-secondary-light" for="google_drive_school_root_folder_name">
                                    Nama Folder Utama di Google Drive <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control" name="google_drive_school_root_folder_name" id="google_drive_school_root_folder_name" value="<?php echo html_escape($root_folder_name); ?>" required placeholder="Datacenter Jangan dihapus" />
                                <div class="text-xs text-secondary-light mt-1">Nama folder induk di Google Drive sekolah. Default: <code>Datacenter Jangan dihapus</code>.</div>
                            </div>
                        </div>

                        <!-- Pratinjau Hirarki Folder -->
                        <div class="bg-light p-3 radius-8 border mb-3">
                            <div class="text-xs text-uppercase fw-bold text-secondary mb-2">
                                <iconify-icon icon="solar:structure-linear" class="align-middle me-1"></iconify-icon> Pratinjau Hierarki Penyimpanan Otomatis:
                            </div>
                            <div class="font-monospace text-sm text-dark">
                                <div>📁 <strong>Google Drive Sekolah</strong> (Root)</div>
                                <div class="ms-3">└── 📁 <strong><?php echo html_escape($root_folder_name); ?></strong> <span class="badge bg-secondary text-white text-xs">Folder Utama</span></div>
                                <div class="ms-5">└── 📁 <strong>Tahun Pelajaran <?php echo $active_ta ? html_escape(str_replace('/', '-', $active_ta->tahun_pelajaran)) : date('Y'); ?></strong> <span class="badge bg-primary text-white text-xs">Tahun Pelajaran Aktif</span></div>
                                <div class="ms-5 ps-4">├── 📄 <code>KF8921-CP-Matematika-VII-2026-2027.docx</code></div>
                                <div class="ms-5 ps-4">├── 📄 <code>KF4310-ATP-Bahasa-Indonesia-VIII-2026-2027.docx</code></div>
                                <div class="ms-5 ps-4">└── 📄 <code>KF1192-Modul-Ajar-IPA-VII-2026-2027.docx</code></div>
                            </div>
                        </div>
                    </div>

                    <!-- Petunjuk Pengaturan Google Cloud Console -->
                    <div class="mb-4">
                        <h6 class="text-primary-600 mb-2">
                            <iconify-icon icon="solar:shield-keyhole-bold" class="align-middle me-1"></iconify-icon>
                            Solusi Error: "Akses diblokir: Permintaan aplikasi ini tidak valid"
                        </h6>
                        <hr class="mt-1 mb-3">
                        <div class="text-sm text-secondary-light mb-3">
                            Error Google 400 ini terjadi karena:
                            <ol class="ps-3 mb-2">
                                <li><strong>Redirect URI belum terdaftar:</strong> Google mewajibkan URI callback sama persis dengan daftar <em>Authorized redirect URIs</em> di Google Cloud Console.</li>
                                <li><strong>Scope akses berkas:</strong> Sistem kini menggunakan scope standar <code>https://www.googleapis.com/auth/drive.file</code> (bukan restricted scope) agar tidak diblokir Google.</li>
                            </ol>
                            <strong>Rekomendasi Cepat:</strong> Klik tombol <strong>"Hubungkan Google Drive Sekolah (Rekomendasi)"</strong> di atas, karena tombol tersebut menggunakan URI Login Google yang umumnya sudah terdaftar di Google Cloud Console Anda.
                        </div>

                        <label class="form-label fw-semibold text-secondary-light">1. Redirect URI Utama (Bawaan Login Google MKDC - Direkomendasikan):</label>
                        <div class="input-group mb-3">
                            <input type="text" class="form-control bg-light font-monospace text-sm" id="redirect_uri_login" value="<?php echo site_url('login/google_callback'); ?>" readonly />
                            <button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('redirect_uri_login').value); alert('Redirect URI Login berhasil disalin!')">
                                <iconify-icon icon="solar:copy-linear" class="align-middle"></iconify-icon> Salin
                            </button>
                        </div>

                        <label class="form-label fw-semibold text-secondary-light">2. Redirect URI Khusus Pengaturan (Jika didaftarkan ke Google Cloud Console):</label>
                        <div class="input-group mb-2">
                            <input type="text" class="form-control bg-light font-monospace text-sm" id="redirect_uri_school" value="<?php echo site_url('settings/google_drive_callback'); ?>" readonly />
                            <button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('redirect_uri_school').value); alert('Redirect URI Pengaturan berhasil disalin!')">
                                <iconify-icon icon="solar:copy-linear" class="align-middle"></iconify-icon> Salin
                            </button>
                        </div>

                        <label class="form-label fw-semibold text-secondary-light">3. Redirect URI Root Localhost (Jika di Google Console hanya didaftarkan http://localhost):</label>
                        <div class="input-group mb-2">
                            <input type="text" class="form-control bg-light font-monospace text-sm" id="redirect_uri_root" value="http://localhost" readonly />
                            <button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('redirect_uri_root').value); alert('URI http://localhost berhasil disalin!')">
                                <iconify-icon icon="solar:copy-linear" class="align-middle"></iconify-icon> Salin
                            </button>
                        </div>
                        <div class="p-3 bg-light radius-8 border mb-3">
                            <span class="fw-semibold text-secondary-light d-block mb-1">Daftar Redirect URI yang Didukung:</span>
                            <ul class="mb-0 text-xs text-muted font-monospace ps-3">
                                <li>https://datacenter.miftahulkhoer.org</li>
                                <li>https://datacenter.miftahulkhoer.org/login/google_callback</li>
                                <li>http://localhost</li>
                                <li><?php echo site_url('login/google_callback'); ?></li>
                            </ul>
                        </div>
                    </div>

                    <!-- Pengaturan Manual / Cadangan Token (Opsional) -->
                    <div class="accordion mb-4" id="accordionManualAuth">
                        <div class="accordion-item radius-8 border">
                            <h2 class="accordion-header" id="headingManualAuth">
                                <button class="accordion-button collapsed fw-semibold text-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#collapseManualAuth" aria-expanded="false" aria-controls="collapseManualAuth">
                                    <iconify-icon icon="solar:tuning-bold" class="align-middle me-2"></iconify-icon>
                                    Pengaturan Lanjutan: Token Manual (Opsional)
                                </button>
                            </h2>
                            <div id="collapseManualAuth" class="accordion-collapse collapse" aria-labelledby="headingManualAuth" data-bs-parent="#accordionManualAuth">
                                <div class="accordion-body">
                                    <div class="text-xs text-secondary-light mb-3">
                                        Gunakan kolom di bawah hanya jika Anda ingin memasukkan Refresh Token Google Drive sekolah secara manual (misal dari Google OAuth Playground atau Service Account).
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="form-label fw-semibold text-secondary-light" for="google_drive_school_account_email">Email Akun Google Sekolah</label>
                                        <input type="email" class="form-control" name="google_drive_school_account_email" id="google_drive_school_account_email" value="<?php echo html_escape($school_email); ?>" placeholder="admin@sekolah.sch.id" />
                                    </div>
                                    <div class="form-group mb-3">
                                        <label class="form-label fw-semibold text-secondary-light" for="google_drive_school_refresh_token">Google Drive Refresh Token</label>
                                        <input type="text" class="form-control font-monospace text-xs" name="google_drive_school_refresh_token" id="google_drive_school_refresh_token" value="<?php echo html_escape($refresh_token); ?>" placeholder="1//0..." />
                                        <div class="text-xs text-secondary-light mt-1">Refresh token disimpan terenkripsi di database sistem untuk memperbarui access token secara otomatis tanpa meminta login berulang kali.</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="text-end pt-3">
                        <button type="submit" class="btn btn-primary-600 px-24 py-11 radius-8">
                            <i class="fa fa-save mr-1"></i> Simpan Pengaturan
                        </button>
                    </div>

                    <?php echo form_close(); ?>

                </div>
            </div>
        </div>

    </div>
</div>

<?php include viewPath('includes/footer'); ?>
