<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <!-- Breadcrumb & Page Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-4 text-dark">Master Capaian Pembelajaran (CP)</h6>
            <p class="text-sm text-secondary-light mb-0">
                Data resmi Capaian Pembelajaran Kurikulum Merdeka per Fase & Tingkat mengacu pada <strong>Keputusan Kepala BSKAP No. 046/H/KR/2025</strong>.
            </p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <button type="button" class="btn btn-outline-primary radius-8 px-16 py-10 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalFaseTingkat">
                <iconify-icon icon="solar:tuning-square-2-bold" class="text-xl"></iconify-icon>
                <span>Pemetaan Fase & Tingkat</span>
            </button>
            <button type="button" class="btn btn-primary-600 radius-8 px-16 py-10 d-flex align-items-center gap-2" onclick="openTambahModal()">
                <iconify-icon icon="solar:add-circle-linear" class="text-xl"></iconify-icon>
                <span>Tambah Butir CP</span>
            </button>
        </div>
    </div>

    <!-- Summary Badges & Filter Row -->
    <div class="card mb-24 border">
        <div class="card-body p-20">
            <form method="GET" action="<?php echo url('master/capaianPembelajaran'); ?>" class="row gy-3 align-items-end">
                <div class="col-md-4 col-sm-6">
                    <label class="form-label fw-semibold text-xs text-secondary-light mb-6">Filter Berdasarkan Fase:</label>
                    <select name="fase" class="form-select form-select-sm radius-8" onchange="this.form.submit()">
                        <option value="">-- Semua Fase (Fondasi s.d. F) --</option>
                        <?php foreach ($fase_list as $f): ?>
                            <option value="<?php echo $f->kode_fase; ?>" <?php echo (!empty($filter['kode_fase']) && $filter['kode_fase'] === $f->kode_fase) ? 'selected' : ''; ?>>
                                <?php echo html_escape($f->nama_fase . ' (' . $f->jenjang . ')'); ?>
                                <?php if (!empty($f->daftar_tingkat)): ?> [Kelas <?php echo $f->daftar_tingkat; ?>]<?php endif; ?>
                            </option>
                        <?php endParse: endforeach; ?>
                    </select>
                </div>
                <div class="col-md-5 col-sm-6">
                    <label class="form-label fw-semibold text-xs text-secondary-light mb-6">Filter Mata Pelajaran Sekolah:</label>
                    <select name="mapel" class="form-select form-select-sm radius-8" onchange="this.form.submit()">
                        <option value="">-- Semua Mata Pelajaran --</option>
                        <?php foreach ($mapel_list as $m): ?>
                            <option value="<?php echo $m->id_mapel; ?>" <?php echo (!empty($filter['id_mapel']) && (int)$filter['id_mapel'] === (int)$m->id_mapel) ? 'selected' : ''; ?>>
                                <?php echo html_escape($m->nama_mapel); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 col-sm-12 d-flex gap-2">
                    <a href="<?php echo url('master/capaianPembelajaran'); ?>" class="btn btn-sm btn-outline-secondary radius-8 px-16 py-8 w-100 text-center">
                        <iconify-icon icon="solar:restart-bold" class="me-1"></iconify-icon> Reset Filter
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Main Data Table Card -->
    <div class="card basic-data-table border">
        <div class="card-header bg-neutral-100 d-flex flex-wrap align-items-center justify-content-between gap-3 py-16 px-24">
            <div class="d-flex align-items-center gap-2">
                <iconify-icon icon="solar:book-bookmark-bold" class="text-primary-600 text-2xl"></iconify-icon>
                <h6 class="text-dark mb-0 fw-bold">Daftar Capaian Pembelajaran</h6>
                <span class="badge bg-primary-50 text-primary-600 px-10 py-4 radius-6 font-semibold">
                    <?php echo count($cp_list); ?> Butir CP
                </span>
            </div>
            <span class="badge bg-neutral-200 text-neutral-700 text-xs px-12 py-6 radius-8">
                Regulasi: KepKa BSKAP No. 046/H/KR/2025
            </span>
        </div>
        <div class="card-body p-24">
            <div class="table-responsive">
                <table class="table bordered-table mb-0 align-middle" id="dataTableMasterCp">
                    <thead>
                        <tr class="bg-neutral-50 text-secondary-light text-xs font-semibold text-uppercase">
                            <th width="40" class="text-center">No</th>
                            <th width="100">Fase</th>
                            <th width="200">Mata Pelajaran</th>
                            <th width="180">Elemen</th>
                            <th>Deskripsi Capaian Pembelajaran</th>
                            <th width="100" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($cp_list as $cp): ?>
                            <tr>
                                <td class="text-center text-xs text-neutral-500"><?php echo $no++; ?></td>
                                <td>
                                    <?php 
                                        $badgeColor = 'bg-primary-50 text-primary-600 border border-primary-200';
                                        if ($cp->kode_fase === 'Fondasi') $badgeColor = 'bg-warning-50 text-warning-700 border border-warning-200';
                                        elseif (in_array($cp->kode_fase, ['A', 'B', 'C'])) $badgeColor = 'bg-success-50 text-success-700 border border-success-200';
                                        elseif ($cp->kode_fase === 'D') $badgeColor = 'bg-info-50 text-info-700 border border-info-200';
                                        elseif (in_array($cp->kode_fase, ['E', 'F'])) $badgeColor = 'bg-purple-50 text-purple-700 border border-purple-200';
                                    ?>
                                    <span class="badge <?php echo $badgeColor; ?> font-semibold px-8 py-4 radius-6 text-xs">
                                        <?php echo html_escape($cp->nama_fase ?: ('Fase ' . $cp->kode_fase)); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="fw-bold text-dark d-block text-sm"><?php echo html_escape($cp->nama_mapel); ?></span>
                                    <?php if (!empty($cp->mapel_sistem)): ?>
                                        <span class="text-xs text-success-600 d-inline-flex align-items-center gap-1">
                                            <iconify-icon icon="lucide:check-circle" class="text-xs"></iconify-icon> <?php echo html_escape($cp->mapel_sistem); ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="text-xs text-secondary-light">Standar BSKAP</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="fw-semibold text-primary-900 text-xs px-8 py-3 bg-neutral-100 radius-4 d-inline-block">
                                        <?php echo html_escape($cp->elemen); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="text-xs text-neutral-700 line-clamp-2" title="<?php echo html_escape($cp->deskripsi_cp); ?>">
                                        <?php echo html_escape(mb_strimwidth($cp->deskripsi_cp, 0, 160, '...')); ?>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <button type="button" class="btn btn-xs btn-info-100 text-info-700 radius-6 px-8 py-4 font-semibold border border-info-200" onclick="showDetailCp(<?php echo $cp->id_cp; ?>)" title="Lihat Teks Lengkap CP">
                                            <iconify-icon icon="lucide:eye" class="text-sm"></iconify-icon>
                                        </button>
                                        <button type="button" class="btn btn-xs btn-warning-100 text-warning-700 radius-6 px-8 py-4 font-semibold border border-warning-200" onclick="editCp(<?php echo $cp->id_cp; ?>)" title="Sunting CP">
                                            <iconify-icon icon="lucide:pencil" class="text-sm"></iconify-icon>
                                        </button>
                                        <button type="button" class="btn btn-xs btn-danger-100 text-danger-700 radius-6 px-8 py-4 font-semibold border border-danger-200" onclick="hapusCp(<?php echo $cp->id_cp; ?>)" title="Hapus Butir CP">
                                            <iconify-icon icon="lucide:trash-2" class="text-sm"></iconify-icon>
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

