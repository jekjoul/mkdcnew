<?php
defined('BASEPATH') or exit('No direct script access allowed'); ?>

<?php include viewPath('includes/header'); ?>

<?php
// Kelompokkan field berdasarkan kategori agar rapi dan mudah dipilih
$grouped_fields = [];
foreach ($fields as $key => $f) {
    $grp = isset($f['group']) ? $f['group'] : 'Lainnya';
    $grouped_fields[$grp][$key] = $f;
}
?>

<style>
    #inlineEditTable th,
    #inlineEditTable td {
        vertical-align: middle;
        white-space: nowrap;
    }
    #inlineEditTable .sticky-col-no {
        position: sticky;
        left: 0;
        z-index: 2;
        background-color: var(--bs-body-bg, #fff);
    }
    #inlineEditTable thead .sticky-col-no {
        z-index: 3;
        background-color: #f8fafc;
    }
    #inlineEditTable .sticky-col-nama {
        position: sticky;
        left: 55px;
        z-index: 2;
        background-color: var(--bs-body-bg, #fff);
        box-shadow: 2px 0 5px -2px rgba(0, 0, 0, 0.08);
    }
    #inlineEditTable thead .sticky-col-nama {
        z-index: 3;
        background-color: #f8fafc;
    }
    [data-theme="dark"] #inlineEditTable .sticky-col-no,
    [data-theme="dark"] #inlineEditTable .sticky-col-nama {
        background-color: #1b2431;
    }
    [data-theme="dark"] #inlineEditTable thead .sticky-col-no,
    [data-theme="dark"] #inlineEditTable thead .sticky-col-nama {
        background-color: #273142;
    }
</style>

