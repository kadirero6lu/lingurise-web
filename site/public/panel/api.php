<?php
// Lingurise Panel — JSON API (tüm işlemler oturum + CSRF korumalı, prepared statements)
define('LR_APP', true);
$config = require __DIR__ . '/inc/config.php';
require_once __DIR__ . '/inc/auth.php';
require_once __DIR__ . '/inc/mailer.php';

lr_security_headers();
lr_start_session($config);
$pdo = lr_db($config);
$user = lr_require_login_api($pdo);

// Günde en fazla bir kez KVKK saklama süresi kontrolü
try {
    lr_run_retention($pdo, $config, false, 'Sistem');
} catch (Throwable $ignore) {}

$action = (string)($_GET['action'] ?? '');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function lr_json_body(): array
{
    $raw = file_get_contents('php://input');
    if (is_string($raw) && $raw !== '') {
        $j = json_decode($raw, true);
        if (is_array($j)) {
            return $j;
        }
    }
    return $_POST;
}

if ($method === 'POST' && !lr_verify_csrf()) {
    lr_json_out(['ok' => false, 'error' => 'csrf', 'message' => 'Güvenlik doğrulaması başarısız. Sayfayı yenileyin.'], 403);
}

// ============================================================
// GET: meta (kullanıcı, okunmamış sayısı, filtre seçenekleri)
// ============================================================
if ($action === 'meta' && $method === 'GET') {
    $unread = (int)$pdo->query("SELECT COUNT(*) FROM entries WHERE tur = 'iletisim' AND okundu = 0 AND status != 'spam'")->fetchColumn();
    $programs = $pdo->query("SELECT DISTINCT program FROM entries WHERE program != '' ORDER BY program ASC")->fetchAll(PDO::FETCH_COLUMN);
    $countries = $pdo->query("SELECT DISTINCT ulke FROM entries WHERE ulke != '' ORDER BY ulke ASC")->fetchAll(PDO::FETCH_COLUMN);
    $advisors = $pdo->query('SELECT id, username, full_name, role FROM users ORDER BY full_name ASC')->fetchAll();

    lr_json_out([
        'ok'        => true,
        'user'      => $user,
        'unread'    => $unread,
        'statuses'  => lr_statuses(),
        'programs'  => $programs,
        'countries' => $countries,
        'advisors'  => $advisors,
        'csrf'      => lr_csrf_token(),
    ]);
}

