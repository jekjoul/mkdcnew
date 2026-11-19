<?php
$this->load->helper('text');
defined('BASEPATH') or exit('No direct script access allowed');

// Normalisasi input view: beberapa query mengembalikan array, view memakai property.
if (is_array($item)) {
    $item = (object) $item;
}

if (!isset($fase_info) || !isset($master_cp_list) || !isset($perangkat_ganjil) || !isset($perangkat_genap)) {
    $CI =& get_instance();
    $CI->load->model('Perangkat_pembelajaran_model', 'perangkat_model');
    if (!isset($fase_info)) {
        $fase_info = $CI->perangkat_model->getFaseByTingkat($item->id_tingkat_sekolah);
    }
    if (!isset($master_cp_list)) {
        $master_cp_list = $CI->perangkat_model->getCpListByTingkatMapel($item->id_tingkat_sekolah, $item->id_mapel, $item->nama_mapel);
    }
    if (!isset($perangkat_ganjil)) {
        $perangkat_ganjil = (strtolower($item->semester) === 'ganjil') ? $perangkat : $CI->perangkat_model->getPerangkatByMapelSemester($item->id_pembelajaran_mapel, 'Ganjil');
    }
    if (!isset($perangkat_genap)) {
        $perangkat_genap = (strtolower($item->semester) === 'genap') ? $perangkat : $CI->perangkat_model->getPerangkatByMapelSemester($item->id_pembelajaran_mapel, 'Genap');
    }
}

