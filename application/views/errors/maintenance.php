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
            Mode Pemeliharaan Sistem
        </div>

        <!-- Main Title -->
        <h1 class="title">Sistem Sedang Dalam Perbaikan</h1>

        <!-- Description / Custom Message -->
        <p class="description"><?php 
            $default_msg = "Sistem Manajemen Data Center (MKDC) saat ini sedang dalam peningkatan performa dan pemeliharaan berkala untuk meningkatkan kualitas layanan.\nMohon maaf atas ketidaknyamanan Anda. Kami akan segera kembali.";
            echo !empty($maintenance_message) ? html_escape($maintenance_message) : $default_msg;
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
                Akses masuk ke dalam sistem saat ini hanya diizinkan untuk akun <strong>Administrator</strong>.
            </div>
        </div>

        <!-- Actions -->
        <div class="action-group">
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
        </div>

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
