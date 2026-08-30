<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<?php
$siswa_terpilih_list = [];
$siswa_tersedia_list = [];

foreach ($siswa as $s) {
    if (in_array((int) $s->id_siswa, $siswa_terpilih, true)) {
        $siswa_terpilih_list[] = $s;
    } else {
        $siswa_tersedia_list[] = $s;
    }
}
?>

<div class="dashboard-main-body">
    <!-- Header Ringkasan Rombel -->
    <div class="card p-20 mb-20 radius-12 border bg-base shadow-sm">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="w-56-px h-56-px rounded-12 bg-teal-100 text-teal-700 d-flex align-items-center justify-content-center flex-shrink-0 text-2xl" style="background-color: rgba(13, 148, 136, 0.15); color: #0d9488;">
                    <iconify-icon icon="solar:users-group-two-rounded-bold-duotone"></iconify-icon>
                </div>
                <div>
                    <h5 class="mb-1 text-primary-600 fw-bold"><?php echo html_escape($rombel->nama_rombel); ?></h5>
                    <div class="d-flex flex-wrap align-items-center gap-3 text-sm text-secondary-light">
                        <span><iconify-icon icon="solar:calendar-date-bold" class="text-teal-600 me-1"></iconify-icon> <strong><?php echo html_escape($rombel->tahun_pelajaran . ' - ' . $rombel->semester); ?></strong></span>
                        <span>&bull;</span>
                        <span><iconify-icon icon="solar:user-bold" class="text-teal-600 me-1"></iconify-icon> Wali Kelas: <strong><?php echo html_escape($rombel->nama_wali_kelas ?: 'Belum diatur'); ?></strong></span>
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="<?php echo url('kepesantrenan/rombel_siswa/' . $rombel->id_pesantren_rombel); ?>" class="btn btn-sm btn-outline-info radius-8 px-14 py-8 d-flex align-items-center gap-1">
                    <iconify-icon icon="lucide:eye"></iconify-icon> Lihat Tabel Santri
                </a>
                <a href="<?php echo url('kepesantrenan/setting_rombel'); ?>" class="btn btn-sm btn-outline-secondary radius-8 px-14 py-8 d-flex align-items-center gap-1">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon> Kembali ke Rombel
                </a>
            </div>
        </div>
    </div>

    <!-- Dual List Roster Siswa -->
    <form action="<?php echo url('kepesantrenan/simpan_siswa/' . $rombel->id_pesantren_rombel); ?>" method="post" id="formRosterSiswa">
        <div class="row gy-4">
            
            <!-- Kolom Kiri: Siswa Tersedia -->
            <div class="col-lg-6">
                <div class="card radius-16 border h-100 shadow-sm">
                    <div class="card-header bg-neutral-100 py-16 px-20 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div>
                            <h6 class="mb-0 text-dark fw-bold">Daftar Siswa Tersedia</h6>
                            <small class="text-secondary-light">Siswa aktif yang belum masuk ke rombel ini</small>
                        </div>
                        <span class="badge bg-neutral-200 text-dark font-monospace text-xs px-10 py-6 radius-6" id="badgeCountTersedia">
                            <?php echo count($siswa_tersedia_list); ?> Siswa
                        </span>
                    </div>
                    <div class="p-16 border-bottom bg-base">
                        <div class="row g-2">
                            <div class="col-sm-8">
                                <div class="position-relative">
                                    <input type="text" class="form-control radius-8 ps-40" id="searchTersedia" placeholder="Cari nama siswa atau NISN...">
                                    <iconify-icon icon="lucide:search" class="position-absolute top-50 start-0 translate-middle-y ms-16 text-secondary-light text-lg"></iconify-icon>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <button type="button" class="btn btn-outline-teal w-100 radius-8 text-sm" id="btnPilihSemua" style="border-color: #0d9488; color: #0d9488;">
                                    <iconify-icon icon="solar:double-alt-arrow-right-bold" class="text-md"></iconify-icon> Pilih Semua
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-16">
                        <ul class="list-group siswa-dropzone" id="listTersedia" style="min-height: 400px; max-height: 520px; overflow-y: auto;">
                            <?php foreach ($siswa_tersedia_list as $s): ?>
                                <?php 
                                $is_other = in_array((int) $s->id_siswa, $enrolled_other_rombel, true);
                                ?>
                                <li class="list-group-item siswa-item d-flex align-items-center justify-content-between gap-2 p-12 radius-8 mb-8 border" data-id="<?php echo $s->id_siswa; ?>" data-nama="<?php echo html_escape(strtolower($s->nama_siswa)); ?>" data-nisn="<?php echo html_escape($s->nisn); ?>">
                                    <div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0">
                                        <span class="w-32-px h-32-px rounded-circle bg-neutral-100 text-secondary d-flex align-items-center justify-content-center flex-shrink-0 text-sm fw-bold">
                                            <?php echo strtoupper(substr($s->nama_siswa, 0, 1)); ?>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="fw-semibold text-primary-light text-truncate text-sm"><?php echo html_escape($s->nama_siswa); ?></div>
                                            <div class="text-xs text-secondary-light">
                                                <span>NISN: <?php echo html_escape($s->nisn ?: '-'); ?></span> | 
                                                <span>JK: <?php echo html_escape($s->jenis_kelamin ?: '-'); ?></span>
                                                <?php if (!empty($s->rombel)): ?>
                                                    | <span class="text-muted">Kelas Formal: <?php echo html_escape($s->rombel); ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-teal btn-pindah-ke-rombel flex-shrink-0 radius-6 px-10 py-6" style="background-color: #0d9488; color: white;" title="Masukkan ke Rombel">
                                        <iconify-icon icon="solar:arrow-right-linear" class="text-md"></iconify-icon>
                                    </button>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan: Siswa Masuk Rombel -->
            <div class="col-lg-6">
                <div class="card radius-16 border h-100 shadow-sm border-teal-500">
                    <div class="card-header bg-teal-50 py-16 px-20 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-2" style="background-color: rgba(13, 148, 136, 0.08);">
                        <div>
                            <h6 class="mb-0 text-teal-800 fw-bold" style="color: #0f766e;">Santri di Rombel <?php echo html_escape($rombel->nama_rombel); ?></h6>
                            <small class="text-secondary-light">Daftar santri yang terdaftar dalam rombel ini</small>
                        </div>
                        <span class="badge bg-teal-600 text-white font-monospace text-xs px-12 py-6 radius-6" id="badgeCountTerpilih" style="background-color: #0d9488;">
                            <?php echo count($siswa_terpilih_list); ?> Santri
                        </span>
                    </div>
                    <div class="p-16 border-bottom bg-base">
                        <div class="row g-2">
                            <div class="col-sm-8">
                                <div class="position-relative">
                                    <input type="text" class="form-control radius-8 ps-40" id="searchTerpilih" placeholder="Cari santri di rombel ini...">
                                    <iconify-icon icon="lucide:search" class="position-absolute top-50 start-0 translate-middle-y ms-16 text-secondary-light text-lg"></iconify-icon>
                                </div>
                            </div>
                            <div class="col-sm-4">
                                <button type="button" class="btn btn-outline-danger w-100 radius-8 text-sm" id="btnKeluarkanSemua">
                                    <iconify-icon icon="solar:double-alt-arrow-left-bold" class="text-md"></iconify-icon> Keluarkan Semua
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-16">
                        <ul class="list-group siswa-dropzone" id="listTerpilih" style="min-height: 400px; max-height: 520px; overflow-y: auto;">
                            <?php foreach ($siswa_terpilih_list as $s): ?>
                                <li class="list-group-item siswa-item d-flex align-items-center justify-content-between gap-2 p-12 radius-8 mb-8 border border-success-200 bg-success-50" style="background-color: rgba(16, 185, 129, 0.05);" data-id="<?php echo $s->id_siswa; ?>" data-nama="<?php echo html_escape(strtolower($s->nama_siswa)); ?>" data-nisn="<?php echo html_escape($s->nisn); ?>">
                                    <input type="hidden" name="siswa[]" value="<?php echo $s->id_siswa; ?>">
                                    <div class="d-flex align-items-center gap-2 flex-grow-1 min-w-0">
                                        <span class="w-32-px h-32-px rounded-circle bg-teal-100 text-teal-700 d-flex align-items-center justify-content-center flex-shrink-0 text-sm fw-bold" style="background-color: rgba(13, 148, 136, 0.15); color: #0d9488;">
                                            <iconify-icon icon="solar:check-circle-bold"></iconify-icon>
                                        </span>
                                        <div class="min-w-0">
                                            <div class="fw-semibold text-primary-light text-truncate text-sm"><?php echo html_escape($s->nama_siswa); ?></div>
                                            <div class="text-xs text-secondary-light">
                                                <span>NISN: <?php echo html_escape($s->nisn ?: '-'); ?></span> | 
                                                <span>JK: <?php echo html_escape($s->jenis_kelamin ?: '-'); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger btn-keluarkan-dari-rombel flex-shrink-0 radius-6 px-10 py-6" title="Keluarkan dari Rombel">
                                        <iconify-icon icon="solar:arrow-left-linear" class="text-md"></iconify-icon>
                                    </button>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tombol Submit Action Bar -->
        <div class="card p-20 mt-24 radius-12 border bg-base shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="text-sm text-secondary-light">
                Pastikan santri yang telah dipilih sudah sesuai sebelum menekan tombol simpan.
            </div>
            <div class="d-flex align-items-center gap-3">
                <a href="<?php echo url('kepesantrenan/setting_rombel'); ?>" class="btn btn-outline-secondary radius-8 px-24 py-11">Batal</a>
                <button type="submit" class="btn btn-teal text-white radius-8 px-36 py-11 d-flex align-items-center gap-2 fw-semibold" style="background-color: #0d9488;">
                    <iconify-icon icon="lucide:save" class="text-xl"></iconify-icon>
                    <span>Simpan Daftar Santri Rombel</span>
                </button>
            </div>
        </div>
    </form>
