import sharp from 'sharp';
const [out, ...files] = process.argv.slice(2);
const tiles = await Promise.all(files.map(f => sharp(f).flatten({background:'#ccc'}).resize(380, 200, { fit: 'contain', background: '#cccccc' }).png().toBuffer()));
const cols = 3, rows = Math.ceil(tiles.length / cols);
await sharp({ create: { width: cols*390, height: rows*210, channels: 3, background: '#888' } })
  .composite(tiles.map((t, i) => ({ input: t, left: (i%cols)*390+5, top: Math.floor(i/cols)*210+5 }))).png().toFile(out);
