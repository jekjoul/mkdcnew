<?php
defined('BASEPATH') or exit('No direct script access allowed'); ?>

<!-- Settings Submenu Card -->
<div class="card border-0 shadow-sm radius-12 overflow-hidden">

  <div class="card-header bg-base border-bottom py-3 px-4">
    <h6 class="text-md fw-semibold mb-0 d-flex align-items-center gap-2">
      <iconify-icon icon="solar:settings-bold" class="text-primary-600 text-lg"></iconify-icon>
      <?php echo lang('settings') ?>
    </h6>
  </div>
  <div class="list-group list-group-flush">

    <?php if (hasPermissions('general_settings')): ?>
      <a class="list-group-item list-group-item-action d-flex align-items-center gap-2 py-3 px-4 <?php echo ($page->submenu == 'general') ? 'active' : '' ?>" href="<?php echo url('settings/general') ?>">
        <iconify-icon icon="solar:tuning-bold" class="text-lg"></iconify-icon>
        <span class="font-medium"><?php echo lang('general_setings') ?></span>
      </a>
    <?php endif ?>

    <?php if (hasPermissions('general_settings')): ?>
      <?php 
        $ci_feature_maint = get_feature_maintenance_setting();
        $is_any_maint = (setting('maintenance_mode') == '1' || !empty(array_filter((array)$ci_feature_maint)));
      ?>
      <a class="list-group-item list-group-item-action d-flex align-items-center justify-content-between py-3 px-4 <?php echo ($page->submenu == 'maintenance') ? 'active' : '' ?>" href="<?php echo url('settings/maintenance') ?>">
        <div class="d-flex align-items-center gap-2">
          <iconify-icon icon="solar:wrench-bold" class="text-lg"></iconify-icon>
          <span class="font-medium">Mode Maintenance</span>
        </div>
        <?php if ($is_any_maint): ?>
          <span class="badge bg-warning-600 text-white text-2xs px-2 py-1 radius-4 font-semibold">Aktif</span>
        <?php endif; ?>
      </a>
    <?php endif ?>

    <?php if (hasPermissions('general_settings')): ?>
      <a class="list-group-item list-group-item-action d-flex align-items-center gap-2 py-3 px-4 <?php echo ($page->submenu == 'api_settings') ? 'active' : '' ?>" href="<?php echo url('settings/api_settings') ?>">
        <iconify-icon icon="solar:code-circle-linear" class="text-lg"></iconify-icon>
        <span class="font-medium">Integrasi API</span>
      </a>
    <?php endif ?>

    <?php if (hasPermissions('general_settings')): ?>
      <?php 
        $ci =& get_instance();
        $ci->load->library('GoogleDrive_Helper');
        $school_gdrive_connected = $ci->googledrive_helper->isSchoolConnected();
      ?>
      <a class="list-group-item list-group-item-action d-flex align-items-center justify-content-between py-3 px-4 <?php echo ($page->submenu == 'google_drive') ? 'active' : '' ?>" href="<?php echo url('settings/google_drive') ?>">
        <div class="d-flex align-items-center gap-2">
          <iconify-icon icon="logos:google-drive" class="text-lg"></iconify-icon>
          <span class="font-medium">Google Drive Sekolah</span>
        </div>
        <?php if ($school_gdrive_connected): ?>
          <span class="badge bg-success-600 text-white text-2xs px-2 py-1 radius-4 font-semibold">Terhubung</span>
        <?php else: ?>
          <span class="badge bg-danger-600 text-white text-2xs px-2 py-1 radius-4 font-semibold">Belum Terhubung</span>
        <?php endif; ?>
      </a>
    <?php endif ?>

    <?php if (hasPermissions('general_settings')): ?>
      <a class="list-group-item list-group-item-action d-flex align-items-center gap-2 py-3 px-4 <?php echo ($page->submenu == 'feature_settings') ? 'active' : '' ?>" href="<?php echo url('settings/feature_settings') ?>">
        <iconify-icon icon="solar:widget-2-linear" class="text-lg"></iconify-icon>
        <span class="font-medium">Pengaturan Fitur</span>
      </a>
    <?php endif ?>

    <?php if (hasPermissions('company_settings')): ?>
      <a class="list-group-item list-group-item-action d-flex align-items-center gap-2 py-3 px-4 <?php echo ($page->submenu == 'company') ? 'active' : '' ?>" href="<?php echo url('settings/company') ?>">
        <iconify-icon icon="solar:buildings-linear" class="text-lg"></iconify-icon>
        <span class="font-medium">Pengaturan Aplikasi</span>
      </a>
    <?php endif ?>

    <?php if (hasPermissions('email_templates')): ?>
      <a class="list-group-item list-group-item-action d-flex align-items-center gap-2 py-3 px-4 <?php echo ($page->submenu == 'email_templates') ? 'active' : '' ?>" href="<?php echo url('settings/email_templates') ?>">
        <iconify-icon icon="solar:letter-linear" class="text-lg"></iconify-icon>
        <span class="font-medium"><?php echo lang('email_templates') ?></span>
      </a>
    <?php endif ?>

  </div>

</div>