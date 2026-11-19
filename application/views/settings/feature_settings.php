<?php
defined("BASEPATH") OR exit("No direct script access allowed"); ?>

<?php include viewPath("includes/header"); ?>

<div class="dashboard-main-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <h6 class="fw-semibold mb-0">Pengaturan Fitur</h6>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="<?php echo url('') ?>" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                    Dashboard
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">
                <a href="<?php echo url('settings/general') ?>" class="hover-text-primary">Pengaturan</a>
            </li>
            <li>-</li>
            <li class="fw-medium text-secondary-light">Pengaturan Fitur</li>
        </ul>
    </div>

    <div class="row gy-4">
        
        <!-- Sidebar Menu Pengaturan -->
        <div class="col-lg-3">
            <?php include "sidebar.php"; ?>
        </div>
        
        <!-- Form Pengaturan Fitur -->
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm radius-12 overflow-hidden">
                <div class="card-header bg-primary-600 d-flex flex-wrap align-items-center justify-content-between gap-3 py-3 px-4">
                    <h6 class="text-white mb-0 d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:widget-2-bold" class="text-xl"></iconify-icon>
                        Pengaturan Fitur Aplikasi
                    </h6>
                </div>
                
                <?php echo form_open("settings/featureSettingsUpdate", [ "class" => "form-validate", "autocomplete" => "off", "method" => "post" ]); ?>
                <div class="card-body p-4">

                    <!-- Fitur Daftar Ulang -->
                    <div class="mb-4">
                        <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                            <iconify-icon icon="solar:user-plus-bold" class="text-primary-600 text-lg"></iconify-icon>
                            <h6 class="text-sm fw-semibold mb-0 text-dark">Fitur Daftar Ulang Siswa</h6>
                        </div>

                        <div class="form-group mb-3">
                            <label class="form-label fw-semibold text-secondary-light" for="daftar_ulang_status">Status Akses Fitur Daftar Ulang</label>
                            <select name="daftar_ulang_status" id="daftar_ulang_status" class="form-select radius-8">
                                <option value="Aktif" <?php echo setting("daftar_ulang_status") === "Aktif" ? "selected" : "" ?>>Aktif (Tampilkan Menu & Izinkan Akses)</option>
                                <option value="Tidak Aktif" <?php echo setting("daftar_ulang_status") !== "Aktif" ? "selected" : "" ?>>Tidak Aktif (Sembunyikan Menu & Kunci Akses)</option>
                            </select>
                            <div class="text-xs text-secondary-light mt-1">Mengontrol visibilitas menu Daftar Ulang di sidebar dan membatasi akses ke formulir daftar ulang siswa.</div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label fw-semibold text-secondary-light" for="daftar_ulang_start_date">Waktu Mulai Akses (Opsional)</label>
                                    <?php 
                                      $start_val = setting("daftar_ulang_start_date");
                                      $start_formatted = !empty($start_val) ? date("Y-m-d\TH:i", strtotime($start_val)) : "";
                                    ?>
                                    <input type="datetime-local" class="form-control radius-8" name="daftar_ulang_start_date" id="daftar_ulang_start_date" value="<?php echo $start_formatted ?>" />
                                    <div class="text-xs text-secondary-light mt-1">Akses dibuka mulai tanggal/jam ini. Kosongkan jika tanpa batas mulai.</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="form-label fw-semibold text-secondary-light" for="daftar_ulang_end_date">Waktu Selesai Akses (Opsional)</label>
                                    <?php 
                                      $end_val = setting("daftar_ulang_end_date");
                                      $end_formatted = !empty($end_val) ? date("Y-m-d\TH:i", strtotime($end_val)) : "";
                                    ?>
                                    <input type="datetime-local" class="form-control radius-8" name="daftar_ulang_end_date" id="daftar_ulang_end_date" value="<?php echo $end_formatted ?>" />
                                    <div class="text-xs text-secondary-light mt-1">Akses ditutup otomatis setelah tanggal/jam ini. Kosongkan jika tanpa batas akhir.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Banner Informasi Mode Maintenance -->
                    <div class="pt-3 border-top">
                        <div class="alert alert-light border border-neutral-200 radius-12 p-3 d-flex flex-wrap align-items-center justify-content-between gap-3 bg-neutral-50">
                            <div class="d-flex align-items-center gap-3">
                                <div class="w-40-px h-40-px radius-8 bg-warning-100 text-warning-700 d-flex align-items-center justify-content-center flex-shrink-0">
                                    <iconify-icon icon="solar:wrench-bold" class="text-xl"></iconify-icon>
                                </div>
                                <div>
                                    <h6 class="text-sm fw-semibold mb-1">Mode Maintenance & Pemeliharaan Menu</h6>
                                    <p class="text-xs text-secondary-light mb-0">Pengaturan penguncian sistem global dan status pemeliharaan per menu sidebar kini dipusatkan di tab mandiri <strong>Mode Maintenance</strong>.</p>
                                </div>
                            </div>
                            <a href="<?php echo url('settings/maintenance'); ?>" class="btn btn-sm btn-outline-warning radius-8 px-3 py-2 font-semibold d-inline-flex align-items-center gap-1">
                                <span>Buka Mode Maintenance</span>
                                <iconify-icon icon="solar:arrow-right-linear" class="text-base"></iconify-icon>
                            </a>
                        </div>
                    </div>

                </div>
                
                <div class="card-footer bg-transparent border-top p-3 text-end">
                    <button type="submit" class="btn btn-primary px-4 py-2 radius-8 font-semibold">
                        <iconify-icon icon="solar:check-circle-bold" class="align-middle me-1 text-lg"></iconify-icon>
                        Simpan Pengaturan Fitur
                    </button>
                </div>

                <?php echo form_close(); ?>
            </div>
        </div>

    </div>
</div>

<?php include viewPath("includes/footer"); ?>
