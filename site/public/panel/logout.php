<?php
define('LR_APP', true);
$config = require __DIR__ . '/inc/config.php';
require_once __DIR__ . '/inc/auth.php';

lr_security_headers();
lr_start_session($config);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && lr_verify_csrf()) {
    try {
        $pdo = lr_db($config);
        $user = lr_current_user($pdo);
        if ($user) {
            lr_log_activity($pdo, null, 'Çıkış yapıldı', $user['full_name']);
        }
    } catch (Throwable $ignore) {}
    lr_destroy_session($config);
}

header('Location: /panel/login.php');
exit;
