<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<?php
function alumni_val($row, $field, $default = '')
{
    return $row && isset($row->$field) ? htmlspecialchars($row->$field, ENT_QUOTES, 'UTF-8') : $default;
}
?>

<div class="dashboard-main-body">
    <div class="row gy-4 mb-24">
        <div class="col-lg-12">
            <div class="card basic-data-table">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3 bg-info-900 text-white">
                    <h6 class="text-light mb-0">Edit Data Alumni: <?php echo html_escape($row->nama_siswa); ?></h6>
                    <div class="d-flex align-items-center gap-2">
                        <a href="<?php echo url('alumni/detail/' . $row->id_alumni) ?>" class="btn btn-sm btn-light text-dark radius-8 px-16 py-8 d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:arrow-left-linear" class="text-lg"></iconify-icon> Kembali ke Detail
                        </a>
                    </div>
                </div>
                <div class="card-body p-24">
                    <form action="<?php echo url('alumni/update/' . $row->id_alumni) ?>" method="post">
                        
                        <!-- 1. DATA KELULUSAN / STATUS ALUMNI -->
                        <div class="border radius-8 p-20 mb-24 bg-neutral-50">
                            <h6 class="text-md fw-bold mb-16 text-primary-600 border-bottom pb-8">
                                <iconify-icon icon="solar:diploma-linear" class="text-lg me-1"></iconify-icon> Data Kelulusan &amp; Status Alumni
                            </h6>
                            <div class="row">
                                <div class="col-md-4 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Status Alumni / Status Keluar <span class="text-danger">*</span></label>
                                    <select class="form-control radius-8 form-select" name="status_alumni" required>
                                        <?php 
                                        $statuses = ['Lulus', 'Mutasi', 'Mengundurkan Diri', 'Dikeluarkan', 'Meninggal Dunia', 'Pindah'];
                                        $current_status = alumni_val($row, 'status_alumni', alumni_val($row, 'status_keaktifan', 'Lulus'));
                                        foreach ($statuses as $st): ?>
                                            <option value="<?php echo $st ?>" <?php echo (strcasecmp($current_status, $st) === 0) ? 'selected' : '' ?>><?php echo $st ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Tanggal Keluar / Tanggal Lulus <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control radius-8" name="tanggal_alumni" required value="<?php echo alumni_val($row, 'tanggal_alumni', date('Y-m-d')) ?>">
                                </div>
                                <div class="col-md-4 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Status Validasi</label>
                                    <select class="form-control radius-8 form-select" name="status_validasi">
                                        <option value="Valid" <?php echo alumni_val($row, 'status_validasi') === 'Valid' ? 'selected' : '' ?>>Valid (Tervalidasi)</option>
                                        <option value="Moderasi" <?php echo alumni_val($row, 'status_validasi') === 'Moderasi' || empty($row->status_validasi) ? 'selected' : '' ?>>Moderasi (Menunggu Validasi)</option>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Rombel Terakhir</label>
                                    <select class="form-control radius-8 form-select select2" name="rombel_terakhir">
                                        <option value="">-- Pilih / Ketik Rombel Terakhir --</option>
                                        <?php 
                                        $current_rombel = alumni_val($row, 'rombel_terakhir', alumni_val($row, 'rombel'));
                                        $found_rombel = false;
                                        if (!empty($rombel_options)):
                                            foreach ($rombel_options as $ro): 
                                                $sel = (strcasecmp($current_rombel, $ro) === 0);
                                                if ($sel) $found_rombel = true;
                                        ?>
                                            <option value="<?php echo html_escape($ro) ?>" <?php echo $sel ? 'selected' : '' ?>><?php echo html_escape($ro) ?></option>
                                        <?php endforeach; endif; ?>
                                        <?php if (!empty($current_rombel) && !$found_rombel): ?>
                                            <option value="<?php echo html_escape($current_rombel) ?>" selected><?php echo html_escape($current_rombel) ?></option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="col-md-6 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Sekolah Terakhir / Lembaga</label>
                                    <input type="text" class="form-control radius-8" name="sekolah_terakhir" value="<?php echo alumni_val($row, 'sekolah_terakhir', alumni_val($row, 'sekolah_asal')) ?>" placeholder="Contoh: SMP Mahad Darul Choir">
                                </div>
                                <div class="col-md-6 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">No Ijazah / SKL</label>
                                    <input type="text" class="form-control radius-8" name="no_ijazah" value="<?php echo alumni_val($row, 'no_ijazah') ?>" placeholder="Nomor Ijazah atau Surat Keterangan Lulus">
                                </div>
                                <div class="col-md-6 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Catatan / Keterangan Validasi</label>
                                    <input type="text" class="form-control radius-8" name="keterangan_validasi" value="<?php echo alumni_val($row, 'keterangan_validasi') ?>" placeholder="Keterangan tambahan mutasi/kelulusan">
                                </div>
                            </div>
                        </div>

                        <!-- 2. IDENTITAS UTAMA ALUMNI -->
                        <div class="border radius-8 p-20 mb-24">
                            <h6 class="text-md fw-bold mb-16 text-primary-600 border-bottom pb-8">
                                <iconify-icon icon="solar:user-bold" class="text-lg me-1"></iconify-icon> Identitas Utama Siswa/Alumni
                            </h6>
                            <div class="row">
                                <div class="col-md-4 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Nama Lengkap <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control radius-8" name="nama_siswa" required value="<?php echo alumni_val($row, 'nama_siswa') ?>">
                                </div>
                                <div class="col-md-4 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">NISN</label>
                                    <input type="text" class="form-control radius-8" name="nisn" value="<?php echo alumni_val($row, 'nisn') ?>">
                                </div>
                                <div class="col-md-4 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">NIPD</label>
                                    <input type="text" class="form-control radius-8" name="nipd" value="<?php echo alumni_val($row, 'nipd') ?>">
                                </div>
                                <div class="col-md-4 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">NIK</label>
                                    <input type="text" class="form-control radius-8" name="nik" value="<?php echo alumni_val($row, 'nik') ?>">
                                </div>
                                <div class="col-md-4 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">No. Kartu Keluarga (KK)</label>
                                    <input type="text" class="form-control radius-8" name="no_kk" value="<?php echo alumni_val($row, 'no_kk') ?>">
                                </div>
                                <div class="col-md-4 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Jenis Kelamin</label>
                                    <select class="form-control radius-8 form-select" name="jenis_kelamin">
                                        <option value="Laki-laki" <?php echo alumni_val($row, 'jenis_kelamin') === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                                        <option value="Perempuan" <?php echo alumni_val($row, 'jenis_kelamin') === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Tempat Lahir</label>
                                    <input type="text" class="form-control radius-8" name="tempat_lahir" value="<?php echo alumni_val($row, 'tempat_lahir') ?>">
                                </div>
                                <div class="col-md-4 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Tanggal Lahir</label>
                                    <input type="date" class="form-control radius-8" name="tanggal_lahir" value="<?php echo alumni_val($row, 'tanggal_lahir') ?>">
                                </div>
                                <div class="col-md-4 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Agama</label>
                                    <select class="form-control radius-8 form-select" name="agama">
                                        <?php foreach (['Islam', 'Katolik', 'Protestan', 'Hindu', 'Budha', 'Konghuchu', 'Kepercayaan'] as $ag): ?>
                                            <option value="<?php echo $ag ?>" <?php echo alumni_val($row, 'agama') === $ag ? 'selected' : '' ?>><?php echo $ag ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Telepon / WhatsApp</label>
                                    <input type="text" class="form-control radius-8" name="telepon" value="<?php echo alumni_val($row, 'telepon') ?>">
                                </div>
                                <div class="col-md-4 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Email</label>
                                    <input type="email" class="form-control radius-8" name="email" value="<?php echo alumni_val($row, 'email') ?>">
                                </div>
                                <div class="col-md-4 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Sekolah Asal</label>
                                    <input type="text" class="form-control radius-8" name="sekolah_asal" value="<?php echo alumni_val($row, 'sekolah_asal') ?>">
                                </div>
                            </div>
                        </div>

                        <!-- 3. DATA ALAMAT & TEMPAT TINGGAL -->
                        <div class="border radius-8 p-20 mb-24">
                            <h6 class="text-md fw-bold mb-16 text-primary-600 border-bottom pb-8">
                                <iconify-icon icon="solar:map-point-linear" class="text-lg me-1"></iconify-icon> Data Alamat
                            </h6>
                            <div class="row">
                                <div class="col-md-8 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Alamat Lengkap</label>
                                    <input type="text" class="form-control radius-8" name="alamat" value="<?php echo alumni_val($row, 'alamat') ?>" placeholder="Nama jalan, gang, nomor rumah...">
                                </div>
                                <div class="col-md-2 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">RT</label>
                                    <input type="text" class="form-control radius-8" name="rt" value="<?php echo alumni_val($row, 'rt') ?>">
                                </div>
                                <div class="col-md-2 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">RW</label>
                                    <input type="text" class="form-control radius-8" name="rw" value="<?php echo alumni_val($row, 'rw') ?>">
                                </div>
                                <div class="col-md-3 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Desa / Kelurahan</label>
                                    <input type="text" class="form-control radius-8" name="id_kelurahan" value="<?php echo alumni_val($row, 'id_kelurahan') ?>">
                                </div>
                                <div class="col-md-3 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Kecamatan</label>
                                    <input type="text" class="form-control radius-8" name="id_kecamatan" value="<?php echo alumni_val($row, 'id_kecamatan') ?>">
                                </div>
                                <div class="col-md-3 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Kabupaten / Kota</label>
                                    <input type="text" class="form-control radius-8" name="id_kabupaten" value="<?php echo alumni_val($row, 'id_kabupaten') ?>">
                                </div>
                                <div class="col-md-3 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Provinsi</label>
                                    <input type="text" class="form-control radius-8" name="id_provinsi" value="<?php echo alumni_val($row, 'id_provinsi') ?>">
                                </div>
                            </div>
                        </div>

                        <!-- 4. DATA ORANG TUA / WALI -->
                        <div class="border radius-8 p-20 mb-24">
                            <h6 class="text-md fw-bold mb-16 text-primary-600 border-bottom pb-8">
                                <iconify-icon icon="solar:users-group-two-rounded-linear" class="text-lg me-1"></iconify-icon> Data Orang Tua &amp; Wali
                            </h6>
                            <div class="row">
                                <!-- Data Ayah -->
                                <div class="col-md-6 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Nama Ayah</label>
                                    <input type="text" class="form-control radius-8" name="nama_ayah" value="<?php echo alumni_val($row, 'nama_ayah') ?>">
                                </div>
                                <div class="col-md-6 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Pekerjaan Ayah</label>
                                    <input type="text" class="form-control radius-8" name="pekerjaan_ayah" value="<?php echo alumni_val($row, 'pekerjaan_ayah') ?>">
                                </div>
                                <div class="col-md-6 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Nama Ibu</label>
                                    <input type="text" class="form-control radius-8" name="nama_ibu" value="<?php echo alumni_val($row, 'nama_ibu') ?>">
                                </div>
                                <div class="col-md-6 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Pekerjaan Ibu</label>
                                    <input type="text" class="form-control radius-8" name="pekerjaan_ibu" value="<?php echo alumni_val($row, 'pekerjaan_ibu') ?>">
                                </div>
                                <div class="col-md-6 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Nama Wali (Jika Ada)</label>
                                    <input type="text" class="form-control radius-8" name="nama_wali" value="<?php echo alumni_val($row, 'nama_wali') ?>">
                                </div>
                                <div class="col-md-6 mb-16">
                                    <label class="form-label fw-semibold text-sm mb-6">Pekerjaan Wali</label>
                                    <input type="text" class="form-control radius-8" name="pekerjaan_wali" value="<?php echo alumni_val($row, 'pekerjaan_wali') ?>">
                                </div>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-end gap-3 pt-12 border-top">
                            <a href="<?php echo url('alumni/detail/' . $row->id_alumni) ?>" class="btn btn-outline-secondary radius-8 px-24 py-11">Batal</a>
                            <button type="submit" class="btn btn-primary-600 radius-8 px-32 py-11 d-flex align-items-center gap-2">
                                <iconify-icon icon="lucide:save" class="text-xl"></iconify-icon> Simpan Perubahan Alumni
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>
