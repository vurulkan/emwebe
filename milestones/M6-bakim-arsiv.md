# M6 · Bakım, raporlama ve devir

> **Dev ortamında sürüyor · 20 Aralık 2026** — Kullanıcı aynı gün M5'ten sonra M6'nın dev ortamında uygulanmasını istedi. Kutular canlı yayın ve ilk gerçek bakım dönemi kaydı gelene kadar işaretlenmez. Aşağıdaki tarihler öneridir. Dev kabulü bu dosyanın sonunda.

[Durum kaydı](status.md) · [M5 · Pilot, erişilebilirlik ve yayına geçiş](M5-pilot-yayin.md)

**Hedef** — Yayın sonrası erişimi, eğitim materyallerini ve proje arşivini koru.

**Ön koşul** — M5 canlı yayın kaydı.

## İlk bakım dönemi

- [ ] **M6.1** Türkiye sorumlusu için aylık görüntüleme ve indirme raporu üret. Örnek bir indirmenin sayaca etkisini doğrula. Diğer platformları ayrı göster, toplam 500 görüntüleme veya indirme hedefini izlerken mükerrer kayıtları belirt.
- [ ] **M6.2** Yedek, geri yükleme, erişim rolleri, bağımlılık güncellemeleri, video işleme, depolama ve maliyet kontrollerine sorumlu ve sonraki tarih ata.
- [ ] **M6.3** Kılavuz, kurs, Padlet, YouTube ve dosya bağlantılarını kontrol et. Kırık bağlantıları ve süresi dolan izinleri görev listesine aktar.

**Ara kontrol** — İlk rapor dışa aktarılabilmeli ve geri yüklenen örnek kaynağa kalıcı adresi üzerinden erişilebilmeli.

## Proje arşivi

- [ ] **M6.4** Başvuruda öngörülen 1 Kasım 2027 – 31 Temmuz 2028 kaynak yayın döneminde doğrulanmış materyalleri, dil durumunu ve eksikleri takip et.
- [ ] **M6.5** 1–28 Şubat 2029 için planlanan son güncellemede sonuçları, kalıcı adresleri, alan adı yenilemesini ve proje sonrası bakım devrini doğrula. Sorumlu değiştiğinde erişimi güncelle.

## Tamamlanma ölçütü

İlk bakım raporu ve devir kaydı mevcut olmalı. Tekrarlanan kontrollerin son ve sonraki tarihlerini [durum kaydında](status.md) izle. Devirden sonra da bakım takvimi devam eder.


## 20 Aralık 2026 · Dev provası ve bakım devri

Bu bölüm Türkiye ekibinin kullanacağı çalışma kaydıdır. Sorumlu kişi, yedek kişi ve bütçe henüz teyit edilmedi. Aşağıdaki tarihler öneridir. Dev rakamlarını hedefe eklemeyin.

### Dev çıktısı ve izlenecek işler

Yönetici olarak **All posts → Reports and maintenance** bölümünden ayı seçip iki CSV'yi indirin. Diğer platform toplamları bakım ekranındaki kayıtlardan gelir. Öğretmen erişimi 403 döner. Uygulama UTC kullanır. 20 Aralık Türkiye saatindeki provanın UTC envanter tarihi 19 Aralık'tır. İlk Aralık rapor anlık görüntüsünde 16 deneme görüntülemesi, sıfır indirme vardı. Ayrı PHPUnit örneğinde bir görüntüleme ve bir indirme, dışarıdan beş olay ve bir çakışma ile hedefe kalan 494 doğrulandı. Dosya isteği sayılır, tamamlanmış aktarım veya tekil ziyaretçi ölçülmez.

Envanterde 20 yayın, dosyası doğrulanan 30 medya kullanımı ve değiştirilmesi gereken iki genel Padlet adresi var. İki adresi pano sahipleri yayın öncesinde doğrulamalı. Özel klasörü okuyamayan SSH hesabının CLI raporunda çıkan `review directory access` için portal envanterini esas alın. Genel dosya izni vermeyin. Çevrim içi bağlantı denetimi komut satırında çalışır.

### Aylık rapor

Uygulama dizininde çalıştırın. Ortak hostingde komut satırı erişimi yoksa panelin PHP zamanlanmış görevini kullanın. CSV dosyaları özel `storage/app/private/reports` dizinine yazılır. Aynı dönem yeniden çalıştırıldığında önceki çıktıyı yeniler. Kapanmış ayları kurumun erişim kısıtlı arşivine kopyalayın.

```sh
php artisan emwebe:report 2026-12
php artisan emwebe:inventory --online
```