$has_cp = ($perangkat && (!empty($perangkat->file_cp) || !empty($perangkat->file_cp_atp)));
$has_atp = ($perangkat && (!empty($perangkat->file_atp) || !empty($perangkat->file_cp_atp)));
$has_kktp = ($perangkat && !empty($perangkat->file_kktp));
$can_generate_rangkuman = ($has_cp && $has_atp && $has_kktp);
$has_rangkuman = ($perangkat && !empty($perangkat->rangkuman_ai));
?>
<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <?php if ($this->session->flashdata('alert')): ?>
        <div class="card border-0 shadow-sm radius-12 mb-24 ai-result-alert ai-result-alert-<?php echo html_escape($this->session->flashdata('alert-type') ?: 'info'); ?>" role="alert">
            <div class="card-body d-flex align-items-start gap-12 p-16">
                <iconify-icon icon="solar:danger-circle-bold" class="text-danger text-xl flex-shrink-0"></iconify-icon>
                <div class="ai-result-alert-text"><?php echo $this->session->flashdata('alert'); ?></div>
                <button type="button" class="btn-close ms-auto flex-shrink-0" data-bs-dismiss="alert" aria-label="Tutup"></button>
            </div>
        </div>
    <?php endif; ?>
    <style>
        .ai-result-alert { display: block !important; overflow: visible !important; }
        .ai-result-alert-text { min-width: 0; flex: 1 1 auto; white-space: normal; overflow-wrap: anywhere; word-break: break-word; line-height: 1.6; }
        .ai-result-alert-danger { background: #fff1f2; border: 1px solid #fecdd3 !important; color: #9f1239; }
        .ai-result-alert-success { background: #f0fdf4; border: 1px solid #bbf7d0 !important; color: #166534; }
    </style>
    <style>
        .btn-outline-primary {
            color: #7c3aed !important;
            border-color: #7c3aed !important;
        }
        .btn-outline-primary:hover {
            background-color: #7c3aed !important;
            color: #fff !important;
        }
        .btn-primary-600 {
            background-color: #7c3aed !important;
            border-color: #7c3aed !important;
        }
        .btn-primary-600:hover {
            background-color: #6d28d9 !important;
            border-color: #6d28d9 !important;
        }
        .text-primary-600 {
            color: #7c3aed !important;
        }
        .bg-primary-50 {
            background-color: rgba(139, 92, 246, 0.12) !important;
        }
    </style>
    <!-- Header Card -->
    <div class="card mb-24 border-0 shadow-sm radius-12 overflow-hidden">
        <div class="card-header bg-warning-900 p-24 text-light d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h6 class="text-light mb-1">Perangkat & Agenda Pembelajaran</h6>
                <p class="text-light text-sm mb-0">
                    <?php echo html_escape($item->nama_mapel . ' — ' . trim($item->nama_lembaga . ' ' . $item->nama_tingkat . ' ' . $item->nama_rombel)) ?>
                </p>
            </div>
            <a href="<?php echo $back_url ?>" class="btn btn-sm btn-outline-light radius-8 px-16 py-8">
                <iconify-icon icon="solar:arrow-left-linear" class="me-1"></iconify-icon> Kembali
            </a>
        </div>
        <div class="card-body p-24">
            <div class="row gy-3">
                <div class="col-md-3">
                    <span class="text-secondary-light text-xs d-block mb-4">Tahun Ajaran / Semester</span>
                    <strong class="text-primary-light"><?php echo html_escape($item->tahun_pelajaran . ' (' . $item->semester . ')') ?></strong>
                </div>
                <div class="col-md-3">
                    <span class="text-secondary-light text-xs d-block mb-4">Guru Pengampu</span>
                    <strong class="text-primary-light"><?php echo html_escape($item->nama_ptk ?: '-') ?></strong>
                </div>
                <div class="col-md-3">
                    <span class="text-secondary-light text-xs d-block mb-4">Jadwal Kelas</span>
                    <strong class="text-primary-light">
                        <?php
                        $schedules = $this->db->get_where('jadwal_pelajaran_item', [
                            'id_pembelajaran' => $item->id_pembelajaran,
                            'id_mapel' => $item->id_mapel
                        ])->result();
                        if (!empty($schedules)) {
                            $days = array_unique(array_column($schedules, 'hari'));
                            echo implode(', ', array_map('ucfirst', $days));
                        } else {
                            echo '<span class="text-danger text-sm">Jadwal belum dibuat</span>';
                        }
                        ?>
                    </strong>
                </div>
                <div class="col-md-3">
                    <span class="text-secondary-light text-xs d-block mb-4">Kalender Hari Aktif</span>
                    <strong class="text-primary-light">
                        <?php
                        $active_days_count = $this->db->where('id_tahun_pelajaran', $item->id_tahun_pelajaran)
                            ->where_in('status', ['Efektif', 'Daring', 'Luar Kelas'])
                            ->get('pembelajaran_hari_efektif')->num_rows();
                        if ($active_days_count > 0) {
                            echo $active_days_count . ' Hari Efektif';
                        } else {
                            echo '<span class="text-danger text-sm">Kalender akademik belum diset</span>';
                        }
                        ?>
                    </strong>
                </div>
            </div>
        </div>
    </div>
<?php
$CI =& get_instance();
$CI->load->library('GoogleDrive_Helper');
$is_central = $CI->googledrive_helper->isCentralEnabled();
$is_school_connected = $CI->googledrive_helper->isSchoolConnected();
$is_google_connected = $is_central ? $is_school_connected : $CI->googledrive_helper->isTokenValid();
$token_remaining = $CI->googledrive_helper->getTokenRemainingSeconds();
$school_email = setting('google_drive_school_account_email');
$drive_disabled_msg = $is_central 
    ? 'Google Drive Sekolah belum terhubung oleh Administrator' 
    : 'Akun Google Drive belum terhubung / sesi login habis';
?>

    <?php if ($is_central): ?>
        <?php if ($is_school_connected): ?>
            <div class="alert alert-success bg-success-50 border-success-200 radius-8 p-12 mb-24 d-flex flex-wrap flex-md-nowrap align-items-center justify-content-between gap-2" role="alert">
                <div class="d-flex align-items-center gap-2 text-xs text-success-900">
                    <iconify-icon icon="solar:cloud-check-bold" class="text-xl text-success-600 flex-shrink-0"></iconify-icon>
                    <span><strong>Google Drive Sekolah Terpusat Aktif:</strong> Berkas perangkat dan dokumen AI otomatis tersimpan ke Google Drive Sekolah. Anda dapat mengunggah, membuat dokumen AI, serta mengedit langsung menggunakan akun Google masing-masing tanpa batasan sesi Google login.</span>
                </div>
                <span class="badge bg-success-600 text-white radius-4 px-8 py-4 text-2xs fw-semibold flex-shrink-0 text-nowrap">Drive Sekolah Terhubung</span>
            </div>
        <?php else: ?>
            <div class="alert alert-danger bg-danger-50 border-danger-200 radius-8 p-12 mb-24 d-flex flex-wrap flex-md-nowrap align-items-center justify-content-between gap-3" role="alert">
                <div class="d-flex align-items-center gap-2 text-xs text-danger-900">
                    <iconify-icon icon="solar:shield-warning-bold" class="text-xl text-danger-600 flex-shrink-0"></iconify-icon>
                    <span><strong>Google Drive Sekolah Belum Terhubung:</strong> Penyimpanan berkas terpusat aktif, namun akun Google Drive Sekolah belum dihubungkan oleh Administrator. Harap hubungi Administrator untuk menghubungkan akun di menu Pengaturan Sistem agar fitur unggah dan generate AI dapat digunakan.</span>
                </div>
                <?php if (hasPermissions('general_settings')): ?>
                    <a href="<?php echo site_url('settings/google_drive'); ?>" class="btn btn-xs btn-primary-600 radius-6 px-12 py-6 fw-bold d-inline-flex align-items-center gap-1 flex-shrink-0 text-nowrap shadow-xs text-white">
                        <iconify-icon icon="solar:settings-minimalistic-bold"></iconify-icon> Hubungkan Sekarang
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <?php if (!$is_google_connected): ?>
            <div class="alert alert-warning bg-warning-50 border-warning-200 radius-8 p-12 mb-24 d-flex flex-wrap flex-md-nowrap align-items-center justify-content-between gap-3" role="alert">
                <div class="d-flex align-items-center gap-2 text-xs text-warning-900">
                    <iconify-icon icon="solar:shield-warning-bold" class="text-xl text-warning-600 flex-shrink-0"></iconify-icon>
                    <span><strong>Sesi Google Drive Habis:</strong> Berkas perangkat disimpan ke Google Drive masing-masing PTK. Silakan <strong>Logout</strong> akun terlebih dahulu, lalu <strong>Login Google</strong> kembali agar sesi aktif.</span>
                </div>
                <a href="<?php echo site_url('logout'); ?>" class="btn btn-xs btn-outline-danger radius-6 px-12 py-6 fw-bold d-inline-flex align-items-center gap-1 flex-shrink-0 text-nowrap shadow-xs">
                    <iconify-icon icon="solar:logout-2-bold"></iconify-icon> Logout Sekarang
                </a>
            </div>
        <?php else: ?>
            <div class="alert alert-success bg-success-50 border-success-200 radius-8 p-12 mb-24 d-flex flex-wrap flex-md-nowrap align-items-center justify-content-between gap-2" role="alert">
                <div class="d-flex align-items-center gap-2 text-xs text-success-900">
                    <iconify-icon icon="solar:cloud-check-bold" class="text-xl text-success-600 flex-shrink-0"></iconify-icon>
                    <span><strong>Google Drive PTK Terhubung:</strong> Berkas perangkat pembelajaran disimpan langsung ke Google Drive masing-masing PTK (Masa berlaku token: <strong><?php echo max(1, floor($token_remaining / 60)); ?> menit</strong> tersisa).</span>
                </div>
                <span class="badge bg-success-600 text-white radius-4 px-8 py-4 text-2xs fw-semibold flex-shrink-0 text-nowrap">Drive Active</span>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Navigation Tabs -->
    <ul class="nav nav-tabs border-bottom mb-24 gap-2" id="perangkatTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active btn btn-outline-primary radius-8 px-20 py-10" id="berkas-tab" data-bs-toggle="tab" data-bs-target="#tab-tahunan" type="button" role="tab">
                <iconify-icon icon="solar:calendar-date-bold" class="me-1"></iconify-icon> Tahunan
                <span class="badge bg-primary-100 text-primary-700 ms-1 text-2xs">3 Berkas</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link btn btn-outline-primary radius-8 px-20 py-10" id="semester-ganjil-tab" data-bs-toggle="tab" data-bs-target="#tab-semester-ganjil" type="button" role="tab">
                <iconify-icon icon="solar:notes-bold" class="me-1"></iconify-icon> Semester Ganjil
                <span class="badge bg-primary-100 text-primary-700 ms-1 text-2xs">6 Berkas</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link btn btn-outline-primary radius-8 px-20 py-10" id="semester-genap-tab" data-bs-toggle="tab" data-bs-target="#tab-semester-genap" type="button" role="tab">
                <iconify-icon icon="solar:notes-bold" class="me-1"></iconify-icon> Semester Genap
                <span class="badge bg-primary-100 text-primary-700 ms-1 text-2xs">6 Berkas</span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link btn btn-outline-primary radius-8 px-20 py-10" id="modul-tab" data-bs-toggle="tab" data-bs-target="#tab-modul" type="button" role="tab">
                <iconify-icon icon="<?php echo $has_atp ? 'solar:document-text-linear' : 'solar:lock-bold'; ?>" class="me-1 <?php echo !$has_atp ? 'text-warning-600' : ''; ?>"></iconify-icon> 
                Modul
                <?php if (!$has_atp): ?>
                    <span class="badge bg-warning-100 text-warning-700 ms-1 text-2xs">Wajib Ada ATP</span>
                <?php endif; ?>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link btn btn-outline-primary radius-8 px-20 py-10" id="rangkuman-tab" data-bs-toggle="tab" data-bs-target="#tab-rangkuman" type="button" role="tab">
                <iconify-icon icon="<?php echo $can_generate_rangkuman ? 'solar:stars-minimalistic-bold' : 'solar:lock-bold'; ?>" class="me-1 <?php echo !$can_generate_rangkuman ? 'text-warning-600' : 'text-primary-600'; ?>"></iconify-icon> 
                Rangkuman
                <?php if ($has_rangkuman): ?>
                    <span class="badge bg-success-100 text-success-700 ms-1 text-2xs">Sudah Ada</span>
                <?php elseif (!$can_generate_rangkuman): ?>
                    <span class="badge bg-warning-100 text-warning-700 ms-1 text-2xs">Butuh CP, ATP, & KKTP</span>
                <?php else: ?>
                    <span class="badge bg-primary-100 text-primary-700 ms-1 text-2xs">Siap Disusun</span>
                <?php endif; ?>
            </button>
        </li>
    </ul>

    <?php
    $files_tahunan = [
        'file_prota'     => ['label' => 'Program Tahunan (Prota)',                                      'key' => 'prota',    'accept' => '.doc,.docx,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'hint' => 'Dokumen Tahunan (Auto-Inherit Ganjil ke Genap)', 'tipe' => 'Tahunan'],
        'file_cp_atp'    => ['label' => 'CP, ATP & Alokasi Waktu Terpadu',                             'key' => 'cp_atp',   'accept' => '.doc,.docx,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'hint' => 'Dokumen Tahunan (CP & ATP 1 Berkas Terpadu)',    'tipe' => 'Tahunan'],
        
    ];

    $files_semesteran = [
        'file_promes'    => ['label' => 'Program Semester (Promes)',                                    'key' => 'promes',   'accept' => '.doc,.docx,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'hint' => 'Matriks Distribusi Mingguan per Semester',        'tipe' => 'Semesteran'],
        'file_kktp'      => ['label' => 'Kriteria Ketercapaian Tujuan Pembelajaran (KKTP)',             'key' => 'kktp',     'accept' => '.doc,.docx,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'hint' => 'Dokumen KKTP khusus semester',                    'tipe' => 'Semesteran'],
        'file_kisi_sts'  => ['label' => 'Kisi-kisi Asesmen Tengah Semester (ATS)',                     'key' => 'kisi_sts', 'accept' => '.doc,.docx,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'hint' => 'Matriks Sebaran KD/TP & Indikator Soal ATS',     'tipe' => 'Semesteran'],
        'file_soal_sts'  => ['label' => 'Naskah Soal, Kunci & Rubrik ATS',                             'key' => 'soal_sts', 'accept' => '.doc,.docx,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'hint' => 'Naskah Evaluasi + Kunci Jawaban ATS',            'tipe' => 'Semesteran'],
        'file_kisi_sas'  => ['label' => 'Kisi-kisi Asesmen Akhir Semester (AAS)',                      'key' => 'kisi_sas', 'accept' => '.doc,.docx,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'hint' => 'Matriks Sebaran KD/TP & Indikator Soal AAS',     'tipe' => 'Semesteran'],
        'file_soal_sas'  => ['label' => 'Naskah Soal, Kunci & Rubrik AAS / PSAS',                      'key' => 'soal_sas', 'accept' => '.doc,.docx,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'hint' => 'Naskah Evaluasi + Kunci Jawaban AAS / PSAS',      'tipe' => 'Semesteran'],
        'file_remedial'  => ['label' => 'Program Evaluasi, Remedial & Pengayaan',                      'key' => 'remedial', 'accept' => '.doc,.docx,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'hint' => 'Format Tindak Lanjut & Bimbingan Murid',         'tipe' => 'Semesteran'],
    ];

    $render_berkas_section = function($files, $section_id, $perangkat, $is_google_connected, $unduh_berkas_url, $hapus_berkas_url, $save_berkas_url, $ekstrak_materi_cp_url = null, $target_semester = null) use ($item, $fase_info, $master_cp_list) {
    ?>
        <style>
        .accordion-button::after { display: none !important; }
        .accordion-button { padding-inline-end: 16px !important; }
        .btn-direct-scan { display: none !important; }
        </style>

        <!-- Desktop Table View -->
        <div class="table-responsive d-none d-md-block">
            <table class="table bordered-table align-middle">
                <thead>
                    <tr>
                        <th width="40" class="text-center">No</th>
                        <th width="280">Nama Dokumen / Perangkat</th>
                        <th width="150" class="text-center">Status</th>
                        <th>File & Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($section_id === 'tahunan'): ?>
                        <tr class="bg-primary-50 border-bottom border-primary-200">
                            <td class="text-center fw-bold">
                                <span class="badge bg-primary-600 text-white px-8 py-4 radius-4">CP</span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-bold text-primary-900 d-block">Capaian Pembelajaran (CP)</span>
                                    <span class="badge bg-primary-100 text-primary-700 radius-4 text-xs font-monospace">
                                        <?php echo !empty($fase_info) ? html_escape($fase_info->nama_fase) : 'Fase Kurikulum'; ?>
                                    </span>
                                </div>
                                <span class="text-secondary-light text-xs d-block mt-2">
                                    Mapel: <strong class="text-primary-800"><?php echo html_escape($item->nama_mapel); ?></strong> &bull; 
                                    Tingkat: <strong class="text-primary-800"><?php echo html_escape($item->nama_tingkat); ?></strong> 
                                    (<?php echo !empty($fase_info) ? html_escape($fase_info->nama_fase . (!empty($fase_info->deskripsi) ? ' - ' . $fase_info->deskripsi : '')) : 'Fase Pembelajaran'; ?>)
                                </span>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-primary-100 text-primary-700 px-12 py-6 radius-4 border border-primary-200">
                                    <iconify-icon icon="solar:verified-check-bold" class="align-middle me-1"></iconify-icon> Standar BSKAP
                                </span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button"
                                        class="btn btn-sm btn-primary-600 text-white radius-8 px-14 py-8 d-inline-flex align-items-center gap-2 shadow-xs"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalLihatCpMapel">
                                        <iconify-icon icon="solar:eye-bold" class="text-base"></iconify-icon>
                                        Lihat Capaian Pembelajaran
                                    </button>
                                    <span class="text-xs text-muted">
                                        (<?php echo !empty($master_cp_list) ? count($master_cp_list) . ' Elemen CP' : '0 Elemen'; ?>)
                                    </span>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                    <?php
                    $no = 1;
                    $seq_keys = array_keys($files);
                    foreach ($files as $field => $cfg):
                        $uploaded_file = $perangkat ? $perangkat->$field : null;

                        $current_idx = array_search($field, $seq_keys);
                        $can_generate_ai = true;
                        $prev_label = '';

                        if ($current_idx > 0) {
                            for ($i = 0; $i < $current_idx; $i++) {
                                $chk = $seq_keys[$i];
                                $has_file = false;
                                if ($perangkat) {
                                    if ($chk === 'file_cp_atp') {
                                        $has_file = !empty($perangkat->file_cp_atp) || (!empty($perangkat->file_cp) && !empty($perangkat->file_atp));
                                    } else {
                                        $has_file = !empty($perangkat->$chk);
                                    }
                                }
                                if (!$has_file) {
                                    $can_generate_ai = false;
                                    $prev_label = $files[$chk]['label'];
                                    break;
                                }
                            }
                        }
                    ?>
                        <tr>
                            <td class="text-center fw-semibold"><?php echo $no++ ?></td>
                            <td>
                                <span class="fw-semibold text-primary-light d-block"><?php echo $cfg['label'] ?></span>
                                <span class="text-muted text-xs"><?php echo $cfg['hint'] ?></span>
                            </td>
                            <td class="text-center">
                                <?php if ($uploaded_file): ?>
                                    <span class="badge bg-success-focus text-success-main px-12 py-6 radius-4">Sudah Ada</span>
                                    <?php if (!empty($perangkat->is_inherited) && in_array($field, ['file_prota', 'file_cp_atp', 'file_cp', 'file_tp', 'file_atp'])): ?>
                                        <span class="badge bg-info-focus text-info-main px-8 py-3 radius-4 text-xs mt-1 d-block" title="Berkas tahunan diwariskan dari Semester Ganjil">Auto-Inherit Ganjil</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="badge bg-warning-focus text-warning-main px-12 py-6 radius-4">Belum Ada</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($uploaded_file): ?>
                                    <div class="d-flex align-items-center gap-8">
                                        <?php
                                        $key_drive = preg_replace('/^file_/', '', $cfg['key']) . '_drive_file_id';
                                        $drive_file_id = ($perangkat && isset($perangkat->$key_drive)) ? $perangkat->$key_drive : null;
                                        $file_url = base_url('uploads/perangkat_pembelajaran/' . $uploaded_file);
                                        ?>
                                        <button type="button"
                                            class="btn btn-sm btn-info-100 text-info-600 radius-8 px-12 py-8 d-inline-flex align-items-center gap-1 btn-preview-doc"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalPreviewDoc"
                                            data-drive-id="<?php echo html_escape($drive_file_id ?? '') ?>"
                                            data-file-url="<?php echo html_escape($file_url) ?>"
                                            data-file-name="<?php echo html_escape($uploaded_file) ?>"
                                            data-title="<?php echo html_escape($cfg['label']) ?>">
                                            <iconify-icon icon="lucide:eye"></iconify-icon> Lihat (Preview)
                                        </button>

                                        <a href="<?php echo $unduh_berkas_url . '/' . $cfg['key'] . (!empty($target_semester) ? '?semester_target=' . urlencode($target_semester) : '') ?>"
                                            class="btn btn-sm btn-secondary-100 text-secondary-600 radius-8 px-12 py-8 d-inline-flex align-items-center gap-1">
                                            <iconify-icon icon="lucide:download"></iconify-icon> Unduh
                                        </a>

                                        <?php if ($drive_file_id):
                                            $is_xlsx = (strpos($uploaded_file, '.xlsx') !== false);
                                            $editor_base = $is_xlsx ? 'https://docs.google.com/spreadsheets/d/' : 'https://docs.google.com/document/d/';
                                            $drive_url = $editor_base . html_escape($drive_file_id) . '/edit';
                                        ?>
                                            <a href="<?php echo $drive_url ?>"
                                                target="_blank"
                                                class="btn btn-sm btn-success-100 text-success-600 radius-8 px-12 py-8 d-inline-flex align-items-center gap-1">
                                                <iconify-icon icon="logos:google-drive" class="align-middle"></iconify-icon> Edit Online
                                            </a>
                                        <?php endif; ?>

                                        <?php if ($field === 'file_cp' || $field === 'file_cp_atp'): ?>
                                            <a href="<?php echo isset($ekstrak_materi_cp_url) ? $ekstrak_materi_cp_url : '#'; ?>"
                                                onclick="return confirm('Sistem akan mengekstrak daftar materi pokok dari dokumen CP/ATP dan memasukkannya ke tabel Modul Ajar sebagai list materi draft. Lanjutkan?')"
                                                class="btn btn-sm btn-primary-600 text-white radius-8 px-12 py-8 d-inline-flex align-items-center gap-1"
                                                title="Ekstrak materi pokok dari dokumen CP/ATP ke daftar Modul Ajar">
                                                <iconify-icon icon="solar:magic-stick-3-bold"></iconify-icon> Ekstrak Materi ke Modul Ajar
                                            </a>
                                        <?php endif; ?>

                                        <a href="<?php echo $hapus_berkas_url . '/' . $cfg['key'] . (!empty($target_semester) ? '?semester_target=' . urlencode($target_semester) : '') ?>"
                                            onclick="return confirm('Hapus berkas ini? Rombel lain yang sama tingkat & mapelnya juga tidak bisa mengaksesnya.')"
                                            class="btn btn-sm btn-danger-100 text-danger-600 radius-8 px-12 py-8 d-inline-flex align-items-center gap-1">
                                            <iconify-icon icon="lucide:trash-2"></iconify-icon> Hapus & Upload Ulang
                                        </a>
                                    </div>
                                <?php else: ?>
                                    <div class="d-flex flex-column gap-2">
                                        <?php echo form_open_multipart($save_berkas_url, ['class' => 'd-flex align-items-center gap-8']); ?>
                                        <input type="hidden" name="single_field" value="<?php echo $field ?>">
                                        <?php if (!empty($target_semester)): ?>
                                            <input type="hidden" name="semester_target" value="<?php echo html_escape($target_semester); ?>">
                                        <?php endif; ?>
                                        <input type="file" name="<?php echo $field ?>" required class="form-control radius-8 form-control-sm w-auto" accept="<?php echo $cfg['accept'] ?>" <?php echo !$is_google_connected ? 'disabled' : ''; ?>>
                                        <button type="submit" class="btn btn-sm btn-primary-600 radius-8 px-12 py-8 d-inline-flex align-items-center gap-1" <?php echo !$is_google_connected ? 'disabled title="Akun Google Drive belum terhubung / sesi habis"' : ''; ?>>
                                            <iconify-icon icon="lucide:upload-cloud"></iconify-icon> Upload
                                        </button>
                                        <?php echo form_close(); ?>

                                        <div class="d-flex align-items-center gap-8">
                                            <?php if (!$is_google_connected): ?>
                                                <button type="button" 
                                                    disabled 
                                                    title="Google Drive belum terhubung atau sesi telah kedaluwarsa"
                                                    class="btn btn-sm btn-light text-muted radius-8 px-12 py-8 d-inline-flex align-items-center gap-1">
                                                    <iconify-icon icon="solar:lock-bold" class="text-xs"></iconify-icon>
                                                    Generate via AI (Drive Terkunci)
                                                </button>
                                            <?php elseif ($can_generate_ai): ?>
                                                <button type="button" 
                                                    data-field="<?php echo html_escape($field) ?>"
                                                    data-label="<?php echo html_escape($cfg['label']) ?>"
                                                    data-semester="<?php echo html_escape($target_semester ?? '') ?>"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalAiGenerateConfig"
                                                    onclick="var aiField=this.getAttribute('data-field');document.getElementById('ai-field-input').value=aiField;document.getElementById('ai-semester-target-input').value=this.getAttribute('data-semester')||'';window.openAiGenerateModal && window.openAiGenerateModal(this)"
                                                    class="btn btn-sm btn-success-100 text-success-600 radius-8 px-12 py-8 d-inline-flex align-items-center gap-1 btn-trigger-ai-modal">
                                                    <iconify-icon icon="logos:google-gemini" class="align-middle"></iconify-icon>
                                                    Generate via AI
                                                </button>
                                            <?php else: ?>
                                                <button type="button" 
                                                    disabled 
                                                    title="Silakan upload/generate <?php echo html_escape($prev_label) ?> terlebih dahulu"
                                                    class="btn btn-sm btn-light text-muted radius-8 px-12 py-8 d-inline-flex align-items-center gap-1">
                                                    <iconify-icon icon="lucide:lock-keyhole" class="text-xs"></iconify-icon>
                                                    Generate via AI (Terkunci)
                                                </button>
                                                <span class="text-xs text-danger fst-italic ms-1 d-inline-block">Terkunci! Butuh <?php echo html_escape(preg_replace('/^\d+\.\s+/', '', $prev_label)) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Mobile Accordion View -->
        <div class="accordion d-block d-md-none" id="accordionBerkas_<?php echo $section_id; ?>">
            <?php if ($section_id === 'tahunan'): ?>
                <div class="accordion-item border border-primary-200 radius-12 mb-12 shadow-xs overflow-hidden bg-primary-50">
                    <div class="p-16">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-8">
                            <span class="badge bg-primary-600 text-white px-8 py-4 radius-4 text-xs">CP</span>
                            <span class="badge bg-primary-100 text-primary-700 radius-4 text-xs">
                                <?php echo !empty($fase_info) ? html_escape($fase_info->nama_fase) : 'Fase Kurikulum'; ?>
                            </span>
                        </div>
                        <h6 class="fw-bold text-primary-900 text-sm mb-4">Capaian Pembelajaran (CP)</h6>
                        <p class="text-secondary-light text-xs mb-12">
                            Mapel: <strong><?php echo html_escape($item->nama_mapel); ?></strong> &bull; 
                            Tingkat: <strong><?php echo html_escape($item->nama_tingkat); ?></strong> 
                            (<?php echo !empty($fase_info) ? html_escape($fase_info->nama_fase . (!empty($fase_info->deskripsi) ? ' - ' . $fase_info->deskripsi : '')) : ''; ?>)
                        </p>
                        <button type="button"
                            class="btn btn-sm btn-primary-600 text-white radius-8 px-12 py-8 d-inline-flex align-items-center justify-content-center gap-1 w-100"
                            data-bs-toggle="modal"
                            data-bs-target="#modalLihatCpMapel">
                            <iconify-icon icon="solar:eye-bold"></iconify-icon>
                            Lihat Capaian Pembelajaran
                        </button>
                    </div>
                </div>
            <?php endif; ?>
            <?php
            $m_no = 1;
            foreach ($files as $field => $cfg):
                $uploaded_file = $perangkat ? $perangkat->$field : null;

                $current_idx = array_search($field, $seq_keys);
                $can_generate_ai = true;
                $prev_label = '';

                if ($current_idx > 0) {
                    for ($i = 0; $i < $current_idx; $i++) {
                        $chk = $seq_keys[$i];
                        $has_file = false;
                        if ($perangkat) {
                            if ($chk === 'file_cp_atp') {
                                $has_file = !empty($perangkat->file_cp_atp) || (!empty($perangkat->file_cp) && !empty($perangkat->file_atp));
                            } else {
                                $has_file = !empty($perangkat->$chk);
                            }
                        }
                        if (!$has_file) {
                            $can_generate_ai = false;
                            $prev_label = $files[$chk]['label'];
                            break;
                        }
                    }
                }
            ?>
                <div class="accordion-item border radius-12 mb-12 shadow-xs overflow-hidden">
                    <h2 class="accordion-header" id="headingBerkas_<?php echo $section_id . '_' . $cfg['key'] ?>">
                        <button class="accordion-button <?php echo ($m_no === 1) ? '' : 'collapsed'; ?> bg-base text-primary-light px-16 py-12" 
                                type="button" 
                                data-bs-toggle="collapse" 
                                data-bs-target="#collapseBerkas_<?php echo $section_id . '_' . $cfg['key'] ?>" 
                                aria-expanded="<?php echo ($m_no === 1) ? 'true' : 'false'; ?>" 
                                aria-controls="collapseBerkas_<?php echo $section_id . '_' . $cfg['key'] ?>">
                            <div class="w-100 me-2 d-flex align-items-center justify-content-between gap-2">
                                <div>
                                    <span class="fw-bold text-primary-900 text-sm"><?php echo html_escape($cfg['label']) ?></span>
                                </div>
                                <div>
                                    <?php if ($uploaded_file): ?>
                                        <span class="badge bg-success-focus text-success-main px-8 py-3 radius-4 text-xs">Sudah Ada</span>
                                        <?php if (!empty($perangkat->is_inherited) && in_array($field, ['file_prota', 'file_cp_atp', 'file_cp', 'file_tp', 'file_atp'])): ?>
                                            <span class="badge bg-info-focus text-info-main px-6 py-2 radius-4 text-2xs d-inline-block" title="Berkas tahunan diwariskan dari Ganjil">Auto-Inherit Ganjil</span>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="badge bg-warning-focus text-warning-main px-8 py-3 radius-4 text-xs">Belum Ada</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </button>
                    </h2>
                    <div id="collapseBerkas_<?php echo $section_id . '_' . $cfg['key'] ?>" 
                         class="accordion-collapse collapse <?php echo ($m_no === 1) ? 'show' : ''; ?>" 
                         aria-labelledby="headingBerkas_<?php echo $section_id . '_' . $cfg['key'] ?>" 
                         data-bs-parent="#accordionBerkas_<?php echo $section_id; ?>">
                        <div class="accordion-body bg-neutral-50 p-16">
                            <span class="text-muted text-xs d-block mb-12"><?php echo $cfg['hint'] ?></span>
                            <?php if ($uploaded_file): ?>
                                <div class="d-flex flex-column gap-2">
                                    <?php
                                    $key_drive = preg_replace('/^file_/', '', $cfg['key']) . '_drive_file_id';
                                    $drive_file_id = ($perangkat && isset($perangkat->$key_drive)) ? $perangkat->$key_drive : null;
                                    $file_url = base_url('uploads/perangkat_pembelajaran/' . $uploaded_file);
                                    $m_unduh_url = $unduh_berkas_url . '/' . $cfg['key'] . (!empty($target_semester) ? '?semester_target=' . urlencode($target_semester) : '');
                                    $m_hapus_url = $hapus_berkas_url . '/' . $cfg['key'] . (!empty($target_semester) ? '?semester_target=' . urlencode($target_semester) : '');
                                    ?>
                                    <button type="button"
                                        class="btn btn-sm btn-info-100 text-info-600 radius-8 px-12 py-8 d-inline-flex align-items-center justify-content-center gap-1 btn-preview-doc w-100"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalPreviewDoc"
                                        data-drive-id="<?php echo html_escape($drive_file_id ?? '') ?>"
                                        data-file-url="<?php echo html_escape($file_url) ?>"
                                        data-file-name="<?php echo html_escape($uploaded_file) ?>"
                                        data-title="<?php echo html_escape($cfg['label']) ?>">
                                        <iconify-icon icon="lucide:eye"></iconify-icon> Lihat (Preview)
                                    </button>

                                    <a href="<?php echo $m_unduh_url ?>"
                                        class="btn btn-sm btn-secondary-100 text-secondary-600 radius-8 px-12 py-8 d-inline-flex align-items-center justify-content-center gap-1 w-100">
                                        <iconify-icon icon="lucide:download"></iconify-icon> Unduh
                                    </a>

                                    <?php if ($drive_file_id):
                                        $is_xlsx = (strpos($uploaded_file, '.xlsx') !== false);
                                        $editor_base = $is_xlsx ? 'https://docs.google.com/spreadsheets/d/' : 'https://docs.google.com/document/d/';
                                        $drive_url = $editor_base . html_escape($drive_file_id) . '/edit';
                                    ?>
                                        <a href="<?php echo $drive_url ?>"
                                            target="_blank"
                                            class="btn btn-sm btn-success-100 text-success-600 radius-8 px-12 py-8 d-inline-flex align-items-center justify-content-center gap-1 w-100">
                                            <iconify-icon icon="logos:google-drive" class="align-middle"></iconify-icon> Edit Online
                                        </a>
                                    <?php endif; ?>

                                    <?php if ($field === 'file_cp' || $field === 'file_cp_atp'): ?>
                                        <a href="<?php echo isset($ekstrak_materi_cp_url) ? $ekstrak_materi_cp_url : '#'; ?>"
                                            onclick="return confirm('Sistem akan mengekstrak daftar materi pokok dari dokumen CP/ATP dan memasukkannya ke tabel Modul Ajar sebagai list materi draft. Lanjutkan?')"
                                            class="btn btn-sm btn-primary-600 text-white radius-8 px-12 py-8 d-inline-flex align-items-center justify-content-center gap-1 w-100"
                                            title="Ekstrak materi pokok dari dokumen CP/ATP ke daftar Modul Ajar">
                                            <iconify-icon icon="solar:magic-stick-3-bold"></iconify-icon> Ekstrak Materi ke Modul Ajar
                                        </a>
                                    <?php endif; ?>

                                    <a href="<?php echo $m_hapus_url ?>"
                                        onclick="return confirm('Hapus berkas ini? Rombel lain yang sama tingkat & mapelnya juga tidak bisa mengaksesnya.')"
                                        class="btn btn-sm btn-danger-100 text-danger-600 radius-8 px-12 py-8 d-inline-flex align-items-center justify-content-center gap-1 w-100">
                                        <iconify-icon icon="lucide:trash-2"></iconify-icon> Hapus & Upload Ulang
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="d-flex flex-column gap-2">
                                    <?php echo form_open_multipart($save_berkas_url, ['class' => 'd-flex flex-column gap-2']); ?>
                                    <input type="hidden" name="single_field" value="<?php echo $field ?>">
                                    <?php if (!empty($target_semester)): ?>
                                        <input type="hidden" name="semester_target" value="<?php echo html_escape($target_semester); ?>">
                                    <?php endif; ?>
                                    <input type="file" name="<?php echo $field ?>" required class="form-control radius-8 form-control-sm w-100" accept="<?php echo $cfg['accept'] ?>" <?php echo !$is_google_connected ? 'disabled' : ''; ?>>
                                    <button type="submit" class="btn btn-sm btn-primary-600 radius-8 px-12 py-8 d-inline-flex align-items-center justify-content-center gap-1 w-100" <?php echo !$is_google_connected ? 'disabled title="Akun Google Drive belum terhubung / sesi habis"' : ''; ?>>
                                        <iconify-icon icon="lucide:upload-cloud"></iconify-icon> Upload
                                    </button>
                                    <?php echo form_close(); ?>

                                    <div class="mt-2">
                                        <?php if (!$is_google_connected): ?>
                                            <button type="button" 
                                                disabled 
                                                title="Google Drive belum terhubung atau sesi telah kedaluwarsa"
                                                class="btn btn-sm btn-light text-muted radius-8 px-12 py-8 d-inline-flex align-items-center justify-content-center gap-1 w-100">
                                                <iconify-icon icon="solar:lock-bold" class="text-xs"></iconify-icon>
                                                Generate via AI (Drive Terkunci)
                                            </button>
                                        <?php elseif ($can_generate_ai): ?>
                                            <button type="button" 
                                                data-field="<?php echo html_escape($field) ?>"
                                                data-label="<?php echo html_escape($cfg['label']) ?>"
                                                data-semester="<?php echo html_escape($target_semester ?? '') ?>"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalAiGenerateConfig"
                                                onclick="var aiField=this.getAttribute('data-field');document.getElementById('ai-field-input').value=aiField;document.getElementById('ai-semester-target-input').value=this.getAttribute('data-semester')||'';window.openAiGenerateModal && window.openAiGenerateModal(this)"
                                                class="btn btn-sm btn-success-100 text-success-600 radius-8 px-12 py-8 d-inline-flex align-items-center justify-content-center gap-1 w-100 btn-trigger-ai-modal">
                                                <iconify-icon icon="logos:google-gemini" class="align-middle"></iconify-icon>
                                                Generate via AI
                                            </button>
                                        <?php else: ?>
                                            <button type="button" 
                                                disabled 
                                                title="Silakan upload/generate <?php echo html_escape($prev_label) ?> terlebih dahulu"
                                                class="btn btn-sm btn-light text-muted radius-8 px-12 py-8 d-inline-flex align-items-center justify-content-center gap-1 w-100">
                                                <iconify-icon icon="lucide:lock-keyhole" class="text-xs"></iconify-icon>
                                                Generate via AI (Terkunci)
                                            </button>
                                            <span class="text-xs text-danger fst-italic mt-1 d-block text-center">Terkunci! Butuh <?php echo html_escape(preg_replace('/^\d+\.\s+/', '', $prev_label)) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php $m_no++; endforeach; ?>
        </div>
    <?php
    };
    ?>

    <!-- Tab Contents -->
    <div class="tab-content">

        <!-- ============================================================ -->
        <!-- TAB 1: Dokumen Pertahun (Tahunan)                             -->
        <!-- ============================================================ -->
        <div class="tab-pane fade show active" id="tab-tahunan" role="tabpanel">

            <!-- Info bersama: berkas berlaku 1 tahun penuh -->
            <div class="alert bg-primary-50 text-primary-900 border border-primary-200 radius-12 p-16 d-flex align-items-start gap-12 mb-24">
                <iconify-icon icon="solar:calendar-date-bold" class="icon text-xl flex-shrink-0 mt-1 text-primary-600"></iconify-icon>
                <div class="text-sm">
                    <strong>Dokumen Pertahun (Tahunan):</strong> Berkas di bawah ini berlaku untuk <strong>1 Tahun Pelajaran Penuh</strong> (Semester Ganjil & Genap) pada tingkat <strong class="text-primary-700"><?php echo html_escape($item->nama_tingkat) ?></strong> mata pelajaran <strong class="text-primary-700"><?php echo html_escape($item->nama_mapel) ?></strong>.
                    <?php if (strtolower($item->semester) === 'genap' || $item->semester == '2'): ?>
                        <div class="mt-2 text-xs text-info-main fw-semibold">
                            <iconify-icon icon="solar:info-circle-bold" class="align-middle"></iconify-icon> Saat ini Semester Genap aktif: Jika berkas tahunan belum diunggah di semester ini, sistem otomatis mewarisi (Auto-Inherit) berkas dari Semester Ganjil.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card border-0 shadow-sm radius-12">
                <div class="card-header bg-transparent border-bottom p-24 d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h6 class="mb-0 text-primary-light d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:calendar-date-bold" class="text-primary-600"></iconify-icon>
                            Dokumen Pertahun (3 Berkas Utama)
                        </h6>
                        <span class="text-secondary-light text-xs mt-4 d-block">
                            Program Tahunan (Prota), CP/ATP/Alokasi Waktu Terpadu, dan Kriteria Ketercapaian Tujuan Pembelajaran (KKTP).
                        </span>
                    </div>
                    <!-- Tombol Salin dari Tahun Lalu -->
                    <?php echo form_open($salin_perangkat_url, ['class' => 'd-inline']); ?>
                    <input type="hidden" name="salin" value="1">
                    <button type="submit"
                        onclick="return confirm('Salin semua referensi berkas dari tahun pelajaran sebelumnya? Berkas yang sudah ada tidak akan dihapus.')"
                        class="btn btn-sm btn-outline-secondary radius-8 px-16 py-8">
                        <iconify-icon icon="lucide:copy" class="me-1"></iconify-icon> Salin dari Tahun Lalu
                    </button>
                    <?php echo form_close(); ?>
                </div>
                <div class="card-body p-24">
                    <?php $render_berkas_section($files_tahunan, 'tahunan', $perangkat, $is_google_connected, $unduh_berkas_url, $hapus_berkas_url, $save_berkas_url, $ekstrak_materi_cp_url); ?>
                </div>
            </div>
        </div><!-- /tab-tahunan -->

        <!-- ============================================================ -->
        <!-- TAB 2: Dokumen Semester Ganjil                                -->
        <!-- ============================================================ -->
        <div class="tab-pane fade" id="tab-semester-ganjil" role="tabpanel">

            <!-- Info: berkas khusus semester ganjil -->
            <div class="alert bg-info-50 text-info-900 border border-info-200 radius-12 p-16 d-flex align-items-start gap-12 mb-24">
                <iconify-icon icon="solar:notes-bold" class="icon text-xl flex-shrink-0 mt-1 text-info-600"></iconify-icon>
                <div class="text-sm">
                    <strong>Dokumen Semester Ganjil:</strong> Berkas di bawah ini disusun khusus untuk <strong>Semester Ganjil</strong> Tahun Pelajaran <strong><?php echo html_escape($item->tahun_pelajaran) ?></strong> pada tingkat <strong class="text-info-main"><?php echo html_escape($item->nama_tingkat) ?></strong> mata pelajaran <strong class="text-info-main"><?php echo html_escape($item->nama_mapel) ?></strong>.
                </div>
            </div>

            <div class="card border-0 shadow-sm radius-12">
                <div class="card-header bg-transparent border-bottom p-24 d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h6 class="mb-0 text-primary-light d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:notes-bold" class="text-info-600"></iconify-icon>
                            Dokumen Semester Ganjil (6 Berkas Evaluasi & Promes)
                        </h6>
                        <span class="text-secondary-light text-xs mt-4 d-block">
                            Program Semester (Promes), Kisi & Soal Asesmen Tengah Semester (ATS), Kisi & Soal Asesmen Akhir Semester (AAS / PSAS), dan Program Evaluasi, Remedial/Pengayaan.
                        </span>
                    </div>
                </div>
                <div class="card-body p-24">
                    <?php $render_berkas_section($files_semesteran, 'semester_ganjil', $perangkat_ganjil, $is_google_connected, $unduh_berkas_url, $hapus_berkas_url, $save_berkas_url, $ekstrak_materi_cp_url, 'Ganjil'); ?>
                </div>
            </div>
        </div><!-- /tab-semester-ganjil -->

        <!-- ============================================================ -->
        <!-- TAB 3: Dokumen Semester Genap                                 -->
        <!-- ============================================================ -->
        <div class="tab-pane fade" id="tab-semester-genap" role="tabpanel">

            <!-- Info: berkas khusus semester genap -->
            <div class="alert bg-success-50 text-success-900 border border-success-200 radius-12 p-16 d-flex align-items-start gap-12 mb-24">
                <iconify-icon icon="solar:notes-bold" class="icon text-xl flex-shrink-0 mt-1 text-success-600"></iconify-icon>
                <div class="text-sm">
                    <strong>Dokumen Semester Genap:</strong> Berkas di bawah ini disusun khusus untuk <strong>Semester Genap</strong> Tahun Pelajaran <strong><?php echo html_escape($item->tahun_pelajaran) ?></strong> pada tingkat <strong class="text-success-main"><?php echo html_escape($item->nama_tingkat) ?></strong> mata pelajaran <strong class="text-success-main"><?php echo html_escape($item->nama_mapel) ?></strong>.
                </div>
            </div>

            <div class="card border-0 shadow-sm radius-12">
                <div class="card-header bg-transparent border-bottom p-24 d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h6 class="mb-0 text-primary-light d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:notes-bold" class="text-success-600"></iconify-icon>
                            Dokumen Semester Genap (6 Berkas Evaluasi & Promes)
                        </h6>
                        <span class="text-secondary-light text-xs mt-4 d-block">
                            Program Semester (Promes), Kisi & Soal Asesmen Tengah Semester (ATS), Kisi & Soal Asesmen Akhir Semester (AAS / PSAS), dan Program Evaluasi, Remedial/Pengayaan.
                        </span>
                    </div>
                </div>
                <div class="card-body p-24">
                    <?php $render_berkas_section($files_semesteran, 'semester_genap', $perangkat_genap, $is_google_connected, $unduh_berkas_url, $hapus_berkas_url, $save_berkas_url, $ekstrak_materi_cp_url, 'Genap'); ?>
                </div>
            </div>
        </div><!-- /tab-semester-genap -->
    <!-- ============================================================ -->
    <!-- TAB 2: Modul Ajar / RPP (Multifile & AI Generator)           -->
    <!-- ============================================================ -->
    <div class="tab-pane fade" id="tab-modul" role="tabpanel">
        <?php 
        $has_cp = isset($perangkat) && (!empty($perangkat->file_cp) || !empty($perangkat->file_cp_atp));
        $has_atp = isset($perangkat) && (!empty($perangkat->file_atp) || !empty($perangkat->file_cp_atp));
        ?>
        
        <?php if (!$has_cp): ?>
            <!-- State ketika CP belum diupload: Menu Modul Ajar Terkunci / Dinonaktifkan -->
            <div class="card border-0 shadow-sm radius-12 border border-warning-300 bg-warning-50 p-32 text-center my-12">
                <div class="w-64-px h-64-px bg-warning-100 text-warning-700 rounded-circle d-inline-flex align-items-center justify-content-center mb-16 mx-auto">
                    <iconify-icon icon="solar:lock-bold" class="text-3xl"></iconify-icon>
                </div>
                <h5 class="fw-bold text-warning-900 mb-8">Menu Modul Ajar Masih Terkunci</h5>
                <p class="text-secondary-light text-sm max-w-600-px mx-auto mb-20">
                    Berdasarkan standar Kurikulum Merdeka, penyusunan <strong>Modul Ajar / RPP</strong> berlandaskan dokumen <strong>Capaian Pembelajaran (CP)</strong>. 
                    Silakan unggah atau buat berkas <strong>Capaian Pembelajaran (CP)</strong> terlebih dahulu pada tab <strong>Berkas Perangkat</strong> untuk membuka pembuatan Modul Ajar.
                </p>
                <div>
                    <button type="button" class="btn btn-primary-600 radius-8 px-20 py-10 fw-bold d-inline-flex align-items-center gap-2" onclick="new bootstrap.Tab(document.querySelector('#berkas-tab')).show();">
                        <iconify-icon icon="solar:folder-with-files-linear" class="text-lg"></iconify-icon>
                        Buka Tab Berkas Perangkat &amp; Upload CP
                    </button>
                </div>
            </div>
        <?php else: ?>
            <!-- Info bersama -->
            <div class="alert bg-info-focus text-info-main border border-info-200 radius-12 p-16 d-flex align-items-start gap-12 mb-24">
                <iconify-icon icon="lucide:info" class="icon text-xl flex-shrink-0 mt-1"></iconify-icon>
                <div class="text-sm">
                    <strong>Informasi:</strong> Dokumen Modul Ajar / RPP mendukung penyimpanan lebih dari 1 berkas. 
                    Anda dapat mengunggah berkas secara manual, membuat per topik via **Google AI**, atau men-generate seluruh bab/materi sekaligus secara otomatis (**Batch**) dari berkas Capaian Pembelajaran (CP) yang telah diunggah.
                </div>
            </div>

            <div class="row gy-4">
                <!-- Kolom Kiri: Daftar File Modul Ajar -->
                <div class="col-lg-7">
                    <div class="card border-0 shadow-sm radius-12 h-100">
                        <div class="card-header bg-transparent border-bottom p-24 d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <h6 class="mb-0 text-primary-light">Daftar Modul Ajar / RPP Aktif</h6>
                            <div class="d-flex align-items-center gap-2">
                                <?php if ($has_cp): ?>
                                    <a href="<?php echo isset($ekstrak_materi_cp_url) ? $ekstrak_materi_cp_url : '#'; ?>"
                                        onclick="return confirm('Sistem akan mengekstrak daftar materi pokok dari tabel CP dan memasukkannya ke tabel Modul Ajar sebagai list materi draft. Lanjutkan?')"
                                        class="btn btn-sm btn-outline-primary radius-8 px-12 py-6 d-inline-flex align-items-center gap-1 text-xs fw-bold">
                                        <iconify-icon icon="solar:magic-stick-3-bold"></iconify-icon> Ekstrak List Materi dari CP
                                    </a>
                                <?php endif; ?>
                                <span class="badge bg-primary-50 text-primary-700 border border-primary-200 px-8 py-4 radius-6 text-xs font-semibold">
                                    <?php echo count($modul_ajar_list); ?> Berkas
                                </span>
                            </div>
                        </div>
                        <div class="card-body p-24">
                            <!-- Desktop Table View -->
                            <div class="table-responsive w-100 d-none d-md-block">
                                <table class="table bordered-table align-middle w-100" id="modulAjarTable" style="width: 100% !important;">
                                    <thead>
                                        <tr>
                                            <th width="40" class="text-center">No</th>
                                            <th>Nama Modul / Rencana Kegiatan</th>
                                            <th width="180" class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $no_modul = 1;
                                        foreach ($modul_ajar_list as $modul): 
                                            $is_draft = ($modul->nama_file === 'Draft Topik (Belum Digenerate)' || (empty($modul->drive_file_id) && strpos($modul->nama_file, 'Draft') !== false));
                                        ?>
                                            <tr>
                                                <td class="text-center fw-semibold"><?php echo $no_modul++ ?></td>
                                                <td>
                                                    <span class="fw-semibold text-primary-light d-block"><?php echo html_escape($modul->label) ?></span>
                                                    <?php if ($is_draft): ?>
                                                        <span class="badge bg-warning-50 text-warning-800 border border-warning-200 text-xs px-8 py-2 radius-4 d-inline-flex align-items-center gap-1 mt-4">
                                                            <iconify-icon icon="solar:clock-circle-bold"></iconify-icon> Draft Topik (Belum Digenerate)
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-muted text-xs d-block mt-4" style="word-break: break-all;">
                                                            <iconify-icon icon="lucide:file-text" class="align-middle"></iconify-icon> 
                                                            <?php echo html_escape($modul->nama_file) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-8 justify-content-center">
                                                        <?php if ($is_draft): ?>
                                                            <a href="<?php echo isset($generate_single_draft_url) ? $generate_single_draft_url . '/' . $modul->id_modul : '#'; ?>"
                                                                data-modul-label="<?php echo html_escape($modul->label); ?>"
                                                                class="btn btn-xs btn-success-600 text-white radius-8 px-10 py-6 d-inline-flex align-items-center gap-1 text-xs fw-bold btn-generate-modul-ai"
                                                                title="Generate Dokumen Modul Ajar via AI">
                                                                <iconify-icon icon="solar:magic-stick-bold"></iconify-icon> Generate Modul AI
                                                            </a>
                                                        <?php else: ?>
                                                            <?php if ($modul->drive_file_id): ?>
                                                                <button type="button"
                                                                    class="btn btn-xs btn-info-100 text-info-600 radius-8 p-8 d-inline-flex align-items-center btn-preview-doc"
                                                                    title="Lihat (Preview)"
                                                                    data-bs-toggle="modal"
                                                                    data-bs-target="#modalPreviewDoc"
                                                                    data-drive-id="<?php echo html_escape($modul->drive_file_id) ?>"
                                                                    data-file-name="<?php echo html_escape($modul->nama_file) ?>"
                                                                    data-file-url="<?php echo $unduh_modul_url . '/' . $modul->id_modul ?>"
                                                                    data-title="<?php echo html_escape($modul->label) ?>">
                                                                    <iconify-icon icon="lucide:eye"></iconify-icon>
                                                                </button>

                                                                <?php 
                                                                $drive_url = 'https://docs.google.com/document/d/' . html_escape($modul->drive_file_id) . '/edit';
                                                                ?>
                                                                <a href="<?php echo $drive_url ?>"
                                                                    target="_blank"
                                                                    title="Edit Online"
                                                                    class="btn btn-xs btn-success-100 text-success-600 radius-8 p-8 d-inline-flex align-items-center">
                                                                    <iconify-icon icon="logos:google-drive"></iconify-icon>
                                                                </a>
                                                            <?php endif; ?>

                                                            <a href="<?php echo $unduh_modul_url . '/' . $modul->id_modul ?>"
                                                                title="Unduh (.docx)"
                                                                class="btn btn-xs btn-secondary-100 text-secondary-600 radius-8 p-8 d-inline-flex align-items-center">
                                                                <iconify-icon icon="lucide:download"></iconify-icon>
                                                            </a>
                                                        <?php endif; ?>

                                                        <a href="<?php echo $delete_modul_url . '/' . $modul->id_modul ?>"
                                                            title="Hapus"
                                                            onclick="return confirm('Apakah Anda yakin ingin menghapus topik modul ajar ini?')"
                                                            class="btn btn-xs btn-danger-100 text-danger-600 radius-8 p-8 d-inline-flex align-items-center">
                                                            <iconify-icon icon="lucide:trash-2"></iconify-icon>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>

                                        <?php if (empty($modul_ajar_list)): ?>
                                            <tr>
                                                <td></td>
                                                <td class="text-center py-24 text-secondary-light text-sm">
                                                    Belum ada file Modul Ajar / RPP yang diunggah atau digenerate.
                                                </td>
                                                <td></td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Mobile Accordion View -->
                            <div class="accordion d-block d-md-none" id="accordionModulAjar">
                                <?php if (!empty($modul_ajar_list)): ?>
                                    <?php 
                                    $m_no_modul = 1;
                                    foreach ($modul_ajar_list as $modul): 
                                    ?>
                                        <div class="accordion-item border radius-12 mb-12 shadow-xs overflow-hidden">
                                            <h2 class="accordion-header" id="headingModul<?php echo $modul->id_modul ?>">
                                                <button class="accordion-button <?php echo ($m_no_modul === 1) ? '' : 'collapsed'; ?> bg-base text-primary-light px-16 py-12" 
                                                        type="button" 
                                                        data-bs-toggle="collapse" 
                                                        data-bs-target="#collapseModul<?php echo $modul->id_modul ?>" 
                                                        aria-expanded="<?php echo ($m_no_modul === 1) ? 'true' : 'false'; ?>" 
                                                        aria-controls="collapseModul<?php echo $modul->id_modul ?>">
                                                    <div class="w-100 me-2">
                                                        <span class="fw-bold text-primary-900 text-sm d-block"><?php echo html_escape($modul->label) ?></span>
                                                        <span class="text-muted text-xs d-block mt-2" style="word-break: break-all;">
                                                            <iconify-icon icon="lucide:file-text" class="align-middle"></iconify-icon> 
                                                            <?php echo html_escape($modul->nama_file) ?>
                                                        </span>
                                                    </div>
                                                </button>
                                            </h2>
                                            <div id="collapseModul<?php echo $modul->id_modul ?>" 
                                                 class="accordion-collapse collapse <?php echo ($m_no_modul === 1) ? 'show' : ''; ?>" 
                                                 aria-labelledby="headingModul<?php echo $modul->id_modul ?>" 
                                                 data-bs-parent="#accordionModulAjar">
                                                <div class="accordion-body bg-neutral-50 p-16">
                                                    <div class="d-flex align-items-center gap-8 justify-content-center flex-wrap">
                                                        <?php if ($modul->drive_file_id): ?>
                                                            <button type="button"
                                                                class="btn btn-sm btn-info-100 text-info-600 radius-8 px-12 py-8 d-inline-flex align-items-center gap-1 btn-preview-doc flex-grow-1 justify-content-center"
                                                                title="Lihat (Preview)"
                                                                data-bs-toggle="modal"
                                                                data-bs-target="#modalPreviewDoc"
                                                                data-drive-id="<?php echo html_escape($modul->drive_file_id) ?>"
                                                                data-file-name="<?php echo html_escape($modul->nama_file) ?>"
                                                                data-file-url="<?php echo $unduh_modul_url . '/' . $modul->id_modul ?>"
                                                                data-title="<?php echo html_escape($modul->label) ?>">
                                                                <iconify-icon icon="lucide:eye"></iconify-icon> Lihat
                                                            </button>

                                                            <?php $drive_url = 'https://docs.google.com/document/d/' . html_escape($modul->drive_file_id) . '/edit'; ?>
                                                            <a href="<?php echo $drive_url ?>"
                                                                target="_blank"
                                                                title="Edit Online"
                                                                class="btn btn-sm btn-success-100 text-success-600 radius-8 px-12 py-8 d-inline-flex align-items-center gap-1 flex-grow-1 justify-content-center">
                                                                <iconify-icon icon="logos:google-drive"></iconify-icon> Edit Online
                                                            </a>
                                                        <?php endif; ?>

                                                        <a href="<?php echo $unduh_modul_url . '/' . $modul->id_modul ?>"
                                                            title="Unduh (.docx)"
                                                            class="btn btn-sm btn-secondary-100 text-secondary-600 radius-8 px-12 py-8 d-inline-flex align-items-center gap-1 flex-grow-1 justify-content-center">
                                                            <iconify-icon icon="lucide:download"></iconify-icon> Unduh
                                                        </a>

                                                        <a href="<?php echo $delete_modul_url . '/' . $modul->id_modul ?>"
                                                            title="Hapus"
                                                            onclick="return confirm('Apakah Anda yakin ingin menghapus berkas modul ajar ini? Berkas lokal dan Google Drive akan dihapus secara permanen.')"
                                                            class="btn btn-sm btn-danger-100 text-danger-600 radius-8 px-12 py-8 d-inline-flex align-items-center gap-1 flex-grow-1 justify-content-center">
                                                            <iconify-icon icon="lucide:trash-2"></iconify-icon> Hapus
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php $m_no_modul++; endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center text-neutral-400 py-24 bg-base radius-12 border">
                                        <iconify-icon icon="lucide:file-text" style="font-size: 28px;"></iconify-icon>
                                        <div class="mt-4 text-xs">Belum ada file Modul Ajar / RPP yang diunggah atau digenerate.</div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kolom Kanan: Upload Manual Modul Ajar -->
                <div class="col-lg-5">
                    <div class="card border-0 shadow-sm radius-12">
                        <div class="card-header bg-transparent border-bottom p-20">
                            <h6 class="mb-0 text-primary-light text-sm fw-bold d-inline-flex align-items-center gap-2">
                                <iconify-icon icon="lucide:upload-cloud" class="text-primary-600 fs-5"></iconify-icon>
                                Upload Modul Ajar Manual
                            </h6>
                        </div>
                        <div class="card-body p-20">
                            <?php echo form_open_multipart($upload_modul_url); ?>
                            <div class="mb-12">
                                <label class="form-label text-xs fw-semibold text-secondary-light">Nama / Label Modul</label>
                                <input type="text" name="label" required placeholder="Contoh: Modul Ajar Bab 1" class="form-control radius-8 text-xs" <?php echo !$is_google_connected ? 'disabled' : ''; ?>>
                            </div>
                            <div class="mb-16">
                                <label class="form-label text-xs fw-semibold text-secondary-light">Pilih File (.doc, .docx)</label>
                                <input type="file" name="file_modul_rpp" required class="form-control radius-8 text-xs" accept=".doc,.docx,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document" <?php echo !$is_google_connected ? 'disabled' : ''; ?>>
                            </div>
                            <button type="submit" class="btn btn-primary-600 w-100 radius-8 py-8 text-xs fw-bold d-inline-flex align-items-center justify-content-center gap-1" <?php echo !$is_google_connected ? 'disabled title="Google Drive belum terhubung / expired"' : ''; ?>>
                                <iconify-icon icon="lucide:upload-cloud"></iconify-icon> Unggah Berkas
                            </button>
                            <?php echo form_close(); ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </div><!-- /tab-modul -->

        <!-- ============================================================ -->
        <!-- TAB 3: Rangkuman Pembelajaran (AI)                           -->
        <!-- ============================================================ -->
        <div class="tab-pane fade" id="tab-rangkuman" role="tabpanel">

            <style>
                /* Styling Kontras Tinggi Tab Rangkuman */
                #tab-rangkuman {
                    color: #1f2937;
                }
                #tab-rangkuman .text-secondary-light,
                #tab-rangkuman .text-muted {
                    color: #4b5563 !important; /* Abu tua jelas kontras tinggi */
                }
                #tab-rangkuman .text-secondary-dark {
                    color: #374151 !important; /* Abu tua pekat */
                }
                #tab-rangkuman .rangkuman-ai-rendered {
                    color: #1f2937;
                    font-size: 14.5px;
                    line-height: 1.65;
                }
                #tab-rangkuman .rangkuman-ai-rendered p {
                    color: #374151 !important; /* Abu tua kontras dengan background putih */
                    line-height: 1.65;
                }
                #tab-rangkuman .rangkuman-ai-rendered li,
                #tab-rangkuman .rangkuman-ai-rendered span:not(.badge),
                #tab-rangkuman .rangkuman-ai-rendered td,
                #tab-rangkuman .rangkuman-ai-rendered div:not(.alert):not(.card):not(.badge) {
                    color: #374151;
                }
                #tab-rangkuman .rangkuman-ai-rendered .text-muted,
                #tab-rangkuman .rangkuman-ai-rendered .text-secondary,
                #tab-rangkuman .rangkuman-ai-rendered .text-secondary-light,
                #tab-rangkuman .rangkuman-ai-rendered .text-secondary-dark {
                    color: #374151 !important;
                }
                #tab-rangkuman .rangkuman-ai-rendered strong,
                #tab-rangkuman .rangkuman-ai-rendered b {
                    color: #111827 !important; /* Hitam tegas untuk label/heading */
                }
                #tab-rangkuman .rangkuman-ai-rendered h1,
                #tab-rangkuman .rangkuman-ai-rendered h2,
                #tab-rangkuman .rangkuman-ai-rendered h3,
                #tab-rangkuman .rangkuman-ai-rendered h4,
                #tab-rangkuman .rangkuman-ai-rendered h5,
                #tab-rangkuman .rangkuman-ai-rendered h6 {
                    color: #111827;
                    font-weight: 700;
                }
                #tab-rangkuman .rangkuman-ai-rendered .bg-neutral-50 {
                    background-color: #f8fafc !important;
                    border-color: #cbd5e1 !important;
                }
            </style>

            <!-- Hero Card / Pengantar -->
            <div class="card border-0 shadow-sm radius-12 mb-24 overflow-hidden">
                <div class="card-body p-24 text-white" style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 50%, #9333ea 100%);">
                    <div class="row align-items-center justify-content-between position-relative z-1">
                        <div class="col-lg-8">
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-white text-purple-700 px-10 py-4 radius-6 fw-bold text-xs d-inline-flex align-items-center gap-1">
                                    <iconify-icon icon="logos:google-gemini" class="align-middle"></iconify-icon>
                                    Asisten AI Kurikulum Sederhana
                                </span>
                                <?php if ($has_rangkuman): ?>
                                    <span class="badge bg-success-500 text-white px-10 py-4 radius-6 text-xs fw-semibold">Rangkuman Aktif</span>
                                <?php endif; ?>
                            </div>
                            <h5 class="text-white fw-bold mb-2">Rangkuman Pembelajaran Berbahasa Sederhana</h5>
                            <p class="text-white text-opacity-85 text-sm mb-0">
                                Menyajikan tujuan dan alur pembelajaran dalam bahasa sehari-hari yang mudah dipahami oleh murid maupun orang tua. 
                                Memuat batasan materi yang jelas (apa saja yang dipelajari dan apa yang tidak perlu dipelajari terlalu dalam) tanpa istilah kurikulum yang kaku.
                            </p>
                        </div>
                        <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                            <?php if ($can_generate_rangkuman): ?>
                                <?php echo form_open(isset($generate_rangkuman_ai_url) ? $generate_rangkuman_ai_url : '#', ['id' => 'formHeaderGenerateRangkuman', 'class' => 'd-inline']); ?>
                                <button type="submit" class="btn btn-warning text-dark fw-bold radius-8 px-20 py-10 shadow-sm d-inline-flex align-items-center gap-2" onclick="return confirm('AI akan membaca berkas CP, ATP, dan KKTP lalu menyusun rangkuman pembelajaran berbahasa santun & mudah dipahami anak. Lanjutkan?')">
                                    <iconify-icon icon="solar:stars-minimalistic-bold" class="text-lg"></iconify-icon>
                                    <?php echo $has_rangkuman ? 'Susun Ulang via AI' : 'Susun Rangkuman Sekarang'; ?>
                                </button>
                                <?php echo form_close(); ?>
                            <?php else: ?>
                                <button type="button" class="btn btn-light text-muted radius-8 px-16 py-10 fw-semibold shadow-xs" disabled title="Dokumen CP, ATP, dan KKTP harus sudah dibuat/diunggah terlebih dahulu">
                                    <iconify-icon icon="solar:lock-bold" class="me-1"></iconify-icon> Fitur Terkunci (Butuh CP, ATP, & KKTP)
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Syarat Kelengkapan Berkas (CP, ATP, KKTP) -->
            <div class="card border-0 shadow-sm radius-12 mb-24">
                <div class="card-header bg-transparent border-bottom p-20 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h6 class="text-primary-light mb-0 fw-semibold text-sm d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:checklist-minimalistic-bold" class="text-primary-600 text-lg"></iconify-icon>
                        Syarat Dokumen Acuan AI (CP, ATP, & KKTP)
                    </h6>
                    <span class="text-xs <?php echo $can_generate_rangkuman ? 'text-success-600 fw-bold' : 'text-danger-600 fw-medium'; ?>">
                        <?php 
                        $doc_count = ($has_cp ? 1 : 0) + ($has_atp ? 1 : 0) + ($has_kktp ? 1 : 0);
                        echo $can_generate_rangkuman 
                            ? '<iconify-icon icon="solar:check-circle-bold" class="align-middle text-sm me-1"></iconify-icon> Semua Dokumen Acuan Siap (3/3)' 
                            : '<iconify-icon icon="solar:danger-triangle-bold" class="align-middle text-sm me-1"></iconify-icon> Belum Lengkap (' . $doc_count . '/3 Dokumen)'; 
                        ?>
                    </span>
                </div>
                <div class="card-body p-20">
                    <div class="row g-3">
                        <!-- CP Status -->
                        <div class="col-md-4">
                            <div class="p-16 radius-8 border <?php echo $has_cp ? 'border-success-200 bg-success-50' : 'border-danger-200 bg-danger-50'; ?> d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="w-36-px h-36-px radius-8 d-flex align-items-center justify-content-center <?php echo $has_cp ? 'bg-success-100 text-success-700' : 'bg-danger-100 text-danger-700'; ?> flex-shrink-0">
                                        <iconify-icon icon="<?php echo $has_cp ? 'solar:document-check-bold' : 'solar:document-cross-bold'; ?>" class="text-xl"></iconify-icon>
                                    </div>
                                    <div>
                                        <strong class="text-xs text-primary-light d-block">1. Capaian Pembelajaran (CP)</strong>
                                        <span class="text-2xs <?php echo $has_cp ? 'text-success-700' : 'text-danger-600'; ?>">
                                            <?php echo $has_cp ? 'Sudah Tersedia' : 'Belum Ada / Belum Diunggah'; ?>
                                        </span>
                                    </div>
                                </div>
                                <?php if ($has_cp): ?>
                                    <iconify-icon icon="solar:check-circle-bold" class="text-success-600 text-xl"></iconify-icon>
                                <?php else: ?>
                                    <iconify-icon icon="solar:close-circle-bold" class="text-danger-600 text-xl"></iconify-icon>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- ATP Status -->
                        <div class="col-md-4">
                            <div class="p-16 radius-8 border <?php echo $has_atp ? 'border-success-200 bg-success-50' : 'border-danger-200 bg-danger-50'; ?> d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="w-36-px h-36-px radius-8 d-flex align-items-center justify-content-center <?php echo $has_atp ? 'bg-success-100 text-success-700' : 'bg-danger-100 text-danger-700'; ?> flex-shrink-0">
                                        <iconify-icon icon="<?php echo $has_atp ? 'solar:document-check-bold' : 'solar:document-cross-bold'; ?>" class="text-xl"></iconify-icon>
                                    </div>
                                    <div>
                                        <strong class="text-xs text-primary-light d-block">2. Alur Tujuan Pembelajaran (ATP)</strong>
                                        <span class="text-2xs <?php echo $has_atp ? 'text-success-700' : 'text-danger-600'; ?>">
                                            <?php echo $has_atp ? 'Sudah Tersedia' : 'Belum Ada / Belum Diunggah'; ?>
                                        </span>
                                    </div>
                                </div>
                                <?php if ($has_atp): ?>
                                    <iconify-icon icon="solar:check-circle-bold" class="text-success-600 text-xl"></iconify-icon>
                                <?php else: ?>
                                    <iconify-icon icon="solar:close-circle-bold" class="text-danger-600 text-xl"></iconify-icon>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- KKTP Status -->
                        <div class="col-md-4">
                            <div class="p-16 radius-8 border <?php echo $has_kktp ? 'border-success-200 bg-success-50' : 'border-danger-200 bg-danger-50'; ?> d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="w-36-px h-36-px radius-8 d-flex align-items-center justify-content-center <?php echo $has_kktp ? 'bg-success-100 text-success-700' : 'bg-danger-100 text-danger-700'; ?> flex-shrink-0">
                                        <iconify-icon icon="<?php echo $has_kktp ? 'solar:document-check-bold' : 'solar:document-cross-bold'; ?>" class="text-xl"></iconify-icon>
                                    </div>
                                    <div>
                                        <strong class="text-xs text-primary-light d-block">3. Kriteria Ketercapaian (KKTP)</strong>
                                        <span class="text-2xs <?php echo $has_kktp ? 'text-success-700' : 'text-danger-600'; ?>">
                                            <?php echo $has_kktp ? 'Sudah Tersedia' : 'Belum Ada / Belum Diunggah'; ?>
                                        </span>
                                    </div>
                                </div>
                                <?php if ($has_kktp): ?>
                                    <iconify-icon icon="solar:check-circle-bold" class="text-success-600 text-xl"></iconify-icon>
                                <?php else: ?>
                                    <iconify-icon icon="solar:close-circle-bold" class="text-danger-600 text-xl"></iconify-icon>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <?php if (!$can_generate_rangkuman): ?>
                        <div class="alert alert-warning bg-warning-50 border-warning-200 radius-8 p-12 mt-16 mb-0 d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-2 text-xs text-warning-900">
                                <iconify-icon icon="solar:shield-warning-bold" class="text-lg text-warning-600 flex-shrink-0"></iconify-icon>
                                <span>Penyusunan Rangkuman AI <strong>hanya aktif</strong> jika dokumen <strong>CP</strong>, <strong>ATP</strong>, dan <strong>KKTP</strong> ketiganya sudah digenerate atau diunggah. Silakan lengkapi berkas terlebih dahulu.</span>
                            </div>
                            <button type="button" class="btn btn-xs btn-warning text-dark radius-6 px-12 py-6 fw-bold" onclick="document.querySelector('#berkas-tab').click();">
                                <iconify-icon icon="solar:folder-with-files-linear" class="me-1"></iconify-icon> Buka Tab Berkas Perangkat &rarr;
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Konten Hasil Rangkuman AI -->
            <?php if ($has_rangkuman): ?>
                <div class="card border-0 shadow-sm radius-12 mb-24" id="printable-rangkuman-card">
                    <div class="card-header bg-white border-bottom p-20 d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            <h6 class="mb-1 text-primary-light fw-bold d-flex align-items-center gap-2">
                                <iconify-icon icon="solar:book-bookmark-bold" class="text-primary-600 text-lg"></iconify-icon>
                                Rangkuman Pembelajaran untuk Murid & Orang Tua
                            </h6>
                            <span class="text-xs fw-medium" style="color: #4b5563;">
                                Bahasa sederhana hasil telaah AI dari CP, ATP, & KKTP mata pelajaran <?php echo html_escape($item->nama_mapel); ?>.
                            </span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary radius-8 px-14 py-8 d-inline-flex align-items-center gap-1" onclick="salinRangkumanText();" id="btnSalinRangkuman">
                                <iconify-icon icon="solar:copy-bold" class="text-sm"></iconify-icon> Salin Teks
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-primary radius-8 px-14 py-8 d-inline-flex align-items-center gap-1" onclick="cetakRangkuman();">
                                <iconify-icon icon="solar:printer-bold" class="text-sm"></iconify-icon> Cetak / PDF
                            </button>
                            <?php if ($can_generate_rangkuman): ?>
                                <?php echo form_open(isset($generate_rangkuman_ai_url) ? $generate_rangkuman_ai_url : '#', ['class' => 'd-inline']); ?>
                                <button type="submit" class="btn btn-sm btn-primary-600 text-white radius-8 px-14 py-8 d-inline-flex align-items-center gap-1" onclick="return confirm('Susun ulang rangkuman pembelajaran via AI? Hasil sebelumnya akan diperbarui.')">
                                    <iconify-icon icon="solar:restart-bold" class="text-sm"></iconify-icon> Generate Ulang
                                </button>
                                <?php echo form_close(); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-body p-24" id="rangkuman-content-area">
                        <!-- Tampilan Hasil AI -->
                        <div class="rangkuman-ai-rendered">
                            <?php echo $perangkat->rangkuman_ai; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <!-- State Belum Digenerate -->
                <div class="card border-0 shadow-sm radius-12 mb-24 text-center py-48 px-24">
                    <div class="w-80-px h-80-px bg-primary-50 text-primary-600 radius-50 d-inline-flex align-items-center justify-content-center mx-auto mb-16">
                        <iconify-icon icon="solar:stars-minimalistic-bold" class="text-4xl"></iconify-icon>
                    </div>
                    <h5 class="fw-bold text-primary-light mb-2">Rangkuman Pembelajaran Belum Disusun</h5>
                    <p class="text-sm max-w-600 mx-auto mb-20" style="color: #374151; line-height: 1.6;">
                        <?php if ($can_generate_rangkuman): ?>
                            Dokumen acuan <strong>CP</strong>, <strong>ATP</strong>, dan <strong>KKTP</strong> Anda sudah lengkap dan siap! Klik tombol di bawah ini untuk menyusun ringkasan alur dan tujuan pembelajaran dengan bahasa yang sederhana, mudah dipahami anak, dan dilengkapi batasan materi.
                        <?php else: ?>
                            Fitur ini memerlukan dokumen <strong>Capaian Pembelajaran (CP)</strong>, <strong>Alur Tujuan Pembelajaran (ATP)</strong>, dan <strong>KKTP</strong> sebagai bahan acuan materi sebelum AI dapat menyusun rangkuman.
                        <?php endif; ?>
                    </p>
                    <div>
                        <?php if ($can_generate_rangkuman): ?>
                            <?php echo form_open(isset($generate_rangkuman_ai_url) ? $generate_rangkuman_ai_url : '#', ['class' => 'd-inline']); ?>
                            <button type="submit" class="btn btn-primary-600 radius-8 px-24 py-12 fw-bold text-white shadow-sm d-inline-flex align-items-center gap-2" onclick="return confirm('AI akan menyusun rangkuman pembelajaran sederhana dari CP, ATP, dan KKTP. Lanjutkan?')">
                                <iconify-icon icon="solar:magic-stick-3-bold" class="text-lg"></iconify-icon> Susun Rangkuman Pembelajaran via AI
                            </button>
                            <?php echo form_close(); ?>
                        <?php else: ?>
                            <button type="button" class="btn btn-outline-secondary radius-8 px-20 py-10" onclick="document.querySelector('#berkas-tab').click();">
                                <iconify-icon icon="solar:arrow-left-linear" class="me-1"></iconify-icon> Buka Berkas Perangkat (Lengkapi CP, ATP, & KKTP)
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div><!-- /tab-rangkuman -->

</div><!-- /tab-content -->
</div><!-- /dashboard-main-body -->


<!-- ================================================================ -->
<!-- Modal: Edit Agenda (TinyMCE)                                     -->
<!-- ================================================================ -->
<div class="modal fade" id="modalEditAgenda" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content radius-12 border-0 overflow-hidden shadow-lg">
            <?php echo form_open($save_agenda_url, ['id' => 'form-edit-agenda']); ?>
            <div class="modal-header bg-warning-900 p-20 text-light border-0">
                <h6 class="modal-title text-light" id="modal-agenda-title">Edit Agenda Harian</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-24">
                <input type="hidden" name="id_agenda" id="modal-id-agenda">
                <input type="hidden" name="slide_drive_id" id="modal-slide-drive-id">
                <div class="row gy-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">Hari / Tanggal</label>
                        <input type="text" id="modal-date-text" readonly class="form-control-plaintext fw-bold text-primary-light">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">Status</label>
                        <select name="status" id="modal-status" class="form-select radius-8">
                            <option value="Belum">Belum Terlaksana</option>
                            <option value="Terlaksana">Terlaksana</option>
                            <option value="Libur">Libur KBM</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">Jml Jam</label>
                        <div class="input-group">
                            <input type="number" name="jumlah_jam" id="modal-jumlah-jam" class="form-control radius-8">
                            <span class="input-group-text">JP</span>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">Jam Mulai</label>
                        <input type="time" name="jam_mulai" id="modal-jam-mulai" class="form-control radius-8">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">Jam Selesai</label>
                        <input type="time" name="jam_selesai" id="modal-jam-selesai" class="form-control radius-8">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">Materi Pembelajaran</label>
                        <textarea id="modal-materi-editor" class="tinymce-editor"></textarea>
                        <input type="hidden" name="materi" id="modal-materi-submit">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">Kegiatan Pembelajaran</label>
                        <textarea id="modal-kegiatan-editor" class="tinymce-editor"></textarea>
                        <input type="hidden" name="kegiatan" id="modal-kegiatan-submit">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">Catatan / Hambatan</label>
                        <input type="text" name="catatan" id="modal-catatan" placeholder="Misal: Siswa antusias, listrik padam..." class="form-control radius-8">
                    </div>
                    
                    <!-- Widget Asisten AI (Google Gemini) -->
                    <div class="col-12">
                        <div class="card border border-primary-200 bg-primary-50 radius-12 p-16">
                            <div class="d-flex align-items-center justify-content-between mb-12">
                                <h6 class="text-primary-600 mb-0 d-flex align-items-center gap-2 text-sm fw-bold">
                                    <iconify-icon icon="logos:google-gemini" style="font-size:18px;"></iconify-icon>
                                    Generate Media & Materi Pembelajaran (Google AI)
                                </h6>
                                <span class="badge bg-primary-100 text-primary-600 text-xs px-8 py-4 radius-4">Kurikulum Merdeka</span>
                            </div>

                            <div class="row gy-2">
                                <div class="col-md-5">
                                    <label class="form-label text-xs fw-semibold text-secondary-light mb-4">Pilih Jenis Output / Media</label>
                                    <select id="ai-media-type" class="form-select form-select-sm radius-8 text-xs">
                                        <option value="gambar">🖼️ Diagram / Visual (SVG/HTML Card)</option>
                                        <option value="slide">📊 Slide Presentasi Interaktif</option>
                                        <option value="materi">📝 Rangkuman Materi & Kuis Pembelajaran</option>
                                        <option value="youtube">🎬 Cari Link Video YouTube Relevan</option>
                                    </select>
                                </div>
                                <div class="col-md-7">
                                    <label class="form-label text-xs fw-semibold text-secondary-light mb-4">Prompt / Instruksi Tambahan (Opsional)</label>
                                    <input type="text" id="ai-custom-prompt" placeholder="Contoh: Buat slide 4 poin penting, buat diagram daur air..." class="form-control form-control-sm radius-8 text-xs">
                                </div>
                                <div class="col-12 mt-8 d-flex flex-wrap justify-content-between align-items-center gap-2">
                                    <span class="text-xs text-secondary-light">
                                        <i class="ri-information-line me-1"></i> Audio & Video generator tidak diperkenankan; video dicari dari YouTube.
                                    </span>
                                    <button type="button" id="btn-generate-ai-media" class="btn btn-sm btn-primary-600 radius-8 px-16 py-6 text-xs d-inline-flex align-items-center gap-1">
                                        <iconify-icon icon="solar:stars-minimalistic-bold" class="text-sm"></iconify-icon>
                                        <span id="ai-btn-text">Generate dengan AI</span>
                                    </button>
                                </div>
                            </div>
                            <div id="ai-media-alert" class="mt-8 d-none"></div>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label fw-semibold text-primary-light text-sm mb-8">
                            <iconify-icon icon="logos:youtube-icon" class="me-1" style="font-size:16px;"></iconify-icon>
                            Link Video Pembelajaran (Opsional)
                        </label>
                        <input type="url" name="link_video" id="modal-link-video"
                               placeholder="https://www.youtube.com/watch?v=..."
                               class="form-control radius-8">
                        <div class="text-xs text-secondary-light mt-4">Tempel URL YouTube atau platform video lain sebagai referensi belajar untuk pertemuan ini.</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer p-20 border-0 bg-light d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-secondary radius-8 px-20 py-10" data-bs-dismiss="modal">Tutup</button>
                <button type="submit" class="btn btn-primary-600 radius-8 px-20 py-10">
                    <iconify-icon icon="lucide:check" class="me-1"></iconify-icon> Simpan Perubahan
                </button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>


<!-- ================================================================ -->
<!-- Modal: Salin Isi Agenda dari Sumber Lain                        -->
<!-- ================================================================ -->
<?php if ($source_last_year_id || !empty($other_active_rombel_agendas)): ?>
    <div class="modal fade" id="modalSalinAgenda" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content radius-12 border-0 overflow-hidden shadow-lg">
                <?php echo form_open($salin_agenda_url, ['id' => 'form-salin-agenda']); ?>
                <input type="hidden" name="salin" value="1">
                <div class="modal-header bg-neutral-800 p-20 border-0">
                    <h6 class="modal-title text-white">Salin Isi Agenda dari Sumber</h6>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-24">
                    <p class="text-sm text-secondary-light mb-20">
                        Pilih sumber agenda yang akan disalin isinya (materi, kegiatan, status) ke agenda rombel ini.
                        Penyalinan dilakukan berdasarkan nomor pertemuan yang cocok.
                    </p>

                    <div class="d-flex flex-column gap-12">

                        <?php 
                        $first_checked = false;
                        if ($source_last_year_id): 
                            $first_checked = true;
                        ?>
                            <label class="d-flex align-items-start gap-12 p-16 border border-2 border-primary radius-12 cursor-pointer salin-option" style="cursor:pointer">
                                <input type="radio" name="source_id" value="<?php echo $source_last_year_id ?>" class="form-check-input mt-1 flex-shrink-0" checked>
                                <div>
                                    <span class="fw-semibold text-primary-light d-block">
                                        <iconify-icon icon="lucide:history" class="me-1"></iconify-icon>
                                        Salin dari Tahun Lalu
                                    </span>
                                    <span class="text-xs text-secondary-light">
                                        Rombel <?php echo html_escape($item->nama_rombel) ?> — Mapel <?php echo html_escape($item->nama_mapel) ?> — Tahun sebelumnya
                                    </span>
                                </div>
                            </label>
                        <?php endif; ?>

                        <?php foreach ($other_active_rombel_agendas as $index => $rombel): 
                            $checked_attr = '';
                            $border_class = 'border-secondary';
                            if (!$first_checked && $index === 0) {
                                $checked_attr = 'checked';
                                $border_class = 'border-primary';
                            }
                        ?>
                            <label class="d-flex align-items-start gap-12 p-16 border border-2 <?php echo $border_class ?> radius-12 cursor-pointer salin-option" style="cursor:pointer">
                                <input type="radio" name="source_id" value="<?php echo $rombel->id_pembelajaran_mapel ?>" class="form-check-input mt-1 flex-shrink-0" <?php echo $checked_attr ?>>
                                <div>
                                    <span class="fw-semibold text-primary-light d-block">
                                        <iconify-icon icon="lucide:users" class="me-1"></iconify-icon>
                                        Salin dari Rombel <?php echo html_escape($rombel->nama_rombel) ?>
                                    </span>
                                    <span class="text-xs text-secondary-light">
                                        <?php echo html_escape($item->nama_mapel) ?> — <?php echo html_escape($rombel->tahun_pelajaran . ' (' . $rombel->semester . ')') ?> (<?php echo $rombel->total_agenda ?> Agenda)
                                    </span>
                                </div>
                            </label>
                        <?php endforeach; ?>

                    </div>
                </div>
                <div class="modal-footer p-20 border-0 bg-light d-flex justify-content-end gap-2">
                    <button type="button" class="btn btn-secondary radius-8 px-20 py-10" data-bs-dismiss="modal">Batal</button>
                    <button type="submit"
                        onclick="return confirm('Menyalin akan menimpa isi materi & kegiatan agenda saat ini. Lanjutkan?')"
                        class="btn btn-neutral-700 radius-8 px-20 py-10 text-white">
                        <iconify-icon icon="lucide:copy" class="me-1"></iconify-icon> Salin Sekarang
                    </button>
                </div>
                <?php echo form_close(); ?>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Modal Lihat Capaian Pembelajaran (CP) Terkait Mapel & Tingkat/Fase -->
<div class="modal fade" id="modalLihatCpMapel" tabindex="-1" aria-labelledby="modalLihatCpMapelTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content radius-16 border-0 shadow-lg">
            <div class="modal-header border-bottom bg-light px-24 py-16 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="modal-title fw-bold text-primary-light d-flex align-items-center gap-2 mb-1" id="modalLihatCpMapelTitle">
                        <iconify-icon icon="solar:document-text-bold" class="text-primary-600 text-xl align-middle"></iconify-icon>
                        Capaian Pembelajaran (CP) - <?php echo html_escape($item->nama_mapel); ?>
                    </h6>
                    <div class="text-xs text-secondary-light">
                        <span class="badge bg-primary-100 text-primary-700 border border-primary-200 radius-4 px-6 py-2 fw-semibold">
                            <?php echo !empty($fase_info) ? html_escape($fase_info->nama_fase) : 'Fase Pembelajaran'; ?>
                        </span>
                        <span class="ms-1">Tingkat: <strong><?php echo html_escape($item->nama_tingkat); ?></strong></span>
                        <span class="mx-1">&bull;</span>
                        <span>Jenjang: <strong><?php echo !empty($fase_info->jenjang) ? html_escape($fase_info->jenjang) : html_escape($item->nama_jenjang ?? 'Sekolah'); ?></strong></span>
                        <span class="mx-1">&bull;</span>
                        <span class="text-muted">Standar BSKAP No. 046/H/KR/2025</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-24">
                <!-- Info Box Fase -->
                <div class="alert bg-primary-50 text-primary-900 border border-primary-200 radius-12 p-16 d-flex align-items-start gap-12 mb-20">
                    <iconify-icon icon="solar:info-circle-bold" class="text-2xl text-primary-600 flex-shrink-0 mt-1"></iconify-icon>
                    <div class="text-xs" style="line-height: 1.6;">
                        <div class="fw-bold text-primary-900 mb-1 text-sm">
                            <?php echo !empty($fase_info) ? html_escape($fase_info->nama_fase) : 'Fase Kurikulum'; ?>
                        </div>
                        <div class="text-secondary-light">
                            <?php echo !empty($fase_info->deskripsi) ? html_escape($fase_info->deskripsi) : 'Fase kurikulum pembelajaran standar nasional.'; ?>
                        </div>
                    </div>
                </div>

                <!-- Tabel CP Terkait -->
                <div class="table-responsive radius-12 border">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="text-center text-xs text-secondary-light py-12 px-12" style="width: 50px;">No</th>
                                <th class="text-xs text-secondary-light py-12 px-16" style="width: 220px;">Elemen</th>
                                <th class="text-xs text-secondary-light py-12 px-16">Capaian Pembelajaran (CP)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($master_cp_list)): ?>
                                <?php $cp_no = 1; foreach ($master_cp_list as $cp): ?>
                                    <tr>
                                        <td class="text-center text-xs text-secondary-light fw-medium py-16 px-12 align-top">
                                            <?php echo $cp_no++; ?>
                                        </td>
                                        <td class="py-16 px-16 align-top">
                                            <span class="badge bg-primary-50 text-primary-700 border border-primary-200 radius-6 px-10 py-6 text-xs fw-semibold text-wrap text-start d-inline-block">
                                                <?php echo html_escape($cp->elemen); ?>
                                            </span>
                                        </td>
                                        <td class="py-16 px-16 align-top">
                                            <div class="text-xs text-secondary-light fw-normal" style="line-height: 1.7; text-align: justify;">
                                                <?php echo nl2br(html_escape($cp->deskripsi_cp ?? ($cp->capaian_pembelajaran ?? ''))); ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center py-32 text-muted text-xs">
                                        <iconify-icon icon="solar:folder-open-linear" class="text-3xl text-secondary-light d-block mb-8 mx-auto"></iconify-icon>
                                        Belum ada butir Capaian Pembelajaran terdaftar untuk mata pelajaran ini pada fase/tingkat ini di tabel master.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-top bg-light px-24 py-16 d-flex align-items-center justify-content-between">
                <span class="text-xs text-muted">
                    Total: <strong><?php echo !empty($master_cp_list) ? count($master_cp_list) : 0; ?> Elemen CP</strong>
                </span>
                <button type="button" class="btn btn-sm btn-secondary radius-8 px-20 py-8" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Preview Document Google Drive & Lokal -->
