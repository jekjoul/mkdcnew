<?php 
include viewPath('includes/header'); 

$badge_kat = 'badge-kategori-umum';
if ($row->kategori === 'ujian') $badge_kat = 'badge-kategori-ujian';
elseif ($row->kategori === 'kokurikuler') $badge_kat = 'badge-kategori-kokurikuler';
elseif ($row->kategori === 'ekstrakurikuler') $badge_kat = 'badge-kategori-ekstrakurikuler';

$status_lower = strtolower((string)$row->status);
$badge_status = 'badge-status-berjalan';
if ($status_lower === 'draft') $badge_status = 'badge-status-draft';
elseif ($status_lower === 'selesai') $badge_status = 'badge-status-selesai';
elseif ($status_lower === 'aktif' || $status_lower === 'berjalan') $badge_status = 'badge-status-berjalan';

// Perhitungan untuk instrumen ujian jika kategori ujian
$total_mapel = !empty($instrumen_ujian) ? count($instrumen_ujian) : 0;
$kisi_terkumpul = 0;
$soal_terkumpul = 0;
$mapel_lengkap = 0;
$tingkat_list = [];

if ($row->kategori === 'ujian' && !empty($instrumen_ujian)) {
    foreach ($instrumen_ujian as $iu) {
        if ($iu->has_kisi) $kisi_terkumpul++;
        if ($iu->has_soal) $soal_terkumpul++;
        if ($iu->is_lengkap) $mapel_lengkap++;
        if (!in_array($iu->nama_tingkat, $tingkat_list, true)) {
            $tingkat_list[] = $iu->nama_tingkat;
        }
    }
}
$persen_kisi = $total_mapel > 0 ? round(($kisi_terkumpul / $total_mapel) * 100) : 0;
$persen_soal = $total_mapel > 0 ? round(($soal_terkumpul / $total_mapel) * 100) : 0;
$persen_lengkap = $total_mapel > 0 ? round(($mapel_lengkap / $total_mapel) * 100) : 0;

// Nama lembaga naungan untuk kepanitiaan ini
$nama_lembaga_naungan = '';
if (!empty($row->nama_lembaga)) {
    $nama_lembaga_naungan = $row->nama_lembaga . (!empty($row->nama_lembaga_singkat) ? ' (' . $row->nama_lembaga_singkat . ')' : '');
} elseif (!empty($id_lembaga_filter) && !empty($lembaga_list)) {
    foreach ($lembaga_list as $lem) {
        if ($lem->id_lembaga == $id_lembaga_filter) {
            $nama_lembaga_naungan = $lem->nama_lembaga . (!empty($lem->nama_lembaga_singkat) ? ' (' . $lem->nama_lembaga_singkat . ')' : '');
            break;
        }
    }
}

$has_sk = (!empty($row->id_surat_keluar) && !empty($row->sk_nomor_surat)) || (!empty($row->no_sk_manual));

// Perhitungan target pemenuhan dokumen
$total_target_dok = !empty($target_dokumen_status) ? count($target_dokumen_status) : 0;
$target_dok_terpenuhi = 0;
if (!empty($target_dokumen_status)) {
    foreach ($target_dokumen_status as $tds) {
        if ($tds->is_uploaded) $target_dok_terpenuhi++;
    }
}
$persen_dokumen = $total_target_dok > 0 ? round(($target_dok_terpenuhi / $total_target_dok) * 100) : (count($dokumen_list) > 0 ? 100 : 0);
?>

<style>
/* Custom Professional Tab Styling */
.kepanitiaan-tabs-wrapper {
    overflow-x: auto;
    white-space: nowrap;
    border-bottom: 2px solid #E5E7EB;
    background-color: #FAFAFA;
    padding: 6px 12px 0 12px;
}
.kepanitiaan-tabs-wrapper::-webkit-scrollbar {
    height: 4px;
}
.kepanitiaan-tabs-wrapper::-webkit-scrollbar-thumb {
    background: #D1D5DB;
    border-radius: 4px;
}
.kepanitiaan-nav-tabs {
    display: inline-flex;
    gap: 8px;
    margin-bottom: -2px;
    border: none !important;
}
.kepanitiaan-nav-tabs .nav-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 20px;
    font-size: 14px;
    font-weight: 600;
    color: #64748B;
    background: transparent;
    border: 1px solid transparent;
    border-bottom: 3px solid transparent !important;
    border-radius: 10px 10px 0 0;
    transition: all 0.2s ease-in-out;
    cursor: pointer;
    text-decoration: none;
}
.kepanitiaan-nav-tabs .nav-link:hover {
    color: #485EC4;
    background-color: #F1F5F9;
    border-bottom: 3px solid #CBD5E1 !important;
}
.kepanitiaan-nav-tabs .nav-link.active {
    color: #485EC4 !important;
    background-color: #FFFFFF !important;
    border-color: #E5E7EB #E5E7EB transparent #E5E7EB !important;
    border-bottom: 3px solid #485EC4 !important;
    box-shadow: 0 -2px 6px rgba(0, 0, 0, 0.03);
    font-weight: 700;
}
.kepanitiaan-nav-tabs .nav-link .tab-badge {
    font-size: 11px;
    padding: 3px 8px;
    border-radius: 12px;
    background: #E2E8F0;
    color: #475569;
    transition: all 0.2s ease;
}
.kepanitiaan-nav-tabs .nav-link.active .tab-badge {
    background: #EEF2FF;
    color: #485EC4;
    font-weight: 700;
}
</style>

