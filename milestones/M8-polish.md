# M8 · Polish

21 Aralık 2026 tarihinde kullanıcı isteğiyle açıldı. Yalnız dev ortamında uygulanır.

- [x] **M8.1** Yüklemede ve kayıtlı medyada etkin diller için ayrı açıklama ve video dökümü girilir. İngilizce zorunlu, diğer diller isteğe bağlıdır. Toplu yüklemede dosyaların metinleri karışmaz.
- [x] **M8.2** Kütüphanedeki çeviri yeni yazılarda hazır gelir. Yazıya özel metin ve onaylı sürüm korunur. Mevcut yazıya yeni metin editörden alınabilir.
- [x] **M8.3** Editörde kısa “+ Medya” etiketi ve her dilde uyumlu rehber kullanılır. Araçlar geniş ekranda tek satırda, telefonda düzenli satırlarda görünür.
- [x] **M8.4** Altı dilde genel site ve portalda taşma, düğmeler, menü ve hizalama kontrol edilir. Klavye ve dokunma denenir.

- [x] **M8.5** Genel sitenin üst ve alt bölümlerinde Erasmus+ ve el ele tutuşan çocuklar korunur. Sağdaki renkli metnin yerini şeffaf yuvarlak EmWeBe logosu alır.

## Logo kontrolü · 22 Aralık 2026

Kullanıcı M8.6 yerleşimini ve [PR #1](https://github.com/vurulkan/emwebe/pull/1) üzerinden birleştirmeyi onayladı. Dev sunucusu `dev` dalında kalır.

M8.6 kapsamında `2f8a16b` ile yazılı logo grubu yatayda ortalandı. Metinler masaüstünde sola, telefonda ortaya hizalı. Alt çizgi tam genişlikte kaldı. Altı dilde 96 görünümde hizalama, çeviri ve taşma kontrolü geçti.

M8.6 güncellemesi `0b77bbd` ile EmWeBe yazısı bölüm başlığı ile aynı boyutta. Proje adı ve dönem gövde metniyle aynı, slogan 2 piksel daha büyük. Ana sayfa ve Projemiz sayfasında altı dil ve sekiz genişlikte yazı boyutları ve taşma denetlendi. 67 test ve 9.272 doğrulama geçti.

- [x] **M8.6** Ana sayfadaki “EmWeBe hakkında” bölümünde ve Projemiz sayfasında yazılı logo gösterilir. Slogan beş dile çevrildi. Proje adı mevcut sözlükten gelir. Telefonlarda logo metnin üstüne geçer. `99b6f8e` ile altı dilde iki sayfa ve sekiz genişlikte toplam 96 görünüm kontrol edildi. 67 test ve 9.272 doğrulama geçti.

`bb18677` ile genel sitenin üst logosu alt bölümle aynı boyuta indirildi. 540 piksel ve altında üst grup menüye yer bırakacak şekilde küçülür. Ortaklar Portalı girişinde, yan menüde ve mobil üst çubukta aynı üç logo kullanılır. Mobil panel bağlantısı yine portalı açar. Ortak logo bileşenini kullanan kurulum görünümüne de ilgili stil eklendi.

Genel sitede altı dilde 42 görünüm, girişte altı dilde 90 görünüm, oturum açıkken Türkçe ve İngilizce panellerde 30 görünüm kontrol edildi. Panel dili kayıtlı hesap tercihinden geldiği için diğer dört dilde oturum açık test yapılmadı. 67 test ve 9.262 doğrulama geçti. Kurulum provası tekrarlanmadı.

`dd02f1e` ile M8.5 hizası güncellendi. Görünür yükseklikler Erasmus+ için 201/235, çocuklar için 1026/1135 ve yuvarlak logo için 1141/1254 oranlarıyla hesaplandı. Üst ve alt sınırlar altı dilde 320–1440 piksel arasında 60 görünümde kontrol edildi. Hesaplanan en büyük fark 0,02 CSS pikselinin altında. Yatay taşma gözlenmedi.

`a2614c7` dev sunucusunda. Altı dilde 320, 360, 390, 768, 1024, 1280 ve 1440 pikselde her iki bölümdeki üç görsel, ana sayfa bağlantısının erişilebilir adı, menü ve taşma kontrol edildi. 67 test ve 9.262 doğrulama geçti. Hosting paketinin dosya listesine yeni logo eklendi. Temiz paket provası tekrarlanmadı. Yazılı tanıtım için yerleşim kararı bekleniyor.

## Dev kabulü · 21 Aralık 2026

`fa79765` ve `a008025` dev sunucusunda. On yedinci migration kütüphane çevirilerini isteğe bağlı JSON alanında tutar. Dosya, izin, eski metinler ve yayın onayı korunur. Bir dil devre dışı bırakıldığında o dilin metni silinmez. Sözlük başına 738 anahtar doğrulandı.

**Medya** — Dev'de geçici bir sessiz MP4 için İngilizce ve Türkçe girildi. Türkçe güncellendi, Lehçe eklendi. Sayfa yenilendiğinde üç metin de korundu. Öğretmen hesabında yeni İngilizce yazıya eklenen videonun Türkçe sekmesine kütüphaneden açıklama ve döküm geldi. Yazıya özel değişiklik kaydedildi. İki dilin önizlemesi ayrı doğrulandı. Geçici dosya ve taslaklar kaldırıldı.

**Yerleşim** — Masaüstü editöründe beş düğme tek sıraya alındı. Telefonda iki sütunun altında Medya düğmesi tam genişlikte. Çok dar ekranlarda üst çubukta kullanıcının baş harfi kalır. Altı dilde Chrome ölçümleri aşağıda.

| Deneme | Genişlikler (px) | Görünüm |
|---|---|---|
| Portalın 11 ekranı ve ana sayfa | 320, 360, 390, 1024, 1280, 1440 | 432 |
| Genel sitenin yedi bölümü | 320, 390, 1024, 1280, 1440 | 210 |
| İki dosyalı yükleme ve medya düzenleme | 320, 390, 1024, 1440 | 48 |

Yatay taşma saptanmadı. Menü ve editör araçları ölçülen masaüstü genişliklerinde tek satırda. Dil düğmeleri klavye ve dokunma benzetimiyle denendi. İki dosya arasında yazılan metinler karışmadı. Fiziksel TalkBack testi M5.2 kapsamında açık.

**Testler** — MediaTest 12, LanguageTest 8, PortalTest 20 test geçti. Tam pakette 67 test ve 9.262 doğrulama geçti. Sırada M8 kullanıcı incelemesi var. PR ve birleştirme onay bekliyor.
