<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<?php
$is_edit = !empty($row);
?>

<div class="dashboard-main-body">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card basic-data-table shadow-sm radius-16">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3 bg-teal-800 text-white" style="background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%) !important;">
                    <div class="d-flex align-items-center gap-2">
                        <iconify-icon icon="<?php echo $is_edit ? 'lucide:edit-3' : 'solar:add-circle-bold'; ?>" class="text-xl"></iconify-icon>
                        <h6 class="mb-0 text-light"><?php echo $is_edit ? 'Edit Rombel Kepesantrenan' : 'Tambah Rombel Kepesantrenan Baru'; ?></h6>
                    </div>
                    <a href="<?php echo url('kepesantrenan/setting_rombel'); ?>" class="btn btn-sm btn-light text-dark radius-8 px-14 py-8 d-flex align-items-center gap-1">
                        <iconify-icon icon="solar:arrow-left-linear"></iconify-icon> Kembali
                    </a>
                </div>
                <div class="card-body p-24">
                    <form action="<?php echo $form_action; ?>" method="post">
                        <?php if ($is_edit): ?>
                            <input type="hidden" name="id_pesantren_rombel" value="<?php echo $row->id_pesantren_rombel; ?>">
                        <?php endif; ?>

                        <div class="row gy-3">
                            <!-- 1. Tahun Pelajaran -->
                            <div class="col-md-12">
                                <label class="form-label fw-semibold text-sm mb-6">
                                    Tahun Pelajaran &amp; Semester <span class="text-danger">*</span>
                                </label>
                                <select class="form-select radius-8" name="id_tahun_pelajaran" required>
                                    <option value="">-- Pilih Tahun Pelajaran --</option>
                                    <?php foreach ($ta_list as $ta): ?>
                                        <?php 
                                        $selected = false;
                                        if ($is_edit) {
                                            $selected = ((int) $row->id_tahun_pelajaran === (int) $ta->id_tahun_pelajaran);
                                        } else {
                                            $selected = ($active_ta && (int) $active_ta->id_tahun_pelajaran === (int) $ta->id_tahun_pelajaran);
                                        }
                                        ?>
                                        <option value="<?php echo $ta->id_tahun_pelajaran; ?>" <?php echo $selected ? 'selected' : ''; ?>>
                                            <?php echo html_escape($ta->tahun_pelajaran . ' - ' . $ta->semester . ($ta->status === 'Aktif' ? ' (Aktif)' : '')); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-secondary-light">Pilih tahun pelajaran aktif untuk rombel kepesantrenan ini.</small>
                            </div>

                            <!-- 2. Nama Rombel Ponpes -->
                            <div class="col-md-12">
                                <label class="form-label fw-semibold text-sm mb-6">
                                    Nama Rombel Kepesantrenan <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control radius-8" name="nama_rombel" required value="<?php echo $is_edit ? html_escape($row->nama_rombel) : ''; ?>" placeholder="Contoh: Kelas Tahfidz 1, Rombel Nahwu A, Asrama Umar bin Khattab">
                                <small class="text-secondary-light">Nama rombel atau kelompok belajar di lingkungan pesantren.</small>
                            </div>

                            <!-- 3. Wali Kelas / Asatidz Pembina -->
                            <div class="col-md-12">
                                <label class="form-label fw-semibold text-sm mb-6">
                                    Wali Kelas / Asatidz Pembina Rombel
                                </label>
                                <select class="form-select radius-8 select2" name="id_ptk_wali">
                                    <option value="">-- Pilih Wali Kelas / Asatidz (Opsional) --</option>
                                    <?php foreach ($ptk_list as $ptk): ?>
                                        <?php 
                                        $selected = ($is_edit && (int) $row->id_ptk_wali === (int) $ptk->id_ptk);
                                        ?>
                                        <option value="<?php echo $ptk->id_ptk; ?>" <?php echo $selected ? 'selected' : ''; ?>>
                                            <?php echo html_escape($ptk->nama_ptk . (!empty($ptk->niy_nigk) ? ' (NIY: ' . $ptk->niy_nigk . ')' : '')); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <small class="text-secondary-light">Asatidz / PTK yang ditugaskan membimbing rombel kepesantrenan ini.</small>
                            </div>

                            <!-- 4. Keterangan -->
                            <div class="col-md-12">
                                <label class="form-label fw-semibold text-sm mb-6">
                                    Keterangan / Catatan Rombel
                                </label>
                                <textarea class="form-control radius-8" name="keterangan" rows="3" placeholder="Contoh: Rombel khusus santri putra tingkat wustha / asrama putra..."><?php echo $is_edit ? html_escape($row->keterangan) : ''; ?></textarea>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-end gap-3 mt-24 pt-16 border-top">
                            <a href="<?php echo url('kepesantrenan/setting_rombel'); ?>" class="btn btn-outline-secondary radius-8 px-24 py-10">Batal</a>
                            <button type="submit" class="btn btn-teal text-white radius-8 px-32 py-10 d-flex align-items-center gap-2" style="background-color: #0d9488;">
                                <iconify-icon icon="lucide:save" class="text-lg"></iconify-icon>
                                <span><?php echo $is_edit ? 'Simpan Perubahan' : 'Simpan Rombel Ponpes'; ?></span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>