<!-- Modal 1: Pemetaan Fase ke Tingkat Kelas -->
<div class="modal fade" id="modalFaseTingkat" tabindex="-1" aria-labelledby="modalFaseTingkatLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content radius-12 border-0 shadow">
            <div class="modal-header bg-primary-600 text-white p-20 radius-top-12">
                <h6 class="modal-title text-white d-flex align-items-center gap-2" id="modalFaseTingkatLabel">
                    <iconify-icon icon="solar:tuning-square-2-bold" class="text-2xl"></iconify-icon>
                    <span>Pemetaan Fase Kurikulum Merdeka ke Tingkat Kelas</span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-24">
                <p class="text-sm text-secondary-light mb-16">
                    Satu Fase Kurikulum Merdeka dapat menaungi beberapa tingkat kelas (misalnya: <strong>Fase D</strong> menaungi Kelas 7, 8, dan 9). Centang tingkat kelas yang sesuai untuk masing-masing fase:
                </p>
                <div class="table-responsive">
                    <table class="table bordered-table mb-0 align-middle">
                        <thead>
                            <tr class="bg-neutral-50 text-xs font-semibold text-uppercase">
                                <th width="140">Fase</th>
                                <th width="120">Jenjang</th>
                                <th>Tingkat Kelas Sekolah yang Dinaungi</th>
                                <th width="90" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fase_list as $f): 
                                $activeIds = !empty($f->tingkat_ids) ? explode(',', $f->tingkat_ids) : [];
                            ?>
                                <tr>
                                    <td>
                                        <span class="fw-bold text-dark"><?php echo html_escape($f->nama_fase); ?></span>
                                    </td>
                                    <td>
                                        <span class="text-xs text-secondary-light"><?php echo html_escape($f->jenjang); ?></span>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-2" id="fase-checks-<?php echo $f->id_fase; ?>">
                                            <?php foreach ($tingkat_sekolah_list as $ts): 
                                                $checked = in_array($ts->id_tingkat_sekolah, $activeIds) ? 'checked' : '';
                                            ?>
                                                <div class="form-check form-check-inline border radius-6 px-10 py-4 m-0 bg-white">
                                                    <input class="form-check-input" type="checkbox" name="tingkat_<?php echo $f->id_fase; ?>[]" value="<?php echo $ts->id_tingkat_sekolah; ?>" id="chk_<?php echo $f->id_fase . '_' . $ts->id_tingkat_sekolah; ?>" <?php echo $checked; ?>>
                                                    <label class="form-check-label text-xs fw-semibold text-dark" for="chk_<?php echo $f->id_fase . '_' . $ts->id_tingkat_sekolah; ?>">
                                                        Kelas <?php echo html_escape($ts->nama_tingkat); ?> (<?php echo $ts->tingkat_angka; ?>)
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-xs btn-primary-600 radius-6 px-10 py-6 font-semibold" onclick="simpanPemetaanFase(<?php echo $f->id_fase; ?>)">
                                            Simpan
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer bg-neutral-50 radius-bottom-12 p-16">
                <button type="button" class="btn btn-secondary-light radius-8 px-20" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal 2: Lihat Detail Teks CP Utuh -->
