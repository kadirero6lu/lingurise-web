<?php
// Lingurise iletişim & bülten formu uç noktası.
// Her geçerli gönderimi önce PDO + SQLite veritabanına (web kökü dışında) kaydeder,
// ardından e-posta bildirimi gönderir. E-posta gönderilemese bile kayıt kaybolmaz.

define('LR_APP', true);

header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'error' => 'method'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Bot tuzağı: gizli alan doluysa sessizce başarılı dön.
if (!empty($_POST['website'])) {
    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
    exit;
}

$config = require __DIR__ . '/panel/inc/config.php';
require_once __DIR__ . '/panel/inc/helpers.php';
require_once __DIR__ . '/panel/inc/db.php';
require_once __DIR__ . '/panel/inc/mailer.php';

// Hız sınırı: aynı IP hash'i için 60 saniyede bir gönderim.
$ipHash = lr_ip_hash($config);
$rateSec = (int)($config['rate_limit_seconds'] ?? 60);
$rateDir = sys_get_temp_dir();
$ipKey = $rateDir . '/lr_form_' . substr($ipHash, 0, 24);
if (is_file($ipKey) && time() - (int)filemtime($ipKey) < $rateSec) {
    http_response_code(429);
    echo json_encode(['ok' => false, 'error' => 'rate'], JSON_UNESCAPED_UNICODE);
    exit;
}

$tur = lr_clean_text($_POST['tur'] ?? 'iletisim', 20) === 'bulten' ? 'bulten' : 'iletisim';
[$ad, $soyad] = lr_split_name(
    lr_clean_text($_POST['ad'] ?? '', 120),
    lr_clean_text($_POST['soyad'] ?? '', 120)
);
$fullName  = trim($ad . ' ' . $soyad);
$tel       = lr_clean_text($_POST['telefon'] ?? '', 50);
// Telefon: yalnızca rakam ve + - ( ) boşluk; 10–15 rakam
$tel       = trim(preg_replace('/[^0-9+()\s-]/', '', $tel));
$telDigits = strlen(preg_replace('/\D/', '', $tel));
$telOk     = $tel === '' || ($telDigits >= 10 && $telDigits <= 15);
$mail      = lr_clean_text($_POST['eposta'] ?? '', 160);
$program   = lr_clean_text($_POST['program'] ?? '', 160);
$yas       = lr_clean_text($_POST['yas'] ?? '', 20);
$ulke      = lr_clean_text($_POST['ulke'] ?? '', 120);
$baslangic = lr_clean_text($_POST['baslangic'] ?? '', 50);
$sure      = lr_clean_text($_POST['sure'] ?? '', 60);
$nereden   = lr_clean_text($_POST['nereden'] ?? '', 120);
$mesaj     = lr_clean_text($_POST['mesaj'] ?? '', 4000);
$kvkk      = !empty($_POST['kvkk']);

