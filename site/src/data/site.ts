// Tek kaynak: iletişim, menü, istatistikler, yorumlar, SSS.
// İçerik değişikliği = bu dosyayı düzenle + push → site otomatik güncellenir.
import { countryCount } from './destinations';

export const contact = {
  brand: 'Lingurise International Academy',
  phone: '+90 531 899 95 74',
  phoneHref: 'tel:+905318999574',
  whatsapp: 'https://wa.me/905318999574',
  email: 'info@lingurise.com',
  address: 'Başyapı Konutları, Tekiner Sok. No:4, A Blok D:1, Küçükbakkalköy Mah., 34750 Ataşehir / İstanbul',
  addressShort: 'Ataşehir, İstanbul',
  maps: 'https://maps.google.com/?q=Başyapı+Konutları+Tekiner+Sokak+Ataşehir',
  hours: 'Hafta içi 09:00 – 19:00 · Cumartesi 10:00 – 16:00',
  social: {
    instagram: 'https://www.instagram.com/linguriseacademy',
    facebook: 'https://www.facebook.com/lingurise',
    linkedin: 'https://www.linkedin.com/company/lingurise',
    youtube: 'https://www.youtube.com/@lingurise',
  },
};

export type NavLink = { label: string; href: string; note?: string; icon?: string };
export type MegaColumn = { title: string; links: NavLink[] };
export type NavItem = {
  label: string;
  href: string;
  mega?: { columns: MegaColumn[]; feature?: { title: string; text: string; href: string; image: string } };
};

export const nav: NavItem[] = [
  {
    label: 'Dil Okulları',
    href: '/dil-okullari/',
    mega: {
      columns: [
        {
          title: 'Öncelikli Ülkeler',
          links: [
            { label: 'Almanya', href: '/dil-okullari/almanya/', note: 'Berlin · Münih · Heidelberg · Köln · Konstanz' },
            { label: 'Güney Kore', href: '/dil-okullari/guney-kore/', note: 'Seul · Busan · Korece' },
            { label: 'Çek Cumhuriyeti', href: '/dil-okullari/cek-cumhuriyeti/', note: 'Prag · İngilizce & Çekçe üniversite' },
            { label: 'Polonya', href: '/dil-okullari/polonya/', note: 'Varşova · Krakov · Yaz okulları' },
          ],
        },
        {
          title: 'İngilizce',
          links: [
            { label: 'İngiltere', href: '/dil-okullari/ingiltere/', note: 'Londra · Cambridge · Brighton' },
            { label: 'Amerika', href: '/dil-okullari/amerika/', note: 'Boston · New York · San Diego · San Francisco' },
            { label: 'Kanada', href: '/dil-okullari/kanada/', note: 'Toronto · Vancouver' },
            { label: 'Avustralya & Yeni Zelanda', href: '/dil-okullari/avustralya-yeni-zelanda/', note: 'Brisbane · Auckland' },
          ],
        },
        {
          title: 'Diğer Avrupa',
          links: [
            { label: 'İsviçre', href: '/dil-okullari/isvicre/', note: 'Zürih' },
            { label: 'Fransa', href: '/dil-okullari/fransa/', note: 'Paris' },
          ],
        },
      ],
      feature: {
        title: 'Kore’de Korece',
        text: 'Seul ve Busan’ın köklü üniversitelerinde dönemlik Korece programları.',
        href: '/dil-okullari/guney-kore/',
        image: 'city-seoul',
      },
    },
  },
  {
    label: 'Programlar',
    href: '/programlar/',
    mega: {
      columns: [
        {
          title: 'Dil eğitimi',
          links: [
            { icon: 'book', label: 'Genel Dil Kursları', href: '/programlar/genel-dil-kurslari/', note: '16+ yaş, her pazartesi başlangıç' },
            { icon: 'globe', label: 'Yaz Okulları & Gençlik Kampları', href: '/programlar/yaz-okullari/', note: '7–17 yaş, konaklama dahil' },
            { icon: 'family', label: 'Birebir Dersler & Sınav Hazırlık', href: '/programlar/birebir-dersler/', note: 'Dil, sınav hazırlığı ve akademik dersler' },
          ],
        },
        {
          title: 'Akademik',
          links: [
            { icon: 'globe', label: 'Yurt Dışında Üniversite', href: '/programlar/yurt-disinda-universite/', note: '5 ülkede lisans & yüksek lisans' },
            { icon: 'cap', label: 'Akademik Kamplar', href: '/programlar/akademik-kamplar/', note: 'Mühendislik, araştırma, bilim' },
            { icon: 'map', label: 'Üniversite Oryantasyon Turları', href: '/programlar/universite-turlari/', note: '2027 Almanya kampüs turu' },
            { icon: 'home', label: 'Almanya’da Lise', href: '/programlar/almanyada-lise/', note: 'Kısa ve uzun dönem devlet liseleri' },
            { icon: 'shield', label: 'Almanya’da Üniversite', href: '/programlar/almanyada-universite/', note: 'Başvuru, Studienkolleg, yerleşim' },
          ],
        },
      ],
    },
  },
  { label: 'Hakkımızda', href: '/hakkimizda/' },
  { label: 'Blog', href: '/blog/' },
  { label: 'İletişim', href: '/iletisim/' },
];

