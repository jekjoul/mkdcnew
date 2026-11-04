<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <!-- Breadcrumb & Flash Message -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <h6 class="fw-semibold mb-0">Penggajian Guru & Pegawai</h6>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="<?php echo url('') ?>" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                    Dashboard
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium text-secondary-light">Penggajian</li>
        </ul>
    </div>

    <?php if ($this->session->flashdata('alert')): ?>
        <div class="alert alert-<?php echo $this->session->flashdata('alert_type') ?: 'info'; ?> alert-dismissible fade show" role="alert">
            <?php echo $this->session->flashdata('alert'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Statistik Ringkasan -->
    <div class="row gy-4 mb-24">
        <div class="col-xxl-3 col-sm-6">
            <div class="card p-3 shadow-none radius-8 border h-100 bg-neutral-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="w-50-px h-50-px bg-primary-100 text-primary-600 rounded-circle d-flex justify-content-center align-items-center text-2xl">
                        <iconify-icon icon="solar:wallet-money-bold"></iconify-icon>
                    </div>
                    <div>
                        <span class="text-secondary-light text-sm d-block mb-1">Pengeluaran Periode Ini</span>
                        <h5 class="text-primary-600 fw-bold mb-0">Rp <?php echo number_format($periode_ini ? (float)$periode_ini->total_pengeluaran : 0, 0, ',', '.'); ?></h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-3 col-sm-6">
            <div class="card p-3 shadow-none radius-8 border h-100 bg-neutral-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="w-50-px h-50-px bg-info-100 text-info-600 rounded-circle d-flex justify-content-center align-items-center text-2xl">
                        <iconify-icon icon="solar:calendar-date-bold"></iconify-icon>
                    </div>
                    <div>
                        <span class="text-secondary-light text-sm d-block mb-1">Status Bulan Ini</span>
                        <h6 class="mb-0">
                            <?php if ($periode_ini): ?>
                                <span class="badge bg-<?php echo $periode_ini->status === 'Dibayarkan' ? 'success' : ($periode_ini->status === 'Final' ? 'primary' : 'warning'); ?>-100 text-<?php echo $periode_ini->status === 'Dibayarkan' ? 'success' : ($periode_ini->status === 'Final' ? 'primary' : 'warning'); ?>-600 px-10 py-5 radius-4 fs-13">
                                    <?php echo html_escape($periode_ini->nama_periode); ?> (<?php echo $periode_ini->status; ?>)
                                </span>
                            <?php else: ?>
                                <span class="badge bg-secondary-100 text-secondary-600 px-10 py-5 radius-4 fs-13">Belum Ada Periode</span>
                            <?php endif; ?>
                        </h6>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-3 col-sm-6">
            <div class="card p-3 shadow-none radius-8 border h-100 bg-neutral-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="w-50-px h-50-px bg-success-100 text-success-600 rounded-circle d-flex justify-content-center align-items-center text-2xl">
                        <iconify-icon icon="solar:users-group-rounded-bold"></iconify-icon>
                    </div>
                    <div>
                        <span class="text-secondary-light text-sm d-block mb-1">Jumlah PTK (Guru & TAS)</span>
                        <h5 class="mb-0"><?php echo $total_ptk; ?> Orang</h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-3 col-sm-6">
            <div class="card p-3 shadow-none radius-8 border h-100 bg-neutral-100">
                <div class="d-flex align-items-center gap-3">
                    <div class="w-50-px h-50-px bg-warning-100 text-warning-600 rounded-circle d-flex justify-content-center align-items-center text-2xl">
                        <iconify-icon icon="solar:clock-circle-bold"></iconify-icon>
                    </div>
                    <div>
                        <span class="text-secondary-light text-sm d-block mb-1">Tarif JP Masuk / Titip</span>
                        <h6 class="mb-0">Rp <?php echo number_format($tarif['rate_jam_hadir'], 0, ',', '.'); ?> / Rp <?php echo number_format($tarif['rate_jam_titip_guru'], 0, ',', '.'); ?></h6>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Riwayat Periode Penggajian -->
    <div class="card basic-data-table">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3 bg-neutral-100 py-12 px-20">
            <h6 class="text-dark mb-0 d-flex align-items-center gap-2">
                <iconify-icon icon="solar:bill-list-bold" class="text-primary-600 text-xl"></iconify-icon>
                Daftar Periode Penggajian Bulanan
            </h6>
            <button type="button" class="btn btn-sm btn-success-600 radius-8 px-16 py-8 d-flex align-items-center gap-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalBuatPeriode">
                <iconify-icon icon="solar:add-circle-bold" class="text-lg"></iconify-icon> Buat Periode Gaji Baru
            </button>
        </div>
        <div class="card-body p-0 p-md-20">
            <!-- Tampilan Desktop (Tabel Utama) -->
            <div class="table-responsive d-none d-md-block">
                <table class="table bordered-table mb-0" id="dataTable">
                    <thead>
                        <tr>
                            <th width="40">No</th>
                            <th>Nama Periode</th>
                            <th>Bulan / Tahun</th>
                            <th>Rentang Tanggal</th>
                            <th>Total Pengeluaran</th>
                            <th>Rincian Penerima</th>
                            <th>Tanggal Pembayaran</th>
                            <th>Terakhir Diupdate</th>
                            <th class="text-center">Status</th>
                            <th class="text-center" width="160">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($periode_list)): ?>
                            <tr>
                                <td colspan="10" class="text-center py-4 text-muted">
                                    Belum ada periode penggajian. Silakan klik tombol <strong>"Buat Periode Gaji Baru"</strong> di atas.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($periode_list as $p): ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td>
                                        <a href="<?php echo url('penggajian/periode_detail/' . $p->id_periode); ?>" class="fw-bold text-primary-600 hover-text-primary">
                                            <?php echo html_escape($p->nama_periode); ?>
                                        </a>
                                        <?php if (!empty($p->keterangan)): ?>
                                            <div class="text-xs text-muted"><?php echo html_escape($p->keterangan); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('F', mktime(0, 0, 0, $p->bulan, 10)); ?> <?php echo $p->tahun; ?></td>
                                    <td><?php echo date('d/m/Y', strtotime($p->tanggal_mulai)); ?> s/d <?php echo date('d/m/Y', strtotime($p->tanggal_selesai)); ?></td>
                                    <td class="fw-semibold text-dark">Rp <?php echo number_format((float)$p->total_pengeluaran, 0, ',', '.'); ?></td>
                                    <td>
                                        <div class="fw-bold text-dark fs-13"><?php echo (int)($p->total_penerima ?? 0); ?> Orang</div>
                                        <div class="d-flex align-items-center gap-1 mt-1 flex-wrap">
                                            <?php if (!empty($p->total_transfer)): ?>
                                                <span class="badge bg-primary-50 text-primary-700 border border-primary-200 text-xs px-1 py-0.5" title="Distribusi Transfer Bank">
                                                    <iconify-icon icon="solar:card-transfer-bold" class="text-xs"></iconify-icon> <?php echo $p->total_transfer; ?> Rek
                                                </span>
                                            <?php endif; ?>
                                            <?php if (!empty($p->total_tunai)): ?>
                                                <span class="badge bg-neutral-100 text-neutral-700 border border-neutral-300 text-xs px-1 py-0.5" title="Distribusi Tunai">
                                                    <iconify-icon icon="solar:wallet-bold" class="text-xs"></iconify-icon> <?php echo $p->total_tunai; ?> Tunai
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td><?php echo $p->tanggal_pembayaran ? date('d/m/Y', strtotime($p->tanggal_pembayaran)) : '-'; ?></td>
                                    <td>
                                        <span class="text-xs text-secondary-light d-inline-flex align-items-center gap-1">
                                            <iconify-icon icon="solar:clock-circle-bold" class="text-primary-600"></iconify-icon>
                                            <?php echo !empty($p->updated_at) ? date('d/m/Y H:i', strtotime($p->updated_at)) . ' WIB' : '-'; ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($p->status === 'Dibayarkan'): ?>
                                            <span class="badge bg-success-100 text-success-600 px-12 py-6 radius-4">Dibayarkan</span>
                                        <?php elseif ($p->status === 'Final'): ?>
                                            <span class="badge bg-primary-100 text-primary-600 px-12 py-6 radius-4">Final</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-100 text-warning-600 px-12 py-6 radius-4">Draft</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex align-items-center justify-content-center gap-2">
                                            <a href="<?php echo url('penggajian/periode_detail/' . $p->id_periode); ?>" class="btn btn-sm btn-primary-600 radius-4 px-10 py-4 d-inline-flex align-items-center gap-1 text-xs" title="Buka Detail & Rekap Gaji">
                                                <iconify-icon icon="solar:eye-bold"></iconify-icon> Kelola
                                            </a>
                                            <?php if ($p->status !== 'Draft'): ?>
                                                <button type="button" class="btn btn-sm btn-outline-secondary radius-4 px-10 py-4 d-inline-flex align-items-center gap-1 text-xs btn-open-modal-cetak" 
                                                    title="Cetak Dokumen Penggajian"
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#modalCetakPeriode"
                                                    data-id="<?php echo $p->id_periode; ?>"
                                                    data-nama="<?php echo html_escape($p->nama_periode); ?>"
                                                    data-penerima="<?php echo (int)($p->total_penerima ?? 0); ?>"
                                                    data-total="Rp <?php echo number_format((float)$p->total_pengeluaran, 0, ',', '.'); ?>"
                                                    data-url-payroll="<?php echo url('penggajian/cetak_payroll/' . $p->id_periode); ?>"
                                                    data-url-slip="<?php echo url('penggajian/slip_cetak_massal/' . $p->id_periode); ?>"
                                                    data-url-excel="<?php echo url('penggajian/export_excel/' . $p->id_periode); ?>"
                                                    data-url-bank="<?php echo url('penggajian/export_payroll_bank/' . $p->id_periode); ?>">
                                                    <iconify-icon icon="solar:printer-bold"></iconify-icon> Cetak
                                                </button>
                                            <?php else: ?>
                                                <button type="button" class="btn btn-sm btn-outline-secondary radius-4 px-10 py-4 d-inline-flex align-items-center gap-1 text-xs opacity-60" disabled title="Periode masih berstatus Draft. Silakan finalisasi periode gaji terlebih dahulu untuk mencetak/mengunduh dokumen.">
                                                    <iconify-icon icon="solar:lock-bold"></iconify-icon> Terkunci
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Tampilan Mobile (Accordion List Periode) -->
            <div class="accordion d-block d-md-none p-12" id="accordionPeriodeMobile">
                <?php if (empty($periode_list)): ?>
                    <div class="text-center py-4 text-muted">
                        Belum ada periode penggajian. Silakan klik tombol <strong>"Buat Periode Gaji Baru"</strong> di atas.
                    </div>
                <?php else: ?>
                    <?php $idx = 1; foreach ($periode_list as $p): ?>
                        <div class="accordion-item border radius-8 mb-12 overflow-hidden shadow-xs">
                            <h2 class="accordion-header" id="headingPeriode<?php echo $p->id_periode; ?>">
                                <button class="accordion-button <?php echo ($idx > 1) ? 'collapsed' : ''; ?> bg-neutral-50 ps-16 py-12" type="button" data-bs-toggle="collapse" data-bs-target="#collapsePeriode<?php echo $p->id_periode; ?>" aria-expanded="<?php echo ($idx === 1) ? 'true' : 'false'; ?>" aria-controls="collapsePeriode<?php echo $p->id_periode; ?>" style="padding-right: 68px !important;">
                                    <div class="d-flex flex-column flex-grow-1 me-2 overflow-hidden">
                                        <div class="d-flex align-items-center justify-content-between mb-1">
                                            <span class="fw-bold text-dark text-sm text-truncate me-2"><?php echo html_escape($p->nama_periode); ?></span>
                                            <?php if ($p->status === 'Dibayarkan'): ?>
                                                <span class="badge bg-success-100 text-success-600 px-8 py-4 radius-4 text-xs flex-shrink-0">Dibayarkan</span>
                                            <?php elseif ($p->status === 'Final'): ?>
                                                <span class="badge bg-primary-100 text-primary-600 px-8 py-4 radius-4 text-xs flex-shrink-0">Final</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning-100 text-warning-600 px-8 py-4 radius-4 text-xs flex-shrink-0">Draft</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="d-flex align-items-center justify-content-between text-xs text-muted">
                                            <span><?php echo date('d/m/Y', strtotime($p->tanggal_mulai)); ?> - <?php echo date('d/m/Y', strtotime($p->tanggal_selesai)); ?></span>
                                            <span class="fw-bold text-primary-600 flex-shrink-0 ms-2">Rp <?php echo number_format((float)$p->total_pengeluaran, 0, ',', '.'); ?></span>
                                        </div>
                                    </div>
                                </button>
                            </h2>
                            <div id="collapsePeriode<?php echo $p->id_periode; ?>" class="accordion-collapse collapse <?php echo ($idx === 1) ? 'show' : ''; ?>" aria-labelledby="headingPeriode<?php echo $p->id_periode; ?>" data-bs-parent="#accordionPeriodeMobile">
                                <div class="accordion-body bg-white p-16 text-xs">
                                    <div class="row g-2 mb-12">
                                        <div class="col-6">
                                            <span class="text-muted d-block">Bulan / Tahun:</span>
                                            <strong class="text-dark"><?php echo date('F', mktime(0, 0, 0, $p->bulan, 10)); ?> <?php echo $p->tahun; ?></strong>
                                        </div>
                                        <div class="col-6">
                                            <span class="text-muted d-block">Tanggal Pembayaran:</span>
                                            <strong class="text-dark"><?php echo $p->tanggal_pembayaran ? date('d/m/Y', strtotime($p->tanggal_pembayaran)) : '-'; ?></strong>
                                        </div>
                                        <div class="col-12 mt-2">
                                            <span class="text-muted d-block">Rentang Tanggal:</span>
                                            <strong class="text-dark"><?php echo date('d/m/Y', strtotime($p->tanggal_mulai)); ?> s/d <?php echo date('d/m/Y', strtotime($p->tanggal_selesai)); ?></strong>
                                        </div>
                                        <div class="col-12 mt-2">
                                            <span class="text-muted d-block">Total Pengeluaran:</span>
                                            <strong class="text-primary-600 fs-14">Rp <?php echo number_format((float)$p->total_pengeluaran, 0, ',', '.'); ?></strong>
                                        </div>
                                        <div class="col-12 mt-2">
                                            <span class="text-muted d-block">Rincian Penerima:</span>
                                            <strong class="text-dark"><?php echo (int)($p->total_penerima ?? 0); ?> Orang</strong>
                                            <span class="text-muted">(Transfer: <?php echo (int)($p->total_transfer ?? 0); ?> | Tunai: <?php echo (int)($p->total_tunai ?? 0); ?>)</span>
                                        </div>
                                        <div class="col-12 mt-2">
                                            <span class="text-muted d-block">Terakhir Diupdate:</span>
                                            <span class="text-secondary-light d-inline-flex align-items-center gap-1">
                                                <iconify-icon icon="solar:clock-circle-bold" class="text-primary-600"></iconify-icon>
                                                <?php echo !empty($p->updated_at) ? date('d/m/Y H:i', strtotime($p->updated_at)) . ' WIB' : '-'; ?>
                                            </span>
                                        </div>
                                        <?php if (!empty($p->keterangan)): ?>
                                            <div class="col-12 mt-2">
                                                <span class="text-muted d-block">Keterangan:</span>
                                                <span class="text-dark"><?php echo html_escape($p->keterangan); ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="d-flex gap-2 pt-2 border-top">
                                        <a href="<?php echo url('penggajian/periode_detail/' . $p->id_periode); ?>" class="btn btn-sm btn-primary-600 w-50 radius-6 py-6 d-flex align-items-center justify-content-center gap-1 fw-medium text-xs">
                                            <iconify-icon icon="solar:eye-bold" class="text-sm"></iconify-icon> Kelola Gaji
                                        </a>
                                        <?php if ($p->status !== 'Draft'): ?>
                                            <button type="button" class="btn btn-sm btn-outline-secondary w-50 radius-6 py-6 d-flex align-items-center justify-content-center gap-1 fw-medium text-xs btn-open-modal-cetak"
                                                data-bs-toggle="modal" 
                                                data-bs-target="#modalCetakPeriode"
                                                data-id="<?php echo $p->id_periode; ?>"
                                                data-nama="<?php echo html_escape($p->nama_periode); ?>"
                                                data-penerima="<?php echo (int)($p->total_penerima ?? 0); ?>"
                                                data-total="Rp <?php echo number_format((float)$p->total_pengeluaran, 0, ',', '.'); ?>"
                                                data-url-payroll="<?php echo url('penggajian/cetak_payroll/' . $p->id_periode); ?>"
                                                data-url-slip="<?php echo url('penggajian/slip_cetak_massal/' . $p->id_periode); ?>"
                                                data-url-excel="<?php echo url('penggajian/export_excel/' . $p->id_periode); ?>"
                                                data-url-bank="<?php echo url('penggajian/export_payroll_bank/' . $p->id_periode); ?>">
                                                <iconify-icon icon="solar:printer-bold" class="text-sm"></iconify-icon> Cetak / Unduh
                                            </button>
                                        <?php else: ?>
                                            <button type="button" class="btn btn-sm btn-outline-secondary w-50 radius-6 py-6 d-flex align-items-center justify-content-center gap-1 fw-medium text-xs opacity-60" disabled title="Periode masih berstatus Draft. Silakan finalisasi periode gaji terlebih dahulu.">
                                                <iconify-icon icon="solar:lock-bold" class="text-sm"></iconify-icon> Terkunci
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php $idx++; endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        </div>
    </div>
