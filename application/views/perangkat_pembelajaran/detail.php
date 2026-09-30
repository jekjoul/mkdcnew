<?php
$this->load->helper('text');
defined('BASEPATH') or exit('No direct script access allowed'); 
$has_cp = ($perangkat && !empty($perangkat->file_cp));
$has_atp = ($perangkat && !empty($perangkat->file_atp));
$has_kktp = ($perangkat && !empty($perangkat->file_kktp));
$can_generate_rangkuman = ($has_cp && $has_atp && $has_kktp);
$has_rangkuman = ($perangkat && !empty($perangkat->rangkuman_ai));
?>
<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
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
$is_google_connected = $CI->googledrive_helper->isTokenValid();
$token_remaining = $CI->googledrive_helper->getTokenRemainingSeconds();
?>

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

    <!-- Navigation Tabs -->
    <ul class="nav nav-tabs border-bottom mb-24 gap-2" id="perangkatTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link active btn btn-outline-primary radius-8 px-20 py-10" id="berkas-tab" data-bs-toggle="tab" data-bs-target="#tab-berkas" type="button" role="tab">
                <iconify-icon icon="solar:folder-with-files-linear" class="me-1"></iconify-icon> Berkas Perangkat
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link btn btn-outline-primary radius-8 px-20 py-10" id="modul-tab" data-bs-toggle="tab" data-bs-target="#tab-modul" type="button" role="tab">
                <iconify-icon icon="<?php echo $has_atp ? 'solar:document-text-linear' : 'solar:lock-bold'; ?>" class="me-1 <?php echo !$has_atp ? 'text-warning-600' : ''; ?>"></iconify-icon> 
                Modul Ajar / RPP
                <?php if (!$has_atp): ?>
                    <span class="badge bg-warning-100 text-warning-700 ms-1 text-2xs">Wajib Ada ATP</span>
                <?php endif; ?>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link btn btn-outline-primary radius-8 px-20 py-10" id="rangkuman-tab" data-bs-toggle="tab" data-bs-target="#tab-rangkuman" type="button" role="tab">
                <iconify-icon icon="<?php echo $can_generate_rangkuman ? 'solar:stars-minimalistic-bold' : 'solar:lock-bold'; ?>" class="me-1 <?php echo !$can_generate_rangkuman ? 'text-warning-600' : 'text-primary-600'; ?>"></iconify-icon> 
                Rangkuman Pembelajaran (AI)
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

    <!-- Tab Contents -->
    <div class="tab-content">

        <!-- ============================================================ -->
        <!-- TAB 1: Berkas Perangkat                                      -->
        <!-- ============================================================ -->
        <div class="tab-pane fade show active" id="tab-berkas" role="tabpanel">

            <!-- Info bersama: berkas berlaku untuk tingkat & mapel yang sama -->
            <div class="alert bg-info-focus text-info-main border border-info-200 radius-12 p-16 d-flex align-items-start gap-12 mb-24">
                <iconify-icon icon="lucide:info" class="icon text-xl flex-shrink-0 mt-1"></iconify-icon>
                <div class="text-sm">
                    <strong>Informasi:</strong> Berkas perangkat ini berlaku bersama untuk seluruh rombel
                    <strong class="text-info-main"><?php echo html_escape($item->nama_tingkat) ?></strong>
                    yang mengampu mata pelajaran <strong class="text-info-main"><?php echo html_escape($item->nama_mapel) ?></strong>
                    di tahun pelajaran yang sama. Upload sekali, berlaku untuk semua rombel.
                </div>
            </div>

            <div class="card border-0 shadow-sm radius-12">
                <div class="card-header bg-transparent border-bottom p-24 d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <div>
                        <h6 class="mb-0 text-primary-light">Unggah & Kelola Dokumen Pembelajaran</h6>
                        <span class="text-secondary-light text-xs mt-4 d-block">
                            Berkas ini diupload otomatis ke akun google drive anda dan dikelola bersama untuk pembelajaran tingkat <strong><?php echo html_escape($item->nama_tingkat . ' — ' . $item->nama_mapel) ?></strong>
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
                    <style>
                    .accordion-button::after {
                        display: none !important;
                    }
                    .accordion-button {
                        padding-inline-end: 16px !important;
                    }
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
                                <?php
                                $files_config = [
                                    'file_cp'        => ['label' => '1. Capaian Pembelajaran (CP)',              'key' => 'cp',        'accept' => '.docx,.xlsx',                                                          'hint' => 'DOCX / XLSX saja'],
                                    'file_tp'        => ['label' => '2. Tujuan Pembelajaran (TP)',               'key' => 'tp',        'accept' => '.docx,.xlsx',                                                          'hint' => 'DOCX / XLSX saja'],
                                    'file_atp'       => ['label' => '3. Alur Tujuan Pembelajaran (ATP)',         'key' => 'atp',       'accept' => '.docx,.xlsx',                                                          'hint' => 'DOCX / XLSX saja'],
                                    'file_kktp'      => ['label' => '4. Kriteria Ketercapaian Tujuan Pembelajaran (KKTP)', 'key' => 'kktp', 'accept' => '.docx,.xlsx',                                                      'hint' => 'DOCX / XLSX saja'],
                                    'file_kisi_sts'  => ['label' => '5. Kisi-kisi Asesmen Tengah Semester (ATS)', 'key' => 'kisi_sts', 'accept' => '.docx,.xlsx',                                                          'hint' => 'DOCX / XLSX saja'],
                                    'file_soal_sts'  => ['label' => '6. Soal Asesmen Tengah Semester (ATS)',    'key' => 'soal_sts',  'accept' => '.docx,.xlsx',                                                          'hint' => 'DOCX / XLSX saja'],
                                    'file_kisi_sas'  => ['label' => '7. Kisi-kisi Asesmen Akhir Semester (AAS)', 'key' => 'kisi_sas',  'accept' => '.docx,.xlsx',                                                          'hint' => 'DOCX / XLSX saja'],
                                    'file_soal_sas'  => ['label' => '8. Soal Asesmen Akhir Semester (AAS)',     'key' => 'soal_sas',  'accept' => '.docx,.xlsx',                                                          'hint' => 'DOCX / XLSX saja'],
                                ];
                                $no = 1;
                                foreach ($files_config as $field => $cfg):
                                    $uploaded_file = $perangkat ? $perangkat->$field : null;
                                ?>
                                    <tr>
                                        <td class="text-center fw-semibold"><?php echo $no++ ?></td>
                                        <td>
                                            <span class="fw-semibold text-primary-light d-block"><?php echo $cfg['label'] ?></span>
                                            <span class="text-muted text-xs"><?php echo $cfg['hint'] ?></span>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($uploaded_file): ?>
                                                <span class="badge bg-success-focus text-success-main px-12 py-6 radius-4">Sudah Upload</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning-focus text-warning-main px-12 py-6 radius-4">Belum Ada</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ($uploaded_file): ?>
                                                <div class="d-flex align-items-center gap-8">
                                                    <?php
                                                    $key_drive = $cfg['key'] . '_drive_file_id';
                                                    $drive_file_id = $perangkat ? $perangkat->$key_drive : null;
                                                    if ($drive_file_id):
                                                    ?>
                                                        <button type="button"
                                                            class="btn btn-sm btn-info-100 text-info-600 radius-8 px-12 py-8 d-inline-flex align-items-center gap-1 btn-preview-doc"
                                                            data-drive-id="<?php echo html_escape($drive_file_id) ?>"
                                                            data-title="<?php echo html_escape($cfg['label']) ?>">
                                                            <iconify-icon icon="lucide:eye"></iconify-icon> Lihat (Preview)
                                                        </button>
                                                    <?php endif; ?>

                                                    <a href="<?php echo $unduh_berkas_url . '/' . $cfg['key'] ?>"
                                                        class="btn btn-sm btn-secondary-100 text-secondary-600 radius-8 px-12 py-8 d-inline-flex align-items-center gap-1">
                                                        <iconify-icon icon="lucide:download"></iconify-icon> Unduh
                                                    </a>

                                                    <?php if ($drive_file_id):
                                                        // Build dynamic edit link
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

                                                    <?php if ($field === 'file_cp'): ?>
                                                        <a href="<?php echo isset($ekstrak_materi_cp_url) ? $ekstrak_materi_cp_url : '#'; ?>"
                                                            onclick="return confirm('Sistem akan mengekstrak daftar materi pokok dari tabel CP dan memasukkannya ke tabel Modul Ajar sebagai list materi draft (tanpa meng-generate dokumennya). Lanjutkan?')"
                                                            class="btn btn-sm btn-primary-600 text-white radius-8 px-12 py-8 d-inline-flex align-items-center gap-1"
                                                            title="Ekstrak materi pokok dari tabel CP ke daftar Modul Ajar">
                                                            <iconify-icon icon="solar:magic-stick-3-bold"></iconify-icon> Ekstrak Materi ke Modul Ajar
                                                        </a>
                                                    <?php endif; ?>

                                                    <a href="<?php echo $hapus_berkas_url . '/' . $cfg['key'] ?>"
                                                        onclick="return confirm('Hapus berkas ini? Rombel lain yang sama tingkat & mapelnya juga tidak bisa mengaksesnya.')"
                                                        class="btn btn-sm btn-danger-100 text-danger-600 radius-8 px-12 py-8 d-inline-flex align-items-center gap-1">
                                                        <iconify-icon icon="lucide:trash-2"></iconify-icon> Hapus & Upload Ulang
                                                    </a>
                                                </div>
                                            <?php else: ?>
                                                 <?php 
                                                 // Determine sequential generation access
                                                 $seq_order = ['file_cp', 'file_tp', 'file_atp', 'file_kktp', 'file_kisi_sts', 'file_soal_sts', 'file_kisi_sas', 'file_soal_sas'];
                                                 $current_idx = array_search($field, $seq_order);
                                                 $can_generate_ai = true;
                                                 $prev_label = '';
                                                 
                                                 if ($current_idx > 0) {
                                                     $prev_field = $seq_order[$current_idx - 1];
                                                     $prev_uploaded = $perangkat ? $perangkat->$prev_field : null;
                                                     if (!$prev_uploaded) {
                                                         $can_generate_ai = false;
                                                         // Find label of previous field
                                                         foreach ($files_config as $f_k => $cfg_item) {
                                                             if ($f_k === $prev_field) {
                                                                 $prev_label = $cfg_item['label'];
                                                                 break;
                                                             }
                                                         }
                                                     }
                                                 }
                                                 ?>
                                                 <div class="d-flex flex-column gap-2">
                                                     <?php echo form_open_multipart($save_berkas_url, ['class' => 'd-flex align-items-center gap-8']); ?>
                                                     <input type="hidden" name="single_field" value="<?php echo $field ?>">
                                                     <input type="file" name="<?php echo $field ?>" required class="form-control radius-8 form-control-sm w-auto scan-enabled" accept="<?php echo $cfg['accept'] ?>" <?php echo !$is_google_connected ? 'disabled' : ''; ?>>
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
                                                              <?php if ($cfg['key'] === 'kisi_sts' || $cfg['key'] === 'kisi_sas'): ?>
                                                                  <button type="button" 
                                                                      data-field="<?php echo html_escape($field) ?>"
                                                                      data-label="<?php echo html_escape($cfg['label']) ?>"
                                                                      class="btn btn-sm btn-success-100 text-success-600 radius-8 px-12 py-8 d-inline-flex align-items-center gap-1 btn-trigger-kisi-modal">
                                                                      <iconify-icon icon="logos:google-gemini" class="align-middle"></iconify-icon>
                                                                      Generate via AI
                                                                  </button>
                                                              <?php else: ?>
                                                                  <?php echo form_open($generate_berkas_ai_url); ?>
                                                                  <input type="hidden" name="field" value="<?php echo html_escape($field) ?>">
                                                                  <button type="submit" 
                                                                      data-label="<?php echo html_escape($cfg['label']) ?>"
                                                                      class="btn btn-sm btn-success-100 text-success-600 radius-8 px-12 py-8 d-inline-flex align-items-center gap-1 trigger-ai">
                                                                      <iconify-icon icon="logos:google-gemini" class="align-middle"></iconify-icon>
                                                                      Generate via AI
                                                                  </button>
                                                                  <?php echo form_close(); ?>
                                                              <?php endif; ?>
                                                         <?php else: ?>
                                                             <button type="button" 
                                                                 disabled 
                                                                 title="Silakan upload/generate <?php echo html_escape($prev_label) ?> terlebih dahulu"
                                                                 class="btn btn-sm btn-light text-muted radius-8 px-12 py-8 d-inline-flex align-items-center gap-1">
                                                                 <iconify-icon icon="lucide:lock-keyhole" class="text-xs"></iconify-icon>
                                                                 Generate via AI (Terkunci)
                                                             </button>
                                                             <span class="text-xs text-danger fst-italic">Terkunci! Butuh <?php echo html_escape(preg_replace('/^\d+\.\s+/', '', $prev_label)) ?></span>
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
                    <div class="accordion d-block d-md-none" id="accordionBerkasPerangkat">
                        <?php
                        $m_no = 1;
                        foreach ($files_config as $field => $cfg):
                            $uploaded_file = $perangkat ? $perangkat->$field : null;
                        ?>
                            <div class="accordion-item border radius-12 mb-12 shadow-xs overflow-hidden">
                                <h2 class="accordion-header" id="headingBerkas<?php echo $cfg['key'] ?>">
                                    <button class="accordion-button <?php echo ($m_no === 1) ? '' : 'collapsed'; ?> bg-base text-primary-light px-16 py-12" 
                                            type="button" 
                                            data-bs-toggle="collapse" 
                                            data-bs-target="#collapseBerkas<?php echo $cfg['key'] ?>" 
                                            aria-expanded="<?php echo ($m_no === 1) ? 'true' : 'false'; ?>" 
                                            aria-controls="collapseBerkas<?php echo $cfg['key'] ?>">
                                        <div class="w-100 me-2 d-flex align-items-center justify-content-between gap-2">
                                            <div>
                                                <span class="fw-bold text-primary-900 text-sm"><?php echo html_escape($cfg['label']) ?></span>
                                            </div>
                                            <div>
                                                <?php if ($uploaded_file): ?>
                                                    <span class="badge bg-success-focus text-success-main px-8 py-3 radius-4 text-xs">Sudah Upload</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning-focus text-warning-main px-8 py-3 radius-4 text-xs">Belum Ada</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </button>
                                </h2>
                                <div id="collapseBerkas<?php echo $cfg['key'] ?>" 
                                     class="accordion-collapse collapse <?php echo ($m_no === 1) ? 'show' : ''; ?>" 
                                     aria-labelledby="headingBerkas<?php echo $cfg['key'] ?>" 
                                     data-bs-parent="#accordionBerkasPerangkat">
                                    <div class="accordion-body bg-neutral-50 p-16">
                                        <span class="text-muted text-xs d-block mb-12"><?php echo $cfg['hint'] ?></span>
                                        <?php if ($uploaded_file): ?>
                                            <div class="d-flex flex-column gap-2">
                                                <?php
                                                $key_drive = $cfg['key'] . '_drive_file_id';
                                                $drive_file_id = $perangkat ? $perangkat->$key_drive : null;
                                                if ($drive_file_id):
                                                ?>
                                                    <button type="button"
                                                        class="btn btn-sm btn-info-100 text-info-600 radius-8 px-12 py-8 d-inline-flex align-items-center justify-content-center gap-1 btn-preview-doc w-100"
                                                        data-drive-id="<?php echo html_escape($drive_file_id) ?>"
                                                        data-title="<?php echo html_escape($cfg['label']) ?>">
                                                        <iconify-icon icon="lucide:eye"></iconify-icon> Lihat (Preview)
                                                    </button>
                                                <?php endif; ?>

                                                <a href="<?php echo $unduh_berkas_url . '/' . $cfg['key'] ?>"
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

                                                <a href="<?php echo $hapus_berkas_url . '/' . $cfg['key'] ?>"
                                                    onclick="return confirm('Hapus berkas ini? Rombel lain yang sama tingkat & mapelnya juga tidak bisa mengaksesnya.')"
                                                    class="btn btn-sm btn-danger-100 text-danger-600 radius-8 px-12 py-8 d-inline-flex align-items-center justify-content-center gap-1 w-100">
                                                    <iconify-icon icon="lucide:trash-2"></iconify-icon> Hapus & Upload Ulang
                                                </a>
                                            </div>
                                        <?php else: ?>
                                            <?php 
                                            $seq_order = ['file_cp', 'file_tp', 'file_atp', 'file_kktp', 'file_kisi_sts', 'file_soal_sts', 'file_kisi_sas', 'file_soal_sas'];
                                            $current_idx = array_search($field, $seq_order);
                                            $can_generate_ai = true;
                                            $prev_label = '';
                                            
                                            if ($current_idx > 0) {
                                                $prev_field = $seq_order[$current_idx - 1];
                                                $prev_uploaded = $perangkat ? $perangkat->$prev_field : null;
                                                if (!$prev_uploaded) {
                                                    $can_generate_ai = false;
                                                    foreach ($files_config as $f_k => $cfg_item) {
                                                        if ($f_k === $prev_field) {
                                                            $prev_label = $cfg_item['label'];
                                                            break;
                                                        }
                                                    }
                                                }
                                            }
                                            ?>

                                            <div class="d-flex flex-column gap-2">
                                                <?php echo form_open_multipart($save_berkas_url, ['class' => 'd-flex flex-column gap-2']); ?>
                                                <input type="hidden" name="single_field" value="<?php echo $field ?>">
                                                <input type="file" name="<?php echo $field ?>" required class="form-control radius-8 form-control-sm w-100 scan-enabled" accept="<?php echo $cfg['accept'] ?>" <?php echo !$is_google_connected ? 'disabled' : ''; ?>>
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
                                                         <?php if ($cfg['key'] === 'kisi_sts' || $cfg['key'] === 'kisi_sas'): ?>
                                                             <button type="button" 
                                                                 data-field="<?php echo html_escape($field) ?>"
                                                                 data-label="<?php echo html_escape($cfg['label']) ?>"
                                                                 class="btn btn-sm btn-success-100 text-success-600 radius-8 px-12 py-8 d-inline-flex align-items-center justify-content-center gap-1 w-100 btn-trigger-kisi-modal">
                                                                 <iconify-icon icon="logos:google-gemini" class="align-middle"></iconify-icon>
                                                                 Generate via AI
                                                             </button>
                                                         <?php else: ?>
                                                             <?php echo form_open($generate_berkas_ai_url); ?>
                                                             <input type="hidden" name="field" value="<?php echo html_escape($field) ?>">
                                                             <button type="submit" 
                                                                 data-label="<?php echo html_escape($cfg['label']) ?>"
                                                                 class="btn btn-sm btn-success-100 text-success-600 radius-8 px-12 py-8 d-inline-flex align-items-center justify-content-center gap-1 w-100 trigger-ai">
                                                                 <iconify-icon icon="logos:google-gemini" class="align-middle"></iconify-icon>
                                                                 Generate via AI
                                                             </button>
                                                             <?php echo form_close(); ?>
                                                         <?php endif; ?>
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
                </div>
            </div>
    </div><!-- /tab-berkas -->
    <!-- ============================================================ -->
    <!-- TAB 2: Modul Ajar / RPP (Multifile & AI Generator)           -->
    <!-- ============================================================ -->
    <div class="tab-pane fade" id="tab-modul" role="tabpanel">
        <?php 
        $has_cp = isset($perangkat) && !empty($perangkat->file_cp);
        $has_atp = isset($perangkat) && !empty($perangkat->file_atp);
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
                                                                onclick="return confirm('Generate dokumen Modul Ajar lengkap (.docx) untuk topik \'<?php echo html_escape(addslashes($modul->label)); ?>\' via Google AI ke Google Drive?')"
                                                                class="btn btn-xs btn-success-600 text-white radius-8 px-10 py-6 d-inline-flex align-items-center gap-1 text-xs fw-bold"
                                                                title="Generate Dokumen Modul Ajar via AI">
                                                                <iconify-icon icon="solar:magic-stick-bold"></iconify-icon> Generate Modul AI
                                                            </a>
                                                        <?php else: ?>
                                                            <?php if ($modul->drive_file_id): ?>
                                                                <button type="button"
                                                                    class="btn btn-xs btn-info-100 text-info-600 radius-8 p-8 d-inline-flex align-items-center btn-preview-doc"
                                                                    title="Lihat (Preview)"
                                                                    data-drive-id="<?php echo html_escape($modul->drive_file_id) ?>"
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
                                                                data-drive-id="<?php echo html_escape($modul->drive_file_id) ?>"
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

                <!-- Kolom Kanan: 1. Batch AI dari ATP, 2. AI Per Topik, 3. Upload Manual -->
                <div class="col-lg-5">
                    <div class="d-flex flex-column gap-4">
                        
                        <!-- Box 1: Batch Generator AI dari CP (Fitur Utama) -->
                        <div class="card border-0 shadow-sm radius-12 border border-success-300 bg-success-50">
                            <div class="card-body p-24">
                                <div class="d-flex align-items-center gap-2 mb-8">
                                    <span class="badge bg-success-600 text-white radius-6 px-8 py-4 text-xs font-bold d-inline-flex align-items-center gap-1">
                                        <iconify-icon icon="logos:google-gemini"></iconify-icon> AI Auto Batch
                                    </span>
                                    <span class="text-xs text-success-800 fw-semibold">Rekomendasi</span>
                                </div>
                                <h6 class="text-success-900 fw-bold mb-6">Generate Modul Ajar dari CP (Batch)</h6>
                                <p class="text-xs text-secondary-light mb-16">
                                    AI akan memindai berkas Capaian Pembelajaran (CP) yang telah diunggah, mendeteksi daftar materi pokok/elemen CP, lalu membuatkan seluruh berkas Modul Ajar (.docx) sekaligus ke Google Drive.
                                </p>
                                <button type="button" 
                                    class="btn btn-success-600 text-white w-100 radius-8 py-10 fw-bold d-inline-flex align-items-center justify-content-center gap-2 <?php echo !$is_google_connected ? 'disabled' : ''; ?>" 
                                    <?php echo !$is_google_connected ? 'disabled title="Google Drive belum terhubung / expired"' : 'data-bs-toggle="modal" data-bs-target="#modalBatchModulATP"'; ?>>
                                    <iconify-icon icon="solar:magic-stick-bold" class="text-lg"></iconify-icon>
                                    Pindai CP &amp; Generate Batch Modul
                                </button>
                            </div>
                        </div>

                        <!-- Box 2: AI Generator Satuan (Manual Topik) -->
                        <div class="card border-0 shadow-sm radius-12 border border-neutral-200">
                            <div class="card-header bg-transparent border-bottom p-20">
                                <h6 class="mb-0 text-primary-light text-sm fw-bold d-inline-flex align-items-center gap-1">
                                    <iconify-icon icon="logos:google-gemini" class="align-middle"></iconify-icon>
                                    Generate AI Modul Ajar (Topik Tertentu)
                                </h6>
                            </div>
                            <div class="card-body p-20">
                                <?php echo form_open($generate_modul_ai_url); ?>
                                <div class="mb-16">
                                    <label class="form-label text-xs fw-semibold text-secondary-light">Topik / Bahasan Pembelajaran</label>
                                    <textarea name="topic" required rows="2" placeholder="Contoh: Pengenalan struktur percabangan If-Else pada bahasa Python..." class="form-control radius-8 text-xs" <?php echo !$is_google_connected ? 'disabled' : ''; ?>></textarea>
                                </div>
                                <button type="submit" 
                                    data-label="Modul Ajar / RPP"
                                    <?php echo !$is_google_connected ? 'disabled title="Google Drive belum terhubung / expired"' : ''; ?>
                                    onclick="return confirm('AI akan menyusun modul ajar interaktif lengkap dan menyimpannya langsung ke Google Drive sebagai berkas DOCX. Lanjutkan?')"
                                    class="btn btn-outline-success w-100 radius-8 py-8 text-xs fw-bold d-inline-flex align-items-center justify-content-center gap-1 <?php echo $is_google_connected ? 'trigger-ai' : 'disabled'; ?>">
                                    <iconify-icon icon="logos:google-gemini" class="align-middle"></iconify-icon>
                                    Generate Satuan via Google AI
                                </button>
                                <?php echo form_close(); ?>
                            </div>
                        </div>

                        <!-- Box 3: Upload Manual -->
                        <div class="card border-0 shadow-sm radius-12">
                            <div class="card-header bg-transparent border-bottom p-20">
                                <h6 class="mb-0 text-primary-light text-sm fw-bold">Upload Modul Ajar Manual</h6>
                            </div>
                            <div class="card-body p-20">
                                <?php echo form_open_multipart($upload_modul_url); ?>
                                <div class="mb-12">
                                    <label class="form-label text-xs fw-semibold text-secondary-light">Nama / Label Modul</label>
                                    <input type="text" name="label" required placeholder="Contoh: Modul Ajar Bab 1" class="form-control radius-8 text-xs" <?php echo !$is_google_connected ? 'disabled' : ''; ?>>
                                </div>
                                <div class="mb-16">
                                    <label class="form-label text-xs fw-semibold text-secondary-light">Pilih File (.docx saja)</label>
                                    <input type="file" name="file_modul_rpp" required class="form-control radius-8 text-xs" accept=".docx" <?php echo !$is_google_connected ? 'disabled' : ''; ?>>
                                </div>
                                <button type="submit" class="btn btn-primary-600 w-100 radius-8 py-8 text-xs fw-bold d-inline-flex align-items-center justify-content-center gap-1" <?php echo !$is_google_connected ? 'disabled title="Google Drive belum terhubung / expired"' : ''; ?>>
                                    <iconify-icon icon="lucide:upload-cloud"></iconify-icon> Unggah Berkas
                                </button>
                                <?php echo form_close(); ?>
                            </div>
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


