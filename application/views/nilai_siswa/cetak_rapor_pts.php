<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rapor Tengah Semester - <?php echo html_escape($pembelajaran->nama_tingkat . ' ' . $pembelajaran->nama_rombel); ?></title>
    <link rel="icon" type="image/png" href="<?php echo base_url('assets/images/favicon.png'); ?>">
    <style>
        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            font-size: 8.5pt;
            line-height: 1.25;
            color: #000;
            background: #eef2f5;
            margin: 0;
            padding: 20px 0;
        }

        .screen-toolbar {
            max-width: 210mm;
            margin: 0 auto 15px auto;
            padding: 10px 16px;
            background: #ffffff;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 16px;
            font-family: system-ui, -apple-system, sans-serif;
            font-size: 13px;
            font-weight: 600;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            text-decoration: none;
        }
        .btn-print {
            background: #16a34a;
            color: #ffffff;
        }
        .btn-back {
            background: #f1f5f9;
            color: #475569;
        }
        .btn-print:hover { background: #15803d; }
        .btn-back:hover { background: #e2e8f0; }

        /* Container Rapor (Ukuran Pas Kertas A4) */
        .page-rapor {
            width: 210mm;
            min-height: 296.5mm;
            height: 296.5mm;
            max-height: 296.5mm;
            padding: 10mm 14mm 16mm 14mm;
            margin: 0 auto 20px auto;
            background: #ffffff;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            position: relative;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }

        .page-inner {
            flex-grow: 1;
        }

        /* KOP SURAT */
        .kop-wrapper {
            width: 100%;
            border-bottom: 3px double #000000;
            padding-bottom: 6px;
            margin-bottom: 14px;
        }
        .kop-table {
            width: 100%;
            border-collapse: collapse;
        }
        .kop-table td {
            border: 0;
            padding: 0;
            vertical-align: middle;
        }
        .kop-logo-left {
            width: 75px;
            text-align: left;
            padding-right: 10px;
        }
        .kop-logo-right {
            width: 75px;
            text-align: right;
            padding-left: 10px;
        }
        .kop-logo-img {
            max-width: 72px;
            max-height: 72px;
            object-fit: contain;
        }
        .kop-center {
            text-align: center;
        }
        .kop-naungan {
            font-size: 10.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            line-height: 1.15;
            margin: 0;
        }
        .kop-lembaga {
            font-size: 13.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            line-height: 1.2;
            margin: 1px 0;
        }
        .kop-sub {
            font-size: 8.5pt;
            font-weight: normal;
            margin: 1px 0;
            line-height: 1.15;
        }
        .kop-alamat {
            font-size: 7.5pt;
            font-style: italic;
            margin: 2px 0 0 0;
            line-height: 1.15;
        }

        /* JUDUL RAPOR */
        .rapor-title-box {
            text-align: center;
            margin-bottom: 10px;
        }
        .rapor-main-title {
            font-size: 11.5pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0;
            text-decoration: underline;
        }
        .rapor-sub-title {
            font-size: 9.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin-top: 2px;
        }

        /* BIODATA SISWA */
        .biodata-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            font-size: 8.5pt;
        }
        .biodata-table td {
            padding: 1.5px 0;
            vertical-align: top;
            border: 0;
        }

        /* SECTION TITLE */
        .section-heading {
            font-size: 8.5pt;
            font-weight: bold;
            text-transform: uppercase;
            margin: 6px 0 3px 0;
        }

        /* DATA TABLES */
        .table-data {
            width: 100%;
            border-collapse: collapse;
            font-size: 8pt;
            margin-bottom: 6px;
        }
        .table-data th, .table-data td {
            border: 1px solid #000;
            padding: 3px 4px;
            vertical-align: middle;
        }
        .table-data th {
            background-color: #f1f1f1 !important;
            font-weight: bold;
            text-align: center;
            line-height: 1.15;
        }
        .table-data td.text-center { text-align: center; }
        .table-data td.text-left { text-align: left; }
        .table-data td.valign-top { vertical-align: top; }

        /* DUA KOLOM BERDAMPINGAN: EKSTRAKURIKULER & KETIDAKHADIRAN */
        .flex-tables {
            width: 100%;
            display: table;
            table-layout: fixed;
            margin-bottom: 6px;
        }
        .flex-col-left {
            display: table-cell;
            width: 58%;
            vertical-align: top;
            padding-right: 6px;
        }
        .flex-col-right {
            display: table-cell;
            width: 42%;
            vertical-align: top;
            padding-left: 6px;
        }

        /* CATATAN WALI KELAS */
        .catatan-box {
            border: 1px solid #000;
            padding: 5px 8px;
            min-height: 38px;
            font-size: 8pt;
            line-height: 1.25;
            margin-bottom: 10px;
        }

        /* TANDA TANGAN */
        .ttd-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
            font-size: 8.5pt;
            page-break-inside: avoid;
        }
        .ttd-table td {
            width: 33.33%;
            border: 0;
            padding: 0 4px;
            text-align: center;
            vertical-align: top;
            position: relative;
        }
        .ttd-text,
        .ttd-name,
        .ttd-nip {
            position: relative;
            z-index: 2;
        }
        .ttd-space {
            height: 48px;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .ttd-img {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            height: 3cm;
            max-height: 3cm;
            width: auto;
            max-width: 95%;
            object-fit: contain;
            z-index: 3;
            pointer-events: none;
            mix-blend-mode: multiply;
        }
        .stempel-img {
            position: absolute;
            left: -6px;
            top: 50%;
            transform: translateY(-50%);
            width: 4cm;
            height: 4cm;
            max-width: 4cm;
            max-height: 4cm;
            object-fit: contain;
            z-index: 1;
            opacity: 0.88;
            pointer-events: none;
            mix-blend-mode: multiply;
        }
        .dense-mode .ttd-space {
            height: 38px !important;
        }
        .dense-mode .ttd-img {
            height: 2.8cm;
            max-height: 2.8cm;
        }
        .dense-mode .stempel-img {
            width: 3.8cm;
            height: 3.8cm;
            max-width: 3.8cm;
            max-height: 3.8cm;
            left: -8px;
        }
        body.hide-ttd .ttd-img,
        body.hide-ttd .stempel-img {
            display: none !important;
        }
        .ttd-name {
            font-weight: bold;
            line-height: 1.2;
            margin-bottom: 2px;
        }
        .ttd-name u {
            text-decoration: underline;
            text-underline-offset: 2.5px;
        }
        .ttd-nip {
            font-size: 8pt;
            line-height: 1.1;
        }

        /* MODE DENSE UNTUK ROMBEL DENGAN MAPEL LEBIH DARI 12 (MISAL TINGKAT SMA) */
        .dense-mode {
            padding: 8mm 14mm 8mm 14mm !important;
        }
        .dense-mode .table-data th, 
        .dense-mode .table-data td {
            padding: 2px 3.5px !important;
            font-size: 7.5pt !important;
        }
        .dense-mode .ttd-space {
            height: 38px !important;
        }
        .dense-mode .catatan-box {
            min-height: 28px !important;
            padding: 3px 6px !important;
            font-size: 7.5pt !important;
            margin-bottom: 6px !important;
        }
        .dense-mode .kop-wrapper {
            margin-bottom: 10px !important;
            padding-bottom: 4px !important;
        }
        .dense-mode .rapor-title-box {
            margin-bottom: 6px !important;
        }
        .dense-mode .biodata-table {
            margin-bottom: 5px !important;
        }

        /* FOOTER HALAMAN */
        .rapor-footer {
            position: absolute;
            bottom: 7mm;
            left: 14mm;
            right: 14mm;
            width: calc(210mm - 28mm);
            border-top: 1px solid #999;
            padding-top: 3px;
            font-size: 7.5pt;
            color: #555;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #ffffff;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 0;
            }
            html, body {
                width: 210mm;
                height: 297mm;
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .screen-toolbar {
                display: none !important;
            }
            .page-rapor {
                width: 210mm !important;
                height: 296.5mm !important;
                min-height: 296.5mm !important;
                max-height: 296.5mm !important;
                margin: 0 !important;
                padding: 10mm 14mm 16mm 14mm !important;
                box-shadow: none !important;
                position: relative !important;
                box-sizing: border-box !important;
                overflow: hidden !important;
                page-break-after: always !important;
                break-after: page !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .page-rapor:last-child {
                page-break-after: auto !important;
                break-after: auto !important;
            }
            .rapor-footer {
                position: absolute !important;
                bottom: 7mm !important;
                left: 14mm !important;
                right: 14mm !important;
                width: calc(210mm - 28mm) !important;
                border-top: 1px solid #999 !important;
                background: #ffffff !important;
            }
        }
    </style>
</head>
<?php
// Fallback & sanitasi parameter tanda tangan & stempel
$pakai_ttd = isset($pakai_ttd) ? (int)$pakai_ttd : (isset($setting_rapor->pakai_ttd) ? (int)$setting_rapor->pakai_ttd : 1);
$pakai_stempel = isset($pakai_stempel) ? (int)$pakai_stempel : (isset($setting_rapor->pakai_stempel) ? (int)$setting_rapor->pakai_stempel : 1);
$file_ttd_kepsek = isset($file_ttd_kepsek) ? $file_ttd_kepsek : null;
$file_ttd_wali = isset($file_ttd_wali) ? $file_ttd_wali : null;
$file_stempel = isset($file_stempel) ? $file_stempel : null;
?>
<body class="<?php echo empty($pakai_ttd) ? 'hide-ttd' : ''; ?>">

    <!-- Toolbar Layar Browser -->
    <div class="screen-toolbar">
        <div style="font-family: system-ui, sans-serif; font-size: 13px;">
            <strong>Pratinjau Cetak Rapor Tengah Semester</strong> &bull;
            <span><?php echo html_escape($pembelajaran->nama_lembaga); ?> &mdash; <?php echo html_escape($pembelajaran->nama_tingkat . ' ' . $pembelajaran->nama_rombel); ?></span>
            <span class="text-muted" style="margin-left: 8px;">(<?php echo count($rapor_data); ?> Siswa)</span>
        </div>
        <div style="display: flex; gap: 8px; align-items: center;">
            <button type="button" id="btnToggleTTD" onclick="toggleTTDDigital()" class="btn-action" style="background: <?php echo !empty($pakai_ttd) ? '#0d9488' : '#475569'; ?>; color: #fff; font-weight: 600;" title="Beralih cepat antara cetak dengan tanda tangan digital & stempel atau cetak manual">
                <span id="ttdIcon"><?php echo !empty($pakai_ttd) ? '✍️' : '📄'; ?></span>
                <span id="ttdLabel"><?php echo !empty($pakai_ttd) ? 'TTD & Stempel: ON (Digital)' : 'TTD & Stempel: OFF (Manual)'; ?></span>
            </button>
            <a href="<?php echo isset($back_url) ? $back_url : (logged('role') == 'ptk' ? url('guru/rapor_tengah_semester') : url('nilai_siswa/rapor_tengah_semester/' . $pembelajaran->id_pembelajaran)); ?>" class="btn-action btn-back">
                &larr; Kembali
            </a>
            <button onclick="window.print();" class="btn-action btn-print">
                🖨️ Cetak Dokumen / Simpan PDF
            </button>
        </div>
    </div>

    <?php 
    // Logo Kop Surat
    $logo_kiri = !empty($kop_surat->logo) ? base_url('uploads/kop_logo/' . $kop_surat->logo) : base_url('assets/images/logodc_round.png');
    $logo_kanan = !empty($kop_surat->logo_kanan) ? base_url('uploads/kop_logo/' . $kop_surat->logo_kanan) : null;
    $has_right_logo = !empty($logo_kanan) && ($kop_surat->layout_style === 'double_logo' || !empty($kop_surat->logo_kanan));

    foreach ($rapor_data as $rd): 
        $siswa = $rd['siswa'];
        $mapel_scores = $rd['mapel_scores'];
        $ekskul = $rd['ekskul'];
        $absensi = $rd['absensi'];
        $catatan_wali = $rd['catatan_wali'];
        $is_dense = count($mapel_scores) > 12;
    ?>
    <div class="page-rapor <?php echo $is_dense ? 'dense-mode' : ''; ?>">
        <div class="page-inner">
            
            <!-- 1. KOP SURAT RESMI LEMBAGA -->
            <div class="kop-wrapper">
                <table class="kop-table">
                    <tr>
                        <td class="kop-logo-left">
                            <img src="<?php echo $logo_kiri; ?>" class="kop-logo-img" alt="Logo">
                        </td>
                        <td class="kop-center">
                            <?php if (!empty($kop_surat->naungan)): ?>
                                <div class="kop-naungan"><?php echo html_escape($kop_surat->naungan); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($kop_surat->naungan_2)): ?>
                                <div class="kop-naungan"><?php echo html_escape($kop_surat->naungan_2); ?></div>
                            <?php endif; ?>
                            <div class="kop-lembaga"><?php echo html_escape(!empty($kop_surat->nama_lembaga) ? $kop_surat->nama_lembaga : $pembelajaran->nama_lembaga); ?></div>
                            <?php if (!empty($kop_surat->sub_nama)): ?>
                                <div class="kop-sub"><?php echo html_escape($kop_surat->sub_nama); ?></div>
                            <?php endif; ?>
                            <div class="kop-alamat">
                                <?php 
                                $alamat_line = !empty($kop_surat->alamat) ? $kop_surat->alamat : $pembelajaran->alamat_lembaga;
                                $kontak_line = !empty($kop_surat->kontak) ? $kop_surat->kontak : (!empty($pembelajaran->telepon_lembaga) ? 'Telp: ' . $pembelajaran->telepon_lembaga : '');
                                echo html_escape($alamat_line);
                                if (!empty($kontak_line)) {
                                    echo ' | ' . html_escape($kontak_line);
                                }
                                ?>
                            </div>
                        </td>
                        <?php if ($has_right_logo): ?>
                            <td class="kop-logo-right">
                                <img src="<?php echo $logo_kanan; ?>" class="kop-logo-img" alt="Logo Kanan">
                            </td>
                        <?php endif; ?>
                    </tr>
                </table>
            </div>

            <!-- 2. JUDUL RAPOR -->
            <div class="rapor-title-box">
                <div class="rapor-main-title">LAPORAN HASIL BELAJAR TENGAH SEMESTER</div>
                <div class="rapor-sub-title">TAHUN AJARAN <?php echo html_escape($pembelajaran->tahun_pelajaran); ?></div>
            </div>

            <!-- 3. IDENTITAS PESERTA DIDIK -->
            <table class="biodata-table">
                <tr>
                    <td style="width: 18%;">Nama Peserta Didik</td>
                    <td style="width: 2%;">:</td>
                    <td style="width: 40%; font-weight: bold;"><?php echo html_escape($siswa->nama_siswa); ?></td>
                    <td style="width: 15%;">Kelas / Rombel</td>
                    <td style="width: 2%;">:</td>
                    <td style="width: 23%;"><?php echo html_escape($pembelajaran->nama_tingkat . ' - ' . $pembelajaran->nama_rombel); ?> / <?php echo html_escape($fase); ?></td>
                </tr>
                <tr>
                    <td>Nomor Induk / NISN</td>
                    <td>:</td>
                    <td><?php echo html_escape($siswa->nipd ?: '-'); ?> / <?php echo html_escape($siswa->nisn ?: '-'); ?></td>
                    <td>Semester</td>
                    <td>:</td>
                    <td><?php echo html_escape($pembelajaran->semester); ?></td>
                </tr>
            </table>

            <!-- 4. TABEL A. CAPAIAN KOMPETENSI MATA PELAJARAN -->
            <div class="section-heading">A. CAPAIAN KOMPETENSI MATA PELAJARAN</div>
            <table class="table-data">
                <thead>
                    <tr>
                        <th style="width: 4%;">NO</th>
                        <th style="width: 29%;">MATA PELAJARAN</th>
                        <th style="width: 10%;">FORMATIF<br><span style="font-size: 7pt; font-weight: normal;">(RATA-RATA)</span></th>
                        <th style="width: 9%;">STS / PTS</th>
                        <th style="width: 9%;">NILAI<br>AKHIR</th>
                        <th style="width: 39%;">CAPAIAN KOMPETENSI / CATATAN PEMBELAJARAN</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no_m = 1;
                    foreach ($mapel_scores as $ms): 
                    ?>
                        <tr>
                            <td class="text-center valign-top"><?php echo $no_m++; ?></td>
                            <td class="text-left valign-top"><?php echo html_escape($ms['nama_mapel']); ?></td>
                            <td class="text-center valign-top"><?php echo $ms['formatif']; ?></td>
                            <td class="text-center valign-top"><?php echo $ms['psts']; ?></td>
                            <td class="text-center valign-top" style="font-weight: bold;"><?php echo $ms['nilai_akhir']; ?></td>
                            <td class="text-left valign-top" style="line-height: 1.2; font-size: 7.5pt;">
                                <?php echo html_escape($ms['capaian_kompetensi']); ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- 5. DUA KOLOM BERDAMPINGAN: TABEL B & TABEL C -->
            <div class="flex-tables">
                <!-- Tabel B: Ekstrakurikuler -->
                <div class="flex-col-left">
                    <div class="section-heading">B. KEGIATAN EKSTRAKURIKULER</div>
                    <table class="table-data">
                        <thead>
                            <tr>
                                <th style="width: 8%;">NO</th>
                                <th style="width: 46%;">EKSTRAKURIKULER</th>
                                <th style="width: 16%;">PREDIKAT</th>
                                <th style="width: 30%;">KETERANGAN</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($ekskul)): ?>
                                <?php 
                                $no_e = 1; 
                                foreach ($ekskul as $ek): 
                                    $predikat_ekskul = trim((string)$ek->nilai);
                                    if ($predikat_ekskul === 'Sanga') {
                                        $predikat_ekskul = 'Sangat Baik';
                                    }
                                    $catatan_ekskul = trim((string)$ek->catatan);
                                ?>
                                    <tr>
                                        <td class="text-center"><?php echo $no_e++; ?></td>
                                        <td><?php echo html_escape($ek->nama_ekskul); ?></td>
                                        <td class="text-center" style="font-weight: bold;"><?php echo html_escape($predikat_ekskul !== '' ? $predikat_ekskul : '-'); ?></td>
                                        <td style="font-size: 7.5pt;"><?php echo html_escape($catatan_ekskul !== '' ? $catatan_ekskul : '-'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (count($ekskul) < 2): ?>
                                    <tr>
                                        <td class="text-center"><?php echo $no_e++; ?></td>
                                        <td class="text-center">-</td>
                                        <td class="text-center">-</td>
                                        <td class="text-center">-</td>
                                    </tr>
                                <?php endif; ?>
                            <?php else: ?>
                                <tr>
                                    <td class="text-center">1</td>
                                    <td class="text-center">-</td>
                                    <td class="text-center">-</td>
                                    <td class="text-center">-</td>
                                </tr>
                                <tr>
                                    <td class="text-center">2</td>
                                    <td class="text-center">-</td>
                                    <td class="text-center">-</td>
                                    <td class="text-center">-</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Tabel C: Ketidakhadiran -->
                <div class="flex-col-right">
                    <div class="section-heading">C. KETIDAKHADIRAN</div>
                    <table class="table-data">
                        <thead>
                            <tr>
                                <th style="width: 65%;">ALASAN KETIDAKHADIRAN</th>
                                <th style="width: 35%;">JUMLAH HARI</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Sakit (S)</td>
                                <td class="text-center"><?php echo (int)$absensi['sakit']; ?> hari</td>
                            </tr>
                            <tr>
                                <td>Izin (I)</td>
                                <td class="text-center"><?php echo (int)$absensi['izin']; ?> hari</td>
                            </tr>
                            <tr>
                                <td>Tanpa Keterangan (A)</td>
                                <td class="text-center"><?php echo (int)$absensi['alpa']; ?> hari</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 6. BAGIAN D. CATATAN WALI KELAS -->
            <div class="section-heading">D. CATATAN WALI KELAS / PERKEMBANGAN KARAKTER</div>
            <div class="catatan-box">
                <?php echo html_escape($catatan_wali); ?>
            </div>

            <!-- 7. TANDA TANGAN (3 KOLOM SEJAJAR) -->
            <table class="ttd-table">
                <tr>
                    <td>
                        <div class="ttd-text">Mengetahui,</div>
                        <div class="ttd-text">Orang Tua / Wali Siswa</div>
                        <div class="ttd-space"></div>
                        <div class="ttd-name">( .................................................. )</div>
                        <div class="ttd-nip">&nbsp;</div>
                    </td>
                    <td class="ttd-col-kepsek">
                        <div class="ttd-text">Mengetahui,</div>
                        <div class="ttd-text">Kepala <?php echo html_escape($pembelajaran->nama_lembaga); ?></div>
                        <div class="ttd-space">
                            <?php if (!empty($pakai_stempel) && !empty($file_stempel)): ?>
                                <img src="<?php echo base_url('uploads/stempel/' . $file_stempel); ?>" class="stempel-img" alt="Stempel">
                            <?php endif; ?>
                            <?php if (!empty($file_ttd_kepsek)): ?>
                                <img src="<?php echo base_url('uploads/ttd/' . $file_ttd_kepsek); ?>" class="ttd-img" alt="TTD Kepala Sekolah">
                            <?php endif; ?>
                        </div>
                        <div class="ttd-name"><u><?php echo html_escape($nama_kepsek); ?></u></div>
                        <div class="ttd-nip">NIY. <?php echo html_escape($niy_kepsek); ?></div>
                    </td>
                    <td class="ttd-col-wali">
                        <div class="ttd-text"><?php echo html_escape($setting_rapor->tempat_terbit); ?>, <?php echo $tanggal_rapor_indo; ?></div>
                        <div class="ttd-text">Wali Kelas,</div>
                        <div class="ttd-space">
                            <?php if (!empty($file_ttd_wali)): ?>
                                <img src="<?php echo base_url('uploads/ttd/' . $file_ttd_wali); ?>" class="ttd-img" alt="TTD Wali Kelas">
                            <?php endif; ?>
                        </div>
                        <div class="ttd-name"><u><?php echo html_escape($nama_wali); ?></u></div>
                        <div class="ttd-nip">NIY. <?php echo html_escape($niy_wali); ?></div>
                    </td>
                </tr>
            </table>

        </div>

        <!-- 8. FOOTER DOKUMEN -->
        <div class="rapor-footer">
            <div>Rapor Penilaian Tengah Semester (PTS/STS) &mdash; <?php echo html_escape($pembelajaran->nama_lembaga); ?></div>
            <div>Halaman 1 dari 1</div>
        </div>
    </div>
    <?php endforeach; ?>

    <script>
    function toggleTTDDigital() {
        var isHidden = document.body.classList.toggle('hide-ttd');
        var label = document.getElementById('ttdLabel');
        var icon = document.getElementById('ttdIcon');
        var btn = document.getElementById('btnToggleTTD');
        if (btn && label && icon) {
            if (isHidden) {
                label.innerText = 'TTD & Stempel: OFF (Manual)';
                icon.innerText = '📄';
                btn.style.background = '#475569';
            } else {
                label.innerText = 'TTD & Stempel: ON (Digital)';
                icon.innerText = '✍️';
                btn.style.background = '#0d9488';
            }
        }
    }
    </script>
</body>
</html>
