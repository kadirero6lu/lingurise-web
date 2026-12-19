<?php
// Lingurise — e-posta bildirimleri.
// Panelde SMTP ayarlıysa (ör. Google Workspace: smtp.gmail.com, 587, TLS, info@lingurise.com + uygulama şifresi)
// SMTP ile gönderir; ayarlı değilse ya da SMTP başarısız olursa sunucunun mail() fonksiyonuna düşer.
// SMTP şifresi veritabanında şifreli tutulur (sodium, yoksa AES-256-GCM); anahtar web kökü dışındaki veri klasöründedir.

if (!defined('LR_APP')) {
    http_response_code(403);
    exit;
}

/** Veri klasöründeki şifreleme anahtarı (yoksa üretilir). */
function lr_mail_key(array $config): string
{
    $file = rtrim((string)$config['data_dir'], '/\\') . DIRECTORY_SEPARATOR . '.mailkey';
    if (!is_file($file)) {
        @file_put_contents($file, bin2hex(random_bytes(32)), LOCK_EX);
        @chmod($file, 0600);
    }
    return hash('sha256', (string)@file_get_contents($file), true);
}

function lr_secret_encrypt(array $config, string $plain): string
{
    $key = lr_mail_key($config);
    if (function_exists('sodium_crypto_secretbox')) {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return 's1:' . base64_encode($nonce . sodium_crypto_secretbox($plain, $nonce, $key));
    }
    if (function_exists('openssl_encrypt')) {
        $iv = random_bytes(12);
        $tag = '';
        $ct = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return 'o1:' . base64_encode($iv . $tag . $ct);
    }
    throw new RuntimeException('Sunucuda şifreleme eklentisi (sodium/openssl) yok.');
}

function lr_secret_decrypt(array $config, string $stored): string
{
    $key = lr_mail_key($config);
    $raw = base64_decode(substr($stored, 3), true);
    if ($raw === false) {
        return '';
    }
    if (str_starts_with($stored, 's1:') && function_exists('sodium_crypto_secretbox_open') && strlen($raw) > SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
        $plain = sodium_crypto_secretbox_open(substr($raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $key);
        return $plain === false ? '' : $plain;
    }
    if (str_starts_with($stored, 'o1:') && function_exists('openssl_decrypt') && strlen($raw) > 28) {
        $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        return $plain === false ? '' : $plain;
    }
    return '';
}

/** Bildirim alıcıları: satır, virgül veya noktalı virgülle ayrılmış geçerli adresler (en çok 10). */
function lr_parse_emails(string $list): array
{
    $out = [];
    foreach (preg_split('/[\s,;]+/', $list) as $m) {
        $m = strtolower(trim($m));
        if ($m !== '' && filter_var($m, FILTER_VALIDATE_EMAIL) && !in_array($m, $out, true)) {
            $out[] = $m;
        }
    }
    return array_slice($out, 0, 10);
}

function lr_notify_recipients(PDO $pdo, array $config): array
{
    $list = lr_setting_get($pdo, 'notify_emails', '');
    if ($list === '') {
        $list = lr_setting_get($pdo, 'notify_email', (string)$config['default_notify_email']);
    }
    return lr_parse_emails($list);
}

function lr_smtp_settings(PDO $pdo, array $config): array
{
    $enc = lr_setting_get($pdo, 'smtp_pass_enc', '');
    return [
        'host'      => lr_setting_get($pdo, 'smtp_host', ''),
        'port'      => (int)lr_setting_get($pdo, 'smtp_port', '587'),
        'secure'    => lr_setting_get($pdo, 'smtp_secure', 'tls'),
        'user'      => lr_setting_get($pdo, 'smtp_user', ''),
        'pass'      => $enc !== '' ? lr_secret_decrypt($config, $enc) : '',
        'from_name' => lr_setting_get($pdo, 'smtp_from_name', (string)($config['from_name'] ?? 'Lingurise Web')),
    ];
}

function lr_mime_header(string $s): string
{
    return preg_match('/[^\x20-\x7e]/', $s) ? '=?UTF-8?B?' . base64_encode($s) . '?=' : $s;
}

/** Çok parçalı (düz metin + HTML) ileti gövdesi ve başlıkları. */
function lr_build_message(string $fromEmail, string $fromName, array $to, string $replyTo, string $subject, string $text, string $html): array
{
    $boundary = 'lr_' . bin2hex(random_bytes(8));
    $domain = substr(strrchr($fromEmail, '@') ?: '@lingurise.com', 1);
    $headers = [
        'Date: ' . date('r'),
        'From: ' . lr_mime_header($fromName) . " <{$fromEmail}>",
        'To: ' . implode(', ', $to),
        'Subject: ' . lr_mime_header($subject),
        'Message-ID: <' . bin2hex(random_bytes(12)) . "@{$domain}>",
        'MIME-Version: 1.0',
        "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
    ];
    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $headers[] = "Reply-To: {$replyTo}";
    }
    $body = "--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($text))
        . "--{$boundary}\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($html))
        . "--{$boundary}--\r\n";
    return [$headers, $body];
}

