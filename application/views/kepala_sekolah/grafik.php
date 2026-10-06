<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0">Grafik & Statistik Kepala Sekolah</h6>
            <small class="text-secondary">Visualisasi komprehensif kehadiran, kedisiplinan siswa, serta kepatuhan berkas guru & TAS</small>
        </div>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="<?php echo url('') ?>" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                    Dashboard
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">
                <a href="<?php echo url('kepala_sekolah') ?>" class="hover-text-primary">Kepala Sekolah</a>
            </li>
            <li>-</li>
            <li class="fw-medium">Grafik & Statistik</li>
        </ul>
    </div>

    <!-- Filter Bar: Tahun Pelajaran & Lembaga -->
    <div class="card mb-24 border">
        <div class="card-body p-16">
            <form method="GET" action="<?php echo url('kepala_sekolah/grafik') ?>" class="d-flex flex-wrap align-items-center gap-3">
                <div class="d-flex align-items-center gap-2">
                    <label class="form-label mb-0 fw-semibold text-secondary">Tahun Pelajaran:</label>
                    <select name="id_ta" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                        <?php foreach ($list_tahun_pelajaran as $ta): ?>
                            <option value="<?php echo $ta->id_tahun_pelajaran ?>" <?php echo ($id_ta_selected == $ta->id_tahun_pelajaran) ? 'selected' : '' ?>>
                                <?php echo html_escape($ta->tahun_pelajaran . ' ' . $ta->semester) ?><?php echo $ta->status == 'Aktif' ? ' (Aktif)' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <label class="form-label mb-0 fw-semibold text-secondary">Lembaga:</label>
                    <select name="id_lembaga" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
                        <option value="">-- Semua Lembaga --</option>
                        <?php foreach ($list_lembaga as $l): ?>
                            <option value="<?php echo $l->id_lembaga ?>" <?php echo ($id_lembaga_selected == $l->id_lembaga) ? 'selected' : '' ?>>
                                <?php echo html_escape($l->nama_lembaga) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if (!empty($id_lembaga_selected) || (isset($list_tahun_pelajaran[0]) && $id_ta_selected != $list_tahun_pelajaran[0]->id_tahun_pelajaran)): ?>
                    <a href="<?php echo url('kepala_sekolah/grafik') ?>" class="btn btn-sm btn-outline-secondary">Reset Filter</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- 1. GRAFIK KEHADIRAN SISWA -->
    <div class="card mb-24 border">
        <div class="card-header border-bottom bg-base py-16 px-24 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h6 class="text-lg fw-semibold mb-0 d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:users-group-two-rounded-bold" class="text-primary text-xl"></iconify-icon>
                    1. Grafik Kehadiran Siswa (Tren 30 Hari Efektif Belajar)
                </h6>
                <small class="text-secondary">Pantauan tren kehadiran siswa pada sesi Shalat Dhuha dan Shalat Dzuhur (hari libur & akhir pekan tidak dihitung)</small>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-teal-subtle text-teal px-12 py-6 rounded-pill d-flex align-items-center gap-1">
                    <span class="w-8-px h-8-px rounded-circle bg-teal"></span> Dhuha
                </span>
                <span class="badge bg-primary-subtle text-primary px-12 py-6 rounded-pill d-flex align-items-center gap-1">
                    <span class="w-8-px h-8-px rounded-circle bg-primary"></span> Dzuhur
                </span>
                <span class="badge bg-warning-subtle text-warning px-12 py-6 rounded-pill d-flex align-items-center gap-1">
                    <span class="w-8-px h-8-px rounded-circle bg-warning"></span> Total Hadir
                </span>
            </div>
        </div>
        <div class="card-body p-24">
            <div style="height: 320px;">
                <canvas id="chartKehadiranSiswa"></canvas>
            </div>
            <?php
                $tot_dhuha = 0;
                $tot_dzuhur = 0;
                $count_tgl = count($grafik_kehadiran_siswa);
                foreach ($grafik_kehadiran_siswa as $k) {
                    $tot_dhuha += (int)$k->dhuha_hadir;
                    $tot_dzuhur += (int)$k->dzuhur_hadir;
                }
                $avg_dhuha = $count_tgl > 0 ? round($tot_dhuha / $count_tgl) : 0;
                $avg_dzuhur = $count_tgl > 0 ? round($tot_dzuhur / $count_tgl) : 0;
            ?>
            <div class="row row-cols-md-3 row-cols-1 g-3 mt-16 pt-16 border-top">
                <div class="col">
                    <div class="p-12 rounded bg-light border text-center">
                        <span class="text-secondary text-sm d-block">Rata-rata Hadir Sesi Dhuha</span>
                        <h6 class="fw-bold mb-0 text-teal"><?php echo number_format($avg_dhuha) ?> Siswa / Hari</h6>
                    </div>
                </div>
                <div class="col">
                    <div class="p-12 rounded bg-light border text-center">
                        <span class="text-secondary text-sm d-block">Rata-rata Hadir Sesi Dzuhur</span>
                        <h6 class="fw-bold mb-0 text-primary"><?php echo number_format($avg_dzuhur) ?> Siswa / Hari</h6>
                    </div>
                </div>
                <div class="col">
                    <div class="p-12 rounded bg-light border text-center">
                        <span class="text-secondary text-sm d-block">Jumlah Hari Efektif Belajar</span>
                        <h6 class="fw-bold mb-0 text-dark"><?php echo $count_tgl ?> Hari Efektif</h6>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. GRAFIK KEHADIRAN GURU & TAS -->
    <div class="card mb-24 border">
        <div class="card-header border-bottom bg-base py-16 px-24 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h6 class="text-lg fw-semibold mb-0 d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:user-speak-bold" class="text-info text-xl"></iconify-icon>
                    2. Grafik Kehadiran Guru & Tenaga Administrasi Sekolah (TAS) (Hari Efektif)
                </h6>
                <small class="text-secondary">Perbandingan presensi harian Guru dan staf TAS (hari libur & akhir pekan tidak dihitung)</small>
            </div>
            <div class="d-flex align-items-center gap-3">
                <span class="badge bg-primary-subtle text-primary px-12 py-6 rounded-pill d-flex align-items-center gap-1">
                    <span class="w-8-px h-8-px rounded-circle bg-primary"></span> Guru Hadir
                </span>
                <span class="badge bg-warning-subtle text-warning px-12 py-6 rounded-pill d-flex align-items-center gap-1">
                    <span class="w-8-px h-8-px rounded-circle bg-warning"></span> TAS Hadir
                </span>
                <span class="badge bg-success-subtle text-success px-12 py-6 rounded-pill d-flex align-items-center gap-1">
                    <span class="w-8-px h-8-px rounded-circle bg-success"></span> Total PTK Hadir
                </span>
            </div>
        </div>
        <div class="card-body p-24">
            <div style="height: 320px;">
                <canvas id="chartKehadiranPTK"></canvas>
            </div>
            <?php
                $tot_guru = 0;
                $tot_tas = 0;
                $count_ptk_tgl = count($grafik_kehadiran_ptk);
                foreach ($grafik_kehadiran_ptk as $pt) {
                    $tot_guru += (int)$pt->guru_hadir;
                    $tot_tas += (int)$pt->tas_hadir;
                }
                $avg_guru = $count_ptk_tgl > 0 ? round($tot_guru / $count_ptk_tgl, 1) : 0;
                $avg_tas = $count_ptk_tgl > 0 ? round($tot_tas / $count_ptk_tgl, 1) : 0;
            ?>
            <div class="row row-cols-md-3 row-cols-1 g-3 mt-16 pt-16 border-top">
                <div class="col">
                    <div class="p-12 rounded bg-light border text-center">
                        <span class="text-secondary text-sm d-block">Rata-rata Hadir Guru</span>
                        <h6 class="fw-bold mb-0 text-primary"><?php echo $avg_guru ?> Orang / Hari</h6>
                    </div>
                </div>
                <div class="col">
                    <div class="p-12 rounded bg-light border text-center">
                        <span class="text-secondary text-sm d-block">Rata-rata Hadir TAS</span>
                        <h6 class="fw-bold mb-0 text-warning"><?php echo $avg_tas ?> Orang / Hari</h6>
                    </div>
                </div>
                <div class="col">
                    <div class="p-12 rounded bg-light border text-center">
                        <span class="text-secondary text-sm d-block">Jumlah Hari Efektif Kerja</span>
                        <h6 class="fw-bold mb-0 text-dark"><?php echo $count_ptk_tgl ?> Hari Efektif</h6>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 3. GRAFIK KEDISIPLINAN & PELANGGARAN SISWA -->
    <div class="row gy-4 mb-24">
        <div class="col-xxl-7 col-12">
            <div class="card h-100 border">
                <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-lg fw-semibold mb-0 d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:shield-warning-bold" class="text-danger text-xl"></iconify-icon>
                            3. Grafik Pelanggaran Siswa per Kategori
                        </h6>
                        <small class="text-secondary">Distribusi jumlah kasus pelanggaran tata tertib sekolah</small>
                    </div>
                </div>
                <div class="card-body p-24">
                    <div style="height: 320px;">
                        <canvas id="chartPelanggaranKategori"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xxl-5 col-12">
            <div class="card h-100 border">
                <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-lg fw-semibold mb-0 d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:history-bold" class="text-warning text-xl"></iconify-icon>
                            Catatan Pelanggaran Siswa Terbaru
                        </h6>
                        <small class="text-secondary">10 kejadian pelanggaran teraktual</small>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive" style="max-height: 340px; overflow-y: auto;">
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
                                        <td colspan="4" class="text-center text-secondary py-24">Belum ada catatan pelanggaran siswa.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($kedisiplinan_siswa as $kd): ?>
                                        <tr>
                                            <td>
                                                <small class="text-secondary"><?php echo date('d/m/Y', strtotime($kd->tanggal_pelanggaran)) ?></small>
                                            </td>
                                            <td>
                                                <h6 class="text-sm mb-0 fw-medium"><?php echo html_escape($kd->nama_siswa) ?></h6>
                                                <small class="text-secondary"><?php echo html_escape($kd->nama_rombel ?: '-') ?></small>
                                            </td>
                                            <td>
                                                <span class="badge bg-danger-subtle text-danger text-xs mb-1 d-inline-block">
                                                    <?php echo html_escape($kd->nama_kategori ?: 'Pelanggaran') ?>
                                                </span>
                                                <?php if (!empty($kd->catatan)): ?>
                                                    <p class="text-xs text-secondary mb-0"><?php echo html_escape($kd->catatan) ?></p>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-danger rounded-pill fw-bold">+<?php echo (int)$kd->poin ?></span>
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

    <!-- 4. GRAFIK KETERPENUHAN BERKAS PEMBELAJARAN GURU & KEPANITIAAN -->
    <?php
        $total_rombel_mapel = !empty($grafik_indikator_perangkat->total_tingkat_mapel) ? (int)$grafik_indikator_perangkat->total_tingkat_mapel : 0;
        $calc_pct = function($val, $tot) {
            return $tot > 0 ? round(((int)$val / $tot) * 100, 1) : 0;
        };

        $cp_pct = $calc_pct($grafik_indikator_perangkat->cp_count ?? 0, $total_rombel_mapel);
        $tp_pct = $calc_pct($grafik_indikator_perangkat->tp_count ?? 0, $total_rombel_mapel);
        $atp_pct = $calc_pct($grafik_indikator_perangkat->atp_count ?? 0, $total_rombel_mapel);
        $kktp_pct = $calc_pct($grafik_indikator_perangkat->kktp_count ?? 0, $total_rombel_mapel);
        $modul_pct = $calc_pct($grafik_indikator_perangkat->modul_count ?? 0, $total_rombel_mapel);
        $agenda_pct = $calc_pct($grafik_indikator_perangkat->agenda_count ?? 0, $total_rombel_mapel);
        $kisi_sts_pct = $calc_pct($grafik_indikator_perangkat->kisi_sts_count ?? 0, $total_rombel_mapel);
        $soal_sts_pct = $calc_pct($grafik_indikator_perangkat->soal_sts_count ?? 0, $total_rombel_mapel);
        $kisi_sas_pct = $calc_pct($grafik_indikator_perangkat->kisi_sas_count ?? 0, $total_rombel_mapel);
        $soal_sas_pct = $calc_pct($grafik_indikator_perangkat->soal_sas_count ?? 0, $total_rombel_mapel);

        $indikator_labels = ['CP', 'TP', 'ATP', 'KKTP', 'Modul Ajar', 'Agenda', 'Kisi STS', 'Soal STS', 'Kisi SAS', 'Soal SAS'];
        $indikator_values = [$cp_pct, $tp_pct, $atp_pct, $kktp_pct, $modul_pct, $agenda_pct, $kisi_sts_pct, $soal_sts_pct, $kisi_sas_pct, $soal_sas_pct];
    ?>
    <div class="row gy-4 mb-24">
        <!-- 4A: Keterpenuhan 10 Komponen Perangkat Pembelajaran -->
        <div class="col-xxl-6 col-12">
            <div class="card h-100 border">
                <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-lg fw-semibold mb-0 d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:document-text-bold" class="text-success text-xl"></iconify-icon>
                            4A. Keterpenuhan 10 Komponen Perangkat Pembelajaran
                        </h6>
                        <small class="text-secondary">Persentase kelengkapan dari total <?php echo $total_rombel_mapel ?> rombel-mapel diampu</small>
                    </div>
                </div>
                <div class="card-body p-24">
                    <div style="height: 350px;">
                        <canvas id="chartIndikatorPerangkat"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4B: Perbandingan Perangkat Pembelajaran vs Berkas Kepanitiaan per Guru/TAS -->
        <div class="col-xxl-6 col-12">
            <div class="card h-100 border">
                <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center justify-content-between">
                    <div>
                        <h6 class="text-lg fw-semibold mb-0 d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:diploma-bold" class="text-primary text-xl"></iconify-icon>
                            4B. Perbandingan Kepatuhan Guru & TAS
                        </h6>
                        <small class="text-secondary">Perangkat Pembelajaran vs Berkas Kepanitiaan (Top 12 PTK)</small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-primary-subtle text-primary px-8 py-4 rounded-pill">Perangkat</span>
                        <span class="badge bg-warning-subtle text-warning px-8 py-4 rounded-pill">Kepanitiaan</span>
                    </div>
                </div>
                <div class="card-body p-24">
                    <div style="height: 350px;">
                        <canvas id="chartKepatuhanGuru"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // -------------------------------------------------------------
    // 1. CHART KEHADIRAN SISWA
    // -------------------------------------------------------------
    var siswaLabels = <?php echo json_encode(array_map(function($k) { return date('d M', strtotime($k->tanggal)); }, $grafik_kehadiran_siswa)); ?>;
    var siswaDhuha = <?php echo json_encode(array_map(function($k) { return (int)$k->dhuha_hadir; }, $grafik_kehadiran_siswa)); ?>;
    var siswaDzuhur = <?php echo json_encode(array_map(function($k) { return (int)$k->dzuhur_hadir; }, $grafik_kehadiran_siswa)); ?>;
    var siswaTotal = <?php echo json_encode(array_map(function($k) { return (int)$k->total_hadir; }, $grafik_kehadiran_siswa)); ?>;

    var ctxSiswa = document.getElementById('chartKehadiranSiswa');
    if (ctxSiswa) {
        new Chart(ctxSiswa, {
            type: 'line',
            data: {
                labels: siswaLabels,
                datasets: [
                    {
                        label: 'Sesi Dhuha',
                        data: siswaDhuha,
                        borderColor: '#0d9488',
                        backgroundColor: 'rgba(13, 148, 136, 0.1)',
                        fill: true,
                        tension: 0.35,
                        pointRadius: 3
                    },
                    {
                        label: 'Sesi Dzuhur',
                        data: siswaDzuhur,
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.08)',
                        fill: true,
                        tension: 0.35,
                        pointRadius: 3
                    },
                    {
                        label: 'Total Hadir',
                        data: siswaTotal,
                        borderColor: '#f59e0b',
                        borderDash: [5, 5],
                        backgroundColor: 'transparent',
                        fill: false,
                        tension: 0.35,
                        pointRadius: 3
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: { mode: 'index', intersect: false }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: { display: true, text: 'Jumlah Siswa' }
                    }
                }
            }
        });
    }

    // -------------------------------------------------------------
    // 2. CHART KEHADIRAN GURU & TAS
    // -------------------------------------------------------------
    var ptkLabels = <?php echo json_encode(array_map(function($pt) { return date('d M', strtotime($pt->tanggal)); }, $grafik_kehadiran_ptk)); ?>;
    var guruHadir = <?php echo json_encode(array_map(function($pt) { return (int)$pt->guru_hadir; }, $grafik_kehadiran_ptk)); ?>;
    var tasHadir = <?php echo json_encode(array_map(function($pt) { return (int)$pt->tas_hadir; }, $grafik_kehadiran_ptk)); ?>;
    var totalPtkHadir = <?php echo json_encode(array_map(function($pt) { return (int)$pt->total_ptk_hadir; }, $grafik_kehadiran_ptk)); ?>;

    var ctxPTK = document.getElementById('chartKehadiranPTK');
    if (ctxPTK) {
        new Chart(ctxPTK, {
            type: 'bar',
            data: {
                labels: ptkLabels,
                datasets: [
                    {
                        label: 'Guru Hadir',
                        data: guruHadir,
                        backgroundColor: '#3b82f6',
                        borderRadius: 4
                    },
                    {
                        label: 'TAS Hadir',
                        data: tasHadir,
                        backgroundColor: '#f59e0b',
                        borderRadius: 4
                    },
                    {
                        type: 'line',
                        label: 'Total PTK Hadir',
                        data: totalPtkHadir,
                        borderColor: '#10b981',
                        borderWidth: 2,
                        fill: false,
                        tension: 0.3,
                        pointBackgroundColor: '#10b981'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: { mode: 'index', intersect: false }
                },
                scales: {
                    x: { stacked: false },
                    y: {
                        beginAtZero: true,
                        title: { display: true, text: 'Jumlah Orang' },
                        ticks: { stepSize: 2 }
                    }
                }
            }
        });
    }

    // -------------------------------------------------------------
    // 3. CHART PELANGGARAN SISWA PER KATEGORI
    // -------------------------------------------------------------
    var katLabels = <?php echo json_encode(array_map(function($k) { return $k->nama_pelanggaran; }, $grafik_pelanggaran_siswa)); ?>;
    var katKasus = <?php echo json_encode(array_map(function($k) { return (int)$k->total_kasus; }, $grafik_pelanggaran_siswa)); ?>;
    var katPoin = <?php echo json_encode(array_map(function($k) { return (int)$k->total_poin; }, $grafik_pelanggaran_siswa)); ?>;

    var ctxPelanggaran = document.getElementById('chartPelanggaranKategori');
    if (ctxPelanggaran) {
        new Chart(ctxPelanggaran, {
            type: 'bar',
            data: {
                labels: katLabels,
                datasets: [
                    {
                        label: 'Jumlah Kasus',
                        data: katKasus,
                        backgroundColor: '#ef4444',
                        borderRadius: 4
                    },
                    {
                        label: 'Total Poin',
                        data: katPoin,
                        backgroundColor: '#f97316',
                        borderRadius: 4
                    }
                ]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        ticks: { stepSize: 1 }
                    }
                }
            }
        });
    }

    // -------------------------------------------------------------
    // 4A. CHART INDIKATOR PERANGKAT PEMBELAJARAN
    // -------------------------------------------------------------
    var indLabels = <?php echo json_encode($indikator_labels); ?>;
    var indValues = <?php echo json_encode($indikator_values); ?>;

    var ctxIndikator = document.getElementById('chartIndikatorPerangkat');
    if (ctxIndikator) {
        new Chart(ctxIndikator, {
            type: 'bar',
            data: {
                labels: indLabels,
                datasets: [{
                    label: 'Keterpenuhan (%)',
                    data: indValues,
                    backgroundColor: indValues.map(function(val) {
                        if (val >= 80) return '#10b981'; // green
                        if (val >= 50) return '#3b82f6'; // blue
                        if (val >= 30) return '#f59e0b'; // amber
                        return '#ef4444'; // red
                    }),
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return ' Kelengkapan: ' + context.parsed.y + '%';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        title: { display: true, text: 'Persentase (%)' }
                    }
                }
            }
        });
    }

    // -------------------------------------------------------------
    // 4B. CHART KEPATUHAN GURU & TAS (TOP 12)
    // -------------------------------------------------------------
    <?php
        $top_ptk = array_slice($kontroling_guru, 0, 12);
        $ptk_names = array_map(function($g) {
            $short_name = strlen($g->nama) > 16 ? substr($g->nama, 0, 15) . '…' : $g->nama;
            return $short_name . ($g->is_guru ? '' : ' (TAS)');
        }, $top_ptk);
        $ptk_pembelajaran = array_map(function($g) {
            return $g->is_guru ? (float)$g->persen_pembelajaran : 0;
        }, $top_ptk);
        $ptk_kepanitiaan = array_map(function($g) {
            return (float)$g->persen_kepanitiaan;
        }, $top_ptk);
    ?>
    var ptkNames = <?php echo json_encode($ptk_names); ?>;
    var ptkPemb = <?php echo json_encode($ptk_pembelajaran); ?>;
    var ptkPanitia = <?php echo json_encode($ptk_kepanitiaan); ?>;

    var ctxKepatuhan = document.getElementById('chartKepatuhanGuru');
    if (ctxKepatuhan) {
        new Chart(ctxKepatuhan, {
            type: 'bar',
            data: {
                labels: ptkNames,
                datasets: [
                    {
                        label: 'Perangkat Pembelajaran (%)',
                        data: ptkPemb,
                        backgroundColor: '#3b82f6',
                        borderRadius: 4
                    },
                    {
                        label: 'Berkas Kepanitiaan (%)',
                        data: ptkPanitia,
                        backgroundColor: '#f59e0b',
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return ' ' + context.dataset.label + ': ' + context.parsed.y + '%';
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        max: 100,
                        title: { display: true, text: 'Persentase (%)' }
                    }
                }
            }
        });
    }
});
</script>

<?php include viewPath('includes/footer'); ?>
