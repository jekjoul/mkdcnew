<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <!-- Breadcrumb & Flash Message -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0">Template Penggajian Guru & Pegawai</h6>
            <span class="text-secondary-light text-sm">Pengaturan Gaji Pokok TAS, Tarif Transport Khusus, & Template Tunjangan Tetap Rutin</span>
        </div>
        <ul class="d-flex align-items-center gap-2">
            <li class="fw-medium">
                <a href="<?php echo url('penggajian') ?>" class="d-flex align-items-center gap-1 hover-text-primary">
                    <iconify-icon icon="solar:wallet-money-bold" class="icon text-lg"></iconify-icon>
                    Penggajian
                </a>
            </li>
            <li>-</li>
            <li class="fw-medium text-secondary-light">Template PTK</li>
        </ul>
    </div>

    <?php if ($this->session->flashdata('alert')): ?>
        <div class="alert alert-<?php echo $this->session->flashdata('alert_type') ?: 'info'; ?> alert-dismissible fade show" role="alert">
            <?php echo $this->session->flashdata('alert'); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="alert alert-info d-flex align-items-center gap-3 mb-24 radius-8 border">
        <div class="text-2xl"><iconify-icon icon="solar:info-circle-bold"></iconify-icon></div>
        <div>
            <strong>Informasi Template Penggajian:</strong>
            <p class="mb-0 text-sm">
                Setiap guru atau pegawai TAS yang memiliki tugas tetap bulanan (seperti <em>Wakasek, Bendahara, Operator, Pengelola MBG</em>) atau pegawai yang memiliki <em>gaji pokok</em> dapat disetting di sini sekali saja. Setiap kali Anda membuat periode penggajian baru atau mengklik kalkulasi, tunjangan tetap ini akan otomatis terisi ke slip masing-masing.
            </p>
        </div>
    </div>

    <!-- Tabel Template PTK -->
    <div class="card basic-data-table">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-3 bg-neutral-100">
            <h6 class="text-dark mb-0">Daftar Guru & Pegawai (<?php echo count($ptk_list); ?> Orang)</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table bordered-table align-middle mb-0" id="dataTable">
                    <thead>
                        <tr>
                            <th width="40">No</th>
                            <th>Nama PTK</th>
                            <th>Penugasan & NIY</th>
                            <th class="text-end">Gaji Pokok (TAS)</th>
                            <th class="text-end">Tarif Transport / Hari</th>
                            <th>Tunjangan Rutin Terpasang</th>
                            <th class="text-end">Total Tunjangan</th>
                            <th class="text-center" width="120">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($ptk_list as $p): ?>
                            <?php
                            $rate_transport_display = ($p->rate_transport !== null && (float)$p->rate_transport > 0)
                                                    ? 'Rp ' . number_format((float)$p->rate_transport, 0, ',', '.') . ' <span class="badge bg-primary-50 text-primary-600 text-xs">Khusus</span>'
                                                    : 'Rp ' . number_format((float)$tarif_global['rate_transport_default'], 0, ',', '.') . ' <span class="badge bg-neutral-200 text-muted text-xs">Default</span>';
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <strong class="text-dark"><?php echo html_escape($p->nama_ptk . ($p->gelar_belakang ? ', ' . $p->gelar_belakang : '')); ?></strong>
                                    <?php if (!empty($p->nomor_rekening)): ?>
                                        <div class="text-xs text-muted">
                                            Rek: <?php echo html_escape($p->nama_bank ?: 'Bank'); ?> - <?php echo html_escape($p->nomor_rekening); ?> (a.n <?php echo html_escape($p->atas_nama ?: $p->nama_ptk); ?>)
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-<?php echo ($p->penugasan === 'TAS') ? 'warning' : 'primary'; ?>-100 text-<?php echo ($p->penugasan === 'TAS') ? 'warning' : 'primary'; ?>-600">
                                        <?php echo html_escape($p->penugasan); ?>
                                    </span>
                                    <div class="text-xs text-muted mt-1">NIY: <?php echo html_escape($p->niy ?: '-'); ?></div>
                                </td>
                                <td class="text-end">
                                    <?php if ((float)$p->gaji_pokok > 0): ?>
                                        <span class="fw-semibold text-dark">Rp <?php echo number_format((float)$p->gaji_pokok, 0, ',', '.'); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <?php echo $rate_transport_display; ?>
                                </td>
                                <td>
                                    <?php if (!empty($p->tunjangan_rutin)): ?>
                                        <div class="d-flex flex-wrap gap-1">
                                            <?php foreach ($p->tunjangan_rutin as $tr): ?>
                                                <span class="badge bg-info-50 text-info-700 border border-info-200 text-xs">
                                                    <?php echo html_escape($tr->nama_tunjangan); ?> (Rp <?php echo number_format((float)$tr->nominal, 0, ',', '.'); ?>)
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="text-muted text-xs">Tidak ada tunjangan tetap</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end fw-semibold text-info-700">
                                    Rp <?php echo number_format((float)$p->total_tunjangan_rutin, 0, ',', '.'); ?>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-primary-600 radius-4 px-10 py-6" onclick="editTemplatePtk(<?php echo htmlspecialchars(json_encode($p), ENT_QUOTES, 'UTF-8'); ?>)">
                                        <iconify-icon icon="solar:pen-new-square-bold"></iconify-icon> Setting
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal Setting Template PTK -->
<div class="modal fade" id="modalSettingPtk" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-primary-600 text-white">
                <h6 class="modal-title text-white" id="modalPtkTitle">Setting Template Penggajian PTK</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="<?php echo url('penggajian/template_ptk_simpan'); ?>" method="POST" id="formSettingPtk">
                <input type="hidden" name="id_ptk" id="ptk_id" value="">
                
                <div class="modal-body">
                    <!-- Nav Tabs di dalam modal -->
                    <ul class="nav nav-tabs mb-3" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" data-bs-toggle="tab" href="#tabGajiPokokTransport">Gaji Pokok & Transport</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#tabTunjanganRutin">Tunjangan Rutin Bulanan</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" data-bs-toggle="tab" href="#tabRekening">Informasi Rekening Bank</a>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- Tab 1: Gaji Pokok & Transport -->
                        <div class="tab-pane fade show active" id="tabGajiPokokTransport">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Gaji Pokok Bulanan (Rp)</label>
                                    <input type="number" name="gaji_pokok" id="ptk_gaji_pokok" class="form-control" placeholder="Contoh: 1500000 (khususnya untuk pegawai TAS)" min="0">
                                    <span class="text-xs text-muted">Isi 0 atau kosongkan jika tidak memiliki gaji pokok tetap.</span>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-semibold">Tarif Honor Transport Khusus (Rp / Hari)</label>
                                    <input type="number" name="rate_transport" id="ptk_rate_transport" class="form-control" placeholder="Kosongkan jika mengikuti tarif default (Rp <?php echo number_format($tarif_global['rate_transport_default'], 0, ',', '.'); ?>)" min="0">
                                    <span class="text-xs text-muted">Jika diisi, nilai ini yang akan dipakai menggantikan tarif default sekolah.</span>
                                </div>
                            </div>
                        </div>

                        <!-- Tab 2: Tunjangan Rutin -->
                        <div class="tab-pane fade" id="tabTunjanganRutin">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="fw-semibold text-sm">Tunjangan Tambahan Rutin Bulanan (Wakasek, Operator, MBG, Bendahara, dll):</span>
                                <button type="button" class="btn btn-sm btn-outline-success" onclick="addTunjanganRow('', 0, '')">
                                    <iconify-icon icon="solar:add-circle-bold"></iconify-icon> Tambah Baris
                                </button>
                            </div>
                            <div id="tunjanganContainer">
                                <!-- Baris dinamis akan di-generate via JS -->
                            </div>
                        </div>

                        <!-- Tab 3: Rekening Bank -->
                        <div class="tab-pane fade" id="tabRekening">
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-semibold">Nama Bank</label>
                                    <select name="nama_bank" id="ptk_nama_bank" class="form-select">
                                        <option value="">-- Pilih Bank --</option>
                                        <?php
                                        $list_bank = function_exists('get_list_bank') ? get_list_bank() : [];
                                        foreach ($list_bank as $b):
                                        ?>
                                            <option value="<?php echo html_escape($b); ?>"><?php echo html_escape($b); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-semibold">Nomor Rekening</label>
                                    <input type="text" name="nomor_rekening" id="ptk_nomor_rekening" class="form-control" placeholder="Nomor rekening">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label class="form-label fw-semibold">Atas Nama</label>
                                    <input type="text" name="atas_nama" id="ptk_atas_nama" class="form-control" placeholder="Nama pemilik rekening">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary-600 px-24">Simpan Template PTK</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
