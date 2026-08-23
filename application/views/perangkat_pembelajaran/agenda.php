<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <!-- Breadcrumb & Action Header -->
    <div class="card mb-24 radius-12 border-0 shadow-xs">
        <div class="card-body p-20 d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div>
                <h5 class="fw-bold mb-1 text-primary-900">Daftar Agenda Pembelajaran Saya</h5>
                <p class="text-secondary-light text-sm mb-0">Kelola dan pantau seluruh rencana serta pelaksanaan KBM harian Anda.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="<?php echo url('guru/pengaturan_agenda') ?>" class="btn btn-primary-600 text-white radius-8 px-16 py-8 d-flex align-items-center gap-2 fw-semibold shadow-xs">
                    <iconify-icon icon="solar:settings-bold" class="text-lg"></iconify-icon>
                    Pengaturan / Buat Judul Agenda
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

    <!-- Summary Stats Badges -->
    <?php
    $today_str = date('Y-m-d');
    $now_time  = date('H:i');
    
    $agendas_sudah = [];
    $agendas_belum = [];
    $agendas_terlambat = [];
    $mismatch_count = 0;
    $total_terlambat = 0;

    if (!empty($agendas)) {
        foreach ($agendas as $row) {
            if ($row->status === 'Terlaksana') {
                $agendas_sudah[] = $row;
            } else {
                $is_past_date = ($row->tanggal < $today_str);
                if ($is_past_date) {
                    $agendas_terlambat[] = $row;
                    $total_terlambat++;
                } else {
                    $agendas_belum[] = $row;
                }
            }

            $chk = $this->perangkat_model->checkAgendaJadwalMismatch($row);
            if (!empty($chk['is_mismatch'])) {
                $mismatch_count++;
            }
        }
    }

    $total_agenda = count($agendas);
    $total_terlaksana = count($agendas_sudah);
    $total_belum = count($agendas_belum);
    ?>

    <!-- Banner Peringatan Ketidaksesuaian Jadwal -->
    <?php if ($mismatch_count > 0): ?>
        <div class="alert alert-warning border border-warning-300 radius-12 p-20 mb-24 d-flex align-items-start gap-3 shadow-xs">
            <iconify-icon icon="solar:danger-triangle-bold" class="text-warning-main text-3xl flex-shrink-0 mt-1"></iconify-icon>
            <div class="flex-grow-1">
                <h6 class="fw-bold text-warning-main mb-4 d-flex align-items-center gap-2">
                    Peringatan: Terdeteksi <?php echo $mismatch_count; ?> Agenda yang Tidak Sesuai dengan Jadwal Pelajaran!
                </h6>
                <p class="text-sm text-warning-900 mb-12">
                    Hari/tanggal pada beberapa agenda tidak sama dengan hari pelaksanaan di <strong>Jadwal Pelajaran Master</strong>.
                    Disarankan untuk menyesuaikan kembali tanggal agenda agar selaras dengan jadwal pelajaran yang berlaku.
                </p>
                <button type="button" class="btn btn-sm btn-warning-600 text-white radius-8 px-16 py-8 d-inline-flex align-items-center gap-2 fw-semibold shadow-xs" data-bs-toggle="modal" data-bs-target="#modalSyncAllJadwal">
                    <iconify-icon icon="solar:calendar-minimalistic-bold" class="text-base"></iconify-icon>
                    Sesuaikan Kembali Agenda dengan Jadwal Master
                </button>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($total_agenda === 0): ?>
        <div class="alert alert-info border border-info-200 radius-12 p-20 mb-24 d-flex align-items-start gap-3 shadow-xs">
            <div class="w-48-px h-48-px bg-info-100 text-info-600 rounded-circle d-flex align-items-center justify-content-center flex-shrink-0">
                <iconify-icon icon="solar:info-circle-bold" class="text-2xl"></iconify-icon>
            </div>
            <div class="flex-grow-1">
                <h6 class="fw-bold text-info-900 mb-4">Jadwal Pertemuan KBM Harian Belum Digenerate</h6>
                <p class="text-sm text-info-800 mb-12">
                    Setelah membuat Judul Agenda di <strong>Pengaturan Agenda Mapel</strong>, silakan buka menu <strong>Kelola Agenda</strong> pada mapel tersebut, kemudian klik <strong>"Generate Agenda KBM Otomatis"</strong> atau tambah pertemuan secara manual agar seluruh jadwal mengajar harian muncul di halaman ini.
                </p>
                <a href="<?php echo url('guru/pengaturan_agenda') ?>" class="btn btn-sm btn-info text-white radius-8 px-16 py-8 d-inline-flex align-items-center gap-2 fw-semibold">
                    <iconify-icon icon="solar:settings-bold" class="text-base"></iconify-icon> Buka Pengaturan Agenda Mapel Saya
                </a>
            </div>
        </div>
    <?php endif; ?>
    <div class="row g-3 mb-24 mt-10">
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

    <!-- Filter Card (Bertingkat Mapel & Rombel) -->
    <div class="card border-0 radius-12 shadow-xs mb-24">
        <div class="card-body p-20">
            <form method="GET" action="" id="form-filter-agenda" class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="form-label fw-semibold text-secondary-light text-sm mb-6">Mata Pelajaran Saya</label>
                    <select name="id_mapel" id="filter-mapel" class="form-select radius-8">
                        <option value="">-- Semua Mata Pelajaran --</option>
                        <?php foreach ($mapel_list as $m): ?>
                            <option value="<?php echo $m->id_mapel ?>" <?php echo ((string)$selected_mapel === (string)$m->id_mapel) ? 'selected' : '' ?>>
                                <?php echo html_escape($m->nama_mapel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-5">
                    <label class="form-label fw-semibold text-secondary-light text-sm mb-6">Rombongan Belajar (Rombel)</label>
                    <select name="id_rombel" id="filter-rombel" class="form-select radius-8">
                        <option value="">-- Semua Rombel --</option>
                        <?php foreach ($rombel_list as $r): ?>
                            <option value="<?php echo $r->id_rombel ?>" data-mapel="<?php echo $r->id_mapel ?>" <?php echo ((string)$selected_rombel === (string)$r->id_rombel) ? 'selected' : '' ?>>
                                <?php echo html_escape($r->nama_rombel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary radius-8 px-16 w-100" title="Terapkan Filter">
                        <iconify-icon icon="solar:filter-bold" class="me-1"></iconify-icon> Filter
                    </button>
                    <?php if ($selected_mapel || $selected_rombel || $selected_status): ?>
                        <a href="<?php echo current_url() ?>" class="btn btn-outline-secondary radius-8 px-12" title="Reset Filter">
                            <iconify-icon icon="solar:restart-bold"></iconify-icon>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>

    <!-- Main Card Tabs Status Agenda -->
    <div class="card border-0 radius-12 shadow-xs">
        <div class="card-header bg-white border-bottom p-20 d-flex align-items-center justify-content-between flex-wrap gap-3">
            <ul class="nav nav-tabs style-three mb-0" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active px-20 py-10 fw-semibold" id="tab-belum-btn" data-bs-toggle="tab" data-bs-target="#tab-agenda-belum" type="button" role="tab">
                        <iconify-icon icon="solar:clock-circle-bold" class="me-1 text-warning-600"></iconify-icon>
                        Agenda
                        <span class="badge bg-warning-50 text-warning-600 radius-4 ms-2 px-8 py-2"><?php echo $total_belum ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link px-20 py-10 fw-semibold" id="tab-terlambat-btn" data-bs-toggle="tab" data-bs-target="#tab-agenda-terlambat" type="button" role="tab">
                        <iconify-icon icon="solar:danger-triangle-bold" class="me-1 text-danger-600"></iconify-icon>
                        Terlambat
                        <span class="badge bg-danger-50 text-danger-600 radius-4 ms-2 px-8 py-2"><?php echo $total_terlambat ?></span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link px-20 py-10 fw-semibold" id="tab-sudah-btn" data-bs-toggle="tab" data-bs-target="#tab-agenda-sudah" type="button" role="tab">
                        <iconify-icon icon="solar:check-circle-bold" class="me-1 text-success-600"></iconify-icon>
                        Terlaksana
                        <span class="badge bg-success-50 text-success-600 radius-4 ms-2 px-8 py-2"><?php echo $total_terlaksana ?></span>
                    </button>
                </li>
            </ul>

            <!-- SATU TOMBOL UTAMA DILAKUKAN DI ATAS UNTUK SEMUA AGENDA -->
            <button type="button" class="btn btn-warning-600 text-white radius-8 px-16 py-8 d-inline-flex align-items-center gap-2 fw-semibold shadow-xs" data-bs-toggle="modal" data-bs-target="#modalSyncAllJadwal">
                <iconify-icon icon="solar:calendar-minimalistic-bold" class="text-lg"></iconify-icon> Sesuaikan Semua Agenda dengan Jadwal Master
            </button>
        </div>

        <div class="card-body p-20">
            <!-- Form Search Mobile -->
            <div class="d-block d-md-none mb-16">
                <div class="position-relative">
                    <input type="text" id="mobileAgendaSearch" class="form-control text-sm radius-8 ps-40" placeholder="🔍 Cari Agenda, Hari, Tanggal, Rombel, atau Mapel...">
                    <span class="position-absolute top-50 start-0 translate-middle-y ms-16 text-secondary-light d-flex align-items-center">
                        <iconify-icon icon="solar:magnifer-linear" class="text-lg"></iconify-icon>
                    </span>
                </div>
            </div>

            <?php $bulk_status_url = url((logged('role') == '1' ? 'perangkat_pembelajaran' : 'guru') . '/bulk_update_status_agenda'); ?>
            <div class="tab-content">
                <!-- TAB 1: AGENDA (HARI INI & AKAN DATANG) -->
                <div class="tab-pane fade show active" id="tab-agenda-belum" role="tabpanel">
                    <form action="<?php echo $bulk_status_url; ?>" method="POST" id="formBulkBelum">
                        <input type="hidden" name="target_status" id="targetStatusBelum" value="Terlaksana">

                        <!-- Bulk Action Toolbar -->
                        <div class="bulk-action-bar p-12 mb-16 radius-8 bg-neutral-50 border d-flex align-items-center justify-content-between flex-wrap gap-2 shadow-xs">
                            <div class="d-flex align-items-center gap-2">
                                <input type="checkbox" class="form-check-input check-all-belum cursor-pointer" id="checkAllBelumMain">
                                <label for="checkAllBelumMain" class="form-check-label fw-semibold text-sm mb-0 cursor-pointer">
                                    Pilih Semua (<span class="count-selected-belum fw-bold text-primary-600">0</span> terpilih)
                                </label>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button type="submit" class="btn btn-sm btn-success-600 text-white radius-8 px-16 py-8 d-inline-flex align-items-center gap-2 fw-semibold shadow-xs btn-bulk-belum" disabled onclick="$('#targetStatusBelum').val('Terlaksana'); return confirm('Ubah status agenda yang dipilih menjadi Terlaksana?');">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-base"></iconify-icon> Tandai Terlaksana
                                </button>
                            </div>
                        </div>

                        <!-- Desktop Table -->
                        <div class="table-responsive d-none d-md-block">
                            <table class="table bordered-table align-middle w-100" id="agendaTableBelum">
                                <thead>
                                    <tr>
                                        <th style="width: 20px;" class="text-center">
                                            <input type="checkbox" class="form-check-input check-all-belum cursor-pointer">
                                        </th>
                                        <th>Hari, Tanggal & Jadwal</th>
                                        <th>Rombel & Mapel</th>
                                        <th class="text-center" style="width: 140px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($agendas_belum)): ?>
                                        <?php foreach ($agendas_belum as $row): ?>
                                            <?php
                                            $is_past_date = ($row->tanggal < $today_str);
                                            $is_today     = ($row->tanggal === $today_str);
                                            $is_late      = false;

                                            if ($is_past_date) {
                                                $is_late = true;
                                            } elseif ($is_today && !empty($row->jam_mulai) && $now_time > $row->jam_mulai) {
                                                $is_late = true;
                                            }
                                            $mm = $this->perangkat_model->checkAgendaJadwalMismatch($row);
                                            ?>
                                            <tr>
                                                <td class="text-center">
                                                    <input type="checkbox" name="agenda_ids[]" value="<?php echo $row->id_agenda; ?>" class="form-check-input check-item-belum cursor-pointer">
                                                </td>
                                                <td>
                                                    <div class="mb-1">
                                                        <?php if ($row->tanggal === $today_str): ?>
                                                            <span class="badge bg-warning-50 text-warning-700 radius-4 me-1 fw-bold">HARI INI</span>
                                                        <?php elseif ($row->tanggal === date('Y-m-d', strtotime('+1 day'))): ?>
                                                            <span class="badge bg-info-50 text-info-700 radius-4 me-1 fw-bold">BESOK</span>
                                                        <?php endif; ?><br>
                                                        <span class="fw-semibold text-primary-light"><?php echo html_escape($row->hari) ?>,</span>
                                                        <span class="text-xs text-secondary-light"><?php echo date('d M Y', strtotime($row->tanggal)) ?></span>
                                                    </div>

                                                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                                        <?php if (!empty($row->jam_mulai)): ?>
                                                            <span class="fw-bold text-primary-900 text-xs">
                                                                <?php echo html_escape($row->jam_mulai) ?> - <?php echo html_escape($row->jam_selesai) ?> WIB
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="text-xs text-neutral-400">Belum diatur</span>
                                                        <?php endif; ?>
                                                    </div>

                                                    <div>
                                                        <?php if (!empty($mm['is_mismatch'])): ?>
                                                            <?php $lbl = (($mm['mismatch_type'] ?? '') === 'time') ? 'Jam KBM Tidak Sesuai' : 'Hari Tidak Sesuai'; ?>
                                                            <span class="badge bg-warning-focus text-warning-main px-10 py-4 radius-4 d-inline-flex align-items-center gap-1 mb-1" title="<?php echo html_escape($mm['reason']) ?>">
                                                                <iconify-icon icon="solar:danger-triangle-bold" class="text-xs"></iconify-icon> <?php echo $lbl; ?>
                                                            </span><br>
                                                        <?php endif; ?>
                                                        <?php if ($is_late): ?>
                                                            <span class="badge bg-danger-focus text-danger-main px-10 py-4 radius-4 d-inline-flex align-items-center gap-1" title="Jadwal mengajar telah lewat tetapi belum dilaksanakan">
                                                                <iconify-icon icon="solar:danger-triangle-bold" class="text-xs"></iconify-icon> Terlambat
                                                            </span>
                                                        <?php elseif ($row->status === 'Libur'): ?>
                                                            <span class="badge bg-danger-focus text-danger-main px-10 py-4 radius-4">Libur KBM</span>
                                                        <?php else: ?>
                                                            <span class="badge bg-neutral-200 text-neutral-700 px-10 py-4 radius-4">Belum Dilaksanakan</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>

                                                <td>
                                                    <span class="badge bg-primary-50 text-primary-600 radius-4 mb-4 d-inline-block"><?php echo html_escape((!empty($row->nama_tingkat) ? $row->nama_tingkat . ' - ' : '') . $row->nama_rombel) ?></span>
                                                    <div class="fw-semibold text-neutral-800 text-sm"><?php echo html_escape($row->nama_mapel) ?></div>
                                                    <span class="badge bg-info-100 text-info-600 radius-4">Pert. Ke-<?php echo $row->pertemuan_ke ?></span>
                                                </td>

                                                <td class="text-center">
                                                    <?php $detail_route = (logged('role') == '1') ? 'perangkat_pembelajaran/agenda_detail/' : 'guru/agenda_detail/'; ?>
                                                    <a href="<?php echo url($detail_route . $row->id_agenda) ?>" class="btn btn-sm btn-success-600 text-white radius-8 px-14 py-8 d-inline-flex align-items-center gap-1 fw-semibold shadow-xs">
                                                        <iconify-icon icon="solar:play-circle-bold" class="text-lg"></iconify-icon> Buka
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Mobile Accordion -->
                        <div class="d-block d-md-none">
                            <?php if (!empty($agendas_belum)): ?>
                                <div class="accordion custom-accordion" id="accordionAgendaBelumMobile">
                                    <?php foreach ($agendas_belum as $i => $row): ?>
                                        <?php
<<<<<<< HEAD
                                        $is_past_date = ($row->tanggal < $today_str);
                                        $is_today     = ($row->tanggal === $today_str);
                                        $is_late      = false;

                                        if ($is_past_date) {
                                            $is_late = true;
                                        } elseif ($is_today && !empty($row->jam_mulai) && $now_time > $row->jam_mulai) {
                                            $is_late = true;
                                        }
                                        $mm_mob = $this->perangkat_model->checkAgendaJadwalMismatch($row);
                                        $accordionId = "collapseAgendaBelum" . $row->id_agenda;
                                        $headingId   = "headingAgendaBelum" . $row->id_agenda;
                                        $searchableText = strtolower(html_escape($row->hari . ' ' . date('d M Y', strtotime($row->tanggal)) . ' ' . $row->nama_mapel . ' ' . $row->nama_rombel));
                                        ?>
                                        <div class="accordion-item border radius-8 mb-12 mobile-agenda-card" data-search="<?php echo $searchableText; ?>">
                                            <h2 class="accordion-header" id="<?php echo $headingId; ?>">
                                                <button class="accordion-button collapsed px-16 py-12 text-sm fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo $accordionId; ?>" aria-expanded="false">
                                                    <div class="d-flex flex-column gap-1 w-100 me-12">
                                                        <div class="d-flex align-items-center justify-content-between">
                                                            <div class="d-flex align-items-center gap-2">
                                                                <input type="checkbox" name="agenda_ids[]" value="<?php echo $row->id_agenda; ?>" class="form-check-input check-item-belum cursor-pointer" onclick="event.stopPropagation();">
                                                                <span class="text-primary-600 fw-bold"><?php echo html_escape($row->nama_mapel); ?></span>
                                                            </div>
                                                            <div style="position: relative;right: 35px;top: 15px;">
                                                                <?php if (!empty($mm_mob['is_mismatch'])): ?>
                                                                    <span class="badge bg-warning-focus text-warning-main px-8 py-2 radius-4 text-xs me-1">⚠️ Hari Mismatch</span>
                                                                <?php endif; ?>
                                                                <?php if ($is_late): ?>
                                                                    <span class="badge bg-danger-focus text-danger-main px-8 py-2 radius-4 text-xs">Terlambat</span>
                                                                <?php else: ?>
                                                                    <span class="badge bg-warning-50 text-warning-700 px-8 py-2 radius-4 text-xs">Belum</span>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                        <div class="d-flex align-items-center gap-12 text-xs text-secondary-light mt-4">
                                                            <span><?php echo html_escape($row->hari) ?>, <?php echo date('d M Y', strtotime($row->tanggal)) ?></span>
                                                        </div>
                                                        <div class="d-flex align-items-center gap-12 text-xs text-secondary-light mt-4">
                                                            <span><?php echo html_escape((!empty($row->nama_tingkat) ? $row->nama_tingkat . ' - ' : '') . $row->nama_rombel) ?></span>
=======
                                        $mm = $this->perangkat_model->checkAgendaJadwalMismatch($row);
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="mb-1">
                                                    <?php if ($row->tanggal === $today_str): ?>
                                                        <span class="badge bg-warning-50 text-warning-700 radius-4 me-1 fw-bold">HARI INI</span>
                                                    <?php elseif ($row->tanggal === date('Y-m-d', strtotime('+1 day'))): ?>
                                                        <span class="badge bg-info-50 text-info-700 radius-4 me-1 fw-bold">BESOK</span>
                                                    <?php endif; ?><br>
                                                    <span class="fw-semibold text-primary-light"><?php echo html_escape($row->hari) ?>,</span>
                                                    <span class="text-xs text-secondary-light"><?php echo date('d M Y', strtotime($row->tanggal)) ?></span>
                                                </div>

                                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                                    <?php if (!empty($row->jam_mulai)): ?>
                                                        <span class="fw-bold text-primary-900 text-xs">
                                                            <?php echo html_escape($row->jam_mulai) ?> - <?php echo html_escape($row->jam_selesai) ?> WIB
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-xs text-neutral-400">Belum diatur</span>
                                                    <?php endif; ?>
                                                </div>

                                                <div>
                                                    <?php if (!empty($mm['is_mismatch'])): ?>
                                                        <?php $lbl = (($mm['mismatch_type'] ?? '') === 'time') ? 'Jam KBM Tidak Sesuai' : 'Hari Tidak Sesuai'; ?>
                                                        <span class="badge bg-warning-focus text-warning-main px-10 py-4 radius-4 d-inline-flex align-items-center gap-1 mb-1" title="<?php echo html_escape($mm['reason']) ?>">
                                                            <iconify-icon icon="solar:danger-triangle-bold" class="text-xs"></iconify-icon> <?php echo $lbl; ?>
                                                        </span><br>
                                                    <?php endif; ?>
                                                    <?php if ($row->status === 'Libur'): ?>
                                                        <span class="badge bg-danger-focus text-danger-main px-10 py-4 radius-4">Libur KBM</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-neutral-200 text-neutral-700 px-10 py-4 radius-4">Belum Dilaksanakan</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>

                                            <td>
                                                <span class="badge bg-primary-50 text-primary-600 radius-4 mb-4 d-inline-block"><?php echo html_escape((!empty($row->nama_tingkat) ? $row->nama_tingkat . ' - ' : '') . $row->nama_rombel) ?></span>
                                                <div class="fw-semibold text-neutral-800 text-sm"><?php echo html_escape($row->nama_mapel) ?></div>
                                                <span class="badge bg-info-100 text-info-600 radius-4">Pert. Ke-<?php echo $row->pertemuan_ke ?></span>
                                            </td>

                                            <td class="text-center">
                                                <?php $detail_route = (logged('role') == '1') ? 'perangkat_pembelajaran/agenda_detail/' : 'guru/agenda_detail/'; ?>
                                                <a href="<?php echo url($detail_route . $row->id_agenda) ?>" class="btn btn-sm btn-success-600 text-white radius-8 px-14 py-8 d-inline-flex align-items-center gap-1 fw-semibold shadow-xs">
                                                    <iconify-icon icon="solar:play-circle-bold" class="text-lg"></iconify-icon> Buka
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Accordion -->
                    <div class="d-block d-md-none">
                        <?php if (!empty($agendas_belum)): ?>
                            <div class="accordion custom-accordion" id="accordionAgendaBelumMobile">
                                <?php foreach ($agendas_belum as $i => $row): ?>
                                    <?php
                                    $mm_mob = $this->perangkat_model->checkAgendaJadwalMismatch($row);
                                    $accordionId = "collapseAgendaBelum" . $row->id_agenda;
                                    $headingId   = "headingAgendaBelum" . $row->id_agenda;
                                    $searchableText = strtolower(html_escape($row->hari . ' ' . date('d M Y', strtotime($row->tanggal)) . ' ' . $row->nama_mapel . ' ' . $row->nama_rombel));
                                    ?>
                                    <div class="accordion-item border radius-8 mb-12 mobile-agenda-card" data-search="<?php echo $searchableText; ?>">
                                        <h2 class="accordion-header" id="<?php echo $headingId; ?>">
                                            <button class="accordion-button collapsed px-16 py-12 text-sm fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo $accordionId; ?>" aria-expanded="false">
                                                <div class="d-flex flex-column gap-1 w-100 me-12">
                                                    <div class="d-flex align-items-center justify-content-between">
                                                        <span class="text-primary-600 fw-bold"><?php echo html_escape($row->nama_mapel); ?></span>
                                                        <div style="position: relative;right: 35px;top: 15px;">
                                                            <?php if (!empty($mm_mob['is_mismatch'])): ?>
                                                                <span class="badge bg-warning-focus text-warning-main px-8 py-2 radius-4 text-xs me-1">⚠️ Hari Mismatch</span>
                                                            <?php endif; ?>
                                                            <span class="badge bg-warning-50 text-warning-700 px-8 py-2 radius-4 text-xs">Belum</span>
>>>>>>> 121d19a47276aaa91cc0dca339c9dfbb18d1ddea
                                                        </div>
                                                    </div>
                                                </button>
                                            </h2>
                                            <div id="<?php echo $accordionId; ?>" class="accordion-collapse collapse" aria-labelledby="<?php echo $headingId; ?>" data-bs-parent="#accordionAgendaBelumMobile">
                                                <div class="accordion-body p-16 bg-neutral-50 radius-bottom-8">
                                                    <div class="row gy-2 text-xs mb-12">
                                                        <div class="col-6">
                                                            <span class="text-secondary-light d-block mb-2">Rombel</span>
                                                            <span class="fw-semibold text-primary-light"><?php echo html_escape((!empty($row->nama_tingkat) ? $row->nama_tingkat . ' - ' : '') . $row->nama_rombel); ?></span>
                                                        </div>
                                                        <div class="col-6">
                                                            <span class="text-secondary-light d-block mb-2">Pertemuan</span>
                                                            <span class="fw-semibold text-primary-light">Pert. Ke-<?php echo $row->pertemuan_ke; ?></span>
                                                        </div>
                                                        <div class="col-12 mt-8">
                                                            <span class="text-secondary-light d-block mb-2">Waktu KBM</span>
                                                            <span class="fw-bold text-primary-900"><?php echo !empty($row->jam_mulai) ? html_escape($row->jam_mulai . ' - ' . $row->jam_selesai . ' WIB') : 'Belum diatur'; ?></span>
                                                        </div>
                                                    </div>

                                                    <div class="mt-16 pt-12 border-top">
                                                        <?php $detail_route = (logged('role') == '1') ? 'perangkat_pembelajaran/agenda_detail/' : 'guru/agenda_detail/'; ?>
                                                        <a href="<?php echo url($detail_route . $row->id_agenda) ?>" class="btn btn-success-600 btn-sm text-white radius-8 w-100 d-flex align-items-center justify-content-center gap-2 py-8 fw-semibold">
                                                            <iconify-icon icon="solar:play-circle-bold" class="text-lg"></iconify-icon> Buka Agenda & Presensi
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
<<<<<<< HEAD
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-24 text-secondary-light">
                                    <p class="text-sm">Tidak ada agenda belum dilaksanakan.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </form>
=======
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-24 text-secondary-light">
                                <p class="text-sm">Tidak ada agenda aktif/hari ini yang belum dilaksanakan.</p>
                            </div>
                        <?php endif; ?>
                    </div>
>>>>>>> 121d19a47276aaa91cc0dca339c9dfbb18d1ddea
                </div>

                <!-- TAB 2: TERLAMBAT (TANGGAL SUDAH BERLALU) -->
                <div class="tab-pane fade" id="tab-agenda-terlambat" role="tabpanel">
                    <!-- Desktop Table -->
                    <div class="table-responsive d-none d-md-block">
                        <table class="table bordered-table align-middle w-100" id="agendaTableTerlambat">
                            <thead>
                                <tr>
                                    <th>Hari, Tanggal & Jadwal</th>
                                    <th>Rombel & Mapel</th>
                                    <th class="text-center" style="width: 140px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($agendas_terlambat)): ?>
                                    <?php foreach ($agendas_terlambat as $row): ?>
                                        <?php
                                        $mm = $this->perangkat_model->checkAgendaJadwalMismatch($row);
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="mb-1">
                                                    <span class="fw-semibold text-primary-light"><?php echo html_escape($row->hari) ?>,</span>
                                                    <span class="text-xs text-secondary-light"><?php echo date('d M Y', strtotime($row->tanggal)) ?></span>
                                                </div>

                                                <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                                    <?php if (!empty($row->jam_mulai)): ?>
                                                        <span class="fw-bold text-primary-900 text-xs">
                                                            <?php echo html_escape($row->jam_mulai) ?> - <?php echo html_escape($row->jam_selesai) ?> WIB
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-xs text-neutral-400">Belum diatur</span>
                                                    <?php endif; ?>
                                                </div>

                                                <div>
                                                    <?php if (!empty($mm['is_mismatch'])): ?>
                                                        <?php $lbl = (($mm['mismatch_type'] ?? '') === 'time') ? 'Jam KBM Tidak Sesuai' : 'Hari Tidak Sesuai'; ?>
                                                        <span class="badge bg-warning-focus text-warning-main px-10 py-4 radius-4 d-inline-flex align-items-center gap-1 mb-1" title="<?php echo html_escape($mm['reason']) ?>">
                                                            <iconify-icon icon="solar:danger-triangle-bold" class="text-xs"></iconify-icon> <?php echo $lbl; ?>
                                                        </span><br>
                                                    <?php endif; ?>
                                                    <span class="badge bg-danger-focus text-danger-main px-10 py-4 radius-4 d-inline-flex align-items-center gap-1" title="Tanggal pelaksanaan agenda telah berlalu tetapi belum dilaksanakan">
                                                        <iconify-icon icon="solar:danger-triangle-bold" class="text-xs"></iconify-icon> Terlambat
                                                    </span>
                                                </div>
                                            </td>

                                            <td>
                                                <span class="badge bg-primary-50 text-primary-600 radius-4 mb-4 d-inline-block"><?php echo html_escape((!empty($row->nama_tingkat) ? $row->nama_tingkat . ' - ' : '') . $row->nama_rombel) ?></span>
                                                <div class="fw-semibold text-neutral-800 text-sm"><?php echo html_escape($row->nama_mapel) ?></div>
                                                <span class="badge bg-info-100 text-info-600 radius-4">Pert. Ke-<?php echo $row->pertemuan_ke ?></span>
                                            </td>

                                            <td class="text-center">
                                                <?php $detail_route = (logged('role') == '1') ? 'perangkat_pembelajaran/agenda_detail/' : 'guru/agenda_detail/'; ?>
                                                <a href="<?php echo url($detail_route . $row->id_agenda) ?>" class="btn btn-sm btn-success-600 text-white radius-8 px-14 py-8 d-inline-flex align-items-center gap-1 fw-semibold shadow-xs">
                                                    <iconify-icon icon="solar:play-circle-bold" class="text-lg"></iconify-icon> Buka
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Accordion -->
                    <div class="d-block d-md-none">
                        <?php if (!empty($agendas_terlambat)): ?>
                            <div class="accordion custom-accordion" id="accordionAgendaTerlambatMobile">
                                <?php foreach ($agendas_terlambat as $i => $row): ?>
                                    <?php
                                    $mm_mob = $this->perangkat_model->checkAgendaJadwalMismatch($row);
                                    $accordionId = "collapseAgendaTerlambat" . $row->id_agenda;
                                    $headingId   = "headingAgendaTerlambat" . $row->id_agenda;
                                    $searchableText = strtolower(html_escape($row->hari . ' ' . date('d M Y', strtotime($row->tanggal)) . ' ' . $row->nama_mapel . ' ' . $row->nama_rombel));
                                    ?>
                                    <div class="accordion-item border radius-8 mb-12 mobile-agenda-card" data-search="<?php echo $searchableText; ?>">
                                        <h2 class="accordion-header" id="<?php echo $headingId; ?>">
                                            <button class="accordion-button collapsed px-16 py-12 text-sm fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo $accordionId; ?>" aria-expanded="false">
                                                <div class="d-flex flex-column gap-1 w-100 me-12">
                                                    <div class="d-flex align-items-center justify-content-between">
                                                        <span class="text-primary-600 fw-bold"><?php echo html_escape($row->nama_mapel); ?></span>
                                                        <div style="position: relative;right: 35px;top: 15px;">
                                                            <?php if (!empty($mm_mob['is_mismatch'])): ?>
                                                                <span class="badge bg-warning-focus text-warning-main px-8 py-2 radius-4 text-xs me-1">⚠️ Hari Mismatch</span>
                                                            <?php endif; ?>
                                                            <span class="badge bg-danger-focus text-danger-main px-8 py-2 radius-4 text-xs">Terlambat</span>
                                                        </div>
                                                    </div>
                                                    <div class="d-flex align-items-center gap-12 text-xs text-secondary-light mt-4">
                                                        <span><?php echo html_escape($row->hari) ?>, <?php echo date('d M Y', strtotime($row->tanggal)) ?></span>
                                                    </div>
                                                    <div class="d-flex align-items-center gap-12 text-xs text-secondary-light mt-4">
                                                        <span><?php echo html_escape((!empty($row->nama_tingkat) ? $row->nama_tingkat . ' - ' : '') . $row->nama_rombel) ?></span>
                                                    </div>
                                                </div>
                                            </button>
                                        </h2>
                                        <div id="<?php echo $accordionId; ?>" class="accordion-collapse collapse" aria-labelledby="<?php echo $headingId; ?>" data-bs-parent="#accordionAgendaTerlambatMobile">
                                            <div class="accordion-body p-16 bg-neutral-50 radius-bottom-8">
                                                <div class="row gy-2 text-xs mb-12">
                                                    <div class="col-6">
                                                        <span class="text-secondary-light d-block mb-2">Rombel</span>
                                                        <span class="fw-semibold text-primary-light"><?php echo html_escape((!empty($row->nama_tingkat) ? $row->nama_tingkat . ' - ' : '') . $row->nama_rombel); ?></span>
                                                    </div>
                                                    <div class="col-6">
                                                        <span class="text-secondary-light d-block mb-2">Pertemuan</span>
                                                        <span class="fw-semibold text-primary-light">Pert. Ke-<?php echo $row->pertemuan_ke; ?></span>
                                                    </div>
                                                    <div class="col-12 mt-8">
                                                        <span class="text-secondary-light d-block mb-2">Waktu KBM</span>
                                                        <span class="fw-bold text-primary-900"><?php echo !empty($row->jam_mulai) ? html_escape($row->jam_mulai . ' - ' . $row->jam_selesai . ' WIB') : 'Belum diatur'; ?></span>
                                                    </div>
                                                </div>

                                                <div class="mt-16 pt-12 border-top">
                                                    <?php $detail_route = (logged('role') == '1') ? 'perangkat_pembelajaran/agenda_detail/' : 'guru/agenda_detail/'; ?>
                                                    <a href="<?php echo url($detail_route . $row->id_agenda) ?>" class="btn btn-success-600 btn-sm text-white radius-8 w-100 d-flex align-items-center justify-content-center gap-2 py-8 fw-semibold">
                                                        <iconify-icon icon="solar:play-circle-bold" class="text-lg"></iconify-icon> Buka Agenda & Presensi
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="text-center py-24 text-secondary-light">
                                <p class="text-sm">Tidak ada agenda terlambat.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- TAB 3: SUDAH DILAKSANAKAN -->
                <div class="tab-pane fade" id="tab-agenda-sudah" role="tabpanel">
                    <form action="<?php echo $bulk_status_url; ?>" method="POST" id="formBulkSudah">
                        <input type="hidden" name="target_status" id="targetStatusSudah" value="Belum">

                        <!-- Bulk Action Toolbar -->
                        <div class="bulk-action-bar p-12 mb-16 radius-8 bg-neutral-50 border d-flex align-items-center justify-content-between flex-wrap gap-2 shadow-xs">
                            <div class="d-flex align-items-center gap-2">
                                <input type="checkbox" class="form-check-input check-all-sudah cursor-pointer" id="checkAllSudahMain">
                                <label for="checkAllSudahMain" class="form-check-label fw-semibold text-sm mb-0 cursor-pointer">
                                    Pilih Semua (<span class="count-selected-sudah fw-bold text-warning-600">0</span> terpilih)
                                </label>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button type="submit" class="btn btn-sm btn-warning-600 text-white radius-8 px-16 py-8 d-inline-flex align-items-center gap-2 fw-semibold shadow-xs btn-bulk-sudah" disabled onclick="$('#targetStatusSudah').val('Belum'); return confirm('Ubah status agenda yang dipilih menjadi Belum Dilaksanakan?');">
                                    <iconify-icon icon="solar:clock-circle-bold" class="text-base"></iconify-icon> Tandai Belum Terlaksana
                                </button>
                            </div>
                        </div>

                        <!-- Desktop Table -->
                        <div class="table-responsive d-none d-md-block">
                            <table class="table bordered-table align-middle w-100" id="agendaTableSudah">
                                <thead>
                                    <tr>
                                        <th style="width: 40px;" class="text-center">
                                            <input type="checkbox" class="form-check-input check-all-sudah cursor-pointer">
                                        </th>
                                        <th>Hari, Tanggal & Jadwal</th>
                                        <th>Rombel & Mapel</th>
                                        <th class="text-center" style="width: 140px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($agendas_sudah)): ?>
                                        <?php foreach ($agendas_sudah as $row): ?>
                                            <tr>
                                                <td class="text-center">
                                                    <input type="checkbox" name="agenda_ids[]" value="<?php echo $row->id_agenda; ?>" class="form-check-input check-item-sudah cursor-pointer">
                                                </td>
                                                <td>
                                                    <div class="mb-1">
                                                        <?php if ($row->tanggal === $today_str): ?>
                                                            <span class="badge bg-warning-50 text-warning-700 radius-4 me-1 fw-bold">HARI INI</span>
                                                        <?php elseif ($row->tanggal === date('Y-m-d', strtotime('+1 day'))): ?>
                                                            <span class="badge bg-info-50 text-info-700 radius-4 me-1 fw-bold">BESOK</span>
                                                        <?php endif; ?><br>
                                                        <span class="fw-semibold text-primary-light"><?php echo html_escape($row->hari) ?>,</span>
                                                        <span class="text-xs text-secondary-light"><?php echo date('d M Y', strtotime($row->tanggal)) ?></span>
                                                    </div>

                                                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                                        <?php if (!empty($row->jam_mulai)): ?>
                                                            <span class="fw-bold text-primary-900 text-xs">
                                                                <?php echo html_escape($row->jam_mulai) ?> - <?php echo html_escape($row->jam_selesai) ?> WIB
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="text-xs text-neutral-400">Belum diatur</span>
                                                        <?php endif; ?>
                                                    </div>

                                                    <div>
                                                        <span class="badge bg-success-focus text-success-main px-10 py-4 radius-4">Terlaksana</span>
                                                    </div>
                                                </td>

                                                <td>
                                                    <span class="badge bg-primary-50 text-primary-600 radius-4 mb-4 d-inline-block"><?php echo html_escape((!empty($row->nama_tingkat) ? $row->nama_tingkat . ' - ' : '') . $row->nama_rombel) ?></span>
                                                    <div class="fw-semibold text-neutral-800 text-sm"><?php echo html_escape($row->nama_mapel) ?></div>
                                                    <span class="badge bg-info-100 text-info-600 radius-4">Pert. Ke-<?php echo $row->pertemuan_ke ?></span>
                                                </td>

                                                <td class="text-center">
                                                    <?php $detail_route = (logged('role') == '1') ? 'perangkat_pembelajaran/agenda_detail/' : 'guru/agenda_detail/'; ?>
                                                    <a href="<?php echo url($detail_route . $row->id_agenda) ?>" class="btn btn-sm btn-outline-primary radius-8 px-14 py-8 d-inline-flex align-items-center gap-1 fw-semibold shadow-xs">
                                                        <iconify-icon icon="solar:eye-bold" class="text-lg"></iconify-icon> Detail
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Mobile Accordion -->
                        <div class="d-block d-md-none">
                            <?php if (!empty($agendas_sudah)): ?>
                                <div class="accordion custom-accordion" id="accordionAgendaSudahMobile">
                                    <?php foreach ($agendas_sudah as $i => $row): ?>
                                        <?php
                                        $accordionId = "collapseAgendaSudah" . $row->id_agenda;
                                        $headingId   = "headingAgendaSudah" . $row->id_agenda;
                                        $searchableText = strtolower(html_escape($row->hari . ' ' . date('d M Y', strtotime($row->tanggal)) . ' ' . $row->nama_mapel . ' ' . $row->nama_rombel));
                                        ?>
                                        <div class="accordion-item border radius-8 mb-12 mobile-agenda-card" data-search="<?php echo $searchableText; ?>">
                                            <h2 class="accordion-header" id="<?php echo $headingId; ?>">
                                                <button class="accordion-button collapsed px-16 py-12 text-sm fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#<?php echo $accordionId; ?>" aria-expanded="false">
                                                    <div class="d-flex flex-column gap-1 w-100 me-12">
                                                        <div class="d-flex align-items-center justify-content-between">
                                                            <div class="d-flex align-items-center gap-2">
                                                                <input type="checkbox" name="agenda_ids[]" value="<?php echo $row->id_agenda; ?>" class="form-check-input check-item-sudah cursor-pointer" onclick="event.stopPropagation();">
                                                                <span class="text-primary-600 fw-bold"><?php echo html_escape($row->nama_mapel); ?></span>
                                                            </div>
                                                            <span class="badge bg-success-focus text-success-main px-8 py-2 radius-4 text-xs" style="position: relative;right: 35px;top: 15px;">Terlaksana</span>
                                                        </div>
                                                        <div class="d-flex align-items-center gap-12 text-xs text-secondary-light mt-4">
                                                            <span><?php echo html_escape($row->hari) ?>, <?php echo date('d M Y', strtotime($row->tanggal)) ?></span>
                                                        </div>
                                                        <div class="d-flex align-items-center gap-12 text-xs text-secondary-light mt-4">
                                                            <span><?php echo html_escape((!empty($row->nama_tingkat) ? $row->nama_tingkat . ' - ' : '') . $row->nama_rombel) ?></span>
                                                        </div>
                                                    </div>
                                                </button>
                                            </h2>
                                            <div id="<?php echo $accordionId; ?>" class="accordion-collapse collapse" aria-labelledby="<?php echo $headingId; ?>" data-bs-parent="#accordionAgendaSudahMobile">
                                                <div class="accordion-body p-16 bg-neutral-50 radius-bottom-8">
                                                    <div class="row gy-2 text-xs mb-12">
                                                        <div class="col-6">
                                                            <span class="text-secondary-light d-block mb-2">Rombel</span>
                                                            <span class="fw-semibold text-primary-light"><?php echo html_escape((!empty($row->nama_tingkat) ? $row->nama_tingkat . ' - ' : '') . $row->nama_rombel); ?></span>
                                                        </div>
                                                        <div class="col-6">
                                                            <span class="text-secondary-light d-block mb-2">Pertemuan</span>
                                                            <span class="fw-semibold text-primary-light">Pert. Ke-<?php echo $row->pertemuan_ke; ?></span>
                                                        </div>
                                                        <div class="col-12 mt-8">
                                                            <span class="text-secondary-light d-block mb-2">Waktu KBM</span>
                                                            <span class="fw-bold text-primary-900"><?php echo !empty($row->jam_mulai) ? html_escape($row->jam_mulai . ' - ' . $row->jam_selesai . ' WIB') : 'Belum diatur'; ?></span>
                                                        </div>
                                                    </div>

                                                    <div class="mt-16 pt-12 border-top">
                                                        <?php $detail_route = (logged('role') == '1') ? 'perangkat_pembelajaran/agenda_detail/' : 'guru/agenda_detail/'; ?>
                                                        <a href="<?php echo url($detail_route . $row->id_agenda) ?>" class="btn btn-outline-primary btn-sm radius-8 w-100 d-flex align-items-center justify-content-center gap-2 py-8 fw-semibold">
                                                            <iconify-icon icon="solar:eye-bold" class="text-lg"></iconify-icon> Detail Agenda
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <div class="text-center py-24 text-secondary-light">
                                    <p class="text-sm">Belum ada agenda yang terlaksana.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Sync All Agenda dengan Jadwal Master -->
<div class="modal fade" id="modalSyncAllJadwal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content radius-12 border-0 shadow-lg">
            <div class="modal-header bg-warning-600 text-white py-14 px-20">
                <h6 class="modal-title text-white mb-0 d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:calendar-minimalistic-bold" class="text-xl"></iconify-icon>
                    Sesuaikan Semua Agenda dengan Jadwal Master
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <?php echo form_open(url((logged('role') == '1' ? 'perangkat_pembelajaran' : 'guru') . '/sync_all_agenda_jadwal')); ?>
            <input type="hidden" name="id_mapel" value="<?php echo html_escape($selected_mapel ?? '') ?>">
            <input type="hidden" name="id_rombel" value="<?php echo html_escape($selected_rombel ?? '') ?>">

            <div class="modal-body p-20">
                <div class="text-center mb-16">
                    <div class="w-56-px h-56-px bg-warning-50 text-warning-600 radius-circle d-inline-flex align-items-center justify-content-center mx-auto mb-12">
                        <iconify-icon icon="solar:calendar-minimalistic-bold" style="font-size: 28px;"></iconify-icon>
                    </div>
                    <h6 class="mb-4 text-primary-900 fw-bold">Sinkronkan Seluruh Agenda KBM?</h6>
                    <p class="text-xs text-secondary-light mb-0">Tindakan ini akan menyelaraskan jam masuk dan jam keluar seluruh agenda pembelajaran KBM dengan Jadwal Master KBM secara massal.</p>
                </div>

                <div class="p-12 radius-8 bg-neutral-50 border text-xs text-neutral-800">
                    <iconify-icon icon="solar:shield-check-bold" class="text-success-600 me-1"></iconify-icon>
                    <strong>Keutuhan Data Terjamin:</strong> Seluruh rincian Materi Pembelajaran, Kegiatan KBM, Catatan Evaluasi, Berkas Media, dan Presensi Kehadiran Siswa <strong>dijamin tetap aman dan tidak akan berubah</strong>.
                </div>
            </div>

            <div class="modal-footer bg-neutral-50 px-20 py-12">
                <button type="button" class="btn btn-secondary radius-8 px-16" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning-600 text-white radius-8 px-16">Ya, Sesuaikan Semua Agenda</button>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>

<script>
$(document).ready(function() {
    // Filter Bertingkat: Mapel -> Rombel
    $('#filter-mapel').on('change', function() {
        var selectedMapel = $(this).val();
        $('#filter-rombel option').each(function() {
            var mapelId = $(this).data('mapel');
            if (!selectedMapel || !mapelId || mapelId == selectedMapel) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
        $('#filter-rombel').val('');
    });

    if ($('#agendaTableBelum').length > 0) {
        $('#agendaTableBelum').DataTable({
            pageLength: 25,
            order: [],
            columnDefs: [
                { orderable: false, targets: [0, 3] }
            ]
        });
    }

    if ($('#agendaTableTerlambat').length > 0) {
        $('#agendaTableTerlambat').DataTable({
            pageLength: 25,
            order: [],
            columnDefs: [
                { orderable: false, targets: 2 }
            ]
        });
    }

    if ($('#agendaTableSudah').length > 0) {
        $('#agendaTableSudah').DataTable({
            pageLength: 25,
            order: [],
            columnDefs: [
                { orderable: false, targets: [0, 3] }
            ]
        });
    }

    // Bulk Select Handlers: Tab Belum
    function updateBulkBelumState() {
        var checkedCount = $('#formBulkBelum .check-item-belum:checked').length;
        var totalCount = $('#formBulkBelum .check-item-belum').length;
        $('.count-selected-belum').text(checkedCount);
        $('.btn-bulk-belum').prop('disabled', checkedCount === 0);
        $('.check-all-belum').prop('checked', totalCount > 0 && checkedCount === totalCount);
    }

    $(document).on('change', '.check-all-belum', function() {
        var isChecked = $(this).is(':checked');
        $('.check-all-belum').prop('checked', isChecked);
        $('#formBulkBelum .check-item-belum').prop('checked', isChecked);
        updateBulkBelumState();
    });

    $(document).on('change', '#formBulkBelum .check-item-belum', function() {
        updateBulkBelumState();
    });

    // Bulk Select Handlers: Tab Sudah
    function updateBulkSudahState() {
        var checkedCount = $('#formBulkSudah .check-item-sudah:checked').length;
        var totalCount = $('#formBulkSudah .check-item-sudah').length;
        $('.count-selected-sudah').text(checkedCount);
        $('.btn-bulk-sudah').prop('disabled', checkedCount === 0);
        $('.check-all-sudah').prop('checked', totalCount > 0 && checkedCount === totalCount);
    }

    $(document).on('change', '.check-all-sudah', function() {
        var isChecked = $(this).is(':checked');
        $('.check-all-sudah').prop('checked', isChecked);
        $('#formBulkSudah .check-item-sudah').prop('checked', isChecked);
        updateBulkSudahState();
    });

    $(document).on('change', '#formBulkSudah .check-item-sudah', function() {
        updateBulkSudahState();
    });

    // Handle Hash on Load to switch active tab
    if (window.location.hash) {
        var targetTab = window.location.hash;
        if (targetTab === '#tab-agenda-sudah') {
            $('#tab-sudah-btn').tab('show');
        } else if (targetTab === '#tab-agenda-belum') {
            $('#tab-belum-btn').tab('show');
        }
    }

    // Real-time Search untuk Accordion Mobile Agenda Pembelajaran
    $('#mobileAgendaSearch').on('keyup input', function() {
        let q = $(this).val().toLowerCase().trim();

        $('.mobile-agenda-card').each(function() {
            let text = $(this).attr('data-search') || '';
            if (text.indexOf(q) !== -1) {
                $(this).removeClass('d-none');
            } else {
                $(this).addClass('d-none');
            }
        });
    });
});
</script>
