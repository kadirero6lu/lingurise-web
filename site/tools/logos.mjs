// Partner logolarını tek renk (lacivert), şeffaf zeminli ve kırpılmış hale getirir
import sharp from 'sharp';
const U = '../_legacy/uploads/';
const list = [
  ['lsi', '2025/10/HSACADEMY-LOGOLAR-5.png'],
  ['humboldt', '2025/10/HSACADEMY-LOGOLAR-6.png'],
  ['abrakadabra', '2025/09/HSACADEMY-LOGOLAR-1.png'],
  ['learnandstudy', '2025/09/HSACADEMY-LOGOLAR.png'],
  ['educine', '2025/09/logo_Asset-2.png'],
];
for (const [name, file] of list) {
  const img = sharp(U + file).ensureAlpha();
  const { data, info } = await img.raw().toBuffer({ resolveWithObject: true });
  // köşe pikseli opak beyazsa: zemin beyaz → alfa = koyuluk; aksi halde mevcut alfa
  const opaqueBg = data[3] > 250;
  const out = Buffer.alloc(info.width * info.height * 4);
  for (let i = 0; i < info.width * info.height; i++) {
    const r = data[i*4], g = data[i*4+1], b = data[i*4+2], a = data[i*4+3];
    const lum = 0.299*r + 0.587*g + 0.114*b;
    let alpha = opaqueBg ? Math.max(0, Math.min(255, (235 - lum) * 1.6)) : a;
    if (name === 'educine') { out[i*4] = 0x1f; out[i*4+1] = 0x30; out[i*4+2] = 0x5f; } else { out[i*4] = r; out[i*4+1] = g; out[i*4+2] = b; }
    out[i*4+3] = alpha;
  }
  await sharp(out, { raw: { width: info.width, height: info.height, channels: 4 } })
    .trim({ threshold: 1 }).resize({ height: 120, withoutEnlargement: true }).webp({ quality: 90 })
    .toFile(`public/partners/${name}.webp`);
  const m = await sharp(`public/partners/${name}.webp`).metadata();
  console.log(name, opaqueBg ? 'opaque' : 'alpha', m.width + 'x' + m.height);
}
// yorum fotoğrafları
const people = [
  ['alper', '2025/10/Adsiz-tasarim-15.png'], ['ali', '2025/10/Adsiz-tasarim-15.png'],
  ['zehra', '2025/10/Adsiz-tasarim-16.png'],
  ['sezen', '2025/11/Referanslar-LINGURISE-International-Academy.png'],
  ['ece', '2025/11/Referanslar-LINGURISE-International-Academy-1.png'],
];
for (const [n, f] of people) await sharp(U + f).resize(240, 240, { fit: 'cover' }).webp({ quality: 88 }).toFile(`src/assets/img/people/${n}.webp`);
