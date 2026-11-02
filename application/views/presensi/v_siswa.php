<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<?php
// Formatting Judul Print Rekap Presensi Siswa
$rombel_name = trim($selected_rombel ?? '');
$rombel_upper = strtoupper($rombel_name);
if (empty($rombel_upper)) {
    $judul_rombel = "PRESENSI SISWA";
} elseif (strpos($rombel_upper, 'KELAS') === 0) {
    $judul_rombel = "PRESENSI SISWA " . $rombel_upper;
} else {
    $judul_rombel = "PRESENSI SISWA KELAS " . $rombel_upper;
}

$nama_bulan_str = '';
if (!empty($selected_month)) {
    if (!empty($bulan_list)) {
        foreach ($bulan_list as $bl) {
            if (isset($bl->bulan_tahun) && $bl->bulan_tahun === $selected_month && !empty($bl->nama_bulan)) {
                $nama_bulan_str = $bl->nama_bulan;
                break;
            }
        }
    }
    if (empty($nama_bulan_str)) {
        $b_array = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
            '04' => 'April',   '05' => 'Mei',      '06' => 'Juni',
            '07' => 'Juli',    '08' => 'Agustus',  '09' => 'September',
            '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
        ];
        $m_part = substr($selected_month, 5, 2);
        $y_part = substr($selected_month, 0, 4);
        if (isset($b_array[$m_part])) {
            $nama_bulan_str = $b_array[$m_part] . ' ' . $y_part;
        } else {
            $nama_bulan_str = $selected_month;
        }
    }
}
$judul_bulan = !empty($nama_bulan_str) ? 'BULAN ' . strtoupper($nama_bulan_str) : '';
?>

<style type="text/css">
.table-grid {
    overflow-x: auto;
    max-height: 65vh;
    border: 1px solid #e3e6f0;
    border-radius: 8px;
    background: #fff;
}
.table-grid table {
    border-collapse: separate;
    border-spacing: 0;
    width: 100%;
}
.table-grid th, .table-grid td {
    border-right: 1px solid #e3e6f0;
    border-bottom: 1px solid #e3e6f0;
    padding: 5px 7px;
    white-space: nowrap;
    text-align: center;
}
.table-grid thead th {
    position: sticky;
    top: 0;
    background: #f8f9fc;
    z-index: 10;
    font-weight: 600;
    font-size: 11px;
}
.table-grid .sticky-col-1 {
    position: sticky;
    left: 0;
    background: #f8f9fc;
    z-index: 11;
    min-width: 36px;
    width: 36px;
}
.table-grid .sticky-col-2 {
    position: sticky;
    left: 36px;
    background: #f8f9fc;
    z-index: 11;
    min-width: 160px;
    text-align: left;
}
.table-grid tbody td.sticky-col-1,
.table-grid tbody td.sticky-col-2 {
    background: #fff;
    z-index: 5;
}
.table-grid tbody td.sticky-col-2 { text-align: left; }

