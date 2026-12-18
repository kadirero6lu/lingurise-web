# Lingurise görsel promptları

Bu dosyadaki metni ChatGPT'ye veya Gemini'ye olduğu gibi yapıştırabilirsin. Promptlar İngilizce, çünkü görsel modelleri İngilizceyle daha iyi sonuç veriyor.

**Hazır olunca:** Dosyaları proje klasöründe `yeni-gorseller/` adlı bir klasöre, aşağıdaki **dosya adlarıyla** koy. Sonra bana "görseller hazır" yaz; dönüştürüp siteye ben yerleştiririm.

---

## 1. Ana talimat (bunu en başa yapıştır)

```
You are helping me prepare photos for a premium study-abroad / language-school website (style reference: ecenglish.com and ef.com: bright, airy, high-quality travel photography).

For EACH item in the list below, do ONE of these:
  A) Find a real, royalty-free photo (Unsplash, Pexels or Pixabay; license must allow free commercial use without attribution). Give me the direct page link and the photographer name.
  B) If you cannot find a great one, GENERATE a photorealistic image yourself.

Hard rules for every image:
- NO people, or at most 1-2 tiny distant figures. No crowds, no groups of students, no faces.
- Real place, real landmark, real landscape. It must look like a genuine professional photograph, never like AI art.
- Natural, true-to-life colors. Do NOT make everything golden hour / orange / brown / sepia. Vary the light and palette across the set as given per item (blue sky, green nature, blue hour, turquoise water, soft overcast, snowy, etc.).
- Landscape 16:9, at least 2400 px wide, sharp, no text, no logos, no watermarks, no readable signs.
- Keep the left third of the frame calm and simple (sky, water, plain area) because a headline will sit there.

Deliver each image with exactly the file name I give.
```

---

## 2. Şehirler (her şehir kartı ve şehir sayfası girişi)

```
berlin.jpg        – Berlin, Germany: Berlin Cathedral and the TV Tower across the Spree on a crisp clear morning, deep blue sky, cool tones.
munih.jpg         – Munich, Germany: Marienplatz and the New Town Hall seen from above under a bright blue summer sky, fresh daylight colors.
heidelberg.jpg    – Heidelberg, Germany: Old Bridge and castle above the Neckar in lush green summer, green hills, blue sky.
koln.jpg          – Cologne, Germany: Cologne Cathedral and Hohenzollern Bridge at blue hour, deep blue sky, city lights reflecting on the Rhine.
konstanz.jpg      – Konstanz, Germany: Lake Constance harbour with sailboats, turquoise water, Alps in the distance, clear summer day.
karlsruhe.jpg     – Karlsruhe, Germany: Karlsruhe Palace with its wide green lawns and gardens, spring daylight, blue sky with soft clouds.
londra.jpg        – London, UK: Tower Bridge or Westminster from the Thames under soft blue sky, light and airy, cool tones.
cambridge.jpg     – Cambridge, UK: King's College Chapel over green lawns and the River Cam, fresh spring green, soft daylight.
brighton.jpg      – Brighton, UK: Brighton Palace Pier and pastel beach huts under a clear blue sky, bright seaside colors.
boston.jpg        – Boston, USA: Back Bay skyline over the Charles River with sailboats, bright blue day.
new-york.jpg      – New York, USA: Manhattan skyline from Brooklyn Bridge Park at blue hour, cool blue tones.
san-diego.jpg     – San Diego, USA: La Jolla Cove coastline, turquoise Pacific water, palm trees, sunny day.
san-francisco.jpg – San Francisco, USA: Golden Gate Bridge in light morning fog, cool blue-grey tones.
toronto.jpg       – Toronto, Canada: skyline with the CN Tower across Lake Ontario on a clear blue day.
vancouver.jpg     – Vancouver, Canada: downtown and snowy North Shore mountains from Stanley Park seawall, crisp blue and green.
brisbane.jpg      – Brisbane, Australia: Story Bridge and the Brisbane River on a sunny subtropical day, vivid blue sky.
auckland.jpg      – Auckland, New Zealand: harbour with the Sky Tower and sailboats, bright blue water and sky.
zurih.jpg         – Zurich, Switzerland: Grossmünster towers on the Limmat river with snowy Alps behind, crisp winter blue sky.
paris.jpg         – Paris, France: Eiffel Tower seen across the Seine on a clear spring morning, soft blue sky.
seul.jpg          – Seoul, South Korea: Gyeongbokgung Palace with mountains behind, cherry blossoms or autumn colors, blue sky.
busan.jpg         – Busan, South Korea: Gamcheon Culture Village colorful houses above the sea, or Haeundae beach, bright blue day.
```

## 3. Programlar (program kartları ve program sayfası girişi, insansız)

```
prog-genel.jpg       – Empty bright modern language classroom, sunlight through large windows, view of a European old town outside.
prog-yaz.jpg         – Empty wooden jetty on a clear alpine lake in summer, turquoise water, green forest, blue sky.
prog-birebir.jpg     – Quiet library desk by a window with an open notebook and coffee cup, soft natural daylight.
prog-akademik.jpg    – Empty modern university science lab or lecture hall, clean bright light.
prog-tur.jpg         – Courtyard of a historic German university building on a sunny day, green ivy, blue sky.
prog-lise.jpg        – Historic German boarding school building surrounded by green countryside, summer daylight.
prog-universite.jpg  – Old university library or main building in a German university town (e.g. Heidelberg or Tübingen), autumn colors, blue sky.
```

---

## 4. Bulanık gerçek fotoğrafları netleştirme

Bu fotoğraflar sitedeki gerçek okul fotoğrafları ama düşük çözünürlüklü. Her birini ChatGPT veya Gemini'ye **yükleyip** şu promptu yaz:

```
Restore and upscale this exact photo to at least 2400 px wide. Keep the identical composition, framing, people, faces, colors and lighting. Only remove blur, noise and compression artifacts and add crisp, natural fine detail, like a professional photo restoration. Do not add, remove or change anything.
```

Netleşen dosyayı **aynı adla** `yeni-gorseller/netlesmis/` klasörüne kaydet. Dosyalar `site/src/assets/img/` klasöründe:

| Dosya | Şu anki boyut |
|---|---|
| lsi-boston-1.jpg | 550×550 |
| lsi-boston-2.jpg | 650×433 |
| lsi-boston-3.jpg | 650×433 |
| lsi-newyork-1.jpg | 650×433 |
| lsi-newyork-2.jpg | 650×433 |
| lsi-sandiego-1.jpg | 650×433 |
| lsi-sandiego-2.jpg | 650×401 |
| carlbenz-1.png | 973×650 |
| carlbenz-2.png | 812×650 |
| lsi-cambridge-1.jpg | 1024×768 |
| lsi-cambridge-2.jpg | 1024×768 |
| fu-heidelberg-1.jpeg | 1227×787 |
| fu-heidelberg-teens.jpeg | 1125×838 |
| fu-heidelberg-fun.jpeg | 1329×784 |
| hum-berlin-stairs.webp | yumuşak, netleşmeli |
| hum-berlin-volleyball.webp | yumuşak, netleşmeli |
| hum-munich-stroll.webp | yumuşak, netleşmeli |
| hum-reimlingen-stairs.webp | yumuşak, netleşmeli |
| hum-badduerkheim-water.webp | yumuşak, netleşmeli |
