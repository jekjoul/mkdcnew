<?php include viewPath('includes/header'); ?>
<div class="dashboard-main-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h5 class="mb-1 text-neutral-800">Kelengkapan Rapor Tengah Semester (PTS)</h5>
            <p class="text-sm text-secondary-light mb-0">
                Data nilai diambil otomatis dari halaman nilai. Guru hanya perlu mengisi atau men-generate deskripsi capaian pembelajaran berdasarkan nilai siswa.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?php if (!empty($item)): ?>
                <a href="<?php echo url('guru/input_nilai/' . $item->id_pembelajaran_mapel); ?>" class="btn btn-sm btn-outline-warning d-inline-flex align-items-center gap-1">
                    <iconify-icon icon="solar:pen-linear"></iconify-icon> Ke Halaman Input Nilai
                </a>
            <?php endif; ?>
            <a href="<?php echo url('guru/nilai'); ?>" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
                <iconify-icon icon="solar:arrow-left-linear"></iconify-icon> Daftar Mapel
            </a>
        </div>
    </div>

    <!-- Pilihan Mata Pelajaran yang Diampu Guru -->
    <div class="card mb-4 border">
        <div class="card-body p-3">
            <div class="row g-3 align-items-center">
                <div class="col-lg-5 col-md-6">
                    <label class="form-label text-xs fw-semibold text-secondary-light mb-1">Pilih Mata Pelajaran & Kelas yang Anda Ampu:</label>
                    <select class="form-select form-select-sm" onchange="window.location.href='<?php echo url('guru/rapor_tengah_semester/') ?>' + this.value;">
                        <?php foreach ($mapel_list as $ml): ?>
                            <option value="<?php echo $ml->id_pembelajaran_mapel; ?>" <?php echo ($ml->id_pembelajaran_mapel == $id_pembelajaran_mapel) ? 'selected' : ''; ?>>
                                <?php echo html_escape($ml->nama_mapel); ?> &mdash; <?php echo html_escape($ml->nama_tingkat . ' ' . $ml->nama_rombel); ?> (<?php echo html_escape($ml->nama_lembaga_singkat ?: $ml->nama_lembaga); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($item): ?>
                    <div class="col-lg-7 col-md-6">
                        <div class="d-flex flex-wrap gap-3 bg-neutral-50 p-2 rounded border">
                            <div>
                                <span class="text-xs text-secondary-light d-block">Kelas / Rombel</span>
                                <strong class="text-sm text-neutral-800"><?php echo html_escape($item->nama_tingkat . ' ' . $item->nama_rombel); ?></strong>
                            </div>
                            <div class="border-start ps-3">
                                <span class="text-xs text-secondary-light d-block">Lembaga</span>
                                <strong class="text-sm text-neutral-800"><?php echo html_escape($item->nama_lembaga); ?></strong>
                            </div>
                            <div class="border-start ps-3">
                                <span class="text-xs text-secondary-light d-block">Tahun / Semester</span>
                                <strong class="text-sm text-neutral-800"><?php echo html_escape($item->tahun_pelajaran . ' (' . $item->semester . ')'); ?></strong>
                            </div>
                            <div class="border-start ps-3">
                                <span class="text-xs text-secondary-light d-block">Total Siswa</span>
                                <strong class="text-sm text-neutral-800"><?php echo count($siswa_data); ?> Siswa</strong>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (!$item): ?>
        <div class="card">
            <div class="card-body text-center py-5 text-secondary-light">
                <iconify-icon icon="solar:folder-error-linear" style="font-size: 48px;" class="mb-2 text-warning-500"></iconify-icon>
                <p>Belum ada mata pelajaran pembelajaran yang dipilih atau Anda belum ditugaskan pada rombel aktif.</p>
            </div>
        </div>
    <?php else: ?>
        <form method="post" action="<?php echo url('guru/simpan_rapor_tengah_semester/' . $item->id_pembelajaran_mapel); ?>">
            <div class="card">
                <div class="card-header bg-warning-900 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h6 class="mb-0 text-light d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:diploma-verified-bold" class="text-xl"></iconify-icon>
                        Deskripsi Capaian Pembelajaran &mdash; <?php echo html_escape($item->nama_mapel); ?>
                    </h6>
                    <button type="button" class="btn btn-xs btn-light text-warning-900 fw-bold d-inline-flex align-items-center gap-1 shadow-sm" onclick="autoGenerateAll();">
                        <iconify-icon icon="solar:magic-stick-bold" class="text-base"></iconify-icon> ✨ Auto-Generate Semua Deskripsi dari Nilai
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table bordered-table mb-0 align-middle">
                            <thead>
                                <tr class="bg-neutral-100">
                                    <th style="width: 45px;" class="text-center">No</th>
                                    <th style="width: 220px;">Nama Siswa</th>
                                    <th style="width: 90px;" class="text-center">Formatif<br><span class="text-xs fw-normal">(Harian)</span></th>
                                    <th style="width: 80px;" class="text-center">STS / PTS</th>
                                    <th style="width: 80px;" class="text-center">Nilai Akhir</th>
                                    <th>Deskripsi Capaian Pembelajaran (Manual / Hasil Generate)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $no = 1;
                                foreach ($siswa_data as $sd): 
                                    $field_id = 'capaian_' . $sd['id_siswa'];
                                ?>
                                    <tr>
                                        <td class="text-center fw-medium"><?php echo $no++; ?></td>
                                        <td>
                                            <strong class="text-neutral-800 d-block"><?php echo html_escape($sd['nama_siswa']); ?></strong>
                                            <span class="text-xs text-secondary-light">NIS: <?php echo html_escape($sd['nipd'] ?: '-'); ?> | NISN: <?php echo html_escape($sd['nisn'] ?: '-'); ?></span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-neutral-100 text-neutral-800 fs-7 fw-bold">
                                                <?php echo ($sd['formatif'] !== null) ? $sd['formatif'] : '-'; ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-neutral-100 text-neutral-800 fs-7 fw-bold">
                                                <?php echo ($sd['psts'] !== null) ? $sd['psts'] : '-'; ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge bg-primary-100 text-primary-700 fs-7 fw-bold">
                                                <?php echo ($sd['nilai_akhir'] !== null) ? $sd['nilai_akhir'] : '-'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column gap-1">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <span class="text-xs text-secondary-light">Capaian Kompetensi / Catatan Pembelajaran:</span>
                                                    <button type="button" class="btn btn-link btn-xs text-primary-600 p-0 text-decoration-none" onclick="isiSaranSiswa('<?php echo $field_id; ?>', `<?php echo addslashes($sd['rekomendasi']); ?>`);">
                                                        ✨ Gunakan Rekomendasi Nilai
                                                    </button>
                                                </div>
                                                <textarea name="capaian[<?php echo $sd['id_siswa']; ?>]" 
                                                          id="<?php echo $field_id; ?>" 
                                                          rows="2" 
                                                          class="form-control form-control-sm guru-capaian-field" 
                                                          data-rekomendasi="<?php echo html_escape($sd['rekomendasi']); ?>" 
                                                          placeholder="Tuliskan capaian kompetensi / catatan pembelajaran siswa ini..."><?php echo html_escape($sd['capaian_kompetensi'] ?: $sd['rekomendasi']); ?></textarea>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white p-3 d-flex flex-wrap justify-content-between align-items-center gap-2 border-top">
                    <div class="text-xs text-secondary-light d-flex align-items-center gap-1">
                        <iconify-icon icon="solar:info-circle-linear" class="text-base"></iconify-icon>
                        Deskripsi yang tersimpan di sini akan langsung dicetak pada lembar Rapor Tengah Semester siswa.
                    </div>
                    <button type="submit" class="btn btn-primary-600 btn-sm d-inline-flex align-items-center gap-2 px-4 py-2">
                        <iconify-icon icon="solar:diskette-bold" class="text-lg"></iconify-icon> Simpan Semua Deskripsi
                    </button>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>
<?php include viewPath('includes/footer'); ?>
<script>
function isiSaranSiswa(id, text) {
    var el = document.getElementById(id);
    if (el) {
        el.value = text;
    }
}

function autoGenerateAll() {
    var fields = document.querySelectorAll('.guru-capaian-field');
    fields.forEach(function(f) {
        var rec = f.getAttribute('data-rekomendasi');
        if (rec) {
            f.value = rec;
        }
    });
}
</script>