<div class="dashboard-main-body">
    <!-- Header Overview Card -->
    <div class="card border-0 shadow-xs radius-16 mb-24 overflow-hidden bg-base">
        <div class="card-body p-24">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-20 border-bottom border-neutral-200">
                <div class="d-flex align-items-center gap-3">
                    <div class="w-56-px h-56-px radius-12 bg-primary-50 text-primary-600 d-flex align-items-center justify-content-center text-2xl flex-shrink-0">
                        <iconify-icon icon="solar:users-group-two-rounded-bold"></iconify-icon>
                    </div>
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                            <h5 class="fw-bold mb-0 text-neutral-800"><?php echo htmlspecialchars($row->nama_kepanitiaan); ?></h5>
                            <?php if (!empty($row->is_aktif_tp)): ?>
                                <span class="badge bg-success-50 text-success-main border border-success-200 radius-6 text-xs fw-bold d-inline-flex align-items-center gap-1">
                                    <iconify-icon icon="solar:check-circle-bold"></iconify-icon> TP Aktif
                                </span>
                            <?php else: ?>
                                <span class="badge bg-neutral-100 text-neutral-600 border border-neutral-300 radius-6 text-xs fw-semibold d-inline-flex align-items-center gap-1">
                                    <iconify-icon icon="solar:archive-linear"></iconify-icon> Arsip Periode
                                </span>
                            <?php endif; ?>
                            <span class="badge <?php echo $badge_kat; ?> radius-6 text-xs text-uppercase fw-semibold">
                                <?php echo htmlspecialchars($row->kategori . ($row->sub_jenis_ujian ? ' - ' . strtoupper($row->sub_jenis_ujian) : '')); ?>
                            </span>
                            <span class="badge <?php echo $badge_status; ?> radius-6 text-xs fw-semibold">
                                <?php echo ucfirst(htmlspecialchars($row->status)); ?>
                            </span>
                        </div>
                        <p class="text-secondary-light text-sm mb-0">
                            <span class="fw-medium text-neutral-700">Tahun Pelajaran:</span> <?php echo htmlspecialchars($row->tahun_pelajaran . ' ' . $row->semester); ?>
                            <?php if (!empty($row->nama_lembaga)): ?>
                                &bull; <span class="fw-medium text-neutral-700">Lembaga:</span> <?php echo htmlspecialchars($row->nama_lembaga); ?>
                            <?php endif; ?>
                            <?php if (!empty($row->tanggal_mulai)): ?>
                                &bull; <span class="fw-medium text-neutral-700">Periode:</span> <?php echo date('d M Y', strtotime($row->tanggal_mulai)); ?> s/d <?php echo (!empty($row->tanggal_selesai) ? date('d M Y', strtotime($row->tanggal_selesai)) : 'Selesai'); ?>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <?php if (!empty($is_admin) || hasPermissions('kepanitiaan_edit')): ?>
                        <a href="<?php echo url('kepanitiaan/edit/' . $row->id_kepanitiaan) ?>" class="btn btn-outline-primary radius-8 px-16 py-9 d-flex align-items-center gap-2">
                            <iconify-icon icon="lucide:edit" class="text-lg"></iconify-icon> Edit Metadata
                        </a>
                    <?php endif; ?>
                    <a href="<?php echo url('kepanitiaan') ?>" class="btn btn-neutral-200 text-neutral-700 radius-8 px-16 py-9 d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:arrow-left-linear" class="text-lg"></iconify-icon> Daftar
                    </a>
                </div>
            </div>

            <!-- Quick Metrics Row -->
            <div class="row g-3 mt-12">
                <div class="col-lg-3 col-sm-6">
                    <div class="p-16 radius-12 bg-neutral-50 border border-neutral-200 d-flex align-items-center gap-3">
                        <div class="w-44-px h-44-px radius-8 bg-primary-100 text-primary-600 d-flex align-items-center justify-content-center text-xl flex-shrink-0">
                            <iconify-icon icon="solar:user-id-bold"></iconify-icon>
                        </div>
                        <div>
                            <span class="text-xs text-secondary-light d-block">Total Panitia</span>
                            <h6 class="fw-bold mb-0 text-neutral-800"><?php echo count($anggota); ?> Orang</h6>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="p-16 radius-12 bg-neutral-50 border border-neutral-200 d-flex align-items-center gap-3">
                        <div class="w-44-px h-44-px radius-8 <?php echo ($persen_dokumen >= 100) ? 'bg-success-100 text-success-600' : 'bg-primary-100 text-primary-600'; ?> d-flex align-items-center justify-content-center text-xl flex-shrink-0">
                            <iconify-icon icon="solar:folder-with-files-bold"></iconify-icon>
                        </div>
                        <div class="flex-grow-1">
                            <span class="text-xs text-secondary-light d-block">Kelengkapan Dokumen</span>
                            <div class="d-flex align-items-baseline gap-2">
                                <h6 class="fw-bold mb-0 text-neutral-800"><?php echo $persen_dokumen; ?>%</h6>
                                <span class="text-xs text-secondary-light">(<?php echo $target_dok_terpenuhi; ?>/<?php echo $total_target_dok; ?> Target)</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="p-16 radius-12 bg-neutral-50 border border-neutral-200 d-flex align-items-center gap-3">
                        <div class="w-44-px h-44-px radius-8 <?php echo $has_sk ? 'bg-info-100 text-info-600' : 'bg-warning-100 text-warning-600'; ?> d-flex align-items-center justify-content-center text-xl flex-shrink-0">
                            <iconify-icon icon="solar:document-text-bold"></iconify-icon>
                        </div>
                        <div class="text-truncate">
                            <span class="text-xs text-secondary-light d-block">SK Penugasan</span>
                            <h6 class="fw-bold mb-0 text-neutral-800 text-truncate" style="max-width: 170px;" title="<?php echo htmlspecialchars($row->sk_nomor_surat ?: ($row->no_sk_manual ?: 'Belum Ada')); ?>">
                                <?php echo htmlspecialchars($row->sk_nomor_surat ?: ($row->no_sk_manual ?: 'Belum Diisi')); ?>
                            </h6>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-sm-6">
                    <div class="p-16 radius-12 bg-neutral-50 border border-neutral-200 d-flex align-items-center gap-3">
                        <div class="w-44-px h-44-px radius-8 bg-purple-100 text-purple-600 d-flex align-items-center justify-content-center text-xl flex-shrink-0">
                            <iconify-icon icon="solar:check-circle-bold"></iconify-icon>
                        </div>
                        <div>
                            <span class="text-xs text-secondary-light d-block"><?php echo ($row->kategori === 'ujian') ? 'Kelengkapan Soal & Kisi' : 'Status Pelaksanaan'; ?></span>
                            <h6 class="fw-bold mb-0 text-neutral-800"><?php echo ($row->kategori === 'ujian') ? $persen_lengkap . '% Lengkap' : $row->status; ?></h6>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Nav Tabs Section (Tampilan Tab Baru yang Sangat User-Friendly) -->
    <div class="card border-0 shadow-xs radius-16 overflow-hidden">
        <!-- Tab Bar Header -->
        <div class="kepanitiaan-tabs-wrapper">
            <ul class="nav kepanitiaan-nav-tabs" id="kepanitiaanTab" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="tab-anggota-btn" data-bs-toggle="pill" data-bs-target="#tab-anggota" type="button" role="tab">
                        <iconify-icon icon="solar:users-group-two-rounded-linear" class="text-lg"></iconify-icon>
                        <span>Susunan Anggota</span>
                        <span class="tab-badge"><?php echo count($anggota); ?></span>
                    </button>
                </li>
                <?php if ($row->kategori === 'ujian'): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-ujian-btn" data-bs-toggle="pill" data-bs-target="#tab-ujian" type="button" role="tab">
                            <iconify-icon icon="solar:clipboard-check-linear" class="text-lg"></iconify-icon>
                            <span>Kisi-Kisi &amp; Soal Ujian (Perangkat)</span>
                            <span class="tab-badge text-purple-700 bg-purple-50"><?php echo $persen_lengkap; ?>%</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-nilai-btn" data-bs-toggle="pill" data-bs-target="#tab-nilai" type="button" role="tab">
                            <iconify-icon icon="solar:chart-square-linear" class="text-lg"></iconify-icon>
                            <span>Rekap Nilai Asesmen</span>
                            <span class="tab-badge <?php echo (!empty($rekap_nilai['summary']['persen_keterisian_ats']) && $rekap_nilai['summary']['persen_keterisian_ats'] >= 100) ? 'bg-success-100 text-success-700' : 'bg-primary-50 text-primary-700'; ?>">
                                <?php echo !empty($rekap_nilai['summary']['persen_keterisian_ats']) ? $rekap_nilai['summary']['persen_keterisian_ats'] : 0; ?>% ATS
                            </span>
                        </button>
                    </li>
                <?php endif; ?>
                <?php if (!empty($kegiatan_relasi) || $row->kategori === 'kokurikuler' || $row->kategori === 'ekstrakurikuler'): ?>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-kegiatan-btn" data-bs-toggle="pill" data-bs-target="#tab-kegiatan" type="button" role="tab">
                            <iconify-icon icon="solar:medal-ribbons-star-bold" class="text-lg"></iconify-icon>
                            <span>Kegiatan Terkait</span>
                            <span class="tab-badge"><?php echo count($kegiatan_relasi); ?></span>
                        </button>
                    </li>
                <?php endif; ?>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-sk-btn" data-bs-toggle="pill" data-bs-target="#tab-sk" type="button" role="tab">
                        <iconify-icon icon="solar:document-text-linear" class="text-lg"></iconify-icon>
                        <span>Instrumen SK Penugasan</span>
                        <span class="tab-badge <?php echo $has_sk ? 'bg-success-100 text-success-700' : 'bg-warning-100 text-warning-700'; ?>">
                            <?php echo $has_sk ? 'Sudah Ada' : 'Belum Ada'; ?>
                        </span>
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-dokumen-btn" data-bs-toggle="pill" data-bs-target="#tab-dokumen" type="button" role="tab">
                        <iconify-icon icon="solar:folder-with-files-linear" class="text-lg"></iconify-icon>
                        <span>Instrumen Berkas Dokumen</span>
                        <span class="tab-badge <?php echo ($persen_dokumen >= 100) ? 'bg-success-100 text-success-700' : 'bg-primary-50 text-primary-700'; ?>">
                            <?php echo $persen_dokumen; ?>% (<?php echo count($dokumen_list); ?> Berkas)
                        </span>
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body p-24">
            <div class="tab-content" id="kepanitiaanTabContent">
                
                <!-- TAB 1: SUSUNAN ANGGOTA PANITIA -->
                <div class="tab-pane fade show active" id="tab-anggota" role="tabpanel">
                    <div class="d-flex align-items-center justify-content-between mb-20 flex-wrap gap-2">
                        <div>
                            <h6 class="text-base fw-bold mb-0">Struktur &amp; Susunan Anggota Panitia</h6>
                            <p class="text-xs text-secondary-light mb-0">Guru dan staf yang bertugas dalam kepanitiaan ini. Data ini otomatis muncul di profil arsip tugas tambahan masing-masing guru.</p>
                        </div>
                        <?php if (!empty($is_admin) || hasPermissions('kepanitiaan_edit')): ?>
                            <button type="button" class="btn btn-primary radius-8 px-16 py-9 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalTambahAnggota">
                                <iconify-icon icon="solar:user-plus-linear" class="text-lg"></iconify-icon>
                                <span>Tambah Anggota</span>
                            </button>
                        <?php endif; ?>
                    </div>

                    <div class="table-responsive">
                        <table class="table bordered-table mb-0">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 50px;">No</th>
                                    <th scope="col">Nama PTK / Guru</th>
                                    <th scope="col">Jabatan Panitia</th>
                                    <th scope="col">Keterangan / Tugas Khusus</th>
                                    <th scope="col">Kontak</th>
                                    <?php if (!empty($is_admin) || hasPermissions('kepanitiaan_edit')): ?>
                                        <th scope="col" class="text-center" style="width: 100px;">Aksi</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($anggota)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-32 text-secondary-light">
                                            <iconify-icon icon="solar:users-group-two-rounded-broken" class="text-4xl text-neutral-300 mb-8"></iconify-icon>
                                            <p class="mb-0">Belum ada anggota yang ditambahkan dalam kepanitiaan ini.</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php $no = 1; foreach ($anggota as $ag): 
                                        $foto = (!empty($ag->foto) && $ag->foto !== 'default.png') ? url('uploads/ptk_foto/' . $ag->foto) : $url->assets . 'images/user-grid/guru.png';
                                        $badge_jab = 'bg-primary-50 text-primary-600';
                                        if (in_array(strtolower($ag->jabatan), ['ketua', 'ketua panitia'])) $badge_jab = 'bg-danger-100 text-danger-700';
                                        elseif (in_array(strtolower($ag->jabatan), ['sekretaris', 'bendahara'])) $badge_jab = 'bg-info-100 text-info-700';
                                    ?>
                                        <tr>
                                            <td class="text-center"><?php echo $no++; ?></td>
                                            <td>
                                                <div class="d-flex align-items-center gap-3">
                                                    <img src="<?php echo $foto; ?>" alt="" class="w-40-px h-40-px rounded-circle object-fit-cover border">
                                                    <div>
                                                        <h6 class="text-sm fw-semibold mb-0">
                                                            <a href="<?php echo url('ptk/ptkView/' . $ag->id_ptk); ?>" class="text-neutral-800 hover-text-primary">
                                                                <?php echo ($ag->gelar_depan ? $ag->gelar_depan . ' ' : '') . $ag->nama_ptk . ($ag->gelar_belakang ? ', ' . $ag->gelar_belakang : ''); ?>
                                                            </a>
                                                        </h6>
                                                        <span class="text-xs text-secondary-light"><?php echo !empty($ag->niy) ? 'NIY: ' . $ag->niy : (!empty($ag->nik) ? 'NIK: ' . $ag->nik : '-'); ?></span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge <?php echo $badge_jab; ?> radius-6 px-12 py-6 fw-semibold text-xs">
                                                    <?php echo htmlspecialchars($ag->jabatan); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="text-sm text-neutral-700"><?php echo !empty($ag->keterangan) ? htmlspecialchars($ag->keterangan) : '-'; ?></span>
                                            </td>
                                            <td>
                                                <?php if (!empty($ag->telepon)): ?>
                                                    <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $ag->telepon); ?>" target="_blank" class="text-success text-xs d-inline-flex align-items-center gap-1">
                                                        <iconify-icon icon="tabler:brand-whatsapp-filled" class="text-base"></iconify-icon>
                                                        <?php echo htmlspecialchars($ag->telepon); ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-xs text-neutral-400">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <?php if (!empty($is_admin) || hasPermissions('kepanitiaan_edit')): ?>
                                                <td class="text-center">
                                                    <a href="<?php echo url('kepanitiaan/hapus_anggota/' . $ag->id_kepanitiaan_anggota); ?>" class="btn btn-sm btn-danger-100 text-danger-600 radius-8 p-6" onclick="return confirm('Hapus anggota ini dari kepanitiaan?')" title="Hapus Anggota">
                                                        <iconify-icon icon="solar:trash-bin-trash-bold" class="text-lg"></iconify-icon>
                                                    </a>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 2 (KHUSUS UJIAN): INSTRUMEN KISI-KISI & SOAL (HEMAT FILE DARI PERANGKAT PEMBELAJARAN) -->
                <?php if ($row->kategori === 'ujian'): ?>
                    <div class="tab-pane fade" id="tab-ujian" role="tabpanel">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-20">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                    <h6 class="text-base fw-bold mb-0">Instrumen Pemenuhan Berkas Asesmen / Ujian</h6>
                                    <?php if (!empty($nama_lembaga_naungan)): ?>
                                        <span class="badge bg-primary-100 text-primary-700 border border-primary-200 radius-6 px-10 py-5 text-xs fw-semibold d-inline-flex align-items-center gap-1">
                                            <iconify-icon icon="solar:buildings-2-bold" class="text-sm"></iconify-icon>
                                            Lembaga Naungan: <?php echo htmlspecialchars($nama_lembaga_naungan); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-xs text-secondary-light mb-0">
                                    <span class="badge bg-success-100 text-success-700 radius-4">Hemat File &amp; Otomatis</span> 
                                    Menampilkan daftar rombel dan tingkat khusus naungan lembaga <?php echo !empty($nama_lembaga_naungan) ? '<strong>(' . htmlspecialchars($nama_lembaga_naungan) . ')</strong>' : ''; ?>. Berkas Kisi-Kisi dan Naskah Soal tersinkronisasi langsung dari modul <strong>Perangkat Pembelajaran</strong>.
                                </p>
                            </div>
                            <?php if (empty($row->id_lembaga) && !empty($lembaga_list)): ?>
                                <!-- Pilihan Switcher Lembaga jika kepanitiaan bersifat multi-lembaga / umum -->
                                <div class="d-flex align-items-center gap-2">
                                    <span class="text-xs text-secondary-light fw-medium">Lembaga:</span>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="<?php echo url('kepanitiaan/detail/' . $row->id_kepanitiaan . '?lembaga_ujian=1'); ?>" class="btn <?php echo ($id_lembaga_filter == 1) ? 'btn-primary' : 'btn-outline-primary'; ?> radius-6 text-xs px-12">
                                            SMP (VII - IX)
                                        </a>
                                        <a href="<?php echo url('kepanitiaan/detail/' . $row->id_kepanitiaan . '?lembaga_ujian=2'); ?>" class="btn <?php echo ($id_lembaga_filter == 2) ? 'btn-primary' : 'btn-outline-primary'; ?> radius-6 text-xs px-12">
                                            SMA (X - XII)
                                        </a>
                                        <a href="<?php echo url('kepanitiaan/detail/' . $row->id_kepanitiaan . '?lembaga_ujian=all'); ?>" class="btn <?php echo (empty($id_lembaga_filter)) ? 'btn-primary' : 'btn-outline-primary'; ?> radius-6 text-xs px-12">
                                            Semua Lembaga
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Progress Bars Matriks -->
                        <div class="row g-3 mb-24">
                            <div class="col-md-4">
                                <div class="p-16 radius-12 border bg-neutral-50">
                                    <div class="d-flex justify-content-between text-xs fw-semibold mb-6">
                                        <span>Pemenuhan Kisi-Kisi</span>
                                        <span class="text-primary-600"><?php echo $kisi_terkumpul; ?> / <?php echo $total_mapel; ?> (<?php echo $persen_kisi; ?>%)</span>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-primary-600" role="progressbar" style="width: <?php echo $persen_kisi; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-16 radius-12 border bg-neutral-50">
                                    <div class="d-flex justify-content-between text-xs fw-semibold mb-6">
                                        <span>Pemenuhan Naskah Soal</span>
                                        <span class="text-success-600"><?php echo $soal_terkumpul; ?> / <?php echo $total_mapel; ?> (<?php echo $persen_soal; ?>%)</span>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-success-600" role="progressbar" style="width: <?php echo $persen_soal; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="p-16 radius-12 border bg-neutral-50">
                                    <div class="d-flex justify-content-between text-xs fw-semibold mb-6">
                                        <span>Lengkap (Kisi &amp; Soal)</span>
                                        <span class="text-purple-600"><?php echo $mapel_lengkap; ?> / <?php echo $total_mapel; ?> (<?php echo $persen_lengkap; ?>%)</span>
                                    </div>
                                    <div class="progress" style="height: 8px;">
                                        <div class="progress-bar bg-purple-600" role="progressbar" style="width: <?php echo $persen_lengkap; ?>%"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Filter Tingkat Cepat & Pencarian Mapel -->
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-16">
                            <div class="d-flex align-items-center gap-1 flex-wrap">
                                <span class="text-xs text-secondary-light fw-semibold me-1">Filter Tingkat:</span>
                                <button type="button" class="btn btn-sm btn-primary radius-6 px-12 py-5 text-xs fw-semibold btn-filter-tingkat active" data-tingkat="all">
                                    Semua Tingkat (<?php echo $total_mapel; ?>)
                                </button>
                                <?php foreach ($tingkat_list as $t_nama): 
                                    $count_t = 0;
                                    foreach ($instrumen_ujian as $iu_c) {
                                        if ($iu_c->nama_tingkat === $t_nama) $count_t++;
                                    }
                                ?>
                                    <button type="button" class="btn btn-sm btn-outline-neutral radius-6 px-12 py-5 text-xs fw-medium btn-filter-tingkat" data-tingkat="<?php echo htmlspecialchars($t_nama); ?>">
                                        Kelas <?php echo htmlspecialchars($t_nama); ?> (<?php echo $count_t; ?>)
                                    </button>
                                <?php endforeach; ?>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <div class="position-relative">
                                    <input type="text" id="cariMapelUjian" class="form-control form-control-sm radius-8 ps-32 text-xs" placeholder="Cari mapel / rombel / guru..." style="width: 220px;">
                                    <iconify-icon icon="solar:magnifer-linear" class="position-absolute top-50 start-0 translate-middle-y ms-10 text-secondary-light text-sm"></iconify-icon>
                                </div>
                            </div>
                        </div>

                        <!-- Matriks Guru Mapel & Berkas -->
                        <div class="table-responsive">
                            <table class="table bordered-table mb-0" id="tableUjianInstrumen">
                                <thead>
                                    <tr>
                                        <th scope="col" style="width: 40px;" class="text-center">No</th>
                                        <th scope="col" style="width: 170px;">Tingkat &amp; Rombel</th>
                                        <th scope="col">Mata Pelajaran</th>
                                        <th scope="col">Guru Pengampu</th>
                                        <th scope="col" class="text-center" style="width: 140px;">Berkas Kisi-Kisi</th>
                                        <th scope="col" class="text-center" style="width: 140px;">Berkas Naskah Soal</th>
                                        <th scope="col" class="text-center" style="width: 130px;">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($instrumen_ujian)): ?>
                                        <tr id="rowUjianEmpty">
                                            <td colspan="7" class="text-center py-24 text-secondary-light">Belum ada data pembelajaran mapel pada lembaga dan tahun pelajaran ini.</td>
                                        </tr>
                                    <?php else: ?>
                                        <?php $no = 1; foreach ($instrumen_ujian as $iu): ?>
                                            <tr class="row-instrumen-ujian" data-tingkat="<?php echo htmlspecialchars($iu->nama_tingkat); ?>">
                                                <td class="text-center cell-nomor-ujian"><?php echo $no++; ?></td>
                                                <td>
                                                    <div class="d-flex align-items-center gap-1 flex-wrap">
                                                        <span class="badge bg-primary-50 text-primary-700 border border-primary-200 radius-4 text-2xs fw-bold">
                                                            Kelas <?php echo htmlspecialchars($iu->nama_tingkat); ?>
                                                        </span>
                                                        <span class="badge bg-neutral-100 text-neutral-800 radius-4 text-xs fw-semibold">
                                                            <?php echo htmlspecialchars($iu->nama_rombel); ?>
                                                        </span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="fw-semibold text-neutral-800 text-sm"><?php echo htmlspecialchars($iu->nama_mapel); ?></span>
                                                    <?php if (!empty($iu->mapel_singkat)): ?>
                                                        <span class="text-xs text-secondary-light">(<?php echo htmlspecialchars($iu->mapel_singkat); ?>)</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="text-sm fw-medium text-neutral-800">
                                                        <?php echo ($iu->gelar_depan ? $iu->gelar_depan . ' ' : '') . $iu->nama_ptk . ($iu->gelar_belakang ? ', ' . $iu->gelar_belakang : ''); ?>
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($iu->has_kisi): ?>
                                                        <?php 
                                                            $kisi_url = !empty($iu->kisi_drive_file_id) ? "https://drive.google.com/file/d/{$iu->kisi_drive_file_id}/view" : url('uploads/perangkat_pembelajaran/' . $iu->file_kisi);
                                                        ?>
                                                        <a href="<?php echo $kisi_url; ?>" target="_blank" class="btn btn-sm btn-success-100 text-success-700 radius-6 px-12 py-6 d-inline-flex align-items-center gap-1">
                                                            <iconify-icon icon="solar:eye-bold" class="text-base"></iconify-icon>
                                                            <span>Lihat Kisi</span>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="badge bg-neutral-100 text-neutral-400 radius-6 px-8 py-5 text-2xs">
                                                            <iconify-icon icon="solar:close-circle-linear" class="align-middle me-1"></iconify-icon> Belum Ada
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($iu->has_soal): ?>
                                                        <?php 
                                                            $soal_url = !empty($iu->soal_drive_file_id) ? "https://drive.google.com/file/d/{$iu->soal_drive_file_id}/view" : url('uploads/perangkat_pembelajaran/' . $iu->file_soal);
                                                        ?>
                                                        <a href="<?php echo $soal_url; ?>" target="_blank" class="btn btn-sm btn-primary-100 text-primary-700 radius-6 px-12 py-6 d-inline-flex align-items-center gap-1">
                                                            <iconify-icon icon="solar:document-bold" class="text-base"></iconify-icon>
                                                            <span>Lihat Soal</span>
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="badge bg-neutral-100 text-neutral-400 radius-6 px-8 py-5 text-2xs">
                                                            <iconify-icon icon="solar:close-circle-linear" class="align-middle me-1"></iconify-icon> Belum Ada
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($iu->is_lengkap): ?>
                                                        <span class="badge bg-success-100 text-success-700 radius-6 px-10 py-6 text-xs fw-semibold">
                                                            <iconify-icon icon="solar:check-circle-bold" class="align-middle me-1"></iconify-icon> Lengkap
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning-100 text-warning-700 radius-6 px-10 py-6 text-xs fw-semibold">
                                                            Belum Lengkap
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <tr id="rowUjianEmptyFiltered" style="display: none;">
                                            <td colspan="7" class="text-center py-24 text-secondary-light">Tidak ada data mata pelajaran yang cocok dengan filter yang dipilih.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- TAB KHUSUS ASESMEN: REKAP & MONITORING NILAI (ATS, HARIAN, UH & PERSENTASE KETERISIAN ATS) -->
                <?php if ($row->kategori === 'ujian'): 
                    $sub_ujian = $row->sub_jenis_ujian ?: 'sts';
                    $is_sts = ($sub_ujian === 'sts');
                    $summary_nilai = !empty($rekap_nilai['summary']) ? $rekap_nilai['summary'] : [
                        'total_mapel' => 0,
                        'total_target_siswa' => 0,
                        'total_terisi_ats' => 0,
                        'total_belum_ats' => 0,
                        'persen_keterisian_ats' => 0
                    ];
                    $mapel_nilai_list = !empty($rekap_nilai['mapel_list']) ? $rekap_nilai['mapel_list'] : [];
                ?>
                    <div class="tab-pane fade" id="tab-nilai" role="tabpanel">
                        <!-- Header Tab Nilai -->
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-20">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                                    <h6 class="text-base fw-bold mb-0">Monitoring &amp; Rekapitulasi Nilai Asesmen</h6>
                                    <span class="badge bg-purple-100 text-purple-700 border border-purple-200 radius-6 px-10 py-5 text-xs fw-semibold d-inline-flex align-items-center gap-1">
                                        <iconify-icon icon="solar:diploma-verified-bold" class="text-sm"></iconify-icon>
                                        <?php echo $is_sts ? 'Asesmen Tengah Semester (STS / PTS)' : 'Asesmen Akhir Semester (SAS / PAS)'; ?>
                                    </span>
                                </div>
                                <p class="text-xs text-secondary-light mb-0">
                                    Pantau progres penginputan nilai oleh para guru mata pelajaran secara real-time.
                                </p>
                            </div>
                            <?php if (empty($row->id_lembaga) && !empty($lembaga_list)): ?>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="text-xs text-secondary-light fw-medium">Lembaga:</span>
                                    <div class="btn-group btn-group-sm" role="group">
                                        <a href="<?php echo url('kepanitiaan/detail/' . $row->id_kepanitiaan . '?lembaga_ujian=1#tab-nilai'); ?>" class="btn <?php echo ($id_lembaga_filter == 1) ? 'btn-primary' : 'btn-outline-primary'; ?> radius-6 text-xs px-12">
                                            SMP
                                        </a>
                                        <a href="<?php echo url('kepanitiaan/detail/' . $row->id_kepanitiaan . '?lembaga_ujian=2'); ?>" class="btn <?php echo ($id_lembaga_filter == 2) ? 'btn-primary' : 'btn-outline-primary'; ?> radius-6 text-xs px-12">
                                            SMA
                                        </a>
                                        <a href="<?php echo url('kepanitiaan/detail/' . $row->id_kepanitiaan . '?lembaga_ujian=all#tab-nilai'); ?>" class="btn <?php echo (empty($id_lembaga_filter)) ? 'btn-primary' : 'btn-outline-primary'; ?> radius-6 text-xs px-12">
                                            Semua
                                        </a>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Alert Penjelasan Aturan Penghitungan Persentase -->
                        <div class="alert alert-primary bg-primary-50 text-primary-900 border-primary-200 radius-12 p-16 mb-24 d-flex align-items-start gap-3">
                            <iconify-icon icon="solar:info-circle-bold" class="text-2xl flex-shrink-0 text-primary-600 mt-1"></iconify-icon>
                            <div class="text-xs leading-relaxed">
                                <strong class="fw-bold d-block mb-1 text-sm text-primary-800">
                                    <iconify-icon icon="solar:check-circle-bold" class="align-middle text-primary-600 me-1"></iconify-icon>
                                    Aturan Keterisian Nilai Asesmen Tengah Semester (ATS):
                                </strong>
                                <span>Persentase kelengkapan pengisian <strong>HANYA dihitung dari keterisian Nilai ATS</strong> (jumlah siswa yang sudah terisi nilai ATS dibanding total siswa). <strong>Nilai Harian (Tugas), Nilai Ujian Harian (UH), dan Rata-rata Nilai Harian</strong> ditampilkan sebagai data pendukung capaian belajar siswa dan <strong>tidak dihitung</strong> dalam persentase keterisian.</span>
                            </div>
                        </div>

                        <!-- Kartu Statistik Ringkasan Nilai ATS -->
                        <div class="row g-3 mb-24">
                            <div class="col-sm-6 col-lg-3">
                                <div class="card p-16 radius-12 border bg-white shadow-none h-100">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="w-48-px h-48-px radius-10 bg-primary-50 text-primary-600 d-flex align-items-center justify-content-center flex-shrink-0">
                                            <iconify-icon icon="solar:book-bookmark-minimalistic-bold" class="text-2xl"></iconify-icon>
                                        </div>
                                        <div>
                                            <span class="text-xs text-secondary-light fw-medium d-block">Total Rombel Mapel</span>
                                            <h5 class="fw-bold mb-0 text-neutral-800"><?php echo number_format($summary_nilai['total_mapel']); ?></h5>
                                            <span class="text-2xs text-secondary-light">Mata Pelajaran Aktif</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <div class="card p-16 radius-12 border bg-white shadow-none h-100">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="w-48-px h-48-px radius-10 bg-info-50 text-info-600 d-flex align-items-center justify-content-center flex-shrink-0">
                                            <iconify-icon icon="solar:users-group-two-rounded-bold" class="text-2xl"></iconify-icon>
                                        </div>
                                        <div>
                                            <span class="text-xs text-secondary-light fw-medium d-block">Target Siswa</span>
                                            <h5 class="fw-bold mb-0 text-neutral-800"><?php echo number_format($summary_nilai['total_target_siswa']); ?></h5>
                                            <span class="text-2xs text-secondary-light">Siswa Keseluruhan</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <div class="card p-16 radius-12 border bg-white shadow-none h-100">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="w-48-px h-48-px radius-10 bg-success-50 text-success-600 d-flex align-items-center justify-content-center flex-shrink-0">
                                            <iconify-icon icon="solar:check-circle-bold" class="text-2xl"></iconify-icon>
                                        </div>
                                        <div>
                                            <span class="text-xs text-secondary-light fw-medium d-block">Siswa Terisi ATS</span>
                                            <h5 class="fw-bold mb-0 text-success-700"><?php echo number_format($summary_nilai['total_terisi_ats']); ?></h5>
                                            <span class="text-2xs text-success-600 fw-semibold">Sudah Ada Nilai ATS</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6 col-lg-3">
                                <div class="card p-16 radius-12 border bg-white shadow-none h-100">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="w-48-px h-48-px radius-10 bg-warning-50 text-warning-600 d-flex align-items-center justify-content-center flex-shrink-0">
                                            <iconify-icon icon="solar:clock-circle-bold" class="text-2xl"></iconify-icon>
                                        </div>
                                        <div>
                                            <span class="text-xs text-secondary-light fw-medium d-block">Belum Terisi ATS</span>
                                            <h5 class="fw-bold mb-0 text-warning-700"><?php echo number_format($summary_nilai['total_belum_ats']); ?></h5>
                                            <span class="text-2xs text-warning-600">Menunggu Input Guru</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Progress Bar Keterisian Utama ATS -->
                        <div class="card p-20 radius-12 border bg-neutral-50 shadow-none mb-24">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-8">
                                <div class="d-flex align-items-center gap-2">
                                    <iconify-icon icon="solar:chart-square-bold" class="text-primary-600 text-xl"></iconify-icon>
                                    <span class="text-sm fw-bold text-neutral-800">Persentase Keterisian Nilai ATS Keseluruhan:</span>
                                    <span class="badge <?php echo ($summary_nilai['persen_keterisian_ats'] >= 100) ? 'bg-success-100 text-success-700' : (($summary_nilai['persen_keterisian_ats'] >= 50) ? 'bg-warning-100 text-warning-700' : 'bg-danger-100 text-danger-700'); ?> radius-6 px-12 py-4 fw-bold text-xs">
                                        <?php echo $summary_nilai['persen_keterisian_ats']; ?>% Selesai
                                    </span>
                                </div>
                                <span class="text-xs text-secondary-light">
                                    <strong><?php echo number_format($summary_nilai['total_terisi_ats']); ?></strong> dari <strong><?php echo number_format($summary_nilai['total_target_siswa']); ?></strong> siswa telah dinilai
                                </span>
                            </div>
                            <div class="progress" style="height: 12px; border-radius: 6px;">
                                <div class="progress-bar <?php echo ($summary_nilai['persen_keterisian_ats'] >= 100) ? 'bg-success-600' : (($summary_nilai['persen_keterisian_ats'] >= 50) ? 'bg-warning-600' : 'bg-primary-600'); ?> progress-bar-striped progress-bar-animated" role="progressbar" style="width: <?php echo $summary_nilai['persen_keterisian_ats']; ?>%" aria-valuenow="<?php echo $summary_nilai['persen_keterisian_ats']; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>

                        <!-- Toolbar Filter & Search Tabel Rekap Nilai -->
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-16">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="text-xs fw-semibold text-secondary-light">Filter Keterisian:</span>
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-primary radius-6 px-12 py-6 btn-filter-status-nilai active" data-status-nilai="all">Semua</button>
                                    <button type="button" class="btn btn-outline-neutral radius-6 px-12 py-6 btn-filter-status-nilai" data-status-nilai="lengkap">Lengkap (100%)</button>
                                    <button type="button" class="btn btn-outline-neutral radius-6 px-12 py-6 btn-filter-status-nilai" data-status-nilai="sebagian">Sebagian (&lt;100%)</button>
                                    <button type="button" class="btn btn-outline-neutral radius-6 px-12 py-6 btn-filter-status-nilai" data-status-nilai="kosong">Belum Diisi (0%)</button>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <div class="input-group input-group-sm" style="width: 280px;">
                                    <span class="input-group-text bg-white border-end-0"><iconify-icon icon="solar:magnifer-linear"></iconify-icon></span>
                                    <input type="text" id="cariMapelNilai" class="form-control border-start-0 ps-0 radius-end-6" placeholder="Cari Mapel, Rombel, atau Guru...">
                                </div>
                            </div>
                        </div>

                        <!-- Tabel Rekap Nilai Mata Pelajaran -->
                        <div class="table-responsive">
                            <table class="table bordered-table table-hover mb-0" id="tableRekapNilai">
                                <thead>
                                    <tr>
                                        <th scope="col" class="text-center" style="width: 45px;">No</th>
                                        <th scope="col" style="width: 140px;">Tingkat &amp; Rombel</th>
                                        <th scope="col">Mata Pelajaran</th>
                                        <th scope="col">Guru Pengampu</th>
                                        <th scope="col" class="text-center" style="width: 130px;">Keterisian ATS</th>
                                        <th scope="col" class="text-center" style="width: 140px;">% Keterisian ATS</th>
                                        <th scope="col" class="text-center" style="width: 110px;">Rata-rata ATS</th>
                                        <th scope="col" class="text-center" style="width: 110px;">Rata-rata Harian</th>
                                        <th scope="col" class="text-center" style="width: 140px;">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($mapel_nilai_list)): ?>
                                        <tr>
                                            <td colspan="9" class="text-center py-32 text-secondary-light">
                                                <iconify-icon icon="solar:clipboard-list-linear" class="text-4xl d-block mb-2 text-neutral-300"></iconify-icon>
                                                Tidak ada data mata pelajaran aktif pada tahun pelajaran ini.
                                            </td>
                                        </tr>
                                    <?php else: ?>
                                        <?php 
                                        $no_n = 1;
                                        foreach ($mapel_nilai_list as $mn): 
                                            $tot_s = (int) $mn->total_siswa;
                                            $ats_s = (int) $mn->terisi_ats;
                                            $pct_ats = $mn->persen_keterisian_ats;

                                            // Status tag untuk filter
                                            $status_tag = 'sebagian';
                                            if ($tot_s > 0 && $ats_s >= $tot_s) {
                                                $status_tag = 'lengkap';
                                            } elseif ($ats_s == 0) {
                                                $status_tag = 'kosong';
                                            }
                                        ?>
                                            <tr class="row-rekap-nilai" data-status-nilai="<?php echo $status_tag; ?>" data-tingkat="<?php echo htmlspecialchars($mn->nama_tingkat); ?>">
                                                <td class="text-center cell-nomor-nilai"><?php echo $no_n++; ?></td>
                                                <td>
                                                    <span class="badge bg-neutral-100 text-neutral-800 radius-4 fw-semibold text-xs mb-1">
                                                        Kelas <?php echo htmlspecialchars($mn->nama_tingkat); ?>
                                                    </span>
                                                    <span class="d-block text-xs fw-bold text-neutral-700">
                                                        <?php echo htmlspecialchars($mn->nama_rombel); ?>
                                                    </span>
                                                    <span class="text-2xs text-secondary-light"><?php echo htmlspecialchars($mn->nama_lembaga_singkat ?: $mn->nama_lembaga); ?></span>
                                                </td>
                                                <td>
                                                    <span class="fw-semibold text-sm text-neutral-800 d-block">
                                                        <?php echo htmlspecialchars($mn->nama_mapel); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="text-xs fw-medium text-neutral-800 d-block">
                                                        <?php echo htmlspecialchars($mn->nama_guru_lengkap); ?>
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="fw-bold text-xs text-neutral-800">
                                                        <?php echo $ats_s; ?> <span class="text-secondary-light fw-normal">/ <?php echo $tot_s; ?> Siswa</span>
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <div class="d-flex align-items-center gap-2 justify-content-center">
                                                        <div class="progress flex-grow-1" style="height: 6px; min-width: 50px;">
                                                            <div class="progress-bar <?php echo ($pct_ats >= 100) ? 'bg-success-600' : (($pct_ats > 0) ? 'bg-primary-600' : 'bg-neutral-300'); ?>" style="width: <?php echo $pct_ats; ?>%"></div>
                                                        </div>
                                                        <span class="badge <?php echo ($pct_ats >= 100) ? 'bg-success-100 text-success-700' : (($pct_ats > 0) ? 'bg-primary-50 text-primary-700' : 'bg-neutral-100 text-neutral-500'); ?> radius-4 text-xs fw-bold px-6 py-2">
                                                            <?php echo $pct_ats; ?>%
                                                        </span>
                                                    </div>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($mn->avg_ats !== null): ?>
                                                        <span class="badge bg-purple-50 text-purple-700 radius-4 text-xs fw-bold px-8 py-4 border border-purple-200">
                                                            <?php echo $mn->avg_ats_format; ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-xs text-secondary-light">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($mn->avg_harian !== null): ?>
                                                        <span class="badge bg-info-50 text-info-700 radius-4 text-xs fw-bold px-8 py-4 border border-info-200">
                                                            <?php echo $mn->avg_harian_format; ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-xs text-secondary-light">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <button type="button" class="btn btn-sm btn-outline-primary radius-8 px-12 py-6 d-inline-flex align-items-center gap-1 btn-lihat-detail-nilai" 
                                                            data-id-pm="<?php echo $mn->id_pembelajaran_mapel; ?>"
                                                            data-mapel="<?php echo htmlspecialchars($mn->nama_mapel); ?>"
                                                            data-rombel="<?php echo htmlspecialchars($mn->nama_rombel); ?>"
                                                            data-tingkat="<?php echo htmlspecialchars($mn->nama_tingkat); ?>"
                                                            data-guru="<?php echo htmlspecialchars($mn->nama_guru_lengkap); ?>"
                                                            data-sub="<?php echo $sub_ujian; ?>">
                                                        <iconify-icon icon="solar:eye-linear" class="text-base"></iconify-icon>
                                                        <span>Lihat Nilai Siswa</span>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <tr id="rowNilaiEmptyFiltered" style="display: none;">
                                            <td colspan="9" class="text-center py-24 text-secondary-light">Tidak ada data mata pelajaran yang cocok dengan kriteria filter.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- TAB 3: KEGIATAN TERKAIT (KOKURIKULER & EKSKUL) -->
                <?php if (!empty($kegiatan_relasi) || $row->kategori === 'kokurikuler' || $row->kategori === 'ekstrakurikuler'): ?>
                    <div class="tab-pane fade" id="tab-kegiatan" role="tabpanel">
                        <div class="d-flex align-items-center justify-content-between mb-20">
                            <div>
                                <h6 class="text-base fw-bold mb-0">Kegiatan yang Dinaungi Kepanitiaan</h6>
                                <p class="text-xs text-secondary-light mb-0">Daftar projek kokurikuler atau ekstrakurikuler yang diintegrasikan dengan kepanitiaan ini.</p>
                            </div>
                        </div>

                        <div class="row g-3">
                            <?php if (empty($kegiatan_relasi)): ?>
                                <div class="col-12 text-center py-24 text-secondary-light">
                                    Belum ada kegiatan kokurikuler atau ekstrakurikuler yang dihubungkan ke kepanitiaan ini.
                                </div>
                            <?php else: ?>
                                <?php foreach ($kegiatan_relasi as $keg): ?>
                                    <div class="col-md-6">
                                        <div class="card p-20 radius-12 border bg-neutral-50 h-100">
                                            <div class="d-flex align-items-start justify-content-between gap-2 mb-12">
                                                <div>
                                                    <span class="badge <?php echo ($keg->tipe_relasi === 'kokurikuler') ? 'bg-success-100 text-success-700' : 'bg-warning-100 text-warning-700'; ?> radius-4 text-xs mb-1">
                                                        <?php echo htmlspecialchars($keg->tipe_label); ?>
                                                    </span>
                                                    <h6 class="text-md fw-bold text-neutral-800 mb-0">
                                                        <?php echo htmlspecialchars(!empty($keg->nama_kokurikuler) ? $keg->nama_kokurikuler : $keg->nama_ekskul); ?>
                                                    </h6>
                                                </div>
                                                <?php if ($keg->tipe_relasi === 'kokurikuler'): ?>
                                                    <a href="<?php echo url('kokurikuler/detail/' . $keg->id_kokurikuler); ?>" class="btn btn-sm btn-primary radius-6 px-12 py-6 text-xs d-flex align-items-center gap-1">
                                                        <span>Detail Projek</span>
                                                        <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                                                    </a>
                                                <?php else: ?>
                                                    <a href="<?php echo url('ekstrakurikuler/detail/' . $keg->id_ekskul); ?>" class="btn btn-sm btn-primary radius-6 px-12 py-6 text-xs d-flex align-items-center gap-1">
                                                        <span>Detail Ekskul</span>
                                                        <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                            <?php if (!empty($keg->deskripsi)): ?>
                                                <p class="text-xs text-secondary-light mb-0"><?php echo htmlspecialchars($keg->deskripsi); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- TAB 4: SK PENUGASAN (PENGATURAN & DOKUMEN SK DI SINI) -->
                <div class="tab-pane fade" id="tab-sk" role="tabpanel">
                    <div class="d-flex align-items-center justify-content-between mb-20 flex-wrap gap-2">
                        <div>
                            <h6 class="text-base fw-bold mb-0">Surat Keputusan (SK) Penugasan Kepanitiaan</h6>
                            <p class="text-xs text-secondary-light mb-0">Dasar hukum dan legalitas penugasan panitia. Dapat diintegrasikan dari modul persuratan atau diunggah manual.</p>
                        </div>
                        <?php if ($has_sk && (!empty($is_admin) || hasPermissions('kepanitiaan_edit'))): ?>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-primary radius-8 px-14 py-7 d-flex align-items-center gap-1" id="btnBukaEditSk">
                                    <iconify-icon icon="lucide:edit" class="text-base"></iconify-icon>
                                    <span>Ganti / Ubah SK</span>
                                </button>
                                <a href="<?php echo url('kepanitiaan/hapus_sk/' . $row->id_kepanitiaan); ?>" class="btn btn-sm btn-danger-100 text-danger-600 radius-8 px-14 py-7 d-flex align-items-center gap-1" onclick="return confirm('Apakah Anda yakin ingin menghapus SK Penugasan dari kepanitiaan ini?')">
                                    <iconify-icon icon="solar:trash-bin-trash-bold" class="text-base"></iconify-icon>
                                    <span>Hapus SK</span>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Kartu Preview SK yang Sudah Ada -->
                    <?php if ($has_sk): ?>
                        <div class="card p-24 radius-12 border bg-neutral-50 mb-20" id="cardDetailSk">
                            <?php if (!empty($row->id_surat_keluar) && !empty($row->sk_nomor_surat)): ?>
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                                    <div>
                                        <span class="badge bg-success-100 text-success-700 radius-6 text-xs mb-8 fw-semibold d-inline-flex align-items-center gap-1">
                                            <iconify-icon icon="solar:check-circle-bold"></iconify-icon> Terintegrasi Modul Persuratan Resmi
                                        </span>
                                        <h5 class="fw-bold text-neutral-800 mb-4"><?php echo htmlspecialchars($row->sk_nomor_surat); ?></h5>
                                        <p class="text-sm text-secondary-light mb-0">
                                            <strong>Perihal:</strong> <?php echo htmlspecialchars($row->sk_perihal); ?> &bull; 
                                            <strong>Tanggal Surat:</strong> <?php echo !empty($row->sk_tanggal) ? date('d F Y', strtotime($row->sk_tanggal)) : '-'; ?>
                                        </p>
                                    </div>
                                    <div class="d-flex align-items-center gap-2">
                                        <?php if (!empty($row->sk_file)): ?>
                                            <a href="<?php echo url('uploads/dokumen_basah/' . $row->sk_file); ?>" target="_blank" class="btn btn-primary radius-8 px-16 py-9 d-flex align-items-center gap-2">
                                                <iconify-icon icon="solar:document-bold" class="text-lg"></iconify-icon>
                                                <span>Lihat / Unduh Dokumen SK</span>
                                            </a>
                                        <?php endif; ?>
                                        <a href="<?php echo url('surat/keluar_detail/' . $row->id_surat_keluar); ?>" class="btn btn-outline-primary radius-8 px-16 py-9 d-flex align-items-center gap-2">
                                            <iconify-icon icon="solar:link-circle-linear" class="text-lg"></iconify-icon>
                                            <span>Detail di Menu Persuratan</span>
                                        </a>
                                    </div>
                                </div>
                            <?php elseif (!empty($row->no_sk_manual)): ?>
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                                    <div>
                                        <span class="badge bg-info-100 text-info-700 radius-6 text-xs mb-8 fw-semibold d-inline-flex align-items-center gap-1">
                                            <iconify-icon icon="solar:document-text-bold"></iconify-icon> SK Penugasan Manual
                                        </span>
                                        <h5 class="fw-bold text-neutral-800 mb-4"><?php echo htmlspecialchars($row->no_sk_manual); ?></h5>
                                        <p class="text-xs text-secondary-light mb-0">SK dimasukkan secara mandiri tanpa relasi surat keluar.</p>
                                    </div>
                                    <div>
                                        <?php if (!empty($row->file_sk_manual)): ?>
                                            <a href="<?php echo url('uploads/kepanitiaan_sk/' . $row->file_sk_manual); ?>" target="_blank" class="btn btn-primary radius-8 px-16 py-9 d-flex align-items-center gap-2">
                                                <iconify-icon icon="solar:document-bold" class="text-lg"></iconify-icon>
                                                <span>Unduh / Lihat Berkas SK</span>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Form Pengaturan SK (Tampil jika belum ada SK atau jika tombol Edit SK diklik) -->
                    <div class="card p-24 radius-12 border bg-neutral-50" id="formPengaturanSk" style="<?php echo $has_sk ? 'display: none;' : ''; ?>">
                        <div class="mb-16">
                            <h6 class="text-sm fw-bold mb-4 text-neutral-800">
                                <iconify-icon icon="solar:pen-bold" class="align-middle text-primary me-1"></iconify-icon>
                                <?php echo $has_sk ? 'Ubah Pengaturan SK Penugasan' : 'Atur &amp; Hubungkan Dokumen SK'; ?>
                            </h6>
                            <span class="text-xs text-secondary-light">Pilih metode integrasi SK di bawah ini:</span>
                        </div>

                        <?php echo form_open_multipart('kepanitiaan/simpan_sk'); ?>
                            <input type="hidden" name="id_kepanitiaan" value="<?php echo $row->id_kepanitiaan; ?>">

                            <div class="d-flex align-items-center gap-4 mb-20">
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="sk_mode" id="sk_mode_surat" value="surat" <?php echo (empty($row->no_sk_manual)) ? 'checked' : ''; ?>>
                                    <label class="form-check-label text-sm fw-semibold" for="sk_mode_surat">
                                        <iconify-icon icon="solar:inbox-in-linear" class="align-middle me-1 text-primary"></iconify-icon>
                                        Pilih dari Modul Persuratan (Surat Keluar)
                                    </label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="sk_mode" id="sk_mode_manual" value="manual" <?php echo (!empty($row->no_sk_manual)) ? 'checked' : ''; ?>>
                                    <label class="form-check-label text-sm fw-semibold" for="sk_mode_manual">
                                        <iconify-icon icon="solar:upload-track-linear" class="align-middle me-1 text-info"></iconify-icon>
                                        Input Nomor SK &amp; Unggah Berkas Manual
                                    </label>
                                </div>
                            </div>

                            <!-- Opsi 1: Dropdown Surat Keluar -->
                            <div id="skBoxSurat" class="row g-3">
                                <div class="col-md-12">
                                    <label class="form-label text-sm fw-semibold">Pilih Surat Keluar yang Menjadi Dokumen SK</label>
                                    <select name="id_surat_keluar" class="form-select radius-8">
                                        <option value="">-- Pilih Dokumen Surat Keluar Resmi --</option>
                                        <?php if (!empty($sk_list)): ?>
                                            <?php foreach ($sk_list as $sk): ?>
                                                <option value="<?php echo $sk->id_surat_keluar; ?>" <?php echo (!empty($row) && $row->id_surat_keluar == $sk->id_surat_keluar) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($sk->nomor_surat . ' - ' . $sk->perihal . ' (' . date('d/m/Y', strtotime($sk->tanggal_surat)) . ')'); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </select>
                                    <span class="text-xs text-secondary-light mt-1 d-block">Terhubung langsung dengan arsip surat keluar dan tanda tangan digital/basah di modul Persuratan.</span>
                                </div>
                            </div>

                            <!-- Opsi 2: Upload Manual -->
                            <div id="skBoxManual" class="row g-3" style="display: none;">
                                <div class="col-md-6">
                                    <label class="form-label text-sm fw-semibold">Nomor SK Penugasan <span class="text-danger">*</span></label>
                                    <input type="text" name="no_sk_manual" class="form-control radius-8" placeholder="Contoh: 421/045/SK-PAN/2024" value="<?php echo htmlspecialchars($row->no_sk_manual ?: ''); ?>">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label text-sm fw-semibold">Unggah File SK (PDF / Gambar)</label>
                                    <input type="file" name="file_sk_manual" class="form-control radius-8" accept=".pdf,.jpg,.jpeg,.png">
                                    <?php if (!empty($row->file_sk_manual)): ?>
                                        <span class="text-xs text-info-600 mt-1 d-block">File tersimpan saat ini: <?php echo htmlspecialchars($row->file_sk_manual); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="d-flex align-items-center gap-2 mt-20 pt-16 border-top">
                                <button type="submit" class="btn btn-primary radius-8 px-20 py-8 d-flex align-items-center gap-2">
                                    <iconify-icon icon="solar:check-circle-linear" class="text-lg"></iconify-icon>
                                    <span>Simpan SK Penugasan</span>
                                </button>
                                <?php if ($has_sk): ?>
                                    <button type="button" class="btn btn-neutral-200 text-neutral-700 radius-8 px-16 py-8" id="btnBatalEditSk">Batal</button>
                                <?php endif; ?>
                            </div>
                        <?php echo form_close(); ?>
                    </div>
                </div>

                <!-- TAB 5: INSTRUMEN DOKUMEN & BERKAS (DINAMIS) -->
                <div class="tab-pane fade" id="tab-dokumen" role="tabpanel">
                    <!-- Progress Pemenuhan Target Dokumen -->
                    <div class="card p-20 radius-12 border bg-neutral-50 mb-24">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-12">
                            <div>
                                <h6 class="text-sm fw-bold mb-1 text-neutral-800 d-flex align-items-center gap-2">
                                    <iconify-icon icon="solar:chart-2-bold" class="text-primary text-lg"></iconify-icon>
                                    <span>Status Kelengkapan Target Pemenuhan Dokumen</span>
                                </h6>
                                <span class="text-xs text-secondary-light">
                                    <?php if ($total_target_dok > 0): ?>
                                        Sebanyak <strong><?php echo $target_dok_terpenuhi; ?></strong> dari <strong><?php echo $total_target_dok; ?></strong> instrumen dokumen wajib telah terpenuhi.
                                    <?php else: ?>
                                        Belum ada target dokumen wajib yang dipilih untuk kepanitiaan ini. Seluruh berkas yang diunggah tercatat di bawah.
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="text-end">
                                <span class="badge <?php echo ($persen_dokumen >= 100) ? 'bg-success-100 text-success-700' : 'bg-primary-100 text-primary-700'; ?> radius-6 px-12 py-6 text-sm fw-bold">
                                    <?php echo $persen_dokumen; ?>% Terpenuhi
                                </span>
                            </div>
                        </div>
                        <div class="progress" style="height: 10px;">
                            <div class="progress-bar <?php echo ($persen_dokumen >= 100) ? 'bg-success' : 'bg-primary'; ?>" role="progressbar" style="width: <?php echo $persen_dokumen; ?>%"></div>
                        </div>
                    </div>

                    <!-- Checklist Target Dokumen Wajib -->
                    <?php if (!empty($target_dokumen_status)): ?>
                        <div class="card border radius-12 mb-24 overflow-hidden">
                            <div class="card-header bg-base py-14 px-20 border-bottom border-neutral-200 d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-2">
                                    <iconify-icon icon="solar:checklist-minimalistic-bold" class="text-primary text-lg"></iconify-icon>
                                    <h6 class="text-sm fw-bold mb-0">Checklist Target Instrumen Dokumen Wajib</h6>
                                </div>
                                <span class="text-xs text-secondary-light">Target yang ditentukan pada formulir kepanitiaan</span>
                            </div>
                            <div class="table-responsive">
                                <table class="table bordered-table mb-0">
                                    <thead>
                                        <tr>
                                            <th style="width: 40px;">No</th>
                                            <th>Jenis Instrumen Dokumen</th>
                                            <th class="text-center" style="width: 140px;">Status</th>
                                            <th>File Terakhir Diunggah</th>
                                            <th>Tanggal Unggah</th>
                                            <th class="text-center" style="width: 140px;">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $no_td = 1; foreach ($target_dokumen_status as $td): ?>
                                            <tr>
                                                <td class="text-center"><?php echo $no_td++; ?></td>
                                                <td>
                                                    <span class="fw-semibold text-neutral-800 text-sm d-flex align-items-center gap-2">
                                                        <iconify-icon icon="<?php echo $td->is_uploaded ? 'solar:check-circle-bold' : 'solar:danger-circle-bold'; ?>" class="<?php echo $td->is_uploaded ? 'text-success' : 'text-warning'; ?> text-base"></iconify-icon>
                                                        <?php echo htmlspecialchars($td->nama_jenis_dokumen); ?>
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($td->is_uploaded): ?>
                                                        <span class="badge bg-success-100 text-success-700 radius-6 px-10 py-5 text-2xs fw-semibold">
                                                            <iconify-icon icon="solar:check-read-linear" class="align-middle me-1"></iconify-icon> Terpenuhi (<?php echo $td->total_file; ?>)
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning-100 text-warning-700 radius-6 px-10 py-5 text-2xs fw-semibold">
                                                            Belum Diunggah
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($td->is_uploaded): ?>
                                                        <span class="text-sm text-neutral-800 fw-medium d-block text-truncate" style="max-width: 220px;">
                                                            <?php echo htmlspecialchars($td->latest_file_name); ?>
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="text-xs text-neutral-400 fst-italic">Belum ada file</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if (!empty($td->latest_uploaded_at)): ?>
                                                        <span class="text-xs text-secondary-light"><?php echo date('d-m-Y H:i', strtotime($td->latest_uploaded_at)); ?></span>
                                                    <?php else: ?>
                                                        <span class="text-xs text-neutral-400">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($td->is_uploaded): ?>
                                                        <div class="d-flex align-items-center justify-content-center gap-1">
                                                            <a href="<?php echo url('uploads/kepanitiaan_dokumen/' . $td->latest_file); ?>" target="_blank" class="btn btn-sm btn-info-100 text-info-700 radius-6 px-8 py-5 text-xs d-inline-flex align-items-center gap-1">
                                                                <iconify-icon icon="solar:eye-bold"></iconify-icon> Lihat
                                                            </a>
                                                            <button type="button" class="btn btn-sm btn-primary-100 text-primary-700 radius-6 px-8 py-5 text-xs d-inline-flex align-items-center gap-1 btn-quick-upload" data-id-jenis="<?php echo $td->id_jenis_dokumen; ?>" title="Upload file tambahan untuk jenis ini">
                                                                <iconify-icon icon="solar:add-circle-linear"></iconify-icon>
                                                            </button>
                                                        </div>
                                                    <?php else: ?>
                                                        <button type="button" class="btn btn-sm btn-primary radius-6 px-12 py-5 text-xs d-inline-flex align-items-center gap-1 btn-quick-upload" data-id-jenis="<?php echo $td->id_jenis_dokumen; ?>">
                                                            <iconify-icon icon="solar:upload-track-linear"></iconify-icon> Unggah
                                                        </button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Daftar Seluruh Berkas Dokumen yang Diunggah -->
                    <div class="d-flex align-items-center justify-content-between mb-16 pt-8">
                        <div>
                            <h6 class="text-base fw-bold mb-0">Semua Berkas Dokumen yang Telah Diunggah (<?php echo count($dokumen_list); ?>)</h6>
                            <p class="text-xs text-secondary-light mb-0">Seluruh riwayat file dokumen dan arsip instrumen kepanitiaan.</p>
                        </div>
                        <button type="button" class="btn btn-primary radius-8 px-16 py-9 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalUploadDokumen">
                            <iconify-icon icon="solar:upload-track-linear" class="text-lg"></iconify-icon>
                            <span>Unggah Dokumen Baru</span>
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table bordered-table mb-0">
                            <thead>
                                <tr>
                                    <th scope="col" style="width: 50px;">No</th>
                                    <th scope="col">Tipe Instrumen</th>
                                    <th scope="col">Nama Dokumen</th>
                                    <th scope="col">Pengunggah &amp; Waktu</th>
                                    <th scope="col">Keterangan</th>
                                    <th scope="col" class="text-center" style="width: 140px;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($dokumen_list)): ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-32 text-secondary-light">
                                            <iconify-icon icon="solar:folder-with-files-broken" class="text-4xl text-neutral-300 mb-8"></iconify-icon>
                                            <p class="mb-0">Belum ada dokumen instrumen yang diunggah.</p>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php $no = 1; foreach ($dokumen_list as $dok): 
                                        $ext = strtolower(pathinfo($dok->file_dokumen, PATHINFO_EXTENSION));
                                        $file_url = url('uploads/kepanitiaan_dokumen/' . $dok->file_dokumen);
                                    ?>
                                        <tr>
                                            <td class="text-center"><?php echo $no++; ?></td>
                                            <td>
                                                <span class="badge bg-neutral-100 text-neutral-800 radius-6 px-10 py-6 text-xs fw-semibold">
                                                    <?php echo htmlspecialchars($dok->nama_jenis_dokumen ?: 'Dokumen Lainnya'); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <iconify-icon icon="solar:file-bold" class="text-primary text-xl flex-shrink-0"></iconify-icon>
                                                    <span class="fw-semibold text-sm text-neutral-800"><?php echo htmlspecialchars($dok->nama_dokumen); ?></span>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="text-xs text-neutral-800 fw-medium d-block"><?php echo htmlspecialchars($dok->nama_pengunggah ?: 'Admin'); ?></span>
                                                <span class="text-2xs text-secondary-light"><?php echo date('d-m-Y H:i', strtotime($dok->uploaded_at)); ?></span>
                                            </td>
                                            <td>
                                                <span class="text-sm text-secondary-light"><?php echo !empty($dok->keterangan) ? htmlspecialchars($dok->keterangan) : '-'; ?></span>
                                            </td>
                                            <td class="text-center">
                                                <div class="d-flex align-items-center justify-content-center gap-2">
                                                    <a href="<?php echo $file_url; ?>" target="_blank" class="btn btn-sm btn-info-100 text-info-600 radius-8 p-6" title="Lihat / Unduh Dokumen">
                                                        <iconify-icon icon="solar:eye-bold" class="text-lg"></iconify-icon>
                                                    </a>
                                                    <a href="<?php echo url('kepanitiaan/hapus_dokumen/' . $dok->id_kepanitiaan_dokumen); ?>" class="btn btn-sm btn-danger-100 text-danger-600 radius-8 p-6" onclick="return confirm('Hapus dokumen instrumen ini?')" title="Hapus">
                                                        <iconify-icon icon="solar:trash-bin-trash-bold" class="text-lg"></iconify-icon>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH ANGGOTA PANITIA -->