<?php include viewPath('includes/footer'); ?>

<!-- TinyMCE CDN -->
<script src="https://cdn.jsdelivr.net/npm/tinymce@6/tinymce.min.js" referrerpolicy="origin"></script>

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
        if (activeTab === 'agenda') {
            const agendaTabBtn = new bootstrap.Tab(document.querySelector('#agenda-tab'));
            agendaTabBtn.show();
        } else if (activeTab === 'modul') {
            const modulTabBtn = new bootstrap.Tab(document.querySelector('#modul-tab'));
            modulTabBtn.show();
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
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'AI Sedang Menyusun Rangkuman...',
                    html: '<div class="text-sm text-secondary-light mt-2">Membaca CP, ATP, dan KKTP untuk meramu alur dan tujuan belajar dengan bahasa santun, ramah murid, dan batasan materi yang jelas.<br><br><strong>Mohon tunggu 15-30 detik...</strong></div>',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
            }
        });

        // Script Batch Modul Ajar dari CP
        let atpTopicsScanned = false;
        window.pindaiMateriATP = function() {
            $('#atpScanLoading').removeClass('d-none');
            $('#atpScanError').addClass('d-none');
            $('#atpScanContent').addClass('d-none');
            $('#btnSubmitBatchModul').addClass('d-none');

            $.ajax({
                url: '<?php echo isset($pindai_atp_url) ? $pindai_atp_url : ''; ?>',
                type: 'GET',
                dataType: 'json',
                success: function(res) {
                    $('#atpScanLoading').addClass('d-none');
                    if (res.status && res.topics && res.topics.length > 0) {
                        let html = '';
                        res.topics.forEach(function(item, idx) {
                            let title = typeof item === 'object' ? (item.judul || item.topic || item.title || JSON.stringify(item)) : item;
                            let desc = typeof item === 'object' && item.deskripsi ? item.deskripsi : '';
                            html += `
                                <div class="p-12 border radius-8 bg-white d-flex align-items-start gap-12 topic-item">
                                    <input class="form-check-input mt-1 cursor-pointer topic-checkbox" type="checkbox" name="topics[]" value="${$('<div/>').text(title).html()}" id="topicCheck_${idx}" checked onchange="updateSelectedTopicCount();">
                                    <label class="form-check-label cursor-pointer w-100 mb-0" for="topicCheck_${idx}">
                                        <strong class="text-sm text-primary-900 d-block">${$('<div/>').text(title).html()}</strong>
                                        ${desc ? `<span class="text-xs text-secondary-light d-block mt-1">${$('<div/>').text(desc).html()}</span>` : ''}
                                    </label>
                                </div>
                            `;
                        });
                        $('#atpTopicsList').html(html);
                        $('#atpScanContent').removeClass('d-none');
                        $('#btnSubmitBatchModul').removeClass('d-none');
                        atpTopicsScanned = true;
                        updateSelectedTopicCount();
                    } else {
                        $('#atpScanErrorMsg').text(res.message || 'Tidak ada topik materi yang dapat diekstrak dari dokumen CP.');
                        $('#atpScanError').removeClass('d-none');
                    }
                },
                error: function(xhr, status, error) {
                    $('#atpScanLoading').addClass('d-none');
                    $('#atpScanErrorMsg').text('Terjadi kesalahan jaringan atau server saat memindai berkas CP.');
                    $('#atpScanError').removeClass('d-none');
                }
            });
        };

        window.toggleSelectAllTopics = function(master) {
            $('.topic-checkbox').prop('checked', $(master).is(':checked'));
            updateSelectedTopicCount();
        };

        window.updateSelectedTopicCount = function() {
            const total = $('.topic-checkbox').length;
            const checked = $('.topic-checkbox:checked').length;
            $('#selectedTopicsCount').text(checked + ' dari ' + total + ' Terpilih');
            $('#checkAllAtpTopics').prop('checked', total > 0 && checked === total);
            if (checked === 0) {
                $('#btnSubmitBatchModul').prop('disabled', true);
            } else {
                $('#btnSubmitBatchModul').prop('disabled', false);
            }
        };

        $('#modalBatchModulATP').on('show.bs.modal', function() {
            if (!atpTopicsScanned) {
                pindaiMateriATP();
            }
        });

        $('#formBatchModulATP').on('submit', function() {
            $('#btnSubmitBatchModul').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Sedang Menyusun Modul Ajar...');
        });

        // Initialize DataTable for agenda
        if ($('#agendaTable').length > 0) {
            $('#agendaTable').DataTable({
                pageLength: 25,
                order: [
                    [0, 'asc']
                ]
            });
        }

        // Initialize DataTable for modul ajar list
        if ($('#modulAjarTable').length > 0) {
            $('#modulAjarTable').DataTable({
                pageLength: 10,
                order: [
                    [0, 'asc']
                ]
            });
        }

        // Initialize TinyMCE Rich Text Editor ala Google Docs inside modal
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
                                            + '<div class="mt-4 gap-2 d-flex"><button type="button" class="btn btn-xs btn-info-100 text-info-600 radius-6 px-8 py-4 btn-preview-doc" data-drive-id="' + d.slide_drive_id + '" data-title="' + d.title + '"><i class="ri-eye-line me-1"></i> Lihat Preview</button> '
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

        // Preview Google Drive Document Ajax Modal Trigger
        $(document).on('click', '.btn-preview-doc', function() {
            var driveId = $(this).data('drive-id');
            var title = $(this).data('title');

            $('#previewDocTitle').text(title);

            // Show loading spinner
            $('#preview-doc-body').html('<div class="text-center py-40"><iconify-icon icon="line-md:loading-twotone-loop" class="text-primary-600" style="font-size: 48px;"></iconify-icon><p class="text-secondary-light text-sm mt-8">Memuat pratinjau dokumen dari Google Drive...</p></div>');

            var bsModal = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalPreviewDoc'));
            bsModal.show();

            // Build preview URL: Google Drive Preview URL
            var previewUrl = 'https://docs.google.com/file/d/' + driveId + '/preview';

            setTimeout(function() {
                var iframeHtml = '<iframe src="' + previewUrl + '" width="100%" height="600" style="border: none; border-radius: 8px;"></iframe>';
                $('#preview-doc-body').html(iframeHtml);
            }, 300);
        });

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

                    // Submit form native
                    if (form.length > 0) {
                        form[0].submit();
                    }
                }
            });
        });

        // Trigger Kisi-kisi Parameter Config Modal
        $(document).on('click', '.btn-trigger-kisi-modal', function() {
            var field = $(this).data('field');
            var label = $(this).data('label');
            
            $('#kisi-field-input').val(field);
            $('#kisiConfigTitle').text('Konfigurasi AI: ' + label);

            if (field === 'file_kisi_sts') {
                $('#kisi-ats-hint').removeClass('d-none');
                $('#kisi-sas-hint').addClass('d-none');
            } else {
                $('#kisi-ats-hint').addClass('d-none');
                $('#kisi-sas-hint').removeClass('d-none');
            }

            // Reset forms
            $('#kisiForm')[0].reset();
            $('#form-group-pg, #form-group-essai').show(); // show both by default

            var modalKisi = new bootstrap.Modal(document.getElementById('modalKisiConfig'));
            modalKisi.show();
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
        });

        // Submit Kisi parameter form with inline button loading
        $(document).on('submit', '#kisiForm', function() {
            var submitBtn = $('#btn-submit-kisi-ai');
            submitBtn.prop('disabled', true);
            submitBtn.html('<iconify-icon icon="line-md:loading-twotone-loop" class="align-middle me-1"></iconify-icon> AI Sedang Menyusun Kisi-kisi...');
            
            // Set flag untuk deteksi reload
            localStorage.setItem('ai_generated_just_now', 'true');
            
            // Keep modal open but let form submit natively
            return true;
        });

    });
