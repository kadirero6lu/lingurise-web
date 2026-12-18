<?php
// Lingurise iletişim formu. Şimdilik PHP mail() ile gönderir; canlıya geçerken SMTP (PHPMailer) ile değiştirilecek.
header('Content-Type: application/json; charset=utf-8');
header('X-Robots-Tag: noindex');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo '{"ok":false}'; exit; }

// Bot tuzağı: gizli alan doluysa sessizce başarılı dön.
if (!empty($_POST['website'])) { echo '{"ok":true}'; exit; }

// Basit hız sınırı: aynı IP'den 60 saniyede bir gönderim.
$ipKey = sys_get_temp_dir() . '/lr_form_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
if (is_file($ipKey) && time() - filemtime($ipKey) < 60) { http_response_code(429); echo '{"ok":false,"error":"rate"}'; exit; }

function f($k, $max = 200) { return trim(mb_substr(strip_tags((string)($_POST[$k] ?? '')), 0, $max)); }
$tur = f('tur', 20) === 'bulten' ? 'bulten' : 'iletisim';
$ad = trim(f('ad') . ' ' . f('soyad')); $tel = f('telefon', 40); $mail = f('eposta', 120);
$program = f('program'); $yas = f('yas', 10); $ulke = f('ulke'); $mesaj = f('mesaj', 4000);
$baslangic = f('baslangic', 40); $sure = f('sure', 40); $nereden = f('nereden', 80);
$kvkk = !empty($_POST['kvkk']);

if ($ad === '' || ($tur === 'iletisim' && $tel === '') || !filter_var($mail, FILTER_VALIDATE_EMAIL) || !$kvkk) {
  http_response_code(422); echo '{"ok":false,"error":"validation"}'; exit;
}

$to = 'info@lingurise.com';
$subject = '=?UTF-8?B?' . base64_encode(($tur === 'bulten' ? 'Bülten aboneliği: ' : 'Web formu: ') . $ad) . '?=';
$body = "Ad soyad: $ad\nTelefon: $tel\nE-posta: $mail\nProgram: $program\nYaş: $yas\nÜlke: $ulke\nBaşlangıç: $baslangic\nSüre: $sure\nBizi nereden duydu: $nereden\n\nMesaj:\n$mesaj\n\nSayfa: " . ($_SERVER['HTTP_REFERER'] ?? '-') . "\nTarih: " . date('d.m.Y H:i');
$headers = "From: Lingurise Web <noreply@lingurise.com>\r\nReply-To: $mail\r\nContent-Type: text/plain; charset=UTF-8\r\n";

if (@mail($to, $subject, $body, $headers)) {
  @touch($ipKey);
  echo '{"ok":true}';
} else {
  http_response_code(500); echo '{"ok":false,"error":"mail"}';
}
