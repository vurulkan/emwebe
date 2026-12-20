# M7 · Çok dilli site ve portal

> **Sürüyor · 21 Aralık 2026** — M7.1–M7.5 dev ortamında kabul edildi. Dev sunucusunda altı dil açık (`EMWEBE_LANGUAGES=en,tr,lv,pl,sk,el`).
>
> **Planlandı** — Kullanıcı altı dil, site ve portal çevirisi, eksik çeviride etiketli İngilizce ve dil ön ekli adresler kararını verdi. Yalnız dev ortamında uygulanır. Kutular dev kabulünden sonra işaretlenir.

[Durum kaydı](status.md) · [M4 · Açık arşiv](M4-genel-site.md) · [M6 · Bakım, raporlama ve devir](M6-bakim-arsiv.md)

**Hedef** — Ziyaretçi ve öğretmen siteyi ve portalı kendi dilinde kullanır. Her yazının çevirisi ayrı onaylanır.

**Kararlar (21.12.2026)**

| Konu | Karar |
|---|---|
| Diller | İngilizce (`en`), Türkçe (`tr`), Letonca (`lv`), Lehçe (`pl`), Slovakça (`sk`), Yunanca (`el`). Her biri yapılandırmadan açılıp kapanır. Varsayılan ve kaynak dil İngilizce. |
| Kapsam | Ziyaretçi sitesi ve öğretmen/yönetici portalı birlikte çevrilir. Portal dili kullanıcının tercihidir. |
| Dil seçimi | Site ve portal ilk girişte tarayıcı diliyle açılır (dil açıksa; değilse İngilizce). Üstte arayüze uygun bir dil seçici her zaman bulunur. Seçim hatırlanır: ziyaretçide çerezle, giriş yapmış kullanıcıda hesabında. Hatırlanan seçim tarayıcı dilinin önüne geçer. |
| Eksik çeviri | Ziyaretçinin dilinde çevirisi olmayan yazı İngilizcesiyle gösterilir (örneğin Yunanca seçen kişi Yunancası olmayan kaynağın İngilizcesini görür). Kartta "English" etiketi görünür ve yazı İngilizce açılır. |
| İngilizce zorunlu | İngilizce projenin varsayılan dilidir. Her kaynak önce İngilizce girilir; İngilizce sürüm olmadan kaynak onaya gönderilemez. Çeviriler sonradan eklenir. Bu yüzden eksik çeviride her zaman İngilizceye düşülebilir. |
| İçerik girişi | Her kaynak türü (etkinlik, haber, kılavuz, kurs, Padlet) baştan birden fazla dilde girilebilecek şekilde tasarlanır. Portal tarafı sade, karmaşık olmayan ve iyi bir arayüzle kodlanır. |
| Adres | İngilizce kökte kalır. Diğer diller ön ek alır: `/tr/activities/...`, `/lv/news/...`. `?lang=tr` eski bağlantıları yönlendirilir. |
| Yazı tipi | Başlıklar M PLUS Rounded 1c, gövde Nunito (Yunanca M PLUS'tan). Beş dilin harfleri 21.12.2026'da ölçüldü. |

**Ön koşul** — M4 dil altyapısı (çeviri grupları, dil bazında onay ve sayaç).

## Altyapı

- [x] **M7.1** `EMWEBE_TURKISH` yerine yapılandırmadan okunan dil listesi (`EMWEBE_LANGUAGES=en,tr,lv,pl,sk,el`). Dil kodu, kendi dilindeki adı ve yön bilgisi tek yerde tutulur. Kodda İngilizce/Türkçe varsayan yerler (doğrulama, "öteki dil" mantığı, medya sorgusu, bakım raporu, rehber, editör, liste filtresi) listeye bağlanır. Tek dil açıkken seçiciler gizli kalır. Testler altı dile genişler.
  - *Kabul:* `config/app.php` `locales` ve `languages`, `App\Language`. `EMWEBE_TURKISH=true` eski kurulumlarda `en,tr` sayılır. Çeviri bağlantısı `/portal/new?translate={id}&lang={kod}`; editör her açık dil için bir kod gösterir. Envanter İngilizce yazı için her eksik dili, çeviri için yalnız İngilizceyi denetler. PHPUnit `EMWEBE_LANGUAGES=en` ile çalışır; dil testleri kendi listesini açar. Dev (30946fe ve sonrası): 52 test, 2053 doğrulama.
- [x] **M7.2** Dil ön ekli adresler, doğru `<html lang>`, her sayfada diğer dillerdeki karşılıklara `hreflang` bağlantıları. `?lang=tr` kalıcı yönlendirme alır. Hatırlanan seçim yoksa site ve portal tarayıcı diliyle açılır. Kural: dil ön eki olmayan sayfaya ilk girişte yönlendir; ön ekli bir adres (paylaşılan bağlantı) her zaman kendi dilinde açılır, yönlendirilmez. Arama motoru tarayıcıları yönlendirilmez.
  - *Kabul:* Her yazının tek adresi var: dil öneki yazının dilidir (`/tr/activities/...`); yanlış önek 301 ile doğru adrese gider. Ön eksiz İngilizce yazı, ziyaretçinin dilindeki yayımlanmış çeviriye 302 ile gider; çeviri yoksa İngilizce açılır. Seçim düz `emwebe_lang` çerezinde (yalnız dil kodu). Portal ön eksiz kalır (kullanıcı kararı); portalın dili M7.4 ile gelir, o zamana kadar `lang="en"`. Geçici dil bağlantıları başlığın altında; tasarımı M7.8. Chrome: Türkçe tarayıcı `/` → `/tr`, `sk` → `/sk`, Googlebot yönlendirilmez, English seçimi `/#news` bölümünü korur ve hatırlanır. Dev (30946fe ve sonrası): 52 test, 2053 doğrulama.

**Ara kontrol** — Dil listesi `en,tr` iken bugünkü davranış aynen korunur; `en` tek başına iken hiçbir seçici görünmez.

## Arayüz çevirisi

- [x] **M7.3** Ziyaretçi sitesi metinleri Laravel `lang/{dil}.json` sözlüklerine taşınır. `paper.js` ve `examples.js` metinleri sunucudan gelen sözlükle beslenir. Tarih ve sayı biçimleri dile göre.
  - *Kabul:* `lang/{tr,lv,pl,sk,el}.json` içinde 121 ziyaretçi metni; JS `L()` ile aynı sözlüğü okur, prototip İngilizce kalır. Ülke, konu ve okul odak adları da çevrildi. Bir test her anahtarı ve `:yer tutucu`yu beş sözlükte denetler. Çeviriler kullanıcının isteğiyle Claude taslağıdır; kurum onayı M7.5 CSV akışında. Ziyaretçi sitesinde tarih gösterilmiyor; sayılar küçük tam sayı (yaş, dakika, KB), ayrı biçimlendirme gerekmedi. 1440, 1024 ve 390 pikselde altı dilde ana sayfa, Activities, News ve Partners yatay taşma göstermedi. Dev (30946fe ve sonrası): 52 test, 2053 doğrulama.
- [x] **M7.4** Portal metinleri (menü, editör, kütüphane, kişiler, ayarlar, bakım, rehber, e-postalar, doğrulama iletileri) aynı sözlüklere taşınır. Kullanıcı Account ekranında portal dilini seçer. Davet ve karar e-postaları alıcının dilinde gider.
  - *Kabul:* Sözlüklerde 637 anahtar (121 ziyaretçi + portal). `lang/{dil}/validation.php` ve `passwords.php` paketsiz, elle yazıldı. `users.locale` (13. migration); dil Account'ta seçilir, giriş, şifre unutma, sıfırlama ve doğrulama sayfalarında `?lang=` bağlantılarıyla değişir, portal menüsünde seçici yok. Portal dili sırası: hesap dili, hatırlanan çerez, tarayıcı dili. Davet formunda dil seçilir; seçilmezse işaretlenen ilk okulun ülke dili (gr → el), yönetici davetinde İngilizce. Karar e-postası, giriş kodu, şifre bağlantısı ve bakım hatırlatması alıcının dilinde. CSV sütunları, bakım kayıt kodları ve /install İngilizce kaldı (kullanıcı kararı). `tests/lang-keys.php` kaynaktaki her `__()`, `L()` ve `rich()` anahtarını çıkarır; test beş sözlükte anahtar, yer tutucu ve `<strong>` sayısını denetler. Chrome'da yönetici hesabıyla altı dil × 1440/390 pikselde sekiz portal ekranı ve giriş sayfası yatay taşma göstermedi; kalan iki İngilizce metin (People başlığı, kullanılamayan ek) düzeltildi. Çeviriler Claude taslağı. Dev (3ae9eee, bfde747): 54 test, 10577 doğrulama.
- [x] **M7.5** Sözlükler yöneticinin CSV olarak indirip yükleyebileceği biçimde dışa ve içe aktarılır. Eksik anahtar İngilizceye düşer ve raporda listelenir. Çeviriyi kim yapacağı kurumla netleşir (başvuruya göre çeviri koordinasyonu Piešťany okulunda).
  - *Kabul (kullanıcı kararları 21.12.2026):* Kurumun çevirileri `translations` tablosunda tutulur ve `lang/{dil}.json` taslağının önüne geçer (sözlük okuyucusu `App\DictionaryLoader`); kod güncellemesi kurum çevirisini silmez, hostingde dosya yazma gerekmez. Portalda Settings yanında **Translations** ekranı: dil başına Eksik / Gözden geçirilmedi / Onay bekliyor / Gözden geçirildi sayıları, süzme ve arama, her metnin İngilizcesi, nerede göründüğü (`lang/places.json`) ve çeviri kutusu. Taslak metinler görünmeye devam eder; "Kontrol edildi" işareti veya kurumdan gelen metin onları gözden geçirilmiş sayar. CSV dil başına bir dosya (`emwebe-sk.csv`: English, Translation, Status, Where), UTF-8 BOM ve noktalı virgül (ortak ülkelerdeki Excel düzeni); yükleme virgül, noktalı virgül ve sekmeyi kabul eder, bilinmeyen satırı ve hatalı satırı atlayıp sayar. Yeni rol **Site translator** (yazı çevirmeni Translator'dan ayrı, kullanıcı kararı): davette atanan dilleri düzenler, değişikliği yönetici onayına düşer; portalda yalnız Translations ve Account görür. Güvenlik: yer tutucu ve `<strong>`/`<em>` İngilizcedeki gibi kalmalı; `<`, `>` ve düz tırnak İngilizcede yoksa reddedilir (metinler HTML ve JS şablonlarına girer). Doğrulama iletileri (`validation.php`) CSV'ye girmez. Chrome'da yönetici hesabıyla altı dil × 1440/390 pikselde Translations ve People taşmasız; telefonda özet tablosu kendi kutusunda yatay kayar. Site translator akışı dev'de yalnız testlerle denendi (kalıcı veritabanına hesap açılmadı). Dev (b6cc1c9, 79c8236): 60 test, 11489 doğrulama.

## İçerik ve ziyaretçi

- [ ] **M7.6** Çok dilli giriş her kaynak türünde birinci sınıf olur. Editörün üstünde dil sekmeleri (İngilizce, Türkçe, ...) ve her sekmede durum rozeti (boş, taslak, incelemede, yayında). Öğretmen İngilizceyle başlar (zorunlu), "+ Add language" ile diğer dilleri aynı ekranda veya sonra ekler. Fotoğraf, video, dosya, konu, yaş, süre gibi dilden bağımsız alanlar bir kez girilir ve tüm dillerde ortaktır; yalnız metinler dile göre değişir. Çeviri yazarken diğer dilin metni yanda referans olarak görülebilir. Eksik çeviri ilk dilin yayınını engellemez, her dil ayrı onaylanır. Liste ve onay kuyruğunda dil rozeti ve filtresi. Bakım raporu eksik çevirileri dil bazında verir. Arayüz sade kalmalı: tek dil açıkken sekmeler görünmez.
  - *Kararlar (kullanıcı, 20.12.2026):* **İngilizce iskelet:** çeviri İngilizcenin blok sırasını izler; medya, galeri ve bağlantı blokları ile kapak, konu, yaş, süre, sıra, Padlet adresi ve ilgili etkinlikler ortak ve kilitlidir; yalnız başlık ve metin blokları (ve etkinlikte malzeme/uyarlama) çevrilir. **Onaylı hali kalır:** ortak alanlar çeviri kaydedilirken İngilizcenin son halinden kopyalanır; İngilizce sonra değişirse yayındaki çeviri onaylı haliyle kalır ve "Güncellenmeli" sayılır (çevirinin dayandığı İngilizce sürüm saklanır, M7.10 bunu kullanır). **Sekme = o dilin sayfası:** sekme o dilin editörünü açar, kaydedilmemiş değişiklikte uyarır; her dil ayrı kaydedilir ve ayrı onaylanır. **Yetki:** yazının okulundaki her öğretmen çeviri ekler ve düzenler; Translator rolü M7.10'da. **Referans:** her metin kutusunun yanında İngilizcesi salt okunur (telefonda üstte katlanır). **Sıra:** çeviri İngilizce yayımlanmadan başlanabilir ve onaya gönderilebilir, ama İngilizce yayımlanmadan yayımlanamaz. **Eski çeviriler:** yayındaki hali bozulmaz; editörde ilk açılışta iskelete geçer, eski metinler sırayla yerleşir, eşleşmeyen metin uyarıyla altta gösterilir; veritabanına toplu dokunulmaz.
- [ ] **M7.7** Ziyaretçi listelerinde seçili dil önce, çevirisi olmayan yazılar "English" etiketiyle gelir. Ana sayfa seçiminde aynı yazının çevirileri tek kart sayılır. Arama seçili dilde ve İngilizcede çalışır.
- [ ] **M7.8** Üst kısımda kendi dil adlarıyla dil seçici (masaüstü ve mobil menü).

- [ ] **M7.10** "To translate" listesi: çevirmenin (ve yöneticinin) portaldaki yapılacaklar ekranı. İki tür satır gösterir: çevirisi olmayan diller (`A garden we grow together · İstanbul · Eksik: TR LV PL SK EL`) ve İngilizcesi çeviriden sonra değiştiği için eski kalan diller (`A circle of calm · Katerini · Güncellenmeli: EL`). Satırdaki dil rozetine tıklamak yazıyı o dilin sekmesi açık olarak editörde açar; İngilizce metin yanda referans olarak görünür. Çeviri yayımlanınca rozet listeden kalkar. Üstte dil filtresi vardır (örneğin yalnız SK). Çevirmenin portal açılış ekranıdır; yöneticide de eksik çevirileri görmek için kullanılır.

## Kabul

- [ ] **M7.9** Altı dilde herkese açık sayfalar ve portal 1440, 1024 ve 390 pikselde taşma ve hizalama denetiminden geçer. Yunanca ve Lehçe gibi uzun metin üreten dillerde düğme, menü ve kartlar ölçülür. Ekran okuyucuyla dil değişimi (`lang`) denenir. Hosting paketi provası tekrarlanır.

## Açık sorular

- **Çevirmen rolü (karar 21.12.2026).** Yeni bir "Translator" rolü. Dil ataması yok: çevirmen tüm okulların bütün kaynaklarının İngilizce dışındaki dil sürümlerini ekler ve düzenler. İngilizce metni ve dillerde ortak alanları (medya, konu, yaş, süre) değiştiremez, yeni kaynak açamaz. Portalda "To translate" listesi (M7.10) çevirisi eksik veya İngilizcesi sonradan değişmiş kaynakları gösterir. Arayüz sözlüğü bu rolde değil: onun için ayrı **Site translator** rolü var (M7.5, kullanıcı kararı). Öğretmenler kendi okullarının kaynaklarını çevirmeye devam eder. Varsayılan: çeviri, öğretmen yazılarındaki gibi yönetici onayına gider (mevcut akış); gerekirse sonra değiştirilir.
- **Arayüz çevirmenleri.** Kim çevirecek ve onaylayacak, kurumla netleşmeli.

## Tamamlanma ölçütü

Ziyaretçi altı dilde siteyi gezer, eksik çeviriyi etiketiyle görür ve bağlantıyı paylaştığında aynı dil açılır. Öğretmen portalı kendi dilinde kullanır ve bir yazıya çeviri ekler; yönetici her dili ayrı onaylar. Kurumdan gelen arayüz çevirileri CSV ile yüklenir.
