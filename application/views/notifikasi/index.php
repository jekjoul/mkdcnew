<?php
defined('BASEPATH') or exit('No direct script access allowed');
include viewPath('includes/header');

$color_map = [
    'primary' => ['bg' => 'bg-primary-50', 'text' => 'text-primary-600', 'border' => 'border-primary-200', 'badge' => 'bg-primary-600'],
    'success' => ['bg' => 'bg-success-50', 'text' => 'text-success-600', 'border' => 'border-success-200', 'badge' => 'bg-success-600'],
    'warning' => ['bg' => 'bg-warning-50', 'text' => 'text-warning-600', 'border' => 'border-warning-200', 'badge' => 'bg-warning-600'],
    'danger'  => ['bg' => 'bg-danger-50',  'text' => 'text-danger-600',  'border' => 'border-danger-200',  'badge' => 'bg-danger-600'],
    'info'    => ['bg' => 'bg-info-50',    'text' => 'text-info-600',    'border' => 'border-info-200',    'badge' => 'bg-info-600'],
];
?>

<div class="dashboard-main-body">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-1 d-flex align-items-center gap-2">
                <iconify-icon icon="solar:bell-bing-bold" class="text-primary-600 text-2xl"></iconify-icon>
                Pusat Notifikasi Personal
            </h6>
            <p class="text-secondary-light text-sm mb-0">
                Notifikasi dipisahkan menjadi <strong>Notifikasi Umum (Penting)</strong> dan <strong>Jadwal Mengajar</strong> agar informasi penting tidak tertutup oleh pemberitahuan mengajar rutin.
            </p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="<?php echo url('notifikasi/sync?kategori=' . urlencode($kategori)); ?>" class="btn btn-outline-primary-600 btn-sm radius-8 d-flex align-items-center gap-2">
                <iconify-icon icon="solar:refresh-bold" class="text-lg"></iconify-icon>
                Sinkronkan Pengingat
            </a>
            <form action="<?php echo url('notifikasi/read_all'); ?>" method="post" class="d-inline">
                <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
                <input type="hidden" name="kategori" value="<?php echo html_escape($kategori); ?>">
                <button type="submit" class="btn btn-primary-600 btn-sm radius-8 d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:check-read-bold" class="text-lg"></iconify-icon>
                    Tandai Semua Dibaca <?php echo $kategori === 'umum' ? '(Umum)' : ($kategori === 'jadwal' ? '(Jadwal)' : ''); ?>
                </button>
            </form>
            <form action="<?php echo url('notifikasi/delete_read'); ?>" method="post" class="d-inline" onsubmit="return confirm('Bersihkan semua notifikasi yang sudah dibaca pada kategori ini?');">
                <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
                <input type="hidden" name="kategori" value="<?php echo html_escape($kategori); ?>">
                <button type="submit" class="btn btn-outline-danger btn-sm radius-8 d-flex align-items-center gap-2">
                    <iconify-icon icon="solar:trash-bin-trash-bold" class="text-lg"></iconify-icon>
                    Bersihkan yang Sudah Dibaca
                </button>
            </form>
        </div>
    </div>

    <!-- Ringkasan 2 Kategori Utama -->
    <div class="row gy-3 mb-24">
        <div class="col-md-6">
            <a href="<?php echo url('notifikasi?kategori=umum&status=' . urlencode($status_baca)); ?>" class="text-decoration-none d-block">
                <div class="card radius-12 border <?php echo $kategori === 'umum' ? 'border-primary-600 shadow-sm' : 'border-neutral-200'; ?> h-100">
                    <div class="card-body p-20 d-flex align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="w-56-px h-56-px rounded-circle bg-primary-50 text-primary-600 d-flex justify-content-center align-items-center flex-shrink-0">
                                <iconify-icon icon="solar:bell-bing-bold-duotone" class="text-3xl"></iconify-icon>
                            </span>
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <h6 class="fw-bold mb-1 text-primary-light">1. Kategori Umum (Penting)</h6>
                                    <?php if ((int)$counts['umum'] > 0): ?>
                                        <span class="badge bg-danger-600 text-white radius-pill px-10 py-4 text-xs">
                                            <?php echo (int)$counts['umum']; ?> Belum Dibaca
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-success-100 text-success-600 radius-pill px-10 py-4 text-xs">Semua Terbaca</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-xs text-secondary-light mb-0">
                                    Slip Gaji, SK & Tugas Tambahan, Kepanitiaan, Kedisiplinan Siswa Perwalian, Rekam Medis, Surat, SPMB & Sarpras.
                                </p>
                            </div>
                        </div>
                        <iconify-icon icon="solar:alt-arrow-right-linear" class="text-xl text-secondary-light"></iconify-icon>
                    </div>
                </div>
            </a>
        </div>

        <div class="col-md-6">
            <a href="<?php echo url('notifikasi?kategori=jadwal&status=' . urlencode($status_baca)); ?>" class="text-decoration-none d-block">
                <div class="card radius-12 border <?php echo $kategori === 'jadwal' ? 'border-info-600 shadow-sm' : 'border-neutral-200'; ?> h-100">
                    <div class="card-body p-20 d-flex align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="w-56-px h-56-px rounded-circle bg-info-50 text-info-600 d-flex justify-content-center align-items-center flex-shrink-0">
                                <iconify-icon icon="solar:calendar-mark-bold-duotone" class="text-3xl"></iconify-icon>
                            </span>
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <h6 class="fw-bold mb-1 text-primary-light">2. Kategori Jadwal Mengajar</h6>
                                    <?php if ((int)$counts['jadwal'] > 0): ?>
                                        <span class="badge bg-info-600 text-white radius-pill px-10 py-4 text-xs">
                                            <?php echo (int)$counts['jadwal']; ?> Belum Dibaca
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-success-100 text-success-600 radius-pill px-10 py-4 text-xs">Semua Terbaca</span>
                                    <?php endif; ?>
                                </div>
                                <p class="text-xs text-secondary-light mb-0">
                                    Pemberitahuan Jam Mengajar Harian, Pengingat Agenda & Presensi KBM, Revisi Jadwal Pelajaran, Takeover & Inval.
                                </p>
                            </div>
                        </div>
                        <iconify-icon icon="solar:alt-arrow-right-linear" class="text-xl text-secondary-light"></iconify-icon>
                    </div>
                </div>
            </a>
        </div>
    </div>

    <!-- Card Daftar Notifikasi -->
    <div class="card radius-12 card-no-theme">
        <div class="card-body p-20">
            <!-- Navigasi Tab & Filter -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 pb-16 mb-20 border-bottom">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <a href="<?php echo url('notifikasi?kategori=umum&status=' . urlencode($status_baca) . '&q=' . urlencode($search)); ?>"
                       class="btn <?php echo $kategori === 'umum' ? 'btn-primary-600' : 'btn-outline-primary-600'; ?> btn-sm radius-8 d-flex align-items-center gap-2 px-16 py-8">
                        <iconify-icon icon="solar:bell-bing-bold" class="text-lg"></iconify-icon>
                        <span>Notifikasi Umum (Penting)</span>
                        <span class="badge <?php echo $kategori === 'umum' ? 'bg-white text-primary-600' : 'bg-danger-600 text-white'; ?> radius-pill">
                            <?php echo (int)$counts['umum']; ?>
                        </span>
                    </a>

                    <a href="<?php echo url('notifikasi?kategori=jadwal&status=' . urlencode($status_baca) . '&q=' . urlencode($search)); ?>"
                       class="btn <?php echo $kategori === 'jadwal' ? 'btn-info-600 text-white' : 'btn-outline-info-600'; ?> btn-sm radius-8 d-flex align-items-center gap-2 px-16 py-8">
                        <iconify-icon icon="solar:calendar-mark-bold" class="text-lg"></iconify-icon>
                        <span>Jadwal Mengajar</span>
                        <span class="badge <?php echo $kategori === 'jadwal' ? 'bg-white text-info-600' : 'bg-info-600 text-white'; ?> radius-pill">
                            <?php echo (int)$counts['jadwal']; ?>
                        </span>
                    </a>

                    <a href="<?php echo url('notifikasi?kategori=all&status=' . urlencode($status_baca) . '&q=' . urlencode($search)); ?>"
                       class="btn <?php echo $kategori === 'all' ? 'btn-secondary' : 'btn-outline-secondary'; ?> btn-sm radius-8 d-flex align-items-center gap-2 px-16 py-8">
                        <iconify-icon icon="solar:layers-minimalistic-bold" class="text-lg"></iconify-icon>
                        <span>Semua</span>
                        <span class="badge bg-neutral-700 text-white radius-pill">
                            <?php echo (int)$counts['total']; ?>
                        </span>
                    </a>
                </div>

                <!-- Form Filter Status & Cari -->
                <form action="<?php echo url('notifikasi'); ?>" method="get" class="d-flex flex-wrap align-items-center gap-2">
                    <input type="hidden" name="kategori" value="<?php echo html_escape($kategori); ?>">
                    <select name="status" class="form-select form-select-sm radius-8 w-auto" onchange="this.form.submit()">
                        <option value="all" <?php echo $status_baca === 'all' ? 'selected' : ''; ?>>Semua Status</option>
                        <option value="unread" <?php echo $status_baca === 'unread' ? 'selected' : ''; ?>>Belum Dibaca</option>
                        <option value="read" <?php echo $status_baca === 'read' ? 'selected' : ''; ?>>Sudah Dibaca</option>
                    </select>
                    <div class="input-group input-group-sm" style="width: 240px;">
                        <input type="text" name="q" value="<?php echo html_escape($search); ?>" class="form-control radius-8" placeholder="Cari judul / isi notifikasi...">
                        <button class="btn btn-primary-600" type="submit">
                            <iconify-icon icon="solar:magnifer-linear"></iconify-icon>
                        </button>
                    </div>
                </form>
            </div>

            <?php if (empty($list)): ?>
                <div class="text-center py-48">
                    <div class="w-72-px h-72-px rounded-circle bg-neutral-100 text-secondary-light d-inline-flex justify-content-center align-items-center mb-16">
                        <iconify-icon icon="<?php echo $kategori === 'jadwal' ? 'solar:calendar-mark-linear' : 'solar:bell-off-linear'; ?>" class="text-4xl"></iconify-icon>
                    </div>
                    <h6 class="fw-semibold text-primary-light mb-1">
                        Tidak Ada Notifikasi <?php echo $kategori === 'umum' ? 'Kategori Umum' : ($kategori === 'jadwal' ? 'Kategori Jadwal Mengajar' : ''); ?>
                    </h6>
                    <p class="text-sm text-secondary-light mb-0">
                        Seluruh pemberitahuan untuk kategori ini sudah bersih atau belum ada aktivitas terbaru.
                    </p>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-12">
                    <?php foreach ($list as $item):
                        $c = $color_map[$item->warna] ?? $color_map['primary'];
                        $is_unread = ((int)$item->is_read === 0);
                    ?>
                        <div class="p-16 radius-12 border <?php echo $is_unread ? 'bg-primary-50/40 border-primary-200 shadow-xs' : 'bg-base border-neutral-200'; ?> d-flex flex-wrap align-items-start justify-content-between gap-3">
                            <div class="d-flex align-items-start gap-3" style="flex: 1; min-width: 260px;">
                                <span class="w-48-px h-48-px rounded-circle <?php echo $c['bg'] . ' ' . $c['text']; ?> d-flex justify-content-center align-items-center flex-shrink-0 mt-1">
                                    <iconify-icon icon="<?php echo html_escape($item->icon ?: 'solar:bell-bing-bold'); ?>" class="text-2xl"></iconify-icon>
                                </span>
                                <div class="flex-grow-1">
                                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                                        <?php if ($item->kategori === 'jadwal'): ?>
                                            <span class="badge bg-info-100 text-info-600 text-2xs px-8 py-3 radius-4 fw-semibold">
                                                Jadwal Mengajar
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-primary-100 text-primary-600 text-2xs px-8 py-3 radius-4 fw-semibold">
                                                Umum / Penting
                                            </span>
                                        <?php endif; ?>

                                        <?php if ($is_unread): ?>
                                            <span class="badge bg-danger-600 text-white text-2xs px-8 py-3 radius-pill">Baru</span>
                                        <?php endif; ?>

                                        <span class="text-xs text-secondary-light d-inline-flex align-items-center gap-1">
                                            <iconify-icon icon="solar:clock-circle-linear"></iconify-icon>
                                            <?php echo waktu_relatif_indo($item->created_at); ?>
                                            <span class="text-neutral-400">(<?php echo date('d/m/Y H:i', strtotime($item->created_at)); ?>)</span>
                                        </span>
                                    </div>

                                    <h6 class="text-md <?php echo $is_unread ? 'fw-bold text-primary-light' : 'fw-semibold text-secondary-light'; ?> mb-1">
                                        <a href="<?php echo url('notifikasi/go/' . (int)$item->id_notifikasi); ?>" class="text-decoration-none text-reset hover-text-primary">
                                            <?php echo html_escape($item->judul); ?>
                                        </a>
                                    </h6>
                                    <p class="text-sm text-secondary-light mb-0">
                                        <?php echo nl2br(html_escape($item->pesan)); ?>
                                    </p>
                                </div>
                            </div>

                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                <?php if (!empty($item->tautan)): ?>
                                    <a href="<?php echo url('notifikasi/go/' . (int)$item->id_notifikasi); ?>" class="btn btn-primary-600 btn-sm radius-8 d-inline-flex align-items-center gap-1 px-12 py-6">
                                        <span>Buka</span>
                                        <iconify-icon icon="solar:arrow-right-up-linear"></iconify-icon>
                                    </a>
                                <?php endif; ?>

                                <?php if ($is_unread): ?>
                                    <a href="<?php echo url('notifikasi/read/' . (int)$item->id_notifikasi . '?kategori=' . urlencode($kategori)); ?>"
                                       class="btn btn-outline-success btn-sm radius-8 px-10 py-6" title="Tandai Sudah Dibaca">
                                        <iconify-icon icon="solar:check-read-linear" class="text-lg"></iconify-icon>
                                    </a>
                                <?php endif; ?>

                                <a href="<?php echo url('notifikasi/delete/' . (int)$item->id_notifikasi . '?kategori=' . urlencode($kategori)); ?>"
                                   onclick="return confirm('Hapus notifikasi ini?');"
                                   class="btn btn-outline-danger btn-sm radius-8 px-10 py-6" title="Hapus Notifikasi">
                                    <iconify-icon icon="solar:trash-bin-trash-linear" class="text-lg"></iconify-icon>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>