/** Basit SMTP istemcisi (STARTTLS veya SSL, AUTH LOGIN). [ok, hata] döner. */
function lr_smtp_send(array $s, string $fromEmail, array $to, array $headers, string $body): array
{
    $secure = $s['secure'] === 'ssl' ? 'ssl' : 'tls';
    $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $s['host'] . ':' . $s['port'];
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $s['host']]]);
    $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        return [false, "Sunucuya bağlanılamadı ({$s['host']}:{$s['port']}): {$errstr}"];
    }
    stream_set_timeout($fp, 20);
    $read = static function () use ($fp): string {
        $out = '';
        while (($line = fgets($fp, 1024)) !== false) {
            $out .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        return $out;
    };
    $cmd = static function (string $c, array $okCodes) use ($fp, $read): array {
        if ($c !== '') {
            fwrite($fp, $c . "\r\n");
        }
        $r = $read();
        $code = (int)substr($r, 0, 3);
        return [in_array($code, $okCodes, true), trim($r)];
    };
    $fail = static function (string $step, string $resp) use ($fp): array {
        @fwrite($fp, "QUIT\r\n");
        @fclose($fp);
        return [false, "{$step} adımında hata: " . mb_substr($resp, 0, 200)];
    };

    [$ok, $r] = $cmd('', [220]);
    if (!$ok) return $fail('Karşılama', $r);
    $ehlo = 'EHLO ' . ($_SERVER['SERVER_NAME'] ?? 'lingurise.com');
    [$ok, $r] = $cmd($ehlo, [250]);
    if (!$ok) return $fail('EHLO', $r);
    if ($secure === 'tls') {
        [$ok, $r] = $cmd('STARTTLS', [220]);
        if (!$ok) return $fail('STARTTLS', $r);
        if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
            return $fail('TLS', 'şifreli bağlantı kurulamadı');
        }
        [$ok, $r] = $cmd($ehlo, [250]);
        if (!$ok) return $fail('EHLO', $r);
    }
    if ($s['user'] !== '') {
        [$ok, $r] = $cmd('AUTH LOGIN', [334]);
        if (!$ok) return $fail('Giriş', $r);
        [$ok, $r] = $cmd(base64_encode($s['user']), [334]);
        if (!$ok) return $fail('Giriş', $r);
        [$ok, $r] = $cmd(base64_encode($s['pass']), [235]);
        if (!$ok) return $fail('Giriş (kullanıcı adı veya uygulama şifresi hatalı)', $r);
    }
    [$ok, $r] = $cmd("MAIL FROM:<{$fromEmail}>", [250]);
    if (!$ok) return $fail('Gönderen', $r);
    foreach ($to as $rcpt) {
        [$ok, $r] = $cmd("RCPT TO:<{$rcpt}>", [250, 251]);
        if (!$ok) return $fail("Alıcı ({$rcpt})", $r);
    }
    [$ok, $r] = $cmd('DATA', [354]);
    if (!$ok) return $fail('DATA', $r);
    $data = implode("\r\n", $headers) . "\r\n\r\n" . $body;
    $data = preg_replace('/^\./m', '..', str_replace(["\r\n", "\n"], ["\n", "\r\n"], $data));
    [$ok, $r] = $cmd($data . "\r\n.", [250]);
    if (!$ok) return $fail('Gönderim', $r);
    @fwrite($fp, "QUIT\r\n");
    @fclose($fp);
    return [true, ''];
}

