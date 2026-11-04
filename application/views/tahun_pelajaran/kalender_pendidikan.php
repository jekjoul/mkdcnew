<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <h6 class="fw-semibold mb-0">Kalender Pendidikan - <?php echo html_escape($tahun->tahun_pelajaran . ' (' . $tahun->semester . ')') ?></h6>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="<?php echo url('') ?>" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:home-smile-angle-outline" class="icon text-lg"></iconify-icon>
                    Dashboard
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium">
                <a href="<?php echo url('tahun_pelajaran') ?>" class="d-flex align-items-center gap-1 hover-text-primary">
                    Tahun Pelajaran
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium text-secondary-light">Kalender Pendidikan</li>
        </ul>
    </div>

    <?php if ($this->session->flashdata('alert')): ?>
        <div class="alert alert-<?php echo $this->session->flashdata('alert-type') ?: 'info' ?> alert-dismissible fade show" role="alert">
            <?php echo $this->session->flashdata('alert') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="card basic-data-table radius-12 border-0 shadow-sm mb-24">
        <div class="card-header border-bottom bg-base py-16 px-24 d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div>
                <h6 class="text-lg fw-semibold mb-2">Agenda & Jadwal Kegiatan Kalender Akademik</h6>
                <span class="text-sm text-secondary-light">Kelola agenda libur nasional, libur pesantren, STS, SAS, dan kegiatan sekolah.</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="<?php echo url('tahun_pelajaran/hari_efektif/' . $tahun->id_tahun_pelajaran) ?>" class="btn btn-outline-info radius-8 px-16 py-9 d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:calendar-mark-linear" class="text-lg"></iconify-icon>
                    Lihat Hari Efektif
                </a>
                <a href="<?php echo url('tahun_pelajaran/sync_kalender_ke_efektif/' . $tahun->id_tahun_pelajaran) ?>" onclick="return confirm('Terapkan agenda kalender ini ke daftar Hari Efektif? Tanggal libur/kegiatan akan otomatis diperbarui.')" class="btn btn-success radius-8 px-16 py-9 d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:refresh-bold" class="text-lg"></iconify-icon>
                    Sinkronkan ke Hari Efektif
                </a>
                <button type="button" class="btn btn-primary radius-8 px-16 py-9 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalTambahKalender">
                    <iconify-icon icon="solar:add-circle-linear" class="text-lg"></iconify-icon>
                    Tambah Agenda
                </button>
            </div>
        </div>
        <div class="card-body p-24">
            <div class="table-responsive">
                <table class="table bordered-table mb-0" id="kalenderTable">
                    <thead>
                        <tr>
                            <th style="width: 50px;">No</th>
                            <th>Nama Kegiatan / Agenda</th>
                            <th>Tanggal Mulai</th>
                            <th>Tanggal Selesai</th>
                            <th>Jenis Agenda</th>
                            <th>Keterangan</th>
                            <th style="width: 100px;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($kalender)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-secondary-light py-24">Belum ada agenda kalender pendidikan. Klik tombol <strong>Tambah Agenda</strong> untuk menambahkan.</td>
                            </tr>
                        <?php else: ?>
                            <?php 
                            $no = 1;
                            $badges = [
                                'Libur_Nasional'   => 'bg-danger-100 text-danger-600',
                                'Libur_Pesantren'  => 'bg-warning-100 text-warning-700',
                                'Ujian_STS'        => 'bg-primary-100 text-primary-600',
                                'Ujian_SAS'        => 'bg-info-100 text-info-700',
                                'Kegiatan_Sekolah' => 'bg-success-100 text-success-600',
                                'Lainnya'          => 'bg-neutral-100 text-neutral-600'
                            ];
                            foreach ($kalender as $row): 
                                $badge_class = $badges[$row->jenis_hari] ?? 'bg-neutral-100 text-neutral-600';
                            ?>
                                <tr>
                                    <td><?php echo $no++; ?></td>
                                    <td class="fw-semibold text-primary-900"><?php echo html_escape($row->nama_kegiatan); ?></td>
                                    <td><?php echo date('d M Y', strtotime($row->tanggal_mulai)); ?></td>
                                    <td><?php echo date('d M Y', strtotime($row->tanggal_selesai)); ?></td>
                                    <td>
                                        <span class="badge <?php echo $badge_class; ?> radius-4 px-10 py-4 text-xs">
                                            <?php echo str_replace('_', ' ', html_escape($row->jenis_hari)); ?>
                                        </span>
                                    </td>
                                    <td class="text-secondary-light text-sm"><?php echo html_escape($row->keterangan ?: '-'); ?></td>
                                    <td class="text-center">
                                        <a href="<?php echo url('tahun_pelajaran/hapus_kalender/' . $row->id_kalender . '/' . $tahun->id_tahun_pelajaran); ?>" onclick="return confirm('Hapus agenda ini?')" class="btn btn-sm btn-outline-danger p-2 radius-4" title="Hapus">
                                            <iconify-icon icon="solar:trash-bin-minimalistic-bold" class="text-base"></iconify-icon>
                                        </a>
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

<!-- Modal Tambah Agenda Kalender -->
<div class="modal fade" id="modalTambahKalender" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content radius-8 border-0 shadow">
            <form action="<?php echo url('tahun_pelajaran/tambah_kalender/' . $tahun->id_tahun_pelajaran) ?>" method="post">
                <div class="modal-header border-bottom py-16 px-24">
                    <h6 class="modal-title fw-semibold">Tambah Agenda Kalender Pendidikan</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-24">
                    <div class="mb-16">
                        <label class="form-label fw-semibold text-sm mb-8">Nama Kegiatan / Libur <span class="text-danger">*</span></label>
                        <input type="text" name="nama_kegiatan" class="form-control radius-8" placeholder="Contoh: Libur Awal Ramadhan / Asesmen Tengah Semester" required>
                    </div>
                    <div class="row g-3 mb-16">
                        <div class="col-6">
                            <label class="form-label fw-semibold text-sm mb-8">Tanggal Mulai <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_mulai" class="form-control radius-8" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-semibold text-sm mb-8">Tanggal Selesai</label>
                            <input type="date" name="tanggal_selesai" class="form-control radius-8">
                        </div>
                    </div>
                    <div class="mb-16">
                        <label class="form-label fw-semibold text-sm mb-8">Jenis Hari / Agenda <span class="text-danger">*</span></label>
                        <select name="jenis_hari" class="form-select radius-8" required>
                            <option value="Libur_Nasional">Libur Nasional (Non-Efektif)</option>
                            <option value="Libur_Pesantren">Libur Pesantren (Non-Efektif)</option>
                            <option value="Ujian_STS">Asesmen / Ujian STS (Luar Kelas / Ujian)</option>
                            <option value="Ujian_SAS">Asesmen / Ujian SAS (Luar Kelas / Ujian)</option>
                            <option value="Kegiatan_Sekolah">Kegiatan Sekolah / Classmeeting</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="mb-16">
                        <label class="form-label fw-semibold text-sm mb-8">Keterangan (Opsional)</label>
                        <textarea name="keterangan" class="form-control radius-8" rows="2" placeholder="Catatan tambahan..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top py-16 px-24">
                    <button type="button" class="btn btn-secondary-light radius-8 px-20 py-11" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary radius-8 px-20 py-11">Simpan Agenda</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>
