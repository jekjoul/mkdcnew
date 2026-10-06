<?php include viewPath('includes/header'); ?>

<?php
$active_tab = $this->input->get('tab') ?: 'kbm';
?>

<div class="dashboard-main-body">
    <!-- Breadcrumb & Flash Message -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0">Ceklis Jam Mengajar KBM</h6>
            <span class="text-secondary-light text-sm">Ceklis Harian KBM Per Rombel, Guru Masuk, Status Mengajar, & Presensi Fingerprint</span>
        </div>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="<?php echo url('penggajian') ?>" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:wallet-money-bold" class="icon text-lg"></iconify-icon>
                    Penggajian
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium text-secondary-light">Ceklis KBM Harian</li>
        </ul>
    </div>

    <?php if ($this->session->flashdata('alert')): ?>
        <div class="alert alert-<?php echo $this->session->flashdata('alert_type') ?: 'info'; ?> alert-dismissible fade show" role="alert">
            <?php echo $this->session->flashdata('alert'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <!-- Navigasi Tab Utama -->
    <div class="card border mb-20">
        <div class="card-body p-2">
            <ul class="nav nav-pills gap-2" id="ceklisTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <a class="nav-link px-20 py-10 radius-8 <?php echo ($active_tab === 'kbm') ? 'active' : ''; ?>" href="<?php echo url('penggajian/ceklis_harian?tab=kbm&id_pembelajaran=' . $id_pembelajaran . '&tanggal=' . $tanggal); ?>">
                        <iconify-icon icon="solar:book-bookmark-bold" class="me-1 text-lg"></iconify-icon>
                        1. Ceklis Jam Mengajar KBM (Format Hari & Tanggal)
                    </a>
                </li>
                <li class="nav-item" role="presentation">
                    <a class="nav-link px-20 py-10 radius-8 <?php echo ($active_tab === 'kehadiran') ? 'active' : ''; ?>" href="<?php echo url('penggajian/ceklis_harian?tab=kehadiran&tanggal=' . $tanggal); ?>">
                        <iconify-icon icon="solar:fingerprint-bold" class="me-1 text-lg"></iconify-icon>
                        2. Kehadiran Fingerprint (Transport) & Literasi
                    </a>
                </li>
            </ul>
        </div>
    </div>

    <?php if ($active_tab === 'kbm'): ?>
        <!-- ===================================================================
             TAB 1: CEKLIS KBM PER ROMBEL DENGAN KOLOM HARI DAN TANGGAL
             =================================================================== -->

        <!-- Filter Rombel & Tanggal -->
        <div class="card border mb-20 bg-neutral-100">
            <div class="card-body p-3">
                <form action="<?php echo url('penggajian/ceklis_harian'); ?>" method="GET" class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <input type="hidden" name="tab" value="kbm">
                    
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <div>
                            <label class="form-label fw-bold text-xs mb-1 d-block text-dark">PILIH ROMBEL / KELAS (AKTIF):</label>
                            <select name="id_pembelajaran" class="form-select form-select-sm fw-bold text-primary-600 w-auto" onchange="this.form.submit()">
                                <option value="0" <?php echo ($id_pembelajaran === 0) ? 'selected' : ''; ?>>-- Semua Rombel Aktif (Semua Lembaga) --</option>
                                <?php 
                                $cur_lembaga = '';
                                foreach ($rombel_list as $rb): 
                                    $lembaga_lbl = $rb->nama_lembaga_singkat ?: ($rb->bentuk_pendidikan ?: 'SMP');
                                ?>
                                    <option value="<?php echo $rb->id_pembelajaran; ?>" <?php echo ($rb->id_pembelajaran == $id_pembelajaran) ? 'selected' : ''; ?>>
                                        [<?php echo html_escape($lembaga_lbl); ?>] Kelas <?php echo html_escape($rb->nama_rombel); ?> (Tingkat <?php echo $rb->nama_tingkat; ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label class="form-label fw-bold text-xs mb-1 d-block text-dark">PILIH TANGGAL:</label>
                            <div class="d-flex align-items-center gap-2">
                                <input type="date" name="tanggal" class="form-control form-control-sm w-auto" value="<?php echo $tanggal; ?>" onchange="this.form.submit()">
                                <span class="badge bg-primary-100 text-primary-600 fs-13 px-12 py-6 radius-4">
                                    Hari: <strong><?php echo $hari; ?></strong>
                                </span>
                            </div>
                        </div>

                        <div class="align-self-end">
                            <button type="submit" class="btn btn-sm btn-primary-600 radius-4 px-16 py-7">
                                Tampilkan Jadwal
                            </button>
                        </div>
                    </div>

                    <?php
                    // Ambil tarif lembaga aktif
                    $selected_rb = null;
                    if ($id_pembelajaran > 0) {
                        foreach ($rombel_list as $rb) {
                            if ($rb->id_pembelajaran == $id_pembelajaran) {
                                $selected_rb = $rb;
                                break;
                            }
                        }
                    }
                    $active_id_lem = $selected_rb ? $selected_rb->id_lembaga : 1;
                    $active_lem_kode = $this->gaji_model->resolve_kode_lembaga($active_id_lem);
                    $active_rate_kbm = $this->gaji_model->get_rate_kbm_by_lembaga($active_id_lem, $tarif);
                    ?>
                    <div class="d-flex flex-wrap align-items-center gap-2 text-xs">
                        <span class="badge bg-light text-dark border py-6 px-10">Lembaga: <strong><?php echo strtoupper($active_lem_kode); ?></strong></span>
                        <span class="badge bg-primary-50 text-primary-700 border border-primary-200 py-6 px-10">
                            <iconify-icon icon="solar:calendar-date-bold" class="align-middle text-primary-600"></iconify-icon>
                            Versi Jadwal: <strong><?php echo html_escape($jadwal_header->nama_jadwal ?? 'Jadwal Utama'); ?></strong>
                            <?php if (!empty($jadwal_header->tanggal_mulai_efektif)): ?>
                                (Efektif: <?php echo date('d/m/Y', strtotime($jadwal_header->tanggal_mulai_efektif)); ?><?php echo !empty($jadwal_header->tanggal_akhir_efektif) ? ' s.d ' . date('d/m/Y', strtotime($jadwal_header->tanggal_akhir_efektif)) : ' s.d Seterusnya'; ?>)
                            <?php endif; ?>
                        </span>
                        <?php if (!empty($is_tanggal_lampau)): ?>
                            <span class="badge bg-success-50 text-success-700 border border-success-200 py-6 px-10" title="Tanggal ini berada sebelum tanggal mulai efektif jadwal aktif terbaru, sehingga terkunci memakai versi jadwal yang sah saat itu.">
                                <iconify-icon icon="solar:shield-check-bold" class="align-middle text-success-600"></iconify-icon>
                                Pencatatan Historis Terkunci
                            </span>
                        <?php endif; ?>
                        <span class="badge bg-success-100 text-success-700 border border-success-200 py-6 px-10">FULL: Masuk (Rp <?php echo number_format($active_rate_kbm['rate_jam_hadir'], 0, ',', '.'); ?>)</span>
                        <span class="badge bg-warning-100 text-warning-700 border border-warning-200 py-6 px-10">TUGAS: Bagi 2 (Rp <?php echo number_format($active_rate_kbm['rate_jam_titip_guru'], 0, ',', '.'); ?>)</span>
                        <span class="badge bg-info-100 text-info-700 border border-info-200 py-6 px-10">INVAL: Diganti Penuh (Rp <?php echo number_format($active_rate_kbm['rate_jam_inval_penuh'], 0, ',', '.'); ?>)</span>
                    </div>
                </form>
            </div>
        </div>

        <?php if (empty($jadwal_kbm)): ?>
            <div class="card p-5 text-center">
                <iconify-icon icon="solar:calendar-minimalistic-broken" class="text-secondary-light text-5xl mb-2"></iconify-icon>
                <h6 class="text-secondary-light mb-1">Tidak Ada Jadwal KBM pada Hari <?php echo $hari; ?></h6>
                <p class="text-muted text-sm">Tidak ditemukan slot pelajaran aktif untuk pilihan rombel pada hari <?php echo $hari; ?> (<?php echo date('d-m-Y', strtotime($tanggal)); ?>).</p>
            </div>
        <?php else: ?>

            <?php if (!empty($total_perbedaan) && $total_perbedaan > 0): ?>
                <div class="alert alert-warning border border-warning-300 bg-warning-50 text-dark p-16 radius-8 mb-20 shadow-xs">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="w-44-px h-44-px rounded-circle bg-warning-200 text-warning-900 d-flex align-items-center justify-content-center flex-shrink-0 fs-4">
                                <iconify-icon icon="solar:danger-triangle-bold"></iconify-icon>
                            </div>
                            <div>
                                <h6 class="text-warning-900 fw-bold mb-1 fs-14">
                                    Terdapat Perbedaan Jadwal Aktif dengan Ceklis KBM (<?php echo $total_perbedaan; ?> Slot Berbeda)
                                </h6>
                                <p class="text-secondary-light text-xs mb-0">
                                    Ada perubahan pengampu atau mapel di Jadwal Master. Slot yang <strong>sudah dihitung tidak akan berubah atau dihapus</strong>. Perubahan hanya berlaku untuk slot yang <strong>belum dihitung</strong>.
                                </p>
                            </div>
                        </div>
                        <button type="button" class="btn btn-warning text-dark fw-bold px-16 py-8 radius-6 d-flex align-items-center gap-2 shadow-xs" data-bs-toggle="modal" data-bs-target="#modalSesuaikanJadwal">
                            <iconify-icon icon="solar:restart-bold" class="fs-15"></iconify-icon>
                            Sesuaikan dengan Jadwal
                        </button>
                    </div>
                </div>
            <?php endif; ?>

            <form action="<?php echo url('penggajian/ceklis_harian_simpan'); ?>" method="POST" id="formCeklisKbm" onsubmit="return prepareKbmSubmit()">
                <input type="hidden" name="tab_type" value="kbm">
                <input type="hidden" name="id_pembelajaran" value="<?php echo $id_pembelajaran; ?>">
                <input type="hidden" name="tanggal" value="<?php echo $tanggal; ?>">

                <!-- TOP CONTROL BAR -->
                <div class="card border mb-20 shadow-xs radius-8 bg-neutral-100">
                    <div class="card-body p-16 d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <span class="fw-bold text-dark text-uppercase fs-14">
                                Form Ceklis KBM - Hari <?php echo $hari; ?>, Tanggal <?php echo date('d-m-Y', strtotime($tanggal)); ?>
                                <?php if ($id_pembelajaran > 0): ?>
                                    <span class="text-primary-600 ms-1">
                                        (<?php 
                                        foreach ($rombel_list as $rb) {
                                            if ($rb->id_pembelajaran == $id_pembelajaran) {
                                                echo html_escape('Kelas ' . $rb->nama_rombel . ' / ' . $rb->nama_tingkat);
                                                break;
                                            }
                                        }
                                        ?>)
                                    </span>
                                <?php endif; ?>
                            </span>
                            <span class="badge bg-primary-600 text-white ms-1"><?php echo count($jadwal_kbm); ?> Slot JP KBM</span>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-success radius-6 px-14 py-8 d-flex align-items-center gap-1 shadow-xs fw-semibold" onclick="setAllFull()">
                                <iconify-icon icon="solar:check-circle-bold" class="fs-15"></iconify-icon> Tandai Semua FULL
                            </button>
                            <button type="submit" class="btn btn-sm btn-primary-600 radius-6 px-18 py-8 d-flex align-items-center gap-2 shadow-xs fw-semibold">
                                <iconify-icon icon="solar:diskette-bold" class="fs-15"></iconify-icon>
                                Simpan Ceklis KBM
                            </button>
                        </div>
                    </div>
                </div>

                <!-- ============================================================
                     1. TAMPILAN DESKTOP: FORMAT TABEL LENGKAP (d-none d-lg-block)
                     ============================================================ -->
                <div class="card border mb-24 shadow-sm d-none d-lg-block kbm-desk-container">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-bordered table-kbm-custom align-middle mb-0">
                                <thead>
                                    <tr class="text-center align-middle bg-neutral-300 text-dark fw-bold">
                                        <th width="80" class="border-dark-subtle">HARI</th>
                                        <th width="110" class="border-dark-subtle">TANGGAL</th>
                                        <th width="65" class="border-dark-subtle">JAM KE-</th>
                                        <?php if ($id_pembelajaran === 0): ?>
                                            <th width="120" class="border-dark-subtle">KELAS</th>
                                        <?php endif; ?>
                                        <th width="140" class="border-dark-subtle">MAPEL</th>
                                        <th width="220" class="border-dark-subtle">GURU MAPEL SEHARUSNYA</th>
                                        <th width="240" class="border-dark-subtle bg-neutral-200">GURU MASUK</th>
                                        <th width="130" class="border-dark-subtle bg-neutral-200">STATUS</th>
                                        <th width="150" class="border-dark-subtle text-center">STATUS HITUNG</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($jadwal_kbm as $idx => $row): ?>
                                        <?php
                                        $cur_status    = $row->status_format ?? 'FULL';
                                        $cur_ptk_masuk = $row->id_ptk_masuk ?? $row->id_ptk_asli;
                                        $is_calculated = !empty($row->is_saved);
                                        $row_style     = $is_calculated ? 'background-color: #d1e7dd !important;' : '';
                                        $td_bg_class   = $is_calculated ? '' : 'bg-neutral-50';
                                        $is_guru_asli  = ((string)$cur_ptk_masuk === (string)$row->id_ptk_asli);
                                        ?>
                                        <tr style="<?php echo $row_style; ?>">
                                            <!-- Kolom HARI -->
                                            <td class="text-center fw-bold border-dark-subtle fs-13 text-uppercase text-dark <?php echo $td_bg_class; ?>">
                                                <?php echo $row->hari; ?>
                                            </td>

                                            <!-- Kolom TANGGAL -->
                                            <td class="text-center fw-medium border-dark-subtle fs-12 text-nowrap text-secondary-light <?php echo $td_bg_class; ?>">
                                                <?php echo date('d/m/Y', strtotime($tanggal)); ?>
                                            </td>

                                            <!-- Hidden identity inputs untuk desktop -->
                                            <input type="hidden" name="kbm[<?php echo $idx; ?>][id_jadwal]" value="<?php echo $row->id_jadwal; ?>">
                                            <input type="hidden" name="kbm[<?php echo $idx; ?>][id_pembelajaran]" value="<?php echo $row->id_pembelajaran; ?>">
                                            <input type="hidden" name="kbm[<?php echo $idx; ?>][id_mapel]" value="<?php echo $row->id_mapel; ?>">
                                            <input type="hidden" name="kbm[<?php echo $idx; ?>][slot_ke]" value="<?php echo $row->slot_ke; ?>">
                                            <input type="hidden" name="kbm[<?php echo $idx; ?>][id_ptk_asli]" value="<?php echo $row->id_ptk_asli; ?>">
                                            <input type="hidden" name="kbm[<?php echo $idx; ?>][catatan]" value="<?php echo html_escape($row->catatan); ?>">

                                            <!-- Kolom JAM KE- -->
                                            <td class="text-center fw-bold border-dark-subtle fs-13 <?php echo $td_bg_class; ?>">
                                                <?php echo $row->slot_ke; ?>
                                            </td>

                                            <!-- Kolom KELAS (jika semua rombel ditampilkan) -->
                                            <?php if ($id_pembelajaran === 0): ?>
                                                <td class="border-dark-subtle fw-semibold text-dark text-xs">
                                                    <span class="badge bg-neutral-200 text-neutral-800 me-1"><?php echo html_escape($row->nama_lembaga ?: 'SMP'); ?></span>
                                                    <?php echo html_escape($row->nama_rombel); ?> (<?php echo $row->nama_tingkat; ?>)
                                                </td>
                                            <?php endif; ?>

                                            <!-- Kolom MAPEL -->
                                            <td class="border-dark-subtle fw-bold text-dark text-uppercase text-xs" title="<?php echo html_escape($row->nama_mapel); ?>">
                                                <?php echo html_escape($row->kode_mapel); ?>
                                                <div class="text-muted fw-normal text-truncate" style="max-width: 130px; font-size: 10px;">
                                                    <?php echo html_escape($row->nama_mapel); ?>
                                                </div>
                                            </td>

                                            <!-- Kolom GURU MAPEL SEHARUSNYA -->
                                            <td class="border-dark-subtle text-xs">
                                                <strong class="text-dark d-block text-truncate" style="max-width: 210px;">
                                                    <?php echo html_escape($row->nama_ptk_asli); ?>
                                                </strong>
                                                <div class="text-xs text-muted"><?php echo html_escape($row->penugasan_asli ?: 'Guru'); ?></div>
                                                <?php if (!empty($row->has_difference)): ?>
                                                    <div class="mt-1">
                                                        <span class="badge bg-warning-100 text-warning-800 border border-warning-300 text-wrap d-inline-flex align-items-center gap-1" style="font-size: 10px; font-weight: 500;" title="<?php echo html_escape($row->diff_text); ?>">
                                                            <iconify-icon icon="solar:danger-triangle-bold" class="text-warning"></iconify-icon>
                                                            Jadwal Aktif: <?php echo html_escape($row->diff_text); ?>
                                                        </span>
                                                    </div>
                                                <?php endif; ?>
                                            </td>

                                            <!-- Kolom GURU MASUK -->
                                            <td class="border-dark-subtle p-1">
                                                <select name="kbm[<?php echo $idx; ?>][id_ptk_masuk]" id="guru_masuk_desk_<?php echo $idx; ?>" class="form-select form-select-sm select-guru-masuk bg-white" data-idx="<?php echo $idx; ?>" data-mode="desk" data-ptk-asli="<?php echo $row->id_ptk_asli; ?>" onchange="onGuruMasukChange(this)">
                                                    <?php foreach ($all_ptk as $p): ?>
                                                        <option value="<?php echo $p->id_ptk; ?>" <?php echo ($cur_ptk_masuk == $p->id_ptk) ? 'selected' : ''; ?>>
                                                            <?php echo html_escape($p->nama_ptk); ?> (<?php echo $p->penugasan; ?>)
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>

                                            <!-- Kolom STATUS -->
                                            <td class="border-dark-subtle p-1">
                                                <select name="kbm[<?php echo $idx; ?>][status]" id="status_desk_<?php echo $idx; ?>" class="form-select form-select-sm select-kbm-status <?php echo ($cur_status === 'TUGAS') ? 'bg-warning-50 border-warning text-warning-900' : (($cur_status === 'INVAL') ? 'bg-info-50 border-info text-info-900' : (($cur_status === 'KOSONG') ? 'bg-danger-50 border-danger text-danger-900' : 'bg-success-50 border-success text-success-900')); ?>" data-idx="<?php echo $idx; ?>" data-mode="desk" onchange="onKbmStatusChange(this)">
                                                    <?php if ($is_guru_asli): ?>
                                                        <option value="FULL" <?php echo ($cur_status === 'FULL') ? 'selected' : ''; ?>>FULL</option>
                                                        <option value="KOSONG" <?php echo ($cur_status === 'KOSONG') ? 'selected' : ''; ?>>KOSONG</option>
                                                        <option value="LIBUR" <?php echo ($cur_status === 'LIBUR') ? 'selected' : ''; ?>>LIBUR</option>
                                                    <?php else: ?>
                                                        <option value="TUGAS" <?php echo ($cur_status === 'TUGAS' || $cur_status === 'FULL') ? 'selected' : ''; ?>>TUGAS</option>
                                                        <option value="INVAL" <?php echo ($cur_status === 'INVAL') ? 'selected' : ''; ?>>INVAL</option>
                                                    <?php endif; ?>
                                                </select>
                                            </td>

                                            <!-- Kolom STATUS HITUNG -->
                                            <td class="border-dark-subtle text-center p-2">
                                                <?php if ($is_calculated): ?>
                                                    <span class="badge bg-success-600 text-white px-10 py-6 radius-4 d-inline-flex align-items-center gap-1 shadow-xs">
                                                        <iconify-icon icon="solar:check-circle-bold"></iconify-icon> Sudah Dihitung
                                                    </span>
                                                    <?php if (!empty($row->has_difference)): ?>
                                                        <div class="text-muted mt-1" style="font-size: 10px;" title="Slot tersimpan sebelum perubahan jadwal. Data historis dipertahankan.">
                                                            <iconify-icon icon="solar:lock-bold" class="text-success"></iconify-icon> Terkunci (Riwayat Aman)
                                                        </div>
                                                    <?php endif; ?>
                                                <?php else: ?>
                                                    <span class="badge bg-neutral-200 text-dark px-10 py-6 radius-4 d-inline-flex align-items-center gap-1">
                                                        <iconify-icon icon="solar:clock-circle-bold" class="text-secondary-light"></iconify-icon> Belum Dihitung
                                                    </span>
                                                    <?php if (!empty($row->has_difference)): ?>
                                                        <div class="text-warning mt-1 fw-medium" style="font-size: 10px;">
                                                            <iconify-icon icon="solar:info-circle-bold"></iconify-icon> Jadwal Terbaru
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- ============================================================
                     2. TAMPILAN MOBILE: FORMAT CARD PER ITEM (d-block d-lg-none)
                     ============================================================ -->
                <div class="d-block d-lg-none kbm-mob-container mb-24">
                    <div class="row g-3">
                        <?php foreach ($jadwal_kbm as $idx => $row): ?>
                            <?php
                            $cur_status    = $row->status_format ?? 'FULL';
                            $cur_ptk_masuk = $row->id_ptk_masuk ?? $row->id_ptk_asli;
                            $is_calculated = !empty($row->is_saved);
                            $is_guru_asli  = ((string)$cur_ptk_masuk === (string)$row->id_ptk_asli);

                            $card_border_class = $is_calculated ? 'border-success-300' : 'border-neutral-200';
                            $card_bg_style     = $is_calculated ? 'background-color: #f6fcf8 !important; border-left: 5px solid #198754 !important;' : 'background-color: #ffffff !important; border-left: 5px solid #64748b !important;';
                            $header_bg_class   = $is_calculated ? 'bg-success-50 border-bottom border-success-200' : 'bg-neutral-50 border-bottom border-neutral-200';
                            $badge_slot_class  = $is_calculated ? 'bg-success-600' : 'bg-primary-600';
                            ?>
                            <div class="col-12">
                                <div class="card h-100 shadow-sm border radius-12 overflow-hidden card-kbm-item <?php echo $card_border_class; ?>" style="<?php echo $card_bg_style; ?>">
                                    
                                    <!-- Hidden identity inputs untuk mobile -->
                                    <input type="hidden" name="kbm[<?php echo $idx; ?>][id_jadwal]" value="<?php echo $row->id_jadwal; ?>">
                                    <input type="hidden" name="kbm[<?php echo $idx; ?>][id_pembelajaran]" value="<?php echo $row->id_pembelajaran; ?>">
                                    <input type="hidden" name="kbm[<?php echo $idx; ?>][id_mapel]" value="<?php echo $row->id_mapel; ?>">
                                    <input type="hidden" name="kbm[<?php echo $idx; ?>][slot_ke]" value="<?php echo $row->slot_ke; ?>">
                                    <input type="hidden" name="kbm[<?php echo $idx; ?>][id_ptk_asli]" value="<?php echo $row->id_ptk_asli; ?>">
                                    <input type="hidden" name="kbm[<?php echo $idx; ?>][catatan]" value="<?php echo html_escape($row->catatan); ?>">

                                    <!-- Header Card Item -->
                                    <div class="card-header py-12 px-16 d-flex flex-wrap align-items-center justify-content-between gap-2 <?php echo $header_bg_class; ?>">
                                        <div class="d-flex align-items-center flex-wrap gap-2">
                                            <!-- Badge Jam Ke- -->
                                            <span class="badge <?php echo $badge_slot_class; ?> text-white fw-bold px-10 py-6 radius-6 fs-12 d-inline-flex align-items-center gap-1">
                                                <iconify-icon icon="solar:clock-circle-bold" class="fs-13"></iconify-icon>
                                                Jam Ke-<?php echo $row->slot_ke; ?>
                                            </span>

                                            <!-- Badge Kelas (jika semua rombel ditampilkan) -->
                                            <?php if ($id_pembelajaran === 0): ?>
                                                <span class="badge bg-neutral-200 text-dark fw-semibold px-8 py-5 radius-6 text-xs d-inline-flex align-items-center gap-1">
                                                    <iconify-icon icon="solar:users-group-rounded-bold" class="text-primary-600"></iconify-icon>
                                                    <?php echo html_escape($row->nama_lembaga ?: 'SMP'); ?> - <?php echo html_escape($row->nama_rombel); ?>
                                                </span>
                                            <?php endif; ?>

                                            <!-- Badge Mapel -->
                                            <span class="fw-bold text-dark text-sm d-inline-flex align-items-center gap-1" title="<?php echo html_escape($row->nama_mapel); ?>">
                                                <iconify-icon icon="solar:book-bookmark-bold" class="text-primary-600 fs-14"></iconify-icon>
                                                <?php echo html_escape($row->kode_mapel); ?>
                                                <span class="text-xs text-muted fw-normal text-truncate" style="max-width: 150px;">(<?php echo html_escape($row->nama_mapel); ?>)</span>
                                            </span>
                                        </div>

                                        <!-- Status Hitung Badge -->
                                        <div class="d-flex align-items-center gap-1">
                                            <?php if ($is_calculated): ?>
                                                <span class="badge bg-success-100 text-success-700 border border-success-300 px-10 py-5 radius-6 text-xs d-inline-flex align-items-center gap-1 fw-semibold">
                                                    <iconify-icon icon="solar:check-circle-bold" class="text-success-600"></iconify-icon>
                                                    Sudah Dihitung
                                                </span>
                                                <?php if (!empty($row->has_difference)): ?>
                                                    <span class="badge bg-neutral-200 text-secondary-light px-8 py-4 radius-6 text-2xs" title="Data riwayat tersimpan sebelum perubahan jadwal">
                                                        <iconify-icon icon="solar:lock-bold" class="text-success-600"></iconify-icon> Terkunci
                                                    </span>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="badge bg-neutral-100 text-secondary border border-neutral-300 px-10 py-5 radius-6 text-xs d-inline-flex align-items-center gap-1">
                                                    <iconify-icon icon="solar:clock-circle-bold" class="text-muted"></iconify-icon>
                                                    Belum Dihitung
                                                </span>
                                                <?php if (!empty($row->has_difference)): ?>
                                                    <span class="badge bg-warning-100 text-warning-800 border border-warning-300 px-8 py-4 radius-6 text-2xs">
                                                        <iconify-icon icon="solar:info-circle-bold"></iconify-icon> Update Jadwal
                                                    </span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <!-- Body Card Item -->
                                    <div class="card-body p-16">
                                        <div class="row g-3">
                                            <!-- Sisi Kiri: Guru Seharusnya & Info Jadwal -->
                                            <div class="col-12 col-md-5 border-end-md-dashed">
                                                <div class="pe-md-2">
                                                    <label class="text-xs fw-bold text-muted text-uppercase mb-1 d-block">
                                                        <iconify-icon icon="solar:user-bold" class="me-1 align-middle text-secondary-light"></iconify-icon>
                                                        Guru Mapel Seharusnya
                                                    </label>
                                                    <div class="fw-bold text-dark fs-13 mb-1 text-truncate" title="<?php echo html_escape($row->nama_ptk_asli); ?>">
                                                        <?php echo html_escape($row->nama_ptk_asli); ?>
                                                    </div>
                                                    <span class="badge bg-neutral-100 text-secondary-light border radius-4 px-6 py-2 text-2xs">
                                                        <?php echo html_escape($row->penugasan_asli ?: 'Guru Mapel'); ?>
                                                    </span>

                                                    <div class="mt-2 text-xs text-secondary-light d-flex align-items-center gap-2">
                                                        <span>Hari: <strong><?php echo $row->hari; ?></strong></span>
                                                        <span>•</span>
                                                        <span>Tgl: <?php echo date('d/m/Y', strtotime($tanggal)); ?></span>
                                                    </div>

                                                    <?php if (!empty($row->has_difference)): ?>
                                                        <div class="alert alert-warning py-6 px-10 radius-6 text-2xs mt-2 mb-0 border border-warning-300 bg-warning-50 text-warning-900 d-flex align-items-start gap-1">
                                                            <iconify-icon icon="solar:danger-triangle-bold" class="fs-6 mt-1 text-warning flex-shrink-0"></iconify-icon>
                                                            <div>
                                                                <strong>Perubahan Jadwal:</strong><br>
                                                                <?php echo html_escape($row->diff_text); ?>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>

                                            <!-- Sisi Kanan: Guru Masuk & Status Kehadiran (Interaktif) -->
                                            <div class="col-12 col-md-7">
                                                <div class="ps-md-1">
                                                    <div class="mb-2">
                                                        <label class="form-label fw-bold text-dark text-xs mb-1 d-flex align-items-center justify-content-between">
                                                            <span>
                                                                <iconify-icon icon="solar:user-check-bold" class="text-primary-600 me-1 align-middle"></iconify-icon>
                                                                Guru Masuk / Pengganti:
                                                            </span>
                                                        </label>
                                                        <select name="kbm[<?php echo $idx; ?>][id_ptk_masuk]" id="guru_masuk_mob_<?php echo $idx; ?>" class="form-select form-select-sm select-guru-masuk bg-white border radius-6 fs-12" data-idx="<?php echo $idx; ?>" data-mode="mob" data-ptk-asli="<?php echo $row->id_ptk_asli; ?>" onchange="onGuruMasukChange(this)">
                                                            <?php foreach ($all_ptk as $p): ?>
                                                                <option value="<?php echo $p->id_ptk; ?>" <?php echo ($cur_ptk_masuk == $p->id_ptk) ? 'selected' : ''; ?>>
                                                                    <?php echo html_escape($p->nama_ptk); ?> (<?php echo $p->penugasan; ?>)
                                                                </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>

                                                    <div>
                                                        <label class="form-label fw-bold text-dark text-xs mb-1 d-flex align-items-center justify-content-between">
                                                            <span>
                                                                <iconify-icon icon="solar:shield-check-bold" class="text-success-600 me-1 align-middle"></iconify-icon>
                                                                Status Kehadiran:
                                                            </span>
                                                            <span class="text-2xs text-muted fw-normal">(FULL / TUGAS / INVAL / KOSONG)</span>
                                                        </label>
                                                        <select name="kbm[<?php echo $idx; ?>][status]" id="status_mob_<?php echo $idx; ?>" class="form-select form-select-sm select-kbm-status radius-6 fs-12 fw-semibold <?php echo ($cur_status === 'TUGAS') ? 'bg-warning-50 border-warning text-warning-900' : (($cur_status === 'INVAL') ? 'bg-info-50 border-info text-info-900' : (($cur_status === 'KOSONG') ? 'bg-danger-50 border-danger text-danger-900' : 'bg-success-50 border-success text-success-900')); ?>" data-idx="<?php echo $idx; ?>" data-mode="mob" onchange="onKbmStatusChange(this)">
                                                            <?php if ($is_guru_asli): ?>
                                                                <option value="FULL" <?php echo ($cur_status === 'FULL') ? 'selected' : ''; ?>>FULL (Hadir Mengajar Penuh)</option>
                                                                <option value="KOSONG" <?php echo ($cur_status === 'KOSONG') ? 'selected' : ''; ?>>KOSONG (Tidak Masuk & Tanpa Tugas)</option>
                                                                <option value="LIBUR" <?php echo ($cur_status === 'LIBUR') ? 'selected' : ''; ?>>LIBUR (Hari Libur / Dispensasi)</option>
                                                            <?php else: ?>
                                                                <option value="TUGAS" <?php echo ($cur_status === 'TUGAS' || $cur_status === 'FULL') ? 'selected' : ''; ?>>TUGAS (Titip Tugas - Bagi Dua 50%:50%)</option>
                                                                <option value="INVAL" <?php echo ($cur_status === 'INVAL') ? 'selected' : ''; ?>>INVAL (Diganti Penuh - 100% Pengganti)</option>
                                                            <?php endif; ?>
                                                        </select>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Footer Card Item -->
                                    <div class="card-footer py-8 px-16 <?php echo $is_calculated ? 'bg-success-50/50' : 'bg-neutral-50'; ?> border-top text-2xs d-flex align-items-center justify-content-between">
                                        <span class="text-muted">
                                            <iconify-icon icon="solar:tag-price-bold" class="me-1 align-middle text-primary-600"></iconify-icon>
                                            Lembaga: <strong><?php echo strtoupper($row->nama_lembaga ?: $active_lem_kode); ?></strong>
                                        </span>
                                        <span class="text-muted">
                                            Slot #<?php echo ($idx + 1); ?> (ID: <?php echo $row->id_jadwal; ?>)
                                        </span>
                                    </div>

                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- BOTTOM ACTION BAR -->
                <div class="card border radius-8 p-16 bg-neutral-100 mb-24 shadow-xs">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="text-xs text-secondary-light d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:info-circle-bold" class="fs-5 text-primary-600 flex-shrink-0"></iconify-icon>
                            <div>
                                <strong>Petunjuk Status:</strong> 
                                <span class="badge bg-success-100 text-success-700 me-1">FULL: Hadir Penuh</span>
                                <span class="badge bg-warning-100 text-warning-700 me-1">TUGAS: Titip Tugas (50%:50%)</span>
                                <span class="badge bg-info-100 text-info-700 me-1">INVAL: Diganti Penuh (100%)</span>
                                <span class="badge bg-danger-100 text-danger-700">KOSONG: Tidak Mengajar</span>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary-600 px-24 py-10 radius-8 d-flex align-items-center gap-2 shadow-sm fw-semibold">
                            <iconify-icon icon="solar:diskette-bold" class="text-lg"></iconify-icon>
                            Simpan Ceklis KBM
                        </button>
                    </div>
                </div>
            </form>

        <?php endif; ?>

    <?php else: ?>
        <!-- ===================================================================
             TAB 2: KEHADIRAN FINGERPRINT (TRANSPORT) & LITERASI HARIAN
             =================================================================== -->
        <div class="card border mb-24 bg-neutral-100">
            <div class="card-body p-3">
                <form action="<?php echo url('penggajian/ceklis_harian'); ?>" method="GET" class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <input type="hidden" name="tab" value="kehadiran">
                    <input type="hidden" name="id_pembelajaran" value="<?php echo $id_pembelajaran; ?>">
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <label class="fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:calendar-bold" class="text-primary-600 text-xl"></iconify-icon>
                            Pilih Tanggal Presensi:
                        </label>
                        <input type="date" name="tanggal" class="form-control form-control-sm w-auto" value="<?php echo $tanggal; ?>" onchange="this.form.submit()">
                        <button type="submit" class="btn btn-sm btn-primary-600 radius-4 px-16">
                            Tampilkan
                        </button>
                        <span class="badge bg-primary-100 text-primary-600 fs-13 px-12 py-6 radius-4">
                            Hari: <strong><?php echo $hari; ?></strong> (<?php echo date('d M Y', strtotime($tanggal)); ?>)
                        </span>
                    </div>
                </form>
            </div>
        </div>

        <div class="card basic-data-table border">
            <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3 bg-neutral-100">
                <div>
                    <h6 class="text-dark mb-0">Kehadiran Fingerprint & Ceklis Literasi Hari <?php echo $hari; ?>, <?php echo date('d-m-Y', strtotime($tanggal)); ?></h6>
                    <span class="text-xs text-muted">Honor transport guru & pegawai otomatis ditarik dari hasil scan mesin fingerprint.</span>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-primary radius-4 px-12" onclick="setAllLiterasi(true)">
                        <iconify-icon icon="solar:check-circle-bold"></iconify-icon> Centang Semua Literasi
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary radius-4 px-12" onclick="setAllLiterasi(false)">
                        <iconify-icon icon="solar:close-circle-bold"></iconify-icon> Hapus Semua Literasi
                    </button>
                </div>
            </div>
            <div class="card-body">
                <form action="<?php echo url('penggajian/ceklis_harian_simpan'); ?>" method="POST">
                    <input type="hidden" name="tanggal" value="<?php echo $tanggal; ?>">
                    <input type="hidden" name="id_pembelajaran" value="<?php echo $id_pembelajaran; ?>">
                    <input type="hidden" name="tab_type" value="kehadiran">

                    <div class="table-responsive mb-4">
                        <table class="table bordered-table align-middle mb-0">
                            <thead class="bg-neutral-200">
                                <tr>
                                    <th width="50" class="text-center">No</th>
                                    <th>Nama PTK</th>
                                    <th>Penugasan</th>
                                    <th>Status Fingerprint Hari Ini</th>
                                    <th width="180" class="text-center">Honor Transport</th>
                                    <th width="180" class="text-center">Honor Literasi</th>
                                    <th>Catatan Kehadiran</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; foreach ($kehadiran_ptk as $idx => $p): ?>
                                    <tr>
                                        <td class="text-center"><?php echo $no++; ?></td>
                                        <td>
                                            <input type="hidden" name="kehadiran[<?php echo $idx; ?>][id_ptk]" value="<?php echo $p->id_ptk; ?>">
                                            <strong class="text-dark"><?php echo html_escape($p->nama_ptk); ?></strong>
                                            <div class="text-xs text-muted">NIY: <?php echo html_escape($p->niy ?: '-'); ?></div>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?php echo ($p->penugasan === 'TAS') ? 'warning' : 'info'; ?>-100 text-<?php echo ($p->penugasan === 'TAS') ? 'warning' : 'info'; ?>-600">
                                                <?php echo html_escape($p->penugasan); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($p->has_fingerprint && $p->info_fingerprint): ?>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="badge bg-success-100 text-success-600 px-8 py-4">
                                                        <iconify-icon icon="solar:check-circle-bold" class="me-1"></iconify-icon>
                                                        Terdeteksi Scan (<?php echo $p->info_fingerprint['total_tap']; ?>x Tap)
                                                    </span>
                                                    <span class="text-xs text-muted">
                                                        Masuk: <?php echo $p->info_fingerprint['jam_masuk']; ?> | Keluar: <?php echo $p->info_fingerprint['jam_keluar']; ?>
                                                    </span>
                                                </div>
                                            <?php else: ?>
                                                <span class="badge bg-neutral-200 text-secondary-light px-8 py-4">
                                                    <iconify-icon icon="solar:close-circle-bold" class="me-1"></iconify-icon>
                                                    Tidak Ada Rekaman Scan
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <div class="form-check d-inline-block text-start">
                                                <input class="form-check-input transport-check" type="checkbox" name="kehadiran[<?php echo $idx; ?>][hadir_transport]" value="1" id="tr_<?php echo $idx; ?>" <?php echo ($p->hadir_transport == 1) ? 'checked' : ''; ?>>
                                                <label class="form-check-label fw-semibold text-sm" for="tr_<?php echo $idx; ?>">
                                                    Dapat Transport
                                                </label>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="form-check d-inline-block text-start">
                                                <input class="form-check-input literasi-check" type="checkbox" name="kehadiran[<?php echo $idx; ?>][hadir_literasi]" value="1" id="lit_<?php echo $idx; ?>" <?php echo ($p->hadir_literasi == 1) ? 'checked' : ''; ?>>
                                                <label class="form-check-label fw-semibold text-sm" for="lit_<?php echo $idx; ?>">
                                                    Ikut Literasi (Rp <?php echo number_format($tarif['rate_literasi_default'], 0, ',', '.'); ?>)
                                                </label>
                                            </div>
                                        </td>
                                        <td>
                                            <input type="text" name="kehadiran[<?php echo $idx; ?>][catatan]" class="form-control form-control-sm" placeholder="Catatan opsional" value="<?php echo html_escape($p->catatan); ?>">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex align-items-center justify-content-between p-3 bg-neutral-100 radius-8 border">
                        <div>
                            <span class="text-secondary-light text-sm">
                                <iconify-icon icon="solar:info-circle-bold" class="me-1"></iconify-icon>
                                Data kehadiran ini akan langsung terakumulasi pada penggajian bulanan dan laporan realtime guru & pegawai.
                            </span>
                        </div>
                        <button type="submit" class="btn btn-primary-600 px-24 py-10 radius-8 d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:diskette-bold" class="text-lg"></iconify-icon>
                            Simpan Kehadiran Transport & Literasi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>

</div>

<!-- CSS Khusus Tabel Desktop & Card Mobile Ceklis KBM -->
<style>
.table-kbm-custom {
    border: 2px solid #334155 !important;
    font-size: 13px;
}
.table-kbm-custom th, .table-kbm-custom td {
    border: 1px solid #64748b !important;
}
.select-guru-masuk, .select-kbm-status {
    border-radius: 4px;
}
.select-kbm-status {
    font-weight: 600;
}
.card-kbm-item {
    transition: transform 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
}
.card-kbm-item:hover {
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08) !important;
}
.text-2xs {
    font-size: 11px !important;
}
@media (min-width: 768px) {
    .border-end-md-dashed {
        border-right: 1px dashed #cbd5e1 !important;
    }
}
</style>

<script>
function onGuruMasukChange(elem) {
    var idx = elem.getAttribute('data-idx');
    var mode = elem.getAttribute('data-mode') || 'desk'; // 'desk' atau 'mob'
    var ptkAsli = String(elem.getAttribute('data-ptk-asli') || '');
    var ptkMasuk = String(elem.value || '');
    var statusSelect = document.getElementById('status_' + mode + '_' + idx);
    if (!statusSelect) return;

    var currentVal = statusSelect.value;
    statusSelect.innerHTML = '';

    if (ptkMasuk === ptkAsli) {
        // GURU ASLI SEHARUSNYA: Pilihan HANYA FULL, KOSONG, LIBUR
        var optFull = new Option(mode === 'desk' ? 'FULL' : 'FULL (Hadir Mengajar Penuh)', 'FULL');
        var optKosong = new Option(mode === 'desk' ? 'KOSONG' : 'KOSONG (Tidak Masuk & Tanpa Tugas)', 'KOSONG');
        var optLibur = new Option(mode === 'desk' ? 'LIBUR' : 'LIBUR (Hari Libur / Dispensasi)', 'LIBUR');

        statusSelect.add(optFull);
        statusSelect.add(optKosong);
        statusSelect.add(optLibur);

        if (currentVal === 'KOSONG' || currentVal === 'LIBUR') {
            statusSelect.value = currentVal;
        } else {
            statusSelect.value = 'FULL';
        }
    } else {
        // GURU LAIN / TAS (PENGGANTI): Pilihan HANYA TUGAS atau INVAL
        var optTugas = new Option(mode === 'desk' ? 'TUGAS' : 'TUGAS (Titip Tugas - Bagi Dua 50%:50%)', 'TUGAS');
        var optInval = new Option(mode === 'desk' ? 'INVAL' : 'INVAL (Diganti Penuh - 100% Pengganti)', 'INVAL');

        statusSelect.add(optTugas);
        statusSelect.add(optInval);

        if (currentVal === 'INVAL') {
            statusSelect.value = 'INVAL';
        } else {
            statusSelect.value = 'TUGAS';
        }
    }

    onKbmStatusChange(statusSelect, true);

    // Sinkronkan ke pasangan seberangnya (desk <-> mob)
    var otherMode = (mode === 'desk') ? 'mob' : 'desk';
    var otherGuruSelect = document.getElementById('guru_masuk_' + otherMode + '_' + idx);
    var otherStatusSelect = document.getElementById('status_' + otherMode + '_' + idx);

    if (otherGuruSelect && otherGuruSelect.value !== ptkMasuk) {
        otherGuruSelect.value = ptkMasuk;
        if (otherStatusSelect) {
            var currStatusVal = statusSelect.value;
            otherStatusSelect.innerHTML = '';
            if (ptkMasuk === ptkAsli) {
                otherStatusSelect.add(new Option(otherMode === 'desk' ? 'FULL' : 'FULL (Hadir Mengajar Penuh)', 'FULL'));
                otherStatusSelect.add(new Option(otherMode === 'desk' ? 'KOSONG' : 'KOSONG (Tidak Masuk & Tanpa Tugas)', 'KOSONG'));
                otherStatusSelect.add(new Option(otherMode === 'desk' ? 'LIBUR' : 'LIBUR (Hari Libur / Dispensasi)', 'LIBUR'));
            } else {
                otherStatusSelect.add(new Option(otherMode === 'desk' ? 'TUGAS' : 'TUGAS (Titip Tugas - Bagi Dua 50%:50%)', 'TUGAS'));
                otherStatusSelect.add(new Option(otherMode === 'desk' ? 'INVAL' : 'INVAL (Diganti Penuh - 100% Pengganti)', 'INVAL'));
            }
            otherStatusSelect.value = currStatusVal;
            onKbmStatusChange(otherStatusSelect, true);
        }
    }
}

function onKbmStatusChange(elem, skipSync) {
    var val = elem.value;
    elem.classList.remove('bg-success-50', 'border-success', 'text-success-900', 'bg-warning-50', 'border-warning', 'text-warning-900', 'bg-info-50', 'border-info', 'text-info-900', 'bg-danger-50', 'border-danger', 'text-danger-900', 'bg-neutral-100', 'text-dark');
    if (val === 'FULL') {
        elem.classList.add('bg-success-50', 'border-success', 'text-success-900');
    } else if (val === 'TUGAS') {
        elem.classList.add('bg-warning-50', 'border-warning', 'text-warning-900');
    } else if (val === 'INVAL') {
        elem.classList.add('bg-info-50', 'border-info', 'text-info-900');
    } else if (val === 'KOSONG') {
        elem.classList.add('bg-danger-50', 'border-danger', 'text-danger-900');
    } else if (val === 'LIBUR') {
        elem.classList.add('bg-neutral-100', 'text-dark');
    }

    if (!skipSync) {
        var idx = elem.getAttribute('data-idx');
        var mode = elem.getAttribute('data-mode') || 'desk';
        var otherMode = (mode === 'desk') ? 'mob' : 'desk';
        var otherStatus = document.getElementById('status_' + otherMode + '_' + idx);
        if (otherStatus && otherStatus.value !== val) {
            otherStatus.value = val;
            onKbmStatusChange(otherStatus, true);
        }
    }
}

function setAllFull() {
    document.querySelectorAll('.select-guru-masuk').forEach(function(sel) {
        var ptkAsli = sel.getAttribute('data-ptk-asli');
        if (ptkAsli) {
            sel.value = ptkAsli;
            onGuruMasukChange(sel);
        }
    });
}

function prepareKbmSubmit() {
    var isDesktop = window.innerWidth >= 992;
    if (isDesktop) {
        // Desktop aktif: disable semua input di container mobile agar data POST bersih dari tabel desktop
        document.querySelectorAll('.kbm-mob-container input, .kbm-mob-container select').forEach(function(el) {
            el.disabled = true;
        });
        document.querySelectorAll('.kbm-desk-container input, .kbm-desk-container select').forEach(function(el) {
            el.disabled = false;
        });
    } else {
        // Mobile aktif: disable semua input di container desktop agar data POST bersih dari card mobile
        document.querySelectorAll('.kbm-desk-container input, .kbm-desk-container select').forEach(function(el) {
            el.disabled = true;
        });
        document.querySelectorAll('.kbm-mob-container input, .kbm-mob-container select').forEach(function(el) {
            el.disabled = false;
        });
    }
    return true;
}

function setAllLiterasi(checked) {
    document.querySelectorAll('.literasi-check').forEach(function(chk) {
        chk.checked = checked;
    });
}
</script>

<!-- Modal Peringatan Sesuaikan dengan Jadwal -->
<div class="modal fade" id="modalSesuaikanJadwal" tabindex="-1" aria-labelledby="modalSesuaikanJadwalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 radius-12 shadow-lg">
            <div class="modal-header bg-warning-50 border-bottom border-warning-200 py-16 px-24">
                <div class="d-flex align-items-center gap-2">
                    <div class="w-36-px h-36-px rounded-circle bg-warning-100 text-warning-800 d-flex align-items-center justify-content-center fs-5">
                        <iconify-icon icon="solar:danger-triangle-bold"></iconify-icon>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-warning-900 mb-0" id="modalSesuaikanJadwalLabel">
                            Peringatan Penyesuaian Jadwal KBM
                        </h6>
                        <span class="text-xs text-secondary-light">Konfirmasi penyesuaian ceklis dengan jadwal aktif master</span>
                    </div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-24">
                <!-- Alert Box Penjelasan Kritis Sesuai Permintaan User -->
                <div class="alert alert-danger bg-danger-50 border border-danger-200 text-dark radius-8 p-16 mb-20">
                    <div class="d-flex gap-3">
                        <iconify-icon icon="solar:shield-warning-bold" class="text-danger fs-3 flex-shrink-0 mt-1"></iconify-icon>
                        <div class="text-sm">
                            <strong class="text-danger d-block mb-1 fs-14">PERHATIAN PENTING PENGHITUNGAN GAJI:</strong>
                            <ul class="mb-0 ps-3">
                                <li class="mb-1">
                                    Data ceklis KBM yang <strong>SUDAH DIHITUNG</strong> (tersimpan) <strong>TIDAK AKAN BERUBAH ATAU DIHAPUS</strong> untuk menjaga keabsahan riwayat penggajian periode berjalan.
                                </li>
                                <li class="mb-1">
                                    Penyesuaian jadwal hanya berlaku dan akan diterapkan pada slot/ceklis yang <strong>BELUM DIHITUNG</strong>.
                                </li>
                                <li>
                                    <strong>PASTIKAN PENGHITUNGAN TELAH DILAKUKAN DENGAN BAIK</strong> sampai dengan tanggal/waktu perubahan jadwal dilakukan sebelum Anda melanjutkan penyesuaian ini.
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Tabel Ringkasan Slot Berbeda -->
                <?php if (!empty($items_perbedaan)): ?>
                    <h6 class="fw-bold text-dark fs-13 mb-10">Rincian Slot yang Berbeda dengan Jadwal Aktif:</h6>
                    <div class="table-responsive radius-8 border mb-16" style="max-height: 260px; overflow-y: auto;">
                        <table class="table table-sm table-bordered align-middle mb-0 text-xs">
                            <thead class="bg-neutral-100 text-dark fw-bold text-center">
                                <tr>
                                    <th width="45">Jam</th>
                                    <th width="110">Rombel</th>
                                    <th>Data Ceklis Tersimpan</th>
                                    <th>Jadwal Aktif Baru</th>
                                    <th width="130">Dampak</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items_perbedaan as $diff_row): ?>
                                    <?php $diff_is_calc = !empty($diff_row->is_saved); ?>
                                    <tr>
                                        <td class="text-center fw-bold"><?php echo $diff_row->slot_ke; ?></td>
                                        <td><?php echo html_escape($diff_row->nama_rombel); ?></td>
                                        <td>
                                            <strong><?php echo html_escape($diff_row->nama_ptk_asli); ?></strong>
                                            <div class="text-muted" style="font-size: 10px;"><?php echo html_escape($diff_row->nama_mapel); ?></div>
                                        </td>
                                        <td class="bg-warning-50">
                                            <strong class="text-warning-900"><?php echo html_escape($diff_row->active_ptk_nama ?: '-'); ?></strong>
                                            <div class="text-muted" style="font-size: 10px;"><?php echo html_escape($diff_row->active_mapel_nama ?: '-'); ?></div>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($diff_is_calc): ?>
                                                <span class="badge bg-success-100 text-success-700 border border-success-300 radius-4 py-4 px-8">
                                                    <iconify-icon icon="solar:lock-bold"></iconify-icon> Tetap (Aman)
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-warning-100 text-warning-800 border border-warning-300 radius-4 py-4 px-8">
                                                    <iconify-icon icon="solar:refresh-bold"></iconify-icon> Akan Disesuaikan
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <div class="form-check bg-neutral-50 p-12 radius-8 border">
                    <input class="form-check-input ms-0 me-2" type="checkbox" id="checkKonfirmasiPenyesuaian" onchange="document.getElementById('btnSubmitSesuaikan').disabled = !this.checked;">
                    <label class="form-check-label text-xs fw-semibold text-dark cursor-pointer" for="checkKonfirmasiPenyesuaian">
                        Saya memahami bahwa slot yang sudah dihitung tidak akan diubah/dihapus, dan saya telah memastikan penghitungan gaji dilakukan dengan baik sampai waktu perubahan jadwal.
                    </label>
                </div>
            </div>
            <div class="modal-footer bg-neutral-50 border-top py-12 px-24 d-flex justify-content-between">
                <button type="button" class="btn btn-sm btn-outline-secondary px-16 py-8 radius-6" data-bs-dismiss="modal">
                    Batal
                </button>
                <form action="<?php echo url('penggajian/ceklis_sesuaikan_jadwal'); ?>" method="POST" class="m-0">
                    <input type="hidden" name="id_pembelajaran" value="<?php echo $id_pembelajaran; ?>">
                    <input type="hidden" name="tanggal" value="<?php echo $tanggal; ?>">
                    <button type="submit" id="btnSubmitSesuaikan" class="btn btn-sm btn-warning text-dark fw-bold px-20 py-8 radius-6 d-inline-flex align-items-center gap-2 shadow-xs" disabled>
                        <iconify-icon icon="solar:check-read-bold" class="fs-15"></iconify-icon>
                        Ya, Sesuaikan Jadwal
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>
