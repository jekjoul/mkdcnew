<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <div class="card">
        <div class="card-header bg-success-900 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h6 class="mb-0 text-light d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:clipboard-check-bold" class="text-xl"></iconify-icon>
                    Input Nilai & Evaluasi Kokurikuler: <?php echo html_escape($koku->nama_kokurikuler) ?>
                </h6>
                <small class="text-white-50">Isi predikat capaian dan catatan evaluasi perkembangan siswa per rombel</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="<?php echo url('kokurikuler/sync_siswa/' . $koku->id_kokurikuler) ?>" class="btn btn-sm btn-outline-light d-inline-flex align-items-center gap-1" onclick="return confirm('Muat ulang dan sinkronkan siswa aktif rombel terbaru? Nilai yang sudah ada tidak akan hilang.')">
                    <iconify-icon icon="solar:restart-bold"></iconify-icon> Sinkron Siswa Rombel
                </a>
                <a href="<?php echo url('kokurikuler') ?>" class="btn btn-sm btn-secondary">Kembali</a>
            </div>
        </div>
        <div class="card-body">
            
            <!-- Baris Filter Rombel & Opsi Massal -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 p-16 bg-neutral-50 radius-12 border mb-20">
                <form action="<?php echo url('kokurikuler/detail/' . $koku->id_kokurikuler) ?>" method="get" class="d-flex align-items-center gap-2 flex-wrap">
                    <label class="text-xs fw-bold text-secondary-light mb-0">Filter Rombel:</label>
                    <select name="rombel" class="form-select form-select-sm radius-8" style="min-width: 180px;" onchange="this.form.submit();">
                        <option value="">-- Tampilkan Semua Rombel --</option>
                        <?php foreach ($rombel_peserta as $rp): ?>
                            <option value="<?php echo html_escape($rp->nama_rombel) ?>" <?php echo ($filter_rombel === $rp->nama_rombel) ? 'selected' : '' ?>>
                                Rombel <?php echo html_escape($rp->nama_rombel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!empty($filter_rombel)): ?>
                        <a href="<?php echo url('kokurikuler/detail/' . $koku->id_kokurikuler) ?>" class="btn btn-sm btn-outline-secondary radius-8 text-xs">Reset Filter</a>
                    <?php endif; ?>
                </form>

                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-primary radius-8 text-xs d-inline-flex align-items-center gap-1" onclick="setMassalPredikat('Baik');">
                        <iconify-icon icon="solar:check-read-linear"></iconify-icon> Set Semua: "Baik"
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-success radius-8 text-xs d-inline-flex align-items-center gap-1" onclick="setMassalPredikat('Sangat Baik');">
                        <iconify-icon icon="solar:star-fall-minimalistic-bold"></iconify-icon> Set Semua: "Sangat Baik"
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary radius-8 text-xs d-inline-flex align-items-center gap-1" onclick="isiDefaultCatatan();">
                        <iconify-icon icon="solar:pen-new-square-bold"></iconify-icon> Isi Catatan Default Kosong
                    </button>
                </div>
            </div>

            <form action="<?php echo url('kokurikuler/update_nilai/' . $koku->id_kokurikuler) ?>" method="post">
                <input type="hidden" name="filter_rombel" value="<?php echo html_escape($filter_rombel) ?>">
                
                <div class="table-responsive">
                    <table class="table bordered-table align-middle mb-0" id="tableNilai">
                        <thead>
                            <tr class="bg-neutral-100">
                                <th style="width: 5%" class="text-center">No</th>
                                <th style="width: 25%">Nama Siswa / NISN</th>
                                <th style="width: 12%">Rombel</th>
                                <th style="width: 20%">Nilai Predikat</th>
                                <th style="width: 38%">Deskripsi / Catatan Capaian Pembimbing</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no=1; foreach($peserta as $p): ?>
                                <tr>
                                    <td class="text-center fw-semibold"><?php echo $no++ ?></td>
                                    <td>
                                        <span class="fw-bold text-primary-900 d-block"><?php echo html_escape($p->nama_siswa) ?></span>
                                        <small class="text-secondary-light text-xs">NISN: <?php echo html_escape($p->nisn ?: '-') ?> | NIPD: <?php echo html_escape($p->nipd ?: '-') ?></small>
                                        <input type="hidden" name="id_kokurikuler_siswa[]" value="<?php echo $p->id_kokurikuler_siswa ?>">
                                    </td>
                                    <td>
                                        <span class="badge bg-info-50 text-info-700 border border-info-200 text-xs font-semibold">
                                            <?php echo html_escape($p->rombel ?: '-') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <select name="nilai[]" class="form-select form-select-sm radius-8 predikat-select" required>
                                            <option value="Sangat Baik" <?php echo ($p->nilai == 'Sangat Baik' || $p->nilai == 'SAB') ? 'selected' : '' ?>>Sangat Baik (SAB)</option>
                                            <option value="Baik" <?php echo ($p->nilai == 'Baik' || empty($p->nilai) || $p->nilai == 'BSH') ? 'selected' : '' ?>>Baik (BSH)</option>
                                            <option value="Cukup" <?php echo ($p->nilai == 'Cukup' || $p->nilai == 'MB') ? 'selected' : '' ?>>Cukup (MB)</option>
                                            <option value="Kurang" <?php echo ($p->nilai == 'Kurang' || $p->nilai == 'BB') ? 'selected' : '' ?>>Kurang (BB)</option>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" name="catatan[]" class="form-control form-control-sm radius-8 catatan-input" value="<?php echo html_escape($p->catatan ?: 'Menunjukkan perkembangan keaktifan dan pemahaman yang sangat baik dalam kegiatan kokurikuler.') ?>" required placeholder="Contoh: Sangat aktif dalam projek dan mampu bekerja sama dalam tim..." style="width: 100%;">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if(empty($peserta)): ?>
                                <tr>
                                    <td colspan="5" class="text-center text-secondary py-32">
                                        <iconify-icon icon="solar:users-group-two-rounded-linear" class="text-4xl text-neutral-400 d-block mb-8"></iconify-icon>
                                        Belum ada data siswa untuk rombel ini. Silakan klik tombol <strong>"Sinkron Siswa Rombel"</strong> di atas.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if(!empty($peserta)): ?>
                    <div class="d-flex justify-content-between align-items-center mt-20 p-16 bg-neutral-50 radius-12 border flex-wrap gap-2">
                        <div class="text-xs text-secondary-light">
                            Menampilkan <strong><?php echo count($peserta) ?></strong> siswa terdaftar dalam kegiatan kokurikuler.
                        </div>
                        <div class="d-flex gap-2">
                            <a href="<?php echo url('kokurikuler') ?>" class="btn btn-outline-secondary radius-8 px-20">Batal</a>
                            <button type="submit" class="btn btn-success-600 text-white radius-8 px-24 fw-bold d-inline-flex align-items-center gap-1">
                                <iconify-icon icon="solar:disk-bold"></iconify-icon> Simpan Semua Nilai &amp; Evaluasi
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>
<script>
    function setMassalPredikat(predikat) {
        if (confirm('Ubah semua predikat siswa pada tabel ini menjadi "' + predikat + '"?')) {
            $('.predikat-select').val(predikat);
        }
    }

    function isiDefaultCatatan() {
        let defText = 'Menunjukkan partisipasi aktif, kreativitas, dan kolaborasi yang baik dalam kegiatan kokurikuler.';
        $('.catatan-input').each(function() {
            if ($(this).val().trim() === '') {
                $(this).val(defText);
            }
        });
    }
</script>
