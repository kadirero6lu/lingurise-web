# Görsel Kaynakları ve Lisanslar

Bu dosya, Lingurise web sitesinde (`site/src/assets/img/`) kullanılan harici (Wikimedia Commons) ve yeni üretilen/netleştirilen görsellerin kaynak ve lisans bilgilerini kaydeder.

## 1. Wikimedia Commons — Gerçek Fotoğraflar (Ticari kullanıma uygun)

| Dosya | Açıklama | Fotoğrafçı | Lisans | Kaynak |
| --- | --- | --- | --- | --- |
| `city-new-york.webp` | Brooklyn Bridge, Downtown Manhattan ve One World Trade Center (mavi saat) | John Cunniff | CC BY 2.0 | https://commons.wikimedia.org/wiki/File:Brooklyn_Bridge,_Downtown_Manhattan,_and_One_World_Trade_Center,_blue_hour_(20222411585).jpg |
| `city-san-diego.webp` | La Jolla Cove, San Diego | Dirk Hansen | CC BY-SA 3.0 | https://commons.wikimedia.org/wiki/File:La_Jolla_Cove_view.jpg |
| `city-san-francisco.webp` | Marin Headlands'ten Golden Gate Köprüsü | Wattewyl | CC BY 3.0 | https://commons.wikimedia.org/wiki/File:Golden_Gate_Bridge_from_Marin_Headlands_3.jpg |
| `city-brisbane.webp` | New Farm Riverwalk'tan Story Bridge ve Brisbane | Kgbo | CC BY-SA 4.0 | https://commons.wikimedia.org/wiki/File:Story_Bridge_seen_from_New_Farm_Riverwalk,_Brisbane_01.jpg |
| `city-cambridge.webp` | King's College, Cambridge (The Backs) | LegesRomanorum | CC BY-SA 3.0 | https://commons.wikimedia.org/wiki/File:King%27s_College_Cambridge_from_the_Backs.jpg |

> **Not:** CC BY / CC BY-SA lisanslı görseller için canlı sitede Künye sayfasında fotoğrafçı adı ve lisans bağlantısına yer verilmesi önerilir.

## 2. "Her Adımda Yanınızdayız" Bölümü (`site/src/data/site.ts` → `steps`)

| Adım | Dosya | Boyut | Kaynak |
| --- | --- | --- | --- |
| İlk görüşme | `step-ilk-gorusme.webp` | 2400×1350 | Higgsfield (`nano_banana_3`, 2K 16:9) |
| Kayıt ve kabul | `office-lingurise.webp` | 1600×2400 | Mevcut gerçek ofis fotoğrafı (`pos: 'center 56%'`) |
| Vize dosyası | `step-vize.webp` | 2400×1350 | Higgsfield (`nano_banana_3`, 2K 16:9) |
| Yola çıkmadan önce | `step-yolculuk.webp` | 2400×1350 | Higgsfield (`nano_banana_3`, 2K 16:9) |
| Eğitim boyunca | `step-egitim.webp` | 2400×1350 | Higgsfield (`nano_banana_3`, 2K 16:9) |
| Sonraki adım | `step-sonraki-adim.webp` | 2400×1350 | Higgsfield (`nano_banana_3`, 2K 16:9) |

## 3. Gerçek Okul / Kampüs Fotoğraflarının Netleştirilmesi

Tüm orijinaller `generated/originals/` altında yedeklendi (git dışında). Her görsel Higgsfield `nano_banana_3` (`--image`, 2K) ile aynı kompozisyon, kişi ve yüzler korunarak netleştirildi ve orijinalle yan yana kontrol edildi:

| Dosya | Orijinal | Netleştirilmiş |
| --- | --- | --- |
| `hum-berlin-stairs.webp` | 1920×1080 | 2400×1350 |
| `lsi-boston-1.jpg` | 550×550 | 2048×2048 |
| `lsi-boston-2.jpg` | 650×433 | 2496×1662 |
| `lsi-boston-3.jpg` | 650×433 | 2400×1600 |
| `lsi-newyork-1.jpg` | 650×433 | 2400×1600 |
| `lsi-newyork-2.jpg` | 650×433 | 2400×1600 |
| `lsi-sandiego-1.jpg` | 650×433 | 2400×1598 |
| `lsi-sandiego-2.jpg` | 650×401 | 2400×1600 |
| `lsi-cambridge-1.jpg` | 1024×768 | 2336×1752 |
| `lsi-cambridge-2.jpg` | 1024×768 (beyaz şeritli) | 2400×1609 (kırpıldı + netleştirildi) |
| `carlbenz-1.png` | 973×650 | 2400×1600 |
| `carlbenz-2.png` | 812×650 | 2272×1817 |
| `fu-heidelberg-1.jpeg` | 1227×787 | 2400×1600 |
| `fu-heidelberg-fun.jpeg` | 1329×784 | 2400×1415 |
| `fu-heidelberg-teens.jpeg` | 1125×838 | 2362×1760 |
| `hum-badduerkheim-water.webp` | 1920×1080 | 2400×1350 |
| `hum-berlin-room.webp` | 1920×1080 | 2400×1350 |
| `hum-berlin-volleyball.webp` | 1920×1080 | 2400×1350 |
| `hum-cologne-cathedral.webp` | 1920×1080 | 2400×1350 |
| `hum-constance-boat.webp` | 1920×1081 | 2400×1351 |
| `hum-constance-flags.webp` | 1920×1080 | 2400×1350 |
| `hum-munich-dining.webp` | 1920×1080 | 2400×1350 |
| `hum-munich-stroll.webp` | 1920×1080 | 2400×1350 |
| `hum-reimlingen-stairs.webp` | 1920×1080 | 2400×1350 |
| `hum-schussenried-lawn.webp` | 1920×1080 | 2400×1350 |
| `hum-schussenried-soccer.webp` | 1920×1080 | 2400×1350 |

## 4. Önceki Aşamada Yenilenen Şehir / Hero Görselleri (İnsansız, 2400×1350 WebP)

`city-seoul.webp`, `city-london.webp`, `city-busan.webp`, `city-vancouver.webp`, `city-zurich.webp`, `city-paris.webp`, `city-boston.webp`, `hero-summer-lake.webp`, `hero-engineering.webp` (tümü yapay zekâ / eski bozuk yazılı görsellerin yerine doğal gün ışığıyla üretildi).
