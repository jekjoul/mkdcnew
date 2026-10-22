<?php include viewPath('includes/header'); ?>

<style>
    /* Styling Header & Nav Tabs Persentase */
    .persentase-card-header {
        background: linear-gradient(135deg, #1d4ed8 0%, #2563eb 100%) !important;
        border-top-left-radius: 12px !important;
        border-top-right-radius: 12px !important;
        padding: 16px 20px 0 20px !important;
        border-bottom: 2px solid rgba(255, 255, 255, 0.2) !important;
    }

    .persentase-card-header .nav-tabs,
    .persentase-tabs,
    .persentase-nav-tabs {
        border-bottom: none !important;
        gap: 8px !important;
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: flex-end !important;
    }

    .persentase-card-header .nav-tabs .nav-item,
    .persentase-tabs .nav-item,
    .persentase-nav-tabs .nav-item {
        display: inline-flex !important;
    }

    /* Base Styling Tab Button (Selalu 1 Baris Sejajar Horizontal) */
    .dashboard-main-body .card > .card-header .nav-tabs .nav-link,
    .persentase-card-header .nav-link,
    .persentase-tabs .nav-link,
    .persentase-nav-tabs .nav-link {
        display: inline-flex !important;
        flex-direction: row !important;
        align-items: center !important;
        justify-content: center !important;
        gap: 8px !important;
        padding: 10px 18px !important;
        border: none !important;
        border-radius: 8px 8px 0 0 !important;
        font-size: 13px !important;
        white-space: nowrap !important;
        line-height: 1.4 !important;
        transition: all 0.2s ease !important;
        cursor: pointer !important;
    }

    /* Inner Wrapper Tab */
    .dashboard-main-body .card > .card-header .nav-tabs .nav-link .tab-inner,
    .persentase-card-header .nav-link .tab-inner,
    .persentase-tabs .nav-link .tab-inner,
    .persentase-nav-tabs .nav-link .tab-inner {
        display: inline-flex !important;
        flex-direction: row !important;
        align-items: center !important;
        gap: 8px !important;
        white-space: nowrap !important;
    }

    /* Icon di Tab (Sejajar dan Vertikal Tengah) */
    .dashboard-main-body .card > .card-header .nav-tabs .nav-link iconify-icon,
    .persentase-card-header .nav-link iconify-icon,
    .persentase-tabs .nav-link iconify-icon,
    .persentase-nav-tabs .nav-link iconify-icon {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 18px !important;
        vertical-align: middle !important;
        flex-shrink: 0 !important;
        line-height: 1 !important;
    }

    /* Label Teks Tab */
    .dashboard-main-body .card > .card-header .nav-tabs .nav-link .text-tab-label,
    .persentase-card-header .nav-link .text-tab-label,
    .persentase-tabs .nav-link .text-tab-label,
    .persentase-nav-tabs .nav-link .text-tab-label {
        display: inline-block !important;
        white-space: nowrap !important;
        line-height: 1.2 !important;
    }

    /* Badge Counter */
    .dashboard-main-body .card > .card-header .nav-tabs .nav-link .badge,
    .persentase-card-header .nav-link .badge,
    .persentase-tabs .nav-link .badge,
    .persentase-nav-tabs .nav-link .badge {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        flex-shrink: 0 !important;
        border-radius: 4px !important;
        padding: 2px 8px !important;
    }

    /* ========================================================= */
    /* 1. TAB NON-AKTIF: LATAR SEMI-TRANSPARAN, FONT PUTIH       */
    /* ========================================================= */
    .dashboard-main-body .card > .card-header .nav-tabs .nav-link:not(.active),
    .persentase-card-header .nav-link:not(.active),
    .persentase-tabs .nav-link:not(.active),
    .persentase-nav-tabs .nav-link:not(.active) {
        background-color: rgba(255, 255, 255, 0.15) !important;
        color: #ffffff !important;
    }

    .dashboard-main-body .card > .card-header .nav-tabs .nav-link:not(.active):hover,
    .persentase-card-header .nav-link:not(.active):hover,
    .persentase-tabs .nav-link:not(.active):hover,
    .persentase-nav-tabs .nav-link:not(.active):hover {
        background-color: rgba(255, 255, 255, 0.25) !important;
        color: #ffffff !important;
    }

    /* Teks dan Span di Tab Non-Aktif (Semua Putih) */
    .dashboard-main-body .card > .card-header .nav-tabs .nav-link:not(.active) span,
    .dashboard-main-body .card > .card-header .nav-tabs .nav-link:not(.active) span:not(.badge),
    .dashboard-main-body .card > .card-header .nav-tabs .nav-link:not(.active) .text-tab-label,
    .persentase-card-header .nav-link:not(.active) span,
    .persentase-card-header .nav-link:not(.active) span:not(.badge),
    .persentase-card-header .nav-link:not(.active) .text-tab-label,
    .persentase-tabs .nav-link:not(.active) span,
    .persentase-tabs .nav-link:not(.active) span:not(.badge),
    .persentase-tabs .nav-link:not(.active) .text-tab-label,
    .persentase-nav-tabs .nav-link:not(.active) span,
    .persentase-nav-tabs .nav-link:not(.active) span:not(.badge),
    .persentase-nav-tabs .nav-link:not(.active) .text-tab-label {
        color: #ffffff !important;
        font-weight: 600 !important;
    }

    /* Icon di Tab Non-Aktif (Putih) */
    .dashboard-main-body .card > .card-header .nav-tabs .nav-link:not(.active) iconify-icon,
    .persentase-card-header .nav-link:not(.active) iconify-icon,
    .persentase-tabs .nav-link:not(.active) iconify-icon,
    .persentase-nav-tabs .nav-link:not(.active) iconify-icon {
        color: #ffffff !important;
    }

    /* Badge di Tab Non-Aktif (Putih Lembut) */
    .dashboard-main-body .card > .card-header .nav-tabs .nav-link:not(.active) .badge,
    .persentase-card-header .nav-link:not(.active) .badge,
    .persentase-tabs .nav-link:not(.active) .badge,
    .persentase-nav-tabs .nav-link:not(.active) .badge {
        background-color: rgba(255, 255, 255, 0.22) !important;
        color: #ffffff !important;
        border: 1px solid rgba(255, 255, 255, 0.35) !important;
        font-weight: 700 !important;
    }

    /* ========================================================= */
    /* 2. TAB AKTIF: LATAR PUTIH, FONT HITAM                     */
    /* (Wajib menimpa .card-header span:not(.badge) di header.php) */
    /* ========================================================= */
    .dashboard-main-body .card > .card-header .nav-tabs .nav-link.active,
    .dashboard-main-body .card > .card-header .persentase-tabs .nav-link.active,
    .dashboard-main-body .card > .card-header .persentase-nav-tabs .nav-link.active,
    .persentase-card-header .nav-link.active,
    .persentase-tabs .nav-link.active,
    .persentase-nav-tabs .nav-link.active {
        background-color: #ffffff !important;
        background: #ffffff !important;
        color: #000000 !important;
        box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.08) !important;
    }

    /* TEKS & SPAN TAB AKTIF: HITAM MUTLAK */
    .dashboard-main-body .card > .card-header .nav-tabs .nav-link.active span,
    .dashboard-main-body .card > .card-header .nav-tabs .nav-link.active span:not(.badge),
    .dashboard-main-body .card > .card-header .nav-tabs .nav-link.active .tab-inner,
    .dashboard-main-body .card > .card-header .nav-tabs .nav-link.active .text-tab-label,
    .dashboard-main-body .card > .card-header .nav-tabs .nav-link.active strong,
    .dashboard-main-body .card > .card-header .persentase-tabs .nav-link.active span,
    .dashboard-main-body .card > .card-header .persentase-tabs .nav-link.active span:not(.badge),
    .dashboard-main-body .card > .card-header .persentase-tabs .nav-link.active .tab-inner,
    .dashboard-main-body .card > .card-header .persentase-tabs .nav-link.active .text-tab-label,
    .dashboard-main-body .card > .card-header .persentase-nav-tabs .nav-link.active span,
    .dashboard-main-body .card > .card-header .persentase-nav-tabs .nav-link.active span:not(.badge),
    .dashboard-main-body .card > .card-header .persentase-nav-tabs .nav-link.active .tab-inner,
    .dashboard-main-body .card > .card-header .persentase-nav-tabs .nav-link.active .text-tab-label,
    .persentase-card-header .nav-link.active span,
    .persentase-card-header .nav-link.active span:not(.badge),
    .persentase-card-header .nav-link.active .tab-inner,
    .persentase-card-header .nav-link.active .text-tab-label,
    .persentase-tabs .nav-link.active span,
    .persentase-tabs .nav-link.active span:not(.badge),
    .persentase-tabs .nav-link.active .tab-inner,
    .persentase-tabs .nav-link.active .text-tab-label,
    .persentase-nav-tabs .nav-link.active span,
    .persentase-nav-tabs .nav-link.active span:not(.badge),
    .persentase-nav-tabs .nav-link.active .tab-inner,
    .persentase-nav-tabs .nav-link.active .text-tab-label {
        color: #000000 !important;
        font-weight: 700 !important;
    }

    /* Icon di Tab Aktif (Biru) */
    .dashboard-main-body .card > .card-header .nav-tabs .nav-link.active iconify-icon,
    .dashboard-main-body .card > .card-header .persentase-tabs .nav-link.active iconify-icon,
    .dashboard-main-body .card > .card-header .persentase-nav-tabs .nav-link.active iconify-icon,
    .persentase-card-header .nav-link.active iconify-icon,
    .persentase-tabs .nav-link.active iconify-icon,
    .persentase-nav-tabs .nav-link.active iconify-icon {
        color: #2563eb !important;
    }

    /* Badge di Tab Aktif (Biru Muda) */
    .dashboard-main-body .card > .card-header .nav-tabs .nav-link.active .badge,
    .dashboard-main-body .card > .card-header .persentase-tabs .nav-link.active .badge,
    .dashboard-main-body .card > .card-header .persentase-nav-tabs .nav-link.active .badge,
    .persentase-card-header .nav-link.active .badge,
    .persentase-tabs .nav-link.active .badge,
    .persentase-nav-tabs .nav-link.active .badge {
        background-color: #eff6ff !important;
        color: #2563eb !important;
        border: 1px solid #bfdbfe !important;
        font-weight: 700 !important;
    }

    .persentase-header-info {
        color: rgba(255, 255, 255, 0.9) !important;
        font-size: 13px !important;
    }
    .persentase-header-info strong {
        color: #ffffff !important;
    }

    /* Row styling berdasarkan status kelengkapan rapor PTS */
    .bordered-table tbody tr.row-status-lengkap > td,
    .bordered-table tbody tr.row-status-lengkap {
        background-color: #e8f5e9 !important; /* Hijau muda */
    }
    .bordered-table tbody tr.row-status-lengkap:hover > td,
    .bordered-table tbody tr.row-status-lengkap:hover {
        background-color: #d4edda !important;
    }

    .bordered-table tbody tr.row-status-proses > td,
    .bordered-table tbody tr.row-status-proses {
        background-color: #fff9c4 !important; /* Kuning muda */
    }
    .bordered-table tbody tr.row-status-proses:hover > td,
    .bordered-table tbody tr.row-status-proses:hover {
        background-color: #fff3cd !important;
    }

    .bordered-table tbody tr.row-status-belum > td,
    .bordered-table tbody tr.row-status-belum {
        background-color: #ffebee !important; /* Merah muda */
    }
    .bordered-table tbody tr.row-status-belum:hover > td,
    .bordered-table tbody tr.row-status-belum:hover {
        background-color: #f8d7da !important;
    }
