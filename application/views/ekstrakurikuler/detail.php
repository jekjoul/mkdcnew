<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<?php
if (!function_exists('get_deskripsi_ekskul_default')) {
    function get_deskripsi_ekskul_default($predikat, $nama_ekskul) {
        $p = trim((string)$predikat);
        $nama_ekskul = trim((string)$nama_ekskul);
        if ($p === 'Sangat Baik' || $p === 'A') {
            return 'Sangat aktif, bersemangat, dan menunjukkan penguasaan keterampilan yang sangat baik dalam kegiatan ekstrakurikuler ' . $nama_ekskul . '.';
        } elseif ($p === 'Cukup' || $p === 'C') {
            return 'Cukup aktif dan menunjukkan minat yang cukup dalam mengikuti kegiatan ekstrakurikuler ' . $nama_ekskul . '.';
        } elseif ($p === 'Kurang' || $p === 'D') {
            return 'Kurang aktif dan memerlukan pembinaan serta motivasi lebih lanjut dalam kegiatan ekstrakurikuler ' . $nama_ekskul . '.';
        } else {
            return 'Aktif dan menunjukkan perkembangan minat serta keterampilan yang baik dalam kegiatan ekstrakurikuler ' . $nama_ekskul . '.';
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
    .input-catatan-wrapper {
        position: relative;
    }
</style>

<div class="dashboard-main-body">
    <div class="card radius-12 border-0 shadow-sm">
        <div class="card-header bg-success-900 d-flex flex-wrap justify-content-between align-items-center gap-2 py-16 px-20">
            <div>
                <h6 class="mb-0 text-light fw-bold">Input Nilai &amp; Deskripsi Evaluasi Ekskul: <?php echo html_escape($ekskul->nama_ekskul) ?></h6>
                <small class="text-neutral-300">Pengisian nilai predikat dan deskripsi capaian ekstrakurikuler siswa</small>
            </div>
            <a href="<?php echo url('ekstrakurikuler') ?>" class="btn btn-sm btn-outline-light radius-8 d-inline-flex align-items-center gap-1">
                <iconify-icon icon="solar:arrow-left-linear"></iconify-icon> Kembali
            </a>
        </div>
        <div class="card-body p-20">
            <?php if (!empty($peserta)): ?>
                <!-- Toolbar Aksi Cepat & Info -->
                <div class="d-flex flex-wrap justify-content-between align-items-center mb-16 p-12 bg-neutral-50 radius-8 border gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-success-100 text-success-800 border border-success-200 px-12 py-6 text-xs fw-semibold radius-6">
                            <iconify-icon icon="solar:users-group-two-rounded-bold" class="align-middle me-1"></iconify-icon>
                            Total: <?php echo count($peserta); ?> Siswa
                        </span>
                        <span class="text-xs text-secondary-light">
                            Pilih predikat untuk mengisi deskripsi secara otomatis.
                        </span>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <span class="text-xs text-secondary-light fw-semibold">Aksi Cepat:</span>
                        <button type="button" class="btn btn-sm btn-outline-success radius-8 text-xs d-inline-flex align-items-center gap-1" onclick="setMassalPredikatEkskul('Sangat Baik');" title="Ubah semua predikat menjadi Sangat Baik & perbarui deskripsi">
                            <iconify-icon icon="solar:star-fall-minimalistic-bold"></iconify-icon> Set Semua: "Sangat Baik"
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-primary radius-8 text-xs d-inline-flex align-items-center gap-1" onclick="setMassalPredikatEkskul('Baik');" title="Ubah semua predikat menjadi Baik & perbarui deskripsi">
                            <iconify-icon icon="solar:check-read-linear"></iconify-icon> Set Semua: "Baik"
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary radius-8 text-xs d-inline-flex align-items-center gap-1" onclick="regenerateSemuaDeskripsi();" title="Set ulang semua deskripsi siswa sesuai nilai predikat saat ini">
                            <iconify-icon icon="solar:refresh-circle-bold"></iconify-icon> Terapkan Deskripsi Otomatis ke Semua
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <form action="<?php echo url('ekstrakurikuler/update_nilai/' . $ekskul->id_ekskul) ?>" method="post" id="formNilaiEkskul">
                <div class="table-responsive">
                    <table class="table bordered-table align-middle mb-0" id="tableNilaiEkskul">
                        <thead>
                            <tr class="bg-neutral-100 text-secondary-light">
                                <th style="width: 5%" class="text-center">No</th>
                                <th style="width: 25%">Nama Siswa</th>
                                <th style="width: 12%">Rombel</th>
                                <th style="width: 18%">Nilai Predikat</th>
                                <th style="width: 32%">Deskripsi Evaluasi Pembina</th>
                                <th class="text-center" style="width: 8%">Status Siswa</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no=1; foreach($peserta as $p): ?>
                                <?php
                                    $cur_nilai = !empty($p->nilai) ? $p->nilai : 'Baik';
                                    $default_catatan = get_deskripsi_ekskul_default($cur_nilai, $ekskul->nama_ekskul);
                                    
                                    // Jika catatan kosong atau masih berupa template generik lama, gunakan default baru
                                    $is_old_generic = empty($p->catatan) || 
                                        $p->catatan === 'Aktif mengikuti kegiatan' || 
                                        $p->catatan === 'Menunjukkan perkembangan minat dan keaktifan yang baik dalam kegiatan ekstrakurikuler.';
                                    $cur_catatan = $is_old_generic ? $default_catatan : $p->catatan;
                                ?>
                                <tr class="<?php echo $p->status_keaktifan === 'Alumni' ? 'bg-secondary-50 opacity-75' : '' ?>">
                                    <td class="text-center fw-semibold"><?php echo $no++ ?></td>
                                    <td>
                                        <div class="fw-semibold text-primary-900"><?php echo html_escape($p->nama_siswa) ?></div>
                                        <?php if (!empty($p->nisn)): ?>
                                            <small class="text-secondary-light text-xs">NISN: <?php echo html_escape($p->nisn) ?></small>
                                        <?php endif; ?>
                                        <input type="hidden" name="id_ekskul_siswa[]" value="<?php echo $p->id_ekskul_siswa ?>">
                                    </td>
                                    <td>
                                        <span class="badge bg-neutral-100 text-secondary-800 border text-xs">
                                            <?php echo html_escape($p->rombel ?: '-') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <select name="nilai[]" class="form-select form-select-sm radius-8 predikat-select" required>
                                            <option value="Sangat Baik" <?php echo ($cur_nilai === 'Sangat Baik' || $cur_nilai === 'A') ? 'selected' : '' ?>>Sangat Baik</option>
                                            <option value="Baik" <?php echo ($cur_nilai === 'Baik' || $cur_nilai === 'B') ? 'selected' : '' ?>>Baik</option>
                                            <option value="Cukup" <?php echo ($cur_nilai === 'Cukup' || $cur_nilai === 'C') ? 'selected' : '' ?>>Cukup</option>
                                            <option value="Kurang" <?php echo ($cur_nilai === 'Kurang' || $cur_nilai === 'D') ? 'selected' : '' ?>>Kurang</option>
                                        </select>
                                    </td>
                                    <td>
                                        <div class="input-group input-group-sm">
                                            <input type="text" name="catatan[]" class="form-control form-control-sm radius-8 catatan-input" value="<?php echo html_escape($cur_catatan) ?>" required placeholder="Deskripsi evaluasi ekskul..." style="border-top-right-radius: 0; border-bottom-right-radius: 0;">
                                            <button type="button" class="btn btn-outline-secondary btn-sm btn-magic-deskripsi" title="Set ulang deskripsi otomatis sesuai predikat" onclick="regenerateBarisDeskripsi(this);">
                                                <iconify-icon icon="solar:magic-stick-3-bold" class="text-sm"></iconify-icon>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($p->status_keaktifan === 'Alumni'): ?>
                                            <span class="badge bg-secondary-100 text-secondary-800 radius-4 text-xs">Alumni (Arsip)</span>
                                        <?php else: ?>
                                            <span class="badge bg-success-100 text-success-800 radius-4 text-xs">Aktif</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if(empty($peserta)): ?>
                                <tr>
                                    <td colspan="6" class="text-center text-secondary py-32">
                                        <iconify-icon icon="solar:users-group-two-rounded-linear" class="text-4xl text-neutral-400 d-block mb-8"></iconify-icon>
                                        Belum ada siswa yang bergabung di ekstrakurikuler ini. Silakan atur anggota terlebih dahulu di menu kelola anggota ekskul.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if(!empty($peserta)): ?>
                    <div class="d-flex justify-content-between align-items-center mt-20 p-16 bg-neutral-50 radius-12 border flex-wrap gap-2">
                        <div class="text-xs text-secondary-light">
                            Deskripsi dapat diedit secara manual atau dibuat otomatis berdasarkan pilihan nilai predikat.
                        </div>
                        <div class="d-flex gap-2">
                            <a href="<?php echo url('ekstrakurikuler') ?>" class="btn btn-outline-secondary radius-8 px-20">Batal</a>
                            <button type="submit" class="btn btn-success-600 text-white radius-8 px-24 fw-bold d-inline-flex align-items-center gap-1">
                                <iconify-icon icon="solar:disk-bold"></iconify-icon> Simpan Nilai &amp; Deskripsi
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
    const NAMA_EKSKUL = <?php echo json_encode($ekskul->nama_ekskul); ?>;

    /**
     * Menghasilkan teks deskripsi otomatis berdasarkan predikat ekskul
     */
    function getDeskripsiEkskul(predikat) {
        predikat = (predikat || '').trim();
        switch (predikat) {
            case 'Sangat Baik':
            case 'A':
                return 'Sangat aktif, bersemangat, dan menunjukkan penguasaan keterampilan yang sangat baik dalam kegiatan ekstrakurikuler ' + NAMA_EKSKUL + '.';
            case 'Baik':
            case 'B':
                return 'Aktif dan menunjukkan perkembangan minat serta keterampilan yang baik dalam kegiatan ekstrakurikuler ' + NAMA_EKSKUL + '.';
            case 'Cukup':
            case 'C':
                return 'Cukup aktif dan menunjukkan minat yang cukup dalam mengikuti kegiatan ekstrakurikuler ' + NAMA_EKSKUL + '.';
            case 'Kurang':
            case 'D':
                return 'Kurang aktif dan memerlukan pembinaan serta motivasi lebih lanjut dalam kegiatan ekstrakurikuler ' + NAMA_EKSKUL + '.';
            default:
                return 'Aktif dan menunjukkan perkembangan minat serta keterampilan yang baik dalam kegiatan ekstrakurikuler ' + NAMA_EKSKUL + '.';
        }
    }

    /**
     * Memicu animasi visual bahwa deskripsi baru saja terisi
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
            const deskripsi = getDeskripsiEkskul(predikat);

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
        const deskripsi = getDeskripsiEkskul(predikat);

        $catatanInput.val(deskripsi);
        highlightInput($catatanInput);
    }

    /**
     * Set massal seluruh predikat dan otomatis perbarui seluruh deskripsinya
     */
    function setMassalPredikatEkskul(predikat) {
        if (confirm('Ubah semua predikat siswa menjadi "' + predikat + '" dan perbarui deskripsi otomatisnya?')) {
            $('.predikat-select').each(function() {
                $(this).val(predikat);
                const $row = $(this).closest('tr');
                const $catatanInput = $row.find('.catatan-input');
                $catatanInput.val(getDeskripsiEkskul(predikat));
                highlightInput($catatanInput);
            });
        }
    }

    /**
     * Regenerate semua deskripsi siswa berdasarkan nilai predikatnya masing-masing
     */
    function regenerateSemuaDeskripsi() {
        if (confirm('Terapkan deskripsi otomatis untuk seluruh siswa sesuai nilai predikatnya saat ini?')) {
            $('.predikat-select').each(function() {
                const predikat = $(this).val();
                const $row = $(this).closest('tr');
                const $catatanInput = $row.find('.catatan-input');
                $catatanInput.val(getDeskripsiEkskul(predikat));
                highlightInput($catatanInput);
            });
        }
    }
</script>
