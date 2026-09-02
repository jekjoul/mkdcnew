<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <div class="row gy-4">
        <div class="col-lg-4">
            <div class="user-grid-card position-relative border radius-16 overflow-hidden bg-base h-100">
                <img src="<?php echo $url->assets ?>images/user-grid/user-grid-bg-siswa.jpg" alt="" class="w-100 object-fit-cover">
                <div class="ms-60 mb-24 me-60 mt--75">
                    <div class="text-center border border-top-0 border-start-0 border-end-0 mb-20">
                        <div class="card-body p-0 arrow-carousel">
                            <?php if (!empty($foto)): ?>
                                <?php foreach ($foto as $f): ?>
                                    <?php $foto_path = is_file(FCPATH . 'uploads/alumni_foto/' . $f->foto) ? 'uploads/alumni_foto/' . $f->foto : 'uploads/siswa_foto/' . $f->foto; ?>
                                    <div class="gradient-overlay bottom-0 start-0 h-100 radius-20">
                                        <img src="<?php echo url($foto_path) ?>" alt="" class="w-100 h-100 object-fit-cover radius-20">
                                        <div class="position-absolute start-50 translate-middle-x bottom-0 pb-10 z-1 text-center w-100 radius-20">
                                            <p class="card-text text-white mx-auto text-sm"><?php echo $f->label ?: 'Foto Alumni' ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="gradient-overlay bottom-0 start-0 h-100 radius-20">
                                    <img src="<?php echo $url->assets ?>images/user-grid/siswa.jpg" alt="" class="w-100 h-100 object-fit-cover radius-20">
                                </div>
                            <?php endif; ?>
                        </div>
                        <h6 class="mb-0 mt-16"><?php echo html_escape($row->nama_siswa) ?></h6>
                        <span class="text-secondary-light mb-8 d-block"><?php echo html_escape(($row->nisn ?: '-') . ' / ' . ($row->nipd ?: '-')) ?></span>
                        <div class="d-flex align-items-center justify-content-center gap-2 mb-20 flex-wrap">
                            <span class="badge text-sm fw-semibold bg-primary-100 text-primary-700 px-16 py-8 radius-4"><?php echo html_escape($row->status_alumni ?: $row->status_keaktifan ?: 'Lulus') ?></span>
                            <?php if (isset($row->status_validasi) && strtolower(trim($row->status_validasi)) === 'valid'): ?>
                                <span class="badge text-sm fw-semibold bg-success-100 text-success-700 px-16 py-8 radius-4 d-inline-flex align-items-center gap-1">
                                    <iconify-icon icon="solar:check-circle-bold"></iconify-icon> Valid
                                </span>
                            <?php else: ?>
                                <span class="badge text-sm fw-semibold bg-warning-100 text-warning-800 px-16 py-8 radius-4 d-inline-flex align-items-center gap-1">
                                    <iconify-icon icon="solar:clock-circle-bold"></iconify-icon> Moderasi
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="ms-24 mb-24 me-24">
                    <h6 class="text-xl mb-16">Ringkasan Alumni</h6>
                    <ul>
                        <li class="d-flex gap-1 mb-12"><span class="w-40 fw-semibold">Nama</span><span class="w-60">: <?php echo html_escape($row->nama_siswa) ?></span></li>
                        <li class="d-flex gap-1 mb-12"><span class="w-40 fw-semibold">Sekolah</span><span class="w-60">: <?php echo html_escape((isset($row->sekolah_terakhir) && $row->sekolah_terakhir) ? $row->sekolah_terakhir : '-') ?></span></li>
                        <li class="d-flex gap-1 mb-12"><span class="w-40 fw-semibold">Rombel</span><span class="w-60">: <?php echo html_escape((isset($row->rombel_terakhir) && $row->rombel_terakhir) ? $row->rombel_terakhir : ($row->rombel ?: '-')) ?></span></li>
                        <li class="d-flex gap-1 mb-12"><span class="w-40 fw-semibold">Status Keluar</span><span class="w-60">: <?php echo html_escape($row->status_alumni ?: '-') ?></span></li>
                        <li class="d-flex gap-1 mb-12"><span class="w-40 fw-semibold">Validasi</span><span class="w-60">: <strong><?php echo html_escape(isset($row->status_validasi) ? $row->status_validasi : 'Moderasi') ?></strong></span></li>
                        <li class="d-flex gap-1 mb-12"><span class="w-40 fw-semibold">Tanggal Keluar</span><span class="w-60">: <?php echo !empty($row->tanggal_alumni) ? tanggal_indo($row->tanggal_alumni) : '-' ?></span></li>
                        <li class="d-flex gap-1 mb-12"><span class="w-40 fw-semibold">No Ijazah</span><span class="w-60">: <?php echo html_escape(isset($row->no_ijazah) && $row->no_ijazah ? $row->no_ijazah : '-') ?></span></li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card h-100">
                <div class="card-body p-24">
                    <div class="d-flex justify-content-between align-items-center mb-20 flex-wrap gap-2">
                        <ul class="nav border-gradient-tab nav-pills d-inline-flex" role="tablist">
                            <li class="nav-item"><button class="nav-link px-24 active" data-bs-toggle="pill" data-bs-target="#pills-profile" type="button">Profil</button></li>
                            <li class="nav-item"><button class="nav-link px-24" data-bs-toggle="pill" data-bs-target="#pills-arsip" type="button">Arsip</button></li>
                            <li class="nav-item"><button class="nav-link px-24 d-inline-flex align-items-center gap-1" data-bs-toggle="pill" data-bs-target="#pills-rekam-didik" type="button"><iconify-icon icon="solar:diploma-verified-outline" class="text-lg"></iconify-icon> Rekam Didik</button></li>
                        </ul>
                        <div class="d-flex flex-wrap gap-2 align-items-center">
                            <a href="<?php echo url('alumni/edit/' . $row->id_alumni) ?>" class="btn btn-sm btn-primary-600 text-white radius-8 px-14 py-8 d-flex align-items-center gap-1">
                                <iconify-icon icon="lucide:edit-3"></iconify-icon> Edit Alumni
                            </a>
                            <?php if (empty($row->id_siswa_kembali)): ?>
                                <button type="button" class="btn btn-sm btn-success-100 text-success-700" data-bs-toggle="modal" data-bs-target="#modalKembalikanAlumni">
                                    <i class="ri-user-follow-line"></i> Kembalikan Jadi Siswa
                                </button>
                            <?php else: ?>
                                <a href="<?php echo url('siswa/detail/' . $row->id_siswa_kembali) ?>" class="btn btn-sm btn-success-100 text-success-700">
                                    <i class="ri-user-line"></i> Lihat Siswa Aktif
                                </a>
                            <?php endif; ?>
                            <a href="<?php echo url('alumni') ?>" class="btn btn-sm btn-neutral-100 text-neutral-700"><i class="ri-arrow-left-line"></i> Kembali</a>
                        </div>
                    </div>
                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="pills-profile">
                            <div class="row">
                                <?php
                                $items = [
                                    'Jenis Kelamin' => $row->jenis_kelamin,
                                    'Agama' => $row->agama,
                                    'No KK' => $row->no_kk,
                                    'No Ijazah' => isset($row->no_ijazah) ? $row->no_ijazah : null,
                                    'Tanggal Pendaftaran' => $row->tanggal_pendaftaran,
                                    'Status Pendaftaran' => $row->status_pendaftaran,
                                    'Sekolah Asal' => isset($row->sekolah_asal) ? $row->sekolah_asal : null,
                                    'Sekolah Terakhir' => isset($row->sekolah_terakhir) ? $row->sekolah_terakhir : null,
                                    'Rombel Terakhir' => isset($row->rombel_terakhir) ? $row->rombel_terakhir : null,
                                    'Tempat Lahir' => $row->tempat_lahir,
                                    'Tanggal Lahir' => $row->tanggal_lahir,
                                    'Nama Ayah' => $row->nama_ayah,
                                    'Nama Ibu' => $row->nama_ibu,
                                ];
                                foreach ($items as $label => $value): ?>
                                    <div class="col-md-6">
                                        <div class="form-switch switch-primary py-12 px-16 border radius-8 mb-16">
                                            <span class="fw-medium text-secondary-light fst-italic"><?php echo $label ?> :</span><br>
                                            <span class="fw-semibold text-primary-light"><?php echo html_escape($value ?: '-') ?></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                <div class="col-md-12">
                                    <div class="form-switch switch-primary py-12 px-16 border radius-8 mb-16">
                                        <span class="fw-medium text-secondary-light fst-italic">Alamat :</span><br>
                                        <span class="fw-semibold text-primary-light"><?php echo html_escape(($row->alamat ?: '') . ' RT ' . ($row->rt ?: '0') . ' RW ' . ($row->rw ?: '0') . ' Desa ' . ($row->id_kelurahan ?: '-') . ' Kec. ' . ($row->id_kecamatan ?: '-') . ' Kab. ' . ($row->id_kabupaten ?: '-') . ' Prov. ' . ($row->id_provinsi ?: '-')) ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="pills-arsip">
                            <div class="d-flex justify-content-between align-items-center mb-16">
                                <h6 class="text-lg mb-0">Arsip Dokumen Alumni</h6>
                                <button class="btn btn-sm btn-success-100 text-success" data-bs-toggle="modal" data-bs-target="#modalTambahDokumenAlumni"><i class="ri-add-line"></i> Tambah</button>
                            </div>
                            <div class="table-responsive">
                                <table class="table bordered-table w-100" id="dokumenTable" style="width: 100% !important;">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Jenis Dokumen</th>
                                            <th>Nomor</th>
                                            <th>Tanggal</th>
                                            <th class="text-center">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $no = 1; foreach ($dokumen as $d): ?>
                                            <tr>
                                                <td><?php echo $no++ ?></td>
                                                <td><?php echo html_escape($d->nama_jenis_dokumen ?: '-') ?></td>
                                                <td><?php echo html_escape($d->nomor_dokumen ?: '-') ?></td>
                                                <td><?php echo html_escape($d->tanggal_dokumen ?: '-') ?></td>
                                                <td class="text-center">
                                                    <?php if (!empty($d->berkas)): ?>
                                                        <?php $berkas_path = is_file(FCPATH . 'uploads/alumni_dokumen/' . $d->berkas) ? 'uploads/alumni_dokumen/' . $d->berkas : 'uploads/siswa_dokumen/' . $d->berkas; ?>
                                                        <div class="d-flex gap-2 justify-content-center">
                                                            <a href="<?php echo url($berkas_path) ?>" target="_blank" class="btn btn-sm btn-info-100 text-info-600">Lihat</a>
                                                            <button class="btn btn-sm btn-success-100 text-success-600 btn-edit-dokumen-alumni" data-bs-toggle="modal" data-bs-target="#modalEditDokumenAlumni" data-action="<?php echo url('alumni/dokumenUpdate/' . $d->id_dokumen_alumni) ?>" data-jenis="<?php echo $d->id_jenis_dokumen ?>" data-nomor="<?php echo htmlspecialchars($d->nomor_dokumen, ENT_QUOTES, 'UTF-8') ?>" data-tanggal="<?php echo $d->tanggal_dokumen ?>" data-keterangan="<?php echo htmlspecialchars($d->keterangan, ENT_QUOTES, 'UTF-8') ?>">Edit</button>
                                                        </div>
                                                    <?php else: ?>
                                                        <button class="btn btn-sm btn-success-100 text-success-600 btn-edit-dokumen-alumni" data-bs-toggle="modal" data-bs-target="#modalEditDokumenAlumni" data-action="<?php echo url('alumni/dokumenUpdate/' . $d->id_dokumen_alumni) ?>" data-jenis="<?php echo $d->id_jenis_dokumen ?>" data-nomor="<?php echo htmlspecialchars($d->nomor_dokumen, ENT_QUOTES, 'UTF-8') ?>" data-tanggal="<?php echo $d->tanggal_dokumen ?>" data-keterangan="<?php echo htmlspecialchars($d->keterangan, ENT_QUOTES, 'UTF-8') ?>">Edit</button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="tab-pane fade" id="pills-rekam-didik">
                            <div class="d-flex justify-content-between align-items-center mb-16 flex-wrap gap-2">
                                <h6 class="text-lg mb-0 fw-semibold text-primary-light">Riwayat Pembelajaran Siswa</h6>
                            </div>
                            <div class="table-responsive">
                                <table class="table bordered-table w-100" id="rekamDidikTable" style="width: 100% !important;">
                                    <thead>
                                        <tr>
                                            <th class="text-center" width="50">No</th>
                                            <th>Nama Lembaga</th>
                                            <th>Tahun Pelajaran</th>
                                            <th>Rombel</th>
                                            <th class="text-center" width="120">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($riwayat_pembelajaran)): ?>
                                            <?php $no = 1; foreach ($riwayat_pembelajaran as $rp): ?>
                                                <?php
                                                    $rombel_text = trim((!empty($rp->nama_tingkat) ? $rp->nama_tingkat . ' - ' : '') . ($rp->nama_rombel ?: '-'));
                                                    $tp_text = trim(($rp->tahun_pelajaran ?: '-') . ' ' . ($rp->semester ?: ''));
                                                    $lembaga_text = $rp->nama_lembaga ?: ($rp->nama_lembaga_singkat ?: '-');
                                                ?>
                                                <tr>
                                                    <td class="text-center"><?php echo $no++ ?></td>
                                                    <td class="fw-semibold text-primary-light"><?php echo html_escape($lembaga_text) ?></td>
                                                    <td><span class="badge bg-primary-50 text-primary-700 px-10 py-6 radius-4 fw-medium"><?php echo html_escape($tp_text) ?></span></td>
                                                    <td><?php echo html_escape($rombel_text) ?></td>
                                                    <td class="text-center">
                                                        <button type="button" class="btn btn-sm btn-primary-600 text-white radius-8 px-14 py-6 d-inline-flex align-items-center gap-1 btn-detail-rekam-didik" 
                                                                data-id-alumni="<?php echo $row->id_alumni ?>" 
                                                                data-id-pembelajaran="<?php echo $rp->id_pembelajaran ?>"
                                                                data-lembaga="<?php echo htmlspecialchars($lembaga_text, ENT_QUOTES, 'UTF-8') ?>"
                                                                data-tp="<?php echo htmlspecialchars($tp_text, ENT_QUOTES, 'UTF-8') ?>"
                                                                data-rombel="<?php echo htmlspecialchars($rombel_text, ENT_QUOTES, 'UTF-8') ?>"
                                                                data-wali="<?php echo htmlspecialchars($rp->wali_kelas ?: '-', ENT_QUOTES, 'UTF-8') ?>">
                                                            <iconify-icon icon="solar:eye-bold-duotone"></iconify-icon> Detail
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center py-24 text-secondary-light">
                                                    <iconify-icon icon="solar:notes-minimalistic-linear" class="text-3xl text-secondary-light mb-8 d-block mx-auto"></iconify-icon>
                                                    Belum ada riwayat pembelajaran / rekam didik untuk alumni ini.
                                                </td>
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
    </div>