</style>

<div class="dashboard-main-body">

    <!-- Header & Switcher Kelas -->
    <div class="card border-0 radius-12 shadow-xs mb-24">
        <div class="card-body p-20">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="w-48-px h-48-px radius-12 bg-primary-50 text-primary-600 d-flex align-items-center justify-content-center flex-shrink-0">
                        <iconify-icon icon="solar:chart-2-bold" class="text-2xl"></iconify-icon>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1 text-neutral-800">
                            Persentase Nilai Rapor Tengah Semester
                        </h5>
                        <p class="text-xs text-secondary-light mb-0">
                            Monitoring keterisian nilai Formatif, PTS/STS, dan Capaian Kompetensi kelas 
                            <span class="fw-bold text-primary-600"><?php echo html_escape($pembelajaran->nama_tingkat . ' - ' . $pembelajaran->nama_rombel); ?></span>
                            (<?php echo html_escape($pembelajaran->nama_lembaga_singkat ?: $pembelajaran->nama_lembaga); ?>)
                        </p>
                    </div>
                </div>

                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <?php if (count($daftar_wali) > 1): ?>
                        <div class="d-flex align-items-center gap-2">
                            <label class="text-xs fw-semibold text-secondary-light mb-0 d-none d-sm-inline">Pilih Kelas:</label>
                            <select class="form-select form-select-sm radius-8 text-sm" style="min-width: 200px;" onchange="window.location.href='<?php echo url('guru/persentase_rapor_pts/') ?>' + this.value;">
                                <?php foreach ($daftar_wali as $dw): ?>
                                    <option value="<?php echo $dw->id_pembelajaran; ?>" <?php echo ($dw->id_pembelajaran == $id_pembelajaran) ? 'selected' : ''; ?>>
                                        <?php echo html_escape($dw->nama_lembaga_singkat ?: $dw->nama_lembaga); ?> - <?php echo html_escape($dw->nama_tingkat . ' ' . $dw->nama_rombel); ?> (<?php echo (int)$dw->jumlah_siswa; ?> Siswa)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <a href="<?php echo url('guru/rapor_wali_kelas/' . $id_pembelajaran); ?>" class="btn btn-outline-primary btn-sm radius-8 px-14 py-8 d-inline-flex align-items-center gap-1 fw-semibold">
                        <iconify-icon icon="solar:diploma-verified-bold" class="text-base"></iconify-icon>
                        Input Rapor & Catatan Wali
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Ringkasan Statistik Progress Kelas -->
    <div class="row g-3 mb-24">
        <!-- 1. Overall Rata-rata Keterisian -->
        <div class="col-sm-6 col-xl-3">
            <div class="card p-20 radius-12 border-0 shadow-xs h-100 bg-white">
                <div class="d-flex align-items-center justify-content-between mb-12">
                    <span class="text-xs fw-semibold text-secondary-light">Rata-rata Keterisian Kelas</span>
                    <span class="w-36-px h-36-px radius-8 <?php echo ($summary['avg_persen_rombel'] >= 80) ? 'bg-success-50 text-success-600' : (($summary['avg_persen_rombel'] >= 50) ? 'bg-warning-50 text-warning-600' : 'bg-danger-50 text-danger-600'); ?> d-flex align-items-center justify-content-center">
                        <iconify-icon icon="solar:pie-chart-2-bold" class="text-lg"></iconify-icon>
                    </span>
                </div>
                <div class="d-flex align-items-baseline gap-2 mb-8">
                    <h3 class="fw-bold mb-0 text-neutral-800"><?php echo $summary['avg_persen_rombel']; ?>%</h3>
                    <span class="badge <?php echo ($summary['avg_persen_rombel'] >= 80) ? 'bg-success-50 text-success-600 border border-success-200' : (($summary['avg_persen_rombel'] >= 50) ? 'bg-warning-50 text-warning-600 border border-warning-200' : 'bg-danger-50 text-danger-600 border border-danger-200'); ?> radius-4 px-8 py-2 text-2xs fw-bold">
                        <?php echo ($summary['avg_persen_rombel'] >= 80) ? 'Baik' : (($summary['avg_persen_rombel'] >= 50) ? 'Sedang' : 'Perlu Perhatian'); ?>
                    </span>
                </div>
                <div class="progress w-100" style="height: 6px;">
                    <div class="progress-bar <?php echo ($summary['avg_persen_rombel'] >= 80) ? 'bg-success-600' : (($summary['avg_persen_rombel'] >= 50) ? 'bg-warning-600' : 'bg-danger-600'); ?>" role="progressbar" style="width: <?php echo min(100, $summary['avg_persen_rombel']); ?>%"></div>
                </div>
            </div>
        </div>

        <!-- 2. Status Mata Pelajaran -->
        <div class="col-sm-6 col-xl-3">
            <div class="card p-20 radius-12 border-0 shadow-xs h-100 bg-white">
                <div class="d-flex align-items-center justify-content-between mb-12">
                    <span class="text-xs fw-semibold text-secondary-light">Status Mata Pelajaran</span>
                    <span class="w-36-px h-36-px radius-8 bg-primary-50 text-primary-600 d-flex align-items-center justify-content-center">
                        <iconify-icon icon="solar:book-bookmark-minimalistic-bold" class="text-lg"></iconify-icon>
                    </span>
                </div>
                <div class="d-flex align-items-baseline gap-2 mb-8">
                    <h3 class="fw-bold mb-0 text-neutral-800"><?php echo $summary['mapel_lengkap_count']; ?> <span class="text-sm fw-normal text-secondary-light">/ <?php echo $summary['total_mapel']; ?> Mapel</span></h3>
                </div>
                <div class="d-flex align-items-center gap-2 text-2xs text-secondary-light flex-wrap">
                    <span class="badge bg-success-50 text-success-600 border radius-4 px-6 py-2">✓ <?php echo $summary['mapel_lengkap_count']; ?> Lengkap</span>
                    <span class="badge bg-warning-50 text-warning-600 border radius-4 px-6 py-2">⏳ <?php echo $summary['mapel_proses_count']; ?> Proses</span>
                    <span class="badge bg-danger-50 text-danger-600 border radius-4 px-6 py-2">✕ <?php echo $summary['mapel_belum_count']; ?> Belum</span>
                </div>
            </div>
        </div>

        <!-- 3. Rapor Siswa Siap Cetak -->
        <div class="col-sm-6 col-xl-3">
            <div class="card p-20 radius-12 border-0 shadow-xs h-100 bg-white">
                <div class="d-flex align-items-center justify-content-between mb-12">
                    <span class="text-xs fw-semibold text-secondary-light">Rapor Siap Cetak</span>
                    <span class="w-36-px h-36-px radius-8 bg-success-50 text-success-600 d-flex align-items-center justify-content-center">
                        <iconify-icon icon="solar:printer-bold" class="text-lg"></iconify-icon>
                    </span>
                </div>
                <div class="d-flex align-items-baseline gap-2 mb-8">
                    <h3 class="fw-bold mb-0 text-neutral-800"><?php echo $summary['siswa_siap_cetak_count']; ?> <span class="text-sm fw-normal text-secondary-light">/ <?php echo $summary['total_siswa']; ?> Siswa</span></h3>
                    <span class="badge bg-success-50 text-success-600 border border-success-200 radius-4 px-8 py-2 text-2xs fw-bold">
                        <?php echo $summary['persen_siap_cetak']; ?>%
                    </span>
                </div>
                <div class="progress w-100" style="height: 6px;">
                    <div class="progress-bar bg-success-600" role="progressbar" style="width: <?php echo min(100, $summary['persen_siap_cetak']); ?>%"></div>
                </div>
            </div>
        </div>

        <!-- 4. Catatan Wali Kelas -->
        <div class="col-sm-6 col-xl-3">
            <div class="card p-20 radius-12 border-0 shadow-xs h-100 bg-white">
                <div class="d-flex align-items-center justify-content-between mb-12">
                    <span class="text-xs fw-semibold text-secondary-light">Catatan & Absensi Wali</span>
                    <span class="w-36-px h-36-px radius-8 bg-info-50 text-info-600 d-flex align-items-center justify-content-center">
                        <iconify-icon icon="solar:pen-new-square-bold" class="text-lg"></iconify-icon>
                    </span>
                </div>
                <div class="d-flex align-items-baseline gap-2 mb-8">
                    <h3 class="fw-bold mb-0 text-neutral-800"><?php echo $summary['total_catatan_wali']; ?> <span class="text-sm fw-normal text-secondary-light">/ <?php echo $summary['total_siswa']; ?> Terisi</span></h3>
                    <span class="badge <?php echo ($summary['persen_catatan_wali'] == 100) ? 'bg-success-50 text-success-600' : 'bg-info-50 text-info-600'; ?> border radius-4 px-8 py-2 text-2xs fw-bold">
                        <?php echo $summary['persen_catatan_wali']; ?>%
                    </span>
                </div>
                <div class="progress w-100" style="height: 6px;">
                    <div class="progress-bar bg-info-600" role="progressbar" style="width: <?php echo min(100, $summary['persen_catatan_wali']); ?>%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Card Tabs Data -->
    <div class="card border-0 radius-12 shadow-xs">
        <div class="card-header persentase-card-header d-flex align-items-center justify-content-between flex-wrap gap-3">
            <ul class="nav nav-tabs persentase-tabs persentase-nav-tabs mb-0" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="tab-mapel-btn" data-bs-toggle="tab" data-bs-target="#tab-mapel-pane" type="button" role="tab">
                        <span class="tab-inner">
                            <iconify-icon icon="solar:book-bookmark-minimalistic-bold"></iconify-icon>
                            <span class="text-tab-label">Progress per Mata Pelajaran</span>
                            <span class="badge"><?php echo count($rekap_mapel); ?></span>
                        </span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-siswa-btn" data-bs-toggle="tab" data-bs-target="#tab-siswa-pane" type="button" role="tab">
                        <span class="tab-inner">
                            <iconify-icon icon="solar:users-group-two-rounded-bold"></iconify-icon>
                            <span class="text-tab-label">Rekap Kesiapan per Siswa</span>
                            <span class="badge"><?php echo count($rekap_siswa); ?></span>
                        </span>
                    </button>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2 mb-2 mb-md-0">
                <span class="persentase-header-info">Tahun Pelajaran: <strong><?php echo html_escape($pembelajaran->tahun_pelajaran . ' ' . $pembelajaran->semester); ?></strong></span>
            </div>
        </div>

        <div class="card-body p-20">
            <div class="tab-content">
                <!-- TAB 1: PROGRESS PER MATA PELAJARAN -->
                <div class="tab-pane fade show active" id="tab-mapel-pane" role="tabpanel">
                    <div class="alert alert-primary bg-primary-50 border-primary-200 text-primary-900 radius-8 p-12 mb-16 d-flex align-items-center gap-2 text-xs">
                        <iconify-icon icon="solar:info-circle-bold" class="text-lg flex-shrink-0 text-primary-600"></iconify-icon>
                        <span>
                            Kelengkapan Rapor Tengah Semester (PTS/STS) dihitung dari keterisian <strong>Nilai Formatif (Rata-rata)</strong>, <strong>Nilai STS / PTS</strong>, dan <strong>Capaian Kompetensi</strong>. Tombol WhatsApp disediakan untuk memudahkan wali kelas mengingatkan guru pengampu mapel.
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table bordered-table align-middle w-100" id="tableProgressMapel">
                            <thead>
                                <tr>
                                    <th style="width: 40px;" class="text-center">No</th>
                                    <th style="width: 140px;">Mapel</th>
                                    <th>Guru Pengampu</th>
                                    <th class="text-center" style="width: 110px;">Formatif</th>
                                    <th class="text-center" style="width: 110px;">STS / PTS</th>
                                    <th class="text-center" style="width: 110px;">Capaian</th>
                                    <th class="text-center" style="width: 140px;">Kelengkapan</th>
                                    <th class="text-center" style="width: 100px;">Status</th>
                                    <th class="text-center" style="width: 130px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($rekap_mapel)): ?>
                                    <?php foreach ($rekap_mapel as $idx => $m): ?>
                                        <?php
                                        $row_class = 'row-status-belum';
                                        if ($m->status === 'Lengkap') {
                                            $row_class = 'row-status-lengkap';
                                        } elseif ($m->status === 'Proses') {
                                            $row_class = 'row-status-proses';
                                        }
                                        ?>
                                        <tr class="<?php echo $row_class; ?>">
                                            <td class="text-center fw-semibold text-secondary-light"><?php echo $idx + 1; ?></td>
                                            <td>
                                                <?php $display_mapel = !empty($m->mapel_singkat) ? $m->mapel_singkat : $m->nama_mapel; ?>
                                                <div class="fw-bold text-neutral-800 text-sm" title="<?php echo html_escape($m->nama_mapel); ?>" data-bs-toggle="tooltip">
                                                    <?php echo html_escape($display_mapel); ?>
                                                </div>
                                                <span class="badge bg-neutral-100 text-neutral-600 radius-4 text-2xs"><?php echo $m->total_siswa; ?> Murid</span>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="w-32-px h-32-px radius-50 bg-primary-100 text-primary-700 fw-bold d-flex align-items-center justify-content-center flex-shrink-0 text-xs">
                                                        <?php echo strtoupper(substr($m->nama_guru, 0, 1)); ?>
                                                    </div>
                                                    <div>
                                                        <span class="fw-semibold text-neutral-800 text-xs d-block"><?php echo html_escape($m->nama_guru); ?></span>
                                                        <?php if (!empty($m->telepon)): ?>
                                                            <span class="text-2xs text-secondary-light"><?php echo html_escape($m->telepon); ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <!-- Formatif -->
                                            <td class="text-center">
                                                <span class="fw-bold text-xs <?php echo ($m->terisi_formatif == $m->total_siswa && $m->total_siswa > 0) ? 'text-success-600' : 'text-neutral-700'; ?>">
                                                    <?php echo $m->terisi_formatif; ?> / <?php echo $m->total_siswa; ?>
                                                </span>
                                                <div class="progress w-100 mt-1" style="height: 4px;">
                                                    <div class="progress-bar bg-primary-600" style="width: <?php echo min(100, $m->persen_formatif); ?>%"></div>
                                                </div>
                                                <span class="text-2xs text-secondary-light"><?php echo $m->persen_formatif; ?>%</span>
                                            </td>
                                            <!-- STS / PTS -->
                                            <td class="text-center">
                                                <span class="fw-bold text-xs <?php echo ($m->terisi_psts == $m->total_siswa && $m->total_siswa > 0) ? 'text-success-600' : 'text-neutral-700'; ?>">
                                                    <?php echo $m->terisi_psts; ?> / <?php echo $m->total_siswa; ?>
                                                </span>
                                                <div class="progress w-100 mt-1" style="height: 4px;">
                                                    <div class="progress-bar bg-warning-600" style="width: <?php echo min(100, $m->persen_psts); ?>%"></div>
                                                </div>
                                                <span class="text-2xs text-secondary-light"><?php echo $m->persen_psts; ?>%</span>
                                            </td>
                                            <!-- Capaian -->
                                            <td class="text-center">
                                                <span class="fw-bold text-xs <?php echo ($m->terisi_capaian == $m->total_siswa && $m->total_siswa > 0) ? 'text-success-600' : 'text-neutral-700'; ?>">
                                                    <?php echo $m->terisi_capaian; ?> / <?php echo $m->total_siswa; ?>
                                                </span>
                                                <div class="progress w-100 mt-1" style="height: 4px;">
                                                    <div class="progress-bar bg-info-600" style="width: <?php echo min(100, $m->persen_capaian); ?>%"></div>
                                                </div>
                                                <span class="text-2xs text-secondary-light"><?php echo $m->persen_capaian; ?>%</span>
                                            </td>
                                            <!-- Kelengkapan Rapor -->
                                            <td class="text-center">
                                                <span class="fw-bold text-sm <?php echo ($m->persen_lengkap == 100) ? 'text-success-600' : (($m->persen_lengkap > 0) ? 'text-warning-700' : 'text-danger-600'); ?>">
                                                    <?php echo $m->persen_lengkap; ?>%
                                                </span>
                                                <span class="text-2xs text-secondary-light d-block">(<?php echo $m->terisi_lengkap; ?> Murid Lengkap)</span>
                                                <div class="progress w-100 mt-1" style="height: 5px;">
                                                    <div class="progress-bar <?php echo ($m->persen_lengkap == 100) ? 'bg-success-600' : (($m->persen_lengkap > 0) ? 'bg-warning-600' : 'bg-danger-600'); ?>" style="width: <?php echo min(100, $m->persen_lengkap); ?>%"></div>
                                                </div>
                                            </td>
                                            <!-- Status -->
                                            <td class="text-center">
                                                <?php if ($m->status === 'Lengkap'): ?>
                                                    <span class="badge bg-success-50 text-success-600 border border-success-200 px-8 py-4 radius-4 text-2xs fw-bold">
                                                        <iconify-icon icon="solar:check-circle-bold" class="me-1"></iconify-icon> Lengkap
                                                    </span>
                                                <?php elseif ($m->status === 'Proses'): ?>
                                                    <span class="badge bg-warning-50 text-warning-700 border border-warning-200 px-8 py-4 radius-4 text-2xs fw-bold">
                                                        <iconify-icon icon="solar:clock-circle-bold" class="me-1"></iconify-icon> Proses
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger-50 text-danger-600 border border-danger-200 px-8 py-4 radius-4 text-2xs fw-bold">
                                                        <iconify-icon icon="solar:close-circle-bold" class="me-1"></iconify-icon> Belum
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <!-- Aksi -->
                                            <td class="text-center">
                                                <?php if (!empty($m->wa_link) && $m->status !== 'Lengkap'): ?>
                                                    <a href="<?php echo $m->wa_link; ?>" target="_blank" class="btn btn-xs btn-success text-white radius-8 px-10 py-6 d-inline-flex align-items-center gap-1 shadow-xs" title="Kirim Pengingat WhatsApp ke Guru">
                                                        <iconify-icon icon="logos:whatsapp-icon" class="text-sm"></iconify-icon> Ingatkan
                                                    </a>
                                                <?php elseif ($m->status === 'Lengkap'): ?>
                                                    <span class="text-success-600 text-xs fw-semibold d-inline-flex align-items-center gap-1">
                                                        <iconify-icon icon="solar:verified-check-bold" class="text-sm"></iconify-icon> Tuntas
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-neutral-400 text-2xs italic">No WA belum ada</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 2: REKAP KESIAPAN PER SISWA -->
                <div class="tab-pane fade" id="tab-siswa-pane" role="tabpanel">
                    <div class="alert alert-info bg-info-50 border-info-200 text-info-900 radius-8 p-12 mb-16 d-flex align-items-center gap-2 text-xs">
                        <iconify-icon icon="solar:info-circle-bold" class="text-lg flex-shrink-0 text-info-600"></iconify-icon>
                        <span>
                            Siswa dinyatakan <strong>Siap Cetak Rapor</strong> jika seluruh mata pelajaran terdaftar telah terisi lengkap dan Catatan Wali Kelas telah diisi.
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table bordered-table align-middle w-100" id="tableProgressSiswa">
                            <thead>
                                <tr>
                                    <th style="width: 40px;" class="text-center">No</th>
                                    <th>Nama Siswa</th>
                                    <th>NISN / NIPD</th>
                                    <th class="text-center" style="width: 140px;">Mapel Lengkap</th>
                                    <th class="text-center" style="width: 130px;">Catatan Wali</th>
                                    <th class="text-center" style="width: 120px;">Ketidakhadiran</th>
                                    <th class="text-center" style="width: 130px;">Status Rapor</th>
                                    <th class="text-center" style="width: 110px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($rekap_siswa)): ?>
                                    <?php foreach ($rekap_siswa as $idx => $s): ?>
                                        <?php
                                        if ($s->is_siap_cetak) {
                                            $row_class_siswa = 'row-status-lengkap';
                                        } elseif ($s->mapel_lengkap_count > 0 || $s->has_catatan_wali) {
                                            $row_class_siswa = 'row-status-proses';
                                        } else {
                                            $row_class_siswa = 'row-status-belum';
                                        }
                                        ?>
                                        <tr class="<?php echo $row_class_siswa; ?>">
                                            <td class="text-center fw-semibold text-secondary-light"><?php echo $idx + 1; ?></td>
                                            <td>
                                                <span class="fw-bold text-neutral-800 text-sm d-block"><?php echo html_escape($s->nama_siswa); ?></span>
                                                <span class="text-2xs text-secondary-light">JK: <?php echo html_escape($s->jenis_kelamin ?: '-'); ?></span>
                                            </td>
                                            <td>
                                                <span class="text-xs text-neutral-700 d-block">NISN: <?php echo html_escape($s->nisn ?: '-'); ?></span>
                                                <span class="text-2xs text-secondary-light">NIPD: <?php echo html_escape($s->nipd ?: '-'); ?></span>
                                            </td>
                                            <td class="text-center">
                                                <span class="fw-bold text-sm <?php echo ($s->mapel_lengkap_count == $s->total_mapel && $s->total_mapel > 0) ? 'text-success-600' : 'text-warning-700'; ?>">
                                                    <?php echo $s->mapel_lengkap_count; ?> / <?php echo $s->total_mapel; ?> Mapel
                                                </span>
                                                <div class="progress w-100 mt-1" style="height: 5px;">
                                                    <div class="progress-bar <?php echo ($s->persen_siswa == 100) ? 'bg-success-600' : 'bg-warning-600'; ?>" style="width: <?php echo min(100, $s->persen_siswa); ?>%"></div>
                                                </div>
                                                <span class="text-2xs text-secondary-light"><?php echo $s->persen_siswa; ?>%</span>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($s->has_catatan_wali): ?>
                                                    <span class="badge bg-success-50 text-success-600 border border-success-200 px-8 py-4 radius-4 text-2xs fw-bold" title="<?php echo html_escape($s->catatan_wali); ?>">
                                                        <iconify-icon icon="solar:check-circle-bold" class="me-1"></iconify-icon> Terisi
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning-50 text-warning-700 border border-warning-200 px-8 py-4 radius-4 text-2xs fw-bold">
                                                        <iconify-icon icon="solar:clock-circle-bold" class="me-1"></iconify-icon> Belum Diisi
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center text-xs">
                                                <span class="badge bg-neutral-100 text-neutral-700 px-6 py-2 radius-4 text-2xs">S: <?php echo $s->sakit; ?> | I: <?php echo $s->izin; ?> | A: <?php echo $s->alpa; ?></span>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($s->is_siap_cetak): ?>
                                                    <span class="badge bg-success-50 text-success-600 border border-success-200 px-8 py-4 radius-4 text-2xs fw-bold">
                                                        <iconify-icon icon="solar:check-circle-bold" class="me-1"></iconify-icon> Siap Cetak
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger-50 text-danger-600 border border-danger-200 px-8 py-4 radius-4 text-2xs fw-bold">
                                                        <iconify-icon icon="solar:danger-triangle-bold" class="me-1"></iconify-icon> Belum Lengkap
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <a href="<?php echo url('guru/cetak_rapor_pts/' . $id_pembelajaran . '/' . $s->id_siswa); ?>" target="_blank" class="btn btn-xs btn-outline-primary radius-8 px-10 py-6 d-inline-flex align-items-center gap-1 shadow-xs" title="Cetak Rapor PTS Siswa">
                                                    <iconify-icon icon="solar:printer-bold" class="text-sm"></iconify-icon> Cetak
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<?php include viewPath('includes/footer'); ?>

