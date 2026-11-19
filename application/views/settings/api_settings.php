<?php
defined('BASEPATH') OR exit('No direct script access allowed'); ?>

<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <div class="row gy-4">
        
        <!-- Sidebar Menu Pengaturan -->
        <div class="col-lg-3">
            <?php include 'sidebar.php'; ?>
        </div>
        
        <!-- Form Pengaturan API -->
        <div class="col-lg-9">
            <div class="card">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3 bg-primary-600">
                    <h6 class="text-light mb-0">
                        <iconify-icon icon="solar:settings-linear" class="text-lg align-middle mr-1"></iconify-icon>
                        Pengaturan Integrasi API
                    </h6>
                </div>
                
                <?php echo form_open('settings/apiSettingsUpdate', [ 'class' => 'form-validate', 'autocomplete' => 'off', 'method' => 'post' ]); ?>
                <div class="card-body">

                    <!-- Identitas Aplikasi -->
                    <div class="mb-4">
                        <h6 class="text-primary-600 mb-2">
                            <iconify-icon icon="solar:info-circle-linear" class="align-middle"></iconify-icon>
                            Identitas Aplikasi
                        </h6>
                        <hr class="mt-1 mb-3">
                        
                        <div class="form-group mb-3">
                            <label class="form-label fw-semibold text-secondary-light" for="company_name">Nama Aplikasi <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="company_name" id="company_name" value="<?php echo htmlspecialchars(setting('company_name'), ENT_QUOTES, 'UTF-8') ?>" required placeholder="Masukkan nama aplikasi" />
                            <div class="text-xs text-secondary-light mt-1">Nama ini digunakan sebagai judul situs (site title), halaman login, dan subjek email sistem.</div>
                        </div>
                    </div>
                    
                    <!-- Google Auth API -->
                    <div class="mb-3">
                        <h6 class="text-primary-600 mb-2">
                            <iconify-icon icon="logos:google-icon" class="align-middle mr-1"></iconify-icon>
                            Google Authentication API
                        </h6>
                        <hr class="mt-1 mb-3">

                        <div class="form-group mb-3">
                            <label class="form-label fw-semibold text-secondary-light" for="google_client_id">Google Client ID</label>
                            <input type="text" class="form-control" name="google_client_id" id="google_client_id" value="<?php echo htmlspecialchars(setting('google_client_id'), ENT_QUOTES, 'UTF-8') ?>" placeholder="Masukkan Google Client ID" />
                            <div class="text-xs text-secondary-light mt-1">ID Klien Google OAuth 2.0 untuk integrasi login Google.</div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="form-label fw-semibold text-secondary-light" for="google_client_secret">Google Client Secret</label>
                            <input type="text" class="form-control" name="google_client_secret" id="google_client_secret" value="<?php echo htmlspecialchars(setting('google_client_secret'), ENT_QUOTES, 'UTF-8') ?>" placeholder="Masukkan Google Client Secret" />
                            <div class="text-xs text-secondary-light mt-1">Kredensial rahasia Google API. Pastikan Authorized Redirect URI di Google Console diatur ke: <code><?php echo site_url('login/google_callback'); ?></code></div>
                        </div>
                    </div>

                    <!-- Google AI API -->
                    <div class="mb-3">
                        <h6 class="text-primary-600 mb-2">
                            <iconify-icon icon="logos:google-gemini" class="align-middle mr-1"></iconify-icon>
                            Google AI (Gemini) API
                        </h6>
                        <hr class="mt-1 mb-3">

                        <div class="form-group mb-3">
                            <label class="form-label fw-semibold text-secondary-light" for="google_ai_api_key">Google AI API Key</label>
                            <input type="text" class="form-control" name="google_ai_api_key" id="google_ai_api_key" value="<?php echo htmlspecialchars(setting('google_ai_api_key'), ENT_QUOTES, 'UTF-8') ?>" placeholder="Masukkan Google AI API Key" />
                            <div class="text-xs text-secondary-light mt-1">API Key Google AI Studio (Gemini Pro/Flash) untuk pembuatan agenda harian otomatis.</div>
                        </div>

                        <div class="form-group mb-3">
                            <label class="form-label fw-semibold text-secondary-light" for="google_ai_model">Pilih Model Gemini AI</label>
                            <?php $curr_model = setting('google_ai_model') ?: 'auto'; ?>
                            <select class="form-select form-control" name="google_ai_model" id="google_ai_model">
                                <option value="auto" <?php echo ($curr_model === 'auto' || empty($curr_model)) ? 'selected' : ''; ?>>Otomatis (Hierarki Cerdas & Auto-Fallback Bertingkat) - DIREKOMENDASIKAN</option>
                                <option value="gemini-4-argon" <?php echo $curr_model === 'gemini-4-argon' ? 'selected' : ''; ?>>Gemini 4 Argon (Reasoning Kompleks / Flagship)</option>
                                <option value="gemini-pro-latest" <?php echo $curr_model === 'gemini-pro-latest' ? 'selected' : ''; ?>>Gemini Pro Latest (Versi Pro Terkini)</option>
                                <option value="gemini-3.1-pro-preview" <?php echo $curr_model === 'gemini-3.1-pro-preview' ? 'selected' : ''; ?>>Gemini 3.1 Pro Preview</option>
                                <option value="gemini-3.8-flash" <?php echo $curr_model === 'gemini-3.8-flash' ? 'selected' : ''; ?>>Gemini 3.8 Flash (Model Flash Terbaru)</option>
                                <option value="gemini-3.7-flash" <?php echo $curr_model === 'gemini-3.7-flash' ? 'selected' : ''; ?>>Gemini 3.7 Flash (Kinerja Unggulan)</option>
                                <option value="gemini-3.6-flash" <?php echo $curr_model === 'gemini-3.6-flash' ? 'selected' : ''; ?>>Gemini 3.6 Flash (Sangat Responsif)</option>
                                <option value="gemini-3.5-flash" <?php echo $curr_model === 'gemini-3.5-flash' ? 'selected' : ''; ?>>Gemini 3.5 Flash (Stabil & Teruji)</option>
                                <option value="gemini-flash-latest" <?php echo $curr_model === 'gemini-flash-latest' ? 'selected' : ''; ?>>Gemini Flash Latest (Otomatis Versi Flash Terbaru)</option>
                                <option value="gemini-3.5-flash-lite" <?php echo $curr_model === 'gemini-3.5-flash-lite' ? 'selected' : ''; ?>>Gemini 3.5 Flash Lite (Hemat Kuota & Cepat)</option>
                                <option value="gemini-flash-lite-latest" <?php echo $curr_model === 'gemini-flash-lite-latest' ? 'selected' : ''; ?>>Gemini Flash Lite Latest (Versi Lite Terkini)</option>
                                <option value="gemini-3.1-flash-lite" <?php echo $curr_model === 'gemini-3.1-flash-lite' ? 'selected' : ''; ?>>Gemini 3.1 Flash Lite</option>
                                <option value="gemini-3-flash-preview" <?php echo $curr_model === 'gemini-3-flash-preview' ? 'selected' : ''; ?>>Gemini 3 Flash Preview</option>
                            </select>
                            <div class="text-xs text-secondary-light mt-1">
                                Pilihan <strong>Otomatis</strong> akan memprioritaskan model tercanggih/terbaru. Jika limit kuota habis (HTTP 429), model tidak tersedia (HTTP 404), atau sedang sibuk (HTTP 503), sistem otomatis beralih bertingkat ke model di bawahnya sampai dokumen berhasil dibuat.
                            </div>
                        </div>
                    </div>

                    <!-- Integrasi Mesin Sidik Jari -->
                    <div class="mb-3">
                        <h6 class="text-primary-600 mb-2">
                            <iconify-icon icon="lucide:fingerprint" class="align-middle mr-1 text-lg"></iconify-icon>
                            Integrasi Mesin Sidik Jari (Fingerprint)
                        </h6>
                        <hr class="mt-1 mb-3">

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold text-secondary-light" for="fingerprint_api_url">URL Endpoint API Server Online</label>
                                <div class="input-group">
                                    <input type="text" class="form-control bg-light" name="fingerprint_api_url" id="fingerprint_api_url" value="<?php echo url('api/presensi') ?>" readonly />
                                    <button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('fingerprint_api_url').value); alert('URL disalin!')">
                                        Salin
                                    </button>
                                </div>
                                <div class="text-xs text-secondary-light mt-1">Gunakan URL ini pada file <code>config.json</code> di komputer lokal sekolah.</div>
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold text-secondary-light" for="fingerprint_api_token">API Token Keamanan</label>
                                <div class="input-group">
                                    <input type="text" class="form-control bg-light" name="fingerprint_api_token" id="fingerprint_api_token" value="<?php echo $api_token ?>" readonly />
                                    <button class="btn btn-outline-secondary" type="button" onclick="navigator.clipboard.writeText(document.getElementById('fingerprint_api_token').value); alert('Token disalin!')">
                                        Salin
                                    </button>
                                </div>
                                <div class="text-xs text-secondary-light mt-1">Token rahasia untuk otentikasi koneksi antara komputer lokal dan server online.</div>
                            </div>
                        </div>
                    </div>

                </div>
                
                <div class="card-footer text-end bg-transparent border-top-0 pt-0 pb-24 px-24">
                    <button type="submit" class="btn btn-primary-600 px-24 py-11 radius-8"><i class="fa fa-save mr-1"></i> Simpan Pengaturan API</button>
                </div>

                <?php echo form_close(); ?>
            </div>
        </div>

    </div>
</div>

<?php include viewPath('includes/footer'); ?>
