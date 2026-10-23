<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <h6 class="fw-semibold mb-0">Pengaturan Ceklis Mapel Rapor PTS</h6>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="<?php echo url('') ?>" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                    Dashboard
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">
                <a href="<?php echo url('nilai_siswa') ?>" class="hover-text-primary">Nilai Siswa</a>
            </li>
            <li>-</li>
            <li class="fw-medium">
                <a href="<?php echo url('nilai_siswa/persentase_rapor_pts') ?>" class="hover-text-primary">Persentase PTS</a>
            </li>
            <li>-</li>
            <li class="fw-medium text-secondary-light">Ceklis Mapel PTS</li>
        </ul>
    </div>

    <?php if ($this->session->flashdata('alert')): ?>
        <div class="alert alert-<?php echo $this->session->flashdata('alert-type') ?: 'info'; ?> alert-dismissible fade show" role="alert">
            <?php echo $this->session->flashdata('alert'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Info Banner -->
    <div class="alert alert-primary bg-primary-50 border border-primary-200 text-primary-900 rounded-12 p-16 mb-24 d-flex align-items-start gap-3">
        <iconify-icon icon="solar:info-circle-bold" class="text-2xl text-primary-600 flex-shrink-0 mt-2"></iconify-icon>
        <div>
            <h6 class="text-primary-800 fw-bold mb-1 text-sm">Fungsi Ceklis Pencetakan Mapel Rapor Tengah Semester (PTS/STS)</h6>
            <ul class="mb-0 text-xs ps-3 text-secondary-light" style="line-height: 1.6;">
                <li><strong class="text-success-700">Mapel Dicentang (Aktif PTS):</strong> Dicetak pada lembar Rapor PTS siswa dan <strong>diperhitungkan</strong> dalam kalkulasi persentase keterisian nilai dan status deskripsi capaian rapor PTS.</li>
                <li><strong class="text-danger-700">Mapel Tidak Dicentang (Nonaktif PTS):</strong> Dikecualikan sepenuhnya dari lembar cetak Rapor PTS (misal: <em>Mapel Kepesantrenan / Diniyah</em> yang memiliki rapor tersendiri). <strong>Persentase pengisian nilai dan deskripsi rapor PTS tidak akan terpengaruh/berkurang</strong> oleh mapel ini.</li>
            </ul>
        </div>
    </div>

    <!-- Nav Tabs: Global vs Per Rombel -->
    <div class="card basic-data-table">
        <div class="card-header border-bottom bg-base py-16 px-24 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <ul class="nav nav-pills custom-nav-pills gap-2" id="tabSettingMapel" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo ($id_pembelajaran == 0) ? 'active' : ''; ?> px-20 py-8 radius-8 text-sm fw-semibold" id="global-tab" data-bs-toggle="pill" data-bs-target="#tab-global" type="button" role="tab">
                        <iconify-icon icon="solar:globe-bold" class="text-base me-1"></iconify-icon>
                        Pengaturan Global (Master Mapel)
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link <?php echo ($id_pembelajaran > 0) ? 'active' : ''; ?> px-20 py-8 radius-8 text-sm fw-semibold" id="rombel-tab" data-bs-toggle="pill" data-bs-target="#tab-rombel" type="button" role="tab">
                        <iconify-icon icon="solar:users-group-two-rounded-bold" class="text-base me-1"></iconify-icon>
                        Pengaturan Khusus per Rombel / Kelas
                    </button>
                </li>
            </ul>

            <div class="d-flex align-items-center gap-2">
                <a href="<?php echo url('nilai_siswa/persentase_rapor_pts' . ($id_pembelajaran > 0 ? '/' . $id_pembelajaran : '')); ?>" class="btn btn-outline-secondary btn-sm radius-8 px-14 py-8 d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="solar:chart-2-bold" class="text-base"></iconify-icon>
                    Lihat Persentase PTS
                </a>
            </div>
        </div>

        <div class="card-body p-24">
            <div class="tab-content" id="tabSettingMapelContent">

                <!-- ============================================================== -->
                <!-- TAB 1: PENGATURAN GLOBAL -->
                <!-- ============================================================== -->
                <div class="tab-pane fade <?php echo ($id_pembelajaran == 0) ? 'show active' : ''; ?>" id="tab-global" role="tabpanel">
                    <form method="POST" action="<?php echo url('nilai_siswa/simpan_setting_mapel_rapor_pts'); ?>" id="formMapelGlobal">
                        <input type="hidden" name="scope" value="global">

                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-16 pb-16 border-bottom">
                            <div>
                                <h6 class="text-md fw-bold mb-1">Daftar Mata Pelajaran Global</h6>
                                <p class="text-xs text-secondary-light mb-0">Menentukan setelan cetak rapor PTS secara umum dan menerapkan serentak ke seluruh kelas.</p>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <button type="button" class="btn btn-sm btn-outline-primary radius-8 px-12 py-6 text-xs" onclick="toggleAllCheckboxes('formMapelGlobal', true)">
                                    <iconify-icon icon="solar:check-read-linear"></iconify-icon> Pilih Semua
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger radius-8 px-12 py-6 text-xs" onclick="toggleAllCheckboxes('formMapelGlobal', false)">
                                    <iconify-icon icon="solar:close-circle-linear"></iconify-icon> Hapus Semua
                                </button>
                                <button type="button" class="btn btn-sm btn-warning text-dark radius-8 px-12 py-6 text-xs fw-semibold" onclick="uncheckPresetKepesantrenan('formMapelGlobal')">
                                    <iconify-icon icon="solar:filter-bold"></iconify-icon> Kecualikan Mapel Kepesantrenan
                                </button>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table bordered-table hover-table align-middle">
                                <thead class="bg-neutral-50 text-neutral-700">
                                    <tr>
                                        <th style="width: 50px;" class="text-center">
                                            <input type="checkbox" class="form-check-input" id="checkAllGlobal" onchange="toggleAllCheckboxes('formMapelGlobal', this.checked)">
                                        </th>
                                        <th style="width: 60px;" class="text-center">No</th>
                                        <th>Nama Mata Pelajaran</th>
                                        <th style="width: 140px;">Kode Singkat</th>
                                        <th style="width: 140px;" class="text-center">Status Master</th>
                                        <th style="width: 180px;" class="text-center">Status Rapor PTS</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($mapel_global)): ?>
                                        <?php $no = 1; foreach ($mapel_global as $mg): ?>
                                            <?php $is_checked = ((int)$mg->cetak_rapor_pts === 1); ?>
                                            <tr class="row-mapel <?php echo $is_checked ? '' : 'bg-neutral-50 text-secondary-light'; ?>" data-nama="<?php echo html_escape(strtolower($mg->nama_mapel)); ?>">
                                                <td class="text-center">
                                                    <input type="checkbox" name="mapel_pts[]" value="<?php echo $mg->id_mapel; ?>" class="form-check-input check-mapel" <?php echo $is_checked ? 'checked' : ''; ?> onchange="updateRowState(this)">
                                                </td>
                                                <td class="text-center text-xs text-secondary-light"><?php echo $no++; ?></td>
                                                <td>
                                                    <span class="fw-semibold text-neutral-800 text-sm"><?php echo html_escape($mg->nama_mapel); ?></span>
                                                    <?php if (stripos($mg->nama_mapel, 'pesantren') !== false || stripos($mg->nama_mapel, 'diniyah') !== false): ?>
                                                        <span class="badge bg-warning-100 text-warning-800 border border-warning-200 text-xxs ms-1">Kepesantrenan</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-xs"><?php echo html_escape($mg->mapel_singkat ?: '-'); ?></td>
                                                <td class="text-center">
                                                    <?php if ($mg->status == 1): ?>
                                                        <span class="badge bg-success-50 text-success-700 border border-success-200 text-xxs">Aktif</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-neutral-100 text-neutral-600 border border-neutral-200 text-xxs">Nonaktif</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center status-badge-cell">
                                                    <?php if ($is_checked): ?>
                                                        <span class="badge bg-success-50 text-success-700 border border-success-200 text-xs px-10 py-4 d-inline-flex align-items-center gap-1">
                                                            <iconify-icon icon="solar:check-circle-bold"></iconify-icon> Dicetak di PTS
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger-50 text-danger-700 border border-danger-200 text-xs px-10 py-4 d-inline-flex align-items-center gap-1">
                                                            <iconify-icon icon="solar:slash-circle-bold"></iconify-icon> Dikecualikan
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-24 text-secondary-light">Tidak ada data mata pelajaran.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-20 pt-16 border-top d-flex justify-content-between align-items-center flex-wrap gap-3">
                            <span class="text-xs text-secondary-light">
                                <iconify-icon icon="solar:shield-check-bold" class="text-success-600"></iconify-icon>
                                Menyimpan pengaturan global akan mensinkronkan status cetak PTS ke seluruh rombel aktif.
                            </span>
                            <button type="submit" class="btn btn-primary-600 radius-8 px-20 py-10 d-inline-flex align-items-center gap-2 fw-semibold">
                                <iconify-icon icon="solar:diskette-bold" class="text-lg"></iconify-icon>
                                Simpan Pengaturan Global (Terapkan ke Seluruh Kelas)
                            </button>
                        </div>
                    </form>
                </div>

                <!-- ============================================================== -->
                <!-- TAB 2: PENGATURAN PER ROMBEL / KELAS -->
                <!-- ============================================================== -->
                <div class="tab-pane fade <?php echo ($id_pembelajaran > 0) ? 'show active' : ''; ?>" id="tab-rombel" role="tabpanel">
                    <!-- Dropdown Pilih Rombel -->
                    <div class="bg-neutral-50 p-16 rounded-12 border border-neutral-200 mb-24">
                        <div class="row g-3 align-items-center">
                            <div class="col-md-6 col-lg-5">
                                <label class="form-label text-xs fw-bold text-neutral-700 mb-1">Pilih Rombel / Kelas Pembelajaran:</label>
                                <select class="form-select form-select-sm radius-8 text-sm fw-semibold" onchange="window.location.href='<?php echo url('nilai_siswa/setting_mapel_rapor_pts/') ?>' + this.value;">
                                    <option value="0">-- Pilih Rombel / Kelas --</option>
                                    <?php foreach ($daftar_pembelajaran as $dp): ?>
                                        <option value="<?php echo $dp->id_pembelajaran; ?>" <?php echo ($dp->id_pembelajaran == $id_pembelajaran) ? 'selected' : ''; ?>>
                                            <?php echo html_escape($dp->nama_lembaga_singkat ?: $dp->nama_lembaga); ?> - <?php echo html_escape($dp->nama_tingkat . ' ' . $dp->nama_rombel); ?> (Semester <?php echo $dp->semester; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php if ($pembelajaran_selected): ?>
                                <div class="col-md-6 col-lg-7">
                                    <div class="d-flex align-items-center justify-content-md-end gap-2 flex-wrap mt-2 mt-md-0">
                                        <span class="badge bg-primary-50 text-primary-700 border border-primary-200 px-12 py-6 text-xs">
                                            Wali Kelas: <?php echo html_escape($pembelajaran_selected->nama_ptk ?: '-'); ?>
                                        </span>
                                        <a href="<?php echo url('nilai_siswa/rapor_tengah_semester/' . $id_pembelajaran); ?>" class="btn btn-sm btn-outline-primary radius-8 px-12 py-6 text-xs d-inline-flex align-items-center gap-1">
                                            <iconify-icon icon="solar:printer-bold"></iconify-icon> Halaman Cetak PTS
                                        </a>
                                        <a href="<?php echo url('nilai_siswa/reset_setting_mapel_rapor_pts/' . $id_pembelajaran); ?>" class="btn btn-sm btn-outline-secondary radius-8 px-12 py-6 text-xs d-inline-flex align-items-center gap-1" onclick="return confirm('Kembalikan pengaturan rombel ini mengikuti pengaturan master global?');">
                                            <iconify-icon icon="solar:restart-bold"></iconify-icon> Reset Ikuti Global
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($id_pembelajaran > 0 && $pembelajaran_selected): ?>
                        <form method="POST" action="<?php echo url('nilai_siswa/simpan_setting_mapel_rapor_pts'); ?>" id="formMapelRombel">
                            <input type="hidden" name="scope" value="rombel">
                            <input type="hidden" name="id_pembelajaran" value="<?php echo $id_pembelajaran; ?>">

                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-16 pb-16 border-bottom">
                                <div>
                                    <h6 class="text-md fw-bold mb-1">Mata Pelajaran di Kelas: <?php echo html_escape($pembelajaran_selected->nama_tingkat . ' ' . $pembelajaran_selected->nama_rombel); ?></h6>
                                    <p class="text-xs text-secondary-light mb-0">Atur khusus jika rombel ini memiliki pengecualian mapel cetak PTS yang berbeda dari kelas lain.</p>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <button type="button" class="btn btn-sm btn-outline-primary radius-8 px-12 py-6 text-xs" onclick="toggleAllCheckboxes('formMapelRombel', true)">
                                        <iconify-icon icon="solar:check-read-linear"></iconify-icon> Pilih Semua
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger radius-8 px-12 py-6 text-xs" onclick="toggleAllCheckboxes('formMapelRombel', false)">
                                        <iconify-icon icon="solar:close-circle-linear"></iconify-icon> Hapus Semua
                                    </button>
                                    <button type="button" class="btn btn-sm btn-warning text-dark radius-8 px-12 py-6 text-xs fw-semibold" onclick="uncheckPresetKepesantrenan('formMapelRombel')">
                                        <iconify-icon icon="solar:filter-bold"></iconify-icon> Kecualikan Mapel Kepesantrenan
                                    </button>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table bordered-table hover-table align-middle">
                                    <thead class="bg-neutral-50 text-neutral-700">
                                        <tr>
                                            <th style="width: 50px;" class="text-center">
                                                <input type="checkbox" class="form-check-input" id="checkAllRombel" onchange="toggleAllCheckboxes('formMapelRombel', this.checked)">
                                            </th>
                                            <th style="width: 60px;" class="text-center">No</th>
                                            <th>Nama Mata Pelajaran</th>
                                            <th>Guru Pengampu</th>
                                            <th style="width: 160px;" class="text-center">Setelan Global</th>
                                            <th style="width: 180px;" class="text-center">Status di Kelas Ini</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($mapel_rombel)): ?>
                                            <?php $no = 1; foreach ($mapel_rombel as $mr): ?>
                                                <?php $is_checked_r = ((int)$mr->cetak_rapor_pts_pm === 1); ?>
                                                <tr class="row-mapel <?php echo $is_checked_r ? '' : 'bg-neutral-50 text-secondary-light'; ?>" data-nama="<?php echo html_escape(strtolower($mr->nama_mapel)); ?>">
                                                    <td class="text-center">
                                                        <input type="checkbox" name="mapel_pts[]" value="<?php echo $mr->id_mapel; ?>" class="form-check-input check-mapel" <?php echo $is_checked_r ? 'checked' : ''; ?> onchange="updateRowState(this)">
                                                    </td>
                                                    <td class="text-center text-xs text-secondary-light"><?php echo $no++; ?></td>
                                                    <td>
                                                        <span class="fw-semibold text-neutral-800 text-sm"><?php echo html_escape($mr->nama_mapel); ?></span>
                                                        <?php if (stripos($mr->nama_mapel, 'pesantren') !== false || stripos($mr->nama_mapel, 'diniyah') !== false): ?>
                                                            <span class="badge bg-warning-100 text-warning-800 border border-warning-200 text-xxs ms-1">Kepesantrenan</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-xs">
                                                        <?php echo html_escape($mr->nama_ptk ?: 'Belum ditentukan'); ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <?php if ((int)$mr->cetak_rapor_pts_m === 1): ?>
                                                            <span class="badge bg-neutral-100 text-neutral-700 border border-neutral-300 text-xxs">Global: Aktif</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-danger-50 text-danger-700 border border-danger-200 text-xxs">Global: Nonaktif</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center status-badge-cell">
                                                        <?php if ($is_checked_r): ?>
                                                            <span class="badge bg-success-50 text-success-700 border border-success-200 text-xs px-10 py-4 d-inline-flex align-items-center gap-1">
                                                                <iconify-icon icon="solar:check-circle-bold"></iconify-icon> Dicetak di PTS
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="badge bg-danger-50 text-danger-700 border border-danger-200 text-xs px-10 py-4 d-inline-flex align-items-center gap-1">
                                                                <iconify-icon icon="solar:slash-circle-bold"></iconify-icon> Dikecualikan
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="6" class="text-center py-24 text-secondary-light">Tidak ada mata pelajaran yang di-plot pada rombel ini.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>

                            <div class="mt-20 pt-16 border-top d-flex justify-content-between align-items-center flex-wrap gap-3">
                                <span class="text-xs text-secondary-light">
                                    Perubahan hanya berlaku untuk kelas <strong><?php echo html_escape($pembelajaran_selected->nama_tingkat . ' ' . $pembelajaran_selected->nama_rombel); ?></strong>.
                                </span>
                                <button type="submit" class="btn btn-primary-600 radius-8 px-20 py-10 d-inline-flex align-items-center gap-2 fw-semibold">
                                    <iconify-icon icon="solar:diskette-bold" class="text-lg"></iconify-icon>
                                    Simpan Pengaturan Rombel Ini
                                </button>
                            </div>
                        </form>
                    <?php else: ?>
                        <div class="text-center py-48 text-secondary-light">
                            <iconify-icon icon="solar:users-group-two-rounded-bold" class="text-5xl text-neutral-400 mb-2"></iconify-icon>
                            <h6 class="text-md fw-bold text-neutral-700 mb-1">Silakan Pilih Rombel Terlebih Dahulu</h6>
                            <p class="text-xs mb-0">Pilih salah satu kelas di dropdown atas untuk mengatur ceklis mapel rapor PTS khusus kelas tersebut.</p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
