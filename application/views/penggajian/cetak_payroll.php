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

        .doc-section {
            background: #fff;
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
        .kop-naungan, .kop-naungan-2 {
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

        /* Judul Dokumen Payroll */
        .payroll-header {
            text-align: center;
            margin-bottom: 14px;
        }
        .payroll-header h4 {
            margin: 0;
            font-weight: 800;
            font-size: 15px;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            text-decoration: underline;
            color: #0f172a;
        }
        .payroll-header .sub-header {
            font-size: 11px;
            font-weight: 600;
            color: #475569;
            margin-top: 3px;
        }

        /* Info Meta Sederhana */
        .info-meta-table td {
            padding: 2px 6px;
            font-size: 11px;
            vertical-align: top;
        }

        /* Tabel Payroll */
        .table-payroll {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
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
        /* Pastikan tfoot tidak berulang di setiap halaman cetak */
        .table-payroll tfoot,
        .table-surat-bank tfoot,
        tfoot {
            display: table-row-group;
        }
        .table-payroll tfoot th, 
        .table-payroll tfoot td {
            background-color: #f1f5f9;
            font-weight: 700;
            border: 1.5px solid #475569;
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

        /* Nav Pills Tampilan */
        .nav-pills-custom .btn {
            font-size: 12px;
            padding: 5px 12px;
            border-radius: 6px;
            font-weight: 600;
        }
        .nav-pills-custom .btn.active {
            background-color: #1e40af !important;
            color: #ffffff !important;
            box-shadow: 0 2px 4px rgba(30, 64, 175, 0.25);
        }

        .page-break-divider {
            border-top: 2px dashed #94a3b8;
            margin: 30px 0;
            padding-top: 20px;
            position: relative;
            text-align: center;
        }
        .page-break-divider span {
            position: absolute;
            top: -11px;
            background: #f1f5f9;
            padding: 2px 14px;
            font-size: 10px;
            font-weight: 600;
            color: #64748b;
            border-radius: 10px;
            border: 1px solid #cbd5e1;
        }

        /* Styling Khusus Surat Pengantar Resmi Bank (Lembar 1) */
        .doc-section-surat {
            background: #ffffff;
            max-width: 860px;
            margin: 0 auto 30px auto;
            padding: 24px 34px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.06);
            color: #000000;
            font-family: 'Times New Roman', Times, serif;
        }
        .doc-section-surat .kop-surat {
            border-bottom: 3px double #000000;
            padding-bottom: 8px;
            margin-bottom: 16px;
        }
        .doc-section-surat p {
            margin-bottom: 12px;
            line-height: 1.6;
        }
        .table-surat-bank th {
            border: 1px solid #000000;
            padding: 6px 8px;
            text-align: center;
            vertical-align: middle;
            font-weight: 700;
            background-color: #f8fafc;
            color: #000000;
        }
        .table-surat-bank td {
            border: 1px solid #000000;
            padding: 6px 8px;
            color: #000000;
        }
        .editable-field {
            border-bottom: 1px dashed #94a3b8;
            padding: 1px 4px;
            display: inline-block;
            outline: none;
            min-width: 60px;
        }
        .editable-field:hover,
        .editable-field:focus {
            background-color: #fef08a;
            border-bottom: 1px solid #ca8a04;
        }

        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                font-size: 9.5pt;
                color: #000000;
            }
            .btn-action-bar, .no-print, .page-break-divider {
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
            .doc-section-surat {
                page-break-after: always !important;
                break-after: page !important;
                max-width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                box-shadow: none !important;
            }
            .doc-section-surat .editable-field {
                border-bottom: none !important;
            }
            .table-surat-bank th {
                background-color: #f1f5f9 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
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
            /* Hilangkan pengulangan total nominal di setiap halaman jika tabel terbagi dua */
            tfoot,
            .table-payroll tfoot,
            .table-surat-bank tfoot {
                display: table-row-group !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .table-payroll tr,
            .table-surat-bank tr {
                page-break-inside: avoid !important;
                break-inside: avoid !important;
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
            .ttd-space {
                height: 46px !important;
            }
            .page-break {
                page-break-before: always !important;
                break-before: page !important;
            }
            .doc-hidden-print {
                display: none !important;
            }
        }
    </style>
    <style id="dynamicPrintStyle">
        @page {
            size: auto;
            margin: 8mm 6mm;
        }
        @page portrait-page {
            size: portrait;
            margin: 15mm 15mm;
        }
        @page landscape-page {
            size: landscape;
            margin: 8mm 6mm;
        }
        .doc-section-surat {
            page: portrait-page;
        }
        .doc-section-landscape {
            page: landscape-page;
        }
    </style>
</head>
<body>

    <!-- ACTION BAR (Hanya Tampil di Layar Monitor) -->
    <div class="btn-action-bar no-print">
        <div class="d-flex align-items-center gap-2">
            <a href="<?php echo url('penggajian'); ?>" class="btn btn-outline-secondary btn-sm d-flex align-items-center gap-1">
                <iconify-icon icon="solar:arrow-left-bold"></iconify-icon> Daftar Periode
            </a>
            <a href="<?php echo url('penggajian/periode_detail/' . $periode->id_periode); ?>" class="btn btn-outline-primary btn-sm d-flex align-items-center gap-1">
                <iconify-icon icon="solar:eye-bold"></iconify-icon> Kelola Slip
            </a>
        </div>

        <!-- Filter Pilihan Cetak Dokumen -->
        <div class="d-flex align-items-center gap-1 nav-pills-custom bg-light p-1 rounded border flex-wrap">
            <button type="button" class="btn btn-sm btn-light active" id="btnFilterBankAll" onclick="setDocFilter('bank_all')">
                <iconify-icon icon="solar:documents-minimalistic-bold" class="me-1 text-success"></iconify-icon> Paket Bank (Surat + Lampiran)
            </button>
            <button type="button" class="btn btn-sm btn-light" id="btnFilterSurat" onclick="setDocFilter('surat')">
                <iconify-icon icon="solar:letter-bold" class="me-1 text-info"></iconify-icon> Lembar 1: Surat Bank (Portrait)
            </button>
            <button type="button" class="btn btn-sm btn-light" id="btnFilterTransfer" onclick="setDocFilter('transfer')">
                <iconify-icon icon="solar:card-transfer-bold" class="me-1 text-primary"></iconify-icon> Lembar 2: Lampiran Transfer
            </button>
            <button type="button" class="btn btn-sm btn-light" id="btnFilterTunai" onclick="setDocFilter('tunai')">
                <iconify-icon icon="solar:wallet-bold" class="me-1 text-warning-800"></iconify-icon> Khusus Tunai (Kas Internal)
            </button>
            <button type="button" class="btn btn-sm btn-light" id="btnFilterAll" onclick="setDocFilter('all')">
                <iconify-icon icon="solar:folder-with-files-bold" class="me-1 text-secondary"></iconify-icon> Semua Dokumen
            </button>
        </div>

        <div class="d-flex align-items-center gap-2">
            <a href="<?php echo url('penggajian/export_payroll_bank/' . $periode->id_periode); ?>" class="btn btn-success btn-sm d-flex align-items-center gap-1" title="Download Format Excel (.xlsx) Distribusi Payroll & Bank">
                <iconify-icon icon="solar:file-download-bold"></iconify-icon> Download Excel (.xlsx)
            </a>
            <button onclick="window.print()" class="btn btn-primary btn-sm d-flex align-items-center gap-1 fw-semibold shadow-sm">
                <iconify-icon icon="solar:printer-bold"></iconify-icon> Cetak Dokumen (Print / PDF)
            </button>
        </div>
    </div>

    <!-- WRAPPER UTAMA KERTAS CETAK -->
    <div class="payroll-wrapper">

        <?php
        // Helper Render Kop Surat Resmi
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
        if (empty($logo_url)) {
            $logo_url = base_url('assets/logoCiamis.jpg');
        }

        $logo_kanan_url = '';
        if ($kop && !empty($kop->logo_kanan)) {
            if (file_exists(FCPATH . 'uploads/kop_logo/' . $kop->logo_kanan)) {
                $logo_kanan_url = base_url('uploads/kop_logo/' . $kop->logo_kanan);
            } elseif (file_exists(FCPATH . 'uploads/kop/' . $kop->logo_kanan)) {
                $logo_kanan_url = base_url('uploads/kop/' . $kop->logo_kanan);
            } else {
                $logo_kanan_url = base_url('uploads/kop_logo/' . $kop->logo_kanan);
            }
        }
        if (empty($logo_kanan_url)) {
            $logo_kanan_url = base_url('assets/logo_smp.png');
        }

        $sz_naungan   = !empty($kop->font_size_naungan) ? $kop->font_size_naungan . 'px' : '14px';
        $sz_naungan_2 = !empty($kop->font_size_naungan_2) ? $kop->font_size_naungan_2 . 'px' : '13px';
        $sz_lembaga   = !empty($kop->font_size_lembaga) ? $kop->font_size_lembaga . 'px' : '20px';
        $sz_sub       = !empty($kop->font_size_sub) ? $kop->font_size_sub . 'px' : '11px';
        $sz_alamat    = !empty($kop->font_size_alamat) ? $kop->font_size_alamat . 'px' : '10px';
        $case_trans   = (!empty($kop->case_style) && $kop->case_style === 'custom') ? 'none' : 'uppercase';

        $renderKop = function() use ($logo_url, $logo_kanan_url, $kop, $sz_naungan, $sz_naungan_2, $sz_lembaga, $sz_sub, $sz_alamat, $case_trans) {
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
                            <div class="kop-lembaga" style="font-size: <?php echo $sz_lembaga; ?>; text-transform: <?php echo $case_trans; ?>;"><?php echo html_escape($kop ? $kop->nama_lembaga : 'SMP MIFTAHUL KHOER BOARDING SCHOOL'); ?></div>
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
        <?php
        };

        // Hitung total transfer bank untuk Lembar 1 (Surat Pengantar)
        $sum_tf_bruto    = 0;
        $sum_tf_potongan = 0;
        $sum_tf_bersih   = 0;

        foreach ($slips_transfer as $st) {
            $bersih   = (float)($st->gaji_bersih ?? 0);
            $potongan = (float)($st->total_potongan ?? 0);
            $bruto    = $bersih + $potongan;

            $sum_tf_bruto    += $bruto;
            $sum_tf_potongan += $potongan;
            $sum_tf_bersih   += $bersih;
        }

        $total_pegawai_tf  = count($slips_transfer);
        $terbilang_pegawai = !empty($terbilang_pegawai_transfer) ? $terbilang_pegawai_transfer : $this->gaji_model->terbilang($total_pegawai_tf);
        $terbilang_tf      = !empty($terbilang_transfer) ? $terbilang_transfer : ($this->gaji_model->terbilang($sum_tf_bersih) . ' Rupiah');
        $nama_bulan_teks   = !empty($nama_bulan) ? $nama_bulan : date('F', mktime(0, 0, 0, $periode->bulan, 10));

        $nama_kepsek = !empty($kepsek->nama_ptk) 
            ? (($kepsek->gelar_depan ? $kepsek->gelar_depan . ' ' : '') . $kepsek->nama_ptk . ($kepsek->gelar_belakang ? ', ' . $kepsek->gelar_belakang : '')) 
            : 'Dr. SITI JULAEHA, M.Pd.';
        $niy_kepsek  = !empty($kepsek->niy) ? $kepsek->niy : '20150715002002';

        $nama_bendahara = !empty($bendahara->nama_ptk) 
            ? (($bendahara->gelar_depan ? $bendahara->gelar_depan . ' ' : '') . $bendahara->nama_ptk . ($bendahara->gelar_belakang ? ', ' . $bendahara->gelar_belakang : '')) 
            : 'KIKI BAEHAQI S M, S.Pd.';
        $niy_bendahara  = !empty($bendahara->niy) ? $bendahara->niy : '20150715001001';

        if (!isset($pengaturan)) {
            $pengaturan = $this->gaji_model->get_pengaturan();
        }
        $rek_utama_bank  = !empty($pengaturan['rekening_utama_bank']) ? $pengaturan['rekening_utama_bank'] : 'Bank BJB';
        $rek_utama_nomor = !empty($pengaturan['rekening_utama_nomor']) ? $pengaturan['rekening_utama_nomor'] : '';
        $rek_utama_nama  = !empty($pengaturan['rekening_utama_nama']) ? $pengaturan['rekening_utama_nama'] : 'Yayasan Miftahul Khoer El-Istohary';
        ?>

        <!-- =================================================================== -->
        <!-- LEMBAR 1: SURAT PENGANTAR STANDAR BANK (PERMOHONAN PEMINDAHBUKUAN) -->
        <!-- =================================================================== -->
        <div class="doc-section doc-section-surat" id="docSectionSurat">
            <?php $renderKop(); ?>

            <!-- Meta Surat & Tujuan -->
            <table class="table-surat-meta" style="width: 100%; border-collapse: collapse; margin-top: 10px; margin-bottom: 20px; font-size: 11pt; line-height: 1.45;">
                <tr>
                    <td style="width: 58%; vertical-align: top; padding: 0;">
                        <table style="width: 100%; border-collapse: collapse;">
                            <tr>
                                <td style="width: 80px; vertical-align: top;">Nomor</td>
                                <td style="width: 15px; vertical-align: top; text-align: center;">:</td>
                                <td style="vertical-align: top;">
                                    <span class="editable-field" contenteditable="true" title="Klik untuk mengedit nomor surat">
                                        <?php echo !empty($periode->nomor_surat) ? html_escape($periode->nomor_surat) : '421.3/' . str_pad($periode->id_periode, 3, '0', STR_PAD_LEFT) . '-SMP-MK/TU/' . date('m') . '/' . $periode->tahun; ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td style="vertical-align: top;">Sifat</td>
                                <td style="vertical-align: top; text-align: center;">:</td>
                                <td style="vertical-align: top; font-weight: 600;">Penting</td>
                            </tr>
                            <tr>
                                <td style="vertical-align: top;">Lampiran</td>
                                <td style="vertical-align: top; text-align: center;">:</td>
                                <td style="vertical-align: top;">1 (Satu) Stel</td>
                            </tr>
                            <tr>
                                <td style="vertical-align: top;">Hal</td>
                                <td style="vertical-align: top; text-align: center;">:</td>
                                <td style="vertical-align: top; font-weight: 700; line-height: 1.35;">
                                    Permohonan Pemindahbukuan untuk Pembayaran Honor Pegawai Tetap Yayasan Bulan <?php echo $nama_bulan_teks; ?> <?php echo $periode->tahun; ?>
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td style="width: 42%; vertical-align: top; padding-left: 15px;">
                        <div style="margin-bottom: 14px; text-align: right; padding-right: 5px;">
                            <span class="editable-field" contenteditable="true" title="Klik untuk edit kota & tanggal">Ciamis, <?php echo $nama_bulan_teks; ?> <?php echo $periode->tahun; ?></span>
                        </div>
                        <div style="line-height: 1.4;">
                            Kepada :<br>
                            Yth. <strong>Pimpinan Bank BJB</strong><br>
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<strong>Cabang Ciamis</strong><br>
                            di<br>
                            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<strong>Tempat</strong>
                        </div>
                    </td>
                </tr>
            </table>

            <!-- Paragraf Isi Surat -->
            <div style="font-size: 11pt; line-height: 1.6; text-align: justify; margin-bottom: 14px; color: #000000;">
                <p style="text-indent: 32px; margin-bottom: 12px;">
                    Disampaikan dengan hormat, bahwa penyaluran uang untuk Pembayaran Gaji bagi Pegawai Tetap Yayasan (GTY) SMP Miftahul Khoer Boarding School Bulan <strong><?php echo $nama_bulan_teks; ?> <?php echo $periode->tahun; ?></strong> akan dibayarkan. Pembayaran Gaji tersebut dibayarkan melalui Bank Jabar dan Banten Cabang Ciamis.
                </p>
                <p style="text-indent: 32px; margin-bottom: 14px;">
                    Guna kepentingan tersebut di atas, bersama ini kami sampaikan bukti penarikan dari Bank Jabar dan Banten yang telah ditanda-tangani oleh SMP Miftahul Khoer Boarding School Ciamis untuk <strong><?php echo $total_pegawai_tf; ?> (<?php echo ucwords(trim($terbilang_pegawai)); ?>)</strong> pegawai, sebesar <strong>Rp. <?php echo number_format($sum_tf_bersih, 0, ',', '.'); ?>,- (<?php echo ucwords(trim($terbilang_tf)); ?>)</strong> kepada Bank Jabar dan Banten Cabang Ciamis untuk disalurkan melalui program non-tunai ke rekening dengan rincian sebagai berikut :
                </p>
            </div>

            <!-- Tabel Rekapitulasi Pemindahbukuan Sesuai Format Standar Bank -->
            <table class="table-surat-bank" style="width: 100%; border-collapse: collapse; margin-bottom: 18px; font-size: 10.5pt;">
                <thead>
                    <tr>
                        <th rowspan="2" style="border: 1px solid #000; padding: 6px 4px; text-align: center; vertical-align: middle; width: 35px;">No</th>
                        <th rowspan="2" style="border: 1px solid #000; padding: 6px 8px; text-align: center; vertical-align: middle;">Nama / Nomor Rekening / Bank</th>
                        <th colspan="3" style="border: 1px solid #000; padding: 5px 8px; text-align: center; vertical-align: middle;">Nominal</th>
                        <th rowspan="2" style="border: 1px solid #000; padding: 6px 8px; text-align: center; vertical-align: middle; width: 85px;">Ket</th>
                    </tr>
                    <tr>
                        <th style="border: 1px solid #000; padding: 5px 6px; text-align: center; width: 120px;">Bruto</th>
                        <th style="border: 1px solid #000; padding: 5px 6px; text-align: center; width: 95px;">Pajak</th>
                        <th style="border: 1px solid #000; padding: 5px 6px; text-align: center; width: 130px;">Jumlah Transferan</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="border: 1px solid #000; padding: 8px 6px; text-align: center; vertical-align: top;">1</td>
                        <td style="border: 1px solid #000; padding: 8px 10px; vertical-align: top; line-height: 1.35;">
                            <div style="font-weight: 700;"><?php echo html_escape($rek_utama_nama); ?></div>
                            <div style="font-size: 10pt; margin-top: 2px;">Bank : <strong><?php echo html_escape($rek_utama_bank); ?></strong></div>
                            <div style="font-size: 10pt;">No Rekening : <em><?php echo !empty($rek_utama_nomor) ? html_escape($rek_utama_nomor) : 'Terlampir'; ?></em></div>
                        </td>
                        <td style="border: 1px solid #000; padding: 8px 8px; text-align: right; vertical-align: middle; white-space: nowrap;">
                            Rp <?php echo number_format($sum_tf_bruto, 0, ',', '.'); ?>
                        </td>
                        <td style="border: 1px solid #000; padding: 8px 8px; text-align: right; vertical-align: middle; white-space: nowrap;">
                            <?php echo ($sum_tf_potongan > 0) ? 'Rp ' . number_format($sum_tf_potongan, 0, ',', '.') : '-'; ?>
                        </td>
                        <td style="border: 1px solid #000; padding: 8px 8px; text-align: right; vertical-align: middle; font-weight: 700; white-space: nowrap;">
                            Rp <?php echo number_format($sum_tf_bersih, 0, ',', '.'); ?>
                        </td>
                        <td style="border: 1px solid #000; padding: 8px 6px; text-align: center; vertical-align: middle; font-weight: 600;">
                            Terlampir
                        </td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr style="font-weight: 700; background-color: #f8fafc;">
                        <td colspan="2" style="border: 1px solid #000; padding: 7px 10px; text-align: center;">JUMLAH</td>
                        <td style="border: 1px solid #000; padding: 7px 8px; text-align: right; white-space: nowrap;">
                            Rp <?php echo number_format($sum_tf_bruto, 0, ',', '.'); ?>
                        </td>
                        <td style="border: 1px solid #000; padding: 7px 8px; text-align: right; white-space: nowrap;">
                            <?php echo ($sum_tf_potongan > 0) ? 'Rp ' . number_format($sum_tf_potongan, 0, ',', '.') : '-'; ?>
                        </td>
                        <td style="border: 1px solid #000; padding: 7px 8px; text-align: right; white-space: nowrap;">
                            Rp <?php echo number_format($sum_tf_bersih, 0, ',', '.'); ?>
                        </td>
                        <td style="border: 1px solid #000; padding: 7px 6px;"></td>
                    </tr>
                </tfoot>
            </table>

            <!-- Paragraf Penutup -->
            <p style="font-size: 11pt; line-height: 1.6; margin-bottom: 25px;">
                Demikian atas bantuan dan kerjasamanya yang baik, kami sampaikan terima kasih.
            </p>

            <!-- Tanda Tangan Pengesahan Sesuai Acuan Dokumen -->
            <table style="width: 100%; border-collapse: collapse; font-size: 11pt; margin-top: 15px; page-break-inside: avoid;">
                <tr>
                    <td style="width: 50%; vertical-align: top; padding-left: 15px;">
                        <div style="font-weight: 700; margin-bottom: 58px;">
                            Kepala SMP Miftahul Khoer BS
                        </div>
                        <div>
                            <strong style="text-decoration: underline; font-size: 11.5pt;">
                                <?php echo html_escape($nama_kepsek); ?>
                            </strong>
                        </div>
                        <div style="font-size: 10pt; color: #000000; margin-top: 2px;">
                            NIY. <?php echo html_escape($niy_kepsek); ?>
                        </div>
                    </td>
                    <td style="width: 50%; vertical-align: top; text-align: left; padding-left: 50px;">
                        <div style="margin-bottom: 4px;">
                            <span class="editable-field" contenteditable="true" title="Klik untuk edit kota & tanggal">Panjalu, <?php echo $nama_bulan_teks; ?> <?php echo $periode->tahun; ?></span>
                        </div>
                        <div style="font-weight: 700; margin-bottom: 58px;">
                            Bendahara Gaji,
                        </div>
                        <div>
                            <strong style="text-decoration: underline; font-size: 11.5pt;">
                                <?php echo html_escape($nama_bendahara); ?>
                            </strong>
                        </div>
                        <div style="font-size: 10pt; color: #000000; margin-top: 2px;">
                            NIY. <?php echo html_escape($niy_bendahara); ?>
                        </div>
                    </td>
                </tr>
            </table>

            <div class="no-print mt-4 pt-2 border-top text-muted d-flex justify-content-between align-items-center" style="font-size: 10px; font-family: sans-serif;">
                <span><iconify-icon icon="solar:info-circle-bold" class="text-primary me-1"></iconify-icon> <em>Teks dengan garis bawah putus-putus (Nomor Surat, Kota, Tanggal) dapat diedit langsung di layar sebelum dicetak.</em></span>
                <span class="badge bg-light text-dark border">Lembar 1: Permohonan Bank</span>
            </div>
        </div>

        <!-- DIVIDER VISUAL DI LAYAR (SEBELUM LEMBAR 2) -->
        <div class="page-break-divider no-print" id="dividerTransfer">
            <span>Lembar 2: Lampiran Distribusi Payroll Transfer Bank (Format Landscape)</span>
        </div>

        <!-- =================================================================== -->
        <!-- DOKUMEN 1: KHUSUS TRANSFER BANK (DISERAHKAN KE PETUGAS BANK)        -->
        <!-- =================================================================== -->
        <div class="doc-section doc-section-landscape" id="docSectionTransfer">
            <?php $renderKop(); ?>

            <div class="payroll-header">
                <h4>DAFTAR DISTRIBUSI PAYROLL GAJI (TRANSFER BANK)</h4>
                <div class="sub-header">
                    LAMPIRAN SURAT PERMOHONAN PEMINDAHBUKUAN / BATCH TRANSFER GAJI DAN HONOR GURU & PEGAWAI
                </div>
            </div>

            <!-- Informasi Periode & Rekening Sumber Payroll (2 Kolom x 3 Baris) -->
            <div class="mb-2">
                <table class="info-meta-table" style="width: 100%;">
                    <tr>
                        <td style="width: 175px; white-space: nowrap;"><strong>Nama Periode</strong></td>
                        <td style="width: 8px;">:</td>
                        <td style="width: 38%;"><strong><?php echo html_escape($periode->nama_periode); ?></strong> (Bulan <?php echo date('F', mktime(0, 0, 0, $periode->bulan, 10)); ?> <?php echo $periode->tahun; ?>)</td>

                        <td style="width: 140px; padding-left: 24px; white-space: nowrap;"><strong>Tanggal Transfer</strong></td>
                        <td style="width: 8px;">:</td>
                        <td><strong><?php echo $periode->tanggal_pembayaran ? date('d F Y', strtotime($periode->tanggal_pembayaran)) : date('d F Y'); ?></strong></td>
                    </tr>
                    <tr>
                        <td style="white-space: nowrap;"><strong>Rentang Hari Efektif KBM</strong></td>
                        <td>:</td>
                        <td><?php echo date('d/m/Y', strtotime($periode->tanggal_mulai)); ?> s/d <?php echo date('d/m/Y', strtotime($periode->tanggal_selesai)); ?></td>

                        <td style="padding-left: 24px; white-space: nowrap;"><strong>Nomor Rekening</strong></td>
                        <td>:</td>
                        <td><strong><?php echo html_escape($rek_utama_nomor ?: '-'); ?></strong><?php echo !empty($rek_utama_bank) ? ' (' . html_escape($rek_utama_bank) . ')' : ''; ?></td>
                    </tr>
                    <tr>
                        <td style="white-space: nowrap;"><strong>Total Penerima Transfer</strong></td>
                        <td>:</td>
                        <td><span class="badge bg-primary px-2 py-0.5"><?php echo count($slips_transfer); ?> Orang</span></td>

                        <td style="padding-left: 24px; white-space: nowrap;"><strong>Atas Nama</strong></td>
                        <td>:</td>
                        <td><strong><?php echo html_escape($rek_utama_nama ?: '-'); ?></strong></td>
                    </tr>
                </table>
            </div>

            <!-- TABEL PAYROLL KHUSUS TRANSFER (TIDAK ADA KOLOM METODE) -->
            <table class="table-payroll">
                <thead>
                    <tr>
                        <th width="35">No</th>
                        <th class="text-start" style="min-width: 175px;">Nama PTK & NIY</th>
                        <th width="95">Penugasan</th>
                        <th width="90">Bank Tujuan</th>
                        <th width="135">Nomor Rekening</th>
                        <th class="text-start" style="min-width: 145px;">Atas Nama Rekening</th>
                        <th class="text-end" width="135">Honor & Tunjangan</th>
                        <th class="text-end" width="95">Potongan</th>
                        <th class="text-end" width="135" style="background-color: #e2e8f0;">Nominal Transfer (Rp)</th>
                        <th width="100">Paraf / Validasi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($slips_transfer)): ?>
                        <tr>
                            <td colspan="10" class="text-center py-4 text-muted">
                                Tidak ada data penerima gaji via Transfer Bank pada periode ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php 
                        $no_tf = 1;
                        $sum_tf_honor_tunjangan = 0;
                        $sum_tf_potongan        = 0;
                        $sum_tf_bersih          = 0;

                        foreach ($slips_transfer as $s): 
                            $honor_kbm = (float)$s->honor_jam_hadir + (float)$s->honor_jam_titip_asli + (float)$s->honor_jam_pengganti_titip + (float)$s->honor_jam_pengganti_penuh;
                            $tunjangan = (float)$s->total_tunjangan_rutin + (float)$s->total_tunjangan_insidental;
                            $honor_dan_tunjangan = (float)$s->gaji_pokok + $honor_kbm + (float)$s->honor_transport + (float)($s->honor_piket ?? 0) + (float)$s->honor_literasi + $tunjangan;
                            $bersih    = (float)$s->gaji_bersih;

                            $sum_tf_honor_tunjangan += $honor_dan_tunjangan;
                            $sum_tf_potongan        += (float)$s->total_potongan;
                            $sum_tf_bersih          += $bersih;
                        ?>
                            <tr>
                                <td class="text-center"><?php echo $no_tf++; ?></td>
                                <td>
                                    <strong><?php echo html_escape($s->nama_ptk . ($s->gelar_belakang ? ', ' . $s->gelar_belakang : '')); ?></strong>
                                    <div class="text-muted" style="font-size: 9.5px;">NIY: <?php echo html_escape($s->niy ?: ($s->nuptk ?: '-')); ?></div>
                                </td>
                                <td class="text-center">
                                    <span style="font-size: 10px;"><?php echo html_escape($s->penugasan); ?></span>
                                </td>
                                <td class="text-center fw-semibold text-primary">
                                    <?php echo html_escape(strtoupper($s->nama_bank ?: '-')); ?>
                                </td>
                                <td class="text-center font-monospace fw-bold" style="font-size: 11px;">
                                    <?php echo html_escape($s->nomor_rekening ?: '-'); ?>
                                </td>
                                <td>
                                    <?php echo html_escape($s->atas_nama ?: $s->nama_ptk); ?>
                                </td>
                                <td class="text-end fw-semibold">
                                    Rp <?php echo number_format($honor_dan_tunjangan, 0, ',', '.'); ?>
                                </td>
                                <td class="text-end text-danger">
                                    <?php echo ((float)$s->total_potongan > 0) ? '- Rp ' . number_format((float)$s->total_potongan, 0, ',', '.') : 'Rp 0'; ?>
                                </td>
                                <td class="text-end fw-bold" style="background-color: #f8fafc; font-size: 11.5px;">
                                    Rp <?php echo number_format($bersih, 0, ',', '.'); ?>
                                </td>
                                <td class="text-center">
                                    <div style="border-bottom: 1px dotted #94a3b8; height: 18px; width: 85%; margin: 0 auto;"></div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <!-- TOTAL NOMINAL TRANSFER HANYA ADA DI BAGIAN BAWAH TABEL -->
                <tfoot>
                    <tr>
                        <th colspan="6" class="text-center text-uppercase">TOTAL NOMINAL TRANSFER BANK</th>
                        <th class="text-end">Rp <?php echo number_format($sum_tf_honor_tunjangan ?? 0, 0, ',', '.'); ?></th>
                        <th class="text-end text-danger"><?php echo (!empty($sum_tf_potongan) && $sum_tf_potongan > 0) ? '- Rp ' . number_format($sum_tf_potongan, 0, ',', '.') : 'Rp 0'; ?></th>
                        <th class="text-end fw-bold" style="background-color: #e2e8f0; font-size: 12px;">
                            Rp <?php echo number_format($sum_tf_bersih ?? 0, 0, ',', '.'); ?>
                        </th>
                        <th class="text-center"><?php echo count($slips_transfer); ?> Orang</th>
                    </tr>
                </tfoot>
            </table>

            <!-- TERBILANG TOTAL KHUSUS TRANSFER BANK -->
            <div class="terbilang-box">
                <strong>Terbilang Total Dana Transfer Bank:</strong> <em># <?php echo $terbilang_transfer; ?> #</em>
                <?php if (!empty($rekap['per_bank'])): ?>
                    <div class="mt-1 pt-1 border-top text-muted" style="font-size: 9.5px;">
                        <strong>Rincian Penyaluran Per Bank:</strong>
                        <?php 
                        $bank_strs = [];
                        foreach ($rekap['per_bank'] as $bname => $bdata) {
                            $bank_strs[] = html_escape($bname) . ': ' . $bdata['count'] . ' Rekening (Rp ' . number_format($bdata['total'], 0, ',', '.') . ')';
                        }
                        echo implode(' &bull; ', $bank_strs);
                        ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- LEMBAR PENGESAHAN TANDA TANGAN (KHUSUS TRANSFER DENGAN BANK) -->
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
                <span>* Lampiran 1: Dokumen Instruksi Payroll Transfer Resmi Bank. Diterbitkan oleh Sistem MKDC.</span>
                <span>Waktu Cetak: <strong><?php echo date('d/m/Y H:i'); ?> WIB</strong></span>
            </div>
        </div>

        <!-- =================================================================== -->
        <!-- PEMISAH HALAMAN (PAGE BREAK) UNTUK CETAK TUNAI                      -->
        <!-- =================================================================== -->
        <?php if (!empty($slips_tunai)): ?>
            <div class="page-break-divider no-print" id="dividerTunai">
                <span>Pemisah Halaman Cetak: Halaman 2 (Khusus Pembayaran Tunai)</span>
            </div>

            <!-- =================================================================== -->
            <!-- DOKUMEN 2: KHUSUS PEMBAYARAN TUNAI (TANDA TERIMA KAS INTERNAL)      -->
            <!-- =================================================================== -->
            <div class="doc-section doc-section-landscape page-break" id="docSectionTunai">
                <?php $renderKop(); ?>

                <div class="payroll-header">
                    <h4>DAFTAR PEMBAYARAN GAJI & HONOR TUNAI (CASH)</h4>
                    <div class="sub-header">
                        BUKTI PENDISTRIBUSIAN DAN TANDA TERIMA PEMBAYARAN GAJI TUNAI INTERNAL
                    </div>
                </div>

                <!-- Informasi Periode Sederhana -->
                <div class="mb-2">
                    <table class="info-meta-table">
                        <tr>
                            <td width="160"><strong>Nama Periode</strong></td>
                            <td width="10">:</td>
                            <td><strong><?php echo html_escape($periode->nama_periode); ?></strong> (Bulan <?php echo date('F', mktime(0, 0, 0, $periode->bulan, 10)); ?> <?php echo $periode->tahun; ?>)</td>
                            <td width="160"><strong>Tanggal Pembayaran</strong></td>
                            <td width="10">:</td>
                            <td><strong><?php echo $periode->tanggal_pembayaran ? date('d F Y', strtotime($periode->tanggal_pembayaran)) : date('d F Y'); ?></strong></td>
                        </tr>
                        <tr>
                            <td><strong>Rentang Hari Efektif KBM</strong></td>
                            <td>:</td>
                            <td><?php echo date('d/m/Y', strtotime($periode->tanggal_mulai)); ?> s/d <?php echo date('d/m/Y', strtotime($periode->tanggal_selesai)); ?></td>
                            <td><strong>Total Penerima Tunai</strong></td>
                            <td>:</td>
                            <td><span class="badge bg-warning text-dark px-2 py-0.5"><?php echo count($slips_tunai); ?> Orang</span></td>
                        </tr>
                    </table>
                </div>

                <!-- TABEL KHUSUS TUNAI (TIDAK ADA KOLOM REKENING & TIDAK ADA KOLOM METODE) -->
                <table class="table-payroll">
                    <thead>
                        <tr>
                            <th width="35">No</th>
                            <th class="text-start" style="min-width: 200px;">Nama PTK & NIY</th>
                            <th width="120">Penugasan</th>
                            <th class="text-end" width="160">Honor & Tunjangan</th>
                            <th class="text-end" width="110">Potongan</th>
                            <th class="text-end" width="160" style="background-color: #e2e8f0;">Gaji Bersih Diterima (Rp)</th>
                            <th width="160">Tanda Tangan Penerima</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $no_tn = 1;
                        $sum_tn_honor_tunjangan = 0;
                        $sum_tn_potongan        = 0;
                        $sum_tn_bersih          = 0;

                        foreach ($slips_tunai as $s): 
                            $honor_kbm = (float)$s->honor_jam_hadir + (float)$s->honor_jam_titip_asli + (float)$s->honor_jam_pengganti_titip + (float)$s->honor_jam_pengganti_penuh;
                            $tunjangan = (float)$s->total_tunjangan_rutin + (float)$s->total_tunjangan_insidental;
                            $honor_dan_tunjangan = (float)$s->gaji_pokok + $honor_kbm + (float)$s->honor_transport + (float)($s->honor_piket ?? 0) + (float)$s->honor_literasi + $tunjangan;
                            $bersih    = (float)$s->gaji_bersih;

                            $sum_tn_honor_tunjangan += $honor_dan_tunjangan;
                            $sum_tn_potongan        += (float)$s->total_potongan;
                            $sum_tn_bersih          += $bersih;
                        ?>
                            <tr>
                                <td class="text-center"><?php echo $no_tn++; ?></td>
                                <td>
                                    <strong><?php echo html_escape($s->nama_ptk . ($s->gelar_belakang ? ', ' . $s->gelar_belakang : '')); ?></strong>
                                    <div class="text-muted" style="font-size: 9.5px;">NIY: <?php echo html_escape($s->niy ?: ($s->nuptk ?: '-')); ?></div>
                                </td>
                                <td class="text-center">
                                    <span style="font-size: 10px;"><?php echo html_escape($s->penugasan); ?></span>
                                </td>
                                <td class="text-end fw-semibold">
                                    Rp <?php echo number_format($honor_dan_tunjangan, 0, ',', '.'); ?>
                                </td>
                                <td class="text-end text-danger">
                                    <?php echo ((float)$s->total_potongan > 0) ? '- Rp ' . number_format((float)$s->total_potongan, 0, ',', '.') : 'Rp 0'; ?>
                                </td>
                                <td class="text-end fw-bold" style="background-color: #f8fafc; font-size: 11.5px;">
                                    Rp <?php echo number_format($bersih, 0, ',', '.'); ?>
                                </td>
                                <td style="height: 38px;">
                                    <div class="d-flex justify-content-between align-items-end h-100 px-1">
                                        <span class="text-muted" style="font-size: 9px;"><?php echo ($no_tn - 1); ?>.</span>
                                        <div style="border-bottom: 1px dotted #94a3b8; width: 85%;"></div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <!-- TOTAL PEMBAYARAN TUNAI HANYA ADA DI BAGIAN BAWAH TABEL -->
                    <tfoot>
                        <tr>
                            <th colspan="3" class="text-center text-uppercase">TOTAL PEMBAYARAN TUNAI</th>
                            <th class="text-end">Rp <?php echo number_format($sum_tn_honor_tunjangan, 0, ',', '.'); ?></th>
                            <th class="text-end text-danger"><?php echo ($sum_tn_potongan > 0) ? '- Rp ' . number_format($sum_tn_potongan, 0, ',', '.') : 'Rp 0'; ?></th>
                            <th class="text-end fw-bold" style="background-color: #e2e8f0; font-size: 12px;">
                                Rp <?php echo number_format($sum_tn_bersih, 0, ',', '.'); ?>
                            </th>
                            <th class="text-center"><?php echo count($slips_tunai); ?> Orang</th>
                        </tr>
                    </tfoot>
                </table>

                <!-- TERBILANG TOTAL KHUSUS TUNAI -->
                <div class="terbilang-box">
                    <strong>Terbilang Total Dana Tunai:</strong> <em># <?php echo $terbilang_tunai; ?> #</em>
                </div>

                <!-- LEMBAR PENGESAHAN TANDA TANGAN TUNAI (CUKUP YAYASAN & BENDAHARA) -->
                <div class="ttd-box">
                    <table width="100%">
                        <tr>
                            <td width="50%" align="center">
                                <div>Mengetahui & Menyetujui,</div>
                                <div class="fw-bold">Ketua Yayasan / Pimpinan</div>
                                <div class="ttd-space"></div>
                                <div class="fw-bold" style="text-decoration: underline;">( .................................................. )</div>
                                <div class="text-muted" style="font-size: 9.5px;">NIP/NIY: .......................................</div>
                            </td>
                            <td width="50%" align="center">
                                <div><?php echo html_escape(!empty($kota_lembaga) ? $kota_lembaga : 'Kab. Ciamis'); ?>, <?php echo $periode->tanggal_pembayaran ? date('d F Y', strtotime($periode->tanggal_pembayaran)) : date('d F Y'); ?></div>
                                <div class="fw-bold">Diserahkan Oleh: Bendahara Penggajian</div>
                                <div class="ttd-space"></div>
                                <div class="fw-bold" style="text-decoration: underline;">( .................................................. )</div>
                                <div class="text-muted" style="font-size: 9.5px;">NIP/NIY: .......................................</div>
                            </td>
                        </tr>
                    </table>
                </div>

                <div style="font-size: 9px; color: #64748b; margin-top: 14px; border-top: 1px dashed #cbd5e1; padding-top: 5px; display: flex; justify-content: space-between;">
                    <span>* Lampiran 2: Dokumen Tanda Terima Pembayaran Gaji Tunai Internal. Diterbitkan oleh Sistem MKDC.</span>
                    <span>Waktu Cetak: <strong><?php echo date('d/m/Y H:i'); ?> WIB</strong></span>
                </div>
            </div>
        <?php endif; ?>

    </div>

    <!-- JAVASCRIPT FILTER TAMPILAN CETAK -->
    <script>
        function setDocFilter(mode) {
            const secSurat      = document.getElementById('docSectionSurat');
            const secTransfer   = document.getElementById('docSectionTransfer');
            const secTunai      = document.getElementById('docSectionTunai');
            const dividerTransfer = document.getElementById('dividerTransfer');
            const dividerTunai  = document.getElementById('dividerTunai');
            const printStyle    = document.getElementById('dynamicPrintStyle');

            const btnBankAll    = document.getElementById('btnFilterBankAll');
            const btnSurat      = document.getElementById('btnFilterSurat');
            const btnTransfer   = document.getElementById('btnFilterTransfer');
            const btnTunai      = document.getElementById('btnFilterTunai');
            const btnAll        = document.getElementById('btnFilterAll');

            // Reset tombol
            [btnBankAll, btnSurat, btnTransfer, btnTunai, btnAll].forEach(function(b) {
                if (b) b.classList.remove('active');
            });

            if (mode === 'surat') {
                if (btnSurat) btnSurat.classList.add('active');
                if (secSurat) { secSurat.style.display = ''; secSurat.classList.remove('doc-hidden-print'); }
                if (secTransfer) { secTransfer.style.display = 'none'; secTransfer.classList.add('doc-hidden-print'); }
                if (secTunai) { secTunai.style.display = 'none'; secTunai.classList.add('doc-hidden-print'); }
                if (dividerTransfer) dividerTransfer.style.display = 'none';
                if (dividerTunai) dividerTunai.style.display = 'none';
                if (printStyle) {
                    printStyle.innerHTML = "@page { size: portrait; margin: 15mm 15mm; } .doc-section-surat { page-break-after: auto !important; break-after: auto !important; }";
                }
            } else if (mode === 'transfer') {
                if (btnTransfer) btnTransfer.classList.add('active');
                if (secSurat) { secSurat.style.display = 'none'; secSurat.classList.add('doc-hidden-print'); }
                if (secTransfer) { 
                    secTransfer.style.display = ''; 
                    secTransfer.classList.remove('doc-hidden-print'); 
                    secTransfer.classList.remove('page-break');
                }
                if (secTunai) { secTunai.style.display = 'none'; secTunai.classList.add('doc-hidden-print'); }
                if (dividerTransfer) dividerTransfer.style.display = 'none';
                if (dividerTunai) dividerTunai.style.display = 'none';
                if (printStyle) {
                    printStyle.innerHTML = "@page { size: landscape; margin: 8mm 6mm; }";
                }
            } else if (mode === 'bank_all') {
                if (btnBankAll) btnBankAll.classList.add('active');
                if (secSurat) { secSurat.style.display = ''; secSurat.classList.remove('doc-hidden-print'); }
                if (secTransfer) { 
                    secTransfer.style.display = ''; 
                    secTransfer.classList.remove('doc-hidden-print'); 
                    secTransfer.classList.add('page-break'); 
                }
                if (secTunai) { secTunai.style.display = 'none'; secTunai.classList.add('doc-hidden-print'); }
                if (dividerTransfer) dividerTransfer.style.display = '';
                if (dividerTunai) dividerTunai.style.display = 'none';
                if (printStyle) {
                    printStyle.innerHTML = "@page { size: auto; margin: 8mm 6mm; } @page portrait-page { size: portrait; margin: 15mm 15mm; } @page landscape-page { size: landscape; margin: 8mm 6mm; } .doc-section-surat { page: portrait-page; page-break-after: always !important; } .doc-section-landscape { page: landscape-page; }";
                }
            } else if (mode === 'tunai') {
                if (btnTunai) btnTunai.classList.add('active');
                if (secSurat) { secSurat.style.display = 'none'; secSurat.classList.add('doc-hidden-print'); }
                if (secTransfer) { secTransfer.style.display = 'none'; secTransfer.classList.add('doc-hidden-print'); }
                if (secTunai) { 
                    secTunai.style.display = ''; 
                    secTunai.classList.remove('doc-hidden-print'); 
                    secTunai.classList.remove('page-break');
                }
                if (dividerTransfer) dividerTransfer.style.display = 'none';
                if (dividerTunai) dividerTunai.style.display = 'none';
                if (printStyle) {
                    printStyle.innerHTML = "@page { size: landscape; margin: 8mm 6mm; }";
                }
            } else { // 'all'
                if (btnAll) btnAll.classList.add('active');
                if (secSurat) { secSurat.style.display = ''; secSurat.classList.remove('doc-hidden-print'); }
                if (secTransfer) { 
                    secTransfer.style.display = ''; 
                    secTransfer.classList.remove('doc-hidden-print'); 
                    secTransfer.classList.add('page-break');
                }
                if (secTunai) { 
                    secTunai.style.display = ''; 
                    secTunai.classList.remove('doc-hidden-print'); 
                    secTunai.classList.add('page-break'); 
                }
                if (dividerTransfer) dividerTransfer.style.display = '';
                if (dividerTunai) dividerTunai.style.display = '';
                if (printStyle) {
                    printStyle.innerHTML = "@page { size: auto; margin: 8mm 6mm; } @page portrait-page { size: portrait; margin: 15mm 15mm; } @page landscape-page { size: landscape; margin: 8mm 6mm; } .doc-section-surat { page: portrait-page; page-break-after: always !important; } .doc-section-landscape { page: landscape-page; }";
                }
            }
        }

        // Default: Mode Paket Bank (Surat Bank + Lampiran Transfer)
        document.addEventListener('DOMContentLoaded', function() {
            setDocFilter('bank_all');
        });
    </script>
</body>
</html>
