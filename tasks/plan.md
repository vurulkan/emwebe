# EmWeBe · Uygulama ve teslim planı

[Güncel durum ve sıradaki iş](../milestones/status.md) · [Aşama dosyaları](todo.md)

**Seçilen tasarım** Impeccable çizimli tasarımdır. İlk sürümün başarı ölçütü, bir öğretmenin telefondan etkinlik göndermesi, bir yöneticinin aynı sürümü inceleyip yayımlaması ve bir ailenin giriş yapmadan bu etkinliği bulup yazdırabilmesi.

Bu belge üretim uygulamasının planıdır. Mevcut HTML örnekleri yerelde çalışır. [Laravel uygulamasında](../README.md) oturum, sürümlü metin yayını ve yönetim kuyruğu çalışıyor. M3 okul kütüphanesi, medya blokları, izin denetimi ve güvenlik taraması geliştirme sunucusunda çalışıyor. İş sırası [görev listesinde](todo.md), kullanıcılar ve başvuru kapsamı [ürün belgesinde](../PRODUCT.md), görsel kurallar [tasarım rehberinde](../DESIGN.md).

## Sayfalar ve yetkiler

| Alan | Kullanıcı ne yapar? |
|---|---|
| Ana sayfa | Ülkelere dengeli dağıtılan en fazla altı rastgele etkinliği görür. Shuffle ile seçkiyi yeniler. |
| Proje | Amaçları, çalışma takvimini, duyuruları ve sonuçları okur. |
| Etkinlikler | Sözcük, konu, ülke, yaş grubu ve süreyle arar. Ayrıntıda adımları, uyarlamayı, galeriyi ve videoları görür. İsterse yazdırır. |
| Okullar | Beş ülkedeki altı okulun sayfalarına ve yayımladıkları içeriklere ulaşır. |
| News | Fotoğraf ve videolu ziyaret haberlerini okur. Haberin altında ilgili etkinliklere geçer. |
| Resources | Teacher guidebook, 36-hour teacher course ve Two Padlet collections kendi kart arşivlerine gider. Her birinin arama ve ülke filtresi vardır. İndirilebilir materyalin dili, boyutu ve türü görünür. |
| Alt bilgi | Kurumsal iletişim, içerik kaldırma başvurusu, erişilebilirlik, gizlilik ve doğrulanmış Erasmus+ görünürlük bilgileri bulunur. |
| Ortak paneli | Kişisel hesabıyla kendi gönderilerini görür, oluşturur, düzenler, önizler, incelemeye gönderir ve geri bildirim alır. Okulun medya kütüphanesini kullanır. |
| Yönetici | Tüm okulları, davetleri, çevirileri ve gönderileri yönetir. Düzeltir, gerekçeyle iade eder, yayımlar, yayından kaldırır ve geçmişi görür. |

Üyelik davetle açılır. Her görevlinin ayrı hesabı olur. Okul üyeliği kapsamı belirler. Bir ülke sorumlusuna gerekirse iki okul atanabilir. Tek okul varsa okul seçimi otomatik yapılır. Birden fazla okul varsa seçim yalnız yetkili okullardan yapılır. Başka bir yazarın taslağını değiştirmek için ek yetki gerekir. Yönetici rolü birden çok hesaba atanabilir. Son etkin yönetici devre dışı bırakılamaz.

## İçerik ve yayın kuralları

**Tam sayfa Partner Portal.** Yerel örnek giriş adresi index.html#portal. Laravel uygulamasında giriş /login, öğretmen listesi ve yönetici kuyruğu /portal, yönetici tüm gönderiler listesi /portal?all=1, yeni kayıt /portal/new, düzenleme /portal/posts/{id}, önizleme /portal/posts/{id}/preview, okul kütüphanesi /portal/library ve kullanıcı yönetimi /people adreslerindedir. Her istekte oturum ve yetki doğrula. Rolü kişisel hesaptan al. Örnek hesap, rol seçimi ve demo parolasını canlı uygulamaya taşıma. Öğretmeni kendi yazılarına, yöneticiyi inceleme kuyruğuna yönlendir. Oturum sonrası ekranlarda panelin gezinme menüsünü koru.

**Öğretmen hesapları ve geri bildirim.** Aynı ülkede ve aynı okulda çok sayıda öğretmen ayrı hesap kullanabilir. “My posts” sorgusu oturumdaki yazarın kimliği ve etkin okul üyelikleriyle sınırlıdır. Okul üyeliği başka bir yazarın taslağını açma veya değiştirme hakkı vermez. Ziyaretçi yorumları beş türde de kapalıdır. Genel yorum API'si, formu veya sayacı oluşturma. İnceleme gerekçelerini yalnız yazara ve yetkili yöneticilere göster.

