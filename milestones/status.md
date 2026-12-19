# EmWeBe · Proje durumu

**Son güncelleme** — 19 Aralık 2026

**Kaldığımız yer** — M0.1 tamamlandı. [M0.2 ile devam et](M0-hazirlik.md). Yerel geliştirme ortamını çalıştır, ardından test veritabanı ve özel dosya deposunu doğrula. M1 uygulama kodu henüz başlamadı.

[Prototipi aç](../index.html) · [Ürün kararları](../PRODUCT.md) · [Tasarım](../DESIGN.md) · [Teknik plan](../tasks/plan.md)

## Aşamalar

| Aşama ve görevler | Durum | Biten / toplam | Sıradaki iş |
|---|---|---:|---|
| [M0 · Hazırlık ve geliştirme ortamı](M0-hazirlik.md) | Sürüyor | 1 / 6 | M0.2 · Yerel ortamı çalıştır |
| [M1 · Kişisel hesaplar ve yetkiler](M1-hesaplar.md) | Başlamadı | 0 / 6 | M1.1 · Laravel iskeleti |
| [M2 · İçerik editörü ve yayın onayı](M2-editor-onay.md) | Başlamadı | 0 / 7 | M2.1 · Sürümlü kayıtlar |
| [M3 · Medya kütüphanesi ve metin içi ekler](M3-medya.md) | Başlamadı | 0 / 6 | M3.1 · Okul kütüphanesi |
| [M4 · Ana sayfa, arşivler ve detay sayfaları](M4-genel-site.md) | Başlamadı | 0 / 7 | M4.1 · Genel site |
| [M5 · Pilot, erişilebilirlik ve yayına geçiş](M5-pilot-yayin.md) | Başlamadı | 0 / 6 | M5.1 · Altı okulda pilot |
| [M6 · Bakım, raporlama ve devir](M6-bakim-arsiv.md) | Başlamadı | 0 / 5 | M6.1 · İlk aylık rapor |

Sayılar dosyalardaki işaretli görevleri gösterir. Görevlerin eforları farklıdır. Üretim geliştirmesi ve canlı yayın için ilerleme yüzdesi çıkarılmadı.

## Neler hazır?