// ============================================================
// GET: dashboard (KPI'lar, grafikler, huni, son 10 başvuru)
// ============================================================
if ($action === 'dashboard' && $method === 'GET') {
    $days = ((int)($_GET['days'] ?? 30)) === 90 ? 90 : 30;
    $todayStart = date('Y-m-d 00:00:00');
    $monthStart = date('Y-m-01 00:00:00');
    $rangeStart = date('Y-m-d 00:00:00', strtotime('-' . ($days - 1) . ' days'));

    $totalLeads = (int)$pdo->query("SELECT COUNT(*) FROM entries WHERE tur = 'iletisim' AND status != 'spam'")->fetchColumn();
    $thisMonthSt = $pdo->prepare("SELECT COUNT(*) FROM entries WHERE tur = 'iletisim' AND status != 'spam' AND created_at >= ?");
    $thisMonthSt->execute([$monthStart]);
    $thisMonth = (int)$thisMonthSt->fetchColumn();

    $todaySt = $pdo->prepare("SELECT COUNT(*) FROM entries WHERE tur = 'iletisim' AND status != 'spam' AND created_at >= ?");
    $todaySt->execute([$todayStart]);
    $todayCount = (int)$todaySt->fetchColumn();

    $unreadCount = (int)$pdo->query("SELECT COUNT(*) FROM entries WHERE tur = 'iletisim' AND okundu = 0 AND status != 'spam'")->fetchColumn();
    $registeredCount = (int)$pdo->query("SELECT COUNT(*) FROM entries WHERE tur = 'iletisim' AND status = 'kayit_oldu'")->fetchColumn();
    $newsletterCount = (int)$pdo->query("SELECT COUNT(*) FROM entries WHERE tur = 'bulten' AND status != 'spam'")->fetchColumn();
    $convRate = $totalLeads > 0 ? round(($registeredCount / $totalLeads) * 100, 1) : 0;

    // Günlük seri (standart SUBSTR ile SQLite & MySQL uyumlu)
    $dailySt = $pdo->prepare("SELECT SUBSTR(created_at, 1, 10) AS d, COUNT(*) AS c FROM entries WHERE tur = 'iletisim' AND status != 'spam' AND created_at >= ? GROUP BY d ORDER BY d ASC");
    $dailySt->execute([$rangeStart]);
    $dailyMap = [];
    foreach ($dailySt->fetchAll() as $row) {
        $dailyMap[$row['d']] = (int)$row['c'];
    }
    $dailyLabels = [];
    $dailyValues = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $day = date('Y-m-d', strtotime("-{$i} days"));
        $dailyLabels[] = date('d.m', strtotime($day));
        $dailyValues[] = $dailyMap[$day] ?? 0;
    }

    // Programa göre dağılım (ilk 8)
    $byProgram = $pdo->query("
        SELECT CASE WHEN program = '' THEN 'Belirtilmedi' ELSE program END AS label, COUNT(*) AS c
        FROM entries WHERE tur = 'iletisim' AND status != 'spam'
        GROUP BY label ORDER BY c DESC LIMIT 8
    ")->fetchAll();

    // Ülkeye göre dağılım (ilk 8)
    $byCountry = $pdo->query("
        SELECT CASE WHEN ulke = '' THEN 'Belirtilmedi' ELSE ulke END AS label, COUNT(*) AS c
        FROM entries WHERE tur = 'iletisim' AND status != 'spam'
        GROUP BY label ORDER BY c DESC LIMIT 8
    ")->fetchAll();

    // Bizi nereden duydu
    $byHeard = $pdo->query("
        SELECT CASE WHEN nereden = '' THEN 'Belirtilmedi' ELSE nereden END AS label, COUNT(*) AS c
        FROM entries WHERE tur = 'iletisim' AND status != 'spam'
        GROUP BY label ORDER BY c DESC LIMIT 6
    ")->fetchAll();

    // UTM kaynakları
    $byUtm = $pdo->query("
        SELECT CASE WHEN utm_source = '' THEN 'Doğrudan / Organik' ELSE utm_source END AS label, COUNT(*) AS c
        FROM entries WHERE tur = 'iletisim' AND status != 'spam'
        GROUP BY label ORDER BY c DESC LIMIT 6
    ")->fetchAll();

    // Durum hunisi
    $stRows = $pdo->query("SELECT status, COUNT(*) AS c FROM entries WHERE tur = 'iletisim' GROUP BY status")->fetchAll();
    $statusMap = [];
    foreach ($stRows as $r) {
        $statusMap[$r['status']] = (int)$r['c'];
    }
    $funnel = [
        ['key' => 'yeni', 'label' => 'Yeni', 'count' => $statusMap['yeni'] ?? 0],
        ['key' => 'iletisimde', 'label' => 'İletişimde', 'count' => $statusMap['iletisimde'] ?? 0],
        ['key' => 'teklif', 'label' => 'Teklif', 'count' => $statusMap['teklif'] ?? 0],
        ['key' => 'kayit_oldu', 'label' => 'Kayıt Oldu', 'count' => $statusMap['kayit_oldu'] ?? 0],
    ];

    // Son 10 başvuru
    $recent = $pdo->query("
        SELECT id, tur, ad, soyad, eposta, telefon, program, ulke, status, okundu, created_at
        FROM entries WHERE tur = 'iletisim' AND status != 'spam'
        ORDER BY created_at DESC LIMIT 10
    ")->fetchAll();

    lr_json_out([
        'ok'   => true,
        'days' => $days,
        'kpi'  => [
            'total'       => $totalLeads,
            'this_month'  => $thisMonth,
            'today'       => $todayCount,
            'unread'      => $unreadCount,
            'registered'  => $registeredCount,
            'conversion'  => $convRate,
            'newsletter'  => $newsletterCount,
        ],
        'daily'      => ['labels' => $dailyLabels, 'values' => $dailyValues],
        'by_program' => $byProgram,
        'by_country' => $byCountry,
        'by_heard'   => $byHeard,
        'by_utm'     => $byUtm,
        'funnel'     => $funnel,
        'status_map' => $statusMap,
        'recent'     => $recent,
    ]);
}

// ============================================================
// GET: entries (liste, filtre, sıralama, sayfalama)
// ============================================================
if ($action === 'entries' && $method === 'GET') {
    $where = [];
    $params = [];

    $tur = (string)($_GET['tur'] ?? '');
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
        $where[] = '(ad LIKE ? OR soyad LIKE ? OR eposta LIKE ? OR telefon LIKE ? OR program LIKE ? OR ulke LIKE ? OR mesaj LIKE ? OR etiketler LIKE ?)';
        for ($i = 0; $i < 8; $i++) {
            $params[] = $like;
        }
    }

    $sortMap = [
        'created_at' => 'created_at',
        'name'       => 'ad',
        'status'     => 'status',
        'program'    => 'program',
        'ulke'       => 'ulke',
    ];
    $sortCol = $sortMap[(string)($_GET['sort'] ?? 'created_at')] ?? 'created_at';
    $dir = strtolower((string)($_GET['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';

    $per = (int)($_GET['per'] ?? 25);
    if (!in_array($per, [25, 50, 100], true)) {
        $per = 25;
    }
    $page = max(1, (int)($_GET['page'] ?? 1));
    $offset = ($page - 1) * $per;

    $whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

    $cntSt = $pdo->prepare("SELECT COUNT(*) FROM entries{$whereSql}");
    $cntSt->execute($params);
    $total = (int)$cntSt->fetchColumn();

    $listSql = "
        SELECT id, tur, ad, soyad, eposta, telefon, yas, program, ulke, status, etiketler, atanan_kisi, okundu, utm_source, created_at
        FROM entries{$whereSql}
        ORDER BY {$sortCol} {$dir}, id DESC
        LIMIT {$per} OFFSET {$offset}
    ";
    $listSt = $pdo->prepare($listSql);
    $listSt->execute($params);
    $rows = $listSt->fetchAll();

    $unread = (int)$pdo->query("SELECT COUNT(*) FROM entries WHERE tur = 'iletisim' AND okundu = 0 AND status != 'spam'")->fetchColumn();

    lr_json_out([
        'ok'     => true,
        'rows'   => $rows,
        'total'  => $total,
        'page'   => $page,
        'per'    => $per,
        'pages'  => max(1, (int)ceil($total / $per)),
        'unread' => $unread,
    ]);
}

// ============================================================
// GET: entry (tekil detay + notlar + aktivite + önceki/sonraki)
// ============================================================
if ($action === 'entry' && $method === 'GET') {
    $id = (int)($_GET['id'] ?? 0);
    $st = $pdo->prepare('SELECT * FROM entries WHERE id = ? LIMIT 1');
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) {
        lr_json_out(['ok' => false, 'message' => 'Kayıt bulunamadı.'], 404);
    }

    // Açıldığında otomatik okundu yap
    if ((int)$row['okundu'] === 0 && !isset($_GET['no_read'])) {
        $pdo->prepare('UPDATE entries SET okundu = 1, updated_at = ? WHERE id = ?')->execute([lr_now(), $id]);
        $row['okundu'] = 1;
        lr_log_activity($pdo, $id, 'Görüntülendi (okundu)', $user['full_name']);
    }

    $notesSt = $pdo->prepare('SELECT * FROM notes WHERE entry_id = ? ORDER BY created_at DESC, id DESC');
    $notesSt->execute([$id]);
    $notes = $notesSt->fetchAll();

    $actSt = $pdo->prepare('SELECT * FROM activity WHERE entry_id = ? ORDER BY created_at DESC, id DESC LIMIT 100');
    $actSt->execute([$id]);
    $activities = $actSt->fetchAll();

    $prevSt = $pdo->prepare('SELECT id FROM entries WHERE id < ? ORDER BY id DESC LIMIT 1');
    $prevSt->execute([$id]);
    $nextSt = $pdo->prepare('SELECT id FROM entries WHERE id > ? ORDER BY id ASC LIMIT 1');
    $nextSt->execute([$id]);

    $unread = (int)$pdo->query("SELECT COUNT(*) FROM entries WHERE tur = 'iletisim' AND okundu = 0 AND status != 'spam'")->fetchColumn();

    lr_json_out([
        'ok'         => true,
        'entry'      => $row,
        'notes'      => $notes,
        'activities' => $activities,
        'prev_id'    => $nextSt->fetchColumn() ?: null, // Daha yeni
        'next_id'    => $prevSt->fetchColumn() ?: null, // Daha eski
        'unread'     => $unread,
        'tel_href'   => lr_phone_href((string)$row['telefon']),
        'wa_href'    => lr_whatsapp_href((string)$row['telefon'], lr_full_name($row)),
    ]);
}

// ============================================================
// POST: entry_update (durum, etiketler, atanan_kisi, okundu)
// ============================================================
if ($action === 'entry_update' && $method === 'POST') {
    $in = lr_json_body();
    $id = (int)($in['id'] ?? 0);
    $st = $pdo->prepare('SELECT * FROM entries WHERE id = ? LIMIT 1');
    $st->execute([$id]);
    $old = $st->fetch();
    if (!$old) {
        lr_json_out(['ok' => false, 'message' => 'Kayıt bulunamadı.'], 404);
    }

    $fields = [];
    $params = [];
    $logs = [];

    if (array_key_exists('status', $in)) {
        $newStatus = (string)$in['status'];
        if (!array_key_exists($newStatus, lr_statuses())) {
            lr_json_out(['ok' => false, 'message' => 'Geçersiz durum.'], 422);
        }
        if ($newStatus !== $old['status']) {
            $fields[] = 'status = ?';
            $params[] = $newStatus;
            $logs[] = 'Durum değişti: ' . lr_status_label($old['status']) . ' → ' . lr_status_label($newStatus);
        }
    }
    if (array_key_exists('etiketler', $in)) {
        $tags = lr_clean_text($in['etiketler'], 400);
        if ($tags !== $old['etiketler']) {
            $fields[] = 'etiketler = ?';
            $params[] = $tags;
            $logs[] = $tags === '' ? 'Etiketler temizlendi' : "Etiketler güncellendi: {$tags}";
        }
    }
    if (array_key_exists('atanan_kisi', $in)) {
        $assignee = lr_clean_text($in['atanan_kisi'], 120);
        if ($assignee !== $old['atanan_kisi']) {
            $fields[] = 'atanan_kisi = ?';
            $params[] = $assignee;
            $logs[] = $assignee === '' ? 'Atama kaldırıldı' : "Danışman atandı: {$assignee}";
        }
    }
    if (array_key_exists('okundu', $in)) {
        $readVal = ((int)$in['okundu']) ? 1 : 0;
        if ($readVal !== (int)$old['okundu']) {
            $fields[] = 'okundu = ?';
            $params[] = $readVal;
            $logs[] = $readVal ? 'Okundu işaretlendi' : 'Okunmadı işaretlendi';
        }
    }

    if ($fields) {
        $fields[] = 'updated_at = ?';
        $params[] = lr_now();
        $params[] = $id;
        $pdo->prepare('UPDATE entries SET ' . implode(', ', $fields) . ' WHERE id = ?')->execute($params);
        foreach ($logs as $msg) {
            lr_log_activity($pdo, $id, $msg, $user['full_name']);
        }
    }

    $unread = (int)$pdo->query("SELECT COUNT(*) FROM entries WHERE tur = 'iletisim' AND okundu = 0 AND status != 'spam'")->fetchColumn();
    lr_json_out(['ok' => true, 'unread' => $unread]);
}

// ============================================================
// POST: note_add
// ============================================================
if ($action === 'note_add' && $method === 'POST') {
    $in = lr_json_body();
    $id = (int)($in['entry_id'] ?? 0);
    $text = lr_clean_text($in['metin'] ?? '', 2000);
    if ($id <= 0 || $text === '') {
        lr_json_out(['ok' => false, 'message' => 'Not metni boş olamaz.'], 422);
    }
    $exists = $pdo->prepare('SELECT id FROM entries WHERE id = ? LIMIT 1');
    $exists->execute([$id]);
    if (!$exists->fetchColumn()) {
        lr_json_out(['ok' => false, 'message' => 'Kayıt bulunamadı.'], 404);
    }
    $now = lr_now();
    $pdo->prepare('INSERT INTO notes (entry_id, yazan, metin, created_at) VALUES (?, ?, ?, ?)')->execute([$id, $user['full_name'], $text, $now]);
    $pdo->prepare('UPDATE entries SET updated_at = ? WHERE id = ?')->execute([$now, $id]);
    lr_log_activity($pdo, $id, 'Not eklendi', $user['full_name']);
    lr_json_out(['ok' => true]);
}

// ============================================================
// POST: bulk (toplu işlemler)
// ============================================================
if ($action === 'bulk' && $method === 'POST') {
    $in = lr_json_body();
    $op = (string)($in['op'] ?? '');
    $ids = array_values(array_unique(array_filter(array_map('intval', (array)($in['ids'] ?? [])), fn($x) => $x > 0)));
    if (!$ids) {
        lr_json_out(['ok' => false, 'message' => 'En az bir kayıt seçin.'], 422);
    }
    $ph = implode(',', array_fill(0, count($ids), '?'));
    $now = lr_now();

    if ($op === 'delete') {
        $pdo->prepare("DELETE FROM entries WHERE id IN ({$ph})")->execute($ids);
        lr_log_activity($pdo, null, 'Toplu silme: ' . count($ids) . ' başvuru kalıcı olarak silindi (ID: ' . implode(',', array_slice($ids, 0, 20)) . ')', $user['full_name']);
    } elseif ($op === 'read') {
        $pdo->prepare("UPDATE entries SET okundu = 1, updated_at = ? WHERE id IN ({$ph})")->execute(array_merge([$now], $ids));
        foreach ($ids as $eid) {
            lr_log_activity($pdo, $eid, 'Toplu işlem: okundu işaretlendi', $user['full_name']);
        }
    } elseif ($op === 'unread') {
        $pdo->prepare("UPDATE entries SET okundu = 0, updated_at = ? WHERE id IN ({$ph})")->execute(array_merge([$now], $ids));
        foreach ($ids as $eid) {
            lr_log_activity($pdo, $eid, 'Toplu işlem: okunmadı işaretlendi', $user['full_name']);
        }
    } elseif ($op === 'spam') {
        $pdo->prepare("UPDATE entries SET status = 'spam', okundu = 1, updated_at = ? WHERE id IN ({$ph})")->execute(array_merge([$now], $ids));
        foreach ($ids as $eid) {
            lr_log_activity($pdo, $eid, "Toplu işlem: Spam'e taşındı", $user['full_name']);
        }
    } elseif ($op === 'status') {
        $newStatus = (string)($in['status'] ?? '');
        if (!array_key_exists($newStatus, lr_statuses())) {
            lr_json_out(['ok' => false, 'message' => 'Geçersiz durum.'], 422);
        }
        $pdo->prepare("UPDATE entries SET status = ?, updated_at = ? WHERE id IN ({$ph})")->execute(array_merge([$newStatus, $now], $ids));
        $label = lr_status_label($newStatus);
        foreach ($ids as $eid) {
            lr_log_activity($pdo, $eid, "Toplu durum değişimi: {$label}", $user['full_name']);
        }
    } else {
        lr_json_out(['ok' => false, 'message' => 'Geçersiz toplu işlem.'], 422);
    }

    $unread = (int)$pdo->query("SELECT COUNT(*) FROM entries WHERE tur = 'iletisim' AND okundu = 0 AND status != 'spam'")->fetchColumn();
    lr_json_out(['ok' => true, 'affected' => count($ids), 'unread' => $unread]);
}

// ============================================================
// GET: settings (ayarlar, kullanıcılar, son güvenlik/KVKK kayıtları)
// ============================================================
if ($action === 'settings' && $method === 'GET') {
    $isAdmin = $user['role'] === 'admin';
    $data = [
        'ok'               => true,
        'is_admin'         => $isAdmin,
        'notify_email'     => lr_setting_get($pdo, 'notify_email', $config['default_notify_email']),
        'retention_months' => (int)lr_setting_get($pdo, 'retention_months', (string)$config['default_retention_months']),
        'db_driver'        => $config['db_driver'] ?? 'sqlite',
        'db_size_kb'       => (is_file($config['db_path']) ? round(filesize($config['db_path']) / 1024, 1) : 0),
        'csrf'             => lr_csrf_token(),
    ];
    if ($isAdmin) {
        $smtp = lr_smtp_settings($pdo, $config);
        $data['mail'] = [
            'recipients'  => implode("\n", lr_notify_recipients($pdo, $config)),
            'host'        => $smtp['host'],
            'port'        => $smtp['port'],
            'secure'      => $smtp['secure'],
            'user'        => $smtp['user'],
            'from_name'   => $smtp['from_name'],
            'pass_set'    => $smtp['pass'] !== '',
            'last_ok'     => lr_setting_get($pdo, 'mail_last_ok', ''),
            'last_error'  => lr_setting_get($pdo, 'mail_last_error', ''),
        ];
        $data['users'] = $pdo->query('SELECT id, username, full_name, email, role, created_at, last_login_at FROM users ORDER BY id ASC')->fetchAll();
        $data['audit'] = $pdo->query('SELECT id, entry_id, eylem, kim, created_at FROM activity WHERE entry_id IS NULL ORDER BY created_at DESC, id DESC LIMIT 30')->fetchAll();
    }
    lr_json_out($data);
}

// ============================================================
// POST: settings_save (yalnızca admin)
// ============================================================
if ($action === 'settings_save' && $method === 'POST') {
    if ($user['role'] !== 'admin') {
        lr_json_out(['ok' => false, 'message' => 'Yetkiniz yok.'], 403);
    }
    $in = lr_json_body();
    $retention = max(0, min(120, (int)($in['retention_months'] ?? 24)));
    lr_setting_set($pdo, 'retention_months', (string)$retention);
    lr_log_activity($pdo, null, "Ayarlar güncellendi (otomatik silme: {$retention} ay)", $user['full_name']);
    lr_json_out(['ok' => true]);
}

// ============================================================
// POST: mail_settings_save (bildirim alıcıları + SMTP, yalnızca admin)
// ============================================================
if ($action === 'mail_settings_save' && $method === 'POST') {
    if ($user['role'] !== 'admin') {
        lr_json_out(['ok' => false, 'message' => 'Yetkiniz yok.'], 403);
    }
    $in = lr_json_body();
    $recipients = lr_parse_emails((string)($in['recipients'] ?? ''));
    if (!$recipients) {
        lr_json_out(['ok' => false, 'message' => 'En az bir geçerli bildirim e-posta adresi girin.'], 422);
    }
    $host = strtolower(lr_clean_text($in['host'] ?? '', 120));
    if ($host !== '' && !preg_match('/^[a-z0-9.-]+$/', $host)) {
        lr_json_out(['ok' => false, 'message' => 'SMTP sunucusu geçersiz.'], 422);
    }
    $port = (int)($in['port'] ?? 587);
    if ($port < 1 || $port > 65535) {
        $port = 587;
    }
    $secure = ($in['secure'] ?? 'tls') === 'ssl' ? 'ssl' : 'tls';
    $smtpUser = lr_clean_text($in['user'] ?? '', 160);
    if ($smtpUser !== '' && !filter_var($smtpUser, FILTER_VALIDATE_EMAIL)) {
        lr_json_out(['ok' => false, 'message' => 'SMTP kullanıcısı bir e-posta adresi olmalı.'], 422);
    }
    $fromName = lr_clean_text($in['from_name'] ?? 'Lingurise Web', 80) ?: 'Lingurise Web';

    lr_setting_set($pdo, 'notify_emails', implode("\n", $recipients));
    lr_setting_set($pdo, 'notify_email', $recipients[0]);
    lr_setting_set($pdo, 'smtp_host', $host);
    lr_setting_set($pdo, 'smtp_port', (string)$port);
    lr_setting_set($pdo, 'smtp_secure', $secure);
    lr_setting_set($pdo, 'smtp_user', $smtpUser);
    lr_setting_set($pdo, 'smtp_from_name', $fromName);
    // Şifre yalnızca yeni bir değer yazıldıysa değişir; boş bırakılırsa eskisi kalır.
    $pass = preg_replace('/\s+/', '', (string)($in['pass'] ?? ''));
    if (!empty($in['pass_clear'])) {
        lr_setting_set($pdo, 'smtp_pass_enc', '');
    } elseif ($pass !== '') {
        lr_setting_set($pdo, 'smtp_pass_enc', lr_secret_encrypt($config, $pass));
    }
    lr_log_activity($pdo, null, 'E-posta bildirim ayarları güncellendi (' . count($recipients) . ' alıcı' . ($host !== '' ? ", SMTP: {$host}" : '') . ')', $user['full_name']);
    lr_json_out(['ok' => true]);
}

// ============================================================
// POST: mail_test (tüm alıcılara deneme e-postası, yalnızca admin)
// ============================================================
if ($action === 'mail_test' && $method === 'POST') {
    if ($user['role'] !== 'admin') {
        lr_json_out(['ok' => false, 'message' => 'Yetkiniz yok.'], 403);
    }
    [$text, $html] = lr_entry_mail([
        'Ad soyad' => 'Deneme Öğrenci',
        'E-posta'  => 'deneme@example.com',
        'Telefon'  => '+90 5xx xxx xx xx',
        'Program'  => 'Genel Dil Kursları',
        'Mesaj'    => 'Bu bir deneme e-postasıdır. Panelden gönderildi; gerçek bir başvuru değildir.',
        'Tarih'    => date('d.m.Y H:i'),
    ], 'Deneme bildirimi', 'https://lingurise.com/panel/#settings');
    $res = lr_send_notification($pdo, $config, 'Lingurise panel: deneme bildirimi', $text, $html);
    lr_log_activity($pdo, null, 'Deneme e-postası gönderildi (' . ($res['ok'] ? $res['via'] : 'başarısız') . ')', $user['full_name']);
    $msg = $res['ok']
        ? ($res['via'] === 'smtp' ? 'Deneme e-postası SMTP ile gönderildi.' : 'SMTP kullanılamadı, sunucu üzerinden gönderildi. ' . $res['error'])
        : 'Gönderilemedi: ' . $res['error'];
    lr_json_out(['ok' => $res['ok'], 'via' => $res['via'], 'message' => $msg], $res['ok'] ? 200 : 502);
}

// ============================================================
// POST: retention_run (manuel KVKK temizlik, yalnızca admin)
// ============================================================
if ($action === 'retention_run' && $method === 'POST') {
    if ($user['role'] !== 'admin') {
        lr_json_out(['ok' => false, 'message' => 'Yetkiniz yok.'], 403);
    }
    $deleted = lr_run_retention($pdo, $config, true, $user['full_name']);
    lr_json_out(['ok' => true, 'deleted' => $deleted]);
}

// ============================================================
// POST: password_change (herkes kendi şifresini değiştirebilir)
// ============================================================
if ($action === 'password_change' && $method === 'POST') {
    $in = lr_json_body();
    $current = (string)($in['current_password'] ?? '');
    $newPass = (string)($in['new_password'] ?? '');
    if (strlen($newPass) < 8) {
        lr_json_out(['ok' => false, 'message' => 'Yeni şifre en az 8 karakter olmalı.'], 422);
    }
    $st = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
    $st->execute([$user['id']]);
    $hash = (string)$st->fetchColumn();
    if (!password_verify($current, $hash)) {
        lr_json_out(['ok' => false, 'message' => 'Mevcut şifreniz hatalı.'], 422);
    }
    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($newPass, PASSWORD_DEFAULT), $user['id']]);
    lr_log_activity($pdo, null, 'Kendi şifresini değiştirdi', $user['full_name']);
    lr_json_out(['ok' => true]);
}

// ============================================================
// POST: user_create / user_delete / user_reset_password (admin)
// ============================================================
if ($action === 'user_create' && $method === 'POST') {
    if ($user['role'] !== 'admin') {
        lr_json_out(['ok' => false, 'message' => 'Yetkiniz yok.'], 403);
    }
    $in = lr_json_body();
    $username = lr_lower(lr_clean_text($in['username'] ?? '', 60));
    $fullName = lr_clean_text($in['full_name'] ?? '', 120);
    $email = lr_clean_text($in['email'] ?? '', 160);
    $role = ($in['role'] ?? 'danisman') === 'admin' ? 'admin' : 'danisman';
    $password = (string)($in['password'] ?? '');

    if (!preg_match('/^[a-z0-9._-]{3,40}$/', $username)) {
        lr_json_out(['ok' => false, 'message' => 'Kullanıcı adı 3–40 karakter, harf/rakam/nokta/tire olmalı.'], 422);
    }
    if ($fullName === '' || strlen($password) < 8) {
        lr_json_out(['ok' => false, 'message' => 'Ad soyad ve en az 8 karakterli şifre zorunludur.'], 422);
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        lr_json_out(['ok' => false, 'message' => 'E-posta formatı geçersiz.'], 422);
    }
    try {
        $pdo->prepare('INSERT INTO users (username, full_name, email, password_hash, role, created_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$username, $fullName, $email, password_hash($password, PASSWORD_DEFAULT), $role, lr_now()]);
        lr_log_activity($pdo, null, "Yeni kullanıcı eklendi: {$username} ({$role})", $user['full_name']);
        lr_json_out(['ok' => true]);
    } catch (PDOException $ex) {
        lr_json_out(['ok' => false, 'message' => 'Bu kullanıcı adı zaten kayıtlı.'], 422);
    }
}

if ($action === 'user_reset_password' && $method === 'POST') {
    if ($user['role'] !== 'admin') {
        lr_json_out(['ok' => false, 'message' => 'Yetkiniz yok.'], 403);
    }
    $in = lr_json_body();
    $uid = (int)($in['id'] ?? 0);
    $newPass = (string)($in['new_password'] ?? '');
    if ($uid <= 0 || strlen($newPass) < 8) {
        lr_json_out(['ok' => false, 'message' => 'Şifre en az 8 karakter olmalı.'], 422);
    }
    $st = $pdo->prepare('SELECT username FROM users WHERE id = ? LIMIT 1');
    $st->execute([$uid]);
    $target = $st->fetchColumn();
    if (!$target) {
        lr_json_out(['ok' => false, 'message' => 'Kullanıcı bulunamadı.'], 404);
    }
    $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($newPass, PASSWORD_DEFAULT), $uid]);
    lr_log_activity($pdo, null, "Kullanıcı şifresi sıfırlandı: {$target}", $user['full_name']);
    lr_json_out(['ok' => true]);
}

if ($action === 'user_delete' && $method === 'POST') {
    if ($user['role'] !== 'admin') {
        lr_json_out(['ok' => false, 'message' => 'Yetkiniz yok.'], 403);
    }
    $in = lr_json_body();
    $uid = (int)($in['id'] ?? 0);
    if ($uid === (int)$user['id']) {
        lr_json_out(['ok' => false, 'message' => 'Kendi hesabınızı silemezsiniz.'], 422);
    }
    $st = $pdo->prepare('SELECT username, role FROM users WHERE id = ? LIMIT 1');
    $st->execute([$uid]);
    $target = $st->fetch();
    if (!$target) {
        lr_json_out(['ok' => false, 'message' => 'Kullanıcı bulunamadı.'], 404);
    }
    if ($target['role'] === 'admin') {
        $adminCount = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        if ($adminCount <= 1) {
            lr_json_out(['ok' => false, 'message' => 'Son yönetici hesabı silinemez.'], 422);
        }
    }
    $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
    lr_log_activity($pdo, null, "Kullanıcı silindi: {$target['username']}", $user['full_name']);
    lr_json_out(['ok' => true]);
}

lr_json_out(['ok' => false, 'message' => 'Bilinmeyen işlem.'], 404);
