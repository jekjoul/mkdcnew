<?php include viewPath('includes/header'); ?>
<div class="dashboard-main-body">
    <!-- Header Card Pilihan Rombel & Pengaturan Cetak -->
    <div class="row gy-4 mb-4">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header bg-warning-900 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 text-light d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:users-group-two-rounded-bold" class="text-xl"></iconify-icon>
                        Pilih Kelas / Rombel Pembelajaran
                    </h6>
                </div>
                <div class="card-body">
                    <form method="get" action="<?php echo url('nilai_siswa/rapor_tengah_semester') ?>" id="formSelectRombel">
                        <label class="form-label fw-semibold">Pilih Kelas / Rombel Aktif:</label>
                        <select name="pembelajaran" class="form-select form-select-sm" onchange="window.location.href='<?php echo url('nilai_siswa/rapor_tengah_semester/') ?>' + this.value;">
                            <?php foreach ($daftar_pembelajaran as $dp): ?>
                                <option value="<?php echo $dp->id_pembelajaran; ?>" <?php echo ($dp->id_pembelajaran == $id_pembelajaran) ? 'selected' : ''; ?>>
                                    <?php echo html_escape($dp->nama_lembaga_singkat ?: $dp->nama_lembaga); ?> - <?php echo html_escape($dp->nama_tingkat . ' ' . $dp->nama_rombel); ?> (<?php echo (int)$dp->jumlah_siswa; ?> Siswa)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>

                    <?php if ($pembelajaran): ?>
                        <div class="mt-3 p-3 bg-neutral-50 rounded-3 border">
                            <div class="row gy-2 text-sm">
                                <div class="col-sm-6">
                                    <span class="text-secondary-light d-block">Lembaga:</span>
                                    <strong class="text-neutral-800"><?php echo html_escape($pembelajaran->nama_lembaga); ?></strong>
                                </div>
                                <div class="col-sm-6">
                                    <span class="text-secondary-light d-block">Tahun / Semester:</span>
                                    <strong class="text-neutral-800"><?php echo html_escape($pembelajaran->tahun_pelajaran . ' (' . $pembelajaran->semester . ')'); ?></strong>
                                </div>
                                <div class="col-sm-6">
                                    <span class="text-secondary-light d-block">Wali Kelas:</span>
                                    <strong class="text-neutral-800"><?php echo html_escape($pembelajaran->nama_wali_kelas ?: 'Belum ditentukan'); ?></strong>
                                    <?php if (!empty($pembelajaran->niy_wali_kelas)): ?>
                                        <div class="text-secondary-light text-xs">NIY: <?php echo html_escape($pembelajaran->niy_wali_kelas); ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-sm-6">
                                    <span class="text-secondary-light d-block">Total Mata Pelajaran:</span>
                                    <strong class="text-neutral-800"><?php echo count($mapel_list); ?> Mata Pelajaran</strong>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header bg-warning-900 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 text-light d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:calendar-date-bold" class="text-xl"></iconify-icon>
                        Pengaturan Titimangsa & Cetak Rapor
                    </h6>
                </div>
                <div class="card-body">
                    <?php if ($pembelajaran): ?>
                        <form method="post" action="<?php echo url('nilai_siswa/simpan_setting_rapor/' . $id_pembelajaran); ?>">
                            <div class="row g-3 align-items-end">
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">Tempat Penerbitan (Kota/Kab):</label>
                                    <input type="text" name="tempat_terbit" class="form-control form-control-sm" value="<?php echo html_escape($setting_rapor->tempat_terbit); ?>" required placeholder="Contoh: Ciamis">
                                </div>
                                <div class="col-sm-6">
                                    <label class="form-label fw-semibold">Tanggal Pembagian Rapor:</label>
                                    <input type="date" name="tanggal_rapor" class="form-control form-control-sm" value="<?php echo html_escape($setting_rapor->tanggal_rapor); ?>" required>
                                </div>
                                <div class="col-sm-6">
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" name="pakai_ttd" id="switch_pakai_ttd" value="1" <?php echo (!isset($setting_rapor->pakai_ttd) || $setting_rapor->pakai_ttd == 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label fw-semibold" for="switch_pakai_ttd">
                                            Tanda Tangan Digital (Wali & Kamad)
                                        </label>
                                    </div>
                                    <small class="text-muted d-block" style="font-size: 11px;">Jika aktif, tanda tangan digital otomatis dicetak.</small>
                                </div>
                                <div class="col-sm-6">
                                    <div class="form-check form-switch mt-2">
                                        <input class="form-check-input" type="checkbox" name="pakai_stempel" id="switch_pakai_stempel" value="1" <?php echo (!isset($setting_rapor->pakai_stempel) || $setting_rapor->pakai_stempel == 1) ? 'checked' : ''; ?>>
                                        <label class="form-check-label fw-semibold" for="switch_pakai_stempel">
                                            Stempel Resmi Lembaga
                                        </label>
                                    </div>
                                    <small class="text-muted d-block" style="font-size: 11px;">Jika aktif, stempel madrasah ikut dicetak.</small>
                                </div>
                                <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-2 border-top">
                                    <button type="submit" class="btn btn-sm btn-primary-600 d-inline-flex align-items-center gap-2">
                                        <iconify-icon icon="solar:diskette-bold"></iconify-icon> Simpan Pengaturan
                                    </button>
                                    <a href="<?php echo url('nilai_siswa/cetak_rapor_pts/' . $id_pembelajaran . '/all'); ?>" target="_blank" class="btn btn-sm btn-success-600 d-inline-flex align-items-center gap-2">
                                        <iconify-icon icon="solar:printer-bold" class="text-lg"></iconify-icon> Cetak Rapor Satu Kelas (Semua Siswa)
                                    </a>
                                </div>
                            </div>
                        </form>
                        <div class="alert alert-info py-2 px-3 mt-3 mb-0 text-xs d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:info-circle-linear" class="text-base flex-shrink-0"></iconify-icon>
                            <span>Nilai Formatif dan STS diambil otomatis dari menu input nilai. Anda dapat mengisi <strong>Deskripsi Capaian Kompetensi Mapel</strong>, <strong>Ketidakhadiran</strong>, dan <strong>Catatan Wali Kelas</strong> untuk setiap siswa.</span>
                        </div>
                    <?php else: ?>
                        <div class="text-muted text-center py-4">Belum ada kelas / rombel pembelajaran aktif yang dipilih.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Siswa Rombel -->
    <div class="card mt-3">
        <div class="card-header bg-warning-900 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <h6 class="mb-0 text-light d-flex align-items-center gap-2">
                <iconify-icon icon="solar:user-id-bold" class="text-xl"></iconify-icon>
                Daftar Siswa - Rapor Tengah Semester (PTS/STS)
            </h6>
            <div class="d-flex align-items-center gap-2">
                <a href="<?php echo url('nilai_siswa/setting_ttd_stempel/' . (isset($pembelajaran->id_lembaga) ? $pembelajaran->id_lembaga : '')); ?>" class="btn btn-sm btn-info text-white fw-semibold d-inline-flex align-items-center gap-1" title="Pengaturan Tanda Tangan & Stempel Digital">
                    <iconify-icon icon="solar:pen-bold" class="text-base"></iconify-icon> TTD & Stempel
                </a>
                <a href="<?php echo url('nilai_siswa/setting_mapel_rapor_pts/' . $id_pembelajaran); ?>" class="btn btn-sm btn-warning text-dark fw-semibold d-inline-flex align-items-center gap-1" title="Atur Mapel Dicetak">
                    <iconify-icon icon="solar:checklist-minimalistic-bold" class="text-base"></iconify-icon> Ceklis Mapel Rapor PTS
                </a>
                <a href="<?php echo url('nilai_siswa'); ?>" class="btn btn-sm btn-outline-light d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon> Kembali ke Nilai
                </a>
            </div>
        </div>
        <div class="card-body">
            <?php if (empty($siswa_list)): ?>
                <div class="alert alert-warning text-center my-3">
                    Tidak ada siswa terdaftar dalam rombel pembelajaran ini.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table bordered-table table-hover" id="tableSiswaRapor">
                        <thead>
                            <tr>
                                <th style="width: 45px;" class="text-center">No</th>
                                <th>Nama Peserta Didik</th>
                                <th>NIS / NISN</th>
                                <th class="text-center" style="width: 140px;">Ketidakhadiran</th>
                                <th class="text-center" style="width: 160px;">Capaian Mapel</th>
                                <th>Catatan Wali Kelas</th>
                                <th class="text-center" style="width: 180px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            $total_mapel = count($mapel_list);
                            foreach ($siswa_list as $s): 
                                $rek = isset($rekap_input[$s->id_siswa]) ? $rekap_input[$s->id_siswa] : ['sakit'=>0,'izin'=>0,'alpa'=>0,'catatan_wali'=>'','jml_capaian_terisi'=>0];
                            ?>
                                <tr>
                                    <td class="text-center"><?php echo $no++; ?></td>
                                    <td>
                                        <span class="fw-semibold text-neutral-800 d-block"><?php echo html_escape($s->nama_siswa); ?></span>
                                    </td>
                                    <td>
                                        <div class="text-xs text-secondary-light">NIS: <span class="fw-medium text-neutral-700"><?php echo html_escape($s->nipd ?: '-'); ?></span></div>
                                        <div class="text-xs text-secondary-light">NISN: <span class="fw-medium text-neutral-700"><?php echo html_escape($s->nisn ?: '-'); ?></span></div>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center gap-1">
                                            <span class="badge bg-info-100 text-info-700" title="Sakit">S: <?php echo (int)$rek['sakit']; ?></span>
                                            <span class="badge bg-warning-100 text-warning-700" title="Izin">I: <?php echo (int)$rek['izin']; ?></span>
                                            <span class="badge bg-danger-100 text-danger-700" title="Alpa / Tanpa Keterangan">A: <?php echo (int)$rek['alpa']; ?></span>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($rek['jml_capaian_terisi'] >= $total_mapel && $total_mapel > 0): ?>
                                            <span class="badge bg-success-100 text-success-700 d-inline-flex align-items-center gap-1">
                                                <iconify-icon icon="solar:check-circle-bold"></iconify-icon> Lengkap (<?php echo $rek['jml_capaian_terisi']; ?>/<?php echo $total_mapel; ?>)
                                            </span>
                                        <?php elseif ($rek['jml_capaian_terisi'] > 0): ?>
                                            <span class="badge bg-warning-100 text-warning-700">
                                                <?php echo $rek['jml_capaian_terisi']; ?> / <?php echo $total_mapel; ?> Mapel
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-neutral-200 text-secondary-light text-xs">
                                                Default Auto-Narasi
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($rek['catatan_wali'])): ?>
                                            <span class="text-xs text-neutral-700 d-block" style="max-width: 320px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?php echo html_escape($rek['catatan_wali']); ?>">
                                                <?php echo html_escape($rek['catatan_wali']); ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-xs text-secondary-light fst-italic">Catatan apresiasi standar</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="d-flex justify-content-center align-items-center gap-1">
                                            <a href="<?php echo url('nilai_siswa/input_rapor_siswa/' . $id_pembelajaran . '/' . $s->id_siswa); ?>" class="btn btn-xs btn-outline-primary d-inline-flex align-items-center gap-1" title="Isi Capaian Mapel & Absensi">
                                                <iconify-icon icon="solar:pen-linear"></iconify-icon> Edit
                                            </a>
                                            <a href="<?php echo url('nilai_siswa/cetak_rapor_pts/' . $id_pembelajaran . '/' . $s->id_siswa); ?>" target="_blank" class="btn btn-xs btn-success-600 d-inline-flex align-items-center gap-1" title="Cetak Rapor Siswa Ini">
                                                <iconify-icon icon="solar:printer-bold"></iconify-icon> Cetak
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include viewPath('includes/footer'); ?>
<script>
    if (document.getElementById('tableSiswaRapor')) {
        new DataTable('#tableSiswaRapor', { order: [] });
    }
</script>
