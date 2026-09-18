<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <div class="row gy-4">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header bg-info-600">
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <h6 class="text-light mb-0"><?php echo $row ? 'Edit' : 'Tambah'; ?> Mata Pelajaran</h6>
                    </div>
                </div>
                <div class="card-body">
                    <form action="<?php echo url('master/mapelSimpan'); ?>" method="post" enctype="multipart/form-data">
                        <input type="hidden" name="id_mapel" value="<?php echo $row ? $row->id_mapel : ''; ?>">
                        
                        <div class="row">
                            <div class="col-md-6 mb-20">
                                <label class="form-label fw-semibold">Nama Mata Pelajaran <span class="text-danger">*</span></label>
                                <input type="text" name="nama_mapel" class="form-control" value="<?php echo $row ? $row->nama_mapel : ''; ?>" required placeholder="Contoh: Matematika">
                            </div>
                            <div class="col-md-3 mb-20">
                                <label class="form-label fw-semibold">Singkatan</label>
                                <input type="text" name="mapel_singkat" class="form-control" value="<?php echo $row ? $row->mapel_singkat : ''; ?>" placeholder="Contoh: MTK">
                            </div>
                            <div class="col-md-3 mb-20">
                                <label class="form-label fw-semibold">Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-select" required>
                                    <option value="Aktif" <?php echo ($row && $row->status == 'Aktif') ? 'selected' : ''; ?>>Aktif</option>
                                    <option value="Tidak Aktif" <?php echo ($row && $row->status == 'Tidak Aktif') ? 'selected' : ''; ?>>Tidak Aktif</option>
                                </select>
                            </div>
                            <div class="col-md-12 mb-20">
                                <label class="form-label fw-semibold">Panduan Mata Pelajaran (Lokal)</label>
                                <input type="file" name="file_panduan" class="form-control" accept=".docx,.pdf,.xlsx,.txt">
                                <span class="text-xs text-secondary-light mt-4 d-block">
                                    <i class="ri-information-line me-1"></i> Format berkas yang didukung: <strong>DOCX, PDF, XLSX, TXT</strong> (Maksimal 100MB). Berkas ini tersimpan secara lokal dan digunakan sebagai acuan pedoman/analisis utama oleh <strong>AI</strong> saat penyusunan berkas KBM (CP, TP, ATP, Modul Ajar, dan Agenda Pertemuan).
                                </span>

                                <?php if ($row && !empty($row->file_panduan)): ?>
                                    <div class="alert alert-success bg-success-50 border-success-200 radius-8 p-12 mt-12 d-flex align-items-center justify-content-between flex-wrap gap-2">
                                        <div class="d-flex align-items-center gap-2">
                                            <iconify-icon icon="lucide:file-text" class="text-xl text-success-600"></iconify-icon>
                                            <span class="text-sm fw-medium text-success-900"><?php echo html_escape($row->file_panduan); ?></span>
                                        </div>
                                        <div class="d-flex align-items-center gap-2">
                                            <button type="button" class="btn btn-xs btn-info-600 text-white radius-6 px-12 py-6 fw-semibold d-inline-flex align-items-center gap-1 btn-preview-panduan" data-id="<?php echo $row->id_mapel; ?>">
                                                <iconify-icon icon="lucide:eye"></iconify-icon> Lihat Preview
                                            </button>
                                            <a href="<?php echo url('master/mapelUnduhPanduan/' . $row->id_mapel); ?>" class="btn btn-xs btn-success-600 text-white radius-6 px-12 py-6 fw-semibold d-inline-flex align-items-center gap-1">
                                                <iconify-icon icon="lucide:download"></iconify-icon> Unduh
                                            </a>
                                            <a href="<?php echo url('master/mapelHapusPanduan/' . $row->id_mapel); ?>" class="btn btn-xs btn-danger-100 text-danger-600 radius-6 px-12 py-6 fw-semibold d-inline-flex align-items-center gap-1" onclick="return confirm('Apakah Anda yakin ingin menghapus berkas panduan mapel ini?')">
                                                <iconify-icon icon="lucide:trash-2"></iconify-icon> Hapus Berkas
                                            </a>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="d-flex align-items-center justify-content-end gap-3 mt-24">
                            <a href="<?php echo url('master/mapel'); ?>" class="btn btn-secondary-light radius-8 px-20 py-11">Batal</a>
                            <button type="submit" class="btn btn-primary-600 radius-8 px-20 py-11">Simpan Data</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Preview Panduan Mapel AJAX -->
