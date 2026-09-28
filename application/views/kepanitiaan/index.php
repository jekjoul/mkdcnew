<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <!-- Breadcrumb & Header Title -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-20">
        <div>
            <h6 class="fw-semibold mb-0">Daftar Kepanitiaan Kegiatan</h6>
            <p class="text-neutral-500 text-xs mb-0">
                <?php if (!empty($is_admin)): ?>
                    Kelola kepanitiaan asesmen/ujian, kegiatan kokurikuler, ekstrakurikuler, dan kegiatan sekolah lainnya.
                <?php else: ?>
                    Daftar penugasan kepanitiaan kegiatan dan asesmen yang Anda ikuti sebagai tugas tambahan PTK.
                <?php endif; ?>
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?php if (!empty($is_admin) || hasPermissions('kepanitiaan_add')): ?>
                <a href="<?php echo url('kepanitiaan/tambah') ?>" class="btn btn-primary radius-8 px-16 py-9 d-flex align-items-center gap-2 text-sm">
                    <iconify-icon icon="solar:add-circle-linear" class="text-lg"></iconify-icon>
                    <span>Tambah Kepanitiaan</span>
                </a>
            <?php else: ?>
                <span class="badge bg-primary-50 text-primary-600 border border-primary-100 radius-8 px-12 py-7 text-xs fw-semibold d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="solar:user-id-bold" class="text-base"></iconify-icon>
                    Tugas Tambahan Saya
                </span>
            <?php endif; ?>
        </div>
    </div>



    <!-- Filter Card -->
    <div class="card border-0 shadow-xs radius-12 mb-20">
        <div class="card-body p-16">
            <form method="GET" action="<?php echo url('kepanitiaan') ?>" class="row g-2 align-items-end">
                <div class="col-lg-3 col-md-6">
                    <label class="form-label text-xs fw-medium mb-1">Kategori Kegiatan</label>
                    <select name="kategori" class="form-select form-select-sm radius-8">
                        <option value="">Semua Kategori</option>
                        <option value="ujian" <?php echo ($selected_kategori === 'ujian') ? 'selected' : '' ?>>Asesmen / Ujian</option>
                        <option value="kokurikuler" <?php echo ($selected_kategori === 'kokurikuler') ? 'selected' : '' ?>>Kokurikuler (P5)</option>
                        <option value="ekstrakurikuler" <?php echo ($selected_kategori === 'ekstrakurikuler') ? 'selected' : '' ?>>Ekstrakurikuler</option>
                        <option value="umum" <?php echo ($selected_kategori === 'umum') ? 'selected' : '' ?>>Kegiatan Umum / Lainnya</option>
                    </select>
                </div>
                <div class="col-lg-3 col-md-6">
                    <label class="form-label text-xs fw-medium mb-1">Tahun Pelajaran</label>
                    <select name="id_tahun_pelajaran" class="form-select form-select-sm radius-8">
                        <option value="">Semua Tahun Pelajaran</option>
                        <?php foreach ($tp_list as $tp): ?>
                            <option value="<?php echo $tp->id_tahun_pelajaran ?>" <?php echo ($selected_tp == $tp->id_tahun_pelajaran) ? 'selected' : '' ?>>
                                <?php echo htmlspecialchars($tp->tahun_pelajaran . ' - ' . $tp->semester . ($tp->status === 'Aktif' ? ' (Aktif)' : '')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-lg-3 col-md-6">
                    <label class="form-label text-xs fw-medium mb-1">Status Kegiatan</label>
                    <select name="status" class="form-select form-select-sm radius-8">
                        <option value="">Semua Status Kegiatan</option>
                        <option value="Berjalan" <?php echo (strcasecmp((string)$selected_status, 'Berjalan') === 0 || strcasecmp((string)$selected_status, 'aktif') === 0) ? 'selected' : '' ?>>Berjalan / Aktif</option>
                        <option value="Selesai" <?php echo (strcasecmp((string)$selected_status, 'Selesai') === 0) ? 'selected' : '' ?>>Selesai</option>
                        <option value="Draft" <?php echo (strcasecmp((string)$selected_status, 'Draft') === 0) ? 'selected' : '' ?>>Draft</option>
                    </select>
                </div>
                <div class="col-lg-3 col-md-6 d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm radius-8 px-16 flex-grow-1 d-flex align-items-center justify-content-center gap-1">
                        <iconify-icon icon="solar:magnifer-linear" class="text-base"></iconify-icon> Filter
                    </button>
                    <a href="<?php echo url('kepanitiaan') ?>" class="btn btn-neutral-200 btn-sm text-neutral-700 radius-8 px-12" title="Reset Filter">
                        <iconify-icon icon="solar:refresh-linear" class="text-base"></iconify-icon>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Tab Navigasi & Tabel Utama Kepanitiaan -->
    <div class="card border-0 shadow-xs radius-16 overflow-hidden">
        <div class="kepanitiaan-tabs-header border-bottom border-neutral-200 bg-base px-16 pt-12 pb-0 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <ul class="nav kepanitiaan-custom-tabs" id="tabKepanitiaan" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active d-flex align-items-center gap-2" id="tab-btn-aktif" type="button" data-filter="aktif">
                        <iconify-icon icon="solar:check-circle-bold" class="text-base text-success-main"></iconify-icon>
                        <span class="tab-title">Kepanitiaan Aktif</span>
                        <span class="badge bg-success-50 text-success-main border border-success-200 radius-6 px-8 py-2 text-xs fw-bold" id="badge-count-aktif">
                            <?php echo count($kepanitiaan_aktif); ?>
                        </span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link d-flex align-items-center gap-2" id="tab-btn-arsip" type="button" data-filter="arsip">
                        <iconify-icon icon="solar:archive-linear" class="text-base text-neutral-500"></iconify-icon>
                        <span class="tab-title">Arsip Kepanitiaan</span>
                        <span class="badge bg-neutral-100 text-neutral-600 border border-neutral-300 radius-6 px-8 py-2 text-xs fw-bold" id="badge-count-arsip">
                            <?php echo count($kepanitiaan_arsip); ?>
                        </span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link d-flex align-items-center gap-2" id="tab-btn-semua" type="button" data-filter="semua">
                        <iconify-icon icon="solar:layers-minimalistic-linear" class="text-base text-primary-600"></iconify-icon>
                        <span class="tab-title">Semua Kepanitiaan</span>
                        <span class="badge bg-primary-50 text-primary-600 border border-primary-200 radius-6 px-8 py-2 text-xs fw-bold" id="badge-count-semua">
                            <?php echo count($kepanitiaan); ?>
                        </span>
                    </button>
                </li>
            </ul>

            <!-- Live Search Bar -->
            <div class="pb-10 pt-2" style="min-width: 240px; max-width: 320px;">
                <div class="position-relative">
                    <input type="text" id="kepanitiaanSearchInput" class="form-control form-control-sm radius-8 ps-32 text-xs bg-neutral-50" placeholder="Cari kepanitiaan, SK, panitia...">
                    <iconify-icon icon="solar:magnifer-linear" class="position-absolute top-50 translate-middle-y ms-10 text-neutral-400 text-sm"></iconify-icon>
                </div>
            </div>
        </div>

        <div class="card-body p-16">
            <!-- Info Banner Status Tab -->
            <div id="tabInfoBanner" class="d-flex align-items-center justify-content-between mb-12 flex-wrap gap-2">
                <span class="text-xs text-secondary-light" id="tabInfoText">
                    Menampilkan kepanitiaan pada periode tahun pelajaran yang sedang aktif. Kegiatan lampau tersimpan di tab <strong>Arsip Kepanitiaan</strong>.
                </span>
                <span class="badge bg-success-focus text-success-main radius-6 px-10 py-4 text-xs fw-semibold d-inline-flex align-items-center gap-1" id="tabInfoBadge">
                    <iconify-icon icon="solar:calendar-mark-bold"></iconify-icon>
                    Tahun Pelajaran Aktif
                </span>
            </div>

            <!-- Tabel Tunggal Kepanitiaan (Responsive, Cepat, Tanpa Scroll Horizontal Desktop) -->
            <div class="table-responsive">
                <table class="table bordered-table table-kepanitiaan mb-0 w-100" id="tableKepanitiaanMain">
                    <thead>
                        <tr>
                            <th scope="col" class="text-center" style="width: 45px;">No</th>
                            <th scope="col" style="min-width: 280px;">Kepanitiaan &amp; Periode</th>
                            <th scope="col" style="min-width: 170px;">SK Penugasan</th>
                            <th scope="col" style="min-width: 160px;"><?php echo empty($is_admin) ? 'Peran Saya' : 'Susunan Panitia'; ?></th>
                            <th scope="col" class="text-center" style="min-width: 140px;">Instrumen Berkas</th>
                            <th scope="col" class="text-center" style="width: 100px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="kepanitiaanTbody">
                        <?php if (empty($kepanitiaan)): ?>
                            <tr class="empty-state-row">
                                <td colspan="6" class="text-center py-40 text-secondary-light">
                                    <iconify-icon icon="solar:checklist-minimalistic-broken" class="text-4xl text-neutral-300 mb-8"></iconify-icon>
                                    <h6 class="text-sm fw-semibold text-neutral-700 mb-2">Tidak Ada Data Kepanitiaan</h6>
                                    <p class="text-xs text-neutral-400 mb-0">
                                        <?php echo empty($is_admin) ? 'Anda belum memiliki riwayat penugasan kepanitiaan.' : 'Belum ada kepanitiaan yang terdaftar.'; ?>
                                    </p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php 
                            $no = 1; 
                            foreach ($kepanitiaan as $row): 
                                $is_aktif_tp = !empty($row->is_aktif_tp);
                                $row_tab_type = $is_aktif_tp ? 'aktif' : 'arsip';

                                $badge_kat = 'badge-kategori-umum';
                                if ($row->kategori === 'ujian') $badge_kat = 'badge-kategori-ujian';
                                elseif ($row->kategori === 'kokurikuler') $badge_kat = 'badge-kategori-kokurikuler';
                                elseif ($row->kategori === 'ekstrakurikuler') $badge_kat = 'badge-kategori-ekstrakurikuler';

                                $status_lower = strtolower((string)$row->status);
                                $badge_status = 'badge-status-berjalan';
                                if ($status_lower === 'draft') $badge_status = 'badge-status-draft';
                                elseif ($status_lower === 'selesai') $badge_status = 'badge-status-selesai';
                                elseif ($status_lower === 'aktif' || $status_lower === 'berjalan') $badge_status = 'badge-status-berjalan';
                            ?>
                                <tr class="kepanitiaan-data-row" data-tab-type="<?php echo $row_tab_type; ?>">
                                    <td class="text-center text-xs fw-semibold row-number"><?php echo $no++; ?></td>
                                    <td>
                                        <div class="mb-1">
                                            <a href="<?php echo url('kepanitiaan/detail/' . $row->id_kepanitiaan) ?>" class="kepanitiaan-title-link">
                                                <?php echo htmlspecialchars($row->nama_kepanitiaan); ?>
                                            </a>
                                        </div>
                                        <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                            <?php if ($is_aktif_tp): ?>
                                                <span class="badge bg-success-50 text-success-main border border-success-200 radius-4 text-2xs fw-bold d-inline-flex align-items-center gap-1">
                                                    <iconify-icon icon="solar:check-circle-bold" class="text-xs"></iconify-icon>
                                                    TP Aktif
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-neutral-100 text-neutral-600 border border-neutral-300 radius-4 text-2xs d-inline-flex align-items-center gap-1">
                                                    <iconify-icon icon="solar:archive-linear" class="text-xs"></iconify-icon>
                                                    Arsip
                                                </span>
                                            <?php endif; ?>

                                            <span class="badge <?php echo $badge_kat; ?> radius-4 text-2xs text-uppercase fw-bold">
                                                <?php echo htmlspecialchars($row->kategori . ($row->sub_jenis_ujian ? ' (' . strtoupper($row->sub_jenis_ujian) . ')' : '')); ?>
                                            </span>
                                            <span class="badge bg-neutral-100 text-neutral-700 radius-4 text-2xs d-inline-flex align-items-center gap-1">
                                                <iconify-icon icon="solar:calendar-linear" class="text-xs text-primary"></iconify-icon>
                                                <?php echo htmlspecialchars($row->tahun_pelajaran . ' ' . $row->semester); ?>
                                            </span>
                                            <?php if (!empty($row->nama_lembaga_singkat)): ?>
                                                <span class="badge bg-neutral-50 text-neutral-600 border border-neutral-200 text-2xs radius-4"><?php echo htmlspecialchars($row->nama_lembaga_singkat); ?></span>
                                            <?php endif; ?>
                                            <span class="badge <?php echo $badge_status; ?> radius-4 text-2xs">
                                                <?php echo ucfirst(htmlspecialchars($row->status)); ?>
                                            </span>
                                        </div>
                                        <?php if (!empty($row->deskripsi)): ?>
                                            <span class="text-2xs text-secondary-light d-block text-truncate" style="max-width: 480px;">
                                                <?php echo htmlspecialchars($row->deskripsi); ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($row->sk_nomor_surat)): ?>
                                            <div class="d-flex align-items-center gap-1">
                                                <iconify-icon icon="solar:document-text-bold" class="text-success text-base flex-shrink-0"></iconify-icon>
                                                <span class="text-xs fw-semibold text-neutral-800 text-truncate" style="max-width: 180px;" title="<?php echo htmlspecialchars($row->sk_nomor_surat); ?>">
                                                    <?php echo htmlspecialchars($row->sk_nomor_surat); ?>
                                                </span>
                                            </div>
                                            <span class="text-2xs text-secondary-light d-block">
                                                <?php echo !empty($row->sk_tanggal) ? date('d/m/Y', strtotime($row->sk_tanggal)) . ' &bull; ' : ''; ?>Surat Resmi
                                            </span>
                                        <?php elseif (!empty($row->no_sk_manual)): ?>
                                            <div class="d-flex align-items-center gap-1">
                                                <iconify-icon icon="solar:file-text-bold" class="text-primary text-base flex-shrink-0"></iconify-icon>
                                                <span class="text-xs fw-semibold text-neutral-800 text-truncate" style="max-width: 180px;" title="<?php echo htmlspecialchars($row->no_sk_manual); ?>">
                                                    <?php echo htmlspecialchars($row->no_sk_manual); ?>
                                                </span>
                                            </div>
                                            <span class="text-2xs text-secondary-light d-block">SK Mandiri</span>
                                        <?php else: ?>
                                            <span class="text-2xs text-neutral-400 fst-italic">Belum dihubungkan SK</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (empty($is_admin)): ?>
                                            <?php 
                                                $jabatan_saya = !empty($row->jabatan_saya) ? $row->jabatan_saya : 'Anggota';
                                                $badge_peran = 'bg-primary-50 text-primary-700 border-primary-200';
                                                if (stripos($jabatan_saya, 'ketua') !== false) {
                                                    $badge_peran = 'bg-danger-50 text-danger-700 border-danger-200';
                                                } elseif (stripos($jabatan_saya, 'sekretaris') !== false || stripos($jabatan_saya, 'bendahara') !== false) {
                                                    $badge_peran = 'bg-info-50 text-info-700 border-info-200';
                                                }
                                            ?>
                                            <div class="d-flex flex-column align-items-start gap-1">
                                                <span class="badge <?php echo $badge_peran; ?> border radius-6 px-8 py-3 fw-bold text-xs d-inline-flex align-items-center gap-1">
                                                    <iconify-icon icon="solar:user-id-bold" class="text-sm"></iconify-icon>
                                                    <span><?php echo htmlspecialchars($jabatan_saya); ?></span>
                                                </span>
                                                <span class="text-2xs text-secondary-light">
                                                    Total Panitia: <?php echo (int) $row->total_anggota; ?> orang
                                                </span>
                                            </div>
                                        <?php else: ?>
                                            <div>
                                                <span class="badge bg-primary-50 text-primary-700 radius-6 px-8 py-3 text-xs fw-semibold d-inline-flex align-items-center gap-1">
                                                    <iconify-icon icon="solar:users-group-two-rounded-bold" class="text-sm"></iconify-icon>
                                                    <?php echo (int) $row->total_anggota; ?> Panitia
                                                </span>
                                                <?php if (!empty($row->nama_ketua)): ?>
                                                    <span class="text-2xs text-secondary-light d-block mt-1 text-truncate" style="max-width: 180px;" title="Ketua: <?php echo htmlspecialchars($row->nama_ketua); ?>">
                                                        Ketua: <strong><?php echo htmlspecialchars($row->nama_ketua); ?></strong>
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column gap-1" style="max-width: 140px; margin: 0 auto;">
                                            <div class="d-flex align-items-center justify-content-between text-2xs">
                                                <span class="fw-semibold text-neutral-700">
                                                    <?php echo (int) $row->target_terpenuhi; ?> / <?php echo (int) $row->total_target; ?> Berkas
                                                </span>
                                                <span class="fw-bold <?php echo ($row->persen_dokumen >= 100) ? 'text-success' : 'text-primary'; ?>">
                                                    <?php echo (int) $row->persen_dokumen; ?>%
                                                </span>
                                            </div>
                                            <div class="progress" style="height: 6px;">
                                                <div class="progress-bar <?php echo ($row->persen_dokumen >= 100) ? 'bg-success' : 'bg-primary'; ?>" role="progressbar" style="width: <?php echo (int) $row->persen_dokumen; ?>%"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex align-items-center justify-content-center gap-1">
                                            <a href="<?php echo url('kepanitiaan/detail/' . $row->id_kepanitiaan) ?>" class="btn-action-icon btn-info-100 text-info-600" data-bs-toggle="tooltip" title="Lihat Detail &amp; Instrumen">
                                                <iconify-icon icon="solar:eye-bold" class="text-base"></iconify-icon>
                                            </a>
                                            <?php if (!empty($is_admin) || hasPermissions('kepanitiaan_edit')): ?>
                                                <a href="<?php echo url('kepanitiaan/edit/' . $row->id_kepanitiaan) ?>" class="btn-action-icon btn-success-100 text-success-600" data-bs-toggle="tooltip" title="Edit Kepanitiaan">
                                                    <iconify-icon icon="lucide:edit" class="text-base"></iconify-icon>
                                                </a>
                                            <?php endif; ?>
                                            <?php if (!empty($is_admin) || hasPermissions('kepanitiaan_delete')): ?>
                                                <a href="<?php echo url('kepanitiaan/hapus/' . $row->id_kepanitiaan) ?>" class="btn-action-icon btn-danger-100 text-danger-600" onclick="return confirm('Hapus kepanitiaan ini beserta seluruh datanya?')" data-bs-toggle="tooltip" title="Hapus">
                                                    <iconify-icon icon="solar:trash-bin-trash-bold" class="text-base"></iconify-icon>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                            <!-- Row Khusus jika filter tab kosong -->
                            <tr id="emptyTabFilterRow" class="d-none">
                                <td colspan="6" class="text-center py-40 text-secondary-light">
                                    <iconify-icon icon="solar:checklist-minimalistic-broken" class="text-4xl text-neutral-300 mb-8"></iconify-icon>
                                    <h6 class="text-sm fw-semibold text-neutral-700 mb-2" id="emptyTabTitle">Tidak Ada Data</h6>
                                    <p class="text-xs text-neutral-400 mb-0" id="emptyTabDesc">Tidak ada kegiatan kepanitiaan pada kategori tab ini.</p>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<style>
