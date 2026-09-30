<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<?php
if (!function_exists('get_deskripsi_koku_default')) {
    function get_deskripsi_koku_default($predikat, $nama_koku) {
        $p = trim((string)$predikat);
        $nama_koku = trim((string)$nama_koku);
        if ($p === 'Sangat Baik' || $p === 'SAB' || $p === 'A') {
            return 'Sangat aktif, bersemangat, dan menunjukkan pemahaman serta penguasaan yang sangat baik dalam kegiatan kokurikuler ' . $nama_koku . '.';
        } elseif ($p === 'Cukup' || $p === 'MB' || $p === 'C') {
            return 'Cukup aktif dan menunjukkan minat serta pemahaman yang cukup dalam mengikuti kegiatan kokurikuler ' . $nama_koku . '.';
        } elseif ($p === 'Kurang' || $p === 'BB' || $p === 'D') {
            return 'Kurang aktif dan memerlukan bimbingan serta motivasi lebih lanjut dalam kegiatan kokurikuler ' . $nama_koku . '.';
        } else {
            return 'Aktif, menunjukkan perkembangan pemahaman dan partisipasi yang baik dalam kegiatan kokurikuler ' . $nama_koku . '.';
        }
    }
}
?>

<style>
    .deskripsi-updated {
        animation: deskripsiHighlight 1.2s ease-out;
    }
    @keyframes deskripsiHighlight {
        0% {
            background-color: #d1fae5;
            border-color: #10b981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.25);
        }
        100% {
            background-color: #ffffff;
            border-color: #d1d5db;
            box-shadow: none;
        }
    }
    .btn-magic-deskripsi {
        border-top-left-radius: 0 !important;
        border-bottom-left-radius: 0 !important;
    }
</style>

