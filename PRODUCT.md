# EmWeBe · Ürün kapsamı

<!-- impeccable:product-schema 1 -->

## Platform

web

## Stack

Seçilen örnek Impeccable tabanlı [index.html](index.html). Pro Max önceki görsel alternatif olarak kalır. Üretim için PHP, Laravel, Blade, gerektiği yerde Livewire ve MySQL ile özel bir uygulama öneriyorum. WordPress kullanım kolaylığına referanstır. Başvuru s. 48'de site yapımı ve bakımına ayrılan tutar 1.000 avro. Video depolama ve trafik maliyeti ayrıca hesaplanmalı.

## Users

Öğretmenler kendi sınıflarına uyarlayabilecekleri etkinlikleri bulur. Aileler evde deneyebilecekleri uygulamalara ulaşır. Ortak okulların görevlileri deneyimlerini paylaşır. Bir veya birden çok yönetici yayınları denetler. Öğrenciler için hesap öngörülmüyor.

Bir ülkeden, hatta aynı okuldan birden fazla öğretmen ayrı kişisel hesaplarla katılabilir. Ortak ülke parolası kullanılmaz. Okul üyeliği medya erişimini, yazarlık kişinin kendi gönderilerini belirler.

## Product Purpose

EmWeBe, özel eğitim gereksinimi olan öğrencilerin iyi oluşunu sanat, spor, rahatlama ve açık hava etkinlikleriyle desteklemeyi amaçlıyor. Site, altı okulun deneyimlerini başka öğretmenlerin uygulayabileceği açık bir arşive dönüştürmeli. Bir etkinliği okuyan kişi malzemeleri, adımları ve katılımı kolaylaştıran bir uyarlamayı görebilmeli.

## Operating Context

Başvuruya göre Türkiye siteyi oluşturur, günceller ve sürdürür. Letonya koordinatör, Slovakya'daki Piešťany okulu çevirileri koordine eder. Beş ülke ve altı okul var. İki Slovak okulunu ayırabilmek için hesapları bir veya daha fazla okula bağlamak öneriliyor. Ülke okul kaydından gelir.

## Capabilities and Constraints

- Ziyaretçi yorumları tüm içerik türlerinde kapalıdır. Yönetici geri bildirimi yalnızca yetkili panel kullanıcılarına gösterilir.
- Üretimde beş içerik türü aynı blok editörünü kullanır. Öğretmen metin arasına fotoğraf, galeri, video, YouTube veya indirilebilir belge yerleştirebilir. Sıra taslakla birlikte kaydedilir ve onaylanan sürümde korunur.

- Etkinlik, haber, öğretmen kılavuzu bölümü, kurs modülü ve Padlet kartı kendi adresi olan tam sayfada açılır. Uzun metinler, fotoğraflar, videolar ve indirilebilir belgeler sayfa akışındadır. Okur ayrıntıdan döndüğünde seçtiği filtreleri, kart sırasını ve kaydırma konumunu korur.
- Beş türün tamamında metnin altında içeriğe göre **Photo gallery**, **Video gallery** ve **Files** bölümleri bulunur. Kapak ve metin içi fotoğraflar galeriye dahildir. Yüklenen videolar ve YouTube bağlantıları birlikte listelenir. PDF, Word ve PowerPoint dosyaları indirilebilir. Boş bölümler gizlenir. Haberlerde ilgili etkinlikler en sonda kalır.
- Yalnız fotoğrafı büyütmek için modal açılır. Okur ekrandaki oklarla, klavyeyle veya telefonda kaydırarak fotoğrafları gezebilir. Kapatınca okuduğu yere döner.
- Haber sayfasında medya bölümlerinden sonra “Browse News” bağlantısı gelir. Varsa “Related activities” bölümü bir çizgiyle ayrılır. Yazar farklı okulların yayımlanmış etkinliklerini arayabilir, sonuçlar arasında sayfa değiştirebilir ve birden fazla etkinliği seçtiği sırayla bağlayabilir.
- Ana sayfa, arşivler ve yazılar kaydırıldıkça bir kez yumuşak biçimde belirir. Menü, portal ve fotoğraf görüntüleyicisindeki geçişler kısa ve kesilebilir olmalı. Cihazın hareketi azaltma tercihi uygulanır.
- Partner Portal tam sayfa çalışır. Giriş, öğretmen gönderileri, yönetici kuyruğu, medya kütüphanesi, editör ve önizleme ayrı adreslerde açılır. Panelin kendi gezinme menüsü ve siteye dönüş bağlantısı vardır.

