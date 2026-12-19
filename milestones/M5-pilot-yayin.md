# M5 · Pilot, erişilebilirlik ve yayına geçiş

[Durum kaydı](status.md) · [M4 · Ana sayfa, arşivler ve detay sayfaları](M4-genel-site.md) · [M6 · Bakım, raporlama ve devir](M6-bakim-arsiv.md)

**Hedef** — Altı okulun deneyebildiği, geri alınabilir ve bakımı devredilebilir bir ilk sürüm hazırla.

**Ön koşul** — M0–M4 kabul kontrolleri ve kurumların pilot hazırlığı.

## Pilot

- [ ] **M5.1** Altı okuldan birer görevliyle temsili içerik gönderimi, iade ve yeniden onayı dene. Bildirimlerin doğru yazara ulaştığını doğrula. Sorunları sorumlu ve tekrar test bilgisiyle kaydet.
- [ ] **M5.2** Klavye, ekran okuyucu, yüzde 200 yakınlaştırma, hareket azaltma ve yavaş mobil bağlantı ile arşiv, detay, giriş, blok editörü ve onay kuyruğunu dene. Tarayıcı ve cihazları kaydet.
  - Aynı işlemleri normal ve azaltılmış hareket ayarlarıyla karşılaştır. Hızlı kaydırmayı, art arda fotoğraf değiştirmeyi, açılırken Esc ile kapatmayı, animasyon sırasında geri dönmeyi ve yazdırmayı dene. Odak kaybolmamalı. Hareket kapalıyken tüm metin ve kontroller görünür kalmalı.
- [x] **M5.3** Yetki ve medya testlerini yeniden çalıştır. Bir kaldırma talebi canlandır, aynı dosyanın kullanıldığı tüm yayınları kontrol et.

**Ara kontrol** — Kritik erişim, mahremiyet veya erişilebilirlik kusurları giderilip tekrar sınanmış olmalı. Otomatik taramayı elle yapılan erişilebilirlik testlerinden ayrı raporla.

## Yayın

- [x] **M5.4** Veritabanı ve medyayı ayrı test ortamında yedekten geri yükle. Eski sürüme dönüşü dene. Süreyi, eksik dosya kontrolünü ve uygulanacak komutları kaydet.
- [ ] **M5.5** Kurumsal iletişim, erişilebilirlik, gizlilik, içerik kaldırma ve Erasmus+ görünürlük metinlerini doğrula. Demo hesaplarını, parolaları, temsili haberleri ve pilot dosyalarını canlı ortamdan ayır.
- [ ] **M5.6** Öğretmen ve yönetici için kısa kullanım rehberi teslim et. Yayın yetkisi ve hedef alan adı doğrulandığında sürümü aç. Misafir görünümü, giriş, gönderim, onay, medya ve geri dönüş yollarını yeniden test et.

## Tamamlanma ölçütü

Canlı adres, yayın tarihi, sürüm, son test kaydı ve geri dönüş sorumlusu belgelenmeli. Yayın hazırlığı bitse bile canlı kontrol yapılmadan yayın tamamlandı işaretlenmez.

## Dev provası · 20 Aralık 2026

- **M5.1** Altı ayrı okul ve altı temsili öğretmenle gönderim, gerekçeli iade, düzeltme, tekrar gönderme ve yayın denendi. İlk sürümde karar e-postası eksikti. Uygulama ekibi karar kaydı tamamlandıktan sonra aktif ve yetkili yazara bildirim ekledi. `PortalTest::test_six_school_pilot_routes_decisions_only_to_the_author` ile tekrar sınandı. Bellekteki posta kutusunda 12 doğru alıcı eşleşmesi ve özel notun e-postaya taşınmadığı doğrulandı. Gerçek gönderim yapılmadı. Kurum pilotunda okul başına görevli, tarih, tarayıcı, sorun, sorumlu, düzeltme sürümü ve yeniden deneme sonucu kaydedilecek.
- **M5.2** Windows, Chrome 159. Klavye, mobil dokunma benzetimi, azaltılmış hareket, yavaşlatılmış ağ, hızlı oklar, odak dönüşü ve baskı denendi. Giriş, kuyruk, editör, rapor ve detay 320, 640 ve 1280 px genişliklerde yatay taşmadı. Edge 159 ile kalıcı adresler açıldı. Otomatik axe-core taramasında ana sayfa, ortaklar, etkinlikler, kılavuz detayı, giriş, yönetici kuyruğu, editör ve raporlarda seçili WCAG 2 A/AA ve 2.1 AA kurallarında ihlal bulunmadı. %200 tarayıcı yakınlaştırması sonraki dev turunda geçti. Elle ekran okuyucu, fiziksel cihazlar ve tüm ekranların her koşulda karşılaştırılması açık. AA uygunluğu ilan edilmedi.
- **M5.3** Dev paketinde 20 test ve 509 doğrulama geçti. `MediaTest::test_revocation_removes_every_live_use_of_a_shared_photo` aynı görseli bir haberde kapak, diğerinde metin içi ek olarak kullandı. İptal sonrası iki haber, görsel ve küçük resim 404 döndü. Ana sayfanın yayın verisi boşaldı.
- **M5.4** Dev depo kökünde `bash app/tests/restore-pilot.sh 6f0c874 be173e0` ile tekrarlanabilir. Betik, geçici özel dizinde ağ bağlantısı kapalı ayrı MySQL çalıştırır. Yeni sürümde 20 temsili yayın oluşturur, `mysqldump --single-transaction` ile veriyi ve tar ile özel dosyaları yedekler. Eski sürümü ayrı dizinde açar, boş ikinci veritabanına yükler ve dosyaları çıkarır. SHA-256 listesi ve tüm medya kayıtları eşleşti. Eksik dosya yok. `/resources/guidebook/demo-10-making-art-accessible`, `/published-media/1` ve küçük resmi 200 döndü. Kod dönüşü, geri yükleme ve doğrulama toplam 2,744 saniye sürdü. Önceki be173e0 → 2f2c37f denemesi 2,586 saniye sürdü. Deneme dizinleri otomatik temizlendi.
- Prova aynı bağımlılıklarla, İngilizce örneklerle ve eklemeli şema değişiklikleriyle sınırlıdır. Canlı dönüşte yazmayı durdur, son yedeği al, uyumlu sürüm ve şema çiftini ayrı ortamda aç. Özel ayarları ve anahtarı koru. Yedek sonrasında gelen izin iptallerini tekrar uygula. Kayıp kayıtları ve dil görünürlüğünü kontrol etmeden trafiği aktarma.

