<?php
defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <div class="row gy-4">
        
        <!-- Sidebar Menu Pengaturan -->
        <div class="col-lg-3">
            <?php include 'sidebar.php'; ?>
        </div>
        
        <!-- Form Pengaturan Fitur -->
        <div class="col-lg-9">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3 bg-primary-600">
                    <h6 class="text-light mb-0">
                        <iconify-icon icon="solar:settings-linear" class="text-lg align-middle mr-1"></iconify-icon>
                        Pengaturan Fitur
                    </h6>
                </div>
                
                <?php echo form_open('settings/featureSettingsUpdate', [ 'class' => 'form-validate', 'autocomplete' => 'off', 'method' => 'post' ]); ?>
                <div class="card-body">

                    <!-- Fitur Daftar Ulang -->
                    <div class="mb-3">
                        <h6 class="text-primary-600 mb-2">
                            <iconify-icon icon="solar:user-plus-linear" class="align-middle"></iconify-icon>
                            Fitur Daftar Ulang
                        </h6>
                        <hr class="mt-1 mb-3">

                        <div class="form-group mb-3">
                            <label class="form-label fw-semibold text-secondary-light" for="daftar_ulang_status">Status Fitur Daftar Ulang</label>
                            <select name="daftar_ulang_status" id="daftar_ulang_status" class="form-control">
                                <option value="Aktif" <?php echo setting('daftar_ulang_status') === 'Aktif' ? 'selected' : '' ?>>Aktif (Tampilkan & Izinkan Akses)</option>
                                <option value="Tidak Aktif" <?php echo setting('daftar_ulang_status') !== 'Aktif' ? 'selected' : '' ?>>Tidak Aktif (Sembunyikan & Blokir Akses)</option>
                            </select>
                            <div class="text-xs text-secondary-light mt-1">Mengontrol visibilitas menu Daftar Ulang di sidebar dan memblokir akses langsung ke fitur tersebut jika di-nonaktifkan.</div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <div class="form-group">
                                    <label class="form-label fw-semibold text-secondary-light" for="daftar_ulang_start_date">Waktu Mulai Akses</label>
                                    <?php 
                                      $start_val = setting('daftar_ulang_start_date');
                                      $start_formatted = !empty($start_val) ? date('Y-m-d\TH:i', strtotime($start_val)) : '';
                                    ?>
                                    <input type="datetime-local" class="form-control" name="daftar_ulang_start_date" id="daftar_ulang_start_date" value="<?php echo $start_formatted ?>" />
                                    <div class="text-xs text-secondary-light mt-1">Akses dibuka mulai tanggal/jam ini. Kosongkan jika tanpa batas mulai.</div>
                                </div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <div class="form-group">
                                    <label class="form-label fw-semibold text-secondary-light" for="daftar_ulang_end_date">Waktu Selesai Akses</label>
                                    <?php 
                                      $end_val = setting('daftar_ulang_end_date');
                                      $end_formatted = !empty($end_val) ? date('Y-m-d\TH:i', strtotime($end_val)) : '';
                                    ?>
                                    <input type="datetime-local" class="form-control" name="daftar_ulang_end_date" id="daftar_ulang_end_date" value="<?php echo $end_formatted ?>" />
                                    <div class="text-xs text-secondary-light mt-1">Akses ditutup otomatis setelah tanggal/jam ini. Kosongkan jika tanpa batas akhir.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Mode Pemeliharaan (Maintenance Mode) -->
                    <div class="mb-3 pt-4 border-top">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <h6 class="text-primary-600 mb-0">
                                <iconify-icon icon="solar:wrench-bold" class="align-middle text-lg"></iconify-icon>
                                Mode Perbaikan / Maintenance Sistem
                            </h6>
                            <?php if (setting('maintenance_mode') == '1'): ?>
                                <span class="badge bg-warning-600 text-white px-12 py-6 radius-4 font-semibold">Sedang Aktif</span>
                            <?php else: ?>
                                <span class="badge bg-success-600 text-white px-12 py-6 radius-4 font-semibold">Non-Aktif (Normal)</span>
                            <?php endif; ?>
                        </div>
                        <div class="text-xs text-secondary-light mb-3">
                            Ketika diaktifkan, seluruh pengguna umum dan non-Admin tidak dapat mengakses aplikasi dan akan melihat halaman perbaikan sistem. Hanya <strong>Administrator</strong> yang dapat melakukan login dan mengakses sistem.
                        </div>

                        <div class="form-group mb-3">
                            <label class="form-label fw-semibold text-secondary-light" for="maintenance_mode">Status Mode Maintenance</label>
                            <select name="maintenance_mode" id="maintenance_mode" class="form-control">
                                <option value="0" <?php echo setting('maintenance_mode') != '1' ? 'selected' : '' ?>>Non-Aktif (Sistem Beroperasi Normal untuk Semua Pengguna)</option>
                                <option value="1" <?php echo setting('maintenance_mode') == '1' ? 'selected' : '' ?>>Aktif (Kunci Sistem: Hanya Administrator yang Bisa Masuk)</option>
                            </select>
                        </div>

                        <div class="form-group mb-3">
                            <label class="form-label fw-semibold text-secondary-light" for="maintenance_message">Pesan / Keterangan Perbaikan untuk Pengguna</label>
                            <?php 
                                $def_msg = "Sistem Manajemen Data Center (MKDC) saat ini sedang dalam peningkatan performa dan pemeliharaan berkala untuk meningkatkan kualitas layanan.\nMohon maaf atas ketidaknyamanan Anda. Kami akan segera kembali.";
                                $cur_msg = setting('maintenance_message');
                                if (empty($cur_msg)) $cur_msg = $def_msg;
                            ?>
                            <textarea name="maintenance_message" id="maintenance_message" class="form-control" rows="3" placeholder="<?php echo html_escape($def_msg); ?>"><?php echo html_escape($cur_msg); ?></textarea>
                            <div class="text-xs text-secondary-light mt-1">Pesan ini ditampilkan kepada pengguna non-Admin di layar perbaikan sistem.</div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="form-label fw-semibold text-secondary-light" for="maintenance_until">Estimasi Waktu Selesai (Opsional)</label>
                            <?php 
                                $until_val = setting('maintenance_until');
                                $until_formatted = !empty($until_val) ? date('Y-m-d\TH:i', strtotime($until_val)) : '';
                            ?>
                            <input type="datetime-local" class="form-control" name="maintenance_until" id="maintenance_until" value="<?php echo $until_formatted; ?>" />
                            <div class="text-xs text-secondary-light mt-1">Jika diisi, waktu estimasi selesai dan hitung mundur akan ditampilkan kepada pengunjung di halaman perbaikan. Kosongkan jika waktu belum ditentukan.</div>
                        </div>
                    </div>

                </div>
                
                <div class="card-footer text-end bg-transparent border-top-0 pt-0 pb-24 px-24">
                    <button type="submit" class="btn btn-primary-600 px-24 py-11 radius-8"><i class="fa fa-save mr-1"></i> Simpan Pengaturan Fitur</button>
                </div>

                <?php echo form_close(); ?>
            </div>
        </div>

    </div>
</div>

<?php include viewPath('includes/footer'); ?>
