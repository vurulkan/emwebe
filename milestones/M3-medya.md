# M3 · Medya kütüphanesi ve metin içi ekler

[Durum kaydı](status.md) · [M2 · İçerik editörü ve yayın onayı](M2-editor-onay.md) · [M4 · Ana sayfa, arşivler ve detay sayfaları](M4-genel-site.md)

**Hedef** — Öğretmen fotoğraf, video ve belgeleri metnin istediği yerine yerleştirir. İzin ve yayın denetimleri her dosyayı kapsar.

**Ön koşul** — M2 sürüm ve editör modeli, M0.4–M0.5 medya ölçümleri.

## Dosyalar ve editör

- [x] **M3.1** Okul kapsamlı medya kütüphanesinde çoklu yükleme, arama, tür filtresi, önizleme ve yeniden kullanım sağla. Başka okulun özel dosyası seçilemesin.
- [x] **M3.2** Fotoğraf, galeri, video, YouTube ve belge bloklarını beş gönderi türüne ekle. Metin arasına yerleştirme, klavyeyle sıralama, kaldırma ve geri alma işlemlerini dene.
- [x] **M3.3** PDF, DOC/DOCX ve PPT/PPTX indirme bloklarında dosya adı, tür ve boyutu göster. Aynı dosyayı iki gönderide kullan. Birinden kaldırıldığında diğerinin bağlantısı çalışsın.

**Ara kontrol** — Paragraf → fotoğraf → paragraf → video → belge sırasını kaydet. Taslağı tekrar aç, önizle ve yayımla. Dört görünümde sıra aynı kalmalı. Görseli kapak olarak seçmek gövdeye fazladan kopya eklememeli.

**M3.2 ve M3.3 için ek kontrol** — Aynı eki iki blokta kullandığında ilgili medya bölümünde bir kez göründüğünü doğrula. Kapak ve gövde fotoğraflarını Photo gallery, yüklenen video ve YouTube bağlantılarını Video gallery, PDF, Word ve PowerPoint belgelerini Files altında kontrol et. Bir eki son kullanıldığı yerden kaldırdığında önizlemede listeden çıkmalı. Onay bekleyen değişiklik ziyaretçiye yansımamalı.

## İşleme ve izinler

- [x] **M3.4** Sunucuda dosya türü, imza ve boyut doğrulaması, tarama ve özel depolamayı uygula. Görsellerden konum bilgisini kaldır. Alternatif metin ve altyazı kontrolünü ekle.
- [x] **M3.5** Video ilerlemesi, kesinti sonrası yeniden deneme, işleme hatası ve mobil oynatmayı sına. YouTube kısa ve uzun adreslerini doğrula. Sahte alan adını ve ham iframe kodunu reddet. Oynatıcı kendiliğinden başlamasın.
- [x] **M3.6** İzin durumu belirsiz veya süresi geçmiş medyanın yayınını durdur. Taslak dosya ve küçük resim bağlantılarını misafir hesabıyla dene. İzin geri çekildiğinde ilişkili tüm yayınlarda erişim ve önbelleği kontrol et.

## Tamamlanma ölçütü

Karma içerik ile yalnız video içeren gönderi ayrı ayrı onaylanıp açılmalı. İnceleme öncesi dosya erişimi reddedilmeli. Yayındaki medya değişikliği yeni sürüm ve yönetici onayı gerektirmeli.

## 20 Aralık 2026 · Geliştirme sunucusu

- Laravel testleri ayrı SQLite veritabanında çalıştı. Okul ve sürüm kapsamı, bozuk dosya, kota, tarayıcı hatası, izin süresi, medya sırası, ortak belge ve yayın geri çekme kontrolleri [MediaTest.php](../app/tests/Feature/MediaTest.php) içinde.
- Nginx, PHP-FPM, MySQL, ClamAV ve ffprobe ile Chrome'da temsili dosyalar denendi. Ağ kesintisi benzetiminde yalnız başarısız dosya yeniden gönderildi. Kapak, galeri, klavye okları, kaldırma ve geri alma, YouTube, karma yayın ve tek MP4 yayını çalıştı. 390 piksel genişlikte oynatma denendi. Aralık isteği 206, izin iptali sonrasında gönderi, video ve küçük resim 404 döndürdü. Test kayıtları temizlendi.
- Altyazıyı yükleyen kişi kontrol eder. Sistem ayrıca video metni ister. Gerçek cihazlar ve üretim hostinginin yükleme sınırları pilotta tekrar sınanacak. Eski DOC ve PPT biçimleri için geçerli gerçek dosyalarla uyumluluk testi açık.

