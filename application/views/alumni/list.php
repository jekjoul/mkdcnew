<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    
    <!-- Statistik Ringkas Alumni -->
    <?php
    $total_alumni = count($alumni);
    $total_moderasi = 0;
    $total_valid = 0;
    foreach ($alumni as $a) {
        $v_stat = isset($a->status_validasi) && $a->status_validasi ? strtolower(trim($a->status_validasi)) : 'moderasi';
        if ($v_stat === 'valid') {
            $total_valid++;
        } else {
            $total_moderasi++;
        }
    }
    ?>

    <div class="row gy-4 mb-24">
        <div class="col-xxl-4 col-sm-6">
            <div class="card p-3 radius-12 border bg-base shadow-sm">
                <div class="d-flex align-items-center gap-3">
                    <div class="w-48-px h-48-px bg-info-100 text-info-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0 text-2xl">
                        <iconify-icon icon="solar:users-group-two-rounded-linear"></iconify-icon>
                    </div>
                    <div>
                        <span class="text-secondary-light text-sm">Total Data Alumni</span>
                        <h5 class="mb-0 fw-bold"><?php echo number_format($total_alumni, 0, ',', '.'); ?></h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-4 col-sm-6">
            <div class="card p-3 radius-12 border bg-base shadow-sm">
                <div class="d-flex align-items-center gap-3">
                    <div class="w-48-px h-48-px bg-warning-100 text-warning-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0 text-2xl">
                        <iconify-icon icon="solar:shield-warning-linear"></iconify-icon>
                    </div>
                    <div>
                        <span class="text-secondary-light text-sm">Menunggu Validasi (Moderasi)</span>
                        <h5 class="mb-0 fw-bold text-warning-main"><?php echo number_format($total_moderasi, 0, ',', '.'); ?></h5>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-4 col-sm-6">
            <div class="card p-3 radius-12 border bg-base shadow-sm">
                <div class="d-flex align-items-center gap-3">
                    <div class="w-48-px h-48-px bg-success-100 text-success-600 rounded-circle d-flex justify-content-center align-items-center flex-shrink-0 text-2xl">
                        <iconify-icon icon="solar:check-circle-linear"></iconify-icon>
                    </div>
                    <div>
                        <span class="text-secondary-light text-sm">Tervalidasi (Valid)</span>
                        <h5 class="mb-0 fw-bold text-success-main"><?php echo number_format($total_valid, 0, ',', '.'); ?></h5>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Table Card -->
    <div class="card basic-data-table">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3 bg-info-900 text-white">
            <div class="d-flex align-items-center gap-3">
                <h6 class="mb-0 text-light">Data Alumni &amp; Riwayat Kelulusan</h6>
                <?php if ($total_moderasi > 0): ?>
                    <span class="badge bg-warning-600 text-light px-12 py-6 text-xs radius-4">
                        <?php echo $total_moderasi ?> Menunggu Validasi
                    </span>
                <?php endif; ?>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <!-- Filter Status Validasi -->
                <div class="btn-group btn-group-sm" role="group" aria-label="Filter Validasi">
                    <button type="button" class="btn btn-light btn-filter-tab active" data-filter="all">Semua (<?php echo $total_alumni ?>)</button>
                    <button type="button" class="btn btn-outline-light btn-filter-tab" data-filter="moderasi">Moderasi (<?php echo $total_moderasi ?>)</button>
                    <button type="button" class="btn btn-outline-light btn-filter-tab" data-filter="valid">Valid (<?php echo $total_valid ?>)</button>
                </div>
            </div>
        </div>
        <div class="card-body p-24">
            <div class="table-responsive">
                <table class="table bordered-table mb-0 align-middle" id="dataTableAlumni" data-page-length="10">
                    <thead>
                        <tr>
                            <th class="text-center" width="50">No</th>
                            <th>Nama Alumni</th>
                            <th class="text-center">NISN / NIPD</th>
                            <th>Rombel Terakhir</th>
                            <th class="text-center">Status Keluar</th>
                            <th class="text-center">Validasi</th>
                            <th class="text-center">Tanggal Keluar</th>
                            <th class="text-center" width="160">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; ?>
                        <?php foreach ($alumni as $row): ?>
                            <?php 
                            $is_valid = isset($row->status_validasi) && strtolower(trim($row->status_validasi)) === 'valid';
                            $valid_filter_attr = $is_valid ? 'valid' : 'moderasi';
                            $status_keluar = !empty($row->status_alumni) ? $row->status_alumni : (!empty($row->status_keaktifan) ? $row->status_keaktifan : 'Lulus');
                            ?>
                            <tr data-status-validasi="<?php echo $valid_filter_attr; ?>">
                                <td class="text-center"><?php echo $no++; ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div>
                                            <span class="fw-semibold text-primary-light text-md d-block"><?php echo html_escape($row->nama_siswa); ?></span>
                                            <small class="text-secondary-light"><?php echo html_escape($row->sekolah_terakhir ?: ($row->sekolah_asal ?: '-')); ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="d-block font-monospace text-sm"><?php echo html_escape($row->nisn ?: '-'); ?></span>
                                    <small class="text-secondary-light">NIPD: <?php echo html_escape($row->nipd ?: '-'); ?></small>
                                </td>
                                <td>
                                    <span class="fw-medium text-sm"><?php echo html_escape((isset($row->rombel_terakhir) && $row->rombel_terakhir) ? $row->rombel_terakhir : ($row->rombel ?: '-')); ?></span>
                                </td>
                                <td class="text-center">
                                    <?php 
                                    $badge_class = 'bg-info-100 text-info-700';
                                    if (stripos($status_keluar, 'Lulus') !== false) {
                                        $badge_class = 'bg-primary-100 text-primary-700';
                                    } elseif (stripos($status_keluar, 'Mutasi') !== false || stripos($status_keluar, 'Pindah') !== false) {
                                        $badge_class = 'bg-warning-100 text-warning-700';
                                    } elseif (stripos($status_keluar, 'Keluar') !== false || stripos($status_keluar, 'Dikeluarkan') !== false || stripos($status_keluar, 'Mundur') !== false) {
                                        $badge_class = 'bg-danger-100 text-danger-700';
                                    }
                                    ?>
                                    <span class="badge <?php echo $badge_class ?> px-10 py-6 text-xs radius-4"><?php echo html_escape($status_keluar); ?></span>
                                </td>
                                <td class="text-center">
                                    <?php if ($is_valid): ?>
                                        <span class="badge bg-success-100 text-success-700 px-10 py-6 text-xs radius-4 d-inline-flex align-items-center gap-1">
                                            <iconify-icon icon="solar:check-circle-bold" class="text-sm"></iconify-icon> Valid
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-warning-100 text-warning-800 px-10 py-6 text-xs radius-4 d-inline-flex align-items-center gap-1">
                                            <iconify-icon icon="solar:clock-circle-bold" class="text-sm"></iconify-icon> Moderasi
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="text-sm"><?php echo !empty($row->tanggal_alumni) ? tanggal_indo($row->tanggal_alumni) : '-'; ?></span>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex align-items-center gap-2 justify-content-center">
                                        <!-- Tombol Validasi Alumni (Modal AJAX) -->
                                        <button type="button" class="btn btn-sm <?php echo $is_valid ? 'btn-outline-success' : 'btn-warning-600 text-white'; ?> radius-8 px-10 py-6 d-flex align-items-center gap-1 btn-validasi-alumni" data-id="<?php echo $row->id_alumni; ?>" data-bs-toggle="tooltip" title="<?php echo $is_valid ? 'Ubah Data Validasi' : 'Validasi Alumni Sekarang'; ?>">
                                            <iconify-icon icon="solar:shield-check-bold" class="text-md"></iconify-icon>
                                            <span class="text-xs fw-semibold"><?php echo $is_valid ? 'Valid' : 'Validasi'; ?></span>
                                        </button>

                                        <!-- Tombol Edit Data Lengkap Alumni -->
                                        <a href="<?php echo url('alumni/edit/' . $row->id_alumni); ?>" class="w-32-px h-32-px bg-primary-100 text-primary-600 rounded-circle d-inline-flex align-items-center justify-content-center" data-bs-toggle="tooltip" title="Edit Lengkap Alumni">
                                            <iconify-icon icon="lucide:edit-3"></iconify-icon>
                                        </a>

                                        <!-- Tombol Detail Alumni -->
                                        <a href="<?php echo url('alumni/detail/' . $row->id_alumni); ?>" class="w-32-px h-32-px bg-info-100 text-info-600 rounded-circle d-inline-flex align-items-center justify-content-center" data-bs-toggle="tooltip" title="Lihat Detail Alumni">
                                            <iconify-icon icon="lucide:eye"></iconify-icon>
                                        </a>

                                        <!-- Tombol Kembalikan ke Siswa Aktif -->
                                        <?php if (empty($row->id_siswa_kembali)): ?>
                                            <a href="<?php echo url('alumni/detail/' . $row->id_alumni); ?>" class="w-32-px h-32-px bg-success-100 text-success-600 rounded-circle d-inline-flex align-items-center justify-content-center" data-bs-toggle="tooltip" title="Kembalikan Jadi Siswa">
                                                <iconify-icon icon="solar:user-check-linear"></iconify-icon>
                                            </a>
                                        <?php else: ?>
                                            <a href="<?php echo url('siswa/detail/' . $row->id_siswa_kembali); ?>" class="w-32-px h-32-px bg-success-100 text-success-600 rounded-circle d-inline-flex align-items-center justify-content-center" data-bs-toggle="tooltip" title="Lihat Siswa Aktif">
                                                <iconify-icon icon="solar:user-linear"></iconify-icon>
                                            </a>
                                        <?php endif; ?>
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