<div class="modal fade" id="modalTambahAnggota" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content radius-16 border-0">
            <div class="modal-header py-16 px-24 border-bottom border-neutral-200">
                <h6 class="modal-title fw-bold text-md">Tambah Anggota Panitia</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <?php echo form_open('kepanitiaan/tambah_anggota'); ?>
                <input type="hidden" name="id_kepanitiaan" value="<?php echo $row->id_kepanitiaan; ?>">
                <div class="modal-body p-24">
                    <div class="mb-16">
                        <label class="form-label text-sm fw-semibold">Pilih Guru / PTK <span class="text-danger">*</span></label>
                        <select name="id_ptk" class="form-select radius-8" required>
                            <option value="">-- Pilih PTK --</option>
                            <?php foreach ($ptk_list as $p): ?>
                                <option value="<?php echo $p->id_ptk; ?>">
                                    <?php echo ($p->gelar_depan ? $p->gelar_depan . ' ' : '') . $p->nama_ptk . ($p->gelar_belakang ? ', ' . $p->gelar_belakang : ''); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-16">
                        <label class="form-label text-sm fw-semibold">Jabatan dalam Kepanitiaan <span class="text-danger">*</span></label>
                        <select name="jabatan" class="form-select radius-8" required>
                            <option value="Ketua">Ketua</option>
                            <option value="Wakil Ketua">Wakil Ketua</option>
                            <option value="Sekretaris">Sekretaris</option>
                            <option value="Bendahara">Bendahara</option>
                            <option value="Seksi Acara">Seksi Acara</option>
                            <option value="Seksi Naskah &amp; Soal">Seksi Naskah &amp; Soal</option>
                            <option value="Seksi Perlengkapan">Seksi Perlengkapan</option>
                            <option value="Seksi Konsumsi">Seksi Konsumsi</option>
                            <option value="Seksi Publikasi &amp; Dokumentasi">Seksi Publikasi &amp; Dokumentasi</option>
                            <option value="Pengawas Ruang">Pengawas Ruang</option>
                            <option value="Proktor">Proktor</option>
                            <option value="Teknisi">Teknisi</option>
                            <option value="Anggota">Anggota</option>
                        </select>
                    </div>
                    <div class="mb-16">
                        <label class="form-label text-sm fw-semibold">Keterangan / Tugas Khusus (Opsional)</label>
                        <input type="text" name="keterangan" class="form-control radius-8" placeholder="Contoh: Koordinator Ruang 1 - 5">
                    </div>
                </div>
                <div class="modal-footer py-12 px-24 border-top border-neutral-200">
                    <button type="button" class="btn btn-neutral-200 text-neutral-700 radius-8 px-20" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary radius-8 px-20">Tambahkan Anggota</button>
                </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<!-- MODAL UNGGAH DOKUMEN INSTRUMEN DENGAN FITUR TIPE DOKUMEN DINAMIS -->
