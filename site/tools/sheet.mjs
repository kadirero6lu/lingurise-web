import sharp from 'sharp'; import fs from 'fs'; import path from 'path';
const [,, root, out, ...files] = process.argv;
const W=300,H=200, cols=6; const rows=Math.ceil(files.length/cols);
const comps=[];
for (let i=0;i<files.length;i++){ try{ const b=await sharp(path.join(root,files[i])).resize(W,H,{fit:'cover'}).toBuffer(); comps.push({input:b,left:(i%cols)*W,top:Math.floor(i/cols)*(H+20)});
 const svg=`<svg width="${W}" height="20"><rect width="100%" height="100%" fill="white"/><text x="3" y="14" font-size="11" font-family="Arial">${i}: ${path.basename(files[i]).slice(0,40).replace(/&/g,'')}</text></svg>`; comps.push({input:Buffer.from(svg),left:(i%cols)*W,top:Math.floor(i/cols)*(H+20)+H}); }catch(e){console.error(files[i],e.message)} }
await sharp({create:{width:cols*W,height:rows*(H+20),channels:3,background:'#fff'}}).composite(comps).jpeg({quality:70}).toFile(out);
