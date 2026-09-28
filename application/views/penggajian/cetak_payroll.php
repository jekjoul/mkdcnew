<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Payroll - <?php echo html_escape($periode->nama_periode); ?> - Arsip & Distribusi Bank</title>
    <link rel="stylesheet" href="<?php echo base_url('assets/css/lib/bootstrap.min.css'); ?>">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <style>
        body {
            background-color: #f1f5f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #1e293b;
            margin: 0;
            padding: 15px;
            font-size: 11px;
        }

        .payroll-wrapper {
            max-width: 1300px;
            margin: 0 auto;
            background: #fff;
            padding: 24px 30px;
            border-radius: 8px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.07);
            border: 1px solid #cbd5e1;
        }

        .btn-action-bar {
            max-width: 1300px;
            margin: 0 auto 14px auto;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            background: #ffffff;
            padding: 12px 18px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 6px rgba(0,0,0,0.04);
        }

        /* Kop Surat Resmi */
        .kop-surat {
            border-bottom: 2.5px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 12px;
            text-align: center;
        }
        .kop-logo {
            max-height: 70px;
            width: auto;
        }
        .kop-naungan {
            font-weight: 600;
            line-height: 1.15;
            margin: 0;
            padding: 0;
        }
        .kop-naungan-2 {
            font-weight: 600;
            line-height: 1.15;
            margin: 0;
            padding: 0;
        }
        .kop-lembaga {
            font-weight: 800;
            line-height: 1.15;
            margin: 2px 0;
            padding: 0;
        }
        .kop-sub {
            font-weight: 500;
            line-height: 1.15;
            margin: 1px 0;
            padding: 0;
            color: #475569;
        }
        .kop-alamat {
            line-height: 1.25;
            color: #475569;
            margin: 3px 0 0 0;
            padding: 0;
        }

        /* Judul Payroll */
        .payroll-header {
            text-align: center;
            margin-bottom: 16px;
        }
        .payroll-header h4 {
            margin: 0;
            font-weight: 800;
            font-size: 16px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            text-decoration: underline;
            color: #0f172a;
        }
        .payroll-header .sub-header {
            font-size: 11.5px;
            font-weight: 600;
            color: #475569;
            margin-top: 3px;
        }

        /* Info Card & Rekap Ringkas */
        .info-meta-table td {
            padding: 2.5px 6px;
            font-size: 11px;
            vertical-align: top;
        }
        .rekap-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 8px 12px;
            font-size: 11px;
        }

        /* Tabel Payroll */
        .table-payroll {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .table-payroll th {
            background-color: #f1f5f9;
            color: #0f172a;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10px;
            border: 1px solid #94a3b8;
            padding: 6px 5px;
            text-align: center;
            vertical-align: middle;
            line-height: 1.2;
        }
        .table-payroll td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
            font-size: 10.5px;
            vertical-align: middle;
            line-height: 1.25;
        }
        .table-payroll tbody tr:nth-child(even) {
            background-color: #fcfdfe;
        }
        .table-payroll tbody tr:hover {
            background-color: #f8fafc;
        }
        .table-payroll tfoot th, 
        .table-payroll tfoot td {
            background-color: #f1f5f9;
            font-weight: 700;
            border: 1.5px solid #64748b;
            padding: 6px 6px;
            font-size: 11px;
        }

        .terbilang-box {
            background-color: #f8fafc;
            border: 1px dashed #94a3b8;
            padding: 8px 12px;
            border-radius: 4px;
            font-size: 11px;
            line-height: 1.35;
            margin-bottom: 16px;
        }

        /* Lembar Pengesahan Tanda Tangan */
        .ttd-box {
            margin-top: 14px;
            page-break-inside: avoid;
        }
        .ttd-box td {
            font-size: 11px;
            line-height: 1.3;
        }
        .ttd-space {
            height: 52px;
        }

        .badge-transfer {
            background-color: #dbeafe;
            color: #1e40af;
            font-size: 9.5px;
            padding: 2px 5px;
            border-radius: 3px;
            font-weight: 600;
            display: inline-block;
        }
        .badge-tunai {
            background-color: #fef3c7;
            color: #92400e;
            font-size: 9.5px;
            padding: 2px 5px;
            border-radius: 3px;
            font-weight: 600;
            display: inline-block;
        }

        /* View Mode Controls */
        .mode-btn {
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .mode-btn.active {
            background-color: #0284c7 !important;
            color: #ffffff !important;
            font-weight: 600;
        }

        @media print {
            @page {
                size: landscape;
                margin: 8mm 6mm;
            }
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                font-size: 9.5pt;
                color: #000000;
            }
            .btn-action-bar, .no-print {
                display: none !important;
            }
            .payroll-wrapper {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 !important;
            }
            .table-payroll th {
                background-color: #e2e8f0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
                color: #000 !important;
                border: 1px solid #475569 !important;
            }
            .table-payroll td {
                border: 1px solid #64748b !important;
                color: #000 !important;
            }
            .table-payroll tfoot th,
            .table-payroll tfoot td {
                background-color: #e2e8f0 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
                border: 1.5px solid #000 !important;
            }
            .terbilang-box {
                background-color: #f8fafc !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
                border: 1px dashed #64748b !important;
            }
            .badge-transfer, .badge-tunai {
                border: 1px solid #94a3b8;
            }
            .ttd-space {
                height: 48px !important;
            }
        }
    </style>
