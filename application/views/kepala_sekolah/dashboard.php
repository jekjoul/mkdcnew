<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <h6 class="fw-semibold mb-0">Dashboard Kepala Sekolah</h6>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="<?php echo url('') ?>" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                    Dashboard
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">Kepala Sekolah</li>
        </ul>
    </div>

    <!-- Filter Tahun Pelajaran & Lembaga -->
    <div class="card mb-24">
        <div class="card-body p-16">
            <form method="GET" action="<?php echo url('kepala_sekolah') ?>" class="d-flex flex-wrap align-items-center gap-3">
                <label class="form-label mb-0 fw-semibold">Tahun Pelajaran:</label>
                <select name="id_ta" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                    <?php foreach ($list_tahun_pelajaran as $ta): ?>
                        <option value="<?php echo $ta->id_tahun_pelajaran ?>" <?php echo ($id_ta_selected == $ta->id_tahun_pelajaran) ? 'selected' : '' ?>>
                            <?php echo html_escape($ta->tahun_pelajaran . ' ' . $ta->semester) ?><?php echo $ta->status == 'Aktif' ? ' (Aktif)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label class="form-label mb-0 fw-semibold">Lembaga:</label>
                <select name="id_lembaga" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                    <option value="">-- Semua Lembaga --</option>
                    <?php foreach ($list_lembaga as $l): ?>
                        <option value="<?php echo $l->id_lembaga ?>" <?php echo ($id_lembaga_selected == $l->id_lembaga) ? 'selected' : '' ?>>
                            <?php echo html_escape($l->nama_lembaga) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (!empty($id_lembaga_selected) || $id_ta_selected != $list_tahun_pelajaran[0]->id_tahun_pelajaran): ?>
                    <a href="<?php echo url('kepala_sekolah') ?>" class="btn btn-sm btn-outline-secondary">Reset Filter</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Quick Stats Cards -->
    <div class="row row-cols-xxl-4 row-cols-md-2 row-cols-1 gy-4 mb-24">
        <div class="col">
            <div class="card shadow-none border bg-gradient-start-1 h-100">
                <div class="card-body p-20">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Guru Terdata</p>
                            <h6 class="mb-0"><?php echo count($kontroling_guru) ?> Orang</h6>
                        </div>
                        <div class="w-50-px h-50-px bg-cyan rounded-circle d-flex justify-content-center align-items-center">
                            <iconify-icon icon="solar:user-speak-bold" class="text-white text-2xl mb-0"></iconify-icon>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card shadow-none border bg-gradient-start-2 h-100">
                <div class="card-body p-20">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Siswa Terdata</p>
                            <h6 class="mb-0"><?php echo count($kontroling_dokumen_siswa) ?> Terpantau</h6>
                        </div>
                        <div class="w-50-px h-50-px bg-purple rounded-circle d-flex justify-content-center align-items-center">
                            <iconify-icon icon="solar:users-group-two-rounded-bold" class="text-white text-2xl mb-0"></iconify-icon>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card shadow-none border bg-gradient-start-3 h-100">
                <div class="card-body p-20">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Catatan Pelanggaran</p>
                            <h6 class="mb-0"><?php echo count($kedisiplinan_siswa) ?> Kasus</h6>
                        </div>
                        <div class="w-50-px h-50-px bg-info rounded-circle d-flex justify-content-center align-items-center">
                            <iconify-icon icon="solar:shield-warning-bold" class="text-white text-2xl mb-0"></iconify-icon>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card shadow-none border bg-gradient-start-4 h-100">
                <div class="card-body p-20">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div>
                            <p class="fw-medium text-primary-light mb-1">Tren Rapor Aktif</p>
                            <h6 class="mb-0"><?php echo count($tren_nilai) ?> Mapel Rombel</h6>
                        </div>
                        <div class="w-50-px h-50-px bg-success-main rounded-circle d-flex justify-content-center align-items-center">
                            <iconify-icon icon="solar:chart-2-bold" class="text-white text-2xl mb-0"></iconify-icon>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 1: Kontroling Guru -->
    <div class="card mb-24">
        <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center justify-content-between">
            <h6 class="text-lg fw-semibold mb-0 d-flex align-items-center gap-2">
                <iconify-icon icon="solar:user-speak-bold" class="text-primary"></iconify-icon>
                1. Kontroling Guru (Pembelajaran, Kepanitiaan, Profil)
            </h6>
            <a href="<?php echo url('kepala_sekolah/kontroling_guru') ?>" class="btn btn-sm btn-primary-600">Lihat Semua Guru</a>
        </div>
        <div class="card-body p-24">
            <div class="table-responsive">
                <table class="table bordered-table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>Nama Guru</th>
                            <th>NIY</th>
                            <th class="text-center">Perangkat Pembelajaran</th>
                            <th class="text-center">Berkas Kepanitiaan</th>
                            <th class="text-center">Profil Pribadi</th>
                            <th class="text-center">Skor Kepatuhan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($kontroling_guru)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-secondary py-20">Belum ada data guru aktif.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach (array_slice($kontroling_guru, 0, 10) as $g): ?>
                                <tr>
                                    <td>
                                        <h6 class="text-md mb-0 fw-medium"><?php echo html_escape($g->nama) ?></h6>
                                        <small class="text-secondary"><?php echo $g->is_guru ? $g->total_mapel . ' Rombel Mapel Diampu' : html_escape($g->penugasan ?: 'Bukan Guru') ?></small>
                                    </td>
                                    <td><?php echo html_escape($g->niy ?: '-') ?></td>
                                    <td class="text-center">
                                        <?php if ($g->is_guru): ?>
                                            <div class="d-flex align-items-center justify-content-center gap-2">
                                                <div class="progress w-100" style="height: 6px; max-width: 80px;">
                                                    <div class="progress-bar bg-<?php echo $g->persen_pembelajaran >= 80 ? 'success' : ($g->persen_pembelajaran >= 50 ? 'warning' : 'danger') ?>" style="width: <?php echo $g->persen_pembelajaran ?>%"></div>
                                                </div>
                                                <span class="text-xs fw-semibold"><?php echo $g->persen_pembelajaran ?>%</span>
                                            </div>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary" title="Bukan guru, tidak wajib perangkat">Tidak Wajib</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-<?php echo $g->persen_kepanitiaan >= 80 ? 'success' : ($g->persen_kepanitiaan >= 50 ? 'warning' : 'danger') ?>-subtle text-<?php echo $g->persen_kepanitiaan >= 80 ? 'success' : ($g->persen_kepanitiaan >= 50 ? 'warning' : 'danger') ?>">
                                            <?php echo $g->persen_kepanitiaan ?>% (<?php echo $g->total_panitia ?> Panitia)
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-<?php echo $g->persen_profil >= 80 ? 'success' : ($g->persen_profil >= 50 ? 'warning' : 'danger') ?>-subtle text-<?php echo $g->persen_profil >= 80 ? 'success' : ($g->persen_profil >= 50 ? 'warning' : 'danger') ?>">
                                            <?php echo $g->persen_profil ?>%
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-<?php echo $g->skor_total >= 80 ? 'success' : ($g->skor_total >= 50 ? 'warning' : 'danger') ?> text-white fw-bold">
                                            <?php echo $g->skor_total ?>%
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

    <!-- Section 2: Kontroling Siswa -->
    <div class="row gy-4 mb-24">
        <!-- Grafik Kehadiran Siswa -->
        <div class="col-xxl-6 col-12">
            <div class="card h-100">
                <div class="card-header border-bottom bg-base py-16 px-24">
                    <h6 class="text-lg fw-semibold mb-0 d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:chart-bold" class="text-primary"></iconify-icon>
                        Grafik Kehadiran Siswa (30 Hari Terakhir)
                    </h6>
                </div>
                <div class="card-body p-24">
                    <canvas id="chartKehadiranSiswa" height="160"></canvas>
                </div>
            </div>
        </div>

        <!-- Tren Kenaikan & Penurunan Nilai -->
        <div class="col-xxl-6 col-12">
            <div class="card h-100">
                <div class="card-header border-bottom bg-base py-16 px-24">
                    <h6 class="text-lg fw-semibold mb-0 d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:graph-bold" class="text-success"></iconify-icon>
                        Tren Rata-rata Nilai Rapor per Mapel
                    </h6>
                </div>
                <div class="card-body p-24">
                    <canvas id="chartTrenNilai" height="160"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Catatan Kenakalan Siswa & Kelengkapan Dokumen -->
    <div class="row gy-4 mb-24">
        <!-- Catatan Pelanggaran Siswa -->
        <div class="col-xxl-6 col-12">
            <div class="card h-100">
                <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center justify-content-between">
                    <h6 class="text-lg fw-semibold mb-0 d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:shield-warning-bold" class="text-danger"></iconify-icon>
                        Catatan Kenakalan / Kedisiplinan Siswa
                    </h6>
                </div>
                <div class="card-body p-24">
                    <div class="table-responsive">
                        <table class="table bordered-table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Nama Siswa</th>
                                    <th>Pelanggaran</th>
                                    <th class="text-center">Poin</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($kedisiplinan_siswa)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-secondary py-16">Tidak ada catatan kenakalan terbaru.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($kedisiplinan_siswa as $ks): ?>
                                        <tr>
                                            <td><small><?php echo date('d/m/Y', strtotime($ks->tanggal_pelanggaran)) ?></small></td>
                                            <td>
                                                <div class="fw-medium text-sm"><?php echo html_escape($ks->nama_siswa) ?></div>
                                                <small class="text-secondary"><?php echo html_escape($ks->nama_rombel ?: $ks->nama_lembaga_singkat) ?></small>
                                            </td>
                                            <td>
                                                <div class="text-sm"><?php echo html_escape($ks->nama_kategori ?: $ks->catatan) ?></div>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-danger-subtle text-danger fw-bold">+<?php echo $ks->poin ?: 0 ?></span>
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

        <!-- Kelengkapan Berkas Siswa (KK, Akta, KTP, Ijazah) -->
        <div class="col-xxl-6 col-12">
            <div class="card h-100">
                <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center justify-content-between">
                    <h6 class="text-lg fw-semibold mb-0 d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:folder-with-files-bold" class="text-warning"></iconify-icon>
                        Kelengkapan Berkas Wajib Siswa
                    </h6>
                    <a href="<?php echo url('kepala_sekolah/kontroling_siswa') ?>" class="btn btn-sm btn-outline-primary">Lihat Detail</a>
                </div>
                <div class="card-body p-24">
                    <div class="table-responsive">
                        <table class="table bordered-table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>Nama Siswa</th>
                                    <th class="text-center">KK</th>
                                    <th class="text-center">Akta</th>
                                    <th class="text-center">KTP Ortu</th>
                                    <th class="text-center">Ijazah Asal</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($kontroling_dokumen_siswa)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-secondary py-16">Data siswa tidak ditemukan.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach (array_slice($kontroling_dokumen_siswa, 0, 10) as $ds): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-medium text-sm"><?php echo html_escape($ds->nama_siswa) ?></div>
                                                <small class="text-secondary"><?php echo html_escape($ds->nama_rombel) ?></small>
                                            </td>
                                            <td class="text-center">
                                                <iconify-icon icon="<?php echo $ds->has_kk ? 'solar:check-circle-bold' : 'solar:close-circle-bold' ?>" class="text-<?php echo $ds->has_kk ? 'success' : 'danger' ?> text-lg"></iconify-icon>
                                            </td>
                                            <td class="text-center">
                                                <iconify-icon icon="<?php echo $ds->has_akta ? 'solar:check-circle-bold' : 'solar:close-circle-bold' ?>" class="text-<?php echo $ds->has_akta ? 'success' : 'danger' ?> text-lg"></iconify-icon>
                                            </td>
                                            <td class="text-center">
                                                <iconify-icon icon="<?php echo $ds->has_ktp_ortu ? 'solar:check-circle-bold' : 'solar:close-circle-bold' ?>" class="text-<?php echo $ds->has_ktp_ortu ? 'success' : 'danger' ?> text-lg"></iconify-icon>
                                            </td>
                                            <td class="text-center">
                                                <iconify-icon icon="<?php echo $ds->ijazah_valid ? 'solar:check-circle-bold' : 'solar:close-circle-bold' ?>" class="text-<?php echo $ds->ijazah_valid ? 'success' : 'danger' ?> text-lg" title="<?php echo $ds->is_sma ? 'Ijazah SMP' : 'Ijazah SD' ?>"></iconify-icon>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-<?php echo $ds->persen_lengkap == 100 ? 'success' : ($ds->persen_lengkap >= 50 ? 'warning' : 'danger') ?>-subtle text-<?php echo $ds->persen_lengkap == 100 ? 'success' : ($ds->persen_lengkap >= 50 ? 'warning' : 'danger') ?>">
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
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // 1. Chart Kehadiran Siswa
    var kehadiranLabels = <?php echo json_encode(array_map(function($k) { return date('d M', strtotime($k->tanggal)); }, $grafik_kehadiran)); ?>;
    var kehadiranDhuha = <?php echo json_encode(array_map(function($k) { return (int)$k->dhuha_hadir; }, $grafik_kehadiran)); ?>;
    var kehadiranDzuhur = <?php echo json_encode(array_map(function($k) { return (int)$k->dzuhur_hadir; }, $grafik_kehadiran)); ?>;

    var ctxHadir = document.getElementById('chartKehadiranSiswa');
    if (ctxHadir) {
        new Chart(ctxHadir, {
            type: 'line',
            data: {
                labels: kehadiranLabels,
                datasets: [
                    {
                        label: 'Sesi Dhuha',
                        data: kehadiranDhuha,
                        borderColor: '#0d9488',
                        backgroundColor: 'rgba(13, 148, 136, 0.1)',
                        fill: true,
                        tension: 0.3
                    },
                    {
                        label: 'Sesi Dzuhur',
                        data: kehadiranDzuhur,
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.1)',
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

    // 2. Chart Tren Nilai Siswa
    var mapelLabels = <?php echo json_encode(array_map(function($n) { return $n->nama_mapel . ' (' . $n->nama_rombel . ')'; }, array_slice($tren_nilai, 0, 8))); ?>;
    var avgHarian = <?php echo json_encode(array_map(function($n) { return round((float)$n->avg_harian, 1); }, array_slice($tren_nilai, 0, 8))); ?>;
    var avgSTS = <?php echo json_encode(array_map(function($n) { return round((float)$n->avg_sts, 1); }, array_slice($tren_nilai, 0, 8))); ?>;
    var avgSAS = <?php echo json_encode(array_map(function($n) { return round((float)$n->avg_sas, 1); }, array_slice($tren_nilai, 0, 8))); ?>;
    var avgRapor = <?php echo json_encode(array_map(function($n) { return round((float)$n->avg_rapor, 1); }, array_slice($tren_nilai, 0, 8))); ?>;

    var ctxNilai = document.getElementById('chartTrenNilai');
    if (ctxNilai) {
        new Chart(ctxNilai, {
            type: 'bar',
            data: {
                labels: mapelLabels,
                datasets: [
                    { label: 'Harian', data: avgHarian, backgroundColor: '#cbd5e1' },
                    { label: 'STS (PTS)', data: avgSTS, backgroundColor: '#fbbf24' },
                    { label: 'SAS (PAS)', data: avgSAS, backgroundColor: '#38bdf8' },
                    { label: 'Rapor', data: avgRapor, backgroundColor: '#10b981' }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'top' } },
                scales: { y: { beginAtZero: true, max: 100 } }
            }
        });
    }
});
</script>

<?php include viewPath('includes/footer'); ?>