<div class="modal fade" id="modalUploadDokumen" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content radius-16 border-0">
            <div class="modal-header py-16 px-24 border-bottom border-neutral-200">
                <h6 class="modal-title fw-bold text-md">Unggah Dokumen Instrumen</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <?php echo form_open_multipart('kepanitiaan/upload_dokumen'); ?>
                <input type="hidden" name="id_kepanitiaan" value="<?php echo $row->id_kepanitiaan; ?>">
                <div class="modal-body p-24">
                    <div class="mb-16">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="form-label text-sm fw-semibold mb-0">Jenis Dokumen <span class="text-danger">*</span></label>
                            <button type="button" class="btn btn-link p-0 text-xs text-primary fw-semibold" id="btnBukaTambahJenis">
                                <iconify-icon icon="solar:add-circle-linear" class="align-middle"></iconify-icon> + Tipe Baru
                            </button>
                        </div>
                        <select name="id_jenis_dokumen" id="selectJenisDokumen" class="form-select radius-8" required>
                            <option value="">-- Pilih Jenis Dokumen --</option>
                            <?php foreach ($jenis_dokumen_list as $jd): ?>
                                <option value="<?php echo $jd->id_jenis_dokumen; ?>"><?php echo htmlspecialchars($jd->nama_jenis_dokumen); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Input Tambah Tipe Dokumen Baru (Dinamis Inline) -->
                    <div class="mb-16 p-12 radius-8 bg-neutral-50 border border-neutral-200" id="boxTambahJenisBaru" style="display: none;">
                        <label class="form-label text-xs fw-semibold">Nama Jenis Dokumen Baru</label>
                        <div class="input-group">
                            <input type="text" id="inputNamaJenisBaru" class="form-control form-control-sm radius-6" placeholder="Contoh: Denah Ruang &amp; Meja Peserta">
                            <button type="button" class="btn btn-primary btn-sm radius-6" id="btnSimpanJenisBaru">Simpan</button>
                        </div>
                        <span class="text-2xs text-secondary-light mt-1 d-block">Jenis dokumen baru akan langsung muncul di pilihan tanpa reload.</span>
                    </div>

                    <div class="mb-16">
                        <label class="form-label text-sm fw-semibold">Nama Dokumen / Keterangan Berkas <span class="text-danger">*</span></label>
                        <input type="text" name="nama_dokumen" class="form-control radius-8" placeholder="Contoh: Daftar Hadir Pengawas Ruang Hari ke-1" required>
                    </div>

                    <div class="mb-16">
                        <label class="form-label text-sm fw-semibold">Pilih Berkas File <span class="text-danger">*</span></label>
                        <input type="file" name="file_dokumen" class="form-control radius-8" accept=".pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.jpg,.jpeg,.png,.zip,.rar" required>
                        <span class="text-xs text-secondary-light">Format: PDF, Word, Excel, JPG, PNG, atau ZIP. Maks 15MB.</span>
                    </div>

                    <div class="mb-0">
                        <label class="form-label text-sm fw-semibold">Catatan / Keterangan Tambahan</label>
                        <textarea name="keterangan" class="form-control radius-8" rows="2" placeholder="Catatan singkat terkait dokumen ini..."></textarea>
                    </div>
                </div>
                <div class="modal-footer py-12 px-24 border-top border-neutral-200">
                    <button type="button" class="btn btn-neutral-200 text-neutral-700 radius-8 px-20" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary radius-8 px-20">Unggah Dokumen</button>
                </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<!-- MODAL DETAIL NILAI SISWA PER MATA PELAJARAN (ATS, HARIAN, UH & PERSENTASE ATS) -->