function toggleAllCheckboxes(formId, checkState) {
    var form = document.getElementById(formId);
    if (!form) return;
    var checkboxes = form.querySelectorAll('.check-mapel');
    checkboxes.forEach(function(cb) {
        cb.checked = checkState;
        updateRowState(cb);
    });
}

function uncheckPresetKepesantrenan(formId) {
    var form = document.getElementById(formId);
    if (!form) return;
    var rows = form.querySelectorAll('tr.row-mapel');
    var count = 0;
    rows.forEach(function(row) {
        var nama = row.getAttribute('data-nama') || '';
        if (nama.indexOf('pesantren') !== -1 || nama.indexOf('diniyah') !== -1) {
            var cb = row.querySelector('.check-mapel');
            if (cb) {
                cb.checked = false;
                updateRowState(cb);
                count++;
            }
        }
    });
    alert(count + ' mata pelajaran Kepesantrenan/Diniyah telah dinonaktifkan dari ceklis PTS.');
}

function updateRowState(checkbox) {
    var tr = checkbox.closest('tr');
    if (!tr) return;
    var badgeCell = tr.querySelector('.status-badge-cell');
    if (checkbox.checked) {
        tr.classList.remove('bg-neutral-50', 'text-secondary-light');
        if (badgeCell) {
            badgeCell.innerHTML = '<span class="badge bg-success-50 text-success-700 border border-success-200 text-xs px-10 py-4 d-inline-flex align-items-center gap-1"><iconify-icon icon="solar:check-circle-bold"></iconify-icon> Dicetak di PTS</span>';
        }
    } else {
        tr.classList.add('bg-neutral-50', 'text-secondary-light');
        if (badgeCell) {
            badgeCell.innerHTML = '<span class="badge bg-danger-50 text-danger-700 border border-danger-200 text-xs px-10 py-4 d-inline-flex align-items-center gap-1"><iconify-icon icon="solar:slash-circle-bold"></iconify-icon> Dikecualikan</span>';
        }
    }
}
</script>

<?php include viewPath('includes/footer'); ?>