<?php include viewPath('includes/header'); ?>
<div class="dashboard-main-body">
    <div class="card">
        <div class="card-header bg-warning-900 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h6 class="text-light mb-0">Input Nilai Siswa</h6>
            <a href="<?php echo url('guru/rapor_tengah_semester'); ?>" class="btn btn-xs btn-light text-warning-900 fw-semibold d-inline-flex align-items-center gap-1">
                <iconify-icon icon="solar:diploma-verified-bold"></iconify-icon> Kelengkapan Rapor PTS
            </a>
        </div>
        <div class="card-body">
            <!-- TAMPILAN DESKTOP (Tabel) -->
            <div class="table-responsive d-none d-md-block">
                <table class="table bordered-table" id="dataTable">
                    <thead>
                        <tr>
                            <th>Tahun/Sem</th>
                            <th>Kelas</th>
                            <th>Mata Pelajaran</th>
                            <th class="text-center">Siswa</th>
                            <th class="text-center">Nilai Terisi</th>
                            <th class="text-center">Deskripsi Rapor PTS</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $row): ?>
                            <?php
                            $jml_siswa   = (int) $row->jumlah_siswa;
                            $jml_dinilai = (int) $row->jumlah_dinilai;
                            $jml_desc    = (int) (isset($row->jumlah_deskripsi_pts) ? $row->jumlah_deskripsi_pts : 0);

                            // Status Nilai Terisi
                            if ($jml_siswa <= 0) {
                                $badge_nilai_class = 'bg-neutral-100 text-neutral-600 border border-neutral-200';
                                $label_nilai = '0 / 0';
                            } elseif ($jml_dinilai >= $jml_siswa) {
                                $badge_nilai_class = 'bg-success-50 text-success-700 border border-success-200';
                                $label_nilai = $jml_dinilai . ' / ' . $jml_siswa . ' (100%)';
                            } elseif ($jml_dinilai > 0) {
                                $pct_nilai = round(($jml_dinilai / $jml_siswa) * 100);
                                $badge_nilai_class = 'bg-warning-50 text-warning-700 border border-warning-200';
                                $label_nilai = $jml_dinilai . ' / ' . $jml_siswa . ' (' . $pct_nilai . '%)';
                            } else {
                                $badge_nilai_class = 'bg-danger-50 text-danger-700 border border-danger-200';
                                $label_nilai = '0 / ' . $jml_siswa . ' (0%)';
                            }

                            // Status Deskripsi Rapor PTS
                            $is_pts_cetak = (!isset($row->pm_cetak_rapor_pts) || $row->pm_cetak_rapor_pts == 1) && (!isset($row->m_cetak_rapor_pts) || $row->m_cetak_rapor_pts == 1);
                            if (!$is_pts_cetak) {
                                $badge_class = 'bg-neutral-100 text-neutral-500 border border-neutral-300';
                                $icon = 'solar:slash-circle-bold';
                                $label = 'Tidak Dicetak di PTS';
                            } elseif ($jml_siswa <= 0) {
                                $badge_class = 'bg-neutral-100 text-neutral-600 border border-neutral-200';
                                $icon = 'solar:info-circle-bold';
                                $label = 'Kosong';
                            } elseif ($jml_desc >= $jml_siswa) {
                                $badge_class = 'bg-success-50 text-success-700 border border-success-200';
                                $icon = 'solar:check-circle-bold';
                                $label = 'Lengkap (' . $jml_desc . '/' . $jml_siswa . ')';
                            } elseif ($jml_desc > 0) {
                                $badge_class = 'bg-warning-50 text-warning-700 border border-warning-200';
                                $icon = 'solar:clock-circle-bold';
                                $label = 'Proses (' . $jml_desc . '/' . $jml_siswa . ')';
                            } else {
                                $badge_class = 'bg-danger-50 text-danger-700 border border-danger-200';
                                $icon = 'solar:close-circle-bold';
                                $label = 'Belum (' . $jml_desc . '/' . $jml_siswa . ')';
                            }
                            ?>
                            <tr>
                                <td><?php echo html_escape($row->tahun_pelajaran) ?> (<?php echo html_escape($row->semester) ?>)</td>
                                <td>(<?php echo html_escape(trim((isset($row->nama_lembaga_singkat) && $row->nama_lembaga_singkat ? $row->nama_lembaga_singkat : $row->nama_lembaga) . ') ' . $row->nama_tingkat . ' - ' . $row->nama_rombel)) ?></td>
                                <td><?php echo html_escape($row->nama_mapel) ?> </td>
                                <td class="text-center"><?php echo $jml_siswa ?></td>
                                <td class="text-center">
                                    <span class="badge <?php echo $badge_nilai_class; ?> px-8 py-4 radius-4 text-xs fw-semibold">
                                        <?php echo $label_nilai; ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <a href="<?php echo url('guru/rapor_tengah_semester/' . $row->id_pembelajaran_mapel) ?>" class="badge <?php echo $badge_class; ?> px-8 py-4 radius-4 text-xs fw-semibold d-inline-flex align-items-center gap-1 text-decoration-none" title="Buka Rapor PTS">
                                        <iconify-icon icon="<?php echo $icon; ?>" class="text-xs"></iconify-icon>
                                        <span><?php echo $label; ?></span>
                                    </a>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex justify-content-center gap-1">
                                        <a href="<?php echo url('guru/input_nilai/' . $row->id_pembelajaran_mapel) ?>" class="btn btn-sm btn-primary-600 d-inline-flex align-items-center gap-1">
                                            <iconify-icon icon="solar:pen-linear"></iconify-icon> Input
                                        </a>
                                        <a href="<?php echo url('guru/rapor_tengah_semester/' . $row->id_pembelajaran_mapel) ?>" class="btn btn-sm btn-outline-success d-inline-flex align-items-center gap-1" title="Deskripsi Rapor PTS">
                                            <iconify-icon icon="solar:diploma-verified-bold"></iconify-icon> Rapor PTS
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- TAMPILAN MOBILE (Accordion List + Live Search) -->
            <style>
            .accordion-button::after {
                display: none !important;
            }
            .accordion-button {
                padding-inline-end: 16px !important;
            }
            </style>
            <div class="d-block d-md-none">
                <!-- Form Search Mobile -->
                <div class="mb-16">
                    <div class="position-relative">
                        <input type="text" id="mobileNilaiSelectSearch" class="form-control text-sm radius-8 ps-40" placeholder="🔍 Cari Kelas, Mapel, atau Tahun Pelajaran...">
                        <span class="position-absolute top-50 start-0 translate-middle-y ms-16 text-secondary-light d-flex align-items-center">
                            <iconify-icon icon="solar:magnifer-linear" class="text-lg"></iconify-icon>
                        </span>
                    </div>
                </div>

                <?php if (!empty($items)): ?>
                    <div class="accordion custom-accordion" id="accordionNilaiSelectMobile">
                        <?php foreach ($items as $i => $row): ?>
                            <?php
                            $jml_siswa   = (int) $row->jumlah_siswa;
                            $jml_dinilai = (int) $row->jumlah_dinilai;
                            $jml_desc    = (int) (isset($row->jumlah_deskripsi_pts) ? $row->jumlah_deskripsi_pts : 0);

                            // Status Nilai Terisi
                            if ($jml_siswa <= 0) {
                                $badge_nilai_class = 'bg-neutral-100 text-neutral-600 border border-neutral-200';
                                $label_nilai = '0 / 0';
                            } elseif ($jml_dinilai >= $jml_siswa) {
                                $badge_nilai_class = 'bg-success-50 text-success-700 border border-success-200';
                                $label_nilai = $jml_dinilai . ' / ' . $jml_siswa . ' (100%)';
                            } elseif ($jml_dinilai > 0) {
                                $pct_nilai = round(($jml_dinilai / $jml_siswa) * 100);
                                $badge_nilai_class = 'bg-warning-50 text-warning-700 border border-warning-200';
                                $label_nilai = $jml_dinilai . ' / ' . $jml_siswa . ' (' . $pct_nilai . '%)';
                            } else {
                                $badge_nilai_class = 'bg-danger-50 text-danger-700 border border-danger-200';
                                $label_nilai = '0 / ' . $jml_siswa . ' (0%)';
                            }

                            // Status Deskripsi Rapor PTS
                            $is_pts_cetak = (!isset($row->pm_cetak_rapor_pts) || $row->pm_cetak_rapor_pts == 1) && (!isset($row->m_cetak_rapor_pts) || $row->m_cetak_rapor_pts == 1);
                            if (!$is_pts_cetak) {
                                $badge_class = 'bg-neutral-100 text-neutral-500 border border-neutral-300';
                                $icon = 'solar:slash-circle-bold';
                                $label = 'Tidak Dicetak di PTS';
                                $status_text = 'Tidak Dicetak PTS';
                                $short_badge = 'PTS: Nonaktif';
                            } elseif ($jml_siswa <= 0) {
                                $badge_class = 'bg-neutral-100 text-neutral-600 border border-neutral-200';
                                $icon = 'solar:info-circle-bold';
                                $label = 'Kosong';
                                $status_text = 'Kosong';
                                $short_badge = 'PTS: Kosong';
                            } elseif ($jml_desc >= $jml_siswa) {
                                $badge_class = 'bg-success-50 text-success-700 border border-success-200';
                                $icon = 'solar:check-circle-bold';
                                $label = 'Lengkap (' . $jml_desc . '/' . $jml_siswa . ')';
                                $status_text = 'Lengkap';
                                $short_badge = 'PTS: Lengkap';
                            } elseif ($jml_desc > 0) {
                                $badge_class = 'bg-warning-50 text-warning-700 border border-warning-200';
                                $icon = 'solar:clock-circle-bold';
                                $label = 'Proses (' . $jml_desc . '/' . $jml_siswa . ')';
                                $status_text = 'Proses';
                                $short_badge = 'PTS: ' . $jml_desc . '/' . $jml_siswa;
                            } else {
                                $badge_class = 'bg-danger-50 text-danger-700 border border-danger-200';
                                $icon = 'solar:close-circle-bold';
                                $label = 'Belum (' . $jml_desc . '/' . $jml_siswa . ')';
                                $status_text = 'Belum';
                                $short_badge = 'PTS: Belum';
                            }

                            $accordionId = "collapseNilaiSelect" . $row->id_pembelajaran_mapel;
                            $headingId   = "headingNilaiSelect" . $row->id_pembelajaran_mapel;
                            $nama_kelas  = trim((isset($row->nama_lembaga_singkat) && $row->nama_lembaga_singkat ? $row->nama_lembaga_singkat : $row->nama_lembaga) . ' ' . $row->nama_tingkat . ' - ' . $row->nama_rombel);
                            $searchableText = strtolower(html_escape($row->nama_mapel . ' ' . $nama_kelas . ' ' . $row->tahun_pelajaran . ' ' . $row->semester . ' ' . $status_text . ' deskripsi'));
                            ?>
                            <div class="accordion-item border radius-8 mb-12 mobile-nilai-select-card" data-search="<?php echo $searchableText; ?>">
                                <h2 class="accordion-header" id="<?php echo $headingId; ?>">
                                    <button class="accordion-button collapsed px-16 py-12 text-sm fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo $accordionId; ?>" aria-expanded="false">
                                        <div class="d-flex flex-column gap-1 w-100 me-12">
                                            <div class="d-flex align-items-center justify-content-between">
                                                <span class="text-primary-600 fw-bold"><?php echo html_escape($row->nama_mapel); ?></span>
                                                <span class="badge <?php echo $badge_nilai_class; ?> px-8 py-2 radius-4 text-xs"><?php echo $label_nilai; ?></span>
                                            </div>
                                            <div class="d-flex align-items-center justify-content-between gap-12 text-xs text-secondary-light mt-4">
                                                <span><iconify-icon icon="solar:users-group-two-rounded-linear" class="me-4"></iconify-icon><?php echo html_escape($nama_kelas); ?></span>
                                                <span class="badge <?php echo $badge_class; ?> px-6 py-2 radius-4 text-2xs fw-semibold"><?php echo $short_badge; ?></span>
                                            </div>
                                        </div>
                                    </button>
                                </h2>
                                <div id="<?php echo $accordionId; ?>" class="accordion-collapse collapse" aria-labelledby="<?php echo $headingId; ?>" data-bs-parent="#accordionNilaiSelectMobile">
                                    <div class="accordion-body p-16 bg-neutral-50 radius-bottom-8">
                                        <div class="row gy-2 text-xs mb-12">
                                            <div class="col-6">
                                                <span class="text-secondary-light d-block mb-2">Tahun / Sem</span>
                                                <span class="fw-semibold text-primary-light"><?php echo html_escape($row->tahun_pelajaran) ?> (<?php echo html_escape($row->semester) ?>)</span>
                                            </div>
                                            <div class="col-6">
                                                <span class="text-secondary-light d-block mb-2">Kelas / Rombel</span>
                                                <span class="fw-semibold text-primary-light"><?php echo html_escape($nama_kelas); ?></span>
                                            </div>
                                            <div class="col-6 mt-8">
                                                <span class="text-secondary-light d-block mb-2">Nilai Terisi</span>
                                                <span class="badge <?php echo $badge_nilai_class; ?> px-8 py-4 radius-4 text-xs fw-semibold"><?php echo $label_nilai; ?></span>
                                            </div>
                                            <div class="col-6 mt-8">
                                                <span class="text-secondary-light d-block mb-2">Deskripsi Rapor PTS</span>
                                                <span class="badge <?php echo $badge_class; ?> px-8 py-4 radius-4 text-xs fw-semibold d-inline-flex align-items-center gap-1">
                                                    <iconify-icon icon="<?php echo $icon; ?>" class="text-xs"></iconify-icon>
                                                    <span><?php echo $label; ?></span>
                                                </span>
                                            </div>
                                        </div>

                                        <div class="mt-16 pt-12 border-top d-flex gap-2">
                                            <a href="<?php echo url('guru/input_nilai/' . $row->id_pembelajaran_mapel) ?>" class="btn btn-primary-600 btn-sm text-white radius-8 w-50 d-flex align-items-center justify-content-center gap-1 py-8 fw-semibold">
                                                <iconify-icon icon="solar:pen-linear" class="text-base"></iconify-icon> Input Nilai
                                            </a>
                                            <a href="<?php echo url('guru/rapor_tengah_semester/' . $row->id_pembelajaran_mapel) ?>" class="btn btn-outline-success btn-sm radius-8 w-50 d-flex align-items-center justify-content-center gap-1 py-8 fw-semibold">
                                                <iconify-icon icon="solar:diploma-verified-bold" class="text-base"></iconify-icon> Rapor PTS
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div id="noMobileNilaiSelectResult" class="text-center py-24 text-secondary-light d-none">
                        <iconify-icon icon="solar:magnifer-bug-linear" style="font-size: 32px;" class="mb-8"></iconify-icon>
                        <p class="text-sm">Data pembelajaran tidak ditemukan.</p>
                    </div>
                <?php else: ?>
                    <div class="text-center py-24 text-secondary-light">
                        <p class="text-sm">Belum ada kelas pembelajaran untuk input nilai.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php include viewPath('includes/footer'); ?>
<script>
    let table = new DataTable('#dataTable');

    $(document).ready(function() {
        $('#mobileNilaiSelectSearch').on('keyup input', function() {
            let q = $(this).val().toLowerCase().trim();
            let matchCount = 0;

            $('.mobile-nilai-select-card').each(function() {
                let text = $(this).attr('data-search') || '';
                if (text.indexOf(q) !== -1) {
                    $(this).removeClass('d-none');
                    matchCount++;
                } else {
                    $(this).addClass('d-none');
                }
            });

            if (matchCount === 0) {
                $('#noMobileNilaiSelectResult').removeClass('d-none');
            } else {
                $('#noMobileNilaiSelectResult').addClass('d-none');
            }
        });
    });
</script>