if ($fullName === '' || ($tur === 'iletisim' && $tel === '') || !$telOk || !filter_var($mail, FILTER_VALIDATE_EMAIL) || !$kvkk) {
    http_response_code(422);
    echo json_encode(['ok' => false, 'error' => 'validation'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Referer ve UTM parametreleri
$sayfa = lr_clean_text($_POST['sayfa'] ?? ($_SERVER['HTTP_REFERER'] ?? ''), 500);
$refUtm = lr_parse_utm_from_url((string)($_SERVER['HTTP_REFERER'] ?? ''));
$utmSource   = lr_clean_text($_POST['utm_source'] ?? $refUtm['utm_source'], 120);
$utmMedium   = lr_clean_text($_POST['utm_medium'] ?? $refUtm['utm_medium'], 120);
$utmCampaign = lr_clean_text($_POST['utm_campaign'] ?? $refUtm['utm_campaign'], 160);
$userAgent   = lr_clean_text($_SERVER['HTTP_USER_AGENT'] ?? '', 300);
$now = lr_now();

$saved = false;
$entryId = null;

// 1) Önce veritabanına kaydet (e-posta gönderilemese bile kayıt güvende olur)
try {
    $pdo = lr_db($config);
    $st = $pdo->prepare('
        INSERT INTO entries (
            tur, ad, soyad, eposta, telefon, yas, program, ulke, baslangic, sure, nereden, mesaj,
            sayfa, utm_source, utm_medium, utm_campaign, ip_hash, user_agent,
            status, etiketler, atanan_kisi, okundu, created_at, updated_at
        ) VALUES (
            :tur, :ad, :soyad, :eposta, :telefon, :yas, :program, :ulke, :baslangic, :sure, :nereden, :mesaj,
            :sayfa, :utm_source, :utm_medium, :utm_campaign, :ip_hash, :user_agent,
            :status, :etiketler, :atanan_kisi, :okundu, :created_at, :updated_at
        )
    ');
    $st->execute([
        ':tur'          => $tur,
        ':ad'           => $ad,
        ':soyad'        => $soyad,
        ':eposta'       => $mail,
        ':telefon'      => $tel,
        ':yas'          => $yas,
        ':program'      => $program,
        ':ulke'         => $ulke,
        ':baslangic'    => $baslangic,
        ':sure'         => $sure,
        ':nereden'      => $nereden,
        ':mesaj'        => $mesaj,
        ':sayfa'        => $sayfa,
        ':utm_source'   => $utmSource,
        ':utm_medium'   => $utmMedium,
        ':utm_campaign' => $utmCampaign,
        ':ip_hash'      => $ipHash,
        ':user_agent'   => $userAgent,
        ':status'       => 'yeni',
        ':etiketler'    => '',
        ':atanan_kisi'  => '',
        ':okundu'       => 0,
        ':created_at'   => $now,
        ':updated_at'   => $now,
    ]);
    $entryId = (int)$pdo->lastInsertId();
    $saved = true;

    lr_log_activity($pdo, $entryId, $tur === 'bulten' ? 'Bülten aboneliği alındı' : 'Form gönderildi', 'Web Form');
} catch (Throwable $ex) {
    error_log('[Lingurise form.php] DB error: ' . $ex->getMessage());
}

// 2) E-posta bildirimi: paneldeki tüm alıcılara, form bilgileriyle (başarısız olsa bile kayıt güvende)
$mailOk = false;
if ($saved) {
    try {
        $title = ($tur === 'bulten' ? 'Yeni bülten aboneliği: ' : 'Yeni başvuru: ') . $fullName;
        [$text, $html] = lr_entry_mail([
            'Ad soyad'           => $fullName,
            'E-posta'            => $mail,
            'Telefon'            => $tel,
            'Program'            => $program,
            'Öğrenci yaşı'       => $yas,
            'Ülke'               => $ulke,
            'Başlangıç'          => $baslangic,
            'Süre'               => $sure,
            'Bizi nereden duydu' => $nereden,
            'Mesaj'              => $mesaj,
            'Gönderildiği sayfa' => $sayfa,
            'Kampanya (UTM)'     => trim("$utmSource / $utmMedium / $utmCampaign", ' /'),
            'Tarih'              => date('d.m.Y H:i'),
            'Kayıt no'           => $entryId ? '#' . $entryId : '',
        ], $title, 'https://lingurise.com/panel/' . ($entryId ? '#kayit-' . $entryId : ''));
        $res = lr_send_notification($pdo, $config, $title, $text, $html, $mail);
        $mailOk = $res['ok'];
    } catch (Throwable $ex) {
        error_log('[Lingurise form.php] mail error: ' . $ex->getMessage());
    }
}

if ($saved || $mailOk) {
    @touch($ipKey);
    echo json_encode([
        'ok'     => true,
        'saved'  => $saved,
        'mailed' => $mailOk,
        'id'     => $entryId,
    ], JSON_UNESCAPED_UNICODE);
} else {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'save'], JSON_UNESCAPED_UNICODE);
}
