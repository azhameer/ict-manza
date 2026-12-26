<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/config/config.php';

$currentUser = ict_current_user();
if (!$currentUser) {
    ict_flash_set('info', 'Silakan login terlebih dahulu untuk mengakses aplikasi ICT MANZA.');
    ict_redirect('../login.php');
}

$settings = ict_get_settings();
$appMenu = ict_app_menu();
$flash = ict_flash_get();
$isFullAccess = ict_has_full_access($currentUser);
$canManageContent = ict_can_manage_content($currentUser);