<div class="modal fade" id="modalPreviewDoc" tabindex="-1" aria-labelledby="previewDocTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content radius-16 border-0 shadow-lg">
            <div class="modal-header border-bottom bg-light px-24 py-16 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:document-text-bold" class="text-primary-600 text-2xl"></iconify-icon>
                    <h6 class="modal-title fw-semibold text-primary-light mb-0" id="previewDocTitle">Pratinjau Dokumen</h6>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-16" id="preview-doc-body" style="background-color: #f8fafc; min-height: 520px;">
                <!-- Ajax content loads here -->
            </div>
            <div class="modal-footer border-top bg-light px-24 py-16 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2">
                    <a id="btnOpenDriveDirect" href="#" target="_blank" class="btn btn-sm btn-primary radius-8 px-16 py-8 d-inline-flex align-items-center gap-1">
                        <iconify-icon icon="lucide:external-link"></iconify-icon> Buka Dokumen
                    </a>
                    <a id="btnDownloadPreviewDoc" href="#" class="btn btn-sm btn-outline-primary radius-8 px-16 py-8 d-inline-flex align-items-center gap-1 d-none">
                        <iconify-icon icon="lucide:download"></iconify-icon> Unduh Berkas
                    </a>
                </div>
                <button type="button" class="btn btn-sm btn-secondary radius-8 px-20 py-8" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Konfigurasi AI Dokumen Pembelajaran (Default Prompt & Custom Prompt) -->