</div>

<?php include viewPath('alumni/partials/dokumen_modals'); ?>

<!-- Modal Detail Rekam Didik Pembelajaran -->
<div class="modal fade" id="modalDetailRekamDidik" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content radius-16 bg-base">
            <div class="modal-header py-16 px-24 bg-primary-50 border-bottom">
                <div>
                    <h1 class="modal-title fs-5 fw-bold text-primary-700 d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:diploma-verified-bold-duotone" class="text-2xl"></iconify-icon>
                        Rangkuman Pembelajaran Siswa
                    </h1>
                    <div class="d-flex flex-wrap gap-2 mt-8">
                        <span class="badge bg-primary-100 text-primary-800 px-10 py-4 radius-4 text-xs" id="rdLembagaBadge">-</span>
                        <span class="badge bg-info-100 text-info-800 px-10 py-4 radius-4 text-xs" id="rdTpBadge">-</span>
                        <span class="badge bg-neutral-200 text-neutral-800 px-10 py-4 radius-4 text-xs" id="rdRombelBadge">-</span>
                        <span class="badge bg-success-100 text-success-800 px-10 py-4 radius-4 text-xs" id="rdWaliBadge">-</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-24">
                <!-- Loading State -->
                <div id="rdLoadingState" class="text-center py-40">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="text-secondary-light mt-12 mb-0">Memuat data rekam didik...</p>
                </div>

                <!-- Content Container -->
                <div id="rdContentState" class="d-none">
                    <!-- A. Presensi Siswa -->
                    <div class="mb-28">
                        <div class="d-flex align-items-center justify-content-between mb-12 flex-wrap gap-2">
                            <h6 class="text-md fw-bold mb-0 text-primary-light d-flex align-items-center gap-2">
                                <iconify-icon icon="solar:calendar-check-bold-duotone" class="text-xl text-primary-600"></iconify-icon>
                                A. Kehadiran / Presensi Siswa
                            </h6>
                            <span class="badge bg-success-100 text-success-800 px-12 py-6 radius-8 fw-semibold" id="rdPersentaseHadir">Persentase Hadir: 100%</span>
                        </div>
                        <div class="row g-3">
                            <div class="col-6 col-md-3">
                                <div class="p-16 radius-10 border border-success-main bg-success-50 text-center">
                                    <span class="text-xs fw-semibold text-success-800 d-block mb-4">Hadir</span>
                                    <h4 class="mb-0 fw-bold text-success-700" id="rdCountHadir">0</h4>
                                    <span class="text-xs text-secondary-light">Pertemuan / Hari</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-16 radius-10 border border-info-main bg-info-50 text-center">
                                    <span class="text-xs fw-semibold text-info-800 d-block mb-4">Izin</span>
                                    <h4 class="mb-0 fw-bold text-info-700" id="rdCountIzin">0</h4>
                                    <span class="text-xs text-secondary-light">Hari</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-16 radius-10 border border-warning-main bg-warning-50 text-center">
                                    <span class="text-xs fw-semibold text-warning-800 d-block mb-4">Sakit</span>
                                    <h4 class="mb-0 fw-bold text-warning-700" id="rdCountSakit">0</h4>
                                    <span class="text-xs text-secondary-light">Hari</span>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="p-16 radius-10 border border-danger-main bg-danger-50 text-center">
                                    <span class="text-xs fw-semibold text-danger-800 d-block mb-4">Tanpa Keterangan</span>
                                    <h4 class="mb-0 fw-bold text-danger-700" id="rdCountAlpa">0</h4>
                                    <span class="text-xs text-secondary-light">Hari</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- B. Nilai Pembelajaran -->
                    <div class="mb-28">
                        <h6 class="text-md fw-bold mb-12 text-primary-light d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:chart-square-bold-duotone" class="text-xl text-primary-600"></iconify-icon>
                            B. Nilai Pengetahuan & Rapor
                        </h6>
                        <div class="table-responsive border radius-8">
                            <table class="table bordered-table mb-0" id="rdNilaiTable">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" width="50">No</th>
                                        <th>Mata Pelajaran</th>
                                        <th>Guru Pengampu</th>
                                        <th class="text-center" width="90">Harian</th>
                                        <th class="text-center" width="90">PSTS</th>
                                        <th class="text-center" width="90">PSAS</th>
                                        <th class="text-center" width="90">Rapor</th>
                                    </tr>
                                </thead>
                                <tbody id="rdNilaiTbody">
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- C. Catatan Pelanggaran Kedisiplinan -->
                    <div>
                        <h6 class="text-md fw-bold mb-12 text-primary-light d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:danger-triangle-bold-duotone" class="text-xl text-danger-600"></iconify-icon>
                            C. Catatan Pelanggaran & Kedisiplinan
                        </h6>
                        <div id="rdPelanggaranEmpty" class="alert alert-success bg-success-50 border-success-100 text-success-800 radius-8 py-14 px-16 d-flex align-items-center gap-2 mb-0">
                            <iconify-icon icon="solar:check-circle-bold" class="text-xl flex-shrink-0"></iconify-icon>
                            <span>Tidak ada catatan pelanggaran kedisiplinan pada riwayat siswa ini.</span>
                        </div>
                        <div id="rdPelanggaranTableWrapper" class="table-responsive border radius-8 d-none">
                            <table class="table bordered-table mb-0" id="rdPelanggaranTable">
                                <thead class="table-light">
                                    <tr>
                                        <th class="text-center" width="50">No</th>
                                        <th width="110">Tanggal</th>
                                        <th>Jenis Pelanggaran</th>
                                        <th class="text-center" width="80">Poin</th>
                                        <th>Catatan / Keterangan</th>
                                        <th>Tindak Lanjut</th>
                                        <th>Pelapor</th>
                                    </tr>
                                </thead>
                                <tbody id="rdPelanggaranTbody">
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer py-14 px-24">
                <button type="button" class="btn btn-secondary-light radius-8" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<?php if (empty($row->id_siswa_kembali)): ?>
    <div class="modal fade" id="modalKembalikanAlumni" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content radius-16 bg-base">
                <div class="modal-header py-16 px-24">
                    <h1 class="modal-title fs-5">Kembalikan Alumni Menjadi Siswa</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="<?php echo url('alumni/kembalikan/' . $row->id_alumni) ?>" method="post">
                    <div class="modal-body p-24">
                        <div class="alert alert-warning bg-warning-100 text-warning-700 border-warning-100 radius-8">
                            Data alumni tetap disimpan sebagai histori mutasi/lulus. Sistem akan membuat data siswa aktif baru dari profil alumni ini.
                        </div>
                        <div class="row gy-3">
                            <div class="col-md-6">
                                <label class="form-label">Tanggal Masuk Kembali</label>
                                <input type="date" class="form-control radius-8" name="tanggal_kembali" value="<?php echo date('Y-m-d') ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status Pendaftaran</label>
                                <select class="form-control form-select radius-8" name="status_pendaftaran" required>
                                    <option value="Kembali">Kembali</option>
                                    <option value="Mutasi Masuk">Mutasi Masuk</option>
                                    <option value="Siswa baru">Siswa baru</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">NIPD Baru</label>
                                <input type="text" class="form-control radius-8" name="nipd" value="<?php echo html_escape($row->nipd) ?>" placeholder="Isi NIPD baru jika berubah">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer px-24 py-16">
                        <button type="button" class="btn btn-secondary-light" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success-600" onclick="return confirm('Kembalikan alumni ini menjadi siswa aktif?')">Kembalikan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include viewPath('includes/footer'); ?>