- Ana sayfada en çok altı rastgele etkinlik gösterilir. Ülke başına dengeli seçilir. All, Arts, Sports, Relaxation ve Outdoor sırası ile ülke filtresi hem burada hem arşivde bulunur.
- Her okul beş türde gönderi ekler. Etkinlikler, haberler, öğretmen kılavuzu bölümleri, 36 saatlik kurs modülleri ve iki Padlet koleksiyonuna ait içerikler aynı onay sürecinden geçer. Haberler birden fazla etkinliğe bağlanabilir.
- Ülkelerin odakları Slovakya için sanat, Polonya için spor, Yunanistan için rahatlama etkinlikleri ve terapiler, Türkiye için açık hava eğitimi ve öğrenmedir. Letonya koordinatördür. Bunlar tanıtıcı bilgilerdir. Tüm ortaklar tüm kategorilere katkı verebilir.
- Üyeler kendi gönderilerini düzenler ve tekrar onaya sunar. Ortak medya arayüzü fotoğraf, video, YouTube, PDF, Word ve PowerPoint eklerini destekler. Yönetici onayı gelene kadar son onaylı sürüm gösterilir.
- İlk yayın için tek dil İngilizce kabul edildi. Beş veya altı dil seçeneği daha sonra kararlaştırılacak. Başvurunun çok dilli kaynak hedefi korunur. Aynı editörde dil sekmeleri, arayüz sözlükleri ve bağımsız yayın sürümleri planlanır.

## Yerel örneği deneme

[Güncel durum ve geliştirme aşamaları](milestones/status.md) prototipteki özellikleri ve üretim işlerini ayrı gösterir. [Partner Portal](index.html#portal) üzerinden öğretmen ve yönetici deneyimlerini ayrı ayrı dene. Gerçek hesaplar, dosya depolama ve kalıcı sürümler M1–M3 kapsamındadır.

Teacher → Demo account → Log in → New post → Content type → Preview → Send for review. Örnek şifre **demo**. Editörde Text, Media ve YouTube bloklarını ekle, oklarla sırala. Save draft gönderiyi taslaklar listesine ekler. Aynı okuldaki iki farklı öğretmeni denemek için Elif D. ve Deniz A. örnek hesaplarını kullan.

Log out ile çıkıp Administrator seç. Review queue → Review → Publish veya Request changes akışını dene. Aynı sekmede öğretmen hesabına yeniden dönülebilir. Paylaşılan okul kütüphanesinden dosya tekrar seçilebilir. Yenileme oturumu, dosyaları ve yeni kayıtları sıfırlar. Örnek hesap seçimi ve rol değiştirici yalnız prototipe aittir. Bu sürümde gerçek erişim denetimi yoktur. Yalnızca temsili veri kullan.

## Brand Commitments

Başvurudaki kısaltma EmWeBe, tam başlık “Empowering Schools to Promote SEN Students Wellbeing”. İsim korunmalı. Çocuklar etkinliğin öznesi olarak görünmeli.

## Evidence on Hand

Kaynaklar proje başvuru formu (s. 3–4, 25–26, 46–48, 52, 63, 67–68) ve iki taslak (EmWeBe-1.html, EmWeBe-2.html). Formda önerilen dönem 1 Kasım 2026 – 28 Şubat 2029. Başvuru, fon onayı veya etkinliklerin gerçekleştiği hakkında kanıt sunmuyor. Örnek etkinlikler, görseller ve okul eşleştirmeleri temsili.

## Accessibility & Inclusion

Hedef WCAG 2.2 AA. Kısa cümleler, görünür klavye odağı, büyük kontrol alanları, metin alternatifleri, altyazı ve açık dil adları kullanılmalı. Özel gereksinimlere yönelik uyarlamayı etkinlikle ilişkilendir. Çocuk profili ve tanı kaydı oluşturma.
