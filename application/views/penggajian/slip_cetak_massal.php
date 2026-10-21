<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Semua Slip Gaji - <?php echo html_escape($periode->nama_periode); ?></title>
    <link rel="stylesheet" href="<?php echo base_url('assets/css/lib/bootstrap.min.css'); ?>">
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>
    <style>
        body {
            background-color: #f4f6f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #333;
            margin: 0;
            padding: 15px;
        }
        .slip-container {
            max-width: 780px;
            margin: 0 auto 25px auto;
            background: #fff;
            padding: 22px 28px;
            border-radius: 6px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.06);
            border: 1px solid #e2e8f0;
        }
        .kop-surat {
            border-bottom: 2px solid #1e293b;
            padding-bottom: 5px;
            margin-bottom: 10px;
            text-align: center;
        }
        .kop-logo {
            max-height: 68px;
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
            font-weight: bold;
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
            line-height: 1.2;
            color: #475569;
            margin: 2px 0 0 0;
            padding: 0;
        }
        .slip-title {
            text-align: center;
            margin-bottom: 10px;
        }
        .slip-title h4 {
            margin: 0;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            font-size: 15px;
            text-decoration: underline;
            line-height: 1.2;
        }
        .slip-title span {
            font-size: 11.5px;
            color: #475569;
            line-height: 1.2;
            display: inline-block;
            margin-top: 2px;
        }
        .table-info td {
            padding: 3px 6px;
            font-size: 11.5px;
            line-height: 1.3;
            border: none;
        }
        .table-rincian {
            width: 100%;
            margin-bottom: 10px;
            border-collapse: collapse;
        }
        .table-rincian th {
            background-color: #f1f5f9;
            font-size: 11.5px;
            font-weight: bold;
            text-transform: uppercase;
            border: 1px solid #cbd5e1;
            padding: 6px 10px;
            line-height: 1.25;
        }
        .table-rincian td {
            font-size: 12px;
            border: 1px solid #cbd5e1;
            padding: 5.5px 10px;
            line-height: 1.3;
        }
        .terbilang-box {
            background-color: #f8fafc;
            border: 1px dashed #94a3b8;
            padding: 6px 10px;
            border-radius: 4px;
            font-size: 11px;
            line-height: 1.3;
            margin-bottom: 10px;
        }
        .ttd-box {
            margin-top: 10px;
        }
        .ttd-box td {
            font-size: 11.5px;
            line-height: 1.3;
        }
        .ttd-space {
            height: 42px;
        }
        .btn-action-bar {
            max-width: 780px;
            margin: 0 auto 12px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        @media print {
            body {
                background: #fff;
                padding: 0;
                margin: 0;
            }
            .btn-action-bar {
                display: none !important;
            }
            .slip-container {
                box-shadow: none;
                border: none;
                padding: 0;
                width: 100%;
                max-width: 100%;
                margin: 0;
            }
            .page-break {
                page-break-after: always;
                break-after: page;
            }
        }
    </style>
</head>
<body>

    <div class="btn-action-bar">
        <button onclick="window.history.back()" class="btn btn-secondary btn-sm d-flex align-items-center gap-1">
            <iconify-icon icon="solar:arrow-left-bold"></iconify-icon> Kembali
        </button>
        <button onclick="window.print()" class="btn btn-primary btn-sm d-flex align-items-center gap-1">
            <iconify-icon icon="solar:printer-bold"></iconify-icon> Cetak Semua (<?php echo count($slips); ?> Slip Gaji)
        </button>
    </div>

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

    $sz_naungan   = !empty($kop->font_size_naungan) ? $kop->font_size_naungan . 'px' : '15px';
    $sz_naungan_2 = !empty($kop->font_size_naungan_2) ? $kop->font_size_naungan_2 . 'px' : '13px';
    $sz_lembaga   = !empty($kop->font_size_lembaga) ? $kop->font_size_lembaga . 'px' : '22px';
    $sz_sub       = !empty($kop->font_size_sub) ? $kop->font_size_sub . 'px' : '11px';
    $sz_alamat    = !empty($kop->font_size_alamat) ? $kop->font_size_alamat . 'px' : '10px';
    $case_trans   = (!empty($kop->case_style) && $kop->case_style === 'custom') ? 'none' : 'uppercase';

    // Filter slip hanya yang memiliki gaji bersih > 0 untuk menghemat kertas dan file
    $slips = array_values(array_filter($slips, function($s) {
        return (float)($s->gaji_bersih ?? 0) > 0;
    }));
    ?>

    <?php if (empty($slips)): ?>
        <div class="slip-container text-center py-5">
            <h5 class="text-muted">Tidak ada data slip gaji yang dapat dicetak (seluruh pegawai memiliki gaji Rp 0).</h5>
        </div>
    <?php endif; ?>

    <?php foreach ($slips as $idx => $slip): ?>
        <div class="slip-container <?php echo ($idx < count($slips) - 1) ? 'page-break' : ''; ?>">
            <!-- KOP SURAT YAYASAN RESMI -->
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

            <!-- JUDUL SLIP -->
            <div class="slip-title">
                <h4>SLIP GAJI GURU & PEGAWAI</h4>
                <span>Nomor: <?php echo html_escape($slip->nomor_slip); ?> | Periode: <?php echo html_escape($periode->nama_periode); ?></span>
            </div>

            <!-- IDENTITAS PENERIMA -->
            <table class="table-info w-100 mb-2">
                <tr>
                    <td width="18%"><strong>Nama Lengkap</strong></td>
                    <td width="2%">:</td>
                    <td width="40%"><strong><?php echo html_escape($slip->nama_ptk . ($slip->gelar_belakang ? ', ' . $slip->gelar_belakang : '')); ?></strong></td>
                    <td width="18%"><strong>Penugasan / Jabatan</strong></td>
                    <td width="2%">:</td>
                    <td width="20%"><?php echo html_escape($slip->penugasan); ?></td>
                </tr>
                <tr>
                    <td><strong>NIY / NUPTK</strong></td>
                    <td>:</td>
                    <td><?php echo html_escape($slip->niy ?: ($slip->nuptk ?: '-')); ?></td>
                    <td><strong>Status Pegawai</strong></td>
                    <td>:</td>
                    <td><?php echo html_escape($slip->status_pegawai); ?></td>
                </tr>
            </table>

            <!-- RINCIAN PENERIMAAN -->
            <table class="table-rincian">
                <thead>
                    <tr>
                        <th width="35" class="text-center">No</th>
                        <th>Komponen Penerimaan</th>
                        <th width="100" class="text-center">Volume</th>
                        <th width="120" class="text-end">Tarif Satuan</th>
                        <th width="130" class="text-end">Jumlah (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $no = 1; ?>

                    <!-- Gaji Pokok Bulanan (khusus untuk TAS atau guru tetap) -->
                    <?php if ((float)$slip->gaji_pokok > 0): ?>
                        <tr>
                            <td class="text-center"><?php echo $no++; ?></td>
                            <td><strong>Gaji Pokok Bulanan</strong></td>
                            <td class="text-center">1 Bulan</td>
                            <td class="text-end">Rp <?php echo number_format((float)$slip->gaji_pokok, 0, ',', '.'); ?></td>
                            <td class="text-end fw-semibold">Rp <?php echo number_format((float)$slip->gaji_pokok, 0, ',', '.'); ?></td>
                        </tr>
                    <?php endif; ?>

                    <!-- 1 - 6. Komponen Honor KBM Per Lembaga (SMP / SMA / Ponpes) -->
                    <?php if (!empty($slip->kbm_components)): ?>
                        <?php foreach ($slip->kbm_components as $kbm_comp): ?>
                            <?php if ((float)$kbm_comp['honor'] > 0): ?>
                                <tr>
                                    <td class="text-center"><?php echo $no++; ?></td>
                                    <td><strong><?php echo html_escape($kbm_comp['label']); ?></strong></td>
                                    <td class="text-center"><?php echo html_escape($kbm_comp['volume']); ?></td>
                                    <td class="text-end">Rp <?php echo number_format((float)$kbm_comp['rate'], 0, ',', '.'); ?></td>
                                    <td class="text-end fw-semibold">Rp <?php echo number_format((float)$kbm_comp['honor'], 0, ',', '.'); ?></td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <!-- Fallback jika kbm_components tidak terisi -->
                        <?php if ((int)$slip->total_jam_hadir > 0 && (float)$slip->honor_jam_hadir > 0): ?>
                            <?php $rate_jam_hadir = (float)$slip->honor_jam_hadir / $slip->total_jam_hadir; ?>
                            <tr>
                                <td class="text-center"><?php echo $no++; ?></td>
                                <td><strong>Honor KBM</strong></td>
                                <td class="text-center"><?php echo $slip->total_jam_hadir; ?> JP</td>
                                <td class="text-end">Rp <?php echo number_format($rate_jam_hadir, 0, ',', '.'); ?></td>
                                <td class="text-end fw-semibold">Rp <?php echo number_format((float)$slip->honor_jam_hadir, 0, ',', '.'); ?></td>
                            </tr>
                        <?php endif; ?>
                        <?php if ((int)$slip->total_jam_pengganti_penuh > 0 && (float)$slip->honor_jam_pengganti_penuh > 0): ?>
                            <?php $rate_inval = (float)$slip->honor_jam_pengganti_penuh / $slip->total_jam_pengganti_penuh; ?>
                            <tr>
                                <td class="text-center"><?php echo $no++; ?></td>
                                <td><strong>Honor KBM (Inval)</strong></td>
                                <td class="text-center"><?php echo $slip->total_jam_pengganti_penuh; ?> JP</td>
                                <td class="text-end">Rp <?php echo number_format($rate_inval, 0, ',', '.'); ?></td>
                                <td class="text-end fw-semibold">Rp <?php echo number_format((float)$slip->honor_jam_pengganti_penuh, 0, ',', '.'); ?></td>
                            </tr>
                        <?php endif; ?>
                        <?php
                        $fallback_jam_tugas = (int)$slip->total_jam_titip_asli + (int)$slip->total_jam_pengganti_titip;
                        $fallback_honor_tugas = (float)$slip->honor_jam_titip_asli + (float)$slip->honor_jam_pengganti_titip;
                        if ($fallback_jam_tugas > 0 && $fallback_honor_tugas > 0):
                            $fallback_rate_tugas = $fallback_honor_tugas / $fallback_jam_tugas;
                        ?>
                            <tr>
                                <td class="text-center"><?php echo $no++; ?></td>
                                <td><strong>Honor KBM (Tugas)</strong></td>
                                <td class="text-center"><?php echo $fallback_jam_tugas; ?> JP</td>
                                <td class="text-end">Rp <?php echo number_format($fallback_rate_tugas, 0, ',', '.'); ?></td>
                                <td class="text-end fw-semibold">Rp <?php echo number_format($fallback_honor_tugas, 0, ',', '.'); ?></td>
                            </tr>
                        <?php endif; ?>
                    <?php endif; ?>

                    <!-- Honor Transport Kehadiran (hanya jika > 0) -->
                    <?php if ((int)$slip->total_hari_transport > 0 && (float)$slip->honor_transport > 0): ?>
                        <tr>
                            <td class="text-center"><?php echo $no++; ?></td>
                            <td><strong>Honor Transport Kehadiran</strong></td>
                            <td class="text-center"><?php echo $slip->total_hari_transport; ?> Hari</td>
                            <td class="text-end">Rp <?php echo number_format((float)$slip->rate_transport, 0, ',', '.'); ?></td>
                            <td class="text-end fw-semibold">Rp <?php echo number_format((float)$slip->honor_transport, 0, ',', '.'); ?></td>
                        </tr>
                    <?php endif; ?>

                    <!-- Honor Petugas Piket (hanya jika > 0) -->
                    <?php if (!empty($slip->total_hari_piket) && (int)$slip->total_hari_piket > 0 && (float)$slip->honor_piket > 0): ?>
                        <tr>
                            <td class="text-center"><?php echo $no++; ?></td>
                            <td><strong>Honor Petugas Piket</strong></td>
                            <td class="text-center"><?php echo $slip->total_hari_piket; ?> Hari</td>
                            <td class="text-end">Rp <?php echo number_format((float)$slip->rate_piket, 0, ',', '.'); ?></td>
                            <td class="text-end fw-semibold">Rp <?php echo number_format((float)$slip->honor_piket, 0, ',', '.'); ?></td>
                        </tr>
                    <?php endif; ?>

                    <!-- Honor Kegiatan Literasi Pagi (hanya jika > 0) -->
                    <?php if (!empty($slip->total_hari_literasi_pagi) && (int)$slip->total_hari_literasi_pagi > 0 && (float)$slip->honor_literasi_pagi > 0): ?>
                        <tr>
                            <td class="text-center"><?php echo $no++; ?></td>
                            <td><strong>Honor Literasi Pagi</strong></td>
                            <td class="text-center"><?php echo $slip->total_hari_literasi_pagi; ?> Sesi</td>
                            <td class="text-end">Rp <?php echo number_format((float)$slip->rate_literasi_pagi, 0, ',', '.'); ?></td>
                            <td class="text-end fw-semibold">Rp <?php echo number_format((float)$slip->honor_literasi_pagi, 0, ',', '.'); ?></td>
                        </tr>
                    <?php endif; ?>

                    <!-- Honor Kegiatan Literasi Siang (hanya jika > 0) -->
                    <?php if (!empty($slip->total_hari_literasi_siang) && (int)$slip->total_hari_literasi_siang > 0 && (float)$slip->honor_literasi_siang > 0): ?>
                        <tr>
                            <td class="text-center"><?php echo $no++; ?></td>
                            <td><strong>Honor Literasi Siang</strong></td>
                            <td class="text-center"><?php echo $slip->total_hari_literasi_siang; ?> Sesi</td>
                            <td class="text-end">Rp <?php echo number_format((float)$slip->rate_literasi_siang, 0, ',', '.'); ?></td>
                            <td class="text-end fw-semibold">Rp <?php echo number_format((float)$slip->honor_literasi_siang, 0, ',', '.'); ?></td>
                        </tr>
                    <?php elseif (empty($slip->total_hari_literasi_pagi) && (int)$slip->total_hari_literasi > 0 && (float)$slip->honor_literasi > 0): ?>
                        <!-- Fallback data lama -->
                        <tr>
                            <td class="text-center"><?php echo $no++; ?></td>
                            <td><strong>Honor Kegiatan Literasi</strong></td>
                            <td class="text-center"><?php echo $slip->total_hari_literasi; ?> Hari</td>
                            <td class="text-end">Rp <?php echo number_format((float)$slip->rate_literasi, 0, ',', '.'); ?></td>
                            <td class="text-end fw-semibold">Rp <?php echo number_format((float)$slip->honor_literasi, 0, ',', '.'); ?></td>
                        </tr>
                    <?php endif; ?>

                    <!-- 8. Honor Tugas Tambahan (Tunjangan Rutin, hanya jika nominal > 0) -->
                    <?php if (!empty($slip->details)): ?>
                        <?php foreach ($slip->details as $det): ?>
                            <?php if ($det->jenis === 'Tunjangan_Rutin' && (float)$det->nominal > 0): ?>
                                <?php
                                $nama_item = trim($det->nama_item);
                                if (stripos($nama_item, 'Honor Tugas Tambahan') === false && stripos($nama_item, 'Tugas Tambahan') === false) {
                                    $label_tugas = "Honor Tugas Tambahan - " . $nama_item;
                                } else {
                                    $label_tugas = $nama_item;
                                }
                                ?>
                                <tr>
                                    <td class="text-center"><?php echo $no++; ?></td>
                                    <td><strong><?php echo html_escape($label_tugas); ?></strong></td>
                                    <td class="text-center">1 Bln</td>
                                    <td class="text-end">Rp <?php echo number_format((float)$det->nominal, 0, ',', '.'); ?></td>
                                    <td class="text-end fw-semibold">Rp <?php echo number_format((float)$det->nominal, 0, ',', '.'); ?></td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <!-- 9. Honor Tambahan (Tunjangan Tambahan, hanya jika nominal > 0) -->
                    <?php if (!empty($slip->details)): ?>
                        <?php foreach ($slip->details as $det): ?>
                            <?php if ($det->jenis !== 'Tunjangan_Rutin' && $det->jenis !== 'Potongan' && (float)$det->nominal > 0): ?>
                                <?php
                                $nama_item = trim($det->nama_item);
                                if (stripos($nama_item, 'Honor Tambahan') === false && stripos($nama_item, 'Tunjangan Tambahan') === false && stripos($nama_item, 'Honor') === false) {
                                    $label_tambahan = "Honor Tambahan - " . $nama_item;
                                } else {
                                    $label_tambahan = $nama_item;
                                }
                                ?>
                                <tr>
                                    <td class="text-center"><?php echo $no++; ?></td>
                                    <td><strong><?php echo html_escape($label_tambahan); ?></strong></td>
                                    <td class="text-center">1 Keg</td>
                                    <td class="text-end">Rp <?php echo number_format((float)$det->nominal, 0, ',', '.'); ?></td>
                                    <td class="text-end fw-semibold">Rp <?php echo number_format((float)$det->nominal, 0, ',', '.'); ?></td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <!-- Potongan (hanya jika ada potongan > 0) -->
                    <?php if (!empty($slip->details)): ?>
                        <?php foreach ($slip->details as $det): ?>
                            <?php if ($det->jenis === 'Potongan' && (float)$det->nominal > 0): ?>
                                <tr style="color: #b91c1c;">
                                    <td class="text-center"><?php echo $no++; ?></td>
                                    <td><strong>Potongan: <?php echo html_escape($det->nama_item); ?></strong></td>
                                    <td class="text-center">-</td>
                                    <td class="text-end">- Rp <?php echo number_format((float)$det->nominal, 0, ',', '.'); ?></td>
                                    <td class="text-end fw-semibold">- Rp <?php echo number_format((float)$det->nominal, 0, ',', '.'); ?></td>
                                </tr>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <!-- TOTAL PENERIMAAN BERSIH -->
                    <tr style="background-color: #f8fafc;">
                        <td colspan="4" class="text-end fw-bold text-uppercase py-2" style="font-size: 11.5px;">
                            Total Gaji Diterima (Take Home Pay) :
                        </td>
                        <td class="text-end fw-bold text-primary py-2" style="font-size: 13.5px;">
                            Rp <?php echo number_format((float)$slip->gaji_bersih, 0, ',', '.'); ?>
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- TERBILANG -->
            <div class="terbilang-box">
                <strong>Terbilang:</strong> <em># <?php echo $slip->terbilang; ?> #</em>
            </div>

            <!-- TANDA TANGAN -->
            <div class="ttd-box">
                <table width="100%">
                    <tr>
                        <td width="50%" align="center">
                            <div>Mengetahui,</div>
                            <div class="fw-semibold">Bendahara / Penggajian</div>
                            <div class="ttd-space"></div>
                            <div class="fw-bold" style="text-decoration: underline;">( .................................................. )</div>
                        </td>
                        <td width="50%" align="center">
                            <div><?php echo html_escape(!empty($kota_lembaga) ? $kota_lembaga : 'Kab. Ciamis'); ?>, <?php echo $periode->tanggal_pembayaran ? date('d F Y', strtotime($periode->tanggal_pembayaran)) : date('d F Y'); ?></div>
                            <div class="fw-semibold">Penerima,</div>
                            <div class="ttd-space"></div>
                            <div class="fw-bold" style="text-decoration: underline;"><?php echo html_escape($slip->nama_ptk . ($slip->gelar_belakang ? ', ' . $slip->gelar_belakang : '')); ?></div>
                        </td>
                    </tr>
                </table>
            </div>

            <div style="font-size: 9px; color: #64748b; margin-top: 8px; border-top: 1px dashed #cbd5e1; padding-top: 4px; display: flex; justify-content: space-between;">
                <span>* Dokumen slip gaji ini diterbitkan resmi oleh Sistem Informasi Penggajian MKDC</span>
                <span>Terakhir Diupdate: <strong><?php echo !empty($slip->updated_at) ? date('d/m/Y H:i', strtotime($slip->updated_at)) . ' WIB' : date('d/m/Y H:i') . ' WIB'; ?></strong></span>
            </div>
        </div>
    <?php endforeach; ?>

</body>
</html>
