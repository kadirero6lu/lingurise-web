<?php
// Lingurise Panel — Ortak yardımcı fonksiyonlar (UTF-8, XSS kaçış, CSV güvenliği, telefon/WhatsApp, UTM)

if (!defined('LR_APP')) {
    http_response_code(403);
    exit;
}

function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function lr_substr(string $text, int $start, int $length): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($text, $start, $length, 'UTF-8');
    }
    return substr($text, $start, $length);
}

function lr_lower(string $text): string
{
    if (function_exists('mb_strtolower')) {
        return mb_strtolower($text, 'UTF-8');
    }
    return strtolower($text);
}

function lr_clean_text($value, int $max = 200): string
{
    $s = trim(strip_tags((string)($value ?? '')));
    // Kontrol karakterlerini temizle (satır sonlarını yalnızca uzun mesajlarda koru)
    if ($max <= 300) {
        $s = preg_replace('/[\r\n\t]+/u', ' ', $s) ?? $s;
    }
    return trim(lr_substr($s, 0, $max));
}

function lr_split_name(string $ad, string $soyad): array
{
    $ad = trim($ad);
    $soyad = trim($soyad);
    if ($soyad !== '' || $ad === '') {
        return [$ad, $soyad];
    }
    $parts = preg_split('/\s+/u', $ad) ?: [$ad];
    if (count($parts) === 1) {
        return [$parts[0], ''];
    }
    $last = array_pop($parts);
    return [implode(' ', $parts), $last];
}

function lr_full_name(array $row): string
{
    return trim(((string)($row['ad'] ?? '')) . ' ' . ((string)($row['soyad'] ?? '')));
}

function lr_statuses(): array
{
    return [
        'yeni'       => 'Yeni',
        'iletisimde' => 'İletişimde',
        'teklif'     => 'Teklif Verildi',
        'kayit_oldu' => 'Kayıt Oldu',
        'kayip'      => 'Kayıp',
        'spam'       => 'Spam',
    ];
}

function lr_status_label(string $status): string
{
    $all = lr_statuses();
    return $all[$status] ?? $status;
}

function lr_roles(): array
{
    return [
        'admin'    => 'Yönetici',
        'danisman' => 'Danışman',
    ];
}

function lr_phone_digits(string $phone): string
{
    return preg_replace('/\D+/', '', $phone) ?? '';
}

function lr_phone_href(string $phone): string
{
    $digits = lr_phone_digits($phone);
    if ($digits === '') {
        return '';
    }
    if (str_starts_with($phone, '+')) {
        return 'tel:+' . $digits;
    }
    return 'tel:' . $digits;
}

function lr_whatsapp_href(string $phone, string $name = ''): string
{
    $digits = lr_phone_digits($phone);
    if ($digits === '') {
        return '';
    }
    if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
        $digits = '90' . substr($digits, 1);
    } elseif (strlen($digits) === 10 && str_starts_with($digits, '5')) {
        $digits = '90' . $digits;
    }
    $msg = $name !== '' ? "Merhaba $name, Lingurise başvurunuz hakkında yazıyorum." : 'Merhaba, Lingurise başvurunuz hakkında yazıyorum.';
    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($msg);
}

function lr_parse_utm_from_url(string $url): array
{
    $out = ['utm_source' => '', 'utm_medium' => '', 'utm_campaign' => ''];
    if ($url === '') {
        return $out;
    }
    $parts = parse_url($url);
    if (!isset($parts['query'])) {
        return $out;
    }
    parse_str($parts['query'], $q);
    foreach (array_keys($out) as $k) {
        if (isset($q[$k]) && is_string($q[$k])) {
            $out[$k] = lr_clean_text($q[$k], 120);
        }
    }
    return $out;
}

function lr_csv_cell($value): string
{
    $s = (string)($value ?? '');
    $s = str_replace(["\r\n", "\r", "\n"], ' ', $s);
    // Excel formül enjeksiyonuna karşı koruma
    if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        $s = "'" . $s;
    }
    return $s;
}

function lr_json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function lr_is_https(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    return false;
}

function lr_client_ip(): string
{
    return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function lr_data_salt(array $config): string
{
    if (!empty($config['ip_salt']) && is_string($config['ip_salt'])) {
        return $config['ip_salt'];
    }
    $dir = $config['data_dir'];
    if (!is_dir($dir)) {
        @mkdir($dir, 0750, true);
    }
    $saltFile = $dir . DIRECTORY_SEPARATOR . '.salt';
    if (is_file($saltFile)) {
        $s = trim((string)@file_get_contents($saltFile));
        if (strlen($s) >= 32) {
            return $s;
        }
    }
    $salt = bin2hex(random_bytes(32));
    @file_put_contents($saltFile, $salt, LOCK_EX);
    @chmod($saltFile, 0600);
    return $salt;
}

function lr_ip_hash(array $config, ?string $ip = null): string
{
    return hash('sha256', lr_data_salt($config) . '|' . ($ip ?? lr_client_ip()));
}

function lr_now(): string
{
    return date('Y-m-d H:i:s');
}
