<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <div class="card basic-data-table radius-16 border shadow-sm">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3 bg-neutral-800 text-white">
            <div class="d-flex align-items-center gap-2">
                <iconify-icon icon="solar:archive-bold" class="text-xl"></iconify-icon>
                <h6 class="mb-0 text-light">Arsip Rombel Kepesantrenan</h6>
            </div>
            <a href="<?php echo url('kepesantrenan/setting_rombel'); ?>" class="btn btn-sm btn-light text-dark radius-8 px-14 py-8 d-flex align-items-center gap-1">
                <iconify-icon icon="solar:arrow-left-linear"></iconify-icon> Kembali ke Setting Rombel
            </a>
        </div>
        <div class="card-body p-24">
            <div class="table-responsive">
                <table class="table bordered-table mb-0 align-middle" id="dataTableArsipPesantren" data-page-length="10">
                    <thead>
                        <tr>
                            <th class="text-center" width="50">No</th>
                            <th>Nama Rombel Ponpes</th>
                            <th>Tahun Pelajaran</th>
                            <th>Wali Kelas (Asatidz)</th>
                            <th class="text-center">Total Santri</th>
                            <th class="text-center">Status</th>
                            <th>Keterangan</th>
                            <th class="text-center" width="100">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; ?>
                        <?php foreach ($rombel_arsip as $row): ?>
                            <tr>
                                <td class="text-center"><?php echo $no++; ?></td>
                                <td>
                                    <span class="fw-bold text-primary-light d-block"><?php echo html_escape($row->nama_rombel); ?></span>
                                </td>
                                <td>
                                    <span class="fw-medium text-sm"><?php echo html_escape($row->tahun_pelajaran . ' - ' . $row->semester); ?></span>
                                </td>
                                <td>
                                    <span class="text-sm"><?php echo html_escape($row->nama_wali_kelas ?: '-'); ?></span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-neutral-200 text-dark font-monospace text-xs px-10 py-6 radius-4">
                                        <?php echo $row->jumlah_siswa; ?> Santri
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-warning-100 text-warning-800 text-xs px-10 py-4 radius-4">
                                        Arsip
                                    </span>
                                </td>
                                <td>
                                    <small class="text-secondary-light"><?php echo html_escape($row->keterangan ?: '-'); ?></small>
                                </td>
                                <td class="text-center">
                                    <a href="<?php echo url('kepesantrenan/rombel_siswa/' . $row->id_pesantren_rombel); ?>" class="w-32-px h-32-px bg-info-100 text-info-600 rounded-circle d-inline-flex align-items-center justify-content-center" data-bs-toggle="tooltip" title="Lihat Daftar Santri">
                                        <iconify-icon icon="lucide:eye"></iconify-icon>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        let table = new DataTable('#dataTableArsipPesantren', {
            language: {
                search: "Cari Arsip Rombel:",
                lengthMenu: "Tampilkan _MENU_ data",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                emptyTable: "Belum ada arsip rombel kepesantrenan"
            }
        });

        const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
        [...tooltipTriggerList].map(el => new bootstrap.Tooltip(el));
    });
</script>