/* Custom Tabs Styling */
.kepanitiaan-tabs-header {
    background-color: #F8FAFC !important;
}
.kepanitiaan-custom-tabs {
    border-bottom: none !important;
    gap: 6px;
}
.kepanitiaan-custom-tabs .nav-link {
    border: none;
    border-bottom: 3px solid transparent;
    padding: 10px 14px;
    font-size: 13px;
    font-weight: 600;
    color: #64748B;
    background: transparent;
    border-radius: 8px 8px 0 0;
    transition: all 0.2s ease;
}
.kepanitiaan-custom-tabs .nav-link:hover {
    color: #1E293B;
    background-color: rgba(241, 245, 249, 0.7);
}
.kepanitiaan-custom-tabs .nav-link.active {
    color: #485EC4 !important;
    background-color: #FFFFFF !important;
    border-bottom: 3px solid #485EC4 !important;
    box-shadow: 0 -2px 6px rgba(0, 0, 0, 0.03);
}

/* Tabel Styling Bawaan MKDC */
.table-kepanitiaan {
    margin-bottom: 0 !important;
}
.table-kepanitiaan thead tr th {
    background-color: #F8FAFC !important;
    font-size: 12px !important;
    font-weight: 700 !important;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    padding: 12px 14px !important;
    border-bottom: 1px solid #E2E8F0 !important;
}
.table-kepanitiaan tbody tr td {
    padding: 12px 14px !important;
    font-size: 13px !important;
    vertical-align: middle !important;
}

