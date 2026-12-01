<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h5 class="fw-bold mb-1"><iconify-icon icon="solar:server-square-bold-duotone" class="text-primary me-2 text-2xl align-middle"></iconify-icon>Backup &amp; Restore Data</h5>
            <p class="text-secondary-light text-sm mb-0">Manajemen pencadangan dan pemulihan Database MySQL serta berkas unggahan (uploads).</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge px-12 py-8 radius-8 font-semibold bg-primary-50 text-primary-600 border border-primary-100">
                <iconify-icon icon="solar:shield-check-bold" class="align-middle me-1"></iconify-icon> Akses Khusus Administrator
            </span>
        </div>
    </div>

    <!-- Alert Flash Data Notifikasi -->
    <?php if ($this->session->flashdata('alert')): ?>
        <div class="alert alert-<?php echo $this->session->flashdata('alert-type') ?: 'info'; ?> alert-dismissible fade show radius-8 shadow-sm border-0 mb-24" role="alert">
            <div class="d-flex align-items-center">
                <div class="me-2 text-xl">
                    <?php if ($this->session->flashdata('alert-type') == 'success'): ?>
                        <iconify-icon icon="solar:check-circle-bold" class="text-success"></iconify-icon>
                    <?php elseif ($this->session->flashdata('alert-type') == 'danger'): ?>
                        <iconify-icon icon="solar:danger-circle-bold" class="text-danger"></iconify-icon>
                    <?php else: ?>
                        <iconify-icon icon="solar:info-circle-bold" class="text-info"></iconify-icon>
                    <?php endif; ?>
                </div>
                <div><?php echo $this->session->flashdata('alert'); ?></div>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Stat Ringkasan -->
    <div class="row gy-3 mb-24">
        <!-- Database -->
        <div class="col-md-4">
            <div class="card p-20 shadow-sm border-0 radius-12 bg-white h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-secondary-light text-xs font-semibold text-uppercase tracking-wider d-block">Database MySQL</span>
                        <h4 class="mb-0 mt-4 text-primary-600 fw-bold"><?php echo $db_info['size_mb']; ?> <span class="text-sm fw-medium text-muted">MB</span></h4>
                    </div>
                    <div class="w-48-px h-48-px radius-8 bg-primary-50 text-primary-600 d-flex align-items-center justify-content-center text-2xl">
                        <iconify-icon icon="solar:database-bold-duotone"></iconify-icon>
                    </div>
                </div>
                <div class="mt-12 text-xs text-muted d-flex align-items-center justify-content-between">
                    <span>Database: <strong><?php echo htmlspecialchars($db_info['name']); ?></strong></span>
                    <span><strong><?php echo $db_info['total_tables']; ?></strong> Tabel</span>
                </div>
            </div>
        </div>

        <!-- Uploads Folder -->
        <div class="col-md-4">
            <div class="card p-20 shadow-sm border-0 radius-12 bg-white h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-secondary-light text-xs font-semibold text-uppercase tracking-wider d-block">Berkas Unggahan (Uploads)</span>
                        <h4 class="mb-0 mt-4 text-success-600 fw-bold"><?php echo $uploads_info['size_fmt']; ?></h4>
                    </div>
                    <div class="w-48-px h-48-px radius-8 bg-success-50 text-success-600 d-flex align-items-center justify-content-center text-2xl">
                        <iconify-icon icon="solar:folder-with-files-bold-duotone"></iconify-icon>
                    </div>
                </div>
                <div class="mt-12 text-xs text-muted d-flex align-items-center justify-content-between">
                    <span>Lokasi: <code>/uploads</code></span>
                    <span><strong><?php echo number_format($uploads_info['total_files'], 0, ',', '.'); ?></strong> Berkas</span>
                </div>
            </div>
        </div>

        <!-- Total Cadangan -->
        <div class="col-md-4">
            <div class="card p-20 shadow-sm border-0 radius-12 bg-white h-100">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-secondary-light text-xs font-semibold text-uppercase tracking-wider d-block">Riwayat Cadangan Tersimpan</span>
                        <h4 class="mb-0 mt-4 text-warning-600 fw-bold"><?php echo count($backup_files); ?> <span class="text-sm fw-medium text-muted">Berkas</span></h4>
                    </div>
                    <div class="w-48-px h-48-px radius-8 bg-warning-50 text-warning-600 d-flex align-items-center justify-content-center text-2xl">
                        <iconify-icon icon="solar:archive-minimalistic-bold-duotone"></iconify-icon>
                    </div>
                </div>
                <div class="mt-12 text-xs text-muted d-flex align-items-center justify-content-between">
                    <span>Direktori: <code>/backups</code></span>
                    <span class="text-success"><i class="fas fa-lock me-1"></i> Terproteksi</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Panel Operasi Backup & Restore -->
    <div class="row gy-4 mb-24">
        <!-- Kolom Kiri: Operasi Backup -->
        <div class="col-lg-6">
            <div class="card radius-12 shadow-sm border-0 h-100">
                <div class="card-header bg-white border-bottom py-16 px-20 d-flex align-items-center justify-content-between">
                    <h6 class="card-title fw-bold mb-0 text-dark">
                        <iconify-icon icon="solar:cloud-upload-bold-duotone" class="text-primary me-2 align-middle text-xl"></iconify-icon>
                        Buat Cadangan Baru (Backup)
                    </h6>
                    <span class="text-xs text-muted">Disimpan di server &amp; dapat diunduh</span>
                </div>
                <div class="card-body p-20 d-flex flex-column justify-content-between">
                    <div>
                        <div class="alert alert-info py-12 px-16 radius-8 border-0 mb-20 text-xs" style="background-color: #eff6ff; color: #1e40af;">
                            <div class="d-flex align-items-start">
                                <iconify-icon icon="solar:info-circle-bold" class="me-2 text-lg text-primary flex-shrink-0 mt-1"></iconify-icon>
                                <div>
                                    <strong>Catatan:</strong> Source code aplikasi sudah tersimpan aman di repositori GitHub, sehingga pencadangan di sistem ini difokuskan pada <strong>Database</strong> dan seluruh isi berkas <strong>Uploads</strong>.
                                </div>
                            </div>
                        </div>

                        <!-- Backup Database Box -->
                        <div class="border radius-8 p-16 mb-20 bg-light-subtle">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-12">
                                <div>
                                    <h6 class="fw-bold mb-1 text-primary-600">
                                        <iconify-icon icon="solar:database-bold" class="align-middle me-1"></iconify-icon>
                                        1. Backup Database
                                    </h6>
                                    <p class="text-xs text-muted mb-0">Mengekspor seluruh skema tabel, trigger, rutin, dan isi data MySQL.</p>
                                </div>
                            </div>

                            <?php echo form_open('backup/backup_db', ['method' => 'POST', 'id' => 'formBackupDB']); ?>
                                <div class="row g-3 align-items-center">
                                    <div class="col-sm-5">
                                        <label class="form-label text-xs fw-semibold text-secondary-light mb-1">Format Berkas:</label>
                                        <select name="format" class="form-select form-select-sm radius-6">
                                            <option value="zip" selected>ZIP Terkompresi (.zip) - Direkomendasikan</option>
                                            <option value="sql">SQL Mentah (.sql)</option>
                                        </select>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="form-check mt-3 pt-1">
                                            <input class="form-check-input" type="checkbox" name="download" value="1" id="downloadDbCheck" checked>
                                            <label class="form-check-label text-xs" for="downloadDbCheck">
                                                Langsung unduh ke PC
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-sm-3 text-sm-end">
                                        <button type="submit" class="btn btn-sm btn-primary w-100 radius-6 fw-semibold py-8" id="btnSubmitBackupDB">
                                            <iconify-icon icon="solar:download-square-bold" class="align-middle me-1"></iconify-icon>
                                            Backup DB
                                        </button>
                                    </div>
                                </div>
                            <?php echo form_close(); ?>
                        </div>

                        <!-- Backup Uploads Box -->
                        <div class="border radius-8 p-16 bg-light-subtle">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-12">
                                <div>
                                    <h6 class="fw-bold mb-1 text-success-600">
                                        <iconify-icon icon="solar:folder-with-files-bold" class="align-middle me-1"></iconify-icon>
                                        2. Backup File Uploads
                                    </h6>
                                    <p class="text-xs text-muted mb-0">Mengompresi seluruh dokumen, foto profil ptk/siswa, SK kepanitiaan, dan lampiran ke file ZIP.</p>
                                </div>
                            </div>

                            <?php echo form_open('backup/backup_uploads', ['method' => 'POST', 'id' => 'formBackupUploads']); ?>
                                <div class="row g-3 align-items-center">
                                    <div class="col-sm-9">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="download" value="1" id="downloadUploadsCheck" checked>
                                            <label class="form-check-label text-xs" for="downloadUploadsCheck">
                                                Langsung unduh arsip ZIP ke komputer setelah selesai
                                            </label>
                                        </div>
                                        <div class="text-xs text-muted mt-1">
                                            Perkiraan ukuran arsip: ~<?php echo $uploads_info['size_fmt']; ?>
                                        </div>
                                    </div>
                                    <div class="col-sm-3 text-sm-end">
                                        <button type="submit" class="btn btn-sm btn-success w-100 radius-6 fw-semibold py-8" id="btnSubmitBackupUploads">
                                            <iconify-icon icon="solar:zip-file-bold" class="align-middle me-1"></iconify-icon>
                                            Backup Uploads
                                        </button>
                                    </div>
                                </div>
                            <?php echo form_close(); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Operasi Restore Database & Uploads -->
        <div class="col-lg-6">
            <div class="card radius-12 shadow-sm border-0 h-100">
                <div class="card-header bg-white border-bottom py-16 px-20 d-flex align-items-center justify-content-between">
                    <h6 class="card-title fw-bold mb-0 text-dark">
                        <iconify-icon icon="solar:restart-circle-bold-duotone" class="text-danger me-2 align-middle text-xl"></iconify-icon>
                        Pemulihan Data (Restore)
                    </h6>
                    <span class="badge bg-danger-50 text-danger-600 border border-danger-100 text-xs px-8 py-4 radius-4">Aksi Kritis</span>
                </div>
                <div class="card-body p-20 d-flex flex-column justify-content-between">
                    <div>
                        <div class="alert alert-danger py-12 px-16 radius-8 border-0 mb-20 text-xs" style="background-color: #fef2f2; color: #991b1b;">
                            <div class="d-flex align-items-start">
                                <iconify-icon icon="solar:danger-triangle-bold" class="me-2 text-lg text-danger flex-shrink-0 mt-1"></iconify-icon>
                                <div>
                                    <strong>Peringatan Penting:</strong> Proses restore akan <strong>menimpa data saat ini</strong> (tabel database atau berkas uploads). Pastikan Anda telah membuat cadangan terbaru sebelum melanjutkan.
                                </div>
                            </div>
                        </div>

                        <!-- Restore Database Box -->
                        <div class="border radius-8 p-16 mb-20 bg-light-subtle">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-10">
                                <div>
                                    <h6 class="fw-bold mb-1 text-danger">
                                        <iconify-icon icon="solar:database-bold" class="align-middle me-1"></iconify-icon>
                                        1. Restore Database
                                    </h6>
                                    <p class="text-xs text-muted mb-0">Memulihkan skema &amp; isi tabel dari berkas cadangan (.sql atau .zip).</p>
                                </div>
                            </div>

                            <?php echo form_open_multipart('backup/restore_db', ['id' => 'formRestoreDB']); ?>
                                <div class="row g-2 align-items-center">
                                    <div class="col-sm-8">
                                        <input type="file" name="restore_file" id="restoreFileInput" class="form-control form-control-sm radius-6 text-xs" accept=".sql,.zip" required>
                                    </div>
                                    <div class="col-sm-4 text-sm-end">
                                        <button type="button" class="btn btn-sm btn-danger w-100 radius-6 fw-semibold py-8" id="btnConfirmRestore">
                                            <iconify-icon icon="solar:refresh-square-bold" class="align-middle me-1"></iconify-icon>
                                            Restore DB
                                        </button>
                                    </div>
                                </div>
                            <?php echo form_close(); ?>
                        </div>

                        <!-- Restore Uploads Box -->
                        <div class="border radius-8 p-16 bg-light-subtle">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-10">
                                <div>
                                    <h6 class="fw-bold mb-1 text-success-600">
                                        <iconify-icon icon="solar:folder-with-files-bold" class="align-middle me-1"></iconify-icon>
                                        2. Restore Asset Uploads
                                    </h6>
                                    <p class="text-xs text-muted mb-0">Mengekstrak dan menimpa berkas unggahan dari file cadangan ZIP uploads.</p>
                                </div>
                                <span class="badge bg-success-50 text-success-700 border border-success-200 text-xs px-8 py-4 radius-4">
                                    <iconify-icon icon="solar:shield-check-bold" class="align-middle me-1"></iconify-icon> Batas Maksimal: 5 GB
                                </span>
                            </div>

                            <?php echo form_open_multipart('backup/restore_uploads', ['id' => 'formRestoreUploads']); ?>
                                <div class="row g-2 align-items-center">
                                    <div class="col-sm-8">
                                        <input type="file" name="restore_uploads_file" id="restoreUploadsFileInput" class="form-control form-control-sm radius-6 text-xs" accept=".zip" required>
                                    </div>
                                    <div class="col-sm-4 text-sm-end">
                                        <button type="button" class="btn btn-sm btn-success w-100 radius-6 fw-semibold py-8" id="btnConfirmRestoreUploads">
                                            <iconify-icon icon="solar:refresh-square-bold" class="align-middle me-1"></iconify-icon>
                                            Restore Uploads
                                        </button>
                                    </div>
                                </div>
                            <?php echo form_close(); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Riwayat Berkas Cadangan -->
    <div class="card radius-12 shadow-sm border-0 mb-24">
        <div class="card-header bg-white border-bottom py-16 px-20 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div>
                <h6 class="card-title fw-bold mb-0 text-dark">
                    <iconify-icon icon="solar:folder-security-bold-duotone" class="text-primary me-2 align-middle text-xl"></iconify-icon>
                    Riwayat Berkas Cadangan di Server
                </h6>
                <p class="text-xs text-muted mb-0 mt-1">Daftar berkas cadangan yang tersimpan di direktori lokal server <code>/backups</code></p>
            </div>
            <a href="<?php echo url('backup'); ?>" class="btn btn-sm btn-outline-secondary radius-6">
                <iconify-icon icon="solar:restart-bold" class="align-middle me-1"></iconify-icon> Refresh
            </a>
        </div>
        <div class="card-body p-20">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="tableBackups" style="width: 100%;">
                    <thead class="table-light">
                        <tr class="text-secondary-light text-xs font-semibold text-uppercase">
                            <th style="width: 50px;">No</th>
                            <th>Nama Berkas</th>
                            <th style="width: 140px;">Tipe Cadangan</th>
                            <th style="width: 110px;">Ukuran</th>
                            <th style="width: 170px;">Waktu Dibuat</th>
                            <th style="width: 180px;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($backup_files)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted">
                                    <iconify-icon icon="solar:box-minimalistic-linear" class="text-4xl text-secondary-light d-block mb-2 mx-auto"></iconify-icon>
                                    Belum ada berkas cadangan yang tersimpan di server.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($backup_files as $file): ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="me-2 text-xl">
                                                <?php if ($file['type'] === 'Database'): ?>
                                                    <iconify-icon icon="solar:database-bold" class="text-primary"></iconify-icon>
                                                <?php elseif ($file['type'] === 'File Uploads'): ?>
                                                    <iconify-icon icon="solar:folder-with-files-bold" class="text-success"></iconify-icon>
                                                <?php else: ?>
                                                    <iconify-icon icon="solar:file-bold" class="text-secondary"></iconify-icon>
                                                <?php endif; ?>
                                            </div>
                                            <span class="fw-semibold text-dark text-sm"><?php echo htmlspecialchars($file['filename']); ?></span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($file['type'] === 'Database'): ?>
                                            <span class="badge px-8 py-4 radius-4 text-xs font-semibold" style="background-color: #dbeafe; color: #1e40af;">Database</span>
                                        <?php elseif ($file['type'] === 'File Uploads'): ?>
                                            <span class="badge px-8 py-4 radius-4 text-xs font-semibold" style="background-color: #dcfce7; color: #15803d;">File Uploads</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary text-white px-8 py-4 radius-4 text-xs"><?php echo $file['type']; ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-sm fw-medium"><?php echo $file['size_fmt']; ?></td>
                                    <td class="text-xs text-muted">
                                        <?php echo date('d-m-Y H:i:s', $file['created_at']); ?> WIB
                                    </td>
                                    <td class="text-center">
                                        <div class="d-inline-flex gap-1">
                                            <!-- Unduh -->
                                            <a href="<?php echo url('backup/download/' . urlencode($file['filename'])); ?>" class="btn btn-sm btn-outline-primary radius-6 px-8 py-4 text-xs" title="Unduh Berkas">
                                                <iconify-icon icon="solar:download-linear" class="align-middle"></iconify-icon> Unduh
                                            </a>

                                            <!-- Restore (Database atau Uploads) -->
                                            <?php if ($file['type'] === 'Database'): ?>
                                                <button type="button" class="btn btn-sm btn-outline-danger radius-6 px-8 py-4 text-xs btn-restore-local" data-filename="<?php echo htmlspecialchars($file['filename']); ?>" title="Pulihkan Database dari berkas ini">
                                                    <iconify-icon icon="solar:restart-linear" class="align-middle"></iconify-icon> Restore
                                                </button>
                                            <?php elseif ($file['type'] === 'File Uploads'): ?>
                                                <button type="button" class="btn btn-sm btn-outline-success radius-6 px-8 py-4 text-xs btn-restore-uploads-local" data-filename="<?php echo htmlspecialchars($file['filename']); ?>" title="Pulihkan Asset Uploads dari berkas ini">
                                                    <iconify-icon icon="solar:restart-linear" class="align-middle"></iconify-icon> Restore
                                                </button>
                                            <?php endif; ?>

                                            <!-- Hapus -->
                                            <button type="button" class="btn btn-sm btn-outline-secondary radius-6 px-8 py-4 text-xs btn-delete-backup" data-filename="<?php echo htmlspecialchars($file['filename']); ?>" title="Hapus Berkas">
                                                <iconify-icon icon="solar:trash-bin-trash-linear" class="align-middle"></iconify-icon>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- Loading Modal Spinner -->
