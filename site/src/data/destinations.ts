import type { ImageMetadata } from 'astro';

// Tüm görseller src/assets/img altında; isimle çağrılır.
const files = import.meta.glob<{ default: ImageMetadata }>('../assets/img/*.{png,jpg,jpeg,webp}', { eager: true });
export function img(name: string): ImageMetadata {
  const hit = Object.entries(files).find(([p]) => p.split('/').pop()!.replace(/\.[^.]+$/, '') === name);
  if (!hit) throw new Error(`Görsel bulunamadı: ${name}`);
  return hit[1].default;
}

export type City = {
  slug: string;
  name: string;
  country: string;
  countrySlug: string;
  language: 'İngilizce' | 'Almanca' | 'Fransızca' | 'Korece' | 'İngilizce / Çekçe' | 'İngilizce / Lehçe';
  image: string;
  tagline: string;
  schools: string[];
  popular?: boolean;
  href?: string;
  menuTitle?: string;
};

export const cityHref = (c: City): string => c.href ?? `/dil-okullari/${c.countrySlug}/${c.slug}/`;

export const cities: City[] = [
  // Almanya
  { slug: 'berlin', name: 'Berlin', country: 'Almanya', countrySlug: 'almanya', language: 'Almanca', image: 'hum-berlin-stairs', tagline: 'Avrupa’nın en canlı başkentinde Almanca', schools: ['Humboldt-Institut Berlin-Mitte', 'Abrakadabra Berlin'], popular: true },
  { slug: 'munih', name: 'Münih', country: 'Almanya', countrySlug: 'almanya', language: 'Almanca', image: 'city-munich', tagline: 'Bavyera kültürü, güçlü üniversiteler', schools: ['Humboldt-Institut Münih'] },
  { slug: 'heidelberg', name: 'Heidelberg', country: 'Almanya', countrySlug: 'almanya', language: 'Almanca', image: 'city-heidelberg', tagline: 'Almanya’nın en eski üniversite şehri', schools: ['F+U Academy of Languages'], popular: true },
  { slug: 'koln', name: 'Köln', country: 'Almanya', countrySlug: 'almanya', language: 'Almanca', image: 'hum-cologne-cathedral', tagline: 'Ren kıyısında canlı bir şehir', schools: ['Humboldt-Institut Köln'] },
  { slug: 'konstanz', name: 'Konstanz', country: 'Almanya', countrySlug: 'almanya', language: 'Almanca', image: 'hum-constance-boat', tagline: 'Göl kenarında yaz kampı', schools: ['Humboldt-Institut Konstanz'] },
  { slug: 'karlsruhe', name: 'Karlsruhe', country: 'Almanya', countrySlug: 'almanya', language: 'Almanca', image: 'city-karlsruhe', tagline: 'KIT kampüsünde mühendislik okulu', schools: ['Carl Benz School'] },
  // Güney Kore
  { slug: 'seul', name: 'Seul', country: 'Güney Kore', countrySlug: 'guney-kore', language: 'Korece', image: 'city-seoul', tagline: 'Kore’nin en iyi üniversitelerinde Korece', schools: ['Korea University', 'Yonsei', 'Sogang', 'Ewha', 'Seoul National University'], popular: true },
  { slug: 'busan', name: 'Busan', country: 'Güney Kore', countrySlug: 'guney-kore', language: 'Korece', image: 'city-busan', tagline: 'Sahil şehrinde üniversite bünyesinde Korece', schools: ['Busan üniversiteleri'] },
  // Çek Cumhuriyeti
  {
    slug: 'prag',
    name: 'Prag',
    country: 'Çek Cumhuriyeti',
    countrySlug: 'cek-cumhuriyeti',
    language: 'İngilizce / Çekçe',
    image: 'city-prague',
    tagline: 'Avrupa’nın kalbinde İngilizce ve Çekçe üniversite eğitimi',
    schools: ['Hazırlık yılı', 'Charles University', 'ČVUT', 'VŠE', 'ČZU', 'VŠFS'],
    popular: true,
    menuTitle: 'Prag’da üniversite ve hazırlık',
  },
  // Polonya
  {
    slug: 'varsova',
    name: 'Varşova',
    country: 'Polonya',
    countrySlug: 'polonya',
    language: 'İngilizce / Lehçe',
    image: 'city-warsaw',
    tagline: 'Kozminski, Varşova Üniversitesi ve NAWA programları',
    schools: ['Kozminski University', 'Varşova Üniversitesi (POLONICUM)', 'NAWA Summer Courses', 'NAWA SPINAKER'],
    popular: true,
    menuTitle: 'Varşova’da yaz okulu ve akademik programlar',
  },
  {
    slug: 'krakov',
    name: 'Krakov',
    country: 'Polonya',
    countrySlug: 'polonya',
    language: 'İngilizce / Lehçe',
    image: 'city-krakow',
    tagline: 'Jagiellonian Üniversitesi yaz okulu ve tarihi öğrenci şehri',
    schools: ['Jagiellonian Üniversitesi', 'NAWA Summer Courses'],
    menuTitle: 'Krakov’da yaz okulu ve kültür',
  },
  // İngiltere
  { slug: 'londra', name: 'Londra', country: 'İngiltere', countrySlug: 'ingiltere', language: 'İngilizce', image: 'city-london', tagline: 'Farklı kültürlerin buluştuğu başkent', schools: ['LSI London Central', 'LSI London Hampstead'], popular: true },
  { slug: 'cambridge', name: 'Cambridge', country: 'İngiltere', countrySlug: 'ingiltere', language: 'İngilizce', image: 'city-cambridge', tagline: 'Akademik atmosferde İngilizce', schools: ['LSI Cambridge'], popular: true },
  { slug: 'brighton', name: 'Brighton', country: 'İngiltere', countrySlug: 'ingiltere', language: 'İngilizce', image: 'city-brighton', tagline: 'Sahil kasabasında rahat bir yaşam', schools: ['LSI Brighton'] },
  // ABD
  { slug: 'boston', name: 'Boston', country: 'Amerika', countrySlug: 'amerika', language: 'İngilizce', image: 'city-boston', tagline: 'Harvard ve MIT’in şehri', schools: ['LSI Boston'], popular: true },
  { slug: 'new-york', name: 'New York', country: 'Amerika', countrySlug: 'amerika', language: 'İngilizce', image: 'city-new-york', tagline: 'Amerika’nın en hareketli şehrinde İngilizce', schools: ['LSI New York'], popular: true },
  { slug: 'san-diego', name: 'San Diego', country: 'Amerika', countrySlug: 'amerika', language: 'İngilizce', image: 'city-san-diego', tagline: 'Kaliforniya güneşi ve okyanus', schools: ['LSI San Diego'] },
  { slug: 'san-francisco', name: 'San Francisco', country: 'Amerika', countrySlug: 'amerika', language: 'İngilizce', image: 'city-san-francisco', tagline: 'Berkeley’de kampüs hayatı', schools: ['LSI San Francisco / Berkeley'] },
  // Kanada
  { slug: 'toronto', name: 'Toronto', country: 'Kanada', countrySlug: 'kanada', language: 'İngilizce', image: 'city-toronto', tagline: 'Güvenli ve çok kültürlü bir şehir', schools: ['LSI Toronto'] },
  { slug: 'vancouver', name: 'Vancouver', country: 'Kanada', countrySlug: 'kanada', language: 'İngilizce', image: 'city-vancouver', tagline: 'Dağlar ve okyanus arasında', schools: ['LSI Vancouver'] },
  // Avrupa
  { slug: 'zurih', name: 'Zürih', country: 'İsviçre', countrySlug: 'isvicre', language: 'Almanca', image: 'city-zurich', tagline: 'İsviçre’de Almanca eğitimi', schools: ['LSI Zürih'] },
  { slug: 'paris', name: 'Paris', country: 'Fransa', countrySlug: 'fransa', language: 'Fransızca', image: 'city-paris', tagline: 'Fransa’nın başkentinde Fransızca', schools: ['LSI Paris'] },
  // Okyanusya
  { slug: 'brisbane', name: 'Brisbane', country: 'Avustralya', countrySlug: 'avustralya-yeni-zelanda', language: 'İngilizce', image: 'city-brisbane', tagline: 'Avustralya’nın yıl boyu güneşli şehri', schools: ['LSI Brisbane'] },
  { slug: 'auckland', name: 'Auckland', country: 'Yeni Zelanda', countrySlug: 'avustralya-yeni-zelanda', language: 'İngilizce', image: 'city-auckland', tagline: 'Doğanın içinde İngilizce', schools: ['LSI Auckland'] },
];