export const stats = [
  { value: 33, suffix: '+', label: 'yıllık eğitim deneyimi', icon: 'chalkboard-teacher', tone: 'violet' },
  { value: 1500, suffix: '+', label: 'yurt dışına uğurladığımız öğrenci', icon: 'airplane-tilt', tone: 'pink' },
  { value: 45, suffix: '+', label: 'okul ve kampüs seçeneği', icon: 'buildings', tone: 'green' },
  { value: countryCount, suffix: '', label: 'ülkede eğitim fırsatı', icon: 'globe-hemisphere-west', tone: 'blue' },
];

export type Testimonial = { name: string; role: string; text: string; program?: string; title: string };
// Eski sitedeki gerçek veli / öğrenci yorumları (metinler korunmuş, yalnızca imla düzeltildi).
export const testimonials: Testimonial[] = [
  {
    name: 'Ece Azra Aktürk',
    title: 'İstediğim üniversiteden kabul aldım.',
    role: 'Öğrenci',
    program: 'Almanya’da Üniversite',
    text: 'Almanya’ya yönelmeye oldukça geç karar vermiş olmama rağmen, Serpil Hanım’ın yönlendirmeleri ve bilgisi sayesinde istediğim üniversiteden ve birçok üniversiteden kabul aldım. Başvuru, dil yeterlilik belgesi, vize ve konaklama gibi karmaşık görünen tüm aşamalarda bana yol gösterdi. Motivasyonumu kaybettiğim anlarda verdiği moral desteği sayesinde süreci başarıyla tamamladım.',
  },
  {
    name: 'Zehra Yücel',
    title: 'Gönül rahatlığıyla tavsiye ederim.',
    role: 'Veli',
    program: 'Almanya Yaz Okulu',
    text: 'Almanya yaz okulu sürecinde bize rehberlik eden Lingurise’den son derece memnun kaldım. Kayıt aşamasından programın sonuna kadar her adımda sabırlı, ilgili ve yönlendirici bir yaklaşım sergilediler. Tüm sorularımıza hızlı ve açıklayıcı cevaplar verdiler. Gönül rahatlığıyla tavsiye ederim.',
  },
  {
    name: 'Alper Kızıltoprak',
    title: 'Münih’te başarılı bir yaz okulu organize etti.',
    role: 'Veli',
    program: 'Münih Yaz Okulu',
    text: 'Yaz dönemi için bize Münih’te başarılı bir yaz okulu organize etti ve oğlumun dil becerilerini özellikle pratik anlamda geliştirmesine çok yardımcı oldu. Sadece ders veren bir öğretmenden öte, oğlumuzun akademik gelişimini önemseyen bir eğitimciyle çalışıyor olmak büyük bir şans.',
  },
  {
    name: 'Sezen Baskıncı',
    title: 'Her an bizi bilgilendirdi.',
    role: 'Veli',
    program: 'Yaz Okulu',
    text: 'Geçen yıl o kadar fayda sağladık ki bu sene oğlum benden önce tüm planlamalarını Serpil Hocamız ile yapmıştı. Uçağın kalkışı, inişi, yemekler, dersler… Her an bizi bilgilendirdi. Profesyonelliğin ötesinde, sevgiyle çocuklara dokunması kalben tebrik etmemize vesile oluyor.',
  },
  {
    name: 'Ali Atadan',
    title: 'Heidelberg herkesin yaşamak isteyeceği bir şehir.',
    role: 'Öğrenci',
    program: 'F+U Heidelberg',
    text: 'Heidelberg herkesin yaşamak isteyeceği bir şehir. Okul hem Almancayı öğretirken esnek programıyla kurs dışında kendi hayatını yaşama imkânı tanıyor hem de adeta üniversite hayatına hazırlıyor. Güçlü bağlar kurabileceğiniz birçok arkadaş ediniyor, özgürlüğün tadını çıkarıyorsunuz.',
  },
];

