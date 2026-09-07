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
                    <a href="<?php echo url('penggajian/periode_kalkulasi/' . $periode->id_periode); ?>" class="btn btn-outline-primary radius-8 px-14 py-8 d-flex align-items-center gap-2" onclick="return confirm('Kalkulasi ulang akan memperbarui jam mengajar, fingerprint, dan template tunjangan. Lanjutkan?')">
                        <iconify-icon icon="solar:refresh-circle-bold" class="text-lg"></iconify-icon> Hitung Ulang Otomatis
                    </a>
                    <button type="button" class="btn btn-outline-warning radius-8 px-14 py-8 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalUbahStatus">
                        <iconify-icon icon="solar:shield-check-bold" class="text-lg"></iconify-icon> Ubah Status Periode
                    </button>
                    <a href="<?php echo url('penggajian/slip_cetak_massal/' . $periode->id_periode); ?>" target="_blank" class="btn btn-secondary radius-8 px-14 py-8 d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:printer-bold" class="text-lg"></iconify-icon> Cetak Semua Slip
                    </a>
                    <a href="<?php echo url('penggajian/export_excel/' . $periode->id_periode); ?>" class="btn btn-success radius-8 px-14 py-8 d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:file-download-bold" class="text-lg"></iconify-icon> Export Excel (CSV)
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
                            $total_penerimaan = (float)$s->gaji_pokok + $total_honor_kbm + (float)$s->honor_transport + (float)$s->honor_literasi + (float)$s->total_tunjangan_rutin + (float)$s->total_tunjangan_insidental;
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <strong class="text-dark"><?php echo html_escape($s->nama_ptk . ($s->gelar_belakang ? ', ' . $s->gelar_belakang : '')); ?></strong>
                                    <div class="d-flex align-items-center gap-1 mt-1">
                                        <span class="badge bg-<?php echo ($s->penugasan === 'TAS') ? 'warning' : 'primary'; ?>-100 text-<?php echo ($s->penugasan === 'TAS') ? 'warning' : 'primary'; ?>-600 text-xs">
                                            <?php echo html_escape($s->penugasan); ?>
                                        </span>
                                        <span class="text-xs text-muted"><?php echo $s->nomor_slip; ?></span>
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
                                        <button type="button" class="btn btn-sm btn-primary-600 text-white radius-8 px-12 py-6 d-flex align-items-center gap-1 shadow-sm" title="Lihat Rincian Seluruh Sumber Gaji & Kelola Tunjangan Insidental" onclick="openDetailModal(<?php echo $s->id_slip; ?>)">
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
                    $total_penerimaan = (float)$s->gaji_pokok + $total_honor_kbm + (float)$s->honor_transport + (float)$s->honor_literasi + (float)$s->total_tunjangan_rutin + (float)$s->total_tunjangan_insidental;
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
                                        <span><?php echo $s->nomor_slip; ?></span>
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

<!-- Modal Ubah Status Periode -->
<div class="modal fade" id="modalUbahStatus" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning-600 text-white">
                <h6 class="modal-title text-white">Ubah Status Periode Penggajian</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?php echo url('penggajian/periode_status/' . $periode->id_periode); ?>" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Status Penggajian</label>
                        <select name="status" class="form-select" required>
                            <option value="Draft" <?php echo ($periode->status === 'Draft') ? 'selected' : ''; ?>>Draft (Masih dalam proses rekap / koreksi)</option>
                            <option value="Final" <?php echo ($periode->status === 'Final') ? 'selected' : ''; ?>>Final (Terkunci & siap dibayarkan)</option>
                            <option value="Dibayarkan" <?php echo ($periode->status === 'Dibayarkan') ? 'selected' : ''; ?>>Dibayarkan (Telah ditransfer / dibayar lunas)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Tanggal Pembayaran</label>
                        <input type="date" name="tanggal_pembayaran" class="form-control" value="<?php echo $periode->tanggal_pembayaran ?: date('Y-m-d'); ?>">
                    </div>
                    <div class="alert alert-warning text-sm mb-0">
                        Status <strong>Final</strong> dan <strong>Dibayarkan</strong> akan membuka akses slip gaji kepada masing-masing guru & pegawai di portal PTK.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning-600 px-24 text-white">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Rincian Seluruh Sumber Gaji & Tunjangan Insidental -->
<div class="modal fade" id="modalRincianSlip" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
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

                <!-- 2. KEGIATAN LITERASI -->
                <div class="p-16 radius-8 bg-neutral-100 border border-neutral-300 mb-24">
                    <div class="d-flex align-items-center justify-content-between mb-12">
                        <span class="fw-bold text-dark text-sm text-uppercase d-flex align-items-center gap-1">
                            <iconify-icon icon="solar:book-bookmark-bold" class="text-primary-600 text-base"></iconify-icon>
                            2. Kegiatan Literasi
                        </span>
                    </div>
                    <form action="<?php echo url('penggajian/update_literasi_slip'); ?>" method="POST" class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <input type="hidden" name="id_periode" value="<?php echo $periode->id_periode; ?>">
                        <input type="hidden" name="id_slip" id="literasi_form_id_slip" value="">
                        
                        <div>
                            <span class="fw-semibold text-dark text-sm d-block">Input Jumlah Kegiatan Literasi</span>
                            <span class="text-xs text-muted">Isi atau sesuaikan jumlah hari/kegiatan literasi yang diikuti pegawai ini dalam periode penggajian</span>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <div class="input-group input-group-sm" style="width: 240px;">
                                <span class="input-group-text bg-white text-dark fw-semibold">Literasi:</span>
                                <input type="number" name="total_hari_literasi" id="literasi_input_total_hari" class="form-control text-center fw-bold" min="0" value="0" placeholder="0" required oninput="calcLiterasiTotalLive()">
                                <span class="input-group-text bg-white">Hari/Keg</span>
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary-600 radius-4 d-flex align-items-center gap-1 shadow-sm">
                                <iconify-icon icon="solar:diskette-bold"></iconify-icon> Simpan Literasi
                            </button>
                        </div>
                    </form>
                    <div class="text-xs text-muted mt-2 ms-1" id="literasi_info_rate">
                        * Rate Honor Literasi: <strong>Rp 0 / Hari</strong> (Total Honor Literasi: <span id="literasi_info_total" class="fw-bold text-success-600">Rp 0</span>)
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
                                    Tambah Tunjangan Insidental / Potongan Baru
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
                                    <iconify-icon icon="solar:diskette-bold" class="text-base"></iconify-icon> Simpan Tunjangan Insidental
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

    // 2. Render Tunjangan Insidental & Potongan Tersimpan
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
                    '<td><span class="badge ' + badgeClass + '">' + (isPlus ? 'Tunj. Insidental' : 'Potongan') + '</span></td>' +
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
        htmlInsidental = '<tr><td colspan="5" class="text-center text-muted fst-italic py-3">Belum ada tunjangan insidental atau potongan yang tersimpan untuk PTK ini. Gunakan form di bawah untuk menambahkan.</td></tr>';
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
                '<option value="Tunjangan_Insidental">&#x2795; Tunj. Insidental</option>' +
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
