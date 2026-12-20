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

## 20 Aralık 2026 · M5.2 NVDA dinleme kaydı

**Ortam** — Windows 11 Pro 26200, masaüstü bilgisayar, Chrome 159.0.8154.110, NVDA 2026.3.2 (Guidepup taşınabilir sürümü, oneCore en-GB ses, Windows dili Türkçe). Dev sitesi, sürüm cd0cda4. Betikler [app/tests/screen-reader](../app/tests/screen-reader). Her tur iki kez çalıştı. Birinci turda normal hareket kullanıldı. İkinci turda azaltılmış hareket ve yaklaşık yavaş 4G (150 ms gecikme, 1,6 Mbit/sn) kullanıldı. İki turda duyulan metinler aynıydı.

**Kanıt** — Guidepup'ın kendi ifade kaydı, komuta bağlı olmayan canlı bölge duyurularını ve yer imi duyurusundan sonraki ifadeyi kaçırıyor. Bu nedenle NVDA'nın `IO` düzeyindeki konuşma günlüğü adım saatleriyle eşleştirildi. Betik yalnız test tarayıcısı ön plandayken tuş gönderir. Portal turu her çalıştırmada `SR check … delete after test` başlıklı tek bir gönderi açtı ve sonunda sildi. 23, 24 ve 25 numaralı test gönderilerinden veritabanında kayıt kalmadı. Posta sürücüsü `log`.

| Ekran | Beklenen | Duyulan | Sonuç |
|---|---|---|---|
| Giriş · Tab sırası | Geri bağlantısı, Email, Password, Sign in, Forgot password? | “← Back to website, link”, “form landmark, Email, edit, required, blank”, “Password, edit, protected, required, blank”, “Sign in, button”, “Forgot password?, link” | Geçti |
| Giriş · yanlış parola | Hata duyurulmalı | “alert, Check your email and password.” | Geçti |
| Ana sayfa · H ve D | Başlık düzeyleri, yer imleri | h1 “Every child belongs here.”, h2 “Activities from our schools”, altı h3 kart bağlantısı, h2 “About EmWeBe”, footer yer imi | Geçti |
| Arşiv · konu filtresi | Sonuç sayısı ve basılı durumu | “3 items shown. Clay colours and curls, …”, “Sports, toggle button, not pressed”, ardından “pressed” | Geçti |
| Arşiv · arama ve ülke | Yazarken ve seçerken sonuç | Harf yankısından sonra “3 items shown. …”, “No matches. Change or clear your filters.”. Ülke okunla “2 items shown. …”, ardından “Latvia” | Geçti |
| Arşiv · Clear filters | Sonuçlar ve odak | “9 items shown. …”, ardından “Search, edit” | Geçti |
| Kılavuz detayı | h1, h2 sırası | “main landmark, Making art accessible, heading level 1”, “Photo gallery, heading level 2” | Geçti |
| Fotoğraf görüntüleyici | Ad, sayaç, düğmeler, Esc ve odak dönüşü | “Photo gallery, dialog, 1 / 3 · A hand painting …”, “Close photo, button”. Next düğmesiyle “3 / 3 · Colourful clay shapes …”. Esc sonrasında “banner landmark, Skip to content” ve hemen ardından “Enlarge photo · …, button, opens dialog”. Açılırken 80 ms içinde Esc'de de aynı | Geçti, gözlemle |
| Editör · başlıklar ve alanlar | Alan adları | “New post” h1, “Content” ve “Post settings” h2, “Block 1 of 1, grouping”, “Block type, combo box, Paragraph”, “Block text, edit, required, multi line”, “School”, “Content type” | Geçti, gözlemle |
| Editör · blok işlemleri | Ekleme, taşıma, silme ve geri alma | “Added. Block 2 of 2”, “Moved. Block 1 of 2”, “Removed. Now on the next available block. Block 1 of 1”, “Restored. Block 1 of 2”. Odak her seferinde blok türü seçicisine gidiyor | Geçti |
| Editör · otomatik kayıt | Durum duyurusu | “Unsaved changes”, “Saving…”, “Saved 02:13:20” | Geçti |
| Kuyruk | Başlıklar ve inceleme | “Review queue” h1, gönderi başlığı h2 bağlantı. Review ile önizleme açılıyor, “Revision history” h2 | Geçti |
| İade · boş not | Anlaşılır hata | İlk tur Laravel metnini okudu: “The feedback field is required when action is returned.” cd0cda4 sonrasında “alert, Add feedback for the author before requesting changes.” | Düzeltildi, geçti |
| İade · öğretmen | Özel not | “Edit post” h1, ardından “SR check: please add a seated option.” | Geçti |

