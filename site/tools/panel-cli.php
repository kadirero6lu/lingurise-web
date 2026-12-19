<?php
// Lingurise Panel — CLI Yönetim Betiği (yalnızca terminalden çalışır; web kökünde DEĞİLDİR)
// Kullanım:
//   php site/tools/panel-cli.php create-admin <kullanici> "<Ad Soyad>" <sifre> [admin|danisman]
//   php site/tools/panel-cli.php seed [adet=200]
//   php site/tools/panel-cli.php cleanup

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Bu betik yalnızca komut satırından çalıştırılabilir.\n");
}

define('LR_APP', true);

// Hedef: site/dist (yoksa site/public) içindeki panel çekirdeğini kullan
$distInc = dirname(__DIR__) . '/dist/panel/inc';
$pubInc  = dirname(__DIR__) . '/public/panel/inc';
$incDir  = is_dir($distInc) ? $distInc : $pubInc;

$config = require $incDir . '/config.php';
require_once $incDir . '/db.php';
require_once $incDir . '/helpers.php';

$pdo = lr_db($config);
$cmd = $argv[1] ?? '';

if ($cmd === 'create-admin') {
    $username = lr_lower(trim((string)($argv[2] ?? '')));
    $fullName = trim((string)($argv[3] ?? ''));
    $password = (string)($argv[4] ?? '');
    $role     = ($argv[5] ?? 'admin') === 'danisman' ? 'danisman' : 'admin';

    if ($username === '' || $fullName === '' || strlen($password) < 8) {
        fwrite(STDERR, "Kullanım: php panel-cli.php create-admin <kullanici> \"<Ad Soyad>\" <sifre(min 8)> [admin|danisman]\n");
        exit(1);
    }
    $exists = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
    $exists->execute([$username]);
    if ($exists->fetchColumn()) {
        $pdo->prepare('UPDATE users SET full_name = ?, password_hash = ?, role = ? WHERE username = ?')
            ->execute([$fullName, password_hash($password, PASSWORD_DEFAULT), $role, $username]);
        echo "Kullanıcı güncellendi: {$username} ({$role})\n";
    } else {
        $pdo->prepare('INSERT INTO users (username, full_name, email, password_hash, role, created_at) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$username, $fullName, '', password_hash($password, PASSWORD_DEFAULT), $role, lr_now()]);
        echo "Kullanıcı oluşturuldu: {$username} ({$role})\n";
    }
    lr_setting_set($pdo, 'setup_locked', '1');
    lr_log_activity($pdo, null, "CLI üzerinden kullanıcı oluşturuldu/güncellendi: {$username} ({$role})", 'CLI');
    echo "Veritabanı: {$config['db_path']}\n";
    exit(0);
}

if ($cmd === 'seed') {
    $count = max(1, (int)($argv[2] ?? 200));
    $firstNames = ['Zeynep', 'Ahmet', 'Elif', 'Emre', 'Deniz', 'Kerem', 'Selin', 'Burak', 'Defne', 'Efe', 'Ayşe', 'Mert', 'Melis', 'Kaan', 'Ece', 'Arda', 'Buse', 'Onur', 'İrem', 'Can'];
    $lastNames  = ['Yılmaz', 'Kaya', 'Demir', 'Çelik', 'Şahin', 'Yıldız', 'Aydın', 'Öztürk', 'Arslan', 'Doğan', 'Kılıç', 'Aslan', 'Koç', 'Kurt', 'Özdemir', 'Aksoy'];
    $programs   = ['Genel dil kursu', 'Yaz okulu / gençlik kampı', 'Akademik kamp', 'Üniversite turu', 'Almanya’da lise', 'Almanya’da üniversite', 'Kore’de Korece', 'Henüz karar vermedim'];
    $countries  = ['Almanya', 'İngiltere', 'Amerika', 'Kanada', 'Güney Kore', 'İsviçre', 'Fransa', 'Avustralya & Yeni Zelanda'];
    $durations  = ['1–2 hafta', '3–4 hafta', '1–3 ay', '3–6 ay', '6 ay ve üzeri'];
    $heards     = ['Google araması', 'Instagram', 'Arkadaş / aile tavsiyesi', 'Okul ya da öğretmen', 'Diğer'];
    $utms       = [['google', 'cpc', 'almanya-yaz'], ['instagram', 'social', 'kore-2027'], ['google', 'organic', ''], ['youtube', 'video', 'heidelberg'], ['', '', '']];
    $statuses   = ['yeni', 'yeni', 'yeni', 'iletisimde', 'iletisimde', 'teklif', 'kayit_oldu', 'kayip', 'spam'];
    $tagPool    = ['sıcak', 'burs', 'yaz-2027', 'veli-aradı', 'vize-bekliyor', 'acil'];
    $advisors   = ['Serpil Alır', 'Danışman Ekip', ''];
    $messages   = [
        '2027 yaz dönemi için konaklamalı program ve tarih seçenekleri hakkında bilgi rica ediyorum.',
        'Kızım 15 yaşında, Almanca başlangıç seviyesinde. Uygun yaz okullarını paylaşabilir misiniz?',
        'Yonsei veya Korea University için D-4 vize süreci nasıl işliyor?',
        'İngiltere’de 8 haftalık genel İngilizce düşünüyorum, konaklama dahil görüşme ayarlayabilir miyiz?',
        'Almanya’da mühendislik lisans başvurusu için danışmanlık süreciniz hakkında bilgi alabilir miyim?',
        'Kısa süreli birebir sınav hazırlık programı arıyoruz.',
    ];
    $salt = lr_data_salt($config);

    $ins = $pdo->prepare('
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
    $noteIns = $pdo->prepare('INSERT INTO notes (entry_id, yazan, metin, created_at) VALUES (?, ?, ?, ?)');

    $pdo->beginTransaction();
    for ($i = 0; $i < $count; $i++) {
        $isNl = ($i % 6 === 0);
        $ad = $firstNames[array_rand($firstNames)];
        $soyad = $lastNames[array_rand($lastNames)];
        $email = strtolower(strtr($ad . '.' . $soyad, ['ğ'=>'g','ü'=>'u','ş'=>'s','ı'=>'i','İ'=>'i','ö'=>'o','ç'=>'c','Ğ'=>'g','Ü'=>'u','Ş'=>'s','Ö'=>'o','Ç'=>'c'])) . rand(10, 99) . '@example.test';
        $daysAgo = rand(0, 89);
        $ts = date('Y-m-d H:i:s', strtotime("-{$daysAgo} days -" . rand(0, 800) . ' minutes'));
        $utm = $utms[array_rand($utms)];
        $status = $isNl ? 'yeni' : $statuses[array_rand($statuses)];
        $read = ($status === 'yeni' && rand(0, 10) < 7) ? 0 : 1;
        $tags = (!$isNl && rand(0, 10) < 4) ? $tagPool[array_rand($tagPool)] : '';

        $ins->execute([
            ':tur'          => $isNl ? 'bulten' : 'iletisim',
            ':ad'           => $ad,
            ':soyad'        => $soyad,
            ':eposta'       => $email,
            ':telefon'      => $isNl ? '' : ('05' . rand(30, 55) . ' ' . rand(100, 999) . ' ' . rand(10, 99) . ' ' . rand(10, 99)),
            ':yas'          => $isNl ? '' : (string)rand(11, 28),
            ':program'      => $isNl ? '' : $programs[array_rand($programs)],
            ':ulke'         => $countries[array_rand($countries)],
            ':baslangic'    => $isNl ? '' : date('Y-m', strtotime('+' . rand(2, 10) . ' months')),
            ':sure'         => $isNl ? '' : $durations[array_rand($durations)],
            ':nereden'      => $isNl ? '' : $heards[array_rand($heards)],
            ':mesaj'        => $isNl ? '' : $messages[array_rand($messages)],
            ':sayfa'        => $isNl ? 'https://lingurise.com/' : 'https://lingurise.com/iletisim/',
            ':utm_source'   => $utm[0],
            ':utm_medium'   => $utm[1],
            ':utm_campaign' => $utm[2],
            ':ip_hash'      => hash('sha256', $salt . '|seed|' . $i),
            ':user_agent'   => 'SeedBot/1.0 (Local Test Data)',
            ':status'       => $status,
            ':etiketler'    => $tags,
            ':atanan_kisi'  => $isNl ? '' : $advisors[array_rand($advisors)],
            ':okundu'       => $read,
            ':created_at'   => $ts,
            ':updated_at'   => $ts,
        ]);
        $eid = (int)$pdo->lastInsertId();
        lr_log_activity($pdo, $eid, $isNl ? 'Bülten aboneliği alındı (örnek)' : 'Form gönderildi (örnek)', 'Seed');
        if (!$isNl && in_array($status, ['iletisimde', 'teklif', 'kayit_oldu'], true)) {
            $noteIns->execute([$eid, 'Serpil Alır', 'İlk telefon görüşmesi yapıldı, alternatif okullar ve takvim e-posta ile iletildi.', $ts]);
        }
    }
    $pdo->commit();
    echo "Toplam {$count} sahte kayıt eklendi.\nVeritabanı: {$config['db_path']}\n";
    exit(0);
}

if ($cmd === 'cleanup') {
    $deleted = lr_run_retention($pdo, $config, true, 'CLI');
    echo "Temizlik tamamlandı: {$deleted} kayıt silindi.\n";
    exit(0);
}

echo "Kullanım:\n";
echo "  php site/tools/panel-cli.php create-admin <kullanici> \"<Ad Soyad>\" <sifre> [admin|danisman]\n";
echo "  php site/tools/panel-cli.php seed [200]\n";
echo "  php site/tools/panel-cli.php cleanup\n";
