# Antigravity için fotoğraf düzeltme promptu

Aşağıdaki metnin tamamını Antigravity'ye yapıştırabilirsin.

---

```
Lingurise sitesinde (bu klasör: "lingurise yeni site", Astro sitesi "site/" altında) fotoğrafları düzelt. Kod düzenine ve metinlere dokunma; sadece görsel dosyalarını ve görsel referanslarını değiştir. Commit atma ve push yapma.

## Genel kurallar (bütün görseller için)
- Gerçek fotoğraf gibi dursun; yapay zekâ görüntüsü belli olmasın.
- İnsan yok ya da en fazla 1–2 kişi olsun. Kalabalık öğrenci grubu kesinlikle olmasın.
- Renkler doğal ve çeşitli olsun: mavi gökyüzü, yeşil doğa, aydınlık iç mekân. Her şey turuncu, kahverengi ya da gün batımı tonunda OLMASIN.
- Yazı, logo, filigran ve okunabilir tabela olmasın.
- Kaynak:
  - Önce telifsiz gerçek fotoğraf ara: Unsplash, Pexels veya Wikimedia Commons. Ticari kullanıma izin veren lisans olsun.
  - Wikimedia'dan alınanları, fotoğrafçı adı ve lisansıyla `site/GORSEL-KAYNAKLARI.md` dosyasına yaz.
  - Uygun fotoğraf bulamazsan kendin üret. Higgsfield CLI kurulu ve giriş yapılmış durumda (`higgsfield generate create nano_banana_3 --prompt "..." --aspect_ratio 16:9 --resolution 2k`). Plan aynı anda en fazla 2 işe izin veriyor; görsel başına yaklaşık 0,75 kredi.
- Çıktı: `site/src/assets/img/` içine WebP, en az 2000 px genişlik, kalite 82–85. Dosya adı içeriği anlatsın (ör. `step-vize.webp`).

## 1. "Her adımda yanınızdayız" bölümü (ana sayfa ve Hakkımızda)
Dosya: `site/src/data/site.ts`, `steps` dizisi. Şu anki fotoğrafların yazıyla ilgisi yok: "Yola çıkmadan önce" adımında New York gece manzarası, "İlk görüşme" adımında bulanık bir "Willkommen" kapı fotoğrafı var. Her adıma metniyle doğrudan ilgili, yatay (16:9) bir fotoğraf koy:

| Adım | Ne anlatmalı | Önerilen sahne |
|---|---|---|
| İlk görüşme | Danışmanla ilk tanışma ve planlama | Aydınlık bir ofiste masa üstünde dünya haritası, broşürler, iki fincan kahve ve not defteri. En fazla iki el görünsün. |
| Kayıt ve kabul | Okul başvurusu ve kabul mektubu | Mevcut `office-lingurise.webp` kalsın (gerçek ofis fotoğrafı). Sadece kadrajı (`pos`) masa ve logo görünecek şekilde ayarla. |
| Vize dosyası | Vize başvurusu ve belgeler | Masada pasaport, düzenli bir belge dosyası, kalem. Gün ışığı, temiz ve sakin bir kompozisyon. |
| Yola çıkmadan önce | Uçuş, transfer, konaklama | Havalimanında bavul ve pencereden görünen uçak ya da uçak penceresinden bulutlar. Aydınlık gündüz. |
| Eğitim boyunca | Okulda ilk günler, düzenli takip | Aydınlık, modern ve boş bir dil sınıfı; masada kitaplar, tahtada yazı yok. |
| Sonraki adım | Üniversite ve kariyer | Tarihi bir Avrupa üniversitesinin kütüphanesi ya da ana binası, mavi gökyüzü. |

Her adımın `pos` değerini, fotoğrafın önemli kısmı kırpılmayacak şekilde ayarla.

## 2. Sitedeki bulanık fotoğrafları netleştir
- `site/src/assets/img/` içindeki ve sitede kullanılan bütün fotoğrafları tara. Genişliği 1600 px'in altında olan ya da gözle bakınca bulanık, gürültülü veya JPEG bozulması olan fotoğrafları listele.
- Gerçek okul ve öğrenci fotoğraflarını (lsi-*, hum-*, fu-*, carlbenz-*) yapay zekâyla yeniden ÇİZME; yüzler ve kişiler değişmemeli. Bunlar için:
  - Higgsfield `nano_banana_3` modeline `--image` ile orijinal fotoğrafı ver. Prompt: "Restore this exact photo at high resolution. Keep the identical composition, people, faces, colors and lighting. Only remove blur, noise and compression artifacts and add crisp natural detail. Do not add, remove or change anything."
  - Sonucu orijinalle yan yana karşılaştır. Kişi, yüz ya da kompozisyon değiştiyse o sonucu KULLANMA, orijinali bırak.
- Daha önce sadece Lanczos + unsharp ile büyütülmüş fotoğrafları da (önceki çalışmandan) aynı yöntemle gerçekten netleştir.
- Netleşen dosyayı aynı adla değiştir. Orijinalleri `generated/originals/` klasörüne yedekle; bu klasör git dışında kalmalı.
- Özellikle şunlara bak: `hum-berlin-stairs.webp` (Berlin "Neler dahil?" bölümü), mega menüdeki ve şehir kartlarındaki görseller, Hakkımızda sayfasındaki görseller.

## 3. Kontrol
- `cd site && npx astro check && npm run build` hatasız geçmeli.
- Değiştirdiğin her görselin listesini (eski ad → yeni ad, kaynak, lisans) bana rapor et. Ana sayfanın "Her adımda yanınızdayız" bölümünün ekran görüntüsünü de ekle.
```