<div class="modal fade" id="modalDetailCp" tabindex="-1" aria-labelledby="modalDetailCpLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content radius-12 border-0 shadow">
            <div class="modal-header bg-info-600 text-white p-20 radius-top-12">
                <h6 class="modal-title text-white d-flex align-items-center gap-2" id="modalDetailCpLabel">
                    <iconify-icon icon="solar:document-text-bold" class="text-2xl"></iconify-icon>
                    <span>Rincian Capaian Pembelajaran Resmi</span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-24">
                <div class="bg-neutral-50 border radius-8 p-16 mb-20">
                    <div class="row gy-2 text-xs">
                        <div class="col-sm-6">
                            <span class="text-secondary-light d-block">Mata Pelajaran:</span>
                            <span class="fw-bold text-dark text-sm" id="detailMapel">-</span>
                        </div>
                        <div class="col-sm-3">
                            <span class="text-secondary-light d-block">Fase & Jenjang:</span>
                            <span class="fw-bold text-primary-600 text-sm" id="detailFase">-</span>
                        </div>
                        <div class="col-sm-3">
                            <span class="text-secondary-light d-block">Elemen:</span>
                            <span class="fw-bold text-dark text-sm" id="detailElemen">-</span>
                        </div>
                    </div>
                </div>

                <div class="mb-16">
                    <h6 class="text-xs font-bold text-uppercase text-secondary-light mb-8">Bunyi Teks Capaian Pembelajaran (BSKAP 046/2025):</h6>
                    <div class="p-16 border radius-8 bg-white" style="max-height: 400px; overflow-y: auto;">
                        <p class="text-sm text-neutral-800 mb-0" id="detailDeskripsi" style="line-height: 1.7; white-space: pre-wrap; font-family: inherit;"></p>
                    </div>
                </div>

                <div class="text-xs text-secondary-light">
                    Sumber Regulasi: <strong id="detailSumber">Keputusan Kepala BSKAP No. 046/H/KR/2025</strong>
                </div>
            </div>
            <div class="modal-footer bg-neutral-50 radius-bottom-12 p-16">
                <button type="button" class="btn btn-secondary-light radius-8 px-20" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal 3: Form Tambah / Sunting CP -->