- `usage-2026-12.csv` içinde `website` satırları gönderi, dil ve dosya bazında aylık toplamları verir. `month-total` aylık özettir. `to-date` satırları seçilen ay sonuna kadar birikir. Satır türlerini birbirine eklemeyin.
- Misafir detay istekleri ve sunucunun teslimata açtığı belge istekleri sayılır. Oturum açmış kullanıcılar, ön yükleme, HEAD, özel önizleme ve erişimi reddedilen istekler hariçtir. Tekrarlanan istekler ve botlar sayıya girebilir. Dosyanın cihaza tamamen indiği doğrulanamaz. IP, kimlik veya çocuk profili tutulmaz. Birden çok yayında kullanılan dosyanın kaynaksız doğrudan isteği `0 / und` olarak görünür.
- Diğer platformların ay sonuna kadar doğrulanmış birikmiş toplamını ve bilinen mükerrerlerini bakım ekranındaki **Other platforms** bölümüne platform ve ay bazında girin. Kaynağı ve okuma tarihini kaynak alanına yazın, ayrıca kurum arşivinde saklayın. Rapor her platformun son kaydını ayrı satırda gösterir. `--external` ve `--duplicates` yalnız tek seferlik elle düzeltme içindir ve kayıtlı toplamların yerine geçer. Kayıt yoksa dış toplam sıfırdır. `remaining-to-500` kalan olay sayısıdır.
- Temsili PHPUnit denemesinde bir görüntüleme ve bir indirme, beş dış olay ve bir mükerrerle birlikte altı olay ve 494 kalan verdi. İzin bitince istekler 404 döndü ve yeni sayaç oluşmadı.

### Kontrol ve sorun kaydı

`inventory-YYYY-MM-DD.csv` içindeki `review`, `missing`, `unpublished` ve `disabled` satırlarını filtreleyin. Gönderi veya medya kimliği, kontrol, sorumlu, hedef tarih, düzeltme ve tekrar test sonucu ile takip edin. Adresler site köküne göredir. `--online` yalnız Padlet ve YouTube için yönlendirmesiz HEAD kontrolü ekler. HTTP başarısı doğru panonun veya oynatmanın kanıtı değildir. Metin içi bağlantıları ve kaynakları misafir olarak elle açın. Süresi dolan medya için yeni izin doğrulanana kadar erişimi kapalı tutun.

| Kontrol | Önerilen rol | Son durum | Sonraki kontrol |
|---|---|---|---|
| MySQL ve özel dosya yedeği, dosya sayısı ve boyutu | Türkiye teknik ekip | Canlı yedek yok | 21.12.2026, ardından günlük |
| Ayrı ortamda dönüş ve kalıcı adresten örnek indirme | Türkiye teknik ekip | M5.4 kaydını kullan | 20.01.2027, ardından aylık |
| Kullanıcılar, okul rolleri, yönetici yedeği | Koordinatör ve okul yöneticileri | Kurum teyidi bekliyor | 04.01.2027, ardından aylık |
| Bağımlılık denetimi, PHP, tarama, video, kota ve maliyet | Türkiye teknik ekip | Hosting kararı açık | 04.01.2027, ardından aylık |
| Aylık rapor, bağlantılar, izinler, eksikler | Türkiye rapor sorumlusu ve yayıncı okullar | Dev provası | 04.01.2027, ardından ayın ilk iş günü |
| İki Padlet adresi | Pano sahipleri | Dev bağlantıları temsili | 04.01.2027 ve yayın öncesi |

### Kaynak dönemi ve kapanış

1 Kasım 2027–31 Temmuz 2028 arasında her ay envanteri saklayın. Kılavuz bölümlerini, 36 saatlik kurs sırasını ve iki panoyu kaynak sahipleriyle doğrulayın. Aynı `translation_group` içindeki dilleri karşılaştırın. Her eksik için Piešťany koordinasyonunda okul ve teslim tarihi belirleyin. Dil kapalıyken eksik çeviri kontrolü yapılmaz.

1–28 Şubat 2029 döneminde sonuç raporu, onaylı kalıcı adresler, alan adı ve sertifika yenileme tarihleri, ödenmiş dönem, yedek konumu ve son dönüş denemesini kaydedin. Teslim eden, devralan, yedek sorumlu, kurum onayı ve devir tarihi boş kalırsa kapanışı açık tutun. Yeni sorumlunun girişini ve kurtarma yolunu sınadıktan sonra ayrılanların site, hosting, posta ve alan adı erişimlerini kaldırın. Parola kaydetmeyin. Devir sonrası ilk aylık kontrol önerisi 1 Mart 2029.

## 20 Aralık 2026 · M6 dev uygulaması ve kabulü

Sürümler 5daa303, 8186980, 4933b63 ve fcada0f. Dev paketi 31 test, 650 doğrulama. Dokuzuncu migration `platform_counts` tablosunu ekler. Mevcut veriye dokunmaz.