.kepanitiaan-title-link {
    color: #0F172A !important;
    font-weight: 700 !important;
    font-size: 13.5px;
    line-height: 1.35;
    text-decoration: none;
    transition: color 0.15s ease-in-out;
}
.kepanitiaan-title-link:hover {
    color: #485EC4 !important;
    text-decoration: underline;
}

/* Badge Kategori & Status */
.badge-kategori-ujian {
    background-color: #F3E8FF !important;
    color: #6B21A8 !important;
    border: 1px solid #D8B4FE !important;
    font-weight: 700 !important;
}
.badge-kategori-kokurikuler {
    background-color: #ECFDF5 !important;
    color: #047857 !important;
    border: 1px solid #A7F3D0 !important;
    font-weight: 700 !important;
}
.badge-kategori-ekstrakurikuler {
    background-color: #FFFBEB !important;
    color: #B45309 !important;
    border: 1px solid #FDE68A !important;
    font-weight: 700 !important;
}
.badge-kategori-umum {
    background-color: #EFF6FF !important;
    color: #1D4ED8 !important;
    border: 1px solid #BFDBFE !important;
    font-weight: 700 !important;
}
.badge-status-berjalan {
    background-color: #ECFDF5 !important;
    color: #065F46 !important;
    border: 1px solid #A7F3D0 !important;
    font-weight: 600 !important;
}
.badge-status-selesai {
    background-color: #EFF6FF !important;
    color: #1E40AF !important;
    border: 1px solid #BFDBFE !important;
    font-weight: 600 !important;
}
.badge-status-draft {
    background-color: #F1F5F9 !important;
    color: #475569 !important;
    border: 1px solid #CBD5E1 !important;
    font-weight: 600 !important;
}

