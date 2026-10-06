<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <h6 class="fw-semibold mb-0">Kontroling Guru & Tenaga Pendidik</h6>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="<?php echo url('kepala_sekolah') ?>" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                    Kepala Sekolah
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">Kontroling Guru</li>
        </ul>
    </div>

    <!-- Filter Tahun Pelajaran & Lembaga -->
    <div class="card mb-24">
        <div class="card-body p-16">
            <form method="GET" action="<?php echo url('kepala_sekolah/kontroling_guru') ?>" class="d-flex flex-wrap align-items-center gap-3">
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
                    <a href="<?php echo url('kepala_sekolah/kontroling_guru') ?>" class="btn btn-sm btn-outline-secondary">Reset Filter</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Tabel Lengkap Kontroling Guru -->
    <div class="card">
        <div class="card-header border-bottom bg-base py-16 px-24">
            <h6 class="text-lg fw-semibold mb-0">Rekapitulasi Kepatuhan & Kelengkapan Berkas Guru</h6>
        </div>
        <div class="card-body p-24">
            <div class="table-responsive">
                <table class="table bordered-table mb-0 align-middle">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Guru</th>
                            <th>NIY</th>
                            <th class="text-center">Mapel Diampu</th>
                            <th class="text-center">Perangkat Pembelajaran</th>
                            <th class="text-center">Pemenuhan Kepanitiaan</th>
                            <th class="text-center">Kelengkapan Profil</th>
                            <th class="text-center">Total Kepatuhan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($kontroling_guru)): ?>
                            <tr>
                                <td colspan="8" class="text-center text-secondary py-24">Belum ada data guru.</td>
                            </tr>
                        <?php else: ?>
                            <?php $no = 1; foreach ($kontroling_guru as $g): ?>
                                <tr>
                                    <td><?php echo $no++ ?></td>
                                    <td>
                                        <h6 class="text-md mb-0 fw-medium"><?php echo html_escape($g->nama) ?></h6>
                                        <?php if (!$g->is_guru): ?>
                                            <span class="badge bg-secondary-subtle text-secondary text-xs"><?php echo html_escape($g->penugasan ?: 'Bukan Guru') ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo html_escape($g->niy ?: '-') ?></td>
                                    <td class="text-center">
                                        <?php if ($g->is_guru): ?>
                                            <?php echo $g->total_mapel ?> Rombel
                                        <?php else: ?>
                                            <span class="text-secondary">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($g->is_guru): ?>
                                            <div class="d-flex align-items-center justify-content-center gap-2">
                                                <div class="progress w-100" style="height: 8px; max-width: 100px;">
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
                                        <span class="badge bg-<?php echo $g->skor_total >= 80 ? 'success' : ($g->skor_total >= 50 ? 'warning' : 'danger') ?> text-white fw-bold px-12 py-6">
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
</div>

<?php include viewPath('includes/footer'); ?>
