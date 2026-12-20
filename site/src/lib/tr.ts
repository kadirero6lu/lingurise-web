// Türkçe ek yardımcıları: yabancı yer adlarında okunuşa göre ek seçimi.
const LOC: Record<string, string> = {
  'New York': 'New York’ta', Cambridge: 'Cambridge’de', Brighton: 'Brighton’da', Vancouver: 'Vancouver’da',
  Brisbane: 'Brisbane’de', Auckland: 'Auckland’da', Zürih: 'Zürih’te', Paris: 'Paris’te', Münih: 'Münih’te',
  Heidelberg: 'Heidelberg’de', Karlsruhe: 'Karlsruhe’de', Seul: 'Seul’de',
  Prag: 'Prag’da', Varşova: 'Varşova’da', Krakov: 'Krakov’da',
  'Çek Cumhuriyeti': 'Çek Cumhuriyeti’nde', Polonya: 'Polonya’da',
  'Avustralya & Yeni Zelanda': 'Avustralya ve Yeni Zelanda’da',
};
const back = /[aıou][^aeıioöuü]*$/i;
const hard = /[fstkçşhp]$/i;
/** "Berlin" → "Berlin’de", "Londra" → "Londra’da" */
export function loc(name: string): string {
  if (LOC[name]) return LOC[name];
  const v = back.test(name) ? 'a' : 'e';
  return `${name}’${hard.test(name) ? 't' : 'd'}${v}`;
}
/** "Berlin" → "Berlin’den" */
export function abl(name: string): string {
  return loc(name).replace(/’(t|d)(a|e)$/, (_, c, v) => `’${c}${v}n`);
}
