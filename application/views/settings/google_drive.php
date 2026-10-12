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
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3 bg-primary-600">
                    <h6 class="text-light mb-0">
                        <iconify-icon icon="logos:google-drive" class="text-xl align-middle mr-1"></iconify-icon>
                        Pengaturan Google Drive Terpusat Sekolah
                    </h6>
                    <?php if ($is_connected): ?>
                        <span class="badge bg-success-600 text-white px-3 py-1 radius-4 font-semibold">
                            <iconify-icon icon="solar:check-circle-bold" class="align-middle"></iconify-icon> Terhubung
                        </span>
                    <?php else: ?>
                        <span class="badge bg-warning-600 text-white px-3 py-1 radius-4 font-semibold">
                            <iconify-icon icon="solar:danger-triangle-bold" class="align-middle"></iconify-icon> Belum Terhubung
                        </span>
                    <?php endif; ?>
                </div>
                
                <div class="card-body">

                    <!-- Kartu Status Koneksi -->
                    <div class="alert <?php echo $is_connected ? 'alert-success border-success' : 'alert-warning border-warning'; ?> mb-4 radius-8" role="alert">
                        <div class="d-flex align-items-start gap-3">
                            <div class="text-2xl mt-1">
                                <iconify-icon icon="<?php echo $is_connected ? 'solar:verified-check-bold' : 'solar:info-circle-bold'; ?>"></iconify-icon>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="alert-heading mb-1 font-bold">
                                    <?php echo $is_connected ? 'Akun Google Drive Sekolah Aktif' : 'Akun Google Drive Sekolah Belum Terhubung'; ?>
                                </h6>
                                <p class="mb-2 text-sm">
                                    <?php if ($is_connected): ?>
                                        Semua berkas pembelajaran (CP, ATP, TP, Modul Ajar, Kisi-kisi) yang diunggah atau digenerate oleh guru maupun admin otomatis tersimpan ke Google Drive terpusat sekolah ini.
                                        <?php if (!empty($school_email)): ?>
                                            <br><strong>Akun Terhubung:</strong> <code><?php echo html_escape($school_email); ?></code>
                                        <?php endif; ?>
                                        <?php if (!empty($root_folder_id)): ?>
                                            <br><strong>ID Folder Utama:</strong> <code><?php echo html_escape($root_folder_id); ?></code>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        Sentralisasi 1 akun Google Drive sekolah belum terhubung. Silakan klik tombol <strong>"Hubungkan Google Drive Sekolah"</strong> di bawah untuk mengotorisasi akun Google Drive milik sekolah.
                                    <?php endif; ?>
                                </p>
                                <div class="d-flex flex-wrap gap-2 mt-3">
                                    <a href="<?php echo site_url('settings/google_drive_connect'); ?>" class="btn btn-primary btn-sm radius-6" title="Hubungkan menggunakan Redirect URI Login (Sudah Terdaftar di Google Console)">
                                        <iconify-icon icon="logos:google-icon" class="align-middle me-1"></iconify-icon>
                                        <?php echo $is_connected ? 'Hubungkan Ulang / Ganti Akun Sekolah' : 'Hubungkan Google Drive Sekolah (Rekomendasi)'; ?>
                                    </a>
                                    <?php if (!$is_connected): ?>
                                        <a href="<?php echo site_url('settings/google_drive_connect?mode=settings'); ?>" class="btn btn-outline-secondary btn-sm radius-6" title="Gunakan URI settings/google_drive_callback jika sudah didaftarkan di Google Console">
                                            <iconify-icon icon="solar:link-minimalistic-2-bold" class="align-middle me-1"></iconify-icon>
                                            Hubungkan via Callback Pengaturan
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($is_connected): ?>
                                        <a href="<?php echo site_url('settings/google_drive_test_folder'); ?>" class="btn btn-outline-success btn-sm radius-6" onclick="return confirm('Verifikasi dan buat struktur folder Datacenter di Google Drive sekarang?')">
                                            <iconify-icon icon="solar:refresh-circle-linear" class="align-middle me-1"></iconify-icon>
                                            Verifikasi & Buat Folder Struktur
                                        </a>
                                        <a href="<?php echo site_url('settings/google_drive_disconnect'); ?>" class="btn btn-outline-danger btn-sm radius-6" onclick="return confirm('Yakin ingin memutuskan koneksi akun Google Drive sekolah? Sentralisasi berkas baru akan dinonaktifkan sementara.')">
                                            <iconify-icon icon="solar:trash-bin-trash-bold" class="align-middle me-1"></iconify-icon>
                                            Putuskan Koneksi
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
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
                        <div class="text-xs text-muted mb-3">
                            Jika menggunakan index.php di hosting: <code><?php echo base_url('index.php/login/google_callback'); ?></code>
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
