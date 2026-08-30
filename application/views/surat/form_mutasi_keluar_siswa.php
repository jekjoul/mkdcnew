<!-- Load Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<?php include viewPath('includes/header'); ?>
<div class="dashboard-main-body">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-24">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h5 class="fw-bold text-neutral-900 mb-0">Buat Surat Keterangan Pindah / Mutasi Keluar Siswa</h5>
                <?php if (!empty($selected_lembaga)): ?>
                    <span class="badge bg-warning-100 text-warning-700 px-12 py-6 radius-6 text-xs fw-bold d-inline-flex align-items-center gap-1">
                        <iconify-icon icon="solar:building-2-bold" class="text-sm"></iconify-icon>
                        <?php echo htmlspecialchars($selected_lembaga->nama_lembaga) ?>
                    </span>
                <?php endif; ?>
            </div>
            <p class="text-secondary-light text-sm mb-0">Formulir penerbitan Surat Keterangan Pindah / Mutasi Keluar Siswa resmi untuk SMPMK, SMAMK, dan PPMK.</p>
        </div>
        <div>
            <a href="<?php echo url('surat/buat_otomatis') ?>" class="btn btn-outline-neutral-400 text-neutral-700 py-9 px-16 radius-8 d-flex align-items-center gap-2 text-sm fw-medium">
                <iconify-icon icon="solar:arrow-left-linear" class="text-lg"></iconify-icon>
                <span>Kembali ke Template</span>
            </a>
        </div>
    </div>

    <?php
    $payload = [];
    if (!empty($row->isi_surat)) {
        $payload = json_decode($row->isi_surat, true) ?: [];
    }
    $nama_ortu_val = isset($payload['nama_ortu']) ? $payload['nama_ortu'] : '';
    $sekolah_tujuan_val = isset($payload['sekolah_tujuan']) ? $payload['sekolah_tujuan'] : '';
    $alasan_mutasi_val = isset($payload['alasan_mutasi']) ? $payload['alasan_mutasi'] : 'Permintaan Orang Tua';
    $lembaga_asal_val = isset($payload['nama_lembaga_asal']) ? $payload['nama_lembaga_asal'] : ($selected_lembaga ? $selected_lembaga->nama_lembaga : '');
    ?>

    <form action="<?php echo url('surat/keluar_simpan') ?>" method="post" enctype="multipart/form-data" id="formMutasiSiswa">
        <input type="hidden" name="id_surat_keluar" value="<?php echo @$row->id_surat_keluar ?>">
        <input type="hidden" name="id_lembaga" id="inputLembagaId" value="<?php echo @$id_lembaga_aktif ?>">
        <input type="hidden" name="token_validasi" value="<?php echo @$row->token_validasi ?>">
        <input type="hidden" name="metode_pembuatan" value="Otomatis">
        <input type="hidden" name="jenis_template" value="mutasi_keluar_siswa">
        <input type="hidden" name="id_kode_surat" id="kodeSelect" value="<?php echo @$kode_surat_selected->id_kode_surat ?>">
        <input type="hidden" name="perihal" value="Surat Keterangan Pindah/Mutasi">
        <input type="hidden" name="tujuan_surat" value="Siswa Bersangkutan">
        <input type="hidden" name="nama_lembaga_asal" id="namaLembagaAsal" value="<?php echo htmlspecialchars($lembaga_asal_val) ?>">

        <div class="card border-0 shadow-xs radius-16 mb-4">
            <div class="card-header bg-warning-900 py-16 px-24">
                <h6 class="mb-0 text-light fw-bold">Formulir Surat Keterangan Pindah / Mutasi Keluar Siswa</h6>
            </div>
            <div class="card-body p-24">
                <div class="row gy-4">
                    <!-- Dropdown Pilihan Lembaga (SMPMK / SMAMK / PPMK) -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-neutral-900">Pilih Lembaga Asal Siswa <span class="text-danger">*</span></label>
                        <select name="select_lembaga_switch" id="selectLembagaSwitch" class="form-select radius-8 py-10" required>
                            <?php foreach ($lembaga_list as $lg): 
                                if (strtoupper(trim($lg->nama_lembaga_singkat)) === 'YAYASAN') continue;
                                $isLgSelected = ($lg->id_lembaga == @$id_lembaga_aktif);
                            ?>
                                <option value="<?php echo $lg->id_lembaga ?>" <?php echo $isLgSelected ? 'selected' : '' ?>>
                                    <?php echo htmlspecialchars($lg->nama_lembaga) ?> (<?php echo htmlspecialchars($lg->nama_lembaga_singkat) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Dropdown Kop Surat Tersimpan -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-neutral-900">Pilih Kop Surat <span class="text-danger">*</span></label>
                        <select name="id_kop_surat" id="kopSelect" class="form-select radius-8 py-10" required>
                            <?php foreach ($kop_list as $kp): 
                                $isSelected = ($kp->id_kop_surat == @$row->id_kop_surat) || ($kp->id_kop_surat == @$kop_selected->id_kop_surat);
                            ?>
                                <option value="<?php echo $kp->id_kop_surat ?>" 
                                        data-nama="<?php echo htmlspecialchars($kp->nama_kop) ?>"
                                        data-naungan="<?php echo htmlspecialchars($kp->naungan ?: '') ?>"
                                        data-naungan2="<?php echo htmlspecialchars($kp->naungan_2 ?: '') ?>"
                                        data-lembaga="<?php echo htmlspecialchars($kp->nama_lembaga ?: ($selected_lembaga ? $selected_lembaga->nama_lembaga : '')) ?>"
                                        data-sub="<?php echo htmlspecialchars($kp->sub_nama ?: '') ?>"
                                        data-alamat="<?php echo htmlspecialchars($kp->alamat ?: '') ?>"
                                        data-kontak="<?php echo htmlspecialchars($kp->kontak ?: '') ?>"
                                        data-logo="<?php echo !empty($kp->logo) ? url('uploads/kop_logo/' . $kp->logo) : url('assets/images/logodc_round.png') ?>"
                                        data-logo-kanan="<?php echo !empty($kp->logo_kanan) ? url('uploads/kop_logo/' . $kp->logo_kanan) : (!empty($kp->logo) ? url('uploads/kop_logo/' . $kp->logo) : url('assets/images/logodc_round.png')) ?>"
                                        data-layout="<?php echo htmlspecialchars($kp->layout_style ?: 'center') ?>"
                                        <?php echo $isSelected ? 'selected' : '' ?>>
                                    <?php echo htmlspecialchars($kp->nama_kop) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Nomor Surat & Tanggal -->
                    <div class="col-md-6">
                        <div class="p-12 radius-12 bg-neutral-50 border d-flex align-items-center gap-16">
                            <div class="w-48-px h-48-px radius-10 bg-primary-100 d-flex align-items-center justify-content-center text-primary-600 text-2xl">
                                <iconify-icon icon="solar:document-text-bold-duotone"></iconify-icon>
                            </div>
                            <div class="flex-grow-1">
                                <span class="text-secondary-light text-xs d-block">Nomor Surat (Otomatis dari Sistem)</span>
                                <input type="text" id="nomorSuratDisplay" class="form-control form-control-sm bg-white border-0 fw-bold text-neutral-900 p-0" readonly placeholder="Generasi nomor otomatis...">
                                <input type="hidden" name="nomor_surat" id="nomorSuratHidden">
                                <input type="hidden" name="nomor_urut" id="nomorUrutHidden">
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-neutral-900">Tanggal Surat <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_surat" id="tanggalSurat" class="form-control radius-8" value="<?php echo !empty($row->tanggal_surat) ? date('Y-m-d', strtotime($row->tanggal_surat)) : date('Y-m-d') ?>" required>
                    </div>

                    <!-- Pilih Siswa (Select2) dari Data Alumni Mutasi -->
                    <div class="col-md-12">
                        <label class="form-label fw-semibold text-neutral-900">Pilih Siswa Alumni yang Dimutasi / Pindah <span class="text-danger">*</span></label>
                        <select name="id_siswa" id="siswaSelect" class="form-control select2" required style="width: 100%;">
                            <option value="">-- Cari & Pilih Nama Siswa Mutasi --</option>
                            <?php foreach ($siswa_list as $s): 
                                $idVal = !empty($s->id_siswa_asal) ? $s->id_siswa_asal : $s->id_alumni;
                                $isSelectedSiswa = ($idVal == @$row->id_siswa) || ($s->id_alumni == @$row->id_siswa);
                                $ortuName = !empty($s->nama_ayah) ? $s->nama_ayah : (!empty($s->nama_wali) ? $s->nama_wali : (!empty($s->nama_ibu) ? $s->nama_ibu : '-'));
                                $rombelName = !empty($s->rombel_terakhir) ? $s->rombel_terakhir : (!empty($s->rombel) ? $s->rombel : '-');
                                $statusMutasi = !empty($s->status_alumni) ? $s->status_alumni : (!empty($s->status_keaktifan) ? $s->status_keaktifan : 'Mutasi');
                            ?>
                                <option value="<?php echo $idVal ?>"
                                        data-id-alumni="<?php echo $s->id_alumni ?>"
                                        data-nama="<?php echo htmlspecialchars($s->nama_siswa) ?>"
                                        data-nisn="<?php echo htmlspecialchars($s->nisn ?: '-') ?>"
                                        data-rombel="<?php echo htmlspecialchars($rombelName) ?>"
                                        data-tempat="<?php echo htmlspecialchars($s->tempat_lahir ?: '-') ?>"
                                        data-tanggal="<?php echo $s->tanggal_lahir ?>"
                                        data-ortu="<?php echo htmlspecialchars($ortuName) ?>"
                                        data-status="<?php echo htmlspecialchars($statusMutasi) ?>"
                                        <?php echo $isSelectedSiswa ? 'selected' : '' ?>>
                                    <?php echo htmlspecialchars($s->nama_siswa) ?> (NISN: <?php echo $s->nisn ?: '-' ?> | Rombel: <?php echo htmlspecialchars($rombelName) ?> | Status: <?php echo htmlspecialchars($statusMutasi) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="d-flex align-items-center justify-content-between mt-1">
                            <span class="text-secondary-light text-xs">Menampilkan daftar siswa alumni dengan status <strong>Mutasi / Pindah / Keluar</strong>.</span>
                            <span class="text-primary-600 text-xs fw-semibold">Total: <?php echo count($siswa_list) ?> Siswa Mutasi</span>
                        </div>
                    </div>

                    <!-- Card Ringkasan Detail Siswa Terpilih -->
                    <div class="col-md-12" id="boxDetailSiswa" style="display: none;">
                        <div class="p-16 radius-12 bg-primary-50 border border-primary-200">
                            <h6 class="fw-bold text-primary-900 text-sm mb-12 d-flex align-items-center gap-2">
                                <iconify-icon icon="solar:user-bold" class="text-primary-600 text-lg"></iconify-icon>
                                Data Siswa Terpilih
                            </h6>
                            <div class="row g-2 text-xs">
                                <div class="col-md-3">
                                    <span class="text-secondary-light d-block">Nama Siswa:</span>
                                    <strong class="text-neutral-900" id="previewNamaSiswa">-</strong>
                                </div>
                                <div class="col-md-3">
                                    <span class="text-secondary-light d-block">Tempat, Tanggal Lahir:</span>
                                    <strong class="text-neutral-900" id="previewTtlSiswa">-</strong>
                                </div>
                                <div class="col-md-3">
                                    <span class="text-secondary-light d-block">Kelas / Rombel:</span>
                                    <strong class="text-neutral-900" id="previewRombelSiswa">-</strong>
                                </div>
                                <div class="col-md-3">
                                    <span class="text-secondary-light d-block">NISN:</span>
                                    <strong class="text-neutral-900" id="previewNisnSiswa">-</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Field Khusus Mutasi: Nama Orang Tua/Wali & Sekolah Tujuan -->
                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-neutral-900">Nama Orang Tua / Wali <span class="text-danger">*</span></label>
                        <input type="text" name="nama_ortu" id="namaOrtuInput" class="form-control radius-8" placeholder="Nama Ayah / Wali Murid" value="<?php echo htmlspecialchars($nama_ortu_val) ?>" required>
                        <span class="text-secondary-light text-xs mt-1 d-block">Terisi otomatis dari data siswa, dapat disesuaikan manual.</span>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-neutral-900">Sekolah / Lembaga Tujuan <span class="text-danger">*</span></label>
                        <input type="text" name="sekolah_tujuan" id="sekolahTujuanInput" class="form-control radius-8" placeholder="Contoh: SMA Negeri 1 Panjalu" value="<?php echo htmlspecialchars($sekolah_tujuan_val) ?>" required>
                        <span class="text-secondary-light text-xs mt-1 d-block">Ketik nama lengkap sekolah / pesantren tujuan pindah.</span>
                    </div>

                    <div class="col-md-12">
                        <label class="form-label fw-semibold text-neutral-900">Alasan Pindah / Mutasi <span class="text-danger">*</span></label>
                        <input type="text" name="alasan_mutasi" id="alasanMutasiInput" class="form-control radius-8" placeholder="Alasan Pindah (default: Permintaan Orang Tua)" value="<?php echo htmlspecialchars($alasan_mutasi_val) ?>" required>
                    </div>

                    <!-- Opsi Tanda Tangan -->
                    <?php $tipeTtdVal = strtolower(@$row->tipe_ttd ?: 'manual'); ?>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold text-neutral-900 d-block mb-12">Metode Tanda Tangan <span class="text-danger">*</span></label>
                        <div class="d-flex align-items-center gap-24">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="tipe_ttd" id="ttdManual" value="manual" <?php echo ($tipeTtdVal === 'manual') ? 'checked' : '' ?>>
                                <label class="form-check-label fw-medium text-neutral-800" for="ttdManual">
                                    Tanda Tangan Manual (Cetak Tangan)
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="tipe_ttd" id="ttdDigital" value="digital" <?php echo ($tipeTtdVal === 'digital') ? 'checked' : '' ?>>
                                <label class="form-check-label fw-medium text-neutral-800" for="ttdDigital">
                                    Tanda Tangan Digital (Upload Berkas)
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Upload File TTD Digital (Kondisional) -->
                    <div class="col-md-6" id="wrapperUploadTtd" style="display: none;">
                        <label class="form-label fw-semibold text-neutral-900">Upload File Tanda Tangan Digital <small class="text-muted">(PNG / JPG transparan)</small></label>
                        <input type="file" name="file_ttd_digital" id="fileTtdDigital" class="form-control radius-8" accept="image/png, image/jpeg">
                        <div class="mt-8 text-xs text-muted">Disarankan file bertipe PNG transparan untuk hasil gambar tanda tangan yang rapi.</div>
                    </div>

                    <!-- Pejabat Penandatangan -->
                    <div class="col-md-12">
                        <label class="form-label fw-semibold d-block mb-8 text-neutral-900">Pejabat Penandatangan <span class="text-danger">*</span></label>
                        <select name="id_ptk_penandatangan[]" id="penandatanganSelect" class="form-control select2" multiple required data-placeholder="-- Pilih Pejabat Penandatangan (misal: Kepala Sekolah) --" style="width: 100%;">
                            <?php foreach ($ptk as $p): 
                                $isSelected = in_array($p->id_ptk, $selected_penandatangan);
                                $jabatanVal = isset($penandatangan_jabatan_map[$p->id_ptk]) ? $penandatangan_jabatan_map[$p->id_ptk] : 'Kepala Sekolah';
                                $gDepan = !empty($p->gelar_depan) ? trim($p->gelar_depan) . ' ' : '';
                                $gBelakang = !empty($p->gelar_belakang) ? ', ' . trim($p->gelar_belakang) : '';
                                $namaPtkLengkap = $gDepan . $p->nama_ptk . $gBelakang;
                                $namaPtkKapitalNama = $gDepan . mb_strtoupper($p->nama_ptk, 'UTF-8') . $gBelakang;
                            ?>
                                <option value="<?php echo $p->id_ptk ?>" data-nama="<?php echo htmlspecialchars($namaPtkKapitalNama) ?>" data-niy="<?php echo htmlspecialchars($p->niy ?: ($p->nik ?: '-')) ?>" data-jabatan="<?php echo htmlspecialchars($jabatanVal) ?>" <?php echo $isSelected ? 'selected' : '' ?>>
                                    <?php echo htmlspecialchars($namaPtkLengkap) ?> (NIY/NIK: <?php echo $p->niy ?: ($p->nik ?: '-') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-12" id="wrapperFormJabatan" style="display: none;">
                        <label class="form-label fw-semibold d-block mb-8 text-primary-600">Jabatan Pejabat Penandatangan Terpilih <span class="text-danger">*</span></label>
                        <div class="row g-3 p-16 bg-light radius-8 border" id="containerFormJabatan">
                            <!-- Input jabatan dinamis -->
                        </div>
                    </div>
                </div>

                <div class="mt-24 pt-20 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <a href="<?php echo url('surat/buat_otomatis') ?>" class="btn btn-neutral-200 text-neutral-700 radius-8 px-20">Batal</a>
                    
                    <div class="d-flex align-items-center gap-2">
                        <!-- Tombol Open Live Preview Modal -->
                        <button type="button" id="btnLivePreview" class="btn btn-warning-600 text-white radius-8 px-20 fw-semibold d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:eye-bold" class="text-lg"></iconify-icon>
                            <span>Pratinjau Surat (Live Preview)</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- MODAL LIVE PREVIEW A4 VIRTUAL -->
<div class="modal fade" id="modalLivePreview" tabindex="-1" aria-labelledby="modalLivePreviewLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content radius-16 border-0 shadow-lg">
            <div class="modal-header bg-neutral-900 text-white py-16 px-24">
                <div class="d-flex align-items-center gap-12">
                    <div class="w-36-px h-36-px radius-8 bg-warning-500 text-white d-flex align-items-center justify-content-center text-xl">
                        <iconify-icon icon="solar:document-text-bold"></iconify-icon>
                    </div>
                    <div>
                        <h6 class="modal-title fw-bold text-white mb-0" id="modalLivePreviewLabel">Pratinjau Surat Keterangan Pindah / Mutasi Siswa (Live Preview)</h6>
                        <span class="text-neutral-400 text-xs">Periksa kembali tampilan dan narasi surat sebelum disimpan ke sistem.</span>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0 bg-neutral-200" style="min-height: 500px;">
                <!-- KERTAS VIRTUAL A4 -->
                <div class="paper-preview mx-auto my-4 bg-white p-4 shadow-sm" style="position: relative; width: 210mm; min-height: 297mm; padding: 15mm 22mm 30mm 22mm !important; box-sizing: border-box; font-family: 'Times New Roman', Times, serif; color: #111827;">
                    
                    <!-- KOP SURAT DINAMIS -->
                    <header class="kop" style="border-bottom: 3px double #111827; padding-bottom: 10px; margin-bottom: 24px;">
                        <table style="width: 100%; border-collapse: collapse; border: 0;">
                            <tr>
                                <td style="width: 75px; vertical-align: middle; text-align: left; padding-right: 10px; border: 0;">
                                    <img src="<?php echo !empty($kop_selected->logo) ? url('uploads/kop_logo/' . $kop_selected->logo) : url('assets/images/logodc_round.png') ?>" id="pvKopLogoLeft" style="max-width: 80px; max-height: 80px;">
                                </td>
                                <td style="vertical-align: middle; text-align: center; border: 0; line-height: 1.2;">
                                    <div style="font-size: 11pt; font-weight: bold; text-transform: uppercase;" id="pvKopNaungan"><?php echo htmlspecialchars(@$kop_selected->naungan ?: '') ?></div>
                                    <div style="font-size: 12pt; font-weight: bold; text-transform: uppercase;" id="pvKopNaungan2"><?php echo htmlspecialchars(@$kop_selected->naungan_2 ?: '') ?></div>
                                    <div style="font-size: 14pt; font-weight: bold; text-transform: uppercase; margin-top: 2px;" id="pvKopLembaga"><?php echo htmlspecialchars(@$kop_selected->nama_lembaga ?: ($selected_lembaga ? $selected_lembaga->nama_lembaga : '')) ?></div>
                                    <div style="font-size: 8.5pt; font-weight: normal; margin-top: 2px;" id="pvKopSub"><?php echo htmlspecialchars(@$kop_selected->sub_nama ?: '') ?></div>
                                    <div style="font-size: 7pt; font-weight: normal;" id="pvKopAlamat"><?php echo htmlspecialchars(@$kop_selected->alamat ?: '') ?></div>
                                    <div style="font-size: 7pt; font-weight: normal;" id="pvKopKontak"><?php echo htmlspecialchars(@$kop_selected->kontak ?: '') ?></div>
                                </td>
                                <td style="width: 75px; vertical-align: middle; text-align: right; padding-left: 10px; border: 0;">
                                    <img src="<?php echo !empty($kop_selected->logo_kanan) ? url('uploads/kop_logo/' . $kop_selected->logo_kanan) : (!empty($kop_selected->logo) ? url('uploads/kop_logo/' . $kop_selected->logo) : url('assets/images/logodc_round.png')) ?>" id="pvKopLogoRight" style="max-width: 75px; max-height: 75px;">
                                </td>
                            </tr>
                        </table>
                    </header>

                    <!-- JUDUL & NOMOR SURAT -->
                    <div style="text-align: center; margin-top: 24px; margin-bottom: 35px;">
                        <h3 style="margin: 0; font-size: 14pt !important; font-weight: bold; text-decoration: underline; text-transform: uppercase; font-family: 'Times New Roman', serif;">SURAT KETERANGAN PINDAH/MUTASI</h3>
                        <div style="font-size: 12pt; margin-top: 4px;" id="pvNomorSurat">Nomor : -</div>
                    </div>

                    <!-- REDAKSI PEMBUKA DENGAN INDENTASI 1 TAB -->
                    <div style="font-size: 12pt; line-height: 1.6; text-align: justify; text-indent: 36pt; margin-bottom: 16px;">
                        Yang bertanda tangan dibawah ini, <span id="pvPembukaJabatan">Kepala Sekolah</span> <span id="pvPembukaLembaga"><?php echo htmlspecialchars($selected_lembaga ? $selected_lembaga->nama_lembaga : '') ?></span> menerangkan bahwa :
                    </div>

                    <!-- TABEL DATA SISWA BESERTA NAMA ORANG TUA/WALI -->
                    <table style="width: 90%; margin-left: 30px; margin-bottom: 20px; font-size: 16px; line-height: 1.8; border-collapse: collapse;">
                        <tr>
                            <td style="width: 190px; vertical-align: top;">Nama</td>
                            <td style="width: 15px; vertical-align: top;">:</td>
                            <td style="font-weight: bold; vertical-align: top;" id="pvNamaSiswa">-</td>
                        </tr>
                        <tr>
                            <td style="vertical-align: top;">Tempat tanggal lahir</td>
                            <td style="vertical-align: top;">:</td>
                            <td style="vertical-align: top;" id="pvTtlSiswa">-</td>
                        </tr>
                        <tr>
                            <td style="vertical-align: top;">Kelas</td>
                            <td style="vertical-align: top;">:</td>
                            <td style="vertical-align: top;" id="pvRombelSiswa">-</td>
                        </tr>
                        <tr>
                            <td style="vertical-align: top;">NISN</td>
                            <td style="vertical-align: top;">:</td>
                            <td style="vertical-align: top;" id="pvNisnSiswa">-</td>
                        </tr>
                        <tr>
                            <td style="vertical-align: top;">Nama Orang Tua/Wali</td>
                            <td style="vertical-align: top;">:</td>
                            <td style="vertical-align: top;" id="pvNamaOrtuSiswa">-</td>
                        </tr>
                    </table>

                    <!-- PARAGRAF NARASI MUTASI -->
                    <div style="font-size: 12pt; line-height: 1.6; text-align: justify; text-indent: 36pt; margin-bottom: 16px;">
                        Menerangkan bahwa nama tersebut di atas, Pindah/Mutasi dari <strong id="pvNarasiLembagaAsal"><?php echo htmlspecialchars($selected_lembaga ? $selected_lembaga->nama_lembaga : '') ?></strong> ke <strong id="pvNarasiSekolahTujuan">[Sekolah Tujuan]</strong> dengan alasan <span id="pvNarasiAlasan">Permintaan Orang Tua</span>.
                    </div>

                    <!-- REDAKSI PENUTUP DENGAN INDENTASI 1 TAB -->
                    <?php 
                    $raw_kab = !empty($selected_lembaga->kabupaten) ? trim($selected_lembaga->kabupaten) : '';
                    if (is_numeric($raw_kab)) {
                        $reg_k = $this->db->get_where('reg_kabupaten', ['id_kab' => $raw_kab])->row();
                        if ($reg_k && !empty($reg_k->nama)) {
                            $raw_kab = $reg_k->nama;
                        }
                    }
                    $clean_kab = preg_replace('/^(KAB\.?|KABUPATEN|KOTA)\s+/i', '', trim($raw_kab));
                    $default_kab_formatted = ucwords(strtolower($clean_kab ?: 'Ciamis'));
                    ?>
                    <div style="font-size: 12pt; line-height: 1.6; text-align: justify; text-indent: 36pt; margin-bottom: 35px;">
                        Demikian Surat Keterangan ini kami buat dengan sebenarnya dan diberikan kepada yang bersangkutan dipergunakan sebaik-baiknya.
                    </div>

                    <!-- BLOK TANDA TANGAN DENGAN OVERLAY STEMPEL / TTD DIGITAL -->
                    <div style="float: right; width: 280px; text-align: left; font-size: 11pt; line-height: 1.4; margin-bottom: 30px; position: relative;">
                        <img src="" id="pvImgTtdDigital" style="position: absolute; left: -35px; top: 15px; width: 190px; max-height: 120px; object-fit: contain; pointer-events: none; z-index: 1; opacity: 0.92; display: none;" alt="TTD Digital">

                        <div style="position: relative; z-index: 2;">
                            <div><span id="pvLokasiTtd" data-default-kab="<?php echo htmlspecialchars($default_kab_formatted) ?>"><?php echo htmlspecialchars($default_kab_formatted) ?></span>, <span id="pvTanggalSurat">30 Juli 2026</span></div>
                            <div id="pvJabatanPenandatangan">Kepala Sekolah,</div>
                            
                            <div style="height: 65px;"></div>

                            <div style="font-weight: bold; text-decoration: underline;" id="pvNamaPenandatangan">-</div>
                            <div id="pvNiyPenandatangan">NIY. -</div>
                        </div>
                    </div>

                    <div style="clear: both;"></div>

                    <!-- FOOTER VALIDASI FIXED DI PALING BAWAH KERTAS A4 -->
                    <div class="qr-footer-fixed" style="position: absolute; bottom: 15mm; left: 22mm; right: 22mm; border-top: none; padding-top: 0; display: flex; align-items: center; gap: 14px;">
                        <img src="https://api.qrserver.com/v1/create-qr-code/?size=140x140&data=MiftahulKhoerDataCenter" style="width: 48px; height: 48px;" alt="QR Code">
                        <div style="font-size: 8pt; color: #969ca8ff; line-height: 1.3; font-family: Arial, sans-serif;">
                            <div><strong>Dokumen ini dikeluarkan dan diarsipkan melalui Aplikasi Miftahul Khoer Data Center.</strong></div>
                            <div>Validasi surat melalui Scan QR Code disamping.</div>
                            <div id="pvFooterNomorSurat">Nomor: -</div>
                        </div>
                    </div>

                </div>
            </div>
            <div class="modal-footer bg-white py-16 px-24 border-top">
                <button type="button" class="btn btn-neutral-300 text-neutral-800 radius-8 px-20" data-bs-dismiss="modal">
                    <iconify-icon icon="solar:pen-linear" class="text-md"></iconify-icon>
                    <span>Edit Kembali</span>
                </button>
                <button type="button" id="btnConfirmSubmit" class="btn btn-primary-600 radius-8 px-24 fw-semibold d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:check-circle-bold" class="text-lg"></iconify-icon>
                    <span>Konfirmasi & Simpan Surat</span>
                </button>
            </div>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>

<!-- Load Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script type="text/javascript">
    $(document).ready(function() {
        if (typeof $.fn.select2 !== 'undefined') {
            $('#siswaSelect, #penandatanganSelect').select2({
                placeholder: "-- Pilih Data --",
                allowClear: true
            });
        }

        // Switch Lembaga (Reload page with parameter id_lembaga)
        $('#selectLembagaSwitch').on('change', function() {
            var selectedLg = $(this).val();
            var baseUrl = '<?php echo url("surat/mutasi_keluar_siswa") ?>';
            <?php if (!empty($row->id_surat_keluar)): ?>
                baseUrl += '/<?php echo $row->id_surat_keluar ?>';
            <?php endif; ?>
            window.location.href = baseUrl + '?id_lembaga=' + selectedLg;
        });

        // Handle TTD Digital radio toggle
        $('input[name="tipe_ttd"]').on('change', function() {
            if ($(this).val() === 'digital') {
                $('#wrapperUploadTtd').slideDown(200);
            } else {
                $('#wrapperUploadTtd').slideUp(200);
            }
        });

        // Handle Penandatangan Dynamic Jabatan Forms
        function renderJabatanForms() {
            const selectedVals = $('#penandatanganSelect').val() || [];
            const container = $('#containerFormJabatan');
            const wrapper = $('#wrapperFormJabatan');

            if (selectedVals.length === 0) {
                container.empty();
                wrapper.hide();
                return;
            }

            wrapper.show();

            const existingValues = {};
            container.find('.input-jabatan-field').each(function() {
                const ptkId = $(this).data('ptk-id');
                existingValues[ptkId] = $(this).val();
            });

            container.empty();

            selectedVals.forEach(function(ptkId) {
                const option = $('#penandatanganSelect option[value="' + ptkId + '"]');
                const namaPtk = option.data('nama') || 'Pejabat';
                const defaultJabatan = option.data('jabatan') || 'Kepala Sekolah';
                const currentVal = (existingValues[ptkId] !== undefined) ? existingValues[ptkId] : defaultJabatan;

                const html = `
                    <div class="col-md-6 item-jabatan-group" data-ptk-id="${ptkId}">
                        <div class="p-12 border radius-8 bg-white shadow-xs">
                            <label class="form-label fw-semibold text-primary-600 mb-1">
                                Jabatan untuk: <strong>${namaPtk}</strong> <span class="text-danger">*</span>
                            </label>
                            <input type="text" 
                                   name="jabatan_penandatangan[${ptkId}]" 
                                   class="form-control input-jabatan-field" 
                                   data-ptk-id="${ptkId}" 
                                   placeholder="Ketik Jabatan (misal: Kepala Sekolah)" 
                                   value="${currentVal}" 
                                   required>
                        </div>
                    </div>
                `;
                container.append(html);
            });
        }

        $('#penandatanganSelect').on('change', renderJabatanForms);
        renderJabatanForms();

        // Auto Generate Nomor Surat
        function generateNomorSurat() {
            var id_kode_surat = $('#kodeSelect').val();
            var tanggal_surat = $('#tanggalSurat').val();
            var exclude_id = '<?php echo @$row->id_surat_keluar ?: 0 ?>';

            if (!id_kode_surat) return;

            $.getJSON('<?php echo url("surat/get_next_nomor_ajax") ?>', {
                id_kode_surat: id_kode_surat,
                tanggal_surat: tanggal_surat,
                exclude_id: exclude_id
            }, function(res) {
                if (res.nomor_surat) {
                    $('#nomorSuratDisplay').val(res.nomor_surat);
                    $('#nomorSuratHidden').val(res.nomor_surat);
                    $('#nomorUrutHidden').val(res.nomor_urut);
                }
            });
        }

        $('#tanggalSurat, #kodeSelect').on('change', generateNomorSurat);
        generateNomorSurat();

        // Ketika Siswa Dipilih -> Ambil Data Lengkap & Nama Orang Tua
        $('#siswaSelect').on('change', function() {
            var opt = $(this).find(':selected');
            var id_siswa = $(this).val();

            if (!id_siswa) {
                $('#boxDetailSiswa').slideUp(200);
                return;
            }

            var nama = opt.data('nama') || '-';
            var nisn = opt.data('nisn') || '-';
            var rombel = opt.data('rombel') || '-';
            var tempat = opt.data('tempat') || '-';
            var tanggal = opt.data('tanggal') || '';
            var ortu = opt.data('ortu') || '';

            $('#previewNamaSiswa').text(nama);
            $('#previewNisnSiswa').text(nisn);
            $('#previewRombelSiswa').text(rombel);

            if (ortu && !$('#namaOrtuInput').val()) {
                $('#namaOrtuInput').val(ortu);
            }

            if (id_siswa) {
                $.getJSON('<?php echo url("surat/get_siswa_detail_ajax") ?>', { id_siswa: id_siswa }, function(res) {
                    if (res.success) {
                        $('#previewTtlSiswa').text(res.ttl_formatted);
                        if (res.nama_ortu && res.nama_ortu !== '-') {
                            $('#namaOrtuInput').val(res.nama_ortu);
                        }
                    } else {
                        $('#previewTtlSiswa').text(tempat + ', ' + tanggal);
                    }
                });
            }

            $('#boxDetailSiswa').slideDown(200);
        });

        if ($('#siswaSelect').val()) {
            $('#siswaSelect').trigger('change');
        }

        // Live Preview Modal Population
        $('#btnLivePreview').on('click', function() {
            // Validasi field wajib
            var idSiswa = $('#siswaSelect').val();
            var sekolahTujuan = $('#sekolahTujuanInput').val().trim();
            var namaOrtu = $('#namaOrtuInput').val().trim();

            if (!idSiswa) {
                alert('Silakan pilih Siswa terlebih dahulu!');
                $('#siswaSelect').select2('open');
                return;
            }

            if (!sekolahTujuan) {
                alert('Silakan isi Sekolah / Lembaga Tujuan Mutasi!');
                $('#sekolahTujuanInput').focus();
                return;
            }

            // Populate Kop
            var kopOpt = $('#kopSelect').find(':selected');
            $('#pvKopNaungan').text(kopOpt.data('naungan') || '');
            $('#pvKopNaungan2').text(kopOpt.data('naungan2') || '');
            $('#pvKopLembaga').text(kopOpt.data('lembaga') || '<?php echo htmlspecialchars($selected_lembaga ? $selected_lembaga->nama_lembaga : "") ?>');
            $('#pvKopSub').text(kopOpt.data('sub') || '');
            $('#pvKopAlamat').text(kopOpt.data('alamat') || '');
            $('#pvKopKontak').text(kopOpt.data('kontak') || '');
            if (kopOpt.data('logo')) $('#pvKopLogoLeft').attr('src', kopOpt.data('logo'));
            if (kopOpt.data('logo-kanan')) $('#pvKopLogoRight').attr('src', kopOpt.data('logo-kanan'));

            // Populate Nomor Surat
            var noSurat = $('#nomorSuratDisplay').val() || '.../.../...';
            $('#pvNomorSurat').text('Nomor : ' + noSurat);
            $('#pvFooterNomorSurat').text('Nomor: ' + noSurat);

            // Populate Siswa
            var sOpt = $('#siswaSelect').find(':selected');
            $('#pvNamaSiswa').text(sOpt.data('nama') || '-');
            $('#pvRombelSiswa').text(sOpt.data('rombel') || '-');
            $('#pvNisnSiswa').text(sOpt.data('nisn') || '-');
            $('#pvNamaOrtuSiswa').text(namaOrtu || sOpt.data('ortu') || '-');
            $('#pvTtlSiswa').text($('#previewTtlSiswa').text() || '-');

            // Populate Narasi Mutasi
            var lembagaAsal = $('#namaLembagaAsal').val() || '<?php echo htmlspecialchars($selected_lembaga ? $selected_lembaga->nama_lembaga : "") ?>';
            var alasanMutasi = $('#alasanMutasiInput').val().trim() || 'Permintaan Orang Tua';

            $('#pvNarasiLembagaAsal').text(lembagaAsal);
            $('#pvNarasiSekolahTujuan').text(sekolahTujuan);
            $('#pvNarasiAlasan').text(alasanMutasi);
            $('#pvPembukaLembaga').text(lembagaAsal);

            // Tanggal Surat
            var tglRaw = $('#tanggalSurat').val();
            if (tglRaw) {
                var d = new Date(tglRaw);
                var months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                var tglFmt = d.getDate() + ' ' + months[d.getMonth()] + ' ' + d.getFullYear();
                $('#pvTanggalSurat').text(tglFmt);
            }

            // Penandatangan
            var ptkVals = $('#penandatanganSelect').val() || [];
            if (ptkVals.length > 0) {
                var firstPtkId = ptkVals[0];
                var ptkOpt = $('#penandatanganSelect option[value="' + firstPtkId + '"]');
                var namaPtk = ptkOpt.data('nama') || '-';
                var niyPtk = ptkOpt.data('niy') || '-';
                var jabatanInput = $('.input-jabatan-field[data-ptk-id="' + firstPtkId + '"]').val() || 'Kepala Sekolah';

                $('#pvNamaPenandatangan').text(namaPtk);
                $('#pvNiyPenandatangan').text('NIY. ' + niyPtk);
                $('#pvJabatanPenandatangan').text(jabatanInput + ',');
                $('#pvPembukaJabatan').text(jabatanInput);
            }

            // TTD Digital Preview
            if ($('input[name="tipe_ttd"]:checked').val() === 'digital') {
                var fileInput = document.getElementById('fileTtdDigital');
                if (fileInput && fileInput.files && fileInput.files[0]) {
                    var reader = new FileReader();
                    reader.onload = function(e) {
                        $('#pvImgTtdDigital').attr('src', e.target.result).show();
                    }
                    reader.readAsDataURL(fileInput.files[0]);
                } else {
                    $('#pvImgTtdDigital').hide();
                }
            } else {
                $('#pvImgTtdDigital').hide();
            }

            $('#modalLivePreview').modal('show');
        });

        // Submit via Confirmation Button in Modal
        $('#btnConfirmSubmit').on('click', function() {
            $(this).prop('disabled', true).html('<iconify-icon icon="line-md:loading-loop" class="text-lg"></iconify-icon> Menyimpan...');
            $('#formMutasiSiswa').submit();
        });
    });
</script>