## Yayın öncesi kurum kontrolü

Koordinatör ve ilgili kurumlar iletişim adresini, erişilebilirlik bildirim kanalını, veri sorumlusunu, saklama süresini, kaldırma başvurusu alıcısını ve onaylı Erasmus+ metnini belgelemeli. Her metne dil, onaylayan kurum, sürüm ve tarih ekle. Kaldırma provasında başvuru numarası ve yayın adresini kullan, çocuk verisi isteme. Gerekirse yayını kaldır, dosya iznini geri çek, tüm kullanımları ve harici kopyaları takip et.

Üretim için boş veritabanı ve yeni özel depolama kullan. Demo veritabanı, dev ayarları, test kullanıcıları, pilot medyası ve örnek haberleri taşıma. İlk yönetici dışında kullanıcı ve içerik bulunmadığını kontrol et. SMTP, alan adı, yayın izni ve geri dönüş sorumlusu teyit edilince gerçek cihazlarla kabul turunu tekrarla. Bu turda canlı yayın yapılmadı.

## Partner Portal quick guide

**Teachers**

1. Follow your invitation, set your password and sign in. Open **My posts → New post**. Check the school, post type and language.
2. Add a clear title, instructions and any adaptations. Use the school library for approved material. Include a description, a permission reference without names and an expiry date. Keep consent forms and personal details outside the site.
3. Choose **Save & preview**. Check links, media and reading order, then **Send for review**. Submit each translation separately.
4. If changes are requested, open the post in **My posts**, read the private note, edit, preview and send it again. An earlier publication remains visible until the new version is approved. Report permission concerns to your school immediately.

**Administrators**

1. In **People**, invite each person individually and verify their school access. Remove access when roles change.
2. Open **Review queue → Review**. Check the school, language, accuracy, permissions, descriptions, captions, attachments and related links. Choose **Request changes** with an actionable private note or **Publish**. If email fails, contact the author through the school.
3. Check the published URL while signed out. Use **All posts → Move to draft** to remove a publication and cancel review. For a withdrawn permission, review **Used in**, revoke the media permission permanently and check every affected page and file while signed out. Record the outcome and follow up separately on external copies.


## 20 Aralık 2026 · Okul bazında pilot izleme

Portal menüsünde **Quick guide** rol bazında açılır. Yerel ve test ortamındaki **School pilot exercise** bölümünü her okul kendi hesabıyla uygular. Her şehir için temsili renk avı etkinliğini gönder, oturarak katılım seçeneği isteyerek iade et, düzeltilmiş sürümü onayla. Yazarın iki bildirimi aldığını, başka bir öğretmenin almadığını ve özel notun misafire görünmediğini doğrula. Sonunda yalnız bu pilot kaydını taslağa taşı ve kaldır.

SQLite ve bellek içi posta kutusuyla altı ayrı yazar için gönderim, iade, düzeltme, onay ve alıcı kontrolü geçti. Gerçek SMTP teslimi ve görevlilerin katılımı bekleniyor. Aşağıdaki sorumlular önerilen rollerdir. Pilot tarihi kurumlarca belirlenecek.