**Bu turda düzeltilen** — Tek sonuçta “1 items shown” ve editör aramasında “1 results” tekil yapıldı. İade notu hata metni sadeleştirildi. `PortalTest` yeni metni doğruluyor. Dev paketi 24 test, 566 doğrulama.

**Gözlemler ve kalan risk**

- Esc sonrasındaki “Skip to content” duyurusu, en basit yerel `<dialog>` örneğinde de aynı biçimde çıktı. Dört farklı odak dönüşü sırası denendi, sonuç değişmedi. DOM odağı ve NVDA odağı doğru düğmede. Chrome ve NVDA sürümleri değişince yeniden kontrol et.
- Fotoğraf görüntüleyicide sol ve sağ oklar tarama kipinde NVDA'ya gidiyor ve karakter okuyor. Previous photo ve Next photo düğmeleri çalışıyor. Odak kipinde, NVDA+Boşluk ile oklar da fotoğraf değiştirir.
- Content type ilk odakta zorunlu ve boş olduğu için “invalid entry” olarak duyuruluyor. Chrome'un yerel `required` davranışı. Seçim yapılınca kalkar.
- Yönlendirme sonrası “Sent for review.” ve “Decision recorded.” durum mesajı sayfa yüklenirken canlı bölge olarak duyurulmuyor. NVDA'nın sayfa açılışında otomatik okuma ayarı bu kurulumda kapalı. Kullanıcı ana içerikte ilk satırda duyar. Pilotta kullanıcıdan geri bildirim al.
- Otomatik ölçüm, gerçek kullanıcının dinleme hızını, ses tercihlerini ve anlama güçlüğünü ölçmez. Fiziksel mobil cihaz, TalkBack veya VoiceOver, Windows Ekran Okuyucusu ve Edge ile dinleme yapılmadı. Bu nedenle M5.2 açık kaldı. AA uygunluğu ilan edilmedi.

## 20 Aralık 2026 · M5.5 temiz paket provası

- `php hosting/build.php` ilk denemede durdu. f25a8d2'de eklenen özel medya denetimi `count()` ile bir `FilesystemIterator` sayıyordu. PHP 8'de bu TypeError verir. Bu sürümden beri paket üretilemiyordu. `iterator_count()` ile düzeltildi. Ters denemede staging klasörüne konan özel medya dosyası ve `prototype-data.js` paketlemeyi durdurdu. Mevcut ZIP değişmedi.
- Yerel PHP 8.4.29 ile üretilen pakette 7.594 giriş ve 8 migration var. `tests`, prototip verisi, test hesapları, örnek içerik betikleri, PHPUnit, Pint, Faker, `.git`, `.impeccable` ve özel medya yok. Composer platform denetimi PHP 8.3 alt sınırını korur. `.env` değerleri: `APP_ENV=production`, `APP_DEBUG=false`, `INSTITUTION_APPROVED=false`, `ADMIN_SIGN_IN_CODE=true`, `MEDIA_FFMPEG=false`. APP_KEY ve SETUP_TOKEN pakete özel üretildi. ZIP yalnız yerel `dist/` içinde. Kopyası prova sonunda dev sunucusundan silindi.
- Dev sunucusunda `bash app/tests/install-rehearsal.sh /tmp/EmWeBe-hosting.zip` ile ayrı ve ağa kapalı MySQL 8.0.46 ve PHP 8.3.6 yerel sunucusunda kurulum yapıldı. `/install` 200, yanlış anahtar 403, geçerli kurulum 302, ikinci açılış 404 döndü. Kurulum 4,1 sn sürdü. Sonuç 8 migration, 5 ülke, 6 okul, 1 yönetici, 0 üyelik, 0 gönderi, 0 sürüm, 0 medya, 0 özel dosya. 12 kayıt genel bakım takvimidir. `/`, `/login`, `/up`, varlıklar ve logolar 200, `/site-information` 404, `/.env` 404, `/storage/...` 403 döndü.
- Provada ilk yönetici girişi 500 verdi. Şablondaki `MAIL_FROM_ADDRESS="CHANGE_ME"` geçersiz olduğu için giriş kodu e-postası hata fırlatıyordu. Hata artık özel günlüğe yazılıyor. Kullanıcı giriş sayfasına “We could not email your sign-in code. Ask the site administrator to check the mail settings.” mesajıyla dönüyor. Geçerli gönderen adresiyle `/verify` açıldı. `PortalTest::test_admin_code_mail_failure_returns_to_sign_in` eklendi.
- M6 sonrasında dokuzuncu migration ile paket yeniden üretildi. 7.595 giriş, aynı yasaklı içerik denetimi. Prova aynı sonuçları verdi: 9 migration, 1 yönetici, 0 içerik, kurulum 4,1 sn, gönderen adresi eksikken mesaj, geçerliyken `/verify`.
- Prova HTTP üzerinden, Apache `.htaccess` olmadan ve bellek içi posta ile yapıldı. Gerçek hosting paneli, HTTPS, SMTP ve dosya izinleri denenmedi. Kurum metinleri, onaylar ve gerçek kaldırma kanalı gelmediği için M5.5 açık.