</script>

<!-- Modal Preview Document Google Drive -->
<div class="modal fade" id="modalPreviewDoc" tabindex="-1" aria-labelledby="previewDocTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content radius-16 border-0 shadow-lg">
            <div class="modal-header border-bottom bg-light px-24 py-16">
                <h6 class="modal-title fw-semibold text-primary-light" id="previewDocTitle">Pratinjau Dokumen</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-24" id="preview-doc-body">
                <!-- Ajax content loads here -->
            </div>
            <div class="modal-footer border-top bg-light px-24 py-16">
                <button type="button" class="btn btn-secondary radius-8 px-20 py-10" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Kisi-kisi Parameter Config -->
<div class="modal fade" id="modalKisiConfig" tabindex="-1" aria-labelledby="kisiConfigTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content radius-16 border-0 shadow-lg">
            <div class="modal-header border-bottom bg-light px-24 py-16">
                <h6 class="modal-title fw-semibold text-primary-light" id="kisiConfigTitle">Konfigurasi AI Kisi-kisi</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <?php echo form_open($generate_berkas_ai_url, ['id' => 'kisiForm']); ?>
            <input type="hidden" name="field" id="kisi-field-input" value="">
            <div class="modal-body p-24">
                
                <div id="kisi-ats-hint" class="alert alert-info py-10 px-16 text-xs mb-16 radius-8 d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:info-circle-bold" class="text-lg flex-shrink-0 text-info-600"></iconify-icon>
                    <span><strong>Cakupan Asesmen Tengah Semester (ATS):</strong> AI akan secara otomatis mengambil <strong>setengah (50%) materi pertama</strong> dari keseluruhan bab semester ini (contoh: 2 bab awal dari 4 bab keseluruhan).</span>
                </div>
                <div id="kisi-sas-hint" class="alert alert-success py-10 px-16 text-xs mb-16 radius-8 d-flex align-items-center gap-2 d-none">
                    <iconify-icon icon="solar:check-circle-bold" class="text-lg flex-shrink-0 text-success-600"></iconify-icon>
                    <span><strong>Cakupan Asesmen Akhir Semester (AAS):</strong> AI akan menyusun kisi-kisi penulisan soal yang mencakup <strong>seluruh materi semester</strong> secara komprehensif.</span>
                </div>

                <div class="mb-16">
                    <label class="form-label text-sm fw-semibold text-secondary-light">Bentuk Soal</label>
                    <select name="bentuk_soal" id="kisi-bentuk-soal" class="form-select radius-8" required>
                        <option value="Pilihan Ganda & Essai">Pilihan Ganda & Essai</option>
                        <option value="Pilihan Ganda">Pilihan Ganda</option>
                        <option value="Essai">Essai</option>
                    </select>
                </div>

                <div class="row gy-3 mb-16">
                    <div class="col-6" id="form-group-pg">
                        <label class="form-label text-sm fw-semibold text-secondary-light">Jumlah Soal PG</label>
                        <input type="number" name="jumlah_pg" id="kisi-jumlah-pg" value="20" min="0" max="100" class="form-control radius-8" required>
                    </div>
                    <div class="col-6" id="form-group-essai">
                        <label class="form-label text-sm fw-semibold text-secondary-light">Jumlah Soal Essai</label>
                        <input type="number" name="jumlah_essai" id="kisi-jumlah-essai" value="5" min="0" max="100" class="form-control radius-8" required>
                    </div>
                </div>

                <div class="mb-8">
                    <label class="form-label text-sm fw-semibold text-secondary-light">Alokasi Waktu (Menit)</label>
                    <input type="number" name="alokasi_waktu" value="90" min="10" max="300" class="form-control radius-8" required>
                </div>

            </div>
            <div class="modal-footer border-top bg-light px-24 py-16">
                <button type="button" class="btn btn-secondary radius-8 px-20 py-10" data-bs-dismiss="modal">Batal</button>
                <button type="submit" id="btn-submit-kisi-ai" class="btn btn-success radius-8 px-20 py-10">
                    <iconify-icon icon="logos:google-gemini" class="align-middle me-1"></iconify-icon>
                    Generate via AI
                </button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<!-- ================================================================ -->