<script>
$(document).ready(function() {
    // Dynamic tab styling synchronizer
    function syncTabVisual() {
        var $btnMapel = $('#tab-mapel-btn');
        var $btnSiswa = $('#tab-siswa-btn');

        [$btnMapel, $btnSiswa].forEach(function($btn) {
            if (!$btn || $btn.length === 0) return;
            var isAct = $btn.hasClass('active');
            var $inner = $btn.find('.tab-inner');
            var $label = $btn.find('.text-tab-label');
            var $icon  = $btn.find('iconify-icon');
            var $badge = $btn.find('.badge');

            $btn.css({
                'display': 'inline-flex',
                'flex-direction': 'row',
                'align-items': 'center',
                'gap': '8px'
            });

            $inner.css({
                'display': 'inline-flex',
                'flex-direction': 'row',
                'align-items': 'center',
                'gap': '8px',
                'white-space': 'nowrap'
            });

            if (isAct) {
                $btn[0].style.setProperty('background-color', '#ffffff', 'important');
                if ($label.length) $label[0].style.setProperty('color', '#000000', 'important');
                if ($icon.length)  $icon[0].style.setProperty('color', '#2563eb', 'important');
                if ($badge.length) {
                    $badge[0].style.setProperty('background-color', '#eff6ff', 'important');
                    $badge[0].style.setProperty('color', '#2563eb', 'important');
                }
            } else {
                $btn[0].style.setProperty('background-color', 'rgba(255, 255, 255, 0.12)', 'important');
                if ($label.length) $label[0].style.setProperty('color', '#ffffff', 'important');
                if ($icon.length)  $icon[0].style.setProperty('color', '#ffffff', 'important');
                if ($badge.length) {
                    $badge[0].style.setProperty('background-color', 'rgba(255, 255, 255, 0.22)', 'important');
                    $badge[0].style.setProperty('color', '#ffffff', 'important');
                }
            }
        });
    }

    $('button[data-bs-toggle="tab"], .persentase-tabs .nav-link').on('shown.bs.tab', function () {
        syncTabVisual();
    });
    document.querySelectorAll('.persentase-tabs [data-bs-toggle="tab"]').forEach(function(el) {
        el.addEventListener('shown.bs.tab', syncTabVisual);
        el.addEventListener('click', function() {
            setTimeout(syncTabVisual, 50);
        });
    });
    syncTabVisual();

    if ($('#tableProgressMapel').length > 0) {
        $('#tableProgressMapel').DataTable({
            pageLength: 25,
            order: [[0, 'asc']],
            language: {
                search: "🔍 Cari Mapel / Guru:",
                lengthMenu: "Tampilkan _MENU_ data",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ mapel",
                zeroRecords: "Tidak ada data mata pelajaran",
                emptyTable: "Tidak ada data mata pelajaran"
            }
        });
    }

    if ($('#tableProgressSiswa').length > 0) {
        $('#tableProgressSiswa').DataTable({
            pageLength: 25,
            order: [[1, 'asc']],
            language: {
                search: "🔍 Cari Siswa / NISN:",
                lengthMenu: "Tampilkan _MENU_ data",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ siswa",
                zeroRecords: "Tidak ada data siswa",
                emptyTable: "Tidak ada data siswa"
            }
        });
    }
});
</script>
