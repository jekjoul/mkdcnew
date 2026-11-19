<?php
defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">

    <!-- Page Header & Breadcrumb -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <h6 class="fw-semibold mb-0"><?php echo lang('general_setings') ?></h6>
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
            <li class="fw-medium text-secondary-light"><?php echo lang('general_setings') ?></li>
        </ul>
    </div>

    <div class="row gy-4">

        <!-- Sidebar Submenu Pengaturan -->
        <div class="col-lg-3">
            <?php include 'sidebar.php'; ?>
        </div>

        <!-- Form Pengaturan Umum -->
        <div class="col-lg-9">
            <div class="card border-0 shadow-sm radius-12 overflow-hidden">
                <div class="card-header bg-primary-600 d-flex flex-wrap align-items-center justify-content-between gap-3 py-3 px-4">
                    <h6 class="text-white mb-0 d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:tuning-bold" class="text-xl"></iconify-icon>
                        Konfigurasi Pengaturan Umum Sistem
                    </h6>
                </div>

                <?php echo form_open_multipart('settings/generalUpdate', [ 'class' => 'form-validate', 'autocomplete' => 'off', 'method' => 'post' ]); ?>
                <div class="card-body p-4">

                    <!-- Section 1: Regional & Waktu -->
                    <div class="mb-4">
                        <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                            <iconify-icon icon="solar:clock-circle-bold" class="text-primary-600 text-lg"></iconify-icon>
                            <h6 class="text-sm fw-semibold mb-0 text-dark">Zona Waktu & Bahasa</h6>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label class="form-label fw-semibold text-secondary-light" for="timezone">
                                        <?php echo lang('settings_timezone') ?>
                                        <span class="text-danger">*</span>
                                    </label>
                                    <select name="timezone" id="timezone" class="form-select select2 radius-8" required>
                                        <?php $tzlist = DateTimeZone::listIdentifiers(DateTimeZone::ALL); ?>
                                        <?php foreach ($tzlist as $key => $value): ?>
                                            <?php $sel = setting('timezone') == $value ? 'selected' : ''; ?>
                                            <option value="<?php echo $value ?>" <?php echo $sel ?>><?php echo $value ?></option>
                                        <?php endforeach ?>
                                    </select>
                                    <div class="text-xs text-secondary-light mt-1">Standar wilayah Indonesia: <code>Asia/Jakarta</code> (WIB).</div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label class="form-label fw-semibold text-secondary-light" for="default_lang">
                                        <?php echo lang('default_lang') ?>
                                        <span class="text-danger">*</span>
                                    </label>
                                    <select name="default_lang" id="default_lang" class="form-select select2 radius-8" required>
                                        <?php $langlist = supported_languages(); ?>
                                        <?php foreach ($langlist as $key => $value): ?>
                                            <?php $sel = setting('default_lang') == $key ? 'selected' : ''; ?>
                                            <option value="<?php echo $key ?>" <?php echo $sel ?>><?php echo $value->name . ' (' . $value->nativeName . ')' ?></option>
                                        <?php endforeach ?>
                                    </select>
                                    <div class="text-xs text-secondary-light mt-1">Bahasa antarmuka default bagi seluruh pengguna.</div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 2: Format Tanggal & Jam -->
                    <div class="mb-4 pt-3 border-top">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <iconify-icon icon="solar:calendar-date-bold" class="text-primary-600 text-lg"></iconify-icon>
                                <h6 class="text-sm fw-semibold mb-0 text-dark">Format Tanggal & Waktu</h6>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary radius-8 px-2 py-1 text-xs font-semibold d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalDateFormat">
                                <iconify-icon icon="solar:question-circle-linear" class="text-sm"></iconify-icon>
                                <span>Panduan Karakter Format</span>
                            </button>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label class="form-label fw-semibold text-secondary-light" for="date_format">
                                        <?php echo lang('settings_date_format') ?>
                                        <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <input type="text" class="form-control radius-8" name="date_format" id="date_format" value="<?php echo html_escape(setting('date_format') ?: 'd-m-Y') ?>" required placeholder="Contoh: d-m-Y" />
                                    </div>
                                    <?php 
                                        $cur_df = setting('date_format') ?: 'd-m-Y';
                                        $preview_date = @date($cur_df);
                                    ?>
                                    <div class="text-xs text-secondary-light mt-1">
                                        Preview hasil format: <span class="badge bg-neutral-100 text-neutral-800 font-monospace border"><?php echo html_escape($preview_date); ?></span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group mb-0">
                                    <label class="form-label fw-semibold text-secondary-light" for="datetime_format">
                                        <?php echo lang('settings_datetime_format') ?>
                                        <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <input type="text" class="form-control radius-8" name="datetime_format" id="datetime_format" value="<?php echo html_escape(setting('datetime_format') ?: 'd-m-Y H:i:s') ?>" required placeholder="Contoh: d-m-Y H:i:s" />
                                    </div>
                                    <?php 
                                        $cur_dtf = setting('datetime_format') ?: 'd-m-Y H:i:s';
                                        $preview_datetime = @date($cur_dtf);
                                    ?>
                                    <div class="text-xs text-secondary-light mt-1">
                                        Preview hasil format: <span class="badge bg-neutral-100 text-neutral-800 font-monospace border"><?php echo html_escape($preview_datetime); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section 3: Google reCAPTCHA -->
                    <div class="mb-2 pt-3 border-top">
                        <div class="d-flex align-items-center justify-content-between mb-3 pb-2 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <iconify-icon icon="solar:shield-check-bold" class="text-primary-600 text-lg"></iconify-icon>
                                <div>
                                    <h6 class="text-sm fw-semibold mb-0 text-dark"><?php echo lang('settings_g_recaptcha') ?></h6>
                                    <span class="text-xs text-secondary-light">Verifikasi bot untuk formulir login dan pendaftaran publik</span>
                                </div>
                            </div>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       role="switch" 
                                       name="google_recaptcha_enabled" 
                                       id="google_recaptcha_enabled" 
                                       value="ok" 
                                       <?php echo setting('google_recaptcha_enabled') == '1' ? 'checked' : '' ?> 
                                       style="cursor: pointer; width: 2.8em; height: 1.4em;">
                            </div>
                        </div>

                        <div id="recaptchaKeysContainer" class="<?php echo setting('google_recaptcha_enabled') == '1' ? '' : 'd-none'; ?>">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-group mb-0">
                                        <label class="form-label fw-semibold text-secondary-light" for="google_recaptcha_sitekey">
                                            <?php echo lang('settings_gr_sitekey') ?>
                                        </label>
                                        <input type="text" class="form-control radius-8 font-monospace text-xs" name="google_recaptcha_sitekey" id="google_recaptcha_sitekey" value="<?php echo html_escape(setting('google_recaptcha_sitekey')) ?>" placeholder="Masukkan Google reCAPTCHA Site Key" />
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="form-group mb-0">
                                        <label class="form-label fw-semibold text-secondary-light" for="google_recaptcha_secretkey">
                                            <?php echo lang('settings_gr_secretkey') ?>
                                        </label>
                                        <input type="text" class="form-control radius-8 font-monospace text-xs" name="google_recaptcha_secretkey" id="google_recaptcha_secretkey" value="<?php echo html_escape(setting('google_recaptcha_secretkey')) ?>" placeholder="Masukkan Google reCAPTCHA Secret Key" />
                                    </div>
                                </div>
                            </div>
                            <div class="alert alert-info border-0 radius-8 p-3 mt-3 d-flex align-items-start gap-2 bg-info-50 text-info-900 text-xs">
                                <iconify-icon icon="solar:info-circle-bold" class="text-info-600 text-base flex-shrink-0 mt-1"></iconify-icon>
                                <div>Dapatkan Site Key dan Secret Key melalui konsol admin <a href="https://www.google.com/recaptcha/admin" target="_blank" class="fw-semibold text-primary-600 text-decoration-underline">Google reCAPTCHA</a>. Pastikan domain aplikasi terdaftar pada whitelist domain.</div>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Card Footer Action -->
                <div class="card-footer bg-transparent border-top p-3 text-end">
                    <button type="submit" class="btn btn-primary px-4 py-2 radius-8 font-semibold">
                        <iconify-icon icon="solar:check-circle-bold" class="align-middle me-1 text-lg"></iconify-icon>
                        <?php echo lang('submit') ?>
                    </button>
                </div>
                <?php echo form_close(); ?>

            </div>
        </div>

    </div>