<div class="modal fade" id="modalDetailNilaiMapel" tabindex="-1" aria-labelledby="modalDetailNilaiMapelLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content radius-16 border-0 shadow-lg">
            <div class="modal-header py-16 px-24 border-bottom border-neutral-200 bg-base">
                <div>
                    <h6 class="modal-title fw-bold text-md text-neutral-800 d-flex align-items-center gap-2 mb-1" id="modalDetailNilaiMapelLabel">
                        <iconify-icon icon="solar:chart-square-bold" class="text-primary text-xl"></iconify-icon>
                        <span id="modalNilaiMapelTitle">Rincian Nilai Siswa</span>
                    </h6>
                    <div class="d-flex align-items-center gap-3 text-xs text-secondary-light flex-wrap">
                        <span id="modalNilaiMapelRombel"><iconify-icon icon="solar:users-group-two-rounded-linear" class="align-middle"></iconify-icon> Kelas: -</span>
                        <span id="modalNilaiMapelGuru"><iconify-icon icon="solar:user-rounded-linear" class="align-middle"></iconify-icon> Guru: -</span>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-neutral radius-8 px-12 py-6 d-flex align-items-center gap-1" id="btnCetakNilaiMapel">
                        <iconify-icon icon="solar:printer-linear" class="text-base"></iconify-icon>
                        <span>Cetak</span>
                    </button>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>

            <div class="modal-body p-24">
                <!-- Info Banner Keterisian ATS -->
                <div class="p-16 radius-12 border bg-neutral-50 mb-20">
                    <div class="row g-3 align-items-center">
                        <div class="col-md-5">
                            <div class="d-flex align-items-center gap-3">
                                <div class="w-40-px h-40-px radius-8 bg-success-50 text-success-600 d-flex align-items-center justify-content-center flex-shrink-0">
                                    <iconify-icon icon="solar:check-circle-bold" class="text-2xl"></iconify-icon>
                                </div>
                                <div>
                                    <span class="text-2xs text-secondary-light fw-medium d-block">Keterisian Nilai ATS</span>
                                    <h6 class="text-sm fw-bold mb-0 text-neutral-800" id="modalStatKeterisianAts">- / - Siswa (0%)</h6>
                                    <span class="text-2xs text-secondary-light">Hanya dihitung dari nilai ATS</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-7">
                            <div class="d-flex flex-wrap align-items-center justify-content-md-end gap-3 text-xs">
                                <div class="px-12 py-6 radius-8 bg-white border">
                                    <span class="text-secondary-light d-block text-2xs">Rerata Nilai ATS Kelas:</span>
                                    <strong class="text-purple-700 text-sm fw-bold" id="modalStatAvgAts">-</strong>
                                </div>
                                <div class="px-12 py-6 radius-8 bg-white border">
                                    <span class="text-secondary-light d-block text-2xs">Rerata Nilai Harian Kelas:</span>
                                    <strong class="text-info-700 text-sm fw-bold" id="modalStatAvgHarian">-</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Loading State -->
                <div id="modalNilaiLoading" class="text-center py-40" style="display: none;">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <p class="text-xs text-secondary-light mt-2 mb-0">Memuat rincian nilai siswa...</p>
                </div>

                <!-- Content State -->
                <div id="modalNilaiContent">
                    <div class="table-responsive" id="printAreaNilaiMapel">
                        <table class="table bordered-table table-hover mb-0" id="tableSiswaNilaiDetail">
                            <thead class="bg-neutral-50">
                                <tr>
                                    <th scope="col" class="text-center" style="width: 45px;">No</th>
                                    <th scope="col">Nama Siswa</th>
                                    <th scope="col" style="width: 130px;">NISN / NIPD</th>
                                    <th scope="col" class="text-center" style="width: 130px;">Nilai Harian (Tugas)</th>
                                    <th scope="col" class="text-center" style="width: 130px;">Nilai Ujian Harian (UH)</th>
                                    <th scope="col" class="text-center" style="width: 140px;">Rata-rata Nilai Harian</th>
                                    <th scope="col" class="text-center" style="width: 140px;">Nilai ATS (PSTS)</th>
                                    <th scope="col" class="text-center" style="width: 120px;">Status Nilai ATS</th>
                                </tr>
                            </thead>
                            <tbody id="tbodySiswaNilaiDetail">
                                <!-- Baris siswa di-inject lewat JavaScript -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="modal-footer py-12 px-24 border-top border-neutral-200">
                <span class="text-xs text-secondary-light me-auto">
                    <iconify-icon icon="solar:info-circle-linear" class="align-middle"></iconify-icon>
                    Nilai otomatis tersinkronisasi dari input penilaian guru mata pelajaran.
                </span>
                <button type="button" class="btn btn-neutral-200 text-neutral-700 radius-8 px-20" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handling hash URL tabs
    const hash = window.location.hash;
    if (hash) {
        const triggerEl = document.querySelector(`button[data-bs-target="${hash}"]`);
        if (triggerEl) {
            const tab = new bootstrap.Tab(triggerEl);
            tab.show();
        }
    }

    // Toggle Dynamic Jenis Dokumen
    const btnBuka = document.getElementById('btnBukaTambahJenis');
    const boxJenis = document.getElementById('boxTambahJenisBaru');
    const btnSimpan = document.getElementById('btnSimpanJenisBaru');
    const inputJenis = document.getElementById('inputNamaJenisBaru');
    const selectJenis = document.getElementById('selectJenisDokumen');

    // Quick upload dari tabel checklist dokumen wajib
    const modalUploadEl = document.getElementById('modalUploadDokumen');
    const modalUploadObj = modalUploadEl ? new bootstrap.Modal(modalUploadEl) : null;
    document.querySelectorAll('.btn-quick-upload').forEach(btn => {
        btn.addEventListener('click', function() {
            const idJenis = this.getAttribute('data-id-jenis');
            if (selectJenis && idJenis) {
                selectJenis.value = idJenis;
            }
            if (modalUploadObj) {
                modalUploadObj.show();
            }
        });
    });

    if (btnBuka && boxJenis) {
        btnBuka.addEventListener('click', function() {
            boxJenis.style.display = (boxJenis.style.display === 'none') ? 'block' : 'none';
            if (boxJenis.style.display === 'block') {
                inputJenis.focus();
            }
        });
    }

    if (btnSimpan) {
        btnSimpan.addEventListener('click', function() {
            const nama = inputJenis.value.trim();
            if (!nama) {
                alert('Silakan ketikkan nama jenis dokumen baru!');
                return;
            }

            btnSimpan.disabled = true;
            btnSimpan.innerText = 'Menyimpan...';

            const formData = new FormData();
            formData.append('nama_jenis_dokumen', nama);

            fetch('<?php echo url('kepanitiaan/ajax_tambah_jenis_dokumen'); ?>', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                btnSimpan.disabled = false;
                btnSimpan.innerText = 'Simpan';
                if (data.status === 'success') {
                    // Tambahkan ke dropdown dan pilih
                    let opt = new Option(data.nama, data.id, true, true);
                    selectJenis.add(opt);
                    boxJenis.style.display = 'none';
                    inputJenis.value = '';
                } else {
                    alert(data.message || 'Gagal menyimpan jenis dokumen.');
                }
            })
            .catch(err => {
                btnSimpan.disabled = false;
                btnSimpan.innerText = 'Simpan';
                alert('Terjadi kesalahan koneksi.');
            });
        });
    }

    // Toggle SK Form on Tab SK
    const skSuratRadio = document.getElementById('sk_mode_surat');
    const skManualRadio = document.getElementById('sk_mode_manual');
    const skBoxSurat = document.getElementById('skBoxSurat');
    const skBoxManual = document.getElementById('skBoxManual');

    function toggleSkFields() {
        if (skManualRadio && skManualRadio.checked) {
            if (skBoxSurat) skBoxSurat.style.display = 'none';
            if (skBoxManual) skBoxManual.style.display = 'flex';
        } else {
            if (skBoxSurat) skBoxSurat.style.display = 'flex';
            if (skBoxManual) skBoxManual.style.display = 'none';
        }
    }

    if (skSuratRadio && skManualRadio) {
        skSuratRadio.addEventListener('change', toggleSkFields);
        skManualRadio.addEventListener('change', toggleSkFields);
        toggleSkFields();
    }

    const btnBukaEditSk = document.getElementById('btnBukaEditSk');
    const btnBatalEditSk = document.getElementById('btnBatalEditSk');
    const formPengaturanSk = document.getElementById('formPengaturanSk');
    const cardDetailSk = document.getElementById('cardDetailSk');

    if (btnBukaEditSk && formPengaturanSk) {
        btnBukaEditSk.addEventListener('click', function() {
            formPengaturanSk.style.display = 'block';
            if (cardDetailSk) cardDetailSk.style.display = 'none';
            formPengaturanSk.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
    }
    if (btnBatalEditSk && formPengaturanSk) {
        btnBatalEditSk.addEventListener('click', function() {
            formPengaturanSk.style.display = 'none';
            if (cardDetailSk) cardDetailSk.style.display = 'block';
        });
    }

    // Filter Tingkat & Pencarian Cepat Tab Ujian (Kisi & Soal)
    const filterTingkatBtns = document.querySelectorAll('.btn-filter-tingkat');
    const inputCariMapel = document.getElementById('cariMapelUjian');
    const tableUjianRows = document.querySelectorAll('.row-instrumen-ujian');
    const emptyFilteredRow = document.getElementById('rowUjianEmptyFiltered');

    function applyUjianTableFilter() {
        const activeBtn = document.querySelector('.btn-filter-tingkat.active');
        const selectedTingkat = activeBtn ? activeBtn.getAttribute('data-tingkat') : 'all';
        const searchKeyword = inputCariMapel ? inputCariMapel.value.toLowerCase().trim() : '';

        let visibleCount = 0;
        tableUjianRows.forEach(row => {
            const rowTingkat = row.getAttribute('data-tingkat') || '';
            const rowText = row.innerText.toLowerCase();

            const matchTingkat = (selectedTingkat === 'all' || rowTingkat === selectedTingkat);
            const matchSearch = (searchKeyword === '' || rowText.includes(searchKeyword));

            if (matchTingkat && matchSearch) {
                row.style.display = '';
                visibleCount++;
                const cellNo = row.querySelector('.cell-nomor-ujian');
                if (cellNo) cellNo.textContent = visibleCount;
            } else {
                row.style.display = 'none';
            }
        });

        if (emptyFilteredRow) {
            emptyFilteredRow.style.display = (visibleCount === 0 && tableUjianRows.length > 0) ? '' : 'none';
        }
    }

    if (filterTingkatBtns.length > 0) {
        filterTingkatBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                filterTingkatBtns.forEach(b => {
                    b.classList.remove('active', 'btn-primary');
                    b.classList.add('btn-outline-neutral');
                });
                this.classList.add('active', 'btn-primary');
                this.classList.remove('btn-outline-neutral');
                applyUjianTableFilter();
            });
        });
    }

    if (inputCariMapel) {
        inputCariMapel.addEventListener('input', applyUjianTableFilter);
    }

    // ==========================================
    // TAB NILAI ASESMEN: FILTER & MODAL DETAIL
    // ==========================================
    const filterStatusNilaiBtns = document.querySelectorAll('.btn-filter-status-nilai');
    const inputCariMapelNilai = document.getElementById('cariMapelNilai');
    const tableNilaiRows = document.querySelectorAll('.row-rekap-nilai');
    const emptyFilteredNilaiRow = document.getElementById('rowNilaiEmptyFiltered');

    function applyNilaiTableFilter() {
        const activeBtn = document.querySelector('.btn-filter-status-nilai.active');
        const selectedStatus = activeBtn ? activeBtn.getAttribute('data-status-nilai') : 'all';
        const searchKeyword = inputCariMapelNilai ? inputCariMapelNilai.value.toLowerCase().trim() : '';

        let visibleCount = 0;
        tableNilaiRows.forEach(row => {
            const rowStatus = row.getAttribute('data-status-nilai') || '';
            const rowText = row.innerText.toLowerCase();

            const matchStatus = (selectedStatus === 'all' || rowStatus === selectedStatus);
            const matchSearch = (searchKeyword === '' || rowText.includes(searchKeyword));

            if (matchStatus && matchSearch) {
                row.style.display = '';
                visibleCount++;
                const cellNo = row.querySelector('.cell-nomor-nilai');
                if (cellNo) cellNo.textContent = visibleCount;
            } else {
                row.style.display = 'none';
            }
        });

        if (emptyFilteredNilaiRow) {
            emptyFilteredNilaiRow.style.display = (visibleCount === 0 && tableNilaiRows.length > 0) ? '' : 'none';
        }
    }

    if (filterStatusNilaiBtns.length > 0) {
        filterStatusNilaiBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                filterStatusNilaiBtns.forEach(b => {
                    b.classList.remove('active', 'btn-primary');
                    b.classList.add('btn-outline-neutral');
                });
                this.classList.add('active', 'btn-primary');
                this.classList.remove('btn-outline-neutral');
                applyNilaiTableFilter();
            });
        });
    }

    if (inputCariMapelNilai) {
        inputCariMapelNilai.addEventListener('input', applyNilaiTableFilter);
    }

    // Modal Detail Nilai Siswa Handler
    const modalDetailNilaiEl = document.getElementById('modalDetailNilaiMapel');
    const modalDetailNilaiObj = modalDetailNilaiEl ? new bootstrap.Modal(modalDetailNilaiEl) : null;
    const modalNilaiLoading = document.getElementById('modalNilaiLoading');
    const modalNilaiContent = document.getElementById('modalNilaiContent');
    const tbodySiswaNilaiDetail = document.getElementById('tbodySiswaNilaiDetail');

    document.querySelectorAll('.btn-lihat-detail-nilai').forEach(btn => {
        btn.addEventListener('click', function() {
            const idPm = this.getAttribute('data-id-pm');
            const mapel = this.getAttribute('data-mapel') || '';
            const rombel = this.getAttribute('data-rombel') || '';
            const tingkat = this.getAttribute('data-tingkat') || '';
            const guru = this.getAttribute('data-guru') || '';
            const sub = this.getAttribute('data-sub') || 'sts';

            // Set Header Modal
            document.getElementById('modalNilaiMapelTitle').textContent = `Rincian Nilai: ${mapel} (${rombel})`;
            document.getElementById('modalNilaiMapelRombel').innerHTML = `<iconify-icon icon="solar:users-group-two-rounded-linear" class="align-middle"></iconify-icon> Kelas ${tingkat} - ${rombel}`;
            document.getElementById('modalNilaiMapelGuru').innerHTML = `<iconify-icon icon="solar:user-rounded-linear" class="align-middle"></iconify-icon> Guru: ${guru}`;

            // Reset view state
            if (modalNilaiLoading) modalNilaiLoading.style.display = 'block';
            if (modalNilaiContent) modalNilaiContent.style.display = 'none';
            if (tbodySiswaNilaiDetail) tbodySiswaNilaiDetail.innerHTML = '';

            if (modalDetailNilaiObj) {
                modalDetailNilaiObj.show();
            }

            // AJAX Fetch data detail siswa
            fetch(`<?php echo url('kepanitiaan/ajax_detail_nilai_mapel'); ?>/${idPm}?sub=${sub}`)
                .then(res => res.json())
                .then(res => {
                    if (modalNilaiLoading) modalNilaiLoading.style.display = 'none';
                    if (modalNilaiContent) modalNilaiContent.style.display = 'block';

                    if (res && res.status && res.data) {
                        const d = res.data;
                        const sm = d.summary;
                        const siswaList = d.siswa_list || [];

                        // Update Stat Banner Modal
                        const statKeterisian = document.getElementById('modalStatKeterisianAts');
                        if (statKeterisian) {
                            statKeterisian.textContent = `${sm.terisi_ats} / ${sm.total_siswa} Siswa (${sm.persen_ats}%)`;
                        }
                        const statAvgAts = document.getElementById('modalStatAvgAts');
                        if (statAvgAts) statAvgAts.textContent = sm.avg_ats_kelas || '-';
                        const statAvgHarian = document.getElementById('modalStatAvgHarian');
                        if (statAvgHarian) statAvgHarian.textContent = sm.avg_harian_kelas || '-';

                        // Render Baris Siswa
                        if (siswaList.length === 0) {
                            tbodySiswaNilaiDetail.innerHTML = `<tr><td colspan="8" class="text-center py-24 text-secondary-light">Belum ada peserta didik di rombel pembelajaran ini.</td></tr>`;
                            return;
                        }

                        let html = '';
                        siswaList.forEach((s, idx) => {
                            const badgeAts = s.has_ats 
                                ? `<span class="badge bg-success-100 text-success-700 radius-4 px-10 py-4 fw-bold text-xs"><iconify-icon icon="solar:check-circle-bold" class="align-middle me-1"></iconify-icon> Sudah Terisi</span>`
                                : `<span class="badge bg-neutral-100 text-secondary-light radius-4 px-10 py-4 fw-medium text-xs"><iconify-icon icon="solar:clock-circle-linear" class="align-middle me-1"></iconify-icon> Belum Diisi</span>`;

                            const atsValDisplay = s.has_ats 
                                ? `<strong class="text-purple-700 text-sm fw-bold">${s.ats_format}</strong>`
                                : `<span class="text-neutral-400 text-sm">-</span>`;

                            const harianValDisplay = (s.harian_format !== '-')
                                ? `<span class="fw-semibold text-neutral-800">${s.harian_format}</span>`
                                : `<span class="text-secondary-light">-</span>`;

                            const tugasValDisplay = (s.avg_tugas_format !== '-')
                                ? `<span class="text-xs text-neutral-700">${s.avg_tugas_format}</span>`
                                : `<span class="text-secondary-light text-xs">-</span>`;

                            const uhValDisplay = (s.avg_uh_format !== '-')
                                ? `<span class="text-xs text-neutral-700">${s.avg_uh_format}</span>`
                                : `<span class="text-secondary-light text-xs">-</span>`;

                            html += `
                                <tr>
                                    <td class="text-center">${idx + 1}</td>
                                    <td>
                                        <span class="fw-semibold text-neutral-800 text-sm d-block">${escapeHtml(s.nama_siswa)}</span>
                                        <span class="text-2xs text-secondary-light">${s.jenis_kelamin === 'L' ? 'Laki-laki' : (s.jenis_kelamin === 'P' ? 'Perempuan' : '')}</span>
                                    </td>
                                    <td>
                                        <span class="text-xs font-monospace d-block text-neutral-700">${escapeHtml(s.nisn || '-')}</span>
                                        <span class="text-2xs text-secondary-light">${escapeHtml(s.nipd || '-')}</span>
                                    </td>
                                    <td class="text-center">${tugasValDisplay}</td>
                                    <td class="text-center">${uhValDisplay}</td>
                                    <td class="text-center bg-neutral-50">${harianValDisplay}</td>
                                    <td class="text-center bg-purple-50">${atsValDisplay}</td>
                                    <td class="text-center">${badgeAts}</td>
                                </tr>
                            `;
                        });
                        tbodySiswaNilaiDetail.innerHTML = html;
                    } else {
                        tbodySiswaNilaiDetail.innerHTML = `<tr><td colspan="8" class="text-center py-24 text-danger-600">Gagal memuat rincian data nilai siswa.</td></tr>`;
                    }
                })
                .catch(err => {
                    if (modalNilaiLoading) modalNilaiLoading.style.display = 'none';
                    if (modalNilaiContent) modalNilaiContent.style.display = 'block';
                    tbodySiswaNilaiDetail.innerHTML = `<tr><td colspan="8" class="text-center py-24 text-danger-600">Terjadi kesalahan koneksi saat memuat data.</td></tr>`;
                });
        });
    });

    // Helper escape html
    function escapeHtml(text) {
        if (!text) return '';
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // Cetak Tabel Nilai Mapel Modal
    const btnCetakNilaiMapel = document.getElementById('btnCetakNilaiMapel');
    if (btnCetakNilaiMapel) {
        btnCetakNilaiMapel.addEventListener('click', function() {
            const printContent = document.getElementById('printAreaNilaiMapel');
            const title = document.getElementById('modalNilaiMapelTitle').textContent;
            const rombel = document.getElementById('modalNilaiMapelRombel').textContent;
            const guru = document.getElementById('modalNilaiMapelGuru').textContent;
            const stat = document.getElementById('modalStatKeterisianAts').textContent;

            if (!printContent) return;

            const printWindow = window.open('', '_blank', 'width=900,height=650');
            printWindow.document.write(`
                <html>
                <head>
                    <title>${title}</title>
                    <style>
                        body { font-family: Arial, sans-serif; font-size: 12px; margin: 20px; }
                        h3 { margin-bottom: 4px; }
                        p { margin-top: 0; color: #555; }
                        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
                        th, td { border: 1px solid #ddd; padding: 6px 8px; text-align: left; }
                        th { background-color: #f4f4f4; text-align: center; }
                        .text-center { text-align: center; }
                        .fw-bold { font-weight: bold; }
                    </style>
                </head>
                <body>
                    <h3>${title}</h3>
                    <p>${rombel} | ${guru}<br><strong>Keterisian ATS:</strong> ${stat}</p>
                    ${printContent.innerHTML}
                </body>
                </html>
            `);
            printWindow.document.close();
            printWindow.focus();
            setTimeout(() => {
                printWindow.print();
            }, 300);
        });
    }
});
</script>

