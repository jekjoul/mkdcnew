<?php include viewPath('includes/header'); ?>
<div class="dashboard-main-body">
    <div class="card radius-12 border-0 shadow-sm">
        <div class="card-body p-40 text-center">
            <div class="w-80-px h-80-px bg-warning-50 text-warning-600 radius-50 d-inline-flex align-items-center justify-content-center mb-20">
                <iconify-icon icon="solar:shield-warning-bold" class="text-4xl"></iconify-icon>
            </div>
            <h5 class="fw-bold text-neutral-800 mb-8">Menu Khusus Wali Kelas</h5>
            <p class="text-secondary-light text-sm max-w-500 mx-auto mb-24">
                Halaman <strong>Persentase Pengisian Nilai Rapor Tengah Semester</strong> hanya dapat diakses oleh PTK yang menjabat sebagai <strong>Wali Kelas</strong> pada tahun pelajaran aktif. Akun Anda saat ini belum terdaftar sebagai wali kelas.
            </p>
            <a href="<?php echo url('guru'); ?>" class="btn btn-primary-600 radius-8 px-20 py-10 d-inline-flex align-items-center gap-2">
                <iconify-icon icon="solar:home-angle-2-bold" class="text-lg"></iconify-icon>
                Kembali ke Dashboard Guru
            </a>
        </div>
    </div>
</div>
<?php include viewPath('includes/footer'); ?>
