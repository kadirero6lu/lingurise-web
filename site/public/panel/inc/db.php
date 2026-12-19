<?php
// Lingurise Panel — PDO Veritabanı bağlantısı, şema kurulumu ve ortak sorgular
// Standart SQL kullanır; SQLite ile çalışır, MySQL'e geçişi kolaydır.

if (!defined('LR_APP')) {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/helpers.php';

function lr_ensure_data_dir(string $dir): void
{
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $ht = $dir . DIRECTORY_SEPARATOR . '.htaccess';
    if (!is_file($ht)) {
        @file_put_contents($ht, "<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n", LOCK_EX);
    }
    $idx = $dir . DIRECTORY_SEPARATOR . 'index.php';
    if (!is_file($idx)) {
        @file_put_contents($idx, "<?php http_response_code(403); exit;\n", LOCK_EX);
    }
}

function lr_db(array $config): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $driver = $config['db_driver'] ?? 'sqlite';
    if ($driver === 'mysql') {
        $pdo = new PDO(
            $config['mysql_dsn'],
            $config['mysql_user'] ?? '',
            $config['mysql_pass'] ?? '',
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    } else {
        lr_ensure_data_dir($config['data_dir']);
        $dbPath = $config['db_path'];
        $pdo = new PDO('sqlite:' . $dbPath, null, null, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA busy_timeout = 5000');
        $pdo->exec('PRAGMA journal_mode = WAL');
        @chmod($dbPath, 0640);
    }

    lr_init_schema($pdo, $driver);
    return $pdo;
}

function lr_init_schema(PDO $pdo, string $driver): void
{
    $idCol = $driver === 'mysql'
        ? 'id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY'
        : 'id INTEGER PRIMARY KEY AUTOINCREMENT';

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS entries (
            $idCol,
            tur VARCHAR(20) NOT NULL DEFAULT 'iletisim',
            ad VARCHAR(120) NOT NULL DEFAULT '',
            soyad VARCHAR(120) NOT NULL DEFAULT '',
            eposta VARCHAR(160) NOT NULL DEFAULT '',
            telefon VARCHAR(50) NOT NULL DEFAULT '',
            yas VARCHAR(20) NOT NULL DEFAULT '',
            program VARCHAR(160) NOT NULL DEFAULT '',
            ulke VARCHAR(120) NOT NULL DEFAULT '',
            baslangic VARCHAR(50) NOT NULL DEFAULT '',
            sure VARCHAR(60) NOT NULL DEFAULT '',
            nereden VARCHAR(120) NOT NULL DEFAULT '',
            mesaj TEXT NOT NULL,
            sayfa VARCHAR(500) NOT NULL DEFAULT '',
            utm_source VARCHAR(120) NOT NULL DEFAULT '',
            utm_medium VARCHAR(120) NOT NULL DEFAULT '',
            utm_campaign VARCHAR(160) NOT NULL DEFAULT '',
            ip_hash VARCHAR(64) NOT NULL DEFAULT '',
            user_agent VARCHAR(300) NOT NULL DEFAULT '',
            status VARCHAR(30) NOT NULL DEFAULT 'yeni',
            etiketler VARCHAR(400) NOT NULL DEFAULT '',
            atanan_kisi VARCHAR(120) NOT NULL DEFAULT '',
            okundu INTEGER NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS notes (
            $idCol,
            entry_id INTEGER NOT NULL,
            yazan VARCHAR(120) NOT NULL,
            metin TEXT NOT NULL,
            created_at DATETIME NOT NULL,
            FOREIGN KEY (entry_id) REFERENCES entries(id) ON DELETE CASCADE
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS activity (
            $idCol,
            entry_id INTEGER NULL,
            eylem VARCHAR(300) NOT NULL,
            kim VARCHAR(120) NOT NULL,
            created_at DATETIME NOT NULL
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            $idCol,
            username VARCHAR(60) NOT NULL UNIQUE,
            full_name VARCHAR(120) NOT NULL,
            email VARCHAR(160) NOT NULL DEFAULT '',
            password_hash VARCHAR(255) NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'danisman',
            created_at DATETIME NOT NULL,
            last_login_at DATETIME NULL
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS settings (
            setting_key VARCHAR(80) NOT NULL PRIMARY KEY,
            setting_value TEXT NOT NULL,
            updated_at DATETIME NOT NULL
        )
    ");

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS login_attempts (
            $idCol,
            scope_key VARCHAR(80) NOT NULL,
            attempted_at DATETIME NOT NULL
        )
    ");

    $indexes = [
        'CREATE INDEX IF NOT EXISTS idx_entries_created ON entries(created_at)',
        'CREATE INDEX IF NOT EXISTS idx_entries_status ON entries(status)',
        'CREATE INDEX IF NOT EXISTS idx_entries_tur ON entries(tur)',
        'CREATE INDEX IF NOT EXISTS idx_entries_okundu ON entries(okundu)',
        'CREATE INDEX IF NOT EXISTS idx_entries_eposta ON entries(eposta)',
        'CREATE INDEX IF NOT EXISTS idx_notes_entry ON notes(entry_id)',
        'CREATE INDEX IF NOT EXISTS idx_activity_entry ON activity(entry_id)',
        'CREATE INDEX IF NOT EXISTS idx_login_scope ON login_attempts(scope_key, attempted_at)',
    ];
    if ($driver === 'mysql') {
        return; // MySQL IF NOT EXISTS index syntax sürüme göre değişebildiği için migration sırasında eklenir.
    }
    foreach ($indexes as $sql) {
        $pdo->exec($sql);
    }
}

function lr_setting_get(PDO $pdo, string $key, string $default = ''): string
{
    $st = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = :k LIMIT 1');
    $st->execute([':k' => $key]);
    $val = $st->fetchColumn();
    return $val === false ? $default : (string)$val;
}

function lr_setting_set(PDO $pdo, string $key, string $value): void
{
    $now = lr_now();
    $st = $pdo->prepare('SELECT COUNT(*) FROM settings WHERE setting_key = :k');
    $st->execute([':k' => $key]);
    if ((int)$st->fetchColumn() > 0) {
        $up = $pdo->prepare('UPDATE settings SET setting_value = :v, updated_at = :t WHERE setting_key = :k');
        $up->execute([':v' => $value, ':t' => $now, ':k' => $key]);
    } else {
        $ins = $pdo->prepare('INSERT INTO settings (setting_key, setting_value, updated_at) VALUES (:k, :v, :t)');
        $ins->execute([':k' => $key, ':v' => $value, ':t' => $now]);
    }
}

function lr_log_activity(PDO $pdo, ?int $entryId, string $action, string $actor): void
{
    $st = $pdo->prepare('INSERT INTO activity (entry_id, eylem, kim, created_at) VALUES (:eid, :act, :actor, :t)');
    $st->execute([
        ':eid'   => $entryId,
        ':act'   => lr_substr($action, 0, 300),
        ':actor' => lr_substr($actor, 0, 120),
        ':t'     => lr_now(),
    ]);
}

function lr_run_retention(PDO $pdo, array $config, bool $force = false, string $actor = 'Sistem'): int
{
    $months = (int)lr_setting_get($pdo, 'retention_months', (string)$config['default_retention_months']);
    if ($months <= 0) {
        return 0;
    }
    if (!$force) {
        $lastRun = lr_setting_get($pdo, 'retention_last_run', '');
        if ($lastRun !== '' && (time() - strtotime($lastRun)) < 86400) {
            return 0;
        }
    }
    $cutoff = date('Y-m-d H:i:s', strtotime("-{$months} months"));
    $cntSt = $pdo->prepare('SELECT COUNT(*) FROM entries WHERE created_at < :c');
    $cntSt->execute([':c' => $cutoff]);
    $count = (int)$cntSt->fetchColumn();

    if ($count > 0) {
        $del = $pdo->prepare('DELETE FROM entries WHERE created_at < :c');
        $del->execute([':c' => $cutoff]);
        lr_log_activity($pdo, null, "KVKK otomatik temizlik: {$months} aydan eski {$count} başvuru silindi", $actor);
    }
    lr_setting_set($pdo, 'retention_last_run', lr_now());
    return $count;
}
