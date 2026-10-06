<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <!-- Breadcrumb & Flash Message -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0">Detail Penggajian: <?php echo html_escape($periode->nama_periode); ?></h6>
            <span class="text-secondary-light text-sm">
                Periode Bulan <?php echo date('F', mktime(0, 0, 0, $periode->bulan, 10)); ?> <?php echo $periode->tahun; ?> 
                (<?php echo date('d/m/Y', strtotime($periode->tanggal_mulai)); ?> s/d <?php echo date('d/m/Y', strtotime($periode->tanggal_selesai)); ?>)
            </span>
        </div>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="<?php echo url('penggajian') ?>" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:wallet-money-bold" class="icon text-lg"></iconify-icon>
                    Penggajian
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium text-secondary-light">Detail Periode</li>
        </ul>
    </div>

    <?php if ($this->session->flashdata('alert')): ?>
        <div class="alert alert-<?php echo $this->session->flashdata('alert_type') ?: 'info'; ?> alert-dismissible fade show" role="alert">
            <?php echo $this->session->flashdata('alert'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Kartu Status & Aksi Periode -->
    <div class="card border mb-24 bg-neutral-100">
        <div class="card-body p-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <div>
                        <span class="text-xs text-muted d-block">Status Penggajian:</span>
                        <?php if ($periode->status === 'Dibayarkan'): ?>
                            <span class="badge bg-success-600 text-white fs-13 px-12 py-6 radius-4">
                                <iconify-icon icon="solar:check-circle-bold" class="me-1"></iconify-icon> Dibayarkan
                            </span>
                        <?php elseif ($periode->status === 'Final'): ?>
                            <span class="badge bg-primary-600 text-white fs-13 px-12 py-6 radius-4">
                                <iconify-icon icon="solar:lock-bold" class="me-1"></iconify-icon> Final (Siap Bayar)
                            </span>
                        <?php else: ?>
                            <span class="badge bg-warning-600 text-white fs-13 px-12 py-6 radius-4">
                                <iconify-icon icon="solar:pen-bold" class="me-1"></iconify-icon> Draft (Dalam Proses)
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="border-start ps-3">
                        <span class="text-xs text-muted d-block">Total Beban Penggajian:</span>
                        <h5 class="text-primary-600 mb-0">Rp <?php echo number_format((float)$periode->total_pengeluaran, 0, ',', '.'); ?></h5>
                    </div>
                    <div class="border-start ps-3">
                        <span class="text-xs text-muted d-block">Terakhir Diupdate / Dikalkulasi:</span>
                        <span class="text-xs fw-semibold text-dark d-inline-flex align-items-center gap-1">
                            <iconify-icon icon="solar:clock-circle-bold" class="text-primary-600 text-sm"></iconify-icon>
                            <?php echo !empty($periode->updated_at) ? date('d/m/Y H:i', strtotime($periode->updated_at)) . ' WIB' : 'Belum diupdate'; ?>
                        </span>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-success-600 text-white radius-8 px-14 py-8 d-flex align-items-center gap-2 fw-semibold shadow-sm" data-bs-toggle="modal" data-bs-target="#modalTunjanganKolektif">
                        <iconify-icon icon="solar:users-group-rounded-bold" class="text-lg"></iconify-icon> + Tunjangan Tambahan Kolektif
                    </button>
                    <a href="<?php echo url('penggajian/periode_kalkulasi/' . $periode->id_periode); ?>" class="btn btn-outline-primary radius-8 px-14 py-8 d-flex align-items-center gap-2" onclick="return confirm('Kalkulasi ulang akan memperbarui jam mengajar, fingerprint, dan template tunjangan. Lanjutkan?')">
                        <iconify-icon icon="solar:refresh-circle-bold" class="text-lg"></iconify-icon> Hitung Ulang Otomatis
                    </a>
                    <button type="button" class="btn <?php echo ($periode->status === 'Draft') ? 'btn-warning-600 text-white shadow-sm' : 'btn-outline-warning'; ?> radius-8 px-14 py-8 d-flex align-items-center gap-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalFinalisasiGaji">
                        <iconify-icon icon="<?php echo ($periode->status === 'Draft') ? 'solar:lock-bold' : 'solar:shield-check-bold'; ?>" class="text-lg"></iconify-icon> Finalisasi Periode Gaji
                    </button>
                    <a href="<?php echo url('penggajian/cetak_payroll/' . $periode->id_periode); ?>" target="_blank" class="btn btn-warning-600 text-white radius-8 px-14 py-8 d-flex align-items-center gap-2 shadow-sm fw-semibold">
                        <iconify-icon icon="solar:card-transfer-bold" class="text-lg"></iconify-icon> Cetak Payroll (Bank & Arsip)
                    </a>
                    <a href="<?php echo url('penggajian/slip_cetak_massal/' . $periode->id_periode); ?>" target="_blank" class="btn btn-secondary radius-8 px-14 py-8 d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:printer-bold" class="text-lg"></iconify-icon> Cetak Semua Slip
                    </a>
                    <a href="<?php echo url('penggajian/export_excel/' . $periode->id_periode); ?>" class="btn btn-success radius-8 px-14 py-8 d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:file-download-bold" class="text-lg"></iconify-icon> Export Excel (.xlsx)
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Rekapitulasi Slip Gaji -->
    <div class="card basic-data-table">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3 bg-neutral-200">
            <h6 class="text-dark mb-0">Daftar Penerimaan Gaji Guru & Pegawai (<?php echo count($slip_list); ?> Orang)</h6>
            <span class="text-xs text-secondary-light d-inline-flex align-items-center gap-1">
                <iconify-icon icon="solar:clock-circle-bold" class="text-sm"></iconify-icon>
                Kalkulasi Terakhir: <strong class="text-dark"><?php echo !empty($periode->updated_at) ? date('d/m/Y H:i', strtotime($periode->updated_at)) . ' WIB' : '-'; ?></strong>
            </span>
        </div>
        <div class="card-body p-0 p-md-20">
            <!-- Tampilan Desktop (Tabel Utama) -->
            <div class="table-responsive d-none d-md-block">
                <table class="table bordered-table align-middle mb-0" id="dataTable">
                    <thead>
                        <tr>
                            <th width="40">No</th>
                            <th>Nama PTK & Penugasan</th>
                            <th class="text-end">Jumlah Honor</th>
                            <th class="text-end">Potongan</th>
                            <th class="text-end bg-neutral-100">Gaji Bersih</th>
                            <th class="text-center" width="160">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($slip_list as $s): ?>
                            <?php
                            $total_honor_kbm = (float)$s->honor_jam_hadir + (float)$s->honor_jam_titip_asli + (float)$s->honor_jam_pengganti_titip + (float)$s->honor_jam_pengganti_penuh;
                            $total_penerimaan = (float)$s->gaji_pokok + $total_honor_kbm + (float)$s->honor_transport + (float)($s->honor_piket ?? 0) + (float)$s->honor_literasi + (float)$s->total_tunjangan_rutin + (float)$s->total_tunjangan_insidental;
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <strong class="text-dark"><?php echo html_escape($s->nama_ptk . ($s->gelar_belakang ? ', ' . $s->gelar_belakang : '')); ?></strong>
                                    <div class="d-flex align-items-center gap-1 mt-1 flex-wrap">
                                        <span class="badge bg-<?php echo ($s->penugasan === 'TAS') ? 'warning' : 'primary'; ?>-100 text-<?php echo ($s->penugasan === 'TAS') ? 'warning' : 'primary'; ?>-600 text-xs">
                                            <?php echo html_escape($s->penugasan); ?>
                                        </span>
                                        <?php if ($s->metode_pembayaran === 'Transfer' && !empty($s->nomor_rekening)): ?>
                                            <span class="badge bg-info-50 text-info-700 border border-info-200 text-xs d-inline-flex align-items-center gap-1" title="Distribusi Transfer Bank">
                                                <iconify-icon icon="solar:card-transfer-bold" class="text-xs"></iconify-icon>
                                                <?php echo html_escape(strtoupper($s->nama_bank ?: 'Bank')); ?>: <?php echo html_escape($s->nomor_rekening); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-neutral-100 text-neutral-700 border border-neutral-300 text-xs d-inline-flex align-items-center gap-1" title="Distribusi Tunai">
                                                <iconify-icon icon="solar:wallet-bold" class="text-xs"></iconify-icon> Tunai
                                            </span>
                                        <?php endif; ?>
                                        <?php if (strpos($s->nomor_slip, 'DRAFT') === 0): ?>
                                            <span class="badge bg-warning-50 text-warning-700 border border-warning-200 text-xs px-2 py-0.5 radius-4"><?php echo $s->nomor_slip; ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-success-50 text-success-700 border border-success-200 text-xs px-2 py-0.5 radius-4 d-inline-flex align-items-center" title="Tercatat di Buku Surat Keluar">
                                                <iconify-icon icon="solar:letter-bold" class="text-xs me-1"></iconify-icon><?php echo $s->nomor_slip; ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-end">
                                    <span class="fw-bold text-dark fs-14">Rp <?php echo number_format($total_penerimaan, 0, ',', '.'); ?></span>
                                </td>
                                <td class="text-end text-danger-600 fw-semibold">
                                    <?php echo ((float)$s->total_potongan > 0) ? '- Rp ' . number_format((float)$s->total_potongan, 0, ',', '.') : 'Rp 0'; ?>
                                </td>
                                <td class="text-end fw-bold text-primary-600 bg-neutral-100 fs-15">
                                    Rp <?php echo number_format((float)$s->gaji_bersih, 0, ',', '.'); ?>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex align-items-center justify-content-center gap-2">
                                        <button type="button" class="btn btn-sm btn-primary-600 text-white radius-8 px-12 py-6 d-flex align-items-center gap-1 shadow-sm" title="Lihat Rincian Seluruh Sumber Gaji & Kelola Tunjangan Tambahan" onclick="openDetailModal(<?php echo $s->id_slip; ?>)">
                                            <iconify-icon icon="solar:eye-bold" class="text-sm"></iconify-icon> Rincian
                                        </button>
                                        <a href="<?php echo url('penggajian/slip_cetak/' . $s->id_slip); ?>" target="_blank" class="btn btn-sm btn-outline-success radius-8 px-12 py-6 d-flex align-items-center gap-1 shadow-xs" title="Cetak Slip Gaji Resmi">
                                            <iconify-icon icon="solar:printer-bold" class="text-sm"></iconify-icon> Cetak Slip
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Tampilan Mobile (Accordion List Slip PTK) -->
            <div class="accordion d-block d-md-none p-12" id="accordionSlipMobile">
                <?php $idx = 1; foreach ($slip_list as $s): ?>
                    <?php
                    $total_honor_kbm = (float)$s->honor_jam_hadir + (float)$s->honor_jam_titip_asli + (float)$s->honor_jam_pengganti_titip + (float)$s->honor_jam_pengganti_penuh;
                    $total_penerimaan = (float)$s->gaji_pokok + $total_honor_kbm + (float)$s->honor_transport + (float)($s->honor_piket ?? 0) + (float)$s->honor_literasi + (float)$s->total_tunjangan_rutin + (float)$s->total_tunjangan_insidental;
                    ?>
                    <div class="accordion-item border radius-8 mb-12 overflow-hidden shadow-xs">
                        <h2 class="accordion-header" id="headingSlip<?php echo $s->id_slip; ?>">
                            <button class="accordion-button <?php echo ($idx > 1) ? 'collapsed' : ''; ?> bg-neutral-50 ps-16 py-12" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSlip<?php echo $s->id_slip; ?>" aria-expanded="<?php echo ($idx === 1) ? 'true' : 'false'; ?>" aria-controls="collapseSlip<?php echo $s->id_slip; ?>" style="padding-right: 68px !important;">
                                <div class="d-flex flex-column flex-grow-1 me-2 overflow-hidden">
                                    <div class="d-flex align-items-center justify-content-between mb-1">
                                        <strong class="text-dark text-sm text-truncate me-2"><?php echo html_escape($s->nama_ptk . ($s->gelar_belakang ? ', ' . $s->gelar_belakang : '')); ?></strong>
                                        <span class="badge bg-<?php echo ($s->penugasan === 'TAS') ? 'warning' : 'primary'; ?>-100 text-<?php echo ($s->penugasan === 'TAS') ? 'warning' : 'primary'; ?>-600 px-8 py-4 radius-4 text-xs flex-shrink-0">
                                            <?php echo html_escape($s->penugasan); ?>
                                        </span>
                                    </div>
                                    <div class="d-flex align-items-center justify-content-between text-xs text-muted">
                                        <?php if (strpos($s->nomor_slip, 'DRAFT') === 0): ?>
                                            <span class="badge bg-warning-50 text-warning-700 border border-warning-200 text-xs px-2 py-0.5 radius-4"><?php echo $s->nomor_slip; ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-success-50 text-success-700 border border-success-200 text-xs px-2 py-0.5 radius-4 d-inline-flex align-items-center" title="Tercatat di Buku Surat Keluar">
                                                <iconify-icon icon="solar:letter-bold" class="text-xs me-1"></iconify-icon><?php echo $s->nomor_slip; ?>
                                            </span>
                                        <?php endif; ?>
                                        <span class="fw-bold text-primary-600 fs-13 flex-shrink-0 ms-2">Rp <?php echo number_format((float)$s->gaji_bersih, 0, ',', '.'); ?></span>
                                    </div>
                                </div>
                            </button>
                        </h2>
                        <div id="collapseSlip<?php echo $s->id_slip; ?>" class="accordion-collapse collapse <?php echo ($idx === 1) ? 'show' : ''; ?>" aria-labelledby="headingSlip<?php echo $s->id_slip; ?>" data-bs-parent="#accordionSlipMobile">
                            <div class="accordion-body bg-white p-16 text-xs">
                                <div class="row g-2 mb-12">
                                    <div class="col-6">
                                        <span class="text-muted d-block">Jumlah Honor Kotor:</span>
                                        <strong class="text-dark">Rp <?php echo number_format($total_penerimaan, 0, ',', '.'); ?></strong>
                                    </div>
                                    <div class="col-6">
                                        <span class="text-muted d-block">Total Potongan:</span>
                                        <strong class="text-danger-600"><?php echo ((float)$s->total_potongan > 0) ? '- Rp ' . number_format((float)$s->total_potongan, 0, ',', '.') : 'Rp 0'; ?></strong>
                                    </div>
                                    <div class="col-12 mt-1">
                                        <span class="text-muted d-block">Distribusi Pembayaran:</span>
                                        <?php if ($s->metode_pembayaran === 'Transfer' && !empty($s->nomor_rekening)): ?>
                                            <span class="badge bg-info-50 text-info-700 border border-info-200 text-xs d-inline-flex align-items-center gap-1">
                                                <iconify-icon icon="solar:card-transfer-bold"></iconify-icon>
                                                <?php echo html_escape(strtoupper($s->nama_bank ?: 'Bank')); ?>: <?php echo html_escape($s->nomor_rekening); ?> (a.n <?php echo html_escape($s->atas_nama ?: $s->nama_ptk); ?>)
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-neutral-100 text-neutral-700 border border-neutral-300 text-xs d-inline-flex align-items-center gap-1">
                                                <iconify-icon icon="solar:wallet-bold"></iconify-icon> Tunai
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="col-12 mt-2 p-10 radius-6 bg-primary-50 border border-primary-100 d-flex align-items-center justify-content-between">
                                        <span class="fw-bold text-dark text-xs">GAJI BERSIH DITERIMA:</span>
                                        <strong class="text-primary-600 fs-14">Rp <?php echo number_format((float)$s->gaji_bersih, 0, ',', '.'); ?></strong>
                                    </div>
                                </div>

                                <div class="d-flex gap-2 pt-2 border-top">
                                    <button type="button" class="btn btn-sm btn-primary-600 text-white w-50 radius-6 py-6 d-flex align-items-center justify-content-center gap-1 shadow-sm" onclick="openDetailModal(<?php echo $s->id_slip; ?>)">
                                        <iconify-icon icon="solar:eye-bold" class="text-sm"></iconify-icon> Rincian
                                    </button>
                                    <a href="<?php echo url('penggajian/slip_cetak/' . $s->id_slip); ?>" target="_blank" class="btn btn-sm btn-outline-success w-50 radius-6 py-6 d-flex align-items-center justify-content-center gap-1 shadow-xs">
                                        <iconify-icon icon="solar:printer-bold" class="text-sm"></iconify-icon> Cetak Slip
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php $idx++; endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal Finalisasi Periode Gaji & Pembagian Slip Digital -->
<div class="modal fade" id="modalFinalisasiGaji" tabindex="-1" aria-labelledby="modalFinalisasiGajiLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl modal-fullscreen-md-down">
        <div class="modal-content radius-12 border-0 shadow-lg">
            <div class="modal-header bg-primary-600 text-white py-12 px-20 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2 flex-nowrap">
                    <iconify-icon icon="solar:lock-bold" class="fs-5 text-white flex-shrink-0"></iconify-icon>
                    <h6 class="modal-title text-white fw-bold mb-0 text-nowrap" id="modalFinalisasiGajiLabel">
                        Finalisasi Periode Gaji
                    </h6>
                    <span class="badge bg-white text-primary-600 text-xs px-2 py-1 radius-4 ms-2" id="finalisasiBadgeStep">Tahap 1/2: Verifikasi Slip</span>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form action="<?php echo url('penggajian/periode_status/' . $periode->id_periode); ?>" method="POST" id="formFinalisasiGaji">
                <div class="modal-body p-20">
                    
                    <!-- ==========================================
                         STEP 1: VERIFIKASI DATA & TINJAUAN SLIP
                         ========================================== -->
                    <div id="finalisasiStep1">
                        <!-- Ringkasan Periode Penggajian -->
                        <div class="card border border-neutral-200 radius-8 p-12 mb-14 bg-neutral-50 shadow-none">
                            <div class="row g-2 text-dark align-items-center">
                                <div class="col-sm-4 border-end-sm">
                                    <span class="text-xs text-muted d-block">Periode Penggajian:</span>
                                    <strong class="fs-13 d-block text-truncate"><?php echo html_escape($periode->nama_periode); ?></strong>
                                    <span class="text-xs text-secondary-light">
                                        <?php echo date('d/m/Y', strtotime($periode->tanggal_mulai)); ?> s/d <?php echo date('d/m/Y', strtotime($periode->tanggal_selesai)); ?>
                                    </span>
                                </div>
                                <div class="col-sm-4 border-end-sm">
                                    <span class="text-xs text-muted d-block">Penerima Gaji Aktif:</span>
                                    <h6 class="mb-0 text-primary-600 fw-bold"><?php echo count($slip_list); ?> Guru & Pegawai</h6>
                                    <span class="text-xs text-secondary-light">Gaji bersih &gt; Rp 0</span>
                                </div>
                                <div class="col-sm-4">
                                    <span class="text-xs text-muted d-block">Total Beban Gaji Bersih:</span>
                                    <h6 class="mb-0 text-success-600 fw-bold">Rp <?php echo number_format((float)$periode->total_pengeluaran, 0, ',', '.'); ?></h6>
                                    <span class="text-xs text-secondary-light">Akumulasi seluruh penerima</span>
                                </div>
                            </div>
                        </div>

                        <!-- Live Preview Slip Gaji Langsung di Modal Sesuai Permintaan User -->
                        <div class="mb-14">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <iconify-icon icon="solar:document-text-bold" class="text-primary-600 fs-5"></iconify-icon>
                                    <span class="fw-bold text-dark text-xs">Preview Slip Gaji Periode Ini:</span>
                                </div>
                                <a href="<?php echo url('penggajian/slip_cetak_massal/' . $periode->id_periode); ?>" target="_blank" class="btn btn-xs btn-outline-primary px-10 py-4 radius-4 d-inline-flex align-items-center gap-1">
                                    <iconify-icon icon="solar:square-top-down-bold"></iconify-icon>
                                    Buka di Tab Baru / Cetak Penuh
                                </a>
                            </div>
                            <div class="border radius-8 overflow-hidden bg-light" style="height: 380px; box-shadow: inset 0 1px 4px rgba(0,0,0,0.08);">
                                <iframe src="<?php echo url('penggajian/slip_cetak_massal/' . $periode->id_periode); ?>" style="width: 100%; height: 100%; border: none; display: block;" title="Preview Seluruh Slip Gaji"></iframe>
                            </div>
                        </div>

                        <!-- Ceklis Verifikasi Persetujuan Sesuai Permintaan User -->
                        <div class="border border-warning-300 bg-warning-50 radius-8 p-12 mb-0">
                            <div class="form-check d-flex align-items-start gap-2 ps-0 mb-0">
                                <input class="form-check-input mt-1 flex-shrink-0 border-warning-400" type="checkbox" id="checkVerifikasiGaji" onchange="toggleFinalisasiStep1Btn()" style="width: 20px; height: 20px; cursor: pointer;">
                                <label class="form-check-label fw-bold text-dark text-xs cursor-pointer select-none" for="checkVerifikasiGaji" style="line-height: 1.5;">
                                    Saya telah memeriksa dan menyatakan bahwa data gaji periode ini sudah benar dan sesuai. Setelah menekan tombol lanjutkan, data gaji periode ini akan dikunci.
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- ==========================================
                         STEP 2: FORM TANGGAL PEMBAGIAN & FINALISASI
                         ========================================== -->
                    <div id="finalisasiStep2" style="display: none;">
                        <!-- Banner Data Terkunci -->
                        <div class="alert alert-success bg-success-50 border border-success-200 text-dark py-12 px-16 radius-8 mb-16 d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:lock-check-bold" class="fs-4 text-success-600 flex-shrink-0"></iconify-icon>
                            <div class="text-xs">
                                <strong>Data Siap Dikunci:</strong> Rincian data honor dan slip gaji periode ini akan dikunci dari perubahan dan siap dibagikan secara otomatis ke portal pegawai.
                            </div>
                        </div>

                        <!-- Input Tanggal Pembagian Gaji -->
                        <div class="card border border-neutral-200 radius-8 p-16 mb-16 bg-neutral-50 shadow-none">
                            <label class="form-label fw-bold text-dark text-sm mb-1">
                                Tanggal Pembagian / Pembayaran Gaji <span class="text-danger">*</span>
                            </label>
                            <div class="input-group mb-2">
                                <span class="input-group-text bg-white"><iconify-icon icon="solar:calendar-bold" class="text-primary-600"></iconify-icon></span>
                                <input type="date" name="tanggal_pembayaran" id="inputTglPembayaran" class="form-control radius-end-6 fw-semibold" value="<?php echo $periode->tanggal_pembayaran ?: date('Y-m-d'); ?>" required>
                            </div>
                            <div class="text-xs text-muted d-flex align-items-start gap-1 mt-1">
                                <iconify-icon icon="solar:info-circle-bold" class="text-primary-600 fs-14 flex-shrink-0 mt-2-px"></iconify-icon>
                                <span>Setelah periode difinalisasi dan tanggal pembagian ditentukan, slip gaji <strong>otomatis tampil di portal masing-masing guru & pegawai mulai tanggal tersebut</strong> dan otomatis telah dibagikan.</span>
                            </div>
                        </div>

                        <input type="hidden" name="status" id="inputFinalisasiStatus" value="Final">

                        <!-- Opsi Khusus Kembalikan ke Draft (Hanya jika periode sebelumnya sudah tidak Draft) -->
                        <?php if ($periode->status !== 'Draft'): ?>
                            <div class="text-end">
                                <button type="button" class="btn btn-xs text-danger text-decoration-underline p-0" onclick="toggleBukaDraft()">
                                    <iconify-icon icon="solar:restart-bold" class="align-middle me-1"></iconify-icon>
                                    Ingin buka kembali status menjadi Draft?
                                </button>
                                <div id="boxOpsiDraft" class="mt-2 text-start p-10 border border-danger-200 bg-danger-50 radius-6 text-xs" style="display: none;">
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" id="checkKembalikanDraft" onchange="document.getElementById('inputFinalisasiStatus').value = this.checked ? 'Draft' : 'Final';">
                                        <label class="form-check-label fw-bold text-danger cursor-pointer" for="checkKembalikanDraft">
                                            Kembalikan ke Status Draft (Buka Kunci untuk Koreksi)
                                        </label>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>

                <!-- Footer Modal Dinamis -->
                <div class="modal-footer py-12 px-20 bg-neutral-100 d-flex justify-content-between">
                    <!-- Footer Step 1 -->
                    <div id="footerStep1" class="w-100 d-flex justify-content-between align-items-center">
                        <button type="button" class="btn btn-sm btn-secondary radius-6 px-16" data-bs-dismiss="modal">Batal</button>
                        <button type="button" class="btn btn-sm btn-primary-600 radius-6 px-20 d-flex align-items-center gap-2 fw-semibold" id="btnLanjutkanStep2" disabled onclick="goToFinalisasiStep2()">
                            Lanjutkan
                            <iconify-icon icon="solar:arrow-right-bold" class="fs-14"></iconify-icon>
                        </button>
                    </div>

                    <!-- Footer Step 2 -->
                    <div id="footerStep2" class="w-100 d-flex justify-content-between align-items-center" style="display: none !important;">
                        <button type="button" class="btn btn-sm btn-outline-secondary radius-6 px-16 d-flex align-items-center gap-1" onclick="goToFinalisasiStep1()">
                            <iconify-icon icon="solar:arrow-left-bold" class="fs-14"></iconify-icon>
                            Kembali
                        </button>
                        <button type="submit" class="btn btn-sm btn-success-600 text-white radius-6 px-20 d-flex align-items-center gap-2 fw-bold shadow-sm">
                            <iconify-icon icon="solar:lock-check-bold" class="fs-5"></iconify-icon>
                            Finalisasi & Bagikan Slip Digital
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
@media (max-width: 767.98px) {
    #modalRincianSlip .modal-dialog {
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        height: 100% !important;
    }
    #modalRincianSlip .modal-content {
        min-height: 100vh !important;
        border-radius: 0 !important;
        border: none !important;
    }
    #modalRincianSlip .modal-header {
        border-radius: 0 !important;
        padding: 12px 16px !important;
    }
    #modalRincianSlip .modal-body {
        padding: 12px 14px !important;
        overflow-y: auto !important;
    }
    #modalRincianSlip .modal-footer {
        border-radius: 0 !important;
        padding: 10px 16px !important;
    }
}
</style>

