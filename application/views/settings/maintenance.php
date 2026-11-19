<?php
defined('BASEPATH') or exit('No direct script access allowed'); ?>

<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <h6 class="fw-semibold mb-0">Mode Maintenance & Pemeliharaan</h6>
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
            <li class="fw-medium text-secondary-light">Mode Maintenance</li>
        </ul>
    </div>

    <div class="row gy-4">
        <div class="col-lg-3">
            <?php include 'sidebar.php'; ?>
        </div>
        <div class="col-lg-9">

            <!-- Card 1: Mode Perbaikan Sistem (Global Maintenance Mode) -->
            <div class="card border-0 shadow-sm radius-12 mb-24 overflow-hidden">
                <div class="card-header bg-primary-600 d-flex flex-wrap align-items-center justify-content-between gap-3 py-3 px-4">
                    <div class="d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:wrench-bold" class="text-white text-xl"></iconify-icon>
                        <h6 class="text-white mb-0">Mode Perbaikan Sistem (Global)</h6>
                    </div>
                    <?php if (setting('maintenance_mode') == '1'): ?>
                        <span class="badge bg-warning-600 text-white px-3 py-1 radius-4 font-semibold shadow-sm">
                            <iconify-icon icon="solar:danger-triangle-bold" class="align-middle me-1"></iconify-icon>
                            Sistem Sedang Dikunci (Maintenance Aktif)
                        </span>
                    <?php else: ?>
                        <span class="badge bg-success-600 text-white px-3 py-1 radius-4 font-semibold shadow-sm">
                            <iconify-icon icon="solar:check-circle-bold" class="align-middle me-1"></iconify-icon>
                            Beroperasi Normal
                        </span>
                    <?php endif; ?>
                </div>

                <div class="card-body p-4">
                    <?php if (setting('maintenance_mode') == '1'): ?>
                        <div class="alert alert-warning d-flex align-items-center gap-2 border-0 radius-8 mb-3 py-2 px-3 bg-warning-50 text-warning-900 text-xs">
                            <iconify-icon icon="solar:danger-triangle-bold" class="text-lg text-warning-700 flex-shrink-0"></iconify-icon>
                            <span><strong>Mode Global Aktif:</strong> Akses non-admin dialihkan ke layar pemeliharaan 503. Administrator tetap memiliki akses penuh.</span>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info d-flex align-items-center gap-2 border-0 radius-8 mb-3 py-2 px-3 bg-info-50 text-info-900 text-xs">
                            <iconify-icon icon="solar:info-circle-bold" class="text-lg text-info-600 flex-shrink-0"></iconify-icon>
                            <span>Kunci total sistem untuk update besar, atau atur perbaikan per menu pada seksi <strong>Pemeliharaan Per Fitur</strong> di bawah.</span>
                        </div>
                    <?php endif; ?>

                    <?php echo form_open('settings/maintenanceUpdate', ['class' => 'form-validate', 'autocomplete' => 'off']); ?>
                    <input type="hidden" name="feature_maintenance_submitted" value="0">

                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label fw-semibold text-secondary-light" for="maintenance_mode">Status Mode Maintenance Global</label>
                            <select name="maintenance_mode" id="maintenance_mode" class="form-select radius-8">
                                <option value="0" <?php echo setting('maintenance_mode') != '1' ? 'selected' : '' ?>>Non-Aktif (Sistem Beroperasi Normal untuk Semua Pengguna)</option>
                                <option value="1" <?php echo setting('maintenance_mode') == '1' ? 'selected' : '' ?>>Aktif (Kunci Sistem: Hanya Administrator yang Bisa Akses)</option>
                            </select>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-semibold text-secondary-light" for="maintenance_message">Pesan / Keterangan Perbaikan untuk Pengunjung</label>
                            <?php 
                                $def_msg = "Sistem Manajemen Data Center (MKDC) saat ini sedang dalam peningkatan performa dan pemeliharaan berkala untuk meningkatkan kualitas layanan.\nMohon maaf atas ketidaknyamanan Anda. Kami akan segera kembali.";
                                $cur_msg = setting('maintenance_message');
                                if (empty($cur_msg)) $cur_msg = $def_msg;
                            ?>
                            <textarea name="maintenance_message" id="maintenance_message" class="form-control radius-8" rows="3" placeholder="<?php echo html_escape($def_msg); ?>"><?php echo html_escape($cur_msg); ?></textarea>
                            <div class="text-xs text-secondary-light mt-1">Pesan ini akan tampil di tengah layar perbaikan sistem bagi pengguna umum.</div>
                        </div>

                        <div class="col-md-12">
                            <label class="form-label fw-semibold text-secondary-light" for="maintenance_until">Estimasi Waktu Selesai (Opsional)</label>
                            <?php 
                                $until_val = setting('maintenance_until');
                                $until_formatted = !empty($until_val) ? date('Y-m-d\TH:i', strtotime($until_val)) : '';
                            ?>
                            <input type="datetime-local" class="form-control radius-8" name="maintenance_until" id="maintenance_until" value="<?php echo $until_formatted; ?>" />
                            <div class="text-xs text-secondary-light mt-1">Jika diisi, waktu estimasi selesai dan hitung mundur akan ditampilkan kepada pengunjung. Kosongkan jika waktu belum dapat dipastikan.</div>
                        </div>

                        <div class="col-12 mt-4 text-end">
                            <button type="submit" class="btn btn-primary px-4 py-2 radius-8 font-semibold">
                                <iconify-icon icon="solar:check-circle-bold" class="align-middle me-1 text-lg"></iconify-icon>
                                Simpan Mode Global
                            </button>
                        </div>
                    </div>
                    <?php echo form_close(); ?>
                </div>
            </div>

            <!-- Card 2: Mode Pemeliharaan Per Fitur (Sidebar Menu) -->
            <div class="card border-0 shadow-sm radius-12 overflow-hidden">
                <div class="card-header bg-base border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3 py-3 px-4">
                    <div>
                        <h6 class="text-md fw-semibold mb-1 d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:widget-add-bold" class="text-primary-600 text-xl"></iconify-icon>
                            Pemeliharaan Parsial Per Fitur (Sidebar Menu)
                        </h6>
                        <span class="text-xs text-secondary-light">Aktifkan perbaikan hanya untuk menu/modul tertentu tanpa harus mematikan seluruh aplikasi.</span>
                    </div>

                    <div class="d-flex align-items-center gap-2">
                        <?php 
                            $maint_arr = !empty($feature_maintenance) ? $feature_maintenance : [];
                            $active_count = count(array_filter($maint_arr));
                            $total_features = !empty($feature_list) ? count($feature_list) : 0;
                        ?>
                        <span id="activeMaintenanceCounter" class="badge <?php echo $active_count > 0 ? 'bg-warning-600' : 'bg-success-600'; ?> text-white px-3 py-1 radius-4 font-semibold shadow-sm">
                            <?php echo $active_count; ?> Fitur Sedang Maintenance
                        </span>
                    </div>
                </div>

                <div class="card-body p-4">
                    <!-- Search Filter Box -->
                    <div class="row align-items-center justify-content-between g-3 mb-4">
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text bg-base border-end-0 radius-8"><iconify-icon icon="solar:magnifer-linear"></iconify-icon></span>
                                <input type="text" id="searchFeatureInput" class="form-control border-start-0 radius-8" placeholder="Cari nama menu atau modul..." autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-6 text-md-end text-xs text-secondary-light">
                            <iconify-icon icon="solar:info-circle-bold" class="text-primary-600 align-middle"></iconify-icon>
                            Perubahan tombol switch langsung tersimpan otomatis ke database.
                        </div>
                    </div>

                    <?php echo form_open('settings/maintenanceUpdate', ['class' => 'form-validate', 'id' => 'formFeatureMaintenance', 'autocomplete' => 'off']); ?>
                    <input type="hidden" name="feature_maintenance_submitted" value="1">

                    <?php 
                        $grouped_features = [];
                        if (!empty($feature_list)) {
                            foreach ($feature_list as $f_key => $f_data) {
                                $grp = !empty($f_data['group']) ? $f_data['group'] : 'Modul Lainnya';
                                $grouped_features[$grp][$f_key] = $f_data;
                            }
                        }
                    ?>

                    <div id="featureModulesContainer">
                        <?php foreach ($grouped_features as $group_name => $items): ?>
                            <div class="feature-group-section mb-4">
                                <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                                    <iconify-icon icon="solar:folder-with-files-bold" class="text-primary-600 text-lg"></iconify-icon>
                                    <h6 class="text-sm fw-semibold mb-0 text-uppercase tracking-wide text-secondary-light"><?php echo html_escape($group_name); ?></h6>
                                    <span class="badge bg-light text-secondary-light text-xs"><?php echo count($items); ?> Menu</span>
                                </div>

                                <div class="row g-3">
                                    <?php foreach ($items as $f_key => $f_item): 
                                        $is_active = !empty($feature_maintenance[$f_key]) && $feature_maintenance[$f_key] == 1;
                                        $f_icon = !empty($f_item['icon']) ? $f_item['icon'] : 'solar:widget-2-linear';
                                        $f_desc = !empty($f_item['description']) ? $f_item['description'] : (!empty($f_item['url']) ? 'Rute: ' . $f_item['url'] : 'Menu ' . $f_item['title']);
                                    ?>
                                        <div class="col-xl-6 col-12 feature-item-wrapper" data-feature-title="<?php echo strtolower(html_escape($f_item['title'] . ' ' . $f_desc . ' ' . $f_key)); ?>">
                                            <div class="feature-card p-3 border radius-12 h-100 d-flex flex-column justify-content-between transition-all <?php echo $is_active ? 'border-warning-300 bg-warning-50/20' : 'border-neutral-200 bg-base'; ?>" id="card_<?php echo $f_key; ?>">
                                                <div class="d-flex align-items-start justify-content-between gap-3 mb-2">
                                                    <div class="d-flex align-items-center gap-3">
                                                        <div class="w-40-px h-40-px radius-8 d-flex align-items-center justify-content-center flex-shrink-0 <?php echo $is_active ? 'bg-warning-100 text-warning-700' : 'bg-primary-50 text-primary-600'; ?>" id="icon_<?php echo $f_key; ?>">
                                                            <iconify-icon icon="<?php echo html_escape($f_icon); ?>" class="text-xl"></iconify-icon>
                                                        </div>
                                                        <div>
                                                            <h6 class="text-sm fw-semibold mb-1 text-dark"><?php echo html_escape($f_item['title']); ?></h6>
                                                            <p class="text-xs text-secondary-light mb-0"><?php echo html_escape($f_desc); ?></p>
                                                        </div>
                                                    </div>

                                                    <div class="form-check form-switch m-0">
                                                        <input class="form-check-input switch-feature-maint" 
                                                               type="checkbox" 
                                                               role="switch"
                                                               id="switch_<?php echo $f_key; ?>" 
                                                               name="feature_maintenance[<?php echo $f_key; ?>]" 
                                                               value="1" 
                                                               data-feature="<?php echo $f_key; ?>"
                                                               <?php echo $is_active ? 'checked' : ''; ?>
                                                               style="cursor: pointer; width: 2.8em; height: 1.4em;">
                                                    </div>
                                                </div>

                                                <div class="d-flex align-items-center justify-content-between pt-2 border-top border-neutral-100 mt-2">
                                                    <span class="text-2xs text-secondary-light font-monospace">Key: <?php echo $f_key; ?></span>
                                                    <span class="badge <?php echo $is_active ? 'bg-warning-600' : 'bg-success-600'; ?> text-white text-2xs px-2 py-1 radius-4 font-semibold" id="badge_<?php echo $f_key; ?>">
                                                        <?php echo $is_active ? 'Sedang Maintenance' : 'Normal (Aktif)'; ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div id="noFeatureFound" class="alert alert-light text-center py-4 border radius-12 d-none">
                        <iconify-icon icon="solar:magnifer-linear" class="text-3xl text-secondary-light mb-2"></iconify-icon>
                        <div class="text-sm fw-semibold text-secondary-light">Tidak ada menu atau modul yang sesuai dengan kata kunci pencarian.</div>
                    </div>

                    <div class="d-flex align-items-center justify-content-between pt-3 border-top mt-4">
                        <span class="text-xs text-secondary-light">
                            Tips: Anda dapat menonaktifkan maintenance sewaktu-waktu tanpa perlu restart server.
                        </span>
                        <button type="submit" class="btn btn-outline-primary px-4 py-2 radius-8 font-semibold">
                            <iconify-icon icon="solar:diskette-bold" class="align-middle me-1"></iconify-icon>
                            Simpan Seluruh Status
                        </button>
                    </div>

                    <?php echo form_close(); ?>
                </div>
            </div>

        </div>
    </div>

