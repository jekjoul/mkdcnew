<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title><?php echo $surat->nomor_surat ?></title>
    <style>
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #111827;
            margin: 0;
            background: #e5e7eb;
        }
        .toolbar {
            padding: 12px 18px;
            background: #111827;
            color: #fff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            font-family: Arial, Helvetica, sans-serif;
        }
        .toolbar a,
        .toolbar button {
            border: 1px solid #fff;
            background: transparent;
            color: #fff;
            padding: 8px 12px;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }
        .paper {
            width: 210mm;
            min-height: 297mm;
            margin: 18px auto;
            background: #fff;
            padding: 20mm 22mm 30mm 22mm;
            box-sizing: border-box;
            position: relative;
            font-family: 'Times New Roman', Times, serif;
        }
         .kop {
             border-bottom: 3px double #111827;
             padding-bottom: 10px;
             margin-bottom: 18px;
             width: 100%;
         }
         .kop img {
             max-width: 80px;
             max-height: 80px;
         }
         .kop-title-naungan {
             font-weight: 550;
             line-height: 1.2;
         }
         .kop-title-lembaga {
             font-weight: bold;
             line-height: 1.2;
             margin-top: 2px;
         }
         .kop-title-sub {
             font-weight: bold;
             line-height: 1.2;
             margin-top: 2px;
             color: #333;
         }
         .kop-text-alamat {
             line-height: 1.3;
             margin-top: 4px;
             color: #4b5563;
         }
        .meta {
            width: 100%;
            margin-bottom: 18px;
            font-size: 14px;
        }
        .meta td {
            vertical-align: top;
            padding: 2px 0;
        }
        .content {
            white-space: pre-line;
            font-size: 14px;
            line-height: 1.55;
            min-height: 420px;
        }
        .signature {
            width: 280px;
            margin-left: auto;
            margin-top: 34px;
            font-size: 14px;
        }
        .signature-space {
            height: 76px;
        }
        .validation {
            display: grid;
            grid-template-columns: 82px 1fr;
            gap: 10px;
            align-items: center;
            margin-top: 34px;
            border-top: 1px solid #d1d5db;
            padding-top: 10px;
            font-size: 11px;
            color: #4b5563;
        }
        .validation img {
            width: 78px;
            height: 78px;
        }
        .paper-landscape {
            width: 297mm;
            min-height: 210mm;
            margin: 18px auto;
            background: #fff;
            padding: 15mm 18mm 20mm 18mm;
            box-sizing: border-box;
            position: relative;
            font-family: 'Times New Roman', Times, serif;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }
        .no-print-orient {
            max-width: 297mm;
            margin: 18px auto -10px auto;
            text-align: center;
            font-family: Arial, Helvetica, sans-serif;
        }
        .no-print-orient span {
            display: inline-block;
            padding: 5px 14px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: bold;
            letter-spacing: 0.4px;
            color: #fff;
        }
        @media print {
            html, body { 
                background: #fff !important; 
                margin: 0 !important;
                padding: 0 !important;
                height: auto !important;
                min-height: 0 !important;
            }
            .toolbar,
            .no-print-orient,
            .no-print,
            #previewDeleteModal,
            .modal { 
                display: none !important; 
                height: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .paper {
                page: page-portrait;
                margin: 0 !important;
                width: 100% !important;
                min-height: 0 !important;
                height: auto !important;
                padding: 0 !important;
                position: relative !important;
                box-sizing: border-box !important;
                box-shadow: none !important;
            }
            .paper-landscape {
                page: page-landscape;
                margin: 0 !important;
                width: 100% !important;
                min-height: 0 !important;
                height: auto !important;
                padding: 0 !important;
                position: relative !important;
                box-sizing: border-box !important;
                box-shadow: none !important;
                break-before: auto !important;
                page-break-before: auto !important;
            }
            /* Transisi named page otomatis memecah halaman di Chromium tanpa perlu break-before ganda */
            .paper-landscape:first-of-type {
                break-before: auto !important;
                page-break-before: auto !important;
            }
            section.paper-landscape ~ section.paper-landscape {
                break-before: page !important;
                page-break-before: always !important;
            }
            body.print-only-portrait .paper-landscape {
                display: none !important;
            }
            body.print-only-landscape main.paper {
                display: none !important;
            }
            body.print-only-landscape .paper-landscape:first-of-type {
                page-break-before: auto !important;
                break-before: auto !important;
            }
            @page {
                size: A4 portrait;
                margin: 12mm 20mm 12mm 20mm;
            }
            @page page-portrait {
                size: A4 portrait;
                margin: 12mm 20mm 12mm 20mm;
            }
            @page page-landscape {
                size: A4 landscape;
                margin: 8mm 12mm 8mm 12mm;
            }
            .qr-footer-fixed {
                position: fixed !important;
                bottom: 0 !important;
                left: 0 !important;
                right: 0 !important;
                width: 100% !important;
                margin: 0 !important;
            }
            /* Optimasi cetak Lampiran 1 agar tabel dan ttd tertata rapi tanpa halaman sisa */
            .lampiran1-table {
                font-size: 8pt !important;
                line-height: 1.15 !important;
            }
            .lampiran1-table th,
            .lampiran1-table td {
                padding: 2px 3px !important;
            }
            .lampiran1-header {
                margin-bottom: 6px !important;
            }
            .lampiran1-title {
                margin-bottom: 6px !important;
                font-size: 10.5pt !important;
            }
            .lampiran-ttd {
                margin-top: 6px !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .lampiran-ttd .ttd-space {
                height: 38px !important;
            }
            .lampiran1-table tr {
                page-break-inside: avoid;
                break-inside: avoid;
            }
            .sk-tembusan {
                margin-top: 10px !important;
            }
        }
    </style>
    <style id="customMarginStyle"></style>
    <style id="dynamicPrintStyle"></style>
</head>
<body>
    <div class="toolbar">
        <strong><?php echo $surat->nomor_surat ?></strong>
        <div style="display: flex; flex-wrap: wrap; gap: 6px; align-items: center;">
            <a href="<?php echo url('surat/keluar') ?>">Kembali</a>
            <?php 
                $edit_url = ($surat->metode_pembuatan === 'Otomatis') 
                    ? url('surat/keluar_edit_otomatis/' . $surat->id_surat_keluar) 
                    : url('surat/keluar_edit_manual/' . $surat->id_surat_keluar);
            ?>
            <a href="<?php echo $edit_url ?>">Edit</a>
            <button type="button" onclick="showMarginModal()" style="background: #374151; border-color: #4b5563; font-weight: 500;" title="Sesuaikan margin halaman cetak dan pratinjau">⚙️ Atur Margin</button>
            <?php if ($surat->jenis_template === 'sk_pembagian_tugas_kbm'): ?>
                <button type="button" onclick="printSkMode('all')" style="background: #2563eb; border-color: #3b82f6; font-weight: bold;">Cetak Semua (SK Portrait + Lampiran Landscape)</button>
                <button type="button" onclick="printSkMode('portrait')" title="Cetak Halaman SK Utama saja dalam format Portrait A4">Cetak SK (Portrait)</button>
                <button type="button" onclick="printSkMode('landscape')" title="Cetak Lampiran 1, 2, 3 saja dalam format Landscape A4">Cetak Lampiran (Landscape)</button>
            <?php else: ?>
                <button type="button" onclick="window.print()">Cetak / Simpan PDF</button>
            <?php endif; ?>
            <button type="button" onclick="showDeleteModal()" style="background: #dc2626; border-color: #dc2626; color: #fff; cursor: pointer;">Hapus Surat</button>
        </div>
    </div>
    <?php if ($surat->jenis_template === 'sk_beban_kerja'): ?>
        <div class="no-print-orient">
            <span style="background: #1d4ed8;">📄 HALAMAN SK UTAMA — FORMAT PORTRAIT (A4: 210mm × 297mm)</span>
        </div>
    <?php endif; ?>
    <main class="paper">
        <?php if ($surat->metode_pembuatan === 'Manual'): ?>
            <!-- TAMPILAN PRATINJAU SURAT MANUAL -->
            <div style="text-align: center; border-bottom: 2px solid #333; padding-bottom: 12px; margin-bottom: 24px;">
                <h3 style="margin: 0; text-transform: uppercase;">Bukti Catatan Surat Keluar (Manual)</h3>
                <div style="font-size: 14px; margin-top: 4px; color: #4b5563;">Dicatat pada Sistem: <?php echo date('d-m-Y H:i', strtotime($surat->created_at ?: date('Y-m-d H:i'))) ?> WIB</div>
            </div>
            <table style="width: 100%; border-collapse: collapse; font-size: 15px; margin-bottom: 24px;">
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <td style="padding: 10px 0; font-weight: bold; width: 180px;">Nomor Surat</td>
                    <td style="padding: 10px 0; width: 15px;">:</td>
                    <td style="padding: 10px 0; font-size: 16px; font-weight: bold; color: #111827;"><?php echo $surat->nomor_surat ?></td>
                </tr>
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <td style="padding: 10px 0; font-weight: bold;">Lembaga Asal</td>
                    <td style="padding: 10px 0;">:</td>
                    <td style="padding: 10px 0;"><?php echo $surat->nama_lembaga ?></td>
                </tr>
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <td style="padding: 10px 0; font-weight: bold;">Kategori / Kode Surat</td>
                    <td style="padding: 10px 0;">:</td>
                    <td style="padding: 10px 0;"><?php echo $surat->kode_jenis ?> - <?php echo $surat->nama_jenis ?></td>
                </tr>
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <td style="padding: 10px 0; font-weight: bold;">Tanggal Surat</td>
                    <td style="padding: 10px 0;">:</td>
                    <td style="padding: 10px 0;"><?php echo date('d-m-Y', strtotime($surat->tanggal_surat)) ?></td>
                </tr>
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <td style="padding: 10px 0; font-weight: bold;">Tujuan Surat</td>
                    <td style="padding: 10px 0;">:</td>
                    <td style="padding: 10px 0;"><?php echo $surat->tujuan_surat ?></td>
                </tr>
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <td style="padding: 10px 0; font-weight: bold;">Perihal</td>
                    <td style="padding: 10px 0;">:</td>
                    <td style="padding: 10px 0; font-weight: 550;"><?php echo $surat->perihal ?></td>
                </tr>
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <td style="padding: 10px 0; font-weight: bold;">Keterangan</td>
                    <td style="padding: 10px 0;">:</td>
                    <td style="padding: 10px 0; white-space: pre-line;"><?php echo $surat->keterangan ?: '<span class="text-muted">- Tidak ada keterangan -</span>' ?></td>
                </tr>
            </table>

            <div style="margin-top: 32px;">
                <h4 style="margin-bottom: 12px; border-bottom: 1px solid #ccc; padding-bottom: 6px;">Pejabat Penandatangan</h4>
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: #f3f4f6; text-align: left;">
                            <th style="padding: 8px; border: 1px solid #d1d5db; font-size: 13px;">Nama Pejabat</th>
                            <th style="padding: 8px; border: 1px solid #d1d5db; font-size: 13px;">NIP / NIY</th>
                            <th style="padding: 8px; border: 1px solid #d1d5db; font-size: 13px;">Jabatan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($surat->penandatangan)): ?>
                            <?php foreach ($surat->penandatangan as $ptk): ?>
                                <tr>
                                    <td style="padding: 8px; border: 1px solid #d1d5db;"><?php echo $ptk->nama_ptk ?></td>
                                    <td style="padding: 8px; border: 1px solid #d1d5db;"><?php echo $ptk->nik ?: ($ptk->niy ?: '-') ?></td>
                                    <td style="padding: 8px; border: 1px solid #d1d5db; font-weight: 550;"><?php echo $ptk->jabatan ?: '-' ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" style="padding: 8px; border: 1px solid #d1d5db; text-align: center;" class="text-muted">Tidak ada penandatangan terpilih</td>
                             </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <section class="validation">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=<?php echo rawurlencode($validasi_url) ?>" alt="QR Validasi">
                <div>
                    <strong>Validasi Catatan Surat</strong><br>
                    Scan QR atau buka: <?php echo $validasi_url ?><br>
                    Nomor: <?php echo $surat->nomor_surat ?>
                </div>
            </section>

        <?php elseif ($surat->jenis_template === 'sk_pengangkatan'): ?>
            <!-- TAMPILAN CETAK SURAT KEPUTUSAN (SK) PENGANGKATAN PEGAWAI / GURU YAYASAN -->
            <?php
            $payload = json_decode($surat->isi_surat, true) ?: [];
            $tentang = isset($payload['tentang']) ? $payload['tentang'] : 'PENGANGKATAN PEGAWAI / GURU TETAP YAYASAN';
            $menimbang = isset($payload['menimbang']) ? $payload['menimbang'] : '';
            $mengingat = isset($payload['mengingat']) && is_array($payload['mengingat']) ? $payload['mengingat'] : [];
            $memperhatikan = isset($payload['memperhatikan']) ? $payload['memperhatikan'] : '';
            $nama_lembaga_target = isset($payload['nama_lembaga_target']) ? $payload['nama_lembaga_target'] : '';
            $nama_ptk_target = isset($payload['nama_ptk_target']) ? $payload['nama_ptk_target'] : '';
            $ttl_ptk_target = isset($payload['ttl_ptk_target']) ? $payload['ttl_ptk_target'] : '';
            $alamat_ptk_target = isset($payload['alamat_ptk_target']) ? $payload['alamat_ptk_target'] : '';
            $jk_ptk_target = isset($payload['jk_ptk_target']) ? $payload['jk_ptk_target'] : '';
            $tmt_raw = isset($payload['tmt']) ? $payload['tmt'] : '';
            $tmt_fmt = (!empty($tmt_raw) && $tmt_raw !== '-') ? date('d F Y', strtotime($tmt_raw)) : '-';
            $poin_kedua = isset($payload['poin_kedua']) ? $payload['poin_kedua'] : '';
            $poin_ketiga = isset($payload['poin_ketiga']) ? $payload['poin_ketiga'] : '';
            $poin_keempat = isset($payload['poin_keempat']) ? $payload['poin_keempat'] : '';
            $poin_kelima = isset($payload['poin_kelima']) ? $payload['poin_kelima'] : '';

            // Lokasi Kabupaten Yayasan
            $kab_penutup = 'Ciamis';
            if (!empty($surat->kabupaten)) {
                $raw_k = preg_replace('/^(KAB\.?|KABUPATEN|KOTA)\s+/i', '', trim($surat->kabupaten));
                $kab_penutup = ucwords(strtolower($raw_k ?: 'Ciamis'));
            }
            ?>

            <!-- KOP SURAT YAYASAN -->
            <header class="kop" style="border-bottom: 3px double #111827; padding-bottom: 10px; margin-bottom: 20px;">
                <?php if (!empty($surat->nama_kop)): ?>
                    <?php 
                    $logo_kop = !empty($surat->kop_logo) ? url('uploads/kop_logo/' . $surat->kop_logo) : url('assets/images/logodc_round.png');
                    $logo_kop_kanan = !empty($surat->logo_kanan) ? url('uploads/kop_logo/' . $surat->logo_kanan) : url('assets/images/logodc_round.png');
                    $sz_naungan = $surat->font_size_naungan ?: 12;
                    $sz_naungan_2 = $surat->font_size_naungan_2 ?: 12;
                    $sz_lembaga = $surat->font_size_lembaga ?: 18;
                    $sz_sub = $surat->font_size_sub ?: 13;
                    $sz_alamat = $surat->font_size_alamat ?: 9;
                    $transform_text = ($surat->case_style === 'custom') ? 'none' : 'uppercase';
                    ?>
                    <?php if ($surat->layout_style === 'left_logo_center_text' || $surat->layout_style === 'center'): ?>
                        <table style="width: 100%; border-collapse: collapse; border: 0;">
                            <tr>
                                <td style="width: 80px; vertical-align: middle; text-align: left; padding-right: 10px; border: 0;">
                                    <img src="<?php echo $logo_kop ?>" alt="Logo Kiri" style="max-width: 85px; max-height: 85px;">
                                </td>
                                <td style="width: 100% ; vertical-align: middle; text-align: center; border: 0;">
                                    <?php if (!empty($surat->naungan)): ?>
                                        <div style="font-size: <?php echo $sz_naungan ?>px; font-weight: 550; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->naungan_2)): ?>
                                        <div style="font-size: <?php echo $sz_naungan_2 ?>px; font-weight: 550; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan_2) ?></div>
                                    <?php endif; ?>
                                    <div style="font-size: <?php echo $sz_lembaga ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->kop_nama_lembaga ?: $surat->nama_lembaga) ?></div>
                                    <?php if (!empty($surat->sub_nama)): ?>
                                        <div style="font-size: <?php echo $sz_sub ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->sub_nama) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->alamat_kop)): ?>
                                        <div style="font-size: <?php echo $sz_alamat ?>px; color: #374151; margin-top: 2px;"><?php echo html_escape($surat->alamat_kop) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->kontak)): ?>
                                        <div style="font-size: <?php echo $sz_alamat ?>px; color: #374151;"><?php echo html_escape($surat->kontak) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td style="width: 80px; vertical-align: middle; text-align: right; padding-left: 10px; border: 0;">
                                    <?php if (!empty($surat->logo_kanan)): ?>
                                        <img src="<?php echo $logo_kop_kanan ?>" alt="Logo Kanan" style="max-width: 90px; max-height: 90px;">
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>
                    <?php else: ?>
                        <table style="width: 100%; border-collapse: collapse; border: 0;">
                            <tr>
                                <td style="width: 80px; vertical-align: middle; text-align: left; padding-right: 15px; border: 0;">
                                    <img src="<?php echo $logo_kop ?>" alt="Logo" style="max-width: 85px; max-height: 85px;">
                                </td>
                                <td style="width:100% !important; vertical-align: middle; text-align: left; border: 0;">
                                    <?php if (!empty($surat->naungan)): ?>
                                        <div style="font-size: <?php echo $sz_naungan ?>px; font-weight: 550; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->naungan_2)): ?>
                                        <div style="font-size: <?php echo $sz_naungan_2 ?>px; font-weight: 550; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan_2) ?></div>
                                    <?php endif; ?>
                                    <div style="font-size: <?php echo $sz_lembaga ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->kop_nama_lembaga ?: $surat->nama_lembaga) ?></div>
                                    <?php if (!empty($surat->sub_nama)): ?>
                                        <div style="font-size: <?php echo $sz_sub ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->sub_nama) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->alamat_kop)): ?>
                                        <div style="font-size: <?php echo $sz_alamat ?>px; color: #374151;"><?php echo html_escape($surat->alamat_kop) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->kontak)): ?>
                                        <div style="font-size: <?php echo $sz_alamat ?>px; color: #374151;"><?php echo html_escape($surat->kontak) ?></div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>
                    <?php endif; ?>
                <?php else: ?>
                    <div style="text-align: center;">
                        <h4 style="margin:0; text-transform:uppercase; font-size:16px;">YAYASAN MIFTAHUL KHOER EL-ISTOHARY</h4>
                        <p style="margin:0; font-size:10px; color:#4b5563;">Kecamatan Panjalu Kabupaten Ciamis Provinsi Jawa Barat</p>
                    </div>
                <?php endif; ?>
            </header>

            <!-- JUDUL SK -->
            <div style="text-align: center; margin-bottom: 20px;">
                <h3 style="margin: 0; text-transform: uppercase; font-size: 15px; font-weight: bold; text-decoration: underline;">SURAT KEPUTUSAN</h3>
                <h4 style="margin: 2px 0 0 0; text-transform: uppercase; font-size: 13px; font-weight: bold;">KETUA YAYASAN MIFTAHUL KHOER EL-ISTOHARY</h4>
                <div style="font-size: 12px; font-weight: bold; margin-top: 4px;">Nomor : <?php echo htmlspecialchars($surat->nomor_surat) ?></div>
                <div style="font-size: 12px; font-weight: bold; margin-top: 8px; text-transform: uppercase;">TENTANG</div>
                <div style="font-size: 13px; font-weight: bold; margin-top: 2px; text-transform: uppercase; padding: 0 20px;">
                    <?php echo htmlspecialchars($tentang) ?> <br> <?php echo htmlspecialchars($nama_lembaga_target) ?>
                </div>
            </div>

            <!-- KONSIDERAN (MENIMBANG, MENGINGAT, MEMPERHATIKAN) -->
            <?php
            $menimbang_list = [];
            if (is_array($menimbang)) {
                $menimbang_list = $menimbang;
            } elseif (is_string($menimbang) && !empty($menimbang)) {
                $decoded_m = json_decode($menimbang, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_m)) {
                    $menimbang_list = $decoded_m;
                } else {
                    $menimbang_list = [$menimbang];
                }
            }
            ?>
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px; font-size: 12px; line-height: 1.4;">
                <tr>
                    <td style="width: 130px; vertical-align: top; font-weight: bold;">MENIMBANG</td>
                    <td style="width: 15px; vertical-align: top;">:</td>
                    <td style="vertical-align: top;">
                        <?php if (!empty($menimbang_list) && count($menimbang_list) > 1): ?>
                            <table style="width: 100%; border-collapse: collapse; margin: 0; ">
                                <?php foreach ($menimbang_list as $idx => $m_item): 
                                    $m_text = str_replace('{nama_lembaga}', $nama_lembaga_target, $m_item);
                                    $letter = chr(97 + ($idx % 26)) . '.';
                                ?>
                                    <tr>
                                        <td style="width: 22px; vertical-align: top; padding-bottom: 4px;"><?php echo $letter ?></td>
                                        <td style="line-height: 1 !important; vertical-align: top; text-align: justify; padding-bottom: 4px;"><?php echo htmlspecialchars($m_text) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        <?php elseif (!empty($menimbang_list)): ?>
                            <div style="text-align: justify; line-height: 1.1 !important;"><?php echo nl2br(htmlspecialchars(str_replace('{nama_lembaga}', $nama_lembaga_target, $menimbang_list[0]))) ?></div>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td style="vertical-align: top; font-weight: bold; padding-top: 6px;">MENGINGAT</td>
                    <td style="vertical-align: top; padding-top: 6px;">:</td>
                    <td style="vertical-align: top; padding-top: 6px;">
                        <?php if (!empty($mengingat)): ?>
                            <table style="width: 100%; border-collapse: collapse; margin: 0;">
                                <?php 
                                $total_mg = count($mengingat);
                                foreach ($mengingat as $idx => $mg): 
                                    $clean_mg = rtrim(trim($mg), ';.');
                                    $punc = ($idx === $total_mg - 1) ? '.' : ';';
                                    $final_mg = $clean_mg . $punc;
                                ?>
                                    <tr>
                                        <td style="width: 22px; vertical-align: top; padding-bottom: 4px;"><?php echo ($idx + 1) ?>.</td>
                                        <td style="line-height: 1.1 !important; vertical-align: top; text-align: justify; padding-bottom: 4px;"><?php echo htmlspecialchars($final_mg) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </table>
                        <?php else: ?>
                            -
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td style="vertical-align: top; font-weight: bold; padding-top: 6px;">MEMPERHATIKAN</td>
                    <td style="vertical-align: top; padding-top: 6px;">:</td>
                    <td style="line-height: 1.1 !important;vertical-align: top; text-align: justify; padding-top: 6px;"><?php echo nl2br(htmlspecialchars($memperhatikan)) ?></td>
                </tr>
            </table>

            <!-- MEMUTUSKAN / MENETAPKAN -->
            <div style="text-align: center; font-weight: bold; font-size: 13px; margin-bottom: 2px;">MEMUTUSKAN</div>
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 4px; font-size: 12px; line-height: 1.3;">
                <tr>
                    <td style="width: 130px; vertical-align: top; font-weight: bold;">MENETAPKAN</td>
                    <td style="width: 15px; vertical-align: top;">:</td>
                    <td style="vertical-align: top;"></td>
                </tr>
                <tr>
                    <td style="vertical-align: top; font-weight: bold;">Pertama</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;">
                        <div style="margin-bottom: 6px; line-height: 1.1 !important;">Mengangkat dan menugaskan Pegawai / Guru Tetap Yayasan <?php echo htmlspecialchars($nama_lembaga_target) ?> :</div>
                        <table style="width: 100%; border-collapse: collapse; margin-left: 10px; margin-bottom: 8px;">
                            <tr><td style="width: 140px; padding: 0px 0; vertical-align: top;">Nama</td><td style="width: 15px; padding: 0px 0; vertical-align: top;">:</td><td style="padding: 0px 0; font-weight: bold; vertical-align: top;"><?php echo htmlspecialchars($nama_ptk_target) ?></td></tr>
                            <tr><td style="padding: 0px 0; vertical-align: top;">Tempat, Tanggal lahir</td><td style="padding: 0px 0; vertical-align: top;">:</td><td style="padding: 0px 0; vertical-align: top;"><?php echo htmlspecialchars($ttl_ptk_target) ?></td></tr>
                            <tr><td style="padding: 0px 0; vertical-align: top;">Alamat</td><td style="padding: 0px 0; vertical-align: top;">:</td><td style="padding: 0px 0; vertical-align: top;"><?php echo $alamat_ptk_target ?></td></tr>
                            <tr><td style="padding: 0px 0; vertical-align: top;">Jenis Kelamin</td><td style="padding: 0px 0; vertical-align: top;">:</td><td style="padding: 0px 0; vertical-align: top;"><?php echo htmlspecialchars($jk_ptk_target) ?></td></tr>
                            <tr><td style="padding: 0px 0; vertical-align: top;">Unit Kerja</td><td style="padding: 0px 0; vertical-align: top;">:</td><td style="padding: 0px 0; vertical-align: top;"><?php echo htmlspecialchars($nama_lembaga_target) ?></td></tr>
                            <tr><td style="padding: 0px 0; vertical-align: top;">TMT</td><td style="padding: 0px 0; vertical-align: top;">:</td><td style="padding: 0px 0; font-weight: bold; vertical-align: top;"><?php echo $tmt_fmt ?></td></tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="vertical-align: top; font-weight: bold; padding-top: 2px;">Kedua</td>
                    <td style="vertical-align: top; padding-top: 2px;">:</td>
                    <td style="vertical-align: top; text-align: justify; padding-top: 2px; line-height: 1.1 !important;"><?php echo nl2br(htmlspecialchars(str_replace('{nama_lembaga}', $nama_lembaga_target, $poin_kedua))) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top; font-weight: bold; padding-top: 2px;">Ketiga</td>
                    <td style="vertical-align: top; padding-top: 2px;">:</td>
                    <td style="vertical-align: top; text-align: justify; padding-top: 2px; line-height: 1.1 !important;"><?php echo nl2br(htmlspecialchars(str_replace('{nama_lembaga}', $nama_lembaga_target, $poin_ketiga))) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top; font-weight: bold; padding-top: 2px; line-height: 1.1 !important;">Keempat</td>
                    <td style="vertical-align: top; padding-top: 2px;">:</td>
                    <td style="vertical-align: top; text-align: justify; padding-top: 2px;"><?php echo nl2br(htmlspecialchars(str_replace('{nama_lembaga}', $nama_lembaga_target, $poin_keempat))) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top; font-weight: bold; padding-top: 2px;">Kelima</td>
                    <td style="vertical-align: top; padding-top: 2px;">:</td>
                    <td style="vertical-align: top; text-align: justify; padding-top: 2px; line-height: 1.1 !important;"><?php echo nl2br(htmlspecialchars(str_replace('{nama_lembaga}', $nama_lembaga_target, $poin_kelima))) ?></td>
                </tr>
            </table>

            <!-- FOOTER TTD PEJABAT -->
            <div style="display: flex; justify-content: flex-end; margin-top: 13px;">
                <div style="width: 250px; text-align: left; font-size: 12px;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr><td style="width: 95px; padding: 1px 0;">Ditetapkan di</td><td style="width: 10px; padding: 1px 0;">:</td><td style="padding: 1px 0;"><?php echo htmlspecialchars($kab_penutup) ?></td></tr>
                        <tr><td style="padding: 1px 0;">Pada Tanggal</td><td style="padding: 1px 0;">:</td><td style="padding: 1px 0;"><?php echo date('d F Y', strtotime($surat->tanggal_surat)) ?></td></tr>
                    </table>
                    <div style="margin-top: 10px; font-weight: bold; text-transform: uppercase;">
                        <?php echo htmlspecialchars($surat->penandatangan_jabatan ?: 'Ketua Yayasan') ?>
                    </div>
                    
                    <div style="height: 65px; display: flex; align-items: center; position: relative;">
                        <?php if ($surat->tipe_ttd === 'digital'): ?>
                            <div style="font-size: 10px; color: #059669; font-style: italic; border: 1px dashed #059669; padding: 4px 8px; border-radius: 4px; display: inline-block;">
                                [ TTD Digital & Stempel Sah ]
                            </div>
                        <?php endif; ?>
                    </div>

                    <div style="font-weight: bold; text-transform: uppercase; text-decoration: underline;">
                        <?php 
                        if (!empty($surat->penandatangan) && isset($surat->penandatangan[0])) {
                            echo htmlspecialchars($surat->penandatangan[0]->nama_ptk);
                        } else {
                            echo "HJ. SITI ROBI’AH";
                        }
                        ?>
                    </div>
                </div>
            </div>

            <!-- Footer Dokumen (Fixed di Paling Bawah Kertas, Tanpa Garis, Teks Abu-abu, plus Nomor Surat) -->
            <div class="qr-footer-fixed" style="position: absolute; bottom: 15mm; left: 22mm; right: 22mm; border-top: none; padding-top: 0; display: flex; align-items: center; gap: 14px;">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=140x140&data=<?php echo rawurlencode($validasi_url) ?>" style="width: 48px; height: 48px;" alt="QR Validasi">
                <div style="font-size: 7pt; color: #8f95a0ff; line-height: 1.2; font-family: Arial, sans-serif;">
                    <div><strong>Dokumen ini dikeluarkan dan diarsipkan melalui Aplikasi Miftahul Khoer Data Center.</strong></div>
                    <div>Validasi surat melalui Scan QR Code disamping.</div>
                    <div>Nomor: <?php echo html_escape($surat->nomor_surat) ?></div>
                </div>
            </div>

        <?php elseif ($surat->jenis_template === 'sk_beban_kerja'): ?>
            <!-- TAMPILAN CETAK SURAT KEPUTUSAN (SK) BEBAN KERJA GURU, TAS & TUGAS TAMBAHAN PTK (SMP / SMA) -->
            <?php
            $payload = json_decode($surat->isi_surat, true) ?: [];
            $jabatan_header_1     = !empty($payload['jabatan_header_1']) ? $payload['jabatan_header_1'] : 'KEPALA SEKOLAH MENENGAH PERTAMA (SMP)';
            $jabatan_header_2     = !empty($payload['jabatan_header_2']) ? $payload['jabatan_header_2'] : 'MIFTAHUL KHOER BOARDING SCHOOL';
            $tentang              = !empty($payload['tentang']) ? $payload['tentang'] : 'BEBAN KERJA GURU, TENAGA ADMINISTRASI DAN TUGAS TAMBAHAN PTK';
            $semester_text        = !empty($payload['semester_text']) ? $payload['semester_text'] : 'SEMESTER 1 & 2';
            $tahun_pelajaran_text = !empty($payload['tahun_pelajaran_text']) ? $payload['tahun_pelajaran_text'] : (date('Y') . '/' . (date('Y') + 1));
            $menimbang_list       = !empty($payload['menimbang']) && is_array($payload['menimbang']) ? $payload['menimbang'] : [];
            $mengingat_list       = !empty($payload['mengingat']) && is_array($payload['mengingat']) ? $payload['mengingat'] : [];
            $memperhatikan_list   = !empty($payload['memperhatikan']) && is_array($payload['memperhatikan']) ? $payload['memperhatikan'] : [];
            $poin_pertama         = !empty($payload['poin_pertama']) ? $payload['poin_pertama'] : '';
            $poin_kedua           = !empty($payload['poin_kedua']) ? $payload['poin_kedua'] : '';
            $poin_ketiga          = !empty($payload['poin_ketiga']) ? $payload['poin_ketiga'] : '';
            $ditetapkan_di        = !empty($payload['ditetapkan_di']) ? $payload['ditetapkan_di'] : 'Panjalu';
            $tembusan_list        = !empty($payload['tembusan']) && is_array($payload['tembusan']) ? $payload['tembusan'] : [];
            $nama_ttd_sk          = !empty($payload['nama_penandatangan']) ? $payload['nama_penandatangan'] : ($surat->penandatangan_nama ?: 'Dr. SITI JULAEHA, M.Pd., Gr.');
            $niy_ttd_sk           = !empty($payload['niy_penandatangan']) ? $payload['niy_penandatangan'] : '201507 1500 2 002';
            $jabatan_ttd_sk       = !empty($payload['jabatan_penandatangan']) ? $payload['jabatan_penandatangan'] : ($surat->penandatangan_jabatan ?: 'Kepala Sekolah');

            $bulan_indo_sk = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
                7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
            ];
            $ts_sk = strtotime($surat->tanggal_surat ?: date('Y-m-d'));
            $tgl_sk_indo = date('d', $ts_sk) . ' ' . ($bulan_indo_sk[(int)date('n', $ts_sk)] ?? date('F', $ts_sk)) . ' ' . date('Y', $ts_sk);
            ?>

            <!-- KOP SURAT LEMBAGA (SMP / SMA) -->
            <header class="kop" style="border-bottom: 3px double #111827; padding-bottom: 10px; margin-bottom: 16px;">
                <?php if (!empty($surat->nama_kop)): ?>
                    <?php
                    $logo_kop = !empty($surat->kop_logo) ? url('uploads/kop_logo/' . $surat->kop_logo) : url('assets/images/logodc_round.png');
                    $logo_kop_kanan = !empty($surat->logo_kanan) ? url('uploads/kop_logo/' . $surat->logo_kanan) : '';
                    $sz_naungan = $surat->font_size_naungan ?: 14;
                    $sz_naungan_2 = $surat->font_size_naungan_2 ?: 14;
                    $sz_lembaga = $surat->font_size_lembaga ?: 18;
                    $sz_sub = $surat->font_size_sub ?: 12;
                    $sz_alamat = $surat->font_size_alamat ?: 9;
                    $transform_text = ($surat->case_style === 'custom') ? 'none' : 'uppercase';
                    ?>
                    <table style="width: 100%; border-collapse: collapse; border: 0;">
                        <tr>
                            <td style="width: 75px; vertical-align: middle; text-align: left; padding-right: 10px; border: 0;">
                                <img src="<?php echo $logo_kop ?>" alt="Logo Kiri" style="max-width: 80px; max-height: 80px;">
                            </td>
                            <td style="vertical-align: middle; text-align: center; border: 0;">
                                <?php if (!empty($surat->naungan)): ?>
                                    <div style="font-size: <?php echo $sz_naungan ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($surat->naungan_2)): ?>
                                    <div style="font-size: <?php echo $sz_naungan_2 ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan_2) ?></div>
                                <?php endif; ?>
                                <div style="font-size: <?php echo $sz_lembaga ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->kop_nama_lembaga ?: $surat->nama_lembaga) ?></div>
                                <?php if (!empty($surat->sub_nama)): ?>
                                    <div style="font-size: <?php echo $sz_sub ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->sub_nama) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($surat->alamat_kop)): ?>
                                    <div style="font-size: <?php echo $sz_alamat ?>px; color: #111827; margin-top: 2px;"><?php echo html_escape($surat->alamat_kop) ?></div>
                                <?php endif; ?>
                                <?php if (!empty($surat->kontak)): ?>
                                    <div style="font-size: <?php echo $sz_alamat ?>px; color: #111827;"><?php echo html_escape($surat->kontak) ?></div>
                                <?php endif; ?>
                            </td>
                            <td style="width: 75px; vertical-align: middle; text-align: right; padding-left: 10px; border: 0;">
                                <?php if (!empty($logo_kop_kanan)): ?>
                                    <img src="<?php echo $logo_kop_kanan ?>" alt="Logo Kanan" style="max-width: 80px; max-height: 80px;">
                                <?php endif; ?>
                            </td>
                        </tr>
                    </table>
                <?php else: ?>
                    <div style="text-align: center;">
                        <h4 style="margin:0; text-transform:uppercase; font-size:16px;"><?php echo html_escape($surat->nama_lembaga) ?></h4>
                    </div>
                <?php endif; ?>
            </header>

            <!-- JUDUL SK -->
            <div style="text-align: center; margin-bottom: 14px; line-height: 1.35;">
                <div style="font-size: 12pt; font-weight: bold; text-transform: uppercase;">SURAT KEPUTUSAN</div>
                <div style="font-size: 11.5pt; font-weight: bold; text-transform: uppercase;"><?php echo html_escape($jabatan_header_1) ?></div>
                <div style="font-size: 11.5pt; font-weight: bold; text-transform: uppercase;"><?php echo html_escape($jabatan_header_2) ?></div>
                <div style="font-size: 11pt; margin-top: 2px;">Nomor : <?php echo html_escape($surat->nomor_surat) ?></div>
                <div style="font-size: 11.5pt; font-weight: bold; margin-top: 6px; text-transform: uppercase;">TENTANG</div>
                <div style="font-size: 11.5pt; font-weight: bold; text-transform: uppercase;"><?php echo html_escape($tentang) ?></div>
                <div style="font-size: 11.5pt; font-weight: bold; text-transform: uppercase;"><?php echo html_escape($semester_text . ' TAHUN PELAJARAN ' . $tahun_pelajaran_text) ?></div>
            </div>

            <!-- KONSIDERAN (MENIMBANG, MENGINGAT, MEMPERHATIKAN) -->
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 11pt; line-height: 1.35;">
                <tr>
                    <td style="width: 115px; vertical-align: top;">Menimbang</td>
                    <td style="width: 15px; vertical-align: top;">:</td>
                    <td style="vertical-align: top;">
                        <table style="width: 100%; border-collapse: collapse; margin: 0;">
                            <?php foreach ($menimbang_list as $idx => $m_item): ?>
                                <tr>
                                    <td style="width: 24px; vertical-align: top; padding-bottom: 3px;"><?php echo ($idx + 1) ?>.</td>
                                    <td style="vertical-align: top; text-align: justify; padding-bottom: 3px;"><?php echo html_escape($m_item) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="vertical-align: top; padding-top: 6px;">Mengingat</td>
                    <td style="vertical-align: top; padding-top: 6px;">:</td>
                    <td style="vertical-align: top; padding-top: 6px;">
                        <table style="width: 100%; border-collapse: collapse; margin: 0;">
                            <?php foreach ($mengingat_list as $idx => $mg_item): ?>
                                <tr>
                                    <td style="width: 24px; vertical-align: top; padding-bottom: 3px;"><?php echo ($idx + 1) ?>.</td>
                                    <td style="vertical-align: top; text-align: justify; padding-bottom: 3px;"><?php echo html_escape($mg_item) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="vertical-align: top; padding-top: 6px;">Memperhatikan</td>
                    <td style="vertical-align: top; padding-top: 6px;">:</td>
                    <td style="vertical-align: top; padding-top: 6px;">
                        <table style="width: 100%; border-collapse: collapse; margin: 0;">
                            <?php foreach ($memperhatikan_list as $idx => $mp_item):
                                $mp_rendered = str_replace('{tanggal_sk}', $tgl_sk_indo, $mp_item);
                            ?>
                                <tr>
                                    <td style="width: 24px; vertical-align: top; padding-bottom: 3px;"><?php echo ($idx + 1) ?>.</td>
                                    <td style="vertical-align: top; text-align: justify; padding-bottom: 3px;"><?php echo html_escape($mp_rendered) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    </td>
                </tr>
            </table>

            <!-- MEMUTUSKAN -->
            <div style="text-align: center; font-weight: bold; font-size: 11.5pt; margin: 10px 0 6px 0;">MEMUTUSKAN</div>
            <table style="width: 100%; border-collapse: collapse; margin-bottom: 16px; font-size: 11pt; line-height: 1.35;">
                <tr>
                    <td style="width: 115px; vertical-align: top;">Menetapkan</td>
                    <td style="width: 15px; vertical-align: top;">:</td>
                    <td></td>
                </tr>
                <tr>
                    <td style="vertical-align: top; font-weight: bold; padding-top: 4px;">Pertama</td>
                    <td style="vertical-align: top; padding-top: 4px;">:</td>
                    <td style="vertical-align: top; text-align: justify; padding-top: 4px;"><?php echo html_escape(str_replace('{tahun_pelajaran}', $tahun_pelajaran_text, $poin_pertama)) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top; font-weight: bold; padding-top: 4px;">Kedua</td>
                    <td style="vertical-align: top; padding-top: 4px;">:</td>
                    <td style="vertical-align: top; text-align: justify; padding-top: 4px;"><?php echo html_escape(str_replace('{tahun_pelajaran}', $tahun_pelajaran_text, $poin_kedua)) ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top; font-weight: bold; padding-top: 4px;">Ketiga</td>
                    <td style="vertical-align: top; padding-top: 4px;">:</td>
                    <td style="vertical-align: top; text-align: justify; padding-top: 4px;"><?php echo html_escape(str_replace('{tahun_pelajaran}', $tahun_pelajaran_text, $poin_ketiga)) ?></td>
                </tr>
            </table>

            <!-- BLOK TANDA TANGAN KEPALA SEKOLAH -->
            <div style="display: flex; justify-content: flex-end; margin-top: 16px;">
                <div style="width: 260px; text-align: left; font-size: 11pt; line-height: 1.35;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="width: 90px; padding: 1px 0;">Ditetapkan di</td>
                            <td style="width: 10px; padding: 1px 0;">:</td>
                            <td style="padding: 1px 0;"><?php echo html_escape($ditetapkan_di) ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 1px 0;">Tanggal</td>
                            <td style="padding: 1px 0;">:</td>
                            <td style="padding: 1px 0;"><?php echo html_escape($tgl_sk_indo) ?></td>
                        </tr>
                    </table>
                    <div style="margin-top: 4px;"><?php echo html_escape($jabatan_ttd_sk) ?></div>
                    <div style="height: 62px; display: flex; align-items: center;">
                        <?php if ($surat->tipe_ttd === 'digital'): ?>
                            <div style="font-size: 9pt; color: #059669; font-style: italic; border: 1px dashed #059669; padding: 3px 8px; border-radius: 4px;">
                                [ TTD Digital & Stempel Sah ]
                            </div>
                        <?php endif; ?>
                    </div>
                    <div style="font-weight: bold; text-decoration: underline;"><?php echo html_escape($nama_ttd_sk) ?></div>
                    <div>NIY. <?php echo html_escape($niy_ttd_sk) ?></div>
                </div>
            </div>

            <!-- TEMBUSAN -->
            <?php if (!empty($tembusan_list)): ?>
                <div class="sk-tembusan" style="margin-top: 18px; font-size: 11pt; line-height: 1.35;">
                    <div>Tembusan:</div>
                    <table style="border-collapse: collapse; margin-top: 2px;">
                        <?php foreach ($tembusan_list as $idx => $tb): ?>
                            <tr>
                                <td style="width: 20px; vertical-align: top;"><?php echo ($idx + 1) ?>.</td>
                                <td style="vertical-align: top;"><?php echo html_escape($tb) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                </div>
            <?php endif; ?>

        <?php elseif ($surat->jenis_template === 'keterangan_siswa_aktif'): ?>
            <!-- TAMPILAN PRATINJAU SURAT KETERANGAN SISWA AKTIF SMP -->
            <header class="kop" style="border-bottom: 3px double #111827; padding-bottom: 10px; margin-bottom: 24px;">
                <?php if (!empty($surat->nama_kop)): ?>
                    <!-- Render Kop Surat Dinamis dari Settingan Menu Kop -->
                    <?php 
                    $logo_kop = !empty($surat->kop_logo) ? url('uploads/kop_logo/' . $surat->kop_logo) : url('assets/images/logodc_round.png');
                    $logo_kop_kanan = !empty($surat->logo_kanan) ? url('uploads/kop_logo/' . $surat->logo_kanan) : url('assets/images/logodc_round.png');
                    $sz_naungan = $surat->font_size_naungan ?: 11;
                    $sz_naungan_2 = $surat->font_size_naungan_2 ?: 11;
                    $sz_lembaga = $surat->font_size_lembaga ?: 18;
                    $sz_sub = $surat->font_size_sub ?: 13;
                    $sz_alamat = $surat->font_size_alamat ?: 9;
                    $transform_text = ($surat->case_style === 'custom') ? 'none' : 'uppercase';
                    ?>
                    
                    <?php if ($surat->layout_style === 'left_logo'): ?>
                        <table style="width: 100%; border-collapse: collapse; border: 0;">
                            <tr>
                                <td style="width: 80px; vertical-align: middle; text-align: left; padding-right: 15px; border: 0;">
                                    <img src="<?php echo $logo_kop ?>" alt="Logo" style="max-width: 90px; max-height: 90px;">
                                </td>
                                <td style="vertical-align: middle; text-align: left; border: 0;">
                                    <?php if (!empty($surat->naungan)): ?>
                                        <div style="font-size: <?php echo $sz_naungan ?>px; font-weight: 550; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->naungan_2)): ?>
                                        <div style="font-size: <?php echo $sz_naungan_2 ?>px; font-weight: 550; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan_2) ?></div>
                                    <?php endif; ?>
                                    <div style="font-size: <?php echo $sz_lembaga ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->kop_nama_lembaga ?: $surat->nama_lembaga) ?></div>
                                    <?php if (!empty($surat->sub_nama)): ?>
                                        <div style="font-size: <?php echo $sz_sub ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->sub_nama) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->alamat_kop)): ?>
                                        <div style="font-size: <?php echo $sz_alamat ?>px; color: #4b5563;"><?php echo html_escape($surat->alamat_kop) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->kontak)): ?>
                                        <div style="font-size: <?php echo $sz_alamat ?>px; color: #4b5563;"><?php echo html_escape($surat->kontak) ?></div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>
                    <?php elseif ($surat->layout_style === 'left_logo_center_text'): ?>
                        <table style="width: 100%; border-collapse: collapse; border: 0;">
                            <tr>
                                <td style="width: 75px; vertical-align: middle; text-align: left; padding-right: 10px; border: 0;">
                                    <img src="<?php echo $logo_kop ?>" alt="Logo Kiri" style="max-width: 90px; max-height: 90px;">
                                </td>
                                <td style="vertical-align: middle; text-align: center; border: 0;">
                                    <?php if (!empty($surat->naungan)): ?>
                                        <div style="font-size: <?php echo $sz_naungan ?>px; font-weight: 550; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->naungan_2)): ?>
                                        <div style="font-size: <?php echo $sz_naungan_2 ?>px; font-weight: 550; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan_2) ?></div>
                                    <?php endif; ?>
                                    <div style="font-size: <?php echo $sz_lembaga ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->kop_nama_lembaga ?: $surat->nama_lembaga) ?></div>
                                    <?php if (!empty($surat->sub_nama)): ?>
                                        <div style="font-size: <?php echo $sz_sub ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->sub_nama) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->alamat_kop)): ?>
                                        <div style="font-size: <?php echo $sz_alamat ?>px; color: #4b5563;"><?php echo html_escape($surat->alamat_kop) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->kontak)): ?>
                                        <div style="font-size: <?php echo $sz_alamat ?>px; color: #4b5563;"><?php echo html_escape($surat->kontak) ?></div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>
                    <?php elseif ($surat->layout_style === 'double_logo'): ?>
                        <table style="width: 100%; border-collapse: collapse; border: 0;">
                            <tr>
                                <td style="width: 65px; vertical-align: middle; text-align: left; padding-right: 10px; border: 0;">
                                    <img src="<?php echo $logo_kop ?>" alt="Logo Kiri" style="max-width: 85px; max-height: 85px;">
                                </td>
                                <td style="vertical-align: middle; text-align: center; border: 0;">
                                    <?php if (!empty($surat->naungan)): ?>
                                        <div style="font-size: <?php echo $sz_naungan ?>px; font-weight: 550; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->naungan_2)): ?>
                                        <div style="font-size: <?php echo $sz_naungan_2 ?>px; font-weight: 550; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan_2) ?></div>
                                    <?php endif; ?>
                                    <div style="font-size: <?php echo $sz_lembaga ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->kop_nama_lembaga ?: $surat->nama_lembaga) ?></div>
                                    <?php if (!empty($surat->sub_nama)): ?>
                                        <div style="font-size: <?php echo $sz_sub ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->sub_nama) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->alamat_kop)): ?>
                                        <div style="font-size: <?php echo $sz_alamat ?>px; color: #4b5563;"><?php echo html_escape($surat->alamat_kop) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->kontak)): ?>
                                        <div style="font-size: <?php echo $sz_alamat ?>px; color: #4b5563;"><?php echo html_escape($surat->kontak) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td style="width: 65px; vertical-align: middle; text-align: right; padding-left: 10px; border: 0;">
                                    <img src="<?php echo $logo_kop_kanan ?>" alt="Logo Kanan" style="max-width: 85px; max-height: 85px;">
                                </td>
                            </tr>
                        </table>
                    <?php else: ?>
                        <!-- Center Layout -->
                        <div style="text-align: center; width: 100%;">
                            <?php if (!empty($surat->naungan)): ?>
                                <div style="font-size: <?php echo $sz_naungan ?>px; font-weight: 550; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($surat->naungan_2)): ?>
                                <div style="font-size: <?php echo $sz_naungan_2 ?>px; font-weight: 550; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan_2) ?></div>
                            <?php endif; ?>
                            <div style="font-size: <?php echo $sz_lembaga ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->kop_nama_lembaga ?: $surat->nama_lembaga) ?></div>
                            <?php if (!empty($surat->sub_nama)): ?>
                                <div style="font-size: <?php echo $sz_sub ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->sub_nama) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($surat->alamat_kop)): ?>
                                <div style="font-size: <?php echo $sz_alamat ?>px; color: #4b5563;"><?php echo html_escape($surat->alamat_kop) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($surat->kontak)): ?>
                                <div style="font-size: <?php echo $sz_alamat ?>px; color: #4b5563;"><?php echo html_escape($surat->kontak) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <!-- Default Kop SMP Fallback -->
                    <table style="width: 100%; border-collapse: collapse; border: 0;">
                        <tr>
                            <td style="width: 75px; vertical-align: middle; text-align: left; padding-right: 10px; border: 0;">
                                <img src="<?php echo url('assets/images/logodc_round.png') ?>" style="max-width: 80px; max-height: 80px;">
                            </td>
                            <td style="vertical-align: middle; text-align: center; border: 0; line-height: 1.3;">
                                <div style="font-size: 11pt; font-weight: bold; text-transform: uppercase;">PEMERINTAH KABUPATEN CIAMIS</div>
                                <div style="font-size: 12pt; font-weight: bold; text-transform: uppercase;">DINAS PENDIDIKAN</div>
                                <div style="font-size: 14pt; font-weight: bold; text-transform: uppercase; margin-top: 2px;">SMP MIFTAHUL KHOER BOARDING SCHOOL</div>
                                <div style="font-size: 8.5pt; font-weight: normal;">Nomor : 555/BAN-SM/SK/2023 Terakreditasi B</div>
                                <div style="font-size: 8.5pt; font-weight: normal;">Dusun Mandala No. 59 RT 017 RW 006 Desa Kertamandala Kec. Panjalu Kab. Ciamis</div>
                                <div style="font-size: 8.5pt; font-weight: normal;">Tlp. 082120073033 Email : smpemka@gmail.com Website : https://smp.miftahulkhoer.org</div>
                            </td>
                            <td style="width: 75px; vertical-align: middle; text-align: right; padding-left: 10px; border: 0;">
                                <img src="<?php echo url('assets/images/logodc_round.png') ?>" style="max-width: 75px; max-height: 75px;">
                            </td>
                        </tr>
                    </table>
                <?php endif; ?>
            </header>

            <?php 
            $raw_lembaga = $surat->kop_nama_lembaga ?: $surat->nama_lembaga;
            $words_l = explode(' ', trim($raw_lembaga ?: 'SMP Miftahul Khoer Boarding School'));
            $formatted_words_l = [];
            foreach ($words_l as $wl) {
                $ul = strtoupper($wl);
                if (in_array($ul, ['SMP', 'SMA', 'SMK', 'MTS', 'MA', 'SD', 'MI'])) {
                    $formatted_words_l[] = $ul;
                } else {
                    $formatted_words_l[] = ucfirst(strtolower($wl));
                }
            }
            $nama_lembaga_formatted = implode(' ', $formatted_words_l);

            $ptk_first = (!empty($surat->penandatangan) && isset($surat->penandatangan[0])) ? $surat->penandatangan[0] : null;
            $jabatan_ptk = $ptk_first ? ($ptk_first->jabatan ?: 'Kepala Sekolah,') : 'Kepala Sekolah,';
            $jabatan_clean = trim(rtrim($jabatan_ptk, ','));
            if (empty($jabatan_clean)) {
                $jabatan_clean = 'Kepala Sekolah';
            }
            ?>

            <div style="text-align: center; margin-top: 24px; margin-bottom: 50px;">
                <h3 style="margin: 0; font-size: 14pt; font-weight: bold; text-decoration: underline; text-transform: uppercase; font-family: 'Times New Roman', serif;">SURAT KETERANGAN</h3>
                <div style="font-size: 12pt; margin-top: 4px;">Nomor : <?php echo $surat->nomor_surat ?></div>
            </div>
            
            <div style="font-size: 12pt; line-height: 1.6; text-align: justify; text-indent: 36pt; margin-bottom: 16px;">
                Yang bertanda tangan dibawah ini, <?php echo html_escape($jabatan_clean) ?> <?php echo html_escape($nama_lembaga_formatted) ?> menerangkan bahwa :
            </div>

            <table style="width: 90%; margin-left: 50px; margin-bottom: 20px; font-size: 16px; line-height: 1.8; border-collapse: collapse;">
                <tr>
                    <td style="width: 170px; vertical-align: top;">Nama</td>
                    <td style="width: 15px; vertical-align: top;">:</td>
                    <td style="font-weight: bold; vertical-align: top;"><?php echo html_escape(@$surat->nama_siswa ?: '-') ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Tempat tanggal lahir</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;">
                        <?php 
                        $tgl_str = '-';
                        if (!empty($surat->tanggal_lahir)) {
                            $months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                            $t = strtotime($surat->tanggal_lahir);
                            $m = (int)date('n', $t);
                            $tgl_str = date('d', $t) . ' ' . (isset($months[$m]) ? $months[$m] : date('F', $t)) . ' ' . date('Y', $t);
                        }
                        $tempat = !empty($surat->tempat_lahir) ? $surat->tempat_lahir : '-';
                        echo html_escape($tempat . ', ' . $tgl_str);
                        ?>
                    </td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Kelas</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?php echo html_escape(@$surat->rombel ?: '-') ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">NISN</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?php echo html_escape(@$surat->nisn ?: '-') ?></td>
                </tr>
            </table>

            <?php 
            $kec_text = !empty($surat->kecamatan_lembaga) ? trim($surat->kecamatan_lembaga) : (!empty($surat->lokasi) ? trim($surat->lokasi) : 'Panjalu');
            if (is_numeric($kec_text)) {
                $reg_k_row = $this->db->get_where('reg_kecamatan', ['id_kec' => $kec_text])->row();
                if ($reg_k_row && !empty($reg_k_row->nama)) {
                    $kec_text = $reg_k_row->nama;
                }
            }
            $clean_kec = preg_replace('/^(KEC\.?|KECAMATAN)\s+/i', '', trim($kec_text));
            $formatted_kec = ucwords(strtolower($clean_kec ?: 'Panjalu'));

            $kab_text = !empty($surat->kabupaten_lembaga) ? trim($surat->kabupaten_lembaga) : 'Ciamis';
            if (is_numeric($kab_text)) {
                $reg_k_row2 = $this->db->get_where('reg_kabupaten', ['id_kab' => $kab_text])->row();
                if ($reg_k_row2 && !empty($reg_k_row2->nama)) {
                    $kab_text = $reg_k_row2->nama;
                }
            }
            $clean_kab = preg_replace('/^(KAB\.?|KABUPATEN|KOTA)\s+/i', '', trim($kab_text));
            $formatted_kab = ucwords(strtolower($clean_kab ?: 'Ciamis'));
            ?>

            <div style="font-size: 12pt; line-height: 1.6; text-align: justify; text-indent: 36pt; margin-bottom: 16px;">
                Yang bersangkutan adalah benar-benar Siswa <?php echo html_escape($nama_lembaga_formatted) ?> Kecamatan <?php echo html_escape($formatted_kec) ?> Kabupaten <?php echo html_escape($formatted_kab) ?>.
            </div>
            <div style="font-size: 12pt; line-height: 1.6; text-align: justify; text-indent: 36pt; margin-bottom: 35px;">
                Demikian Surat Keterangan ini kami buat dengan sebenarnya, dan diberikan kepada yang bersangkutan dipergunakan sebaik-baiknya.
            </div>

            <!-- TTD Section dengan TTD Digital Overlay Behind/Over Text & Nama Huruf Kapital Semua -->
            <?php 
            $months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            $ts = strtotime($surat->tanggal_surat);
            $ms = (int)date('n', $ts);
            $tgl_surat_str = date('d', $ts) . ' ' . (isset($months[$ms]) ? $months[$ms] : date('F', $ts)) . ' ' . date('Y', $ts);
            
            $ptk_first = (!empty($surat->penandatangan) && isset($surat->penandatangan[0])) ? $surat->penandatangan[0] : null;
            $jabatan_ptk = $ptk_first ? ($ptk_first->jabatan ?: 'Kepala Sekolah,') : 'Kepala Sekolah,';
            
            if ($ptk_first) {
                $g_depan = !empty($ptk_first->gelar_depan) ? trim($ptk_first->gelar_depan) . ' ' : '';
                $g_belakang = !empty($ptk_first->gelar_belakang) ? ', ' . trim($ptk_first->gelar_belakang) : '';
                $nama_ptk_only = mb_strtoupper(trim($ptk_first->nama_ptk), 'UTF-8');
                $nama_ptk_full = $g_depan . $nama_ptk_only . $g_belakang;
            } else {
                $g_depan = !empty($surat->kepsek_gelar_depan) ? trim($surat->kepsek_gelar_depan) . ' ' : '';
                $g_belakang = !empty($surat->kepsek_gelar_belakang) ? ', ' . trim($surat->kepsek_gelar_belakang) : '';
                $nama_ptk_only = mb_strtoupper(trim($surat->nama_kepsek ?: 'Kepala Sekolah'), 'UTF-8');
                $nama_ptk_full = $g_depan . $nama_ptk_only . $g_belakang;
            }

            $niy_ptk = $ptk_first ? ($ptk_first->niy ?: ($ptk_first->nik ?: '-')) : '-';

            // Ambil data kabupaten lembaga, atau fallback ke Ciamis (tanpa menggunakan lokasi kecamatan)
            $raw_kab = !empty($surat->kabupaten_lembaga) ? trim($surat->kabupaten_lembaga) : 'Ciamis';
            if (is_numeric($raw_kab)) {
                $reg_k = $this->db->get_where('reg_kabupaten', ['id_kab' => $raw_kab])->row();
                if ($reg_k && !empty($reg_k->nama)) {
                    $raw_kab = $reg_k->nama;
                }
            }
            $clean_kab = preg_replace('/^(KAB\.?|KABUPATEN|KOTA)\s+/i', '', trim($raw_kab));
            $formatted_loc = ucwords(strtolower($clean_kab ?: 'Ciamis'));
            ?>

            <div style="float: right; width: 280px; text-align: left; font-size: 11pt; line-height: 1.4; margin-bottom: 30px; position: relative;">
                <?php if ($surat->tipe_ttd === 'digital' && !empty($surat->file_ttd_digital)): ?>
                    <!-- Image TTD Digital Overlay Behind/Over Text (Presisi Seperti Stempel Asli) -->
                    <img src="<?php echo url('uploads/ttd/' . $surat->file_ttd_digital) ?>" 
                         style="position: absolute; left: -35px; top: 15px; width: 190px; max-height: 120px; object-fit: contain; pointer-events: none; z-index: 1; opacity: 0.92;" 
                         alt="TTD & Stempel Digital">
                <?php endif; ?>

                <div style="position: relative; z-index: 2;">
                    <div><?php echo html_escape($formatted_loc) ?>, <?php echo $tgl_surat_str ?></div>
                    <div><?php echo rtrim($jabatan_ptk, ',') . ',' ?></div>
                    
                    <div style="height: 65px;"></div>

                    <div style="font-weight: bold; text-decoration: underline;"><?php echo html_escape($nama_ptk_full) ?></div>
                    <div>NIY. <?php echo html_escape($niy_ptk) ?></div>
                </div>
            </div>

            <div style="clear: both;"></div>

            <!-- Footer Dokumen (Fixed di Paling Bawah Kertas, Tanpa Garis, Teks Abu-abu, plus Nomor Surat) -->
            <div class="qr-footer-fixed" style="position: absolute; bottom: 15mm; left: 22mm; right: 22mm; border-top: none; padding-top: 0; display: flex; align-items: center; gap: 14px;">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=140x140&data=<?php echo rawurlencode($validasi_url) ?>" style="width: 48px; height: 48px;" alt="QR Validasi">
                <div style="font-size: 7pt; color: #8f95a0ff; line-height: 1.2; font-family: Arial, sans-serif;">
                    <div><strong>Dokumen ini dikeluarkan dan diarsipkan melalui Aplikasi Miftahul Khoer Data Center.</strong></div>
                    <div>Validasi surat melalui Scan QR Code disamping.</div>
                    <div>Nomor: <?php echo html_escape($surat->nomor_surat) ?></div>
                </div>
            </div>

        <?php elseif ($surat->jenis_template === 'mutasi_keluar_siswa'): ?>
            <!-- TAMPILAN PRATINJAU & CETAK SURAT KETERANGAN PINDAH/MUTASI KELUAR SISWA -->
            <?php
            $payload = json_decode($surat->isi_surat, true) ?: [];
            $nama_ortu = isset($payload['nama_ortu']) ? $payload['nama_ortu'] : (!empty($surat->nama_ayah) ? $surat->nama_ayah : (!empty($surat->nama_wali) ? $surat->nama_wali : (!empty($surat->nama_ibu) ? $surat->nama_ibu : '-')));
            $sekolah_tujuan = isset($payload['sekolah_tujuan']) ? $payload['sekolah_tujuan'] : '-';
            $alasan_mutasi = isset($payload['alasan_mutasi']) ? $payload['alasan_mutasi'] : 'Permintaan Orang Tua';
            $nama_lembaga_asal = isset($payload['nama_lembaga_asal']) ? $payload['nama_lembaga_asal'] : ($surat->kop_nama_lembaga ?: $surat->nama_lembaga);
            ?>

            <!-- KOP SURAT DINAMIS -->
            <header class="kop" style="border-bottom: 3px double #111827; padding-bottom: 10px; margin-bottom: 24px;">
                <?php if (!empty($surat->nama_kop)): ?>
                    <?php 
                    $logo_kop = !empty($surat->kop_logo) ? url('uploads/kop_logo/' . $surat->kop_logo) : url('assets/images/logodc_round.png');
                    $logo_kop_kanan = !empty($surat->logo_kanan) ? url('uploads/kop_logo/' . $surat->logo_kanan) : url('assets/images/logodc_round.png');
                    $sz_naungan = $surat->font_size_naungan ?: 11;
                    $sz_naungan_2 = $surat->font_size_naungan_2 ?: 11;
                    $sz_lembaga = $surat->font_size_lembaga ?: 18;
                    $sz_sub = $surat->font_size_sub ?: 13;
                    $sz_alamat = $surat->font_size_alamat ?: 9;
                    $transform_text = ($surat->case_style === 'custom') ? 'none' : 'uppercase';
                    ?>
                    
                    <?php if ($surat->layout_style === 'left_logo'): ?>
                        <table style="width: 100%; border-collapse: collapse; border: 0;">
                            <tr>
                                <td style="width: 80px; vertical-align: middle; text-align: left; padding-right: 15px; border: 0;">
                                    <img src="<?php echo $logo_kop ?>" alt="Logo" style="max-width: 90px; max-height: 90px;">
                                </td>
                                <td style="vertical-align: middle; text-align: left; border: 0;">
                                    <?php if (!empty($surat->naungan)): ?>
                                        <div style="font-size: <?php echo $sz_naungan ?>px; font-weight: 550; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->naungan_2)): ?>
                                        <div style="font-size: <?php echo $sz_naungan_2 ?>px; font-weight: 550; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan_2) ?></div>
                                    <?php endif; ?>
                                    <div style="font-size: <?php echo $sz_lembaga ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->kop_nama_lembaga ?: $surat->nama_lembaga) ?></div>
                                    <?php if (!empty($surat->sub_nama)): ?>
                                        <div style="font-size: <?php echo $sz_sub ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->sub_nama) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->alamat_kop)): ?>
                                        <div style="font-size: <?php echo $sz_alamat ?>px; color: #4b5563;"><?php echo html_escape($surat->alamat_kop) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->kontak)): ?>
                                        <div style="font-size: <?php echo $sz_alamat ?>px; color: #4b5563;"><?php echo html_escape($surat->kontak) ?></div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>
                    <?php elseif ($surat->layout_style === 'left_logo_center_text'): ?>
                        <table style="width: 100%; border-collapse: collapse; border: 0;">
                            <tr>
                                <td style="width: 75px; vertical-align: middle; text-align: left; padding-right: 10px; border: 0;">
                                    <img src="<?php echo $logo_kop ?>" alt="Logo Kiri" style="max-width: 90px; max-height: 90px;">
                                </td>
                                <td style="vertical-align: middle; text-align: center; border: 0;">
                                    <?php if (!empty($surat->naungan)): ?>
                                        <div style="font-size: <?php echo $sz_naungan ?>px; font-weight: 550; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->naungan_2)): ?>
                                        <div style="font-size: <?php echo $sz_naungan_2 ?>px; font-weight: 550; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan_2) ?></div>
                                    <?php endif; ?>
                                    <div style="font-size: <?php echo $sz_lembaga ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->kop_nama_lembaga ?: $surat->nama_lembaga) ?></div>
                                    <?php if (!empty($surat->sub_nama)): ?>
                                        <div style="font-size: <?php echo $sz_sub ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->sub_nama) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->alamat_kop)): ?>
                                        <div style="font-size: <?php echo $sz_alamat ?>px; color: #4b5563;"><?php echo html_escape($surat->alamat_kop) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->kontak)): ?>
                                        <div style="font-size: <?php echo $sz_alamat ?>px; color: #4b5563;"><?php echo html_escape($surat->kontak) ?></div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>
                    <?php elseif ($surat->layout_style === 'double_logo'): ?>
                        <table style="width: 100%; border-collapse: collapse; border: 0;">
                            <tr>
                                <td style="width: 65px; vertical-align: middle; text-align: left; padding-right: 10px; border: 0;">
                                    <img src="<?php echo $logo_kop ?>" alt="Logo Kiri" style="max-width: 85px; max-height: 85px;">
                                </td>
                                <td style="vertical-align: middle; text-align: center; border: 0;">
                                    <?php if (!empty($surat->naungan)): ?>
                                        <div style="font-size: <?php echo $sz_naungan ?>px; font-weight: 550; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->naungan_2)): ?>
                                        <div style="font-size: <?php echo $sz_naungan_2 ?>px; font-weight: 550; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan_2) ?></div>
                                    <?php endif; ?>
                                    <div style="font-size: <?php echo $sz_lembaga ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->kop_nama_lembaga ?: $surat->nama_lembaga) ?></div>
                                    <?php if (!empty($surat->sub_nama)): ?>
                                        <div style="font-size: <?php echo $sz_sub ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->sub_nama) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->alamat_kop)): ?>
                                        <div style="font-size: <?php echo $sz_alamat ?>px; color: #4b5563;"><?php echo html_escape($surat->alamat_kop) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->kontak)): ?>
                                        <div style="font-size: <?php echo $sz_alamat ?>px; color: #4b5563;"><?php echo html_escape($surat->kontak) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td style="width: 65px; vertical-align: middle; text-align: right; padding-left: 10px; border: 0;">
                                    <img src="<?php echo $logo_kop_kanan ?>" alt="Logo Kanan" style="max-width: 85px; max-height: 85px;">
                                </td>
                            </tr>
                        </table>
                    <?php else: ?>
                        <!-- Center Layout -->
                        <div style="text-align: center; width: 100%;">
                            <?php if (!empty($surat->naungan)): ?>
                                <div style="font-size: <?php echo $sz_naungan ?>px; font-weight: 550; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($surat->naungan_2)): ?>
                                <div style="font-size: <?php echo $sz_naungan_2 ?>px; font-weight: 550; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan_2) ?></div>
                            <?php endif; ?>
                            <div style="font-size: <?php echo $sz_lembaga ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->kop_nama_lembaga ?: $surat->nama_lembaga) ?></div>
                            <?php if (!empty($surat->sub_nama)): ?>
                                <div style="font-size: <?php echo $sz_sub ?>px; font-weight: bold; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->sub_nama) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($surat->alamat_kop)): ?>
                                <div style="font-size: <?php echo $sz_alamat ?>px; color: #4b5563;"><?php echo html_escape($surat->alamat_kop) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($surat->kontak)): ?>
                                <div style="font-size: <?php echo $sz_alamat ?>px; color: #4b5563;"><?php echo html_escape($surat->kontak) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <table style="width: 100%; border-collapse: collapse; border: 0;">
                        <tr>
                            <td style="width: 75px; vertical-align: middle; text-align: left; padding-right: 10px; border: 0;">
                                <img src="<?php echo url('assets/images/logodc_round.png') ?>" style="max-width: 80px; max-height: 80px;">
                            </td>
                            <td style="vertical-align: middle; text-align: center; border: 0; line-height: 1.3;">
                                <div style="font-size: 14pt; font-weight: bold; text-transform: uppercase;"><?php echo html_escape($surat->nama_lembaga) ?></div>
                                <div style="font-size: 8.5pt; font-weight: normal;"><?php echo html_escape($surat->alamat_lembaga ?: 'Kabupaten Ciamis') ?></div>
                            </td>
                            <td style="width: 75px; vertical-align: middle; text-align: right; padding-left: 10px; border: 0;">
                                <img src="<?php echo url('assets/images/logodc_round.png') ?>" style="max-width: 75px; max-height: 75px;">
                            </td>
                        </tr>
                    </table>
                <?php endif; ?>
            </header>

            <?php 
            $raw_lembaga = $nama_lembaga_asal ?: ($surat->kop_nama_lembaga ?: $surat->nama_lembaga);
            $words_l = explode(' ', trim($raw_lembaga));
            $formatted_words_l = [];
            foreach ($words_l as $wl) {
                $ul = strtoupper($wl);
                if (in_array($ul, ['SMP', 'SMA', 'SMK', 'MTS', 'MA', 'SD', 'MI', 'PPMK', 'SMPMK', 'SMAMK'])) {
                    $formatted_words_l[] = $ul;
                } else {
                    $formatted_words_l[] = ucfirst(strtolower($wl));
                }
            }
            $nama_lembaga_formatted = implode(' ', $formatted_words_l);

            $ptk_first = (!empty($surat->penandatangan) && isset($surat->penandatangan[0])) ? $surat->penandatangan[0] : null;
            $jabatan_ptk = $ptk_first ? ($ptk_first->jabatan ?: 'Kepala Sekolah') : 'Kepala Sekolah';
            $jabatan_clean = trim(rtrim($jabatan_ptk, ','));
            if (empty($jabatan_clean)) {
                $jabatan_clean = 'Kepala Sekolah';
            }
            ?>

            <div style="text-align: center; margin-top: 24px; margin-bottom: 35px;">
                <h3 style="margin: 0; font-size: 14pt; font-weight: bold; text-decoration: underline; text-transform: uppercase; font-family: 'Times New Roman', serif;">SURAT KETERANGAN PINDAH/MUTASI</h3>
                <div style="font-size: 12pt; margin-top: 4px;">Nomor : <?php echo $surat->nomor_surat ?></div>
            </div>
            
            <div style="font-size: 12pt; line-height: 1.6; text-align: justify; text-indent: 36pt; margin-bottom: 16px;">
                Yang bertanda tangan dibawah ini, <?php echo html_escape($jabatan_clean) ?> <?php echo html_escape($nama_lembaga_formatted) ?> menerangkan bahwa :
            </div>

            <table style="width: 90%; margin-left: 50px; margin-bottom: 20px; font-size: 16px; line-height: 1.8; border-collapse: collapse;">
                <tr>
                    <td style="width: 190px; vertical-align: top;">Nama</td>
                    <td style="width: 15px; vertical-align: top;">:</td>
                    <td style="font-weight: bold; vertical-align: top;"><?php echo html_escape(@$surat->nama_siswa ?: '-') ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Tempat tanggal lahir</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;">
                        <?php 
                        $tgl_str = '-';
                        if (!empty($surat->tanggal_lahir)) {
                            $months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                            $t = strtotime($surat->tanggal_lahir);
                            $m = (int)date('n', $t);
                            $tgl_str = date('d', $t) . ' ' . (isset($months[$m]) ? $months[$m] : date('F', $t)) . ' ' . date('Y', $t);
                        }
                        $tempat = !empty($surat->tempat_lahir) ? $surat->tempat_lahir : '-';
                        echo html_escape($tempat . ', ' . $tgl_str);
                        ?>
                    </td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Kelas</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?php echo html_escape(@$surat->rombel ?: '-') ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">NISN</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?php echo html_escape(@$surat->nisn ?: '-') ?></td>
                </tr>
                <tr>
                    <td style="vertical-align: top;">Nama Orang Tua/Wali</td>
                    <td style="vertical-align: top;">:</td>
                    <td style="vertical-align: top;"><?php echo html_escape($nama_ortu ?: '-') ?></td>
                </tr>
            </table>

            <div style="font-size: 12pt; line-height: 1.6; text-align: justify; text-indent: 36pt; margin-bottom: 16px;">
                Menerangkan bahwa nama tersebut di atas, Pindah/Mutasi dari <strong><?php echo html_escape($nama_lembaga_formatted) ?></strong> ke <strong><?php echo html_escape($sekolah_tujuan) ?></strong> dengan alasan <?php echo html_escape($alasan_mutasi) ?>.
            </div>
            <div style="font-size: 12pt; line-height: 1.6; text-align: justify; text-indent: 36pt; margin-bottom: 35px;">
                Demikian Surat Keterangan ini kami buat dengan sebenarnya, dan diberikan kepada yang bersangkutan dipergunakan sebaik-baiknya.
            </div>

            <!-- TTD Section dengan TTD Digital Overlay Behind/Over Text & Nama Huruf Kapital Semua -->
            <?php 
            $months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            $ts = strtotime($surat->tanggal_surat);
            $ms = (int)date('n', $ts);
            $tgl_surat_str = date('d', $ts) . ' ' . (isset($months[$ms]) ? $months[$ms] : date('F', $ts)) . ' ' . date('Y', $ts);
            
            $ptk_first = (!empty($surat->penandatangan) && isset($surat->penandatangan[0])) ? $surat->penandatangan[0] : null;
            $jabatan_ptk = $ptk_first ? ($ptk_first->jabatan ?: 'Kepala Sekolah,') : 'Kepala Sekolah,';
            
            if ($ptk_first) {
                $g_depan = !empty($ptk_first->gelar_depan) ? trim($ptk_first->gelar_depan) . ' ' : '';
                $g_belakang = !empty($ptk_first->gelar_belakang) ? ', ' . trim($ptk_first->gelar_belakang) : '';
                $nama_ptk_only = mb_strtoupper(trim($ptk_first->nama_ptk), 'UTF-8');
                $nama_ptk_full = $g_depan . $nama_ptk_only . $g_belakang;
            } else {
                $g_depan = !empty($surat->kepsek_gelar_depan) ? trim($surat->kepsek_gelar_depan) . ' ' : '';
                $g_belakang = !empty($surat->kepsek_gelar_belakang) ? ', ' . trim($surat->kepsek_gelar_belakang) : '';
                $nama_ptk_only = mb_strtoupper(trim($surat->nama_kepsek ?: 'Kepala Sekolah'), 'UTF-8');
                $nama_ptk_full = $g_depan . $nama_ptk_only . $g_belakang;
            }

            $niy_ptk = $ptk_first ? ($ptk_first->niy ?: ($ptk_first->nik ?: '-')) : '-';

            $raw_kab = !empty($surat->kabupaten_lembaga) ? trim($surat->kabupaten_lembaga) : 'Ciamis';
            if (is_numeric($raw_kab)) {
                $reg_k = $this->db->get_where('reg_kabupaten', ['id_kab' => $raw_kab])->row();
                if ($reg_k && !empty($reg_k->nama)) {
                    $raw_kab = $reg_k->nama;
                }
            }
            $clean_kab = preg_replace('/^(KAB\.?|KABUPATEN|KOTA)\s+/i', '', trim($raw_kab));
            $default_kab_formatted = ucwords(strtolower($clean_kab ?: 'Ciamis'));
            ?>
            <div style="float: right; width: 280px; text-align: left; font-size: 11pt; line-height: 1.4; margin-bottom: 30px; position: relative;">
                <!-- Image TTD Digital Overlay Behind / Over Text -->
                <?php if ($surat->tipe_ttd === 'digital' && !empty($surat->file_ttd_digital) && file_exists(FCPATH . 'uploads/ttd/' . $surat->file_ttd_digital)): ?>
                    <img src="<?php echo url('uploads/ttd/' . $surat->file_ttd_digital) ?>" style="position: absolute; left: -35px; top: 15px; width: 190px; max-height: 120px; object-fit: contain; pointer-events: none; z-index: 1; opacity: 0.92;" alt="TTD Digital">
                <?php endif; ?>

                <div style="position: relative; z-index: 2;">
                    <div><?php echo html_escape($default_kab_formatted) ?>, <?php echo $tgl_surat_str ?></div>
                    <div><?php echo html_escape(rtrim($jabatan_ptk, ',')) ?>,</div>
                    
                    <div style="height: 65px;"></div>

                    <div style="font-weight: bold; text-decoration: underline;"><?php echo html_escape($nama_ptk_full) ?></div>
                    <div>NIY. <?php echo html_escape($niy_ptk) ?></div>
                </div>
            </div>

            <div style="clear: both;"></div>

            <!-- Footer Dokumen (Fixed di Paling Bawah Kertas, Tanpa Garis, Teks Abu-abu, plus Nomor Surat) -->
            <div class="qr-footer-fixed" style="position: absolute; bottom: 15mm; left: 22mm; right: 22mm; border-top: none; padding-top: 0; display: flex; align-items: center; gap: 14px;">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=140x140&data=<?php echo rawurlencode($validasi_url) ?>" style="width: 48px; height: 48px;" alt="QR Validasi">
                <div style="font-size: 7pt; color: #8f95a0ff; line-height: 1.2; font-family: Arial, sans-serif;">
                    <div><strong>Dokumen ini dikeluarkan dan diarsipkan melalui Aplikasi Miftahul Khoer Data Center.</strong></div>
                    <div>Validasi surat melalui Scan QR Code disamping.</div>
                    <div>Nomor: <?php echo html_escape($surat->nomor_surat) ?></div>
                </div>
            </div>

        <?php else: ?>
            <!-- TAMPILAN PRATINJAU SURAT OTOMATIS -->
            <header class="kop">
                <?php if (!empty($surat->nama_kop)): ?>
                    <!-- Render Kop Surat Dinamis -->
                    <?php 
                    $logo_kop = !empty($surat->kop_logo) ? url('uploads/kop_logo/' . $surat->kop_logo) : url('assets/images/user-grid/guru.png');
                    $logo_kop_kanan = !empty($surat->logo_kanan) ? url('uploads/kop_logo/' . $surat->logo_kanan) : url('assets/images/user-grid/guru.png');
                    $sz_naungan = $surat->font_size_naungan ?: 11;
                    $sz_naungan_2 = $surat->font_size_naungan_2 ?: 11;
                    $sz_lembaga = $surat->font_size_lembaga ?: 18;
                    $sz_sub = $surat->font_size_sub ?: 13;
                    $sz_alamat = $surat->font_size_alamat ?: 9;
                    $transform_text = ($surat->case_style === 'custom') ? 'none' : 'uppercase';
                    ?>
                    
                    <?php if ($surat->layout_style === 'left_logo'): ?>
                        <table style="width: 100%; border-collapse: collapse; border: 0;">
                            <tr>
                                <td style="width: 80px; vertical-align: middle; text-align: left; padding-right: 15px; border: 0;">
                                    <img src="<?php echo $logo_kop ?>" alt="Logo" style="max-width: 80px; max-height: 80px;">
                                </td>
                                <td style="vertical-align: middle; text-align: left; border: 0;">
                                    <?php if (!empty($surat->naungan)): ?>
                                        <div class="kop-title-naungan" style="font-size: <?php echo $sz_naungan ?>px; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->naungan_2)): ?>
                                        <div class="kop-title-naungan" style="font-size: <?php echo $sz_naungan_2 ?>px; margin-top: 1px; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan_2) ?></div>
                                    <?php endif; ?>
                                    <div class="kop-title-lembaga" style="font-size: <?php echo $sz_lembaga ?>px; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->nama_lembaga) ?></div>
                                    <?php if (!empty($surat->sub_nama)): ?>
                                        <div class="kop-title-sub" style="font-size: <?php echo $sz_sub ?>px; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->sub_nama) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->alamat_kop)): ?>
                                        <div class="kop-text-alamat" style="font-size: <?php echo $sz_alamat ?>px;"><?php echo html_escape($surat->alamat_kop) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->kontak)): ?>
                                        <div class="kop-text-alamat" style="font-size: <?php echo $sz_alamat ?>px; margin-top: 0;"><?php echo html_escape($surat->kontak) ?></div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>
                    <?php elseif ($surat->layout_style === 'left_logo_center_text'): ?>
                        <table style="width: 100%; border-collapse: collapse; border: 0;">
                            <tr>
                                <td style="width: 70px; vertical-align: middle; text-align: left; padding-right: 10px; border: 0;">
                                    <img src="<?php echo $logo_kop ?>" alt="Logo Kiri" style="max-width: 70px; max-height: 70px;">
                                </td>
                                <td style="vertical-align: middle; text-align: center; border: 0;">
                                    <?php if (!empty($surat->naungan)): ?>
                                        <div class="kop-title-naungan" style="font-size: <?php echo $sz_naungan ?>px; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->naungan_2)): ?>
                                        <div class="kop-title-naungan" style="font-size: <?php echo $sz_naungan_2 ?>px; margin-top: 1px; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan_2) ?></div>
                                    <?php endif; ?>
                                    <div class="kop-title-lembaga" style="font-size: <?php echo $sz_lembaga ?>px; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->nama_lembaga) ?></div>
                                    <?php if (!empty($surat->sub_nama)): ?>
                                        <div class="kop-title-sub" style="font-size: <?php echo $sz_sub ?>px; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->sub_nama) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->alamat_kop)): ?>
                                        <div class="kop-text-alamat" style="font-size: <?php echo $sz_alamat ?>px;"><?php echo html_escape($surat->alamat_kop) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->kontak)): ?>
                                        <div class="kop-text-alamat" style="font-size: <?php echo $sz_alamat ?>px; margin-top: 0;"><?php echo html_escape($surat->kontak) ?></div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </table>
                    <?php elseif ($surat->layout_style === 'double_logo'): ?>
                        <table style="width: 100%; border-collapse: collapse; border: 0;">
                            <tr>
                                <td style="width: 70px; vertical-align: middle; text-align: left; padding-right: 10px; border: 0;">
                                    <img src="<?php echo $logo_kop ?>" alt="Logo Kiri" style="max-width: 70px; max-height: 70px;">
                                </td>
                                <td style="vertical-align: middle; text-align: center; border: 0;">
                                    <?php if (!empty($surat->naungan)): ?>
                                        <div class="kop-title-naungan" style="font-size: <?php echo $sz_naungan ?>px; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->naungan_2)): ?>
                                        <div class="kop-title-naungan" style="font-size: <?php echo $sz_naungan_2 ?>px; margin-top: 1px; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan_2) ?></div>
                                    <?php endif; ?>
                                    <div class="kop-title-lembaga" style="font-size: <?php echo $sz_lembaga ?>px; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->nama_lembaga) ?></div>
                                    <?php if (!empty($surat->sub_nama)): ?>
                                        <div class="kop-title-sub" style="font-size: <?php echo $sz_sub ?>px; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->sub_nama) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->alamat_kop)): ?>
                                        <div class="kop-text-alamat" style="font-size: <?php echo $sz_alamat ?>px;"><?php echo html_escape($surat->alamat_kop) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($surat->kontak)): ?>
                                        <div class="kop-text-alamat" style="font-size: <?php echo $sz_alamat ?>px; margin-top: 0;"><?php echo html_escape($surat->kontak) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td style="width: 70px; vertical-align: middle; text-align: right; padding-left: 10px; border: 0;">
                                    <img src="<?php echo $logo_kop_kanan ?>" alt="Logo Kanan" style="max-width: 70px; max-height: 70px;">
                                </td>
                            </tr>
                        </table>
                    <?php else: ?>
                        <!-- Default: Center -->
                        <div style="text-align: center; width: 100%;">
                            <div style="margin-bottom: 8px; display: flex; justify-content: center;">
                                <img src="<?php echo $logo_kop ?>" alt="Logo" style="max-width: 80px; max-height: 80px;">
                            </div>
                            <?php if (!empty($surat->naungan)): ?>
                                <div class="kop-title-naungan" style="font-size: <?php echo $sz_naungan ?>px; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($surat->naungan_2)): ?>
                                <div class="kop-title-naungan" style="font-size: <?php echo $sz_naungan_2 ?>px; margin-top: 1px; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->naungan_2) ?></div>
                            <?php endif; ?>
                            <div class="kop-title-lembaga" style="font-size: <?php echo $sz_lembaga ?>px; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->nama_lembaga) ?></div>
                            <?php if (!empty($surat->sub_nama)): ?>
                                <div class="kop-title-sub" style="font-size: <?php echo $sz_sub ?>px; text-transform: <?php echo $transform_text ?>;"><?php echo html_escape($surat->sub_nama) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($surat->alamat_kop)): ?>
                                <div class="kop-text-alamat" style="font-size: <?php echo $sz_alamat ?>px;"><?php echo html_escape($surat->alamat_kop) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($surat->kontak)): ?>
                                <div class="kop-text-alamat" style="font-size: <?php echo $sz_alamat ?>px; margin-top: 0;"><?php echo html_escape($surat->kontak) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <!-- Fallback: Kop Lembaga Lama -->
                    <table style="width: 100%; border-collapse: collapse; border: 0;">
                        <tr>
                            <td style="width: 80px; vertical-align: middle; text-align: left; padding-right: 15px; border: 0;">
                                <?php if (!empty($surat->logo)): ?>
                                    <img src="<?php echo url('uploads/logo_lembaga/' . $surat->logo) ?>" alt="Logo" style="max-width: 80px; max-height: 80px;">
                                <?php endif; ?>
                            </td>
                            <td style="vertical-align: middle; text-align: left; border: 0;">
                                <div class="kop-title-lembaga" style="font-size: 18px;"><?php echo html_escape($surat->nama_lembaga) ?></div>
                                <?php if (!empty($surat->alamat)): ?>
                                    <div class="kop-text-alamat" style="font-size: 10px;"><?php echo html_escape($surat->alamat) ?></div>
                                <?php endif; ?>
                                <div class="kop-text-alamat" style="font-size: 10px; margin-top: 0;">
                                    <?php echo trim(($surat->telepon ? 'Telp. ' . $surat->telepon : '') . ($surat->email ? ' | Email: ' . $surat->email : '')) ?>
                                </div>
                            </td>
                        </tr>
                    </table>
                <?php endif; ?>
            </header>

            <table class="meta">
                <tr>
                    <td style="width:90px;">Nomor</td>
                    <td style="width:12px;">:</td>
                    <td><?php echo $surat->nomor_surat ?></td>
                    <td style="text-align:right;"><?php echo $surat->lokasi ?: 'Panjalu' ?>, <?php echo date('d-m-Y', strtotime($surat->tanggal_surat)) ?></td>
                </tr>
                <tr>
                    <td>Perihal</td>
                    <td>:</td>
                    <td colspan="2"><?php echo $surat->perihal ?></td>
                </tr>
                <tr>
                    <td>Kepada</td>
                    <td>:</td>
                    <td colspan="2"><?php echo $surat->tujuan_surat ?></td>
                </tr>
            </table>

            <section class="content"><?php echo html_escape($isi_render) ?></section>

            <!-- Tanda Tangan Multi-Penandatangan -->
            <div style="width: 100%; margin-top: 40px; font-size: 14px;">
                <table style="width: 100%; border: 0; border-collapse: collapse;">
                    <tr>
                        <?php 
                        $count = count($surat->penandatangan);
                        $width = $count > 0 ? (100 / $count) . '%' : '100%';
                        if (!empty($surat->penandatangan)): 
                            foreach ($surat->penandatangan as $ptk):
                        ?>
                            <td style="width: <?php echo $width ?>; text-align: center; vertical-align: top; border: 0; padding: 10px;">
                                <div><?php echo $ptk->jabatan ?: 'Kepala' ?></div>
                                <div style="height: 76px;"></div>
                                <strong><u><?php echo htmlspecialchars($ptk->nama_ptk) ?></u></strong>
                                <div>NIK/NIY: <?php echo $ptk->nik ?: ($ptk->niy ?: '-') ?></div>
                            </td>
                        <?php 
                            endforeach;
                        else:
                        ?>
                            <td style="text-align: right; border: 0; width: 280px; padding: 10px;">
                                <div><?php echo $surat->penandatangan_jabatan ?: 'Kepala' ?></div>
                                <div style="height: 76px;"></div>
                                <strong><u><?php echo $surat->penandatangan_nama ?: ($surat->nama_kepsek ?: '') ?></u></strong>
                            </td>
                        <?php endif; ?>
                    </tr>
                </table>
            </div>

            <section class="validation">
                <img src="https://api.qrserver.com/v1/create-qr-code/?size=160x160&data=<?php echo rawurlencode($validasi_url) ?>" alt="QR Validasi">
                <div>
                    <strong>Validasi Surat</strong><br>
                    Scan QR atau buka: <?php echo $validasi_url ?><br>
                    Nomor: <?php echo $surat->nomor_surat ?>
                </div>
            </section>
        <?php endif; ?>
    </main>

    <?php if ($surat->jenis_template === 'sk_beban_kerja'): ?>
        <?php
        $payload = json_decode($surat->isi_surat, true) ?: [];
        $tentang              = !empty($payload['tentang']) ? $payload['tentang'] : 'BEBAN KERJA GURU, TENAGA ADMINISTRASI DAN TUGAS TAMBAHAN PTK';
        $semester_text        = !empty($payload['semester_text']) ? $payload['semester_text'] : 'SEMESTER 1 & 2';
        $tahun_pelajaran_text = !empty($payload['tahun_pelajaran_text']) ? $payload['tahun_pelajaran_text'] : (date('Y') . '/' . (date('Y') + 1));
        $ditetapkan_di        = !empty($payload['ditetapkan_di']) ? $payload['ditetapkan_di'] : 'Panjalu';
        $nama_ttd_sk          = !empty($payload['nama_penandatangan']) ? $payload['nama_penandatangan'] : ($surat->penandatangan_nama ?: 'Dr. SITI JULAEHA, M.Pd., Gr.');
        $niy_ttd_sk           = !empty($payload['niy_penandatangan']) ? $payload['niy_penandatangan'] : '201507 1500 2 002';
        $jabatan_ttd_sk       = !empty($payload['jabatan_penandatangan']) ? $payload['jabatan_penandatangan'] : ($surat->penandatangan_jabatan ?: 'Kepala Sekolah');
        $rombels_sk           = !empty($payload['rombels']) && is_array($payload['rombels']) ? $payload['rombels'] : [];
        $lampiran1_sk         = !empty($payload['lampiran1']) && is_array($payload['lampiran1']) ? $payload['lampiran1'] : [];
        $lampiran2_sk         = !empty($payload['lampiran2']) && is_array($payload['lampiran2']) ? $payload['lampiran2'] : [];
        $lampiran3_sk         = !empty($payload['lampiran3']) && is_array($payload['lampiran3']) ? $payload['lampiran3'] : [];

        $bulan_indo_sk = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $ts_sk = strtotime($surat->tanggal_surat ?: date('Y-m-d'));
        $tgl_sk_indo = date('d', $ts_sk) . ' ' . ($bulan_indo_sk[(int)date('n', $ts_sk)] ?? date('F', $ts_sk)) . ' ' . date('Y', $ts_sk);
        $tentang_lampiran_full = $tentang . ' ' . $semester_text . ' TAHUN PELAJARAN ' . $tahun_pelajaran_text;

        // Group rombels by tingkat_angka
        $tingkat_groups = [];
        foreach ($rombels_sk as $rb) {
            $ta = (string)($rb['tingkat_angka'] ?? '');
            if (!isset($tingkat_groups[$ta])) {
                $tingkat_groups[$ta] = [];
            }
            $tingkat_groups[$ta][] = $rb;
        }
        $total_rombel_cols = max(1, count($rombels_sk));
        ?>

        <!-- =================================================================== -->
        <!-- HALAMAN 3 (LANDSCAPE): LAMPIRAN 1 - PEMBAGIAN BEBAN KERJA GURU      -->
        <!-- =================================================================== -->
        <div class="no-print-orient">
            <span style="background: #059669;">📐 LAMPIRAN 1 (PEMBAGIAN BEBAN KERJA GURU) — FORMAT LANDSCAPE (A4: 297mm × 210mm)</span>
        </div>
        <section class="paper-landscape">
            <div class="lampiran1-header" style="font-size: 10.5pt; line-height: 1.3; margin-bottom: 12px;">
                <div style="font-weight: bold;">LAMPIRAN 1 SURAT KEPUTUSAN KEPALA SEKOLAH</div>
                <table style="border-collapse: collapse; font-size: 10.5pt;">
                    <tr>
                        <td style="width: 85px; vertical-align: top;">NOMOR</td>
                        <td style="width: 12px; vertical-align: top;">:</td>
                        <td style="vertical-align: top;"><?php echo html_escape($surat->nomor_surat) ?></td>
                    </tr>
                    <tr>
                        <td style="vertical-align: top;">TENTANG</td>
                        <td style="vertical-align: top;">:</td>
                        <td style="vertical-align: top; text-transform: uppercase;"><?php echo html_escape($tentang_lampiran_full) ?></td>
                    </tr>
                </table>
            </div>

            <div class="lampiran1-title" style="text-align: center; font-weight: bold; font-size: 11.5pt; line-height: 1.3; margin-bottom: 10px;">
                <div>PEMBAGIAN BEBAN KERJA GURU</div>
                <div>TAHUN PELAJARAN <?php echo html_escape($tahun_pelajaran_text) ?></div>
            </div>

            <table class="lampiran1-table" style="width: 100%; border-collapse: collapse; border: 1px solid #000; font-size: 10pt; line-height: 1.25;">
                <thead>
                    <tr>
                        <th rowspan="3" style="border: 1px solid #000; padding: 4px 6px; text-align: center; width: 35px;">NO</th>
                        <th rowspan="3" style="border: 1px solid #000; padding: 4px 8px; text-align: center;">NAMA GURU</th>
                        <th rowspan="3" style="border: 1px solid #000; padding: 4px 8px; text-align: center;">MATA PELAJARAN</th>
                        <th colspan="<?php echo $total_rombel_cols ?>" style="border: 1px solid #000; padding: 4px 6px; text-align: center;">KELAS</th>
                        <th rowspan="3" style="border: 1px solid #000; padding: 4px 8px; text-align: center; width: 65px;">TOTAL</th>
                    </tr>
                    <tr>
                        <?php if (!empty($tingkat_groups)): ?>
                            <?php foreach ($tingkat_groups as $ta_label => $rb_items): ?>
                                <th colspan="<?php echo count($rb_items) ?>" style="border: 1px solid #000; padding: 3px 4px; text-align: center;"><?php echo html_escape($ta_label) ?></th>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <th style="border: 1px solid #000; padding: 3px 4px; text-align: center;">-</th>
                        <?php endif; ?>
                    </tr>
                    <tr>
                        <?php if (!empty($rombels_sk)): ?>
                            <?php foreach ($rombels_sk as $rb): ?>
                                <th style="border: 1px solid #000; padding: 3px 4px; text-align: center; min-width: 32px;">
                                    <?php echo html_escape(!empty($rb['label']) ? $rb['label'] : ($rb['kode_huruf'] ?? $rb['nama_rombel'])) ?>
                                </th>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <th style="border: 1px solid #000; padding: 3px 4px; text-align: center;">-</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $t_no = 0;
                    $prev_teacher = '';
                    foreach ($lampiran1_sk as $row):
                        $curr_teacher = trim((string)($row['nama_guru'] ?? ''));
                        $is_same_teacher = ($curr_teacher !== '' && mb_strtolower($curr_teacher, 'UTF-8') === mb_strtolower($prev_teacher, 'UTF-8'));
                        if (!$is_same_teacher) {
                            $t_no++;
                            $prev_teacher = $curr_teacher;
                        }
                        $sum_jam = 0;
                        foreach ($rombels_sk as $rb) {
                            $rk = $rb['key'] ?? '';
                            $jv = isset($row['jam'][$rk]) ? (int)$row['jam'][$rk] : 0;
                            if ($jv > 0) $sum_jam += $jv;
                        }
                        $tot_disp = ($sum_jam > 0) ? $sum_jam : ($row['total_manual'] ?? '');
                    ?>
                        <tr>
                            <td style="border: 1px solid #000; padding: 3px 6px; text-align: center;"><?php echo $is_same_teacher ? '' : $t_no ?></td>
                            <td style="border: 1px solid #000; padding: 3px 8px;"><?php echo $is_same_teacher ? '' : html_escape($curr_teacher) ?></td>
                            <td style="border: 1px solid #000; padding: 3px 8px;"><?php echo html_escape($row['mapel'] ?? '') ?></td>
                            <?php if (!empty($rombels_sk)): ?>
                                <?php foreach ($rombels_sk as $rb):
                                    $rk = $rb['key'] ?? '';
                                    $jv = (isset($row['jam'][$rk]) && $row['jam'][$rk] !== '' && (int)$row['jam'][$rk] > 0) ? (int)$row['jam'][$rk] : '';
                                ?>
                                    <td style="border: 1px solid #000; padding: 3px 4px; text-align: center;"><?php echo html_escape($jv) ?></td>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <td style="border: 1px solid #000; padding: 3px 4px; text-align: center;"></td>
                            <?php endif; ?>
                            <td style="border: 1px solid #000; padding: 3px 6px; text-align: center;"><?php echo html_escape($tot_disp) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="lampiran-ttd" style="display: flex; justify-content: flex-end; margin-top: 18px; page-break-inside: avoid;">
                <div style="width: 260px; font-size: 10.5pt; line-height: 1.35;">
                    <div><?php echo html_escape($ditetapkan_di) ?>, <?php echo html_escape($tgl_sk_indo) ?></div>
                    <div><?php echo html_escape(rtrim($jabatan_ttd_sk, ',')) ?>,</div>
                    <div class="ttd-space" style="height: 55px;"></div>
                    <div style="font-weight: bold; text-decoration: underline;"><?php echo html_escape($nama_ttd_sk) ?></div>
                    <div>NIY. <?php echo html_escape($niy_ttd_sk) ?></div>
                </div>
            </div>
        </section>

        <!-- =================================================================== -->
        <!-- HALAMAN 4 (LANDSCAPE): LAMPIRAN 2 - TUGAS TENAGA ADMINISTRASI (TAS) -->
        <!-- =================================================================== -->
        <div class="no-print-orient">
            <span style="background: #059669;">📐 LAMPIRAN 2 (TENAGA ADMINISTRASI SEKOLAH / TAS) — FORMAT LANDSCAPE (A4: 297mm × 210mm)</span>
        </div>
        <section class="paper-landscape">
            <div style="font-size: 10.5pt; line-height: 1.3; margin-bottom: 14px;">
                <div style="font-weight: bold;">LAMPIRAN 2 SURAT KEPUTUSAN KEPALA SEKOLAH</div>
                <table style="border-collapse: collapse; font-size: 10.5pt;">
                    <tr>
                        <td style="width: 85px; vertical-align: top;">NOMOR</td>
                        <td style="width: 12px; vertical-align: top;">:</td>
                        <td style="vertical-align: top;"><?php echo html_escape($surat->nomor_surat) ?></td>
                    </tr>
                    <tr>
                        <td style="vertical-align: top;">TENTANG</td>
                        <td style="vertical-align: top;">:</td>
                        <td style="vertical-align: top; text-transform: uppercase;"><?php echo html_escape($tentang_lampiran_full) ?></td>
                    </tr>
                </table>
            </div>

            <div style="text-align: center; font-weight: bold; font-size: 11.5pt; line-height: 1.3; margin-bottom: 12px;">
                <div>PEMBAGIAN TUGAS TENAGA ADMINISTRASI SEKOLAH</div>
                <div>TAHUN PELAJARAN <?php echo html_escape($tahun_pelajaran_text) ?></div>
            </div>

            <table style="width: 100%; border-collapse: collapse; border: 1px solid #000; font-size: 10.5pt; line-height: 1.35;">
                <thead>
                    <tr>
                        <th style="border: 1px solid #000; padding: 5px 8px; text-align: center; width: 42px;">NO</th>
                        <th style="border: 1px solid #000; padding: 5px 10px; text-align: center;">NAMA GURU</th>
                        <th style="border: 1px solid #000; padding: 5px 10px; text-align: center;">JABATAN</th>
                        <th style="border: 1px solid #000; padding: 5px 10px; text-align: center;">KETERANGAN</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lampiran2_sk as $idx => $row): ?>
                        <tr>
                            <td style="border: 1px solid #000; padding: 4px 8px; text-align: center;"><?php echo ($idx + 1) ?></td>
                            <td style="border: 1px solid #000; padding: 4px 10px;"><?php echo html_escape($row['nama_guru'] ?? '') ?></td>
                            <td style="border: 1px solid #000; padding: 4px 10px;"><?php echo html_escape($row['jabatan'] ?? '') ?></td>
                            <td style="border: 1px solid #000; padding: 4px 10px;"><?php echo html_escape($row['keterangan'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="lampiran-ttd" style="display: flex; justify-content: flex-end; margin-top: 24px; page-break-inside: avoid;">
                <div style="width: 260px; font-size: 10.5pt; line-height: 1.35;">
                    <div><?php echo html_escape($ditetapkan_di) ?>, <?php echo html_escape($tgl_sk_indo) ?></div>
                    <div><?php echo html_escape(rtrim($jabatan_ttd_sk, ',')) ?>,</div>
                    <div class="ttd-space" style="height: 55px;"></div>
                    <div style="font-weight: bold; text-decoration: underline;"><?php echo html_escape($nama_ttd_sk) ?></div>
                    <div>NIY. <?php echo html_escape($niy_ttd_sk) ?></div>
                </div>
            </div>
        </section>

        <!-- =================================================================== -->
        <!-- HALAMAN 5 (LANDSCAPE): LAMPIRAN 3 - TUGAS TAMBAHAN PTK              -->
        <!-- =================================================================== -->
        <div class="no-print-orient">
            <span style="background: #059669;">📐 LAMPIRAN 3 (TUGAS TAMBAHAN PTK) — FORMAT LANDSCAPE (A4: 297mm × 210mm)</span>
        </div>
        <section class="paper-landscape">
            <div style="font-size: 10.5pt; line-height: 1.3; margin-bottom: 14px;">
                <div style="font-weight: bold;">LAMPIRAN 3 SURAT KEPUTUSAN KEPALA SEKOLAH</div>
                <table style="border-collapse: collapse; font-size: 10.5pt;">
                    <tr>
                        <td style="width: 85px; vertical-align: top;">NOMOR</td>
                        <td style="width: 12px; vertical-align: top;">:</td>
                        <td style="vertical-align: top;"><?php echo html_escape($surat->nomor_surat) ?></td>
                    </tr>
                    <tr>
                        <td style="vertical-align: top;">TENTANG</td>
                        <td style="vertical-align: top;">:</td>
                        <td style="vertical-align: top; text-transform: uppercase;"><?php echo html_escape($tentang_lampiran_full) ?></td>
                    </tr>
                </table>
            </div>

            <div style="text-align: center; font-weight: bold; font-size: 11.5pt; line-height: 1.3; margin-bottom: 12px;">
                <div>PEMBAGIAN TUGAS TAMBAHAN PTK</div>
                <div>TAHUN PELAJARAN <?php echo html_escape($tahun_pelajaran_text) ?></div>
            </div>

            <table style="width: 100%; border-collapse: collapse; border: 1px solid #000; font-size: 10.5pt; line-height: 1.35;">
                <thead>
                    <tr>
                        <th style="border: 1px solid #000; padding: 5px 8px; text-align: center; width: 42px;">NO</th>
                        <th style="border: 1px solid #000; padding: 5px 10px; text-align: center;">NAMA GURU</th>
                        <th style="border: 1px solid #000; padding: 5px 10px; text-align: center;">JABATAN</th>
                        <th style="border: 1px solid #000; padding: 5px 10px; text-align: center;">KETERANGAN</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lampiran3_sk as $idx => $row): ?>
                        <tr>
                            <td style="border: 1px solid #000; padding: 4px 8px; text-align: center;"><?php echo ($idx + 1) ?></td>
                            <td style="border: 1px solid #000; padding: 4px 10px;"><?php echo html_escape($row['nama_guru'] ?? '') ?></td>
                            <td style="border: 1px solid #000; padding: 4px 10px;"><?php echo html_escape($row['jabatan'] ?? '') ?></td>
                            <td style="border: 1px solid #000; padding: 4px 10px;"><?php echo html_escape($row['keterangan'] ?? '') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="lampiran-ttd" style="display: flex; justify-content: flex-end; margin-top: 24px; page-break-inside: avoid;">
                <div style="width: 260px; font-size: 10.5pt; line-height: 1.35;">
                    <div><?php echo html_escape($ditetapkan_di) ?>, <?php echo html_escape($tgl_sk_indo) ?></div>
                    <div><?php echo html_escape(rtrim($jabatan_ttd_sk, ',')) ?>,</div>
                    <div class="ttd-space" style="height: 55px;"></div>
                    <div style="font-weight: bold; text-decoration: underline;"><?php echo html_escape($nama_ttd_sk) ?></div>
                    <div>NIY. <?php echo html_escape($niy_ttd_sk) ?></div>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- Modal Konfirmasi Hapus Surat -->
    <div id="previewDeleteModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.55); z-index: 9999; align-items: center; justify-content: center; font-family: Arial, sans-serif;">
        <div style="background: #fff; border-radius: 16px; max-width: 420px; width: 90%; padding: 24px; text-align: center; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04);">
            <div style="width: 56px; height: 56px; background: #fee2e2; color: #dc2626; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-size: 26px; font-weight: bold; margin-bottom: 16px;">
                !
            </div>
            <h3 style="margin: 0 0 8px 0; font-size: 18px; color: #111827; font-weight: bold;">Konfirmasi Hapus Surat</h3>
            <p style="margin: 0 0 20px 0; font-size: 14px; color: #4b5563; line-height: 1.5;">
                Apakah Anda yakin ingin menghapus <strong>Surat Keluar Nomor: <?php echo html_escape($surat->nomor_surat) ?></strong>?<br>
                <span style="color: #dc2626; font-weight: 600;">Tindakan ini tidak dapat dibatalkan.</span>
            </p>
            <div style="display: flex; gap: 10px; justify-content: center;">
                <button type="button" onclick="hideDeleteModal()" style="padding: 9px 18px; border: 1px solid #d1d5db; background: #fff; color: #374151; border-radius: 8px; font-weight: 600; cursor: pointer; font-size: 14px;">Batal</button>
                <a href="<?php echo url('surat/keluar_hapus/' . $surat->id_surat_keluar) ?>" style="padding: 9px 18px; background: #dc2626; border: 1px solid #dc2626; color: #fff; border-radius: 8px; font-weight: 600; text-decoration: none; font-size: 14px;">Ya, Hapus Sekarang</a>
            </div>
        </div>
    </div>
    <!-- Modal Pengaturan Margin Cetak -->
    <div id="previewMarginModal" class="modal" onclick="if(event.target===this)cancelMarginModal()" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.55); z-index: 9999; align-items: center; justify-content: center; font-family: Arial, sans-serif;">
        <div style="background: #fff; border-radius: 12px; max-width: 480px; width: 92%; padding: 22px 24px; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.15); box-sizing: border-box; max-height: 90vh; overflow-y: auto;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; border-bottom: 1px solid #e5e7eb; padding-bottom: 10px;">
                <h3 style="margin: 0; font-size: 16px; font-weight: bold; color: #111827; display: flex; align-items: center; gap: 8px;">
                    <span>⚙️ Atur Margin Cetak &amp; Pratinjau</span>
                </h3>
                <button type="button" onclick="cancelMarginModal()" style="border: none; background: transparent; font-size: 22px; line-height: 1; color: #6b7280; cursor: pointer; padding: 4px;">&times;</button>
            </div>

            <!-- Preset Buttons -->
            <div style="margin-bottom: 14px;">
                <label style="display: block; font-size: 11px; font-weight: bold; color: #4b5563; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.5px;">Pilihan Cepat (Preset)</label>
                <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                    <button type="button" onclick="applyPreset('default')" style="padding: 5px 10px; font-size: 12px; border: 1px solid #d1d5db; background: #f9fafb; border-radius: 6px; cursor: pointer; color: #374151;">Default</button>
                    <button type="button" onclick="applyPreset('standar')" style="padding: 5px 10px; font-size: 12px; border: 1px solid #d1d5db; background: #f9fafb; border-radius: 6px; cursor: pointer; color: #374151;">Standar Dinas (20/20/20/25)</button>
                    <button type="button" onclick="applyPreset('sempit')" style="padding: 5px 10px; font-size: 12px; border: 1px solid #d1d5db; background: #f9fafb; border-radius: 6px; cursor: pointer; color: #374151;">Sempit (10/12/10/12)</button>
                    <button type="button" onclick="applyPreset('lebar')" style="padding: 5px 10px; font-size: 12px; border: 1px solid #d1d5db; background: #f9fafb; border-radius: 6px; cursor: pointer; color: #374151;">Lebar (25/25/25/30)</button>
                </div>
            </div>

            <!-- Portrait Margin Inputs -->
            <div style="margin-bottom: 14px; background: #f8fafc; padding: 12px; border-radius: 8px; border: 1px solid #e2e8f0;">
                <div style="font-size: 13px; font-weight: bold; color: #1e293b; margin-bottom: 8px;">
                    📄 Margin Portrait (Surat / SK)
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                    <div>
                        <label style="display: block; font-size: 11px; color: #64748b; margin-bottom: 2px;">Atas (mm)</label>
                        <input type="number" id="inp_port_top" min="0" max="60" style="width: 100%; padding: 6px 8px; font-size: 13px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box;" oninput="onMarginInputChange()">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; color: #64748b; margin-bottom: 2px;">Kanan (mm)</label>
                        <input type="number" id="inp_port_right" min="0" max="60" style="width: 100%; padding: 6px 8px; font-size: 13px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box;" oninput="onMarginInputChange()">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; color: #64748b; margin-bottom: 2px;">Bawah (mm)</label>
                        <input type="number" id="inp_port_bottom" min="0" max="60" style="width: 100%; padding: 6px 8px; font-size: 13px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box;" oninput="onMarginInputChange()">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; color: #64748b; margin-bottom: 2px;">Kiri (mm)</label>
                        <input type="number" id="inp_port_left" min="0" max="60" style="width: 100%; padding: 6px 8px; font-size: 13px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box;" oninput="onMarginInputChange()">
                    </div>
                </div>
            </div>

            <?php if ($surat->jenis_template === 'sk_pembagian_tugas_kbm'): ?>
            <!-- Landscape Margin Inputs -->
            <div style="margin-bottom: 14px; background: #f8fafc; padding: 12px; border-radius: 8px; border: 1px solid #e2e8f0;">
                <div style="font-size: 13px; font-weight: bold; color: #1e293b; margin-bottom: 8px;">
                    📐 Margin Landscape (Lampiran)
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                    <div>
                        <label style="display: block; font-size: 11px; color: #64748b; margin-bottom: 2px;">Atas (mm)</label>
                        <input type="number" id="inp_land_top" min="0" max="60" style="width: 100%; padding: 6px 8px; font-size: 13px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box;" oninput="onMarginInputChange()">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; color: #64748b; margin-bottom: 2px;">Kanan (mm)</label>
                        <input type="number" id="inp_land_right" min="0" max="60" style="width: 100%; padding: 6px 8px; font-size: 13px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box;" oninput="onMarginInputChange()">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; color: #64748b; margin-bottom: 2px;">Bawah (mm)</label>
                        <input type="number" id="inp_land_bottom" min="0" max="60" style="width: 100%; padding: 6px 8px; font-size: 13px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box;" oninput="onMarginInputChange()">
                    </div>
                    <div>
                        <label style="display: block; font-size: 11px; color: #64748b; margin-bottom: 2px;">Kiri (mm)</label>
                        <input type="number" id="inp_land_left" min="0" max="60" style="width: 100%; padding: 6px 8px; font-size: 13px; border: 1px solid #cbd5e1; border-radius: 6px; box-sizing: border-box;" oninput="onMarginInputChange()">
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-top: 18px;">
                <button type="button" onclick="resetMarginToDefault()" style="padding: 7px 12px; border: 1px solid #d1d5db; background: #fff; color: #6b7280; border-radius: 6px; font-size: 13px; cursor: pointer;">Reset Default</button>
                <div style="display: flex; gap: 8px;">
                    <button type="button" onclick="cancelMarginModal()" style="padding: 7px 14px; border: 1px solid #d1d5db; background: #fff; color: #374151; border-radius: 6px; font-size: 13px; font-weight: 500; cursor: pointer;">Batal</button>
                    <button type="button" onclick="saveMarginSettings()" style="padding: 7px 16px; border: none; background: #2563eb; color: #fff; border-radius: 6px; font-size: 13px; font-weight: 600; cursor: pointer;">Terapkan &amp; Simpan</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showDeleteModal() {
            document.getElementById('previewDeleteModal').style.display = 'flex';
        }
        function hideDeleteModal() {
            document.getElementById('previewDeleteModal').style.display = 'none';
        }

        // ===== PENGATURAN MARGIN SURAT =====
        var DEFAULT_MARGINS = {
            portTop: 12,
            portRight: 20,
            portBottom: 12,
            portLeft: 20,
            landTop: 8,
            landRight: 12,
            landBottom: 8,
            landLeft: 12
        };

        var PRESETS = {
            'default': { portTop: 12, portRight: 20, portBottom: 12, portLeft: 20, landTop: 8, landRight: 12, landBottom: 8, landLeft: 12 },
            'standar': { portTop: 20, portRight: 20, portBottom: 20, portLeft: 25, landTop: 15, landRight: 15, landBottom: 15, landLeft: 20 },
            'sempit':  { portTop: 10, portRight: 12, portBottom: 10, portLeft: 12, landTop: 6, landRight: 8, landBottom: 6, landLeft: 8 },
            'lebar':   { portTop: 25, portRight: 25, portBottom: 25, portLeft: 30, landTop: 18, landRight: 18, landBottom: 18, landLeft: 22 }
        };

        var currentSavedMargins = null;

        function getActiveMargins() {
            if (currentSavedMargins) return Object.assign({}, currentSavedMargins);
            try {
                var raw = localStorage.getItem('mkdc_surat_margin');
                if (raw) {
                    var parsed = JSON.parse(raw);
                    return Object.assign({}, DEFAULT_MARGINS, parsed);
                }
            } catch (e) {}
            return Object.assign({}, DEFAULT_MARGINS);
        }

        function applyMarginToDOM(m) {
            var styleEl = document.getElementById('customMarginStyle');
            if (!styleEl) {
                styleEl = document.createElement('style');
                styleEl.id = 'customMarginStyle';
                document.head.appendChild(styleEl);
            }

            var css = '' +
                '.paper {\n' +
                '    padding-top: ' + m.portTop + 'mm !important;\n' +
                '    padding-right: ' + m.portRight + 'mm !important;\n' +
                '    padding-bottom: ' + m.portBottom + 'mm !important;\n' +
                '    padding-left: ' + m.portLeft + 'mm !important;\n' +
                '}\n' +
                '.paper-landscape {\n' +
                '    padding-top: ' + m.landTop + 'mm !important;\n' +
                '    padding-right: ' + m.landRight + 'mm !important;\n' +
                '    padding-bottom: ' + m.landBottom + 'mm !important;\n' +
                '    padding-left: ' + m.landLeft + 'mm !important;\n' +
                '}\n' +
                '.qr-footer-fixed {\n' +
                '    left: ' + m.portLeft + 'mm !important;\n' +
                '    right: ' + m.portRight + 'mm !important;\n' +
                '    bottom: ' + Math.max(8, m.portBottom) + 'mm !important;\n' +
                '}\n' +
                '@media print {\n' +
                '    .paper, .paper-landscape {\n' +
                '        padding: 0 !important;\n' +
                '        margin: 0 !important;\n' +
                '    }\n' +
                '    @page {\n' +
                '        size: A4 portrait;\n' +
                '        margin: ' + m.portTop + 'mm ' + m.portRight + 'mm ' + m.portBottom + 'mm ' + m.portLeft + 'mm !important;\n' +
                '    }\n' +
                '    @page page-portrait {\n' +
                '        size: A4 portrait;\n' +
                '        margin: ' + m.portTop + 'mm ' + m.portRight + 'mm ' + m.portBottom + 'mm ' + m.portLeft + 'mm !important;\n' +
                '    }\n' +
                '    @page page-landscape {\n' +
                '        size: A4 landscape;\n' +
                '        margin: ' + m.landTop + 'mm ' + m.landRight + 'mm ' + m.landBottom + 'mm ' + m.landLeft + 'mm !important;\n' +
                '    }\n' +
                '    .qr-footer-fixed {\n' +
                '        position: fixed !important;\n' +
                '        bottom: 0 !important;\n' +
                '        left: 0 !important;\n' +
                '        right: 0 !important;\n' +
                '        width: 100% !important;\n' +
                '        margin: 0 !important;\n' +
                '    }\n' +
                '}\n';

            styleEl.innerHTML = css;
        }

        function syncInputsFromMargins(m) {
            var elPortTop = document.getElementById('inp_port_top');
            var elPortRight = document.getElementById('inp_port_right');
            var elPortBottom = document.getElementById('inp_port_bottom');
            var elPortLeft = document.getElementById('inp_port_left');
            var elLandTop = document.getElementById('inp_land_top');
            var elLandRight = document.getElementById('inp_land_right');
            var elLandBottom = document.getElementById('inp_land_bottom');
            var elLandLeft = document.getElementById('inp_land_left');

            if (elPortTop) elPortTop.value = m.portTop;
            if (elPortRight) elPortRight.value = m.portRight;
            if (elPortBottom) elPortBottom.value = m.portBottom;
            if (elPortLeft) elPortLeft.value = m.portLeft;
            if (elLandTop) elLandTop.value = m.landTop;
            if (elLandRight) elLandRight.value = m.landRight;
            if (elLandBottom) elLandBottom.value = m.landBottom;
            if (elLandLeft) elLandLeft.value = m.landLeft;
        }

        function readInputsToMargins() {
            var m = getActiveMargins();
            var getVal = function(id, fallback) {
                var el = document.getElementById(id);
                if (!el) return fallback;
                var v = parseFloat(el.value);
                return isNaN(v) ? fallback : v;
            };

            m.portTop = getVal('inp_port_top', m.portTop);
            m.portRight = getVal('inp_port_right', m.portRight);
            m.portBottom = getVal('inp_port_bottom', m.portBottom);
            m.portLeft = getVal('inp_port_left', m.portLeft);
            m.landTop = getVal('inp_land_top', m.landTop);
            m.landRight = getVal('inp_land_right', m.landRight);
            m.landBottom = getVal('inp_land_bottom', m.landBottom);
            m.landLeft = getVal('inp_land_left', m.landLeft);
            return m;
        }

        function onMarginInputChange() {
            var liveMargins = readInputsToMargins();
            applyMarginToDOM(liveMargins);
        }

        function applyPreset(key) {
            if (!PRESETS[key]) return;
            var p = PRESETS[key];
            syncInputsFromMargins(p);
            applyMarginToDOM(p);
        }

        function showMarginModal() {
            currentSavedMargins = getActiveMargins();
            syncInputsFromMargins(currentSavedMargins);
            document.getElementById('previewMarginModal').style.display = 'flex';
        }

        function closeMarginModal() {
            document.getElementById('previewMarginModal').style.display = 'none';
        }

        function cancelMarginModal() {
            if (currentSavedMargins) {
                applyMarginToDOM(currentSavedMargins);
            }
            closeMarginModal();
        }

        function resetMarginToDefault() {
            syncInputsFromMargins(DEFAULT_MARGINS);
            applyMarginToDOM(DEFAULT_MARGINS);
            currentSavedMargins = Object.assign({}, DEFAULT_MARGINS);
            try {
                localStorage.removeItem('mkdc_surat_margin');
            } catch (e) {}
            closeMarginModal();
        }

        function saveMarginSettings() {
            var m = readInputsToMargins();
            currentSavedMargins = m;
            try {
                localStorage.setItem('mkdc_surat_margin', JSON.stringify(m));
            } catch (e) {}
            applyMarginToDOM(m);
            closeMarginModal();
        }

        // Inisialisasi margin saat halaman dimuat
        currentSavedMargins = getActiveMargins();
        applyMarginToDOM(currentSavedMargins);

        function printSkMode(mode) {
            var styleEl = document.getElementById('dynamicPrintStyle');
            var m = getActiveMargins();
            document.body.classList.remove('print-only-portrait', 'print-only-landscape');
            if (mode === 'portrait') {
                document.body.classList.add('print-only-portrait');
                if (styleEl) {
                    styleEl.innerHTML = '@media print { @page { size: A4 portrait !important; margin: ' + m.portTop + 'mm ' + m.portRight + 'mm ' + m.portBottom + 'mm ' + m.portLeft + 'mm !important; } }';
                }
            } else if (mode === 'landscape') {
                document.body.classList.add('print-only-landscape');
                if (styleEl) {
                    styleEl.innerHTML = '@media print { @page { size: A4 landscape !important; margin: ' + m.landTop + 'mm ' + m.landRight + 'mm ' + m.landBottom + 'mm ' + m.landLeft + 'mm !important; } .paper-landscape { page: auto !important; } }';
                }
            } else {
                if (styleEl) {
                    styleEl.innerHTML = '';
                }
            }
            window.print();
            setTimeout(function() {
                document.body.classList.remove('print-only-portrait', 'print-only-landscape');
                if (styleEl) {
                    styleEl.innerHTML = '';
                }
            }, 600);
        }
    </script>
</body>
</html>
