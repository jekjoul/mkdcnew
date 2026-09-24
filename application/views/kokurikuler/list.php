<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <div class="card">
        <div class="card-header bg-warning-900 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h6 class="mb-0 text-light d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:medal-ribbons-star-bold" class="text-xl"></iconify-icon>
                    Manajemen Kegiatan Kokurikuler
                </h6>
                <small class="text-white-50">Penguatan Pembelajaran / Projek Profil / P5 berbasis Rombel Siswa</small>
            </div>
            <?php if ($is_admin): ?>
                <a href="<?php echo url('kokurikuler/tambah') ?>" class="btn btn-sm btn-primary text-light radius-8 px-12 py-8 d-flex align-items-center gap-2">
                    <iconify-icon icon="lucide:plus" class="text-lg"></iconify-icon> Tambah Kokurikuler Baru
                </a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <div class="alert bg-primary-50 border border-primary-200 radius-12 p-16 d-flex align-items-start gap-12 mb-20">
                <iconify-icon icon="solar:info-circle-bold" class="text-xl text-primary-600 flex-shrink-0 mt-1"></iconify-icon>
                <div class="text-xs text-primary-900">
                    <strong>Informasi Kokurikuler:</strong> Seluruh siswa aktif yang masuk rombel (atau rombel sasaran) secara otomatis terdaftar sebagai anggota kegiatan kokurikuler. Pembimbing dan Penanggung Jawab dapat langsung melakukan evaluasi dan input nilai predikat beserta catatan pencapaian pada menu aksi <strong>Input Nilai</strong>.
                </div>
            </div>

            <div class="table-responsive">
                <table class="table bordered-table align-middle" id="dataTable">
                    <thead>
                        <tr>
                            <th width="50">Logo</th>
                            <th>Tahun Ajaran</th>
                            <th>Nama Kegiatan Kokurikuler</th>
                            <th>Penanggung Jawab</th>
                            <th>Pembimbing (PTK)</th>
                            <th>Target Rombel</th>
                            <th class="text-center">Jml Siswa</th>
                            <th class="text-center" width="220">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($kokurikuler as $row): ?>
                            <tr>
                                <td class="text-center">
                                    <?php if(!empty($row->logo) && file_exists('./uploads/kokurikuler/'.$row->logo)): ?>
                                        <img src="<?php echo url('uploads/kokurikuler/'.$row->logo) ?>" alt="Logo" class="rounded-circle" style="width: 45px; height: 45px; object-fit: cover;">
                                    <?php else: ?>
                                        <div class="rounded-circle bg-primary-50 text-primary-600 d-flex align-items-center justify-content-center fw-bold border border-primary-200" style="width: 45px; height: 45px;">
                                            <?php echo strtoupper(substr($row->nama_kokurikuler, 0, 2)) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo html_escape($row->tahun_pelajaran ? ($row->tahun_pelajaran . ' (' . $row->semester . ')') : 'Semua TA') ?></td>
                                <td>
                                    <span class="fw-bold text-primary-900 d-block"><?php echo html_escape($row->nama_kokurikuler) ?></span>
                                    <?php if(!empty($row->keterangan)): ?>
                                        <small class="text-muted text-xs d-block mt-1"><?php echo html_escape(character_limiter($row->keterangan, 60)) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-neutral-100 text-neutral-800 border border-neutral-300 font-semibold text-xs">
                                        <iconify-icon icon="solar:user-bold" class="align-middle me-1"></iconify-icon>
                                        <?php echo html_escape($row->nama_penanggung_jawab ?: 'Belum diatur') ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="text-secondary-light fw-medium text-xs">
                                        <?php 
                                        $pembimbing_names = [];
                                        if (!empty($row->id_ptk_pembimbing)) {
                                            $decoded = json_decode($row->id_ptk_pembimbing, true);
                                            if (is_array($decoded) && !empty($decoded)) {
                                                $this->db->where_in('id_ptk', array_map('intval', $decoded));
                                                $res = $this->db->get('ptk')->result();
                                                foreach ($res as $ptk) {
                                                    $pembimbing_names[] = $ptk->nama_ptk;
                                                }
                                            } else {
                                                $ptk = $this->db->get_where('ptk', ['id_ptk' => (int) $row->id_ptk_pembimbing])->row();
                                                if ($ptk) {
                                                    $pembimbing_names[] = $ptk->nama_ptk;
                                                }
                                            }
                                        }
                                        echo !empty($pembimbing_names) ? html_escape(implode(', ', $pembimbing_names)) : 'Belum ditentukan';
                                        ?>
                                    </span>
                                </td>
                                <td>
                                    <?php 
                                    $target_rombels = [];
                                    if (!empty($row->target_rombel)) {
                                        $decoded = json_decode($row->target_rombel, true);
                                        if (is_array($decoded) && !empty($decoded)) {
                                            $target_rombels = $decoded;
                                        }
                                    }
                                    if (empty($target_rombels)): 
                                    ?>
                                        <span class="badge bg-success-50 text-success-700 border border-success-200 text-xs">Semua Rombel Aktif</span>
                                    <?php else: ?>
                                        <span class="badge bg-info-50 text-info-700 border border-info-200 text-xs" title="<?php echo html_escape(implode(', ', $target_rombels)) ?>">
                                            <?php echo count($target_rombels) ?> Rombel Terpilih
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-primary-100 text-primary-800 radius-6 px-10 py-6 text-xs fw-bold">
                                        <?php echo (int)$row->total_siswa ?> Siswa
                                    </span>
                                </td>
                                <td class="text-center">
                                    <div class="d-flex align-items-center gap-2 justify-content-center">
                                        <a href="<?php echo url('kokurikuler/daftar_siswa/' . $row->id_kokurikuler) ?>" class="btn btn-sm btn-outline-info d-inline-flex align-items-center gap-1 radius-8 px-10 py-6 text-xs fw-bold" title="Lihat &amp; Sinkron Anggota Siswa">
                                            <iconify-icon icon="solar:users-group-two-rounded-bold"></iconify-icon> Anggota
                                        </a>
                                        <a href="<?php echo url('kokurikuler/detail/' . $row->id_kokurikuler) ?>" class="btn btn-sm btn-success-600 text-white d-inline-flex align-items-center gap-1 radius-8 px-10 py-6 text-xs fw-bold" title="Input Nilai &amp; Catatan">
                                            <iconify-icon icon="solar:clipboard-check-bold"></iconify-icon> Input Nilai
                                        </a>
                                        <?php if ($is_admin): ?>
                                            <a href="<?php echo url('kokurikuler/edit/' . $row->id_kokurikuler) ?>" class="w-32-px h-32-px bg-success-focus text-success-main rounded-circle d-inline-flex align-items-center justify-content-center" title="Edit">
                                                <iconify-icon icon="lucide:edit"></iconify-icon>
                                            </a>
                                            <a href="<?php echo url('kokurikuler/hapus/' . $row->id_kokurikuler) ?>" class="w-32-px h-32-px bg-danger-focus text-danger-main rounded-circle d-inline-flex align-items-center justify-content-center" onclick="return confirm('Apakah Anda yakin ingin menghapus kegiatan kokurikuler ini? Data nilai siswa yang terkait akan ikut terhapus.')" title="Hapus">
                                                <iconify-icon icon="lucide:trash-2"></iconify-icon>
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

<?php include viewPath('includes/footer'); ?>
<script>
    let table = new DataTable('#dataTable');
</script>
