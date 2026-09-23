<?php include viewPath('includes/header'); ?>
<div class="dashboard-main-body">
    <div class="card">
        <div class="card-body text-center py-5">
            <div class="mb-3">
                <iconify-icon icon="solar:info-circle-bold-duotone" class="text-warning-600" style="font-size: 64px;"></iconify-icon>
            </div>
            <h4 class="mb-2">Anda Belum Ditugaskan Sebagai Wali Kelas</h4>
            <p class="text-secondary-light mb-4" style="max-width: 500px; margin: 0 auto;">
                Fitur ini hanya dapat diakses oleh PTK yang sedang menjabat sebagai Wali Kelas pada rombel pembelajaran aktif di tahun ajaran ini.
            </p>
            <a href="<?php echo url('guru'); ?>" class="btn btn-primary-600 d-inline-flex align-items-center gap-2">
                <iconify-icon icon="solar:home-angle-2-linear"></iconify-icon> Kembali ke Dashboard Guru
            </a>
        </div>
    </div>
</div>
<?php include viewPath('includes/footer'); ?>
