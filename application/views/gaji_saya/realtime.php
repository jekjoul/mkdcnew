<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <!-- Breadcrumb & Flash Message -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0">Laporan Detail Realtime Penghasilan</h6>
            <span class="text-secondary-light text-sm">Transparansi Data Mengajar KBM, Pengganti, Absensi Fingerprint, & Estimasi Penghasilan Berjalan</span>
        </div>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="<?php echo url('guru') ?>" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                    Portal PTK
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium text-secondary-light">Laporan Realtime Penghasilan</li>
        </ul>
    </div>

    <!-- Filter Bulan, Tahun, & Pilihan PTK (jika Admin) -->
    <div class="card border mb-24 bg-neutral-100">
        <div class="card-body p-3">
            <form action="<?php echo url('gaji_saya'); ?>" method="GET" class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex flex-wrap align-items-center gap-3">
                    <?php if ($is_admin): ?>
                        <div>
                            <label class="form-label fw-semibold text-xs mb-1 d-block">Pilih Guru / Pegawai:</label>
                            <select name="id_ptk" class="form-select form-select-sm" onchange="this.form.submit()">
                                <?php foreach ($all_ptk as $p): ?>
                                    <option value="<?php echo $p->id_ptk; ?>" <?php echo ($p->id_ptk == $id_ptk) ? 'selected' : ''; ?>>
                                        <?php echo html_escape($p->nama_ptk); ?> (<?php echo $p->penugasan; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div>
                        <label class="form-label fw-semibold text-xs mb-1 d-block">Bulan:</label>
                        <select name="bulan" class="form-select form-select-sm" onchange="this.form.submit()">
                            <?php for ($m = 1; $m <= 12; $m++): ?>
                                <option value="<?php echo $m; ?>" <?php echo ($m == $bulan) ? 'selected' : ''; ?>>
                                    <?php echo date('F', mktime(0, 0, 0, $m, 10)); ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div>
                        <label class="form-label fw-semibold text-xs mb-1 d-block">Tahun:</label>
                        <input type="number" name="tahun" class="form-control form-control-sm w-90-px" value="<?php echo $tahun; ?>" onchange="this.form.submit()">
                    </div>

                    <div class="align-self-end">
                        <button type="submit" class="btn btn-sm btn-primary-600 radius-4 px-16 py-7">
                            Tampilkan Data
                        </button>
                    </div>
                </div>

                <div class="align-self-end">
                    <a href="<?php echo url('gaji_saya/slip'); ?>" class="btn btn-sm btn-outline-primary radius-4 px-14 py-7 d-flex align-items-center gap-1">
                        <iconify-icon icon="solar:bill-list-bold"></iconify-icon> Lihat Slip Penghasilan Resmi Saya
                    </a>
                </div>
            </form>
        </div>
    </div>

    <?php if (!$ptk || !$realtime): ?>
        <div class="card p-5 text-center">
            <iconify-icon icon="solar:user-cross-bold" class="text-secondary-light text-5xl mb-2"></iconify-icon>
            <h6 class="text-secondary-light mb-1">Data PTK Tidak Ditemukan</h6>
            <p class="text-muted text-sm">Akun Anda saat ini belum terhubung dengan data PTK (Guru / Pegawai). Silakan hubungi operator atau administrator.</p>
        </div>
    <?php else: ?>

        <!-- Banner Profil Singkat & Notifikasi Transparansi -->
        <div class="card border mb-24 radius-8">
            <div class="card-body p-3">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="w-48-px h-48-px bg-primary-100 text-primary-600 rounded-circle d-flex justify-content-center align-items-center text-2xl fw-bold">
                            <?php echo strtoupper(substr($ptk->nama_ptk, 0, 1)); ?>
                        </div>
                        <div>
                            <h6 class="mb-0 fw-bold text-dark">
                                <?php echo html_escape($ptk->nama_ptk . ($ptk->gelar_belakang ? ', ' . $ptk->gelar_belakang : '')); ?>
                            </h6>
                            <div class="d-flex flex-wrap align-items-center gap-2 text-xs text-muted mt-1">
                                <span class="badge bg-primary-50 text-primary-600 border border-primary-100"><?php echo html_escape($ptk->penugasan); ?></span>
                                <span>NIY: <?php echo html_escape($ptk->niy ?: '-'); ?></span>
                                <span>Status: <?php echo html_escape($ptk->status_pegawai); ?></span>
                                <?php if (!empty($ptk->nomor_rekening)): ?>
                                    <span>Rek: <?php echo html_escape($ptk->nama_bank ?: 'Bank'); ?> - <?php echo html_escape($ptk->nomor_rekening); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="text-end">
                        <span class="badge bg-success-50 text-success-600 border border-success-200 px-12 py-6 radius-4">
                            <iconify-icon icon="solar:pulse-2-bold" class="me-1"></iconify-icon>
                            Status Data: Live Realtime
                        </span>
                        <div class="text-xs text-muted mt-1">Periode: 1 s/d <?php echo date('t', strtotime($realtime['start_date'])); ?> <?php echo date('F Y', strtotime($realtime['start_date'])); ?></div>
                        <div class="text-xs text-primary-600 fw-medium mt-1 d-flex align-items-center justify-content-end gap-1">
                            <iconify-icon icon="solar:clock-circle-bold"></iconify-icon>
                            Terakhir Diupdate: 
                            <?php if (!empty($realtime['last_update_kbm'])): ?>
                                <strong><?php echo date('d M Y, H:i', strtotime($realtime['last_update_kbm'])); ?> WIB</strong>
                            <?php else: ?>
                                <span class="text-muted fw-normal">Belum ada input pembelajaran</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kartu Ringkasan Akumulasi Live -->
        <div class="row gy-3 mb-24">
            <!-- 1. Estimasi Total Honor Berjalan -->
            <div class="col-xxl-3 col-sm-6">
                <div class="card p-3 shadow-none radius-8 border h-100 bg-primary-600 text-white">
                    <div class="d-flex align-items-center gap-3">
                        <div class="w-48-px h-48-px bg-white bg-opacity-25 rounded-circle d-flex justify-content-center align-items-center text-2xl">
                            <iconify-icon icon="solar:wallet-money-bold"></iconify-icon>
                        </div>
                        <div>
                            <span class="text-white text-xs d-block mb-1">Estimasi Total Penghasilan Berjalan</span>
                            <h5 class="text-white mb-0">Rp <?php echo number_format($realtime['estimasi_total'], 0, ',', '.'); ?></h5>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Honor Jam KBM (Hadir Sendiri) -->
            <div class="col-xxl-3 col-sm-6">
                <div class="card p-3 shadow-none radius-8 border h-100 bg-neutral-100">
                    <div class="d-flex align-items-center gap-3">
                        <div class="w-48-px h-48-px bg-success-100 text-success-600 rounded-circle d-flex justify-content-center align-items-center text-2xl">
                            <iconify-icon icon="solar:book-bookmark-bold"></iconify-icon>
                        </div>
                        <div>
                            <span class="text-secondary-light text-xs d-block mb-1">KBM Hadir Sendiri</span>
                            <h6 class="mb-0 fw-bold text-dark"><?php echo $realtime['tot_jam_hadir']; ?> JP</h6>
                            <span class="text-xs text-success-600 fw-semibold">Rp <?php echo number_format($realtime['honor_jam_hadir'], 0, ',', '.'); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Honor Menjadi Guru/TAS Pengganti -->
            <div class="col-xxl-3 col-sm-6">
                <div class="card p-3 shadow-none radius-8 border h-100 bg-neutral-100">
                    <div class="d-flex align-items-center gap-3">
                        <div class="w-48-px h-48-px bg-warning-100 text-warning-600 rounded-circle d-flex justify-content-center align-items-center text-2xl">
                            <iconify-icon icon="solar:hand-shake-bold"></iconify-icon>
                        </div>
                        <div>
                            <span class="text-secondary-light text-xs d-block mb-1">Menjadi Pengganti KBM</span>
                            <h6 class="mb-0 fw-bold text-dark"><?php echo ($realtime['tot_jam_pengganti_titip'] + $realtime['tot_jam_pengganti_penuh']); ?> JP</h6>
                            <span class="text-xs text-warning-600 fw-semibold">Rp <?php echo number_format($realtime['honor_pengganti_titip'] + $realtime['honor_pengganti_penuh'], 0, ',', '.'); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. Transport Fingerprint & Literasi -->
            <div class="col-xxl-3 col-sm-6">
                <div class="card p-3 shadow-none radius-8 border h-100 bg-neutral-100">
                    <div class="d-flex align-items-center gap-3">
                        <div class="w-48-px h-48-px bg-info-100 text-info-600 rounded-circle d-flex justify-content-center align-items-center text-2xl">
                            <iconify-icon icon="solar:fingerprint-bold"></iconify-icon>
                        </div>
                        <div>
                            <span class="text-secondary-light text-xs d-block mb-1">Transport & Literasi</span>
                            <h6 class="mb-0 fw-bold text-dark">Tap: <?php echo $realtime['tot_hari_transport']; ?> Hari | Lit: <?php echo ($realtime['tot_hari_literasi_pagi'] ?? 0) . 'P/' . ($realtime['tot_hari_literasi_siang'] ?? 0) . 'S'; ?></h6>
                            <span class="text-xs text-info-600 fw-semibold">Rp <?php echo number_format($realtime['honor_transport'] + $realtime['honor_literasi'], 0, ',', '.'); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tunjangan Rutin Tetap Jika Ada -->
        <?php if (!empty($realtime['tunjangan_rutin']) || (float)$realtime['gaji_pokok'] > 0): ?>
            <div class="card border mb-24 bg-info-50 border-info-200">
                <div class="card-body p-3">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:star-bold" class="text-info-600 text-xl"></iconify-icon>
                            <span class="fw-semibold text-dark text-sm">Gaji Pokok & Tunjangan Tetap Bulan Ini:</span>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            <?php if ((float)$realtime['gaji_pokok'] > 0): ?>
                                <span class="badge bg-white text-dark border">
                                    Gaji Pokok: <strong>Rp <?php echo number_format((float)$realtime['gaji_pokok'], 0, ',', '.'); ?></strong>
                                </span>
                            <?php endif; ?>
                            <?php foreach ($realtime['tunjangan_rutin'] as $tr): ?>
                                <span class="badge bg-white text-info-700 border">
                                    <?php echo html_escape($tr->nama_tunjangan); ?>: <strong>Rp <?php echo number_format((float)$tr->nominal, 0, ',', '.'); ?></strong>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- ===============================================================
             TABEL 1: RINCIAN JAM MENGAJAR KBM (SENDIRI & GURU PENGGANTI)
             =============================================================== -->
        <div class="card border mb-24">
            <div class="card-header bg-neutral-100 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:calendar-date-bold" class="text-primary-600 text-xl"></iconify-icon>
                    <h6 class="text-dark mb-0">Rincian Jam Mengajar KBM Bulan Ini (Log Ceklis)</h6>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <?php if (!empty($realtime['kbm_per_lembaga'])): ?>
                        <?php foreach ($realtime['kbm_per_lembaga'] as $lem): ?>
                            <?php if ($lem['total_jam'] > 0): ?>
                                <span class="badge bg-white text-dark border shadow-sm">
                                    <?php echo html_escape($lem['nama']); ?>: <strong><?php echo $lem['total_jam']; ?> JP</strong> (Rp <?php echo number_format($lem['total_honor'], 0, ',', '.'); ?>)
                                </span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <span class="badge bg-primary-100 text-primary-600">
                        Total: <?php echo (count($realtime['kbm_asli']) + count($realtime['kbm_pengganti'])); ?> Jam Pelajaran
                    </span>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table bordered-table align-middle mb-0">
                        <thead class="bg-neutral-200">
                            <tr>
                                <th width="40" class="text-center">No</th>
                                <th width="120">Tanggal & Hari</th>
                                <th width="80" class="text-center">Slot JP</th>
                                <th>Kelas / Rombel</th>
                                <th>Mata Pelajaran</th>
                                <th>Peran Anda</th>
                                <th width="180">Status Kehadiran</th>
                                <th width="140" class="text-end">Honor (Rp)</th>
                                <th>Keterangan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($realtime['kbm_asli']) && empty($realtime['kbm_pengganti'])): ?>
                                <tr>
                                    <td colspan="9" class="text-center py-4 text-muted">
                                        Belum ada rekaman ceklis jam mengajar KBM untuk Anda pada bulan ini.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php $no = 1; ?>
                                <!-- 1. Sebagai Guru Pengampu Asli -->
                                <?php foreach ($realtime['kbm_asli'] as $ka): ?>
                                    <tr>
                                        <td class="text-center"><?php echo $no++; ?></td>
                                        <td>
                                            <strong><?php echo date('d-m-Y', strtotime($ka->tanggal)); ?></strong>
                                            <div class="text-xs text-muted"><?php echo date('l', strtotime($ka->tanggal)); ?></div>
                                        </td>
                                        <td class="text-center fw-bold">
                                            <span class="badge bg-primary-50 text-primary-600 border border-primary-100">
                                                JP <?php echo $ka->slot_ke; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong><?php echo html_escape($ka->nama_rombel); ?></strong>
                                            <span class="badge bg-neutral-200 text-dark text-xs ms-1"><?php echo html_escape($ka->nama_lembaga_singkat ?: ($ka->bentuk_pendidikan ?: 'SMP')); ?></span>
                                        </td>
                                        <td><?php echo html_escape($ka->nama_mapel); ?></td>
                                        <td>
                                            <span class="badge bg-primary-100 text-primary-600">Pengampu Asli</span>
                                        </td>
                                        <td>
                                            <?php if ($ka->status_kehadiran === 'Hadir'): ?>
                                                <span class="badge bg-success-100 text-success-600">&#x2705; Hadir Mengajar</span>
                                            <?php elseif ($ka->status_kehadiran === 'Titip_Tugas'): ?>
                                                <span class="badge bg-warning-100 text-warning-600">&#x1F91D; Titip Tugas (50%)</span>
                                                <?php if (!empty($ka->nama_pengganti)): ?>
                                                    <div class="text-xs text-muted mt-1">Dititip ke: <?php echo html_escape($ka->nama_pengganti); ?></div>
                                                <?php endif; ?>
                                            <?php elseif ($ka->status_kehadiran === 'Diganti_Penuh'): ?>
                                                <span class="badge bg-secondary-100 text-secondary-600">&#x1F504; Diganti Penuh</span>
                                                <?php if (!empty($ka->nama_pengganti)): ?>
                                                    <div class="text-xs text-muted mt-1">Diganti oleh: <?php echo html_escape($ka->nama_pengganti); ?></div>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="badge bg-danger-100 text-danger-600">&#x274C; <?php echo $ka->status_kehadiran; ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end fw-bold text-success-600">
                                            Rp <?php echo number_format((float)$ka->honor_ptk_asli, 0, ',', '.'); ?>
                                        </td>
                                        <td class="text-xs text-muted"><?php echo html_escape($ka->catatan ?: '-'); ?></td>
                                    </tr>
                                <?php endforeach; ?>

                                <!-- 2. Saat Menjadi Guru/TAS Pengganti -->
                                <?php foreach ($realtime['kbm_pengganti'] as $kp): ?>
                                    <tr style="background-color: #fffbeb;">
                                        <td class="text-center"><?php echo $no++; ?></td>
                                        <td>
                                            <strong><?php echo date('d-m-Y', strtotime($kp->tanggal)); ?></strong>
                                            <div class="text-xs text-muted"><?php echo date('l', strtotime($kp->tanggal)); ?></div>
                                        </td>
                                        <td class="text-center fw-bold">
                                            <span class="badge bg-warning-50 text-warning-700 border border-warning-200">
                                                JP <?php echo $kp->slot_ke; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <strong><?php echo html_escape($kp->nama_rombel); ?></strong>
                                            <span class="badge bg-neutral-200 text-dark text-xs ms-1"><?php echo html_escape($kp->nama_lembaga_singkat ?: ($kp->bentuk_pendidikan ?: 'SMP')); ?></span>
                                        </td>
                                        <td><?php echo html_escape($kp->nama_mapel); ?></td>
                                        <td>
                                            <span class="badge bg-warning-600 text-white">&#x1F91D; Guru/TAS Pengganti</span>
                                            <div class="text-xs text-muted mt-1">Menggantikan: <?php echo html_escape($kp->nama_guru_asli); ?></div>
                                        </td>
                                        <td>
                                            <?php if ($kp->status_kehadiran === 'Titip_Tugas'): ?>
                                                <span class="badge bg-warning-100 text-warning-700">Titip Tugas (Bagian Pengganti 50%)</span>
                                            <?php else: ?>
                                                <span class="badge bg-success-100 text-success-700">Inval Penuh (100%)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end fw-bold text-warning-700">
                                            Rp <?php echo number_format((float)$kp->honor_ptk_pengganti, 0, ',', '.'); ?>
                                        </td>
                                        <td class="text-xs text-muted"><?php echo html_escape($kp->catatan ?: 'Menggantikan'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ===============================================================
             TABEL 2: LOG HARIAN PRESENSI FINGERPRINT & LITERASI
             =============================================================== -->
        <div class="card border mb-24">
            <div class="card-header bg-neutral-100 d-flex flex-wrap align-items-center justify-content-between gap-2">
                <div class="d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:fingerprint-bold" class="text-info-600 text-xl"></iconify-icon>
                    <h6 class="text-dark mb-0">Log Kehadiran Fingerprint (Transport) & Literasi Bulan Ini</h6>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <span class="badge bg-success-100 text-success-600">Transport: <?php echo $realtime['tot_hari_transport']; ?> Hari (Rp <?php echo number_format($realtime['honor_transport'], 0, ',', '.'); ?>)</span>
                    <span class="badge bg-warning-100 text-warning-800">Lit. Pagi: <?php echo $realtime['tot_hari_literasi_pagi'] ?? 0; ?> Sesi (Rp <?php echo number_format($realtime['honor_literasi_pagi'] ?? 0, 0, ',', '.'); ?>)</span>
                    <span class="badge bg-info-100 text-info-700">Lit. Siang: <?php echo $realtime['tot_hari_literasi_siang'] ?? 0; ?> Sesi (Rp <?php echo number_format($realtime['honor_literasi_siang'] ?? 0, 0, ',', '.'); ?>)</span>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table bordered-table align-middle mb-0">
                        <thead class="bg-neutral-200">
                            <tr>
                                <th width="40" class="text-center">No</th>
                                <th width="130">Tanggal</th>
                                <th>Hari</th>
                                <th>Status Fingerprint</th>
                                <th width="140" class="text-center">Honor Transport</th>
                                <th width="130" class="text-center">Literasi Pagi</th>
                                <th width="130" class="text-center">Literasi Siang</th>
                                <th>Catatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $start_ts = strtotime($realtime['start_date']);
                            $end_ts   = strtotime($realtime['end_date']);
                            $today_ts = strtotime(date('Y-m-d'));
                            $no = 1;
                            $has_rows = false;

                            for ($t = $start_ts; $t <= $end_ts; $t += 86400):
                                $tgl_str = date('Y-m-d', $t);
                                $hari_str = date('l', $t);
                                $kehadiran = $realtime['kehadiran_map'][$tgl_str] ?? null;

                                // Tampilkan hanya hari yang ada catatan hadir transport atau literasi, atau hari kerja yang sudah lewat
                                if (!$kehadiran && $t > $today_ts) continue;
                                $has_rows = true;
                            ?>
                                <tr>
                                    <td class="text-center"><?php echo $no++; ?></td>
                                    <td><strong><?php echo date('d-m-Y', $t); ?></strong></td>
                                    <td><?php echo $hari_str; ?></td>
                                    <td>
                                        <?php if ($kehadiran && $kehadiran->hadir_transport == 1): ?>
                                            <span class="badge bg-success-100 text-success-600">
                                                <iconify-icon icon="solar:check-circle-bold" class="me-1"></iconify-icon> Terdeteksi Masuk
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-neutral-200 text-muted">Tidak Ada Tap</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($kehadiran && $kehadiran->hadir_transport == 1): ?>
                                            <span class="fw-bold text-success-600">
                                                Rp <?php echo number_format($realtime['rate_transport'], 0, ',', '.'); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($kehadiran && (!empty($kehadiran->hadir_literasi_pagi) || (empty($kehadiran->hadir_literasi_siang) && !empty($kehadiran->hadir_literasi)))): ?>
                                            <span class="fw-bold text-warning-800">
                                                Rp <?php echo number_format($realtime['rate_literasi_pagi'] ?? $realtime['rate_literasi'], 0, ',', '.'); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($kehadiran && !empty($kehadiran->hadir_literasi_siang)): ?>
                                            <span class="fw-bold text-info-700">
                                                Rp <?php echo number_format($realtime['rate_literasi_siang'] ?? $realtime['rate_literasi'], 0, ',', '.'); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-xs text-muted"><?php echo html_escape($kehadiran ? $kehadiran->catatan : '-'); ?></td>
                                </tr>
                            <?php endfor; ?>

                            <?php if (!$has_rows): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-3 text-muted">Belum ada data kehadiran bulan ini.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Panduan Verifikasi Mandiri -->
        <div class="alert alert-warning d-flex align-items-center gap-3 radius-8 border">
            <div class="text-2xl"><iconify-icon icon="solar:shield-warning-bold"></iconify-icon></div>
            <div>
                <strong>Pemberitahuan Transparansi:</strong>
                <p class="mb-0 text-sm">
                    Laporan ini disajikan secara realtime agar Bapak/Ibu guru dan pegawai dapat mengecek kesesuaian jam mengajar, penugasan pengganti, dan absensi fingerprint setiap hari. Apabila terdapat ketidaksesuaian data (misalnya jam mengajar pengganti belum tercatat atau scan fingerprint tidak terbaca), mohon segera menyampaikan konfirmasi kepada bagian penggajian sebelum tanggal tutup periode.
                </p>
            </div>
        </div>

    <?php endif; ?>
</div>

<?php include viewPath('includes/footer'); ?>