export type Country = { slug: string; name: string; language: string; image: string; intro: string };
export const countries: Country[] = [
  { slug: 'almanya', name: 'Almanya', language: 'Almanca', image: 'city-heidelberg', intro: 'Köklü dil enstitüleri, yaz kampları ve devlet üniversiteleri.' },
  { slug: 'guney-kore', name: 'Güney Kore', language: 'Korece', image: 'city-seoul', intro: 'Seul ve Busan’daki üniversitelerde dönemlik Korece programları.' },
  { slug: 'cek-cumhuriyeti', name: 'Çek Cumhuriyeti', language: 'İngilizce / Çekçe', image: 'city-prague', intro: 'Prag’da ve köklü Çek üniversitelerinde İngilizce ve Çekçe eğitim, hazırlık programları.' },
  { slug: 'polonya', name: 'Polonya', language: 'İngilizce / Lehçe', image: 'city-warsaw', intro: 'Varşova ve Krakov’da yaz kursları, kredili akademik programlar ve üniversite seçenekleri.' },
  { slug: 'ingiltere', name: 'İngiltere', language: 'İngilizce', image: 'city-london', intro: 'Londra’dan Cambridge’e, İngilizcenin doğduğu ülkede dil eğitimi.' },
  { slug: 'amerika', name: 'Amerika', language: 'İngilizce', image: 'city-new-york', intro: 'Boston, New York ve Kaliforniya’da kampüs hayatı.' },
  { slug: 'kanada', name: 'Kanada', language: 'İngilizce', image: 'city-toronto', intro: 'Güvenli, çok kültürlü ve doğayla iç içe şehirler.' },
  { slug: 'isvicre', name: 'İsviçre', language: 'Almanca', image: 'city-zurich', intro: 'Zürih’te Almanca dil eğitimi.' },
  { slug: 'fransa', name: 'Fransa', language: 'Fransızca', image: 'city-paris', intro: 'Paris’te Fransızca dil eğitimi.' },
  { slug: 'avustralya-yeni-zelanda', name: 'Avustralya & Yeni Zelanda', language: 'İngilizce', image: 'city-auckland', intro: 'Brisbane ve Auckland’da İngilizce dil eğitimi.' },
];

