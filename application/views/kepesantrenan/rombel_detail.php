<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <!-- Profil Rombel Header Card -->
    <div class="card p-24 mb-24 radius-16 border bg-base shadow-sm">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex align-items-center gap-3">
                <div class="w-64-px h-64-px rounded-16 bg-teal-100 text-teal-700 d-flex align-items-center justify-content-center flex-shrink-0 text-3xl" style="background-color: rgba(13, 148, 136, 0.15); color: #0d9488;">
                    <iconify-icon icon="solar:square-academic-cap-2-bold-duotone"></iconify-icon>
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1 flex-wrap">
                        <h4 class="mb-0 text-primary-600 fw-bold"><?php echo html_escape($rombel->nama_rombel); ?></h4>
                        <span class="badge bg-success-100 text-success-700 px-10 py-4 text-xs radius-4">
                            <?php echo html_escape($rombel->status); ?>
                        </span>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-3 text-sm text-secondary-light">
                        <span><iconify-icon icon="solar:calendar-date-bold" class="text-teal-600 me-1"></iconify-icon> Tahun Pelajaran: <strong><?php echo html_escape($rombel->tahun_pelajaran . ' - ' . $rombel->semester); ?></strong></span>
                        <span>&bull;</span>
                        <span><iconify-icon icon="solar:user-bold" class="text-teal-600 me-1"></iconify-icon> Wali Kelas (Asatidz): <strong><?php echo html_escape($rombel->nama_wali_kelas ?: 'Belum diatur'); ?></strong></span>
                        <span>&bull;</span>
                        <span><iconify-icon icon="solar:users-group-two-rounded-bold" class="text-teal-600 me-1"></iconify-icon> Total: <strong class="text-teal-700"><?php echo count($siswa_list); ?> Santri</strong></span>
                    </div>
                </div>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-warning text-dark fw-semibold radius-8 px-16 py-9 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalCetakAbsensiPesantren">
                    <iconify-icon icon="solar:printer-bold" class="text-lg"></iconify-icon> Cetak Format Absensi
                </button>
                <a href="<?php echo url('kepesantrenan/daftar_siswa/' . $rombel->id_pesantren_rombel); ?>" class="btn btn-sm btn-teal text-white radius-8 px-16 py-9 d-flex align-items-center gap-2" style="background-color: #0d9488;">
                    <iconify-icon icon="solar:user-plus-bold" class="text-lg"></iconify-icon> Atur / Tambah Santri
                </a>
                <a href="<?php echo url('kepesantrenan/setting_rombel'); ?>" class="btn btn-sm btn-outline-secondary radius-8 px-14 py-9 d-flex align-items-center gap-1">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon> Setting Rombel
                </a>
            </div>
        </div>
    </div>

    <!-- Tabel Daftar Santri -->
    <div class="card basic-data-table radius-16 border shadow-sm">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3 bg-teal-800 text-white" style="background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%) !important;">
            <div class="d-flex align-items-center gap-2">
                <iconify-icon icon="solar:users-group-two-rounded-bold" class="text-xl"></iconify-icon>
                <h6 class="mb-0 text-light">Daftar Santri Rombel: <?php echo html_escape($rombel->nama_rombel); ?></h6>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-sm btn-light text-teal-800 fw-bold radius-6 px-12 py-6 d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#modalCetakAbsensiPesantren">
                    <iconify-icon icon="solar:printer-linear"></iconify-icon> Cetak Absensi
                </button>
                <span class="badge bg-light text-teal-800 fw-bold px-12 py-6 text-xs radius-6">
                    Total: <?php echo count($siswa_list); ?> Santri
                </span>
            </div>
        </div>
        <div class="card-body p-24">
            <div class="table-responsive">
                <table class="table bordered-table mb-0 align-middle" id="dataTableSantriRombel" data-page-length="10">
                    <thead>
                        <tr>
                            <th class="text-center" width="50">No</th>
                            <th>Nama Lengkap Santri</th>
                            <th class="text-center">NISN / NIPD</th>
                            <th class="text-center">Jenis Kelamin</th>
                            <th>Tempat, Tanggal Lahir</th>
                            <th>Rombel Formal</th>
                            <th>No. Telepon / WA</th>
                            <th class="text-center" width="100">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; ?>
                        <?php foreach ($siswa_list as $s): ?>
                            <tr>
                                <td class="text-center"><?php echo $no++; ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="w-36-px h-36-px rounded-circle bg-teal-50 text-teal-700 d-flex align-items-center justify-content-center flex-shrink-0 fw-bold" style="background-color: rgba(13, 148, 136, 0.12); color: #0f766e;">
                                            <?php echo strtoupper(substr($s->nama_siswa, 0, 1)); ?>
                                        </div>
                                        <div>
                                            <a href="<?php echo url('siswa/detail/' . $s->id_siswa); ?>" class="fw-bold text-primary-600 hover-underline d-block">
                                                <?php echo html_escape($s->nama_siswa); ?>
                                            </a>
                                            <span class="badge bg-success-100 text-success-700 text-xs px-8 py-2 radius-4">
                                                <?php echo html_escape($s->status_keaktifan ?: 'Aktif'); ?>
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="d-block font-monospace text-sm"><?php echo html_escape($s->nisn ?: '-'); ?></span>
                                    <small class="text-secondary-light">NIPD: <?php echo html_escape($s->nipd ?: '-'); ?></small>
                                </td>
                                <td class="text-center">
                                    <?php if ($s->jenis_kelamin === 'Laki-laki'): ?>
                                        <span class="badge bg-primary-100 text-primary-700 px-8 py-4 text-xs radius-4">Laki-laki</span>
                                    <?php elseif ($s->jenis_kelamin === 'Perempuan'): ?>
                                        <span class="badge bg-danger-100 text-danger-700 px-8 py-4 text-xs radius-4">Perempuan</span>
                                    <?php else: ?>
                                        <span>-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="text-sm"><?php echo html_escape($s->tempat_lahir ?: '-'); ?>, <?php echo !empty($s->tanggal_lahir) ? tanggal_indo($s->tanggal_lahir) : '-'; ?></span>
                                </td>
                                <td>
                                    <span class="fw-medium text-sm text-secondary"><?php echo html_escape($s->rombel ?: '-'); ?></span>
                                </td>
                                <td>
                                    <span class="text-sm"><?php echo html_escape($s->telepon ?: '-'); ?></span>
                                </td>
                                <td class="text-center">
                                    <a href="<?php echo url('siswa/detail/' . $s->id_siswa); ?>" class="w-32-px h-32-px bg-info-100 text-info-600 rounded-circle d-inline-flex align-items-center justify-content-center" data-bs-toggle="tooltip" title="Lihat Profil Siswa">
                                        <iconify-icon icon="lucide:eye"></iconify-icon>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Cetak Absensi Santri Rombel Ponpes -->