| Görev | Eklenen | Dev kanıtı | Kapanış için gereken |
|---|---|---|---|
| M6.1 | Bakım ekranındaki **Other platforms** bölümüyle her platformun ay sonu birikmiş toplamı, mükerrer olayları ve kaynağı kaydedilir. Aynı platform ve ay güncellenir. Gelecek ay ve toplamdan büyük mükerrer reddedilir. Rapor her platformu `platform:` ve `platform overlaps:` satırlarıyla ayrı gösterir, eski ay için `(as of YYYY-MM)` yazar. `emwebe:report` ay verilmezse önceki ayı, `--external` verilmezse kayıtlı toplamları kullanır. | Misafir GET bir sayfa görüntülemesini 3'ten 4'e çıkardı, HEAD saymadı. Görsel dosyalar indirme sayılmaz. Belge indirmesi PHPUnit'te sayılıyor. Aralık raporu 51 görüntüleme, 449 kalan verdi. Geçici “Dev check” platformu 5 olay ve 1 mükerrerle rapora ayrı satır olarak girdi, kalan 445 oldu. Kayıt sonra silindi. | Canlıda ilk ay sonu raporu, Türkiye sorumlusunun gerçek platform verileri ve kurum arşivine kopya |
| M6.2 | Zamanlanmış `emwebe:reminders` her pazartesi 07:00 UTC'de etkin yöneticilere süresi geçmiş veya yedi gün içinde dolacak görevleri e-postayla gönderir. Posta hatası günlüğe yazılır ve komut başarısız döner. | Dev'de üç görev iki test yöneticisinin posta günlüğüne yazıldı. Pasif yönetici ve öğretmen almadı. | Gerçek sorumlular, SMTP ve hostingde URL görevi veya ziyaretle çalıştığının kanıtı |
| M6.3 | Envanter 30 gün içinde dolacak izinleri `review permission expires`, metin içi bağlantıları en fazla üç yönlendirme ve HEAD reddinde GET ile denetler. `emwebe:inventory --online --import` sonuçları bakım listesine aktarır. Panel taraması ve komut aynı aktarımı kullanır. Her ayın 1'inde 04:00 UTC'de çalışır. | Portal envanteri 30 medya `present`, 20 yayın `live`, iki Padlet `review board address` verdi. Tarama iki görevi açtı. Çevrim dışı HTTP sahtesiyle 404, 405 sonrası GET ve başarılı bağlantılar PHPUnit'te sınandı. Dev verisinde metin içi bağlantı ve YouTube yok. | Gerçek Padlet adresleri, canlıda ilk çevrim içi tarama ve kırık bağlantıların kapatılması |
| M6.4 | Envanter yayımlanmış kılavuz ve kurs bölümlerinde dil başına eksik veya tekrarlanan konumları `review missing position` ve `review duplicate position` olarak bildirir. | PHPUnit'te konum 1 tekrarı ve konum 2 eksiği iki görev açtı. İkinci aktarım yeni görev açmadı. | 1 Kasım 2027–31 Temmuz 2028 kaynak döneminde aylık kayıt |
| M6.5 | Devir görevleri bakım takviminde 2029 tarihleriyle duruyor. | Kod değişikliği gerekmedi. | Şubat 2029 kapanış ve devir kaydı |

**Zamanlayıcı** — Sabit cron ifadeleri kaldırıldı. `emwebe:due` her işi kendi döneminde bir kez çalıştırır: önceki ayın raporu, bu ayın envanteri, ISO haftasının hatırlatması. Son başarılı dönem önbellekte tutulur, kilit eşzamanlı çalışmayı önler. Üç tetikleyici var: oturum açmış portal GET ziyareti (saatte en fazla bir deneme, yanıttan sonra), panelin saatlik URL görevi veya dış servisle çağrılan `/cron/{CRON_TOKEN}` (hemen 202) ve isteğe bağlı `schedule:run`. Başarısız iş dönemini kaydetmez, sonraki tetiklemede yeniden denenir. Paketleyici 64 karakterlik CRON_TOKEN üretir. Dev kurulum provasında yanlış anahtar 404, doğru anahtar 202 döndü; ardından `usage-2026-11.csv` ve envanter dosyası oluştu. Gönderen adresi boş olduğu için hatırlatma günlüğe hata yazdı. Dev sunucusunda SSH hesabı özel medya klasörünü okuyamadığı için komut satırı envanterinde 30 `review directory access` görüldü; web tetikleyicileri PHP kullanıcısıyla çalıştığı için bu sorun oluşmaz.

**Kalan risk** — Gerçek SMTP, hostingde zamanlanmış çalışma, canlı sayaçlar ve diğer platformların gerçek verisi doğrulanmadı. Çevrim içi bağlantı denetiminde HTTP başarısı doğru içeriğin kanıtı değildir. Kaynak sahipleri bağlantıları elle açmalı.