/* Tombol sel grid */
.cell-btn {
    border: none;
    background: transparent;
    padding: 2px 7px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: bold;
    cursor: pointer;
    min-width: 26px;
    line-height: 1.6;
}
.cell-empty   { background-color: #f1f3f5; color: #adb5bd; }
.cell-hadir   { background-color: #d4edda; color: #155724; }   /* H - Hadir Lengkap */
.cell-dhuha   { background-color: #cfe2ff; color: #084298; }   /* D - Hanya Dhuha */
.cell-dzuhur  { background-color: #fff3cd; color: #664d03; }   /* Z - Hanya Dzuhur */
.cell-sakit   { background-color: #fff3cd; color: #856404; }
.cell-izin    { background-color: #d1ecf1; color: #0c5460; }
.cell-alfa    { background-color: #f8d7da; color: #721c24; }
.cell-libur   { background-color: #e9ecef; color: #6c757d; cursor: not-allowed; }
.table-grid .cell-override { background-color: #e2d9f3; color: #432874; }
.table-grid td.cell-libur-col {
    background-color: #f8fafc;
    color: #64748b;
    vertical-align: middle;
    text-align: center;
    padding: 12px 2px;
    font-size: 11px;
    font-weight: 600;
    min-width: 32px;
}
.libur-vertical-text {
    writing-mode: vertical-rl;
    transform: rotate(180deg);
    text-align: center;
    white-space: nowrap;
    margin: 0 auto;
    letter-spacing: 0.5px;
}

/* Penanda Khusus Kolom Hari Sabtu & Minggu */
.th-day-name {
    display: block;
    font-size: 9px;
    font-weight: 700;
    line-height: 1.1;
    text-transform: uppercase;
    color: #64748b;
    margin-bottom: 1px;
}
.th-day-num {
    display: block;
    font-size: 11px;
    font-weight: 700;
    line-height: 1.2;
}
.table-grid thead th.col-sabtu {
    background: #fef3c7 !important;
    color: #b45309 !important;
    border-bottom: 2px solid #f59e0b !important;
}
.table-grid thead th.col-sabtu .th-day-name {
    color: #d97706 !important;
}
.table-grid tbody td.col-sabtu {
    background-color: #fffbeb;
    border-left: 1px solid #fde68a;
    border-right: 1px solid #fde68a;
}
.table-grid tbody td.col-sabtu .cell-empty {
    background-color: #fef3c7;
    color: #b45309;
    border: 1px dashed #fbbf24;
}
.table-grid tbody td.cell-libur-col.col-sabtu {
    background-color: #fffbeb !important;
    color: #b45309 !important;
}

.table-grid thead th.col-minggu {
    background: #fee2e2 !important;
    color: #b91c1c !important;
    border-bottom: 2px solid #ef4444 !important;
}
.table-grid thead th.col-minggu .th-day-name {
    color: #dc2626 !important;
}
.table-grid tbody td.col-minggu {
    background-color: #fef2f2;
    border-left: 1px solid #fecaca;
    border-right: 1px solid #fecaca;
}
.table-grid tbody td.col-minggu .cell-empty,
.table-grid tbody td.col-minggu .cell-libur {
    background-color: #fee2e2;
    color: #b91c1c;
    border: 1px dashed #f87171;
}
.table-grid tbody td.cell-libur-col.col-minggu {
    background-color: #fef2f2 !important;
    color: #b91c1c !important;
}
.legend-sabtu  { background-color: #fef3c7; border: 1px solid #f59e0b; }
.legend-minggu { background-color: #fee2e2; border: 1px solid #ef4444; }

/* Legenda */
.legend-box { display: inline-flex; align-items: center; gap: 6px; margin-right: 12px; font-size: 12px; }
.legend-color { width: 18px; height: 18px; border-radius: 3px; display: inline-block; }

.print-header {
    text-align: center;
    margin-bottom: 20px;
}
.print-title {
    font-size: 18px;
    font-weight: 700;
    margin-bottom: 4px;
    color: #1e293b;
}
.print-subtitle {
    font-size: 15px;
    font-weight: 600;
    margin-bottom: 0;
    color: #475569;
}
.print-keterangan {
    font-size: 11px;
    color: #475569;
    padding-top: 10px;
    border-top: 1px dashed #cbd5e1;
}

@media print {
    .sidebar-menu, .navbar, .navbar-header, .card-header, .legend-box, .legend-title, .breadcrumb, footer, .btn, .d-flex.flex-wrap.gap-2, .form-check-input, .form-check-label {
        display: none !important;
    }
    body {
        background: #fff !important;
        color: #000 !important;
        padding: 0;
        margin: 0;
    }
    .dashboard-main-body {
        padding: 0 !important;
        margin: 0 !important;
    }
    .card {
        border: none !important;
        box-shadow: none !important;
    }
    .print-header {
        display: block !important;
        margin-bottom: 15px !important;
        text-align: center !important;
    }
    .print-title {
        font-size: 14pt !important;
        font-weight: bold !important;
        color: #000 !important;
        margin-bottom: 4px !important;
    }
    .print-subtitle {
        font-size: 12pt !important;
        font-weight: bold !important;
        color: #000 !important;
        margin-bottom: 12px !important;
    }
    .print-keterangan {
        display: block !important;
        font-size: 8.5pt !important;
        color: #000 !important;
        margin-top: 10px !important;
        padding-top: 6px !important;
        border-top: 1px solid #000 !important;
        page-break-inside: avoid;
    }
    .table-grid {
        max-height: none !important;
        overflow: visible !important;
        border: none !important;
    }
    .table-grid table {
        width: 100% !important;
        border: 1px solid #000 !important;
    }
    .table-grid th, .table-grid td {
        border: 1px solid #000 !important;
        color: #000 !important;
        background: transparent !important;
        font-size: 10px !important;
    }
    .sticky-col-1, .sticky-col-2 {
        position: static !important;
        background: transparent !important;
    }
    .cell-btn {
        pointer-events: none;
    }
}
</style>

<div class="dashboard-main-body">
    <div class="row gy-4 mb-24">
        <div class="col-lg-12">

            <!-- Card Rekap Bulanan Siswa (Grid Rombel) -->
            <div class="card basic-data-table">
                <div class="card-header bg-info-600 p-16">
                    <form method="get" action="<?php echo url('presensi/siswa') ?>" class="row gy-3 align-items-center">
                        <div class="col-md-4">
                            <label class="form-label text-xs text-light mb-4 d-block">Rombongan Belajar (Rombel)</label>
                            <select class="form-select text-sm radius-8" name="rombel" required onchange="this.form.submit()">
                                <option value="">— Pilih Rombel —</option>
                                <?php foreach ($rombel_list as $rl): ?>
                                    <option value="<?php echo html_escape($rl->rombel) ?>"
                                        <?php echo ($selected_rombel ?? '') == $rl->rombel ? 'selected' : '' ?>>
                                        <?php echo html_escape($rl->rombel) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label text-xs text-light mb-4 d-block">
                                Bulan (TP. <?php echo html_escape($ta_active->tahun_pelajaran ?? '') ?> - <?php echo html_escape($ta_active->semester ?? '') ?>)
                            </label>
                            <select class="form-select text-sm radius-8" name="bulan_tahun" required onchange="this.form.submit()">
                                <option value="">— Pilih Bulan —</option>
                                <?php foreach ($bulan_list as $bl): ?>
                                    <option value="<?php echo $bl->bulan_tahun ?>"
                                        <?php echo ($selected_month ?? '') == $bl->bulan_tahun ? 'selected' : '' ?>>
                                        <?php echo html_escape($bl->nama_bulan ?? $bl->bulan_tahun) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end gap-2">
                            <button type="submit" class="btn btn-primary-600 text-sm radius-8 px-16">
                                <iconify-icon icon="solar:filter-linear" class="me-1"></iconify-icon> Tampilkan
                            </button>
                            <button type="button" onclick="printRekap()" class="btn btn-warning-600 text-sm radius-8 px-16">
                                <iconify-icon icon="solar:printer-linear" class="me-1"></iconify-icon> Cetak
                            </button>
                            <button type="button" onclick="exportExcel()" class="btn btn-success-600 text-sm radius-8 px-16">
                                <iconify-icon icon="solar:document-text-linear" class="me-1"></iconify-icon> Excel
                            </button>
                            <button type="button" data-bs-toggle="modal" data-bs-target="#modalDownloadLembaga" class="btn btn-secondary-600 text-sm radius-8 px-16">
                                <iconify-icon icon="solar:file-download-bold" class="me-1"></iconify-icon> Unduh Lembaga
                            </button>
                            <?php if (!empty($selected_rombel)): ?>
                                <button type="button" data-bs-toggle="modal" data-bs-target="#modalAksiMasal" class="btn btn-danger-600 text-sm radius-8 px-16">
                                    <iconify-icon icon="solar:users-group-rounded-bold" class="me-1"></iconify-icon> Aksi Masal
                                </button>
                            <?php endif; ?>
                        </div>
                        <div class="col-12 mt-2">
                            <div class="form-check form-switch d-inline-flex align-items-center">
                                <input class="form-check-input me-2" type="checkbox" name="show_menginduk" value="1" id="showMengindukSiswa"
                                    <?php echo (!empty($show_menginduk)) ? 'checked' : '' ?> onchange="this.form.submit()">
                                <label class="form-check-label text-xs text-light fw-medium" for="showMengindukSiswa">
                                    Tampilkan Siswa Menginduk (Kelas Jauh)
                                </label>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="card-body">
                    <!-- Header Judul Print -->
                    <?php if (!empty($selected_rombel)): ?>
                        <div class="print-header text-center mb-20">
                            <h5 class="fw-bold mb-1 text-uppercase print-title"><?php echo html_escape($judul_rombel) ?></h5>
                            <?php if (!empty($judul_bulan)): ?>
                                <h6 class="fw-bold mb-0 text-uppercase print-subtitle"><?php echo html_escape($judul_bulan) ?></h6>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Legenda -->
                    <div class="d-flex flex-wrap gap-2 mb-16 text-sm align-items-center">
                        <span class="legend-box"><span class="legend-color cell-hadir"></span> H = Hadir Lengkap</span>
                        <span class="legend-box"><span class="legend-color cell-dhuha"></span> D = Hanya Dhuha</span>
                        <span class="legend-box"><span class="legend-color cell-dzuhur"></span> Z = Hanya Dzuhur</span>
                        <span class="legend-box"><span class="legend-color cell-sakit"></span> S = Sakit</span>
                        <span class="legend-box"><span class="legend-color cell-izin"></span> I = Izin</span>
                        <span class="legend-box"><span class="legend-color cell-alfa"></span> A = Alfa</span>
                        <span class="legend-box"><span class="legend-color cell-libur"></span> L = Libur</span>
                        <span class="legend-box ms-md-2 ps-md-2 border-start"><span class="legend-color legend-sabtu"></span> Kolom Hari Sabtu</span>
                        <span class="legend-box"><span class="legend-color legend-minggu"></span> Kolom Hari Minggu</span>
                    </div>

                    <?php if (!empty($siswa_list) && !empty($tanggal_list)): ?>
                        <?php
                        $hari_indo_short = [0 => 'Min', 1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab'];
                        $hari_indo_full  = [0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu'];
                        $total_siswa = count($siswa_list);
                        $pure_holiday_map = [];
                        foreach ($tanggal_list as $t_chk) {
                            $tgl_chk = $t_chk->tanggal_absensi;
                            $is_lib = (isset($t_chk->status) && $t_chk->status == 'Libur');
                            if ($is_lib) {
                                $has_tap = false;
                                foreach ($siswa_list as $s_chk) {
                                    if (isset($presensi_matrix[$s_chk->id_siswa][$tgl_chk]) ||
                                        (!empty($s_chk->nipd) && isset($presensi_matrix_by_pin[(string)$s_chk->nipd][$tgl_chk])) ||
                                        (!empty($s_chk->pin_fingerprint) && isset($presensi_matrix_by_pin[(string)$s_chk->pin_fingerprint][$tgl_chk]))) {
                                        $has_tap = true;
                                        break;
                                    }
                                }
                                if (!$has_tap) {
                                    $pure_holiday_map[$tgl_chk] = true;
                                }
                            }
                        }
                        ?>
                        <div class="table-grid">
                            <table>
                                <thead>
                                    <tr>
                                        <th class="sticky-col-1">No</th>
                                        <th class="sticky-col-2">Nama Siswa</th>
                                        <?php foreach ($tanggal_list as $t):
                                            $ts_hdr = strtotime($t->tanggal_absensi);
                                            $dow_hdr = (int)date('w', $ts_hdr);
                                            $th_wk_class = ($dow_hdr === 6) ? 'col-sabtu' : (($dow_hdr === 0) ? 'col-minggu' : '');
                                            $day_short = $hari_indo_short[$dow_hdr] ?? '';
                                            $day_full  = $hari_indo_full[$dow_hdr] ?? '';
                                        ?>
                                            <th class="<?php echo $th_wk_class ?>" title="<?php echo $day_full . ', ' . date('d-m-Y', $ts_hdr) . ($t->keterangan ? ' – '.$t->keterangan : '') ?>">
                                                <span class="th-day-name"><?php echo $day_short ?></span>
                                                <span class="th-day-num"><?php echo date('d', $ts_hdr) ?></span>
                                            </th>
                                        <?php endforeach; ?>
                                        <th title="Hadir">H</th>
                                        <th title="Sakit">S</th>
                                        <th title="Izin">I</th>
                                        <th title="Alfa">A</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $no_s = 0; ?>
                                    <?php foreach ($siswa_list as $s): ?>
                                        <?php
                                        $h_c = 0; $s_c = 0; $i_c = 0; $a_c = 0;
                                        $row_idx = $no_s;
                                        $no_s++;
                                        ?>
                                        <tr data-user-id="<?php echo $s->id_siswa ?>">
                                            <td class="sticky-col-1 text-xs"><?php echo $no_s ?></td>
                                            <td class="sticky-col-2 text-xs fw-semibold"><?php echo html_escape($s->nama_siswa) ?></td>

                                            <?php foreach ($tanggal_list as $t):
                                                $tgl = $t->tanggal_absensi;
                                                $ts_cell = strtotime($tgl);
                                                $dow_cell = (int)date('w', $ts_cell);
                                                $td_wk_class = ($dow_cell === 6) ? 'col-sabtu' : (($dow_cell === 0) ? 'col-minggu' : '');
                                                $day_full_cell = $hari_indo_full[$dow_cell] ?? '';
                                                $is_pure_holiday = isset($pure_holiday_map[$tgl]);

                                                if ($is_pure_holiday) {
                                                    if ($row_idx === 0) {
                                                        $ket_libur = !empty($t->keterangan) ? $t->keterangan : 'Libur Akhir Pekan';
                                                        echo '<td rowspan="' . $total_siswa . '" class="cell-libur-col ' . $td_wk_class . '"><div class="libur-vertical-text">' . html_escape($ket_libur) . '</div></td>';
                                                    }
                                                    continue;
                                                }

                                                $po = isset($presensi_matrix[$s->id_siswa][$tgl]) ? $presensi_matrix[$s->id_siswa][$tgl] : null;
                                                if (!$po && !empty($s->nipd) && isset($presensi_matrix_by_pin[(string)$s->nipd][$tgl])) {
                                                    $po = $presensi_matrix_by_pin[(string)$s->nipd][$tgl];
                                                }
                                                if (!$po && !empty($s->pin_fingerprint) && isset($presensi_matrix_by_pin[(string)$s->pin_fingerprint][$tgl])) {
                                                    $po = $presensi_matrix_by_pin[(string)$s->pin_fingerprint][$tgl];
                                                }

                                                // Tentukan tampilan sel
                                                $cell_class = 'cell-empty';
                                                $cell_text  = '–';
                                                $cell_tip   = $day_full_cell . ', ' . date('d-m-Y', $ts_cell);
                                                $is_libur   = (isset($t->status) && $t->status == 'Libur');

                                                if ($po) {
                                                    if ($po->keterangan === 'Hanya Dhuha') {
                                                        $cell_class = 'cell-dhuha';
                                                        $cell_text  = 'D';
                                                        $h_c++;
                                                    } elseif ($po->keterangan === 'Hanya Dzuhur') {
                                                        $cell_class = 'cell-dzuhur';
                                                        $cell_text  = 'Z';
                                                        $h_c++;
                                                    } elseif ($po->status === 'Hadir') {
                                                        $cell_class = 'cell-hadir';
                                                        $cell_text  = 'H';
                                                        $h_c++;
                                                    } elseif ($po->status === 'Sakit') {
                                                        $cell_class = 'cell-sakit';
                                                        $cell_text  = 'S';
                                                        $s_c++;
                                                    } elseif ($po->status === 'Izin') {
                                                        $cell_class = 'cell-izin';
                                                        $cell_text  = 'I';
                                                        $i_c++;
                                                    } elseif ($po->status === 'Alfa') {
                                                        $cell_class = 'cell-alfa';
                                                        $cell_text  = 'A';
                                                        $a_c++;
                                                    } else {
                                                        $cell_class = 'cell-hadir';
                                                        $cell_text  = 'H';
                                                        $h_c++;
                                                    }
                                                    if ($po->keterangan) {
                                                        $cell_tip .= ' – ' . $po->keterangan;
                                                    }
                                                    if ($po->jam_dhuha)  $cell_tip .= ' | Dhuha: ' . $po->jam_dhuha;
                                                    if ($po->jam_dzuhur) $cell_tip .= ' | Dzuhur: ' . $po->jam_dzuhur;
                                                } elseif ($is_libur) {
                                                    $cell_class = 'cell-libur';
                                                    $cell_text  = 'L';
                                                }
                                            ?>
                                                <td class="<?php echo $td_wk_class ?>">
                                                    <?php if ($is_libur && !$po): ?>
                                                        <span class="cell-btn cell-libur"
                                                            title="Libur<?php echo !empty($t->keterangan) ? ': '.$t->keterangan : '' ?>">L</span>
                                                    <?php else: ?>
                                                        <button type="button"
                                                            class="cell-btn <?php echo $cell_class ?>"
                                                            title="<?php echo htmlspecialchars($cell_tip) ?>"
                                                            data-tipe="siswa"
                                                            data-id="<?php echo $s->id_siswa ?>"
                                                            data-nama="<?php echo htmlspecialchars($s->nama_siswa, ENT_QUOTES) ?>"
                                                            data-tanggal="<?php echo $tgl ?>"
                                                            data-status="<?php echo $po ? htmlspecialchars($po->status ?? '', ENT_QUOTES) : '' ?>"
                                                            data-keterangan="<?php echo $po ? htmlspecialchars($po->keterangan ?? '', ENT_QUOTES) : '' ?>"
                                                            data-is-libur="<?php echo $is_libur ? '1' : '0' ?>"
                                                            data-ket-libur="<?php echo htmlspecialchars($t->keterangan ?? '', ENT_QUOTES) ?>"
                                                            onclick="openEditModal(
                                                                'siswa',
                                                                '<?php echo $s->id_siswa ?>',
                                                                '<?php echo htmlspecialchars($s->nama_siswa, ENT_QUOTES) ?>',
                                                                '<?php echo $tgl ?>',
                                                                '<?php echo $po ? $po->status : '' ?>',
                                                                '<?php echo $po ? htmlspecialchars($po->keterangan ?? '', ENT_QUOTES) : '' ?>'
                                                            )">
                                                            <?php echo $cell_text ?>
                                                        </button>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; ?>

                                            <!-- Rekap -->
                                            <td class="text-xs fw-bold text-success-main col-count-h"><?php echo $h_c ?></td>
                                            <td class="text-xs fw-bold text-warning-main col-count-s"><?php echo $s_c ?></td>
                                            <td class="text-xs fw-bold text-info-main col-count-i"><?php echo $i_c ?></td>
                                            <td class="text-xs fw-bold text-danger-main col-count-a"><?php echo $a_c ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Keterangan Absen Cetak -->
                        <div class="print-keterangan mt-16 pt-12">
                            <span class="fw-bold text-dark me-2">Keterangan Absen:</span>
                            <span class="me-3"><strong>H</strong> = Hadir Lengkap</span>
                            <span class="me-3"><strong>D</strong> = Hanya Dhuha</span>
                            <span class="me-3"><strong>Z</strong> = Hanya Dzuhur</span>
                            <span class="me-3"><strong>S</strong> = Sakit</span>
                            <span class="me-3"><strong>I</strong> = Izin</span>
                            <span class="me-3"><strong>A</strong> = Alfa</span>
                            <span><strong>L</strong> = Libur</span>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-40 text-secondary-light">
                            <iconify-icon icon="solar:users-group-two-rounded-linear" style="font-size:40px" class="mb-12 d-block"></iconify-icon>
                            <p class="text-sm">Pilih Rombel dan Bulan untuk menampilkan rekap presensi.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<div class="modal fade" id="modalEditPresensi" tabindex="-1" aria-labelledby="modalEditPresensiLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" id="formPresensiModalSiswa" action="<?php echo url('presensi/simpan_manual') ?>" class="modal-content">
            <div class="modal-header bg-primary-600">
                <h6 class="modal-title text-light" id="modalEditPresensiLabel">Perbarui Presensi Manual</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="tipe_user"   id="modal_tipe_user">
                <input type="hidden" name="id_user"     id="modal_id_user">
                <input type="hidden" name="tanggal"     id="modal_tanggal">
                <input type="hidden" name="rombel"      value="<?php echo html_escape($selected_rombel ?? '') ?>">
                <input type="hidden" name="bulan_tahun" value="<?php echo html_escape($selected_month  ?? '') ?>">

                <div class="mb-16">
                    <label class="form-label text-sm fw-bold">Nama Siswa</label>
                    <input type="text" class="form-control text-sm" id="modal_nama" readonly>
                </div>
                <div class="mb-16">
                    <label class="form-label text-sm fw-bold">Tanggal</label>
                    <input type="text" class="form-control text-sm" id="modal_tanggal_fmt" readonly>
                </div>
                <div class="mb-16">
                    <label class="form-label text-sm fw-bold">Status Kehadiran</label>
                    <select class="form-select text-sm" name="status" id="modal_status" required>
                        <option value="Hadir">Hadir (Override Manual)</option>
                        <option value="Sakit">Sakit</option>
                        <option value="Izin">Izin</option>
                        <option value="Alfa">Alfa (Tanpa Keterangan)</option>
                    </select>
                </div>
                <div class="mb-0">
                    <label class="form-label text-sm fw-bold">Keterangan Tambahan</label>
                    <textarea class="form-control text-sm" name="keterangan" id="modal_keterangan"
                              rows="3" placeholder="Sakit flu, izin keluarga, dll."></textarea>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-between">
                <button type="button" class="btn btn-danger text-sm" id="btnHapusPresensiSiswa" onclick="confirmHapusPresensiSiswa()">
                    <iconify-icon icon="solar:trash-bin-trash-bold" class="me-1"></iconify-icon> Hapus Presensi
                </button>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-secondary text-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary text-sm">Simpan</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Aksi Masal Override Presensi -->
<div class="modal fade" id="modalAksiMasal" tabindex="-1" aria-labelledby="modalAksiMasalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?php echo url('presensi/override_masal') ?>" class="modal-content">
            <div class="modal-header bg-danger-600">
                <h6 class="modal-title text-light" id="modalAksiMasalLabel">Aksi Masal: Isi Kolom Kosong</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="rombel"      value="<?php echo html_escape($selected_rombel ?? '') ?>">
                <input type="hidden" name="bulan_tahun" value="<?php echo html_escape($selected_month  ?? '') ?>">

                <div class="alert alert-warning-600 text-sm p-12 radius-8 mb-16">
                    <iconify-icon icon="solar:info-circle-bold" class="me-1"></iconify-icon>
                    Aksi ini akan mendeteksi seluruh tanggal & siswa pada Rombel <strong><?php echo html_escape($selected_rombel ?? '') ?></strong> yang datanya <strong>masih kosong (belum ada riwayat presensi)</strong>, lalu mengisinya secara otomatis sesuai opsi status di bawah. Hari Minggu dan Hari Libur yang terdaftar akan dilewati secara otomatis.
                </div>

                <div class="row mb-16">
                    <div class="col-6">
                        <label class="form-label text-sm fw-bold">Dari Tanggal</label>
                        <input type="date" class="form-control text-sm" name="start_date" required
                               value="<?php echo isset($selected_month) ? $selected_month . '-01' : date('Y-m-01') ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label text-sm fw-bold">Sampai Tanggal</label>
                        <input type="date" class="form-control text-sm" name="end_date" required
                               value="<?php echo isset($selected_month) ? date('Y-m-t', strtotime($selected_month . '-01')) : date('Y-m-t') ?>">
                    </div>
                </div>

                <div class="mb-0">
                    <label class="form-label text-sm fw-bold">Status untuk Kolom Kosong</label>
                    <select class="form-select text-sm" name="status" required>
                        <option value="Hadir">Hadir</option>
                        <option value="Tanpa Keterangan">Tanpa Keterangan (Alfa)</option>
                        <option value="Sakit">Sakit</option>
                        <option value="Izin">Izin</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-secondary text-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-danger text-sm" onclick="return confirm('Apakah Anda yakin ingin memproses aksi masal ini? Data kosong pada rentang tanggal terpilih akan otomatis terisi.')">Proses Aksi Masal</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Download Presensi Per Lembaga (PDF) -->
<div class="modal fade" id="modalDownloadLembaga" tabindex="-1" aria-labelledby="modalDownloadLembagaLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="get" action="<?php echo url('presensi/download_lembaga_pdf') ?>" target="_blank" class="modal-content">
            <div class="modal-header bg-secondary-600">
                <h6 class="modal-title text-light" id="modalDownloadLembagaLabel">
                    <iconify-icon icon="solar:file-download-bold" class="me-1"></iconify-icon> Unduh Rekap Presensi Seluruh Rombel (Per Lembaga)
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info text-sm p-12 radius-8 mb-16">
                    <iconify-icon icon="solar:info-circle-bold" class="me-1"></iconify-icon>
                    Sistem akan mengunduh satu file PDF gabungan berisi seluruh Rombongan Belajar pada Lembaga yang dipilih untuk bulan terpilih (1 lembar per Rombel).
                </div>

                <div class="mb-16">
                    <label class="form-label text-sm fw-bold">Pilih Lembaga</label>
                    <select class="form-select text-sm radius-8" name="id_lembaga" required>
                        <option value="">— Pilih Lembaga —</option>
                        <?php if (!empty($lembaga_list)): ?>
                            <?php foreach ($lembaga_list as $l): ?>
                                <option value="<?php echo $l->id_lembaga ?>">
                                    <?php echo html_escape($l->nama_lembaga) . (!empty($l->nama_lembaga_singkat) ? ' (' . html_escape($l->nama_lembaga_singkat) . ')' : '') ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="mb-16">
                    <label class="form-label text-sm fw-bold">Bulan (Tahun Pelajaran Aktif)</label>
                    <select class="form-select text-sm radius-8" name="bulan_tahun" required>
                        <option value="">— Pilih Bulan —</option>
                        <?php if (!empty($bulan_list)): ?>
                            <?php foreach ($bulan_list as $bl): ?>
                                <option value="<?php echo $bl->bulan_tahun ?>"
                                    <?php echo ($selected_month ?? '') == $bl->bulan_tahun ? 'selected' : '' ?>>
                                    <?php echo html_escape($bl->nama_bulan ?? $bl->bulan_tahun) ?>
                                </option>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="mb-0">
                    <div class="form-check form-switch d-inline-flex align-items-center">
                        <input class="form-check-input me-2" type="checkbox" name="show_menginduk" value="1" id="showMengindukLembagaPdf"
                            <?php echo (!empty($show_menginduk)) ? 'checked' : '' ?>>
                        <label class="form-check-label text-xs fw-medium" for="showMengindukLembagaPdf">
                            Sertakan Siswa Menginduk (Kelas Jauh)
                        </label>
                    </div>
                </div>
            </div>
            <div class="modal-footer d-flex justify-content-end gap-2">
                <button type="button" class="btn btn-secondary text-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary text-sm">
                    <iconify-icon icon="solar:file-download-bold" class="me-1"></iconify-icon> Unduh PDF
                </button>
            </div>
        </form>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>
<script>
var presensiAlertTimeout = null;

function showPresensiAlert(type, message) {
    var existing = document.getElementById('globalAlertSection');
    if (existing) {
        existing.remove();
    }
    if (presensiAlertTimeout) {
        clearTimeout(presensiAlertTimeout);
    }

    var isSuccess = (type === 'success');
    var alertClass = isSuccess
        ? 'alert-success bg-success-100 text-success-600 border-success-200'
        : 'alert-danger bg-danger-100 text-danger-600 border-danger-200';
    var bgStyle = isSuccess
        ? 'background-color: #d1fae5 !important; color: #065f46 !important; border: 1px solid #6ee7b7 !important;'
        : 'background-color: #fee2e2 !important; color: #991b1b !important; border: 1px solid #fca5a5 !important;';
    var iconName = isSuccess ? 'akar-icons:double-check' : 'solar:danger-triangle-bold';

    var section = document.createElement('section');
    section.id = 'globalAlertSection';
    section.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 99999; max-width: 480px; width: calc(100% - 40px); pointer-events: none;';

    var alertDiv = document.createElement('div');
    alertDiv.id = 'myAlert';
    alertDiv.className = 'alert ' + alertClass + ' px-20 py-12 fw-semibold text-md radius-8 d-flex align-items-center justify-content-between shadow-lg fade show';
    alertDiv.style.cssText = 'pointer-events: auto; animation: slideInAlert 0.3s cubic-bezier(0.16, 1, 0.3, 1); ' + bgStyle;
    alertDiv.setAttribute('role', 'alert');

    var leftDiv = document.createElement('div');
    leftDiv.className = 'd-flex align-items-center gap-2';

    var iconEl = document.createElement('iconify-icon');
    iconEl.setAttribute('icon', iconName);
    iconEl.className = 'icon text-xl flex-shrink-0';

    var spanEl = document.createElement('span');
    spanEl.className = 'text-break';
    spanEl.textContent = message;

    leftDiv.appendChild(iconEl);
    leftDiv.appendChild(spanEl);

    var closeBtn = document.createElement('button');
    closeBtn.type = 'button';
    closeBtn.className = 'btn-close ms-2 flex-shrink-0';
    closeBtn.setAttribute('data-bs-dismiss', 'alert');
    closeBtn.setAttribute('aria-label', 'Close');
    closeBtn.onclick = function() {
        section.remove();
    };

    alertDiv.appendChild(leftDiv);
    alertDiv.appendChild(closeBtn);
    section.appendChild(alertDiv);
    document.body.appendChild(section);

    presensiAlertTimeout = setTimeout(function() {
        if (section && section.parentNode) {
            $(section).fadeOut(300, function() {
                section.remove();
            });
        }
    }, 5000);
}

function formatTglIndo(tanggal) {
    var parts = String(tanggal).split('-');
    if (parts.length === 3) {
        var dt = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
        var hariList = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        var namaHari = !isNaN(dt.getTime()) ? hariList[dt.getDay()] + ', ' : '';
        return namaHari + parts[2] + '-' + parts[1] + '-' + parts[0];
    }
    return tanggal;
}

function updateRowCountersSiswa($tr) {
    if (!$tr || !$tr.length) return;
    var h = 0, s = 0, i = 0, a = 0;
    $tr.find('.cell-btn').each(function() {
        var $btn = $(this);
        if ($btn.hasClass('cell-hadir') || $btn.hasClass('cell-dhuha') || $btn.hasClass('cell-dzuhur')) {
            h++;
        } else if ($btn.hasClass('cell-sakit')) {
            s++;
        } else if ($btn.hasClass('cell-izin')) {
            i++;
        } else if ($btn.hasClass('cell-alfa')) {
            a++;
        }
    });
    $tr.find('.col-count-h').text(h);
    $tr.find('.col-count-s').text(s);
    $tr.find('.col-count-i').text(i);
    $tr.find('.col-count-a').text(a);
}

function updateCellDomSiswa(idUser, tanggal, status, keterangan, isDeleted) {
    var $btn = $('.cell-btn[data-id="' + idUser + '"][data-tanggal="' + tanggal + '"]');
    if (!$btn.length) return;

    var isLibur = $btn.attr('data-is-libur') === '1';
    var ketLibur = $btn.attr('data-ket-libur') || '';
    var tglFmt = formatTglIndo(tanggal);

    $btn.removeClass('cell-empty cell-hadir cell-dhuha cell-dzuhur cell-sakit cell-izin cell-alfa cell-libur');

    if (isDeleted) {
        $btn.attr('data-status', '');
        $btn.attr('data-keterangan', '');
        if (isLibur) {
            $btn.addClass('cell-libur').text('L');
            $btn.attr('title', 'Libur' + (ketLibur ? ': ' + ketLibur : ''));
        } else {
            $btn.addClass('cell-empty').text('–');
            $btn.attr('title', tglFmt);
        }
    } else {
        $btn.attr('data-status', status || '');
        $btn.attr('data-keterangan', keterangan || '');

        var cellClass = 'cell-hadir';
        var cellText = 'H';
        if (status === 'Sakit') {
            cellClass = 'cell-sakit';
            cellText = 'S';
        } else if (status === 'Izin') {
            cellClass = 'cell-izin';
            cellText = 'I';
        } else if (status === 'Alfa') {
            cellClass = 'cell-alfa';
            cellText = 'A';
        }

        var tip = tglFmt;
        if (keterangan) {
            tip += ' – ' + keterangan;
        }
        if (status === 'Hadir') {
            tip += ' | Dhuha: 07:00:00 | Dzuhur: 12:00:00';
        }

        $btn.addClass(cellClass).text(cellText).attr('title', tip);
    }

    updateRowCountersSiswa($btn.closest('tr'));
}

function openEditModal(tipeUser, idUser, nama, tanggal, currentStatus, currentKet) {
    var $btn = $('.cell-btn[data-id="' + idUser + '"][data-tanggal="' + tanggal + '"]');
    if ($btn.length) {
        currentStatus = $btn.attr('data-status') || '';
        currentKet    = $btn.attr('data-keterangan') || '';
    }

    $('#modal_tipe_user').val(tipeUser);
    $('#modal_id_user').val(idUser);
    $('#modal_tanggal').val(tanggal);
    $('#modal_nama').val(nama);
    $('#modal_tanggal_fmt').val(formatTglIndo(tanggal));
    $('#modal_status').val(currentStatus || 'Hadir');
    $('#modal_keterangan').val(currentKet || '');

    var modalEl = document.getElementById('modalEditPresensi');
    var modalInstance = bootstrap.Modal.getOrCreateInstance(modalEl);
    modalInstance.show();
}

function simpanPresensiAjaxSiswa(closeModalOnSuccess) {
    var $form = $('#formPresensiModalSiswa');
    var $submitBtn = $form.find('button[type="submit"]');
    var origBtnHtml = $submitBtn.html();

    var idUser     = $('#modal_id_user').val();
    var tipeUser   = $('#modal_tipe_user').val();
    var tanggal    = $('#modal_tanggal').val();
    var status     = $('#modal_status').val();
    var keterangan = $('#modal_keterangan').val();

    $submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Menyimpan...');

    $.ajax({
        url: '<?php echo url('presensi/simpan_manual') ?>',
        type: 'POST',
        data: {
            is_ajax: 1,
            tipe_user: tipeUser,
            id_user: idUser,
            tanggal: tanggal,
            status: status,
            keterangan: keterangan,
            rombel: $form.find('input[name="rombel"]').val(),
            bulan_tahun: $form.find('input[name="bulan_tahun"]').val()
        },
        dataType: 'json',
        success: function(res) {
            $submitBtn.prop('disabled', false).html(origBtnHtml);
            if (res && res.status) {
                updateCellDomSiswa(idUser, tanggal, status, keterangan, false);
                showPresensiAlert('success', res.message || 'Presensi manual berhasil diperbarui.');
                if (closeModalOnSuccess) {
                    var modalEl = document.getElementById('modalEditPresensi');
                    var modalInstance = bootstrap.Modal.getInstance(modalEl);
                    if (modalInstance) modalInstance.hide();
                }
            } else {
                var errMsg = (res && res.message) ? res.message : 'Terjadi kesalahan saat menyimpan presensi.';
                showPresensiAlert('danger', errMsg);
            }
        },
        error: function(xhr) {
            $submitBtn.prop('disabled', false).html(origBtnHtml);
            var errMsg = 'Gagal menghubungi server (HTTP ' + xhr.status + ').';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errMsg = xhr.responseJSON.message;
            } else if (xhr.responseText) {
                try {
                    var parsed = JSON.parse(xhr.responseText);
                    if (parsed && parsed.message) errMsg = parsed.message;
                } catch (e) {}
            }
            showPresensiAlert('danger', errMsg);
        }
    });
}

$(document).ready(function() {
    $('#formPresensiModalSiswa').on('submit', function(e) {
        e.preventDefault();
        simpanPresensiAjaxSiswa(true);
    });

    $('#modal_status').on('change', function() {
        simpanPresensiAjaxSiswa(false);
    });
});

function confirmHapusPresensiSiswa() {
    var nama   = $('#modal_nama').val();
    var tglFmt = $('#modal_tanggal_fmt').val();
    if (!confirm('Apakah Anda yakin ingin menghapus data presensi tanggal ' + tglFmt + ' untuk ' + nama + '?')) {
        return;
    }

    var $form    = $('#formPresensiModalSiswa');
    var $delBtn  = $('#btnHapusPresensiSiswa');
    var origHtml = $delBtn.html();
    var idUser   = $('#modal_id_user').val();
    var tipeUser = $('#modal_tipe_user').val();
    var tanggal  = $('#modal_tanggal').val();

    $delBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Menghapus...');

    $.ajax({
        url: '<?php echo url('presensi/hapus_manual') ?>',
        type: 'POST',
        data: {
            is_ajax: 1,
            tipe_user: tipeUser,
            id_user: idUser,
            tanggal: tanggal,
            rombel: $form.find('input[name="rombel"]').val(),
            bulan_tahun: $form.find('input[name="bulan_tahun"]').val()
        },
        dataType: 'json',
        success: function(res) {
            $delBtn.prop('disabled', false).html(origHtml);
            if (res && res.status) {
                updateCellDomSiswa(idUser, tanggal, '', '', true);
                showPresensiAlert('success', res.message || 'Data presensi berhasil dihapus.');
                var modalEl = document.getElementById('modalEditPresensi');
                var modalInstance = bootstrap.Modal.getInstance(modalEl);
                if (modalInstance) modalInstance.hide();
            } else {
                var errMsg = (res && res.message) ? res.message : 'Gagal menghapus data presensi.';
                showPresensiAlert('danger', errMsg);
            }
        },
        error: function(xhr) {
            $delBtn.prop('disabled', false).html(origHtml);
            var errMsg = 'Gagal menghapus presensi (HTTP ' + xhr.status + ').';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                errMsg = xhr.responseJSON.message;
            } else if (xhr.responseText) {
                try {
                    var parsed = JSON.parse(xhr.responseText);
                    if (parsed && parsed.message) errMsg = parsed.message;
                } catch (e) {}
            }
            showPresensiAlert('danger', errMsg);
        }
    });
}

function printRekap() {
    window.print();
}

function exportExcel() {
    var rombel = <?php echo json_encode(isset($selected_rombel) ? $selected_rombel : ''); ?>;
    var bulanTahun = <?php echo json_encode(isset($selected_month) ? $selected_month : ''); ?>;
    var showMenginduk = <?php echo !empty($show_menginduk) ? '1' : '0'; ?>;

    if (!rombel || !bulanTahun) {
        showPresensiAlert('danger', 'Silakan pilih Rombel dan Bulan terlebih dahulu.');
        return;
    }

    var exportUrl = "<?php echo url('presensi/export_excel_siswa') ?>"
        + "?rombel=" + encodeURIComponent(rombel)
        + "&bulan_tahun=" + encodeURIComponent(bulanTahun)
        + "&show_menginduk=" + encodeURIComponent(showMenginduk);

    window.location.href = exportUrl;
}
</script>
