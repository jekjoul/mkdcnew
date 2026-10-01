<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0"><?php echo !empty($row) ? 'Edit Kepanitiaan' : 'Tambah Kepanitiaan Baru'; ?></h6>
            <p class="text-neutral-500 text-sm mb-0">Isi data kepanitiaan dan integrasikan dengan modul ujian, kokurikuler, atau persuratan.</p>
        </div>
        <div>
            <a href="<?php echo url('kepanitiaan') ?>" class="btn btn-neutral-200 text-neutral-700 radius-8 px-20 py-11 d-flex align-items-center gap-2">
                <iconify-icon icon="solar:arrow-left-linear" class="text-xl"></iconify-icon>
                <span>Kembali ke Daftar</span>
            </a>
        </div>
    </div>

    <div class="card border-0 shadow-xs radius-16 overflow-hidden">
        <div class="card-header bg-base py-16 px-24 border-bottom border-neutral-200">
            <h6 class="text-md fw-bold mb-0">Formulir Kepanitiaan</h6>
        </div>
        <div class="card-body p-24">
            <?php echo form_open_multipart('kepanitiaan/simpan', ['class' => 'form-validate', 'id' => 'formKepanitiaan']); ?>
                <input type="hidden" name="id_kepanitiaan" value="<?php echo !empty($row) ? $row->id_kepanitiaan : ''; ?>">

                <div class="row g-4">
                    <!-- 1. Nama Kepanitiaan -->
                    <div class="col-md-8">
                        <label class="form-label text-sm fw-semibold">Nama Kepanitiaan <span class="text-danger">*</span></label>
                        <input type="text" name="nama_kepanitiaan" class="form-control radius-8" placeholder="Contoh: Panitia Asesmen Sumatif Akhir Semester (SAS) Ganjil" value="<?php echo !empty($row) ? htmlspecialchars($row->nama_kepanitiaan) : ''; ?>" required>
                        <span class="text-xs text-secondary-light">Nama resmi kepanitiaan yang akan tercantum di instrumen dan profil tugas tambahan guru.</span>
                    </div>

                    <!-- 2. Kategori Kepanitiaan -->
                    <div class="col-md-4">
                        <label class="form-label text-sm fw-semibold">Kategori Kegiatan <span class="text-danger">*</span></label>
                        <select name="kategori" id="kategoriKepanitiaan" class="form-select radius-8" required>
                            <option value="ujian" <?php echo (!empty($row) && $row->kategori === 'ujian') ? 'selected' : ''; ?>>Asesmen / Ujian Sekolah</option>
                            <option value="kokurikuler" <?php echo (!empty($row) && $row->kategori === 'kokurikuler') ? 'selected' : ''; ?>>Kokurikuler (Projek P5)</option>
                            <option value="ekstrakurikuler" <?php echo (!empty($row) && $row->kategori === 'ekstrakurikuler') ? 'selected' : ''; ?>>Ekstrakurikuler</option>
                            <option value="umum" <?php echo (!empty($row) && $row->kategori === 'umum') ? 'selected' : ''; ?>>Kegiatan Umum / Lainnya</option>
                        </select>
                    </div>

                    <!-- 3. Sub-Jenis Ujian (Kondisional jika kategori = ujian) -->
                    <div class="col-md-4" id="boxSubUjian">
                        <label class="form-label text-sm fw-semibold">Jenis Asesmen / Ujian <span class="text-danger">*</span></label>
                        <select name="sub_jenis_ujian" class="form-select radius-8">
                            <option value="sts" <?php echo (!empty($row) && $row->sub_jenis_ujian === 'sts') ? 'selected' : ''; ?>>Asesmen Tengah Semester (STS / PTS)</option>
                            <option value="sas" <?php echo (!empty($row) && $row->sub_jenis_ujian === 'sas') ? 'selected' : ''; ?>>Asesmen Akhir Semester (SAS / PAS / PAT)</option>
                            <option value="asesmen_madrasah" <?php echo (!empty($row) && $row->sub_jenis_ujian === 'asesmen_madrasah') ? 'selected' : ''; ?>>Asesmen Madrasah / Ujian Sekolah</option>
                            <option value="anbk" <?php echo (!empty($row) && $row->sub_jenis_ujian === 'anbk') ? 'selected' : ''; ?>>ANBK / Asesmen Nasional</option>
                            <option value="lainnya" <?php echo (!empty($row) && $row->sub_jenis_ujian === 'lainnya') ? 'selected' : ''; ?>>Asesmen Lainnya</option>
                        </select>
                        <span class="text-xs text-info-600 d-block mt-1">
                            <iconify-icon icon="solar:info-circle-linear" class="align-middle"></iconify-icon>
                            Otomatis menyediakan <strong>Tab Rekap Nilai Asesmen</strong> (Nilai ATS, Nilai Harian, Nilai UH &amp; % Keterisian ATS) serta Tab Kisi-Kisi &amp; Soal Ujian terintegrasi.
                        </span>
                    </div>

                    <!-- 4. Tahun Pelajaran -->
                    <div class="col-md-4">
                        <label class="form-label text-sm fw-semibold">Tahun Pelajaran &amp; Semester <span class="text-danger">*</span></label>
                        <select name="id_tahun_pelajaran" class="form-select radius-8" required>
                            <?php foreach ($tp_list as $tp): ?>
                                <option value="<?php echo $tp->id_tahun_pelajaran ?>" <?php echo ((!empty($row) && $row->id_tahun_pelajaran == $tp->id_tahun_pelajaran) || (empty($row) && !empty($tp_aktif) && $tp_aktif->id_tahun_pelajaran == $tp->id_tahun_pelajaran)) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($tp->tahun_pelajaran . ' - ' . $tp->semester . ($tp->status === 'Aktif' ? ' (Aktif)' : '')); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- 5. Lembaga / Unit Pendidikan -->
                    <div class="col-md-4">
                        <label class="form-label text-sm fw-semibold">Lembaga / Naungan</label>
                        <select name="id_lembaga" class="form-select radius-8">
                            <option value="">Semua Lembaga / Umum</option>
                            <?php foreach ($lembaga_list as $lem): ?>
                                <option value="<?php echo $lem->id_lembaga ?>" <?php echo (!empty($row) && $row->id_lembaga == $lem->id_lembaga) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($lem->nama_lembaga . (!empty($lem->nama_lembaga_singkat) ? ' (' . $lem->nama_lembaga_singkat . ')' : '')); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="text-xs text-secondary-light">Pilih lembaga (SMP / SMA) agar kepanitiaan asesmen otomatis menampilkan rombel &amp; tingkat lembaga tersebut.</span>
                    </div>

                    <!-- 6. Relasi Kegiatan Kokurikuler & Ekstrakurikuler (Multi-Select) -->
                    <div class="col-12" id="boxKegiatanTerkait">
                        <label class="form-label text-sm fw-semibold">Integrasikan dengan Kegiatan Kokurikuler / Ekstrakurikuler (Bisa Lebih Dari Satu)</label>
                        <select name="kegiatan_terkait[]" id="selectKegiatanTerkait" class="form-select radius-8" multiple style="width: 100%;">
                            <optgroup label="Kegiatan Kokurikuler (Projek P5)">
                                <?php foreach ($kokurikuler_list as $koku): 
                                    $val = 'kokurikuler_' . $koku->id_kokurikuler;
                                    $sel = in_array($val, $selected_kegiatan, true) ? 'selected' : '';
                                ?>
                                    <option value="<?php echo $val; ?>" <?php echo $sel; ?>>[Kokurikuler] <?php echo htmlspecialchars($koku->nama_kokurikuler); ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                            <optgroup label="Kegiatan Ekstrakurikuler">
                                <?php foreach ($ekskul_list as $eks): 
                                    $val = 'ekstrakurikuler_' . $eks->id_ekskul;
                                    $sel = in_array($val, $selected_kegiatan, true) ? 'selected' : '';
                                ?>
                                    <option value="<?php echo $val; ?>" <?php echo $sel; ?>>[Ekstrakurikuler] <?php echo htmlspecialchars($eks->nama_ekskul); ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        </select>
                        <span class="text-xs text-secondary-light">Pilih satu atau beberapa kegiatan yang dinaungi oleh kepanitiaan ini (misal: Panitia Pameran Karya P5 &amp; Pentas Seni).</span>
                    </div>

                    <!-- Info Catatan SK -->
                    <div class="col-12">
                        <div class="alert alert-info bg-info-50 text-info-700 border-info-200 radius-8 p-16 d-flex align-items-center gap-3">
                            <iconify-icon icon="solar:info-circle-bold" class="text-2xl flex-shrink-0 text-info"></iconify-icon>
                            <div class="text-sm">
                                <strong>Catatan Dokumen SK:</strong> Dokumen SK Penugasan dapat dihubungkan langsung dari modul Persuratan atau diunggah di <strong>Tab SK Penugasan</strong> pada halaman detail kepanitiaan.
                            </div>
                        </div>
                    </div>

                    <!-- Target Instrumen Dokumen yang Harus Diunggah (Sortable Drag & Drop + In-line Add) -->
                    <div class="col-12">
                        <div class="card p-20 radius-12 border bg-neutral-50 shadow-none">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-16 pb-12 border-bottom border-neutral-200">
                                <div>
                                    <h6 class="text-sm fw-bold mb-1 text-neutral-800 d-flex align-items-center gap-2">
                                        <iconify-icon icon="solar:checklist-minimalistic-bold" class="text-primary text-lg"></iconify-icon>
                                        <span>Target Instrumen Dokumen yang Harus Diunggah</span>
                                    </h6>
                                    <p class="text-xs text-secondary-light mb-0">
                                        Pilih dokumen wajib untuk kepanitiaan ini. Urutkan susunan berkas dengan cara <strong>drag and drop</strong> (geser ikon pegangan <iconify-icon icon="solar:menu-dots-bold" class="align-middle"></iconify-icon>) atau tombol panah.
                                    </p>
                                </div>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <button type="button" class="btn btn-sm btn-primary radius-8 px-12 py-6 d-flex align-items-center gap-1" id="btnBukaTambahJenisForm">
                                        <iconify-icon icon="solar:add-circle-linear" class="text-base"></iconify-icon>
                                        <span>Tambah Tipe Baru</span>
                                    </button>
                                    <button type="button" class="btn btn-xs btn-outline-primary radius-6 px-10 py-6" id="btnCheckAllDocs">Centang Semua</button>
                                    <button type="button" class="btn btn-xs btn-outline-neutral radius-6 px-10 py-6" id="btnUncheckAllDocs">Batal Semua</button>
                                </div>
                            </div>

                            <!-- In-line Form Tambah Tipe Dokumen Baru -->
                            <div id="boxTambahJenisForm" class="p-16 radius-10 bg-white border border-primary-200 shadow-xs mb-16" style="display: none;">
                                <div class="d-flex align-items-center justify-content-between mb-8">
                                    <span class="text-xs fw-bold text-primary-700 d-flex align-items-center gap-1">
                                        <iconify-icon icon="solar:add-square-bold"></iconify-icon>
                                        Tambah Tipe Dokumen Baru ke Sistem
                                    </span>
                                    <button type="button" class="btn-close text-xs" id="btnTutupTambahJenisForm" aria-label="Tutup"></button>
                                </div>
                                <div class="input-group">
                                    <input type="text" id="inputNamaJenisBaruForm" class="form-control form-control-sm radius-6" placeholder="Contoh: Denah Ruang &amp; Meja Ujian, Lembar Verifikasi, dll...">
                                    <button type="button" class="btn btn-primary btn-sm radius-6 px-16 d-flex align-items-center gap-1" id="btnSimpanJenisBaruForm">
                                        <iconify-icon icon="solar:diskette-bold"></iconify-icon>
                                        <span>Simpan &amp; Masukkan ke List</span>
                                    </button>
                                </div>
                                <span class="text-2xs text-secondary-light mt-1 d-block">Tipe dokumen baru akan langsung muncul di daftar di bawah dan otomatis tercentang sebagai target wajib.</span>
                            </div>

                            <!-- Sortable List Container (Drag & Drop) -->
                            <div class="doc-sortable-list" id="sortableDocList">
                                <?php if (!empty($jenis_dokumen_list)): ?>
                                    <?php 
                                    $order_no = 1;
                                    foreach ($jenis_dokumen_list as $jd): 
                                        $checked = '';
                                        if (!empty($selected_target_dokumen)) {
                                            $checked = in_array((int)$jd->id_jenis_dokumen, $selected_target_dokumen, true) ? 'checked' : '';
                                        } else {
                                            // Default centang dokumen umum untuk kepanitiaan baru
                                            $default_check = ['sk kepanitiaan', 'panduan & juknis kegiatan', 'jadwal pelaksanaan kegiatan', 'daftar hadir panitia', 'berita acara kegiatan', 'dokumentasi foto & video kegiatan', 'laporan pertanggungjawaban (lpj)'];
                                            if (in_array(strtolower($jd->nama_jenis_dokumen), $default_check)) {
                                                $checked = 'checked';
                                            }
                                        }
                                        $is_active = ($checked === 'checked');
                                    ?>
                                        <div class="doc-sortable-item <?php echo $is_active ? 'is-checked' : ''; ?>" draggable="true" data-id="<?php echo $jd->id_jenis_dokumen; ?>">
                                            <div class="drag-handle" title="Tahan dan geser untuk menyusun urutan">
                                                <iconify-icon icon="solar:menu-dots-bold" class="text-secondary-light text-lg"></iconify-icon>
                                            </div>
                                            <span class="doc-order-badge <?php echo $is_active ? 'bg-primary-100 text-primary-700' : 'bg-neutral-200 text-neutral-600'; ?>">
                                                <?php echo $order_no++; ?>
                                            </span>
                                            <div class="form-check d-flex align-items-center gap-2 mb-0 flex-grow-1">
                                                <input class="form-check-input check-target-doc mt-0" type="checkbox" name="target_dokumen[]" value="<?php echo $jd->id_jenis_dokumen; ?>" id="doc_<?php echo $jd->id_jenis_dokumen; ?>" <?php echo $checked; ?>>
                                                <label class="form-check-label text-sm fw-medium text-neutral-800 cursor-pointer flex-grow-1 mb-0 user-select-none" for="doc_<?php echo $jd->id_jenis_dokumen; ?>">
                                                    <?php echo htmlspecialchars($jd->nama_jenis_dokumen); ?>
                                                </label>
                                            </div>
                                            <span class="badge <?php echo $is_active ? 'bg-primary-50 text-primary-700 border border-primary-200' : 'bg-neutral-100 text-neutral-400'; ?> radius-4 text-2xs fw-semibold badge-doc-status">
                                                <?php echo $is_active ? 'Target Wajib' : 'Tidak Dipilih'; ?>
                                            </span>
                                            <div class="doc-move-actions d-flex align-items-center gap-1">
                                                <button type="button" class="btn btn-xs btn-outline-neutral p-4 radius-4 btn-doc-up" title="Pindah ke Atas">
                                                    <iconify-icon icon="solar:alt-arrow-up-linear"></iconify-icon>
                                                </button>
                                                <button type="button" class="btn btn-xs btn-outline-neutral p-4 radius-4 btn-doc-down" title="Pindah ke Bawah">
                                                    <iconify-icon icon="solar:alt-arrow-down-linear"></iconify-icon>
                                                </button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- 7. Tanggal Pelaksanaan -->
                    <div class="col-md-4">
                        <label class="form-label text-sm fw-semibold">Tanggal Mulai</label>
                        <input type="date" name="tanggal_mulai" class="form-control radius-8" value="<?php echo !empty($row->tanggal_mulai) ? $row->tanggal_mulai : ''; ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-sm fw-semibold">Tanggal Selesai</label>
                        <input type="date" name="tanggal_selesai" class="form-control radius-8" value="<?php echo !empty($row->tanggal_selesai) ? $row->tanggal_selesai : ''; ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label text-sm fw-semibold">Status Kepanitiaan</label>
                        <select name="status" class="form-select radius-8">
                            <option value="Berjalan" <?php echo (!empty($row) && $row->status === 'Berjalan') ? 'selected' : ''; ?>>Berjalan (Aktif)</option>
                            <option value="Selesai" <?php echo (!empty($row) && $row->status === 'Selesai') ? 'selected' : ''; ?>>Selesai</option>
                            <option value="Draft" <?php echo (!empty($row) && $row->status === 'Draft') ? 'selected' : ''; ?>>Draft</option>
                        </select>
                    </div>

                    <!-- 8. Deskripsi / Catatan Tambahan -->
                    <div class="col-12">
                        <label class="form-label text-sm fw-semibold">Deskripsi / Ruang Lingkup Kepanitiaan</label>
                        <textarea name="deskripsi" class="form-control radius-8" rows="3" placeholder="Tuliskan catatan, tema, atau rincian kegiatan kepanitiaan ini..."><?php echo !empty($row) ? htmlspecialchars($row->deskripsi) : ''; ?></textarea>
                    </div>
                </div>

                <div class="d-flex align-items-center justify-content-end gap-3 mt-32 pt-20 border-top border-neutral-200">
                    <a href="<?php echo url('kepanitiaan') ?>" class="btn btn-neutral-200 text-neutral-700 radius-8 px-24 py-11">Batal</a>
                    <button type="submit" class="btn btn-primary radius-8 px-28 py-11 d-flex align-items-center gap-2">
                        <iconify-icon icon="solar:check-read-linear" class="text-xl"></iconify-icon>
                        <span><?php echo !empty($row) ? 'Perbarui Kepanitiaan' : 'Simpan &amp; Lanjutkan ke Detail'; ?></span>
                    </button>
                </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const katSelect = document.getElementById('kategoriKepanitiaan');
    const boxSubUjian = document.getElementById('boxSubUjian');
    const boxKegiatan = document.getElementById('boxKegiatanTerkait');

    function toggleCategoryFields() {
        const val = katSelect.value;
        if (val === 'ujian') {
            boxSubUjian.style.display = 'block';
            boxKegiatan.style.display = 'none';
        } else if (val === 'kokurikuler' || val === 'ekstrakurikuler') {
            boxSubUjian.style.display = 'none';
            boxKegiatan.style.display = 'block';
        } else {
            boxSubUjian.style.display = 'none';
            boxKegiatan.style.display = 'block';
        }
    }

    katSelect.addEventListener('change', toggleCategoryFields);
    toggleCategoryFields();

    // Check All / Uncheck All Target Dokumen
    const btnCheckAll = document.getElementById('btnCheckAllDocs');
    const btnUncheckAll = document.getElementById('btnUncheckAllDocs');
    const checkboxes = document.querySelectorAll('.check-target-doc');

    if (btnCheckAll) {
        btnCheckAll.addEventListener('click', function() {
            document.querySelectorAll('.check-target-doc').forEach(cb => {
                cb.checked = true;
            });
            updateDocOrders();
        });
    }
    if (btnUncheckAll) {
        btnUncheckAll.addEventListener('click', function() {
            document.querySelectorAll('.check-target-doc').forEach(cb => {
                cb.checked = false;
            });
            updateDocOrders();
        });
    }

    // In-line Add & Sortable Drag and Drop Target Dokumen
    const btnBukaTambah = document.getElementById('btnBukaTambahJenisForm');
    const btnTutupTambah = document.getElementById('btnTutupTambahJenisForm');
    const boxTambah = document.getElementById('boxTambahJenisForm');
    const inputNamaJenis = document.getElementById('inputNamaJenisBaruForm');
    const btnSimpanJenis = document.getElementById('btnSimpanJenisBaruForm');
    const sortableList = document.getElementById('sortableDocList');

    if (btnBukaTambah && boxTambah) {
        btnBukaTambah.addEventListener('click', function() {
            const isHidden = (boxTambah.style.display === 'none' || boxTambah.style.display === '');
            boxTambah.style.display = isHidden ? 'block' : 'none';
            if (isHidden && inputNamaJenis) {
                inputNamaJenis.focus();
            }
        });
    }
    if (btnTutupTambah && boxTambah) {
        btnTutupTambah.addEventListener('click', function() {
            boxTambah.style.display = 'none';
        });
    }

    function updateDocOrders() {
        if (!sortableList) return;
        const items = sortableList.querySelectorAll('.doc-sortable-item');
        items.forEach((item, index) => {
            const orderNo = index + 1;
            const badge = item.querySelector('.doc-order-badge');
            const checkbox = item.querySelector('.check-target-doc');
            const statusBadge = item.querySelector('.badge-doc-status');

            if (badge) badge.textContent = orderNo;

            if (checkbox && checkbox.checked) {
                item.classList.add('is-checked');
                if (badge) {
                    badge.className = 'doc-order-badge bg-primary-100 text-primary-700';
                }
                if (statusBadge) {
                    statusBadge.className = 'badge bg-primary-50 text-primary-700 border border-primary-200 radius-4 text-2xs fw-semibold badge-doc-status';
                    statusBadge.textContent = 'Target Wajib';
                }
            } else {
                item.classList.remove('is-checked');
                if (badge) {
                    badge.className = 'doc-order-badge bg-neutral-200 text-neutral-600';
                }
                if (statusBadge) {
                    statusBadge.className = 'badge bg-neutral-100 text-neutral-400 radius-4 text-2xs fw-semibold badge-doc-status';
                    statusBadge.textContent = 'Tidak Dipilih';
                }
            }
        });
    }

    let draggedItem = null;

    function bindDragAndDrop(item) {
        item.addEventListener('dragstart', function(e) {
            draggedItem = this;
            this.classList.add('dragging');
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', this.getAttribute('data-id'));
        });

        item.addEventListener('dragend', function() {
            this.classList.remove('dragging');
            if (sortableList) {
                sortableList.querySelectorAll('.doc-sortable-item').forEach(el => {
                    el.classList.remove('drag-over-top', 'drag-over-bottom');
                });
            }
            draggedItem = null;
            updateDocOrders();
        });

        item.addEventListener('dragover', function(e) {
            e.preventDefault();
            e.dataTransfer.dropEffect = 'move';
            if (!draggedItem || draggedItem === this) return;

            const bounding = this.getBoundingClientRect();
            const offset = e.clientY - bounding.top;
            if (offset < bounding.height / 2) {
                this.classList.add('drag-over-top');
                this.classList.remove('drag-over-bottom');
            } else {
                this.classList.add('drag-over-bottom');
                this.classList.remove('drag-over-top');
            }
        });

        item.addEventListener('dragleave', function() {
            this.classList.remove('drag-over-top', 'drag-over-bottom');
        });

        item.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('drag-over-top', 'drag-over-bottom');
            if (!draggedItem || draggedItem === this) return;

            const bounding = this.getBoundingClientRect();
            const offset = e.clientY - bounding.top;
            if (offset < bounding.height / 2) {
                sortableList.insertBefore(draggedItem, this);
            } else {
                sortableList.insertBefore(draggedItem, this.nextSibling);
            }
            updateDocOrders();
        });

        const cb = item.querySelector('.check-target-doc');
        if (cb) {
            cb.addEventListener('change', updateDocOrders);
        }

        const btnUp = item.querySelector('.btn-doc-up');
        const btnDown = item.querySelector('.btn-doc-down');

        if (btnUp) {
            btnUp.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const prev = item.previousElementSibling;
                if (prev) {
                    sortableList.insertBefore(item, prev);
                    updateDocOrders();
                }
            });
        }
        if (btnDown) {
            btnDown.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                const next = item.nextElementSibling;
                if (next) {
                    sortableList.insertBefore(next, item);
                    updateDocOrders();
                }
            });
        }
    }

    if (sortableList) {
        sortableList.querySelectorAll('.doc-sortable-item').forEach(bindDragAndDrop);
    }

    // Simpan Jenis Baru via AJAX
    if (btnSimpanJenis && inputNamaJenis) {
        btnSimpanJenis.addEventListener('click', function() {
            const nama = inputNamaJenis.value.trim();
            if (!nama) {
                alert('Silakan masukkan nama tipe dokumen baru terlebih dahulu!');
                inputNamaJenis.focus();
                return;
            }

            btnSimpanJenis.disabled = true;
            btnSimpanJenis.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menyimpan...';

            const formData = new FormData();
            formData.append('nama_jenis_dokumen', nama);

            fetch('<?php echo url('kepanitiaan/ajax_tambah_jenis_dokumen'); ?>', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                btnSimpanJenis.disabled = false;
                btnSimpanJenis.innerHTML = '<iconify-icon icon="solar:diskette-bold"></iconify-icon><span>Simpan &amp; Masukkan ke List</span>';

                if (data.status === 'success' || data.id) {
                    // Cek jika sudah ada di list
                    const existing = sortableList.querySelector(`.doc-sortable-item[data-id="${data.id}"]`);
                    if (existing) {
                        const cb = existing.querySelector('.check-target-doc');
                        if (cb) cb.checked = true;
                        existing.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        existing.classList.add('item-highlight-new');
                        setTimeout(() => existing.classList.remove('item-highlight-new'), 2500);
                        updateDocOrders();
                        boxTambah.style.display = 'none';
                        inputNamaJenis.value = '';
                        return;
                    }

                    // Buat elemen baru
                    const newItem = document.createElement('div');
                    newItem.className = 'doc-sortable-item is-checked item-highlight-new';
                    newItem.setAttribute('draggable', 'true');
                    newItem.setAttribute('data-id', data.id);
                    newItem.innerHTML = `
                        <div class="drag-handle" title="Tahan dan geser untuk menyusun urutan">
                            <iconify-icon icon="solar:menu-dots-bold" class="text-secondary-light text-lg"></iconify-icon>
                        </div>
                        <span class="doc-order-badge bg-primary-100 text-primary-700">#</span>
                        <div class="form-check d-flex align-items-center gap-2 mb-0 flex-grow-1">
                            <input class="form-check-input check-target-doc mt-0" type="checkbox" name="target_dokumen[]" value="${data.id}" id="doc_${data.id}" checked>
                            <label class="form-check-label text-sm fw-medium text-neutral-800 cursor-pointer flex-grow-1 mb-0 user-select-none" for="doc_${data.id}">
                                ${data.nama}
                            </label>
                        </div>
                        <span class="badge bg-primary-50 text-primary-700 border border-primary-200 radius-4 text-2xs fw-semibold badge-doc-status">
                            Target Wajib
                        </span>
                        <div class="doc-move-actions d-flex align-items-center gap-1">
                            <button type="button" class="btn btn-xs btn-outline-neutral p-4 radius-4 btn-doc-up" title="Pindah ke Atas">
                                <iconify-icon icon="solar:alt-arrow-up-linear"></iconify-icon>
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-neutral p-4 radius-4 btn-doc-down" title="Pindah ke Bawah">
                                <iconify-icon icon="solar:alt-arrow-down-linear"></iconify-icon>
                            </button>
                        </div>
                    `;

                    sortableList.appendChild(newItem);
                    bindDragAndDrop(newItem);
                    updateDocOrders();
                    newItem.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    setTimeout(() => newItem.classList.remove('item-highlight-new'), 2500);

                    boxTambah.style.display = 'none';
                    inputNamaJenis.value = '';
                } else {
                    alert(data.message || 'Gagal menambahkan tipe dokumen.');
                }
            })
            .catch(err => {
                btnSimpanJenis.disabled = false;
                btnSimpanJenis.innerHTML = '<iconify-icon icon="solar:diskette-bold"></iconify-icon><span>Simpan &amp; Masukkan ke List</span>';
                alert('Terjadi kesalahan koneksi.');
            });
        });
    }
});
</script>