</head>
<body>

    <!-- ACTION BAR (Hanya Tampil di Layar) -->
    <div class="btn-action-bar no-print">
        <div class="d-flex align-items-center gap-2">
            <a href="<?php echo url('penggajian'); ?>" class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-1">
                <iconify-icon icon="solar:arrow-left-bold"></iconify-icon> Daftar Periode
            </a>
            <a href="<?php echo url('penggajian/periode_detail/' . $periode->id_periode); ?>" class="btn btn-outline-primary btn-sm d-flex align-items-center gap-1">
                <iconify-icon icon="solar:eye-bold"></iconify-icon> Kelola Slip Periode Ini
            </a>
        </div>

        <!-- Mode Tampilan Switch -->
        <div class="d-flex align-items-center gap-1 bg-light p-1 rounded border">
            <span class="text-xs fw-semibold px-2 text-muted">Format Kolom:</span>
            <button type="button" class="btn btn-sm btn-light mode-btn active" id="btnModeDetail" onclick="switchMode('detail')">
                <iconify-icon icon="solar:list-check-bold" class="me-1"></iconify-icon> Honor & Potongan (Arsip)
            </button>
            <button type="button" class="btn btn-sm btn-light mode-btn" id="btnModeBank" onclick="switchMode('bank')">
                <iconify-icon icon="solar:card-transfer-bold" class="me-1"></iconify-icon> Ringkasan Transfer (Bank)
            </button>
        </div>

        <!-- Filter Pembayaran -->
        <div class="d-flex align-items-center gap-2">
            <select class="form-select form-select-sm" id="filterMetode" onchange="filterTable()" style="width: 170px;">
                <option value="all">Semua Penerima (<?php echo count($slips); ?>)</option>
                <option value="Transfer">Khusus Transfer Bank (<?php echo $rekap['total_transfer']; ?>)</option>
                <option value="Tunai">Khusus Tunai (<?php echo $rekap['total_tunai']; ?>)</option>
            </select>

            <a href="<?php echo url('penggajian/export_payroll_bank/' . $periode->id_periode); ?>" class="btn btn-success btn-sm d-flex align-items-center gap-1" title="Download Format Excel (.xlsx) Distribusi Payroll & Bank">
                <iconify-icon icon="solar:file-download-bold"></iconify-icon> Download Excel (.xlsx)
            </a>
            <button onclick="window.print()" class="btn btn-primary btn-sm d-flex align-items-center gap-1 fw-semibold shadow-sm">
                <iconify-icon icon="solar:printer-bold"></iconify-icon> Cetak Payroll (Print / PDF)
            </button>
        </div>
    </div>

    <!-- WRAPPER KERTAS DOKUMEN CETAK -->
    <div class="payroll-wrapper">

        <!-- KOP SURAT YAYASAN RESMI -->
        <?php
        $logo_url = '';
        if ($kop && !empty($kop->logo)) {
            if (file_exists(FCPATH . 'uploads/kop_logo/' . $kop->logo)) {
                $logo_url = base_url('uploads/kop_logo/' . $kop->logo);
            } elseif (file_exists(FCPATH . 'uploads/kop/' . $kop->logo)) {
                $logo_url = base_url('uploads/kop/' . $kop->logo);
            } else {
                $logo_url = base_url('uploads/kop_logo/' . $kop->logo);
            }
        }
        $logo_kanan_url = '';
        if ($kop && !empty($kop->logo_kanan)) {
            if (file_exists(FCPATH . 'uploads/kop_logo/' . $kop->logo_kanan)) {
                $logo_kanan_url = base_url('uploads/kop_logo/' . $kop->logo_kanan);
            } elseif (file_exists(FCPATH . 'uploads/kop/' . $kop->logo_kanan)) {
                $logo_kanan_url = base_url('uploads/kop/' . $kop->logo_kanan);
            }
        }

        $sz_naungan   = !empty($kop->font_size_naungan) ? $kop->font_size_naungan . 'px' : '14px';
        $sz_naungan_2 = !empty($kop->font_size_naungan_2) ? $kop->font_size_naungan_2 . 'px' : '13px';
        $sz_lembaga   = !empty($kop->font_size_lembaga) ? $kop->font_size_lembaga . 'px' : '20px';
        $sz_sub       = !empty($kop->font_size_sub) ? $kop->font_size_sub . 'px' : '11px';
        $sz_alamat    = !empty($kop->font_size_alamat) ? $kop->font_size_alamat . 'px' : '10px';
        $case_trans   = (!empty($kop->case_style) && $kop->case_style === 'custom') ? 'none' : 'uppercase';
        ?>
        <div class="kop-surat">
            <table width="100%" style="border-collapse: collapse;">
                <tr>
                    <?php if (!empty($logo_url)): ?>
                        <td width="75" align="center" valign="middle" style="padding-right: 10px;">
                            <img src="<?php echo $logo_url; ?>" alt="Logo" class="kop-logo" onerror="this.style.display='none'">
                        </td>
                    <?php endif; ?>
                    <td align="center" valign="middle">
                        <?php if ($kop && !empty($kop->naungan)): ?>
                            <div class="kop-naungan" style="font-size: <?php echo $sz_naungan; ?>; text-transform: <?php echo $case_trans; ?>;"><?php echo html_escape($kop->naungan); ?></div>
                        <?php endif; ?>
                        <?php if ($kop && !empty($kop->naungan_2)): ?>
                            <div class="kop-naungan-2" style="font-size: <?php echo $sz_naungan_2; ?>; text-transform: <?php echo $case_trans; ?>;"><?php echo html_escape($kop->naungan_2); ?></div>
                        <?php endif; ?>
                        <div class="kop-lembaga" style="font-size: <?php echo $sz_lembaga; ?>; text-transform: <?php echo $case_trans; ?>;"><?php echo html_escape($kop ? $kop->nama_lembaga : 'YAYASAN MIFTAHUL KHOER EL-ISTOHARY'); ?></div>
                        <?php if ($kop && !empty($kop->sub_nama)): ?>
                            <div class="kop-sub" style="font-size: <?php echo $sz_sub; ?>;"><?php echo html_escape($kop->sub_nama); ?></div>
                        <?php endif; ?>
                        <div class="kop-alamat" style="font-size: <?php echo $sz_alamat; ?>;"><?php echo nl2br(html_escape($kop ? $kop->alamat : '')); ?><?php echo (!empty($kop->kontak)) ? ' | ' . html_escape($kop->kontak) : ''; ?></div>
                    </td>
                    <?php if (!empty($logo_kanan_url)): ?>
                        <td width="75" align="center" valign="middle" style="padding-left: 10px;">
                            <img src="<?php echo $logo_kanan_url; ?>" alt="Logo Kanan" class="kop-logo" onerror="this.style.display='none'">
                        </td>
                    <?php elseif (!empty($logo_url) && $kop && $kop->layout_style === 'left_logo_center_text'): ?>
                        <td width="75"></td>
                    <?php endif; ?>
                </tr>
            </table>
        </div>

        <!-- JUDUL DOKUMEN PAYROLL -->
        <div class="payroll-header">
            <h4>DAFTAR PAYROLL PENGGAJIAN GURU & PEGAWAI</h4>
            <div class="sub-header" id="labelSubHeader">
                ARSIP KEUANGAN YAYASAN & DAFTAR INSTRUKSI PENDISTRIBUSIAN DANA BANK
            </div>
        </div>

        <!-- INFORMASI PERIODE & RINGKASAN REKAPITULASI -->
        <div class="row g-2 mb-3">
            <div class="col-md-7">
                <table class="info-meta-table">
                    <tr>
                        <td width="160"><strong>Nama Periode</strong></td>
                        <td width="10">:</td>
                        <td><strong><?php echo html_escape($periode->nama_periode); ?></strong> (Bulan <?php echo date('F', mktime(0, 0, 0, $periode->bulan, 10)); ?> <?php echo $periode->tahun; ?>)</td>
                    </tr>
                    <tr>
                        <td><strong>Rentang Hari Efektif / KBM</strong></td>
                        <td>:</td>
                        <td><?php echo date('d/m/Y', strtotime($periode->tanggal_mulai)); ?> s/d <?php echo date('d/m/Y', strtotime($periode->tanggal_selesai)); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Tanggal Pelaksanaan / Bayar</strong></td>
                        <td>:</td>
                        <td><?php echo $periode->tanggal_pembayaran ? date('d F Y', strtotime($periode->tanggal_pembayaran)) : date('d F Y'); ?></td>
                    </tr>
                    <tr>
                        <td><strong>Status Dokumen</strong></td>
                        <td>:</td>
                        <td>
                            <?php if ($periode->status === 'Dibayarkan'): ?>
                                <span class="badge bg-success text-white px-2 py-0.5">Sudah Dibayarkan / Didistribusikan</span>
                            <?php elseif ($periode->status === 'Final'): ?>
                                <span class="badge bg-primary text-white px-2 py-0.5">Final (Disahkan Siap Distribusi)</span>
                            <?php else: ?>
                                <span class="badge bg-warning text-dark px-2 py-0.5">Draft Penggajian</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                </table>
            </div>
            <div class="col-md-5">
                <div class="rekap-card">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-muted">Total Seluruh Penerima:</span>
                        <strong><?php echo $rekap['total_ptk']; ?> Orang</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-primary fw-semibold"><iconify-icon icon="solar:card-transfer-bold"></iconify-icon> Distribusi Transfer Bank:</span>
                        <strong class="text-primary"><?php echo $rekap['total_transfer']; ?> Orang (Rp <?php echo number_format($rekap['nominal_transfer'], 0, ',', '.'); ?>)</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <span class="text-warning-800 fw-semibold"><iconify-icon icon="solar:wallet-bold"></iconify-icon> Distribusi Tunai:</span>
                        <strong class="text-dark"><?php echo $rekap['total_tunai']; ?> Orang (Rp <?php echo number_format($rekap['nominal_tunai'], 0, ',', '.'); ?>)</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-1 border-top mt-1">
                        <strong class="text-dark">Total Beban Anggaran:</strong>
                        <strong class="text-dark fs-12">Rp <?php echo number_format($rekap['total_gaji'], 0, ',', '.'); ?></strong>
                    </div>
                    <?php if (!empty($rekap['per_bank'])): ?>
                        <div class="mt-1 pt-1 border-top text-xs text-muted" style="font-size: 9.5px;">
                            <strong>Rekap Bank:</strong>
                            <?php 
                            $bank_strs = [];
                            foreach ($rekap['per_bank'] as $bname => $bdata) {
                                $bank_strs[] = html_escape($bname) . ': ' . $bdata['count'] . ' rek (Rp ' . number_format($bdata['total'], 0, ',', '.') . ')';
                            }
                            echo implode(' | ', $bank_strs);
                            ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- TABEL DATA PAYROLL DENGAN KOLOM YANG TELAH DISEDERHANAKAN -->
        <table class="table-payroll" id="payrollTable">
            <thead>
                <tr>
                    <th width="35">No</th>
                    <th class="text-start" style="min-width: 170px;">Nama PTK & NIY</th>
                    <th width="90">Penugasan</th>
                    <th width="90">Bank Tujuan</th>
                    <th width="125">Nomor Rekening</th>
                    <th class="text-start" style="min-width: 140px;">Atas Nama Rekening</th>

                    <!-- Kolom Bersatu: Honor & Tunjangan -->
                    <th class="col-detail text-end" width="135">Honor & Tunjangan</th>
                    <th class="col-detail text-end" width="95">Potongan</th>

                    <!-- Nominal Bersih / Transfer -->
                    <th class="text-end" width="130" style="background-color: #e2e8f0;">Gaji Bersih / Transfer</th>
                    <th width="75">Metode</th>
                    <th width="95">Tanda Tangan / Paraf</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($slips)): ?>
                    <tr>
                        <td colspan="11" class="text-center py-4 text-muted">
                            Belum ada data slip penggajian pada periode ini. Silakan lakukan kalkulasi periode terlebih dahulu.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php 
                    $no = 1;
                    $sum_honor_tunjangan = 0;
                    $sum_potongan        = 0;
                    $sum_bersih          = 0;

                    foreach ($slips as $s): 
                        $honor_kbm = (float)$s->honor_jam_hadir + (float)$s->honor_jam_titip_asli + (float)$s->honor_jam_pengganti_titip + (float)$s->honor_jam_pengganti_penuh;
                        $tunjangan = (float)$s->total_tunjangan_rutin + (float)$s->total_tunjangan_insidental;
                        $honor_dan_tunjangan = (float)$s->gaji_pokok + $honor_kbm + (float)$s->honor_transport + (float)$s->honor_literasi + $tunjangan;
                        $bersih    = (float)$s->gaji_bersih;

                        $sum_honor_tunjangan += $honor_dan_tunjangan;
                        $sum_potongan        += (float)$s->total_potongan;
                        $sum_bersih          += $bersih;

                        $is_tf = ($s->metode_pembayaran === 'Transfer');
                        $row_metode = $is_tf ? 'Transfer' : 'Tunai';
                    ?>
                        <tr class="payroll-row" data-metode="<?php echo $row_metode; ?>" data-bersih="<?php echo $bersih; ?>">
                            <td class="text-center"><?php echo $no++; ?></td>
                            <td>
                                <strong><?php echo html_escape($s->nama_ptk . ($s->gelar_belakang ? ', ' . $s->gelar_belakang : '')); ?></strong>
                                <div class="text-muted" style="font-size: 9.5px;">NIY: <?php echo html_escape($s->niy ?: ($s->nuptk ?: '-')); ?></div>
                            </td>
                            <td class="text-center">
                                <span style="font-size: 10px;"><?php echo html_escape($s->penugasan); ?></span>
                            </td>
                            <td class="text-center fw-semibold">
                                <?php if (!empty($s->nama_bank)): ?>
                                    <span class="text-primary-800"><?php echo html_escape(strtoupper($s->nama_bank)); ?></span>
                                <?php else: ?>
                                    <span class="text-muted"><?php echo $is_tf ? 'Bank' : '-'; ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center font-monospace" style="font-size: 10.5px;">
                                <?php if (!empty($s->nomor_rekening)): ?>
                                    <strong><?php echo html_escape($s->nomor_rekening); ?></strong>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($s->atas_nama)): ?>
                                    <?php echo html_escape($s->atas_nama); ?>
                                <?php elseif (!empty($s->nomor_rekening)): ?>
                                    <?php echo html_escape($s->nama_ptk); ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>

                            <!-- Honor & Tunjangan (Gabungan Gaji Pokok, Jam KBM, Transport, Literasi, & Tunjangan) -->
                            <td class="col-detail text-end fw-semibold">
                                Rp <?php echo number_format($honor_dan_tunjangan, 0, ',', '.'); ?>
                            </td>
                            <td class="col-detail text-end text-danger">
                                <?php echo ((float)$s->total_potongan > 0) ? '- Rp ' . number_format((float)$s->total_potongan, 0, ',', '.') : 'Rp 0'; ?>
                            </td>

                            <!-- Gaji Bersih / Transfer -->
                            <td class="text-end fw-bold" style="background-color: #f8fafc; font-size: 11.5px;">
                                Rp <?php echo number_format($bersih, 0, ',', '.'); ?>
                            </td>
                            <td class="text-center">
                                <?php if ($is_tf): ?>
                                    <span class="badge-transfer"><iconify-icon icon="solar:card-transfer-bold"></iconify-icon> Transfer</span>
                                <?php else: ?>
                                    <span class="badge-tunai"><iconify-icon icon="solar:wallet-bold"></iconify-icon> Tunai</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center" style="color: #cbd5e1;">
                                <div style="border-bottom: 1px dotted #94a3b8; height: 18px; width: 85%; margin: 0 auto;"></div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="6" class="text-center text-uppercase">TOTAL KESELURUHAN</th>
                    <th class="col-detail text-end">Rp <?php echo number_format($sum_honor_tunjangan, 0, ',', '.'); ?></th>
                    <th class="col-detail text-end text-danger"><?php echo ($sum_potongan > 0) ? '- Rp ' . number_format($sum_potongan, 0, ',', '.') : 'Rp 0'; ?></th>
                    <th class="text-end fw-bold" id="totalBersihFooter" style="background-color: #e2e8f0; font-size: 12px;">
                        Rp <?php echo number_format($sum_bersih, 0, ',', '.'); ?>
                    </th>
                    <th colspan="2" class="text-center"><?php echo count($slips); ?> Orang</th>
                </tr>
            </tfoot>
        </table>

        <!-- TERBILANG TOTAL -->
        <div class="terbilang-box">
            <strong>Terbilang Total Dana Payroll:</strong> <em># <?php echo $terbilang; ?> #</em>
        </div>

        <!-- LEMBAR PENGESAHAN TANDA TANGAN (ARSIP & BANK) -->
        <div class="ttd-box">
            <table width="100%">
                <tr>
                    <td width="33%" align="center">
                        <div>Mengetahui & Menyetujui,</div>
                        <div class="fw-bold">Ketua Yayasan / Pimpinan</div>
                        <div class="ttd-space"></div>
                        <div class="fw-bold" style="text-decoration: underline;">( .................................................. )</div>
                        <div class="text-muted" style="font-size: 9.5px;">NIP/NIY: .......................................</div>
                    </td>
                    <td width="34%" align="center">
                        <div><?php echo html_escape(!empty($kota_lembaga) ? $kota_lembaga : 'Kab. Ciamis'); ?>, <?php echo $periode->tanggal_pembayaran ? date('d F Y', strtotime($periode->tanggal_pembayaran)) : date('d F Y'); ?></div>
                        <div class="fw-bold">Bendahara / Penggajian</div>
                        <div class="ttd-space"></div>
                        <div class="fw-bold" style="text-decoration: underline;">( .................................................. )</div>
                        <div class="text-muted" style="font-size: 9.5px;">NIP/NIY: .......................................</div>
                    </td>
                    <td width="33%" align="center">
                        <div>Diterima & Diproses Oleh,</div>
                        <div class="fw-bold">Petugas Bank Penyalur (Payroll)</div>
                        <div class="ttd-space"></div>
                        <div class="fw-bold" style="text-decoration: underline;">( .................................................. )</div>
                        <div class="text-muted" style="font-size: 9.5px;">Tanda Tangan & Cap Validasi Bank</div>
                    </td>
                </tr>
            </table>
        </div>

        <div style="font-size: 9px; color: #64748b; margin-top: 14px; border-top: 1px dashed #cbd5e1; padding-top: 5px; display: flex; justify-content: space-between;">
            <span>* Dokumen daftar payroll resmi ini diterbitkan secara otomatis oleh Sistem Informasi Penggajian MKDC untuk keperluan arsip bendahara & distribusi perbankan.</span>
            <span>Waktu Cetak: <strong><?php echo date('d/m/Y H:i'); ?> WIB</strong></span>
        </div>
    </div>

    <!-- JAVASCRIPT SWITCH MODE DAN FILTER -->
    <script>
        let currentMode = 'detail';

        function switchMode(mode) {
            currentMode = mode;
            const btnDetail = document.getElementById('btnModeDetail');
            const btnBank   = document.getElementById('btnModeBank');
            const detailCols = document.querySelectorAll('.col-detail');
            const labelSubHeader = document.getElementById('labelSubHeader');

            if (mode === 'bank') {
                btnBank.classList.add('active');
                btnDetail.classList.remove('active');
                detailCols.forEach(el => el.style.display = 'none');
                labelSubHeader.innerHTML = 'DAFTAR INSTRUKSI PENDISTRIBUSIAN DANA TRANSFER PERBANKAN (PAYROLL BANK)';
            } else {
                btnDetail.classList.add('active');
                btnBank.classList.remove('active');
                detailCols.forEach(el => el.style.display = '');
                labelSubHeader.innerHTML = 'ARSIP KEUANGAN YAYASAN & DAFTAR INSTRUKSI PENDISTRIBUSIAN DANA BANK';
            }
        }

        function filterTable() {
            const filter = document.getElementById('filterMetode').value;
            const rows = document.querySelectorAll('.payroll-row');
            let visibleCount = 0;
            let subtotalBersih = 0;

            rows.forEach(r => {
                const met = r.getAttribute('data-metode');
                const bersih = parseFloat(r.getAttribute('data-bersih')) || 0;

                if (filter === 'all' || met === filter) {
                    r.style.display = '';
                    visibleCount++;
                    subtotalBersih += bersih;
                } else {
                    r.style.display = 'none';
                }
            });

            // Re-numbering baris yang tampak
            let no = 1;
            rows.forEach(r => {
                if (r.style.display !== 'none') {
                    r.cells[0].textContent = no++;
                }
            });
        }
    </script>
</body>
</html>
