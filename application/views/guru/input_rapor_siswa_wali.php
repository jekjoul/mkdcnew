<?php include viewPath('includes/header'); ?>
<div class="dashboard-main-body">
    <!-- Header Back & Title -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h5 class="mb-1">Kelengkapan Rapor PTS: <?php echo html_escape($siswa->nama_siswa); ?></h5>
            <p class="text-secondary-light text-sm mb-0">
                <?php echo html_escape($pembelajaran->nama_lembaga); ?> &mdash; <?php echo html_escape($pembelajaran->nama_tingkat . ' ' . $pembelajaran->nama_rombel); ?> | Semester <?php echo html_escape($pembelajaran->semester); ?>
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?php echo url('guru/rapor_wali_kelas/' . $pembelajaran->id_pembelajaran); ?>" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
                <iconify-icon icon="solar:arrow-left-linear"></iconify-icon> Kembali ke Kelas
            </a>
            <a href="<?php echo url('guru/cetak_rapor_pts/' . $pembelajaran->id_pembelajaran . '/' . $siswa->id_siswa); ?>" target="_blank" class="btn btn-sm btn-success-600 d-inline-flex align-items-center gap-2 shadow-sm">
                <iconify-icon icon="solar:printer-bold" class="text-lg"></iconify-icon> Cetak Rapor Siswa Ini
            </a>
        </div>
    </div>

    <form method="post" action="<?php echo url('guru/simpan_rapor_siswa_wali/' . $pembelajaran->id_pembelajaran . '/' . $siswa->id_siswa); ?>">
        <div class="row gy-4">
            <!-- Kolom Kiri: Ketidakhadiran & Catatan Karakter -->
            <div class="col-lg-4">
                <!-- 1. Ketidakhadiran -->
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-primary-600 text-white">
                        <h6 class="mb-0 text-white d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:calendar-date-bold"></iconify-icon>
                            Ketidakhadiran (Hari)
                        </h6>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <label class="form-label text-sm fw-medium">Sakit (S):</label>
                            <div class="input-group input-group-sm">
                                <input type="number" name="sakit" class="form-control" min="0" value="<?php echo (int)($catatan_siswa ? $catatan_siswa->sakit : 0); ?>">
                                <span class="input-group-text">Hari</span>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-sm fw-medium">Izin (I):</label>
                            <div class="input-group input-group-sm">
                                <input type="number" name="izin" class="form-control" min="0" value="<?php echo (int)($catatan_siswa ? $catatan_siswa->izin : 0); ?>">
                                <span class="input-group-text">Hari</span>
                            </div>
                        </div>
                        <div class="mb-2">
                            <label class="form-label text-sm fw-medium">Tanpa Keterangan / Alpa (A):</label>
                            <div class="input-group input-group-sm">
                                <input type="number" name="alpa" class="form-control" min="0" value="<?php echo (int)($catatan_siswa ? $catatan_siswa->alpa : 0); ?>">
                                <span class="input-group-text">Hari</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 2. Catatan Wali Kelas -->
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-primary-600 text-white">
                        <h6 class="mb-0 text-white d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:chat-round-line-bold"></iconify-icon>
                            Catatan Wali Kelas
                        </h6>
                    </div>
                    <div class="card-body">
                        <label class="form-label text-sm fw-medium">Perkembangan Karakter &amp; Sikap:</label>
                        <textarea name="catatan_wali" id="textareaCatatan" class="form-control form-control-sm mb-2" rows="4" placeholder="Tuliskan catatan apresiasi atau evaluasi perkembangan belajar ananda..."><?php echo html_escape($catatan_siswa ? $catatan_siswa->catatan_wali_kelas : ''); ?></textarea>
                        
                        <div class="text-xs text-secondary-light mb-2">Pilihan Template Cepat:</div>
                        <div class="d-flex flex-column gap-1">
                            <button type="button" class="btn btn-xs btn-outline-primary text-start" onclick="setDetailCatatan('Ananda menunjukkan semangat belajar dan adab yang baik dalam kegiatan pembelajaran tengah semester ini. Teruslah istiqamah dan tingkatkan prestasimu.')">
                                &bull; Sangat Baik &amp; Berakhlak
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-warning text-start" onclick="setDetailCatatan('Perlu meningkatkan kedisiplinan dan keaktifan dalam menyelesaikan tugas mandiri agar pemahaman materi lebih optimal.')">
                                &bull; Perlu Peningkatan Disiplin
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-success text-start" onclick="setDetailCatatan('Alhamdulillah capaian hasil belajar ananda sangat membanggakan, pertahankan integritas dan keteladanan bagi teman-temannya.')">
                                &bull; Prestasi Sangat Memuaskan
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Capaian Kompetensi Mapel -->
            <div class="col-lg-8">
                <div class="card shadow-sm border-0">
                    <div class="card-header bg-primary-600 text-white d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 text-white d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:book-bookmark-bold"></iconify-icon>
                            Capaian Kompetensi Mata Pelajaran
                        </h6>
                        <span class="badge bg-white text-primary-600"><?php echo count($nilai_mapel); ?> Mata Pelajaran</span>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table bordered-table mb-0 align-middle">
                                <thead>
                                    <tr class="bg-neutral-50 text-xs">
                                        <th style="width: 35px;" class="text-center">No</th>
                                        <th style="width: 200px;">Mata Pelajaran &amp; Nilai</th>
                                        <th>Capaian Kompetensi / Catatan Narasi Pembelajaran</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $no = 1;
                                    foreach ($nilai_mapel as $nm): 
                                        $id_pm = $nm['id_pembelajaran_mapel'];
                                        $deskripsi = !empty($nm['capaian_kompetensi']) ? $nm['capaian_kompetensi'] : $nm['rekomendasi_capaian'];
                                    ?>
                                        <tr>
                                            <td class="text-center fw-medium"><?php echo $no++; ?></td>
                                            <td>
                                                <strong class="text-neutral-800 d-block"><?php echo html_escape($nm['nama_mapel']); ?></strong>
                                                <div class="text-xs text-secondary-light">Guru: <?php echo html_escape($nm['nama_guru'] ?: '-'); ?></div>
                                                <div class="d-flex gap-2 mt-1 text-xs">
                                                    <span class="badge bg-neutral-100 text-neutral-700">Form: <?php echo ($nm['formatif'] !== null) ? round($nm['formatif']) : '-'; ?></span>
                                                    <span class="badge bg-neutral-100 text-neutral-700">STS: <?php echo ($nm['psts'] !== null) ? round($nm['psts']) : '-'; ?></span>
                                                    <span class="badge bg-primary-100 text-primary-700 fw-bold">Akhir: <?php echo ($nm['nilai_akhir'] !== null) ? round($nm['nilai_akhir']) : '-'; ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <textarea name="capaian[<?php echo $id_pm; ?>]" id="cap_<?php echo $id_pm; ?>" class="form-control form-control-sm" rows="2"><?php echo html_escape($deskripsi); ?></textarea>
                                                <div class="d-flex justify-content-end mt-1">
                                                    <button type="button" class="btn btn-xs btn-link text-primary-600 p-0 text-decoration-none" onclick="document.getElementById('cap_<?php echo $id_pm; ?>').value = '<?php echo addslashes($nm['rekomendasi_capaian']); ?>';">
                                                        <iconify-icon icon="solar:restart-linear"></iconify-icon> Reset Rekomendasi
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-neutral-50 d-flex justify-content-end gap-2 p-3">
                        <a href="<?php echo url('guru/rapor_wali_kelas/' . $pembelajaran->id_pembelajaran); ?>" class="btn btn-outline-secondary btn-sm">Batal</a>
                        <button type="submit" class="btn btn-primary-600 btn-sm d-inline-flex align-items-center gap-2">
                            <iconify-icon icon="solar:diskette-bold"></iconify-icon> Simpan Rapor Siswa
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
<?php include viewPath('includes/footer'); ?>
<script>
    function setDetailCatatan(text) {
        var el = document.getElementById('textareaCatatan');
        if (el) {
            el.value = text;
            el.focus();
        }
    }
</script>
