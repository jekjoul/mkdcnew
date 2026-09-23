<?php include viewPath('includes/header'); ?>
<div class="dashboard-main-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h5 class="mb-1 text-neutral-800">Input Data Rapor Tengah Semester</h5>
            <p class="text-sm text-secondary-light mb-0">
                Pengisian deskripsi Capaian Pembelajaran, Ketidakhadiran, dan Catatan Wali Kelas untuk peserta didik.
            </p>
        </div>
        <a href="<?php echo url('nilai_siswa/rapor_tengah_semester/' . $pembelajaran->id_pembelajaran); ?>" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
            <iconify-icon icon="solar:arrow-left-linear"></iconify-icon> Kembali ke Daftar Siswa
        </a>
    </div>

    <!-- Info Siswa & Kelas -->
    <div class="card mb-4 border shadow-none">
        <div class="card-body p-3 bg-neutral-50 rounded">
            <div class="row gy-3">
                <div class="col-md-3 col-sm-6">
                    <span class="text-xs text-secondary-light d-block">Nama Peserta Didik:</span>
                    <strong class="text-neutral-900 fs-6"><?php echo html_escape($siswa->nama_siswa); ?></strong>
                </div>
                <div class="col-md-3 col-sm-6">
                    <span class="text-xs text-secondary-light d-block">Nomor Induk / NISN:</span>
                    <strong class="text-neutral-800"><?php echo html_escape($siswa->nipd ?: '-'); ?> / <?php echo html_escape($siswa->nisn ?: '-'); ?></strong>
                </div>
                <div class="col-md-3 col-sm-6">
                    <span class="text-xs text-secondary-light d-block">Kelas / Rombel:</span>
                    <strong class="text-neutral-800"><?php echo html_escape($pembelajaran->nama_tingkat . ' - ' . $pembelajaran->nama_rombel); ?></strong>
                </div>
                <div class="col-md-3 col-sm-6">
                    <span class="text-xs text-secondary-light d-block">Tahun / Semester:</span>
                    <strong class="text-neutral-800"><?php echo html_escape($pembelajaran->tahun_pelajaran . ' (' . $pembelajaran->semester . ')'); ?></strong>
                </div>
            </div>
        </div>
    </div>

    <form method="post" action="<?php echo url('nilai_siswa/simpan_rapor_siswa/' . $pembelajaran->id_pembelajaran . '/' . $siswa->id_siswa); ?>">
        
        <!-- Form Ketidakhadiran & Catatan Wali Kelas -->
        <div class="row gy-4 mb-4">
            <div class="col-lg-5">
                <div class="card h-100">
                    <div class="card-header bg-warning-900 py-3">
                        <h6 class="mb-0 text-light d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:calendar-minimalistic-bold" class="text-xl"></iconify-icon>
                            Tabel C. Ketidakhadiran (Jumlah Hari)
                        </h6>
                    </div>
                    <div class="card-body">
                        <p class="text-xs text-secondary-light mb-3">Isikan jumlah hari ketidakhadiran tengah semester ini secara manual:</p>
                        <div class="row g-3">
                            <div class="col-4">
                                <label class="form-label text-sm fw-semibold text-neutral-700">Sakit (S):</label>
                                <div class="input-group input-group-sm">
                                    <input type="number" name="sakit" min="0" class="form-control text-center fw-bold" value="<?php echo (int)($catatan_siswa ? $catatan_siswa->sakit : 0); ?>">
                                    <span class="input-group-text">hari</span>
                                </div>
                            </div>
                            <div class="col-4">
                                <label class="form-label text-sm fw-semibold text-neutral-700">Izin (I):</label>
                                <div class="input-group input-group-sm">
                                    <input type="number" name="izin" min="0" class="form-control text-center fw-bold" value="<?php echo (int)($catatan_siswa ? $catatan_siswa->izin : 0); ?>">
                                    <span class="input-group-text">hari</span>
                                </div>
                            </div>
                            <div class="col-4">
                                <label class="form-label text-sm fw-semibold text-neutral-700">Alpa (A):</label>
                                <div class="input-group input-group-sm">
                                    <input type="number" name="alpa" min="0" class="form-control text-center fw-bold" value="<?php echo (int)($catatan_siswa ? $catatan_siswa->alpa : 0); ?>">
                                    <span class="input-group-text">hari</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-7">
                <div class="card h-100">
                    <div class="card-header bg-warning-900 py-3 d-flex justify-content-between align-items-center">
                        <h6 class="mb-0 text-light d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:chat-round-line-bold" class="text-xl"></iconify-icon>
                            Bagian D. Catatan Wali Kelas / Perkembangan Karakter
                        </h6>
                        <button type="button" class="btn btn-xs btn-outline-light" onclick="document.getElementById('catatanWali').value = `<?php echo addslashes($default_catatan_wali); ?>`;">
                            Gunakan Saran Standar
                        </button>
                    </div>
                    <div class="card-body">
                        <label class="form-label text-xs text-secondary-light">Narasi bimbingan, motivasi belajar, dan karakter peserta didik:</label>
                        <textarea name="catatan_wali_kelas" id="catatanWali" rows="4" class="form-control form-control-sm" placeholder="Tuliskan catatan wali kelas..."><?php echo html_escape($catatan_siswa ? $catatan_siswa->catatan_wali_kelas : $default_catatan_wali); ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel A: Deskripsi Capaian Kompetensi Mata Pelajaran -->
        <div class="card mb-4">
            <div class="card-header bg-warning-900 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h6 class="mb-0 text-light d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:diploma-verified-bold" class="text-xl"></iconify-icon>
                    Tabel A. Capaian Kompetensi / Catatan Pembelajaran Per Mata Pelajaran
                </h6>
                <button type="button" class="btn btn-xs btn-light text-warning-900 fw-semibold d-inline-flex align-items-center gap-1" onclick="isiSemuaSaran();">
                    <iconify-icon icon="solar:magic-stick-bold"></iconify-icon> Isi Semua dengan Rekomendasi Narasi
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table bordered-table mb-0 align-middle">
                        <thead>
                            <tr class="bg-neutral-100">
                                <th style="width: 40px;" class="text-center">No</th>
                                <th style="width: 240px;">Mata Pelajaran</th>
                                <th style="width: 90px;" class="text-center">Formatif (Rata-rata)</th>
                                <th style="width: 80px;" class="text-center">STS / PTS</th>
                                <th style="width: 80px;" class="text-center">Nilai Akhir</th>
                                <th>Capaian Kompetensi / Catatan Pembelajaran (Manual)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $no = 1;
                            foreach ($nilai_mapel as $nm): 
                                $input_id = 'capaian_' . $nm['id_pembelajaran_mapel'];
                            ?>
                                <tr>
                                    <td class="text-center fw-medium"><?php echo $no++; ?></td>
                                    <td>
                                        <strong class="text-neutral-800 d-block"><?php echo html_escape($nm['nama_mapel']); ?></strong>
                                        <span class="text-xs text-secondary-light">Guru: <?php echo html_escape($nm['nama_guru']); ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-neutral-100 text-neutral-800 fs-7 fw-bold">
                                            <?php echo ($nm['formatif'] !== null) ? round($nm['formatif']) : '-'; ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-neutral-100 text-neutral-800 fs-7 fw-bold">
                                            <?php echo ($nm['psts'] !== null) ? round($nm['psts']) : '-'; ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-primary-100 text-primary-700 fs-7 fw-bold">
                                            <?php echo ($nm['nilai_akhir'] !== null) ? round($nm['nilai_akhir']) : '-'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column gap-1">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <small class="text-secondary-light text-xs">Catatan Pembelajaran:</small>
                                                <button type="button" class="btn btn-link btn-xs text-primary-600 p-0 text-decoration-none" onclick="isiSaran('<?php echo $input_id; ?>', `<?php echo addslashes($nm['rekomendasi_capaian']); ?>`);">
                                                    ✨ Gunakan Rekomendasi
                                                </button>
                                            </div>
                                            <textarea name="capaian[<?php echo $nm['id_pembelajaran_mapel']; ?>]" 
                                                      id="<?php echo $input_id; ?>" 
                                                      rows="2" 
                                                      class="form-control form-control-sm capaian-field" 
                                                      data-rekomendasi="<?php echo html_escape($nm['rekomendasi_capaian']); ?>" 
                                                      placeholder="Tuliskan capaian kompetensi / catatan pembelajaran mapel ini..."><?php echo html_escape($nm['capaian_kompetensi'] ?: $nm['rekomendasi_capaian']); ?></textarea>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white p-3 d-flex flex-wrap justify-content-between align-items-center gap-2 border-top">
                <a href="<?php echo url('nilai_siswa/rapor_tengah_semester/' . $pembelajaran->id_pembelajaran); ?>" class="btn btn-outline-secondary btn-sm">
                    Batal / Kembali
                </a>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary-600 btn-sm d-inline-flex align-items-center gap-2">
                        <iconify-icon icon="solar:diskette-bold" class="text-lg"></iconify-icon> Simpan Capaian & Absensi
                    </button>
                    <a href="<?php echo url('nilai_siswa/cetak_rapor_pts/' . $pembelajaran->id_pembelajaran . '/' . $siswa->id_siswa); ?>" target="_blank" class="btn btn-success-600 btn-sm d-inline-flex align-items-center gap-2">
                        <iconify-icon icon="solar:printer-bold" class="text-lg"></iconify-icon> Cetak Rapor
                    </a>
                </div>
            </div>
        </div>
    </form>
</div>
<?php include viewPath('includes/footer'); ?>
<script>
function isiSaran(inputId, text) {
    var el = document.getElementById(inputId);
    if (el) {
        el.value = text;
    }
}

function isiSemuaSaran() {
    var fields = document.querySelectorAll('.capaian-field');
    fields.forEach(function(f) {
        var rec = f.getAttribute('data-rekomendasi');
        if (rec) {
            f.value = rec;
        }
    });
}
</script>
