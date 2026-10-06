<?php include viewPath('includes/header'); ?>

<?php
$prev_date = date('Y-m-d', strtotime('-1 day', strtotime($tanggal)));
$next_date = date('Y-m-d', strtotime('+1 day', strtotime($tanggal)));
$today     = date('Y-m-d');

$rate_literasi = (float)($tarif['rate_literasi_default'] ?? 7000);
$rate_piket    = (float)($tarif['rate_piket_default'] ?? 7000);

// Hitung statistik ringkasan
$count_ptk       = count($kehadiran_ptk);
$count_fp_scan   = 0;
$count_transport = 0;
$count_piket     = 0;
$count_literasi  = 0;

foreach ($kehadiran_ptk as $p) {
    if (!empty($p->has_fingerprint)) $count_fp_scan++;
    if (!empty($p->hadir_transport)) $count_transport++;
    if (!empty($p->hadir_piket)) $count_piket++;
    if (!empty($p->hadir_literasi)) $count_literasi++;
}
?>

<div class="dashboard-main-body">
    <!-- Breadcrumb & Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0">Transport, Piket & Literasi</h6>
            <span class="text-secondary-light text-sm">Ceklis Harian Kehadiran Transport Fingerprint, Petugas Piket, & Literasi PTK</span>
        </div>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="<?php echo url('penggajian') ?>" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:wallet-money-bold" class="icon text-lg"></iconify-icon>
                    Penggajian
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium text-secondary-light">Transport, Piket & Literasi</li>
        </ul>
    </div>

    <?php if ($this->session->flashdata('alert')): ?>
        <div class="alert alert-<?php echo $this->session->flashdata('alert_type') ?: 'info'; ?> alert-dismissible fade show" role="alert">
            <?php echo $this->session->flashdata('alert'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Filter Tanggal & Navigasi Cepat -->
    <div class="card border mb-24 bg-neutral-100">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <form action="<?php echo url('penggajian/transport_piket_literasi'); ?>" method="GET" class="d-flex flex-wrap align-items-center gap-2 m-0">
                    <label class="fw-bold text-dark mb-0 d-flex align-items-center gap-2 me-1">
                        <iconify-icon icon="solar:calendar-bold" class="text-primary-600 text-xl"></iconify-icon>
                        Pilih Tanggal:
                    </label>

                    <div class="btn-group btn-group-sm">
                        <a href="<?php echo url('penggajian/transport_piket_literasi?tanggal=' . $prev_date); ?>" class="btn btn-outline-secondary" title="Hari Sebelumnya">
                            <iconify-icon icon="solar:alt-arrow-left-linear"></iconify-icon>
                        </a>
                        <input type="date" name="tanggal" class="form-control form-control-sm text-center fw-bold" style="width: 145px; border-radius: 0;" value="<?php echo $tanggal; ?>" onchange="this.form.submit()">
                        <a href="<?php echo url('penggajian/transport_piket_literasi?tanggal=' . $next_date); ?>" class="btn btn-outline-secondary" title="Hari Berikutnya">
                            <iconify-icon icon="solar:alt-arrow-right-linear"></iconify-icon>
                        </a>
                    </div>

                    <?php if ($tanggal !== $today): ?>
                        <a href="<?php echo url('penggajian/transport_piket_literasi?tanggal=' . $today); ?>" class="btn btn-sm btn-outline-primary radius-4">
                            Hari Ini
                        </a>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-sm btn-primary-600 radius-4 px-16">
                        Tampilkan
                    </button>

                    <span class="badge bg-primary-100 text-primary-600 fs-13 px-12 py-6 radius-4 ms-1">
                        Hari: <strong><?php echo $hari; ?></strong> (<?php echo date('d M Y', strtotime($tanggal)); ?>)
                    </span>
                </form>

                <!-- Tombol Cepat Aksi Massal -->
                <div class="d-flex flex-wrap gap-2">
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-warning dropdown-toggle radius-4 d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown">
                            <iconify-icon icon="solar:shield-user-bold"></iconify-icon> Aksi Piket
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item text-xs" href="javascript:void(0)" onclick="setAllPiket(true)"><iconify-icon icon="solar:check-circle-bold" class="text-success me-1"></iconify-icon> Centang Semua Piket</a></li>
                            <li><a class="dropdown-item text-xs" href="javascript:void(0)" onclick="setAllPiket(false)"><iconify-icon icon="solar:close-circle-bold" class="text-danger me-1"></iconify-icon> Hapus Semua Piket</a></li>
                        </ul>
                    </div>

                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-info dropdown-toggle radius-4 d-flex align-items-center gap-1" type="button" data-bs-toggle="dropdown">
                            <iconify-icon icon="solar:notebook-bold"></iconify-icon> Aksi Literasi
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li><a class="dropdown-item text-xs" href="javascript:void(0)" onclick="setAllLiterasi(true)"><iconify-icon icon="solar:check-circle-bold" class="text-success me-1"></iconify-icon> Centang Semua Literasi</a></li>
                            <li><a class="dropdown-item text-xs" href="javascript:void(0)" onclick="setAllLiterasi(false)"><iconify-icon icon="solar:close-circle-bold" class="text-danger me-1"></iconify-icon> Hapus Semua Literasi</a></li>
                        </ul>
                    </div>

                    <button type="button" class="btn btn-sm btn-outline-success radius-4 d-flex align-items-center gap-1" onclick="resetTransportByFingerprint()" title="Sinkronkan Transport otomatis berdasarkan rekaman scan fingerprint">
                        <iconify-icon icon="solar:fingerprint-bold"></iconify-icon> Sinkron Transport Scan
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Ringkasan Statistik Ceklis -->
    <div class="row row-cols-xxl-4 row-cols-md-2 row-cols-1 g-3 mb-24">
        <div class="col">
            <div class="card border p-16 h-100 shadow-none bg-white">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-secondary-light text-xs fw-semibold text-uppercase d-block mb-1">Total Guru & TAS</span>
                        <h5 class="fw-bold mb-0 text-dark"><?php echo $count_ptk; ?> <span class="fs-13 fw-normal text-muted">Orang</span></h5>
                    </div>
                    <div class="w-44-px h-44-px rounded-circle bg-neutral-100 text-dark d-flex align-items-center justify-content-center fs-4">
                        <iconify-icon icon="solar:users-group-two-rounded-bold"></iconify-icon>
                    </div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card border p-16 h-100 shadow-none bg-white">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-secondary-light text-xs fw-semibold text-uppercase d-block mb-1">Transport (Scan: <?php echo $count_fp_scan; ?>)</span>
                        <h5 class="fw-bold mb-0 text-success-600" id="stat-transport"><?php echo $count_transport; ?> <span class="fs-13 fw-normal text-muted">Orang</span></h5>
                    </div>
                    <div class="w-44-px h-44-px rounded-circle bg-success-50 text-success-600 d-flex align-items-center justify-content-center fs-4">
                        <iconify-icon icon="solar:bus-bold"></iconify-icon>
                    </div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card border p-16 h-100 shadow-none bg-white">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-secondary-light text-xs fw-semibold text-uppercase d-block mb-1">Petugas Piket (Rp <?php echo number_format($rate_piket, 0, ',', '.'); ?>)</span>
                        <h5 class="fw-bold mb-0 text-warning-600" id="stat-piket"><?php echo $count_piket; ?> <span class="fs-13 fw-normal text-muted">Petugas</span></h5>
                    </div>
                    <div class="w-44-px h-44-px rounded-circle bg-warning-50 text-warning-600 d-flex align-items-center justify-content-center fs-4">
                        <iconify-icon icon="solar:shield-user-bold"></iconify-icon>
                    </div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card border p-16 h-100 shadow-none bg-white">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <span class="text-secondary-light text-xs fw-semibold text-uppercase d-block mb-1">Petugas Literasi (Rp <?php echo number_format($rate_literasi, 0, ',', '.'); ?>)</span>
                        <h5 class="fw-bold mb-0 text-info-600" id="stat-literasi"><?php echo $count_literasi; ?> <span class="fs-13 fw-normal text-muted">Petugas</span></h5>
                    </div>
                    <div class="w-44-px h-44-px rounded-circle bg-info-50 text-info-600 d-flex align-items-center justify-content-center fs-4">
                        <iconify-icon icon="solar:notebook-bold"></iconify-icon>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Ceklis Kehadiran Transport, Piket & Literasi -->
    <div class="card basic-data-table border">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3 bg-neutral-100 py-16 px-24">
            <div>
                <h6 class="text-dark mb-0 fw-bold">Daftar Ceklis Harian Transport, Piket & Literasi</h6>
                <span class="text-xs text-muted">Hari <?php echo $hari; ?>, <?php echo date('d-m-Y', strtotime($tanggal)); ?> — Honor transport, piket, dan literasi akan terakumulasi otomatis ke slip gaji bulanan.</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="submit" form="formCeklisTransport" class="btn btn-primary-600 px-20 py-8 radius-6 d-flex align-items-center gap-2 shadow-xs fw-semibold">
                    <iconify-icon icon="solar:diskette-bold" class="fs-18"></iconify-icon>
                    Simpan Ceklis
                </button>
            </div>
        </div>

        <div class="card-body p-0">
            <form id="formCeklisTransport" action="<?php echo url('penggajian/transport_piket_literasi_simpan'); ?>" method="POST">
                <input type="hidden" name="tanggal" value="<?php echo $tanggal; ?>">

                <div class="table-responsive">
                    <table class="table bordered-table align-middle mb-0" id="tabelTransportPiket">
                        <thead class="bg-neutral-200">
                            <tr>
                                <th width="45" class="text-center">No</th>
                                <th style="min-width: 220px;">Nama Guru / Pegawai (PTK)</th>
                                <th width="110" class="text-center">Penugasan</th>
                                <th style="min-width: 240px;">Status Fingerprint Hari Ini</th>
                                <th width="160" class="text-center bg-success-50">
                                    <div class="d-flex flex-column align-items-center">
                                        <span class="fw-bold text-success-800">Transport</span>
                                        <small class="text-2xs text-muted">Otomatis / Manual</small>
                                    </div>
                                </th>
                                <th width="160" class="text-center bg-warning-50">
                                    <div class="d-flex flex-column align-items-center">
                                        <span class="fw-bold text-warning-900">Piket</span>
                                        <small class="text-2xs text-warning-700">Rp <?php echo number_format($rate_piket, 0, ',', '.'); ?></small>
                                    </div>
                                </th>
                                <th width="160" class="text-center bg-info-50">
                                    <div class="d-flex flex-column align-items-center">
                                        <span class="fw-bold text-info-900">Literasi</span>
                                        <small class="text-2xs text-info-700">Rp <?php echo number_format($rate_literasi, 0, ',', '.'); ?></small>
                                    </div>
                                </th>
                                <th style="min-width: 200px;">Catatan Tambahan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($kehadiran_ptk)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-32 text-secondary-light">
                                        Tidak ada data PTK aktif yang ditemukan.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; foreach ($kehadiran_ptk as $idx => $p): ?>
                                    <tr class="<?php echo !empty($p->is_saved) ? '' : 'bg-warning-50-subtle'; ?>">
                                        <td class="text-center fw-medium text-secondary-light"><?php echo $no++; ?></td>
                                        <td>
                                            <input type="hidden" name="kehadiran[<?php echo $idx; ?>][id_ptk]" value="<?php echo $p->id_ptk; ?>">
                                            <strong class="text-dark d-block"><?php echo html_escape($p->nama_ptk); ?></strong>
                                            <div class="text-xs text-muted">
                                                NIY: <span class="fw-medium"><?php echo html_escape($p->niy ?: '-'); ?></span>
                                                <?php if (!empty($p->is_saved)): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle ms-1" style="font-size: 10px;">Tersimpan</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-<?php echo ($p->penugasan === 'TAS') ? 'warning' : 'primary'; ?>-100 text-<?php echo ($p->penugasan === 'TAS') ? 'warning-800' : 'primary-700'; ?> px-8 py-4 radius-4 fw-semibold text-xs">
                                                <?php echo html_escape($p->penugasan); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($p->has_fingerprint && $p->info_fingerprint): ?>
                                                <div class="d-flex flex-column gap-1">
                                                    <div class="d-flex align-items-center gap-2">
                                                        <span class="badge bg-success-100 text-success-700 px-8 py-4 radius-4 fw-semibold d-inline-flex align-items-center gap-1">
                                                            <iconify-icon icon="solar:check-circle-bold"></iconify-icon>
                                                            Scan Hadir (<?php echo $p->info_fingerprint['total_tap']; ?>x)
                                                        </span>
                                                    </div>
                                                    <span class="text-xs text-secondary-light">
                                                        Masuk: <strong><?php echo $p->info_fingerprint['jam_masuk']; ?></strong> | Keluar: <strong><?php echo $p->info_fingerprint['jam_keluar']; ?></strong>
                                                    </span>
                                                </div>
                                            <?php else: ?>
                                                <span class="badge bg-neutral-200 text-secondary-light px-8 py-4 radius-4 d-inline-flex align-items-center gap-1">
                                                    <iconify-icon icon="solar:close-circle-bold"></iconify-icon>
                                                    Tidak Ada Rekaman Scan
                                                </span>
                                            <?php endif; ?>
                                        </td>

                                        <!-- CHECKBOX TRANSPORT -->
                                        <td class="text-center bg-success-50">
                                            <div class="form-check d-inline-flex align-items-center m-0">
                                                <input class="form-check-input transport-check cursor-pointer" 
                                                       type="checkbox" 
                                                       name="kehadiran[<?php echo $idx; ?>][hadir_transport]" 
                                                       value="1" 
                                                       id="tr_<?php echo $idx; ?>" 
                                                       data-fp="<?php echo $p->has_fingerprint ? '1' : '0'; ?>"
                                                       <?php echo ($p->hadir_transport == 1) ? 'checked' : ''; ?>
                                                       onchange="recalculateStats()">
                                                <label class="form-check-label fw-semibold text-xs ms-2 cursor-pointer" for="tr_<?php echo $idx; ?>">
                                                    Transport
                                                </label>
                                            </div>
                                        </td>

                                        <!-- CHECKBOX PIKET -->
                                        <td class="text-center bg-warning-50">
                                            <div class="form-check d-inline-flex align-items-center m-0">
                                                <input class="form-check-input piket-check cursor-pointer" 
                                                       type="checkbox" 
                                                       name="kehadiran[<?php echo $idx; ?>][hadir_piket]" 
                                                       value="1" 
                                                       id="piket_<?php echo $idx; ?>" 
                                                       <?php echo (!empty($p->hadir_piket) && $p->hadir_piket == 1) ? 'checked' : ''; ?>
                                                       onchange="recalculateStats()">
                                                <label class="form-check-label fw-semibold text-xs ms-2 cursor-pointer text-warning-900" for="piket_<?php echo $idx; ?>">
                                                    Piket
                                                </label>
                                            </div>
                                        </td>

                                        <!-- CHECKBOX LITERASI -->
                                        <td class="text-center bg-info-50">
                                            <div class="form-check d-inline-flex align-items-center m-0">
                                                <input class="form-check-input literasi-check cursor-pointer" 
                                                       type="checkbox" 
                                                       name="kehadiran[<?php echo $idx; ?>][hadir_literasi]" 
                                                       value="1" 
                                                       id="lit_<?php echo $idx; ?>" 
                                                       <?php echo ($p->hadir_literasi == 1) ? 'checked' : ''; ?>
                                                       onchange="recalculateStats()">
                                                <label class="form-check-label fw-semibold text-xs ms-2 cursor-pointer text-info-900" for="lit_<?php echo $idx; ?>">
                                                    Literasi
                                                </label>
                                            </div>
                                        </td>

                                        <!-- CATATAN -->
                                        <td>
                                            <input type="text" 
                                                   name="kehadiran[<?php echo $idx; ?>][catatan]" 
                                                   class="form-control form-control-sm" 
                                                   placeholder="Catatan opsional (misal: dinas luar, piket pagi, dll)" 
                                                   value="<?php echo html_escape($p->catatan); ?>">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="d-flex flex-wrap align-items-center justify-content-between p-20 bg-neutral-100 border-top gap-3">
                    <div class="d-flex align-items-center gap-2 text-secondary-light text-xs">
                        <iconify-icon icon="solar:info-circle-bold" class="fs-18 text-primary-600 flex-shrink-0"></iconify-icon>
                        <span>
                            Ceklis ini akan langsung mempengaruhi komponen penggajian <strong>Uang Transport</strong>, <strong>Honor Piket</strong>, dan <strong>Honor Literasi</strong> pada periode penggajian berjalan.
                        </span>
                    </div>
                    <button type="submit" class="btn btn-primary-600 px-24 py-10 radius-8 d-flex align-items-center gap-2 shadow-sm fw-semibold">
                        <iconify-icon icon="solar:diskette-bold" class="text-lg"></iconify-icon>
                        Simpan Ceklis Transport, Piket & Literasi
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.cursor-pointer {
    cursor: pointer;
}
.text-2xs {
    font-size: 11px;
}
.bordered-table th, .bordered-table td {
    vertical-align: middle;
}
</style>

<script>
function setAllPiket(checked) {
    document.querySelectorAll('.piket-check').forEach(function(chk) {
        chk.checked = checked;
    });
    recalculateStats();
}

function setAllLiterasi(checked) {
    document.querySelectorAll('.literasi-check').forEach(function(chk) {
        chk.checked = checked;
    });
    recalculateStats();
}

function resetTransportByFingerprint() {
    document.querySelectorAll('.transport-check').forEach(function(chk) {
        var hasFp = chk.getAttribute('data-fp') === '1';
        chk.checked = hasFp;
    });
    recalculateStats();
}

function recalculateStats() {
    var trCount = 0;
    var piketCount = 0;
    var litCount = 0;

    document.querySelectorAll('.transport-check').forEach(function(chk) {
        if (chk.checked) trCount++;
    });
    document.querySelectorAll('.piket-check').forEach(function(chk) {
        if (chk.checked) piketCount++;
    });
    document.querySelectorAll('.literasi-check').forEach(function(chk) {
        if (chk.checked) litCount++;
    });

    var statTr = document.getElementById('stat-transport');
    var statPk = document.getElementById('stat-piket');
    var statLt = document.getElementById('stat-literasi');

    if (statTr) statTr.innerHTML = trCount + ' <span class="fs-13 fw-normal text-muted">Orang</span>';
    if (statPk) statPk.innerHTML = piketCount + ' <span class="fs-13 fw-normal text-muted">Petugas</span>';
    if (statLt) statLt.innerHTML = litCount + ' <span class="fs-13 fw-normal text-muted">Petugas</span>';
}
</script>

<?php include viewPath('includes/footer'); ?>