<?php include viewPath('includes/header'); ?>
<?php
$info_auto = $auto_data['lembaga_info'] ?? [];
$init_rombels   = !empty($payload_edit['rombels'])   ? $payload_edit['rombels']   : ($auto_data['rombels'] ?? []);
$init_lampiran1 = !empty($payload_edit['lampiran1']) ? $payload_edit['lampiran1'] : ($auto_data['lampiran1'] ?? []);
$init_lampiran2 = !empty($payload_edit['lampiran2']) ? $payload_edit['lampiran2'] : ($auto_data['lampiran2'] ?? []);
$init_lampiran3 = !empty($payload_edit['lampiran3']) ? $payload_edit['lampiran3'] : ($auto_data['lampiran3'] ?? []);

$init_tp_text       = !empty($payload_edit['tahun_pelajaran_text']) ? $payload_edit['tahun_pelajaran_text'] : ($info_auto['tahun_pelajaran'] ?? (date('Y') . '/' . (date('Y') + 1)));
$init_semester_text = !empty($payload_edit['semester_text'])        ? $payload_edit['semester_text']        : 'SEMESTER 1 & 2';
$init_jab_header_1  = !empty($payload_edit['jabatan_header_1'])     ? $payload_edit['jabatan_header_1']     : ($info_auto['jabatan_header_1'] ?? 'KEPALA SEKOLAH MENENGAH PERTAMA (SMP)');
$init_jab_header_2  = !empty($payload_edit['jabatan_header_2'])     ? $payload_edit['jabatan_header_2']     : ($info_auto['jabatan_header_2'] ?? 'MIFTAHUL KHOER BOARDING SCHOOL');
$init_tentang       = !empty($payload_edit['tentang'])              ? $payload_edit['tentang']              : 'BEBAN KERJA GURU, TENAGA ADMINISTRASI DAN TUGAS TAMBAHAN PTK';
$init_ditetapkan_di = !empty($payload_edit['ditetapkan_di'])        ? $payload_edit['ditetapkan_di']        : ($info_auto['ditetapkan_di'] ?? 'Panjalu');
$init_tanggal_surat = !empty($surat_edit->tanggal_surat)            ? $surat_edit->tanggal_surat            : date('Y-m-d');

$init_menimbang = !empty($payload_edit['menimbang']) && is_array($payload_edit['menimbang']) ? $payload_edit['menimbang'] : [
    'Bahwa proses pembelajaran merupakan inti proses penyelenggaraan pendidikan pada satuan pendidikan;',
    'Bahwa untuk menjamin kelancaran proses pembelajaran perlu ditetapkan pembagian tugas pembelajaran dan tugas tambahan bagi guru.'
];

$init_mengingat = !empty($payload_edit['mengingat']) && is_array($payload_edit['mengingat'])
    ? $payload_edit['mengingat']
    : $default_mengingat_sk_beban;

$init_memperhatikan = !empty($payload_edit['memperhatikan']) ? (is_array($payload_edit['memperhatikan']) ? $payload_edit['memperhatikan'] : [$payload_edit['memperhatikan']]) : [
    'Kerangka dasar kurikulum Tingkat satuan Pendidikan',
    'Keputusan Hasil Rapat Dinas Dewan Guru dan Staff TU pada tanggal {tanggal_sk}'
];

$init_poin_pertama = !empty($payload_edit['poin_pertama']) ? $payload_edit['poin_pertama'] : 'Beban kerja guru semester 1 dan 2 tahun pelajaran {tahun_pelajaran} meliputi kewajiban tatap muka/mengajar dan tugas tambahan lainnya.';
$init_poin_kedua   = !empty($payload_edit['poin_kedua'])   ? $payload_edit['poin_kedua']   : 'Beban kerja guru tersebut tertuang dalam lampiran 1 dan merupakan bagian yang tak terpisahkan dari Keputusan ini.';
$init_poin_ketiga  = !empty($payload_edit['poin_ketiga'])  ? $payload_edit['poin_ketiga']  : 'Keputusan ini mulai berlaku pada saat ditetapkan.';

$init_tembusan = !empty($payload_edit['tembusan']) && is_array($payload_edit['tembusan'])
    ? $payload_edit['tembusan']
    : ($info_auto['tembusan_default'] ?? [
        'Kepala Dinas Pendidikan Kabupaten Ciamis',
        'Ketua Yayasan Miftahul Khoer El-Istohary',
        'Yang bersangkutan'
    ]);
?>

