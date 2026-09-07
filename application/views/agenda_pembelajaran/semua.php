<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <!-- Header Card -->
    <div class="card mb-24 radius-12 border-0 shadow-xs">
        <div class="card-body p-20 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h5 class="fw-bold mb-1 text-primary-900">Semua Agenda Pembelajaran</h5>
                <p class="text-secondary-light text-sm mb-0">Menampilkan seluruh item agenda pembelajaran aktif dari semua guru pengampu.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <button type="button" class="btn btn-warning-600 text-white radius-8 px-16 py-8 d-flex align-items-center gap-2 fw-semibold shadow-xs" data-bs-toggle="modal" data-bs-target="#modalSesuaikanJadwalSemua">
                    <iconify-icon icon="solar:calendar-minimalistic-bold" class="text-lg"></iconify-icon>
                    Sesuaikan dengan Jadwal
                </button>
                <a href="<?php echo url('agenda_pembelajaran') ?>" class="btn btn-outline-primary radius-8 px-16 py-8 d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:list-bold" class="text-lg"></iconify-icon>
                    Agenda Per Rombel
                </a>
                <a href="<?php echo url('agenda_pembelajaran/ptk') ?>" class="btn btn-outline-secondary radius-8 px-16 py-8 d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:users-group-two-rounded-bold" class="text-lg"></iconify-icon>
                    Agenda Per Guru
                </a>
            </div>
        </div>
    </div>

    <!-- Alert Flash Data -->
    <?php if ($this->session->flashdata('alert')): ?>
        <div class="alert alert-<?php echo $this->session->flashdata('alert-type') ?: 'info' ?> alert-dismissible fade show radius-8 mb-24" role="alert">
            <?php echo $this->session->flashdata('alert') ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Statistik Ringkasan -->
    <?php
    $today_str = date('Y-m-d');
    $total_agenda     = count($agendas);
    $total_terlaksana = 0;
    $total_belum      = 0;
    $total_terlambat  = 0;

    if (!empty($agendas)) {
        foreach ($agendas as $row) {
            if ($row->status === 'Terlaksana') {
                $total_terlaksana++;
            } else {
                if ($row->tanggal < $today_str) {
                    $total_terlambat++;
                } else {
                    $total_belum++;
                }
            }
        }
    }
    ?>
    <div class="row g-3 mb-24">
        <div class="col-md-3 col-6">
            <div class="card border-0 radius-12 bg-primary-50 p-20 d-flex align-items-center flex-row justify-content-between">
                <div>
                    <span class="text-xs text-primary-600 fw-semibold text-uppercase">Total Agenda</span>
                    <h3 class="mb-0 text-primary-900 fw-bold mt-1"><?php echo $total_agenda ?></h3>
                </div>
                <div class="d-none d-sm-flex w-48-px h-48-px bg-primary-600 rounded-circle align-items-center justify-content-center text-white">
                    <iconify-icon icon="solar:notebook-bold" class="text-2xl"></iconify-icon>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 radius-12 bg-danger-50 p-20 d-flex align-items-center flex-row justify-content-between">
                <div>
                    <span class="text-xs text-danger-600 fw-semibold text-uppercase">Terlambat</span>
                    <h3 class="mb-0 text-danger-900 fw-bold mt-1"><?php echo $total_terlambat ?></h3>
                </div>
                <div class="d-none d-sm-flex w-48-px h-48-px bg-danger-600 rounded-circle align-items-center justify-content-center text-white">
                    <iconify-icon icon="solar:danger-triangle-bold" class="text-2xl"></iconify-icon>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 radius-12 bg-warning-50 p-20 d-flex align-items-center flex-row justify-content-between">
                <div>
                    <span class="text-xs text-warning-600 fw-semibold text-uppercase">Belum Terlaksana</span>
                    <h3 class="mb-0 text-warning-900 fw-bold mt-1"><?php echo $total_belum ?></h3>
                </div>
                <div class="d-none d-sm-flex w-48-px h-48-px bg-warning-600 rounded-circle align-items-center justify-content-center text-white">
                    <iconify-icon icon="solar:clock-circle-bold" class="text-2xl"></iconify-icon>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 radius-12 bg-success-50 p-20 d-flex align-items-center flex-row justify-content-between">
                <div>
                    <span class="text-xs text-success-600 fw-semibold text-uppercase">Terlaksana</span>
                    <h3 class="mb-0 text-success-900 fw-bold mt-1"><?php echo $total_terlaksana ?></h3>
                </div>
                <div class="d-none d-sm-flex w-48-px h-48-px bg-success-600 rounded-circle align-items-center justify-content-center text-white">
                    <iconify-icon icon="solar:check-circle-bold" class="text-2xl"></iconify-icon>
                </div>
            </div>
        </div>
    </div>

    <!-- Card Filter -->
    <div class="card border-0 radius-12 shadow-xs mb-24">
        <div class="card-body p-20">
            <form method="GET" action="" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label text-xs fw-semibold text-secondary-light mb-6">Guru Pengampu</label>
                    <select name="id_ptk" class="form-select radius-8 text-sm">
                        <option value="">-- Semua Guru --</option>
                        <?php if (!empty($teachers)): ?>
                            <?php foreach ($teachers as $t): ?>
                                <option value="<?php echo $t->id_ptk; ?>" <?php echo (!empty($selected_ptk) && (int)$selected_ptk === (int)$t->id_ptk) ? 'selected' : ''; ?>>
                                    <?php echo html_escape($t->nama_ptk); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label text-xs fw-semibold text-secondary-light mb-6">Rombongan Belajar</label>
                    <select name="id_rombel" class="form-select radius-8 text-sm">
                        <option value="">-- Semua Rombel --</option>
                        <?php if (!empty($rombels)): ?>
                            <?php foreach ($rombels as $r): ?>
                                <option value="<?php echo $r->id_rombel; ?>" <?php echo (!empty($selected_rombel) && (int)$selected_rombel === (int)$r->id_rombel) ? 'selected' : ''; ?>>
                                    <?php echo html_escape((!empty($r->nama_tingkat) ? $r->nama_tingkat . ' ' : '') . $r->nama_rombel); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label text-xs fw-semibold text-secondary-light mb-6">Mata Pelajaran</label>
                    <select name="id_mapel" class="form-select radius-8 text-sm">
                        <option value="">-- Semua Mapel --</option>
                        <?php if (!empty($mapels)): ?>
                            <?php foreach ($mapels as $m): ?>
                                <option value="<?php echo $m->id_mapel; ?>" <?php echo (!empty($selected_mapel) && (int)$selected_mapel === (int)$m->id_mapel) ? 'selected' : ''; ?>>
                                    <?php echo html_escape($m->nama_mapel); ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary radius-8 px-16 w-100 text-sm">
                        <iconify-icon icon="solar:filter-bold" class="me-1"></iconify-icon> Filter
                    </button>
                    <?php if ($selected_ptk || $selected_rombel || $selected_mapel || $selected_status): ?>
                        <a href="<?php echo url('agenda_pembelajaran/semua') ?>" class="btn btn-outline-secondary radius-8 px-12" title="Reset Filter">
                            <iconify-icon icon="solar:restart-bold"></iconify-icon>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Tabel Data Agenda -->
    <div class="card border-0 radius-12 shadow-xs">
        <div class="card-header bg-white border-bottom p-20 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <h6 class="fw-bold text-primary-light mb-0">
                <iconify-icon icon="solar:calendar-date-bold" class="text-xl me-1"></iconify-icon>
                Daftar Seluruh Item Agenda Aktif
                <span class="badge bg-primary-50 text-primary-600 radius-4 ms-2 px-8 py-2"><?php echo $total_agenda ?></span>
            </h6>
        </div>
        <div class="card-body p-20">
            <?php if (empty($agendas)): ?>
                <div class="text-center py-40 text-secondary-light">
                    <iconify-icon icon="solar:calendar-search-bold" class="text-neutral-300" style="font-size: 56px;"></iconify-icon>
                    <h6 class="fw-bold text-primary-900 mt-12 mb-4">Tidak Ada Item Agenda Ditemukan</h6>
                    <p class="text-xs mb-0">Tidak ada item agenda pembelajaran aktif yang sesuai dengan filter yang dipilih.</p>
                </div>
            <?php else: ?>
                <!-- Desktop Table -->
                <div class="table-responsive d-none d-md-block">
                    <table class="table bordered-table align-middle w-100 mb-0" id="semuaAgendaTable">
                        <thead>
                            <tr class="bg-neutral-100">
                                <th class="text-center" style="width: 45px;">No</th>
                                <th style="width: 50px;" class="text-center">Ke-</th>
                                <th style="width: 130px;">Hari / Tanggal</th>
                                <th style="width: 100px;">Jam KBM</th>
                                <th>Rombel</th>
                                <th>Mata Pelajaran</th>
                                <th>Guru Pengampu</th>
                                <th style="max-width: 200px;">Materi</th>
                                <th style="width: 95px;" class="text-center">Status</th>
                                <th style="width: 70px;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($agendas as $idx => $row): ?>
                                <?php
                                $is_past = ($row->tanggal < $today_str);
                                $is_today = ($row->tanggal === $today_str);
                                $row_class = '';
                                if ($row->status === 'Terlaksana') {
                                    $row_class = '';
                                } elseif ($is_past) {
                                    $row_class = 'bg-danger-50';
                                } elseif ($is_today) {
                                    $row_class = 'bg-warning-50';
                                }
                                ?>
                                <tr class="<?php echo $row_class ?>">
                                    <td class="text-center text-xs"><?php echo $idx + 1 ?></td>
                                    <td class="text-center fw-bold"><?php echo $row->pertemuan_ke ?></td>
                                    <td class="text-xs">
                                        <span class="fw-semibold"><?php echo html_escape($row->hari) ?></span><br>
                                        <?php echo date('d M Y', strtotime($row->tanggal)) ?>
                                    </td>
                                    <td class="text-xs">
                                        <?php if (!empty($row->jam_mulai)): ?>
                                            <?php echo html_escape($row->jam_mulai . ' - ' . $row->jam_selesai) ?>
                                        <?php else: ?>
                                            <span class="text-neutral-400">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-xs fw-semibold text-primary-700">
                                        <?php echo html_escape((!empty($row->nama_tingkat) ? $row->nama_tingkat . ' ' : '') . $row->nama_rombel) ?>
                                    </td>
                                    <td class="text-xs fw-bold text-neutral-800"><?php echo html_escape($row->nama_mapel) ?></td>
                                    <td class="text-xs"><?php echo html_escape($row->nama_ptk ?: '-') ?></td>
                                    <td class="text-xs" style="max-width: 200px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="<?php echo html_escape($row->materi) ?>">
                                        <?php echo !empty($row->materi) ? html_escape($row->materi) : '<span class="text-neutral-400">Belum diisi</span>' ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($row->status === 'Terlaksana'): ?>
                                            <span class="badge bg-success-50 text-success-700 border border-success-200 px-8 py-4 radius-4 text-xs fw-semibold">Terlaksana</span>
                                        <?php elseif ($row->status === 'Libur'): ?>
                                            <span class="badge bg-secondary-50 text-secondary-700 border border-secondary-200 px-8 py-4 radius-4 text-xs fw-semibold">Libur</span>
                                        <?php elseif ($is_past): ?>
                                            <span class="badge bg-danger-50 text-danger-700 border border-danger-200 px-8 py-4 radius-4 text-xs fw-semibold">Terlambat</span>
                                        <?php elseif ($is_today): ?>
                                            <span class="badge bg-warning-50 text-warning-700 border border-warning-200 px-8 py-4 radius-4 text-xs fw-semibold">Hari Ini</span>
                                        <?php else: ?>
                                            <span class="badge bg-neutral-50 text-neutral-600 border border-neutral-200 px-8 py-4 radius-4 text-xs fw-semibold">Belum</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <a href="<?php echo url('agenda_pembelajaran/detail/' . $row->id_pembelajaran_mapel) ?>" class="btn btn-xs btn-primary-600 radius-8 px-10 py-6 text-xs d-inline-flex align-items-center gap-1" title="Lihat Detail Agenda">
                                            <iconify-icon icon="solar:eye-bold" class="text-sm"></iconify-icon>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile Cards -->
                <div class="d-block d-md-none">
                    <div class="mb-16">
                        <input type="text" id="mobileSemuaAgendaSearch" class="form-control text-sm radius-8" placeholder="🔍 Cari Agenda...">
                    </div>
                    <?php foreach ($agendas as $idx => $row): ?>
                        <?php
                        $is_past = ($row->tanggal < $today_str);
                        $is_today = ($row->tanggal === $today_str);
                        $card_border = '';
                        if ($row->status === 'Terlaksana') {
                            $card_border = 'border-success-200';
                        } elseif ($is_past) {
                            $card_border = 'border-danger-200';
                        } elseif ($is_today) {
                            $card_border = 'border-warning-200';
                        }
                        ?>
                        <div class="card border <?php echo $card_border ?> radius-8 mb-12 mobile-semua-agenda-card" data-search="<?php echo strtolower(html_escape($row->hari . ' ' . $row->tanggal . ' ' . $row->nama_rombel . ' ' . $row->nama_mapel . ' ' . $row->nama_ptk . ' ' . $row->materi)) ?>">
                            <div class="card-body p-16">
                                <div class="d-flex justify-content-between align-items-start mb-8">
                                    <div>
                                        <span class="fw-bold text-primary-900">Pertemuan Ke-<?php echo $row->pertemuan_ke ?></span>
                                        <span class="text-xs text-secondary-light d-block"><?php echo html_escape($row->hari) ?>, <?php echo date('d M Y', strtotime($row->tanggal)) ?></span>
                                    </div>
                                    <?php if ($row->status === 'Terlaksana'): ?>
                                        <span class="badge bg-success-50 text-success-700 px-8 py-4 radius-4 text-xs">Terlaksana</span>
                                    <?php elseif ($is_past): ?>
                                        <span class="badge bg-danger-50 text-danger-700 px-8 py-4 radius-4 text-xs">Terlambat</span>
                                    <?php elseif ($is_today): ?>
                                        <span class="badge bg-warning-50 text-warning-700 px-8 py-4 radius-4 text-xs">Hari Ini</span>
                                    <?php else: ?>
                                        <span class="badge bg-neutral-50 text-neutral-600 px-8 py-4 radius-4 text-xs">Belum</span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-xs mb-4">
                                    <span class="fw-semibold text-primary-700"><?php echo html_escape((!empty($row->nama_tingkat) ? $row->nama_tingkat . ' ' : '') . $row->nama_rombel) ?></span>
                                    <span class="text-secondary-light mx-1">|</span>
                                    <span class="fw-bold text-neutral-800"><?php echo html_escape($row->nama_mapel) ?></span>
                                </div>
                                <div class="text-xs text-secondary-light mb-8">
                                    <?php echo html_escape($row->nama_ptk ?: '-') ?>
                                    <?php if (!empty($row->jam_mulai)): ?>
                                        <span class="mx-1">•</span>
                                        <?php echo html_escape($row->jam_mulai . ' - ' . $row->jam_selesai) ?> WIB
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($row->materi)): ?>
                                    <div class="text-xs text-neutral-700 mb-8" style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?php echo html_escape($row->materi) ?></div>
                                <?php endif; ?>
                                <a href="<?php echo url('agenda_pembelajaran/detail/' . $row->id_pembelajaran_mapel) ?>" class="btn btn-xs btn-primary-600 radius-8 px-12 py-6 text-xs d-inline-flex align-items-center gap-1">
                                    <iconify-icon icon="solar:eye-bold" class="text-sm"></iconify-icon> Detail
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Modal Sesuaikan Jadwal Semua Agenda -->
<div class="modal fade" id="modalSesuaikanJadwalSemua" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content radius-12 border-0 shadow-lg">
            <div class="modal-header bg-warning-600 text-white py-14 px-20">
                <h6 class="modal-title text-white mb-0 d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:calendar-minimalistic-bold" class="text-xl"></iconify-icon>
                    Sesuaikan Semua Agenda dengan Jadwal
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <?php echo form_open(url('agenda_pembelajaran/sesuaikan_jadwal_semua')); ?>
            <input type="hidden" name="id_ptk" value="<?php echo (int)($selected_ptk ?? 0) ?>">
            <input type="hidden" name="id_mapel" value="<?php echo (int)($selected_mapel ?? 0) ?>">
            <input type="hidden" name="id_rombel" value="<?php echo (int)($selected_rombel ?? 0) ?>">

            <div class="modal-body p-20">
                <div class="text-center mb-16">
                    <div class="w-56-px h-56-px bg-warning-50 text-warning-600 radius-circle d-inline-flex align-items-center justify-content-center mx-auto mb-12">
                        <iconify-icon icon="solar:calendar-minimalistic-bold" style="font-size: 28px;"></iconify-icon>
                    </div>
                    <h6 class="mb-4 text-primary-900 fw-bold">Sinkronkan Seluruh Agenda KBM?</h6>
                    <p class="text-xs text-secondary-light mb-0">Tindakan ini akan menyelaraskan jam masuk, jam keluar, dan alokasi jam seluruh agenda pembelajaran KBM dengan Jadwal Master KBM secara massal.</p>
                </div>

                <div class="alert alert-success bg-success-50 border-success-200 radius-8 p-12 mb-12 text-xs text-success-900 d-flex align-items-start gap-2">
                    <iconify-icon icon="solar:shield-check-bold" class="text-success-600 flex-shrink-0 mt-1 text-base"></iconify-icon>
                    <div>
                        <strong>Proteksi Agenda Terlaksana:</strong> Agenda yang sudah berstatus <strong>Terlaksana</strong> dijamin <strong>TIDAK AKAN DIUBAH</strong> tanggal dan jamnya.
                    </div>
                </div>

                <div class="p-12 radius-8 bg-neutral-50 border text-xs text-neutral-800">
                    <iconify-icon icon="solar:shield-check-bold" class="text-success-600 me-1"></iconify-icon>
                    <strong>Keutuhan Data Terjamin:</strong> Seluruh rincian Materi, Kegiatan KBM, Catatan Evaluasi, Berkas Media, dan Presensi Kehadiran Siswa <strong>dijamin tetap aman dan tidak akan berubah</strong>.
                </div>
            </div>

            <div class="modal-footer bg-neutral-50 px-20 py-12">
                <button type="button" class="btn btn-secondary radius-8 px-16" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning-600 text-white radius-8 px-16 fw-bold">Ya, Sesuaikan Semua Agenda</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>

<script>
    // DataTable untuk tabel desktop
    if (document.getElementById('semuaAgendaTable')) {
        new DataTable('#semuaAgendaTable', { 
            order: [],
            pageLength: 25,
            language: {
                search: "Cari:",
                lengthMenu: "Tampilkan _MENU_ item",
                info: "Menampilkan _START_ - _END_ dari _TOTAL_ item",
                paginate: { previous: "Sebelumnya", next: "Selanjutnya" },
                zeroRecords: "Tidak ada data agenda yang ditemukan.",
                infoEmpty: "Menampilkan 0 item",
                infoFiltered: "(disaring dari _MAX_ total item)"
            }
        });
    }

    // Search mobile cards
    $('#mobileSemuaAgendaSearch').on('keyup', function() {
        var term = $(this).val().toLowerCase();
        $('.mobile-semua-agenda-card').each(function() {
            var searchData = $(this).attr('data-search') || '';
            if (searchData.indexOf(term) !== -1) {
                $(this).removeClass('d-none');
            } else {
                $(this).addClass('d-none');
            }
        });
    });
</script>