<div class="modal fade" id="modalAiGenerateConfig" tabindex="-1" aria-labelledby="aiConfigTitle" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content radius-16 border-0 shadow-lg">
            <div class="modal-header border-bottom bg-light px-24 py-16 d-flex align-items-center justify-content-between">
                <div>
                    <h6 class="modal-title fw-bold text-primary-light d-flex align-items-center gap-2 mb-1" id="aiConfigTitle">
                        <iconify-icon icon="logos:google-gemini" class="align-middle"></iconify-icon>
                        Konfigurasi AI Dokumen
                    </h6>
                    <div class="text-xs text-secondary-light">
                        <span class="badge bg-primary-50 text-primary-700 border border-primary-200 radius-4 px-6 py-2 fw-semibold">
                            <?php echo html_escape($item->nama_mapel); ?>
                        </span>
                        <span class="ms-1">Tingkat: <strong><?php echo html_escape($item->nama_tingkat); ?></strong></span>
                        <span class="mx-1">•</span>
                        <span>Semester: <strong id="aiConfigSemesterLabel"><?php echo html_escape($item->semester); ?></strong></span>
                        <span class="mx-1">•</span>
                        <span>Kurikulum: <strong><?php echo html_escape(isset($item->kurikulum) ? $item->kurikulum : 'Kurikulum Merdeka'); ?></strong></span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <?php echo form_open($generate_berkas_ai_url, ['id' => 'formAiGenerate']); ?>
            <input type="hidden" name="field" id="ai-field-input" value="file_prota">
            <input type="hidden" name="semester_target" id="ai-semester-target-input" value="">
            <span id="aiConfigDocLabel" class="d-none">1. Program Tahunan (Prota)</span>

            <div class="modal-body p-24">
                
                <!-- Section Khusus Kisi-kisi (Muncul otomatis jika kisi_sts / kisi_sas) -->
                <div id="kisi-parameters-section" class="d-none mb-20 p-16 bg-neutral-50 radius-12 border">
                    <div id="kisi-ats-hint" class="alert alert-info py-10 px-16 text-xs mb-16 radius-8 d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:info-circle-bold" class="text-lg flex-shrink-0 text-info-600"></iconify-icon>
                        <span><strong>Cakupan Asesmen Tengah Semester (ATS):</strong> AI otomatis membatasi materi pada <strong>setengah (50%) materi bab pertama</strong> semester ini.</span>
                    </div>
                    <div id="kisi-sas-hint" class="alert alert-success py-10 px-16 text-xs mb-16 radius-8 d-flex align-items-center gap-2 d-none">
                        <iconify-icon icon="solar:check-circle-bold" class="text-lg flex-shrink-0 text-success-600"></iconify-icon>
                        <span><strong>Cakupan Asesmen Akhir Semester (AAS):</strong> AI menyusun kisi-kisi penulisan soal yang mencakup <strong>seluruh materi semester</strong> secara komprehensif.</span>
                    </div>

                    <div class="mb-12">
                        <label class="form-label text-xs fw-semibold text-secondary-light">Bentuk Soal</label>
                        <select name="bentuk_soal" id="kisi-bentuk-soal" class="form-select radius-8 text-xs">
                            <option value="Pilihan Ganda &amp; Essai">Pilihan Ganda &amp; Essai</option>
                            <option value="Pilihan Ganda">Pilihan Ganda</option>
                            <option value="Essai">Essai</option>
                        </select>
                    </div>

                    <div class="row gy-3 mb-12">
                        <div class="col-6" id="form-group-pg">
                            <label class="form-label text-xs fw-semibold text-secondary-light">Jumlah Soal PG</label>
                            <input type="number" name="jumlah_pg" id="kisi-jumlah-pg" value="20" min="0" max="100" class="form-control radius-8 text-xs">
                        </div>
                        <div class="col-6" id="form-group-essai">
                            <label class="form-label text-xs fw-semibold text-secondary-light">Jumlah Soal Essai</label>
                            <input type="number" name="jumlah_essai" id="kisi-jumlah-essai" value="5" min="0" max="100" class="form-control radius-8 text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="form-label text-xs fw-semibold text-secondary-light">Alokasi Waktu (Menit)</label>
                        <input type="number" name="alokasi_waktu" id="kisi-alokasi-waktu" value="90" min="10" max="300" class="form-control radius-8 text-xs">
                    </div>
                </div>

                <!-- Bagian 1: Keterangan Format Dokumen Otomatis -->
                <div class="mb-20">
                    <div class="d-flex align-items-center justify-content-between mb-8">
                        <label class="form-label text-xs fw-bold text-secondary-light mb-0 d-inline-flex align-items-center gap-1">
                            <iconify-icon icon="solar:document-text-bold" class="text-primary-600 text-sm"></iconify-icon>
                            Format Dokumen yang Akan Dibuat
                        </label>
                        <span class="badge bg-primary-50 text-primary-700 border border-primary-200 text-xs radius-4 px-6 py-2">Standar Kurikulum</span>
                    </div>
                    <div class="p-16 radius-8 bg-neutral-50 border border-neutral-200 text-xs text-neutral-800 d-flex align-items-start gap-12" style="line-height: 1.6;">
                        <iconify-icon icon="solar:info-circle-bold" class="text-primary-600 text-lg flex-shrink-0 mt-1"></iconify-icon>
                        <div id="ai-keterangan-text" class="fw-medium">
                            AI akan membuatkan anda dokumen Program Tahunan dengan format mulai dari Identitas Sekolah & Guru, Tabel Distribusi Alokasi Waktu: Bab/Materi Pokok, Capaian Pembelajaran, Alokasi JP, dan Keterangan Pertemuan.
                        </div>
                    </div>
                    <textarea id="ai-default-prompt" class="d-none" readonly></textarea>
                </div>

                <!-- Bagian 2: Prompt Tambahan / Kustom dari Pengguna -->
                <div class="mb-8">
                    <div class="d-flex align-items-center justify-content-between mb-8">
                        <label class="form-label text-xs fw-bold text-secondary-light mb-0 d-inline-flex align-items-center gap-1">
                            <iconify-icon icon="solar:pen-new-square-bold" class="text-success-600 text-sm"></iconify-icon>
                            Prompt Tambahan / Instruksi Khusus (Opsional)
                        </label>
                        <span class="badge bg-success-50 text-success-700 border border-success-200 text-xs radius-4 px-6 py-2">Personalisasi</span>
                    </div>
                    <textarea name="custom_prompt" id="ai-doc-custom-prompt" class="form-control radius-8 text-xs" rows="3" placeholder="Contoh: Fokuskan materi pada logika pemrograman dasar dan pemecahan masalah. Berikan contoh kasus nyata etika bermedia sosial di lingkungan madrasah/sekolah..."></textarea>
                    <span class="text-xs text-muted mt-4 d-block">
                        Tambahkan instruksi spesifik di atas jika ingin menyempurnakan atau menyesuaikan dokumen agar lebih personal sesuai karakteristik kelas Anda.
                    </span>
                </div>

                <!-- Bagian 3: Opsi Halaman Sampul (Cover Page) -->
                <div class="mb-16 p-12 radius-8 border border-neutral-200 bg-neutral-50 d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-10">
                        <div class="w-36-px h-36-px radius-8 bg-primary-50 text-primary-600 d-flex align-items-center justify-content-center flex-shrink-0">
                            <iconify-icon icon="solar:book-bookmark-bold-duotone" class="text-xl"></iconify-icon>
                        </div>
                        <div>
                            <label for="ai-include-cover" class="form-label text-xs fw-bold text-neutral-800 mb-0 cursor-pointer">Sertakan Halaman Sampul (Cover Formal)</label>
                            <span class="text-xs text-secondary-light d-block">Buat otomatis cover resmi berbingkai lengkap dengan logo sekolah, identitas guru, dan tahun ajaran.</span>
                        </div>
                    </div>
                    <div class="form-check form-switch m-0 ms-2">
                        <input class="form-check-input" type="checkbox" role="switch" name="include_cover" id="ai-include-cover" value="1" checked>
                    </div>
                </div>

            </div>
            <div class="modal-footer border-top bg-light px-24 py-16">
                <button type="button" class="btn btn-secondary radius-8 px-20 py-10 text-xs fw-bold" data-bs-dismiss="modal">Batal</button>
                <button type="button" id="btn-submit-ai-generate" class="btn btn-success radius-8 px-20 py-10 text-xs fw-bold d-inline-flex align-items-center gap-2 trigger-ai" onclick="var f=document.getElementById('formAiGenerate'),c=document.getElementById('modalAiGenerateConfig'),s=document.getElementById('modalAiGeneratingProgress');if(c){c.classList.remove('show');c.style.display='none';}document.querySelectorAll('.modal-backdrop').forEach(function(x){x.remove();});document.body.classList.remove('modal-open');if(s){s.style.setProperty('display','flex','important');}this.disabled=true;setTimeout(function(){if(f)HTMLFormElement.prototype.submit.call(f);},300);return false;">
                                    <iconify-icon icon="logos:google-gemini"></iconify-icon>
                                    <span>Mulai Generate Dokumen via AI</span>
                                </button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<!-- Overlay Loading AI Dokumen Pembelajaran (Fixed Fullscreen Overlay) -->