## Erişilebilirlik ibaresi · not (21.12.2026)

Kullanıcı sitede TalkBack uyumluluğunu gösteren bir ibare veya ikon önerdi. Notlar:

- TalkBack'in resmî bir uyumluluk rozeti yok. Google'ın ürün adı ve ikonu marka olduğundan rozet gibi kullanılmamalı.
- Fiziksel Android cihazda TalkBack denemesi (M5.2) henüz yapılmadı. Deneme geçmeden "TalkBack uyumlu" denmez.
- Öneri: altbilgiye genel erişilebilirlik ikonu (marka içermeyen insan figürü) ile "Accessibility" bağlantısı ve ayrı bir erişilebilirlik beyanı sayfası. Sayfada hedef standart (WCAG 2.2 AA), hangi cihaz ve ekran okuyucularla (NVDA + Chrome, TalkBack + Chrome, VoiceOver + Safari) ne zaman denendiği, bilinen eksikler ve geri bildirim yolu yazar. AA uygunluğu ancak denemeler bitince iddia edilir.
- Beyan metni kurum metni sayılır; M5.5 kurum onayıyla birlikte yayına alınır. M7 kapsamında altı dile çevrilir.
- Durum: yalnız not. Kodlama başlamadı.

## Sonraki oturum için kabul sırası

1. **M5.2** Masaüstü NVDA dinlemesi tamamlandı. Yukarıdaki tabloya bakın. Açık kalanlar: fiziksel Android cihazda TalkBack ve Chrome, iPhone'da VoiceOver ve Safari. Aynı giriş, arşiv, detay, fotoğraf, editör ve kuyruk adımlarını izleyin. Dokunarak kaydırma, çift dokunma ve rotor/başlık gezinmesi kontrol edilmeli. Cihaz modelini, işletim sistemi ve tarayıcı sürümünü, beklenen ve duyulan sonucu kaydedin. İsteğe bağlı olarak Windows Ekran Okuyucusu ile Edge'de bir kısa tur yapın.
2. **M5.1** Okullar görevlileri bildirdiğinde yukarıdaki altı satırı gerçek katılım ve teslim sonuçlarıyla güncelle. SMTP hazır olsa bile kullanıcıdan gönderim yetkisi almadan gerçek kişilere ileti gönderme.
3. **M5.5** Dokuz migration ile temiz paket provası 20 Aralık'ta geçti. Yukarıdaki kayda bakın. Açık kalanlar: beş kurum metni, onaylayan kurum, sürüm ve tarih, gerçek kaldırma kanalı. Yayın adayı değişirse paketi ve `app/tests/install-rehearsal.sh` provasını yeniden çalıştırın. Eski ZIP'i kullanmayın. Metinleri kurum teyidine kadar kapalı tutun.
4. **M5.6** Yalnız açık yayın yetkisi, hedef alan adı ve geri dönüş sorumlusu teyit edildiğinde canlı kabul yap. Yayın tarihi, sürüm, misafir, giriş, gönderim, onay, medya, kaldırma ve geri dönüş sonuçlarını kaydet. Şu an bu adım için yetki yok.
