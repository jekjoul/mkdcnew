<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <!-- Breadcrumb & Flash Message -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0">Riwayat Slip Penghasilan Saya</h6>
            <span class="text-secondary-light text-sm">Daftar Dokumen Slip Penghasilan Resmi yang Telah Diterbitkan</span>
        </div>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="<?php echo url('gaji_saya') ?>" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:chart-square-bold" class="icon text-lg"></iconify-icon>
                    Laporan Realtime
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium text-secondary-light">Slip Penghasilan</li>
        </ul>
    </div>

    <!-- Tabel Riwayat Slip Gaji -->
    <div class="card basic-data-table">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3 bg-neutral-100">
            <h6 class="text-dark mb-0 d-flex align-items-center gap-2">
                <iconify-icon icon="solar:bill-list-bold" class="text-primary-600 text-xl"></iconify-icon>
                Dokumen Slip Penghasilan Resmi
            </h6>
            <a href="<?php echo url('gaji_saya'); ?>" class="btn btn-sm btn-primary-600 radius-4 px-14 py-7 d-flex align-items-center gap-1">
                <iconify-icon icon="solar:chart-square-bold"></iconify-icon> Buka Laporan Realtime Bulan Ini
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table bordered-table align-middle mb-0" id="dataTable">
                    <thead>
                        <tr>
                            <th width="40">No</th>
                            <th>Nomor Slip</th>
                            <th>Periode Gaji</th>
                            <th>Bulan / Tahun</th>
                            <th class="text-end">Jam KBM</th>
                            <th class="text-end">Transport</th>
                            <th class="text-end">Tunjangan</th>
                            <th class="text-end bg-neutral-100">Total Gaji Bersih</th>
                            <th>Terakhir Diupdate</th>
                            <th class="text-center">Status</th>
                            <th class="text-center" width="130">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($slip_list)): ?>
                            <tr>
                                <td colspan="11" class="text-center py-5 text-muted">
                                    <iconify-icon icon="solar:document-text-broken" class="text-4xl text-secondary-light d-block mb-2"></iconify-icon>
                                    Belum ada slip penghasilan resmi yang diterbitkan untuk akun Anda.
                                    <div class="text-xs mt-1">Slip penghasilan akan muncul di sini setelah bagian penggajian memfinalisasi periode bulanan. Anda dapat memantau aktivitas berjalan di menu <strong>Laporan Realtime</strong>.</div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($slip_list as $s): ?>
                                <?php
                                $total_jp = $s->total_jam_hadir + $s->total_jam_titip_asli + $s->total_jam_pengganti_titip + $s->total_jam_pengganti_penuh;
                                $total_tunj = $s->total_tunjangan_rutin + $s->total_tunjangan_insidental;
                                ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td>
                                        <strong class="text-primary-600"><?php echo html_escape($s->nomor_slip); ?></strong>
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark"><?php echo html_escape($s->nama_periode); ?></span>
                                        <div class="text-xs text-muted"><?php echo date('d/m/Y', strtotime($s->tanggal_mulai)); ?> s/d <?php echo date('d/m/Y', strtotime($s->tanggal_selesai)); ?></div>
                                    </td>
                                    <td><?php echo date('F', mktime(0, 0, 0, $s->bulan, 10)); ?> <?php echo $s->tahun; ?></td>
                                    <td class="text-end"><?php echo $total_jp; ?> JP</td>
                                    <td class="text-end"><?php echo $s->total_hari_transport; ?> Hari</td>
                                    <td class="text-end text-info-600 fw-semibold">Rp <?php echo number_format((float)$total_tunj, 0, ',', '.'); ?></td>
                                    <td class="text-end fw-bold text-dark bg-neutral-100 fs-15">
                                        Rp <?php echo number_format((float)$s->gaji_bersih, 0, ',', '.'); ?>
                                    </td>
                                    <td>
                                        <span class="text-xs text-secondary-light d-inline-flex align-items-center gap-1">
                                            <iconify-icon icon="solar:clock-circle-bold" class="text-primary-600"></iconify-icon>
                                            <?php echo !empty($s->updated_at) ? date('d/m/Y H:i', strtotime($s->updated_at)) . ' WIB' : '-'; ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($s->status_pembayaran === 'Dibayar'): ?>
                                            <span class="badge bg-success-100 text-success-600 px-10 py-5 radius-4">Lunas / Ditransfer</span>
                                        <?php else: ?>
                                            <span class="badge bg-primary-100 text-primary-600 px-10 py-5 radius-4">Siap Bayar</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <a href="<?php echo url('gaji_saya/slip_cetak/' . $s->id_slip); ?>" target="_blank" class="btn btn-sm btn-primary-600 radius-4 px-12 py-6 d-inline-flex align-items-center gap-1">
                                            <iconify-icon icon="solar:printer-bold"></iconify-icon> Cetak Slip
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

<?php include viewPath('includes/footer'); ?>
