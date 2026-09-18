<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <div class="row gy-4">
        <div class="col-lg-12">
            <div class="card basic-data-table">
                <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3 bg-neutral-300">
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <h6 class="text-dark mb-0">Data Mata Pelajaran</h6>
                    </div>
                    <a href="<?php echo url('master/mapelTambah'); ?>" class="btn btn-primary-600 radius-8 px-20 py-11 d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:add-circle-linear" class="text-xl"></iconify-icon> Tambah Mapel
                    </a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table bordered-table mb-0" id="dataTable">
                            <thead>
                                <tr>
                                    <th width="40" class="text-center">Geser</th>
                                    <th>No</th>
                                    <th>Nama Mata Pelajaran</th>
                                    <th>Singkatan</th>
                                    <th class="text-center">Panduan Mapel</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1;
                                foreach ($mapel as $m): ?>
                                    <tr data-id="<?php echo $m->id_mapel; ?>">
                                        <td class="text-center drag-handle" style="cursor: move;">
                                            <iconify-icon icon="lucide:grip-vertical" class="text-xl text-neutral-500"></iconify-icon>
                                        </td>
                                        <td><?php echo $no++; ?></td>
                                        <td><?php echo html_escape($m->nama_mapel); ?></td>
                                        <td><?php echo html_escape($m->mapel_singkat ?: '-'); ?></td>
                                        <td class="text-center">
                                            <?php if (!empty($m->file_panduan)): ?>
                                                <div class="d-inline-flex align-items-center gap-1">
                                                    <button type="button" class="btn btn-xs btn-info-100 text-info-700 radius-6 px-8 py-4 font-semibold btn-preview-panduan border border-info-200" data-id="<?php echo $m->id_mapel; ?>" title="Lihat Preview Berkas Panduan via Modal AJAX">
                                                        <iconify-icon icon="lucide:eye" class="text-sm"></iconify-icon> Lihat
                                                    </button>
                                                    <a href="<?php echo url('master/mapelUnduhPanduan/' . $m->id_mapel); ?>" class="btn btn-xs btn-success-100 text-success-700 radius-6 px-8 py-4 font-semibold border border-success-200" title="Unduh Berkas Panduan">
                                                        <iconify-icon icon="lucide:download" class="text-sm"></iconify-icon> Unduh
                                                    </a>
                                                </div>
                                            <?php else: ?>
                                                <span class="badge bg-neutral-200 text-neutral-600 px-8 py-4 radius-6">Belum Ada</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge <?php echo $m->status == 'Aktif' ? 'bg-success-100 text-success-600' : 'bg-danger-100 text-danger-600'; ?>">
                                                <?php echo $m->status; ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-flex align-items-center gap-10 justify-content-center">
                                                <a href="<?php echo url('master/mapelEdit/' . $m->id_mapel); ?>" class="bg-success-100 text-success-600 bg-hover-success-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle" data-bs-toggle="tooltip" title="Sunting">
                                                    <iconify-icon icon="lucide:edit" class="menu-icon"></iconify-icon>
                                                </a>
                                                <a href="<?php echo url('master/mapelDelete/' . $m->id_mapel); ?>" class="bg-danger-100 text-danger-600 bg-hover-danger-200 fw-medium w-40-px h-40-px d-flex justify-content-center align-items-center rounded-circle" data-bs-toggle="tooltip" title="Hapus" onclick="return confirm('Apakah Anda yakin ingin menghapus data ini?')">
                                                    <iconify-icon icon="material-symbols:delete" class="menu-icon"></iconify-icon>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
    let table = new DataTable('#dataTable', {
        paging: false,
        ordering: false,
        searching: true,
        info: false
    });
    
    const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]');
    const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));

    // Custom Toast Notification
    function showToast(message, type = 'success') {
        // Hapus toast sebelumnya jika ada
        const oldToast = document.getElementById('sort-toast');
        if (oldToast) oldToast.remove();

        const toast = document.createElement('div');
        toast.id = 'sort-toast';
        
        let bgClass = 'bg-success-600';
        let icon = 'lucide:check-circle';
        if (type === 'danger') {
            bgClass = 'bg-danger-600';
            icon = 'lucide:alert-circle';
        } else if (type === 'info') {
            bgClass = 'bg-info-600';
            icon = 'lucide:info';
        }

        toast.className = `position-fixed bottom-0 end-0 m-24 p-16 ${bgClass} text-white radius-8 shadow-lg d-flex align-items-center gap-2`;
        toast.style.zIndex = '9999';
        toast.style.transition = 'opacity 0.3s ease-in-out';
        toast.innerHTML = `
            <iconify-icon icon="${icon}" class="text-xl"></iconify-icon>
            <span class="text-sm fw-medium">${message}</span>
        `;
        document.body.appendChild(toast);
        
        if (type !== 'info') {
            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => toast.remove(), 300);
            }, 2500);
        }
    }

    // Sortable JS Integration
    const tbody = document.querySelector('#dataTable tbody');
    new Sortable(tbody, {
        handle: '.drag-handle',
        animation: 150,
        ghostClass: 'bg-neutral-100',
        onEnd: function() {
            const order = [];
            tbody.querySelectorAll('tr').forEach((tr) => {
                const id = tr.getAttribute('data-id');
                if (id) {
                    order.push(id);
                }
            });

            showToast('Menyimpan urutan mata pelajaran...', 'info');

            fetch('<?php echo url("master/mapelUrutanUpdate"); ?>', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({ order: order })
            })
            .then(response => response.json())
            .then(data => {
                if (data.status === 'success') {
                    showToast(data.message, 'success');
                    
                    // Rerender row numbers dynamically
                    let indexNo = 1;
                    tbody.querySelectorAll('tr').forEach((tr) => {
                        const noTd = tr.querySelector('td:nth-child(2)');
                        if (noTd) {
                            noTd.textContent = indexNo++;
                        }
                    });
                } else {
                    showToast(data.message || 'Gagal menyimpan urutan.', 'danger');
                }
            })
            .catch(err => {
                showToast('Terjadi kesalahan koneksi ke server.', 'danger');
            });
        }
    });

    // Preview Modal AJAX Handler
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