var tunjanganIdx = 0;
var masterTunjanganList = <?php echo json_encode($master_tunjangan); ?>;

function addTunjanganRow(nama, nominal, keterangan, idTunjangan) {
    var container = document.getElementById('tunjanganContainer');
    var div = document.createElement('div');
    div.className = 'row g-2 align-items-center mb-2 tunjangan-item';
    div.id = 'tunj_row_' + tunjanganIdx;

    var options = '<option value="">-- Pilih dari Master atau Ketik Sendiri --</option>';
    masterTunjanganList.forEach(function(mt) {
        var selected = (mt.nama_tunjangan === nama) ? 'selected' : '';
        options += '<option value="' + mt.nama_tunjangan + '" data-nominal="' + mt.nominal_default + '" ' + selected + '>' + mt.nama_tunjangan + ' (Rp ' + Number(mt.nominal_default).toLocaleString('id-ID') + ')</option>';
    });

    div.innerHTML = `
        <div class="col-md-5">
            <input type="text" name="tunjangan[${tunjanganIdx}][nama_tunjangan]" class="form-control form-control-sm tunj-nama" list="listMasterTunjangan_${tunjanganIdx}" placeholder="Nama Tunjangan" value="${nama || ''}" required>
            <datalist id="listMasterTunjangan_${tunjanganIdx}">
                ${masterTunjanganList.map(m => `<option value="${m.nama_tunjangan}">`).join('')}
            </datalist>
        </div>
        <div class="col-md-3">
            <input type="number" name="tunjangan[${tunjanganIdx}][nominal]" class="form-control form-control-sm tunj-nominal" placeholder="Nominal (Rp)" value="${nominal || 0}" required min="0">
        </div>
        <div class="col-md-3">
            <input type="text" name="tunjangan[${tunjanganIdx}][keterangan]" class="form-control form-control-sm" placeholder="Keterangan" value="${keterangan || ''}">
        </div>
        <div class="col-md-1 text-center">
            <button type="button" class="btn btn-sm btn-outline-danger p-1" onclick="document.getElementById('tunj_row_${tunjanganIdx}').remove()">
                <iconify-icon icon="solar:trash-bin-trash-bold"></iconify-icon>
            </button>
        </div>
    `;

    container.appendChild(div);
    tunjanganIdx++;
}