<div id="modalAiGeneratingProgress" style="display: none; position: fixed; inset: 0; width: 100vw; height: 100vh; z-index: 999999; background: rgba(15, 23, 42, 0.82); backdrop-filter: blur(4px); align-items: center; justify-content: center; padding: 20px;">
    <div style="width: 100%; max-width: 480px; margin: auto;">
        <div class="modal-content radius-16 border-0 shadow-lg text-center p-32 bg-white position-relative">
            <div class="position-relative d-inline-block mx-auto mb-20">
                <div class="w-80-px h-80-px radius-circle bg-primary-50 text-primary-600 d-flex align-items-center justify-content-center shadow-sm">
                    <iconify-icon icon="logos:google-gemini" style="font-size: 42px;"></iconify-icon>
                </div>
                <span class="position-absolute bottom-0 end-0 p-1 bg-success-600 border border-2 border-white radius-circle">
                    <span class="visually-hidden">Aktif</span>
                </span>
            </div>
            
            <h5 class="fw-bold text-neutral-800 mb-8" id="aiLoadingTitle">Sedang Membuat Berkas</h5>
            
            <p class="text-sm text-secondary-light mb-20 lh-base" id="aiLoadingDesc">
                Google Gemini AI sedang merancang draf materi lengkap, menyusun tabel dan struktur kurikulum, membuat sampul dokumen resmi, serta menyimpannya ke Google Drive.
            </p>

            <div class="p-16 radius-12 bg-neutral-50 border border-neutral-200 mb-20 text-start">
                <div class="d-flex align-items-center gap-10 mb-8">
                    <div class="spinner-border spinner-border-sm text-primary flex-shrink-0" role="status"></div>
                    <span class="text-xs fw-semibold text-neutral-800" id="aiLoadingStatusText">Menghubungkan ke Google Gemini AI...</span>
                </div>
                <div class="progress" style="height: 6px;">
                    <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary" role="progressbar" style="width: 100%"></div>
                </div>
            </div>

            <div class="alert alert-warning py-10 px-16 radius-8 text-xs text-start mb-0 border-0 bg-warning-50 text-warning-800 d-flex align-items-center gap-10">
                <iconify-icon icon="solar:info-circle-bold" class="text-xl flex-shrink-0 text-warning-600"></iconify-icon>
                <span class="lh-sm">
                    Proses penyusunan membutuhkan waktu <strong>15–40 detik</strong>. Mohon <strong>tidak menutup atau memuat ulang (refresh)</strong> peramban Anda sampai proses selesai.
                </span>
            </div>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>