<!-- ========================================================= -->
<!-- MODAL AJAX: VALIDASI DATA ALUMNI                          -->
<!-- ========================================================= -->
<div class="modal fade" id="modalValidasiAlumni" tabindex="-1" aria-labelledby="modalValidasiAlumniLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content radius-16 overflow-hidden border-0 shadow-lg">
            <div class="modal-header bg-info-900 text-white py-16 px-24">
                <h6 class="modal-title text-light mb-0 d-flex align-items-center gap-2" id="modalValidasiAlumniLabel">
                    <iconify-icon icon="solar:shield-check-bold" class="text-xl text-warning-main"></iconify-icon>
                    <span>Form Validasi Data Alumni</span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formSubmitValidasiAlumni" method="post" action="">
                <div class="modal-body p-24" id="modalValidasiBody">
                    
                    <!-- Loading State -->
                    <div id="modalValidasiLoading" class="text-center py-40">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <p class="text-secondary-light mt-12 mb-0">Memuat data detail alumni...</p>
                    </div>

                    <!-- Content State -->
                    <div id="modalValidasiContent" style="display: none;">
                        <!-- Profil Singkat Siswa -->
                        <div class="p-16 radius-12 bg-neutral-50 border mb-20">
                            <div class="d-flex align-items-center gap-3">
                                <img id="val_foto" src="<?php echo $url->assets ?>images/user-grid/siswa.jpg" alt="Foto Siswa" class="w-64-px h-64-px object-fit-cover radius-12 border">
                                <div class="flex-grow-1">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                        <h6 class="mb-0 text-primary-600" id="val_nama_siswa">-</h6>
                                        <span class="badge px-10 py-4 text-xs" id="val_badge_validasi">Moderasi</span>
                                    </div>
                                    <div class="row mt-2 text-sm text-secondary-light">
                                        <div class="col-sm-6">
                                            <span>NISN: <strong id="val_nisn" class="text-dark">-</strong></span> | 
                                            <span>NIPD: <strong id="val_nipd" class="text-dark">-</strong></span>
                                        </div>
                                        <div class="col-sm-6">
                                            <span>TTL: <span id="val_ttl" class="text-dark">-</span></span>
                                        </div>
                                        <div class="col-sm-12 mt-1">
                                            <span>Sekolah: <strong id="val_sekolah" class="text-dark">-</strong></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Form Validasi Fields -->
                        <div class="row gy-3">
                            <!-- 1. Rombel Terakhir (Dropdown) -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-sm mb-6">
                                    Rombel Terakhir <span class="text-danger">*</span>
                                </label>
                                <select class="form-select radius-8" id="val_rombel_terakhir" name="rombel_terakhir" required>
                                    <option value="">-- Pilih Rombel Terakhir --</option>
                                    <!-- Populated via AJAX -->
                                </select>
                                <small class="text-secondary-light">Pilih rombel / kelas terakhir saat siswa keluar/lulus.</small>
                            </div>

                            <!-- 2. Status Keluar (Dropdown) -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-sm mb-6">
                                    Status Keluar / Status Alumni <span class="text-danger">*</span>
                                </label>
                                <select class="form-select radius-8" id="val_status_alumni" name="status_alumni" required>
                                    <option value="Lulus">Lulus</option>
                                    <option value="Mutasi">Mutasi</option>
                                    <option value="Mengundurkan Diri">Mengundurkan Diri</option>
                                    <option value="Dikeluarkan">Dikeluarkan</option>
                                    <option value="Meninggal Dunia">Meninggal Dunia</option>
                                </select>
                                <small class="text-secondary-light">Pilih alasan siswa menjadi alumni.</small>
                            </div>

                            <!-- 3. Tanggal Keluar / Tanggal Lulus (Date) -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-sm mb-6">
                                    Tanggal Keluar / Tanggal Lulus <span class="text-danger">*</span>
                                </label>
                                <input type="date" class="form-control radius-8" id="val_tanggal_alumni" name="tanggal_alumni" required>
                                <small class="text-secondary-light">Tanggal resmi kelulusan atau surat mutasi.</small>
                            </div>

                            <!-- 4. Catatan / Keterangan Validasi -->
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-sm mb-6">
                                    Keterangan / Catatan Validasi
                                </label>
                                <input type="text" class="form-control radius-8" id="val_keterangan_validasi" name="keterangan_validasi" placeholder="Contoh: Pindah ke SMP Negeri 1 Malang...">
                                <small class="text-secondary-light">Catatan tambahan dari Admin / TAS (opsional).</small>
                            </div>
                        </div>

                    </div>
                </div>
                <div class="modal-footer py-14 px-24 bg-base border-top d-flex justify-content-between">
                    <button type="button" class="btn btn-outline-secondary radius-8 px-20 py-9" data-bs-dismiss="modal">Tutup</button>
                    <div class="d-flex align-items-center gap-2">
                        <a href="#" id="val_link_edit_lengkap" class="btn btn-outline-primary radius-8 px-16 py-9 d-flex align-items-center gap-1">
                            <iconify-icon icon="lucide:edit-3"></iconify-icon> Edit Lengkap
                        </a>
                        <button type="submit" class="btn btn-success radius-8 px-24 py-9 d-flex align-items-center gap-2" id="btnSubmitValidasi">
                            <iconify-icon icon="solar:check-circle-bold" class="text-lg"></iconify-icon>
                            <span>Simpan &amp; Validasi Alumni</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Init DataTable
        let table = new DataTable('#dataTableAlumni', {
            language: {
                search: "Cari Alumni:",
                lengthMenu: "Tampilkan _MENU_ data",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                paginate: {
                    first: "Awal",
                    last: "Akhir",
                    next: "Berikutnya",
                    previous: "Sebelumnya"
                },
                emptyTable: "Tidak ada data alumni"
            }
        });

        // Tooltip initialization
        const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
        [...tooltipTriggerList].map(el => new bootstrap.Tooltip(el));

        // Filter tab (Semua, Moderasi, Valid)
        $('.btn-filter-tab').on('click', function () {
            $('.btn-filter-tab').removeClass('active btn-light').addClass('btn-outline-light');
            $(this).addClass('active btn-light').removeClass('btn-outline-light');

            var filter = $(this).data('filter');
            if (filter === 'all') {
                table.column(5).search('').draw();
            } else if (filter === 'moderasi') {
                table.column(5).search('Moderasi').draw();
            } else if (filter === 'valid') {
                table.column(5).search('Valid').draw();
            }
        });

        // Modal Validasi AJAX
        var modalValidasiEl = document.getElementById('modalValidasiAlumni');
        var modalValidasiBs = new bootstrap.Modal(modalValidasiEl);

        $(document).on('click', '.btn-validasi-alumni', function (e) {
            e.preventDefault();
            var id_alumni = $(this).data('id');
            if (!id_alumni) return;

            // Reset modal states
            $('#modalValidasiLoading').show();
            $('#modalValidasiContent').hide();
            $('#formSubmitValidasiAlumni').attr('action', '<?php echo url("alumni/proses_validasi/") ?>/' + id_alumni);
            $('#val_link_edit_lengkap').attr('href', '<?php echo url("alumni/edit/") ?>/' + id_alumni);

            modalValidasiBs.show();

            // Fetch AJAX detail
            $.ajax({
                url: '<?php echo url("alumni/validasi_ajax/") ?>/' + id_alumni,
                type: 'GET',
                dataType: 'json',
                success: function (res) {
                    if (res && res.status) {
                        var a = res.alumni;

                        // Populate preview
                        $('#val_foto').attr('src', a.foto_url);
                        $('#val_nama_siswa').text(a.nama_siswa);
                        $('#val_nisn').text(a.nisn);
                        $('#val_nipd').text(a.nipd);
                        $('#val_ttl').text(a.tempat_lahir + ', ' + a.tanggal_lahir);
                        $('#val_sekolah').text(a.sekolah_terakhir);

                        var isValid = (a.status_validasi && a.status_validasi.toLowerCase() === 'valid');
                        if (isValid) {
                            $('#val_badge_validasi').removeClass('bg-warning-100 text-warning-800').addClass('bg-success-100 text-success-700').text('Valid (Tervalidasi)');
                        } else {
                            $('#val_badge_validasi').removeClass('bg-success-100 text-success-700').addClass('bg-warning-100 text-warning-800').text('Moderasi (Menunggu Validasi)');
                        }

                        // Populate Rombel Dropdown
                        var $rombelSelect = $('#val_rombel_terakhir');
                        $rombelSelect.empty();
                        $rombelSelect.append('<option value="">-- Pilih Rombel Terakhir --</option>');
                        
                        var rombelFound = false;
                        if (res.rombel_options && res.rombel_options.length > 0) {
                            $.each(res.rombel_options, function (i, r) {
                                var isSel = (a.rombel_terakhir && a.rombel_terakhir.toLowerCase() === r.toLowerCase());
                                if (isSel) rombelFound = true;
                                $rombelSelect.append('<option value="' + r + '" ' + (isSel ? 'selected' : '') + '>' + r + '</option>');
                            });
                        }

                        if (a.rombel_terakhir && !rombelFound) {
                            $rombelSelect.append('<option value="' + a.rombel_terakhir + '" selected>' + a.rombel_terakhir + '</option>');
                        }

                        // Populate Status Dropdown
                        var $statusSelect = $('#val_status_alumni');
                        $statusSelect.empty();
                        var statusList = res.status_options || ['Lulus', 'Mutasi', 'Mengundurkan Diri', 'Dikeluarkan', 'Meninggal Dunia', 'Pindah'];
                        $.each(statusList, function (i, st) {
                            var isSel = (a.status_alumni && a.status_alumni.toLowerCase() === st.toLowerCase());
                            $statusSelect.append('<option value="' + st + '" ' + (isSel ? 'selected' : '') + '>' + st + '</option>');
                        });

                        // Populate Date & Keterangan
                        $('#val_tanggal_alumni').val(a.tanggal_alumni);
                        $('#val_keterangan_validasi').val(a.keterangan_validasi);

                        // Show Content
                        $('#modalValidasiLoading').hide();
                        $('#modalValidasiContent').fadeIn(150);
                    } else {
                        alert('Gagal memuat data alumni.');
                        modalValidasiBs.hide();
                    }
                },
                error: function () {
                    alert('Terjadi kesalahan koneksi server.');
                    modalValidasiBs.hide();
                }
            });
        });

        // Submit form validasi AJAX
        $('#formSubmitValidasiAlumni').on('submit', function (e) {
            e.preventDefault();
            var form = $(this);
            var url = form.attr('action');
            var btn = $('#btnSubmitValidasi');

            btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...');

            $.ajax({
                url: url,
                type: 'POST',
                data: form.serialize(),
                dataType: 'json',
                success: function (res) {
                    btn.prop('disabled', false).html('<iconify-icon icon="solar:check-circle-bold" class="text-lg"></iconify-icon> <span>Simpan &amp; Validasi Alumni</span>');
                    if (res && res.status) {
                        modalValidasiBs.hide();
                        if (typeof Swal !== 'undefined') {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil!',
                                text: res.message || 'Alumni berhasil divalidasi.',
                                timer: 1500,
                                showConfirmButton: false
                            }).then(function () {
                                window.location.reload();
                            });
                        } else {
                            alert(res.message || 'Alumni berhasil divalidasi.');
                            window.location.reload();
                        }
                    } else {
                        alert(res.message || 'Gagal memvalidasi data alumni.');
                    }
                },
                error: function () {
                    btn.prop('disabled', false).html('<iconify-icon icon="solar:check-circle-bold" class="text-lg"></iconify-icon> <span>Simpan &amp; Validasi Alumni</span>');
                    alert('Terjadi kesalahan saat menyimpan data validasi.');
                }
            });
        });
    });
</script>