<!-- Modal Rincian Seluruh Sumber Gaji & Tunjangan Tambahan -->
<div class="modal fade" id="modalRincianSlip" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-fullscreen-md-down modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header bg-primary-600 text-white py-12 px-20">
                <div>
                    <h6 class="modal-title text-white mb-0" id="modalRincianTitle">Rincian Penerimaan Gaji & Tunjangan</h6>
                    <span class="text-xs text-white-50" id="modalRincianSubtitle"></span>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <div class="modal-body p-20">
                <!-- 1. TABEL LIST SELURUH SUMBER GAJI YANG DITERIMA -->
                <div class="mb-24">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="fw-bold text-dark text-sm text-uppercase d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:wallet-money-bold" class="text-primary-600 text-base"></iconify-icon>
                            1. Rincian Sumber Gaji, Jam KBM, & Kehadiran Terkalkulasi
                        </span>
                        <span class="badge bg-neutral-200 text-dark" id="modalNomorSlip"></span>
                    </div>
                    <div class="table-responsive border radius-8">
                        <table class="table table-sm table-bordered align-middle mb-0 text-xs">
                            <thead class="bg-neutral-100 text-dark fw-bold">
                                <tr>
                                    <th>Komponen Penghasilan / Honor</th>
                                    <th>Kuantitas & Perhitungan</th>
                                    <th class="text-end" width="160">Jumlah (Rp)</th>
                                </tr>
                            </thead>
                            <tbody id="modalBodySumberGaji">
                                <!-- Populated dynamically by JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 2. PENYESUAIAN PETUGAS PIKET & LITERASI -->
                <div class="p-16 radius-8 bg-neutral-100 border border-neutral-300 mb-24">
                    <div class="row g-3">
                        <div class="col-md-6 border-end">
                            <div class="d-flex align-items-center justify-content-between mb-12">
                                <span class="fw-bold text-dark text-sm text-uppercase d-flex align-items-center gap-1">
                                    <iconify-icon icon="solar:shield-user-bold" class="text-warning-600 text-base"></iconify-icon>
                                    Kehadiran Piket
                                </span>
                            </div>
                            <form action="<?php echo url('penggajian/update_piket_slip'); ?>" method="POST" class="d-flex flex-column gap-2">
                                <input type="hidden" name="id_periode" value="<?php echo $periode->id_periode; ?>">
                                <input type="hidden" name="id_slip" id="piket_form_id_slip" value="">
                                
                                <div class="d-flex align-items-center gap-2">
                                    <div class="input-group input-group-sm" style="max-width: 220px;">
                                        <span class="input-group-text bg-white text-dark fw-semibold">Piket:</span>
                                        <input type="number" name="total_hari_piket" id="piket_input_total_hari" class="form-control text-center fw-bold" min="0" value="0" placeholder="0" required oninput="calcPiketTotalLive()">
                                        <span class="input-group-text bg-white">Hari</span>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-warning-600 radius-4 d-flex align-items-center gap-1 shadow-sm">
                                        <iconify-icon icon="solar:diskette-bold"></iconify-icon> Simpan
                                    </button>
                                </div>
                                <div class="text-xs text-muted" id="piket_info_rate">
                                    * Rate Piket: <strong>Rp 0 / Hari</strong> (Total: <span id="piket_info_total" class="fw-bold text-warning-700">Rp 0</span>)
                                </div>
                            </form>
                        </div>

                        <div class="col-md-6">
                            <div class="d-flex align-items-center justify-content-between mb-12">
                                <span class="fw-bold text-dark text-sm text-uppercase d-flex align-items-center gap-1">
                                    <iconify-icon icon="solar:book-bookmark-bold" class="text-primary-600 text-base"></iconify-icon>
                                    Kegiatan Literasi
                                </span>
                            </div>
                            <form action="<?php echo url('penggajian/update_literasi_slip'); ?>" method="POST" class="d-flex flex-column gap-2">
                                <input type="hidden" name="id_periode" value="<?php echo $periode->id_periode; ?>">
                                <input type="hidden" name="id_slip" id="literasi_form_id_slip" value="">
                                
                                <div class="d-flex align-items-center gap-2">
                                    <div class="input-group input-group-sm" style="max-width: 220px;">
                                        <span class="input-group-text bg-white text-dark fw-semibold">Literasi:</span>
                                        <input type="number" name="total_hari_literasi" id="literasi_input_total_hari" class="form-control text-center fw-bold" min="0" value="0" placeholder="0" required oninput="calcLiterasiTotalLive()">
                                        <span class="input-group-text bg-white">Hari</span>
                                    </div>
                                    <button type="submit" class="btn btn-sm btn-primary-600 radius-4 d-flex align-items-center gap-1 shadow-sm">
                                        <iconify-icon icon="solar:diskette-bold"></iconify-icon> Simpan
                                    </button>
                                </div>
                                <div class="text-xs text-muted" id="literasi_info_rate">
                                    * Rate Literasi: <strong>Rp 0 / Hari</strong> (Total: <span id="literasi_info_total" class="fw-bold text-success-600">Rp 0</span>)
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- 3. TUNJANGAN TAMBAHAN & POTONGAN -->
                <div class="mb-24">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="fw-bold text-dark text-sm text-uppercase d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:gift-bold" class="text-success-600 text-base"></iconify-icon>
                            3. Tunjangan Tambahan & Potongan
                        </span>
                    </div>

                    <!-- Tabel Item Tersimpan -->
                    <div class="table-responsive border radius-8 mb-16">
                        <table class="table table-sm table-bordered align-middle mb-0 text-xs">
                            <thead class="bg-neutral-100 text-dark fw-bold">
                                <tr>
                                    <th width="130">Jenis</th>
                                    <th>Nama Komponen / Kegiatan</th>
                                    <th>Keterangan</th>
                                    <th class="text-end" width="130">Nominal</th>
                                    <th class="text-center" width="70">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="modalBodyInsidentalTersimpan">
                                <!-- Populated dynamically by JavaScript -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Form Input Tambah Row (Langsung dibawah tabel item tersimpan) -->
                    <div class="border radius-8 p-16 bg-neutral-50">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-12">
                            <div>
                                <span class="fw-bold text-dark text-xs text-uppercase d-flex align-items-center gap-1">
                                    <iconify-icon icon="solar:add-circle-bold" class="text-primary-600 text-base"></iconify-icon>
                                    Tambah Tunjangan Tambahan / Potongan Baru
                                </span>
                                <span class="text-xs text-muted">Tambahkan honor panitia, rapat, kegiatan siswa, atau potongan ke slip PTK ini</span>
                            </div>
                            <button type="button" class="btn btn-xs btn-outline-primary radius-4 d-flex align-items-center gap-1" onclick="addInsidentalRow()">
                                <iconify-icon icon="solar:add-square-bold"></iconify-icon> + Tambah Baris
                            </button>
                        </div>

                        <form action="<?php echo url('penggajian/slip_tambah_detail'); ?>" method="POST" id="formTambahInsidental">
                            <input type="hidden" name="id_periode" value="<?php echo $periode->id_periode; ?>">
                            <input type="hidden" name="id_slip" id="rincian_id_slip" value="">

                            <div class="table-responsive mb-3">
                                <table class="table table-sm table-borderless align-middle mb-0 text-xs">
                                    <thead>
                                        <tr class="text-muted fw-semibold">
                                            <th width="180">Jenis <span class="text-danger">*</span></th>
                                            <th>Nama Kegiatan / Item <span class="text-danger">*</span></th>
                                            <th width="150">Nominal (Rp) <span class="text-danger">*</span></th>
                                            <th>Keterangan</th>
                                            <th width="40" class="text-center"></th>
                                        </tr>
                                    </thead>
                                    <tbody id="tableDynamicRows">
                                        <!-- Dynamic rows will be inserted here -->
                                    </tbody>
                                </table>
                            </div>

                            <datalist id="listTunjanganDefault">
                                <option value="Panitia Asesmen Siswa (PTS/PAS/USP)">
                                <option value="Panitia Asesmen Bakat Minat (ABM)">
                                <option value="Panitia ANBK">
                                <option value="Panitia PPDB">
                                <option value="Kegiatan Siswa / P5 / Kemah">
                                <option value="Rapat Bulanan / Rapat Dinas">
                                <option value="Honor Pembina Upacara">
                                <option value="Pengawas Ujian">
                                <option value="Pembuat Kisi-kisi & Soal">
                                <option value="Potongan Kas PTK">
                                <option value="Potongan Pinjaman Koperasi">
                                <option value="Potongan BPJS">
                                <option value="Potongan Arisan">
                            </datalist>

                            <div class="d-flex justify-content-end gap-2">
                                <button type="submit" class="btn btn-sm btn-primary-600 radius-4 px-16 py-8 d-flex align-items-center gap-1 shadow-sm">
                                    <iconify-icon icon="solar:diskette-bold" class="text-base"></iconify-icon> Simpan Tunjangan Tambahan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- TOTAL GAJI BERSIH BANNER (PADA BAGIAN PALING AKHIR) -->
                <div class="p-16 radius-8 bg-primary-50 border border-primary-100 d-flex flex-wrap align-items-center justify-content-between gap-2 mb-0">
                    <div>
                        <span class="fw-bold text-dark text-sm d-block">TOTAL GAJI BERSIH DITERIMA:</span>
                        <span class="text-xs text-muted">Penghasilan Pokok + Honor KBM + Transport + Literasi + Tunjangan - Potongan</span>
                    </div>
                    <h4 class="text-primary-600 fw-bold mb-0" id="modalTotalGajiBersih">Rp 0</h4>
                </div>
            </div>
            
            <div class="modal-footer py-10 px-20 bg-neutral-100">
                <button type="button" class="btn btn-sm btn-secondary radius-4 px-16" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL INPUT TUNJANGAN TAMBAHAN KEGIATAN KOLEKTIF -->