<!-- Modal: Generate Modul Ajar Batch Berdasarkan CP (AI)             -->
<!-- ================================================================ -->
<div class="modal fade" id="modalBatchModulATP" tabindex="-1" aria-labelledby="modalBatchModulATPLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content radius-12 border-0 shadow-lg">
            <div class="modal-header bg-success-600 text-white radius-top-12">
                <h6 class="modal-title text-white d-flex align-items-center gap-2" id="modalBatchModulATPLabel">
                    <iconify-icon icon="logos:google-gemini" class="align-middle"></iconify-icon>
                    Generate Modul Ajar Batch dari CP
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <?php echo form_open(isset($generate_modul_batch_url) ? $generate_modul_batch_url : '', ['id' => 'formBatchModulATP']); ?>
            <div class="modal-body p-24">
                <!-- State 1: Scanning Loading State -->
                <div id="atpScanLoading" class="text-center py-40">
                    <div class="spinner-border text-success mb-16" style="width: 3rem; height: 3rem;" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <h6 class="fw-bold text-primary-900 mb-6">AI Sedang Memindai Dokumen CP...</h6>
                    <p class="text-xs text-secondary-light mb-0">Menganalisis isi berkas Capaian Pembelajaran untuk memetakan bab/lingkup materi...</p>
                </div>

                <!-- State 2: Error State -->
                <div id="atpScanError" class="alert alert-danger radius-8 p-16 d-none" role="alert">
                    <div class="d-flex align-items-center gap-2 mb-8">
                        <iconify-icon icon="solar:danger-circle-bold" class="text-xl text-danger-600"></iconify-icon>
                        <strong class="text-sm">Gagal Memindai Dokumen CP</strong>
                    </div>
                    <p id="atpScanErrorMsg" class="text-xs mb-12"></p>
                    <button type="button" class="btn btn-sm btn-outline-danger radius-8 px-12" onclick="pindaiMateriATP();">
                        <iconify-icon icon="solar:restart-bold" class="me-1"></iconify-icon> Coba Pindai Ulang
                    </button>
                </div>

                <!-- State 3: Topic List Selection -->
                <div id="atpScanContent" class="d-none">
                    <div class="alert alert-success bg-success-50 border-success-200 radius-8 p-16 mb-20 text-sm text-success-900 d-flex align-items-start gap-2">
                        <iconify-icon icon="solar:info-circle-bold" class="text-xl text-success-600 flex-shrink-0 mt-2"></iconify-icon>
                        <div>
                            AI berhasil mendeteksi materi pokok/elemen dari dokumen Capaian Pembelajaran (CP). Silakan pilih bab/materi yang ingin digenerate secara otomatis (masing-masing akan dibuatkan 1 dokumen DOCX tersimpan di Drive):
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-12">
                        <div class="form-check">
                            <input class="form-check-input cursor-pointer" type="checkbox" id="checkAllAtpTopics" checked onchange="toggleSelectAllTopics(this);">
                            <label class="form-check-label text-xs fw-bold cursor-pointer text-primary-900" for="checkAllAtpTopics">
                                Pilih Semua Materi
                            </label>
                        </div>
                        <span class="badge bg-primary-50 text-primary-700 border border-primary-200 radius-6 px-10 py-4 text-xs font-semibold" id="selectedTopicsCount">
                            0 Terpilih
                        </span>
                    </div>

                    <div id="atpTopicsList" class="d-flex flex-column gap-2 mb-20" style="max-height: 280px; overflow-y: auto;">
                        <!-- Injected via JS -->
                    </div>

                    <div class="p-12 bg-neutral-50 radius-8 border text-xs text-secondary-light">
                        <iconify-icon icon="solar:info-square-bold" class="me-1 text-primary-600 align-middle"></iconify-icon>
                        <strong>Catatan:</strong> Setiap modul ajar yang dicentang akan digenerate lengkap (Komponen Inti, Asesmen, Rubrik, dan Lembar Kerja Murid) lalu disinkronkan ke Google Drive sekolah.
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-neutral-50 radius-bottom-12 p-16">
                <button type="button" class="btn btn-outline-secondary radius-8 px-16" data-bs-dismiss="modal">Batal</button>
                <button type="submit" id="btnSubmitBatchModul" class="btn btn-success-600 radius-8 px-20 fw-bold d-inline-flex align-items-center gap-1 text-white d-none" onclick="return confirm('AI akan menyusun beberapa Modul Ajar sekaligus dan mengunggahnya ke Google Drive. Proses ini dapat memakan waktu 30-90 detik. Lanjutkan?')">
                    <iconify-icon icon="solar:magic-stick-bold" class="text-lg"></iconify-icon>
                    Generate Modul Terpilih
                </button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>