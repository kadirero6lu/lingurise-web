<?php
// Lingurise Panel — Güvenli oturum, CSRF, giriş kilitleme ve rol yetkilendirme

if (!defined('LR_APP')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';

function lr_security_headers(): void
{
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

function lr_start_session(array $config): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    session_name($config['session_name']);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/panel/',
        'domain'   => '',
        'secure'   => lr_is_https(),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();

    $timeout = (int)($config['session_timeout'] ?? 7200);
    if (!empty($_SESSION['uid'])) {
        $last = (int)($_SESSION['last_activity'] ?? 0);
        if ($last > 0 && (time() - $last) > $timeout) {
            lr_destroy_session($config);
            session_start();
            $_SESSION['expired'] = 1;
        } else {
            $_SESSION['last_activity'] = time();
        }
    }
}

function lr_destroy_session(array $config): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 3600,
            'path'     => $p['path'] ?: '/panel/',
            'domain'   => $p['domain'] ?? '',
            'secure'   => lr_is_https(),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function lr_csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function lr_verify_csrf(?string $token = null): bool
{
    if (empty($_SESSION['csrf_token'])) {
        return false;
    }
    $given = $token ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    if (!is_string($given) || $given === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $given);
}

function lr_login_scope(array $config, string $username): string
{
    return hash('sha256', lr_data_salt($config) . '|login|' . lr_client_ip() . '|' . lr_lower(trim($username)));
}

function lr_lockout_remaining(PDO $pdo, array $config, string $username): int
{
    $scope = lr_login_scope($config, $username);
    $window = (int)($config['lockout_seconds'] ?? 900);
    $max = (int)($config['max_login_attempts'] ?? 5);
    $cutoff = date('Y-m-d H:i:s', time() - $window);

    // Eski denemeleri temizle
    $pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < :c')->execute([':c' => $cutoff]);

    $st = $pdo->prepare('SELECT attempted_at FROM login_attempts WHERE scope_key = :s AND attempted_at >= :c ORDER BY attempted_at ASC');
    $st->execute([':s' => $scope, ':c' => $cutoff]);
    $rows = $st->fetchAll(PDO::FETCH_COLUMN);

    if (count($rows) >= $max) {
        $oldest = strtotime((string)$rows[0]);
        $rem = ($oldest + $window) - time();
        return max(1, $rem);
    }
    return 0;
}

function lr_record_failed_login(PDO $pdo, array $config, string $username): void
{
    $st = $pdo->prepare('INSERT INTO login_attempts (scope_key, attempted_at) VALUES (:s, :t)');
    $st->execute([
        ':s' => lr_login_scope($config, $username),
        ':t' => lr_now(),
    ]);
}

function lr_clear_failed_logins(PDO $pdo, array $config, string $username): void
{
    $st = $pdo->prepare('DELETE FROM login_attempts WHERE scope_key = :s');
    $st->execute([':s' => lr_login_scope($config, $username)]);
}

function lr_current_user(PDO $pdo): ?array
{
    if (empty($_SESSION['uid'])) {
        return null;
    }
    $st = $pdo->prepare('SELECT id, username, full_name, email, role, last_login_at FROM users WHERE id = :id LIMIT 1');
    $st->execute([':id' => (int)$_SESSION['uid']]);
    $user = $st->fetch();
    return $user ?: null;
}

function lr_require_login_page(PDO $pdo): array
{
    $user = lr_current_user($pdo);
    if (!$user) {
        $qs = !empty($_SESSION['expired']) ? '?expired=1' : '';
        unset($_SESSION['expired']);
        header('Location: /panel/login.php' . $qs);
        exit;
    }
    return $user;
}

function lr_require_login_api(PDO $pdo): array
{
    $user = lr_current_user($pdo);
    if (!$user) {
        lr_json_out(['ok' => false, 'error' => 'auth', 'message' => 'Oturumunuz sona erdi. Lütfen tekrar giriş yapın.'], 401);
    }
    return $user;
}
