<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
  <script>
    (function() {
        var savedTheme = localStorage.getItem("theme");
        if (savedTheme === "dark") {
            document.documentElement.setAttribute("data-theme", "dark");
        } else {
            document.documentElement.setAttribute("data-theme", "light");
        }
    })();
  </script>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>MKDC | Login</title>
  <link rel="icon" type="image/png" href="<?php echo $assets ?>images/logodc_round.png" sizes="16x16">
  <!-- remix icon font css  -->
  <link rel="stylesheet" href="<?php echo $assets ?>css/remixicon.css">
  <!-- BootStrap css -->
  <link rel="stylesheet" href="<?php echo $assets ?>css/lib/bootstrap.min.css">
  <!-- Apex Chart css -->
  <link rel="stylesheet" href="<?php echo $assets ?>css/lib/apexcharts.css">
  <!-- Data Table css -->
  <link rel="stylesheet" href="<?php echo $assets ?>css/lib/dataTables.min.css">
  <!-- Text Editor css -->
  <link rel="stylesheet" href="<?php echo $assets ?>css/lib/editor-katex.min.css">
  <link rel="stylesheet" href="<?php echo $assets ?>css/lib/editor.atom-one-dark.min.css">
  <link rel="stylesheet" href="<?php echo $assets ?>css/lib/editor.quill.snow.css">
  <!-- Date picker css -->
  <link rel="stylesheet" href="<?php echo $assets ?>css/lib/flatpickr.min.css">
  <!-- Calendar css -->
  <link rel="stylesheet" href="<?php echo $assets ?>css/lib/full-calendar.css">
  <!-- Vector Map css -->
  <link rel="stylesheet" href="<?php echo $assets ?>css/lib/jquery-jvectormap-2.0.5.css">
  <!-- Popup css -->
  <link rel="stylesheet" href="<?php echo $assets ?>css/lib/magnific-popup.css">
  <!-- Slick Slider css -->
  <link rel="stylesheet" href="<?php echo $assets ?>css/lib/slick.css">
  <!-- prism css -->
  <link rel="stylesheet" href="<?php echo $assets ?>css/lib/prism.css">
  <!-- file upload css -->
  <link rel="stylesheet" href="<?php echo $assets ?>css/lib/file-upload.css">
  
  <link rel="stylesheet" href="<?php echo $assets ?>css/lib/audioplayer.css">
  <!-- main css -->
  <link rel="stylesheet" href="<?php echo $assets ?>css/style.css">
  <link rel="stylesheet" href="<?php echo $assets ?>css/dark-theme.css">
</head>
  <body>

<section class="auth bg-base d-flex flex-wrap">  
    <div class="auth-left d-lg-block d-none">
        <div class="d-flex align-items-center flex-column h-100 justify-content-center">
            <img src="<?php echo $assets ?>images/auth/auth-img.png" alt="">
        </div>
    </div>
    <div class="auth-right py-32 px-24 d-flex flex-column justify-content-center">
        <div class="max-w-464-px mx-auto w-100">
                <div>
                <a href="index.html" class="mb-40 max-w-290-px">
                    <img src="<?php echo $assets ?>images/logodc.png" alt="">
                </a>
                <h4 class="mb-12">Selamat datang</h4>
                <p class="mb-32 text-secondary-light text-lg">Silahkan login menggunakan akun anda</p>
            </div>
            <?php if (setting('maintenance_mode') == '1'): ?>
                <div class="alert alert-warning border border-warning-200 bg-warning-50 text-warning-900 radius-12 p-16 mb-20 d-flex align-items-start gap-12" role="alert">
                    <iconify-icon icon="solar:shield-warning-bold" class="text-2xl text-warning-600 flex-shrink-0 mt-1"></iconify-icon>
                    <div>
                        <div class="fw-bold mb-1">Mode Perbaikan / Maintenance Aktif</div>
                        <div class="text-xs text-secondary-light line-height-base">
                            Sistem sedang dalam pemeliharaan. Akses masuk saat ini dibatasi hanya untuk <strong>Administrator</strong>. Pengguna selain Admin dapat melihat status di <a href="<?php echo url('maintenance'); ?>" class="text-primary-600 fw-semibold text-decoration-underline">Halaman Perbaikan</a>.
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($message)): ?>
                <div class="alert alert-<?php echo !empty($message_type) ? $message_type : 'danger' ?> mb-16">
                    <?php echo $message ?>
                </div>
            <?php endif; ?>
            <form action="<?php echo url('/login/check') ?>" method="POST">
                
                <div class="mt-32 d-flex align-items-center gap-3">
                    <a href="<?php echo url('login/google') ?>" class="fw-semibold text-primary-light py-16 px-24 w-100 border radius-12 text-md d-flex align-items-center justify-content-center gap-12 line-height-1 bg-hover-primary-50">
                        <iconify-icon icon="logos:google-icon" class="text-primary-600 text-xl line-height-1"></iconify-icon>
                        Google / Akun belajar.id
                    </a>
                </div>
                <div class="mt-32 mb-32 center-border-horizontal text-center">
                    <span class="bg-base z-1 px-4">Atau login menggunakan username & password</span>
                </div>