<style>
.badge-kategori-ujian {
    background-color: #F3E8FF !important;
    color: #6B21A8 !important;
    border: 1px solid #D8B4FE !important;
    font-weight: 700 !important;
}
.badge-kategori-kokurikuler {
    background-color: #ECFDF5 !important;
    color: #047857 !important;
    border: 1px solid #A7F3D0 !important;
    font-weight: 700 !important;
}
.badge-kategori-ekstrakurikuler {
    background-color: #FFFBEB !important;
    color: #B45309 !important;
    border: 1px solid #FDE68A !important;
    font-weight: 700 !important;
}
.badge-kategori-umum {
    background-color: #EFF6FF !important;
    color: #1D4ED8 !important;
    border: 1px solid #BFDBFE !important;
    font-weight: 700 !important;
}
.badge-status-berjalan {
    background-color: #ECFDF5 !important;
    color: #065F46 !important;
    border: 1px solid #A7F3D0 !important;
    font-weight: 600 !important;
}
.badge-status-selesai {
    background-color: #EFF6FF !important;
    color: #1E40AF !important;
    border: 1px solid #BFDBFE !important;
    font-weight: 600 !important;
}
.badge-status-draft {
    background-color: #F1F5F9 !important;
    color: #475569 !important;
    border: 1px solid #CBD5E1 !important;
    font-weight: 600 !important;
}
</style>

<?php include viewPath('includes/footer'); ?>