<div class="modal fade" id="modalCetakAbsensiPesantren" tabindex="-1" aria-labelledby="modalCetakAbsensiPesantrenLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content radius-16 overflow-hidden border-0 shadow">
            <div class="modal-header bg-teal-700 text-white py-16 px-24" style="background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%) !important;">
                <h6 class="modal-title text-light mb-0 d-flex align-items-center gap-2" id="modalCetakAbsensiPesantrenLabel">
                    <iconify-icon icon="solar:printer-bold" class="text-xl"></iconify-icon>
                    <span>Opsi Cetak Absensi Rombel Ponpes</span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-24">
                <div class="mb-20">
                    <label class="form-label fw-bold text-primary-light mb-8">Pilihan Tampilan Dokumen:</label>
                    <div class="form-check mb-10">
                        <input class="form-check-input" type="checkbox" value="1" id="checkKopPonpes" checked>
                        <label class="form-check-label text-sm text-dark cursor-pointer" for="checkKopPonpes">
                            Gunakan Kop Surat Lembaga / Pesantren
                        </label>
                    </div>
                    <div class="form-check mb-10">
                        <input class="form-check-input" type="checkbox" value="1" id="checkTtdPonpes" checked>
                        <label class="form-check-label text-sm text-dark cursor-pointer" for="checkTtdPonpes">
                            Tampilkan Tanda Tangan Wali Kelas (Asatidz)
                        </label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="1" id="checkJumlahPonpes" checked>
                        <label class="form-check-label text-sm text-dark cursor-pointer" for="checkJumlahPonpes">
                            Tampilkan Statistik Jumlah Santri (L/P/Total)
                        </label>
                    </div>
                </div>
                <hr>
                <div class="d-flex flex-column gap-10 mt-16">
                    <button type="button" id="btnCetakHtmlPonpes" class="btn btn-primary radius-8 d-flex align-items-center justify-content-center gap-2 py-12 fw-semibold">
                        <iconify-icon icon="solar:printer-linear" class="text-xl"></iconify-icon> Cetak / Print HTML (A4 Landscape)
                    </button>
                    <button type="button" id="btnCetakPdfPonpes" class="btn btn-danger radius-8 d-flex align-items-center justify-content-center gap-2 py-12 fw-semibold">
                        <iconify-icon icon="solar:document-add-linear" class="text-xl"></iconify-icon> Export ke PDF
                    </button>
                    <button type="button" id="btnCetakExcelPonpes" class="btn btn-success radius-8 d-flex align-items-center justify-content-center gap-2 py-12 fw-semibold">
                        <iconify-icon icon="lucide:file-spreadsheet" class="text-xl"></iconify-icon> Export ke Excel (.xls)
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        let table = new DataTable('#dataTableSantriRombel', {
            language: {
                search: "Cari Santri:",
                lengthMenu: "Tampilkan _MENU_ data",
                info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
                emptyTable: "Belum ada santri yang dimasukkan ke rombel ini"
            }
        });

        const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
        [...tooltipTriggerList].map(el => new bootstrap.Tooltip(el));

        // Handler Cetak Absensi Santri Rombel
        function getPesantrenPrintUrl(format) {
            let pakaiKop = $('#checkKopPonpes').is(':checked') ? '1' : '0';
            let pakaiTtd = $('#checkTtdPonpes').is(':checked') ? '1' : '0';
            let pakaiJumlah = $('#checkJumlahPonpes').is(':checked') ? '1' : '0';
            let id_pesantren_rombel = "<?php echo $rombel->id_pesantren_rombel; ?>";
            return "<?php echo url('pencetakan/absensi') ?>?id_pesantren_rombel=" + id_pesantren_rombel + "&format=" + format + "&pakai_kop=" + pakaiKop + "&pakai_ttd=" + pakaiTtd + "&pakai_jumlah=" + pakaiJumlah;
        }

        $('#btnCetakHtmlPonpes').on('click', function() {
            let url = getPesantrenPrintUrl('html');
            window.open(url, '_blank');
            $('#modalCetakAbsensiPesantren').modal('hide');
        });

        $('#btnCetakPdfPonpes').on('click', function() {
            let url = getPesantrenPrintUrl('pdf');
            window.open(url, '_blank');
            $('#modalCetakAbsensiPesantren').modal('hide');
        });

        $('#btnCetakExcelPonpes').on('click', function() {
            let url = getPesantrenPrintUrl('excel');
            window.location.href = url;
            $('#modalCetakAbsensiPesantren').modal('hide');
        });
    });
</script>
