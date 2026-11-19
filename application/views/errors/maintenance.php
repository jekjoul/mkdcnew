<?php
defined('BASEPATH') or exit('No direct script access allowed');

// Jika pengguna sedang login (berada di dalam dashboard), tampilkan di dalam kontainer utama berdampingan dengan sidebar
if (is_logged()):
?>
<?php include viewPath('includes/header'); ?>

<div class="dashboard-main-body d-flex flex-column align-items-center justify-content-center" style="min-height: calc(100vh - 160px);">
    <div class="card border-0 shadow-sm radius-20 bg-white text-center p-32 p-sm-48 my-24" style="max-width: 580px; width: 100%;">
        <div class="card-body p-0 d-flex flex-column align-items-center justify-content-center">
            
            <!-- Icon Centered -->
            <div class="position-relative mb-24">
                <div class="w-88-px h-88-px radius-circle bg-warning-50 border border-warning-200 d-flex align-items-center justify-content-center shadow-xs mx-auto">
                    <div class="w-64-px h-64-px radius-circle bg-warning-100 d-flex align-items-center justify-content-center">
                        <iconify-icon icon="solar:wrench-bold-duotone" class="text-warning-600" style="font-size: 38px;"></iconify-icon>
                    </div>
                </div>
            </div>

            <!-- Status Badge -->
            <div class="mb-16">
                <span class="badge bg-warning-50 text-warning-700 fw-bold px-16 py-8 radius-circle text-xs border border-warning-200 d-inline-flex align-items-center gap-2">
                    <iconify-icon icon="solar:lock-keyhole-minimalistic-bold" class="text-warning-600 text-sm"></iconify-icon>
                    <?php echo !empty($is_feature_maintenance) ? 'MODE PEMELIHARAAN • FITUR DIKUNCI' : 'MODE PEMELIHARAAN SISTEM'; ?>
                </span>
            </div>

            <!-- Title -->
            <h4 class="fw-bold text-neutral-900 mb-12">
                <?php if (!empty($is_feature_maintenance) && !empty($feature_title)): ?>
                    Fitur <?php echo html_escape($feature_title); ?> Sedang Dalam Perbaikan
                <?php else: ?>
                    Sistem Sedang Dalam Perbaikan
                <?php endif; ?>
            </h4>

            <!-- Subtitle / Explanation -->
            <p class="text-secondary-light text-sm mb-24 leading-relaxed" style="max-width: 480px;">
                <?php 
                    if (!empty($maintenance_message)) {
                        echo html_escape($maintenance_message);
                    } elseif (!empty($is_feature_maintenance) && !empty($feature_title)) {
                        echo 'Fitur ' . html_escape($feature_title) . ' saat ini sedang dalam peningkatan performa atau perbaikan sistem. Halaman dikunci untuk sementara waktu. Menu dan fitur lainnya tetap dapat Anda akses secara normal.';
                    } else {
                        echo 'Sistem saat ini sedang dalam pemeliharaan berkala untuk peningkatan stabilitas dan performa.';
                    }
                ?>
            </p>

            <!-- Estimasi Selesai (jika diatur) -->
            <?php if (!empty($maintenance_until)): ?>
                <div class="alert alert-warning py-2 px-3 radius-8 border border-warning-200 bg-warning-50 text-warning-900 text-xs d-inline-flex align-items-center gap-2 mb-24">
                    <iconify-icon icon="solar:clock-circle-bold" class="text-base text-warning-700 flex-shrink-0"></iconify-icon>
                    <span>Estimasi selesai: <strong><?php echo date('d M Y, H:i', strtotime($maintenance_until)); ?> WIB</strong></span>
                </div>
            <?php endif; ?>

            <!-- Action Buttons -->
            <div class="d-flex align-items-center justify-content-center flex-wrap gap-12 w-100">
                <a href="<?php echo site_url(logged('role') == 1 ? 'dashboard' : 'guru'); ?>" class="btn btn-primary-600 radius-12 px-24 py-10 fw-semibold d-inline-flex align-items-center justify-content-center gap-2 text-sm text-white shadow-xs">
                    <iconify-icon icon="solar:home-angle-bold" class="text-lg"></iconify-icon>
                    <span>Kembali ke Beranda</span>
                </a>
                <button type="button" onclick="window.location.reload();" class="btn btn-outline-neutral-400 text-neutral-700 radius-12 px-20 py-10 fw-semibold d-inline-flex align-items-center justify-content-center gap-2 text-sm">
                    <iconify-icon icon="solar:refresh-linear" class="text-lg"></iconify-icon>
                    <span>Muat Ulang</span>
                </button>
            </div>

            <!-- Administrator Control Panel (Khusus Admin) -->
            <?php if (is_admin_user()): ?>
                <div class="mt-28 pt-20 border-top text-start w-100">
                    <div class="alert alert-warning border border-warning-200 radius-12 p-16 bg-warning-50 text-warning-900 text-xs mb-0">
                        <div class="d-flex align-items-center gap-2 fw-bold text-warning-800 mb-6">
                            <iconify-icon icon="solar:shield-warning-bold" class="text-base"></iconify-icon>
                            <span>Panel Kontrol Administrator</span>
                        </div>
                        <div class="text-secondary-dark mb-12">
                            Halaman modul ini sedang <strong>dikunci</strong> untuk seluruh pengguna non-admin. Anda dapat menonaktifkan status perbaikan di Pengaturan atau masuk via Mode Bypass khusus Admin.
                        </div>
                        <div class="d-flex align-items-center flex-wrap gap-2">
                            <a href="<?php echo site_url('settings/maintenance'); ?>" class="btn btn-xs btn-outline-warning text-xs py-1 px-3 radius-6">
                                <iconify-icon icon="solar:settings-bold" class="me-1"></iconify-icon>
                                Pengaturan Maintenance
                            </a>
                            <?php if (!empty($is_feature_maintenance)): ?>
                                <?php 
                                    $bypass_url = current_url() . (strpos(current_url(), '?') !== false ? '&' : '?') . 'bypass_maint=1';
                                ?>
                                <a href="<?php echo $bypass_url; ?>" class="btn btn-xs btn-primary-600 text-white text-xs py-1 px-3 radius-6">
                                    <iconify-icon icon="solar:lock-unlocked-bold" class="me-1"></iconify-icon>
                                    Bypass Akses (Mode Admin)
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php include viewPath('includes/footer'); ?>
<?php return; ?>
<?php endif; ?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Sedang Dalam Perbaikan - <?php echo setting('company_name') ? html_escape(setting('company_name')) : 'MKDC'; ?></title>
    <link rel="icon" type="image/png" href="<?php echo assets_url('images/logo-icon.png'); ?>">
    
    <!-- Google Fonts Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Iconify -->
    <script src="https://code.iconify.design/iconify-icon/1.0.7/iconify-icon.min.js"></script>

    <style>
        :root {
            --bg-body: #f8fafc;
            --bg-card: #ffffff;
            --text-main: #0f172a;
            --text-muted: #64748b;
            --border-color: #e2e8f0;
            --primary: #487fff;
            --primary-hover: #3864d8;
            --warning-bg: #fef3c7;
            --warning-border: #fde68a;
            --warning-text: #92400e;
            --warning-dot: #f59e0b;
            --card-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.03);
        }

        [data-theme="dark"] {
            --bg-body: #0b1120;
            --bg-card: #1e293b;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --border-color: #334155;
            --primary: #487fff;
            --primary-hover: #3864d8;
            --warning-bg: rgba(245, 158, 11, 0.15);
            --warning-border: rgba(245, 158, 11, 0.3);
            --warning-text: #fcd34d;
            --warning-dot: #fbbf24;
            --card-shadow: 0 25px 30px -5px rgba(0, 0, 0, 0.4);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        }

        body {
            background-color: var(--bg-body);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            position: relative;
            overflow-x: hidden;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        /* Decorative Background Elements */
        .bg-blob {
            position: absolute;
            filter: blur(80px);
            z-index: 0;
            opacity: 0.6;
            pointer-events: none;
        }
        .blob-1 {
            top: -100px;
            right: -100px;
            width: 350px;
            height: 350px;
            background: rgba(72, 127, 255, 0.18);
            border-radius: 50%;
        }
        .blob-2 {
            bottom: -100px;
            left: -100px;
            width: 350px;
            height: 350px;
            background: rgba(245, 158, 11, 0.15);
            border-radius: 50%;
        }

        .maintenance-container {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 620px;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 24px;
            padding: 44px 36px;
            box-shadow: var(--card-shadow);
            text-align: center;
            transition: all 0.3s ease;
        }

        .brand-logo {
            max-height: 48px;
            width: auto;
            margin-bottom: 24px;
            object-fit: contain;
        }

        /* Animated Illustration Box */
        .icon-illustration-wrapper {
            position: relative;
            width: 110px;
            height: 110px;
            margin: 0 auto 24px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(245, 158, 11, 0.12) 0%, rgba(72, 127, 255, 0.1) 100%);
            border: 2px dashed var(--warning-border);
        }

        .icon-wrench {
            font-size: 50px;
            color: #f59e0b;
            animation: wrench-wiggle 3s ease-in-out infinite;
        }

        .icon-gear {
            position: absolute;
            font-size: 26px;
            color: var(--primary);
            top: 14px;
            right: 14px;
            animation: gear-spin 8s linear infinite;
        }

        @keyframes wrench-wiggle {
            0%, 100% { transform: rotate(0deg); }
            20% { transform: rotate(-15deg); }
            40% { transform: rotate(10deg); }
            60% { transform: rotate(-5deg); }
            80% { transform: rotate(0deg); }
        }

        @keyframes gear-spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: var(--warning-bg);
            border: 1px solid var(--warning-border);
            color: var(--warning-text);
            padding: 6px 14px;
            border-radius: 9999px;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 18px;
        }

        .badge-dot {
            width: 8px;
            height: 8px;
            background-color: var(--warning-dot);
            border-radius: 50%;
            display: inline-block;
            animation: pulse-dot 1.8s infinite;
        }

        @keyframes pulse-dot {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7); }
            70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(245, 158, 11, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(245, 158, 11, 0); }
        }

        h1.title {
            font-size: 26px;
            font-weight: 800;
            color: var(--text-main);
            margin-bottom: 12px;
            line-height: 1.3;
        }

        p.description {
            font-size: 15px;
            color: var(--text-muted);
            line-height: 1.6;
            margin-bottom: 24px;
            white-space: pre-line;
        }

        /* Countdown Box */
        .countdown-wrapper {
            background: var(--bg-body);
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 16px 20px;
            margin-bottom: 28px;
        }

        .countdown-title {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: var(--text-muted);
            font-weight: 600;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
        }

        .countdown-grid {
            display: flex;
            justify-content: center;
            gap: 12px;
        }

        .countdown-item {
            min-width: 60px;
            padding: 8px 10px;
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: 10px;
        }

        .countdown-num {
            font-size: 20px;
            font-weight: 700;
            color: var(--primary);
            line-height: 1.2;
        }

        .countdown-label {
            font-size: 11px;
            color: var(--text-muted);
            font-weight: 500;
        }

        /* Notice Box */
        .notice-box {
            background: rgba(72, 127, 255, 0.07);
            border: 1px solid rgba(72, 127, 255, 0.2);
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 28px;
            font-size: 13px;
            color: var(--text-muted);
            display: flex;
            align-items: center;
            gap: 10px;
            text-align: left;
        }

        .notice-box iconify-icon {
            font-size: 22px;
            color: var(--primary);
            flex-shrink: 0;
        }

        /* Actions */
        .action-group {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        @media (min-width: 480px) {
            .action-group {
                flex-direction: row;
                justify-content: center;
            }
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            font-size: 14px;
            font-weight: 600;
            padding: 12px 24px;
            border-radius: 12px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
            border: none;
        }

        .btn-primary {
            background: var(--primary);
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(72, 127, 255, 0.25);
        }
        .btn-primary:hover {
            background: var(--primary-hover);
            transform: translateY(-1px);
            box-shadow: 0 6px 16px rgba(72, 127, 255, 0.35);
        }

        .btn-outline {
            background: transparent;
            color: var(--text-main);
            border: 1px solid var(--border-color);
        }
        .btn-outline:hover {
            background: var(--bg-body);
            border-color: var(--text-muted);
        }

        .footer-note {
            margin-top: 32px;
            font-size: 12px;
            color: var(--text-muted);
        }
    </style>
</head>
<body>

    <div class="bg-blob blob-1"></div>
    <div class="bg-blob blob-2"></div>

    <div class="maintenance-container">
        <!-- Logo -->
        <a href="<?php echo base_url(); ?>">
            <img src="<?php echo assets_url('images/logodc.png'); ?>" alt="Logo MKDC" class="brand-logo" onerror="this.onerror=null; this.src='<?php echo assets_url('logo-icon.png'); ?>';">
        </a>

        <!-- Animated Icon -->
        <div class="icon-illustration-wrapper">
            <iconify-icon icon="solar:wrench-bold" class="icon-wrench"></iconify-icon>
            <iconify-icon icon="solar:settings-bold" class="icon-gear"></iconify-icon>
        </div>

        <!-- Status Badge -->
        <div class="badge-status">
            <span class="badge-dot"></span>
            <?php echo !empty($is_feature_maintenance) ? 'Pemeliharaan Fitur: ' . html_escape($feature_title ?? 'Menu') : 'Mode Pemeliharaan Sistem'; ?>
        </div>

        <!-- Main Title -->
        <h1 class="title"><?php echo !empty($is_feature_maintenance) ? 'Fitur ' . html_escape($feature_title ?? '') . ' Sedang Dalam Perbaikan' : 'Sistem Sedang Dalam Perbaikan'; ?></h1>

        <!-- Description / Custom Message -->
        <p class="description"><?php 
            $default_msg = !empty($is_feature_maintenance)
                ? "Fitur " . html_escape($feature_title ?? '') . " saat ini sedang dalam peningkatan performa atau perbaikan sistem.\nMohon maaf atas ketidaknyamanan Anda. Kami akan segera kembali."
                : "Sistem Manajemen Data Center (MKDC) saat ini sedang dalam peningkatan performa dan pemeliharaan berkala untuk meningkatkan kualitas layanan.\nMohon maaf atas ketidaknyamanan Anda. Kami akan segera kembali.";
            echo !empty($maintenance_message) ? nl2br(html_escape($maintenance_message)) : nl2br($default_msg);
        ?></p>

        <!-- Optional Countdown Timer -->
        <?php if (!empty($maintenance_until) && strtotime($maintenance_until) > time()): ?>
            <div class="countdown-wrapper" id="countdownBox" data-until="<?php echo date('c', strtotime($maintenance_until)); ?>">
                <div class="countdown-title">
                    <iconify-icon icon="solar:clock-circle-bold"></iconify-icon>
                    Estimasi Selesai: <?php echo date('d M Y, H:i', strtotime($maintenance_until)); ?> WIB
                </div>
                <div class="countdown-grid">
                    <div class="countdown-item">
                        <div class="countdown-num" id="cdHours">00</div>
                        <div class="countdown-label">Jam</div>
                    </div>
                    <div class="countdown-item">
                        <div class="countdown-num" id="cdMinutes">00</div>
                        <div class="countdown-label">Menit</div>
                    </div>
                    <div class="countdown-item">
                        <div class="countdown-num" id="cdSeconds">00</div>
                        <div class="countdown-label">Detik</div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Administrator Notice -->
        <div class="notice-box">
            <iconify-icon icon="solar:shield-check-bold"></iconify-icon>
            <div>
                <?php if (!empty($is_feature_maintenance)): ?>
                    Fitur ini sedang dalam pemeliharaan atau perbaikan sistem. Halaman dikunci untuk sementara waktu. Menu dan fitur lainnya tetap dapat Anda akses secara normal.
                <?php else: ?>
                    Akses masuk ke dalam sistem saat ini sedang ditutup untuk pemeliharaan berkala.
                <?php endif; ?>
            </div>
        </div>

        <!-- Actions -->
        <div class="action-group">
            <?php if (!empty($is_feature_maintenance) && is_logged()): ?>
                <a href="<?php echo site_url(logged('role') == 1 ? '' : 'guru'); ?>" class="btn btn-primary">
                    <iconify-icon icon="solar:home-angle-2-linear"></iconify-icon>
                    Kembali ke Dashboard
                </a>
                <button type="button" onclick="window.location.reload();" class="btn btn-outline">
                    <iconify-icon icon="solar:refresh-outline"></iconify-icon>
                    Muat Ulang
                </button>
            <?php else: ?>
                <button type="button" onclick="window.location.reload();" class="btn btn-primary">
                    <iconify-icon icon="solar:refresh-outline"></iconify-icon>
                    Muat Ulang Halaman
                </button>

                <?php if (is_logged()): ?>
                    <a href="<?php echo site_url('logout'); ?>" class="btn btn-outline">
                        <iconify-icon icon="solar:logout-2-outline"></iconify-icon>
                        Keluar Akun
                    </a>
                <?php else: ?>
                    <a href="<?php echo site_url('login'); ?>" class="btn btn-outline">
                        <iconify-icon icon="solar:user-bold"></iconify-icon>
                        Login Administrator
                    </a>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <?php if (is_admin_user()): ?>
            <div style="margin-top: 24px; padding: 16px; background: rgba(245, 158, 11, 0.08); border: 1px dashed #f59e0b; border-radius: 12px; text-align: left;">
                <div style="font-size: 13px; font-weight: 600; color: #b45309; margin-bottom: 6px; display: flex; align-items: center; gap: 6px;">
                    <iconify-icon icon="solar:shield-warning-bold" style="font-size: 18px;"></iconify-icon>
                    Panel Kontrol Administrator
                </div>
                <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 12px;">
                    Halaman ini sedang <strong>terkunci (Maintenance)</strong> bagi pengguna biasa. Anda dapat membuka pengaturan untuk mematikan mode maintenance atau menggunakan mode bypass khusus Admin.
                </div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <a href="<?php echo site_url('settings/maintenance'); ?>" class="btn btn-outline" style="padding: 8px 14px; font-size: 12px; border-radius: 8px;">
                        <iconify-icon icon="solar:settings-bold"></iconify-icon>
                        Buka Pengaturan Maintenance
                    </a>
                    <?php if (!empty($is_feature_maintenance)): ?>
                        <?php 
                            $bypass_url = current_url();
                            $bypass_url .= (strpos($bypass_url, '?') !== false ? '&' : '?') . 'bypass_maint=1';
                        ?>
                        <a href="<?php echo $bypass_url; ?>" class="btn btn-primary" style="padding: 8px 14px; font-size: 12px; border-radius: 8px;">
                            <iconify-icon icon="solar:lock-unlocked-bold"></iconify-icon>
                            Bypass & Masuk (Khusus Admin)
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="footer-note">
            &copy; <?php echo date('Y'); ?> <?php echo setting('company_name') ? html_escape(setting('company_name')) : 'Miftahul Khoer Boarding School'; ?>. Seluruh hak cipta dilindungi.
        </div>
    </div>

    <?php if (!empty($maintenance_until) && strtotime($maintenance_until) > time()): ?>
    <script>
        (function() {
            var box = document.getElementById('countdownBox');
            if (!box) return;
            var targetTime = new Date(box.getAttribute('data-until')).getTime();

            function updateCountdown() {
                var now = new Date().getTime();
                var diff = targetTime - now;

                if (diff <= 0) {
                    var h = document.getElementById('cdHours');
                    var m = document.getElementById('cdMinutes');
                    var s = document.getElementById('cdSeconds');
                    if (h) h.innerText = '00';
                    if (m) m.innerText = '00';
                    if (s) s.innerText = '00';
                    return;
                }

                var hours = Math.floor(diff / (1000 * 60 * 60));
                var minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
                var seconds = Math.floor((diff % (1000 * 60)) / 1000);

                var elH = document.getElementById('cdHours');
                var elM = document.getElementById('cdMinutes');
                var elS = document.getElementById('cdSeconds');

                if (elH) elH.innerText = (hours < 10 ? '0' : '') + hours;
                if (elM) elM.innerText = (minutes < 10 ? '0' : '') + minutes;
                if (elS) elS.innerText = (seconds < 10 ? '0' : '') + seconds;
            }

            updateCountdown();
            setInterval(updateCountdown, 1000);
        })();
    </script>
    <?php endif; ?>

</body>
</html>