<div class="modal fade" id="modalPreviewPanduan" tabindex="-1" aria-labelledby="modalPreviewPanduanLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content radius-12 border-0 shadow-lg">
            <div class="modal-header bg-primary-600 text-white radius-top-12">
                <h6 class="modal-title text-white d-flex align-items-center gap-2" id="modalPreviewPanduanLabel">
                    <iconify-icon icon="solar:document-text-bold" class="text-xl"></iconify-icon>
                    <span id="previewModalHeaderTitle">Preview Panduan Mata Pelajaran</span>
                </h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-24">
                <div id="previewLoading" class="text-center py-40">
                    <div class="spinner-border text-primary mb-12" role="status" style="width: 2.5rem; height: 2.5rem;">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <h6 class="fw-bold text-secondary-light">Membaca berkas panduan...</h6>
                </div>
                <div id="previewContent" class="d-none">
                    <div class="d-flex align-items-center justify-content-between bg-neutral-100 p-16 radius-8 mb-16 border flex-wrap gap-2">
                        <div>
                            <span class="fw-bold text-primary-900 d-block text-base" id="previewMapelTitle">Nama Mapel</span>
                            <span class="text-xs text-secondary-light" id="previewFileInfo">file.docx (1.2 MB)</span>
                        </div>
                        <a href="#" id="previewDownloadBtn" class="btn btn-sm btn-primary-600 radius-8 px-16 py-8 d-inline-flex align-items-center gap-1 text-xs font-semibold">
                            <iconify-icon icon="lucide:download"></iconify-icon> Unduh Berkas
                        </a>
                    </div>

                    <!-- Nav Tabs (Khusus PDF) -->
                    <ul class="nav nav-tabs nav-tabs-custom mb-16 d-none" id="previewTabs">
                        <li class="nav-item">
                            <button class="nav-link active fw-semibold text-xs py-8 px-16" id="tab-pdf-btn" type="button" onclick="switchPreviewTab('pdf')">
                                <iconify-icon icon="solar:document-text-bold" class="me-1"></iconify-icon> PDF Viewer
                            </button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link fw-semibold text-xs py-8 px-16" id="tab-text-btn" type="button" onclick="switchPreviewTab('text')">
                                <iconify-icon icon="solar:stars-minimalistic-bold" class="me-1"></iconify-icon> Teks Ekstraksi AI
                            </button>
                        </li>
                    </ul>

                    <!-- Container PDF Viewer -->
                    <div id="previewPdfContainer" class="d-none mb-16">
                        <iframe id="previewPdfFrame" src="" style="width: 100%; height: 500px; border: 1px solid #e2e8f0; border-radius: 8px;"></iframe>
                    </div>

                    <!-- Container Text Extracted -->
                    <div id="previewTextContainer" class="border radius-8 p-16 bg-white" style="max-height: 450px; overflow-y: auto;">
                        <h6 class="text-xs font-bold text-uppercase text-secondary-light mb-12">Hasil Ekstraksi Teks Berkas (Dibaca AI):</h6>
                        <pre id="previewTextBody" class="text-sm text-neutral-800 mb-0" style="white-space: pre-wrap; word-break: break-word; font-family: inherit;"></pre>
                    </div>
                </div>
                <div id="previewError" class="alert alert-danger radius-8 d-none">
                    <span id="previewErrorMsg">Gagal memuat berkas panduan.</span>
                </div>
            </div>
            <div class="modal-footer bg-neutral-50 radius-bottom-12 p-16">
                <button type="button" class="btn btn-secondary-light radius-8 px-20" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>

<script>
    $(document).on('click', '.btn-preview-panduan', function(e) {
        e.preventDefault();
        const mapelId = $(this).data('id');
        const modalEl = new bootstrap.Modal(document.getElementById('modalPreviewPanduan'));
        
        $('#previewLoading').removeClass('d-none');
        $('#previewContent').addClass('d-none');
        $('#previewError').addClass('d-none');
        modalEl.show();

        fetch('<?php echo url("master/mapelPreviewPanduan"); ?>/' + mapelId)
            .then(res => {
                if (!res.ok) {
                    throw new Error('HTTP ' + res.status + ' ' + res.statusText);
                }
                return res.json();
            })
            .then(data => {
                $('#previewLoading').addClass('d-none');
                if (data.status) {
                    $('#previewMapelTitle').text('Panduan Mata Pelajaran: ' + data.nama_mapel);
                    $('#previewFileInfo').text(data.file_panduan + ' (' + data.size + ')');
                    $('#previewDownloadBtn').attr('href', data.download_url);
                    
                    if (data.text_content && data.text_content.trim() !== '') {
                        $('#previewTextBody').text(data.text_content);
                    } else {
                        $('#previewTextBody').text('(Konten teks berkas tidak dapat diekstrak atau berkas berupa file non-teks. Silakan unduh berkas untuk melihat isi selengkapnya).');
                    }

                    if (data.ext === 'pdf' && data.view_file_url) {
                        $('#previewPdfFrame').attr('src', data.view_file_url);
                        $('#previewTabs').removeClass('d-none');
                        switchPreviewTab('pdf');
                    } else {
                        $('#previewPdfFrame').attr('src', '');
                        $('#previewTabs').addClass('d-none');
                        switchPreviewTab('text');
                    }

                    $('#previewContent').removeClass('d-none');
                } else {
                    $('#previewErrorMsg').text(data.message || 'Gagal memuat berkas.');
                    $('#previewError').removeClass('d-none');
                }
            })
            .catch(err => {
                $('#previewLoading').addClass('d-none');
                $('#previewErrorMsg').text('Gagal membaca berkas: ' + (err.message || 'Kesalahan koneksi server'));
                $('#previewError').removeClass('d-none');
            });
    });

    function switchPreviewTab(type) {
        if (type === 'pdf') {
            $('#tab-pdf-btn').addClass('active');
            $('#tab-text-btn').removeClass('active');
            $('#previewPdfContainer').removeClass('d-none');
            $('#previewTextContainer').addClass('d-none');
        } else {
            $('#tab-text-btn').addClass('active');
            $('#tab-pdf-btn').removeClass('active');
            $('#previewTextContainer').removeClass('d-none');
            $('#previewPdfContainer').addClass('d-none');
        }
    }
</script>