<div class="modal fade" id="modalProcessing" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow-lg text-center p-4 radius-12">
            <div class="modal-body p-0">
                <div class="spinner-border text-primary mb-3" style="width: 3rem; height: 3rem;" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <h6 class="fw-bold mb-1" id="processTitle">Memproses...</h6>
                <p class="text-xs text-muted mb-0" id="processDesc">Harap tunggu, proses sedang berlangsung dan jangan menutup jendela browser ini.</p>
            </div>
        </div>
    </div>
</div>

<!-- Upload Progress Modal (Mendukung hingga 5 GB) -->
<div class="modal fade" id="modalUploadProgress" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg radius-16 overflow-hidden">
            <div class="modal-header border-0 bg-success-50 py-16 px-24 align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <div class="w-40-px h-40-px radius-8 bg-success-100 text-success-600 d-flex align-items-center justify-content-center text-xl flex-shrink-0">
                        <iconify-icon icon="solar:cloud-upload-bold-duotone"></iconify-icon>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-dark mb-0">Memulihkan Aset Uploads</h6>
                        <span class="text-xs text-muted" id="uploadFileName">Menyiapkan berkas...</span>
                    </div>
                </div>
            </div>
            <div class="modal-body p-24">
                <!-- Status Utama -->
                <div class="d-flex align-items-center justify-content-between mb-8">
                    <span class="text-sm font-semibold text-dark" id="uploadStatusText">Mengunggah ke server...</span>
                    <span class="badge bg-success text-white radius-6 px-10 py-4 font-bold text-sm" id="uploadPercentBadge">0%</span>
                </div>

                <!-- Progress Bar Animasi -->
                <div class="progress mb-16" style="height: 20px; border-radius: 10px; background-color: #f1f5f9; box-shadow: inset 0 1px 2px rgba(0,0,0,0.08);">
                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-success font-semibold" id="uploadProgressBar" role="progressbar" style="width: 0%; font-size: 11px;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
                </div>

                <!-- Detail Indikator Transmisi Realtime -->
                <div class="row g-2 text-xs text-secondary-light py-10 px-12 radius-8 bg-light border mb-16">
                    <div class="col-4">
                        <span class="d-block text-muted">Terkirim</span>
                        <strong class="text-dark" id="uploadMetricBytes">0 B / 0 B</strong>
                    </div>
                    <div class="col-4 text-center">
                        <span class="d-block text-muted">Kecepatan</span>
                        <strong class="text-dark" id="uploadMetricSpeed">0 KB/s</strong>
                    </div>
                    <div class="col-4 text-end">
                        <span class="d-block text-muted">Estimasi Sisa</span>
                        <strong class="text-dark" id="uploadMetricEta">Menghitung...</strong>
                    </div>
                </div>

                <!-- Pesan Keterangan Proses -->
                <div class="alert alert-warning py-10 px-12 radius-8 border-0 mb-0 text-xs d-flex align-items-start gap-2" id="uploadWarningAlert">
                    <iconify-icon icon="solar:info-circle-bold" class="text-warning text-base flex-shrink-0 mt-1"></iconify-icon>
                    <div id="uploadStatusDetail">
                        Proses pengunggahan sedang berlangsung. Mohon jangan menutup atau memuat ulang jendela browser ini.
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0 px-24 pb-20 justify-content-end" id="uploadModalFooter">
                <button type="button" class="btn btn-sm btn-outline-secondary radius-6 px-16" id="btnCancelUpload">
                    <iconify-icon icon="solar:close-circle-linear" class="align-middle me-1"></iconify-icon> Batalkan Upload
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Progress Kompresi Uploads (Backup) -->
<div class="modal fade" id="modalCompressProgress" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg radius-16 overflow-hidden">
            <div class="modal-header border-0 bg-success-50 py-16 px-24 align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <div class="w-40-px h-40-px radius-8 bg-success-100 text-success-600 d-flex align-items-center justify-content-center text-xl flex-shrink-0">
                        <iconify-icon icon="solar:zip-file-bold-duotone"></iconify-icon>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-dark mb-0">Mengompresi Berkas Uploads</h6>
                        <span class="text-xs text-muted" id="compressArchiveName">Membuat arsip cadangan (backup ZIP)</span>
                    </div>
                </div>
            </div>
            <div class="modal-body p-24">
                <!-- Status Utama -->
                <div class="d-flex align-items-center justify-content-between mb-8">
                    <span class="text-sm font-semibold text-dark" id="compressStatusText">Memindai direktori /uploads...</span>
                    <span class="badge bg-success text-white radius-6 px-10 py-4 font-bold text-sm" id="compressPercentBadge">0%</span>
                </div>

                <!-- Progress Bar Animasi -->
                <div class="progress mb-16" style="height: 20px; border-radius: 10px; background-color: #f1f5f9; box-shadow: inset 0 1px 2px rgba(0,0,0,0.08);">
                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-success font-semibold" id="compressProgressBar" role="progressbar" style="width: 0%; font-size: 11px;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
                </div>

                <!-- Detail Indikator Transmisi Realtime (3 Kolom Persis seperti Upload Restore) -->
                <div class="row g-2 text-xs text-secondary-light py-10 px-12 radius-8 bg-light border mb-16">
                    <div class="col-4">
                        <span class="d-block text-muted">Berkas</span>
                        <strong class="text-dark" id="compressMetricFiles">0 / 0</strong>
                    </div>
                    <div class="col-4 text-center">
                        <span class="d-block text-muted">Kecepatan</span>
                        <strong class="text-dark" id="compressMetricSpeed">0 berkas/s</strong>
                    </div>
                    <div class="col-4 text-end">
                        <span class="d-block text-muted">Estimasi Sisa</span>
                        <strong class="text-dark" id="compressMetricEta">Menghitung...</strong>
                    </div>
                </div>

                <!-- Nama berkas yang sedang dikompresi -->
                <div class="p-10 radius-8 border mb-16 bg-white">
                    <span class="text-xs text-muted d-block mb-1">Berkas Diproses:</span>
                    <div class="text-xs fw-medium text-dark text-truncate" id="compressCurrentFile">
                        <iconify-icon icon="solar:file-text-linear" class="align-middle me-1 text-primary"></iconify-icon> Memindai folder /uploads...
                    </div>
                </div>

                <!-- Pesan Keterangan Proses -->
                <div class="alert alert-warning py-10 px-12 radius-8 border-0 mb-0 text-xs d-flex align-items-start gap-2" id="compressWarningAlert">
                    <iconify-icon icon="solar:info-circle-bold" class="text-warning text-base flex-shrink-0 mt-1"></iconify-icon>
                    <div id="compressStatusDetail">
                        Proses kompresi berkas cadangan sedang berlangsung di server. Mohon jangan menutup atau memuat ulang jendela browser ini.
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0 px-24 pb-20 justify-content-end" id="compressModalFooter">
                <button type="button" class="btn btn-sm btn-outline-secondary radius-6 px-16" id="btnCancelCompress">
                    <iconify-icon icon="solar:close-circle-linear" class="align-middle me-1"></iconify-icon> Batalkan Kompresi
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Progress Backup Database (Identik dengan Upload Restore & Compress Progress) -->
<div class="modal fade" id="modalBackupDBProgress" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg radius-16 overflow-hidden">
            <div class="modal-header border-0 bg-primary-50 py-16 px-24 align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <div class="w-40-px h-40-px radius-8 bg-primary-100 text-primary-600 d-flex align-items-center justify-content-center text-xl flex-shrink-0">
                        <iconify-icon icon="solar:database-bold-duotone"></iconify-icon>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-dark mb-0">Mencadangkan Database</h6>
                        <span class="text-xs text-muted" id="dbArchiveName">Mengekspor struktur skema &amp; data MySQL</span>
                    </div>
                </div>
            </div>
            <div class="modal-body p-24">
                <!-- Status Utama -->
                <div class="d-flex align-items-center justify-content-between mb-8">
                    <span class="text-sm font-semibold text-dark" id="dbStatusText">Menghubungkan ke database MySQL...</span>
                    <span class="badge bg-primary text-white radius-6 px-10 py-4 font-bold text-sm" id="dbPercentBadge">0%</span>
                </div>

                <!-- Progress Bar Animasi -->
                <div class="progress mb-16" style="height: 20px; border-radius: 10px; background-color: #f1f5f9; box-shadow: inset 0 1px 2px rgba(0,0,0,0.08);">
                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary font-semibold" id="dbProgressBar" role="progressbar" style="width: 0%; font-size: 11px;" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100">0%</div>
                </div>

                <!-- Detail Indikator Transmisi Realtime (3 Kolom Persis seperti Upload Restore & Compress) -->
                <div class="row g-2 text-xs text-secondary-light py-10 px-12 radius-8 bg-light border mb-16">
                    <div class="col-4">
                        <span class="d-block text-muted">Tabel</span>
                        <strong class="text-dark" id="dbMetricTables">0 / 0</strong>
                    </div>
                    <div class="col-4 text-center">
                        <span class="d-block text-muted">Kecepatan</span>
                        <strong class="text-dark" id="dbMetricSpeed">0 tabel/s</strong>
                    </div>
                    <div class="col-4 text-end">
                        <span class="d-block text-muted">Estimasi Sisa</span>
                        <strong class="text-dark" id="dbMetricEta">Menghitung...</strong>
                    </div>
                </div>

                <!-- Nama tabel yang sedang diproses -->
                <div class="p-10 radius-8 border mb-16 bg-white">
                    <span class="text-xs text-muted d-block mb-1">Tabel Diproses:</span>
                    <div class="text-xs fw-medium text-dark text-truncate" id="dbCurrentTable">
                        <iconify-icon icon="solar:database-outline" class="align-middle me-1 text-primary"></iconify-icon> Menghubungkan ke database MySQL...
                    </div>
                </div>

                <!-- Pesan Keterangan Proses -->
                <div class="alert alert-warning py-10 px-12 radius-8 border-0 mb-0 text-xs d-flex align-items-start gap-2" id="dbWarningAlert">
                    <iconify-icon icon="solar:info-circle-bold" class="text-warning text-base flex-shrink-0 mt-1"></iconify-icon>
                    <div id="dbStatusDetail">
                        Proses ekspor database sedang berlangsung di server. Mohon jangan menutup atau memuat ulang jendela browser ini.
                    </div>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0 px-24 pb-20 justify-content-end" id="dbModalFooter">
                <button type="button" class="btn btn-sm btn-outline-secondary radius-6 px-16" id="btnCancelBackupDB">
                    <iconify-icon icon="solar:close-circle-linear" class="align-middle me-1"></iconify-icon> Batalkan Backup
                </button>
            </div>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>

