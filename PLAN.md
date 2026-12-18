# Lingurise.com — Yeni Site Planı

_Hazırlanma: 18 Aralık 2026_

## 1. Eldekiler (envanter)

| Kaynak | Ne çıktı | Nerede |
|---|---|---|
| WordPress yedeği (.wpress, 1,4 GB) | 19 sayfa, 39 okul kaydı, 2 blog yazısı, gerçek öğrenci yorumları, 840 MB görsel | `_legacy/` (git'e **girmeyecek**) |
| Sayfa metinleri | Elementor içeriğinden okunur metin olarak çıkarıldı | `_legacy/content/` |
| Güney Kore belgeleri (3 PDF) | Seoul üniversiteleri, Seoul özel kurslar, Busan üniversiteleri | `_legacy/korea/*.txt` |
| Logo | 3 PNG (mavi gradyan + kırmızı) | `Lingurise logolar1s.pdf/` |

**Eski sitede tespit edilenler**
- WP yorumlarının tamamı spam (casino/bahis linkleri), hiçbiri taşınmayacak. **Gerçek yorumlar** anasayfadaki 5 veli/öğrenci referansı: Alper Kızıltoprak, Zehra Yücel, Sezen Baskıncı, Ali Atadan, Ece Azra Aktürk.
- Veritabanının `siteurl` değeri `hsacademytr.com` (eski marka HS Academy). Logo dosyaları da `HSACADEMY-LOGOLAR` adında. Yeni sitede eski isimden iz kalmayacak.
- Yedekte form başvuruları (kişisel veri) var, bu yüzden `_legacy/` klasörü hiçbir zaman GitHub'a gitmeyecek.
- Okullar: LSI (14 şehir), Humboldt-Institut (11 kampüs), Abrakadabra Berlin (12 program), F+U Heidelberg (2). Programlar: Almanya üniversite oryantasyon turları (Kasım/Ocak/Nisan/Yaz), Akademik kamplar, Carl Benz School mühendislik yaz/kış okulu, Almanya'da lise.

## 2. Referans sitelerin analizi

- **ecenglish.com (ana iskelet):** Arkasında WordPress VIP + CDN var (Next.js değil). Hızlı olmasının sebebi agresif önbellekleme. Font **Aeonik** (CoType Foundry, ücretli lisanslı). Ölçüler: H1 58/64px 700, H2 42/54px 700, H3 36px 500, gövde 16/24px. Lacivert `#1F305F` zemin bloklar, yuvarlatılmış köşeli büyük hero slider, sekmeli destinasyon kartları ("Explore our language schools"), program seçici, güven/rakam bandı, SSS, mega menü.
- **ef.com.tr:** Büyük foto kolajlar, "Mükemmel programınızı bulun" seçici, destinasyon keşif ızgarası, "Neden EF" ikon seti, Hakkımızda sayfası kurgusu.
- **alpadia.com:** Sade düzen. Kartların üzerine gelince **kırmızı saydam katman** belirir (logodaki kırmızıyla birebir uyumlu).
- **staffordhouse.com:** Kaydırınca **tam genişliğe animasyonla açılan menü**, "3 iconic locations" şehir bölümü, footer.

## 3. Mimari (önerilen)

**Astro (statik site) + GitHub Actions ile otomatik FTP/SFTP yayını**

```
GitHub (kadirero6lu/lingurise-web)
   │  git push (main)
   ▼
GitHub Actions: npm ci → astro build → görseller AVIF/WebP'ye sıkıştırılır
   │  FTP-Deploy (yalnızca değişen dosyalar)
   ▼
Paylaşımlı hosting public_html  →  lingurise.com
   └─ /api/form.php  (PHPMailer + SMTP, formlar için. EN SON bağlanacak)
```

- **Neden Astro:** Çıktı saf HTML/CSS olduğu için paylaşımlı hostingde PHP/MySQL olmadan çalışır. EC'den daha hızlı olur (Lighthouse 95+ hedefi). Admin paneli gerekmez. Okul, destinasyon ve blog içerikleri birer Markdown/JSON dosyası olur; dosya değişip push edilince site güncellenir.
- **Animasyonlar:** GSAP + ScrollTrigger (bölüm girişleri, sayaçlar, tam genişliğe açılan menü), Lenis (yumuşak kaydırma), Embla (slider'lar). Tümü `prefers-reduced-motion` ayarına saygılı olacak.
- **Çok dil:** Türkçe ana dil (`/`), İngilizce (`/en/`). Astro i18n routing, `hreflang` etiketleri ve dil seçici olacak. Login yok.
- **Görseller:** Higgsfield ve GPT ile üretilecek (aşağıdaki nota bakın), eski siteden de seçilerek alınacak. Tamamı `astro:assets` ile boyutlandırılıp lazy-load edilecek.
- **SEO:** Otomatik sitemap, robots.txt, JSON-LD (EducationalOrganization, Course, BlogPosting, FAQPage, BreadcrumbList), canonical, OG görselleri. Eski URL'lerden yenilerine 301 yönlendirme tablosu `.htaccess` içinde olacak.

## 4. Yeni site haritası (taslak)

Eski menü adları kullanılmayacak. Kullanıcının nasıl aradığına göre gruplandı:

- **Anasayfa**
- **Dil Okulları** (mega menü: ülke → şehir)
  - İngiltere (Londra, Cambridge, Brighton), ABD (Boston, New York, San Francisco, San Diego), Kanada (Toronto, Vancouver), Avustralya (Brisbane), Yeni Zelanda (Auckland), İsviçre (Zürih), Fransa (Paris), Almanya (Berlin, Münih, Köln, Heidelberg, Konstanz…), **Güney Kore (Seul, Busan)** ← yeni
  - Her şehir için EC Boston tarzı **destinasyon sayfası**: hero, şehir tanıtımı, okul/kampüs kartları, programlar, konaklama, galeri, SSS, CTA
- **Programlar**
  - Genel Dil Kursları (yetişkin)
  - Yaz Okulları & Gençlik Kampları (junior)
  - Akademik Kamplar (Carl Benz School mühendislik vb.)
  - Üniversite Oryantasyon Turları (Almanya; Kasım, Ocak, Nisan ve Yaz dönemleri)
  - Almanya'da Lise Eğitimi
  - Almanya'da Üniversite Danışmanlığı
  - **Kore'de Korece Eğitimi** (Korea Univ., Sogang, Yonsei, Ewha, SNU, Busan üniversiteleri, Seul özel kurslar, D-4 vize süreci) ← yeni
- **Hakkımızda** (kurucu hikâyesi, 35 yıl, rakamlar; EF "about" kurgusu)
- **Başarı Hikâyeleri** (gerçek yorumlar + sertifikalar)
- **Blog**
- **İletişim / Ücretsiz Danışmanlık** formu
- Yasal sayfalar: KVKK/Gizlilik, Kullanım Şartları, Künye, Erişilebilirlik

## 5. Anasayfa bölüm kurgusu (hangi referanstan)

1. Hero slider, yuvarlatılmış ve büyük görselli (EC)
2. Güven bandı: 35+ yıl, partner sayısı, öğrenci sayısı, Google puanı (EC "Trusted by")
3. "Dil okullarını keşfedin", ülke sekmeli şehir kartları (EC) + kırmızı saydam hover (Alpadia)
4. "Programınızı seçin", lacivert zemin üzerinde program kartları (EC)
5. Foto kolaj bölümü (EF)
6. "Mükemmel programınızı bulun" seçicisi: yaş, dil, süre (EF)
7. "3 ikonik destinasyon" şehir vitrini: Almanya, İngiltere, Kore (Stafford House)
8. "Neden Lingurise?" ikonlu kartlar (EF)
9. 6 adımda süreç (eski siteden, yeniden yazılacak)
10. Öğrenci ve veli yorumları (gerçek yorumlar)
11. Blog'dan son yazılar
12. SSS (EC)
13. Büyük CTA + footer (Stafford House)

## 6. İçerik güncelleme işleri

- Okul ve program bilgilerinin (fiyatlar, tarihler, 2027 takvimleri) okulların resmi sitelerinden güncel haliyle doğrulanması. Bu iş, paralel araştırma ajanlarıyla okul okul yapılacak.
- Kore belgelerindeki iç notlar ("Lingurise için" satış argümanları) siteye **konmayacak**. Yalnızca öğrenciye yönelik bilgiler yeniden yazılacak. Belgedeki uyarıya uyulacak: "kesin kabul", "vize garantisi" ya da "yurt garantili" gibi ifadeler kullanılmayacak, fiyatlarda "2027 için teyit edilir" notu yer alacak.
- Blog: organik görünen, SEO odaklı yazılar (ilk dalgada 8–10 yazı). Konu listesi aşağıda.

## 7. Hatırlatma listesi (sona bırakılanlar)

- [ ] **SEO denetimi** (Lighthouse, meta, schema, iç linkler, 301 tablosu)
- [ ] **Google Search Console**: domain doğrulama, sitemap gönderimi, eski URL'lerin izlenmesi
- [ ] **SMTP**: form endpoint'i (PHPMailer), hosting e-posta hesabı + SPF/DKIM
- [ ] Analytics (GA4 veya Plausible) + KVKK uyumlu çerez bandı
- [ ] Yayına geçiş: DNS/hosting'de WordPress'in yedeklenip kaldırılması
