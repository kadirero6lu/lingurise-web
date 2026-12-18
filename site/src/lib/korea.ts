import data from '../data/korea.json';
export type KSchool = (typeof data)[number];
export const kschools = data as KSchool[];
export const kcities = [
  { slug: 'seul', key: 'seoul', name: 'Seul', image: 'city-seoul' },
  { slug: 'busan', key: 'busan', name: 'Busan', image: 'city-busan' },
];
export const krw = (n: number | null) => (n == null ? '—' : `${n.toLocaleString('tr-TR')} KRW`);
export const kindLabel = (t: string) => (t === 'university' ? 'Üniversite dil enstitüsü' : 'Özel dil okulu');