<!-- TinyMCE CDN -->
<script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js" referrerpolicy="origin" defer></script>

<script>
    $(document).ready(function() {

        // Cek jika baru saja berhasil men-generate berkas/agenda via AI
        if (localStorage.getItem('ai_generated_just_now') === 'true') {
            localStorage.removeItem('ai_generated_just_now');
            Swal.fire({
                title: '<span style="color:#ef4444; font-weight:bold; font-size:20px;">PENTING: Mohon Telaah Ulang Hasil Dokumen</span>',
                html: '<div style="text-align:justify; font-size:14px; line-height:1.6; color:#374151;">' +
                      '<p>Dokumen ini dihasilkan oleh kecerdasan buatan (AI). Perlu diingat bahwa AI adalah alat bantu, bukan penentu.</p>' +
                      '<p style="margin-top:12px; font-weight: 500;">Sebagai pendidik, Anda adalah benteng utama yang menyaring ilmu. Harap cek kembali kesesuaian materi ini dengan kurikulum dan norma yang berlaku. Jangan biarkan kesalahan teknis teknologi menyesatkan logika dan moral generasi anak bangsa. <strong>Tinjau, edit, dan sempurnakan!</strong></p>' +
                      '</div>',
                icon: 'warning',
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'Saya Mengerti dan Akan Memeriksa',
                allowOutsideClick: false
            });
        }

        // Handle URL tab parameter
        const urlParams = new URLSearchParams(window.location.search);
        const activeTab = urlParams.get('tab');
        const hashTab = window.location.hash;
        if (activeTab === 'semesteran' || hashTab === '#tab-semesteran') {
            const el = document.querySelector('#semesteran-tab');
            if (el) {
                const semesteranTabBtn = new bootstrap.Tab(el);
                semesteranTabBtn.show();
            }
        } else if (activeTab === 'tahunan' || hashTab === '#tab-tahunan' || activeTab === 'berkas' || hashTab === '#tab-berkas') {
            const el = document.querySelector('#berkas-tab');
            if (el) {
                const tahunanTabBtn = new bootstrap.Tab(el);
                tahunanTabBtn.show();
            }
        } else if (activeTab === 'agenda') {
            const el = document.querySelector('#agenda-tab');
            if (el) {
                const agendaTabBtn = new bootstrap.Tab(el);
                agendaTabBtn.show();
            }
        } else if (activeTab === 'modul') {
            const el = document.querySelector('#modul-tab');
            if (el) {
                const modulTabBtn = new bootstrap.Tab(el);
                modulTabBtn.show();
            }
        } else if (activeTab === 'rangkuman' || hashTab === '#tab-rangkuman') {
            const rangkumanTabEl = document.querySelector('#rangkuman-tab');
            if (rangkumanTabEl) {
                const rangkumanTabBtn = new bootstrap.Tab(rangkumanTabEl);
                rangkumanTabBtn.show();
            }
        }

        // Fungsi Salin Teks Rangkuman AI
        window.salinRangkumanText = function() {
            const area = document.getElementById('rangkuman-content-area');
            if (!area) return;
            const text = area.innerText || area.textContent;
            navigator.clipboard.writeText(text).then(function() {
                const btn = document.getElementById('btnSalinRangkuman');
                if (btn) {
                    const orig = btn.innerHTML;
                    btn.innerHTML = '<iconify-icon icon="solar:check-circle-bold" class="text-success text-sm"></iconify-icon> Tersalin!';
                    setTimeout(function() {
                        btn.innerHTML = orig;
                    }, 2000);
                }
            }).catch(function(err) {
                alert('Gagal menyalin teks: ' + err);
            });
        };

        // Kontrak view dinormalisasi di awal file.
        if (is_array($item)) {
            $item = (object) $item;
        }

        // Fungsi Cetak Rangkuman AI
        window.cetakRangkuman = function() {
            const content = document.getElementById('rangkuman-content-area');
            if (!content) return;
            const printWindow = window.open('', '_blank', 'width=900,height=700');
            printWindow.document.write('<html><head><title>Rangkuman Pembelajaran - <?php echo addslashes(html_escape($item->nama_mapel . " " . $item->nama_tingkat)); ?></title>');
            printWindow.document.write('<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">');
            printWindow.document.write('<style>body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif; padding: 30px; color: #1f2937; line-height: 1.6; } h4, h5, h6 { color: #111827; font-weight: 700; } .card { border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 16px; padding: 16px; box-shadow: none; } .badge { font-size: 11px; padding: 4px 8px; border-radius: 4px; } ul, ol { padding-left: 20px; } @media print { .btn, .no-print { display: none !important; } } </style>');
            printWindow.document.write('</head><body>');
            printWindow.document.write('<div style="border-bottom: 2px solid #7c3aed; padding-bottom: 12px; margin-bottom: 20px;">');
            printWindow.document.write('<h3 style="margin: 0 0 6px 0; color: #7c3aed; font-weight: 800;">Rangkuman Pembelajaran</h3>');
            printWindow.document.write('<p style="margin: 0; font-size: 13px; color: #4b5563;"><?php echo addslashes(html_escape($item->nama_mapel . " — " . $item->nama_tingkat . " (" . $item->tahun_pelajaran . " " . $item->semester . ") — Pengampu: " . ($item->nama_ptk ?: "-"))); ?></p>');
            printWindow.document.write('</div>');
            printWindow.document.write(content.innerHTML);
            printWindow.document.write('</body></html>');
            printWindow.document.close();
            printWindow.focus();
            setTimeout(function() {
                printWindow.print();
                printWindow.close();
            }, 500);
        };

        // Loading state ketika generate rangkuman disubmit
        $('form[action*="generate_rangkuman_ai"]').on('submit', function() {
            localStorage.setItem('ai_generated_just_now', 'true');
            if (window.showAiGeneratingProgress) {
                window.showAiGeneratingProgress(
                    'Sedang Menyusun Rangkuman dengan AI',
                    'Google Gemini AI sedang membaca berkas CP, ATP, dan KKTP untuk meramu alur dan tujuan belajar dengan bahasa santun, ramah murid, dan batasan materi yang jelas.'
                );
            }
        });

        // Initialize DataTable for agenda
        if ($('#agendaTable').length > 0) {
            try {
                $('#agendaTable').DataTable({
                    pageLength: 25,
                    order: [
                        [0, 'asc']
                    ]
                });
            } catch (err) {
                console.warn('DataTable agendaTable skip:', err);
            }
        }

        // Initialize DataTable for modul ajar list
        if ($('#modulAjarTable').length > 0) {
            try {
                $('#modulAjarTable').DataTable({
                    pageLength: 10,
                    order: [
                        [0, 'asc']
                    ]
                });
            } catch (err) {
                console.warn('DataTable modulAjarTable skip:', err);
            }
        }

        // Initialize TinyMCE Rich Text Editor ala Google Docs inside modal
        function initTinyMceEditors() {
            if (typeof tinymce !== 'undefined') {
                tinymce.init({
                    selector: 'textarea.tinymce-editor',
                    height: 380,
                    menubar: 'file edit view insert format tools table',
                    branding: false,
                    statusbar: true,
                    plugins: 'advlist autolink lists link image charmap preview anchor searchreplace visualblocks code fullscreen insertdatetime media table code help wordcount fontfamily fontsize blocks align forecolor backcolor',
                    toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | table link image media | removeformat code fullscreen preview',
                    content_style: 'body { font-family:Inter,sans-serif; font-size:14px; line-height:1.6; }'
                });
            }
        }
        initTinyMceEditors();
        window.addEventListener('load', initTinyMceEditors);

        // Handle "Edit Agenda" button click
        $(document).on('click', '.edit-agenda-btn', function() {
            const btn = $(this);
            const id = btn.data('id');
            const pert = btn.data('pertemuan');
            const hari = btn.data('hari');
            const tgl = btn.data('tanggal');
            const status = btn.data('status');
            const catatan = btn.data('catatan');
            const video = btn.data('video') || '';
            const slideDriveId = btn.data('slide-drive-id') || '';
            const jmlJam = btn.data('jumlah-jam');
            const jamMulai = btn.data('jam-mulai');
            const jamSelesai = btn.data('jam-selesai');

            const materi = btn.closest('tr').find('.hidden-materi').val() || '';
            const kegiatan = btn.closest('tr').find('.hidden-kegiatan').val() || '';

            $('#modal-agenda-title').text('Edit Agenda — Pertemuan Ke-' + pert);
            $('#modal-id-agenda').val(id);
            $('#modal-slide-drive-id').val(slideDriveId);
            $('#modal-date-text').val(hari + ', ' + tgl);
            $('#modal-status').val(status);
            $('#modal-catatan').val(catatan);
            $('#modal-link-video').val(video);
            $('#modal-jumlah-jam').val(jmlJam);
            $('#modal-jam-mulai').val(jamMulai);
            $('#modal-jam-selesai').val(jamSelesai);

            // Reset AI Widget inputs
            $('#ai-custom-prompt').val('');
            $('#ai-media-alert').addClass('d-none').removeClass('alert-danger alert-success').html('');

            // Set TinyMCE content after modal is shown
            const modalEl = document.getElementById('modalEditAgenda');
            const bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
            bsModal.show();

            modalEl.addEventListener('shown.bs.modal', function handler() {
                if (tinymce.get('modal-materi-editor')) tinymce.get('modal-materi-editor').setContent(materi);
                if (tinymce.get('modal-kegiatan-editor')) tinymce.get('modal-kegiatan-editor').setContent(kegiatan);
                modalEl.removeEventListener('shown.bs.modal', handler);
            });
        });

        // Handle Generate Media AI di Modal Edit Agenda
        $(document).on('click', '#btn-generate-ai-media', function() {
            var btn = $(this);
            var jenisMedia = $('#ai-media-type').val();
            var customPrompt = $('#ai-custom-prompt').val();

            // Ambil materi dari TinyMCE atau teks biasa
            var currentMateriHtml = '';
            if (tinymce.get('modal-materi-editor')) {
                currentMateriHtml = tinymce.get('modal-materi-editor').getContent({format: 'text'}).trim();
            }
            if (!currentMateriHtml) {
                currentMateriHtml = $('#modal-date-text').val() || 'Pembelajaran Terpadu';
            }

            var generateUrl = "<?php echo $generate_media_ai_url ?? '' ?>";

            btn.prop('disabled', true);
            $('#ai-btn-text').text('Menyusun AI...');
            $('#ai-media-alert').addClass('d-none').removeClass('alert-danger alert-success').html('');

            $.ajax({
                url: generateUrl,
                type: 'POST',
                data: {
                    jenis_media: jenisMedia,
                    materi_topik: currentMateriHtml,
                    prompt_tambahan: customPrompt
                },
                dataType: 'json',
                success: function(res) {
                    btn.prop('disabled', false);
                    $('#ai-btn-text').text('Generate dengan AI');

                    if (res && res.status && res.data) {
                        var d = res.data;
                        if (d.type === 'youtube' && d.url) {
                            $('#modal-link-video').val(d.url);
                            $('#ai-media-alert').removeClass('d-none alert-danger').addClass('alert alert-success py-6 px-12 text-xs')
                                .html('<i class="ri-checkbox-circle-fill me-1"></i> Video YouTube ditemukan: <strong>' + (d.title || d.url) + '</strong> (Otomatis dimasukkan ke kolom Link Video Pembelajaran).');
                        } else if (d.type === 'html' && d.content) {
                            if (jenisMedia === 'slide') {
                                if (d.slide_drive_id) {
                                    $('#modal-slide-drive-id').val(d.slide_drive_id);
                                    var driveEditUrl = 'https://docs.google.com/document/d/' + d.slide_drive_id + '/edit';
                                    $('#ai-media-alert').removeClass('d-none alert-danger').addClass('alert alert-success py-8 px-12 text-xs')
                                        .html('<i class="ri-checkbox-circle-fill me-1"></i> Slide Presentasi berhasil dibuat & disimpan ke Google Drive Anda!<br>'
                                            + '<div class="mt-4 gap-2 d-flex"><button type="button" class="btn btn-xs btn-info-100 text-info-600 radius-6 px-8 py-4 btn-preview-doc" data-bs-toggle="modal" data-bs-target="#modalPreviewDoc" data-drive-id="' + d.slide_drive_id + '" data-title="' + (d.title || 'Slide Presentasi') + '"><i class="ri-eye-line me-1"></i> Lihat Preview</button> '
                                            + '<a href="' + driveEditUrl + '" target="_blank" class="btn btn-xs btn-success-100 text-success-600 radius-6 px-8 py-4"><i class="ri-google-fill me-1"></i> Edit Online di Google Drive</a></div>');
                                } else {
                                    $('#ai-media-alert').removeClass('d-none alert-danger').addClass('alert alert-success py-6 px-12 text-xs')
                                        .html('<i class="ri-checkbox-circle-fill me-1"></i> Slide Presentasi berhasil digenerate.');
                                }

                                if (tinymce.get('modal-materi-editor')) {
                                    var oldContent = tinymce.get('modal-materi-editor').getContent();
                                    tinymce.get('modal-materi-editor').setContent(oldContent + '<br>' + d.content);
                                }
                            } else {
                                // Diagram / Visual atau Rangkuman Materi & Kuis -> Masuk ke editor Materi Pembelajaran
                                if (tinymce.get('modal-materi-editor')) {
                                    var oldContent = tinymce.get('modal-materi-editor').getContent();
                                    tinymce.get('modal-materi-editor').setContent(oldContent + '<br>' + d.content);
                                }
                                $('#ai-media-alert').removeClass('d-none alert-danger').addClass('alert alert-success py-6 px-12 text-xs')
                                    .html('<i class="ri-checkbox-circle-fill me-1"></i> ' + (d.title || 'Media/Materi') + ' berhasil digenerate dan dimasukkan ke form Materi Pembelajaran.');
                            }
                        } else {
                            $('#ai-media-alert').removeClass('d-none alert-success').addClass('alert alert-danger py-6 px-12 text-xs')
                                .html('<i class="ri-error-warning-fill me-1"></i> Gagal memproses keluaran AI.');
                        }
                    } else {
                        var msg = (res && res.message) ? res.message : 'Terjadi kesalahan sistem.';
                        $('#ai-media-alert').removeClass('d-none alert-success').addClass('alert alert-danger py-6 px-12 text-xs')
                            .html('<i class="ri-error-warning-fill me-1"></i> ' + msg);
                    }
                },
                error: function() {
                    btn.prop('disabled', false);
                    $('#ai-btn-text').text('Generate dengan AI');
                    $('#ai-media-alert').removeClass('d-none alert-success').addClass('alert alert-danger py-6 px-12 text-xs')
                        .html('<i class="ri-error-warning-fill me-1"></i> Gagal terhubung ke server untuk proses AI.');
                }
            });
        });

        // Before form submits, copy TinyMCE content to hidden inputs
        $('#form-edit-agenda').on('submit', function() {
            if (tinymce.get('modal-materi-editor')) $('#modal-materi-submit').val(tinymce.get('modal-materi-editor').getContent());
            if (tinymce.get('modal-kegiatan-editor')) $('#modal-kegiatan-submit').val(tinymce.get('modal-kegiatan-editor').getContent());
            return true;
        });

        // Salin agenda: visual selection highlight
        $(document).on('change', 'input[name="source_id"]', function() {
            $('.salin-option').removeClass('border-primary').addClass('border-secondary');
            $(this).closest('.salin-option').removeClass('border-secondary').addClass('border-primary');
        });

        // Function helper untuk me-load konten preview dokumen
        function loadPreviewDoc(btn) {
            var $btn = $(btn);
            var driveId = $btn.data('drive-id') || $btn.attr('data-drive-id');
            var title = $btn.data('title') || $btn.attr('data-title') || 'Pratinjau Dokumen';
            var fileUrl = $btn.data('file-url') || $btn.attr('data-file-url');
            var fileName = $btn.data('file-name') || $btn.attr('data-file-name');

            $('#previewDocTitle').text(title);

            // Show loading spinner
            $('#preview-doc-body').html('<div class="text-center py-40"><iconify-icon icon="line-md:loading-twotone-loop" class="text-primary-600" style="font-size: 48px;"></iconify-icon><p class="text-secondary-light text-sm mt-8">Memuat pratinjau dokumen...</p></div>');

            var modalEl = document.getElementById('modalPreviewDoc');
            if (modalEl) {
                if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    var bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
                    bsModal.show();
                } else if (typeof $ !== 'undefined' && typeof $(modalEl).modal === 'function') {
                    $(modalEl).modal('show');
                }
            }

            var directBtn = $('#btnOpenDriveDirect');
            var downloadBtn = $('#btnDownloadPreviewDoc');

            if (driveId) {
                // Canonical Google Drive preview URL (bebas SAMEORIGIN X-Frame-Options)
                var isSheet = (fileName && /\.xlsx?$/i.test(fileName));
                var downloadUrl = 'https://drive.google.com/uc?export=download&id=' + encodeURIComponent(driveId);
                // Google Viewer membaca DOCX/XLSX dari URL unduh publik.
                var previewUrl = 'https://docs.google.com/viewer?embedded=true&url=' + encodeURIComponent(downloadUrl);
                var viewUrl = isSheet 
                    ? 'https://docs.google.com/spreadsheets/d/' + driveId + '/edit' 
                    : 'https://docs.google.com/document/d/' + driveId + '/edit';

                directBtn.attr('href', viewUrl).removeClass('d-none').html('<iconify-icon icon="logos:google-drive" class="me-1"></iconify-icon> Buka / Edit di Google Docs');
                downloadBtn.addClass('d-none');

                setTimeout(function() {
                    var iframeHtml = '<div style="position: relative; width: 100%; height: 75vh; min-height: 520px; background: #fff; border-radius: 8px; overflow: hidden;">' +
                        '<iframe title="Pratinjau ' + (fileName || 'dokumen') + '" src="' + previewUrl + '" width="100%" height="100%" style="display:block; border:0; background:#fff;" allow="autoplay; fullscreen" allowfullscreen loading="eager"></iframe>' +
                        '<div class="text-center text-secondary-light py-8" style="position:absolute; bottom:0; left:0; right:0; background:rgba(255,255,255,.92);">Jika pratinjau kosong, klik <a href="' + viewUrl + '" target="_blank" rel="noopener">Buka / Edit di Google Docs</a>.</div>' +
                        '</div>';
                    $('#preview-doc-body').html(iframeHtml);
                    $('#preview-doc-body iframe').on('error', function() {
                        $('#preview-doc-body').prepend('<div class="alert alert-warning mb-8">Preview otomatis gagal dimuat. Klik <a href="' + viewUrl + '" target="_blank" rel="noopener">Buka Dokumen</a> untuk melihat file hasil generate.</div>');
                    });
                }, 200);
            } else if (fileUrl) {
                var ext = fileName ? fileName.split('.').pop().toLowerCase() : '';
                directBtn.attr('href', fileUrl).removeClass('d-none').html('<iconify-icon icon="lucide:download" class="me-1"></iconify-icon> Unduh Berkas');
                downloadBtn.addClass('d-none');

                setTimeout(function() {
                    if (ext === 'pdf') {
                        var iframeHtml = '<div style="position: relative; width: 100%; height: 75vh; min-height: 520px;">' +
                            '<iframe src="' + fileUrl + '" width="100%" height="100%" style="border: none; border-radius: 8px; background: #fff;"></iframe>' +
                            '</div>';
                        $('#preview-doc-body').html(iframeHtml);
                    } else {
                        var isWord = (ext === 'doc' || ext === 'docx');
                        var cardHtml = '<div class="d-flex flex-column align-items-center justify-content-center p-32 text-center" style="min-height: 420px; background: #ffffff; border-radius: 12px; border: 1px dashed #cbd5e1;">' +
                            '<div class="mb-16 p-20 bg-primary-50 rounded-circle text-primary-600 d-inline-flex align-items-center justify-content-center" style="width: 80px; height: 80px;">' +
                            '<iconify-icon icon="' + (isWord ? 'vscode-icons:file-type-word' : 'solar:document-text-bold') + '" style="font-size: 48px;"></iconify-icon>' +
                            '</div>' +
                            '<h5 class="fw-bold text-primary-light mb-8">' + (fileName || 'Dokumen ' + ext.toUpperCase()) + '</h5>' +
                            '<p class="text-secondary-light text-sm mb-20 max-w-500">Berkas biner tersimpan di penyimpanan lokal sekolah. Silakan unduh berkas untuk melihat atau mengeditnya di Microsoft Word.</p>' +
                            '<div class="d-flex gap-2">' +
                            '<a href="' + fileUrl + '" download class="btn btn-primary radius-8 px-20 py-10 d-inline-flex align-items-center gap-2">' +
                            '<iconify-icon icon="lucide:download"></iconify-icon> Unduh Berkas Word' +
                            '</a>' +
                            '</div>' +
                            '</div>';
                        $('#preview-doc-body').html(cardHtml);
                    }
                }, 200);
            } else {
                directBtn.addClass('d-none');
                downloadBtn.addClass('d-none');
                $('#preview-doc-body').html('<div class="text-center py-40 text-muted"><iconify-icon icon="lucide:file-question" style="font-size: 48px;"></iconify-icon><p class="mt-8 text-secondary-light">Dokumen ini belum tersimpan atau ID Google Drive belum terhubung.</p></div>');
            }
        }

        // Preview Google Drive / Dokumen Ajax Modal Trigger
        $(document).on('click', '.btn-preview-doc', function(e) {
            e.preventDefault();
            e.stopImmediatePropagation();
            loadPreviewDoc(this);
        });

        $('#modalPreviewDoc').on('hidden.bs.modal', function() {
            $('#preview-doc-body').empty();
        });

        // Submit generate AI: tutup modal konfigurasi, tampilkan spinner mandiri.
        window.showAiGeneratingProgress = function(title, desc) {
            $('#aiLoadingTitle').text(title || 'Sedang Membuat Berkas');
            $('#aiLoadingDesc').text(desc || 'Mohon tunggu. Dokumen sedang dibuat dan disimpan ke Google Drive.');
            $('#aiLoadingStatusText').text('Menghubungkan ke Google Gemini AI...');
            $('.modal-backdrop').remove();
            $('.modal').removeClass('show').hide();
            $('body').removeClass('modal-open').css({overflow: 'hidden', paddingRight: ''});
            $('#modalAiGeneratingProgress').css('display', 'flex');
            var steps = [
                'Menghubungkan ke Google Gemini AI...',
                'Menyusun isi dokumen berdasarkan CP...',
                'Membuat format dan sampul dokumen...',
                'Mengunggah dokumen ke Google Drive...',
                'Menyimpan status dokumen...'
            ];
            var index = 0;
            clearInterval(window.aiProgressTimer);
            window.aiProgressTimer = setInterval(function() {
                index = (index + 1) % steps.length;
                $('#aiLoadingStatusText').text(steps[index]);
            }, 3500);
        };

        // Submit ditangani delegated handler di bawah agar modal ditutup dulu.
        /* $('#formAiGenerate').on('submit', function() {
            var btn = $('#btn-submit-ai-generate');
            btn.prop('disabled', true).find('span').text('Sedang Membuat Dokumen...');
            window.showAiGeneratingProgress(
            'Sedang Membuat Berkas',
                'Dokumen sedang dibuat berdasarkan CP tingkat dan mata pelajaran ini, lalu disimpan ke Google Drive.'
            );
            return true;
        }); */

        // Handle Trigger AI Loading Spinner
        $(document).on('click', '.trigger-ai', function(e) {
            e.preventDefault();
            var btn = $(this);
            var form = btn.closest('form');
            var docLabel = btn.data('label') || 'Dokumen';

            var confirmMsg = "AI akan menyusun \"" + docLabel + "\" dan menyimpannya langsung ke Google Drive. Lanjutkan?";
            if (docLabel.indexOf('Agenda') !== -1) {
                confirmMsg = "Apakah Anda yakin ingin men-generate agenda secara otomatis menggunakan Google AI? Proses ini akan menyusun silabus baru.";
            }

            Swal.fire({
                title: 'Konfirmasi AI',
                text: confirmMsg,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#22c55e',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Ya, Lanjutkan',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Inline Loading Spinner
                    btn.addClass('btn-warning-100 text-warning-600').removeClass('btn-success-100 btn-success text-success-600');
                    btn.html('<iconify-icon icon="line-md:loading-twotone-loop" class="align-middle me-1"></iconify-icon> Menyusun ' + docLabel + ' via AI...');

                    // Set flag untuk deteksi reload
                    localStorage.setItem('ai_generated_just_now', 'true');

                    // Urutan wajib: tutup modal konfigurasi -> tampilkan spinner -> submit AI.
                    var configModal = document.getElementById('modalAiGenerateConfig');
                    if (configModal && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                        var configInstance = bootstrap.Modal.getOrCreateInstance(configModal);
                        configInstance.hide();
                    } else {
                        $('#modalAiGenerateConfig').removeClass('show').hide();
                        $('.modal-backdrop').remove();
                        $('body').removeClass('modal-open');
                    }

                    // Ganti modal konfigurasi langsung dengan modal spinner.
                    setTimeout(function() {
                        var spinner = document.getElementById('modalAiGeneratingProgress');
                        if (spinner) {
                            $('#aiLoadingTitle').text('Sedang Membuat Berkas');
                            $('#aiLoadingDesc').text('Dokumen sedang dibuat dan disimpan ke Google Drive.');
                            $('#aiLoadingStatusText').text('Menghubungkan ke Google Gemini AI...');
                            spinner.style.display = 'flex';
                        }
                        if (form.length > 0) {
                            var nativeForm = form[0];
                            setTimeout(function() {
                                window._aiFormSubmitting = true;
                                HTMLFormElement.prototype.submit.call(nativeForm);
                            }, 150);
                        } else {
                            console.error('AI generate form not found');
                        }
                    }, 180);
                }
            });
        });

        // Tangkap submit form utama sebelum handler lama/Bootstrap.
        document.addEventListener('submit', function(e) {
            if (!e.target || e.target.id !== 'formAiGenerate' || window._aiFormSubmitting) return;
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            var form = e.target;
            var config = document.getElementById('modalAiGenerateConfig');
            if (config) { config.classList.remove('show'); config.style.display = 'none'; config.setAttribute('aria-hidden', 'true'); }
            document.querySelectorAll('.modal-backdrop').forEach(function(el) { el.remove(); });
            document.body.classList.remove('modal-open');
            document.body.style.removeProperty('padding-right');
            var spinner = document.getElementById('modalAiGeneratingProgress');
            if (spinner) {
                var title = document.getElementById('aiLoadingTitle');
                var desc = document.getElementById('aiLoadingDesc');
                if (title) title.textContent = 'Sedang Membuat Berkas';
                if (desc) desc.textContent = 'Dokumen sedang dibuat dan disimpan ke Google Drive.';
                spinner.style.setProperty('display', 'flex', 'important');
            }
            window._aiFormSubmitting = true;
            setTimeout(function() { HTMLFormElement.prototype.submit.call(form); }, 300);
        }, true);

        // Tangkap klik tombol utama sebelum handler lama/Bootstrap.
        document.addEventListener('click', function(e) {
            var button = e.target.closest ? e.target.closest('#btn-submit-ai-generate') : null;
            if (!button || window._aiFormSubmitting) return;
            e.preventDefault();
            e.stopPropagation();
            e.stopImmediatePropagation();
            var form = document.getElementById('formAiGenerate');
            var config = document.getElementById('modalAiGenerateConfig');
            if (config) { config.classList.remove('show'); config.style.display = 'none'; config.setAttribute('aria-hidden', 'true'); }
            document.querySelectorAll('.modal-backdrop').forEach(function(el) { el.remove(); });
            document.body.classList.remove('modal-open');
            document.body.style.removeProperty('padding-right');
            var spinner = document.getElementById('modalAiGeneratingProgress');
            if (spinner) {
                var title = document.getElementById('aiLoadingTitle');
                var desc = document.getElementById('aiLoadingDesc');
                if (title) title.textContent = 'Sedang Membuat Berkas';
                if (desc) desc.textContent = 'Dokumen sedang dibuat dan disimpan ke Google Drive.';
                spinner.style.setProperty('display', 'flex', 'important');
            }
            button.disabled = true;
            window._aiFormSubmitting = true;
            setTimeout(function() { if (form) HTMLFormElement.prototype.submit.call(form); }, 250);
        }, true);

        // Trigger AI Parameter & Prompt Config Modal
        var subjectName = <?php echo json_encode($item->nama_mapel ?: '-'); ?>;
        var classLevel = <?php echo json_encode($item->nama_tingkat ?: '-'); ?>;
        var semesterName = <?php echo json_encode($item->semester ?: '-'); ?>;
        var kurikulumName = <?php echo json_encode(isset($item->kurikulum) ? $item->kurikulum : 'Kurikulum Merdeka'); ?>;
        var lembagaName = <?php echo json_encode(isset($item->nama_lembaga) ? $item->nama_lembaga : 'Satuan Pendidikan'); ?>;

        function getPromptDefaultByField(field) {
            if (field === 'file_prota') {
                return "Susun dokumen Program Tahunan (PROTA) Kurikulum Merdeka resmi untuk mata pelajaran " + subjectName + " Kelas " + classLevel + " secara mendalam dan terstruktur rapi untuk 1 tahun ajaran penuh (Semester Ganjil dan Semester Genap). Rinci distribusi alokasi waktu tahunan per elemen/bab, Capaian Pembelajaran (CP) & lingkup materi pokok, alokasi jam pelajaran (JP), serta cadangan & asesmen sumatif.";
            } else if (field === 'file_cp_atp') {
                return "Anda adalah pakar kurikulum dan pendidik di Indonesia. Buatlah draft dokumen resmi 'Capaian Pembelajaran (CP), Alur Tujuan Pembelajaran (ATP) & Alokasi Waktu Terpadu' (1 dokumen utuh) untuk mata pelajaran '" + subjectName + "', tingkat kelas '" + classLevel + "', semester '" + semesterName + "', dengan acuan '" + kurikulumName + "'.\n\nKHUSUS UNTUK DOKUMEN TERPADU CP, ATP & ALOKASI WAKTU, pastikan memuat struktur:\nA. Rasional dan Karakteristik Mata Pelajaran\nB. Capaian Pembelajaran Fase & Elemen Terkait (Tabel Elemen dan Deskripsi CP)\nC. Rumusan Tujuan Pembelajaran (TP) per Elemen dan Bab Materi Pokok\nD. Alur Tujuan Pembelajaran (ATP) Lengkap dengan Alokasi Waktu (JP) per Semester (Ganjil & Genap) serta Profil Pelajar Pancasila\nE. Glosarium dan Sumber Pembelajaran Utama.\n\nDesainlah isian dokumen dengan format HTML rapi dan tabel yang jelas. Gunakan kata 'murid' sebagai pengganti 'peserta didik'.";
            } else if (field === 'file_promes') {
                return "Anda adalah pakar kurikulum dan pendidik di Indonesia. Buatlah draft dokumen resmi 'Program Semester (Promes)' Kurikulum Merdeka untuk mata pelajaran '" + subjectName + "', tingkat kelas '" + classLevel + "', semester '" + semesterName + "', acuan '" + kurikulumName + "'.\n\nKHUSUS UNTUK PROGRAM SEMESTER (PROMES), pastikan memuat matriks mingguan:\n1. Judul: PROGRAM SEMESTER (PROMES) KURIKULUM MERDEKA\n2. Identitas: Satuan Pendidikan: " + lembagaName + ", Mapel: " + subjectName + ", Kelas/Semester: " + classLevel + " / " + semesterName + "\n3. Tabel Matriks Program Semester: Kolom No, Elemen/Bab Materi Pokok, Tujuan Pembelajaran (TP), Alokasi Waktu (JP), dan kolom-kolom distribusi minggu efektif untuk 6 bulan semester ini beserta tanda JP dan alokasi agenda evaluasi (ATS, AAS, Libur Semester).\n4. Total Jam Pelajaran Semester.\n\nDesainlah dokumen dengan HTML tabel terstruktur rapi. Gunakan kata 'murid' sebagai pengganti 'peserta didik'.";
            } else if (field === 'file_remedial') {
                return "Anda adalah pakar asesmen dan bimbingan pembelajaran di Indonesia. Buatlah draft dokumen resmi 'Program Evaluasi, Remedial & Pengayaan' untuk mata pelajaran '" + subjectName + "', tingkat kelas '" + classLevel + "', semester '" + semesterName + "', acuan '" + kurikulumName + "'.\n\nKHUSUS PROGRAM EVALUASI, REMEDIAL & PENGAYAAN, pastikan dokumen memuat:\nA. Landasan dan Pendekatan Tindak Lanjut Asesmen Murid\nB. Tabel Program Remedial (Kolom: No, Nama Murid, Indikator/TP Belum Tuntas, Bentuk Bimbingan Remedial, Nomor Soal/Tugas Remedial, Nilai Awal, Nilai Akhir, Keterangan Tuntas)\nC. Tabel Program Pengayaan (Kolom: No, Nama Murid, Indikator/TP yang Dilampaui, Bentuk Pengayaan/Proyek Pendalaman, Hasil Evaluasi)\nD. Catatan Refleksi & Rekomendasi Guru Pengampu.\n\nDesainlah dokumen dengan format HTML terstruktur rapi. Gunakan kata 'murid' sebagai pengganti 'peserta didik'.";
            } else if (field === 'file_cp') {
                return "Anda adalah pakar kurikulum dan pendidik di Indonesia. Buatlah draft dokumen resmi 'Capaian Pembelajaran (CP)' yang mendalam dan komprehensif untuk mata pelajaran '" + subjectName + "', tingkat kelas '" + classLevel + "', semester '" + semesterName + "', dengan acuan '" + kurikulumName + "'.\n\nKHUSUS UNTUK CAPAIAN PEMBELAJARAN (CP), pastikan dokumen memuat struktur dan urutan judul persis seperti berikut (jangan ada yang terlewat):\nA. Rasional Mata Pelajaran\nB. Tujuan Mata Pelajaran\nC. Karakteristik Mata Pelajaran (harus memuat penjelasan dan tabel yang berisi kolom Elemen dan Deskripsinya)\nD. Capaian Pembelajaran (harus memuat tabel yang berisi kolom Elemen dan Capaian Pembelajaran)\n\nDesainlah isian dokumen tersebut dengan format HTML terstruktur rapi menggunakan heading (h1, h2, h3), list (ul, ol), dan tabel yang menarik untuk dibaca. PENTING: Gunakan kata 'murid' sebagai pengganti istilah 'peserta didik'.";
            } else if (field === 'file_tp') {
                return "Anda adalah pakar kurikulum dan pendidik di Indonesia. Buatlah draft dokumen resmi 'Tujuan Pembelajaran (TP)' yang mendalam dan komprehensif untuk mata pelajaran '" + subjectName + "', tingkat kelas '" + classLevel + "', semester '" + semesterName + "', dengan acuan '" + kurikulumName + "'. Selaraskan dengan dokumen CP yang telah dibuat.\n\nKHUSUS UNTUK TUJUAN PEMBELAJARAN (TP), pastikan dokumen memuat struktur dan urutan judul persis seperti berikut (jangan ada yang terlewat):\nA. Rasional dan Acuan Perumusan Tujuan Pembelajaran\nB. Capaian Pembelajaran (CP) Fase Terkait Berdasarkan Elemen\nC. Tabel Pemetaan Capaian Pembelajaran ke Tujuan Pembelajaran (harus memuat tabel yang berisi kolom: No, Elemen, Capaian Pembelajaran, Lingkup Materi / Pokok Bahasan, Kompetensi, Rumusan Tujuan Pembelajaran (TP), dan Alokasi Waktu / Pertemuan)\nD. Target Profil Pelajar Pancasila / Karakter Murid\nE. Catatan dan Rekomendasi Pelaksanaan Pembelajaran\n\nDesainlah isian dokumen tersebut dengan format HTML terstruktur rapi. PENTING: Gunakan kata 'murid' sebagai pengganti istilah 'peserta didik'.";
            } else if (field === 'file_atp') {
                return "Anda adalah pakar kurikulum dan pendidik di Indonesia. Buatlah draft dokumen resmi 'Alur Tujuan Pembelajaran (ATP)' yang mendalam dan komprehensif untuk mata pelajaran '" + subjectName + "', tingkat kelas '" + classLevel + "', semester '" + semesterName + "', dengan acuan '" + kurikulumName + "'. Selaraskan dengan dokumen TP yang telah dibuat.\n\nKHUSUS UNTUK ALUR TUJUAN PEMBELAJARAN (ATP), pastikan dokumen memuat struktur dan urutan judul persis seperti berikut (jangan ada yang terlewat):\nA. Rasional dan Konteks\nB. Capaian Pembelajaran Fase Terkait\nC. Capaian Pembelajaran Berdasarkan Elemen (harus memuat tabel Elemen dan Capaian Pembelajaran)\nD. Peta Konsep (jelaskan secara naratif)\nE. Tujuan Pembelajaran Kelas Terkait (harus memuat tabel Elemen dan Tujuan Pembelajaran)\nF. Alur Tujuan Pembelajaran\nG. Contoh Urutan Pembelajaran (harus memuat tabel Program Semester yang memuat urutan per minggu, materi, kode aktivitas, dan asesmen)\n\nDesainlah isian dokumen tersebut dengan format HTML terstruktur rapi. PENTING: Gunakan kata 'murid' sebagai pengganti istilah 'peserta didik'.";
            } else if (field === 'file_kktp') {
                return "Anda adalah pakar kurikulum dan pendidik di Indonesia. Buatlah draft dokumen resmi 'Kriteria Ketercapaian Tujuan Pembelajaran (KKTP)' yang mendalam dan komprehensif untuk mata pelajaran '" + subjectName + "', tingkat kelas '" + classLevel + "', semester '" + semesterName + "', dengan acuan '" + kurikulumName + "'. Selaraskan dengan dokumen ATP yang telah dibuat.\n\nKHUSUS UNTUK KRITERIA KETERCAPAIAN TUJUAN PEMBELAJARAN (KKTP), pastikan dokumen memuat struktur dan urutan judul persis seperti berikut (jangan ada yang terlewat):\nA. Pendekatan Penentuan Ketercapaian Tujuan Pembelajaran\nB. Kriteria dan Interval Nilai Ketercapaian (Belum Berkembang 0-60%, Layak 61-75%, Cakap 76-85%, Mahir 86-100%)\nC. Tabel Kriteria Ketercapaian Tujuan Pembelajaran (harus memuat tabel yang berisi kolom: No, Tujuan Pembelajaran (TP), Indikator Ketercapaian, Kategori Ketercapaian (Interval), dan Tindak Lanjut Remedial/Pengayaan)\nD. Tindak Lanjut Hasil Asesmen Pembelajaran\n\nDesainlah isian dokumen tersebut dengan format HTML terstruktur rapi. PENTING: Gunakan kata 'murid' sebagai pengganti istilah 'peserta didik'.";
            } else if (field === 'file_kisi_sts') {
                var bntk = $('#kisi-bentuk-soal').val() || 'Pilihan Ganda & Essai';
                var pg = $('#kisi-jumlah-pg').val() || '20';
                var es = $('#kisi-jumlah-essai').val() || '5';
                var wkt = $('#kisi-alokasi-waktu').val() || '90';
                var jmlStr = (bntk === 'Pilihan Ganda') ? (pg + ' butir Pilihan Ganda') : ((bntk === 'Essai') ? (es + ' butir Essai') : (pg + ' butir PG dan ' + es + ' butir Essai'));
                return "Anda adalah pakar pembuat instrumen evaluasi pendidikan di Indonesia. Buatlah draft dokumen Kisi-kisi dalam format HTML untuk mata pelajaran '" + subjectName + "', tingkat kelas '" + classLevel + "', semester '" + semesterName + "', kurikulum '" + kurikulumName + "'.\n\nATURAN MUTLAK CAKUPAN MATERI ASESMEN TENGAH SEMESTER (ATS):\nMateri yang diujikan HANYA SETENGAH MATERI (50% materi/bab pertama) dari keseluruhan semester ini. Seluruh butir soal (" + jmlStr + ") harus didistribusikan secara proporsional HANYA pada paruh materi pertama tersebut.\n\nATURAN FORMAT DOKUMEN:\n1. Judul: KISI-KISI PENULISAN SOAL ASESMEN TENGAH SEMESTER (ATS)\n2. Informasi teks: Satuan Pendidikan: " + lembagaName + ", Mapel: " + subjectName + ", Kelas/Semester: " + classLevel + " / " + semesterName + ", Bentuk Penilaian: Kisi-kisi ATS, Jumlah Soal: " + jmlStr + ", Alokasi Waktu: " + wkt + " Menit, Bentuk Soal: " + bntk + ".\n3. Tabel utama kisi-kisi: No, Tujuan Pembelajaran, Materi, Kelas/Semester, Indikator Soal, Level Kognitif (L1/L2/L3 kombinasi Bloom C), Dimensi Pengetahuan, Bentuk Soal, No. Soal, Skor.\nPENTING: Gunakan kata 'murid' sebagai pengganti 'peserta didik'.";
            } else if (field === 'file_kisi_sas') {
                var bntk = $('#kisi-bentuk-soal').val() || 'Pilihan Ganda & Essai';
                var pg = $('#kisi-jumlah-pg').val() || '20';
                var es = $('#kisi-jumlah-essai').val() || '5';
                var wkt = $('#kisi-alokasi-waktu').val() || '90';
                var jmlStr = (bntk === 'Pilihan Ganda') ? (pg + ' butir Pilihan Ganda') : ((bntk === 'Essai') ? (es + ' butir Essai') : (pg + ' butir PG dan ' + es + ' butir Essai'));
                return "Anda adalah pakar pembuat instrumen evaluasi pendidikan di Indonesia. Buatlah draft dokumen Kisi-kisi dalam format HTML untuk mata pelajaran '" + subjectName + "', tingkat kelas '" + classLevel + "', semester '" + semesterName + "', kurikulum '" + kurikulumName + "'.\n\nATURAN CAKUPAN MATERI ASESMEN AKHIR SEMESTER (AAS):\nKisi-kisi ini mencakup SELURUH materi semester secara komprehensif dari awal hingga akhir semester. Seluruh butir soal (" + jmlStr + ") harus didistribusikan secara proporsional ke seluruh bab materi semester ini.\n\nATURAN FORMAT DOKUMEN:\n1. Judul: KISI-KISI PENULISAN SOAL ASESMEN AKHIR SEMESTER (AAS)\n2. Informasi teks: Satuan Pendidikan: " + lembagaName + ", Mapel: " + subjectName + ", Kelas/Semester: " + classLevel + " / " + semesterName + ", Bentuk Penilaian: Kisi-kisi AAS, Jumlah Soal: " + jmlStr + ", Alokasi Waktu: " + wkt + " Menit, Bentuk Soal: " + bntk + ".\n3. Tabel utama kisi-kisi: No, Tujuan Pembelajaran, Materi, Kelas/Semester, Indikator Soal, Level Kognitif (L1/L2/L3 kombinasi Bloom C), Dimensi Pengetahuan, Bentuk Soal, No. Soal, Skor.\nPENTING: Gunakan kata 'murid' sebagai pengganti 'peserta didik'.";
            } else if (field === 'file_soal_sts') {
                return "Anda adalah pakar pembuat evaluasi pendidikan (soal ujian) di Indonesia. Tugas Anda adalah menyusun lembar naskah SOAL UJIAN resmi dan lengkap untuk mata pelajaran '" + subjectName + "', tingkat kelas '" + classLevel + "', semester '" + semesterName + "', kurikulum '" + kurikulumName + "' DENGAN MENGIKUTI DAN MENGACU SECARA KETAT PADA KISI-KISI SOAL ATS.\n\nATURAN MUTLAK PENULISAN NASKAH SOAL:\n1. KESELARASAN 100% DENGAN KISI-KISI ATS: Setiap butir soal WAJIB mengacu pada nomor soal, materi pokok, indikator, level kognitif, dan bentuk soal pada kisi-kisi.\n2. KELENGKAPAN BUTIR SOAL: Tuliskan seluruh butir soal SATU PER SATU secara lengkap dan utuh tanpa ada yang dipotong atau disingkat.\n3. PILIHAN GANDA (PG): Disertai opsi jawaban lengkap dengan 1 kunci jawaban yang benar dan pengecoh yang logis.\n4. ESSAI / URAIAN: Pertanyaan analitis yang tepat sesuai indikator soal.\n5. KUNCI JAWABAN LENGKAP & PEDOMAN PENSKORAN di bagian akhir lembar soal.\nPENTING: Gunakan kata 'murid' sebagai pengganti 'peserta didik'.";
            } else if (field === 'file_soal_sas') {
                return "Anda adalah pakar pembuat evaluasi pendidikan (soal ujian) di Indonesia. Tugas Anda adalah menyusun lembar naskah SOAL UJIAN resmi dan lengkap untuk mata pelajaran '" + subjectName + "', tingkat kelas '" + classLevel + "', semester '" + semesterName + "', kurikulum '" + kurikulumName + "' DENGAN MENGIKUTI DAN MENGACU SECARA KETAT PADA KISI-KISI SOAL AAS.\n\nATURAN MUTLAK PENULISAN NASKAH SOAL:\n1. KESELARASAN 100% DENGAN KISI-KISI AAS: Setiap butir soal WAJIB mengacu pada nomor soal, materi pokok, indikator, level kognitif, dan bentuk soal pada kisi-kisi.\n2. KELENGKAPAN BUTIR SOAL: Tuliskan seluruh butir soal SATU PER SATU secara lengkap dan utuh tanpa ada yang dipotong atau disingkat.\n3. PILIHAN GANDA (PG): Disertai opsi jawaban lengkap dengan 1 kunci jawaban yang benar dan pengecoh yang logis.\n4. ESSAI / URAIAN: Pertanyaan analitis yang tepat sesuai indikator soal.\n5. KUNCI JAWABAN LENGKAP & PEDOMAN PENSKORAN di bagian akhir lembar soal.\nPENTING: Gunakan kata 'murid' sebagai pengganti 'peserta didik'.";
            }
            return "Anda adalah pakar kurikulum dan pendidik di Indonesia. Buatlah draft dokumen pembelajaran resmi yang mendalam dan komprehensif untuk mata pelajaran '" + subjectName + "', tingkat kelas '" + classLevel + "', semester '" + semesterName + "'. Gunakan kata 'murid' sebagai pengganti istilah 'peserta didik'.";
        }

        function getKeteranganFormatByField(field, label) {
            if (field === 'file_prota') {
                return "AI akan membuatkan dokumen resmi Program Tahunan (PROTA) terstruktur rapi sesuai standar Kurikulum Merdeka, mencakup Kop/Judul, Tabel Identitas Pembelajaran, Distribusi Alokasi Waktu per Elemen/Bab, Cadangan & Asesmen Sumatif, serta Lembar Pengesahan Tanda Tangan.";
            } else if (field === 'file_cp_atp') {
                return "AI akan membuatkan anda dokumen Capaian Pembelajaran (CP) & Alur Tujuan Pembelajaran (ATP) Terpadu dengan format mulai dari Identitas Sekolah & Guru, Karakteristik Mapel, Capaian Pembelajaran Fase, Rumusan Tujuan Pembelajaran (TP) per Bab, Alur Pembelajaran (ATP), Alokasi Waktu (JP) per Semester, dan Dimensi Profil Pelajar Pancasila.";
            } else if (field === 'file_kktp') {
                return "AI akan membuatkan anda dokumen Kriteria Ketercapaian Tujuan Pembelajaran (KKTP) dengan format mulai dari Identitas Sekolah & Guru, Pendekatan Interval Nilai Ketercapaian, Tabel Pemetaan TP & Indikator Ketercapaian, serta Rekomendasi Tindak Lanjut Remedial dan Pengayaan.";
            } else if (field === 'file_promes') {
                return "AI akan membuatkan anda dokumen Program Semester (Promes) dengan format mulai dari Identitas Sekolah & Guru, Matriks Distribusi Alokasi Waktu Mingguan per Bulan, Pemetaan Materi Pokok, Agenda Evaluasi (ATS & AAS), dan Total Alokasi Jam Pelajaran.";
            } else if (field === 'file_kisi_sts') {
                var bntk = $('#kisi-bentuk-soal').val() || 'Pilihan Ganda & Essai';
                var wkt = $('#kisi-alokasi-waktu').val() || '90';
                return "AI akan membuatkan anda dokumen Kisi-kisi Asesmen Tengah Semester (ATS) dengan format mulai dari Identitas Penilaian, Alokasi Waktu (" + wkt + " Menit), Bentuk Soal (" + bntk + "), Tabel Distribusi Indikator Soal dari paruh pertama materi semester, Level Kognitif, dan Bobot Penskoran.";
            } else if (field === 'file_soal_sts') {
                return "AI akan membuatkan anda lembar naskah Soal Ujian, Kunci Jawaban & Rubrik Penilaian ATS yang disusun selaras 100% dengan kisi-kisi, lengkap dengan butir soal Pilihan Ganda & Essai beserta pedoman penskoran.";
            } else if (field === 'file_kisi_sas') {
                var bntk = $('#kisi-bentuk-soal').val() || 'Pilihan Ganda & Essai';
                var wkt = $('#kisi-alokasi-waktu').val() || '90';
                return "AI akan membuatkan anda dokumen Kisi-kisi Asesmen Akhir Semester (AAS / PSAS) dengan format mulai dari Identitas Penilaian, Alokasi Waktu (" + wkt + " Menit), Bentuk Soal (" + bntk + "), Tabel Distribusi Indikator Soal mencakup seluruh materi semester secara proporsional, Level Kognitif, dan Bobot Penskoran.";
            } else if (field === 'file_soal_sas') {
                return "AI akan membuatkan anda lembar naskah Soal Ujian, Kunci Jawaban & Rubrik Penilaian AAS / PSAS yang disusun selaras 100% dengan kisi-kisi, lengkap dengan butir soal komprehensif seluruh materi semester beserta kunci jawaban dan pedoman penskoran.";
            } else if (field === 'file_remedial') {
                return "AI akan membuatkan anda dokumen Program Evaluasi, Remedial & Pengayaan dengan format mulai dari Identitas Guru & Kelas, Format Tabel Bimbingan Remedial Murid, Format Program Pengayaan / Pendalaman Materi, dan Lembar Refleksi Pembelajaran.";
            } else if (field === 'file_cp') {
                return "AI akan membuatkan anda dokumen Capaian Pembelajaran (CP) dengan format mulai dari Rasional, Tujuan, Karakteristik Mapel (Elemen & Deskripsi), dan Capaian Pembelajaran Fase per Elemen.";
            } else if (field === 'file_tp') {
                return "AI akan membuatkan anda dokumen Tujuan Pembelajaran (TP) dengan format mulai dari Rasional, CP Fase, Tabel Pemetaan Elemen ke Lingkup Materi, Kompetensi, Rumusan TP, Alokasi Waktu, dan Target Profil Pelajar Pancasila.";
            } else if (field === 'file_atp') {
                return "AI akan membuatkan anda dokumen Alur Tujuan Pembelajaran (ATP) dengan format mulai dari Rasional, Peta Konsep, Alur Urutan Pembelajaran, dan Contoh Matriks Semesteran.";
            }
            return "AI akan membuatkan anda dokumen " + (label || 'Pembelajaran') + " dengan susunan lengkap dan berstandar kurikulum nasional yang rapi dan siap digunakan.";
        }

        window.openAiGenerateModal = function(el) {
            var $btn = $(el);
            var field = $btn.attr('data-field') || $btn.data('field') || 'file_prota';
            var label = $btn.attr('data-label') || $btn.data('label') || 'Dokumen';
            var semester = $btn.attr('data-semester') || $btn.data('semester') || '';

            $('#ai-field-input').val(field);
            $('#ai-semester-target-input').val(semester);
            if (semester) {
                $('#aiConfigSemesterLabel').text(semester);
            }
            $('#aiConfigDocLabel').text(label);
            $('#aiConfigTitle').html('<iconify-icon icon="logos:google-gemini" class="align-middle me-1"></iconify-icon> Konfigurasi AI: ' + label);

            if (field === 'file_kisi_sts' || field === 'file_kisi_sas') {
                $('#kisi-parameters-section').removeClass('d-none');
                if (field === 'file_kisi_sts') {
                    $('#kisi-ats-hint').removeClass('d-none');
                    $('#kisi-sas-hint').addClass('d-none');
                } else {
                    $('#kisi-ats-hint').addClass('d-none');
                    $('#kisi-sas-hint').removeClass('d-none');
                }
            } else {
                $('#kisi-parameters-section').addClass('d-none');
            }

            if (typeof getKeteranganFormatByField === 'function') {
                $('#ai-keterangan-text').text(getKeteranganFormatByField(field, label));
            }
            if (typeof getPromptDefaultByField === 'function') {
                $('#ai-default-prompt').val(getPromptDefaultByField(field));
            }
            $('#ai-doc-custom-prompt').val('');
        };

        $(document).on('click', '.btn-trigger-ai-modal', function(e) {
            window.openAiGenerateModal(this);
            var modalEl = document.getElementById('modalAiGenerateConfig');
            if (modalEl) {
                if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    var modalAi = bootstrap.Modal.getOrCreateInstance(modalEl);
                    modalAi.show();
                } else if (typeof $ !== 'undefined' && typeof $('#modalAiGenerateConfig').modal === 'function') {
                    $('#modalAiGenerateConfig').modal('show');
                }
            }
        });

        $('#modalAiGenerateConfig').on('show.bs.modal', function(e) {
            if (e.relatedTarget && $(e.relatedTarget).hasClass('btn-trigger-ai-modal')) {
                window.openAiGenerateModal(e.relatedTarget);
            }
        });

        // Dynamic toggle pg / essai inputs based on select box
        $(document).on('change', '#kisi-bentuk-soal', function() {
            var val = $(this).val();
            if (val === 'Pilihan Ganda') {
                $('#form-group-pg').show();
                $('#form-group-essai').hide();
                $('#kisi-jumlah-essai').val('0');
            } else if (val === 'Essai') {
                $('#form-group-pg').hide();
                $('#form-group-essai').show();
                $('#kisi-jumlah-pg').val('0');
            } else {
                $('#form-group-pg').show();
                $('#form-group-essai').show();
            }
            var curField = $('#ai-field-input').val();
            var curLabel = $('#aiConfigDocLabel').text();
            if (curField === 'file_kisi_sts' || curField === 'file_kisi_sas') {
                if (typeof getKeteranganFormatByField === 'function') {
                    $('#ai-keterangan-text').text(getKeteranganFormatByField(curField, curLabel));
                }
                $('#ai-default-prompt').val(getPromptDefaultByField(curField));
            }
        });

        // Update default prompt real-time saat parameter kisi diubah
        $(document).on('input change', '#kisi-jumlah-pg, #kisi-jumlah-essai, #kisi-alokasi-waktu', function() {
            var curField = $('#ai-field-input').val();
            var curLabel = $('#aiConfigDocLabel').text();
            if (curField === 'file_kisi_sts' || curField === 'file_kisi_sas') {
                if (typeof getKeteranganFormatByField === 'function') {
                    $('#ai-keterangan-text').text(getKeteranganFormatByField(curField, curLabel));
                }
                $('#ai-default-prompt').val(getPromptDefaultByField(curField));
            }
        });

        // Global helper untuk memunculkan overlay loading AI
        window.showAiGeneratingProgress = function(title, desc) {
            if (title) $('#aiLoadingTitle').html(title);
            if (desc) $('#aiLoadingDesc').html(desc);

            // Bersihkan modal Bootstrap agar tidak berkonflik
            var configModalEl = document.getElementById('modalAiGenerateConfig');
            if (configModalEl) {
                try {
                    if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                        var inst = bootstrap.Modal.getInstance(configModalEl);
                        if (inst) inst.hide();
                    }
                } catch (e) {}
            }
            $('#modalAiGenerateConfig').removeClass('show').hide();
            $('.modal-backdrop').remove();
            $('body').removeClass('modal-open').css({ overflow: 'hidden' });

            // Tampilkan overlay loading AI secara instan
            $('#modalAiGeneratingProgress').css({ display: 'flex' });

            // Rotasi status loading berkala agar pengguna tahu proses berjalan aktif
            var loadingSteps = [
                'Menghubungkan ke Google Gemini AI (Fallback Cerdas)...',
                'Menganalisis Capaian Pembelajaran (CP) dan materi ajar...',
                'Menyusun narasi dokumen dan tabel kurikulum...',
                'Membangun halaman sampul (cover formal) berbingkai...',
                'Mengonversi berkas dan menyimpan ke Google Drive...'
            ];
            var stepIdx = 0;
            if (window._aiStatusInterval) {
                clearInterval(window._aiStatusInterval);
            }
            window._aiStatusInterval = setInterval(function() {
                stepIdx = (stepIdx + 1) % loadingSteps.length;
                $('#aiLoadingStatusText').fadeOut(200, function() {
                    $(this).text(loadingSteps[stepIdx]).fadeIn(200);
                });
            }, 3500);
        };

        // Tampilkan spinner dulu, beri browser kesempatan paint, baru submit request sync.
        $(document).on('submit', '#formAiGenerate', function(e) {
            if (window._aiFormSubmitting) return;
            e.preventDefault();

            var form = this;
            var fieldInput = $('#ai-field-input');
            if (!fieldInput.val()) fieldInput.val('file_prota');
            var submitBtn = $('#btn-submit-ai-generate');
            var docLabel = $('#aiConfigDocLabel').text() || 'Dokumen';

            submitBtn.prop('disabled', true)
                .html('<iconify-icon icon="line-md:loading-twotone-loop" class="align-middle me-1"></iconify-icon> Memproses...');
            localStorage.setItem('ai_generated_just_now', 'true');
            window.showAiGeneratingProgress(
                'Sedang Membuat Berkas',
                'Berkas ' + docLabel + ' sedang dibuat dan disimpan ke Google Drive.'
            );

            // setTimeout wajib: tanpa ini browser tidak sempat menggambar spinner.
            setTimeout(function() {
                window._aiFormSubmitting = true;
                HTMLFormElement.prototype.submit.call(form);
            }, 80);
        });


    });
</script>