<div class="modal fade" id="modalTunjanganKolektif" tabindex="-1" aria-labelledby="modalTunjanganKolektifLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content radius-12 border-0 shadow-lg">
            <div class="modal-header bg-primary-600 text-white py-14 px-20">
                <div>
                    <h6 class="modal-title text-white fw-bold mb-1" id="modalTunjanganKolektifLabel">
                        <iconify-icon icon="solar:users-group-two-rounded-bold" class="me-1 align-middle fs-5"></iconify-icon>
                        Input Tunjangan Tambahan Kegiatan Kolektif
                    </h6>
                    <p class="text-xs text-white-50 mb-0">Tambahkan tunjangan kegiatan untuk banyak guru/pegawai sekaligus dalam 1 kegiatan (misal: Penilaian Akhir Semester, ANBK, Panitia Acara).</p>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            
            <form action="<?php echo url('penggajian/slip_tambah_kolektif'); ?>" method="post" id="formTunjanganKolektif" onsubmit="return validateKolektifForm()">
                <input type="hidden" name="id_periode" value="<?php echo $periode->id_periode; ?>">
                
                <div class="modal-body p-20">
                    <!-- SECTION 1: INFORMASI KEGIATAN & QUICK NOMINAL -->
                    <div class="card border border-neutral-200 radius-8 p-16 mb-20 bg-neutral-50 shadow-none">
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label class="form-label fw-bold text-dark text-sm mb-1">Nama Kegiatan / Tunjangan Tambahan <span class="text-danger">*</span></label>
                                <input type="text" name="nama_kegiatan" id="kolektifNamaKegiatan" class="form-control form-control-sm radius-4" placeholder="Contoh: Penilaian Akhir Semester Genap, Panitia ANBK" list="listTunjanganKolektifDefault" required>
                                <datalist id="listTunjanganKolektifDefault">
                                    <option value="Penilaian Akhir Semester (PAS)">
                                    <option value="Penilaian Tengah Semester (PTS)">
                                    <option value="Asesmen Akhir Tahun (AAT)">
                                    <option value="Panitia Ujian Madrasah / Sekolah">
                                    <option value="Panitia ANBK">
                                    <option value="Panitia Peringatan Hari Besar Islam (PHBI)">
                                    <option value="Panitia PPDB">
                                    <option value="Rapat Kerja / Workshop">
                                    <?php if (!empty($tunjangan_master)): ?>
                                        <?php foreach ($tunjangan_master as $tm): ?>
                                            <option value="<?php echo htmlspecialchars($tm->nama_tunjangan); ?>">
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </datalist>
                                <span class="text-xs text-muted">Nama kegiatan ini akan dicatat seragam pada rincian slip penerima.</span>
                            </div>
                            <div class="col-md-5">
                                <label class="form-label fw-bold text-dark text-sm mb-1">Set Cepat Nominal (Opsional)</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-white">Rp</span>
                                    <input type="number" id="quickNominalInput" class="form-control text-end radius-0" placeholder="Nominal seragam..." min="0" step="1000">
                                    <button type="button" class="btn btn-outline-primary radius-end-4" onclick="terapkanNominalSemua()">
                                        <iconify-icon icon="solar:magic-stick-3-bold" class="align-middle me-1"></iconify-icon>
                                        Terapkan ke Semua Baris
                                    </button>
                                </div>
                                <span class="text-xs text-muted">Isi nominal sekaligus untuk seluruh baris yang ada di bawah.</span>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 2: DAFTAR BARIS PENERIMA -->
                    <div class="d-flex align-items-center justify-content-between mb-10">
                        <div>
                            <h6 class="fw-bold text-dark mb-0 text-sm">Daftar Penerima & Keterangan Peran</h6>
                            <span class="text-xs text-muted">Pilih guru/pegawai, masukkan nominal honor kegiatan, dan peran/keterangan tugas di setiap baris.</span>
                        </div>
                        <button type="button" class="btn btn-xs btn-outline-success radius-4 px-12 d-flex align-items-center gap-1" onclick="addKolektifRow()">
                            <iconify-icon icon="solar:add-circle-bold"></iconify-icon>
                            Tambah Baris (+1)
                        </button>
                    </div>

                    <div class="table-responsive border border-neutral-200 radius-8 mb-16">
                        <table class="table table-sm table-bordered align-middle mb-0" id="tableKolektif">
                            <thead class="table-light text-xs text-secondary-light">
                                <tr>
                                    <th class="text-center" style="width: 40px;">No</th>
                                    <th style="min-width: 250px;">Nama Guru / Pegawai <span class="text-danger">*</span></th>
                                    <th style="width: 170px;">Nominal (Rp) <span class="text-danger">*</span></th>
                                    <th style="min-width: 240px;">Keterangan / Peran Tugas</th>
                                    <th class="text-center" style="width: 50px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="tableKolektifBody">
                                <!-- Dynamic rows via JS -->
                            </tbody>
                            <tfoot class="table-light fw-bold text-xs">
                                <tr>
                                    <td colspan="2" class="text-end">Total Penerima: <span id="kolektifTotalPenerima" class="badge bg-primary-100 text-primary-700">0 Orang</span></td>
                                    <td class="text-end text-primary-700" id="kolektifTotalNominal">Rp 0</td>
                                    <td colspan="2" class="text-muted fst-italic">Estimasi akumulasi tunjangan tambahan kegiatan ini</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="alert alert-info py-8 px-12 radius-6 text-xs d-flex align-items-start gap-2 mb-0">
                        <iconify-icon icon="solar:info-circle-bold" class="fs-6 mt-1 flex-shrink-0 text-info-600"></iconify-icon>
                        <div>
                            Setelah disimpan, item tunjangan tambahan kegiatan ini akan otomatis ditambahkan ke slip masing-masing guru/pegawai yang dipilih dan nominal gaji bersih akan terkalkulasi ulang secara otomatis.
                        </div>
                    </div>
                </div>

                <div class="modal-footer py-10 px-20 bg-neutral-100 d-flex justify-content-between">
                    <button type="button" class="btn btn-sm btn-outline-success radius-4 px-16" onclick="addKolektifRow()">
                        <iconify-icon icon="solar:add-circle-bold" class="me-1 align-middle"></iconify-icon>
                        Tambah Baris
                    </button>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-secondary radius-4 px-16" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary radius-4 px-16">
                            <iconify-icon icon="solar:diskette-bold" class="me-1 align-middle"></iconify-icon>
                            Simpan & Terapkan ke Slip
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
// Siapkan data JSON untuk semua slip agar akses di modal instan tanpa loading
$slips_data_map = [];
foreach ($slip_list as $s) {
    $slips_data_map[$s->id_slip] = [
        'id_slip'                    => (int)$s->id_slip,
        'nama_ptk'                   => $s->nama_ptk,
        'gelar_depan'                => $s->gelar_depan,
        'gelar_belakang'             => $s->gelar_belakang,
        'nama_lengkap'               => trim(($s->gelar_depan ? $s->gelar_depan . ' ' : '') . $s->nama_ptk . ($s->gelar_belakang ? ', ' . $s->gelar_belakang : '')),
        'penugasan'                  => $s->penugasan,
        'niy'                        => $s->niy,
        'nomor_slip'                 => $s->nomor_slip,
        'gaji_pokok'                 => (float)$s->gaji_pokok,
        'total_jam_hadir'            => (int)$s->total_jam_hadir,
        'honor_jam_hadir'            => (float)$s->honor_jam_hadir,
        'total_jam_titip_asli'       => (int)$s->total_jam_titip_asli,
        'honor_jam_titip_asli'       => (float)$s->honor_jam_titip_asli,
        'total_jam_pengganti_titip'  => (int)$s->total_jam_pengganti_titip,
        'honor_jam_pengganti_titip'  => (float)$s->honor_jam_pengganti_titip,
        'total_jam_pengganti_penuh'  => (int)$s->total_jam_pengganti_penuh,
        'honor_jam_pengganti_penuh'  => (float)$s->honor_jam_pengganti_penuh,
        'total_hari_transport'       => (int)$s->total_hari_transport,
        'rate_transport'             => (float)$s->rate_transport,
        'honor_transport'            => (float)$s->honor_transport,
        'total_hari_piket'           => (int)($s->total_hari_piket ?? 0),
        'rate_piket'                 => (float)($s->rate_piket ?? 7000),
        'honor_piket'                => (float)($s->honor_piket ?? 0),
        'total_hari_literasi'        => (int)$s->total_hari_literasi,
        'rate_literasi'              => (float)$s->rate_literasi,
        'honor_literasi'             => (float)$s->honor_literasi,
        'total_tunjangan_rutin'      => (float)$s->total_tunjangan_rutin,
        'total_tunjangan_insidental' => (float)$s->total_tunjangan_insidental,
        'total_potongan'             => (float)$s->total_potongan,
        'gaji_bersih'                => (float)$s->gaji_bersih,
        'updated_at'                 => !empty($s->updated_at) ? date('d/m/Y H:i', strtotime($s->updated_at)) . ' WIB' : '-',
        'details'                    => $s->details ?? [],
        'kbm_per_lembaga'            => $s->kbm_per_lembaga ?? [],
        'kbm_components'             => $s->kbm_components ?? []
    ];
}
?>