<div class="dashboard-main-body">

    <!-- Description, Filter & Load Action -->
    <div class="row gy-4 mb-24">
        <div class="col-lg-12">
            <div class="card radius-8 border-0 p-20">
                <div class="card-header border-0 pb-12 bg-transparent d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <h6 class="text-primary-light mb-0">Sunting Masal Data PTK</h6>
                        <p class="text-sm text-neutral-200 mt-4 mb-0">
                            Centang kolom/field data PTK yang ingin Anda sunting secara massal dalam satu halaman, lalu klik tombol <strong>Tampilkan Tabel Edit</strong>.
                        </p>
                    </div>
                </div>
                <div class="card-body pt-16">
                    <div class="row gy-3 align-items-end">
                        <div class="col-md-4">
                            <label for="filterStatusKeaktifan" class="form-label fw-semibold text-primary-light text-sm mb-8">Filter Status Keaktifan PTK</label>
                            <select id="filterStatusKeaktifan" class="form-select radius-8">
                                <option value="Aktif" selected>PTK Aktif</option>
                                <option value="Nonaktif">PTK Nonaktif</option>
                                <option value="Semua">Semua PTK (Aktif &amp; Nonaktif)</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" id="btnCheckAll" class="btn btn-outline-primary-600 radius-8 py-11 px-16 d-flex align-items-center gap-2">
                                    <iconify-icon icon="solar:check-read-linear" class="text-lg"></iconify-icon> Pilih Semua Kolom (<?php echo count($fields); ?>)
                                </button>
                                <button type="button" id="btnUncheckAll" class="btn btn-outline-neutral-600 radius-8 py-11 px-16 d-flex align-items-center gap-2">
                                    <iconify-icon icon="solar:close-circle-linear" class="text-lg"></iconify-icon> Reset Pilihan
                                </button>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <button type="button" id="btnLoadTable" class="btn btn-primary-600 radius-8 w-100 py-11 d-flex align-items-center justify-content-center gap-2" disabled>
                                <iconify-icon icon="solar:table-double-columns-linear" class="text-xl"></iconify-icon> Tampilkan Tabel Edit
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Field Selection Checklist Card -->
    <div class="row gy-4 mb-24" id="fieldsCard">
        <div class="col-lg-12">
            <div class="card radius-8 border-0 p-20">
                <div class="card-header border-0 pb-12 bg-transparent d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h6 class="text-primary-light text-md mb-0">Pilih Field / Kolom untuk Diedit</h6>
                        <small class="text-neutral-200">Centang minimal satu atau seluruh field di bawah ini</small>
                    </div>
                    <span class="badge bg-white text-dark px-12 py-6 radius-8 fw-semibold" id="selectedCountBadge">0 kolom dipilih</span>
                </div>
                <div class="card-body">
                    <?php foreach ($grouped_fields as $group_name => $group_items): ?>
                        <div class="mb-20 last-mb-0">
                            <div class="d-flex align-items-center justify-content-between border-bottom pb-8 mb-12">
                                <h6 class="text-sm fw-bold text-primary-600 mb-0 d-flex align-items-center gap-2">
                                    <iconify-icon icon="solar:folder-with-files-bold" class="text-base"></iconify-icon>
                                    <?php echo html_escape($group_name); ?>
                                    <span class="text-xs fw-normal text-neutral-500">(<?php echo count($group_items); ?> kolom)</span>
                                </h6>
                                <button type="button" class="btn btn-xs text-xs text-primary-600 fw-semibold p-0 btn-toggle-group" data-group="<?php echo html_escape($group_name); ?>">
                                    Pilih Kategori Ini
                                </button>
                            </div>
                            <div class="row g-3">
                                <?php foreach ($group_items as $key => $f): ?>
                                    <div class="col-xxl-3 col-lg-4 col-sm-6">
                                        <div class="form-check p-12 border radius-8 d-flex align-items-center gap-2 bg-hover-neutral-50 cursor-pointer field-item-box">
                                            <input type="checkbox" value="<?php echo html_escape($key); ?>" id="field_<?php echo html_escape($key); ?>"
                                                   class="field-checkbox form-check-input mt-0"
                                                   data-group="<?php echo html_escape($group_name); ?>"
                                                   data-label="<?php echo html_escape($f['label']); ?>"
                                                   data-type="<?php echo html_escape($f['type']); ?>"
                                                   data-min-width="<?php echo html_escape($f['min_width'] ?? '160px'); ?>"
                                                   <?php echo isset($f['options']) ? "data-options='" . htmlspecialchars(json_encode($f['options']), ENT_QUOTES, 'UTF-8') . "'" : ""; ?>>
                                            <label for="field_<?php echo html_escape($key); ?>" class="form-check-label text-neutral-800 fw-medium text-sm mb-0 cursor-pointer w-100">
                                                <?php echo html_escape($f['label']); ?>
                                            </label>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Loading Card -->
    <div class="row gy-4 mb-24 d-none" id="loadingSection">
        <div class="col-lg-12">
            <div class="card radius-8 border-0 p-40 text-center">
                <div class="d-flex justify-content-center align-items-center">
                    <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
                <p class="mt-16 text-neutral-500">Mengambil data PTK...</p>
            </div>
        </div>
    </div>

    <!-- Empty Card -->
    <div class="row gy-4 mb-24 d-none" id="emptySection">
        <div class="col-lg-12">
            <div class="card radius-8 border-0 p-40 text-center">
                <iconify-icon icon="solar:users-group-two-rounded-linear" class="text-6xl text-neutral-300 mb-16"></iconify-icon>
                <h6 class="text-neutral-600">Tidak Ada Data PTK</h6>
                <p class="text-neutral-400">Tidak ada PTK yang sesuai dengan filter status keaktifan yang dipilih.</p>
            </div>
        </div>
    </div>

    <!-- Edit Inline Table Card -->
    <div class="row gy-4 mb-24 d-none" id="tableSection">
        <div class="col-lg-12">
            <div class="card radius-8 border-0 p-20">
                <div class="card-header border-0 pb-16 bg-transparent d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <h6 class="text-primary-light mb-0">Tabel Sunting Masal PTK</h6>
                        <small class="text-neutral-200" id="tableSummaryInfo"></small>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <input type="text" id="quickSearchPtk" class="form-control form-control-sm radius-8 bg-white text-dark" placeholder="Cari nama PTK..." style="min-width: 220px;">
                        <button type="button" class="btn btn-success-600 btn-sm radius-8 px-16 py-8 d-flex align-items-center gap-1 btn-save-trigger">
                            <iconify-icon icon="solar:diskette-linear" class="text-lg"></iconify-icon> Simpan Perubahan
                        </button>
                    </div>
                </div>
                <div class="card-body">
                    <form id="inlineEditForm">
                        <div class="table-responsive" style="max-height: 72vh; overflow: auto;">
                            <table class="table bordered-table mb-0" id="inlineEditTable">
                                <thead class="bg-neutral-50" style="position: sticky; top: 0; z-index: 4;">
                                    <tr id="tableHeadRow">
                                        <!-- Built dynamically -->
                                    </tr>
                                </thead>
                                <tbody id="tableBody">
                                    <!-- Built dynamically -->
                                </tbody>
                            </table>
                        </div>
                        <div class="d-flex justify-content-end mt-20">
                            <button type="button" id="btnSave" class="btn btn-success-600 radius-8 px-24 py-11 d-flex align-items-center gap-2 btn-save-trigger">
                                <iconify-icon icon="solar:diskette-linear" class="text-xl"></iconify-icon> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

</div>

<?php include viewPath('includes/footer'); ?>

