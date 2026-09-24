<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<!-- Load Select2 CSS setelah header agar berada di dalam body dokumen yang teratur -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<style>
    /* 1. Paksa Container Select2 & Selection Wrapper Full-Width 100% */
    .select2.select2-container,
    .select2-container,
    .select2-container--default {
        width: 100% !important;
        max-width: 100% !important;
        display: block !important;
        box-sizing: border-box !important;
    }
    .select2-container .selection {
        width: 100% !important;
        display: block !important;
        box-sizing: border-box !important;
    }

    /* 2. Styling Khusus Dropdown Single (Penanggung Jawab) */
    .select2-container--default .select2-selection--single {
        height: 44px !important;
        line-height: 42px !important;
        border: 1px solid #d1d5db !important;
        border-radius: 8px !important;
        width: 100% !important;
        display: block !important;
        position: relative !important;
        background-color: #fff !important;
        box-sizing: border-box !important;
        padding: 0 !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 42px !important;
        padding-left: 14px !important;
        padding-right: 38px !important;
        color: #374151 !important;
        font-size: 14px !important;
        display: block !important;
        width: 100% !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        white-space: nowrap !important;
        box-sizing: border-box !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 42px !important;
        position: absolute !important;
        top: 0 !important;
        right: 12px !important;
        width: 20px !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow b {
        border-color: #6b7280 transparent transparent transparent !important;
        border-width: 6px 5px 0 5px !important;
    }
    .select2-container--default.select2-container--open .select2-selection--single .select2-selection__arrow b {
        border-color: transparent transparent #6b7280 transparent !important;
        border-width: 0 5px 6px 5px !important;
    }

    /* 3. Styling Khusus Dropdown Multiple (Guru Pembimbing & Target Rombel) */
    .select2-container--default .select2-selection--multiple {
        display: flex !important;
        flex-direction: column-reverse !important; /* Input teks berada di baris atas, tags di bawahnya */
        min-height: 44px !important;
        height: auto !important;
        padding: 6px 12px !important;
        border: 1px solid #d1d5db !important;
        border-radius: 8px !important;
        width: 100% !important;
        background-color: #fff !important;
        box-sizing: border-box !important;
    }
    .select2-container--default .select2-selection--multiple .select2-selection__rendered {
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 6px !important;
        padding: 0 !important;
        margin: 0 !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }
    .select2-container--default .select2-selection--multiple .select2-selection__choice {
        background-color: #f3f4f6 !important;
        border: 1px solid #e5e7eb !important;
        border-radius: 6px !important;
        padding: 4px 10px !important;
        margin: 0 !important;
        font-size: 13px !important;
        color: #374151 !important;
        display: inline-flex !important;
        align-items: center !important;
    }
    .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
        color: #ef4444 !important;
        margin-right: 6px !important;
        border: none !important;
        background: transparent !important;
        font-weight: bold !important;
        cursor: pointer !important;
    }
    .select2-container--default .select2-selection--multiple .select2-search--inline {
        width: 100% !important;
        margin: 0 0 4px 0 !important;
        display: block !important;
        box-sizing: border-box !important;
    }
    .select2-container--default .select2-selection--multiple .select2-search--inline .select2-search__field {
        margin: 0 !important;
        height: 30px !important;
        font-size: 14px !important;
        width: 100% !important;
        min-width: 100% !important;
        box-sizing: border-box !important;
        border: none !important;
        outline: none !important;
        padding: 0 !important;
        background: transparent !important;
    }

    /* 4. Dukungan Dark Mode */
    html[data-theme="dark"] .select2-container--default .select2-selection--single,
    html[data-theme="dark"] .select2-container--default .select2-selection--multiple {
        background-color: #323d4e !important;
        border-color: #4b5563 !important;
    }
    html[data-theme="dark"] .select2-container--default .select2-selection--single .select2-selection__rendered,
    html[data-theme="dark"] .select2-container--default .select2-selection--multiple .select2-search--inline .select2-search__field {
        color: #ffffff !important;
    }
    html[data-theme="dark"] .select2-container--default .select2-selection--multiple .select2-selection__choice {
        background-color: #1f2937 !important;
        border-color: #374151 !important;
        color: #f3f4f6 !important;
    }
    html[data-theme="dark"] .select2-dropdown {
        background-color: #273142 !important;
        border-color: #323d4e !important;
    }