</div>

<?php include viewPath('includes/footer'); ?>

<script>
$(document).ready(function() {
    // 1. Live Realtime Search
    $('#searchFeatureInput').on('keyup', function() {
        var query = $(this).val().toLowerCase().trim();
        var matchCount = 0;

        $('.feature-item-wrapper').each(function() {
            var featureText = $(this).attr('data-feature-title') || '';
            if (featureText.indexOf(query) !== -1 || query === '') {
                $(this).show();
                matchCount++;
            } else {
                $(this).hide();
            }
        });

        // Hide/show group sections if all children hidden
        $('.feature-group-section').each(function() {
            var visibleChildren = $(this).find('.feature-item-wrapper:visible').length;
            if (visibleChildren === 0) {
                $(this).hide();
            } else {
                $(this).show();
            }
        });

        if (matchCount === 0 && query !== '') {
            $('#noFeatureFound').removeClass('d-none');
        } else {
            $('#noFeatureFound').addClass('d-none');
        }
    });

    // 2. AJAX Toggle Switch Status Fitur Realtime
    $('.switch-feature-maint').on('change', function() {
        var switchEl = $(this);
        var featureKey = switchEl.data('feature');
        var isChecked = switchEl.is(':checked');
        var cardBox = $('#card_' + featureKey);
        var badgeEl = $('#badge_' + featureKey);
        var iconBox = $('#icon_' + featureKey);

        switchEl.prop('disabled', true);

        $.ajax({
            url: '<?php echo url("settings/toggle_feature_maintenance"); ?>',
            type: 'POST',
            dataType: 'json',
            data: {
                feature_key: featureKey,
                feature: featureKey,
                status: isChecked ? 1 : 0,
                '<?php echo $this->security->get_csrf_token_name(); ?>': '<?php echo $this->security->get_csrf_hash(); ?>'
            },
            success: function(res) {
                switchEl.prop('disabled', false);
                if (res && res.status === 'success') {
                    if (res.is_active) {
                        badgeEl.removeClass('bg-success-600').addClass('bg-warning-600').text('Sedang Maintenance');
                        iconBox.removeClass('bg-primary-50 text-primary-600').addClass('bg-warning-100 text-warning-700');
                        cardBox.addClass('border-warning-300 bg-warning-50/20');
                    } else {
                        badgeEl.removeClass('bg-warning-600').addClass('bg-success-600').text('Normal (Aktif)');
                        iconBox.removeClass('bg-warning-100 text-warning-700').addClass('bg-primary-50 text-primary-600');
                        cardBox.removeClass('border-warning-300 bg-warning-50/20');
                    }
                    
                    var activeCount = $('.switch-feature-maint:checked').length;
                    var counterEl = $('#activeMaintenanceCounter');
                    counterEl.text(activeCount + ' Fitur Sedang Maintenance');
                    if (activeCount > 0) {
                        counterEl.removeClass('bg-success-600').addClass('bg-warning-600');
                    } else {
                        counterEl.removeClass('bg-warning-600').addClass('bg-success-600');
                    }

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: res.is_active ? 'warning' : 'success',
                            title: res.message,
                            showConfirmButton: false,
                            timer: 2500,
                            timerProgressBar: true
                        });
                    }
                } else {
                    switchEl.prop('checked', !isChecked);
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({ 
                            icon: 'error', 
                            title: 'Gagal', 
                            text: (res && res.message) ? res.message : 'Terjadi kesalahan sistem saat memperbarui status.' 
                        });
                    }
                }
            },
            error: function(xhr) {
                switchEl.prop('disabled', false);
                switchEl.prop('checked', !isChecked);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ 
                        icon: 'error', 
                        title: 'Koneksi Gagal', 
                        text: 'Gagal menghubungi server untuk mengubah status maintenance fitur.' 
                    });
                }
            }
        });
    });
});
</script>