<div class="icon-field mb-16">
                    <span class="icon top-50 translate-middle-y">
                        <iconify-icon icon="mage:email"></iconify-icon>
                    </span>
                    <input type="text" name="username" class="form-control h-56-px bg-neutral-50 radius-12" placeholder="Email">
                </div>
                <div class="position-relative mb-1">
                    <div class="icon-field">
                        <span class="icon top-50 translate-middle-y">
                            <iconify-icon icon="solar:lock-password-outline"></iconify-icon>
                        </span> 
                        <input type="password" name="password" class="form-control h-56-px bg-neutral-50 radius-12" id="your-password" placeholder="Password">
                    </div>
                    <span class="toggle-password ri-eye-line cursor-pointer position-absolute end-0 top-50 translate-middle-y me-16 text-secondary-light" data-toggle="#your-password"></span>
                </div>
                <!-- <div class="">
                    <div class="d-flex justify-content-between gap-2">
                        <div class="form-check style-check d-flex align-items-center">
                            <input class="form-check-input border border-neutral-300" type="checkbox" value="" id="remeber">
                            <label class="form-check-label" for="remeber">Ingat saya </label>
                        </div>
                        <a href="javascript:void(0)" class="text-primary-600 fw-medium">Lupa Password?</a>
                    </div>
                </div> -->

                <button type="submit" class="btn btn-primary text-sm btn-sm px-12 py-16 w-100 radius-12 mt-32"> Login</button>


                
                
            </form>
            <div class="mt-40 text-center">
                <p class="text-secondary-light text-sm mb-0">
                    <a href="<?php echo url('policies/privacy_policy') ?>" class="text-primary-600 fw-semibold">Kebijakan Privasi</a>
                    <span class="mx-8 text-neutral-300">|</span>
                    <a href="<?php echo url('policies/terms_of_service') ?>" class="text-primary-600 fw-semibold">Syarat Layanan</a>
                </p>
            </div>
        </div>
    </div>
</section>

  <!-- jQuery library js -->
  <script src="<?php echo $assets ?>js/lib/jquery-3.7.1.min.js"></script>
  <!-- Bootstrap js -->
  <script src="<?php echo $assets ?>js/lib/bootstrap.bundle.min.js"></script>
  <!-- Apex Chart js -->
  <script src="<?php echo $assets ?>js/lib/apexcharts.min.js"></script>
  <!-- Data Table js -->
  <script src="<?php echo $assets ?>js/lib/dataTables.min.js"></script>
  <!-- Iconify Font js -->
  <script src="<?php echo $assets ?>js/lib/iconify-icon.min.js"></script>
  <!-- jQuery UI js -->
  <script src="<?php echo $assets ?>js/lib/jquery-ui.min.js"></script>
  <!-- Vector Map js -->
  <script src="<?php echo $assets ?>js/lib/jquery-jvectormap-2.0.5.min.js"></script>
  <script src="<?php echo $assets ?>js/lib/jquery-jvectormap-world-mill-en.js"></script>
  <!-- Popup js -->
  <script src="<?php echo $assets ?>js/lib/magnifc-popup.min.js"></script>
  <!-- Slick Slider js -->
  <script src="<?php echo $assets ?>js/lib/slick.min.js"></script>
  <!-- prism js -->
  <script src="<?php echo $assets ?>js/lib/prism.js"></script>
  <!-- file upload js -->
  <script src="<?php echo $assets ?>js/lib/file-upload.js"></script>
  <!-- audioplayer -->
  <script src="<?php echo $assets ?>js/lib/audioplayer.js"></script>
  
  <!-- main js -->
  <script src="<?php echo $assets ?>js/app.js"></script>

<script>
      // ================== Password Show Hide Js Start ==========
      function initializePasswordToggle(toggleSelector) {
        $(toggleSelector).on('click', function() {
            $(this).toggleClass("ri-eye-off-line");
            var input = $($(this).attr("data-toggle"));
            if (input.attr("type") === "password") {
                input.attr("type", "text");
            } else {
                input.attr("type", "password");
            }
        });
    }
    // Call the function
    initializePasswordToggle('.toggle-password');
  // ========================= Password Show Hide Js End ===========================
</script>

</body>
</html>