/**
 * Bildirim gönderir: önce SMTP, olmazsa mail(). Sonucu ayarlara yazar (panelde gösterilir).
 * @return array{ok:bool, via:string, error:string}
 */
function lr_send_notification(PDO $pdo, array $config, string $subject, string $text, string $html, string $replyTo = '', ?array $to = null): array
{
    $to = $to ?? lr_notify_recipients($pdo, $config);
    if (!$to) {
        return ['ok' => false, 'via' => '', 'error' => 'Bildirim alıcısı tanımlı değil.'];
    }
    $s = lr_smtp_settings($pdo, $config);
    $useSmtp = $s['host'] !== '' && $s['user'] !== '' && $s['pass'] !== '';
    $fromEmail = $useSmtp ? $s['user'] : (string)($config['from_email'] ?? 'noreply@lingurise.com');
    [$headers, $body] = lr_build_message($fromEmail, $s['from_name'], $to, $replyTo, $subject, $text, $html);

    $error = '';
    if ($useSmtp) {
        [$ok, $error] = lr_smtp_send($s, $fromEmail, $to, $headers, $body);
        if ($ok) {
            lr_setting_set($pdo, 'mail_last_ok', lr_now() . ' · SMTP');
            lr_setting_set($pdo, 'mail_last_error', '');
            return ['ok' => true, 'via' => 'smtp', 'error' => ''];
        }
        error_log('[Lingurise mailer] SMTP: ' . $error);
    }

    // Yedek: sunucunun mail() fonksiyonu
    $plainHeaders = array_values(array_filter($headers, static fn ($h) => !preg_match('/^(To|Subject):/i', $h)));
    $ok = @mail(implode(', ', $to), lr_mime_header($subject), $body, implode("\r\n", $plainHeaders), '-f' . $fromEmail);
    if ($ok) {
        lr_setting_set($pdo, 'mail_last_ok', lr_now() . ($useSmtp ? ' · sunucu (SMTP başarısız oldu)' : ' · sunucu'));
        if ($error !== '') {
            lr_setting_set($pdo, 'mail_last_error', lr_now() . ' · ' . $error);
        }
        return ['ok' => true, 'via' => 'mail', 'error' => $error];
    }
    $error = trim($error . ' · Sunucu mail() de başarısız.', ' ·');
    lr_setting_set($pdo, 'mail_last_error', lr_now() . ' · ' . $error);
    return ['ok' => false, 'via' => '', 'error' => $error];
}

/** Form verisinden okunaklı HTML + düz metin bildirim üretir. */
function lr_entry_mail(array $fields, string $title, string $panelUrl): array
{
    $text = $title . "\n\n";
    $rows = '';
    foreach ($fields as $label => $value) {
        $value = trim((string)$value);
        if ($value === '') {
            continue;
        }
        $text .= "{$label}: {$value}\n";
        $rows .= '<tr><td style="padding:8px 12px;border-bottom:1px solid #eef0f4;color:#5b6478;font-size:13px;white-space:nowrap;vertical-align:top">'
            . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</td><td style="padding:8px 12px;border-bottom:1px solid #eef0f4;color:#11161b;font-size:14px">'
            . nl2br(htmlspecialchars($value, ENT_QUOTES, 'UTF-8')) . '</td></tr>';
    }
    $text .= "\nPanel: {$panelUrl}\n";
    $html = '<!doctype html><html><body style="margin:0;background:#f4f6fa;font-family:Arial,Helvetica,sans-serif">'
        . '<div style="max-width:620px;margin:24px auto;background:#fff;border-radius:12px;overflow:hidden;border:1px solid #e6e9f0">'
        . '<div style="background:#0d1a3d;color:#fff;padding:18px 22px;font-size:17px;font-weight:bold">' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</div>'
        . '<table style="width:100%;border-collapse:collapse">' . $rows . '</table>'
        . '<div style="padding:18px 22px"><a href="' . htmlspecialchars($panelUrl, ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#d7182a;color:#fff;text-decoration:none;padding:10px 18px;border-radius:8px;font-size:14px;font-weight:bold">Panelde aç</a>'
        . '<p style="color:#8a92a6;font-size:12px;margin:14px 0 0">Bu e-postayı yanıtlarsanız yanıt doğrudan form gönderen kişiye gider.</p></div>'
        . '</div></body></html>';
    return [$text, $html];
}