<div class="modal fade" id="modalFormCp" tabindex="-1" aria-labelledby="modalFormCpLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content radius-12 border-0 shadow">
            <div class="modal-header bg-primary-600 text-white p-20 radius-top-12">
                <h6 class="modal-title text-white d-flex align-items-center gap-2" id="modalFormCpLabel">
                    <iconify-icon icon="solar:pen-bold" class="text-2xl"></iconify-icon>
                    <span id="formModalTitle">Tambah Capaian Pembelajaran</span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formCp" onsubmit="simpanFormCp(event)">
                <input type="hidden" name="id_cp" id="form_id_cp" value="">
                <div class="modal-body p-24">
                    <div class="row gy-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-xs text-dark">Fase Kurikulum Merdeka <span class="text-danger">*</span></label>
                            <select name="id_fase" id="form_id_fase" class="form-select form-select-sm radius-8" required>
                                <option value="">-- Pilih Fase --</option>
                                <?php foreach ($fase_list as $f): ?>
                                    <option value="<?php echo $f->id_fase; ?>">
                                        <?php echo html_escape($f->nama_fase . ' (' . $f->jenjang . ')'); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-xs text-dark">Tautkan ke Mapel Sekolah (Opsional)</label>
                            <select name="id_mapel" id="form_id_mapel" class="form-select form-select-sm radius-8">
                                <option value="">-- Tidak Terkait Mapel Spesifik --</option>
                                <?php foreach ($mapel_list as $m): ?>
                                    <option value="<?php echo $m->id_mapel; ?>">
                                        <?php echo html_escape($m->nama_mapel); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-xs text-dark">Nama Mata Pelajaran (Resmi / Referensi) <span class="text-danger">*</span></label>
                            <input type="text" name="nama_mapel" id="form_nama_mapel" class="form-control form-control-sm radius-8" placeholder="Contoh: INFORMATIKA" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold text-xs text-dark">Elemen CP <span class="text-danger">*</span></label>
                            <input type="text" name="elemen" id="form_elemen" class="form-control form-control-sm radius-8" placeholder="Contoh: Berpikir Komputasional" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold text-xs text-dark">Teks Deskripsi Capaian Pembelajaran <span class="text-danger">*</span></label>
                            <textarea name="deskripsi_cp" id="form_deskripsi_cp" rows="6" class="form-control form-control-sm radius-8" placeholder="Masukkan deskripsi capaian pembelajaran lengkap..." required style="line-height: 1.6;"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-neutral-50 radius-bottom-12 p-16">
                    <button type="button" class="btn btn-secondary-light radius-8 px-20" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-600 radius-8 px-24" id="btnSubmitFormCp">Simpan Data CP</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>

<script>
$(document).ready(function() {
    if (!$.fn.DataTable.isDataTable('#dataTableMasterCp')) {
        $('#dataTableMasterCp').DataTable({
            pageLength: 25,
            lengthMenu: [10, 25, 50, 100, 250],
            language: {
                search: "Cari Cepat:",
                lengthMenu: "Tampilkan _MENU_ baris",
                info: "Menampilkan _START_ s.d _END_ dari _TOTAL_ butir CP",
                paginate: {
                    first: "Awal",
                    last: "Akhir",
                    next: "Lanjut",
                    previous: "Sebelum"
                }
            }
        });
    }
});

