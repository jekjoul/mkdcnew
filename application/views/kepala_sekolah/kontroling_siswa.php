<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <h6 class="fw-semibold mb-0">Kontroling Siswa</h6>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="<?php echo url('kepala_sekolah') ?>" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                    Kepala Sekolah
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">Kontroling Siswa</li>
        </ul>
    </div>

    <!-- Filter Lembaga -->
    <div class="card mb-24">
        <div class="card-body p-16">
            <form method="GET" action="<?php echo url('kepala_sekolah/kontroling_siswa') ?>" class="d-flex flex-wrap align-items-center gap-3">
                <label class="form-label mb-0 fw-semibold">Filter Lembaga:</label>
                <select name="id_lembaga" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                    <option value="">-- Semua Lembaga --</option>
                    <?php foreach ($list_lembaga as $l): ?>
                        <option value="<?php echo $l->id_lembaga ?>" <?php echo ($id_lembaga_selected == $l->id_lembaga) ? 'selected' : '' ?>>
                            <?php echo html_escape($l->nama_lembaga) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($id_lembaga_selected)): ?>
                    <a href="<?php echo url('kepala_sekolah/kontroling_siswa') ?>" class="btn btn-sm btn-outline-secondary">Reset Filter</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Grafik Kehadiran Siswa -->
    <div class="card mb-24">
        <div class="card-header border-bottom bg-base py-16 px-24">
            <h6 class="text-lg fw-semibold mb-0 d-flex align-items-center gap-2">
                <iconify-icon icon="solar:chart-bold" class="text-primary"></iconify-icon>
                1. Grafik Persentase Kehadiran Siswa Harian (Sesi Dhuha & Dzuhur)
            </h6>
        </div>
        <div class="card-body p-24">
            <canvas id="chartKehadiranSiswaDetail" height="120"></canvas>
        </div>
    </div>

    <!-- Catatan Kenakalan / Kedisiplinan -->
    <div class="card mb-24">
        <div class="card-header border-bottom bg-base py-16 px-24">
            <h6 class="text-lg fw-semibold mb-0 d-flex align-items-center gap-2">
                <iconify-icon icon="solar:shield-warning-bold" class="text-danger"></iconify-icon>
                2. Catatan Kenakalan & Kedisiplinan Siswa
            </h6>
        </div>
        <div class="card-body p-24">
            <div class="table-responsive">
                <table class="table bordered-table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Nama Siswa</th>
                            <th>NISN</th>
                            <th>Rombel / Jenjang</th>
                            <th>Jenis Pelanggaran</th>
                            <th class="text-center">Poin</th>
                            <th>Tindak Lanjut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($kedisiplinan_siswa)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-secondary py-20">Tidak ada catatan pelanggaran.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($kedisiplinan_siswa as $ks): ?>
                                <tr>
                                    <td><?php echo date('d/m/Y', strtotime($ks->tanggal_pelanggaran)) ?></td>
                                    <td class="fw-medium"><?php echo html_escape($ks->nama_siswa) ?></td>
                                    <td><?php echo html_escape($ks->nisn ?: '-') ?></td>
                                    <td><?php echo html_escape($ks->nama_rombel ?: $ks->nama_lembaga_singkat) ?></td>
                                    <td><?php echo html_escape($ks->nama_kategori ?: $ks->catatan) ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-danger-subtle text-danger fw-bold">+<?php echo $ks->poin ?: 0 ?></span>
                                    </td>
                                    <td><small class="text-secondary"><?php echo html_escape($ks->tindak_lanjut ?: '-') ?></small></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Kelengkapan Dokumen Wajib Siswa -->
    <div class="card">
        <div class="card-header border-bottom bg-base py-16 px-24">
            <h6 class="text-lg fw-semibold mb-0 d-flex align-items-center gap-2">
                <iconify-icon icon="solar:folder-with-files-bold" class="text-warning"></iconify-icon>
                3. Kelengkapan Berkas Dokumen Siswa (KK, Akta, KTP Ortu, Ijazah SD/SMP)
            </h6>
        </div>
        <div class="card-body p-24">
            <div class="table-responsive">
                <table class="table bordered-table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Siswa</th>
                            <th>NISN</th>
                            <th>Rombel</th>
                            <th class="text-center">Kartu Keluarga</th>
                            <th class="text-center">Akta Kelahiran</th>
                            <th class="text-center">KTP Ortu</th>
                            <th class="text-center">Ijazah Asal</th>
                            <th class="text-center">Status Kelengkapan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($kontroling_dokumen_siswa)): ?>
                            <tr>
                                <td colspan="9" class="text-center text-secondary py-20">Data siswa tidak ditemukan.</td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($kontroling_dokumen_siswa as $ds): ?>
                                <tr>
                                    <td><?php echo $no++ ?></td>
                                    <td class="fw-medium"><?php echo html_escape($ds->nama_siswa) ?></td>
                                    <td><?php echo html_escape($ds->nisn ?: '-') ?></td>
                                    <td><?php echo html_escape($ds->nama_rombel) ?> (<?php echo html_escape($ds->nama_lembaga) ?>)</td>
                                    <td class="text-center">
                                        <iconify-icon icon="<?php echo $ds->has_kk ? 'solar:check-circle-bold' : 'solar:close-circle-bold' ?>" class="text-<?php echo $ds->has_kk ? 'success' : 'danger' ?> text-xl"></iconify-icon>
                                    </td>
                                    <td class="text-center">
                                        <iconify-icon icon="<?php echo $ds->has_akta ? 'solar:check-circle-bold' : 'solar:close-circle-bold' ?>" class="text-<?php echo $ds->has_akta ? 'success' : 'danger' ?> text-xl"></iconify-icon>
                                    </td>
                                    <td class="text-center">
                                        <iconify-icon icon="<?php echo $ds->has_ktp_ortu ? 'solar:check-circle-bold' : 'solar:close-circle-bold' ?>" class="text-<?php echo $ds->has_ktp_ortu ? 'success' : 'danger' ?> text-xl"></iconify-icon>
                                    </td>
                                    <td class="text-center">
                                        <iconify-icon icon="<?php echo $ds->ijazah_valid ? 'solar:check-circle-bold' : 'solar:close-circle-bold' ?>" class="text-<?php echo $ds->ijazah_valid ? 'success' : 'danger' ?> text-xl" title="<?php echo $ds->is_sma ? 'Wajib Ijazah SMP' : 'Wajib Ijazah SD' ?>"></iconify-icon>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-<?php echo $ds->persen_lengkap == 100 ? 'success' : ($ds->persen_lengkap >= 50 ? 'warning' : 'danger') ?>-subtle text-<?php echo $ds->persen_lengkap == 100 ? 'success' : ($ds->persen_lengkap >= 50 ? 'warning' : 'danger') ?> fw-bold">
                                            <?php echo $ds->persen_lengkap ?>%
                                        </span>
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

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var kehadiranLabels = <?php echo json_encode(array_map(function($k) { return date('d M', strtotime($k->tanggal)); }, $grafik_kehadiran)); ?>;
    var kehadiranDhuha = <?php echo json_encode(array_map(function($k) { return (int)$k->dhuha_hadir; }, $grafik_kehadiran)); ?>;
    var kehadiranDzuhur = <?php echo json_encode(array_map(function($k) { return (int)$k->dzuhur_hadir; }, $grafik_kehadiran)); ?>;

    var ctxHadir = document.getElementById('chartKehadiranSiswaDetail');
    if (ctxHadir) {
        new Chart(ctxHadir, {
            type: 'line',
            data: {
                labels: kehadiranLabels,
                datasets: [
                    {
                        label: 'Sesi Dhuha (Tap Masuk)',
                        data: kehadiranDhuha,
                        borderColor: '#0d9488',
                        backgroundColor: 'rgba(13, 148, 136, 0.15)',
                        fill: true,
                        tension: 0.3
                    },
                    {
                        label: 'Sesi Dzuhur (Tap Siang)',
                        data: kehadiranDzuhur,
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.15)',
                        fill: true,
                        tension: 0.3
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'top' } },
                scales: { y: { beginAtZero: true } }
            }
        });
    }
});
</script>

<?php include viewPath('includes/footer'); ?>
