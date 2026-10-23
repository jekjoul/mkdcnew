<?php include viewPath('includes/header'); ?>
<div class="dashboard-main-body">

    <!-- Header Card Rombel & Pengaturan Titimangsa -->
    <div class="row gy-4 mb-4">
        <!-- 1. Info Rombel Wali Kelas -->
        <div class="col-lg-5">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-header bg-primary-600 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 text-white d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:users-group-two-rounded-bold" class="text-xl"></iconify-icon>
                        Kelas yang Diampu (Wali Kelas)
                    </h6>
                </div>
                <div class="card-body">
                    <?php if (count($daftar_wali) > 1): ?>
                        <div class="mb-3">
                            <label class="form-label fw-semibold text-sm">Pilih Kelas / Rombel:</label>
                            <select class="form-select form-select-sm" onchange="window.location.href='<?php echo url('guru/rapor_wali_kelas/') ?>' + this.value;">
                                <?php foreach ($daftar_wali as $dw): ?>
                                    <option value="<?php echo $dw->id_pembelajaran; ?>" <?php echo ($dw->id_pembelajaran == $id_pembelajaran) ? 'selected' : ''; ?>>
                                        <?php echo html_escape($dw->nama_lembaga_singkat ?: $dw->nama_lembaga); ?> - <?php echo html_escape($dw->nama_tingkat . ' ' . $dw->nama_rombel); ?> (<?php echo (int)$dw->jumlah_siswa; ?> Siswa)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>

                    <div class="p-3 bg-neutral-50 rounded-3 border">
                        <div class="row gy-2 text-sm">
                            <div class="col-sm-6">
                                <span class="text-secondary-light text-xs d-block">Lembaga:</span>
                                <strong class="text-neutral-800"><?php echo html_escape($pembelajaran->nama_lembaga); ?></strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="text-secondary-light text-xs d-block">Kelas / Rombel:</span>
                                <strong class="text-primary-600"><?php echo html_escape($pembelajaran->nama_tingkat . ' - ' . $pembelajaran->nama_rombel); ?></strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="text-secondary-light text-xs d-block">Tahun Pelajaran:</span>
                                <strong class="text-neutral-800"><?php echo html_escape($pembelajaran->tahun_pelajaran . ' (' . $pembelajaran->semester . ')'); ?></strong>
                            </div>
                            <div class="col-sm-6">
                                <span class="text-secondary-light text-xs d-block">Mata Pelajaran:</span>
                                <strong class="text-neutral-800"><?php echo count($mapel_list); ?> Mapel Terdaftar</strong>
                            </div>
                            <div class="col-12 border-top pt-2 mt-2">
                                <span class="text-secondary-light text-xs d-block">Wali Kelas:</span>
                                <strong class="text-neutral-800"><?php echo html_escape($pembelajaran->nama_wali_kelas); ?></strong>
                                <?php if (!empty($pembelajaran->niy_wali_kelas)): ?>
                                    <span class="text-secondary-light text-xs">(NIY. <?php echo html_escape($pembelajaran->niy_wali_kelas); ?>)</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Pengaturan Titimangsa & Tombol Cetak Kelas -->
        <div class="col-lg-7">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-header bg-primary-600 d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 text-white d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:calendar-date-bold" class="text-xl"></iconify-icon>
                        Titimangsa &amp; Cetak Rapor Tengah Semester (PTS/STS)
                    </h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold text-sm">Tempat Penerbitan (Kota/Kab):</label>
                            <input type="text" form="formRaporMassal" name="tempat_terbit" class="form-control form-control-sm" value="<?php echo html_escape($setting_rapor->tempat_terbit); ?>" required placeholder="Contoh: Ciamis">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold text-sm">Tanggal Rapor:</label>
                            <input type="date" form="formRaporMassal" name="tanggal_rapor" class="form-control form-control-sm" value="<?php echo html_escape($setting_rapor->tanggal_rapor); ?>" required>
                        </div>
                        <input type="hidden" form="formRaporMassal" name="mode_ttd_submitted" value="1">
                        <div class="col-sm-6">
                            <div class="form-check form-switch mt-1">
                                <input class="form-check-input" type="checkbox" form="formRaporMassal" name="pakai_ttd" id="switch_pakai_ttd" value="1" <?php echo (!isset($setting_rapor->pakai_ttd) || $setting_rapor->pakai_ttd == 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-semibold text-xs" for="switch_pakai_ttd">
                                    Tanda Tangan Digital (Wali & Kamad)
                                </label>
                            </div>
                            <small class="text-muted d-block" style="font-size: 11px;">Otomatis tempel tanda tangan saat cetak.</small>
                        </div>
                        <div class="col-sm-6">
                            <div class="form-check form-switch mt-1">
                                <input class="form-check-input" type="checkbox" form="formRaporMassal" name="pakai_stempel" id="switch_pakai_stempel" value="1" <?php echo (!isset($setting_rapor->pakai_stempel) || $setting_rapor->pakai_stempel == 1) ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-semibold text-xs" for="switch_pakai_stempel">
                                    Stempel Resmi Madrasah
                                </label>
                            </div>
                            <small class="text-muted d-block" style="font-size: 11px;">Otomatis tempel stempel resmi madrasah.</small>
                        </div>
                        <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 pt-2 border-top">
                            <button type="submit" form="formRaporMassal" class="btn btn-sm btn-primary-600 d-inline-flex align-items-center gap-2">
                                <iconify-icon icon="solar:diskette-bold" class="text-lg"></iconify-icon> Simpan Semua Perubahan
                            </button>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <a href="<?php echo url('guru/persentase_rapor_pts/' . $id_pembelajaran); ?>" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
                                    <iconify-icon icon="solar:chart-2-bold" class="text-base"></iconify-icon> Persentase Pengisian Nilai
                                </a>
                                <a href="<?php echo url('guru/cetak_rapor_pts/' . $id_pembelajaran . '/all'); ?>" target="_blank" class="btn btn-sm btn-success-600 d-inline-flex align-items-center gap-2 shadow-sm">
                                    <iconify-icon icon="solar:printer-bold" class="text-lg"></iconify-icon> Cetak Rapor 1 Kelas (Semua Siswa)
                                </a>
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-info py-2 px-3 mt-3 mb-0 text-xs d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:info-circle-bold" class="text-base flex-shrink-0 text-info-600"></iconify-icon>
                        <span>Sebagai <strong>Wali Kelas</strong>, Anda dapat mengisi data <strong>Ketidakhadiran</strong> dan <strong>Catatan Perkembangan Karakter</strong> di tabel bawah ini, lalu simpan dan langsung cetak rapor.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabel Input Massal Siswa Rombel -->
    <div class="card shadow-sm border-0 mt-3">
        <div class="card-header bg-primary-600 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h6 class="mb-0 text-white d-flex align-items-center gap-2">
                <iconify-icon icon="solar:user-id-bold" class="text-xl"></iconify-icon>
                Daftar Siswa, Ketidakhadiran, &amp; Catatan Wali Kelas
            </h6>
            <span class="badge bg-white text-primary-600 fw-semibold px-3 py-2">Total <?php echo count($siswa_list); ?> Peserta Didik</span>
        </div>
        <div class="card-body p-3">
            <?php if (empty($siswa_list)): ?>
                <div class="alert alert-warning text-center my-3">
                    Belum ada siswa terdaftar dalam kelas / rombel ini.
                </div>
            <?php else: ?>
                <form id="formRaporMassal" method="post" action="<?php echo url('guru/simpan_rapor_wali_kelas/' . $id_pembelajaran); ?>">
                    <div class="table-responsive">
                        <table class="table bordered-table table-hover align-middle" id="tableRaporWali">
                            <thead>
                                <tr class="bg-neutral-50 text-xs text-uppercase">
                                    <th style="width: 40px;" class="text-center">No</th>
                                    <th style="width: 200px;">Nama Siswa</th>
                                    <th style="width: 140px;" class="text-center">
                                        Ketidakhadiran<br>
                                        <span class="text-secondary-light fw-normal" style="font-size: 10px;">(S / I / A)</span>
                                    </th>
                                    <th style="min-width: 280px;">Catatan Wali Kelas / Perkembangan Karakter</th>
                                    <th style="width: 120px;" class="text-center">Status Mapel</th>
                                    <th style="width: 130px;" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                $total_mapel = count($mapel_list);
                                foreach ($siswa_list as $s): 
                                    $id_s = $s->id_siswa;
                                    $rek = isset($rekap_input[$id_s]) ? $rekap_input[$id_s] : ['sakit'=>0,'izin'=>0,'alpa'=>0,'catatan_wali'=>'','jml_capaian_terisi'=>0];
                                ?>
                                    <tr>
                                        <td class="text-center fw-medium"><?php echo $no++; ?></td>
                                        <td>
                                            <span class="fw-bold text-neutral-800 d-block text-sm"><?php echo html_escape($s->nama_siswa); ?></span>
                                            <span class="text-xs text-secondary-light">NISN: <?php echo html_escape($s->nisn ?: '-'); ?></span>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center justify-content-center gap-1">
                                                <div class="text-center" title="Sakit">
                                                    <span class="text-xs fw-semibold text-info-700 d-block">S</span>
                                                    <input type="number" name="sakit[<?php echo $id_s; ?>]" class="form-control form-control-sm text-center px-1" style="width: 42px; height: 30px;" min="0" value="<?php echo (int)$rek['sakit']; ?>">
                                                </div>
                                                <div class="text-center" title="Izin">
                                                    <span class="text-xs fw-semibold text-warning-700 d-block">I</span>
                                                    <input type="number" name="izin[<?php echo $id_s; ?>]" class="form-control form-control-sm text-center px-1" style="width: 42px; height: 30px;" min="0" value="<?php echo (int)$rek['izin']; ?>">
                                                </div>
                                                <div class="text-center" title="Alpa / Tanpa Keterangan">
                                                    <span class="text-xs fw-semibold text-danger-700 d-block">A</span>
                                                    <input type="number" name="alpa[<?php echo $id_s; ?>]" class="form-control form-control-sm text-center px-1" style="width: 42px; height: 30px;" min="0" value="<?php echo (int)$rek['alpa']; ?>">
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="position-relative">
                                                <textarea name="catatan_wali[<?php echo $id_s; ?>]" id="catatan_<?php echo $id_s; ?>" class="form-control form-control-sm" rows="2" placeholder="Tulis catatan perkembangan karakter..."><?php echo html_escape($rek['catatan_wali']); ?></textarea>
                                                <div class="d-flex gap-1 mt-1">
                                                    <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size: 10px;" onclick="setCatatan(<?php echo $id_s; ?>, 'Ananda menunjukkan semangat belajar dan adab yang baik dalam kegiatan pembelajaran tengah semester ini. Teruslah istiqamah dan tingkatkan prestasimu.')">
                                                        + Positif
                                                    </button>
                                                    <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size: 10px;" onclick="setCatatan(<?php echo $id_s; ?>, 'Perlu meningkatkan disiplin dan keaktifan dalam menyelesaikan tugas mandiri agar pemahaman materi lebih optimal.')">
                                                        + Motivasi
                                                    </button>
                                                    <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" style="font-size: 10px;" onclick="setCatatan(<?php echo $id_s; ?>, 'Alhamdulillah prestasi dan ketekunan ananda sangat memuaskan, pertahankan adab serta keteladanan yang baik.')">
                                                        + Sangat Baik
                                                    </button>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($rek['jml_capaian_terisi'] >= $total_mapel && $total_mapel > 0): ?>
                                                <span class="badge bg-success-100 text-success-700 text-xs px-2 py-1">
                                                    <iconify-icon icon="solar:check-circle-bold"></iconify-icon> Lengkap (<?php echo $rek['jml_capaian_terisi']; ?>/<?php echo $total_mapel; ?>)
                                                </span>
                                            <?php elseif ($rek['jml_capaian_terisi'] > 0): ?>
                                                <span class="badge bg-warning-100 text-warning-700 text-xs px-2 py-1">
                                                    <?php echo $rek['jml_capaian_terisi']; ?> / <?php echo $total_mapel; ?> Mapel
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-neutral-200 text-secondary-light text-xs px-2 py-1">
                                                    Auto-Narasi
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex justify-content-center align-items-center gap-1">
                                                <a href="<?php echo url('guru/input_rapor_siswa_wali/' . $id_pembelajaran . '/' . $id_s); ?>" class="btn btn-xs btn-outline-primary d-inline-flex align-items-center gap-1" title="Lihat Nilai & Capaian Mapel">
                                                    <iconify-icon icon="solar:pen-linear"></iconify-icon> Detail
                                                </a>
                                                <a href="<?php echo url('guru/cetak_rapor_pts/' . $id_pembelajaran . '/' . $id_s); ?>" target="_blank" class="btn btn-xs btn-success-600 d-inline-flex align-items-center gap-1 shadow-sm" title="Cetak Rapor Siswa Ini">
                                                    <iconify-icon icon="solar:printer-bold"></iconify-icon> Cetak
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Bottom Bar Action -->
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4 pt-3 border-top">
                        <div class="text-secondary-light text-xs">
                            <iconify-icon icon="solar:check-read-linear" class="text-sm text-success-600"></iconify-icon> Pastikan Anda menekan tombol simpan setelah mengubah absensi atau catatan siswa.
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary-600 px-4 py-2 d-inline-flex align-items-center gap-2 shadow-sm">
                                <iconify-icon icon="solar:diskette-bold" class="text-lg"></iconify-icon>
                                <span class="fw-semibold">Simpan Semua Data Siswa</span>
                            </button>
                        </div>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php include viewPath('includes/footer'); ?>
<script>
    function setCatatan(idSiswa, teks) {
        var el = document.getElementById('catatan_' + idSiswa);
        if (el) {
            el.value = teks;
            el.focus();
        }
    }
</script>