</div>

<?php include viewPath('includes/footer'); ?>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        function updateCounters() {
            var countTersedia = $('#listTersedia .siswa-item:visible').length;
            var countTotalTersedia = $('#listTersedia .siswa-item').length;
            var countTerpilih = $('#listTerpilih .siswa-item').length;

            $('#badgeCountTersedia').text(countTotalTersedia + ' Siswa');
            $('#badgeCountTerpilih').text(countTerpilih + ' Santri');
        }

        // Pindah Satu Siswa ke Kanan (Masuk Rombel)
        $(document).on('click', '.btn-pindah-ke-rombel', function () {
            var item = $(this).closest('.siswa-item');
            var id = item.data('id');

            item.removeClass('border-neutral-200').addClass('border-success-200 bg-success-50')
                .css('background-color', 'rgba(16, 185, 129, 0.05)');

            // Tambahkan hidden input
            if (item.find('input[name="siswa[]"]').length === 0) {
                item.prepend('<input type="hidden" name="siswa[]" value="' + id + '">');
            }

            // Ganti tombol aksi
            item.find('.btn-pindah-ke-rombel')
                .removeClass('btn-teal btn-pindah-ke-rombel')
                .addClass('btn-outline-danger btn-keluarkan-dari-rombel')
                .attr('title', 'Keluarkan dari Rombel')
                .removeAttr('style')
                .html('<iconify-icon icon="solar:arrow-left-linear" class="text-md"></iconify-icon>');

            item.appendTo('#listTerpilih');
            updateCounters();
        });

        // Keluarkan Satu Siswa ke Kiri
        $(document).on('click', '.btn-keluarkan-dari-rombel', function () {
            var item = $(this).closest('.siswa-item');

            item.removeClass('border-success-200 bg-success-50')
                .removeAttr('style');

            // Hapus hidden input
            item.find('input[name="siswa[]"]').remove();

            // Ganti tombol aksi
            item.find('.btn-keluarkan-dari-rombel')
                .removeClass('btn-outline-danger btn-keluarkan-dari-rombel')
                .addClass('btn-teal btn-pindah-ke-rombel')
                .attr('title', 'Masukkan ke Rombel')
                .css({'background-color': '#0d9488', 'color': 'white'})
                .html('<iconify-icon icon="solar:arrow-right-linear" class="text-md"></iconify-icon>');

            item.appendTo('#listTersedia');
            updateCounters();
        });

        // Pilih Semua Siswa yang terlihat di daftar kiri
        $('#btnPilihSemua').on('click', function () {
            $('#listTersedia .siswa-item:visible').each(function () {
                $(this).find('.btn-pindah-ke-rombel').trigger('click');
            });
        });

        // Keluarkan Semua Siswa dari daftar kanan
        $('#btnKeluarkanSemua').on('click', function () {
            $('#listTerpilih .siswa-item:visible').each(function () {
                $(this).find('.btn-keluarkan-dari-rombel').trigger('click');
            });
        });

        // Filter Pencarian Kiri
        $('#searchTersedia').on('keyup', function () {
            var q = $(this).val().toLowerCase();
            $('#listTersedia .siswa-item').each(function () {
                var nama = $(this).data('nama') || '';
                var nisn = $(this).data('nisn') || '';
                if (nama.indexOf(q) !== -1 || nisn.indexOf(q) !== -1) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });

        // Filter Pencarian Kanan
        $('#searchTerpilih').on('keyup', function () {
            var q = $(this).val().toLowerCase();
            $('#listTerpilih .siswa-item').each(function () {
                var nama = $(this).data('nama') || '';
                var nisn = $(this).data('nisn') || '';
                if (nama.indexOf(q) !== -1 || nisn.indexOf(q) !== -1) {
                    $(this).show();
                } else {
                    $(this).hide();
                }
            });
        });
    });
</script>
