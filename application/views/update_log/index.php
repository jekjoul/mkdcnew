<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body">
    <!-- Breadcrumb & Header -->
    <div class="d-none d-sm-block d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
        <div>
            <h6 class="fw-semibold mb-0 text-primary-light">Log Pembaruan Aplikasi</h6>
            <p class="text-secondary-light text-sm mb-0">Riwayat perbaikan, penambahan fitur, dan versi rilis MKDC.</p>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-12">
            <?php if (empty($logs)): ?>
                <div class="card border-0 radius-12 shadow-xs py-48 text-center">
                    <div class="card-body">
                        <iconify-icon icon="solar:history-linear" style="font-size: 64px;" class="mb-16 text-neutral-400"></iconify-icon>
                        <h6 class="text-neutral-600">Belum ada log pembaruan</h6>
                        <p class="text-xs text-secondary-light">File konfigurasi pembaruan aplikasi tidak ditemukan.</p>
                    </div>
                </div>
            <?php else: ?>
                <!-- Timeline List Pembaruan -->
                <div class="d-flex flex-column gap-24">
                    <?php foreach ($logs as $index => $log): ?>
                        <div class="card border-0 radius-12 shadow-xs overflow-hidden">
                            <!-- Card Header dengan gradien warna biru modern (atau abu-abu untuk versi lama) -->
                            <div class="card-header border-0 p-20 d-flex align-items-center justify-content-between flex-wrap gap-3" 
                                 style="background: <?php echo $index === 0 ? 'linear-gradient(135deg, #1d4ed8 0%, #3b82f6 100%)' : 'linear-gradient(135deg, #475569 0%, #64748b 100%)'; ?>; color: #ffffff !important;">
                                <div class="d-flex align-items-center gap-12">
                                    <span class="badge bg-white px-12 py-6 radius-6 fw-bold font-mono text-sm shadow-sm" style="color: <?php echo $index === 0 ? '#1d4ed8' : '#475569'; ?> !important;">
                                        MKDC V <?php echo htmlspecialchars($log['version'], ENT_QUOTES, 'UTF-8'); ?>
                                    </span>
                                    <span class="fw-bold text-base text-white"><?php echo htmlspecialchars($log['type'], ENT_QUOTES, 'UTF-8'); ?></span>
                                </div>
                                <div class="d-flex align-items-center text-white text-sm fw-medium gap-1" style="opacity: 0.9;">
                                    <iconify-icon icon="solar:calendar-linear" class="text-lg"></iconify-icon>
                                    <span><?php echo tanggal_indo($log['date']); ?></span>
                                </div>
                            </div>
                            <div class="card-body p-24">
                                <h6 class="text-sm fw-bold text-secondary-light mb-16 d-flex align-items-center gap-2">
                                    <iconify-icon icon="solar:checklist-minimalistic-bold" class="text-primary-600 text-lg"></iconify-icon>
                                    Detail Pembaruan:
                                </h6>
                                <?php if (!empty($log['details']) && is_array($log['details'])): ?>
                                    <ul class="d-flex flex-column gap-12 ps-0 mb-0" style="list-style-type: none;">
                                        <?php foreach ($log['details'] as $detail): ?>
                                            <li class="d-flex align-items-start gap-12 text-primary-light text-sm">
                                                <iconify-icon icon="solar:check-circle-bold" class="text-success-500 mt-2 text-md" style="flex-shrink: 0;"></iconify-icon>
                                                <span class="fw-medium text-secondary-light"><?php echo htmlspecialchars($detail, ENT_QUOTES, 'UTF-8'); ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <p class="text-xs text-neutral-400 mb-0">Tidak ada detail informasi untuk versi ini.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>
