<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<?php
// Formatting Judul Print Rekap Presensi PTK / Guru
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
    min-width: 180px;
    text-align: left;
}
.table-grid tbody td.sticky-col-1,
.table-grid tbody td.sticky-col-2 { background: #fff; z-index: 5; }
.table-grid tbody td.sticky-col-2 { text-align: left; }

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
.cell-empty  { background-color: #f1f3f5; color: #adb5bd; }
.cell-hadir  { background-color: #d4edda; color: #155724; }
.cell-dhuha  { background-color: #cfe2ff; color: #084298; }
.cell-dzuhur { background-color: #fff3cd; color: #664d03; }
.cell-sakit  { background-color: #fff3cd; color: #856404; }
.cell-izin   { background-color: #d1ecf1; color: #0c5460; }
.cell-alfa   { background-color: #f8d7da; color: #721c24; }
.cell-libur  { background-color: #e9ecef; color: #6c757d; cursor: not-allowed; }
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

.legend-box { display: inline-flex; align-items: center; gap: 6px; margin-right: 12px; font-size: 12px; }
.legend-color { width: 18px; height: 18px; border-radius: 3px; display: inline-block; }

/* Styling Khusus Kolom Rekapitulasi Jumlah Kehadiran */
.table-grid th.col-rekap-hadir,
.table-grid td.col-rekap-hadir {
    min-width: 85px;
    width: 90px;
    background-color: #f0fdf4 !important;
    border-left: 2px solid #16a34a !important;
    border-right: 1.5px solid #16a34a !important;
    text-align: center;
}
.table-grid th.col-rekap-hadir {
    font-size: 11px;
    font-weight: 800;
    color: #166534;
    white-space: normal;
    line-height: 1.2;
}
.table-grid td.cell-jml-hadir {
    font-size: 15px;
    font-weight: 800;
    color: #15803d;
    vertical-align: middle;
}
.table-grid th.col-rekap-sia,
.table-grid td.col-rekap-sia {
    min-width: 32px;
    width: 35px;
    text-align: center;
}

/* Styling Modal Pilihan Cetak */
.card-pilihan-cetak {
    border: 2px solid #e2e8f0;
    border-radius: 12px;
    padding: 20px 16px;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s ease-in-out;
    background: #fff;
    height: 100%;
}
.card-pilihan-cetak.card-detail:hover {
    border-color: #3b82f6;
    box-shadow: 0 10px 25px -5px rgba(59, 130, 246, 0.2);
    transform: translateY(-3px);
}
.card-pilihan-cetak.card-rekap:hover {
    border-color: #10b981;
    box-shadow: 0 10px 25px -5px rgba(16, 185, 129, 0.2);
    transform: translateY(-3px);
}

/* Container Rekap Presensi di Layar Monitor Disembunyikan */
.container-rekap-presensi {
    display: none;
}

.print-header {
    text-align: center;
    margin-bottom: 20px;
    display: none;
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
.print-meta {
    display: none;
}
.print-signatures {
    display: none;
}
.print-keterangan {
    font-size: 11px;
    color: #475569;
    padding-top: 10px;
    border-top: 1px dashed #cbd5e1;
}

@media print {
    @page {
        margin: 8mm 6mm 8mm 6mm;
    }
    .print-header {
        display: block !important;
        margin-bottom: 12px !important;
        text-align: center !important;
    }
    .print-title {
        font-size: 14pt !important;
        font-weight: bold !important;
        color: #000 !important;
        margin-bottom: 3px !important;
        letter-spacing: 0.5px;
    }
    .print-subtitle {
        font-size: 11.5pt !important;
        font-weight: bold !important;
        color: #000 !important;
        margin-bottom: 4px !important;
    }
    .print-meta {
        display: block !important;
        font-size: 8.5pt !important;
        color: #333 !important;
        margin-bottom: 10px !important;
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
    .print-signatures {
        display: block !important;
        width: 100% !important;
        margin-top: 20px !important;
        page-break-inside: avoid;
    }
    .mobile-bottom-nav,
    .mobile-bottom-nav *,
    nav,
    footer,
    .d-footer,
    .sidebar-menu,
    .navbar,
    .navbar-header,
    .card-header,
    .legend-box,
    .legend-title,
    .breadcrumb,
    .btn,
    .d-flex.flex-wrap.gap-2,
    .form-check-input,
    .form-check-label,
    .modal,
    .modal-backdrop,
    .sidebar-wrapper,
    aside,
    header {
        display: none !important;
        visibility: hidden !important;
        height: 0 !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    body {
        background: #fff !important;
        color: #000 !important;
        padding: 0;
        margin: 0;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .dashboard-main-body {
        padding: 0 !important;
        margin: 0 !important;
    }
    .card {
        border: none !important;
        box-shadow: none !important;
    }
    .card-body {
        padding: 0 !important;
    }
    .table-grid {
        max-height: none !important;
        overflow: visible !important;
        border: none !important;
    }
    .table-grid table {
        width: 100% !important;
        border: 1.5px solid #000 !important;
        border-collapse: collapse !important;
    }
    .table-grid th, .table-grid td {
        border: 1px solid #000 !important;
        color: #000 !important;
        background: transparent !important;
        font-size: 9.5px !important;
        padding: 3px 2px !important;
    }
    .sticky-col-1, .sticky-col-2 {
        position: static !important;
        background: transparent !important;
    }
    .sticky-col-2 {
        text-align: left !important;
        padding-left: 5px !important;
    }
    .cell-btn {
        pointer-events: none;
        border: none !important;
        padding: 0 !important;
        font-size: 9px !important;
        background: transparent !important;
    }

    /* PENEGASAN DAN PEMBESARAN KHUSUS KOLOM JUMLAH KEHADIRAN (ARSIP REKAP PENGGAJIAN) */
    .table-grid th.col-rekap-hadir {
        min-width: 75px !important;
        width: 85px !important;
        font-size: 10pt !important;
        font-weight: 900 !important;
        background-color: #e5e7eb !important;
        color: #000 !important;
        border-left: 2px solid #000 !important;
        border-right: 2px solid #000 !important;
        padding: 6px 2px !important;
        text-align: center !important;
        line-height: 1.2 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .table-grid td.col-rekap-hadir,
    .table-grid td.cell-jml-hadir {
        min-width: 75px !important;
        width: 85px !important;
        font-size: 14pt !important; /* Diperbesar sangat jelas dan mencolok untuk arsip rekap gaji */
        font-weight: 900 !important;
        background-color: #f3f4f6 !important;
        color: #000 !important;
        border-left: 2px solid #000 !important;
        border-right: 2px solid #000 !important;
        padding: 6px 2px !important;
        text-align: center !important;
        vertical-align: middle !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .table-grid th.col-rekap-sia,
    .table-grid td.col-rekap-sia {
        min-width: 25px !important;
        width: 28px !important;
        font-size: 9.5pt !important;
        font-weight: bold !important;
        text-align: center !important;
    }

    /* MODE CETAK: REKAP PRESENSI VS DETAIL PRESENSI */
    body.print-rekap-active .container-detail-presensi,
    body.print-rekap-active .print-keterangan {
        display: none !important;
    }
    body.print-rekap-active .container-rekap-presensi {
        display: block !important;
    }

    body.print-detail-active .container-rekap-presensi {
        display: none !important;
    }
    body.print-detail-active .container-detail-presensi {
        display: block !important;
    }

    /* Styling Cetak Tabel Khusus Rekap Presensi PTK */
    .table-rekap-presensi {
        width: 100% !important;
        border: 1.5px solid #000 !important;
        border-collapse: collapse !important;
        margin-top: 12px !important;
        margin-bottom: 20px !important;
    }
    .table-rekap-presensi th,
    .table-rekap-presensi td {
        border: 1px solid #000 !important;
        color: #000 !important;
        padding: 6px 8px !important;
        text-align: center !important;
        vertical-align: middle !important;
    }
    .table-rekap-presensi thead th {
        background-color: #f2f2f2 !important;
        font-size: 10.5pt !important;
        font-weight: bold !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .table-rekap-presensi td.col-nama-ptk {
        text-align: left !important;
        padding-left: 10px !important;
        font-size: 10.5pt !important;
    }
    .table-rekap-presensi th.rekap-col-hadir {
        min-width: 90px !important;
        width: 110px !important;
        font-size: 11pt !important;
        font-weight: 900 !important;
        background-color: #e5e7eb !important;
        border-left: 2px solid #000 !important;
        border-right: 2px solid #000 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .table-rekap-presensi td.rekap-col-hadir,
    .table-rekap-presensi td.rekap-val-hadir {
        font-size: 14pt !important; /* Diperbesar sangat jelas untuk arsip penggajian */
        font-weight: 900 !important;
        background-color: #f3f4f6 !important;
        border-left: 2px solid #000 !important;
        border-right: 2px solid #000 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .table-rekap-presensi td.rekap-val-sia {
        font-size: 11pt !important;
        font-weight: bold !important;
    }
    .table-rekap-presensi tr {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    .table-rekap-presensi tfoot {
        display: table-row-group !important;
    }
    .table-rekap-presensi .rekap-total-row {
        page-break-inside: avoid !important;
        break-inside: avoid !important;
    }
    .table-rekap-presensi .rekap-total-row th {
        font-size: 11pt !important;
        background-color: #eaeaea !important;
        border-top: 2px solid #000 !important;
        border-bottom: 2px solid #000 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .table-rekap-presensi .rekap-total-row th.rekap-val-hadir {
        font-size: 14pt !important;
        font-weight: 900 !important;
        background-color: #f3f4f6 !important;
    }
}
</style>

<div class="dashboard-main-body">
    <div class="row gy-4 mb-24">
        <div class="col-lg-12">

            <!-- Card Rekap Bulanan PTK (Grid Bulanan) -->
            <div class="card basic-data-table">
                <div class="card-header bg-info-600 p-16">
                    <form method="get" action="<?php echo url('presensi/guru') ?>" class="row gy-3 align-items-center">
                        <div class="col-md-5 col-lg-4">
                            <label class="form-label text-xs text-light mb-4 d-block">
                                Bulan (TP. <?php echo html_escape($ta_active->tahun_pelajaran ?? '') ?> - <?php echo html_escape($ta_active->semester ?? '') ?>)
                            </label>
                            <select class="form-select text-sm radius-8" name="bulan_tahun" required onchange="this.form.submit()">
                                <option value="">— Pilih Bulan —</option>
                                <?php
                                $b_names = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni','07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
                                foreach ($bulan_list as $bl):
                                    $by = substr($bl->bulan_tahun, 0, 4);
                                    $bm = substr($bl->bulan_tahun, 5, 2);
                                ?>
                                    <option value="<?php echo $bl->bulan_tahun ?>"
                                        <?php echo ($selected_month ?? '') == $bl->bulan_tahun ? 'selected' : '' ?>>
                                        <?php echo ($b_names[$bm] ?? $bm) . ' ' . $by ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-5 d-flex align-items-end gap-2">
                            <button type="submit" class="btn btn-primary-600 text-sm radius-8 px-20">
                                <iconify-icon icon="solar:filter-linear" class="me-1"></iconify-icon> Tampilkan
                            </button>
                            <button type="button" onclick="openPrintModal()" class="btn btn-warning-600 text-sm radius-8 px-20">
                                <iconify-icon icon="solar:printer-linear" class="me-1"></iconify-icon> Cetak
                            </button>
                            <button type="button" onclick="exportExcel()" class="btn btn-success-600 text-sm radius-8 px-20">
                                <iconify-icon icon="solar:document-text-linear" class="me-1"></iconify-icon> Excel
                            </button>
                        </div>
                    </form>
                </div>
                <div class="card-body">
                    <!-- Legenda -->
                    <div class="d-flex flex-wrap gap-2 mb-16 text-sm">
                        <span class="legend-box"><span class="legend-color cell-hadir"></span> H = Hadir Lengkap</span>
                        <span class="legend-box"><span class="legend-color cell-dhuha"></span> D = Hanya Dhuha</span>
                        <span class="legend-box"><span class="legend-color cell-dzuhur"></span> Z = Hanya Dzuhur</span>
                        <span class="legend-box"><span class="legend-color cell-sakit"></span> S = Sakit</span>
                        <span class="legend-box"><span class="legend-color cell-izin"></span> I = Izin</span>
                        <span class="legend-box"><span class="legend-color cell-alfa"></span> A = Alfa</span>
                        <span class="legend-box"><span class="legend-color cell-libur"></span> L = Libur</span>
                    </div>

                    <?php if (!empty($guru_list) && !empty($tanggal_list)): ?>
                        <?php
                        $total_guru = count($guru_list);
                        $pure_holiday_map = [];
                        foreach ($tanggal_list as $t_chk) {
                            $tgl_chk = $t_chk->tanggal_absensi;
                            $is_lib = (isset($t_chk->status) && $t_chk->status == 'Libur');
                            if ($is_lib) {
                                $has_tap = false;
                                foreach ($guru_list as $g_chk) {
                                    if (isset($presensi_matrix[$g_chk->id_ptk][$tgl_chk]) ||
                                        (!empty($g_chk->niy) && isset($presensi_matrix_by_pin[(string)$g_chk->niy][$tgl_chk])) ||
                                        (!empty($g_chk->pin_fingerprint) && isset($presensi_matrix_by_pin[(string)$g_chk->pin_fingerprint][$tgl_chk]))) {
                                        $has_tap = true;
                                        break;
                                    }
                                }
                                if (!$has_tap) {
                                    $pure_holiday_map[$tgl_chk] = true;
                                }
                            }
                        }

                        $rekap_ptk_list = [];
                        $tot_all_hadir  = 0;
                        $tot_all_sakit  = 0;
                        $tot_all_izin   = 0;
                        $tot_all_alfa   = 0;
                        ?>

                        <!-- KONTEN CETAK 1: DETAIL PRESENSI (Grid Tanggal 1 s/d 31) -->
                        <div class="container-detail-presensi" id="areaCetakDetail">
                            <!-- Header Judul Cetak Detail -->
                            <div class="print-header text-center mb-16">
                                <h5 class="fw-bold mb-1 text-uppercase print-title">DETAIL PRESENSI GURU &amp; STAF</h5>
                                <?php if (!empty($judul_bulan)): ?>
                                    <h6 class="fw-bold mb-1 text-uppercase print-subtitle"><?php echo html_escape($judul_bulan) ?></h6>
                                <?php endif; ?>
                                <div class="print-meta">
                                    Dicetak oleh: <?php echo html_escape(logged('name')) ?> pada <?php echo date('d-m-Y H:i:s') ?> &bull; Dokumen Rekapitulasi Presensi Detail
                                </div>
                            </div>

                            <div class="table-grid">
                                <table>
                                    <thead>
                                        <tr>
                                            <th class="sticky-col-1">No</th>
                                            <th class="sticky-col-2">Nama PTK (Guru &amp; Staf)</th>
                                            <?php foreach ($tanggal_list as $t): ?>
                                                <th title="<?php echo date('d-m-Y', strtotime($t->tanggal_absensi)) . ($t->keterangan ? ' – '.$t->keterangan : '') ?>">
                                                    <?php echo date('d', strtotime($t->tanggal_absensi)) ?>
                                                </th>
                                            <?php endforeach; ?>
                                            <th class="col-rekap-hadir" title="Jumlah Kehadiran (Hadir) untuk Arsip Rekapitulasi Penggajian">JML HADIR</th>
                                            <th class="col-rekap-sia" title="Sakit">S</th>
                                            <th class="col-rekap-sia" title="Izin">I</th>
                                            <th class="col-rekap-sia" title="Alfa">A</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $no_g = 0; ?>
                                        <?php foreach ($guru_list as $g): ?>
                                            <?php
                                            $h_c = 0; $s_c = 0; $i_c = 0; $a_c = 0;
                                            $row_idx = $no_g;
                                            $no_g++;
                                            ?>
                                            <tr>
                                                <td class="sticky-col-1 text-xs"><?php echo $no_g ?></td>
                                                <td class="sticky-col-2 text-xs fw-semibold"><?php echo html_escape($g->nama_ptk) ?></td>

                                                <?php foreach ($tanggal_list as $t):
                                                    $tgl = $t->tanggal_absensi;
                                                    $is_pure_holiday = isset($pure_holiday_map[$tgl]);

                                                    if ($is_pure_holiday) {
                                                        if ($row_idx === 0) {
                                                            $ket_libur = !empty($t->keterangan) ? $t->keterangan : 'Libur Akhir Pekan';
                                                            echo '<td rowspan="' . $total_guru . '" class="cell-libur-col"><div class="libur-vertical-text">' . html_escape($ket_libur) . '</div></td>';
                                                        }
                                                        continue;
                                                    }

                                                    $po  = isset($presensi_matrix[$g->id_ptk][$tgl]) 
                                                        ? $presensi_matrix[$g->id_ptk][$tgl] 
                                                        : (isset($presensi_matrix_by_pin[(string)$g->niy][$tgl]) 
                                                            ? $presensi_matrix_by_pin[(string)$g->niy][$tgl] 
                                                            : (isset($presensi_matrix_by_pin[(string)$g->pin_fingerprint][$tgl]) 
                                                                ? $presensi_matrix_by_pin[(string)$g->pin_fingerprint][$tgl] 
                                                                : null));

                                                    $cell_class = 'cell-empty';
                                                    $cell_text  = '–';
                                                    $cell_tip   = date('d-m-Y', strtotime($tgl));
                                                    $is_lib     = (isset($t->status) && $t->status == 'Libur');

                                                    if ($po) {
                                                        if ($po->keterangan === 'Hanya Dhuha') {
                                                            $cell_class = 'cell-dhuha'; $cell_text = 'D'; $h_c++;
                                                        } elseif ($po->keterangan === 'Hanya Dzuhur') {
                                                            $cell_class = 'cell-dzuhur'; $cell_text = 'Z'; $h_c++;
                                                        } elseif ($po->status === 'Hadir') {
                                                            $cell_class = 'cell-hadir'; $cell_text = 'H'; $h_c++;
                                                        } elseif ($po->status === 'Sakit') {
                                                            $cell_class = 'cell-sakit'; $cell_text = 'S'; $s_c++;
                                                        } elseif ($po->status === 'Izin') {
                                                            $cell_class = 'cell-izin'; $cell_text = 'I'; $i_c++;
                                                        } elseif ($po->status === 'Alfa') {
                                                            $cell_class = 'cell-alfa'; $cell_text = 'A'; $a_c++;
                                                        }
                                                        if ($po->keterangan) $cell_tip .= ' – ' . $po->keterangan;
                                                        if ($po->jam_dhuha)  $cell_tip .= ' | Dhuha: ' . $po->jam_dhuha;
                                                        if ($po->jam_dzuhur) $cell_tip .= ' | Dzuhur: ' . $po->jam_dzuhur;
                                                        if ($is_lib)         $cell_tip .= ' (Absensi Hari Libur)';
                                                    } elseif ($is_lib) {
                                                        $cell_class = 'cell-libur';
                                                        $cell_text  = 'L';
                                                    }
                                                ?>
                                                    <td>
                                                        <button type="button"
                                                            class="cell-btn <?php echo $cell_class ?>"
                                                            title="<?php echo htmlspecialchars($cell_tip) ?>"
                                                            onclick="openEditModal(
                                                                'ptk',
                                                                '<?php echo $g->id_ptk ?>',
                                                                '<?php echo htmlspecialchars($g->nama_ptk, ENT_QUOTES) ?>',
                                                                '<?php echo $tgl ?>',
                                                                '<?php echo $po ? $po->status : '' ?>',
                                                                '<?php echo $po ? htmlspecialchars($po->keterangan ?? '', ENT_QUOTES) : '' ?>'
                                                            )">
                                                            <?php echo $cell_text ?>
                                                        </button>
                                                    </td>
                                                <?php endforeach; ?>

                                                <td class="col-rekap-hadir cell-jml-hadir"><?php echo $h_c ?></td>
                                                <td class="col-rekap-sia text-xs fw-bold text-warning-main"><?php echo $s_c ?></td>
                                                <td class="col-rekap-sia text-xs fw-bold text-info-main"><?php echo $i_c ?></td>
                                                <td class="col-rekap-sia text-xs fw-bold text-danger-main"><?php echo $a_c ?></td>
                                            </tr>

                                            <?php
                                            // Kumpulkan ringkasan untuk Rekap Presensi
                                            $rekap_ptk_list[] = [
                                                'no'    => $no_g,
                                                'nama'  => $g->nama_ptk,
                                                'hadir' => $h_c,
                                                'sakit' => $s_c,
                                                'izin'  => $i_c,
                                                'alfa'  => $a_c
                                            ];
                                            $tot_all_hadir += $h_c;
                                            $tot_all_sakit += $s_c;
                                            $tot_all_izin  += $i_c;
                                            $tot_all_alfa  += $a_c;
                                            ?>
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

                            <!-- Lembar Tanda Tangan Cetak Detail Presensi -->
                            <div class="print-signatures mt-24">
                                <table style="width: 100%; border: none !important; margin-top: 20px;">
                                    <tr style="border: none !important;">
                                        <td style="width: 35%; text-align: center; border: none !important; font-size: 10pt; line-height: 1.4;">
                                            Mengetahui,<br>
                                            <strong>Kepala Sekolah</strong>
                                            <br><br><br><br>
                                            ( .................................................. )
                                        </td>
                                        <td style="width: 30%; border: none !important;"></td>
                                        <td style="width: 35%; text-align: center; border: none !important; font-size: 10pt; line-height: 1.4;">
                                            Tanggal Cetak: <?php echo date('d-m-Y') ?><br>
                                            <strong>Bendahara / Pengelola Keuangan</strong>
                                            <br><br><br><br>
                                            ( .................................................. )
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div><!-- /container-detail-presensi -->

                        <!-- KONTEN CETAK 2: REKAP PRESENSI RINGKAS (Khusus Arsip Rekapitulasi Penggajian) -->
                        <div class="container-rekap-presensi" id="areaCetakRekap">
                            <!-- Header Judul Cetak Rekap Presensi -->
                            <div class="print-header text-center mb-16">
                                <h5 class="fw-bold mb-1 text-uppercase print-title">REKAPITULASI PRESENSI GURU &amp; STAF</h5>
                                <?php if (!empty($judul_bulan)): ?>
                                    <h6 class="fw-bold mb-1 text-uppercase print-subtitle"><?php echo html_escape($judul_bulan) ?></h6>
                                <?php endif; ?>
                                <div class="print-meta">
                                    Dicetak oleh: <?php echo html_escape(logged('name')) ?> pada <?php echo date('d-m-Y H:i:s') ?> &bull; Dokumen Arsip Rekapitulasi Penggajian
                                </div>
                            </div>

                            <table class="table-rekap-presensi">
                                <thead>
                                    <tr>
                                        <th style="width: 6%;">No</th>
                                        <th style="width: 44%;">Nama PTK (Guru &amp; Staf)</th>
                                        <th style="width: 20%;" class="rekap-col-hadir">Jumlah Hadir</th>
                                        <th style="width: 10%;">Sakit</th>
                                        <th style="width: 10%;">Izin</th>
                                        <th style="width: 10%;">Alfa</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rekap_ptk_list as $rk): ?>
                                        <tr>
                                            <td><?php echo $rk['no'] ?></td>
                                            <td class="col-nama-ptk fw-semibold"><?php echo html_escape($rk['nama']) ?></td>
                                            <td class="rekap-col-hadir rekap-val-hadir"><?php echo $rk['hadir'] ?></td>
                                            <td class="rekap-val-sia text-warning-main"><?php echo $rk['sakit'] ?></td>
                                            <td class="rekap-val-sia text-info-main"><?php echo $rk['izin'] ?></td>
                                            <td class="rekap-val-sia text-danger-main"><?php echo $rk['alfa'] ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <!-- Baris Total Keseluruhan (Hanya tampil di akhir data tabel) -->
                                    <tr class="rekap-total-row">
                                        <th colspan="2" style="text-align: right; padding-right: 14px;">Total Keseluruhan :</th>
                                        <th class="rekap-col-hadir rekap-val-hadir"><?php echo $tot_all_hadir ?></th>
                                        <th class="rekap-val-sia"><?php echo $tot_all_sakit ?></th>
                                        <th class="rekap-val-sia"><?php echo $tot_all_izin ?></th>
                                        <th class="rekap-val-sia"><?php echo $tot_all_alfa ?></th>
                                    </tr>
                                </tbody>
                            </table>

                            <!-- Lembar Tanda Tangan Cetak Rekap (Arsip Penggajian) -->
                            <div class="print-signatures mt-24">
                                <table style="width: 100%; border: none !important; margin-top: 25px;">
                                    <tr style="border: none !important;">
                                        <td style="width: 35%; text-align: center; border: none !important; font-size: 10pt; line-height: 1.5;">
                                            Mengetahui,<br>
                                            <strong>Kepala Sekolah</strong>
                                            <br><br><br><br>
                                            ( .................................................. )
                                        </td>
                                        <td style="width: 30%; border: none !important;"></td>
                                        <td style="width: 35%; text-align: center; border: none !important; font-size: 10pt; line-height: 1.5;">
                                            Tanggal Cetak: <?php echo date('d-m-Y') ?><br>
                                            <strong>Bendahara / Pengelola Keuangan</strong>
                                            <br><br><br><br>
                                            ( .................................................. )
                                        </td>
                                    </tr>
                                </table>
                            </div>
                        </div><!-- /container-rekap-presensi -->
                    <?php else: ?>
                        <div class="text-center py-40 text-secondary-light">
                            <iconify-icon icon="icon-park-outline:user-business" style="font-size:40px" class="mb-12 d-block"></iconify-icon>
                            <p class="text-sm">Pilih Bulan Presensi untuk menampilkan rekap kehadiran PTK (Guru & Staf).</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Modal Edit Presensi Manual -->
<div class="modal fade" id="modalEditPresensi" tabindex="-1" aria-labelledby="modalEditPresensiLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" id="formPresensiModalGuru" action="<?php echo url('presensi/simpan_manual') ?>" class="modal-content">
            <div class="modal-header bg-primary-600">
                <h6 class="modal-title text-light" id="modalEditPresensiLabel">Perbarui Presensi Guru Manual</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="tipe_user"   id="modal_tipe_user">
                <input type="hidden" name="id_user"     id="modal_id_user">
                <input type="hidden" name="tanggal"     id="modal_tanggal">
                <input type="hidden" name="bulan_tahun" value="<?php echo html_escape($selected_month ?? '') ?>">

                <div class="mb-16">
                    <label class="form-label text-sm fw-bold">Nama Guru / Staf</label>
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
                <button type="button" class="btn btn-danger text-sm" id="btnHapusPresensiGuru" onclick="confirmHapusPresensiGuru()">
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

<!-- Modal Pilihan Cetak Presensi PTK -->
<div class="modal fade" id="modalPilihanCetak" tabindex="-1" aria-labelledby="modalPilihanCetakLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content radius-16 border-0 shadow">
            <div class="modal-header bg-warning-600 text-white">
                <h6 class="modal-title text-white d-flex align-items-center gap-2" id="modalPilihanCetakLabel">
                    <iconify-icon icon="solar:printer-bold" style="font-size:22px;"></iconify-icon> Pilihan Format Cetak Presensi PTK
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-24 text-center">
                <p class="text-secondary-light mb-20 text-sm">
                    Pilih format cetak presensi PTK (Guru &amp; Staf) periode <strong><?php echo html_escape($nama_bulan_str ?? '') ?></strong>:
                </p>
                <div class="row g-3">
                    <!-- Opsi 1: Cetak Detail Presensi -->
                    <div class="col-sm-6">
                        <div class="card-pilihan-cetak card-detail" onclick="printMode('detail')">
                            <div class="w-48-px h-48-px bg-primary-50 text-primary-600 rounded-circle d-flex align-items-center justify-content-center mx-auto mb-12">
                                <iconify-icon icon="solar:calendar-date-bold" style="font-size:26px;"></iconify-icon>
                            </div>
                            <h6 class="text-sm fw-bold text-primary-600 mb-6">Cetak Detail Presensi</h6>
                            <p class="text-xs text-secondary-light mb-16">Rekap lengkap tanggal 1 s/d 31 beserta kehadiran harian (Kertas Landscape).</p>
                            <button type="button" class="btn btn-sm btn-primary-600 w-100 radius-8">
                                <iconify-icon icon="solar:printer-linear" class="me-1"></iconify-icon> Cetak Detail
                            </button>
                        </div>
                    </div>
                    <!-- Opsi 2: Cetak Rekap Presensi -->
                    <div class="col-sm-6">
                        <div class="card-pilihan-cetak card-rekap" onclick="printMode('rekap')">
                            <div class="w-48-px h-48-px bg-success-50 text-success-600 rounded-circle d-flex align-items-center justify-content-center mx-auto mb-12">
                                <iconify-icon icon="solar:document-text-bold" style="font-size:26px;"></iconify-icon>
                            </div>
                            <h6 class="text-sm fw-bold text-success-600 mb-6">Cetak Rekap Presensi</h6>
                            <p class="text-xs text-secondary-light mb-16">Hanya Nama PTK, Jml Hadir, Sakit, Izin &amp; Alfa (Khusus Arsip Penggajian).</p>
                            <button type="button" class="btn btn-sm btn-success-600 w-100 radius-8">
                                <iconify-icon icon="solar:printer-linear" class="me-1"></iconify-icon> Cetak Rekap
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-neutral-50 py-12 px-24 border-top">
                <button type="button" class="btn btn-secondary text-sm radius-8 px-20" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>
<script>
$(document).ready(function () {
    if ($('#presensiGuruTable').length) {
        new DataTable('#presensiGuruTable', {
            language: {
                emptyTable: "Belum ada data kehadiran guru pada tanggal terpilih."
            }
        });
    }
});

function openEditModal(tipeUser, idUser, nama, tanggal, currentStatus, currentKet) {
    $('#modal_tipe_user').val(tipeUser);
    $('#modal_id_user').val(idUser);
    $('#modal_tanggal').val(tanggal);
    $('#modal_nama').val(nama);
    let d = new Date(tanggal);
    $('#modal_tanggal_fmt').val(
        d.getDate().toString().padStart(2,'0') + '-' +
        (d.getMonth()+1).toString().padStart(2,'0') + '-' +
        d.getFullYear()
    );
    $('#modal_status').val(currentStatus || 'Hadir');
    $('#modal_keterangan').val(currentKet || '');
    new bootstrap.Modal(document.getElementById('modalEditPresensi')).show();
}

function confirmHapusPresensiGuru() {
    let nama   = $('#modal_nama').val();
    let tglFmt = $('#modal_tanggal_fmt').val();
    if (confirm('Apakah Anda yakin ingin menghapus data presensi tanggal ' + tglFmt + ' untuk ' + nama + '?')) {
        let form = document.getElementById('formPresensiModalGuru');
        form.action = '<?php echo url('presensi/hapus_manual') ?>';
        form.submit();
    }
}

function openPrintModal() {
    var hasData = <?php echo (!empty($guru_list) && !empty($tanggal_list)) ? 'true' : 'false' ?>;
    if (!hasData) {
        alert('Silakan pilih bulan presensi terlebih dahulu sebelum mencetak.');
        return;
    }
    var modalEl = document.getElementById('modalPilihanCetak');
    if (modalEl) {
        new bootstrap.Modal(modalEl).show();
    }
}

function printRekap() {
    openPrintModal();
}

function printMode(mode) {
    var hasData = <?php echo (!empty($guru_list) && !empty($tanggal_list)) ? 'true' : 'false' ?>;
    if (!hasData) {
        alert('Silakan pilih bulan presensi terlebih dahulu sebelum mencetak.');
        return;
    }

    var modalEl = document.getElementById('modalPilihanCetak');
    if (modalEl) {
        var modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) {
            modalInstance.hide();
        }
    }

    var elementId = (mode === 'rekap') ? 'areaCetakRekap' : 'areaCetakDetail';
    var orientation = (mode === 'rekap') ? 'portrait' : 'landscape';
    printViaIframe(elementId, orientation);
}

function printViaIframe(elementId, orientation) {
    var contentEl = document.getElementById(elementId);
    if (!contentEl) return;

    var contentHtml = contentEl.innerHTML;
    var iframe = document.getElementById('hiddenPrintIframe');
    if (iframe) {
        iframe.remove();
    }
    iframe = document.createElement('iframe');
    iframe.id = 'hiddenPrintIframe';
    iframe.style.position = 'absolute';
    iframe.style.top = '-9999px';
    iframe.style.left = '-9999px';
    iframe.style.width = '1024px';
    iframe.style.height = '768px';
    iframe.style.border = 'none';
    document.body.appendChild(iframe);

    var isPortrait = (orientation === 'portrait');
    var pageCss = isPortrait 
        ? '@page { size: A4 portrait; margin: 12mm 10mm 12mm 10mm; }'
        : '@page { size: A4 landscape; margin: 8mm 6mm 8mm 6mm; }';

    var doc = iframe.contentWindow.document;
    doc.open();
    doc.write('<!DOCTYPE html>' +
        '<html>' +
        '<head>' +
        '<meta charset="UTF-8">' +
        '<title>Cetak Presensi PTK</title>' +
        '<style>' +
        pageCss +
        '* { box-sizing: border-box; }' +
        'body { font-family: Arial, Helvetica, sans-serif; color: #000; background: #fff; margin: 0; padding: 0; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }' +
        '.print-header { text-align: center; margin-bottom: 14px; }' +
        '.print-title { font-size: 14pt; font-weight: bold; margin: 0 0 3px 0; letter-spacing: 0.5px; text-transform: uppercase; }' +
        '.print-subtitle { font-size: 11pt; font-weight: bold; margin: 0 0 4px 0; text-transform: uppercase; }' +
        '.print-meta { font-size: 8.5pt; color: #444; margin: 0 0 10px 0; }' +
        
        /* Table Grid Detail */
        '.table-grid { width: 100%; overflow: visible; }' +
        '.table-grid table { width: 100%; border-collapse: collapse; border: 1.5px solid #000; }' +
        '.table-grid th, .table-grid td { border: 1px solid #000; color: #000; font-size: 9px; padding: 3px 1px; text-align: center; vertical-align: middle; }' +
        '.table-grid thead th { background-color: #f2f2f2 !important; font-weight: bold; }' +
        '.table-grid td.sticky-col-2 { text-align: left; padding-left: 5px; font-weight: 600; }' +
        '.cell-btn { pointer-events: none; border: none; padding: 0; font-size: 9px; background: transparent; font-weight: bold; }' +
        '.table-grid th.col-rekap-hadir { min-width: 65px; width: 75px; font-size: 10pt; font-weight: 900; background-color: #e5e7eb !important; border-left: 2px solid #000; border-right: 2px solid #000; line-height: 1.2; }' +
        '.table-grid td.col-rekap-hadir, .table-grid td.cell-jml-hadir { min-width: 65px; width: 75px; font-size: 13.5pt; font-weight: 900; background-color: #f3f4f6 !important; border-left: 2px solid #000; border-right: 2px solid #000; vertical-align: middle; }' +
        '.table-grid th.col-rekap-sia, .table-grid td.col-rekap-sia { min-width: 25px; width: 28px; font-size: 9.5pt; font-weight: bold; }' +
        '.print-keterangan { font-size: 8pt; color: #000; margin-top: 8px; padding-top: 6px; border-top: 1px solid #000; page-break-inside: avoid; }' +
        
        /* Table Rekap Presensi */
        '.table-rekap-presensi { width: 100%; border-collapse: collapse; border: 1.5px solid #000; margin-top: 10px; margin-bottom: 15px; }' +
        '.table-rekap-presensi th, .table-rekap-presensi td { border: 1px solid #000; color: #000; padding: 6px 8px; text-align: center; vertical-align: middle; }' +
        '.table-rekap-presensi thead th { background-color: #f2f2f2 !important; font-size: 10.5pt; font-weight: bold; }' +
        '.table-rekap-presensi td.col-nama-ptk { text-align: left; padding-left: 10px; font-size: 10.5pt; }' +
        '.table-rekap-presensi th.rekap-col-hadir { width: 120px; font-size: 11pt; font-weight: 900; background-color: #e5e7eb !important; border-left: 2px solid #000; border-right: 2px solid #000; }' +
        '.table-rekap-presensi td.rekap-col-hadir, .table-rekap-presensi td.rekap-val-hadir { font-size: 14pt; font-weight: 900; background-color: #f3f4f6 !important; border-left: 2px solid #000; border-right: 2px solid #000; }' +
        '.table-rekap-presensi td.rekap-val-sia { font-size: 11pt; font-weight: bold; }' +
        '.table-rekap-presensi tr { page-break-inside: avoid !important; break-inside: avoid !important; }' +
        '.table-rekap-presensi tfoot { display: table-row-group !important; }' +
        '.table-rekap-presensi .rekap-total-row { page-break-inside: avoid !important; break-inside: avoid !important; }' +
        '.table-rekap-presensi .rekap-total-row th { font-size: 11pt; background-color: #eaeaea !important; border-top: 2px solid #000 !important; border-bottom: 2px solid #000 !important; }' +
        '.table-rekap-presensi .rekap-total-row th.rekap-val-hadir { font-size: 14pt; font-weight: 900; background-color: #f3f4f6 !important; }' +

        /* Tanda Tangan */
        '.print-signatures { width: 100%; margin-top: 24px; page-break-inside: avoid; }' +
        '.print-signatures table { width: 100%; border: none !important; }' +
        '.print-signatures td { border: none !important; }' +
        '</style>' +
        '</head>' +
        '<body>' +
        contentHtml +
        '</body>' +
        '</html>');
    doc.close();

    setTimeout(function() {
        iframe.contentWindow.focus();
        iframe.contentWindow.print();
    }, 350);
}

function exportExcel() {
    var table = document.querySelector(".table-grid table");
    if (!table) return;
    
    // Duplikasi tabel untuk modifikasi sebelum diekspor
    var clonedTable = table.cloneNode(true);
    
    // Ganti element button di dalam cell dengan teks biasa agar tidak ikut diekspor sebagai button code
    clonedTable.querySelectorAll('.cell-btn').forEach(function(btn) {
        var txt = btn.textContent.trim();
        var parent = btn.parentNode;
        parent.textContent = txt;
    });

    var html = clonedTable.outerHTML;
    var printHeader = document.querySelector(".print-header");
    var headerHtml = printHeader ? printHeader.outerHTML : "";
    var printKet = document.querySelector(".print-keterangan");
    var ketHtml = printKet ? printKet.outerHTML : "";
    
    // Tambahkan style dasar agar border dan format sel terlihat rapi di Excel
    var style = "<style>table { border-collapse: collapse; } th, td { border: 1px solid #999; text-align: center; padding: 4px; } .sticky-col-2 { text-align: left; } th { background-color: #f2f2f2; } .col-rekap-hadir { background-color: #d4edda !important; font-weight: bold; font-size: 13pt; min-width: 90px; width: 95px; } .print-header { text-align: center; margin-bottom: 12px; font-family: sans-serif; } .print-title { font-size: 14pt; font-weight: bold; } .print-subtitle { font-size: 12pt; font-weight: bold; } .print-keterangan { font-size: 9.5pt; margin-top: 10px; font-family: sans-serif; }</style>";
    
    var blob = new Blob([style + headerHtml + html + ketHtml], {
        type: "application/vnd.ms-excel"
    });
    
    var url = URL.createObjectURL(blob);
    var a = document.createElement("a");
    a.href = url;
    
    var fileName = "Rekap_Presensi_Guru_<?php echo isset($selected_month) ? $selected_month : '' ?>.xls";
    a.download = fileName;
    a.click();
}
</script>
