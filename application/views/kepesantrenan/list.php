<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    
    <!-- Statistik Ringkas Kepesantrenan -->
    <?php
    $total_rombel_aktif = count($rombel_aktif);
    $total_santri_aktif = 0;
    foreach ($rombel_aktif as $r) {
        $total_santri_aktif += (int) $r->jumlah_siswa;
    }
    $total_rombel_arsip = count($rombel_arsip);
    ?>

    <div class="row gy-4 mb-24">
        <div class="col-xxl-4 col-sm-6">
            <div class="card p-3 radius-12 border bg-base shadow-sm">
                <div class="d-flex align-items-center gap-3">
                    <div class="w-48-px h-48-px bg-teal-100 text-teal-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0 text-2xl" style="background-color: rgba(13, 148, 136, 0.15); color: #0d9488;">
                        <iconify-icon icon="solar:square-academic-cap-2-bold-duotone"></iconify-icon>
                    </div>
                    <div>
                        <span class="text-secondary-light text-sm">Rombel Ponpes Aktif</span>
                        <h5 class="mb-0 fw-bold"><?php echo $total_rombel_aktif; ?> <small class="text-muted text-sm font-normal">Rombel</small></h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-4 col-sm-6">
            <div class="card p-3 radius-12 border bg-base shadow-sm">
                <div class="d-flex align-items-center gap-3">
                    <div class="w-48-px h-48-px bg-success-100 text-success-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0 text-2xl">
                        <iconify-icon icon="solar:users-group-two-rounded-bold-duotone"></iconify-icon>
                    </div>
                    <div>
                        <span class="text-secondary-light text-sm">Santri Terdistribusi</span>
                        <h5 class="mb-0 fw-bold text-success-main"><?php echo number_format($total_santri_aktif, 0, ',', '.'); ?> <small class="text-muted text-sm font-normal">Santri</small></h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-4 col-sm-6">
            <div class="card p-3 radius-12 border bg-base shadow-sm">
                <div class="d-flex align-items-center gap-3">
                    <div class="w-48-px h-48-px bg-info-100 text-info-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0 text-2xl">
                        <iconify-icon icon="solar:calendar-date-bold-duotone"></iconify-icon>
                    </div>
                    <div>
                        <span class="text-secondary-light text-sm">Tahun Pelajaran Aktif</span>
                        <h6 class="mb-0 fw-bold text-primary-600">
                            <?php echo $active_ta ? html_escape($active_ta->tahun_pelajaran . ' (' . $active_ta->semester . ')') : '<span class="text-danger">Belum Diaktifkan</span>'; ?>
                        </h6>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Card Setting Rombel -->
    <div class="card basic-data-table">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3 bg-teal-800 text-white" style="background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%) !important;">
            <div class="d-flex align-items-center gap-2">
                <iconify-icon icon="solar:settings-bold" class="text-xl"></iconify-icon>
                <h6 class="mb-0 text-light">Setting Rombel Kepesantrenan</h6>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="<?php echo url('kepesantrenan/arsip') ?>" class="btn btn-sm btn-outline-light radius-8 px-14 py-8 d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:archive-linear" class="text-md"></iconify-icon> Arsip Rombel (<?php echo $total_rombel_arsip; ?>)
                </a>
                <a href="<?php echo url('kepesantrenan/tambah') ?>" class="btn btn-sm btn-light text-dark radius-8 px-16 py-8 d-flex align-items-center gap-2 fw-semibold">
                    <iconify-icon icon="solar:add-circle-bold" class="text-lg text-teal-700"></iconify-icon> Tambah Rombel Ponpes
                </a>
            </div>
        </div>
        <div class="card-body p-24">
            <div class="table-responsive">
                <table class="table bordered-table mb-0 align-middle" id="dataTablePesantren" data-page-length="10">
                    <thead>
                        <tr>
                            <th class="text-center" width="50">No</th>
                            <th>Nama Rombel Ponpes</th>
                            <th>Tahun Pelajaran</th>
                            <th>Wali Kelas (Asatidz)</th>
                            <th class="text-center">Jumlah Santri</th>
                            <th>Keterangan</th>
                            <th class="text-center" width="180">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; ?>
                        <?php foreach ($rombel_aktif as $row): ?>
                            <tr>
                                <td class="text-center"><?php echo $no++; ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="w-36-px h-36-px rounded-circle bg-teal-50 text-teal-700 d-flex align-items-center justify-content-center flex-shrink-0 fw-bold" style="background-color: rgba(13, 148, 136, 0.12); color: #0f766e;">
                                            <?php echo strtoupper(substr($row->nama_rombel, 0, 2)); ?>
                                        </div>
                                        <div>
                                            <a href="<?php echo url('kepesantrenan/rombel_siswa/' . $row->id_pesantren_rombel); ?>" class="fw-bold text-primary-600 hover-underline d-block">
                                                <?php echo html_escape($row->nama_rombel); ?>
                                            </a>
                                            <span class="badge bg-success-100 text-success-700 text-xs px-8 py-2 radius-4">Aktif</span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="fw-medium text-sm"><?php echo html_escape($row->tahun_pelajaran . ' - ' . $row->semester); ?></span>
                                </td>
                                <td>
                                    <?php if (!empty($row->nama_wali_kelas)): ?>
                                        <div class="d-flex align-items-center gap-2">
                                            <iconify-icon icon="solar:user-bold" class="text-teal-600"></iconify-icon>
                                            <span class="fw-semibold text-sm"><?php echo html_escape($row->nama_wali_kelas); ?></span>
                                        </div>
                                    <?php else: ?>
                                        <span class="badge bg-neutral-100 text-neutral-600 text-xs radius-4">Belum ditentukan</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-teal-100 text-teal-800 text-sm px-12 py-6 radius-6 fw-bold" style="background-color: rgba(13, 148, 136, 0.15); color: #0f766e;">
                                        <?php echo $row->jumlah_siswa; ?> Santri
                                    </span>
                                </td>
                                <td>
                                    <span class="text-secondary-light text-sm"><?php echo html_escape($row->keterangan ?: '-'); ?></span>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex align-items-center gap-2 justify-content-center">
                                        <!-- Tombol Lihat List Siswa Rombel -->
                                        <a href="<?php echo url('kepesantrenan/rombel_siswa/' . $row->id_pesantren_rombel); ?>" class="w-32-px h-32-px bg-info-100 text-info-600 rounded-circle d-inline-flex align-items-center justify-content-center" data-bs-toggle="tooltip" title="Lihat Daftar Santri">
                                            <iconify-icon icon="lucide:eye"></iconify-icon>
                                        </a>

                                        <!-- Tombol Atur / Masukkan Siswa Rombel -->
                                        <a href="<?php echo url('kepesantrenan/daftar_siswa/' . $row->id_pesantren_rombel); ?>" class="w-32-px h-32-px bg-success-100 text-success-600 rounded-circle d-inline-flex align-items-center justify-content-center" data-bs-toggle="tooltip" title="Atur Anggota Santri">
                                            <iconify-icon icon="solar:users-group-rounded-linear"></iconify-icon>
                                        </a>

                                        <!-- Tombol Edit Rombel -->
                                        <a href="<?php echo url('kepesantrenan/edit/' . $row->id_pesantren_rombel); ?>" class="w-32-px h-32-px bg-primary-100 text-primary-600 rounded-circle d-inline-flex align-items-center justify-content-center" data-bs-toggle="tooltip" title="Edit Rombel">
                                            <iconify-icon icon="lucide:edit-3"></iconify-icon>
                                        </a>

                                        <!-- Tombol Hapus Rombel -->
                                        <button type="button" class="w-32-px h-32-px bg-danger-100 text-danger-600 rounded-circle d-inline-flex align-items-center justify-content-center border-0 btn-hapus-rombel" data-id="<?php echo $row->id_pesantren_rombel; ?>" data-nama="<?php echo html_escape($row->nama_rombel); ?>" data-bs-toggle="tooltip" title="Hapus Rombel">
                                            <iconify-icon icon="lucide:trash-2"></iconify-icon>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Hapus -->
