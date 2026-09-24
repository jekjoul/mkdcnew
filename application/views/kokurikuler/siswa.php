<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <div class="card mb-4">
        <div class="card-header bg-warning-900 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h6 class="mb-0 text-light d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:users-group-two-rounded-bold" class="text-xl"></iconify-icon>
                    Daftar Siswa Kokurikuler: <?php echo html_escape($koku->nama_kokurikuler) ?>
                </h6>
                <small class="text-white-50">Siswa aktif yang terdaftar otomatis dari rombel sasaran</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="<?php echo url('kokurikuler/sync_siswa/' . $koku->id_kokurikuler) ?>" class="btn btn-sm btn-light text-primary-900 fw-bold d-inline-flex align-items-center gap-1" onclick="return confirm('Sinkronkan seluruh siswa aktif rombel ke kegiatan ini?')">
                    <iconify-icon icon="solar:restart-bold" class="text-primary-600"></iconify-icon> Sinkronkan Siswa Rombel
                </a>
                <a href="<?php echo url('kokurikuler/detail/' . $koku->id_kokurikuler) ?>" class="btn btn-sm btn-success text-white fw-bold d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="solar:clipboard-check-bold"></iconify-icon> Input Nilai
                </a>
                <a href="<?php echo url('kokurikuler') ?>" class="btn btn-sm btn-secondary">Kembali</a>
            </div>
        </div>
        <div class="card-body">

            <!-- Detail Kartu Informasi Kokurikuler -->
            <div class="row g-3 mb-24">
                <div class="col-md-4">
                    <div class="p-16 radius-8 bg-neutral-50 border">
                        <span class="text-xs text-secondary-light d-block mb-1">Tahun Pelajaran / Semester</span>
                        <strong class="text-primary-900"><?php echo html_escape($tp ? ($tp->tahun_pelajaran . ' (' . $tp->semester . ')') : 'Semua Tahun Pelajaran') ?></strong>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-16 radius-8 bg-neutral-50 border">
                        <span class="text-xs text-secondary-light d-block mb-1">Penanggung Jawab / Koordinator</span>
                        <strong class="text-primary-900"><?php echo html_escape($pj ? $pj->nama_ptk : 'Belum ditentukan') ?></strong>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="p-16 radius-8 bg-neutral-50 border">
                        <span class="text-xs text-secondary-light d-block mb-1">Guru Pembimbing / Fasilitator</span>
                        <strong class="text-primary-900"><?php echo !empty($pembimbing_names) ? html_escape(implode(', ', $pembimbing_names)) : 'Belum ditentukan' ?></strong>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table bordered-table align-middle" id="dataTableAnggota">
                    <thead>
                        <tr class="bg-neutral-100">
                            <th width="40" class="text-center">No</th>
                            <th>Nama Siswa</th>
                            <th>NISN</th>
                            <th>NIPD</th>
                            <th>Rombel</th>
                            <th>Nilai Saat Ini</th>
                            <th class="text-center">Status Siswa</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($anggota as $s): ?>
                            <tr>
                                <td class="text-center fw-semibold"><?php echo $no++ ?></td>
                                <td>
                                    <span class="fw-bold text-primary-900 d-block"><?php echo html_escape($s->nama_siswa) ?></span>
                                </td>
                                <td><?php echo html_escape($s->nisn ?: '-') ?></td>
                                <td><?php echo html_escape($s->nipd ?: '-') ?></td>
                                <td>
                                    <span class="badge bg-info-50 text-info-700 border border-info-200 text-xs font-semibold">
                                        <?php echo html_escape($s->rombel ?: '-') ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-success-50 text-success-700 border border-success-200 text-xs fw-bold">
                                        <?php echo html_escape($s->nilai ?: 'Baik') ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-success-100 text-success-800 radius-4 text-xs font-semibold">
                                        <?php echo html_escape($s->status_keaktifan ?: 'Aktif') ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($anggota)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-secondary py-32">
                                    <iconify-icon icon="solar:users-group-two-rounded-linear" class="text-4xl text-neutral-400 d-block mb-8"></iconify-icon>
                                    Belum ada siswa yang masuk. Silakan klik tombol <strong>"Sinkronkan Siswa Rombel"</strong> di atas.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>
<script>
    let table = new DataTable('#dataTableAnggota');
</script>