**Blok editörü.** M2'de metin bloklarını, M3'te görsel, galeri, yüklenmiş video, YouTube ve belge bloklarını bağla. Her sürümün gövdesi sıralı bloklar içerir. Her blokta kimlik, tür ve o türe özgü doğrulanmış alanlar bulunur. Medya blokları dosya kimliklerine başvurur. Dosya erişimini hem kayıtta hem yayında kontrol et. Kapak seçimi ve metin içi konum birbirinden bağımsızdır. Bir öğretmen iki paragraf arasına medya ekleyebilmeli. Taslak, önizleme, yönetici incelemesi ve ziyaretçi görünümü aynı sırayı korumalı.

**Tam sayfa ayrıntı.** Beş türde de kart gerçek bir bağlantıdır. Yerel prototipte örnek adresler index.html#activities/3, #guidebook/10, #course/13, #padlet/16 ve #news/18 biçimindedir. Laravel uygulamasında sırasıyla /activities/{slug}, /resources/guidebook/{slug}, /resources/course/{slug}, /resources/padlet/{slug} ve /news/{slug} yollarını kullan. Her adres doğrudan açılmalı, yeni sekmede ve yenileme sonrasında çalışmalı. Dil etkinleşirse dil öneki ve eski bağlantı yönlendirmeleri ekle. Yalnız onaylanmış sürümü göster. Taslak, kaldırılmış veya bulunamayan içerikte özel verileri açığa çıkarmayan bir 404 sayfası sun.

Okuma ekranı sitedeki standart üst ve alt menüleri korur. Metin, fotoğraf galerisi, video, YouTube ve dosyalar sayfa içinde okunur. Kaynak bağlantıları ve ilgili etkinlikler gerçek bağlantılardır. Tarayıcı geçmişinde arama, filtre, rastgele seçim, odak ve kaydırma konumunu koru. Doğrudan açılan bağlantıda geri dönüş hedefi ilgili arşivdir. Panel önizlemesi herkese açık bir adres oluşturmaz.

**Medya bölümleri.** Beş detay sayfasında ve panel önizlemesinde aynı bileşeni kullan. Görüntülenen sürümün kapağını ve sıralı bloklarını tara. İzin verilen ekleri medya kimliğine, YouTube bağlantılarını video kimliğine göre tekilleştir. Gövdedeki yerlerini koruyarak Photo gallery, Video gallery ve Files bölümlerini oluştur. Boş bölümleri atla. Haberlerde medya sonrasında Browse News, ardından ayırıcı ve varsa Related activities kartları gelir. Yalnız fotoğraf büyütmede modal aç. [Gezinme ve odak kuralları](../DESIGN.md) ile [M4.4 kabul kontrolünü](../milestones/M4-genel-site.md) uygula.

**Çok sayıda etkinlik içinden seçim.** Prototip tarayıcıdaki yayınlarda arar. Üretimde yalnız haber editöründe sunucu taraflı arama ve sayfalama kullan. Başlık, ülke, şehir ve kategori alanlarını ara. Yazarken kısa bir beklemeden sonra istek gönder, eski yanıtların yeni sonuçları ezmesini önle. Sabit sıralamayla beş sonuç getir. Yayımlanmış etkinlik kimliklerini seçim sırasıyla ayrı tut, kayıtta ve onayda doğrula. Sonuç bulunamadığında, yükleme hatasında ve tekrar denemede seçimleri koru.

**Kademeli görünüm.** İlk ekrandaki ana görsel önceliklidir. Alt görsellerde yerel lazy loading, video için ön yükleme sınırı ve okuma alanında boyut rezervi kullan. IntersectionObserver ile görünür olan bölümü bir kez canlandır ve izlemeyi bırak. Sayfa değiştiğinde eski gözlemciyi temizle. Metni animasyon kodunun çalışmasına bağımlı kılma. Geri dönüşte ve prefers-reduced-motion etkin olduğunda giriş hareketini atla.

**Ana sayfa seçimi.** Önce etkinlik türü, yayımlanmış sürüm, etkin dil, konu ve ülke koşullarını uygula. Her etkinliği yalnız bir kez al. Ülkeye göre grupla. Her turda dolu ülkeleri yeniden karıştır, sırayla her birinden rastgele bir kaydı tekrarsız al. Altıya ulaşınca dur ve gösterim sırasını karıştır. Örneğin beş ülkede de yeterli kayıt varsa altıncı yer için her ülkenin şansı eşittir. Tek ülke filtresinde o ülkeden altıya kadar kayıt göster. Veri azsa kart çoğaltma. Shuffle filtreleri korur. Bu yöntem gösterim başına denge sağlar, uzun vadeli sabit kota taahhüdü vermez. Arşivde tüm onaylı kayıtlar kararlı sırada listelenir.

