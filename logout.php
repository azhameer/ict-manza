<?php
declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

ict_logout_user();
ict_flash_set('success', 'Anda berhasil keluar dari akun ICT MANZA.');
ict_redirect('index.php');