<script>
$(document).ready(function() {
    let ptkList = [];

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    // Checkbox change listener
    $('.field-checkbox').on('change', function() {
        updateLoadButtonState();
    });

    // Pilih semua kolom
    $('#btnCheckAll').on('click', function() {
        $('.field-checkbox').prop('checked', true);
        updateLoadButtonState();
    });

    // Reset semua kolom
    $('#btnUncheckAll').on('click', function() {
        $('.field-checkbox').prop('checked', false);
        updateLoadButtonState();
    });

    // Toggle per kategori
    $('.btn-toggle-group').on('click', function() {
        const grp = $(this).data('group');
        const $boxes = $('.field-checkbox').filter(function() {
            return $(this).data('group') === grp;
        });
        const allChecked = $boxes.length === $boxes.filter(':checked').length;
        $boxes.prop('checked', !allChecked);
        updateLoadButtonState();
    });

    // Filter pencarian baris cepat di tabel
    $('#quickSearchPtk').on('input', function() {
        const q = $(this).val().toLowerCase().trim();
        $('#tableBody tr').each(function() {
            const nameText = $(this).attr('data-ptk-name') || '';
            if (!q || nameText.indexOf(q) !== -1) {
                $(this).removeClass('d-none');
            } else {
                $(this).addClass('d-none');
            }
        });
    });

    function updateLoadButtonState() {
        const checkedCount = $('.field-checkbox:checked').length;
        $('#selectedCountBadge').text(checkedCount + ' kolom dipilih');
        if (checkedCount > 0) {
            $('#btnLoadTable').removeAttr('disabled');
        } else {
            $('#btnLoadTable').attr('disabled', 'disabled');
        }
    }

    function hideAllSections() {
        $('#loadingSection').addClass('d-none');
        $('#emptySection').addClass('d-none');
        $('#tableSection').addClass('d-none');
    }

    // Load data and render Table
    $('#btnLoadTable').on('click', function() {
        hideAllSections();
        $('#loadingSection').removeClass('d-none');

        const statusFilter = $('#filterStatusKeaktifan').val();

        $.ajax({
            url: '<?php echo url("edit_inline_ptk/get_ptk") ?>',
            type: 'POST',
            data: { status_keaktifan: statusFilter },
            dataType: 'json',
            success: function(response) {
                $('#loadingSection').addClass('d-none');

                if (!response.status) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: response.message
                    });
                    return;
                }

                ptkList = response.ptk;
                if (ptkList.length === 0) {
                    $('#emptySection').removeClass('d-none');
                    return;
                }

                renderEditTable();
            },
            error: function() {
                $('#loadingSection').addClass('d-none');
                Swal.fire({
                    icon: 'error',
                    title: 'Kesalahan Sistem',
                    text: 'Gagal memuat data PTK.'
                });
            }
        });
    });

    function renderEditTable() {
        // 1. Get Checked Fields details
        const selectedFields = [];
        $('.field-checkbox:checked').each(function() {
            selectedFields.push({
                key: $(this).val(),
                label: $(this).data('label'),
                type: $(this).data('type'),
                minWidth: $(this).data('min-width') || '160px',
                options: $(this).data('options') ? $(this).data('options') : null
            });
        });

        if (selectedFields.length === 0) return;

        // 2. Build Headers
        let headHtml = '<th scope="col" class="text-center sticky-col-no" style="width: 55px; min-width: 55px;">No</th>';
        headHtml += '<th scope="col" class="sticky-col-nama" style="min-width: 210px;">Nama PTK</th>';
        selectedFields.forEach(function(f) {
            headHtml += `<th scope="col" style="min-width: ${f.minWidth};">${escapeHtml(f.label)}</th>`;
        });
        $('#tableHeadRow').html(headHtml);

        // 3. Build Body
        let bodyHtml = '';
        ptkList.forEach(function(p, index) {
            const ptkNameLower = (p.nama_ptk || '').toLowerCase();
            const statusPegawai = p.status_pegawai || '-';
            const penugasan = p.penugasan || '-';

            bodyHtml += `<tr data-ptk-name="${escapeHtml(ptkNameLower)}">`;
            bodyHtml += `<td class="text-center sticky-col-no">${index + 1}</td>`;
            bodyHtml += `<td class="sticky-col-nama">`;
            bodyHtml += `<span class="fw-semibold text-neutral-800 d-block">${escapeHtml(p.nama_ptk)}</span>`;
            bodyHtml += `<small class="text-neutral-400">${escapeHtml(statusPegawai)} - ${escapeHtml(penugasan)}</small>`;
            bodyHtml += `</td>`;

            selectedFields.forEach(function(f) {
                let rawVal = (p[f.key] !== null && p[f.key] !== undefined) ? String(p[f.key]) : '';
                // Bersihkan nilai '0' warisan pada kolom wilayah jika ada
                if ((f.key === 'provinsi' || f.key === 'kabupaten' || f.key === 'kecamatan' || f.key === 'kelurahan_desa') && rawVal === '0') {
                    rawVal = '';
                }
                const valTrimmed = rawVal.trim();

                bodyHtml += `<td style="min-width: ${f.minWidth};">`;

                if (f.type === 'select' && Array.isArray(f.options)) {
                    bodyHtml += `<select name="ptk[${p.id_ptk}][${f.key}]" class="form-select radius-8 py-4 px-8" style="min-width: ${f.minWidth};">`;
                    bodyHtml += `<option value="">-- Pilih --</option>`;
                    let matched = false;
                    f.options.forEach(function(opt) {
                        const optStr = String(opt).trim();
                        const isMatch = valTrimmed !== '' && (
                            valTrimmed.toLowerCase() === optStr.toLowerCase() ||
                            (f.key === 'nama_bank' && optStr === 'BSI' && valTrimmed.toLowerCase().indexOf('bsi') !== -1)
                        );
                        if (isMatch) {
                            matched = true;
                        }
                        const selected = isMatch ? 'selected' : '';
                        bodyHtml += `<option value="${escapeHtml(optStr)}" ${selected}>${escapeHtml(optStr)}</option>`;
                    });
                    if (valTrimmed !== '' && !matched) {
                        bodyHtml += `<option value="${escapeHtml(valTrimmed)}" selected>${escapeHtml(valTrimmed)} (Lainnya)</option>`;
                    }
                    bodyHtml += `</select>`;
                } else if (f.type === 'date') {
                    const dateVal = (valTrimmed === '0000-00-00') ? '' : valTrimmed;
                    bodyHtml += `<input type="date" name="ptk[${p.id_ptk}][${f.key}]" class="form-control radius-8 py-4 px-8" style="min-width: ${f.minWidth};" value="${escapeHtml(dateVal)}">`;
                } else if (f.type === 'number') {
                    bodyHtml += `<input type="number" name="ptk[${p.id_ptk}][${f.key}]" class="form-control radius-8 py-4 px-8" style="min-width: ${f.minWidth};" value="${escapeHtml(valTrimmed)}">`;
                } else if (f.type === 'email') {
                    bodyHtml += `<input type="email" name="ptk[${p.id_ptk}][${f.key}]" class="form-control radius-8 py-4 px-8" style="min-width: ${f.minWidth};" value="${escapeHtml(rawVal)}">`;
                } else {
                    bodyHtml += `<input type="text" name="ptk[${p.id_ptk}][${f.key}]" class="form-control radius-8 py-4 px-8" style="min-width: ${f.minWidth};" value="${escapeHtml(rawVal)}">`;
                }

                bodyHtml += `</td>`;
            });
            bodyHtml += `</tr>`;
        });

        $('#tableBody').html(bodyHtml);
        $('#quickSearchPtk').val('');
        $('#tableSummaryInfo').text(`Menampilkan ${ptkList.length} PTK dengan ${selectedFields.length} kolom yang dapat diedit.`);
        $('#tableSection').removeClass('d-none');
    }

    // Save batch action
    $('.btn-save-trigger').on('click', function() {
        const ptkPayload = {};
        $('#inlineEditForm').find('input[name^="ptk["], select[name^="ptk["]').each(function() {
            const nameAttr = $(this).attr('name');
            const match = nameAttr.match(/^ptk\[(\d+)\]\[([a-zA-Z0-9_]+)\]$/);
            if (match) {
                const idPtk = match[1];
                const fieldKey = match[2];
                if (!ptkPayload[idPtk]) {
                    ptkPayload[idPtk] = {};
                }
                ptkPayload[idPtk][fieldKey] = $(this).val();
            }
        });

        Swal.fire({
            title: 'Simpan Perubahan?',
            text: 'Tindakan ini akan memperbarui semua data PTK yang diedit pada tabel.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Ya, Simpan!',
            cancelButtonText: 'Batal'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Menyimpan...',
                    text: 'Sedang menyimpan perubahan data PTK.',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                // Post data sebagai JSON tunggal agar tidak terpotong limit max_input_vars PHP saat semua kolom dipilih
                $.ajax({
                    url: '<?php echo url("edit_inline_ptk/update_batch") ?>',
                    type: 'POST',
                    data: { ptk_json: JSON.stringify(ptkPayload) },
                    dataType: 'json',
                    success: function(response) {
                        Swal.close();
                        if (response.status) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Berhasil',
                                text: response.message
                            }).then(() => {
                                // Reload table
                                $('#btnLoadTable').trigger('click');
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Gagal',
                                text: response.message
                            });
                        }
                    },
                    error: function() {
                        Swal.close();
                        Swal.fire({
                            icon: 'error',
                            title: 'Kesalahan Sistem',
                            text: 'Gagal menyimpan perubahan data PTK.'
                        });
                    }
                });
            }
        });
    });
});
</script>