<style>
.doc-sortable-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.doc-sortable-item {
    transition: background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease, transform 0.15s ease;
    user-select: none;
    border: 1px solid #E2E8F0;
    background: #FFFFFF;
    border-radius: 10px;
    padding: 10px 14px;
    display: flex;
    align-items: center;
    gap: 12px;
}
.doc-sortable-item:hover {
    border-color: #CBD5E1;
    box-shadow: 0 2px 6px rgba(0,0,0,0.04);
}
.doc-sortable-item.is-checked {
    border-color: #C7D7FE;
    background: #F8FAFC;
}
.doc-sortable-item.is-checked:hover {
    border-color: #A4BCFD;
}
.doc-sortable-item.dragging {
    opacity: 0.45;
    background: #EEF4FF;
    border: 2px dashed #485EC4;
    transform: scale(0.99);
}
.doc-sortable-item.drag-over-top {
    border-top: 3px solid #485EC4 !important;
}
.doc-sortable-item.drag-over-bottom {
    border-bottom: 3px solid #485EC4 !important;
}
.drag-handle {
    cursor: grab;
    color: #94A3B8;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 4px 6px;
    border-radius: 4px;
}
.drag-handle:hover {
    color: #485EC4;
    background: #F1F5F9;
}
.drag-handle:active {
    cursor: grabbing;
}
.doc-order-badge {
    min-width: 24px;
    height: 24px;
    border-radius: 6px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    font-weight: 700;
}
.btn-doc-up, .btn-doc-down {
    width: 26px;
    height: 26px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    color: #64748B;
    border: 1px solid #E2E8F0;
}
.btn-doc-up:hover, .btn-doc-down:hover {
    color: #485EC4;
    background: #EFF4FF;
    border-color: #C7D7FE;
}
@keyframes highlightNewItem {
    0% { background-color: #D1FADF; border-color: #32D583; }
    100% { background-color: #F8FAFC; border-color: #C7D7FE; }
}
.item-highlight-new {
    animation: highlightNewItem 2s ease forwards;
}
</style>

<?php include viewPath('includes/footer'); ?>