function showDetailCp(id) {
    $.ajax({
        url: '<?php echo url("master/capaianPembelajaranDetail/"); ?>' + id,
        type: 'GET',
        dataType: 'json',
        success: function(res) {
            if (res.status === 'success') {
                const data = res.data;
                $('#detailMapel').text(data.nama_mapel + (data.mapel_sistem ? ' (' + data.mapel_sistem + ')' : ''));
                $('#detailFase').text((data.nama_fase || ('Fase ' + data.kode_fase)) + ' - ' + (data.jenjang || ''));
                $('#detailElemen').text(data.elemen || '-');
                $('#detailDeskripsi').text(data.deskripsi_cp || '-');
                $('#detailSumber').text(data.sumber_hukum || 'KepKa BSKAP No. 046/H/KR/2025');
                $('#modalDetailCp').modal('show');
            } else {
                alert(res.message || 'Gagal memuat rincian CP.');
            }
        },
        error: function() {
            alert('Terjadi kesalahan jaringan.');
        }
    });
}

function openTambahModal() {
    $('#formModalTitle').text('Tambah Capaian Pembelajaran Baru');
    $('#form_id_cp').val('');
    $('#form_id_fase').val('');
    $('#form_id_mapel').val('');
    $('#form_nama_mapel').val('');
    $('#form_elemen').val('');
    $('#form_deskripsi_cp').val('');
    $('#modalFormCp').modal('show');
}

function editCp(id) {
    $.ajax({
        url: '<?php echo url("master/capaianPembelajaranDetail/"); ?>' + id,
        type: 'GET',
        dataType: 'json',
        success: function(res) {
            if (res.status === 'success') {
                const data = res.data;
                $('#formModalTitle').text('Sunting Capaian Pembelajaran');
                $('#form_id_cp').val(data.id_cp);
                $('#form_id_fase').val(data.id_fase);
                $('#form_id_mapel').val(data.id_mapel || '');
                $('#form_nama_mapel').val(data.nama_mapel);
                $('#form_elemen').val(data.elemen);
                $('#form_deskripsi_cp').val(data.deskripsi_cp);
                $('#modalFormCp').modal('show');
            } else {
                alert(res.message || 'Gagal mengambil data CP.');
            }
        },
        error: function() {
            alert('Terjadi kesalahan jaringan.');
        }
    });
}

function simpanFormCp(e) {
    e.preventDefault();
    const btn = $('#btnSubmitFormCp');
    btn.prop('disabled', true).text('Menyimpan...');

    $.ajax({
        url: '<?php echo url("master/capaianPembelajaranSimpan"); ?>',
        type: 'POST',
        data: $('#formCp').serialize(),
        dataType: 'json',
        success: function(res) {
            btn.prop('disabled', false).text('Simpan Data CP');
            if (res.status === 'success') {
                $('#modalFormCp').modal('hide');
                alert(res.message);
                location.reload();
            } else {
                alert(res.message || 'Gagal menyimpan CP.');
            }
        },
        error: function() {
            btn.prop('disabled', false).text('Simpan Data CP');
            alert('Terjadi kesalahan saat menyimpan data.');
        }
    });
}

function hapusCp(id) {
    if (!confirm('Apakah Anda yakin ingin menghapus butir Capaian Pembelajaran ini?')) {
        return;
    }

    $.ajax({
        url: '<?php echo url("master/capaianPembelajaranHapus/"); ?>' + id,
        type: 'POST',
        dataType: 'json',
        success: function(res) {
            if (res.status === 'success') {
                alert(res.message);
                location.reload();
            } else {
                alert(res.message || 'Gagal menghapus data.');
            }
        },
        error: function() {
            alert('Terjadi kesalahan koneksi.');
        }
    });
}

function simpanPemetaanFase(id_fase) {
    const checked = [];
    $(`input[name="tingkat_${id_fase}[]"]:checked`).each(function() {
        checked.push($(this).val());
    });

    $.ajax({
        url: '<?php echo url("master/faseTingkatSimpan"); ?>',
        type: 'POST',
        data: {
            id_fase: id_fase,
            tingkat_ids: checked
        },
        dataType: 'json',
        success: function(res) {
            if (res.status === 'success') {
                alert(res.message);
                location.reload();
            } else {
                alert(res.message || 'Gagal menyimpan pemetaan.');
            }
        },
        error: function() {
            alert('Terjadi kesalahan saat menyimpan pemetaan.');
        }
    });
}
</script>
