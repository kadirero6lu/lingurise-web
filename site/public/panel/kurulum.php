<?php
// Lingurise Panel — Tek Seferlik İlk Yönetici Kurulumu
// Bir kez yönetici oluşturulduğunda veya setup_locked=1 olduğunda kendini kalıcı olarak kapatır.
define('LR_APP', true);
$config = require __DIR__ . '/inc/config.php';
require_once __DIR__ . '/inc/auth.php';

lr_security_headers();
lr_start_session($config);
$pdo = lr_db($config);

$userCount = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$locked = lr_setting_get($pdo, 'setup_locked', '0') === '1' || $userCount > 0;

$error = '';
$username = '';
$fullName = '';
$email = '';

if (!$locked && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!lr_verify_csrf()) {
        $error = 'Güvenlik doğrulaması başarısız.';
    } else {
        $username = lr_lower(lr_clean_text($_POST['username'] ?? '', 60));
        $fullName = lr_clean_text($_POST['full_name'] ?? '', 120);
        $email    = lr_clean_text($_POST['email'] ?? '', 160);
        $password = (string)($_POST['password'] ?? '');
        $confirm  = (string)($_POST['password_confirm'] ?? '');

        if (!preg_match('/^[a-z0-9._-]{3,40}$/', $username)) {
            $error = 'Kullanıcı adı 3–40 karakter olmalı (küçük harf, rakam, nokta, tire).';
        } elseif ($fullName === '') {
            $error = 'Ad soyad alanı zorunludur.';
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Geçerli bir e-posta adresi girin.';
        } elseif (strlen($password) < 10) {
            $error = 'Güvenlik için yönetici şifresi en az 10 karakter olmalıdır.';
        } elseif ($password !== $confirm) {
            $error = 'Şifreler eşleşmiyor.';
        } else {
            $pdo->prepare('INSERT INTO users (username, full_name, email, password_hash, role, created_at) VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([$username, $fullName, $email, password_hash($password, PASSWORD_DEFAULT), 'admin', lr_now()]);
            lr_setting_set($pdo, 'setup_locked', '1');
            lr_setting_set($pdo, 'notify_email', $email !== '' ? $email : $config['default_notify_email']);
            lr_setting_set($pdo, 'retention_months', (string)$config['default_retention_months']);
            lr_log_activity($pdo, null, "İlk yönetici hesabı oluşturuldu: {$username}", 'Kurulum');
            header('Location: /panel/login.php?setup=1');
            exit;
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
  <title>Kurulum — Lingurise Panel</title>
  <link rel="icon" type="image/png" href="/favicon.png" />
  <link rel="stylesheet" href="/panel/assets/panel.css" />
</head>
<body class="auth-body">
  <main class="auth-wrap">
    <div class="auth-card">
      <div class="auth-brand">
        <img src="/logo.webp" alt="Lingurise" width="150" height="58" />
        <span class="auth-pill">Kurulum</span>
      </div>

      <?php if ($locked): ?>
        <h1>Kurulum tamamlandı</h1>
        <p class="auth-sub">Yönetici hesabı zaten var.</p>
        <div class="alert alert--info">
          Ek güvenlik için sunucudan <code>panel/kurulum.php</code> dosyasını silebilirsiniz.
        </div>
        <a href="/panel/login.php" class="btn btn--primary btn--block">Giriş ekranına git</a>
      <?php else: ?>
        <h1>Yönetici hesabı</h1>
        <?php if ($error !== ''): ?>
          <div class="alert alert--err" role="alert"><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post" class="auth-form" novalidate>
          <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>" />
          <label class="field"><span>Ad soyad</span><input name="full_name" value="<?= e($fullName) ?>" required /></label>
          <label class="field"><span>Kullanıcı adı</span><input name="username" value="<?= e($username) ?>" placeholder="örn. yonetici" required /></label>
          <label class="field"><span>E-posta (bildirimler için)</span><input name="email" type="email" value="<?= e($email) ?>" placeholder="info@lingurise.com" /></label>
          <label class="field"><span>Şifre (en az 10 karakter)</span><input name="password" type="password" autocomplete="new-password" required /></label>
          <label class="field"><span>Şifre tekrar</span><input name="password_confirm" type="password" autocomplete="new-password" required /></label>
          <button type="submit" class="btn btn--primary btn--block">Hesabı oluştur</button>
        </form>
      <?php endif; ?>
    </div>
  </main>
</body>
</html>