function editTemplatePtk(ptk) {
    document.getElementById('ptk_id').value = ptk.id_ptk;
    document.getElementById('modalPtkTitle').innerText = 'Setting Template: ' + ptk.nama_ptk;
    document.getElementById('ptk_gaji_pokok').value = ptk.gaji_pokok || 0;
    document.getElementById('ptk_rate_transport').value = ptk.rate_transport || '';

    var selBank = document.getElementById('ptk_nama_bank');
    var bankVal = (ptk.nama_bank || '').trim();
    selBank.value = bankVal;
    if (bankVal && selBank.value !== bankVal) {
        var matched = false;
        for (var i = 0; i < selBank.options.length; i++) {
            if (selBank.options[i].value.toLowerCase() === bankVal.toLowerCase() || 
               (selBank.options[i].value === 'BSI' && bankVal.toUpperCase().indexOf('BSI') !== -1)) {
                selBank.selectedIndex = i;
                matched = true;
                break;
            }
        }
        if (!matched) {
            var customOpt = new Option(bankVal + ' (Lainnya)', bankVal, true, true);
            selBank.add(customOpt);
        }
    }

    document.getElementById('ptk_nomor_rekening').value = ptk.nomor_rekening || '';
    document.getElementById('ptk_atas_nama').value = ptk.atas_nama || '';

    // Clear tunjangan container
    var container = document.getElementById('tunjanganContainer');
    container.innerHTML = '';
    tunjanganIdx = 0;

    if (ptk.tunjangan_rutin && ptk.tunjangan_rutin.length > 0) {
        ptk.tunjangan_rutin.forEach(function(tr) {
            addTunjanganRow(tr.nama_tunjangan, tr.nominal, tr.keterangan, tr.id_tunjangan);
        });
    } else {
        // Beri 1 baris kosong jika belum ada
        addTunjanganRow('', '', '');
    }

    var modal = new bootstrap.Modal(document.getElementById('modalSettingPtk'));
    modal.show();
}
</script>

<?php include viewPath('includes/footer'); ?>
