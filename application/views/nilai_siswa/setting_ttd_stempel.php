<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <h6 class="fw-semibold mb-0">Pengaturan Tanda Tangan &amp; Stempel Digital Rapor</h6>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="<?php echo url('') ?>" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                    Dashboard
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">
                <a href="<?php echo url('nilai_siswa') ?>" class="hover-text-primary">Nilai Siswa</a>
            </li>
            <li>-</li>
            <li class="fw-medium text-secondary-light">Tanda Tangan &amp; Stempel</li>
        </ul>
    </div>

    <?php if ($this->session->flashdata('alert')): ?>
        <div class="alert alert-<?php echo $this->session->flashdata('alert-type') ?: 'info'; ?> alert-dismissible fade show" role="alert">
            <?php echo $this->session->flashdata('alert'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Info Banner -->
    <div class="alert alert-primary bg-primary-50 border border-primary-200 text-primary-900 rounded-12 p-16 mb-24 d-flex align-items-start gap-3">
        <iconify-icon icon="solar:verified-check-bold" class="text-2xl text-primary-600 flex-shrink-0 mt-2"></iconify-icon>
        <div>
            <h6 class="text-primary-800 fw-bold mb-1 text-sm">Kemudahan Cetak Rapor Siap Bagikan Tanpa Tanda Tangan Manual</h6>
            <div class="text-xs text-secondary-light" style="line-height: 1.6;">
                Dengan mengunggah berkas <strong>Tanda Tangan Digital</strong> (Wali Kelas &amp; Kepala Madrasah) serta <strong>Stempel Resmi Lembaga</strong>, guru dan wali kelas dapat langsung mencetak rapor tengah semester siap edar tanpa repot menandatangani berkas fisik satu per satu. Tersedia juga opsi beralih ke <em>mode manual (tanda tangan basah)</em> kapan saja sesuai kebutuhan.
            </div>
        </div>
    </div>

    <!-- Filter Lembaga / Satuan Pendidikan -->
    <div class="card mb-24">
        <div class="card-body p-20">
            <div class="row align-items-center g-3">
                <div class="col-md-3">
                    <label class="form-label fw-bold text-sm mb-0">Pilih Lembaga / Unit Sekolah:</label>
                </div>
                <div class="col-md-6">
                    <select class="form-select form-select-sm" onchange="window.location.href='<?php echo url('nilai_siswa/setting_ttd_stempel/'); ?>' + this.value;">
                        <?php foreach ($daftar_lembaga as $lemb): ?>
                            <option value="<?php echo $lemb->id_lembaga; ?>" <?php echo ($lemb->id_lembaga == $id_lembaga) ? 'selected' : ''; ?>>
                                <?php echo html_escape($lemb->nama_lembaga); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 text-md-end">
                    <a href="<?php echo url('nilai_siswa/setting_mapel_rapor_pts'); ?>" class="btn btn-sm btn-outline-warning text-dark fw-semibold d-inline-flex align-items-center gap-1">
                        <iconify-icon icon="solar:checklist-minimalistic-bold"></iconify-icon> Ceklis Mapel PTS
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <!-- Kolom Kiri: Opsi Mode Cetak & Upload Stempel Lembaga -->
        <div class="col-lg-5">
            <!-- Card 1: Toggle Mode Cetak Global / Lembaga -->
            <div class="card h-auto mb-24">
                <div class="card-header bg-base border-bottom py-16 px-20 d-flex align-items-center justify-content-between">
                    <h6 class="text-md fw-bold mb-0 d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:tuning-bold" class="text-primary-600 text-xl"></iconify-icon>
                        Mode Cetak Rapor Digital
                    </h6>
                    <span class="badge bg-primary-50 text-primary-600 border border-primary-200 text-xs">Opsi Fleksibel</span>
                </div>
                <div class="card-body p-20">
                    <form method="post" action="<?php echo url('nilai_siswa/simpan_setting_mode_ttd'); ?>">
                        <input type="hidden" name="id_lembaga" value="<?php echo $id_lembaga; ?>">

                        <div class="mb-20">
                            <div class="form-check form-switch p-0 d-flex align-items-center justify-content-between">
                                <label class="form-check-label fw-semibold text-sm mb-0" for="mode_pakai_ttd">
                                    Pakai Tanda Tangan Digital
                                    <small class="d-block text-secondary-light fw-normal text-xs">Cetak rapor menyertakan tanda tangan digital Wali Kelas dan Kepala Madrasah.</small>
                                </label>
                                <input class="form-check-input ms-3" type="checkbox" role="switch" name="pakai_ttd" id="mode_pakai_ttd" value="1" <?php echo (!empty($global_setting->pakai_ttd)) ? 'checked' : ''; ?> style="width: 2.4em; height: 1.25em;">
                            </div>
                        </div>

                        <div class="mb-20 pt-16 border-top">
                            <div class="form-check form-switch p-0 d-flex align-items-center justify-content-between">
                                <label class="form-check-label fw-semibold text-sm mb-0" for="mode_pakai_stempel">
                                    Pakai Stempel Resmi Lembaga
                                    <small class="d-block text-secondary-light fw-normal text-xs">Menampilkan stempel digital di atas tanda tangan Kepala Madrasah.</small>
                                </label>
                                <input class="form-check-input ms-3" type="checkbox" role="switch" name="pakai_stempel" id="mode_pakai_stempel" value="1" <?php echo (!empty($global_setting->pakai_stempel)) ? 'checked' : ''; ?> style="width: 2.4em; height: 1.25em;">
                            </div>
                        </div>

                        <div class="form-check mb-20 pt-16 border-top bg-light p-12 rounded">
                            <input class="form-check-input ms-0 me-2" type="checkbox" name="terapkan_semua" id="terapkan_semua" value="1" checked>
                            <label class="form-check-label text-xs fw-medium text-dark" for="terapkan_semua">
                                Sinkronkan ke seluruh kelas/rombel di <strong><?php echo html_escape($lembaga_selected ? $lembaga_selected->nama_lembaga : 'lembaga terpilih'); ?></strong>
                            </label>
                        </div>

                        <button type="submit" class="btn btn-primary-600 btn-sm w-100 d-inline-flex align-items-center justify-content-center gap-2">
                            <iconify-icon icon="solar:diskette-bold" class="text-base"></iconify-icon> Simpan Pengaturan Mode Cetak
                        </button>
                    </form>
                </div>
            </div>

            <!-- Card 2: Upload Stempel Resmi Lembaga -->
            <div class="card h-auto">
                <div class="card-header bg-base border-bottom py-16 px-20 d-flex align-items-center justify-content-between">
                    <h6 class="text-md fw-bold mb-0 d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:stamp-bold" class="text-warning-600 text-xl"></iconify-icon>
                        Stempel Resmi Lembaga
                    </h6>
                    <span class="badge bg-warning-50 text-warning-700 border border-warning-200 text-xs">Cap Madrasah</span>
                </div>
                <div class="card-body p-20 text-center">
                    <div class="border border-dashed rounded-12 p-20 mb-16 bg-light d-flex flex-column align-items-center justify-content-center" style="min-height: 140px;">
                        <?php if (!empty($lembaga_selected->stempel) && file_exists(FCPATH . 'uploads/stempel/' . $lembaga_selected->stempel)): ?>
                            <img src="<?php echo base_url('uploads/stempel/' . $lembaga_selected->stempel); ?>" alt="Stempel Lembaga" class="img-fluid" style="max-height: 110px; max-width: 140px; object-fit: contain;">
                            <div class="text-xs text-success-700 fw-semibold mt-2 d-flex align-items-center gap-1">
                                <iconify-icon icon="solar:check-circle-bold"></iconify-icon> Berkas stempel aktif
                            </div>
                        <?php else: ?>
                            <iconify-icon icon="solar:stamp-broken" class="text-secondary-light" style="font-size: 48px;"></iconify-icon>
                            <span class="text-muted text-xs mt-2">Belum ada stempel diunggah</span>
                        <?php endif; ?>
                    </div>

                    <form method="post" action="<?php echo url('nilai_siswa/simpan_stempel_lembaga'); ?>" enctype="multipart/form-data" class="text-start">
                        <input type="hidden" name="id_lembaga" value="<?php echo $id_lembaga; ?>">
                        <div class="mb-3">
                            <label class="form-label text-xs fw-semibold">Pilih Berkas Stempel (.PNG transparan):</label>
                            <input type="file" name="stempel" class="form-control form-control-sm" accept=".png,.jpg,.jpeg,.webp" required>
                            <small class="text-secondary-light d-block text-xs mt-1">Disarankan format <strong>PNG transparan</strong> tanpa latar putih agar hasil cap menumpuk rapi di atas tanda tangan.</small>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-warning-600 text-dark fw-semibold btn-sm w-100 d-inline-flex align-items-center justify-content-center gap-1">
                                <iconify-icon icon="solar:upload-bold"></iconify-icon> Unggah Stempel
                            </button>
                            <?php if (!empty($lembaga_selected->stempel)): ?>
                                <a href="<?php echo url('nilai_siswa/hapus_stempel_lembaga/' . $id_lembaga); ?>" onclick="return confirm('Yakin ingin menghapus stempel lembaga ini?');" class="btn btn-outline-danger btn-sm" title="Hapus Stempel">
                                    <iconify-icon icon="solar:trash-bin-trash-bold"></iconify-icon>
                                </a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: TTD Kepala Madrasah & TTD Wali Kelas -->
        <div class="col-lg-7">
            <!-- Card 3: Tanda Tangan Kepala Madrasah -->
            <div class="card mb-24">
                <div class="card-header bg-base border-bottom py-16 px-20 d-flex align-items-center justify-content-between">
                    <h6 class="text-md fw-bold mb-0 d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:user-speak-bold" class="text-success-600 text-xl"></iconify-icon>
                        Tanda Tangan Kepala Madrasah / Sekolah
                    </h6>
                    <span class="badge bg-success-50 text-success-700 border border-success-200 text-xs">Penandatangan Utama</span>
                </div>
                <div class="card-body p-20">
                    <?php if ($kepsek): ?>
                        <div class="row align-items-center g-3">
                            <div class="col-sm-4 text-center">
                                <div class="border border-dashed rounded-12 p-12 bg-light d-flex flex-column align-items-center justify-content-center" style="height: 110px;">
                                    <?php if (!empty($kepsek->ttd_digital) && file_exists(FCPATH . 'uploads/ttd/' . $kepsek->ttd_digital)): ?>
                                        <img src="<?php echo base_url('uploads/ttd/' . $kepsek->ttd_digital); ?>" alt="TTD Kepala" class="img-fluid" style="max-height: 80px; max-width: 120px; object-fit: contain;">
                                    <?php else: ?>
                                        <iconify-icon icon="solar:pen-broken" class="text-secondary-light text-3xl"></iconify-icon>
                                        <span class="text-muted text-xs mt-1">Belum ada TTD</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-sm-8">
                                <h6 class="text-sm fw-bold mb-1">
                                    <?php echo html_escape(trim(($kepsek->gelar_depan ? $kepsek->gelar_depan . ' ' : '') . $kepsek->nama_ptk . ($kepsek->gelar_belakang ? ', ' . $kepsek->gelar_belakang : ''))); ?>
                                </h6>
                                <p class="text-xs text-secondary-light mb-2">
                                    NIY/NIP: <strong><?php echo html_escape($kepsek->niy ?: ($kepsek->nik ?: '-')); ?></strong> &bull; Jabatan: <?php echo html_escape($kepsek->penugasan ?: 'Kepala Madrasah'); ?>
                                </p>
                                <form method="post" action="<?php echo url('nilai_siswa/simpan_ttd_ptk'); ?>" enctype="multipart/form-data" class="d-flex align-items-center gap-2">
                                    <input type="hidden" name="id_ptk" value="<?php echo $kepsek->id_ptk; ?>">
                                    <input type="hidden" name="id_lembaga_redirect" value="<?php echo $id_lembaga; ?>">
                                    <input type="file" name="ttd_digital" class="form-control form-control-sm" accept=".png,.jpg,.jpeg,.webp" required>
                                    <button type="submit" class="btn btn-success-600 btn-sm text-nowrap d-inline-flex align-items-center gap-1">
                                        <iconify-icon icon="solar:upload-bold"></iconify-icon> Unggah TTD
                                    </button>
                                    <?php if (!empty($kepsek->ttd_digital)): ?>
                                        <a href="<?php echo url('nilai_siswa/hapus_ttd_ptk/' . $kepsek->id_ptk . '/' . $id_lembaga); ?>" onclick="return confirm('Hapus tanda tangan digital Kepala Sekolah?');" class="btn btn-outline-danger btn-sm" title="Hapus TTD">
                                            <iconify-icon icon="solar:trash-bin-trash-bold"></iconify-icon>
                                        </a>
                                    <?php endif; ?>
                                </form>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning text-xs mb-0">
                            Data Kepala Madrasah belum terhubung pada profil lembaga ini. Silakan atur Kepala Madrasah di menu Manajemen PTK / Profil Lembaga.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Card 4: Tanda Tangan Digital Wali Kelas Per Rombel -->
            <div class="card">
                <div class="card-header bg-base border-bottom py-16 px-20 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <h6 class="text-md fw-bold mb-0 d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:users-group-two-rounded-bold" class="text-info-600 text-xl"></iconify-icon>
                        Tanda Tangan Digital Wali Kelas
                    </h6>
                    <span class="badge bg-info-50 text-info-700 border border-info-200 text-xs"><?php echo count($wali_kelas_list); ?> Rombel Aktif</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table bordered-table table-hover mb-0">
                            <thead>
                                <tr class="bg-light">
                                    <th style="width: 50px;" class="text-center">No</th>
                                    <th>Kelas / Rombel</th>
                                    <th>Nama Wali Kelas</th>
                                    <th class="text-center" style="width: 120px;">Pratinjau TTD</th>
                                    <th class="text-center" style="width: 130px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($wali_kelas_list)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-20 text-muted">Belum ada rombel pembelajaran aktif di lembaga ini.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php $no = 1; foreach ($wali_kelas_list as $w): ?>
                                        <tr>
                                            <td class="text-center"><?php echo $no++; ?></td>
                                            <td>
                                                <span class="fw-bold text-dark"><?php echo html_escape($w->nama_tingkat . ' ' . $w->nama_rombel); ?></span>
                                            </td>
                                            <td>
                                                <?php if (!empty($w->nama_ptk)): ?>
                                                    <div class="fw-semibold text-sm">
                                                        <?php echo html_escape(trim(($w->gelar_depan ? $w->gelar_depan . ' ' : '') . $w->nama_ptk . ($w->gelar_belakang ? ', ' . $w->gelar_belakang : ''))); ?>
                                                    </div>
                                                    <small class="text-secondary-light">NIY: <?php echo html_escape($w->niy ?: ($w->nik ?: '-')); ?></small>
                                                <?php else: ?>
                                                    <span class="badge bg-danger-50 text-danger-600 border border-danger-200">Wali Kelas Belum Ditentukan</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center align-middle">
                                                <?php if (!empty($w->ttd_digital) && file_exists(FCPATH . 'uploads/ttd/' . $w->ttd_digital)): ?>
                                                    <img src="<?php echo base_url('uploads/ttd/' . $w->ttd_digital); ?>" alt="TTD Wali" style="height: 36px; max-width: 90px; object-fit: contain;">
                                                <?php else: ?>
                                                    <span class="badge bg-secondary-50 text-secondary-light border text-xs">Kosong</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-center align-middle">
                                                <?php if (!empty($w->id_ptk)): ?>
                                                    <button type="button" 
                                                            class="btn btn-xs btn-primary-600 d-inline-flex align-items-center gap-1" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#modalUploadTTD"
                                                            data-id-ptk="<?php echo $w->id_ptk; ?>"
                                                            data-nama-ptk="<?php echo html_escape(trim(($w->gelar_depan ? $w->gelar_depan . ' ' : '') . $w->nama_ptk . ($w->gelar_belakang ? ', ' . $w->gelar_belakang : ''))); ?>"
                                                            data-rombel="<?php echo html_escape($w->nama_tingkat . ' ' . $w->nama_rombel); ?>">
                                                        <iconify-icon icon="solar:upload-bold"></iconify-icon> Upload
                                                    </button>
                                                    <?php if (!empty($w->ttd_digital)): ?>
                                                        <a href="<?php echo url('nilai_siswa/hapus_ttd_ptk/' . $w->id_ptk . '/' . $id_lembaga); ?>" onclick="return confirm('Hapus tanda tangan digital wali kelas ini?');" class="btn btn-xs btn-outline-danger" title="Hapus">
                                                            <iconify-icon icon="solar:trash-bin-trash-bold"></iconify-icon>
                                                        </a>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    -
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Upload TTD PTK (Root Level di luar Table agar tidak tertutup backdrop) -->
<div class="modal fade" id="modalUploadTTD" tabindex="-1" aria-labelledby="modalUploadTTDLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h6 class="modal-title fw-bold mb-0" id="modalUploadTTDLabel">Unggah TTD Digital Wali Kelas</h6>
                    <small class="text-secondary-light" id="modal_rombel_badge"></small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="<?php echo url('nilai_siswa/simpan_ttd_ptk'); ?>" enctype="multipart/form-data">
                <div class="modal-body text-start">
                    <input type="hidden" name="id_ptk" id="modal_id_ptk" value="">
                    <input type="hidden" name="id_lembaga_redirect" value="<?php echo $id_lembaga; ?>">
                    
                    <div class="mb-3">
                        <label class="form-label text-xs fw-semibold">Nama Wali Kelas:</label>
                        <input type="text" class="form-control form-control-sm bg-light" id="modal_nama_ptk" value="" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-xs fw-semibold">Pilih Berkas TTD (.PNG / .JPG / .WEBP):</label>
                        <input type="file" name="ttd_digital" class="form-control form-control-sm" accept=".png,.jpg,.jpeg,.webp" required>
                        <small class="text-secondary-light d-block text-xs mt-1">Disarankan format <strong>PNG transparan</strong> tanpa latar putih.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-sm btn-primary-600 d-inline-flex align-items-center gap-1">
                        <iconify-icon icon="solar:upload-bold"></iconify-icon> Simpan Tanda Tangan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var modalEl = document.getElementById('modalUploadTTD');
    if (modalEl) {
        modalEl.addEventListener('show.bs.modal', function(event) {
            var button = event.relatedTarget;
            if (button) {
                var idPtk = button.getAttribute('data-id-ptk') || '';
                var namaPtk = button.getAttribute('data-nama-ptk') || '';
                var rombel = button.getAttribute('data-rombel') || '';
                
                var inputId = document.getElementById('modal_id_ptk');
                var inputNama = document.getElementById('modal_nama_ptk');
                var badgeRombel = document.getElementById('modal_rombel_badge');
                
                if (inputId) inputId.value = idPtk;
                if (inputNama) inputNama.value = namaPtk;
                if (badgeRombel) {
                    badgeRombel.textContent = rombel ? 'Kelas / Rombel: ' + rombel : '';
                }
            }
        });
    }
});
</script>

<?php include viewPath('includes/footer'); ?>
