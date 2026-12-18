// Okul adından partner logosunu bulur (public/partners). Logosu olmayan okullar için null döner.
const map: [RegExp, string, string][] = [
  [/humboldt/i, '/partners/humboldt.webp', 'Humboldt-Institut'],
  [/^lsi\b/i, '/partners/lsi.webp', 'LSI'],
  [/abrakadabra/i, '/partners/abrakadabra.webp', 'Abrakadabra'],
];
export function schoolLogo(name: string) {
  const m = map.find(([re]) => re.test(name));
  return m ? { src: m[1], alt: m[2] } : null;
}
/** Bir şehrin okullarını logolara çevirir; aynı logo bir kez gösterilir, logosu olmayanlar ad olarak kalır. */
export function schoolMarks(names: string[]) {
  const seen = new Set<string>();
  const out: { src?: string; alt: string }[] = [];
  for (const n of names) {
    const l = schoolLogo(n);
    const key = l?.src ?? n;
    if (seen.has(key)) continue;
    seen.add(key);
    out.push(l ?? { alt: n });
  }
  return out;
}
