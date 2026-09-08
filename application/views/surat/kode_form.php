<?php include viewPath('includes/header'); ?>
<div class="dashboard-main-body">
    <form action="<?php echo url('surat/kode_simpan') ?>" method="post">
        <input type="hidden" name="id_kode_surat" value="<?php echo @$row->id_kode_surat ?>">
        <div class="card">
            <div class="card-header bg-warning-900">
                <h6 class="mb-0 text-light">Form Kode Surat</h6>
            </div>
            <div class="card-body">
                <div class="row gy-3">
                    <div class="col-md-4">
                        <label class="form-label">Lembaga</label>
                        <select name="id_lembaga" class="form-select" required>
                            <option value="">Pilih Lembaga</option>
                            <?php foreach ($lembaga as $l): ?>
                                <option value="<?php echo $l->id_lembaga ?>" <?php echo @$row->id_lembaga == $l->id_lembaga ? 'selected' : '' ?>><?php echo $l->nama_lembaga ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Kode Jenis</label>
                        <input type="text" name="kode_jenis" class="form-control" value="<?php echo @$row->kode_jenis ?>" placeholder="400.3.12.1 / 01" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Nama Jenis Surat</label>
                        <input type="text" name="nama_jenis" class="form-control" value="<?php echo @$row->nama_jenis ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Kode Lembaga</label>
                        <input type="text" name="kode_lembaga" class="form-control" value="<?php echo @$row->kode_lembaga ?>" placeholder="SMPMK / YMK / SMAMK" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Lokasi</label>
                        <input type="text" name="lokasi" class="form-control" value="<?php echo @$row->lokasi ?: 'PANJALU' ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Format Nomor</label>
                        <input type="text" name="format_nomor" id="inputFormatNomor" class="form-control" value="<?php echo @$row->format_nomor ?: '{kode_jenis}/{nomor}-{kode_lembaga}/{lokasi}/{bulan_romawi}/{tahun}' ?>" required>
                        <div class="mt-2">
                            <small class="text-secondary-light fw-medium d-block mb-1">Klik variabel untuk menyisipkan ke Format Nomor:</small>
                            <div class="d-flex flex-wrap gap-1 align-items-center">
                                <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2 btn-insert-var" data-var="{kode_jenis}">{kode_jenis}</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2 btn-insert-var" data-var="{nomor}">{nomor}</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2 btn-insert-var" data-var="{kode_lembaga}">{kode_lembaga}</button>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2 btn-insert-var" data-var="{lokasi}">{lokasi}</button>
                                <button type="button" class="btn btn-xs btn-primary-600 text-white py-1 px-2 fw-bold btn-insert-var shadow-xs" data-var="{bulan_romawi}" title="Bulan huruf Romawi (contoh: VI)">
                                    <iconify-icon icon="solar:stars-bold" class="align-middle me-1"></iconify-icon>{bulan_romawi}
                                </button>
                                <button type="button" class="btn btn-xs btn-outline-secondary py-1 px-2 btn-insert-var" data-var="{tahun}">{tahun}</button>
                            </div>
                            <small class="text-primary-600 d-block mt-2">
                                <iconify-icon icon="solar:info-circle-bold" class="align-middle"></iconify-icon>
                                <strong>{bulan_romawi}</strong>: Variabel bulan huruf Romawi otomatis sesuai tanggal surat, contoh: <strong>(VI)</strong> untuk Juni, <strong>(IX)</strong> untuk September.
                            </small>
                            <div class="mt-2 p-2 bg-neutral-100 border radius-6 text-xs d-flex align-items-center gap-2">
                                <span class="text-muted fw-semibold">Contoh Hasil Nomor:</span> 
                                <code class="text-primary-700 fs-13 fw-bold" id="previewFormatNomor">-</code>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="Aktif" <?php echo @$row->status != 'Nonaktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="Nonaktif" <?php echo @$row->status == 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div class="mt-4 text-end">
                    <a href="<?php echo url('surat/kode') ?>" class="btn btn-secondary">Batal</a>
                    <button type="submit" class="btn btn-primary-600">Simpan</button>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    function getRomanMonth(monthNum) {
        const roman = ["I", "II", "III", "IV", "V", "VI", "VII", "VIII", "IX", "X", "XI", "XII"];
        return roman[monthNum - 1] || 'VI';
    }

    function updatePreview() {
        const formatInput = document.getElementById('inputFormatNomor');
        if (!formatInput) return;
        const format = formatInput.value || '';
        const kodeJInput = document.querySelector('input[name="kode_jenis"]');
        const kodeLInput = document.querySelector('input[name="kode_lembaga"]');
        const lokasiInput = document.querySelector('input[name="lokasi"]');

        const kodeJ = (kodeJInput && kodeJInput.value) ? kodeJInput.value : '400.3.12.1';
        const kodeL = (kodeLInput && kodeLInput.value) ? kodeLInput.value : 'SMPMK';
        const lokasi = (lokasiInput && lokasiInput.value) ? lokasiInput.value : 'PANJALU';
        const now = new Date();
        const romawi = getRomanMonth(now.getMonth() + 1);
        const tahun = now.getFullYear();
        const nomor = '001';

        const preview = format
            .replace(/{kode_jenis}/g, kodeJ)
            .replace(/{nomor}/g, nomor)
            .replace(/{kode_lembaga}/g, kodeL)
            .replace(/{lokasi}/g, lokasi)
            .replace(/{bulan_romawi}/g, romawi)
            .replace(/{romawi}/g, romawi)
            .replace(/{tahun}/g, tahun);

        const previewEl = document.getElementById('previewFormatNomor');
        if (previewEl) {
            previewEl.textContent = preview || '-';
        }
    }

    // Event listener untuk update preview secara real-time
    const inputsToWatch = ['input[name="kode_jenis"]', 'input[name="kode_lembaga"]', 'input[name="lokasi"]', '#inputFormatNomor'];
    inputsToWatch.forEach(function(selector) {
        const el = document.querySelector(selector);
        if (el) {
            el.addEventListener('input', updatePreview);
            el.addEventListener('change', updatePreview);
        }
    });

    // Event listener untuk tombol sisipkan variabel
    document.querySelectorAll('.btn-insert-var').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const varText = this.getAttribute('data-var');
            const input = document.getElementById('inputFormatNomor');
            if (!input) return;

            const start = input.selectionStart || input.value.length;
            const end = input.selectionEnd || input.value.length;
            const val = input.value;
            input.value = val.substring(0, start) + varText + val.substring(end);
            input.focus();
            const newPos = start + varText.length;
            input.setSelectionRange(newPos, newPos);
            updatePreview();
        });
    });

    updatePreview();
});
</script>
<?php include viewPath('includes/footer'); ?>