<script>
    $('.arrow-carousel').slick({
        infinite: true,
        slidesToShow: 1,
        slidesToScroll: 1,
        arrows: true,
        dots: false,
        prevArrow: '<button type="button" class="slick-prev"><iconify-icon icon="ic:outline-keyboard-arrow-left" class="menu-icon"></iconify-icon></button>',
        nextArrow: '<button type="button" class="slick-next"><iconify-icon icon="ic:outline-keyboard-arrow-right" class="menu-icon"></iconify-icon></button>'
    });
    new DataTable('#dokumenTable');
    if ($('#rekamDidikTable').length) {
        new DataTable('#rekamDidikTable');
    }
    $('.btn-edit-dokumen-alumni').on('click', function() {
        $('#formEditDokumenAlumni').attr('action', $(this).data('action'));
        $('#edit_id_jenis_dokumen_alumni').val($(this).data('jenis'));
        $('#edit_nomor_dokumen_alumni').val($(this).data('nomor'));
        $('#edit_tanggal_dokumen_alumni').val($(this).data('tanggal'));
        $('#edit_keterangan_dokumen_alumni').val($(this).data('keterangan'));
    });
    $('.btn-tambah-jenis-dokumen-alumni').on('click', function() {
        const wrapper = $(this).closest('.row');
        const input = wrapper.find('.input-jenis-dokumen-baru');
        const nama = input.val().trim();
        if (!nama) return alert('Nama jenis dokumen wajib diisi');
        $.post('<?php echo url('alumni/jenisDokumenSimpan') ?>', {
            nama_jenis_dokumen: nama
        }, function(response) {
            if (!response.status) return alert(response.message);
            $('.select-jenis-dokumen-alumni').each(function() {
                if ($(this).find('option[value="' + response.id + '"]').length === 0) $(this).append(new Option(response.nama, response.id));
            });
            wrapper.find('.select-jenis-dokumen-alumni').val(response.id);
            input.val('');
        }, 'json');
    });

    // Detail Rekam Didik Modal Handler
    $('.btn-detail-rekam-didik').on('click', function() {
        var idAlumni = $(this).data('id-alumni');
        var idPembelajaran = $(this).data('id-pembelajaran');
        var lembaga = $(this).data('lembaga') || '-';
        var tp = $(this).data('tp') || '-';
        var rombel = $(this).data('rombel') || '-';
        var wali = $(this).data('wali') || '-';

        $('#rdLembagaBadge').text(lembaga);
        $('#rdTpBadge').text(tp);
        $('#rdRombelBadge').text(rombel);
        $('#rdWaliBadge').text('Wali Kelas: ' + wali);

        $('#rdLoadingState').removeClass('d-none');
        $('#rdContentState').addClass('d-none');
        $('#modalDetailRekamDidik').modal('show');

        $.getJSON('<?php echo url('alumni/rekam_didik_detail_ajax') ?>/' + idAlumni + '/' + idPembelajaran, function(res) {
            $('#rdLoadingState').addClass('d-none');
            $('#rdContentState').removeClass('d-none');

            if (!res || !res.status) {
                alert(res && res.message ? res.message : 'Gagal memuat data rekam didik.');
                return;
            }

            var d = res.data;

            // 1. Presensi
            if (d.presensi) {
                $('#rdCountHadir').text(d.presensi.hadir || 0);
                $('#rdCountIzin').text(d.presensi.izin || 0);
                $('#rdCountSakit').text(d.presensi.sakit || 0);
                $('#rdCountAlpa').text(d.presensi.alpa || 0);
                $('#rdPersentaseHadir').text('Persentase Hadir: ' + (d.presensi.persentase || '100%'));
            }

            // 2. Nilai Pengetahuan & Rapor
            var $nilaiTbody = $('#rdNilaiTbody');
            $nilaiTbody.empty();
            if (d.nilai && d.nilai.length > 0) {
                $.each(d.nilai, function(idx, n) {
                    var tr = $('<tr></tr>');
                    tr.append('<td class="text-center">' + (idx + 1) + '</td>');
                    tr.append('<td class="fw-medium text-primary-light">' + $('<div>').text(n.nama_mapel).html() + '</td>');
                    tr.append('<td class="text-secondary-light text-sm">' + $('<div>').text(n.guru_pengampu).html() + '</td>');
                    tr.append('<td class="text-center">' + $('<div>').text(n.nilai_harian).html() + '</td>');
                    tr.append('<td class="text-center">' + $('<div>').text(n.nilai_psts).html() + '</td>');
                    tr.append('<td class="text-center">' + $('<div>').text(n.nilai_psas).html() + '</td>');
                    tr.append('<td class="text-center fw-bold text-primary-700">' + $('<div>').text(n.nilai_rapor).html() + '</td>');
                    $nilaiTbody.append(tr);
                });
            } else {
                $nilaiTbody.append('<tr><td colspan="7" class="text-center py-16 text-secondary-light">Belum ada data nilai pada pembelajaran ini.</td></tr>');
            }

            // 3. Catatan Pelanggaran Kedisiplinan
            var $pelanggaranTbody = $('#rdPelanggaranTbody');
            $pelanggaranTbody.empty();
            if (d.pelanggaran && d.pelanggaran.length > 0) {
                $('#rdPelanggaranEmpty').addClass('d-none');
                $('#rdPelanggaranTableWrapper').removeClass('d-none');
                $.each(d.pelanggaran, function(idx, p) {
                    var tr = $('<tr></tr>');
                    tr.append('<td class="text-center">' + (idx + 1) + '</td>');
                    tr.append('<td>' + $('<div>').text(p.tanggal).html() + '</td>');
                    tr.append('<td class="fw-medium text-danger-700">' + $('<div>').text(p.nama_pelanggaran).html() + '</td>');
                    tr.append('<td class="text-center"><span class="badge bg-danger-100 text-danger-800">' + $('<div>').text(p.bobot_poin).html() + '</span></td>');
                    tr.append('<td>' + $('<div>').text(p.catatan).html() + '</td>');
                    tr.append('<td>' + $('<div>').text(p.tindak_lanjut).html() + '</td>');
                    tr.append('<td class="text-sm text-secondary-light">' + $('<div>').text(p.pelapor).html() + '</td>');
                    $pelanggaranTbody.append(tr);
                });
            } else {
                $('#rdPelanggaranTableWrapper').addClass('d-none');
                $('#rdPelanggaranEmpty').removeClass('d-none');
            }
        }).fail(function() {
            $('#rdLoadingState').addClass('d-none');
            $('#rdContentState').removeClass('d-none');
            alert('Terjadi kesalahan saat memuat data rekam didik dari server.');
        });
    });
</script>