| Okul | Otomatik prova | Açık kontrol | Önerilen sorumlu | Yeniden test |
|---|---|---|---|---|
| Tukums | Geçti | Cihaz ve posta teslimi | Letonya okul görevlisi | Pilot günü |
| İstanbul | Geçti | Cihaz ve posta teslimi | Türkiye okul görevlisi | Pilot günü |
| Poznań | Geçti | Cihaz ve posta teslimi | Polonya okul görevlisi | Pilot günü |
| Katerini | Geçti | Cihaz ve posta teslimi | Yunanistan okul görevlisi | Pilot günü |
| Námestovo | Geçti | Cihaz ve posta teslimi | Námestovo okul görevlisi | Pilot günü |
| Piešťany | Geçti | Cihaz ve posta teslimi | Piešťany okul görevlisi | Pilot günü |

Her sorun için okul, tarih, tarayıcı ve cihaz, başarısız adım, beklenen ve gözlenen sonuç, sorumlu rol, düzeltme sürümü, yeniden test tarihi ve sonucunu kaydet. Kişisel bilgi, ekran görüntüsünde hesap bilgisi ve gerçek çocuk verisi ekleme. Erişim veya gizlilik hatası görülürse ilgili yayını kapatıp yöneticiye bildir. Düzeltmeyi aynı okulda ve yetkisiz ikinci bir hesapla yeniden doğrula.

## M5 dev teslimi · 20 Aralık 2026

- Chrome 159 üzerinde dev sunucusundaki geçici SQLite kopyasında altı ayrı öğretmen oturumundan altı etkinlik gönderildi. Yönetici her birini uyarlama isteğiyle iade etti. Altı yazar notu gördü, oturarak katılım ekledi ve yeniden gönderdi. Yönetici altısını da onayladı. Misafir listesinde altı yeni kayıt görüldü. Bellek içi posta kullanıldı. Kalıcı okul verileri değiştirilmedi.
- Tarayıcı yakınlaştırması %200, 1280 px pencere, 631 CSS px içerik genişliğinde giriş, arşiv, detay, öğretmen paneli, editör, kuyruk, rehber ve kurum sayfasında yatay taşma yoktu. Erişilebilirlik ağacında başlıklar incelendi. Blok taşıma, kaldırma ve geri alma klavyeyle denendi. Geri almada odak geri yüklenen blok seçicisine döndü. Hareket azaltıldığında Esc sonrası fotoğraf düğmesi odak aldı. Bunlar ekran okuyucuyla dinleme veya fiziksel cihaz pilotu sayılmaz.
- Öğretmen ve yönetici rehberi /portal/guide altında. /site-information yalnız onaylı yapılandırmayla açılır. İzole örnekte açılış, varsayılanda gizlilik test edildi. Statik prototip örnekleri ayrı dosyada. Hosting paketleyicisi pilot verisini reddeder. Gerçek kurum metinleri, SMTP, okul görevlileri, ekran okuyucu testi ve canlı kabul doğrulanmadı.
- Dev paketi 24 test, 561 doğrulama. M5.3 ve M5.4 kapalı. M5.1, M5.2, M5.5 ve M5.6 için yukarıdaki dış ve elle yapılacak kontroller bekleniyor.

## Sonraki oturum için kabul sırası

1. **M5.2** Windows Ekran Okuyucusu veya NVDA ile giriş, arşiv, detay, blok editörü ve dolu onay kuyruğunu dinle. Tab ve Shift+Tab ile sırayı, başlık ve alan adlarını, filtre sonucu bildirimini, fotoğraf sayacını ve Esc sonrası odağı kontrol et. Blok taşıma, silme, geri alma, kayıt durumu ve iade hatalarının duyulmasını doğrula. Normal ve azaltılmış hareketi yavaş ağda karşılaştır. Kullanılan sürümleri, fiziksel cihazı, beklenen ve duyulan sonucu kaydet. Erişilebilirlik ağacının okunması tek başına yeterli değil.
2. **M5.1** Okullar görevlileri bildirdiğinde yukarıdaki altı satırı gerçek katılım ve teslim sonuçlarıyla güncelle. SMTP hazır olsa bile kullanıcıdan gönderim yetkisi almadan gerçek kişilere ileti gönderme.
3. **M5.5** [Hosting rehberindeki](../hosting/README.md) temiz kurulum provasını güncel sekiz migration ile ayrı boş ortamda tekrarla. Eski ZIP'i kullanma. Deneme hesapları, haberler ve özel dosyalar taşınmamalı. Metinleri kurum teyidine kadar kapalı tut.
4. **M5.6** Yalnız açık yayın yetkisi, hedef alan adı ve geri dönüş sorumlusu teyit edildiğinde canlı kabul yap. Yayın tarihi, sürüm, misafir, giriş, gönderim, onay, medya, kaldırma ve geri dönüş sonuçlarını kaydet. Şu an bu adım için yetki yok.
