<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <!-- Breadcrumb & Flash Message -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0">Pengaturan Tarif Penggajian</h6>
            <span class="text-secondary-light text-sm">Konfigurasi Tarif Jam Pelajaran, Titip Tugas, Transport Default, Literasi, & Master Tunjangan</span>
        </div>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="<?php echo url('penggajian') ?>" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:wallet-money-bold" class="icon text-lg"></iconify-icon>
                    Penggajian
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium text-secondary-light">Pengaturan</li>
        </ul>
    </div>

    <?php if ($this->session->flashdata('alert')): ?>
        <div class="alert alert-<?php echo $this->session->flashdata('alert_type') ?: 'info'; ?> alert-dismissible fade show" role="alert">
            <?php echo $this->session->flashdata('alert'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="row gy-4">
        <!-- Kolom Kiri: Form Pengaturan Tarif Per Lembaga -->
        <div class="col-lg-7">
            <div class="card border">
                <div class="card-header bg-neutral-100 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:dollar-minimalistic-bold" class="text-primary-600 text-xl"></iconify-icon>
                        <h6 class="text-dark mb-0">Tarif Honor Mengajar Per Lembaga</h6>
                    </div>
                    <span class="badge bg-primary-50 text-primary-600 border border-primary-100 text-xs">SMP, SMA & Ponpes</span>
                </div>
                <div class="card-body">
                    <form action="<?php echo url('penggajian/pengaturan_simpan'); ?>" method="POST" id="formTarifLembaga">
                        
                        <!-- Nav Tabs Lembaga -->
                        <ul class="nav nav-pills mb-3 gap-2" id="pills-tab-tarif" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active px-16 py-8 radius-8 d-flex align-items-center gap-2" id="tab-smp" data-bs-toggle="pill" data-bs-target="#content-smp" type="button" role="tab">
                                    <span class="badge bg-primary-600 text-white">SMP</span>
                                    <span>SMPMK (Rp <?php echo number_format((float)($tarif['rate_jam_hadir_smp'] ?? 5000), 0, ',', '.'); ?>)</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link px-16 py-8 radius-8 d-flex align-items-center gap-2" id="tab-sma" data-bs-toggle="pill" data-bs-target="#content-sma" type="button" role="tab">
                                    <span class="badge bg-success-600 text-white">SMA</span>
                                    <span>SMAMK (Rp <?php echo number_format((float)($tarif['rate_jam_hadir_sma'] ?? 7000), 0, ',', '.'); ?>)</span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link px-16 py-8 radius-8 d-flex align-items-center gap-2" id="tab-ponpes" data-bs-toggle="pill" data-bs-target="#content-ponpes" type="button" role="tab">
                                    <span class="badge bg-info-600 text-white">Ponpes</span>
                                    <span>Pondok (Rp <?php echo number_format((float)($tarif['rate_jam_hadir_ponpes'] ?? 5000), 0, ',', '.'); ?>)</span>
                                </button>
                            </li>
                        </ul>

                        <div class="tab-content border radius-8 p-16 bg-light mb-4" id="pills-tabContentTarif">
                            <!-- TAB 1: SMP -->
                            <div class="tab-pane fade show active" id="content-smp" role="tabpanel">
                                <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                                    <h6 class="text-sm fw-bold text-dark mb-0">Tarif Mengajar SMP Miftahul Khoer</h6>
                                    <span class="text-xs text-muted">Default: Rp 5.000 / Jam Pelajaran</span>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold text-xs">Honor Hadir Mengajar Penuh (Rp / JP)</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" name="rate_jam_hadir_smp" id="rate_hadir_smp" class="form-control" value="<?php echo (float)($tarif['rate_jam_hadir_smp'] ?? 5000); ?>" required min="0" oninput="autoCalcTarif('smp')">
                                    </div>
                                    <span class="text-xs text-muted">Tarif jika guru hadir mengajar kelas SMP sesuai jadwal.</span>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold text-xs">Titip Tugas - Guru Asli (50%)</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" name="rate_jam_titip_guru_smp" id="rate_titip_guru_smp" class="form-control" value="<?php echo (float)($tarif['rate_jam_titip_guru_smp'] ?? 2500); ?>" required min="0">
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold text-xs">Titip Tugas - Pengganti (50%)</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" name="rate_jam_titip_pengganti_smp" id="rate_titip_pengganti_smp" class="form-control" value="<?php echo (float)($tarif['rate_jam_titip_pengganti_smp'] ?? 2500); ?>" required min="0">
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label fw-semibold text-xs">Inval Penuh - Pengganti (100%)</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" name="rate_jam_inval_penuh_smp" id="rate_inval_smp" class="form-control" value="<?php echo (float)($tarif['rate_jam_inval_penuh_smp'] ?? 5000); ?>" required min="0">
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 2: SMA -->
                            <div class="tab-pane fade" id="content-sma" role="tabpanel">
                                <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                                    <h6 class="text-sm fw-bold text-dark mb-0">Tarif Mengajar SMA Miftahul Khoer</h6>
                                    <span class="text-xs text-muted">Default: Rp 7.000 / Jam Pelajaran</span>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold text-xs">Honor Hadir Mengajar Penuh (Rp / JP)</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" name="rate_jam_hadir_sma" id="rate_hadir_sma" class="form-control" value="<?php echo (float)($tarif['rate_jam_hadir_sma'] ?? 7000); ?>" required min="0" oninput="autoCalcTarif('sma')">
                                    </div>
                                    <span class="text-xs text-muted">Tarif jika guru hadir mengajar kelas SMA sesuai jadwal.</span>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold text-xs">Titip Tugas - Guru Asli (50%)</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" name="rate_jam_titip_guru_sma" id="rate_titip_guru_sma" class="form-control" value="<?php echo (float)($tarif['rate_jam_titip_guru_sma'] ?? 3500); ?>" required min="0">
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold text-xs">Titip Tugas - Pengganti (50%)</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" name="rate_jam_titip_pengganti_sma" id="rate_titip_pengganti_sma" class="form-control" value="<?php echo (float)($tarif['rate_jam_titip_pengganti_sma'] ?? 3500); ?>" required min="0">
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label fw-semibold text-xs">Inval Penuh - Pengganti (100%)</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" name="rate_jam_inval_penuh_sma" id="rate_inval_sma" class="form-control" value="<?php echo (float)($tarif['rate_jam_inval_penuh_sma'] ?? 7000); ?>" required min="0">
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 3: PONPES -->
                            <div class="tab-pane fade" id="content-ponpes" role="tabpanel">
                                <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                                    <h6 class="text-sm fw-bold text-dark mb-0">Tarif Mengajar Pondok Pesantren</h6>
                                    <span class="text-xs text-muted">Default: Rp 5.000 / Jam Pelajaran</span>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold text-xs">Honor Hadir Mengajar Penuh (Rp / JP)</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" name="rate_jam_hadir_ponpes" id="rate_hadir_ponpes" class="form-control" value="<?php echo (float)($tarif['rate_jam_hadir_ponpes'] ?? 5000); ?>" required min="0" oninput="autoCalcTarif('ponpes')">
                                    </div>
                                    <span class="text-xs text-muted">Tarif jika ustadz/guru hadir mengajar di Pondok Pesantren.</span>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold text-xs">Titip Tugas - Guru Asli (50%)</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" name="rate_jam_titip_guru_ponpes" id="rate_titip_guru_ponpes" class="form-control" value="<?php echo (float)($tarif['rate_jam_titip_guru_ponpes'] ?? 2500); ?>" required min="0">
                                        </div>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label fw-semibold text-xs">Titip Tugas - Pengganti (50%)</label>
                                        <div class="input-group input-group-sm">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" name="rate_jam_titip_pengganti_ponpes" id="rate_titip_pengganti_ponpes" class="form-control" value="<?php echo (float)($tarif['rate_jam_titip_pengganti_ponpes'] ?? 2500); ?>" required min="0">
                                        </div>
                                    </div>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label fw-semibold text-xs">Inval Penuh - Pengganti (100%)</label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" name="rate_jam_inval_penuh_ponpes" id="rate_inval_ponpes" class="form-control" value="<?php echo (float)($tarif['rate_jam_inval_penuh_ponpes'] ?? 5000); ?>" required min="0">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Pengaturan Transport & Literasi -->
                        <div class="border radius-8 p-16 mb-4">
                            <h6 class="text-sm fw-bold text-dark mb-3 border-bottom pb-2">Tarif Kehadiran Transport, Piket & Literasi</h6>
                            <div class="row">
                                <div class="col-md-3 mb-3">
                                    <label class="form-label fw-semibold text-xs">
                                        Honor Transport Kehadiran (Rp / Hari)
                                    </label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" name="rate_transport_default" class="form-control" value="<?php echo (float)$tarif['rate_transport_default']; ?>" required min="0">
                                    </div>
                                    <span class="text-xs text-muted">Dihitung otomatis presensi fingerprint.</span>
                                </div>

                                <div class="col-md-3 mb-3">
                                    <label class="form-label fw-semibold text-xs">
                                        Honor Petugas Piket (Rp / Hari)
                                    </label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" name="rate_piket_default" class="form-control" value="<?php echo (float)($tarif['rate_piket_default'] ?? 7000); ?>" required min="0">
                                    </div>
                                    <span class="text-xs text-muted">Honor ceklis piket harian guru & TAS.</span>
                                </div>

                                <div class="col-md-3 mb-3">
                                    <label class="form-label fw-semibold text-xs">
                                        Honor Literasi Pagi (Rp / Sesi)
                                    </label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" name="rate_literasi_pagi_default" class="form-control" value="<?php echo (float)($tarif['rate_literasi_pagi_default'] ?? ($tarif['rate_literasi_default'] ?? 7000)); ?>" required min="0">
                                    </div>
                                    <span class="text-xs text-muted">Honor sesi literasi pagi guru & pegawai.</span>
                                </div>

                                <div class="col-md-3 mb-3">
                                    <label class="form-label fw-semibold text-xs">
                                        Honor Literasi Siang (Rp / Sesi)
                                    </label>
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" name="rate_literasi_siang_default" class="form-control" value="<?php echo (float)($tarif['rate_literasi_siang_default'] ?? ($tarif['rate_literasi_default'] ?? 7000)); ?>" required min="0">
                                    </div>
                                    <span class="text-xs text-muted">Honor sesi literasi siang guru & pegawai.</span>
                                </div>
                                <input type="hidden" name="rate_literasi_default" value="<?php echo (float)($tarif['rate_literasi_default'] ?? 7000); ?>">
                            </div>
                        </div>

                        <!-- Pengaturan Rekening Utama Payroll (Sumber Transfer Bank) -->
                        <div class="border radius-8 p-16 mb-4 bg-white">
                            <div class="d-flex align-items-center gap-2 mb-3 border-bottom pb-2">
                                <iconify-icon icon="solar:card-bold" class="text-primary-600 text-lg"></iconify-icon>
                                <h6 class="text-sm fw-bold text-dark mb-0">Rekening Utama Payroll (Sumber Dana Transfer)</h6>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold text-xs">Nama Bank</label>
                                    <input type="text" name="rekening_utama_bank" class="form-control form-control-sm" value="<?php echo htmlspecialchars($tarif['rekening_utama_bank'] ?? 'Bank BJB'); ?>" placeholder="Contoh: Bank BJB">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold text-xs">Nomor Rekening</label>
                                    <input type="text" name="rekening_utama_nomor" class="form-control form-control-sm" value="<?php echo htmlspecialchars($tarif['rekening_utama_nomor'] ?? ''); ?>" placeholder="Nomor Rekening Sumber">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold text-xs">Atas Nama Rekening</label>
                                    <input type="text" name="rekening_utama_nama" class="form-control form-control-sm" value="<?php echo htmlspecialchars($tarif['rekening_utama_nama'] ?? 'Yayasan Miftahul Khoer El-Istohary'); ?>" placeholder="Nama pemilik rekening">
                                </div>
                            </div>
                            <small class="text-muted d-block mt-2">
                                <iconify-icon icon="solar:info-circle-bold" class="text-primary-600 align-middle"></iconify-icon>
                                Rekening ini digunakan sebagai sumber transfer pada Lembar 1 Surat Pengantar Bank BJB dan informasi header lampiran daftar transfer.
                            </small>
                        </div>

                        <!-- Pengaturan Kode Surat Registrasi Slip Gaji -->
                        <div class="border radius-8 p-16 mb-4 bg-white">
                            <div class="d-flex align-items-center gap-2 mb-3 border-bottom pb-2">
                                <iconify-icon icon="solar:hashtag-bold" class="text-primary-600 text-lg"></iconify-icon>
                                <h6 class="text-sm fw-bold text-dark mb-0">Kode Surat Keluar untuk Slip Gaji</h6>
                            </div>
                            <div class="mb-2">
                                <label class="form-label fw-semibold text-xs">Pilih Kode Surat Registrasi Slip Gaji</label>
                                <select name="id_kode_surat_slip" class="form-select form-select-sm">
                                    <?php if (!empty($kode_surat_list)): ?>
                                        <?php foreach ($kode_surat_list as $ks): ?>
                                            <option value="<?php echo $ks->id_kode_surat; ?>" <?php echo ((int)($tarif['id_kode_surat_slip'] ?? 0) === (int)$ks->id_kode_surat || (empty($tarif['id_kode_surat_slip']) && $ks->nama_jenis === 'Slip Gaji/Honor')) ? 'selected' : ''; ?>>
                                                [<?php echo htmlspecialchars($ks->kode_jenis); ?>] <?php echo htmlspecialchars($ks->nama_jenis); ?> - <?php echo htmlspecialchars($ks->kode_lembaga); ?> (Format: <?php echo htmlspecialchars($ks->format_nomor); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </select>
                                <small class="text-muted d-block mt-2">
                                    <iconify-icon icon="solar:info-circle-bold" class="text-primary-600 align-middle"></iconify-icon>
                                    Saat periode penggajian <strong>difinalisasi</strong>, setiap slip gaji akan otomatis diberi nomor resmi dan <strong>didaftarkan ke Buku Surat Keluar</strong> menggunakan kode surat ini.
                                </small>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary-600 px-24 radius-8 d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:diskette-bold" class="text-lg"></iconify-icon>
                            Simpan Pengaturan Tarif Seluruh Lembaga
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Master Tunjangan Tambahan -->
        <div class="col-lg-6">
            <div class="card border">
                <div class="card-header bg-neutral-100 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:medal-ribbons-star-bold" class="text-warning-600 text-xl"></iconify-icon>
                        <h6 class="text-dark mb-0">Master Jenis Tunjangan</h6>
                    </div>
                    <button type="button" class="btn btn-sm btn-success-600 radius-4 px-10 py-5 d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalTambahMasterTunjangan">
                        <iconify-icon icon="solar:add-circle-bold"></iconify-icon> Tambah Master
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table bordered-table align-middle mb-0">
                            <thead class="bg-neutral-200">
                                <tr>
                                    <th>Nama Tunjangan</th>
                                    <th>Kategori</th>
                                    <th class="text-end">Nominal Default</th>
                                    <th class="text-center" width="80">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($master_tunjangan)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center py-3 text-muted">Belum ada master tunjangan.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($master_tunjangan as $mt): ?>
                                        <tr>
                                            <td>
                                                <strong class="text-dark"><?php echo html_escape($mt->nama_tunjangan); ?></strong>
                                                <?php if (!empty($mt->keterangan)): ?>
                                                    <div class="text-xs text-muted"><?php echo html_escape($mt->keterangan); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-<?php echo ($mt->kategori === 'Rutin') ? 'info' : 'warning'; ?>-100 text-<?php echo ($mt->kategori === 'Rutin') ? 'info' : 'warning'; ?>-600">
                                                    <?php echo $mt->kategori; ?>
                                                </span>
                                            </td>
                                            <td class="text-end fw-semibold">
                                                Rp <?php echo number_format((float)$mt->nominal_default, 0, ',', '.'); ?>
                                            </td>
                                            <td class="text-center">
                                                <a href="<?php echo url('penggajian/master_tunjangan_hapus/' . $mt->id); ?>" class="btn btn-sm btn-outline-danger p-1" onclick="return confirm('Hapus jenis tunjangan ini?')" title="Hapus">
                                                    <iconify-icon icon="solar:trash-bin-trash-bold"></iconify-icon>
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

<!-- Modal Tambah Master Tunjangan -->
<div class="modal fade" id="modalTambahMasterTunjangan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-success-600 text-white">
                <h6 class="modal-title text-white">Tambah Master Jenis Tunjangan</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?php echo url('penggajian/master_tunjangan_simpan'); ?>" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama Tunjangan <span class="text-danger">*</span></label>
                        <input type="text" name="nama_tunjangan" class="form-control" placeholder="Contoh: Tugas Tambahan Wakasek" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kategori <span class="text-danger">*</span></label>
                        <select name="kategori" class="form-select" required>
                            <option value="Rutin">Rutin (Tetap setiap bulan, contoh: Wakasek, Operator, Bendahara, MBG)</option>
                            <option value="Insidental">Tambahan / Kegiatan (Opsional / per kegiatan, contoh: Panitia Asesmen, Rapat Bulanan)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nominal Default (Rp)</label>
                        <input type="number" name="nominal_default" class="form-control" placeholder="Contoh: 250000" value="0" min="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Keterangan</label>
                        <input type="text" name="keterangan" class="form-control" placeholder="Deskripsi singkat">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success-600 px-24">Simpan Master Tunjangan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function autoCalcTarif(kode) {
    const hadir = parseFloat(document.getElementById('rate_hadir_' + kode).value) || 0;
    const titip = Math.round(hadir / 2);
    document.getElementById('rate_titip_guru_' + kode).value = titip;
    document.getElementById('rate_titip_pengganti_' + kode).value = titip;
    document.getElementById('rate_inval_' + kode).value = hadir;
}
</script>

<?php include viewPath('includes/footer'); ?>
