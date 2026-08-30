<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    
    <!-- Info Banner Semester Aktif -->
    <div class="card p-24 mb-24 radius-16 border bg-base shadow-sm border-start border-4 border-teal-600">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="w-64-px h-64-px rounded-16 bg-teal-100 text-teal-700 d-flex align-items-center justify-content-center flex-shrink-0 text-3xl" style="background-color: rgba(13, 148, 136, 0.15); color: #0d9488;">
                    <iconify-icon icon="solar:lock-keyhole-bold-duotone"></iconify-icon>
                </div>
                <div>
                    <h5 class="mb-1 text-primary-600 fw-bold">Penutupan Semester Ponpes</h5>
                    <p class="mb-0 text-secondary-light text-sm">
                        Proses ini akan menonaktifkan seluruh rombel kepesantrenan yang sedang aktif pada semester ini dan memindahkannya ke dalam <strong>Arsip Rombel Ponpes</strong>.
                    </p>
                </div>
            </div>
            <div>
                <?php if ($active_ta): ?>
                    <span class="badge bg-teal-100 text-teal-800 px-16 py-10 radius-8 text-sm fw-bold" style="background-color: rgba(13, 148, 136, 0.15); color: #0f766e;">
                        <iconify-icon icon="solar:check-circle-bold" class="me-1"></iconify-icon>
                        Semester Aktif: <?php echo html_escape($active_ta->tahun_pelajaran . ' (' . $active_ta->semester . ')'); ?>
                    </span>
                <?php else: ?>
                    <span class="badge bg-danger-100 text-danger-700 px-16 py-10 radius-8 text-sm fw-bold">
                        Tidak ada Semester Aktif
                    </span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="row gy-4">
        <!-- Kolom Kiri: Form & Rekap Penutupan Semester -->
        <div class="col-lg-6">
            <div class="card radius-16 border shadow-sm h-100">
                <div class="card-header bg-teal-800 text-white py-16 px-20" style="background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%) !important;">
                    <h6 class="mb-0 text-light d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:shield-warning-bold" class="text-xl text-warning-main"></iconify-icon>
                        <span>Konfirmasi Penutupan Semester Ponpes</span>
                    </h6>
                </div>
                <div class="card-body p-24">
                    
                    <!-- Ringkasan Data yang akan diarsipkan -->
                    <div class="p-16 radius-12 bg-neutral-50 border mb-20">
                        <h6 class="text-sm fw-bold text-dark mb-12 border-bottom pb-8">Rekapitulasi Rombel Ponpes yang Akan Diarsipkan:</h6>
                        <div class="row g-2 text-sm">
                            <div class="col-6">
                                <span class="text-secondary-light">Tahun Pelajaran:</span><br>
                                <strong class="text-dark"><?php echo $active_ta ? html_escape($active_ta->tahun_pelajaran) : '-'; ?></strong>
                            </div>
                            <div class="col-6">
                                <span class="text-secondary-light">Semester:</span><br>
                                <strong class="text-dark"><?php echo $active_ta ? html_escape($active_ta->semester) : '-'; ?></strong>
                            </div>
                            <div class="col-6 mt-2">
                                <span class="text-secondary-light">Total Rombel Aktif:</span><br>
                                <strong class="text-teal-700 text-md"><?php echo count($rombel_aktif); ?> Rombel</strong>
                            </div>
                            <div class="col-6 mt-2">
                                <span class="text-secondary-light">Total Santri Terlibat:</span><br>
                                <strong class="text-success-700 text-md"><?php echo $total_santri_aktif; ?> Santri</strong>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($rombel_aktif)): ?>
                        <form action="<?php echo url('kepesantrenan/proses_tutup_semester'); ?>" method="post" id="formTutupSemester">
                            
                            <div class="mb-20">
                                <label class="form-label fw-semibold text-sm mb-6">Catatan Penutupan Semester (Opsional):</label>
                                <textarea class="form-control radius-8" name="catatan" rows="3" placeholder="Contoh: Penutupan kegiatan kepesantrenan semester genap tahun 2025/2026 berjalan lancar..."></textarea>
                            </div>

                            <div class="form-check p-14 radius-8 border border-warning-200 bg-warning-50 mb-24" style="background-color: rgba(245, 158, 11, 0.08);">
                                <input class="form-check-input ms-0 me-8" type="checkbox" id="confirm_check" name="confirm_check" value="1" required>
                                <label class="form-check-label text-sm fw-semibold text-dark cursor-pointer" for="confirm_check">
                                    Saya mengonfirmasi untuk menutup semester aktif pesantren dan mengarsipkan sebanyak <u><?php echo count($rombel_aktif); ?> rombel</u> kepesantrenan.
                                </label>
                            </div>

                            <button type="button" class="btn btn-danger w-100 radius-8 py-12 fw-semibold d-flex align-items-center justify-content-center gap-2" id="btnTriggerModalKonfirmasi">
                                <iconify-icon icon="solar:lock-keyhole-bold" class="text-xl"></iconify-icon>
                                <span>Tutup Semester Ponpes &amp; Arsipkan Rombel</span>
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-info radius-8 d-flex align-items-center gap-2 mb-0">
                            <iconify-icon icon="solar:info-circle-bold" class="text-xl flex-shrink-0"></iconify-icon>
                            <span class="text-sm">Saat ini tidak ada rombel kepesantrenan aktif yang perlu diarsipkan.</span>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Rombel yang sedang aktif -->
        <div class="col-lg-6">
            <div class="card radius-16 border shadow-sm h-100">
                <div class="card-header bg-neutral-100 py-16 px-20 border-bottom d-flex align-items-center justify-content-between">
                    <h6 class="mb-0 text-dark fw-bold">Daftar Rombel Aktif Saat Ini</h6>
                    <span class="badge bg-teal-100 text-teal-800 text-xs px-10 py-6 radius-4">
                        <?php echo count($rombel_aktif); ?> Rombel
                    </span>
                </div>
                <div class="card-body p-16">
                    <?php if (!empty($rombel_aktif)): ?>
                        <ul class="list-group" style="max-height: 480px; overflow-y: auto;">
                            <?php foreach ($rombel_aktif as $ra): ?>
                                <li class="list-group-item d-flex align-items-center justify-content-between p-14 radius-8 mb-8 border">
                                    <div>
                                        <h6 class="mb-1 text-sm fw-bold text-primary-600"><?php echo html_escape($ra->nama_rombel); ?></h6>
                                        <small class="text-secondary-light">
                                            Wali: <?php echo html_escape($ra->nama_wali_kelas ?: 'Belum diatur'); ?>
                                        </small>
                                    </div>
                                    <div class="text-end">
                                        <span class="badge bg-teal-100 text-teal-800 text-xs px-10 py-6 radius-4" style="background-color: rgba(13, 148, 136, 0.15); color: #0f766e;">
                                            <?php echo $ra->jumlah_siswa; ?> Santri
                                        </span>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p class="text-center text-secondary-light py-40 mb-0">Belum ada rombel yang disetting untuk semester aktif.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Bagian Bawah: Riwayat Log Penutupan Semester Ponpes -->
        <div class="col-12 mt-20">
            <div class="card radius-16 border shadow-sm">
                <div class="card-header bg-neutral-100 py-16 px-20 border-bottom d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:history-bold" class="text-xl text-secondary"></iconify-icon>
                        <h6 class="mb-0 text-dark fw-bold">Riwayat Penutupan Semester Ponpes</h6>
                    </div>
                </div>
                <div class="card-body p-24">
                    <div class="table-responsive">
                        <table class="table bordered-table mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th class="text-center" width="50">No</th>
                                    <th>Tahun Pelajaran</th>
                                    <th>Semester</th>
                                    <th class="text-center">Rombel Diarsipkan</th>
                                    <th class="text-center">Santri Terlibat</th>
                                    <th>Waktu Penutupan</th>
                                    <th>Ditutup Oleh</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($riwayat_logs)): ?>
                                    <?php $no = 1; foreach ($riwayat_logs as $log): ?>
                                        <tr>
                                            <td class="text-center"><?php echo $no++; ?></td>
                                            <td><strong><?php echo html_escape($log->tahun_pelajaran); ?></strong></td>
                                            <td><span class="badge bg-neutral-100 text-dark"><?php echo html_escape($log->semester); ?></span></td>
                                            <td class="text-center"><span class="badge bg-teal-100 text-teal-800"><?php echo $log->total_rombel; ?> Rombel</span></td>
                                            <td class="text-center"><span class="badge bg-success-100 text-success-700"><?php echo $log->total_santri; ?> Santri</span></td>
                                            <td><?php echo date('d M Y H:i', strtotime($log->closed_at)); ?></td>
                                            <td><span class="fw-semibold text-primary-light"><?php echo html_escape($log->closed_by_name ?: '-'); ?></span></td>
                                            <td><small class="text-secondary-light"><?php echo html_escape($log->catatan ?: '-'); ?></small></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-24 text-secondary-light">Belum ada riwayat penutupan semester ponpes.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Konfirmasi Penutupan Semester -->