<script>
var allSlipsData = <?php echo json_encode($slips_data_map); ?>;
var deleteUrlBase = "<?php echo url('penggajian/slip_hapus_detail/'); ?>";
var idPeriode = "<?php echo $periode->id_periode; ?>";
var dynamicRowCounter = 0;

function formatRupiah(num) {
    return 'Rp ' + Number(num || 0).toLocaleString('id-ID');
}

function escapeHtml(text) {
    if (!text) return '';
    return String(text)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

function calcPiketTotalLive() {
    var inpPk = document.getElementById('piket_input_total_hari');
    if (!inpPk) return;
    var rate = parseFloat(inpPk.dataset.rate || 7000);
    var hari = parseInt(inpPk.value || 0);
    if (isNaN(hari) || hari < 0) hari = 0;
    var tot = hari * rate;
    document.getElementById('piket_info_rate').innerHTML = 
        '* Tarif Rate Piket: <strong>' + formatRupiah(rate) + ' / Hari</strong> ' +
        '(Total: <span class="fw-bold text-warning-700">' + formatRupiah(tot) + '</span>)';
}

function calcLiterasiTotalLive() {
    var inpLit = document.getElementById('literasi_input_total_hari');
    if (!inpLit) return;
    var rate = parseFloat(inpLit.dataset.rate || 7000);
    var hari = parseInt(inpLit.value || 0);
    if (isNaN(hari) || hari < 0) hari = 0;
    var tot = hari * rate;
    document.getElementById('literasi_info_rate').innerHTML = 
        '* Tarif Rate Literasi: <strong>' + formatRupiah(rate) + ' / Hari</strong> ' +
        '(Total Honor Literasi: <span class="fw-bold text-success-600">' + formatRupiah(tot) + '</span>)';
}

function openDetailModal(idSlip) {
    var slip = allSlipsData[idSlip];
    if (!slip) {
        alert('Data slip tidak ditemukan!');
        return;
    }

    // Set header info
    document.getElementById('rincian_id_slip').value = slip.id_slip;
    document.getElementById('modalRincianTitle').innerText = 'Rincian Penerimaan: ' + slip.nama_lengkap;

    // Set form input khusus piket
    document.getElementById('piket_form_id_slip').value = slip.id_slip;
    var inpPk = document.getElementById('piket_input_total_hari');
    inpPk.value = slip.total_hari_piket || 0;
    inpPk.dataset.rate = slip.rate_piket || 7000;
    calcPiketTotalLive();

    // Set form input khusus literasi
    document.getElementById('literasi_form_id_slip').value = slip.id_slip;
    var inpLit = document.getElementById('literasi_input_total_hari');
    inpLit.value = slip.total_hari_literasi || 0;
    inpLit.dataset.rate = slip.rate_literasi || 7000;
    calcLiterasiTotalLive();

    var badgeLembaga = '';
    if (slip.kbm_per_lembaga) {
        for (var k in slip.kbm_per_lembaga) {
            var lem = slip.kbm_per_lembaga[k];
            if (lem.total_jam > 0) {
                badgeLembaga += ' <span class="badge bg-primary-100 text-primary-600 me-1">' + escapeHtml(lem.nama) + ': ' + lem.total_jam + ' JP (' + formatRupiah(lem.total_honor) + ')</span>';
            }
        }
    }

    document.getElementById('modalRincianSubtitle').innerHTML = 'Penugasan: <strong>' + escapeHtml(slip.penugasan) + '</strong> | NIY: ' + escapeHtml(slip.niy || '-') + ' | No. Slip: ' + escapeHtml(slip.nomor_slip) + ' | Terakhir Diupdate: ' + escapeHtml(slip.updated_at) + (badgeLembaga ? '<br class="mt-1">Jenjang Mengajar:' + badgeLembaga : '');
    document.getElementById('modalNomorSlip').innerText = slip.nomor_slip;

    // 1. Render Seluruh Sumber Gaji
    var bodySumber = document.getElementById('modalBodySumberGaji');
    var htmlSumber = '';

    // Gaji Pokok
    if (slip.gaji_pokok > 0) {
        htmlSumber += '<tr>' +
            '<td><strong>Gaji Pokok Pegawai</strong> <span class="badge bg-neutral-200 text-dark ms-1">Bulanan</span></td>' +
            '<td>Gaji Pokok Rutin</td>' +
            '<td class="text-end fw-semibold text-dark">' + formatRupiah(slip.gaji_pokok) + '</td>' +
            '</tr>';
    }

    // Honor Jam KBM Per Lembaga (SMP / SMA / Ponpes)
    if (slip.kbm_components && slip.kbm_components.length > 0) {
        slip.kbm_components.forEach(function(comp) {
            htmlSumber += '<tr>' +
                '<td><strong>' + escapeHtml(comp.label) + '</strong> <span class="badge bg-neutral-200 text-dark ms-1">' + escapeHtml(comp.lembaga) + '</span></td>' +
                '<td>' + escapeHtml(comp.volume) + ' x ' + formatRupiah(comp.rate) + '</td>' +
                '<td class="text-end fw-semibold text-dark">' + formatRupiah(comp.honor) + '</td>' +
                '</tr>';
        });
    } else {
        // Fallback jika tidak ada kbm_components
        if (slip.total_jam_hadir > 0 || (slip.penugasan !== 'TAS' && slip.honor_jam_hadir > 0)) {
            var rateHadir = slip.total_jam_hadir > 0 ? (slip.honor_jam_hadir / slip.total_jam_hadir) : 5000;
            htmlSumber += '<tr>' +
                '<td><strong>Honor Jam KBM (Hadir Penuh)</strong></td>' +
                '<td>' + slip.total_jam_hadir + ' JP x ' + formatRupiah(rateHadir) + '</td>' +
                '<td class="text-end fw-semibold text-dark">' + formatRupiah(slip.honor_jam_hadir) + '</td>' +
                '</tr>';
        }
        if (slip.total_jam_titip_asli > 0) {
            htmlSumber += '<tr>' +
                '<td><strong>Honor Jam KBM (Titip Tugas - Guru Asli)</strong></td>' +
                '<td>' + slip.total_jam_titip_asli + ' JP (Bagi 2 dengan Pengganti)</td>' +
                '<td class="text-end fw-semibold text-dark">' + formatRupiah(slip.honor_jam_titip_asli) + '</td>' +
                '</tr>';
        }
        if (slip.total_jam_pengganti_titip > 0) {
            htmlSumber += '<tr>' +
                '<td><strong>Honor Jam KBM (Menggantikan Titip Tugas)</strong></td>' +
                '<td>' + slip.total_jam_pengganti_titip + ' JP (Bagi 2)</td>' +
                '<td class="text-end fw-semibold text-dark">' + formatRupiah(slip.honor_jam_pengganti_titip) + '</td>' +
                '</tr>';
        }
        if (slip.total_jam_pengganti_penuh > 0) {
            htmlSumber += '<tr>' +
                '<td><strong>Honor Jam KBM (Menggantikan Inval Penuh)</strong></td>' +
                '<td>' + slip.total_jam_pengganti_penuh + ' JP (100% Honor)</td>' +
                '<td class="text-end fw-semibold text-dark">' + formatRupiah(slip.honor_jam_pengganti_penuh) + '</td>' +
                '</tr>';
        }
    }

    // Honor Transport (Fingerprint)
    htmlSumber += '<tr>' +
        '<td><strong>Honor Transport (Presensi Fingerprint)</strong></td>' +
        '<td>' + slip.total_hari_transport + ' Hari Tap Fingerprint x ' + formatRupiah(slip.rate_transport) + '</td>' +
        '<td class="text-end fw-semibold text-dark">' + formatRupiah(slip.honor_transport) + '</td>' +
        '</tr>';

    // Honor Petugas Piket
    if (slip.total_hari_piket > 0 || slip.honor_piket > 0) {
        htmlSumber += '<tr>' +
            '<td><strong>Honor Petugas Piket</strong></td>' +
            '<td>' + slip.total_hari_piket + ' Hari Piket x ' + formatRupiah(slip.rate_piket) + '</td>' +
            '<td class="text-end fw-semibold text-dark">' + formatRupiah(slip.honor_piket) + '</td>' +
            '</tr>';
    }

    // Honor Literasi
    if (slip.total_hari_literasi > 0 || slip.honor_literasi > 0) {
        htmlSumber += '<tr>' +
            '<td><strong>Honor Literasi</strong></td>' +
            '<td>' + slip.total_hari_literasi + ' Hari Kegiatan x ' + formatRupiah(slip.rate_literasi) + '</td>' +
            '<td class="text-end fw-semibold text-dark">' + formatRupiah(slip.honor_literasi) + '</td>' +
            '</tr>';
    }

    // Tunjangan Rutin (Template)
    if (slip.details && slip.details.length > 0) {
        slip.details.forEach(function(d) {
            if (d.jenis === 'Tunjangan_Rutin') {
                htmlSumber += '<tr>' +
                    '<td><strong>' + escapeHtml(d.nama_item) + '</strong> <span class="badge bg-info-100 text-info-700 ms-1">Tunj. Rutin</span></td>' +
                    '<td>' + escapeHtml(d.keterangan || 'Template Tunjangan Bulanan') + '</td>' +
                    '<td class="text-end fw-semibold text-info-600">' + formatRupiah(d.nominal) + '</td>' +
                    '</tr>';
            }
        });
    }

    if (htmlSumber === '') {
        htmlSumber = '<tr><td colspan="3" class="text-center text-muted fst-italic py-2">Tidak ada sumber gaji dasar tercatat.</td></tr>';
    }

    bodySumber.innerHTML = htmlSumber;

    // 2. Render Tunjangan Tambahan & Potongan Tersimpan
    var bodyInsidental = document.getElementById('modalBodyInsidentalTersimpan');
    var htmlInsidental = '';

    if (slip.details && slip.details.length > 0) {
        slip.details.forEach(function(d) {
            if (d.jenis === 'Tunjangan_Insidental' || d.jenis === 'Potongan') {
                var isPlus = d.jenis === 'Tunjangan_Insidental';
                var badgeClass = isPlus ? 'bg-success-100 text-success-700' : 'bg-danger-100 text-danger-700';
                var textNominalClass = isPlus ? 'text-success-600' : 'text-danger-600';
                var tanda = isPlus ? '+ ' : '- ';

                htmlInsidental += '<tr>' +
                    '<td><span class="badge ' + badgeClass + '">' + (isPlus ? 'Tunj. Tambahan' : 'Potongan') + '</span></td>' +
                    '<td><strong>' + escapeHtml(d.nama_item) + '</strong></td>' +
                    '<td>' + escapeHtml(d.keterangan || '-') + '</td>' +
                    '<td class="text-end fw-bold ' + textNominalClass + '">' + tanda + formatRupiah(d.nominal) + '</td>' +
                    '<td class="text-center">' +
                        '<a href="' + deleteUrlBase + d.id + '/' + idPeriode + '" class="btn btn-xs btn-outline-danger p-1" onclick="return confirm(\'Hapus item ' + escapeHtml(d.nama_item) + '?\')" title="Hapus Item">' +
                            '<iconify-icon icon="solar:trash-bin-trash-bold"></iconify-icon>' +
                        '</a>' +
                    '</td>' +
                    '</tr>';
            }
        });
    }

    if (htmlInsidental === '') {
        htmlInsidental = '<tr><td colspan="5" class="text-center text-muted fst-italic py-3">Belum ada tunjangan tambahan atau potongan yang tersimpan untuk PTK ini. Gunakan form di bawah untuk menambahkan.</td></tr>';
    }

    bodyInsidental.innerHTML = htmlInsidental;

    // Set Total Bersih
    document.getElementById('modalTotalGajiBersih').innerText = formatRupiah(slip.gaji_bersih);

    // Reset Dynamic Rows Form Tambah Insidental
    resetDynamicRows();

    // Tampilkan Modal
    var modal = new bootstrap.Modal(document.getElementById('modalRincianSlip'));
    modal.show();
}

function resetDynamicRows() {
    var tbody = document.getElementById('tableDynamicRows');
    tbody.innerHTML = '';
    dynamicRowCounter = 0;
    addInsidentalRow(); // Mulai dengan 1 baris kosong
}

function addInsidentalRow() {
    var tbody = document.getElementById('tableDynamicRows');
    var idx = dynamicRowCounter++;

    var tr = document.createElement('tr');
    tr.className = 'dynamic-insidental-row';
    tr.innerHTML = 
        '<td>' +
            '<select name="items[' + idx + '][jenis]" class="form-select form-select-sm">' +
                '<option value="Tunjangan_Insidental">&#x2795; Tunj. Tambahan</option>' +
                '<option value="Potongan">&#x2796; Potongan</option>' +
            '</select>' +
        '</td>' +
        '<td>' +
            '<input type="text" name="items[' + idx + '][nama_item]" class="form-control form-control-sm" placeholder="Nama kegiatan / tunjangan" list="listTunjanganDefault" required>' +
        '</td>' +
        '<td>' +
            '<input type="number" name="items[' + idx + '][nominal]" class="form-control form-control-sm text-end" placeholder="Nominal Rp" required min="1">' +
        '</td>' +
        '<td>' +
            '<input type="text" name="items[' + idx + '][keterangan]" class="form-control form-control-sm" placeholder="Catatan opsional">' +
        '</td>' +
        '<td class="text-center">' +
            '<button type="button" class="btn btn-xs btn-outline-danger p-1" onclick="removeInsidentalRow(this)" title="Hapus Baris">' +
                '<iconify-icon icon="solar:trash-bin-trash-bold"></iconify-icon>' +
            '</button>' +
        '</td>';

    tbody.appendChild(tr);
}

function removeInsidentalRow(btn) {
    var tbody = document.getElementById('tableDynamicRows');
    var tr = btn.closest('tr');
    if (tbody.children.length > 1) {
        tr.remove();
    } else {
        // Jika tinggal 1 baris, reset isinya saja
        tr.querySelectorAll('input').forEach(function(inp) { inp.value = ''; });
    }
}

// Data Opsi Pegawai untuk Modal Kolektif
var kolektifPtkOptions = [
<?php foreach ($slip_list as $s): 
    $ptk_nama = trim(($s->gelar_depan ? $s->gelar_depan . ' ' : '') . $s->nama_ptk . ($s->gelar_belakang ? ', ' . $s->gelar_belakang : ''));
    $label = '[' . ($s->penugasan ? $s->penugasan : 'PTK') . '] ' . $ptk_nama;
?>
    { id_slip: <?php echo (int)$s->id_slip; ?>, label: <?php echo json_encode($label); ?> },
<?php endforeach; ?>
];

var kolektifRowCounter = 0;

function addKolektifRow(idSlipDefault, nominalDefault, ketDefault) {
    var tbody = document.getElementById('tableKolektifBody');
    var idx = kolektifRowCounter++;
    
    // Bangun opsi select
    var optionsHtml = '<option value="">-- Pilih Guru / Pegawai --</option>';
    kolektifPtkOptions.forEach(function(item) {
        var selected = (idSlipDefault && idSlipDefault == item.id_slip) ? ' selected' : '';
        optionsHtml += '<option value="' + item.id_slip + '"' + selected + '>' + escapeHtml(item.label) + '</option>';
    });

    var tr = document.createElement('tr');
    tr.className = 'kolektif-row';
    tr.innerHTML = 
        '<td class="text-center fw-bold text-muted row-number">' + (tbody.children.length + 1) + '</td>' +
        '<td>' +
            '<select name="rows[' + idx + '][id_slip]" class="form-select form-select-sm kolektif-select-ptk" required onchange="updateKolektifSummary()">' +
                optionsHtml +
            '</select>' +
        '</td>' +
        '<td>' +
            '<div class="input-group input-group-sm">' +
                '<span class="input-group-text bg-white px-2 text-xs">Rp</span>' +
                '<input type="number" name="rows[' + idx + '][nominal]" class="form-control form-control-sm text-end kolektif-nominal-input" placeholder="0" min="1" step="1000" value="' + (nominalDefault || '') + '" required oninput="updateKolektifSummary()">' +
            '</div>' +
        '</td>' +
        '<td>' +
            '<input type="text" name="rows[' + idx + '][keterangan]" class="form-control form-control-sm" placeholder="Contoh: Panitia / Pengawas / Pembuat Soal" value="' + escapeHtml(ketDefault || '') + '">' +
        '</td>' +
        '<td class="text-center">' +
            '<button type="button" class="btn btn-xs btn-outline-danger p-1" onclick="removeKolektifRow(this)" title="Hapus Baris">' +
                '<iconify-icon icon="solar:trash-bin-trash-bold"></iconify-icon>' +
            '</button>' +
        '</td>';

    tbody.appendChild(tr);
    reindexKolektifRows();
    updateKolektifSummary();
}

function removeKolektifRow(btn) {
    var tbody = document.getElementById('tableKolektifBody');
    var tr = btn.closest('tr');
    if (tbody.children.length > 1) {
        tr.remove();
        reindexKolektifRows();
        updateKolektifSummary();
    } else {
        // Jika tinggal 1 baris, reset isinya saja
        tr.querySelector('select').value = '';
        tr.querySelectorAll('input').forEach(function(inp) { inp.value = ''; });
        updateKolektifSummary();
    }
}

function reindexKolektifRows() {
    var rows = document.querySelectorAll('#tableKolektifBody tr.kolektif-row');
    rows.forEach(function(row, i) {
        var numEl = row.querySelector('.row-number');
        if (numEl) numEl.innerText = (i + 1);
    });
}

function terapkanNominalSemua() {
    var quickVal = document.getElementById('quickNominalInput').value;
    if (!quickVal || parseFloat(quickVal) <= 0) {
        alert('Silakan masukkan nominal serentak yang valid terlebih dahulu.');
        document.getElementById('quickNominalInput').focus();
        return;
    }
    
    var inputs = document.querySelectorAll('#tableKolektifBody .kolektif-nominal-input');
    inputs.forEach(function(inp) {
        inp.value = quickVal;
    });
    updateKolektifSummary();
}

function updateKolektifSummary() {
    var rows = document.querySelectorAll('#tableKolektifBody tr.kolektif-row');
    var totalPenerima = 0;
    var totalNominal = 0;

    rows.forEach(function(row) {
        var selectPtk = row.querySelector('.kolektif-select-ptk');
        var nominalInp = row.querySelector('.kolektif-nominal-input');
        if (selectPtk && selectPtk.value) {
            totalPenerima++;
        }
        if (nominalInp && nominalInp.value) {
            var val = parseFloat(nominalInp.value);
            if (!isNaN(val) && val > 0) {
                totalNominal += val;
            }
        }
    });

    var countBadge = document.getElementById('kolektifTotalPenerima');
    var sumEl = document.getElementById('kolektifTotalNominal');
    if (countBadge) countBadge.innerText = totalPenerima + ' Orang';
    if (sumEl) sumEl.innerText = formatRupiah(totalNominal);
}

function validateKolektifForm() {
    var namaKegiatan = document.getElementById('kolektifNamaKegiatan').value.trim();
    if (!namaKegiatan) {
        alert('Mohon isi nama kegiatan / tunjangan tambahan terlebih dahulu.');
        document.getElementById('kolektifNamaKegiatan').focus();
        return false;
    }

    var rows = document.querySelectorAll('#tableKolektifBody tr.kolektif-row');
    var validRowsCount = 0;
    var ptkSet = new Set();
    var duplicateFound = false;

    rows.forEach(function(row) {
        var selectPtk = row.querySelector('.kolektif-select-ptk');
        var nominalInp = row.querySelector('.kolektif-nominal-input');
        if (selectPtk && selectPtk.value) {
            if (ptkSet.has(selectPtk.value)) {
                duplicateFound = true;
            }
            ptkSet.add(selectPtk.value);

            if (nominalInp && parseFloat(nominalInp.value) > 0) {
                validRowsCount++;
            }
        }
    });

    if (duplicateFound) {
        if (!confirm('Terdapat nama guru/pegawai yang dipilih lebih dari satu kali. Apakah Anda ingin tetap melanjutkan?')) {
            return false;
        }
    }

    if (validRowsCount === 0) {
        alert('Mohon pilih minimal 1 guru/pegawai beserta nominal tunjangannya.');
        return false;
    }

    return true;
}

// Inisialisasi awal saat modal tunjangan kolektif dibuka
document.addEventListener("DOMContentLoaded", function() {
    var modalKolektifEl = document.getElementById('modalTunjanganKolektif');
    if (modalKolektifEl) {
        modalKolektifEl.addEventListener('show.bs.modal', function () {
            var tbody = document.getElementById('tableKolektifBody');
            if (tbody && tbody.children.length === 0) {
                // Buat 3 baris default untuk kenyamanan input awal pengguna
                addKolektifRow();
                addKolektifRow();
                addKolektifRow();
            }
        });
    }
});

// Handler Multi-Step Modal Finalisasi Periode Gaji
function toggleFinalisasiStep1Btn() {
    var chk = document.getElementById('checkVerifikasiGaji');
    var btn = document.getElementById('btnLanjutkanStep2');
    if (chk && btn) {
        btn.disabled = !chk.checked;
    }
}

function goToFinalisasiStep2() {
    var step1 = document.getElementById('finalisasiStep1');
    var step2 = document.getElementById('finalisasiStep2');
    var foot1 = document.getElementById('footerStep1');
    var foot2 = document.getElementById('footerStep2');
    var badge = document.getElementById('finalisasiBadgeStep');

    if (step1 && step2 && foot1 && foot2) {
        step1.style.display = 'none';
        step2.style.display = 'block';
        foot1.style.setProperty('display', 'none', 'important');
        foot2.style.removeProperty('display');
        foot2.style.display = 'flex';
        if (badge) badge.innerText = 'Tahap 2/2: Tanggal Pembagian';
    }
}

function goToFinalisasiStep1() {
    var step1 = document.getElementById('finalisasiStep1');
    var step2 = document.getElementById('finalisasiStep2');
    var foot1 = document.getElementById('footerStep1');
    var foot2 = document.getElementById('footerStep2');
    var badge = document.getElementById('finalisasiBadgeStep');

    if (step1 && step2 && foot1 && foot2) {
        step2.style.display = 'none';
        step1.style.display = 'block';
        foot2.style.setProperty('display', 'none', 'important');
        foot1.style.removeProperty('display');
        foot1.style.display = 'flex';
        if (badge) badge.innerText = 'Tahap 1/2: Verifikasi Slip';
    }
}

function toggleBukaDraft() {
    var box = document.getElementById('boxOpsiDraft');
    if (box) {
        box.style.display = (box.style.display === 'none') ? 'block' : 'none';
    }
}

// Reset modal finalisasi ke Step 1 setiap kali modal dibuka
document.addEventListener("DOMContentLoaded", function() {
    var modalFinEl = document.getElementById('modalFinalisasiGaji');
    if (modalFinEl) {
        modalFinEl.addEventListener('show.bs.modal', function () {
            goToFinalisasiStep1();
            var chk = document.getElementById('checkVerifikasiGaji');
            if (chk) {
                chk.checked = false;
                toggleFinalisasiStep1Btn();
            }
        });
    }
});

// Otomatis buka kembali modal jika baru saja menambah/menghapus item rincian
<?php if ($this->session->flashdata('open_slip_id')): ?>
document.addEventListener("DOMContentLoaded", function() {
    var openId = <?php echo (int)$this->session->flashdata('open_slip_id'); ?>;
    if (allSlipsData[openId]) {
        openDetailModal(openId);
    }
});
<?php endif; ?>
</script>

<?php include viewPath('includes/footer'); ?>