<div class="modal fade" id="modalHapusRombel" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content radius-16 overflow-hidden border-0">
            <div class="modal-header bg-danger text-white py-16 px-24">
                <h6 class="modal-title text-light mb-0 d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:trash-bin-trash-bold" class="text-xl"></iconify-icon>
                    <span>Konfirmasi Hapus Rombel Ponpes</span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formHapusRombel" method="post" action="">
                <div class="modal-body p-24">
                    <p class="mb-0 text-secondary-light">
                        Apakah Anda yakin ingin menghapus rombel <strong id="hapusNamaRombel" class="text-dark"></strong>? Seluruh data santri yang terhubung dengan rombel ini akan dilepaskan dari rombel ponpes ini.
                    </p>
                </div>
                <div class="modal-footer py-14 px-24 bg-base border-top">
                    <button type="button" class="btn btn-outline-secondary radius-8 px-20 py-9" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger radius-8 px-24 py-9 d-flex align-items-center gap-1">
                        <iconify-icon icon="lucide:trash-2"></iconify-icon> Hapus Sekarang
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        let table = new DataTable('#dataTablePesantren', {
            language: {
                search: "Cari Rombel:",
                lengthMenu: "Tampilkan _MENU_ data",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                emptyTable: "Belum ada data rombel kepesantrenan"
            }
        });

        const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
        [...tooltipTriggerList].map(el => new bootstrap.Tooltip(el));

        // Handler Hapus
        var modalHapus = new bootstrap.Modal(document.getElementById('modalHapusRombel'));
        $(document).on('click', '.btn-hapus-rombel', function () {
            var id = $(this).data('id');
            var nama = $(this).data('nama');
            $('#hapusNamaRombel').text(nama);
            $('#formHapusRombel').attr('action', '<?php echo url("kepesantrenan/hapus/") ?>/' + id);
            modalHapus.show();
        });
    });
</script>