// Avustralya & Yeni Zelanda tek kartta 2 ülke sayılır → toplam 11 ülke
export const countryCount = countries.reduce((sum, c) => sum + (c.slug === 'avustralya-yeni-zelanda' ? 2 : 1), 0);

export const countryTabs = [
  { id: 'popular', label: 'En popüler' },
  { id: 'almanya', label: 'Almanya' },
  { id: 'guney-kore', label: 'Güney Kore' },
  { id: 'cek-cumhuriyeti', label: 'Çek Cumhuriyeti' },
  { id: 'polonya', label: 'Polonya' },
  { id: 'ingiltere', label: 'İngiltere' },
  { id: 'amerika', label: 'Amerika' },
  { id: 'kanada', label: 'Kanada' },
  { id: 'diger', label: 'Diğer' },
];

export const programs = [
  { slug: 'genel-dil-kurslari', title: 'Genel Dil Kursları', age: '16+ yaş', duration: '1–52 hafta', text: 'Her pazartesi başlayan, seviyenize göre İngilizce, Almanca, Fransızca ve Korece kurslar.', image: 'city-new-york' },
  { slug: 'yaz-okullari', title: 'Yaz Okulları & Gençlik Kampları', age: '7–17 yaş', duration: '1–8 hafta', text: 'Konaklama, gözetim ve etkinliklerin dahil olduğu güvenli yaz programları.', image: 'hero-summer-lake' },
  { slug: 'akademik-kamplar', title: 'Akademik Kamplar', age: '15–19 yaş', duration: '5 gün – 4 hafta', text: 'Carl Benz School gibi üniversite kampüslerinde mühendislik, bilim ve araştırma programları.', image: 'hero-engineering' },
  { slug: 'universite-turlari', title: 'Üniversite Oryantasyon Turları', age: '10–12. sınıflar', duration: '8–14 gün', text: '2027 Almanya üniversite turu ve kampüs gezileriyle üniversiteleri yerinde tanıyın.', image: 'city-karlsruhe' },
  { slug: 'yurt-disinda-universite', title: 'Yurt Dışında Lisans & Yüksek Lisans', age: '17+ yaş', duration: 'Lisans & yüksek lisans', text: 'Almanya, Güney Kore, Çekya, Polonya ve İngiltere’de üniversite seçimi ve başvuru danışmanlığı.', image: 'campus-europe-uni' },
  { slug: 'almanyada-universite', title: 'Almanya’da Üniversite', age: '17+ yaş', duration: 'Lisans & yüksek lisans', text: 'Bölüm seçiminden kabule, vizeden yerleşime kadar tüm başvuru sürecinde danışmanlık.', image: 'fu-heidelberg-1' },
  { slug: 'almanyada-lise', title: 'Almanya’da Lise', age: 'Lise öğrencileri', duration: '3 hafta – 11 ay', text: 'Devlet liselerinde aile yanında kalarak kısa ve uzun dönem misafir öğrencilik.', image: 'hum-reimlingen-stairs' },
  { slug: 'birebir-dersler', title: 'Birebir Dersler & Sınav Hazırlık', age: 'Ortaokul – Yetişkin', duration: 'Esnek', text: 'Almanca, İngilizce, İspanyolca, Korece dil eğitimi, sınav hazırlığı ve akademik dersler.', image: 'office-lingurise' },
  { slug: 'kore-korece', title: 'Kore’de Korece', age: 'Lise mezunu+', duration: '10 haftalık dönemler', text: 'Yonsei, Korea University, Sogang, Ewha ve SNU’da D-4 vizesine uygun dönemlik programlar.', image: 'city-seoul' },
];
