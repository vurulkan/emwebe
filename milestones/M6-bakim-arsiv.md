# M6 · Bakım, raporlama ve devir

> **Duraklatıldı · 20 Aralık 2026** — Kullanıcı M5 ile devam etme kararı aldı. Yeniden talimat gelene kadar M6 işi başlatma. Aşağıdaki tarihler öneridir. Duraklatmadan önce yöneticiye özel /portal/maintenance ekranı, envanterden görev alma, sorumlu rol, tarih ve kontrol geçmişi eklendi. Bu hazırlık canlı bakım dönemi kabulü sayılmaz.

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

Yönetici olarak **All posts → Reports and maintenance** bölümünden dönem ile diğer platform ve çakışma sayılarını girip iki CSV'yi indirin. Öğretmen erişimi 403 döner. Uygulama UTC kullanır. 20 Aralık Türkiye saatindeki provanın UTC envanter tarihi 19 Aralık'tır. İlk Aralık rapor anlık görüntüsünde 16 deneme görüntülemesi, sıfır indirme vardı. Ayrı PHPUnit örneğinde bir görüntüleme ve bir indirme, dışarıdan beş olay ve bir çakışma ile hedefe kalan 494 doğrulandı. Dosya isteği sayılır, tamamlanmış aktarım veya tekil ziyaretçi ölçülmez.

Envanterde 20 yayın, dosyası doğrulanan 30 medya kullanımı ve değiştirilmesi gereken iki genel Padlet adresi var. İki adresi pano sahipleri yayın öncesinde doğrulamalı. Özel klasörü okuyamayan SSH hesabının CLI raporunda çıkan `review directory access` için portal envanterini esas alın. Genel dosya izni vermeyin. Çevrim içi bağlantı denetimi komut satırında çalışır.

### Aylık rapor

Uygulama dizininde çalıştırın. Ortak hostingde komut satırı erişimi yoksa panelin PHP zamanlanmış görevini kullanın. CSV dosyaları özel `storage/app/private/reports` dizinine yazılır. Aynı dönem yeniden çalıştırıldığında önceki çıktıyı yeniler. Kapanmış ayları kurumun erişim kısıtlı arşivine kopyalayın.

```sh
php artisan emwebe:report 2026-12
php artisan emwebe:inventory --online
```

- `usage-2026-12.csv` içinde `website` satırları gönderi, dil ve dosya bazında aylık toplamları verir. `month-total` aylık özettir. `to-date` satırları seçilen ay sonuna kadar birikir. Satır türlerini birbirine eklemeyin.
- Misafir detay istekleri ve sunucunun teslimata açtığı belge istekleri sayılır. Oturum açmış kullanıcılar, ön yükleme, HEAD, özel önizleme ve erişimi reddedilen istekler hariçtir. Tekrarlanan istekler ve botlar sayıya girebilir. Dosyanın cihaza tamamen indiği doğrulanamaz. IP, kimlik veya çocuk profili tutulmaz. Birden çok yayında kullanılan dosyanın kaynaksız doğrudan isteği `0 / und` olarak görünür.
- Diğer platformların ay sonuna kadar doğrulanmış toplamını `--external`, bu toplam içindeki bilinen mükerrerleri `--duplicates` ile girin. Her platformun adı, rapor tarihi, toplamı ve çakışma gerekçesini kurum arşivinde saklayın. Varsayılan sıfır, dış verinin eklenmediğini gösterir. `remaining-to-500` kalan olay sayısıdır.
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