export const steps = [
  { title: 'İlk görüşme', image: 'step-ilk-gorusme', pos: 'center 50%', text: 'Hedefinizi, bütçenizi ve takviminizi dinliyoruz. Size uygun ülkeyi, okulu ve programı birlikte belirliyoruz.' },
  { title: 'Kayıt ve kabul', image: 'office-lingurise', pos: 'center 56%', text: 'Başvuru belgelerinizi eksiksiz hazırlıyor, okula iletiyor ve kabul mektubunuzu takip ediyoruz.' },
  { title: 'Vize dosyası', image: 'step-vize', pos: 'center 50%', text: 'Dosyanızı ülkenin vize şartlarına göre hazırlıyoruz. Randevu ve mülakat sürecinde de yanınızdayız.' },
  { title: 'Yola çıkmadan önce', image: 'step-yolculuk', pos: 'center 55%', text: 'Uçuş, havalimanı transferi ve konaklama gibi ayrıntıları sizin için planlıyoruz.' },
  { title: 'Eğitim boyunca', image: 'step-egitim', pos: 'center 55%', text: 'İlk günden itibaren okulla iletişimde kalıyor, ailelere düzenli bilgi veriyoruz.' },
  { title: 'Sonraki adım', image: 'step-sonraki-adim', pos: 'center 45%', text: 'Üniversite, staj ya da yüksek lisans aşamalarında da danışmanlığımız sürüyor.' },
];

export const whyUs = [
  { icon: 'founder', title: '33 yıllık eğitimci', text: 'Koç Okulları, Yeditepe ve Bilfen’de görev yapmış kurucumuz, sınav sistemlerini yakından tanır.' },
  { icon: 'map', title: 'Kişiye özel plan', text: 'Hazır paketler yerine dil seviyenize, bütçenize ve hedefinize göre bir plan hazırlıyoruz.' },
  { icon: 'shield', title: 'Şeffaf süreç', text: 'Okul ücretleri, takvimler ve şartlar en başından açıktır. Gerçekçi olmayan vaatler vermiyoruz.' },
  { icon: 'family', title: 'Ailelerle yakın iletişim', text: 'Çocuğunuz yurt dışındayken uçuştan derslere kadar her aşamada düzenli bilgi veriyoruz.' },
  { icon: 'cap', title: 'Akademik uzmanlık', text: 'IB, TELC, DSD, Goethe, SAT ve TestDaF sınavlarında yıllara dayanan birikime sahibiz.' },
  { icon: 'globe', title: 'Çalıştığımız okullar', text: 'LSI, Humboldt-Institut, F+U Heidelberg ve Kore’nin önde gelen üniversiteleriyle çalışıyoruz.' },
];

export const faqs = [
  {
    q: 'Danışmanlık hizmetiniz ücretli mi?',
    a: 'İlk görüşme ve program önerisi tamamen ücretsizdir. Dil okulu kayıtlarında okul fiyatları değişmez; Almanya üniversite başvurusu gibi kapsamlı hizmetlerde ise ücret baştan şeffaf şekilde paylaşılır.',
  },
  {
    q: 'Kaç hafta önceden başvuru yapmalıyım?',
    a: 'Vize gerekmeyen kısa programlar için 4–6 hafta yeterli olabilir. Vize gerektiren programlarda ve yaz okullarında 3–4 ay önce başlamanızı öneririz. Kore üniversitelerinde başvurular dönem başlangıcından yaklaşık 3–4 ay önce kapanır.',
  },
  {
    q: 'Hangi yaş grupları için program var?',
    a: '7–17 yaş için konaklamalı yaz okulları ve gençlik kampları, 16 yaş üstü için genel ve sınav hazırlık kursları, lise mezunları için üniversite öncesi programlar ve yetişkinler için yönetici kursları bulunur.',
  },
  {
    q: 'Vize sürecinde destek veriyor musunuz?',
    a: 'Evet. Belge listesinin hazırlanmasından randevuya ve mülakat provasına kadar destek veriyoruz. Vize kararı ilgili konsolosluğa aittir; bu nedenle hiçbir zaman “vize garantisi” vermeyiz.',
  },
  {
    q: 'Konaklama seçenekleri nelerdir?',
    a: 'Okula göre aile yanı (homestay), okul yurdu, öğrenci rezidansı veya paylaşımlı daire seçenekleri sunulur. Gençlik kamplarında konaklama, yemek ve gözetim programa dahildir.',
  },
  {
    q: 'Yurt dışında bir sorun yaşarsam ne olur?',
    a: 'Partner okulların 7/24 acil hattı vardır; biz de eğitim süresince sizinle ve ailenizle iletişimde kalırız. Gençlik programlarında aileler düzenli olarak bilgilendirilir.',
  },
];