<div class="dashboard-main-body">
    <form action="<?php echo url('surat/sk_beban_kerja_simpan') ?>" method="post" id="formSkBebanKerja">
        <input type="hidden" name="id_surat_keluar" id="id_surat_keluar" value="<?php echo !empty($surat_edit) ? (int)$surat_edit->id_surat_keluar : '' ?>">
        <input type="hidden" name="rombels_json" id="rombels_json" value="">
        <input type="hidden" name="lampiran1_json" id="lampiran1_json" value="">
        <input type="hidden" name="lampiran2_json" id="lampiran2_json" value="">
        <input type="hidden" name="lampiran3_json" id="lampiran3_json" value="">

        <!-- Datalist PTK & Mapel untuk Autocomplete di Tabel Lampiran -->
        <datalist id="datalistPtk">
            <?php foreach ($ptk_list as $p): ?>
                <option value="<?php echo htmlspecialchars($p->nama_lengkap) ?>"></option>
            <?php endforeach; ?>
        </datalist>
        <datalist id="datalistMapel">
            <option value="Kepala Sekolah"></option>
            <?php foreach ($mapel_list as $m): ?>
                <option value="<?php echo htmlspecialchars($m->nama_mapel) ?>"></option>
            <?php endforeach; ?>
        </datalist>

        <div class="row gy-4">
            <!-- LEFT COLUMN: INPUT FORM & LAMPIRAN EDITOR -->
            <div class="col-lg-7">
                <div class="card radius-12 border">
                    <div class="card-header bg-primary-600 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h6 class="mb-0 text-white d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:clipboard-list-bold-duotone" class="text-xl"></iconify-icon>
                            <span><?php echo !empty($surat_edit) ? 'Edit SK Beban Kerja Guru, TAS & Tugas Tambahan PTK' : 'Form SK Beban Kerja Guru, TAS & Tugas Tambahan PTK' ?></span>
                        </h6>
                        <div class="d-flex align-items-center gap-2">
                            <a href="<?php echo url('surat/buat_otomatis?id_lembaga=' . (int)$id_lembaga) ?>" class="btn btn-sm btn-outline-light radius-8 d-flex align-items-center gap-1">
                                <iconify-icon icon="solar:arrow-left-linear"></iconify-icon> Kembali
                            </a>
                        </div>
                    </div>

                    <div class="card-body p-24">

                        <!-- 0. FILTER LEMBAGA (SMP / SMA) & SUMBER DATA PEMBELAJARAN -->
                        <div class="border border-primary-200 radius-8 p-16 mb-20 bg-primary-50">
                            <div class="d-flex justify-content-between align-items-center border-bottom border-primary-200 pb-8 mb-16 flex-wrap gap-2">
                                <h6 class="fw-bold text-sm text-primary-900 mb-0 d-flex align-items-center gap-2">
                                    <iconify-icon icon="solar:buildings-2-bold-duotone" class="text-lg text-primary-600"></iconify-icon>
                                    <span>Unit Lembaga (SMP / SMA) & Sumber Data Pembelajaran</span>
                                </h6>
                                <button type="button" id="btnReloadPembelajaran" class="btn btn-xs btn-primary-600 text-white radius-6 d-flex align-items-center gap-1 shadow-xs">
                                    <iconify-icon icon="solar:refresh-bold"></iconify-icon>
                                    <span>Muat Ulang dari Settingan Pembelajaran</span>
                                </button>
                            </div>
                            <div class="row gy-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold text-xs text-neutral-800">Pilih Lembaga Sekolah (SMP / SMA) <span class="text-danger">*</span></label>
                                    <select name="id_lembaga" id="id_lembaga" class="form-select radius-8 fw-bold text-primary-700" required>
                                        <?php foreach ($lembaga_sekolah_list as $l): ?>
                                            <option value="<?php echo $l->id_lembaga ?>" <?php echo ((int)$l->id_lembaga === (int)$id_lembaga) ? 'selected' : '' ?>>
                                                <?php echo htmlspecialchars($l->nama_lembaga) ?> (<?php echo htmlspecialchars($l->nama_lembaga_singkat) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-secondary-light d-block mt-1">Jika memilih SMP maka data Lampiran diambil khusus SMP; jika SMA maka khusus SMA.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold text-xs text-neutral-800">Sumber Settingan Tahun Pelajaran <span class="text-danger">*</span></label>
                                    <select name="id_tahun_pelajaran" id="id_tahun_pelajaran" class="form-select radius-8" required>
                                        <?php foreach ($tp_list as $tp): ?>
                                            <option value="<?php echo $tp->id_tahun_pelajaran ?>"
                                                    data-tp="<?php echo htmlspecialchars($tp->tahun_pelajaran) ?>"
                                                    <?php echo ((int)$tp->id_tahun_pelajaran === (int)$id_tahun_pelajaran) ? 'selected' : '' ?>>
                                                <?php echo htmlspecialchars($tp->tahun_pelajaran . ' - Semester ' . $tp->semester . ($tp->status === 'Aktif' ? ' (Aktif)' : '')) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold text-xs text-neutral-800">Teks Semester pada Judul SK</label>
                                    <input type="text" name="semester_text" id="input_semester_text" class="form-control radius-8" value="<?php echo htmlspecialchars($init_semester_text) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold text-xs text-neutral-800">Teks Tahun Pelajaran pada SK & Lampiran</label>
                                    <input type="text" name="tahun_pelajaran_text" id="input_tahun_pelajaran_text" class="form-control radius-8 fw-bold" value="<?php echo htmlspecialchars($init_tp_text) ?>" required>
                                </div>
                            </div>
                        </div>

                        <!-- 1. KOP & NOMOR SURAT -->
                        <div class="border radius-8 p-16 mb-20 bg-light-50">
                            <h6 class="fw-bold text-sm text-neutral-800 border-bottom pb-8 mb-16">1. Kop Surat & Nomor Keputusan</h6>
                            <div class="row gy-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold text-xs text-neutral-700">Pilih Kop Surat Lembaga</label>
                                    <select name="id_kop_surat" id="id_kop_surat" class="form-select radius-8" required>
                                        <?php foreach ($kop_list as $kp):
                                            $kp_json = htmlspecialchars(json_encode($kp), ENT_QUOTES, 'UTF-8');
                                        ?>
                                            <option value="<?php echo $kp->id_kop_surat ?>" data-kop='<?php echo $kp_json ?>' <?php echo ($selected_kop && (int)$selected_kop->id_kop_surat === (int)$kp->id_kop_surat) ? 'selected' : '' ?>>
                                                <?php echo htmlspecialchars($kp->nama_kop) ?> (<?php echo htmlspecialchars($kp->nama_lembaga) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold text-xs text-neutral-700">Kode & Format Nomor</label>
                                    <select name="id_kode_surat" id="id_kode_surat" class="form-select radius-8" required>
                                        <?php foreach ($kode_list as $kd): ?>
                                            <option value="<?php echo $kd->id_kode_surat ?>"
                                                    data-idlembaga="<?php echo (int)$kd->id_lembaga ?>"
                                                    data-format="<?php echo htmlspecialchars($kd->format_nomor) ?>"
                                                    data-kodejenis="<?php echo htmlspecialchars($kd->kode_jenis) ?>"
                                                    data-kodelembaga="<?php echo htmlspecialchars($kd->kode_lembaga) ?>"
                                                    data-lokasi="<?php echo htmlspecialchars($kd->lokasi) ?>"
                                                    <?php echo ($selected_kode && (int)$selected_kode->id_kode_surat === (int)$kd->id_kode_surat) ? 'selected' : '' ?>>
                                                <?php echo htmlspecialchars($kd->nama_lembaga) ?> - <?php echo htmlspecialchars($kd->kode_jenis) ?> (<?php echo htmlspecialchars($kd->nama_jenis) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label fw-semibold text-xs text-neutral-700">Nomor Urut</label>
                                    <input type="number" name="nomor_urut" id="nomor_urut" class="form-control radius-8" value="<?php echo (int)$nomor_urut ?>" required min="1">
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label fw-semibold text-xs text-neutral-700">Nomor Surat Keputusan</label>
                                    <input type="text" name="nomor_surat" id="nomor_surat" class="form-control radius-8 fw-bold text-primary-600" value="<?php echo !empty($surat_edit) ? htmlspecialchars($surat_edit->nomor_surat) : htmlspecialchars($info_auto['nomor_surat'] ?? ('01.001/SMPMK/VII/' . date('Y'))) ?>" required>
                                </div>
                            </div>
                        </div>

                        <!-- 2. JUDUL & KONSIDERAN (MENIMBANG, MENGINGAT, MEMPERHATIKAN) -->
                        <div class="border radius-8 p-16 mb-20 bg-light-50">
                            <h6 class="fw-bold text-sm text-neutral-800 border-bottom pb-8 mb-16">2. Judul & Konsideran SK (Menimbang, Mengingat, Memperhatikan)</h6>

                            <div class="row gy-3 mb-16">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold text-xs text-neutral-700">Judul Header Baris 1</label>
                                    <input type="text" name="jabatan_header_1" id="input_jabatan_header_1" class="form-control radius-8 text-xs fw-semibold" value="<?php echo htmlspecialchars($init_jab_header_1) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold text-xs text-neutral-700">Judul Header Baris 2</label>
                                    <input type="text" name="jabatan_header_2" id="input_jabatan_header_2" class="form-control radius-8 text-xs fw-semibold" value="<?php echo htmlspecialchars($init_jab_header_2) ?>" required>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label fw-semibold text-xs text-neutral-700">Tentang SK <span class="text-danger">*</span></label>
                                    <input type="text" name="tentang" id="input_tentang" class="form-control radius-8 fw-semibold" value="<?php echo htmlspecialchars($init_tentang) ?>" required>
                                </div>
                            </div>

                            <!-- MENIMBANG -->
                            <div class="mb-16">
                                <div class="d-flex justify-content-between align-items-center mb-8">
                                    <label class="form-label fw-semibold text-xs text-neutral-700 mb-0">Menimbang <span class="text-danger">*</span></label>
                                    <button type="button" id="btnAddMenimbang" class="btn btn-xs btn-outline-primary radius-6 d-flex align-items-center gap-1">
                                        <iconify-icon icon="solar:add-circle-bold"></iconify-icon> Tambah Poin Menimbang
                                    </button>
                                </div>
                                <div id="menimbangContainer" class="d-flex flex-column gap-2">
                                    <?php foreach ($init_menimbang as $idx => $m_item): ?>
                                        <div class="menimbang-item border radius-8 p-10 bg-white d-flex align-items-start gap-2 shadow-xs">
                                            <span class="badge bg-primary-50 text-primary-700 font-mono item-num-m mt-1"><?php echo ($idx + 1) ?>.</span>
                                            <textarea name="menimbang[]" class="form-control form-control-sm border-0 p-0 text-xs text-neutral-800 input-menimbang-text" rows="2" style="resize: vertical;"><?php echo htmlspecialchars($m_item) ?></textarea>
                                            <div class="d-flex flex-column gap-1">
                                                <button type="button" class="btn btn-xs btn-outline-secondary p-1 btn-move-up-m" title="Naikkan"><iconify-icon icon="solar:alt-arrow-up-linear"></iconify-icon></button>
                                                <button type="button" class="btn btn-xs btn-outline-secondary p-1 btn-move-down-m" title="Turunkan"><iconify-icon icon="solar:alt-arrow-down-linear"></iconify-icon></button>
                                                <button type="button" class="btn btn-xs btn-outline-danger p-1 btn-remove-item-m" title="Hapus"><iconify-icon icon="solar:trash-bin-trash-linear"></iconify-icon></button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- MENGINGAT -->
                            <div class="mb-16">
                                <div class="d-flex justify-content-between align-items-center mb-8 flex-wrap gap-2">
                                    <label class="form-label fw-semibold text-xs text-neutral-700 mb-0">Mengingat (Dasar Hukum SK) <span class="text-danger">*</span></label>
                                    <div class="d-flex gap-2">
                                        <button type="button" id="btnAddMengingatManual" class="btn btn-xs btn-outline-primary radius-6 d-flex align-items-center gap-1">
                                            <iconify-icon icon="solar:add-circle-bold"></iconify-icon> Tambah Manual
                                        </button>
                                        <button type="button" class="btn btn-xs btn-primary-600 radius-6 d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalDasarHukumChecklist">
                                            <iconify-icon icon="solar:checklist-bold-duotone"></iconify-icon> Pilih dari Master DB
                                        </button>
                                    </div>
                                </div>
                                <div id="mengingatContainer" class="d-flex flex-column gap-2" style="max-height: 320px; overflow-y: auto; padding-right: 4px;">
                                    <?php foreach ($init_mengingat as $idx => $mg_item): ?>
                                        <div class="mengingat-item border radius-8 p-10 bg-white d-flex align-items-start gap-2 shadow-xs">
                                            <span class="badge bg-neutral-100 text-neutral-700 font-mono item-num mt-1"><?php echo ($idx + 1) ?>.</span>
                                            <textarea name="mengingat[]" class="form-control form-control-sm border-0 p-0 text-xs text-neutral-800 input-mengingat-text" rows="2" style="resize: vertical;"><?php echo htmlspecialchars($mg_item) ?></textarea>
                                            <div class="d-flex flex-column gap-1">
                                                <button type="button" class="btn btn-xs btn-outline-secondary p-1 btn-move-up" title="Naikkan"><iconify-icon icon="solar:alt-arrow-up-linear"></iconify-icon></button>
                                                <button type="button" class="btn btn-xs btn-outline-secondary p-1 btn-move-down" title="Turunkan"><iconify-icon icon="solar:alt-arrow-down-linear"></iconify-icon></button>
                                                <button type="button" class="btn btn-xs btn-outline-danger p-1 btn-remove-item" title="Hapus"><iconify-icon icon="solar:trash-bin-trash-linear"></iconify-icon></button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- MEMPERHATIKAN -->
                            <div class="mb-0">
                                <div class="d-flex justify-content-between align-items-center mb-8">
                                    <label class="form-label fw-semibold text-xs text-neutral-700 mb-0">Memperhatikan <span class="text-danger">*</span></label>
                                    <button type="button" id="btnAddMemperhatikan" class="btn btn-xs btn-outline-primary radius-6 d-flex align-items-center gap-1">
                                        <iconify-icon icon="solar:add-circle-bold"></iconify-icon> Tambah Poin Memperhatikan
                                    </button>
                                </div>
                                <div id="memperhatikanContainer" class="d-flex flex-column gap-2">
                                    <?php foreach ($init_memperhatikan as $idx => $mp_item): ?>
                                        <div class="memperhatikan-item border radius-8 p-10 bg-white d-flex align-items-start gap-2 shadow-xs">
                                            <span class="badge bg-info-50 text-info-700 font-mono item-num-mp mt-1"><?php echo ($idx + 1) ?>.</span>
                                            <textarea name="memperhatikan[]" class="form-control form-control-sm border-0 p-0 text-xs text-neutral-800 input-memperhatikan-text" rows="2" style="resize: vertical;"><?php echo htmlspecialchars($mp_item) ?></textarea>
                                            <div class="d-flex flex-column gap-1">
                                                <button type="button" class="btn btn-xs btn-outline-danger p-1 btn-remove-item-mp" title="Hapus"><iconify-icon icon="solar:trash-bin-trash-linear"></iconify-icon></button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <small class="text-secondary-light">Gunakan <code>{tanggal_sk}</code> untuk menyisipkan tanggal SK secara otomatis.</small>
                            </div>
                        </div>

                        <!-- 3. MEMUTUSKAN (MENETAPKAN) & TEMBUSAN -->
                        <div class="border radius-8 p-16 mb-20 bg-light-50">
                            <h6 class="fw-bold text-sm text-neutral-800 border-bottom pb-8 mb-16">3. Amar Keputusan (MEMUTUSKAN) & Tembusan</h6>

                            <div class="mb-12">
                                <label class="form-label fw-semibold text-xs text-neutral-700">Pertama</label>
                                <textarea name="poin_pertama" id="input_poin_pertama" class="form-control radius-8 text-xs" rows="2"><?php echo htmlspecialchars($init_poin_pertama) ?></textarea>
                            </div>
                            <div class="mb-12">
                                <label class="form-label fw-semibold text-xs text-neutral-700">Kedua</label>
                                <textarea name="poin_kedua" id="input_poin_kedua" class="form-control radius-8 text-xs" rows="2"><?php echo htmlspecialchars($init_poin_kedua) ?></textarea>
                            </div>
                            <div class="mb-16">
                                <label class="form-label fw-semibold text-xs text-neutral-700">Ketiga</label>
                                <textarea name="poin_ketiga" id="input_poin_ketiga" class="form-control radius-8 text-xs" rows="1"><?php echo htmlspecialchars($init_poin_ketiga) ?></textarea>
                            </div>

                            <!-- TEMBUSAN -->
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-8">
                                    <label class="form-label fw-semibold text-xs text-neutral-700 mb-0">Tembusan</label>
                                    <button type="button" id="btnAddTembusan" class="btn btn-xs btn-outline-primary radius-6 d-flex align-items-center gap-1">
                                        <iconify-icon icon="solar:add-circle-bold"></iconify-icon> Tambah Tembusan
                                    </button>
                                </div>
                                <div id="tembusanContainer" class="d-flex flex-column gap-2">
                                    <?php foreach ($init_tembusan as $idx => $tb_item): ?>
                                        <div class="tembusan-item d-flex align-items-center gap-2">
                                            <span class="badge bg-neutral-200 text-neutral-800 item-num-tb"><?php echo ($idx + 1) ?>.</span>
                                            <input type="text" name="tembusan[]" class="form-control form-control-sm radius-6 text-xs input-tembusan-text" value="<?php echo htmlspecialchars($tb_item) ?>">
                                            <button type="button" class="btn btn-xs btn-outline-danger p-1 btn-remove-tb" title="Hapus"><iconify-icon icon="solar:trash-bin-trash-linear"></iconify-icon></button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <!-- 4. LOKASI, TANGGAL & PENANDATANGAN -->
                        <div class="border radius-8 p-16 mb-20 bg-light-50">
                            <h6 class="fw-bold text-sm text-neutral-800 border-bottom pb-8 mb-16">4. Lokasi, Tanggal & Pejabat Penandatangan</h6>
                            <div class="row gy-3">
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold text-xs text-neutral-700">Ditetapkan di</label>
                                    <input type="text" name="ditetapkan_di" id="input_ditetapkan_di" class="form-control radius-8" value="<?php echo htmlspecialchars($init_ditetapkan_di) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold text-xs text-neutral-700">Tanggal SK</label>
                                    <input type="date" name="tanggal_surat" id="input_tanggal_surat" class="form-control radius-8" value="<?php echo htmlspecialchars($init_tanggal_surat) ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold text-xs text-neutral-700">Pejabat Penandatangan (Kepala Sekolah)</label>
                                    <select name="id_ptk_penandatangan" id="id_ptk_penandatangan" class="form-select radius-8" required>
                                        <?php
                                        $target_ttd_id = !empty($payload_edit['id_ptk_penandatangan'])
                                            ? (int)$payload_edit['id_ptk_penandatangan']
                                            : (int)($info_auto['id_ptk_kepsek'] ?? 12);
                                        foreach ($ptk_list as $ptk):
                                            $is_selected = ((int)$ptk->id_ptk === $target_ttd_id);
                                        ?>
                                            <option value="<?php echo $ptk->id_ptk ?>"
                                                    data-nama-upper="<?php echo htmlspecialchars($ptk->nama_lengkap_upper) ?>"
                                                    data-nama-normal="<?php echo htmlspecialchars($ptk->nama_lengkap) ?>"
                                                    data-niy="<?php echo htmlspecialchars($ptk->niy_formatted) ?>"
                                                    <?php echo $is_selected ? 'selected' : '' ?>>
                                                <?php echo htmlspecialchars($ptk->nama_lengkap) ?> (NIY. <?php echo htmlspecialchars($ptk->niy_formatted) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-semibold text-xs text-neutral-700">Jabatan Penandatangan</label>
                                    <input type="text" name="jabatan_penandatangan" id="input_jabatan_penandatangan" class="form-control radius-8" value="<?php echo !empty($surat_edit->penandatangan_jabatan) ? htmlspecialchars($surat_edit->penandatangan_jabatan) : 'Kepala Sekolah' ?>" required>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label fw-semibold text-xs text-neutral-700">Tipe Tanda Tangan</label>
                                    <div class="d-flex gap-4">
                                        <?php $tipe_ttd_val = !empty($surat_edit) ? $surat_edit->tipe_ttd : 'basah'; ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="tipe_ttd" id="ttdBasah" value="basah" <?php echo ($tipe_ttd_val === 'basah') ? 'checked' : '' ?>>
                                            <label class="form-check-label text-sm" for="ttdBasah">TTD Basah (Kosong untuk Cap Manual)</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="tipe_ttd" id="ttdDigital" value="digital" <?php echo ($tipe_ttd_val === 'digital') ? 'checked' : '' ?>>
                                            <label class="form-check-label text-sm" for="ttdDigital">TTD Digital & Stempel Overlay</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 5. DATA 3 LAMPIRAN SK (OTOMATIS DARI PEMBELAJARAN & DAPAT DIEDIT) -->
                        <div class="border radius-8 p-16 mb-24 bg-white shadow-xs">
                            <div class="d-flex justify-content-between align-items-center border-bottom pb-10 mb-16 flex-wrap gap-2">
                                <div>
                                    <h6 class="fw-bold text-sm text-neutral-900 mb-1">5. Data Lampiran 1, Lampiran 2 & Lampiran 3</h6>
                                    <p class="text-xs text-secondary-light mb-0">Data di bawah ini diambil otomatis dari settingan Pembelajaran lembaga terpilih dan dapat Anda sesuaikan sebelum dicetak.</p>
                                </div>
                            </div>

                            <!-- Nav Tabs Lampiran -->
                            <ul class="nav nav-pills mb-16 gap-2" id="lampiranTabs" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active py-8 px-14 radius-8 text-xs fw-bold d-flex align-items-center gap-1" id="tab-l1-btn" data-bs-toggle="pill" data-bs-target="#pane-lampiran1" type="button" role="tab">
                                        <iconify-icon icon="solar:notebook-bookmark-bold"></iconify-icon>
                                        <span>Lampiran 1: Beban Kerja Guru (<span id="badgeCountL1">0</span>)</span>
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link py-8 px-14 radius-8 text-xs fw-bold d-flex align-items-center gap-1" id="tab-l2-btn" data-bs-toggle="pill" data-bs-target="#pane-lampiran2" type="button" role="tab">
                                        <iconify-icon icon="solar:users-group-rounded-bold"></iconify-icon>
                                        <span>Lampiran 2: Tugas TAS (<span id="badgeCountL2">0</span>)</span>
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link py-8 px-14 radius-8 text-xs fw-bold d-flex align-items-center gap-1" id="tab-l3-btn" data-bs-toggle="pill" data-bs-target="#pane-lampiran3" type="button" role="tab">
                                        <iconify-icon icon="solar:medal-ribbons-star-bold"></iconify-icon>
                                        <span>Lampiran 3: Tugas Tambahan & Wali Kelas (<span id="badgeCountL3">0</span>)</span>
                                    </button>
                                </li>
                            </ul>

                            <div class="tab-content">
                                <!-- TAB 1: LAMPIRAN 1 (BEBAN KERJA GURU) -->
                                <div class="tab-pane fade show active" id="pane-lampiran1" role="tabpanel">
                                    <div class="d-flex justify-content-between align-items-center mb-10 flex-wrap gap-2">
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <button type="button" id="btnToggleRombelLabel" class="btn btn-xs btn-outline-secondary radius-6">
                                                Tampilkan Huruf (A/B) / Nama Rombel
                                            </button>
                                            <button type="button" id="btnFilterKepesantrenan" class="btn btn-xs btn-outline-warning radius-6">
                                                Hapus Baris Kepesantrenan
                                            </button>
                                        </div>
                                        <button type="button" id="btnAddRowL1" class="btn btn-xs btn-primary-600 text-white radius-6 d-flex align-items-center gap-1">
                                            <iconify-icon icon="solar:add-circle-bold"></iconify-icon> Tambah Baris Guru/Mapel
                                        </button>
                                    </div>
                                    <div class="table-responsive" style="max-height: 460px; overflow-y: auto;">
                                        <table class="table table-bordered table-sm align-middle text-xs mb-0" id="tableEditorL1">
                                            <thead class="bg-neutral-100 sticky-top" id="theadEditorL1"></thead>
                                            <tbody id="tbodyEditorL1"></tbody>
                                        </table>
                                    </div>
                                    <small class="text-secondary-light d-block mt-8">
                                        Tip: Jika <strong>Nama Guru</strong> pada baris berurutan ditulis sama persis, maka pada cetakan SK kolom <strong>NO</strong> dan <strong>NAMA GURU</strong> otomatis digabung sebagaimana format SK resmi.
                                    </small>
                                </div>

                                <!-- TAB 2: LAMPIRAN 2 (TENAGA ADMINISTRASI SEKOLAH) -->
                                <div class="tab-pane fade" id="pane-lampiran2" role="tabpanel">
                                    <div class="d-flex justify-content-between align-items-center mb-10">
                                        <span class="text-xs fw-semibold text-neutral-700">Daftar Pembagian Tugas Tenaga Administrasi Sekolah (TAS)</span>
                                        <button type="button" id="btnAddRowL2" class="btn btn-xs btn-primary-600 text-white radius-6 d-flex align-items-center gap-1">
                                            <iconify-icon icon="solar:add-circle-bold"></iconify-icon> Tambah Baris TAS
                                        </button>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-sm align-middle text-xs mb-0">
                                            <thead class="bg-neutral-100">
                                                <tr>
                                                    <th style="width: 40px;" class="text-center">NO</th>
                                                    <th>NAMA GURU / TAS</th>
                                                    <th>JABATAN</th>
                                                    <th style="width: 150px;">KETERANGAN</th>
                                                    <th style="width: 85px;" class="text-center">AKSI</th>
                                                </tr>
                                            </thead>
                                            <tbody id="tbodyEditorL2"></tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- TAB 3: LAMPIRAN 3 (TUGAS TAMBAHAN PTK & WALI KELAS) -->
                                <div class="tab-pane fade" id="pane-lampiran3" role="tabpanel">
                                    <div class="d-flex justify-content-between align-items-center mb-10">
                                        <span class="text-xs fw-semibold text-neutral-700">Daftar Pembagian Tugas Tambahan PTK & Wali Kelas</span>
                                        <button type="button" id="btnAddRowL3" class="btn btn-xs btn-primary-600 text-white radius-6 d-flex align-items-center gap-1">
                                            <iconify-icon icon="solar:add-circle-bold"></iconify-icon> Tambah Tugas Tambahan
                                        </button>
                                    </div>
                                    <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                                        <table class="table table-bordered table-sm align-middle text-xs mb-0">
                                            <thead class="bg-neutral-100 sticky-top">
                                                <tr>
                                                    <th style="width: 40px;" class="text-center">NO</th>
                                                    <th>NAMA GURU / PTK</th>
                                                    <th>JABATAN / TUGAS TAMBAHAN</th>
                                                    <th style="width: 150px;">KETERANGAN</th>
                                                    <th style="width: 85px;" class="text-center">AKSI</th>
                                                </tr>
                                            </thead>
                                            <tbody id="tbodyEditorL3"></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SUBMIT BUTTON -->
                        <div class="d-flex justify-content-end gap-2">
                            <a href="<?php echo url('surat/keluar') ?>" class="btn btn-outline-neutral-400 radius-8 px-20">Batal</a>
                            <button type="submit" class="btn btn-primary-600 text-white radius-8 px-24 fw-bold d-flex align-items-center gap-2 shadow-sm">
                                <iconify-icon icon="solar:diskette-bold" class="text-lg"></iconify-icon>
                                <span><?php echo !empty($surat_edit) ? 'Simpan Perubahan & Cetak SK' : 'Simpan & Cetak SK (5 Halaman)' ?></span>
                            </button>
                        </div>

                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: LIVE PREVIEW SIMULATION (SK UTAMA + LAMPIRAN 1, 2, 3) -->
            <div class="col-lg-5">
                <div class="card radius-12 border sticky-top" style="top: 80px; z-index: 10;">
                    <div class="card-header bg-neutral-800 text-white d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h6 class="mb-0 text-white text-sm d-flex align-items-center gap-2">
                            <iconify-icon icon="solar:eye-bold-duotone"></iconify-icon>
                            <span>Live Preview SK & 3 Lampiran</span>
                        </h6>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" id="btnMaximizePreview" class="btn btn-xs btn-primary-600 radius-6 d-flex align-items-center gap-1 shadow-xs">
                                <iconify-icon icon="solar:full-screen-bold-duotone"></iconify-icon> Maximize
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-16 overflow-auto" style="max-height: 82vh; background: #525659;">
                        <style>
                            .sk-preview-portrait {
                                width: 100%;
                                max-width: 520px;
                                min-height: 700px;
                                margin: 0 auto 24px auto;
                            }
                            .sk-preview-landscape-wrap {
                                width: 100%;
                                overflow-x: auto;
                                margin-bottom: 24px;
                            }
                            .sk-preview-landscape {
                                width: 100%;
                                min-width: 680px;
                                max-width: 1020px;
                                min-height: 440px;
                                margin: 0 auto;
                            }
                            #skPaperMax .sk-preview-portrait {
                                max-width: 660px;
                                min-height: 880px;
                                padding: 28px 32px !important;
                                font-size: 12px !important;
                            }
                            #skPaperMax .sk-preview-landscape {
                                max-width: 1040px;
                                min-width: 860px;
                                min-height: 560px;
                                padding: 24px 28px !important;
                                font-size: 11px !important;
                            }
                            .sk-orient-badge {
                                display: inline-flex;
                                align-items: center;
                                gap: 6px;
                                font-family: Arial, sans-serif;
                                font-size: 11px;
                                font-weight: 700;
                                padding: 4px 10px;
                                border-radius: 6px;
                                margin-bottom: 6px;
                                letter-spacing: 0.3px;
                            }
                        </style>
                        <div id="skFullPreviewContainer">
                            <!-- HALAMAN 1-2: SK UTAMA (PORTRAIT) -->
                            <div class="text-center">
                                <span class="sk-orient-badge bg-primary-600 text-white shadow-xs">
                                    📄 HALAMAN SK UTAMA — FORMAT PORTRAIT (A4)
                                </span>
                            </div>
                            <div class="bg-white p-20 shadow-lg radius-4 text-dark sk-preview-portrait" style="font-family: 'Times New Roman', Times, serif; font-size: 10.5px; line-height: 1.35; color: #000;">
                                <div id="pvKop" class="border-bottom border-dark pb-2 mb-3" style="border-bottom: 3px double #000 !important;"></div>

                                <div class="text-center mb-2">
                                    <div class="fw-bold text-uppercase" style="font-size: 12px;">SURAT KEPUTUSAN</div>
                                    <div class="fw-bold text-uppercase" style="font-size: 11px;" id="pvJabHeader1"></div>
                                    <div class="fw-bold text-uppercase" style="font-size: 11px;" id="pvJabHeader2"></div>
                                    <div class="mb-1" style="font-size: 10.5px;" id="pvNomorSurat"></div>
                                    <div class="fw-bold text-uppercase" style="font-size: 11px;">TENTANG</div>
                                    <div class="fw-bold text-uppercase" style="font-size: 11px;" id="pvTentang"></div>
                                    <div class="fw-bold text-uppercase" style="font-size: 11px;" id="pvSubTentang"></div>
                                </div>

                                <table style="width: 100%; border-collapse: collapse; margin-bottom: 10px;">
                                    <tr>
                                        <td style="width: 90px; vertical-align: top;">Menimbang</td>
                                        <td style="width: 12px; vertical-align: top;">:</td>
                                        <td style="vertical-align: top;" id="pvMenimbang"></td>
                                    </tr>
                                    <tr>
                                        <td style="vertical-align: top; padding-top: 4px;">Mengingat</td>
                                        <td style="vertical-align: top; padding-top: 4px;">:</td>
                                        <td style="vertical-align: top; padding-top: 4px;" id="pvMengingat"></td>
                                    </tr>
                                    <tr>
                                        <td style="vertical-align: top; padding-top: 4px;">Memperhatikan</td>
                                        <td style="vertical-align: top; padding-top: 4px;">:</td>
                                        <td style="vertical-align: top; padding-top: 4px;" id="pvMemperhatikan"></td>
                                    </tr>
                                </table>

                                <div class="text-center fw-bold mb-1" style="font-size: 11px;">MEMUTUSKAN</div>
                                <table style="width: 100%; border-collapse: collapse; margin-bottom: 12px;">
                                    <tr>
                                        <td style="width: 90px; vertical-align: top;">Menetapkan</td>
                                        <td style="width: 12px; vertical-align: top;">:</td>
                                        <td></td>
                                    </tr>
                                    <tr>
                                        <td style="vertical-align: top; font-weight: bold;">Pertama</td>
                                        <td style="vertical-align: top;">:</td>
                                        <td style="vertical-align: top; text-align: justify;" id="pvPertama"></td>
                                    </tr>
                                    <tr>
                                        <td style="vertical-align: top; font-weight: bold; padding-top: 3px;">Kedua</td>
                                        <td style="vertical-align: top; padding-top: 3px;">:</td>
                                        <td style="vertical-align: top; text-align: justify; padding-top: 3px;" id="pvKedua"></td>
                                    </tr>
                                    <tr>
                                        <td style="vertical-align: top; font-weight: bold; padding-top: 3px;">Ketiga</td>
                                        <td style="vertical-align: top; padding-top: 3px;">:</td>
                                        <td style="vertical-align: top; text-align: justify; padding-top: 3px;" id="pvKetiga"></td>
                                    </tr>
                                </table>

                                <div class="d-flex justify-content-end mt-3">
                                    <div style="width: 210px; text-align: left;">
                                        <table style="width: 100%; border-collapse: collapse;">
                                            <tr><td style="width: 75px;">Ditetapkan di</td><td style="width: 8px;">:</td><td id="pvDitetapkanDi"></td></tr>
                                            <tr><td>Tanggal</td><td>:</td><td id="pvTanggalSk"></td></tr>
                                        </table>
                                        <div class="mt-1" id="pvJabatanTtd">Kepala Sekolah</div>
                                        <div style="height: 42px;"></div>
                                        <div class="fw-bold" style="text-decoration: underline;" id="pvNamaTtd"></div>
                                        <div>NIY. <span id="pvNiyTtd"></span></div>
                                    </div>
                                </div>

                                <div class="mt-3" id="pvTembusanWrap"></div>
                            </div>

                            <!-- HALAMAN 3: LAMPIRAN 1 (LANDSCAPE PREVIEW) -->
                            <div class="text-center">
                                <span class="sk-orient-badge bg-success-600 text-white shadow-xs">
                                    📐 LAMPIRAN 1 (BEBAN KERJA GURU) — FORMAT LANDSCAPE (A4)
                                </span>
                            </div>
                            <div class="sk-preview-landscape-wrap">
                                <div class="bg-white p-16 shadow-lg radius-4 text-dark sk-preview-landscape" style="font-family: 'Times New Roman', Times, serif; font-size: 9.5px; line-height: 1.3; color: #000;">
                                    <div class="mb-2" id="pvHeaderL1"></div>
                                    <div class="text-center fw-bold mb-2">
                                        <div>PEMBAGIAN BEBAN KERJA GURU</div>
                                        <div id="pvTpTitleL1"></div>
                                    </div>
                                    <div class="table-responsive" id="pvTableWrapL1"></div>
                                    <div class="d-flex justify-content-end mt-3">
                                        <div style="width: 200px;" class="pvSignBlockLampiran"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- HALAMAN 4: LAMPIRAN 2 (LANDSCAPE PREVIEW) -->
                            <div class="text-center">
                                <span class="sk-orient-badge bg-success-600 text-white shadow-xs">
                                    📐 LAMPIRAN 2 (TENAGA ADMINISTRASI / TAS) — FORMAT LANDSCAPE (A4)
                                </span>
                            </div>
                            <div class="sk-preview-landscape-wrap">
                                <div class="bg-white p-16 shadow-lg radius-4 text-dark sk-preview-landscape" style="font-family: 'Times New Roman', Times, serif; font-size: 9.5px; line-height: 1.3; color: #000;">
                                    <div class="mb-2" id="pvHeaderL2"></div>
                                    <div class="text-center fw-bold mb-2">
                                        <div>PEMBAGIAN TUGAS TENAGA ADMINISTRASI SEKOLAH</div>
                                        <div id="pvTpTitleL2"></div>
                                    </div>
                                    <div id="pvTableWrapL2"></div>
                                    <div class="d-flex justify-content-end mt-3">
                                        <div style="width: 200px;" class="pvSignBlockLampiran"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- HALAMAN 5: LAMPIRAN 3 (LANDSCAPE PREVIEW) -->
                            <div class="text-center">
                                <span class="sk-orient-badge bg-success-600 text-white shadow-xs">
                                    📐 LAMPIRAN 3 (TUGAS TAMBAHAN PTK) — FORMAT LANDSCAPE (A4)
                                </span>
                            </div>
                            <div class="sk-preview-landscape-wrap mb-0">
                                <div class="bg-white p-16 shadow-lg radius-4 text-dark sk-preview-landscape" style="font-family: 'Times New Roman', Times, serif; font-size: 9.5px; line-height: 1.3; color: #000;">
                                    <div class="mb-2" id="pvHeaderL3"></div>
                                    <div class="text-center fw-bold mb-2">
                                        <div>PEMBAGIAN TUGAS TAMBAHAN PTK</div>
                                        <div id="pvTpTitleL3"></div>
                                    </div>
                                    <div id="pvTableWrapL3"></div>
                                    <div class="d-flex justify-content-end mt-3">
                                        <div style="width: 200px;" class="pvSignBlockLampiran"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- MODAL MAXIMIZE PREVIEW -->
<div class="modal fade" id="modalMaximizePreview" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-xl modal-dialog-scrollable" style="max-width: 1140px;">
        <div class="modal-content radius-12 border-0 shadow-lg">
            <div class="modal-header bg-neutral-900 text-white px-24 py-16">
                <h6 class="modal-title text-white d-flex align-items-center gap-2 mb-0">
                    <iconify-icon icon="solar:eye-bold-duotone" class="text-xl text-primary-400"></iconify-icon>
                    <span>Preview SK Beban Kerja Guru (Portrait) & 3 Lampiran (Landscape)</span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-24 bg-neutral-700">
                <div id="skPaperMax" class="mx-auto" style="max-width: 1060px;"></div>
            </div>
            <div class="modal-footer bg-white border-top px-24 py-16 d-flex justify-content-between align-items-center">
                <span class="text-sm text-neutral-700">SK Utama akan dicetak dalam format Portrait dan Lampiran 1–3 dalam format Landscape.</span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-neutral-400 radius-8 text-sm px-20" data-bs-dismiss="modal">Tutup Preview</button>
                    <button type="button" id="btnSubmitFromModal" class="btn btn-primary-600 text-white radius-8 text-sm px-24 fw-bold d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:diskette-bold"></iconify-icon>
                        <span>Simpan & Cetak SK</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- MODAL CHECKLIST DASAR HUKUM -->
<div class="modal fade" id="modalDasarHukumChecklist" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content radius-16 border-0 shadow">
            <div class="modal-header border-bottom px-24 py-16 bg-primary-600 text-white">
                <h6 class="modal-title fw-bold text-white">Pilih Dasar Hukum SK (Mengingat)</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-24">
                <div class="mb-16">
                    <div class="d-flex gap-2 align-items-center">
                        <div class="position-relative flex-grow-1">
                            <input type="text" id="searchDasarHukum" class="form-control ps-36 pe-36 radius-8" placeholder="Cari dasar hukum / regulasi / kategori secara realtime..." autocomplete="off">
                            <span class="position-absolute top-50 start-0 translate-middle-y ms-12 text-secondary-light d-flex align-items-center">
                                <iconify-icon icon="lucide:search" class="text-md"></iconify-icon>
                            </span>
                            <button type="button" id="btnClearSearchDH" class="btn btn-link position-absolute top-50 end-0 translate-middle-y me-8 p-0 text-secondary-light text-decoration-none d-none" title="Hapus pencarian">
                                <iconify-icon icon="lucide:x-circle" class="text-md"></iconify-icon>
                            </button>
                        </div>
                        <button type="button" id="btnToggleAddDH" class="btn btn-outline-primary d-inline-flex align-items-center gap-1 radius-8 px-12 py-8 text-sm flex-shrink-0" title="Tambah dasar hukum baru">
                            <iconify-icon icon="solar:add-circle-linear" class="text-base"></iconify-icon>
                            <span>Tambah Baru</span>
                        </button>
                    </div>

                    <!-- Inline Form Tambah Dasar Hukum Baru -->
                    <div id="boxAddDasarHukum" class="d-none border border-primary-200 radius-12 p-16 mt-12 bg-primary-50 shadow-xs">
                        <div class="d-flex justify-content-between align-items-center mb-12">
                            <h6 class="text-xs fw-bold text-primary-600 mb-0 d-flex align-items-center gap-1">
                                <iconify-icon icon="solar:add-circle-bold" class="text-sm"></iconify-icon> Tambah Dasar Hukum Baru
                            </h6>
                            <button type="button" class="btn-close btn-sm" id="btnCloseAddDH" aria-label="Tutup"></button>
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label text-xs fw-semibold mb-4 text-neutral-800">Kategori</label>
                                <select id="new_dh_kategori" class="form-select form-select-sm radius-8">
                                    <option value="Undang-Undang">Undang-Undang</option>
                                    <option value="Peraturan Pemerintah">Peraturan Pemerintah</option>
                                    <option value="Permendikbud">Permendikbud / Permen</option>
                                    <option value="SK Yayasan">SK Yayasan</option>
                                    <option value="Umum" selected>Umum</option>
                                </select>
                            </div>
                            <div class="col-md-8">
                                <label class="form-label text-xs fw-semibold mb-4 text-neutral-800">Judul / Rumusan Dasar Hukum <span class="text-danger">*</span></label>
                                <textarea id="new_dh_judul" rows="2" class="form-control form-control-sm radius-8" placeholder="Contoh: Undang-Undang Nomor ... Tahun ... tentang ..."></textarea>
                            </div>
                        </div>
                        <div class="d-flex justify-content-end gap-2 mt-12">
                            <button type="button" class="btn btn-xs btn-outline-neutral-500 radius-6 px-12" id="btnCancelAddDH">Batal</button>
                            <button type="button" class="btn btn-xs btn-primary-600 radius-6 px-16 d-flex align-items-center gap-1 text-white" id="btnSaveAddDH">
                                <iconify-icon icon="lucide:save"></iconify-icon> Simpan & Pilih Otomatis
                            </button>
                        </div>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-8 px-4 text-xs text-secondary-light">
                        <span id="countDasarHukumInfo">Menampilkan <?php echo count($dasar_hukum_list) ?> dasar hukum</span>
                        <span class="fst-italic">Ketik kata kunci untuk menyaring</span>
                    </div>
                </div>
                <div class="table-responsive" style="max-height: 400px; overflow-y: auto;">
                    <table class="table table-hover align-middle mb-0" id="tableDasarHukum">
                        <thead class="bg-light sticky-top">
                            <tr>
                                <th style="width: 40px;" class="text-center">#</th>
                                <th style="width: 140px;">Kategori</th>
                                <th>Dasar Hukum / Regulasi</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyDasarHukum">
                            <?php foreach ($dasar_hukum_list as $dh): ?>
                                <tr class="row-dh-item cursor-pointer">
                                    <td class="text-center">
                                        <input class="form-check-input chk-dh-item" type="checkbox" value="<?php echo htmlspecialchars($dh->judul) ?>">
                                    </td>
                                    <td><span class="badge bg-neutral-100 text-neutral-800 border dh-kategori"><?php echo htmlspecialchars($dh->kategori) ?></span></td>
                                    <td class="text-xs fw-medium text-neutral-800 dh-judul"><?php echo htmlspecialchars($dh->judul) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <tr id="rowNoResultDH" class="d-none">
                                <td colspan="3" class="text-center py-24 text-muted">
                                    <iconify-icon icon="lucide:search-x" class="text-2xl mb-4 text-neutral-400"></iconify-icon>
                                    <div class="text-xs text-secondary-light mb-8">Tidak ada dasar hukum yang cocok dengan pencarian "<span id="searchKeywordDH" class="fw-bold"></span>"</div>
                                    <button type="button" class="btn btn-xs btn-outline-primary radius-6 px-12 py-6 d-inline-flex align-items-center gap-1 btn-quick-add-dh">
                                        <iconify-icon icon="solar:add-circle-linear"></iconify-icon> Tambah Sebagai Dasar Hukum Baru
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-top px-24 py-16">
                <button type="button" class="btn btn-outline-neutral-400 radius-8 text-sm" data-bs-dismiss="modal">Batal</button>
                <button type="button" id="btnInsertDasarHukum" class="btn btn-primary-600 radius-8 text-sm px-20">Masukkan ke Daftar Mengingat</button>
            </div>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>

<script>
$(document).ready(function() {
    let stateRombels   = <?php echo json_encode($init_rombels) ?>;
    let stateLampiran1 = <?php echo json_encode($init_lampiran1) ?>;
    let stateLampiran2 = <?php echo json_encode($init_lampiran2) ?>;
    let stateLampiran3 = <?php echo json_encode($init_lampiran3) ?>;
    let useRombelFullName = false;

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    function formatTanggalIndoJS(dateStr) {
        if (!dateStr || dateStr === '0000-00-00' || dateStr === '-') return '-';
        const parts = String(dateStr).split('-');
        const bulanIndo = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        if (parts.length === 3) {
            const d = String(parseInt(parts[2], 10)).padStart(2, '0');
            const m = parseInt(parts[1], 10) - 1;
            const y = parts[0];
            if (m >= 0 && m < 12) {
                return d + ' ' + bulanIndo[m] + ' ' + y;
            }
        }
        return dateStr;
    }

    // Group rombels by tingkat_angka for 3-level header
    function groupRombelsByTingkat(rombels) {
        const groups = [];
        const map = {};
        rombels.forEach(function(rb) {
            const t = String(rb.tingkat_angka);
            if (!map[t]) {
                map[t] = { tingkat_angka: t, items: [] };
                groups.push(map[t]);
            }
            map[t].items.push(rb);
        });
        return groups;
    }

    // =========================================================================
    // RENDER EDITOR LAMPIRAN 1 (BEBAN KERJA GURU)
    // =========================================================================
    function renderEditorL1() {
        const groups = groupRombelsByTingkat(stateRombels);
        const totalRombelCols = Math.max(1, stateRombels.length);

        let thead = '<tr>';
        thead += '<th rowspan="3" class="text-center align-middle" style="width:36px;">NO</th>';
        thead += '<th rowspan="3" class="align-middle" style="min-width:180px;">NAMA GURU</th>';
        thead += '<th rowspan="3" class="align-middle" style="min-width:160px;">MATA PELAJARAN</th>';
        thead += '<th colspan="' + totalRombelCols + '" class="text-center">KELAS</th>';
        thead += '<th rowspan="3" class="text-center align-middle" style="width:62px;">TOTAL</th>';
        thead += '<th rowspan="3" class="text-center align-middle" style="width:75px;">AKSI</th>';
        thead += '</tr><tr>';

        if (groups.length > 0) {
            groups.forEach(function(g) {
                thead += '<th colspan="' + g.items.length + '" class="text-center py-1">' + escapeHtml(g.tingkat_angka) + '</th>';
            });
        } else {
            thead += '<th class="text-center">-</th>';
        }
        thead += '</tr><tr>';

        if (stateRombels.length > 0) {
            stateRombels.forEach(function(rb, rIdx) {
                thead += '<th class="text-center p-1" style="min-width:52px;" title="Rombel: ' + escapeHtml(rb.nama_tingkat + ' - ' + rb.nama_rombel) + '">';
                thead += '<input type="text" class="form-control form-control-sm text-center p-1 text-xs fw-bold input-rombel-label" data-ridx="' + rIdx + '" value="' + escapeHtml(rb.label || rb.kode_huruf || rb.nama_rombel) + '">';
                thead += '</th>';
            });
        } else {
            thead += '<th class="text-center">-</th>';
        }
        thead += '</tr>';
        $('#theadEditorL1').html(thead);

        let tbody = '';
        let teacherNo = 0;
        let prevTeacher = '';

        stateLampiran1.forEach(function(row, idx) {
            const currTeacher = String(row.nama_guru || '').trim();
            const isSameTeacher = (currTeacher !== '' && currTeacher.toLowerCase() === prevTeacher.toLowerCase());
            if (!isSameTeacher) {
                teacherNo++;
                prevTeacher = currTeacher;
            }

            let sumJam = 0;
            stateRombels.forEach(function(rb) {
                const v = parseInt((row.jam && row.jam[rb.key]) ? row.jam[rb.key] : 0, 10);
                if (!isNaN(v) && v > 0) sumJam += v;
            });
            const displayTotal = (sumJam > 0) ? sumJam : (row.total_manual !== undefined && row.total_manual !== '' ? row.total_manual : '');

            tbody += '<tr data-idx="' + idx + '">';
            tbody += '<td class="text-center fw-bold text-neutral-700">' + (isSameTeacher ? '' : teacherNo) + '</td>';
            tbody += '<td><input type="text" list="datalistPtk" class="form-control form-control-sm text-xs l1-nama" value="' + escapeHtml(row.nama_guru) + '" placeholder="Nama Guru..."></td>';
            tbody += '<td><input type="text" list="datalistMapel" class="form-control form-control-sm text-xs l1-mapel" value="' + escapeHtml(row.mapel) + '" placeholder="Mata Pelajaran..."></td>';

            if (stateRombels.length > 0) {
                stateRombels.forEach(function(rb) {
                    const jamVal = (row.jam && row.jam[rb.key] !== undefined && row.jam[rb.key] !== 0 && row.jam[rb.key] !== '0') ? row.jam[rb.key] : '';
                    tbody += '<td class="p-1"><input type="number" min="0" class="form-control form-control-sm text-center p-1 text-xs l1-jam" data-rkey="' + escapeHtml(rb.key) + '" value="' + escapeHtml(jamVal) + '"></td>';
                });
            } else {
                tbody += '<td class="text-center">-</td>';
            }

            tbody += '<td class="p-1"><input type="number" min="0" class="form-control form-control-sm text-center p-1 text-xs fw-bold l1-total" value="' + escapeHtml(displayTotal) + '" title="Otomatis dijumlahkan dari kelas, atau isi manual (misal 24 untuk Kepala Sekolah)"></td>';
            tbody += '<td class="text-center text-nowrap">';
            tbody += '<button type="button" class="btn btn-xs btn-outline-secondary p-1 me-1 btn-l1-up" title="Naik"><iconify-icon icon="solar:alt-arrow-up-linear"></iconify-icon></button>';
            tbody += '<button type="button" class="btn btn-xs btn-outline-secondary p-1 me-1 btn-l1-down" title="Turun"><iconify-icon icon="solar:alt-arrow-down-linear"></iconify-icon></button>';
            tbody += '<button type="button" class="btn btn-xs btn-outline-danger p-1 btn-l1-del" title="Hapus"><iconify-icon icon="solar:trash-bin-trash-linear"></iconify-icon></button>';
            tbody += '</td>';
            tbody += '</tr>';
        });

        $('#tbodyEditorL1').html(tbody);
        $('#badgeCountL1').text(stateLampiran1.length);
    }

    // =========================================================================
    // RENDER EDITOR LAMPIRAN 2 (TAS) & LAMPIRAN 3 (TUGAS TAMBAHAN)
    // =========================================================================
    function renderEditorL2() {
        let html = '';
        stateLampiran2.forEach(function(row, idx) {
            html += '<tr data-idx="' + idx + '">';
            html += '<td class="text-center fw-bold">' + (idx + 1) + '</td>';
            html += '<td><input type="text" list="datalistPtk" class="form-control form-control-sm text-xs l2-nama" value="' + escapeHtml(row.nama_guru) + '"></td>';
            html += '<td><input type="text" class="form-control form-control-sm text-xs l2-jabatan" value="' + escapeHtml(row.jabatan) + '"></td>';
            html += '<td><input type="text" class="form-control form-control-sm text-xs l2-ket" value="' + escapeHtml(row.keterangan || '') + '"></td>';
            html += '<td class="text-center text-nowrap">';
            html += '<button type="button" class="btn btn-xs btn-outline-secondary p-1 me-1 btn-l2-up"><iconify-icon icon="solar:alt-arrow-up-linear"></iconify-icon></button>';
            html += '<button type="button" class="btn btn-xs btn-outline-secondary p-1 me-1 btn-l2-down"><iconify-icon icon="solar:alt-arrow-down-linear"></iconify-icon></button>';
            html += '<button type="button" class="btn btn-xs btn-outline-danger p-1 btn-l2-del"><iconify-icon icon="solar:trash-bin-trash-linear"></iconify-icon></button>';
            html += '</td></tr>';
        });
        $('#tbodyEditorL2').html(html);
        $('#badgeCountL2').text(stateLampiran2.length);
    }

    function renderEditorL3() {
        let html = '';
        stateLampiran3.forEach(function(row, idx) {
            html += '<tr data-idx="' + idx + '">';
            html += '<td class="text-center fw-bold">' + (idx + 1) + '</td>';
            html += '<td><input type="text" list="datalistPtk" class="form-control form-control-sm text-xs l3-nama" value="' + escapeHtml(row.nama_guru) + '"></td>';
            html += '<td><input type="text" class="form-control form-control-sm text-xs l3-jabatan" value="' + escapeHtml(row.jabatan) + '"></td>';
            html += '<td><input type="text" class="form-control form-control-sm text-xs l3-ket" value="' + escapeHtml(row.keterangan || '') + '"></td>';
            html += '<td class="text-center text-nowrap">';
            html += '<button type="button" class="btn btn-xs btn-outline-secondary p-1 me-1 btn-l3-up"><iconify-icon icon="solar:alt-arrow-up-linear"></iconify-icon></button>';
            html += '<button type="button" class="btn btn-xs btn-outline-secondary p-1 me-1 btn-l3-down"><iconify-icon icon="solar:alt-arrow-down-linear"></iconify-icon></button>';
            html += '<button type="button" class="btn btn-xs btn-outline-danger p-1 btn-l3-del"><iconify-icon icon="solar:trash-bin-trash-linear"></iconify-icon></button>';
            html += '</td></tr>';
        });
        $('#tbodyEditorL3').html(html);
        $('#badgeCountL3').text(stateLampiran3.length);
    }

    // Sync DOM inputs in Lampiran 1, 2, 3 to state arrays
    function syncStateFromEditor() {
        $('.input-rombel-label').each(function() {
            const rIdx = parseInt($(this).data('ridx'), 10);
            if (stateRombels[rIdx]) {
                stateRombels[rIdx].label = $(this).val().trim();
            }
        });

        const newL1 = [];
        $('#tbodyEditorL1 tr').each(function() {
            const $tr = $(this);
            const nama = $tr.find('.l1-nama').val() || '';
            const mapel = $tr.find('.l1-mapel').val() || '';
            const jam = {};
            let sum = 0;
            $tr.find('.l1-jam').each(function() {
                const rk = $(this).data('rkey');
                const v = $(this).val().trim();
                jam[rk] = v !== '' ? parseInt(v, 10) : '';
                if (v !== '' && !isNaN(parseInt(v, 10))) {
                    sum += parseInt(v, 10);
                }
            });
            let totalManual = $tr.find('.l1-total').val().trim();
            if (sum > 0) {
                $tr.find('.l1-total').val(sum);
                totalManual = sum;
            }
            newL1.push({
                nama_guru: nama,
                mapel: mapel,
                jam: jam,
                total_manual: totalManual
            });
        });
        stateLampiran1 = newL1;

        const newL2 = [];
        $('#tbodyEditorL2 tr').each(function() {
            newL2.push({
                nama_guru: $(this).find('.l2-nama').val() || '',
                jabatan: $(this).find('.l2-jabatan').val() || '',
                keterangan: $(this).find('.l2-ket').val() || ''
            });
        });
        stateLampiran2 = newL2;

        const newL3 = [];
        $('#tbodyEditorL3 tr').each(function() {
            newL3.push({
                nama_guru: $(this).find('.l3-nama').val() || '',
                jabatan: $(this).find('.l3-jabatan').val() || '',
                keterangan: $(this).find('.l3-ket').val() || ''
            });
        });
        stateLampiran3 = newL3;

        $('#rombels_json').val(JSON.stringify(stateRombels));
        $('#lampiran1_json').val(JSON.stringify(stateLampiran1));
        $('#lampiran2_json').val(JSON.stringify(stateLampiran2));
        $('#lampiran3_json').val(JSON.stringify(stateLampiran3));
    }

    // Event listeners on Lampiran editors
    $(document).on('input change', '#tableEditorL1 input, #tbodyEditorL2 input, #tbodyEditorL3 input', function() {
        syncStateFromEditor();
        // Update teacher numbers in L1
        let tNo = 0;
        let prevT = '';
        $('#tbodyEditorL1 tr').each(function() {
            const currT = ($(this).find('.l1-nama').val() || '').trim();
            const same = (currT !== '' && currT.toLowerCase() === prevT.toLowerCase());
            if (!same) {
                tNo++;
                prevT = currT;
            }
            $(this).find('td:first').text(same ? '' : tNo);
        });
        updateLivePreview();
    });

    $('#btnToggleRombelLabel').on('click', function() {
        useRombelFullName = !useRombelFullName;
        stateRombels.forEach(function(rb) {
            rb.label = useRombelFullName ? rb.nama_rombel : rb.kode_huruf;
        });
        renderEditorL1();
        syncStateFromEditor();
        updateLivePreview();
    });

    $('#btnFilterKepesantrenan').on('click', function() {
        syncStateFromEditor();
        stateLampiran1 = stateLampiran1.filter(function(r) {
            return String(r.mapel || '').toLowerCase().indexOf('kepesantrenan') === -1;
        });
        renderEditorL1();
        syncStateFromEditor();
        updateLivePreview();
    });

    $('#btnAddRowL1').on('click', function() {
        syncStateFromEditor();
        const emptyJam = {};
        stateRombels.forEach(function(rb) { emptyJam[rb.key] = ''; });
        stateLampiran1.push({ nama_guru: '', mapel: '', jam: emptyJam, total_manual: '' });
        renderEditorL1();
        syncStateFromEditor();
        updateLivePreview();
    });

    $(document).on('click', '.btn-l1-up', function() {
        syncStateFromEditor();
        const idx = parseInt($(this).closest('tr').data('idx'), 10);
        if (idx > 0) {
            const tmp = stateLampiran1[idx - 1];
            stateLampiran1[idx - 1] = stateLampiran1[idx];
            stateLampiran1[idx] = tmp;
            renderEditorL1();
            syncStateFromEditor();
            updateLivePreview();
        }
    });

    $(document).on('click', '.btn-l1-down', function() {
        syncStateFromEditor();
        const idx = parseInt($(this).closest('tr').data('idx'), 10);
        if (idx < stateLampiran1.length - 1) {
            const tmp = stateLampiran1[idx + 1];
            stateLampiran1[idx + 1] = stateLampiran1[idx];
            stateLampiran1[idx] = tmp;
            renderEditorL1();
            syncStateFromEditor();
            updateLivePreview();
        }
    });

    $(document).on('click', '.btn-l1-del', function() {
        syncStateFromEditor();
        const idx = parseInt($(this).closest('tr').data('idx'), 10);
        stateLampiran1.splice(idx, 1);
        renderEditorL1();
        syncStateFromEditor();
        updateLivePreview();
    });

    // Lampiran 2 buttons
    $('#btnAddRowL2').on('click', function() {
        syncStateFromEditor();
        stateLampiran2.push({ nama_guru: '', jabatan: '', keterangan: '' });
        renderEditorL2();
        syncStateFromEditor();
        updateLivePreview();
    });
    $(document).on('click', '.btn-l2-up', function() {
        syncStateFromEditor();
        const idx = parseInt($(this).closest('tr').data('idx'), 10);
        if (idx > 0) {
            const tmp = stateLampiran2[idx - 1];
            stateLampiran2[idx - 1] = stateLampiran2[idx];
            stateLampiran2[idx] = tmp;
            renderEditorL2();
            syncStateFromEditor();
            updateLivePreview();
        }
    });
    $(document).on('click', '.btn-l2-down', function() {
        syncStateFromEditor();
        const idx = parseInt($(this).closest('tr').data('idx'), 10);
        if (idx < stateLampiran2.length - 1) {
            const tmp = stateLampiran2[idx + 1];
            stateLampiran2[idx + 1] = stateLampiran2[idx];
            stateLampiran2[idx] = tmp;
            renderEditorL2();
            syncStateFromEditor();
            updateLivePreview();
        }
    });
    $(document).on('click', '.btn-l2-del', function() {
        syncStateFromEditor();
        const idx = parseInt($(this).closest('tr').data('idx'), 10);
        stateLampiran2.splice(idx, 1);
        renderEditorL2();
        syncStateFromEditor();
        updateLivePreview();
    });

    // Lampiran 3 buttons
    $('#btnAddRowL3').on('click', function() {
        syncStateFromEditor();
        stateLampiran3.push({ nama_guru: '', jabatan: '', keterangan: '' });
        renderEditorL3();
        syncStateFromEditor();
        updateLivePreview();
    });
    $(document).on('click', '.btn-l3-up', function() {
        syncStateFromEditor();
        const idx = parseInt($(this).closest('tr').data('idx'), 10);
        if (idx > 0) {
            const tmp = stateLampiran3[idx - 1];
            stateLampiran3[idx - 1] = stateLampiran3[idx];
            stateLampiran3[idx] = tmp;
            renderEditorL3();
            syncStateFromEditor();
            updateLivePreview();
        }
    });
    $(document).on('click', '.btn-l3-down', function() {
        syncStateFromEditor();
        const idx = parseInt($(this).closest('tr').data('idx'), 10);
        if (idx < stateLampiran3.length - 1) {
            const tmp = stateLampiran3[idx + 1];
            stateLampiran3[idx + 1] = stateLampiran3[idx];
            stateLampiran3[idx] = tmp;
            renderEditorL3();
            syncStateFromEditor();
            updateLivePreview();
        }
    });
    $(document).on('click', '.btn-l3-del', function() {
        syncStateFromEditor();
        const idx = parseInt($(this).closest('tr').data('idx'), 10);
        stateLampiran3.splice(idx, 1);
        renderEditorL3();
        syncStateFromEditor();
        updateLivePreview();
    });

    // =========================================================================
    // KONSIDERAN DYNAMIC LISTS (MENIMBANG, MENGINGAT, MEMPERHATIKAN, TEMBUSAN)
    // =========================================================================
    function renumberList(containerSel, badgeSel) {
        $(containerSel).find(badgeSel).each(function(i) {
            $(this).text((i + 1) + '.');
        });
        updateLivePreview();
    }

    $('#btnAddMenimbang').on('click', function() {
        const n = $('#menimbangContainer .menimbang-item').length + 1;
        $('#menimbangContainer').append(`
            <div class="menimbang-item border radius-8 p-10 bg-white d-flex align-items-start gap-2 shadow-xs">
                <span class="badge bg-primary-50 text-primary-700 font-mono item-num-m mt-1">${n}.</span>
                <textarea name="menimbang[]" class="form-control form-control-sm border-0 p-0 text-xs text-neutral-800 input-menimbang-text" rows="2"></textarea>
                <div class="d-flex flex-column gap-1">
                    <button type="button" class="btn btn-xs btn-outline-secondary p-1 btn-move-up-m"><iconify-icon icon="solar:alt-arrow-up-linear"></iconify-icon></button>
                    <button type="button" class="btn btn-xs btn-outline-secondary p-1 btn-move-down-m"><iconify-icon icon="solar:alt-arrow-down-linear"></iconify-icon></button>
                    <button type="button" class="btn btn-xs btn-outline-danger p-1 btn-remove-item-m"><iconify-icon icon="solar:trash-bin-trash-linear"></iconify-icon></button>
                </div>
            </div>
        `);
        renumberList('#menimbangContainer', '.item-num-m');
    });

    $(document).on('click', '.btn-move-up-m', function() {
        const item = $(this).closest('.menimbang-item');
        if (item.prev('.menimbang-item').length) {
            item.insertBefore(item.prev('.menimbang-item'));
            renumberList('#menimbangContainer', '.item-num-m');
        }
    });
    $(document).on('click', '.btn-move-down-m', function() {
        const item = $(this).closest('.menimbang-item');
        if (item.next('.menimbang-item').length) {
            item.insertAfter(item.next('.menimbang-item'));
            renumberList('#menimbangContainer', '.item-num-m');
        }
    });
    $(document).on('click', '.btn-remove-item-m', function() {
        if ($('#menimbangContainer .menimbang-item').length > 1) {
            $(this).closest('.menimbang-item').remove();
            renumberList('#menimbangContainer', '.item-num-m');
        }
    });

    $('#btnAddMengingatManual').on('click', function() {
        const n = $('#mengingatContainer .mengingat-item').length + 1;
        $('#mengingatContainer').append(`
            <div class="mengingat-item border radius-8 p-10 bg-white d-flex align-items-start gap-2 shadow-xs">
                <span class="badge bg-neutral-100 text-neutral-700 font-mono item-num mt-1">${n}.</span>
                <textarea name="mengingat[]" class="form-control form-control-sm border-0 p-0 text-xs text-neutral-800 input-mengingat-text" rows="2"></textarea>
                <div class="d-flex flex-column gap-1">
                    <button type="button" class="btn btn-xs btn-outline-secondary p-1 btn-move-up"><iconify-icon icon="solar:alt-arrow-up-linear"></iconify-icon></button>
                    <button type="button" class="btn btn-xs btn-outline-secondary p-1 btn-move-down"><iconify-icon icon="solar:alt-arrow-down-linear"></iconify-icon></button>
                    <button type="button" class="btn btn-xs btn-outline-danger p-1 btn-remove-item"><iconify-icon icon="solar:trash-bin-trash-linear"></iconify-icon></button>
                </div>
            </div>
        `);
        renumberList('#mengingatContainer', '.item-num');
    });

    $(document).on('click', '.btn-move-up', function() {
        const item = $(this).closest('.mengingat-item');
        if (item.prev('.mengingat-item').length) {
            item.insertBefore(item.prev('.mengingat-item'));
            renumberList('#mengingatContainer', '.item-num');
        }
    });
    $(document).on('click', '.btn-move-down', function() {
        const item = $(this).closest('.mengingat-item');
        if (item.next('.mengingat-item').length) {
            item.insertAfter(item.next('.mengingat-item'));
            renumberList('#mengingatContainer', '.item-num');
        }
    });
    $(document).on('click', '.btn-remove-item', function() {
        if ($('#mengingatContainer .mengingat-item').length > 1) {
            $(this).closest('.mengingat-item').remove();
            renumberList('#mengingatContainer', '.item-num');
        }
    });

    $('#btnInsertDasarHukum').on('click', function() {
        $('.chk-dh-item:checked').each(function() {
            const val = $(this).val();
            const n = $('#mengingatContainer .mengingat-item').length + 1;
            $('#mengingatContainer').append(`
                <div class="mengingat-item border radius-8 p-10 bg-white d-flex align-items-start gap-2 shadow-xs">
                    <span class="badge bg-neutral-100 text-neutral-700 font-mono item-num mt-1">${n}.</span>
                    <textarea name="mengingat[]" class="form-control form-control-sm border-0 p-0 text-xs text-neutral-800 input-mengingat-text" rows="2">${escapeHtml(val)}</textarea>
                    <div class="d-flex flex-column gap-1">
                        <button type="button" class="btn btn-xs btn-outline-secondary p-1 btn-move-up"><iconify-icon icon="solar:alt-arrow-up-linear"></iconify-icon></button>
                        <button type="button" class="btn btn-xs btn-outline-secondary p-1 btn-move-down"><iconify-icon icon="solar:alt-arrow-down-linear"></iconify-icon></button>
                        <button type="button" class="btn btn-xs btn-outline-danger p-1 btn-remove-item"><iconify-icon icon="solar:trash-bin-trash-linear"></iconify-icon></button>
                    </div>
                </div>
            `);
        });
        $('.chk-dh-item').prop('checked', false);
        $('#modalDasarHukumChecklist').modal('hide');
        renumberList('#mengingatContainer', '.item-num');
    });

    // Realtime Search Dasar Hukum di Modal
    $('#searchDasarHukum').on('input keyup', function() {
        const query = $(this).val().toLowerCase().trim();
        const totalDhCount = $('.row-dh-item').length;
        let visibleCount = 0;

        if (query.length > 0) {
            $('#btnClearSearchDH').removeClass('d-none');
        } else {
            $('#btnClearSearchDH').addClass('d-none');
        }

        $('.row-dh-item').each(function() {
            const kategori = $(this).find('.dh-kategori').text().toLowerCase();
            const judul = $(this).find('.dh-judul').text().toLowerCase();
            if (judul.includes(query) || kategori.includes(query)) {
                $(this).show();
                visibleCount++;
            } else {
                $(this).hide();
            }
        });

        if (visibleCount === 0) {
            $('#searchKeywordDH').text($('#searchDasarHukum').val());
            $('#rowNoResultDH').removeClass('d-none');
        } else {
            $('#rowNoResultDH').addClass('d-none');
        }

        $('#countDasarHukumInfo').text(`Menampilkan ${visibleCount} dari ${totalDhCount} dasar hukum`);
    });

    $('#btnClearSearchDH').on('click', function() {
        $('#searchDasarHukum').val('').trigger('input').focus();
    });

    $('#modalDasarHukumChecklist').on('shown.bs.modal', function() {
        $('#searchDasarHukum').focus();
    });

    $('#modalDasarHukumChecklist').on('hidden.bs.modal', function() {
        $('#searchDasarHukum').val('').trigger('input');
        $('#boxAddDasarHukum').addClass('d-none');
    });

    // Toggle Form Tambah Dasar Hukum
    $('#btnToggleAddDH').on('click', function() {
        const box = $('#boxAddDasarHukum');
        box.toggleClass('d-none');
        if (!box.hasClass('d-none')) {
            const currentSearch = $('#searchDasarHukum').val().trim();
            if (currentSearch && !$('#new_dh_judul').val().trim()) {
                $('#new_dh_judul').val(currentSearch);
            }
            $('#new_dh_judul').focus();
        }
    });

    $('#btnCloseAddDH, #btnCancelAddDH').on('click', function() {
        $('#boxAddDasarHukum').addClass('d-none');
    });

    $(document).on('click', '.btn-quick-add-dh', function() {
        $('#boxAddDasarHukum').removeClass('d-none');
        const currentSearch = $('#searchDasarHukum').val().trim();
        if (currentSearch) {
            $('#new_dh_judul').val(currentSearch);
        }
        $('#new_dh_judul').focus();
    });

    // Simpan Dasar Hukum Baru via AJAX
    $('#btnSaveAddDH').on('click', function() {
        const kategori = $('#new_dh_kategori').val();
        const judul = $('#new_dh_judul').val().trim();
        const btn = $(this);

        if (!judul) {
            alert('Silakan masukkan judul / rumusan dasar hukum terlebih dahulu.');
            $('#new_dh_judul').focus();
            return;
        }

        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Menyimpan...');

        $.ajax({
            url: '<?php echo url("surat/dasar_hukum_simpan") ?>',
            type: 'POST',
            data: {
                is_ajax: 1,
                kategori: kategori,
                judul: judul
            },
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html('<iconify-icon icon="lucide:save"></iconify-icon> Simpan & Pilih Otomatis');
                if (res && res.status === 'success') {
                    const rowHtml = `
                        <tr class="row-dh-item cursor-pointer table-success">
                            <td class="text-center">
                                <input class="form-check-input chk-dh-item" type="checkbox" value="${$('<div>').text(res.data.judul).html()}" checked>
                            </td>
                            <td><span class="badge bg-neutral-100 text-neutral-800 border dh-kategori">${$('<div>').text(res.data.kategori).html()}</span></td>
                            <td class="text-xs fw-medium text-neutral-800 dh-judul">${$('<div>').text(res.data.judul).html()}</td>
                        </tr>
                    `;
                    $('#tbodyDasarHukum').prepend(rowHtml);
                    setTimeout(function() {
                        $('#tbodyDasarHukum tr:first').removeClass('table-success');
                    }, 2000);

                    // Reset form & tutup box add
                    $('#new_dh_judul').val('');
                    $('#boxAddDasarHukum').addClass('d-none');

                    // Reset search input agar item baru terlihat
                    $('#searchDasarHukum').val('').trigger('input');

                    if (typeof toastr !== 'undefined') {
                        toastr.success(res.message || 'Dasar hukum berhasil ditambahkan dan dicentang!');
                    }
                } else {
                    alert(res.message || 'Gagal menyimpan dasar hukum');
                }
            },
            error: function(xhr, status, error) {
                btn.prop('disabled', false).html('<iconify-icon icon="lucide:save"></iconify-icon> Simpan & Pilih Otomatis');
                alert('Terjadi kesalahan jaringan saat menyimpan dasar hukum.');
            }
        });
    });

    // Klik baris tabel untuk toggle checkbox
    $(document).on('click', '.row-dh-item td:not(:first-child)', function(e) {
        if ($(e.target).is('input')) return;
        const chk = $(this).closest('tr').find('.chk-dh-item');
        chk.prop('checked', !chk.prop('checked'));
    });

    $('#btnAddMemperhatikan').on('click', function() {
        const n = $('#memperhatikanContainer .memperhatikan-item').length + 1;
        $('#memperhatikanContainer').append(`
            <div class="memperhatikan-item border radius-8 p-10 bg-white d-flex align-items-start gap-2 shadow-xs">
                <span class="badge bg-info-50 text-info-700 font-mono item-num-mp mt-1">${n}.</span>
                <textarea name="memperhatikan[]" class="form-control form-control-sm border-0 p-0 text-xs text-neutral-800 input-memperhatikan-text" rows="2"></textarea>
                <div class="d-flex flex-column gap-1">
                    <button type="button" class="btn btn-xs btn-outline-danger p-1 btn-remove-item-mp"><iconify-icon icon="solar:trash-bin-trash-linear"></iconify-icon></button>
                </div>
            </div>
        `);
        renumberList('#memperhatikanContainer', '.item-num-mp');
    });
    $(document).on('click', '.btn-remove-item-mp', function() {
        if ($('#memperhatikanContainer .memperhatikan-item').length > 1) {
            $(this).closest('.memperhatikan-item').remove();
            renumberList('#memperhatikanContainer', '.item-num-mp');
        }
    });

    $('#btnAddTembusan').on('click', function() {
        const n = $('#tembusanContainer .tembusan-item').length + 1;
        $('#tembusanContainer').append(`
            <div class="tembusan-item d-flex align-items-center gap-2">
                <span class="badge bg-neutral-200 text-neutral-800 item-num-tb">${n}.</span>
                <input type="text" name="tembusan[]" class="form-control form-control-sm radius-6 text-xs input-tembusan-text" value="">
                <button type="button" class="btn btn-xs btn-outline-danger p-1 btn-remove-tb"><iconify-icon icon="solar:trash-bin-trash-linear"></iconify-icon></button>
            </div>
        `);
        renumberList('#tembusanContainer', '.item-num-tb');
    });
    $(document).on('click', '.btn-remove-tb', function() {
        $(this).closest('.tembusan-item').remove();
        renumberList('#tembusanContainer', '.item-num-tb');
    });

    // =========================================================================
    // RELOAD DATA DARI PEMBELAJARAN SAAT GANTI LEMBAGA (SMP/SMA) ATAU TAHUN PELAJARAN
    // =========================================================================
    function fetchBebanKerjaByLembaga(updateMetaFields) {
        const idLembaga = $('#id_lembaga').val();
        const idTp = $('#id_tahun_pelajaran').val();
        const excludeId = $('#id_surat_keluar').val() || 0;

        $('#btnReloadPembelajaran').prop('disabled', true).find('span').text('Memuat Data...');
        $.getJSON("<?php echo url('surat/get_beban_kerja_data_ajax') ?>", {
            id_lembaga: idLembaga,
            id_tahun_pelajaran: idTp,
            exclude_id: excludeId
        }, function(res) {
            $('#btnReloadPembelajaran').prop('disabled', false).find('span').text('Muat Ulang dari Settingan Pembelajaran');
            if (res && res.status === 'success' && res.data) {
                const d = res.data;
                const info = d.lembaga_info || {};
                if (updateMetaFields) {
                    if (info.id_kop_surat) $('#id_kop_surat').val(info.id_kop_surat);
                    if (info.id_kode_surat) $('#id_kode_surat').val(info.id_kode_surat);
                    if (info.nomor_urut) $('#nomor_urut').val(info.nomor_urut);
                    if (info.nomor_surat) $('#nomor_surat').val(info.nomor_surat);
                    if (info.jabatan_header_1) $('#input_jabatan_header_1').val(info.jabatan_header_1);
                    if (info.jabatan_header_2) $('#input_jabatan_header_2').val(info.jabatan_header_2);
                    if (info.tahun_pelajaran) $('#input_tahun_pelajaran_text').val(info.tahun_pelajaran);
                    if (info.ditetapkan_di) $('#input_ditetapkan_di').val(info.ditetapkan_di);
                    if (info.id_ptk_kepsek) $('#id_ptk_penandatangan').val(info.id_ptk_kepsek);
                    if (info.tembusan_default && Array.isArray(info.tembusan_default)) {
                        $('#tembusanContainer').empty();
                        info.tembusan_default.forEach(function(tb, idx) {
                            $('#tembusanContainer').append(`
                                <div class="tembusan-item d-flex align-items-center gap-2">
                                    <span class="badge bg-neutral-200 text-neutral-800 item-num-tb">${idx + 1}.</span>
                                    <input type="text" name="tembusan[]" class="form-control form-control-sm radius-6 text-xs input-tembusan-text" value="${escapeHtml(tb)}">
                                    <button type="button" class="btn btn-xs btn-outline-danger p-1 btn-remove-tb"><iconify-icon icon="solar:trash-bin-trash-linear"></iconify-icon></button>
                                </div>
                            `);
                        });
                    }
                }
                stateRombels   = d.rombels || [];
                stateLampiran1 = d.lampiran1 || [];
                stateLampiran2 = d.lampiran2 || [];
                stateLampiran3 = d.lampiran3 || [];

                renderEditorL1();
                renderEditorL2();
                renderEditorL3();
                syncStateFromEditor();
                updateLivePreview();
            }
        });
    }

    $('#id_lembaga').on('change', function() {
        fetchBebanKerjaByLembaga(true);
    });

    $('#id_tahun_pelajaran').on('change', function() {
        const tpTxt = $('#id_tahun_pelajaran option:selected').data('tp');
        if (tpTxt) $('#input_tahun_pelajaran_text').val(tpTxt);
        fetchBebanKerjaByLembaga(false);
    });

    $('#btnReloadPembelajaran').on('click', function() {
        fetchBebanKerjaByLembaga(false);
    });

    // Nomor Surat Generator
    $('#id_kode_surat, #nomor_urut, #input_tanggal_surat').on('change input', function() {
        const opt = $('#id_kode_surat option:selected');
        const urut = String($('#nomor_urut').val() || '1').padStart(3, '0');
        const kodeJ = opt.data('kodejenis') || '01';
        const kodeL = opt.data('kodelembaga') || 'SMPMK';
        const lokasi = opt.data('lokasi') || 'PANJALU';
        const date = new Date($('#input_tanggal_surat').val() || Date.now());
        const romanMonths = ["I", "II", "III", "IV", "V", "VI", "VII", "VIII", "IX", "X", "XI", "XII"];
        const monthRoman = romanMonths[date.getMonth()] || 'VII';
        const year = date.getFullYear();

        let format = opt.data('format') || '{kode_jenis}.{nomor}/{kode_lembaga}/{bulan_romawi}/{tahun}';
        const formatted = format
            .replace(/{kode_jenis}/g, kodeJ)
            .replace(/{nomor}/g, urut)
            .replace(/{kode_lembaga}/g, kodeL)
            .replace(/{lokasi}/g, lokasi)
            .replace(/{bulan_romawi}/g, monthRoman)
            .replace(/{romawi}/g, monthRoman)
            .replace(/{tahun}/g, year);

        $('#nomor_surat').val(formatted);
        updateLivePreview();
    });

    // =========================================================================
    // LIVE PREVIEW GENERATOR (SK UTAMA + LAMPIRAN 1, 2, 3)
    // =========================================================================
    function updateKopPreview() {
        const selectedOpt = $('#id_kop_surat option:selected');
        const rawData = selectedOpt.data('kop');
        if (!rawData) return;
        let kop = rawData;
        if (typeof rawData === 'string') {
            try { kop = JSON.parse(rawData); } catch(e) { return; }
        }
        const logoUrl = kop.logo ? '<?php echo url('uploads/kop_logo/') ?>' + kop.logo : '<?php echo url('assets/images/logodc_round.png') ?>';
        const logoKananUrl = kop.logo_kanan ? '<?php echo url('uploads/kop_logo/') ?>' + kop.logo_kanan : '';
        const caseStyle = (kop.case_style === 'custom') ? 'none' : 'uppercase';

        let html = '<table style="width:100%; border-collapse:collapse; border:0;"><tr>';
        html += '<td style="width:55px; vertical-align:middle; text-align:left;"><img src="' + logoUrl + '" style="max-width:52px; max-height:52px;"></td>';
        html += '<td style="vertical-align:middle; text-align:center;">';
        if (kop.naungan) html += '<div style="font-size:10px; font-weight:bold; text-transform:' + caseStyle + ';">' + escapeHtml(kop.naungan) + '</div>';
        if (kop.naungan_2) html += '<div style="font-size:10px; font-weight:bold; text-transform:' + caseStyle + ';">' + escapeHtml(kop.naungan_2) + '</div>';
        if (kop.nama_lembaga) html += '<div style="font-size:12px; font-weight:bold; text-transform:' + caseStyle + ';">' + escapeHtml(kop.nama_lembaga) + '</div>';
        if (kop.sub_nama) html += '<div style="font-size:8.5px; font-weight:bold;">' + escapeHtml(kop.sub_nama) + '</div>';
        if (kop.alamat) html += '<div style="font-size:7.5px;">' + escapeHtml(kop.alamat) + '</div>';
        if (kop.kontak) html += '<div style="font-size:7.5px;">' + escapeHtml(kop.kontak) + '</div>';
        html += '</td>';
        html += '<td style="width:55px; vertical-align:middle; text-align:right;">';
        if (logoKananUrl) html += '<img src="' + logoKananUrl + '" style="max-width:52px; max-height:52px;">';
        html += '</td></tr></table>';
        $('#pvKop').html(html);
    }

    function buildNumberedTableHtml(items, addPunctuation) {
        if (!items.length) return '-';
        let html = '<table style="width:100%; border-collapse:collapse;">';
        items.forEach(function(txt, idx) {
            let finalTxt = txt;
            if (addPunctuation) {
                const clean = txt.replace(/[;.]+$/, '').trim();
                finalTxt = clean + (idx === items.length - 1 ? '.' : ';');
            }
            html += '<tr>';
            html += '<td style="width:18px; vertical-align:top; padding-bottom:2px;">' + (idx + 1) + '.</td>';
            html += '<td style="vertical-align:top; text-align:justify; padding-bottom:2px;">' + escapeHtml(finalTxt) + '</td>';
            html += '</tr>';
        });
        html += '</table>';
        return html;
    }

    function updateLivePreview() {
        updateKopPreview();

        const nomorSurat = $('#nomor_surat').val() || '';
        const tpText = $('#input_tahun_pelajaran_text').val() || '';
        const semText = $('#input_semester_text').val() || 'SEMESTER 1 & 2';
        const tentang = $('#input_tentang').val() || '';
        const tglSkIndo = formatTanggalIndoJS($('#input_tanggal_surat').val());
        const ditetapkanDi = $('#input_ditetapkan_di').val() || 'Panjalu';

        $('#pvJabHeader1').text($('#input_jabatan_header_1').val());
        $('#pvJabHeader2').text($('#input_jabatan_header_2').val());
        $('#pvNomorSurat').text('Nomor : ' + nomorSurat);
        $('#pvTentang').text(tentang);
        $('#pvSubTentang').text(semText + ' TAHUN PELAJARAN ' + tpText);

        // Menimbang
        const mItems = [];
        $('#menimbangContainer .input-menimbang-text').each(function() {
            const v = $(this).val().trim();
            if (v) mItems.push(v);
        });
        $('#pvMenimbang').html(buildNumberedTableHtml(mItems, true));

        // Mengingat
        const mgItems = [];
        $('#mengingatContainer .input-mengingat-text').each(function() {
            const v = $(this).val().trim();
            if (v) mgItems.push(v);
        });
        $('#pvMengingat').html(buildNumberedTableHtml(mgItems, false));

        // Memperhatikan
        const mpItems = [];
        $('#memperhatikanContainer .input-memperhatikan-text').each(function() {
            const v = $(this).val().trim().replace(/\{tanggal_sk\}/g, tglSkIndo);
            if (v) mpItems.push(v);
        });
        $('#pvMemperhatikan').html(buildNumberedTableHtml(mpItems, false));

        // Memutuskan
        $('#pvPertama').text(($('#input_poin_pertama').val() || '').replace(/\{tahun_pelajaran\}/g, tpText));
        $('#pvKedua').text(($('#input_poin_kedua').val() || '').replace(/\{tahun_pelajaran\}/g, tpText));
        $('#pvKetiga').text(($('#input_poin_ketiga').val() || '').replace(/\{tahun_pelajaran\}/g, tpText));

        // TTD
        $('#pvDitetapkanDi').text(ditetapkanDi);
        $('#pvTanggalSk').text(tglSkIndo);
        const ttdOpt = $('#id_ptk_penandatangan option:selected');
        const namaTtd = ttdOpt.data('nama-upper') || ttdOpt.text();
        const niyTtd = ttdOpt.data('niy') || '-';
        const jabTtd = $('#input_jabatan_penandatangan').val() || 'Kepala Sekolah';
        $('#pvJabatanTtd').text(jabTtd);
        $('#pvNamaTtd').text(namaTtd);
        $('#pvNiyTtd').text(niyTtd);

        // Tembusan
        const tbItems = [];
        $('#tembusanContainer .input-tembusan-text').each(function() {
            const v = $(this).val().trim();
            if (v) tbItems.push(v);
        });
        if (tbItems.length > 0) {
            let tbHtml = '<div>Tembusan:</div><ol class="mb-0 ps-3">';
            tbItems.forEach(function(t) { tbHtml += '<li>' + escapeHtml(t) + '</li>'; });
            tbHtml += '</ol>';
            $('#pvTembusanWrap').html(tbHtml);
        } else {
            $('#pvTembusanWrap').empty();
        }

        // Lampiran Headers
        const tentangFull = tentang + ' ' + semText + ' TAHUN PELAJARAN ' + tpText;
        [1, 2, 3].forEach(function(noLamp) {
            const hHtml = `
                <div class="fw-bold">LAMPIRAN ${noLamp} SURAT KEPUTUSAN KEPALA SEKOLAH</div>
                <table style="width:100%; border-collapse:collapse;">
                    <tr><td style="width:65px; vertical-align:top;">NOMOR</td><td style="width:10px; vertical-align:top;">:</td><td>${escapeHtml(nomorSurat)}</td></tr>
                    <tr><td style="vertical-align:top;">TENTANG</td><td style="vertical-align:top;">:</td><td>${escapeHtml(tentangFull)}</td></tr>
                </table>
            `;
            $('#pvHeaderL' + noLamp).html(hHtml);
            $('#pvTpTitleL' + noLamp).text('TAHUN PELAJARAN ' + tpText);
        });

        // Lampiran 1 Table Preview
        const groups = groupRombelsByTingkat(stateRombels);
        const totalCols = Math.max(1, stateRombels.length);
        let l1Html = '<table style="width:100%; border-collapse:collapse; border:1px solid #000; font-size:8.5px;">';
        l1Html += '<thead><tr>';
        l1Html += '<th rowspan="3" style="border:1px solid #000; padding:3px; text-align:center; width:25px;">NO</th>';
        l1Html += '<th rowspan="3" style="border:1px solid #000; padding:3px; text-align:center;">NAMA GURU</th>';
        l1Html += '<th rowspan="3" style="border:1px solid #000; padding:3px; text-align:center;">MATA PELAJARAN</th>';
        l1Html += '<th colspan="' + totalCols + '" style="border:1px solid #000; padding:3px; text-align:center;">KELAS</th>';
        l1Html += '<th rowspan="3" style="border:1px solid #000; padding:3px; text-align:center; width:38px;">TOTAL</th>';
        l1Html += '</tr><tr>';
        if (groups.length > 0) {
            groups.forEach(function(g) {
                l1Html += '<th colspan="' + g.items.length + '" style="border:1px solid #000; padding:2px; text-align:center;">' + escapeHtml(g.tingkat_angka) + '</th>';
            });
        } else {
            l1Html += '<th style="border:1px solid #000; padding:2px; text-align:center;">-</th>';
        }
        l1Html += '</tr><tr>';
        if (stateRombels.length > 0) {
            stateRombels.forEach(function(rb) {
                l1Html += '<th style="border:1px solid #000; padding:2px; text-align:center;">' + escapeHtml(rb.label || rb.kode_huruf) + '</th>';
            });
        } else {
            l1Html += '<th style="border:1px solid #000; padding:2px; text-align:center;">-</th>';
        }
        l1Html += '</tr></thead><tbody>';

        let tNo = 0;
        let prevT = '';
        stateLampiran1.forEach(function(r) {
            const currT = String(r.nama_guru || '').trim();
            const same = (currT !== '' && currT.toLowerCase() === prevT.toLowerCase());
            if (!same) {
                tNo++;
                prevT = currT;
            }
            let sum = 0;
            stateRombels.forEach(function(rb) {
                const v = parseInt((r.jam && r.jam[rb.key]) ? r.jam[rb.key] : 0, 10);
                if (!isNaN(v) && v > 0) sum += v;
            });
            const tot = sum > 0 ? sum : (r.total_manual || '');

            l1Html += '<tr>';
            l1Html += '<td style="border:1px solid #000; padding:2px 4px; text-align:center;">' + (same ? '' : tNo) + '</td>';
            l1Html += '<td style="border:1px solid #000; padding:2px 4px;">' + (same ? '' : escapeHtml(r.nama_guru)) + '</td>';
            l1Html += '<td style="border:1px solid #000; padding:2px 4px;">' + escapeHtml(r.mapel) + '</td>';
            if (stateRombels.length > 0) {
                stateRombels.forEach(function(rb) {
                    const v = (r.jam && r.jam[rb.key]) ? r.jam[rb.key] : '';
                    l1Html += '<td style="border:1px solid #000; padding:2px; text-align:center;">' + escapeHtml(v) + '</td>';
                });
            } else {
                l1Html += '<td style="border:1px solid #000; padding:2px; text-align:center;"></td>';
            }
            l1Html += '<td style="border:1px solid #000; padding:2px; text-align:center; font-weight:bold;">' + escapeHtml(tot) + '</td>';
            l1Html += '</tr>';
        });
        l1Html += '</tbody></table>';
        $('#pvTableWrapL1').html(l1Html);

        // Lampiran 2 & 3 Table Preview
        function buildSimpleTable(rows) {
            let h = '<table style="width:100%; border-collapse:collapse; border:1px solid #000; font-size:9px;">';
            h += '<thead><tr>';
            h += '<th style="border:1px solid #000; padding:3px; text-align:center; width:28px;">NO</th>';
            h += '<th style="border:1px solid #000; padding:3px; text-align:center;">NAMA GURU</th>';
            h += '<th style="border:1px solid #000; padding:3px; text-align:center;">JABATAN</th>';
            h += '<th style="border:1px solid #000; padding:3px; text-align:center;">KETERANGAN</th>';
            h += '</tr></thead><tbody>';
            rows.forEach(function(r, i) {
                h += '<tr>';
                h += '<td style="border:1px solid #000; padding:2px 4px; text-align:center;">' + (i + 1) + '</td>';
                h += '<td style="border:1px solid #000; padding:2px 4px;">' + escapeHtml(r.nama_guru) + '</td>';
                h += '<td style="border:1px solid #000; padding:2px 4px;">' + escapeHtml(r.jabatan) + '</td>';
                h += '<td style="border:1px solid #000; padding:2px 4px;">' + escapeHtml(r.keterangan || '') + '</td>';
                h += '</tr>';
            });
            h += '</tbody></table>';
            return h;
        }
        $('#pvTableWrapL2').html(buildSimpleTable(stateLampiran2));
        $('#pvTableWrapL3').html(buildSimpleTable(stateLampiran3));

        // Lampiran Signature Block
        const signHtml = `
            <div>${escapeHtml(ditetapkanDi)}, ${escapeHtml(tglSkIndo)}</div>
            <div>${escapeHtml(jabTtd)},</div>
            <div style="height:36px;"></div>
            <div class="fw-bold" style="text-decoration:underline;">${escapeHtml(namaTtd)}</div>
            <div>NIY. ${escapeHtml(niyTtd)}</div>
        `;
        $('.pvSignBlockLampiran').html(signHtml);
    }

    $(document).on('input change', '#formSkBebanKerja input, #formSkBebanKerja textarea, #formSkBebanKerja select', function() {
        updateLivePreview();
    });

    $('#btnMaximizePreview').on('click', function() {
        syncStateFromEditor();
        updateLivePreview();
        $('#skPaperMax').html($('#skFullPreviewContainer').html());
        $('#modalMaximizePreview').modal('show');
    });

    $('#btnSubmitFromModal').on('click', function() {
        $('#modalMaximizePreview').modal('hide');
        $('#formSkBebanKerja').submit();
    });

    $('#formSkBebanKerja').on('submit', function() {
        syncStateFromEditor();
    });

    // Initial render
    renderEditorL1();
    renderEditorL2();
    renderEditorL3();
    syncStateFromEditor();
    updateLivePreview();
});
</script>