**Tek editör.** Activity için kategori, süre, malzeme ve uyarlama ekle. News post için çoklu etkinlik seçicisi aç. Her okul başka okulların da yayımlanmış etkinliklerine referans verebilir. Rehber bölümü ve kurs modülü için sıralama alanı, Padlet kaydı için iki panodan birinin seçimi ve doğrulanmış bağlantı sun. Kılavuz, kurs, Padlet ve haber kayıtları ana sayfa kurasına katılmaz.

**Medya kütüphanesi.** Okul kapsamlı liste, arama, dosya türü filtresi, yeni yükleme, çoklu seçim ve yeniden kullanım sun. Görsel, video, YouTube ile PDF, DOC/DOCX, PPT/PPTX dosyalarını beş içerik türünde destekle. Tür, imza, uzantı ve kota kontrolünden sonra tarama yap. Belgeleri indirme eki olarak sun. Kullanımdaki medyanın değiştirilmesi önceki yayınları sessizce değiştirmemeli. İzin kaldırma tüm ilişkili sürümleri etkiler.

**Dil geçişi.** 21.12.2026 kararları [M7 kaydında](../milestones/M7-cok-dil.md): en, tr, lv, pl, sk ve el; site ve portal birlikte çevrilir; eksik çeviride İngilizcesi etiketle gösterilir; diller `/tr/...` gibi ön ek alır. Başlangıçta yalnız en etkin. Arayüz metinlerini Laravel dil dosyalarında, ülke ve konuları sabit kodlarla tut. İleride tr, lv, sk, pl ve el yapılandırmadan etkinleşebilsin. Tek dilde seçici gizlenir. İkinci dil açıldığında editörde aynı gönderi altında EN ve TR sekmeleri yan yana çalışır. Kullanıcı her iki dili tek oturumda kaydeder. Eksik çeviri ilk dili engellemez. Her dilin onayı bağımsızdır. Ana sayfa kurasında aynı gönderinin çevirilerini ayrı kart sayma.

## Önerilen teknik yapı

Hedef ortam paylaşımlı PHP ve MySQL hostingidir. [Elle kurulum](../hosting/README.md) için üretim bağımlılıklarını yerelde paketle. Sunucuda Docker, SSH, Node, Composer veya sürekli kuyruk işçisi gerektirme. Uygulama Laravel, Blade ve JavaScript kullanır. Yalnız public_html dışarıya açıktır. Veritabanı MySQL, oturum ve önbellek veritabanı tabanlı, posta SMTP üzerinden çalışır. M3 için hosting yükleme sınırlarını ölç. FFmpeg ve zamanlanmış iş desteği yoksa doğrulanmış, tarayıcıyla uyumlu MP4 ve YouTube eklemeyi destekle. Dönüştürme servisini ancak kapasite ve maliyet teyidinden sonra seç. Geliştirme, tarayıcı ve medya testlerini doğrudan Ubuntu geliştirme sunucusunda çalıştır.

**20 Aralık 2026 uygulama durumu** — M4 dev kabulü tamamlandı. M5 pilotu ve kabul kanıtları [M5 kaydında](../milestones/M5-pilot-yayin.md). M6 dev ortamında uygulandı ve [M6 kaydında](../milestones/M6-bakim-arsiv.md) izleniyor. Şema ve API için aşağıdaki hedef tabloyu doğrudan kullanma. Uygulamada ayrı post_locales, revision_activities, resource_details, reviews, audit_events ve clearance_records tabloları yok. Aynı gönderinin dil sürümleri posts.translation_group ile gruplanır. Yaş grubu isteğe bağlıdır. Sayaçlar resource_events, bakım geçmişi maintenance_tasks ve maintenance_checks, diğer platform toplamları platform_counts tablolarındadır.

Aşağıdaki tablo hedef modeli gösterir. Laravel uygulamasında okul üyeliği memberships ile, dil posts.locale ile, yayın ve çalışma sürümleri posts.live ve posts.latest ile tutulur. Kaynak alanları ve haber ilişkileri revisions.content içindedir. Mevcut şema için [migration dosyalarını](../app/database/migrations) incele.