/* Button Action Icon Minimalis */
.btn-action-icon {
    width: 32px;
    height: 32px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 7px;
    text-decoration: none;
    transition: all 0.15s ease-in-out;
}
.btn-action-icon:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.text-2xs {
    font-size: 11px !important;
    line-height: 1.3;
}
</style>

<?php include viewPath('includes/footer'); ?>

<script>
$(document).ready(function() {
    var currentFilter = 'aktif';

    function applyFilter(filterType) {
        currentFilter = filterType;
        var searchVal = ($('#kepanitiaanSearchInput').val() || '').toLowerCase().trim();
        var visibleCount = 0;
        var rowNum = 1;

        $('.kepanitiaan-data-row').each(function() {
            var $row = $(this);
            var rowType = $row.attr('data-tab-type'); // 'aktif' or 'arsip'
            var rowText = $row.text().toLowerCase();

            var matchesTab = (filterType === 'semua') || (rowType === filterType);
            var matchesSearch = (searchVal === '') || (rowText.indexOf(searchVal) !== -1);

            if (matchesTab && matchesSearch) {
                $row.removeClass('d-none');
                $row.find('.row-number').text(rowNum++);
                visibleCount++;
            } else {
                $row.addClass('d-none');
            }
        });

        // Banner teks dinamis
        var $bannerText = $('#tabInfoText');
        var $bannerBadge = $('#tabInfoBadge');
        if (filterType === 'aktif') {
            $bannerText.html('Menampilkan kepanitiaan pada periode tahun pelajaran yang sedang aktif. Kegiatan lampau tersimpan di tab <strong>Arsip Kepanitiaan</strong>.');
            $bannerBadge.removeClass('d-none').html('<iconify-icon icon="solar:calendar-mark-bold"></iconify-icon> Tahun Pelajaran Aktif');
        } else if (filterType === 'arsip') {
            $bannerText.html('Kepanitiaan dari periode tahun pelajaran sebelumnya yang telah berstatus arsip/selesai.');
            $bannerBadge.removeClass('d-none').html('<iconify-icon icon="solar:archive-linear"></iconify-icon> Arsip Periode Lampau');
        } else {
            $bannerText.html('Menampilkan seluruh data kepanitiaan yang tercatat (kepanitiaan aktif maupun arsip lampau).');
            $bannerBadge.removeClass('d-none').html('<iconify-icon icon="solar:layers-minimalistic-linear"></iconify-icon> Semua Periode');
        }

        // Tampilkan placeholder jika tidak ada baris yang match
        var $emptyRow = $('#emptyTabFilterRow');
        if (visibleCount === 0 && $('.kepanitiaan-data-row').length > 0) {
            $emptyRow.removeClass('d-none');
            if (searchVal !== '') {
                $('#emptyTabTitle').text('Tidak Ditemukan');
                $('#emptyTabDesc').text('Tidak ada kepanitiaan yang cocok dengan pencarian "' + searchVal + '".');
            } else if (filterType === 'aktif') {
                $('#emptyTabTitle').text('Tidak Ada Kepanitiaan Aktif');
                $('#emptyTabDesc').text('Belum ada kepanitiaan yang terdaftar pada tahun pelajaran yang sedang aktif.');
            } else if (filterType === 'arsip') {
                $('#emptyTabTitle').text('Belum Ada Arsip Kepanitiaan');
                $('#emptyTabDesc').text('Belum ada riwayat kepanitiaan dari periode tahun pelajaran terdahulu.');
            } else {
                $('#emptyTabTitle').text('Tidak Ada Data');
                $('#emptyTabDesc').text('Belum ada data kepanitiaan.');
            }
        } else {
            $emptyRow.addClass('d-none');
        }
    }

    // Event Tab Klik
    $('.kepanitiaan-custom-tabs .nav-link').on('click', function(e) {
        e.preventDefault();
        $('.kepanitiaan-custom-tabs .nav-link').removeClass('active');
        $(this).addClass('active');

        var filter = $(this).attr('data-filter');
        applyFilter(filter);
    });

    // Event Live Search
    $('#kepanitiaanSearchInput').on('keyup input', function() {
        applyFilter(currentFilter);
    });

    // Inisialisasi awal pada tab default (aktif)
    // Jika data aktif kosong tetapi ada data di arsip/semua, buka tab semua agar langsung terlihat!
    var countAktif = parseInt($('#badge-count-aktif').text().trim(), 10) || 0;
    var countSemua = parseInt($('#badge-count-semua').text().trim(), 10) || 0;

    if (countAktif === 0 && countSemua > 0) {
        $('#tab-btn-semua').trigger('click');
    } else {
        applyFilter('aktif');
    }
});
</script>