</div>

<!-- Modal Buat Periode Gaji Baru -->
<div class="modal fade" id="modalBuatPeriode" tabindex="-1" aria-labelledby="modalBuatPeriodeLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary-600 text-white">
                <h6 class="modal-title text-white" id="modalBuatPeriodeLabel">Buat Periode Penggajian Baru</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?php echo url('penggajian/periode_simpan'); ?>" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Periode <span class="text-danger">*</span></label>
                        <input type="text" name="nama_periode" class="form-control" placeholder="Contoh: September 2026" required value="<?php echo date('F Y'); ?>">
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label fw-semibold">Bulan <span class="text-danger">*</span></label>
                            <select name="bulan" class="form-select" required>
                                <?php for ($m = 1; $m <= 12; $m++): ?>
                                    <option value="<?php echo $m; ?>" <?php echo ($m == date('n')) ? 'selected' : ''; ?>>
                                        <?php echo date('F', mktime(0, 0, 0, $m, 10)); ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label fw-semibold">Tahun <span class="text-danger">*</span></label>
                            <input type="number" name="tahun" class="form-control" required value="<?php echo date('Y'); ?>">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-3">
                            <label class="form-label fw-semibold">Tanggal Mulai <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_mulai" class="form-control" required value="<?php echo date('Y-m-01'); ?>">
                        </div>
                        <div class="col-6 mb-3">
                            <label class="form-label fw-semibold">Tanggal Selesai <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_selesai" class="form-control" required value="<?php echo date('Y-m-t'); ?>">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Keterangan / Catatan</label>
                        <textarea name="keterangan" class="form-control" rows="2" placeholder="Catatan opsional untuk periode ini"></textarea>
                    </div>
                    <div class="alert alert-info text-sm mb-0">
                        <iconify-icon icon="solar:info-circle-bold" class="me-1"></iconify-icon>
                        Setelah periode dibuat, sistem akan otomatis melakukan kalkulasi awal mengagregasi seluruh ceklis KBM, absensi fingerprint, dan template tunjangan guru/pegawai.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-600 px-24">Simpan & Hitung Gaji</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Cetak & Ekspor Dokumen Penggajian -->