<div class="dashboard-main-body">
    <div class="card radius-12 border-0 shadow-sm">
        <div class="card-header bg-success-900 d-flex justify-content-between align-items-center flex-wrap gap-2 py-16 px-20">
            <div>
                <h6 class="mb-0 text-light d-flex align-items-center gap-2 fw-bold">
                    <iconify-icon icon="solar:clipboard-check-bold" class="text-xl"></iconify-icon>
                    Input Nilai &amp; Evaluasi Kokurikuler: <?php echo html_escape($koku->nama_kokurikuler) ?>
                </h6>
                <small class="text-white-50">Isi predikat capaian dan catatan evaluasi perkembangan siswa per rombel</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="<?php echo url('kokurikuler/sync_siswa/' . $koku->id_kokurikuler) ?>" class="btn btn-sm btn-outline-light d-inline-flex align-items-center gap-1 radius-8" onclick="return confirm('Muat ulang dan sinkronkan siswa aktif rombel terbaru? Nilai yang sudah ada tidak akan hilang.')">
                    <iconify-icon icon="solar:restart-bold"></iconify-icon> Sinkron Siswa Rombel
                </a>
                <a href="<?php echo url('kokurikuler') ?>" class="btn btn-sm btn-secondary radius-8">Kembali</a>
            </div>
        </div>
        <div class="card-body p-20">
            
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

                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span class="text-xs text-secondary-light fw-semibold">Aksi Cepat:</span>
                    <button type="button" class="btn btn-sm btn-outline-success radius-8 text-xs d-inline-flex align-items-center gap-1" onclick="setMassalPredikat('Sangat Baik');" title="Ubah semua predikat menjadi Sangat Baik & perbarui deskripsi">
                        <iconify-icon icon="solar:star-fall-minimalistic-bold"></iconify-icon> Set Semua: "Sangat Baik"
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary radius-8 text-xs d-inline-flex align-items-center gap-1" onclick="setMassalPredikat('Baik');" title="Ubah semua predikat menjadi Baik & perbarui deskripsi">
                        <iconify-icon icon="solar:check-read-linear"></iconify-icon> Set Semua: "Baik"
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary radius-8 text-xs d-inline-flex align-items-center gap-1" onclick="regenerateSemuaDeskripsi();" title="Set ulang semua deskripsi siswa di tabel sesuai nilai predikat saat ini">
                        <iconify-icon icon="solar:refresh-circle-bold"></iconify-icon> Terapkan Deskripsi Otomatis ke Semua
                    </button>
                </div>
            </div>

            <form action="<?php echo url('kokurikuler/update_nilai/' . $koku->id_kokurikuler) ?>" method="post" id="formNilaiKoku">
                <input type="hidden" name="filter_rombel" value="<?php echo html_escape($filter_rombel) ?>">
                
                <div class="table-responsive">
                    <table class="table bordered-table align-middle mb-0" id="tableNilai">
                        <thead>
                            <tr class="bg-neutral-100 text-secondary-light">
                                <th style="width: 5%" class="text-center">No</th>
                                <th style="width: 25%">Nama Siswa / NISN</th>
                                <th style="width: 12%">Rombel</th>
                                <th style="width: 18%">Nilai Predikat</th>
                                <th style="width: 40%">Deskripsi / Catatan Capaian Pembimbing</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no=1; foreach($peserta as $p): ?>
                                <?php
                                    $cur_nilai = !empty($p->nilai) ? $p->nilai : 'Baik';
                                    $default_catatan = get_deskripsi_koku_default($cur_nilai, $koku->nama_kokurikuler);
                                    
                                    // Cek apakah catatan kosong atau masih berisi template generik lama
                                    $is_old_generic = empty($p->catatan) || 
                                        $p->catatan === 'Menunjukkan perkembangan keaktifan dan pemahaman yang sangat baik dalam kegiatan kokurikuler.' ||
                                        $p->catatan === 'Menunjukkan partisipasi aktif, kreativitas, dan kolaborasi yang baik dalam kegiatan kokurikuler.' ||
                                        $p->catatan === 'Menunjukkan partisipasi aktif dan pencapaian yang baik dalam kegiatan kokurikuler.';
                                    $cur_catatan = $is_old_generic ? $default_catatan : $p->catatan;
                                ?>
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
                                            <option value="Sangat Baik" <?php echo ($cur_nilai === 'Sangat Baik' || $cur_nilai === 'SAB' || $cur_nilai === 'A') ? 'selected' : '' ?>>Sangat Baik (SAB)</option>
                                            <option value="Baik" <?php echo ($cur_nilai === 'Baik' || empty($cur_nilai) || $cur_nilai === 'BSH' || $cur_nilai === 'B') ? 'selected' : '' ?>>Baik (BSH)</option>
                                            <option value="Cukup" <?php echo ($cur_nilai === 'Cukup' || $cur_nilai === 'MB' || $cur_nilai === 'C') ? 'selected' : '' ?>>Cukup (MB)</option>
                                            <option value="Kurang" <?php echo ($cur_nilai === 'Kurang' || $cur_nilai === 'BB' || $cur_nilai === 'D') ? 'selected' : '' ?>>Kurang (BB)</option>
                                        </select>
                                    </td>
                                    <td>
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="catatan[]" class="form-control form-control-sm radius-8 catatan-input" value="<?php echo html_escape($cur_catatan) ?>" required placeholder="Deskripsi evaluasi kokurikuler..." style="border-top-right-radius: 0; border-bottom-right-radius: 0;">
                                            <button type="button" class="btn btn-outline-secondary btn-sm btn-magic-deskripsi" title="Set ulang deskripsi otomatis sesuai predikat" onclick="regenerateBarisDeskripsi(this);">
                                                <iconify-icon icon="solar:magic-stick-3-bold" class="text-sm"></iconify-icon>
                                            </button>
                                        </div>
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
                            Menampilkan <strong><?php echo count($peserta) ?></strong> siswa terdaftar dalam kegiatan kokurikuler. Deskripsi otomatis diperbarui saat predikat dipilih.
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
    const NAMA_KOKU = <?php echo json_encode($koku->nama_kokurikuler); ?>;

    /**
     * Menghasilkan teks deskripsi otomatis berdasarkan predikat kokurikuler
     */
    function getDeskripsiKokurikuler(predikat) {
        predikat = (predikat || '').trim();
        switch (predikat) {
            case 'Sangat Baik':
            case 'SAB':
            case 'A':
                return 'Sangat aktif, bersemangat, dan menunjukkan pemahaman serta penguasaan yang sangat baik dalam kegiatan kokurikuler ' + NAMA_KOKU + '.';
            case 'Baik':
            case 'BSH':
            case 'B':
                return 'Aktif, menunjukkan perkembangan pemahaman dan partisipasi yang baik dalam kegiatan kokurikuler ' + NAMA_KOKU + '.';
            case 'Cukup':
            case 'MB':
            case 'C':
                return 'Cukup aktif dan menunjukkan minat serta pemahaman yang cukup dalam mengikuti kegiatan kokurikuler ' + NAMA_KOKU + '.';
            case 'Kurang':
            case 'BB':
            case 'D':
                return 'Kurang aktif dan memerlukan bimbingan serta motivasi lebih lanjut dalam kegiatan kokurikuler ' + NAMA_KOKU + '.';
            default:
                return 'Aktif, menunjukkan perkembangan pemahaman dan partisipasi yang baik dalam kegiatan kokurikuler ' + NAMA_KOKU + '.';
        }
    }

    /**
     * Memicu animasi visual bahwa deskripsi baru saja terisi otomatis
     */
    function highlightInput($input) {
        $input.removeClass('deskripsi-updated');
        if ($input[0]) {
            void $input[0].offsetWidth; // trigger reflow CSS
        }
        $input.addClass('deskripsi-updated');
    }

    $(document).ready(function() {
        // Otomatis ubah deskripsi saat nilai predikat diubah pada dropdown
        $(document).on('change', '.predikat-select', function() {
            const $row = $(this).closest('tr');
            const predikat = $(this).val();
            const $catatanInput = $row.find('.catatan-input');
            const deskripsi = getDeskripsiKokurikuler(predikat);

            $catatanInput.val(deskripsi);
            highlightInput($catatanInput);
        });
    });

    /**
     * Regenerate deskripsi untuk baris tertentu saat tombol magic stick diklik
     */
    function regenerateBarisDeskripsi(btn) {
        const $row = $(btn).closest('tr');
        const predikat = $row.find('.predikat-select').val();
        const $catatanInput = $row.find('.catatan-input');
        const deskripsi = getDeskripsiKokurikuler(predikat);

        $catatanInput.val(deskripsi);
        highlightInput($catatanInput);
    }

    /**
     * Set massal predikat siswa pada tabel dan otomatis perbarui seluruh deskripsinya
     */
    function setMassalPredikat(predikat) {
        if (confirm('Ubah semua predikat siswa pada tabel ini menjadi "' + predikat + '" dan perbarui deskripsi otomatisnya?')) {
            $('.predikat-select').each(function() {
                $(this).val(predikat);
                const $row = $(this).closest('tr');
                const $catatanInput = $row.find('.catatan-input');
                $catatanInput.val(getDeskripsiKokurikuler(predikat));
                highlightInput($catatanInput);
            });
        }
    }

    /**
     * Regenerate semua deskripsi siswa di tabel berdasarkan nilai predikat saat ini
     */
    function regenerateSemuaDeskripsi() {
        if (confirm('Terapkan deskripsi otomatis untuk seluruh siswa di tabel ini sesuai nilai predikatnya masing-masing?')) {
            $('.predikat-select').each(function() {
                const predikat = $(this).val();
                const $row = $(this).closest('tr');
                const $catatanInput = $row.find('.catatan-input');
                $catatanInput.val(getDeskripsiKokurikuler(predikat));
                highlightInput($catatanInput);
            });
        }
    }
</script>
