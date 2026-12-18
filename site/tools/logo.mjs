// Logo PNG'sinin gri/beyaz zeminini şeffaflaştırır, kırpar; renkli + beyaz versiyon üretir.
import sharp from 'sharp';
const [,, src, outDir] = process.argv;
const { data, info } = await sharp(src).ensureAlpha().raw().toBuffer({ resolveWithObject: true });
const W = info.width, H = info.height;
const color = Buffer.from(data), white = Buffer.from(data);
let minX = W, minY = H, maxX = 0, maxY = 0;
for (let i = 0; i < W * H; i++) {
  const r = data[i*4], g = data[i*4+1], b = data[i*4+2];
  const mx = Math.max(r,g,b), mn = Math.min(r,g,b);
  const sat = mx === 0 ? 0 : (mx - mn) / mx;           // 0..1
  const dark = 1 - mx / 255;                              // 0..1
  let a = Math.max(sat, dark * 1.6);                      // background: low sat, light
  a = Math.min(1, Math.max(0, (a - 0.24) / 0.22));        // soft threshold
  const A = Math.round(a * 255);
  color[i*4+3] = A;
  white[i*4] = white[i*4+1] = white[i*4+2] = 255; white[i*4+3] = A;
  if (A > 40) { const x = i % W, y = (i / W) | 0; if (x<minX)minX=x; if(x>maxX)maxX=x; if(y<minY)minY=y; if(y>maxY)maxY=y; }
}
const pad = 8, ext = { left: Math.max(0,minX-pad), top: Math.max(0,minY-pad), width: Math.min(W, maxX-minX+2*pad), height: Math.min(H, maxY-minY+2*pad) };
for (const [buf, name] of [[color,'logo'],[white,'logo-white']]) {
  const img = sharp(buf, { raw: { width: W, height: H, channels: 4 } }).extract(ext).resize({ width: 640 });
  await img.clone().png({ compressionLevel: 9 }).toFile(`${outDir}/${name}.png`);
  await img.clone().webp({ quality: 92 }).toFile(`${outDir}/${name}.webp`);
}
// Favicon: sadece amblem (sol kısım)
const emblemW = Math.round((ext.width) * 0.27);
await sharp(color, { raw: { width: W, height: H, channels: 4 } }).extract({ ...ext, width: emblemW }).resize(256, 256, { fit: 'contain', background: { r:0,g:0,b:0,alpha:0 } }).png().toFile(`${outDir}/favicon.png`);
console.log(ext);