</style>

<div class="dashboard-main-body">
    <form action="<?php echo $form_action; ?>" method="post" enctype="multipart/form-data" class="w-100">
        <input type="hidden" name="id_kokurikuler" value="<?php echo $row ? $row->id_kokurikuler : ''; ?>">
        
        <div class="card mb-4">
            <div class="card-header bg-warning-900 d-flex justify-content-between align-items-center">
                <h6 class="text-light mb-0"><?php echo $row ? 'Edit Kegiatan Kokurikuler' : 'Tambah Kegiatan Kokurikuler Baru' ?></h6>
                <a href="<?php echo url('kokurikuler') ?>" class="btn btn-sm btn-outline-light radius-8 px-12">Kembali</a>
            </div>
            <div class="card-body">
                <div class="row gy-3">
                    
                    <!-- 1. Nama Kokurikuler & 2. Tahun Pelajaran -->
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Nama / Tema Kegiatan Kokurikuler <span class="text-danger">*</span></label>
                        <input type="text" name="nama_kokurikuler" class="form-control" value="<?php echo $row ? html_escape($row->nama_kokurikuler) : '' ?>" required placeholder="Contoh: Projek P5 - Kewirausahaan / Gaya Hidup Berkelanjutan">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Tahun Pelajaran / Semester <span class="text-danger">*</span></label>
                        <select name="id_tahun_pelajaran" class="form-select" required style="width: 100%;">
                            <?php foreach ($ta_list as $ta): ?>
                                <option value="<?php echo $ta->id_tahun_pelajaran ?>" <?php echo ($row && $row->id_tahun_pelajaran == $ta->id_tahun_pelajaran) || (!$row && $ta->status == 'Aktif') ? 'selected' : '' ?>>
                                    <?php echo html_escape($ta->tahun_pelajaran . ' (' . $ta->semester . ')') ?> <?php echo $ta->status == 'Aktif' ? '- (Aktif)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- 3. Penanggung Jawab & 4. Guru Pembimbing -->
                    <div class="col-md-6">
                        <label class="form-label fw-bold">Penanggung Jawab / Koordinator Utama <span class="text-danger">*</span></label>
                        <select name="id_ptk_penanggung_jawab" id="selectPenanggungJawab" class="form-control select2-single" required data-placeholder="-- Pilih Guru Penanggung Jawab --" style="width: 100%;">
                            <option value="">-- Pilih Guru Penanggung Jawab --</option>
                            <?php foreach ($ptk_list as $ptk): ?>
                                <option value="<?php echo $ptk->id_ptk ?>" <?php echo ($row && (int)$row->id_ptk_penanggung_jawab === (int)$ptk->id_ptk) ? 'selected' : '' ?>>
                                    <?php echo html_escape($ptk->nama_ptk) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="text-secondary-light text-xs mt-1 d-block">Koordinator utama yang bertanggung jawab atas kegiatan kokurikuler.</span>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Guru Pembimbing / Fasilitator (Dapat merangkap) <span class="text-danger">*</span></label>
                        <?php 
                        $selected_pembimbing = [];
                        if ($row && !empty($row->id_ptk_pembimbing)) {
                            $decoded = json_decode($row->id_ptk_pembimbing, true);
                            if (is_array($decoded)) {
                                $selected_pembimbing = array_map('intval', $decoded);
                            } else {
                                $selected_pembimbing = [(int) $row->id_ptk_pembimbing];
                            }
                        }
                        ?>
                        <select name="id_ptk_pembimbing[]" id="selectPembimbing" class="form-control select2" multiple required data-placeholder="Pilih satu atau lebih guru pembimbing..." style="width: 100%;">
                            <?php foreach ($ptk_list as $ptk): ?>
                                <option value="<?php echo $ptk->id_ptk ?>" <?php echo in_array((int)$ptk->id_ptk, $selected_pembimbing, true) ? 'selected' : '' ?>>
                                    <?php echo html_escape($ptk->nama_ptk) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="text-secondary-light text-xs mt-1 d-block">Guru pembimbing yang mendampingi dan turut menilai perkembangan siswa.</span>
                    </div>

                    <!-- 5. Target Rombel & 6. Logo -->
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold mb-0">Target Rombongan Belajar (Rombel) Sasaran</label>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-xs btn-outline-primary py-0 px-8 text-xs" id="btnSelectAllRombel">Pilih Semua</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-8 text-xs" id="btnClearRombel">Reset</button>
                            </div>
                        </div>
                        <?php 
                        $selected_rombels = [];
                        if ($row && !empty($row->target_rombel)) {
                            $decoded_rombel = json_decode($row->target_rombel, true);
                            if (is_array($decoded_rombel)) {
                                $selected_rombels = $decoded_rombel;
                            }
                        }
                        ?>
                        <select name="target_rombel[]" id="selectTargetRombel" class="form-control select2" multiple data-placeholder="Kosongkan untuk menyertakan SEMUA rombel aktif..." style="width: 100%;">
                            <?php foreach ($rombel_list as $r): ?>
                                <?php 
                                $r_val = is_object($r) ? $r->rombel_key : $r;
                                $r_label = is_object($r) ? $r->rombel_label : $r;
                                ?>
                                <option value="<?php echo html_escape($r_val) ?>" <?php echo in_array($r_val, $selected_rombels, true) ? 'selected' : '' ?>>
                                    <?php echo html_escape($r_label) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="text-secondary-light text-xs mt-1 d-block">
                            <em>Daftar rombel diambil dari <strong>Daftar Pembelajaran Aktif</strong>. Semua siswa di rombel sasaran akan otomatis terdaftar.</em>
                        </span>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-bold">Logo / Poster Kegiatan (Opsional)</label>
                        <input type="file" name="logo" class="form-control" accept="image/*">
                        <?php if ($row && !empty($row->logo)): ?>
                            <span class="text-xs text-secondary-light mt-1 d-block">
                                Logo saat ini: <a href="<?php echo url('uploads/kokurikuler/' . $row->logo) ?>" target="_blank" class="text-primary"><?php echo html_escape($row->logo) ?></a>
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- 7. Deskripsi -->
                    <div class="col-12">
                        <label class="form-label fw-bold">Deskripsi / Capaian Pembelajaran Kokurikuler</label>
                        <textarea name="keterangan" class="form-control" rows="3" placeholder="Tuliskan tujuan projek, dimensi profil pelajar pancasila, atau keterangan pelaksanaan..."><?php echo $row ? html_escape($row->keterangan) : '' ?></textarea>
                    </div>

                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h6 class="mb-1"><?php echo $row ? 'Periksa kembali data sebelum diperbarui' : 'Simpan informasi dasar kegiatan kokurikuler' ?></h6>
                    <p class="text-secondary-light mb-0 text-xs">Anggota siswa dan pengisian nilai evaluasi dapat diatur pada tombol aksi list utama.</p>
                </div>
                <div class="d-flex gap-2">
                    <a href="<?php echo url('kokurikuler') ?>" class="btn btn-secondary">Kembali</a>
                    <button type="submit" class="btn btn-primary-600 px-4">Simpan Konfigurasi</button>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include viewPath('includes/footer'); ?>

<!-- Load Select2 JS setelah jQuery bawaan tema selesai di-load di footer -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        if (typeof $.fn.select2 !== 'undefined') {
            $('#selectPenanggungJawab').select2({
                placeholder: "-- Pilih Guru Penanggung Jawab --",
                allowClear: true,
                width: '100%'
            });
            $('#selectPembimbing').select2({
                placeholder: "Pilih satu atau lebih guru pembimbing...",
                allowClear: true,
                width: '100%'
            });
            $('#selectTargetRombel').select2({
                placeholder: "Kosongkan untuk menyertakan SEMUA rombel aktif...",
                allowClear: true,
                width: '100%'
            });
        }

        // Tombol Pilih Semua Rombel
        $('#btnSelectAllRombel').on('click', function() {
            $('#selectTargetRombel > option').prop('selected', true);
            $('#selectTargetRombel').trigger('change');
        });

        // Tombol Kosongkan Rombel
        $('#btnClearRombel').on('click', function() {
            $('#selectTargetRombel > option').prop('selected', false);
            $('#selectTargetRombel').trigger('change');
        });
    });
</script>