| Kayıt | Ana alanlar ve ilişkiler |
|---|---|
| countries, schools, users, school_user | Ülke kodu, okul, kullanıcı, rol, etkin üyelik. |
| posts, post_locales | Okul, yazar, tür. Her dil için benzersiz kısa adres, yayımdaki sürüm ve çalışma sürümü bağlantısı. |
| revision_activities | Haber sürümü, ilişkili etkinlik kimliği ve sıra. Aynı bağlantıyı tekrarlama. Etkinlik yayından kalkarsa bağlantıyı gizle. |
| resource_details | Kaynak sürümü, bölüm veya modül sırası, gerekiyorsa Padlet pano kimliği ve bağlantısı. |
| revisions | Sürüm no, dil, başlık, sıralı içerik blokları, konu, tarih, malzemeler, süre, yaş grubu, adımlar, uyarlama, durum, düzenleyen. |
| media, revision_media | Özel depolama anahtarı veya YouTube kimliği, tür, boyut, işleme durumu, sürüme bağlı sıra, kapak, alternatif metin ve altyazı. |
| reviews, audit_events | Sürüm, görevli, işlem, önceki ve yeni durum, gerekçe, zaman. |
| clearance_records | Yetkili okul görevlisi, izin kapsamı, kontrol tarihi, geçerlilik ve geri çekme bilgisi. Belgeler kısıtlı kurumsal sistemde kalır. |
| resource_events | Kaynak, tarih, dil, görüntüleme veya indirme sayacı. Çocuk bazında takip yok. |

### Yayın sözleşmesi

1. **Taslak.** Kullanıcı “New post” düğmesine basıp beş içerik türünden birini seçer. Metin yazarken otomatik kayıt olur, kayıt durumu ve son kayıt saati görünür. Sınırlı araç çubuğu paragraf, ara başlık, liste, kalın ve bağlantı içerir. Sunucu zengin metni izin verilen biçimlerle sınırlar.
2. **Medya.** Fotoğraf ve video çoklu seçilebilir. Dosya başına ilerleme, silme, sıra değiştirme, kapak seçimi ve yeniden deneme bulunur. YouTube URL'sinden izin verilen alan adında geçerli kimlik ayrıştırılır. Ham iframe kabul edilmez. Metin gönderileri medyasız da ilerler.
3. **İncelemede.** “Önizle” ziyaretçi görünümünü gösterir. “İncelemeye gönder” eksikleri alana yakın belirtir. Gönderilen sürüm sabitlenir. Sadece yönetici yayımlayabilir. Ortak geri çekip değiştirirse önceki inceleme kapanır.
4. **Düzeltme istendi.** Gerekçe zorunludur. Yazarın panelinde görünür. Yeni sürüm tekrar kuyruğa girer. Yönetici doğrudan düzenlediğinde de sürüm ve düzenleyen kaydı tutulur.
5. **Yayında.** Tek işlemde sürüm numarasını, dosya kontrollerini, erişim şartlarını ve yönetici yetkisini yeniden doğrula. Eşzamanlı ikinci kararı reddet ve güncel sürümü göster. Yayımdaki içeriğin düzenlenmesi yeni taslak açar. Eski onaylı sürüm yeni onaya kadar görünür. Çeviri kendi incelemesinden geçer.
6. **Yayından kaldırıldı.** Sayfa, medya, küçük resimler, arama ve önbellek birlikte ele alınır. İzni geri çekilen bir dosyayı kullanan tüm yayınları bul, erişimi kes, yöneticiye listele. Daha önce indirilmiş kopyaların geri alınamayacağını prosedürde belirt.

### Çocukların mahremiyeti ve medya

- Yüz göstermeyen çalışmalar ve malzeme fotoğrafları varsayılan örneklerdir. Tam ad, tanı, kişisel iletişim, okul kartı ve konum verilerini paylaşma. Videoda arka planı, sesi, yaka kartını ve altyazıyı da incele. Ana sayfa görselini gerçek öğrenci fotoğrafıyla değiştirmek gerekmez.
- Okul sorumlusunun izin sürecini, saklama sürelerini, çeşitli ülkelerdeki sorumlulukları ve itiraz kanalını yayından önce kurumlarla netleştir. İzin durumu belirsiz veya süresi dolmuşsa yayını engelle. Bir onay kutusu tek başına izin belgesi sayılmaz.
- Dosya türü ve boyutunu sunucuda doğrula. Zararlı içerik taramasından geçmeyen özgün dosya karantinada kalır. Görseli yeniden kodla ve EXIF konumunu kaldır. Videoyu ve kapağını kontrol et. Dosya adlarını yeniden üret. İnceleme dosyaları yalnız yetki kontrolü yapılan özel uçtan sunulur.
- YouTube'da yüklenmiş bir videonun platformdaki görünürlüğü okulun sorumluluğundadır. Site onayı bu görünürlüğü değiştirmez. Yerel kapak kullan, oynatıcıyı izleme isteğiyle yükle, otomatik oynatma yapma. Açıklama ve altyazıyı kontrol et. Aynı yaklaşımı Padlet içeriklerine de uygula.