<div class="modal fade" id="modalCetakPeriode" tabindex="-1" aria-labelledby="modalCetakPeriodeLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content radius-12 border-0 shadow">
            <div class="modal-header bg-neutral-100 py-14 px-20 border-bottom">
                <div>
                    <h6 class="modal-title fw-bold text-dark d-flex align-items-center gap-2 mb-0" id="modalCetakPeriodeLabel">
                        <iconify-icon icon="solar:printer-bold" class="text-warning-600 text-xl"></iconify-icon>
                        Cetak & Ekspor Dokumen Penggajian
                    </h6>
                    <span class="text-xs text-secondary-light" id="modalCetakSubjudul">Periode: -</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-20">
                <!-- Info Ringkas Periode -->
                <div class="p-12 radius-8 bg-neutral-50 border mb-16 d-flex align-items-center justify-content-between text-xs">
                    <div>
                        <span class="text-muted d-block">Total Penerima:</span>
                        <strong class="text-dark fs-13" id="modalCetakPenerima">0 Orang</strong>
                    </div>
                    <div class="text-end border-start ps-3">
                        <span class="text-muted d-block">Total Beban Anggaran:</span>
                        <strong class="text-primary-600 fs-14 fw-bold" id="modalCetakTotal">Rp 0</strong>
                    </div>
                </div>

                <!-- Pilihan 1: Cetak Payroll (Bank & Arsip) -->
                <div class="card border radius-8 mb-12 shadow-none hover-border-warning transition-2">
                    <div class="card-body p-14 d-flex align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="w-44-px h-44-px bg-warning-100 text-warning-700 rounded-circle d-flex justify-content-center align-items-center text-xl flex-shrink-0">
                                <iconify-icon icon="solar:card-transfer-bold"></iconify-icon>
                            </div>
                            <div>
                                <h6 class="fs-14 fw-bold text-dark mb-1">Cetak Payroll (Bank & Arsip)</h6>
                                <p class="text-xs text-muted mb-0">Daftar honor, tunjangan, potongan & rekening transfer bank</p>
                            </div>
                        </div>
                        <a href="#" id="modalBtnPayroll" target="_blank" class="btn btn-sm btn-warning-600 text-white radius-6 px-14 py-7 flex-shrink-0 fw-semibold d-inline-flex align-items-center gap-1 shadow-xs">
                            <iconify-icon icon="solar:printer-bold"></iconify-icon> Buka Payroll
                        </a>
                    </div>
                </div>

                <!-- Pilihan 2: Cetak Semua Slip Gaji -->
                <div class="card border radius-8 mb-12 shadow-none hover-border-secondary transition-2">
                    <div class="card-body p-14 d-flex align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="w-44-px h-44-px bg-secondary-100 text-secondary-700 rounded-circle d-flex justify-content-center align-items-center text-xl flex-shrink-0">
                                <iconify-icon icon="solar:document-text-bold"></iconify-icon>
                            </div>
                            <div>
                                <h6 class="fs-14 fw-bold text-dark mb-1">Cetak Semua Slip Gaji</h6>
                                <p class="text-xs text-muted mb-0">Cetak lembar slip gaji resmi masing-masing PTK secara massal</p>
                            </div>
                        </div>
                        <a href="#" id="modalBtnSlip" target="_blank" class="btn btn-sm btn-secondary radius-6 px-14 py-7 flex-shrink-0 fw-semibold d-inline-flex align-items-center gap-1 shadow-xs">
                            <iconify-icon icon="solar:printer-bold"></iconify-icon> Buka Slip
                        </a>
                    </div>
                </div>

                <!-- Pilihan 3: Export Excel Rekap (.xlsx) -->
                <div class="card border radius-8 mb-0 shadow-none hover-border-success transition-2">
                    <div class="card-body p-14 d-flex align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="w-44-px h-44-px bg-success-100 text-success-700 rounded-circle d-flex justify-content-center align-items-center text-xl flex-shrink-0">
                                <iconify-icon icon="solar:file-download-bold"></iconify-icon>
                            </div>
                            <div>
                                <h6 class="fs-14 fw-bold text-dark mb-1">Export Rekap Excel (.xlsx)</h6>
                                <p class="text-xs text-muted mb-0">Format .xlsx asli (kolom langsung terpisah rapi)</p>
                            </div>
                        </div>
                        <a href="#" id="modalBtnExcel" class="btn btn-sm btn-success-600 text-white radius-6 px-14 py-7 flex-shrink-0 fw-semibold d-inline-flex align-items-center gap-1 shadow-xs">
                            <iconify-icon icon="solar:download-bold"></iconify-icon> Unduh Excel
                        </a>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-10 px-20 bg-neutral-50 border-top justify-content-between">
                <a href="#" id="modalBtnBankCsv" class="btn btn-sm btn-outline-primary radius-6 px-12 py-5 text-xs d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="solar:file-text-bold"></iconify-icon> Format Distribusi Bank (.xlsx)
                </a>
                <button type="button" class="btn btn-sm btn-secondary radius-6 px-16 py-5 text-xs" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const modalCetak = document.getElementById('modalCetakPeriode');
    if (modalCetak) {
        modalCetak.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            if (!button) return;

            const namaPeriode = button.getAttribute('data-nama') || '';
            const penerima    = button.getAttribute('data-penerima') || '0';
            const total       = button.getAttribute('data-total') || 'Rp 0';
            const urlPayroll  = button.getAttribute('data-url-payroll') || '#';
            const urlSlip     = button.getAttribute('data-url-slip') || '#';
            const urlExcel    = button.getAttribute('data-url-excel') || '#';
            const urlBank     = button.getAttribute('data-url-bank') || '#';

            document.getElementById('modalCetakSubjudul').textContent = 'Periode: ' + namaPeriode;
            document.getElementById('modalCetakPenerima').textContent = penerima + ' Orang';
            document.getElementById('modalCetakTotal').textContent = total;

            document.getElementById('modalBtnPayroll').setAttribute('href', urlPayroll);
            document.getElementById('modalBtnSlip').setAttribute('href', urlSlip);
            document.getElementById('modalBtnExcel').setAttribute('href', urlExcel);
            document.getElementById('modalBtnBankCsv').setAttribute('href', urlBank);
        });
    }
});
</script>

<?php include viewPath('includes/footer'); ?>
