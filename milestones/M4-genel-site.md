# M4 · Ana sayfa, arşivler ve detay sayfaları

[Durum kaydı](status.md) · [M3 · Medya kütüphanesi ve metin içi ekler](M3-medya.md) · [M5 · Pilot, erişilebilirlik ve yayına geçiş](M5-pilot-yayin.md)

**Hedef** — Ziyaretçi giriş yapmadan içeriği bulur, paylaşır, okur, indirir ve yazdırır.

**Ön koşul** — M2 yayın akışı ve M3 medya blokları. Metin arşivleri M2 sonrasında hazırlanabilir.

## Keşif ve arşivler

- [x] **M4.1** Impeccable tasarımını, iki logoyu, renkli EmWeBe yazısını, proje ve ortak sayfalarını uygula. Beş ülkenin odak alanları tanıtım amaçlı kalsın.
- [x] **M4.2** Ana sayfa seçimini 0, 1, 5, 6 ve daha çok etkinlikle dene. Ülkeleri tur başına karıştır, dolu her ülkeden birer kayıt al, en fazla altı benzersiz kartı karıştırarak göster. Shuffle filtreleri korusun.
- [x] **M4.3** İki giriş bağlantısından aynı etkinlik arşivine ulaş. All, Arts, Sports, Relaxation, Outdoor sırası ile ülke filtresini, arama, yaş, süre, sıfırlama ve boş sonuçları dene.

**Ara kontrol** — Siteyi klavye ve dokunmayla gez. Resources menüsünden kılavuz, 36 saatlik kurs ve iki Padlet panosunun kart arşivleri ayrı açılmalı. News ziyaret yazılarını listelemeli.

## Okuma ve çeviri

- [x] **M4.4** Beş tür için bağımsız detay adreslerini doğrudan, yeni sekmede ve yenileme sonrasında aç. Uzun metin ve medya bloklarını telefonda ve masaüstünde doğrula. Yazdırmayı, belge indirmeyi ve Padlet bağlantısını dene.
- [x] **M4.5** Haber → etkinlik → haber → liste yolunda arama, seçili ülke, konu, kart sırası, odak ve kaydırma konumu korunsun. Ziyaretçi sayfalarında yorum alanı bulunmasın.
  - Haber sonunda medyanın ardından Browse News bağlantısını göster. İlgili etkinlik varsa ince çizgi, sarı kalem vurgusu, Related activities başlığı ve kartları bu sırayla sun. İlişki yoksa bağlantıdan sonra boş başlık ya da ayırıcı kalmamalı.
  - Ana sayfa açılışını, arşiv ve yazılarda ilk görünümde beliren bölümleri, menüleri, fotoğraf açma, gezinme ve kapatmayı [hareket kurallarına](../DESIGN.md#hareket-ve-yükleme) göre dene. Geri dönüşte açılışı tekrarlama. Görseller yüklenirken metin kaymamalı.
- [x] **M4.6** Tek dilde İngilizce arayüzü dil seçicisiz sun. Test ortamında Türkçeyi aç, aynı kayda iki dilde içerik gir. Onaylar ayrı işlesin ve çeviriler kurada çift sayılmasın.
- [x] **M4.7** Kaynak görüntüleme ve indirme olaylarını dil ve kaynak bazında say. Onaysız kayıtlar arama, ilgili içerik, doğrudan adres ve önbellekte görünmesin.

**M4.4 için galeri kontrolü** — Etkinlik, kılavuz, kurs, Padlet ve haber sayfalarında Photo gallery, Video gallery ve Files sırasını dene. Medyasız, tek fotoğraflı, çok fotoğraflı, yalnız videolu ve karma örnekleri kontrol et. Boş bölüm görünmemeli. Haberlerde ilgili etkinlikler sonda kalmalı.

Kapaktan, metin içinden ve galeriden bir fotoğraf aç. Yalnız fotoğraf modalda büyümeli. Sıra sayacını, iki yönde okları, klavyeyi, mobilde kaydırmayı ve son fotoğraftan ilkine geçişi dene. Tek fotoğrafta oklar görünmemeli. Esc, kapatma düğmesi ve arka plana tıklama sonrasında odak ve sayfa konumu korunmalı. Yüklenen videoyu oynat, YouTube bağlantısını ve dosya indirmeyi doğrula.

## Tamamlanma ölçütü

Bir ziyaretçi etkinliği bulup yazdırabilmeli, bir kaynağı indirebilmeli ve adresi başka bir tarayıcıda açabilmeli. Taslak ve yayından kalkmış içeriğin adresi özel bilgi vermemeli.

## Dev kabulü · 20 Aralık 2026

- M4.1–3. Chrome 159 üzerinde ana sayfa, logolar, proje, altı okul ve ayrı Slovak okul kimlikleri kontrol edildi. 320, 390, 768 ve 1280 px genişliklerde yatay taşma görülmedi. 0, 1, 5, 6, 9 ve 30 örnekle 300'er seçimde kart sayısı, benzersizlik ve ülke dağılımı doğrulandı. Tek ülkede 12 kayıttan altı seçildi. Shuffle konu filtresini korudu. İki giriş, arama, süre, konu, ülke, yaş, boş sonuç ve sıfırlama denendi. Yaşsız kayıtlara değer eklenmedi. İzole kopyada 6-8 filtresi dokuz örnek döndürdü. Menü fare, dokunma benzetimi ve klavyeyle açıldı.
- M4.4. Chrome'da yeni sekme ve yenileme, Edge 159'da doğrudan giriş beş türde başarılı. Beş baskı çıktısı oluşturuldu. Dev kopyasında sentetik H.264 video, uzun metin ve örnek PDF ile her türde galeri sırası, oynatma ve dosya indirme sınandı. Dosya testi aktarımı ölçer. Gerçek öğretim belgelerinin içeriği ve dış YouTube oynatması pilotta doğrulanacak. Tek ve çoklu fotoğraf, sayaç, döngü, ok tuşları, dokunma kaydırması, hızlı geçiş, Esc, düğme, arka plan ve odak dönüşü denendi. Medyasız, yalnız video, YouTube bağlantısı, tekrar eden ekler ve izin kontrolleri PHPUnit kapsamında.
- M4.5. Filtreli haberden ilişkili etkinliğe geçip geri dönüldü. Browse News bağlantısı ilk denemede filtreleri kaybetti. 10abc91 ile düzeltildi. Tekrar denemede quiet araması, Yunanistan, ilgili etkinlik ve haber kartı odakları korundu. Etkinlik arşivinde Arts, paint ve 30 dakika geri geldi. İlişkisiz haber ve başlık sırası PortalTest kapsamında.
- M4.6–7. Uygulama dili İngilizce. İzole testte EMWEBE_TURKISH ile içerik dili seçimi açıldı. EN ve TR ayrı yayın kararları, eksik çeviri, tekil seçim, dil kapatma ve erişim engelleri doğrulandı. Kalıcı dev ayarı İngilizce kaldı. Kaynak ve dil sayaçları, özel önbellek, izin iptali ve taslak görünürlüğü MediaTest ve PortalTest kapsamında.