<div class="modal fade" id="modalConfirmTutupSemester" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content radius-16 overflow-hidden border-0">
            <div class="modal-header bg-danger text-white py-16 px-24">
                <h6 class="modal-title text-light mb-0 d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:shield-warning-bold" class="text-xl"></iconify-icon>
                    <span>Konfirmasi Final Penutupan Semester</span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-24">
                <p class="mb-16 text-dark fw-semibold">
                    Apakah Anda benar-benar yakin ingin menutup semester aktif kepesantrenan ini?
                </p>
                <div class="alert alert-warning radius-8 text-xs mb-0">
                    <iconify-icon icon="solar:info-circle-bold" class="me-1"></iconify-icon>
                    Seluruh rombel yang sedang aktif akan dinonaktifkan dan dipindahkan ke <strong>Arsip Rombel Ponpes</strong>. Anda dapat membuat rombel baru untuk semester berikutnya setelah proses ini selesai.
                </div>
            </div>
            <div class="modal-footer py-14 px-24 bg-base border-top">
                <button type="button" class="btn btn-outline-secondary radius-8 px-20 py-9" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-danger radius-8 px-24 py-9 d-flex align-items-center gap-1" id="btnEksekusiTutup">
                    <iconify-icon icon="solar:lock-keyhole-bold"></iconify-icon> Ya, Tutup Semester Sekarang
                </button>
            </div>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var modalConfirm = new bootstrap.Modal(document.getElementById('modalConfirmTutupSemester'));

        $('#btnTriggerModalKonfirmasi').on('click', function () {
            if (!$('#confirm_check').is(':checked')) {
                alert('Silakan centang persetujuan konfirmasi terlebih dahulu.');
                return;
            }
            modalConfirm.show();
        });

        $('#btnEksekusiTutup').on('click', function () {
            $('#formTutupSemester').submit();
        });
    });
</script>