</div>

<!-- Modal Panduan Format Tanggal & Jam Bootstrap 5 -->
<div class="modal fade" id="modalDateFormat" tabindex="-1" aria-labelledby="modalDateFormatLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content radius-12 border-0 shadow">
            <div class="modal-header bg-base border-bottom py-3 px-4">
                <h6 class="modal-title text-md fw-semibold d-flex align-items-center gap-2" id="modalDateFormatLabel">
                    <iconify-icon icon="solar:calendar-date-bold" class="text-primary-600 text-lg"></iconify-icon>
                    Panduan Karakter Format Tanggal & Jam (PHP Date)
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-info border-0 radius-8 p-3 mb-3 d-flex align-items-start gap-2 bg-info-50 text-info-900 text-xs">
                    <iconify-icon icon="solar:info-circle-bold" class="text-info-600 text-base flex-shrink-0 mt-1"></iconify-icon>
                    <div>Format menggunakan fungsi standar <code>date()</code> PHP. Selengkapnya lihat di <a href="https://www.php.net/manual/en/function.date.php" target="_blank" class="fw-semibold text-primary-600 text-decoration-underline">Dokumentasi Resmi PHP Date</a>.</div>
                </div>

                <div class="table-responsive" style="max-height: 380px; overflow-y: auto;">
                    <table class="table table-bordered table-sm text-xs align-middle">
                        <thead class="table-light">
                            <tr>
                                <th style="width: 80px;" class="text-center">Karakter</th>
                                <th>Deskripsi</th>
                                <th style="width: 140px;">Contoh Hasil</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td class="text-center font-monospace fw-bold text-primary-600">d</td><td>Hari dalam sebulan (2 digit dengan angka 0 di depan: 01 s/d 31)</td><td><code><?php echo date('d'); ?></code></td></tr>
                            <tr><td class="text-center font-monospace fw-bold text-primary-600">j</td><td>Hari dalam sebulan tanpa angka 0 di depan (1 s/d 31)</td><td><code><?php echo date('j'); ?></code></td></tr>
                            <tr><td class="text-center font-monospace fw-bold text-primary-600">D</td><td>Nama hari tekstual singkat dalam bahasa Inggris (3 huruf: Mon, Tue)</td><td><code><?php echo date('D'); ?></code></td></tr>
                            <tr><td class="text-center font-monospace fw-bold text-primary-600">l</td><td>Nama hari lengkap dalam bahasa Inggris (Sunday, Monday, dst.)</td><td><code><?php echo date('l'); ?></code></td></tr>
                            <tr><td class="text-center font-monospace fw-bold text-primary-600">m</td><td>Bulan dalam setahun (2 digit dengan angka 0 di depan: 01 s/d 12)</td><td><code><?php echo date('m'); ?></code></td></tr>
                            <tr><td class="text-center font-monospace fw-bold text-primary-600">n</td><td>Bulan dalam setahun tanpa angka 0 di depan (1 s/d 12)</td><td><code><?php echo date('n'); ?></code></td></tr>
                            <tr><td class="text-center font-monospace fw-bold text-primary-600">M</td><td>Nama bulan tekstual singkat (Jan, Feb, Mar, dst.)</td><td><code><?php echo date('M'); ?></code></td></tr>
                            <tr><td class="text-center font-monospace fw-bold text-primary-600">F</td><td>Nama bulan lengkap dalam bahasa Inggris (January s/d December)</td><td><code><?php echo date('F'); ?></code></td></tr>
                            <tr><td class="text-center font-monospace fw-bold text-primary-600">Y</td><td>Tahun 4 digit lengkap (misal: 2026)</td><td><code><?php echo date('Y'); ?></code></td></tr>
                            <tr><td class="text-center font-monospace fw-bold text-primary-600">y</td><td>Tahun 2 digit belakang (misal: 26)</td><td><code><?php echo date('y'); ?></code></td></tr>
                            <tr><td class="text-center font-monospace fw-bold text-primary-600">H</td><td>Format jam 24-jam dengan angka 0 di depan (00 s/d 23)</td><td><code><?php echo date('H'); ?></code></td></tr>
                            <tr><td class="text-center font-monospace fw-bold text-primary-600">h</td><td>Format jam 12-jam dengan angka 0 di depan (01 s/d 12)</td><td><code><?php echo date('h'); ?></code></td></tr>
                            <tr><td class="text-center font-monospace fw-bold text-primary-600">i</td><td>Menit dengan angka 0 di depan (00 s/d 59)</td><td><code><?php echo date('i'); ?></code></td></tr>
                            <tr><td class="text-center font-monospace fw-bold text-primary-600">s</td><td>Detik dengan angka 0 di depan (00 s/d 59)</td><td><code><?php echo date('s'); ?></code></td></tr>
                            <tr><td class="text-center font-monospace fw-bold text-primary-600">A</td><td>Tanda AM atau PM huruf kapital</td><td><code><?php echo date('A'); ?></code></td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-top py-2 px-4">
                <button type="button" class="btn btn-secondary btn-sm radius-8 px-3" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>

<script>
$(document).ready(function() {
    if ($.fn.validate) {
        $('.form-validate').validate();
    }

    if ($.fn.select2) {
        $('.select2').select2({
            width: '100%'
        });
    }

    // Toggle ReCAPTCHA input visibility
    $('#google_recaptcha_enabled').on('change', function() {
        if ($(this).is(':checked')) {
            $('#recaptchaKeysContainer').removeClass('d-none').hide().slideDown(250);
        } else {
            $('#recaptchaKeysContainer').slideUp(250, function() {
                $(this).addClass('d-none');
            });
        }
    });
});
</script>