| Alan | Yerel prototipte | Üretimde kalan |
|---|---|---|
| Ana sayfa ve arşiv | Impeccable tasarımı, logolar, ülke dengeli altı kart, Shuffle, konu ve ülke filtreleri | M4 kapsamında gerçek yayın verisi ve kalıcı adresler |
| İçerik sayfaları | Etkinlik, haber, kılavuz, kurs ve Padlet için tam sayfa detay, haberden etkinliğe geçiş, geri dönüş ve yazdırma | M2 ve M4 kapsamında kalıcı sürümler ve sunucu taraflı erişim |
| [Galeri örneği](../index.html#guidebook/10) | Photo gallery, Video gallery ve Files bölümleri, fotoğraf büyütme, oklarla gezinme ve dokunarak kaydırma | M3 ve M4 kapsamında gerçek medya, izinler ve yayındaki sürümle doğrulama |
| [Haber sonu](../.impeccable/review/browse-news.png) ve [etkinlik seçimi](../.impeccable/review/mobilepicker.png) | Browse News bağlantısı, ayırıcı, ilgili kartlar ve editörde aramalı çoklu seçim | M2.4 ve M4.5 kapsamında sunucuda arama, sayfalama ve yayın denetimi |
| Hareket ve yükleme | Ana sayfada çizgi ve kalp, kaydırmayla bir kez beliren bölümler, menü, portal ve fotoğraf geçişleri | M4 ve M5 kapsamında gerçek görsellerle, farklı tarayıcılar ve yavaş cihazlarla deneme |
| [Partner Portal](../index.html#portal) | Tam sayfa giriş, örnek öğretmen hesapları, filtreli yazı listesi, yönetici kuyruğu, iade ve onay | M1 ve M2 kapsamında kişisel oturumlar, sunucu yetkileri ve kalıcı yönetici kuyruğu |
| Editör ve medya | Metin, görsel, video, YouTube ve belge blokları, sıralama, taslak, tam sayfa önizleme ve okul kütüphanesi | M2 ve M3 kapsamında kalıcı sürümler, zengin metin, galeri düzenleme, dosya işleme ve izin denetimi |

Prototip tarayıcıda çalışır. Yenileme, oturumu ve deneme kayıtlarını siler. Yalnız temsili veri kullan.

[Yeni logo](../.impeccable/review/fixed-home.png) · [Kılavuz galerisi](../.impeccable/review/gallery-guide.png) · [Büyütülmüş fotoğraf](../.impeccable/review/gallery-open.png) · [Mobil galeri](../.impeccable/review/gallery-mobile.png)

| Hareket kayıtları | Standart | Hareket azaltma açık |
|---|---|---|
| Ana sayfa | [Açılış](../.impeccable/review/motion-home-normal.png) | [Açılış](../.impeccable/review/motion-home-reduced.png) |
| Fotoğraf penceresi | [Açılış](../.impeccable/review/motion-normal.png) · [Kapanış](../.impeccable/review/motion-exit-normal.png) | [Açılış](../.impeccable/review/motion-reduced.png) · [Kapanış](../.impeccable/review/motion-exit-reduced.png) |

[Giriş](../.impeccable/review/portal-login.png) · [Öğretmen](../.impeccable/review/portal-teacher.png) · [Yönetici](../.impeccable/review/portal-admin.png) · [Editör](../.impeccable/review/portal-editor.png) · [Medya](../.impeccable/review/portal-media.png) · [İnceleme](../.impeccable/review/portal-review.png) · [Mobil](../.impeccable/review/portal-mobile.png)

## Kesinleşen kararlar

- Beş içerik türünde de ziyaretçi yorumları kapalı. Yönetici düzeltme notları panelde özel kalır.
- WordPress benzeri editörde metin arasına görsel, galeri, video, YouTube ve belge blokları eklenebilir. Blok sırası sürümle birlikte saklanır.
- Aynı ülkede ve aynı okulda birden çok öğretmen kendi hesabıyla çalışır. “My posts” yazarın kendi kayıtlarını, medya kütüphanesi yetkili olduğu okulun dosyalarını gösterir.
- İlk yayın İngilizce. Dil altyapısı sonradan genişletilebilir. Beş içerik türünde yeni içerik ve düzenlemeler yönetici onayı gerektirir.

## Ortam ve açık kararlar

19 Aralık kontrolünde çalışma dizininde Laravel uygulaması veya PHP kaynağı bulunmadı. Node.js 24.20.0, Git ve Docker Compose 5.6.1 erişilebilir. PowerShell, PHP, Composer, MySQL istemcisi, FFmpeg ve FFprobe komutlarını PATH üzerinden bulamadı. Docker'ın yerel desktop-linux motoruna bağlantı kurulamadı. Herhangi bir kurulum yapılmadı.

Yerel ortam için ilk seçenek Docker Compose. Bunun için motorun erişilebilirliği doğrulanmalı. Hedef sunucu, dosya sınırları, işletme maliyeti, okul sorumluları ve medya izin süreci henüz kesinleşmedi. Yerel geliştirme için M0.2 ve M0.3 yeterli.

## Güncelleme yöntemi

1. Aşama bağlantısını aç. İlgili görevin kabul kontrolü geçtiğinde kutusunu işaretle. Kontrol yapılamadıysa görevi açık bırak.
2. Bu tablodaki sayıyı, durumu ve sıradaki işi güncelle. Durumlar **Başlamadı**, **Sürüyor**, **Engelli**, **Tamamlandı**. Engelli işler için engeli ve devam koşulunu belirt.
3. En üstteki tarihi ve kaldığımız yeri düzelt. Aşağıdaki günlüğe tarih, görev, değişen dosyalar, doğrulama sonucu ve varsa kalan riski ekle. Canlı ortama ait parola veya kişisel bilgileri kaydetme.

## Çalışma günlüğü

| Tarih | İş | Sonuç ve kanıt |
|---|---|---|
| 19.12.2026 | Prototip | [Ana sayfa](../.impeccable/review/home.png), [etkinlik](../.impeccable/review/activity-detail.png) ve [haber](../.impeccable/review/news-detail.png) örnekleri hazır. Tarayıcıda filtre, detay, geri dönüş ve örnek onay döngüsü denendi. |
| 19.12.2026 | M0.1 | Dosya envanteri, Get-Command, docker compose version ve docker version kontrol edildi. Ortam bulguları yukarıda. Ürün, tasarım, plan ve aşama belgeleri güncellendi. |
| 19.12.2026 | Panel prototipi | Giriş ve panel işlemleri ayrı sayfalara taşındı. Chrome'da farklı genişliklerde yerleşim ve otomatik erişilebilirlik kontrol edildi. Aynı okuldan iki örnek öğretmen, medya sıralama, iade, yeniden gönderim ve yayın denendi. Üretim görevleri açık kaldı. |
| 19.12.2026 | Logo ve galeri prototipi | paper.css ve paper.js içinde logonun kırpılması giderildi. index.html, examples.js, portal.js ve yeni gallery.js ile gallery.css güncellendi. Chrome'da beş tür, klavye, mobil kaydırma benzetimi, tek fotoğraf, boş bölümler, WebM oynatma ve belge indirme denendi. YouTube bağlantısı kontrol edildi. M3 ve M4 üretim kontrolleri açık. |
| 19.12.2026 | İlgili etkinlikler | paper.js, paper.css, portal.js ve portal.css güncellendi. 10.009 örnek etkinlikle arama, beşli sayfalama, klavye, seçim kaldırma, taslak ve önizleme denendi. İade ve onay akışı ile etkinliksiz haber kontrol edildi. |
| 19.12.2026 | Geçişler | index.html, motion.css, paper.js, portal.js ve gallery.js güncellendi. Ana sayfa ve fotoğraf penceresinin standart ve azaltılmış hareket kayıtları incelendi. Mobil genişlikte bir kez belirme ve geri dönüş, hızlı Esc ve ok tuşları denendi. Üretim görevleri açık kaldı. |