## Kilometre taşları ve geçiş koşulları

| Sıra | Teslim | Geçiş testi |
|---|---|---|
| M0 · Hazırlık | Tasarım tercihi, okul ve dil listesi, kurumsal sorumlular, alan adı, barındırma, medya sınırları ve bütçe | Hedef sunucuda örnek video yüklenir, işlenir ve oynar. Aylık depolama, trafik, yedekleme ve işçi maliyeti hesaplanır. |
| M1 · Yetkiler | Uygulama iskeleti, davet, oturum, parola sıfırlama, yönetici için isteğe bağlı iki adımlı giriş, okul üyelikleri | İki Slovak okulunun hesapları doğrudan istekle de birbirinin taslak ve dosyalarına erişemez. İki yönetici bağımsız giriş yapar. |
| M2 · İlk uçtan uca yayın | Blok editörü, otomatik kayıt, önizleme, inceleme kuyruğu, iade, sürüm geçmişi ve basit genel sayfa | Öğretmen taslağı telefondan gönderir. Yönetici iade eder, yeni sürümü düzenleyip yayımlar. Onaysız düzenleme ziyaretçiye sızmaz. |
| M3 · Medya | Metin arasına görsel, galeri, video, YouTube ve belge ekleme, alternatif metinler, izin kontrolü ve erişim iptali | Karma gönderide blok sırası korunur. Yalnız video içeren yazı denenir. Yarım yükleme yeniden başlar. Taslak bağlantısı misafire kapalıdır. İzin geri çekilince tüm kopyalar site üzerinden erişime kapanır. |
| M4 · Açık arşiv | Ana sayfa, etkinlik, haber, proje, ortak ve kaynak sayfaları, yazdırma, arama, filtre ve dil altyapısı | Ziyaretçi telefonda İngilizce etkinliği bulup yazdırır. Kaynaklar girişsiz açılır. İkinci dil yalnız test ortamında etkinleştirilerek sınanır. |
| M5 · Pilot ve açılış | Her okuldan bir görevliyle deneme, erişilebilirlik, bildirimler, yedek dönüşü, yayından kaldırma tatbikatı ve kısa eğitim | Altı okul birer deneme gönderir. Kritik yetki veya erişilebilirlik sorunu kalmaz. Test kayıtları temizlenir. Kurumsal iletişim ve fon metni doğrulanır. |
| M6 · Sürdürme | İzleme, aylık toplu rapor, güncellemeler, sahiplik devri ve sonuç arşivi | Türkiye sorumlusu raporu dışa aktarır. Başvurudaki 500 görüntüleme/indirme hedefi diğer platformlarla birlikte izlenir. Kalıcı bağlantılar ve yedekten dönüş tekrar denenir. |
| M7 · Çok dil | Dil listesi, ön ekli adresler, site ve portal sözlükleri, CSV ile çeviri aktarımı, editörde çeviri sekmeleri, dil seçici | Ziyaretçi altı dilde gezer ve eksik çeviriyi etiketle görür. Öğretmen portalı kendi dilinde kullanır. Her dil ayrı onaylanır. Altı dilde taşma denetimi geçer. |

Başvurudaki kaynak yayın dönemi 1 Kasım 2027 – 31 Temmuz 2028, son site güncellemesi 1–28 Şubat 2029 (s. 50, 67). M1–M5 ilk yayın içindir. Kaynak üretimi sürerken site erişilebilir kalır. M6 proje sonrasını da kapsar.

## Kodlama aracına başlangıç talimatı

> Önce milestones/status.md dosyasını ve orada belirtilen sıradaki aşamayı oku. PRODUCT.md, DESIGN.md ve tasks/plan.md içindeki kararları koru. Kökteki AGENTS.md rehberini izle. HTML prototiplerini koru. Laravel uygulaması app/ içinde, genel sitenin ortak JavaScript ve CSS dosyaları kökteki assets/ içindedir. Sıradaki açık görevin ön koşullarını doğrula, uygula ve test et. Gerçek çocuk verisi kullanma. Yalnız kabul kontrolü geçen görevleri aşama dosyasında işaretle. milestones/status.md içinde sayıları, son doğrulamayı, engelleri ve sonraki görev numarasını güncelle.