<script>
$(document).ready(function() {
    // Inisialisasi DataTable jika entri lebih dari 0
    if ($('#tableBackups tbody tr td').length > 1) {
        $('#tableBackups').DataTable({
            responsive: true,
            order: [[4, 'desc']],
            language: {
                search: "Cari Berkas:",
                lengthMenu: "Tampilkan _MENU_ entri",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ berkas",
                paginate: {
                    first: "Awal",
                    last: "Akhir",
                    next: "Lanjut",
                    previous: "Sebelum"
                }
            }
        });
    }

    // Modal proses helper umum
    function showProgress(title, desc) {
        $('#processTitle').text(title);
        $('#processDesc').text(desc);
        var modal = new bootstrap.Modal(document.getElementById('modalProcessing'));
        modal.show();
    }

    // Variabel kontrol backup database
    var activeDbXhr = null;
    var currentDbJobId = null;
    var dbStartTime = 0;
    var lastProcessedTables = 0;
    var lastDbSpeedCalcTime = 0;
    var dbPollTimer = null;
    var isDbCompleted = false;

    // Submit Backup DB dengan Modal Progress Bar Real-time (Identik dengan Upload Restore & Compress)
    $('#formBackupDB').on('submit', function(e) {
        e.preventDefault();

        var formatVal = $(this).find('select[name="format"]').val() || 'zip';
        var downloadChecked = $('#downloadDbCheck').is(':checked') ? 1 : 0;
        currentDbJobId = 'job_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
        isDbCompleted = false;

        var modalEl = document.getElementById('modalBackupDBProgress');
        var dbModal = new bootstrap.Modal(modalEl);

        // Reset UI Modal Progress Database
        var formatExt = formatVal === 'zip' ? '.zip' : '.sql';
        $('#dbArchiveName').text('Format: ' + formatVal.toUpperCase() + ' (backup_db_*' + formatExt + ')');
        $('#dbStatusText').text('Menghubungkan ke database MySQL...');
        $('#dbPercentBadge').text('0%');
        $('#dbProgressBar').css('width', '0%').text('0%').attr('aria-valuenow', 0);
        $('#dbMetricTables').text('0 / 0');
        $('#dbMetricSpeed').text('0 tabel/s');
        $('#dbMetricEta').text('Menghitung...');
        $('#dbCurrentTable').html('<iconify-icon icon="solar:database-outline" class="align-middle me-1 text-primary"></iconify-icon> Menghubungkan ke database MySQL...');
        $('#dbStatusDetail').html('Proses ekspor database sedang berlangsung di server. Mohon jangan menutup atau memuat ulang jendela browser ini.');
        $('#dbModalFooter').show();
        $('#btnCancelBackupDB').prop('disabled', false).show();

        dbModal.show();

        dbStartTime = Date.now();
        lastProcessedTables = 0;
        lastDbSpeedCalcTime = Date.now();

        function checkDbProgress() {
            $.ajax({
                url: '<?php echo url("backup/db_progress"); ?>',
                type: 'GET',
                data: { job_id: currentDbJobId },
                dataType: 'json',
                cache: false,
                success: function(res) {
                    if (res && !isDbCompleted) {
                        var percent = res.percent || 0;
                        $('#dbProgressBar').css('width', percent + '%').text(percent + '%').attr('aria-valuenow', percent);
                        $('#dbPercentBadge').text(percent + '%');

                        var total = res.total_tables || 0;
                        var processed = res.processed_tables || 0;
                        if (total > 0) {
                            $('#dbMetricTables').text(processed + ' / ' + total);
                        } else if (processed > 0) {
                            $('#dbMetricTables').text(processed + ' Tabel');
                        }

                        // Hitung kecepatan ekspor tabel per detik & ETA
                        var now = Date.now();
                        var timeDiff = (now - lastDbSpeedCalcTime) / 1000;
                        if (timeDiff >= 0.4 && typeof res.processed_tables !== 'undefined') {
                            var tablesDiff = processed - lastProcessedTables;
                            if (tablesDiff > 0 && timeDiff > 0) {
                                var speed = tablesDiff / timeDiff;
                                $('#dbMetricSpeed').text(speed.toFixed(1) + ' tabel/s');

                                if (total > processed && speed > 0) {
                                    var remainingTables = total - processed;
                                    var etaSeconds = remainingTables / speed;
                                    $('#dbMetricEta').text(formatTime(etaSeconds));
                                }
                            }
                            lastProcessedTables = processed;
                            lastDbSpeedCalcTime = now;
                        }

                        if (res.current_table) {
                            $('#dbCurrentTable').html('<iconify-icon icon="solar:database-outline" class="align-middle me-1 text-primary"></iconify-icon> ' + $('<div>').text(res.current_table).html());
                        }

                        if (res.status === 'indexing') {
                            $('#dbStatusText').text('Menghubungkan ke database MySQL...');
                        } else if (res.status === 'exporting') {
                            $('#dbStatusText').text('Mengekspor struktur & data tabel...');
                        } else if (res.status === 'compressing') {
                            $('#dbStatusText').text('Mengompresi ke arsip ZIP...');
                            $('#dbMetricEta').text('Mengompresi...');
                            $('#dbStatusDetail').html('<span class="spinner-border spinner-border-sm me-1 text-primary" role="status"></span> Seluruh tabel berhasil diekspor. Server sedang mengompresi berkas SQL menjadi ZIP...');
                        } else if (res.status === 'finalizing') {
                            $('#dbStatusText').text('Menyimpan ke disk...');
                            $('#dbMetricEta').text('Menyimpan...');
                            $('#dbModalFooter').hide();
                        } else if (res.status === 'completed') {
                            $('#dbStatusText').text('Pencadangan Selesai 100%!');
                            $('#dbMetricEta').text('Selesai');
                        }
                    }
                }
            });
        }

        dbPollTimer = setInterval(checkDbProgress, 350);

        var postData = {
            format: formatVal,
            download: downloadChecked,
            job_id: currentDbJobId,
            ajax: 1
        };
        <?php if ($this->config->item('csrf_protection')): ?>
        postData['<?php echo $this->security->get_csrf_token_name(); ?>'] = '<?php echo $this->security->get_csrf_hash(); ?>';
        <?php endif; ?>

        activeDbXhr = $.ajax({
            url: '<?php echo url("backup/backup_db"); ?>',
            type: 'POST',
            data: postData,
            dataType: 'json',
            timeout: 3600000,
            success: function(resp) {
                isDbCompleted = true;
                clearInterval(dbPollTimer);

                $('#dbProgressBar').css('width', '100%').text('100%').attr('aria-valuenow', 100);
                $('#dbPercentBadge').text('100%');
                $('#dbStatusText').text('Pencadangan Selesai!');
                $('#dbMetricEta').text('0 dtk');

                setTimeout(function() {
                    dbModal.hide();

                    if (resp && resp.status) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Backup Database Berhasil!',
                            html: 'Berkas cadangan database telah dibuat:<br><strong>' + resp.filename + '</strong> (' + resp.filesize_fmt + ').',
                            confirmButtonColor: '#16a34a',
                            confirmButtonText: 'OK'
                        }).then(() => {
                            if (resp.download == 1 && resp.download_url) {
                                window.location.href = resp.download_url;
                            }
                            setTimeout(function() {
                                window.location.reload();
                            }, 500);
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Membuat Backup',
                            html: resp && resp.message ? resp.message : 'Terjadi kegagalan saat membuat cadangan database.',
                            confirmButtonColor: '#dc2626'
                        });
                    }
                }, 600);
            },
            error: function(xhr, status, err) {
                if (status === 'abort') return;
                isDbCompleted = true;
                clearInterval(dbPollTimer);
                dbModal.hide();

                var detail = err || '';
                if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                    detail = xhr.responseJSON.message;
                } else if (xhr && xhr.status) {
                    var snippet = (xhr.responseText || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().substring(0, 180);
                    detail = 'HTTP ' + xhr.status + (detail ? ' ' + detail : '') + (snippet ? ' — ' + snippet : '');
                } else if (!detail) {
                    detail = 'Koneksi terputus / timeout server';
                }

                Swal.fire({
                    icon: 'error',
                    title: 'Terjadi Kesalahan',
                    text: 'Gagal memproses backup database: ' + detail,
                    confirmButtonColor: '#dc2626'
                });
            }
        });
    });

    // Handler Tombol Batalkan Backup Database
    $('#btnCancelBackupDB').on('click', function() {
        Swal.fire({
            title: 'Batalkan Backup Database?',
            text: 'Proses ekspor database akan dihentikan dan berkas sementara akan dibersihkan.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, Batalkan',
            cancelButtonText: 'Lanjutkan Ekspor'
        }).then((res) => {
            if (res.isConfirmed) {
                isDbCompleted = true;
                if (dbPollTimer) {
                    clearInterval(dbPollTimer);
                }
                if (activeDbXhr) {
                    activeDbXhr.abort();
                }

                if (currentDbJobId) {
                    var cancelData = { job_id: currentDbJobId };
                    <?php if ($this->config->item('csrf_protection')): ?>
                    cancelData['<?php echo $this->security->get_csrf_token_name(); ?>'] = '<?php echo $this->security->get_csrf_hash(); ?>';
                    <?php endif; ?>

                    $.ajax({
                        url: '<?php echo url("backup/cancel_backup_db"); ?>',
                        type: 'POST',
                        data: cancelData,
                        dataType: 'json'
                    });
                }

                var modalEl = document.getElementById('modalBackupDBProgress');
                var modalInstance = bootstrap.Modal.getInstance(modalEl);
                if (modalInstance) {
                    modalInstance.hide();
                }

                Swal.fire({
                    icon: 'info',
                    title: 'Backup Dibatalkan',
                    text: 'Proses pencadangan database telah dibatalkan.',
                    confirmButtonColor: '#3085d6'
                });
            }
        });
    });

    // Helper format ukuran berkas
    function formatBytes(bytes, decimals = 1) {
        if (!bytes || bytes === 0) return '0 B';
        var k = 1024;
        var dm = decimals < 0 ? 0 : decimals;
        var sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
        var i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
    }

    // Helper format waktu (detik -> teks durasi)
    function formatTime(seconds) {
        if (!isFinite(seconds) || seconds < 0) return '--:--';
        seconds = Math.round(seconds);
        if (seconds < 60) return seconds + ' dtk';
        var mins = Math.floor(seconds / 60);
        var remSecs = seconds % 60;
        if (mins < 60) return mins + ' mnt ' + remSecs + ' dtk';
        var hrs = Math.floor(mins / 60);
        var remMins = mins % 60;
        return hrs + ' jam ' + remMins + ' mnt';
    }

    // Variabel kontrol kompresi backup uploads
    var activeCompressXhr = null;
    var currentCompressJobId = null;
    var compressStartTime = 0;
    var lastProcessedFiles = 0;
    var lastCompressSpeedCalcTime = 0;
    var pollTimer = null;
    var isCompressCompleted = false;

    // Submit Backup Uploads dengan Modal Progress Bar Real-time (Serupa dengan Upload Restore Asset)
    $('#formBackupUploads').on('submit', function(e) {
        e.preventDefault();

        var downloadChecked = $('#downloadUploadsCheck').is(':checked') ? 1 : 0;
        currentCompressJobId = 'job_' + Date.now() + '_' + Math.floor(Math.random() * 1000);
        isCompressCompleted = false;

        var modalEl = document.getElementById('modalCompressProgress');
        var compressModal = new bootstrap.Modal(modalEl);

        // Reset UI Modal Kompresi agar identik dengan modal upload progress
        $('#compressArchiveName').text('Membuat arsip cadangan (backup_uploads_*.zip)');
        $('#compressStatusText').text('Memindai direktori /uploads...');
        $('#compressPercentBadge').text('0%');
        $('#compressProgressBar').css('width', '0%').text('0%').attr('aria-valuenow', 0);
        $('#compressMetricFiles').text('0 / 0');
        $('#compressMetricSpeed').text('0 berkas/s');
        $('#compressMetricEta').text('Menghitung...');
        $('#compressCurrentFile').html('<iconify-icon icon="solar:file-text-linear" class="align-middle me-1 text-primary"></iconify-icon> Memindai direktori /uploads...');
        $('#compressStatusDetail').html('Proses kompresi berkas cadangan sedang berlangsung di server. Mohon jangan menutup atau memuat ulang jendela browser ini.');
        $('#compressModalFooter').show();
        $('#btnCancelCompress').prop('disabled', false).show();

        compressModal.show();

        compressStartTime = Date.now();
        lastProcessedFiles = 0;
        lastCompressSpeedCalcTime = Date.now();

        function checkProgress() {
            $.ajax({
                url: '<?php echo url("backup/compress_progress"); ?>',
                type: 'GET',
                data: { job_id: currentCompressJobId },
                dataType: 'json',
                cache: false,
                success: function(res) {
                    if (res && !isCompressCompleted) {
                        var percent = res.percent || 0;
                        $('#compressProgressBar').css('width', percent + '%').text(percent + '%').attr('aria-valuenow', percent);
                        $('#compressPercentBadge').text(percent + '%');

                        // Update metrik jumlah berkas
                        var total = res.total_files || 0;
                        var processed = res.processed_files || 0;
                        if (total > 0) {
                            $('#compressMetricFiles').text(processed.toLocaleString('id-ID') + ' / ' + total.toLocaleString('id-ID'));
                        } else if (processed > 0) {
                            $('#compressMetricFiles').text(processed.toLocaleString('id-ID') + ' Berkas');
                        }

                        // Hitung kecepatan kompresi (berkas/detik) & estimasi sisa waktu
                        var now = Date.now();
                        var timeDiff = (now - lastCompressSpeedCalcTime) / 1000;
                        if (timeDiff >= 0.5 && typeof res.processed_files !== 'undefined') {
                            var filesDiff = processed - lastProcessedFiles;
                            if (filesDiff > 0 && timeDiff > 0) {
                                var speed = filesDiff / timeDiff;
                                $('#compressMetricSpeed').text(Math.round(speed) + ' berkas/s');

                                if (total > processed && speed > 0) {
                                    var remainingFiles = total - processed;
                                    var etaSeconds = remainingFiles / speed;
                                    $('#compressMetricEta').text(formatTime(etaSeconds));
                                }
                            }
                            lastProcessedFiles = processed;
                            lastCompressSpeedCalcTime = now;
                        }

                        // Update nama berkas yang sedang diproses
                        if (res.current_file) {
                            $('#compressCurrentFile').html('<iconify-icon icon="solar:file-text-linear" class="align-middle me-1 text-primary"></iconify-icon> ' + $('<div>').text(res.current_file).html());
                        }

                        // Update status proses dan indikator detail
                        if (res.status === 'indexing') {
                            $('#compressStatusText').text('Memindai direktori /uploads...');
                        } else if (res.status === 'compressing') {
                            $('#compressStatusText').text('Mengompresi berkas ke ZIP...');
                        } else if (res.status === 'finalizing') {
                            $('#compressStatusText').text('Memampatkan & menyimpan ke disk...');
                            $('#compressMetricEta').text('Menyimpan...');
                            $('#compressStatusDetail').html('<span class="spinner-border spinner-border-sm me-1 text-primary" role="status"></span> Seluruh berkas telah diproses. Server sedang memampatkan dan menulis berkas ZIP ke disk. Mohon tunggu sejenak...');
                            $('#compressModalFooter').hide(); // Sembunyikan pembatalan saat penulisan akhir
                        } else if (res.status === 'completed') {
                            $('#compressStatusText').text('Kompresi Selesai 100%!');
                            $('#compressMetricEta').text('Selesai');
                        }
                    }
                }
            });
        }

        // Polling progres kompresi tiap 400ms
        pollTimer = setInterval(checkProgress, 400);

        // Kirim request kompresi ke controller
        var postData = {
            download: downloadChecked,
            job_id: currentCompressJobId,
            ajax: 1
        };
        <?php if ($this->config->item('csrf_protection')): ?>
        postData['<?php echo $this->security->get_csrf_token_name(); ?>'] = '<?php echo $this->security->get_csrf_hash(); ?>';
        <?php endif; ?>

        activeCompressXhr = $.ajax({
            url: '<?php echo url("backup/backup_uploads"); ?>',
            type: 'POST',
            data: postData,
            dataType: 'json',
            timeout: 3600000,
            success: function(resp) {
                isCompressCompleted = true;
                clearInterval(pollTimer);

                $('#compressProgressBar').css('width', '100%').text('100%').attr('aria-valuenow', 100);
                $('#compressPercentBadge').text('100%');
                $('#compressStatusText').text('Kompresi Selesai!');
                $('#compressMetricEta').text('0 dtk');

                setTimeout(function() {
                    compressModal.hide();

                    if (resp && resp.status) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Backup Berhasil Dibuat!',
                            html: 'Arsip cadangan uploads telah disimpan:<br><strong>' + resp.filename + '</strong> (' + resp.filesize_fmt + ').',
                            confirmButtonColor: '#16a34a',
                            confirmButtonText: 'OK'
                        }).then(() => {
                            if (resp.download == 1 && resp.download_url) {
                                window.location.href = resp.download_url;
                            }
                            setTimeout(function() {
                                window.location.reload();
                            }, 500);
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Gagal Membuat Backup',
                            html: resp && resp.message ? resp.message : 'Terjadi kegagalan saat membuat arsip ZIP uploads.',
                            confirmButtonColor: '#dc2626'
                        });
                    }
                }, 600);
            },
            error: function(xhr, status, err) {
                if (status === 'abort') {
                    // Diabaikan karena dibatalkan oleh pengguna secara sengaja
                    return;
                }
                isCompressCompleted = true;
                clearInterval(pollTimer);
                compressModal.hide();

                var detail = err || '';
                if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                    detail = xhr.responseJSON.message;
                } else if (xhr && xhr.status) {
                    var snippet = (xhr.responseText || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().substring(0, 180);
                    detail = 'HTTP ' + xhr.status + (detail ? ' ' + detail : '') + (snippet ? ' — ' + snippet : '');
                } else if (!detail) {
                    detail = 'Koneksi terputus / timeout server';
                }

                Swal.fire({
                    icon: 'error',
                    title: 'Terjadi Kesalahan',
                    text: 'Gagal memproses backup uploads: ' + detail,
                    confirmButtonColor: '#dc2626'
                });
            }
        });
    });

    // Handler Tombol Batalkan Kompresi
    $('#btnCancelCompress').on('click', function() {
        Swal.fire({
            title: 'Batalkan Kompresi?',
            text: 'Proses kompresi berkas cadangan akan dihentikan dan berkas sementara akan dibersihkan.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, Batalkan',
            cancelButtonText: 'Lanjutkan Kompresi'
        }).then((res) => {
            if (res.isConfirmed) {
                isCompressCompleted = true;
                if (pollTimer) {
                    clearInterval(pollTimer);
                }
                if (activeCompressXhr) {
                    activeCompressXhr.abort();
                }

                if (currentCompressJobId) {
                    var cancelData = { job_id: currentCompressJobId };
                    <?php if ($this->config->item('csrf_protection')): ?>
                    cancelData['<?php echo $this->security->get_csrf_token_name(); ?>'] = '<?php echo $this->security->get_csrf_hash(); ?>';
                    <?php endif; ?>

                    $.ajax({
                        url: '<?php echo url("backup/cancel_compress"); ?>',
                        type: 'POST',
                        data: cancelData,
                        dataType: 'json'
                    });
                }

                var modalEl = document.getElementById('modalCompressProgress');
                var modalInstance = bootstrap.Modal.getInstance(modalEl);
                if (modalInstance) {
                    modalInstance.hide();
                }

                Swal.fire({
                    icon: 'info',
                    title: 'Kompresi Dibatalkan',
                    text: 'Proses kompresi berkas uploads telah dibatalkan.',
                    confirmButtonColor: '#3085d6'
                });
            }
        });
    });

    // Konfirmasi Restore Database Upload
    $('#btnConfirmRestore').on('click', function() {
        var fileInput = document.getElementById('restoreFileInput');
        if (!fileInput.files || fileInput.files.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Berkas Belum Dipilih',
                text: 'Silakan pilih berkas cadangan database (.sql atau .zip) terlebih dahulu.'
            });
            return;
        }

        var fileName = fileInput.files[0].name;

        Swal.fire({
            title: 'Konfirmasi Restore Database',
            html: 'Apakah Anda yakin ingin memulihkan database dari berkas <b>' + fileName + '</b>?<br><br><span class="text-danger fw-bold">PERINGATAN: Seluruh data saat ini akan ditimpa dan digantikan dengan data dari berkas cadangan tersebut!</span>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, Restore Sekarang!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                showProgress('Memulihkan Database...', 'Sedang mengeksekusi data ke database MySQL. Harap tidak merefresh halaman.');
                $('#formRestoreDB').submit();
            }
        });
    });

    var activeUploadXhr = null;
    var uploadStartTime = 0;
    var lastLoadedBytes = 0;
    var lastSpeedCalcTime = 0;

    // Konfirmasi Restore Asset Uploads
    $('#btnConfirmRestoreUploads').on('click', function() {
        var fileInput = document.getElementById('restoreUploadsFileInput');
        if (!fileInput.files || fileInput.files.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Berkas Belum Dipilih',
                text: 'Silakan pilih berkas cadangan uploads (.zip) terlebih dahulu.'
            });
            return;
        }

        var file = fileInput.files[0];
        var fileName = file.name;
        if (!fileName.toLowerCase().endsWith('.zip')) {
            Swal.fire({
                icon: 'error',
                title: 'Format Tidak Sesuai',
                text: 'Format berkas harus berupa arsip .zip.'
            });
            return;
        }

        // Batas 5 GB (5 * 1024 * 1024 * 1024 bytes)
        var maxBytes = 5 * 1024 * 1024 * 1024;
        if (file.size > maxBytes) {
            Swal.fire({
                icon: 'error',
                title: 'Ukuran Terlalu Besar',
                text: 'Ukuran berkas (' + formatBytes(file.size) + ') melebihi batas maksimal yang diizinkan (5 GB).'
            });
            return;
        }

        Swal.fire({
            title: 'Konfirmasi Restore Asset Uploads',
            html: 'Apakah Anda yakin ingin memulihkan berkas uploads dari arsip <b>' + fileName + '</b> (' + formatBytes(file.size) + ')?<br><br><span class="text-warning fw-bold">PERHATIAN: Seluruh berkas dengan nama yang sama di direktori /uploads akan ditimpa dengan data cadangan ini!</span>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, Mulai Unggah &amp; Restore!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                startUploadRestore(file);
            }
        });
    });

    var currentChunkUploadId = null;
    var isChunkUploadCanceled = false;

    function startUploadRestore(file) {
        var modalEl = document.getElementById('modalUploadProgress');
        var progressModal = new bootstrap.Modal(modalEl);

        // Reset UI Modal Progress
        $('#uploadFileName').text(file.name + ' (' + formatBytes(file.size) + ')');
        $('#uploadStatusText').text('Mengunggah ke server...');
        $('#uploadPercentBadge').text('0%');
        $('#uploadProgressBar').css('width', '0%').text('0%').attr('aria-valuenow', 0);
        $('#uploadMetricBytes').text('0 B / ' + formatBytes(file.size));
        $('#uploadMetricSpeed').text('0 KB/s');
        $('#uploadMetricEta').text('Menghitung...');
        $('#uploadStatusDetail').html('Proses pengunggahan bertahap (chunked upload) sedang berlangsung agar aman dari batas ukuran upload server. Mohon jangan menutup halaman ini.');
        $('#uploadModalFooter').show();
        $('#btnCancelUpload').prop('disabled', false).show();

        progressModal.show();

        // Potong berkas menjadi 1.5 MB per chunk agar lolos batas upload_max_filesize / post_max_size server
        var chunkSize = 1572864;
        var totalChunks = Math.max(1, Math.ceil(file.size / chunkSize));
        currentChunkUploadId = 'up_' + Date.now() + '_' + Math.floor(Math.random() * 10000);
        isChunkUploadCanceled = false;

        uploadStartTime = Date.now();
        lastLoadedBytes = 0;
        lastSpeedCalcTime = Date.now();

        var csrfName = <?php echo $this->config->item('csrf_protection') ? json_encode($this->security->get_csrf_token_name()) : 'null'; ?>;
        var csrfHash = <?php echo $this->config->item('csrf_protection') ? json_encode($this->security->get_csrf_hash()) : 'null'; ?>;

        function uploadChunk(chunkIndex) {
            if (isChunkUploadCanceled) return;

            var start = chunkIndex * chunkSize;
            var end = Math.min(file.size, start + chunkSize);
            var blob = file.slice(start, end);

            var formData = new FormData();
            formData.append('upload_id', currentChunkUploadId);
            formData.append('chunk_index', chunkIndex);
            formData.append('total_chunks', totalChunks);
            formData.append('filename', file.name);
            formData.append('chunk', blob, file.name);
            if (csrfName && csrfHash) {
                formData.append(csrfName, csrfHash);
            }

            activeUploadXhr = new XMLHttpRequest();

            activeUploadXhr.upload.addEventListener('progress', function(e) {
                if (e.lengthComputable) {
                    var totalLoaded = Math.min(file.size, start + e.loaded);
                    var percent = file.size > 0 ? Math.min(100, Math.round((totalLoaded / file.size) * 100)) : 100;
                    $('#uploadProgressBar').css('width', percent + '%').text(percent + '%').attr('aria-valuenow', percent);
                    $('#uploadPercentBadge').text(percent + '%');
                    $('#uploadMetricBytes').text(formatBytes(totalLoaded) + ' / ' + formatBytes(file.size));

                    var now = Date.now();
                    var timeDiff = (now - lastSpeedCalcTime) / 1000;
                    if (timeDiff >= 0.4 || percent === 100) {
                        var bytesDiff = totalLoaded - lastLoadedBytes;
                        var speed = timeDiff > 0 ? Math.max(0, bytesDiff / timeDiff) : 0;
                        if (speed > 0) {
                            $('#uploadMetricSpeed').text(formatBytes(speed) + '/s');
                            var remainingBytes = Math.max(0, file.size - totalLoaded);
                            $('#uploadMetricEta').text(formatTime(remainingBytes / speed));
                        }
                        lastLoadedBytes = totalLoaded;
                        lastSpeedCalcTime = now;
                    }

                    if (chunkIndex === totalChunks - 1 && percent >= 100) {
                        $('#uploadStatusText').text('Ekstraksi Berkas Cadangan...');
                        $('#uploadStatusDetail').html('<span class="spinner-border spinner-border-sm me-1 text-primary" role="status"></span> <strong>Pengunggahan selesai 100%!</strong> Server saat ini sedang mengekstrak arsip ZIP dan menimpa berkas pada direktori <code>/uploads</code>. Mohon tetap menunggu hingga selesai...');
                        $('#uploadMetricEta').text('Mengekstrak...');
                        $('#uploadModalFooter').hide();
                    }
                }
            });

            activeUploadXhr.addEventListener('load', function() {
                if (isChunkUploadCanceled) return;
                var response = null;
                try {
                    response = JSON.parse(activeUploadXhr.responseText);
                } catch (err) {
                    response = null;
                }

                if (response && response.csrf_name && response.csrf_hash) {
                    csrfName = response.csrf_name;
                    csrfHash = response.csrf_hash;
                }

                if (activeUploadXhr.status >= 200 && activeUploadXhr.status < 300 && response && response.status === true) {
                    if (chunkIndex < totalChunks - 1) {
                        uploadChunk(chunkIndex + 1);
                    } else {
                        progressModal.hide();
                        activeUploadXhr = null;
                        currentChunkUploadId = null;
                        Swal.fire({
                            icon: 'success',
                            title: 'Pemulihan Berhasil!',
                            html: 'Seluruh aset uploads berhasil dipulihkan dari arsip <b>' + file.name + '</b>.<br><br><span class="text-success fw-bold">' + (response.message || '') + '</span>',
                            confirmButtonColor: '#16a34a',
                            confirmButtonText: 'Selesai'
                        }).then(() => {
                            window.location.reload();
                        });
                    }
                } else {
                    progressModal.hide();
                    var snippet = (activeUploadXhr.responseText || '').replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim().substring(0, 180);
                    var errDetail = response && response.message
                        ? response.message
                        : 'Terjadi kegagalan saat server memproses pemulihan arsip uploads (HTTP ' + activeUploadXhr.status + (snippet ? ' — ' + snippet : '') + ').';
                    activeUploadXhr = null;
                    currentChunkUploadId = null;
                    Swal.fire({
                        icon: 'error',
                        title: 'Pemulihan Gagal',
                        html: errDetail,
                        confirmButtonColor: '#dc2626'
                    });
                }
            });

            activeUploadXhr.addEventListener('error', function() {
                if (isChunkUploadCanceled) return;
                progressModal.hide();
                activeUploadXhr = null;
                Swal.fire({
                    icon: 'error',
                    title: 'Gangguan Jaringan',
                    text: 'Terjadi kegagalan koneksi jaringan saat mengunggah potongan berkas ke server.'
                });
            });

            activeUploadXhr.addEventListener('abort', function() {
                progressModal.hide();
                activeUploadXhr = null;
                Swal.fire({
                    icon: 'info',
                    title: 'Pengunggahan Dibatalkan',
                    text: 'Proses pengunggahan berkas cadangan telah dibatalkan.'
                });
            });

            activeUploadXhr.open('POST', '<?php echo url("backup/restore_uploads_chunk"); ?>', true);
            activeUploadXhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            activeUploadXhr.send(formData);
        }

        uploadChunk(0);
    }

    // Handler Tombol Batalkan Upload
    $('#btnCancelUpload').on('click', function() {
        if (activeUploadXhr) {
            Swal.fire({
                title: 'Batalkan Pengunggahan?',
                text: 'Proses upload berkas cadangan akan dihentikan seketika.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Ya, Batalkan',
                cancelButtonText: 'Lanjutkan Upload'
            }).then((res) => {
                if (res.isConfirmed) {
                    isChunkUploadCanceled = true;
                    if (activeUploadXhr) {
                        activeUploadXhr.abort();
                    }
                    if (currentChunkUploadId) {
                        var cancelFd = new FormData();
                        cancelFd.append('upload_id', currentChunkUploadId);
                        cancelFd.append('action', 'cancel');
                        navigator.sendBeacon ? navigator.sendBeacon('<?php echo url("backup/restore_uploads_chunk"); ?>', cancelFd) : $.ajax({
                            url: '<?php echo url("backup/restore_uploads_chunk"); ?>',
                            type: 'POST',
                            data: cancelFd,
                            processData: false,
                            contentType: false
                        });
                        currentChunkUploadId = null;
                    }
                }
            });
        }
    });

    // Restore Database dari Riwayat Berkas Lokal
    // Restore Database dari Riwayat Berkas Lokal
    $(document).on('click', '.btn-restore-local', function() {
        var filename = $(this).data('filename');
        Swal.fire({
            title: 'Restore Database dari Berkas Lokal',
            html: 'Apakah Anda yakin ingin memulihkan database dari berkas riwayat:<br><b>' + filename + '</b>?<br><br><span class="text-danger fw-bold">PERINGATAN: Seluruh data saat ini akan ditimpa dengan data cadangan ini!</span>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, Pulihkan Sekarang!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                showProgress('Memulihkan Database...', 'Sedang memulihkan data dari berkas ' + filename + '. Harap tunggu.');
                window.location.href = '<?php echo url("backup/restore_local"); ?>/' + encodeURIComponent(filename);
            }
        });
    });

    // Restore Uploads dari Riwayat Berkas Lokal
    $(document).on('click', '.btn-restore-uploads-local', function() {
        var filename = $(this).data('filename');
        Swal.fire({
            title: 'Restore Uploads dari Berkas Lokal',
            html: 'Apakah Anda yakin ingin memulihkan asset uploads dari berkas riwayat:<br><b>' + filename + '</b>?<br><br><span class="text-warning fw-bold">PERHATIAN: Berkas yang sama di folder uploads akan ditimpa dengan berkas cadangan ini.</span>',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#16a34a',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, Pulihkan Sekarang!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                showProgress('Memulihkan Asset Uploads...', 'Sedang mengekstrak berkas cadangan ' + filename + ' ke direktori uploads. Harap tunggu.');
                window.location.href = '<?php echo url("backup/restore_uploads_local"); ?>/' + encodeURIComponent(filename);
            }
        });
    });

    // Hapus Berkas Backup
    $(document).on('click', '.btn-delete-backup', function() {
        var filename = $(this).data('filename');
        Swal.fire({
            title: 'Hapus Berkas Cadangan?',
            html: 'Apakah Anda yakin ingin menghapus berkas cadangan:<br><b>' + filename + '</b> secara permanen dari server?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Ya, Hapus Permanen',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                showProgress('Menghapus Berkas...', 'Sedang menghapus berkas ' + filename + ' dari server.');

                $.ajax({
                    url: '<?php echo url("backup/delete"); ?>',
                    type: 'POST',
                    data: {
                        filename: filename,
                        ajax: 1
                    },
                    dataType: 'json',
                    success: function(res) {
                        var modal = bootstrap.Modal.getInstance(document.getElementById('modalProcessing'));
                        if (modal) modal.hide();

                        if (res && res.status) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil Dihapus!',
                                html: res.message || 'Berkas cadangan berhasil dihapus.',
                                confirmButtonColor: '#16a34a'
                            }).then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal Menghapus Berkas',
                                html: res && res.message ? res.message : 'Terjadi kegagalan saat menghapus berkas cadangan.',
                                confirmButtonColor: '#dc2626'
                            });
                        }
                    },
                    error: function() {
                        // Fallback redirect jika AJAX gagal
                        window.location.href = '<?php echo url("backup/delete"); ?>/' + encodeURIComponent(filename);
                    }
                });
            }
        });
    });
});
</script>
