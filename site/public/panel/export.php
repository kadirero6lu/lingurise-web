<?php
// Lingurise Panel — CSV / Excel dışa aktarma ve SQLite yedek indirme (yetkili & audit log'lu)
define('LR_APP', true);
$config = require __DIR__ . '/inc/config.php';
require_once __DIR__ . '/inc/auth.php';

lr_security_headers();
lr_start_session($config);
$pdo = lr_db($config);
$user = lr_require_login_page($pdo);

$type = (string)($_GET['type'] ?? 'entries');

// SQLite yedeği yalnızca yönetici indirebilir
if ($type === 'backup') {
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        echo 'Bu işlem için yönetici yetkisi gereklidir.';
        exit;
    }
    if (($config['db_driver'] ?? 'sqlite') !== 'sqlite') {
        http_response_code(400);
        echo 'Yedek indirme yalnızca SQLite modunda kullanılabilir.';
        exit;
    }
    if (!lr_verify_csrf((string)($_GET['csrf'] ?? ''))) {
        http_response_code(403);
        echo 'Geçersiz güvenlik anahtarı.';
        exit;
    }
    $dbPath = $config['db_path'];
    if (!is_file($dbPath)) {
        http_response_code(404);
        echo 'Veritabanı dosyası bulunamadı.';
        exit;
    }
    // Tutarlı kopya için WAL checkpoint yap
    try {
        $pdo->exec('PRAGMA wal_checkpoint(TRUNCATE)');
    } catch (Throwable $ignore) {}

    lr_log_activity($pdo, null, 'SQLite veritabanı yedeği indirildi', $user['full_name']);

    $fname = 'lingurise-forms-backup-' . date('Ymd-His') . '.sqlite';
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $fname . '"');
    header('Content-Length: ' . filesize($dbPath));
    readfile($dbPath);
    exit;
}

// CSV dışa aktarma (UTF-8 BOM + noktalı virgül, Türkçe Excel ile tam uyumlu)
$where = [];
$params = [];

$idsRaw = trim((string)($_GET['ids'] ?? ''));
if ($idsRaw !== '') {
    $ids = array_values(array_filter(array_map('intval', explode(',', $idsRaw)), fn($x) => $x > 0));
    if ($ids) {
        $ph = implode(',', array_fill(0, count($ids), '?'));
        $where[] = "id IN ($ph)";
        foreach ($ids as $id) {
            $params[] = $id;
        }
    }
} else {
    $tur = (string)($_GET['tur'] ?? ($type === 'newsletter' ? 'bulten' : ''));
    if ($tur === 'iletisim' || $tur === 'bulten') {
        $where[] = 'tur = ?';
        $params[] = $tur;
    }
    $status = (string)($_GET['status'] ?? '');
    if ($status !== '' && array_key_exists($status, lr_statuses())) {
        $where[] = 'status = ?';
        $params[] = $status;
    }
    $program = trim((string)($_GET['program'] ?? ''));
    if ($program !== '') {
        $where[] = 'program = ?';
        $params[] = $program;
    }
    $ulke = trim((string)($_GET['ulke'] ?? ''));
    if ($ulke !== '') {
        $where[] = 'ulke = ?';
        $params[] = $ulke;
    }
    $from = trim((string)($_GET['from'] ?? ''));
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
        $where[] = 'created_at >= ?';
        $params[] = $from . ' 00:00:00';
    }
    $to = trim((string)($_GET['to'] ?? ''));
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
        $where[] = 'created_at <= ?';
        $params[] = $to . ' 23:59:59';
    }
    $q = trim((string)($_GET['q'] ?? ''));
    if ($q !== '') {
        $like = '%' . $q . '%';
        $where[] = '(ad LIKE ? OR soyad LIKE ? OR eposta LIKE ? OR telefon LIKE ? OR program LIKE ? OR ulke LIKE ? OR mesaj LIKE ?)';
        for ($i = 0; $i < 7; $i++) {
            $params[] = $like;
        }
    }
}

$sql = 'SELECT * FROM entries' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY created_at DESC';
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$scopeLabel = $type === 'newsletter' ? 'Bülten aboneleri' : 'Başvurular';
lr_log_activity($pdo, null, "{$scopeLabel} CSV dışa aktarıldı (" . count($rows) . ' kayıt)', $user['full_name']);

$fname = ($type === 'newsletter' ? 'bulten-export-' : 'basvurular-export-') . date('Ymd-His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $fname . '"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF"); // Excel UTF-8 BOM

if ($type === 'newsletter') {
    fputcsv($out, ['ID', 'Ad', 'Soyad', 'E-posta', 'Ülke', 'UTM Kaynak', 'Sayfa', 'Tarih'], ';');
    foreach ($rows as $r) {
        fputcsv($out, array_map('lr_csv_cell', [
            $r['id'], $r['ad'], $r['soyad'], $r['eposta'], $r['ulke'],
            $r['utm_source'], $r['sayfa'], $r['created_at'],
        ]), ';');
    }
} else {
    fputcsv($out, [
        'ID', 'Tür', 'Durum', 'Ad', 'Soyad', 'E-posta', 'Telefon', 'Yaş',
        'Program', 'Ülke', 'Başlangıç', 'Süre', 'Nereden Duydu', 'Mesaj',
        'Etiketler', 'Atanan', 'Okundu', 'Sayfa', 'UTM Kaynak', 'UTM Medium', 'UTM Kampanya',
        'Oluşturulma', 'Güncellenme',
    ], ';');
    foreach ($rows as $r) {
        fputcsv($out, array_map('lr_csv_cell', [
            $r['id'],
            $r['tur'] === 'bulten' ? 'Bülten' : 'İletişim',
            lr_status_label($r['status']),
            $r['ad'], $r['soyad'], $r['eposta'], $r['telefon'], $r['yas'],
            $r['program'], $r['ulke'], $r['baslangic'], $r['sure'], $r['nereden'], $r['mesaj'],
            $r['etiketler'], $r['atanan_kisi'], ((int)$r['okundu'] === 1 ? 'Evet' : 'Hayır'),
            $r['sayfa'], $r['utm_source'], $r['utm_medium'], $r['utm_campaign'],
            $r['created_at'], $r['updated_at'],
        ]), ';');
    }
}
fclose($out);
exit;
