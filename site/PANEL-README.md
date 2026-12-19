# Lingurise CRM Paneli (`/panel/`) — Kurulum ve Kullanım

Lingurise web sitesindeki tüm iletişim ve bülten formlarını kaydeden ve yöneten PHP tabanlı hafif CRM paneli.

- **Veritabanı:** PDO + SQLite (web kökü dışında `../lingurise-data/forms.sqlite`)
- **Güvenlik:** `password_hash`/`password_verify`, CSRF koruması, 5 hatalı denemede 15 dk kilit, 2 saat hareketsizlikte oturum kapanışı, `HttpOnly` + `SameSite=Strict` (+ HTTPS'de `Secure`) çerezler, `noindex` + `robots.txt` engeli, salt'lı SHA-256 IP hash.
- **Harici CDN yok:** Chart.js (`chart.umd.min.js`) ve Figtree fontları yerel olarak `/panel/assets/` altındadır.

## 1. Yerelde çalıştırma

```bash
cd site
npm run build
```

PHP 8+ (PDO + SQLite + mbstring uzantıları açık olmalı). Windows'ta varsayılan `php.ini` yoksa uzantıları komut satırından açarak çalıştırabilirsiniz:

```powershell
$ext = Join-Path (Split-Path (Get-Command php).Source) "ext"
php -d extension_dir="$ext" -d extension=pdo_sqlite -d extension=sqlite3 -d extension=mbstring -d extension=openssl -S localhost:8080 -t site/dist
```

Tarayıcıda: `http://localhost:8080/panel/`

## 2. İlk yönetici hesabı ve örnek veri (seed)

### Yöntem A — CLI (önerilen)
```bash
php site/tools/panel-cli.php create-admin yonetici "Hatun Serpil Alır" "GucluBirSifre123!" admin
```

### Yöntem B — Web (yalnızca bir kez)
1. Tarayıcıdan `https://lingurise.com/panel/kurulum.php` adresine gidin.
2. İlk yönetici hesabını oluşturun. Sayfa oluşturma sonrası kendini kalıcı olarak kilitler.
3. Ek güvenlik için sunucudan `public_html/panel/kurulum.php` dosyasını silin.

### Yerel test verisi (200 sahte kayıt)
```bash
php site/tools/panel-cli.php seed 200
```
> **Uyarı:** Seed verisi yalnızca yerel test içindir. `lingurise-data/` klasörü `.gitignore` ve GitHub Actions `exclude` listesinde olduğu için canlıya gitmez.

## 3. Yedekleme (SQLite)

- **Panel içinden:** *Ayarlar → Bildirim ve KVKK → SQLite İndir* (yalnızca `admin` rolü indirebilir; işlem denetim günlüğüne kaydedilir).
- **Sunucudan manuel:** cPanel Dosya Yöneticisi veya FTP üzerinden `public_html` dışındaki `lingurise-data/forms.sqlite` dosyasını indirin.

## 4. Canlıya alma (cPanel)

1. `main` dalına push edildiğinde GitHub Actions `site/dist/` içeriğini `public_html/` altına yükler (`.github/workflows/deploy.yml`).
2. `lingurise-data/` klasörü **web kökünün dışında** (`public_html` ile aynı seviyede) otomatik oluşturulur ve FTP deploy `exclude` kuralları nedeniyle sonraki deploy'larda silinmez.
3. İsteğe bağlı: özel veritabanı yolu, sabit `ip_salt` veya ileride MySQL'e geçmek için `public_html/panel/inc/config.local.php` oluşturabilirsiniz (bu dosya git'e girmez ve deploy'da ezilmez):

```php
<?php
return [
    // 'db_path' => '/home/KULLANICI/lingurise-data/forms.sqlite',
    // 'ip_salt' => 'en-az-32-karakter-rastgele-metin',
    // MySQL'e geçmek için:
    // 'db_driver' => 'mysql',
    // 'mysql_dsn' => 'mysql:host=127.0.0.1;dbname=lingurise_forms;charset=utf8mb4',
    // 'mysql_user' => 'db_user',
    // 'mysql_pass' => 'db_pass',
];
```

4. İlk admin hesabını `kurulum.php` ile oluşturduktan sonra `public_html/panel/kurulum.php` dosyasını sunucudan silin.
5. HTTPS zorunlu olduğu için oturum çerezi otomatik olarak `Secure` bayrağıyla gönderilir.

## 5. KVKK ve bakım

- Başvurular varsayılan olarak **24 ay** saklanır; *Ayarlar* ekranından süre değiştirilebilir (`0` = kapalı) veya temizlik manuel çalıştırılabilir.
- Tüm dışa aktarma, silme, şifre ve ayar değişiklikleri *Ayarlar → Güvenlik & KVKK Kayıtları* altında kayıt altına alınır.
- `_legacy/` klasörü eski WordPress verilerini içerir; dokunulmamış ve git dışında tutulmuştur.
