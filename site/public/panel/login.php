<?php
define('LR_APP', true);
$config = require __DIR__ . '/inc/config.php';
require_once __DIR__ . '/inc/auth.php';

lr_security_headers();
lr_start_session($config);
$pdo = lr_db($config);

// Zaten giriş yaptıysa panele yönlendir
if (lr_current_user($pdo)) {
    header('Location: /panel/');
    exit;
}

$userCount = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$error = '';
$usernameVal = '';
$expired = !empty($_GET['expired']);
$setupDone = !empty($_GET['setup']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameVal = lr_lower(lr_clean_text($_POST['username'] ?? '', 60));
    $password = (string)($_POST['password'] ?? '');

    if (!lr_verify_csrf()) {
        $error = 'Güvenlik doğrulaması başarısız oldu. Lütfen tekrar deneyin.';
    } elseif ($usernameVal === '' || $password === '') {
        $error = 'Kullanıcı adı ve şifre alanları zorunludur.';
    } else {
        $lockRem = lr_lockout_remaining($pdo, $config, $usernameVal);
        if ($lockRem > 0) {
            $mins = (int)ceil($lockRem / 60);
            http_response_code(429);
            $error = "Çok fazla hatalı deneme. Lütfen {$mins} dakika sonra tekrar deneyin.";
        } else {
            $st = $pdo->prepare('SELECT id, username, full_name, password_hash, role FROM users WHERE username = ? LIMIT 1');
            $st->execute([$usernameVal]);
            $u = $st->fetch();

            if ($u && password_verify($password, $u['password_hash'])) {
                lr_clear_failed_logins($pdo, $config, $usernameVal);
                session_regenerate_id(true);
                $_SESSION['uid'] = (int)$u['id'];
                $_SESSION['last_activity'] = time();
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $pdo->prepare('UPDATE users SET last_login_at = ? WHERE id = ?')->execute([lr_now(), (int)$u['id']]);
                lr_log_activity($pdo, null, 'Panele giriş yapıldı', $u['full_name']);
                header('Location: /panel/');
                exit;
            }

            lr_record_failed_login($pdo, $config, $usernameVal);
            $newRem = lr_lockout_remaining($pdo, $config, $usernameVal);
            if ($newRem > 0) {
                $mins = (int)ceil($newRem / 60);
                http_response_code(429);
                $error = "5 hatalı deneme nedeniyle hesabınız {$mins} dakika kilitlendi.";
            } else {
                $error = 'Kullanıcı adı veya şifre hatalı.';
            }
        }
    }
}
$csrf = lr_csrf_token();
?>
<!doctype html>
<html lang="tr">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <meta name="robots" content="noindex, nofollow, noarchive" />
  <title>Giriş — Lingurise Panel</title>
  <link rel="icon" type="image/png" href="/favicon.png" />
  <link rel="stylesheet" href="/panel/assets/panel.css" />
</head>
<body class="auth-body">
  <main class="auth-wrap">
    <div class="auth-card">
      <div class="auth-brand">
        <img src="/logo.webp" alt="Lingurise" width="150" height="58" />
      </div>
      <h1>Giriş yap</h1>

      <?php if ($setupDone): ?>
        <div class="alert alert--ok" role="status">Hesap oluşturuldu.</div>
      <?php endif; ?>
      <?php if ($expired && $error === ''): ?>
        <div class="alert alert--warn" role="status">Oturumunuz kapandı. Tekrar giriş yapın.</div>
      <?php endif; ?>
      <?php if ($error !== ''): ?>
        <div class="alert alert--err" role="alert"><?= e($error) ?></div>
      <?php endif; ?>
      <?php if ($userCount === 0): ?>
        <div class="alert alert--info" role="status">
          Henüz hesap yok. <a href="/panel/kurulum.php">Kurulum</a>
        </div>
      <?php endif; ?>

      <form method="post" class="auth-form" autocomplete="on" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
        <label class="field">
          <span>Kullanıcı adı</span>
          <input type="text" name="username" value="<?= e($usernameVal) ?>" autocomplete="username" autofocus required />
        </label>
        <label class="field">
          <span>Şifre</span>
          <input type="password" name="password" autocomplete="current-password" required />
        </label>
        <button type="submit" class="btn btn--primary btn--block">Giriş yap</button>
      </form>
    </div>
  </main>
</body>
</html>
