<?php
// Lingurise Panel — Merkezi Yapılandırma
// Web kökü dışındaki veritabanı yolunu ve güvenlik ayarlarını tek noktadan yönetir.
// Sunucuya özel ayarlar için aynı klasöre `config.local.php` koyabilirsiniz (git'e ve deploy'a dahil edilmez).

if (!defined('LR_APP')) {
    http_response_code(403);
    exit;
}

date_default_timezone_set('Europe/Istanbul');

$webRoot = dirname(__DIR__, 2);       // public_html  (yerelde: site/dist)
$parentDir = dirname(__DIR__, 3);     // /home/user   (yerelde: site)
$defaultDataDir = $parentDir . DIRECTORY_SEPARATOR . 'lingurise-data';

$config = [
    // Veritabanı sürücüsü: 'sqlite' (MySQL'e geçişte 'mysql' yapıp DSN bilgisini config.local.php içinde verin)
    'db_driver' => 'sqlite',
    'data_dir'  => $defaultDataDir,
    'db_path'   => $defaultDataDir . DIRECTORY_SEPARATOR . 'forms.sqlite',

    // MySQL'e geçmek için config.local.php içinde doldurulabilir:
    // 'db_driver' => 'mysql',
    // 'mysql_dsn' => 'mysql:host=127.0.0.1;dbname=lingurise_forms;charset=utf8mb4',
    // 'mysql_user' => '',
    // 'mysql_pass' => '',

    // IP hash için salt (boş bırakılırsa data_dir/.salt dosyasında otomatik üretilip saklanır)
    'ip_salt' => '',

    // Oturum ve giriş güvenliği
    'session_name'        => 'lr_panel_sid',
    'session_timeout'     => 7200, // 2 saat hareketsizlik
    'max_login_attempts'  => 5,
    'lockout_seconds'     => 900,  // 15 dakika kilit

    // Varsayılan uygulama ayarları
    'default_notify_email'     => 'info@lingurise.com',
    'from_email'               => 'noreply@lingurise.com',
    'from_name'                => 'Lingurise Web',
    'default_retention_months' => 24,
    'rate_limit_seconds'       => 60,
];

// Ortam değişkeni desteği (isteğe bağlı)
$envDb = getenv('LR_DB_PATH');
if (is_string($envDb) && $envDb !== '') {
    $config['db_path'] = $envDb;
    $config['data_dir'] = dirname($envDb);
}

$localFile = __DIR__ . DIRECTORY_SEPARATOR . 'config.local.php';
if (is_file($localFile)) {
    $local = require $localFile;
    if (is_array($local)) {
        $config = array_replace($config, $local);
    }
}

return $config;
