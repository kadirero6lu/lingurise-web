# Antigravity için admin paneli promptu

Aşağıdaki metnin tamamını Antigravity'ye yapıştırabilirsin.

---

```
Lingurise sitesine (bu klasör: "lingurise yeni site") form başvurularını yönetmek için bir admin paneli yap. Fluent Forms'un "Entries" ekranına benzesin ve CRM hissi versin. Tasarım dilini https://www.paneloui.com/ sitesinden al: sade beyaz/açık gri yüzeyler, ince 1px kenarlıklar, yuvarlatılmış kartlar, net tipografi, sol kenar menüsü, üstte arama ve kullanıcı alanı. Bu sitedeki dashboard, tablo, filtre, badge, drawer ve grafik kalıplarını incele ve uygula. Paneloui'nin kodunu, görsellerini ve logosunu birebir kopyalama; sadece düzen ve stil fikirlerini kullan. Marka renkleri: lacivert #1f305f, mavi #3876ff, kırmızı #e11d2e. Font: Figtree (sitede zaten var).

## Mevcut durum (önce bunları oku)
- Site Astro ile yapılmış statik bir site, `site/` klasöründe. Build alınınca `site/dist` cPanel paylaşımlı hostinge FTP ile yükleniyor (`.github/workflows/deploy.yml`). Sunucuda yalnızca PHP var (Node yok).
- Formlar `site/public/form.php` dosyasına POST ediliyor. Şu an sadece mail() ile e-posta atıyor, hiçbir şeyi kaydetmiyor.
- Form türleri:
  - `tur=iletisim`: ContactForm ve ContactPanel. Alanlar: ad, soyad, eposta, telefon, yas, program, ulke, baslangic, sure, nereden, mesaj, kvkk.
  - `tur=bulten`: Newsletter. Alanlar: ad, soyad, eposta, ulke, kvkk.
- Honeypot alanı `website`. IP başına 60 saniyelik hız sınırı var.

## Yapılacaklar

### 1. Kayıt
- `form.php` her geçerli gönderimi e-postayla birlikte veritabanına da kaydetsin. E-posta gönderilemese bile kayıt düşsün.
- Veritabanı: PDO + SQLite. Dosya web kökünün DIŞINDA dursun (örn. `../lingurise-data/forms.sqlite`); yol tek bir config dosyasından gelsin. MySQL'e geçiş kolay olsun diye SQL standart kalsın.
- Tablo `entries`:
  - id, tur, ad, soyad, eposta, telefon, yas, program, ulke, baslangic, sure, nereden, mesaj
  - sayfa (referer), utm_source / utm_medium / utm_campaign (varsa)
  - ip_hash (ham IP değil, salt'lı SHA-256), user_agent
  - status (yeni / iletisimde / teklif / kayit_oldu / kayip / spam)
  - etiketler, atanan_kisi, okundu
  - created_at, updated_at
- Tablo `notes`: entry_id, yazan, metin, created_at. Her başvuruya not ve aktivite geçmişi.
- Tablo `activity`: entry_id, eylem (durum değişti, not eklendi, dışa aktarıldı…), kim, ne zaman.

### 2. Panel (`/panel/` altında, PHP)
- **Giriş:** kullanıcı adı ve şifre. `password_hash` / `password_verify`, oturum çerezi `HttpOnly`, `Secure`, `SameSite=Strict`. Her POST'ta CSRF token. 5 hatalı denemede 15 dakika kilit. Oturum 2 saat hareketsizlikte kapansın.
- **Kullanıcılar:** admin ve danışman rolleri. İlk admin hesabı tek seferlik bir kurulum betiğiyle (CLI veya `/panel/kurulum.php`, çalıştıktan sonra kendini kapatsın) oluşturulsun. Şifre koda veya repoya YAZILMASIN.
- **Dashboard (genel istatistikler):**
  - KPI kartları: toplam başvuru, bu ay, bugün, yeni (okunmamış), dönüşüm oranı (kayit_oldu / toplam), bülten aboneleri.
  - Son 30 / 90 günün günlük başvuru grafiği (çizgi). Programa ve hedef ülkeye göre dağılım (yatay bar). "Bizi nereden duydu" ve UTM kaynakları (donut). Durum hunisi (yeni → iletişimde → teklif → kayıt).
  - Son 10 başvuru listesi.
  - Grafikler için hafif bir kütüphane (Chart.js veya ApexCharts), CDN değil, yerel dosya olarak.
- **Başvurular (Fluent Forms Entries gibi):**
  - Tablo; sütunlar: tarih, ad soyad, telefon, e-posta, program, ülke, durum badge'i.
  - Okunmamış satırlar kalın görünsün.
  - Üstte arama ve filtreler (form türü, durum, program, ülke, tarih aralığı). Sıralama ve sayfalama (25 / 50 / 100).
  - Toplu işlemler: durum değiştir, okundu yap, spam'e taşı, sil, CSV/Excel dışa aktar.
  - Satıra tıklayınca sağdan açılan detay paneli (drawer):
    - tüm alanlar;
    - telefona tek tıkla arama ve WhatsApp, e-postaya tek tıkla mail bağlantısı;
    - durum değiştirme ve etiketler;
    - atanan danışman;
    - notlar ve aktivite zaman çizelgesi;
    - önceki / sonraki başvuruya geçiş.
- **Bülten aboneleri:** ayrı sekme, liste ve CSV dışa aktarma.
- **Ayarlar:** bildirim e-posta adresi, kullanıcı yönetimi, şifre değiştirme.
- Mobilde de kullanılabilsin (tablo kartlara dönüşsün). Klavye ile gezilebilsin, `aria` etiketleri doğru olsun.

### 3. Güvenlik ve KVKK (zorunlu)
- `/panel/` her yerde `noindex`. `robots.txt`'ye `Disallow: /panel/` ekle. `.htaccess` ile veritabanı ve config dosyalarına doğrudan erişimi engelle.
- Tüm sorgular prepared statement olsun, tüm çıktılar `htmlspecialchars` ile kaçırılsın (XSS).
- Kişisel veri: silme ve dışa aktarma kayıt altına alınsın. Ayarlarda "X aydan eski başvuruları otomatik sil" seçeneği olsun (varsayılan 24 ay).
- `.gitignore`'a veritabanı, `config.local.php` ve dışa aktarılan CSV dosyalarını ekle. Gerçek başvuru verisi asla repoya girmesin. Projede `_legacy/` klasörü kişisel veri içeriyor: ona dokunma ve onu commit etme.
- FTP deploy sırasında sunucudaki veritabanı klasörü silinmesin. `deploy.yml`'deki sync ayarını kontrol et; gerekirse `exclude` ekle.

### 4. Test ve teslim
- PHP yerelde `php -S localhost:8080 -t site/dist` ile çalışsın. Örnek veri üreten bir seed betiği ekle (sahte isimlerle, 200 başvuru), ama seed verisi canlıya gitmesin.
- Test et:
  - Form gönderimi kaydediliyor mu?
  - Giriş, kilitlenme ve CSRF çalışıyor mu?
  - Filtreler, toplu işlemler ve CSV dışa aktarma çalışıyor mu?
  - Mobil görünüm düzgün mü?
- Bitince kısa bir README yaz: kurulum, ilk admin hesabı, yedekleme (SQLite dosyasını indirme), canlıya alma adımları.
- Commit atma ve push yapma. Değişiklikleri ben inceleyeceğim.
```
