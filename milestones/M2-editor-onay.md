# M2 · İçerik editörü ve yayın onayı

[Durum kaydı](status.md) · [M1 · Kişisel hesaplar ve yetkiler](M1-hesaplar.md) · [M3 · Medya kütüphanesi ve metin içi ekler](M3-medya.md)

**Hedef** — Bir öğretmen telefondan taslak hazırlayıp incelemeye yollar. Yönetici iade eder, düzenler veya yayımlar.

**Ön koşul** — M1 hesapları ve yetki denetimleri.

## Yazma ve kaydetme

Görsel referanslar [öğretmen paneli](../.impeccable/review/portal-teacher.png), [editör](../.impeccable/review/portal-editor.png) ve [inceleme ekranı](../.impeccable/review/portal-review.png). Yazı listesi, yeni yazı, düzenleme, medya seçimi, önizleme ve onay akışlarını modal açmadan test et. Siteye dönüş ve çıkış erişilebilir kalmalı.

- [x] **M2.1** Gönderi, dil ve sürüm kayıtlarını oluştur. Yazar, okul ve türü kaydet. Çalışma sürümü ile yayındaki sürümü ayrı tut.
- [x] **M2.2** Beş türü aynı “New post” akışında sun. Etkinlik için konu, süre, malzeme ve uyarlama, kılavuz bölümü ve kurs modülü için sıra, Padlet için pano seçimi ve bağlantı göster.
- [x] **M2.3** Sıralı blok editöründe paragraf, başlık, liste ve bağlantı ekle. Klavyeyle taşıma, silme ve geri alma sağla. Otomatik kayıt saatini ve hata durumunu göster. Yenilemeden sonra aynı sıra geri gelsin.

**Ara kontrol** — İki öğretmen ayrı taslaklar oluşturur. Biri diğerinin taslağını “My posts” listesinde göremez, doğrudan adresle değiştiremez. Medya blokları M3'te bu editöre bağlanır.

## İnceleme ve yayın

- [x] **M2.4** Haberlerde birden fazla yayımlanmış etkinliği sırayla ilişkilendir. Başka okulun etkinliği seçilebilsin. Yayından kaldırılan bağlantı gizlensin.
  - Başlık, ülke, şehir ve kategoriyle sunucuda ara. Beşli sayfalama kullan. 10.000 kayıtla ilk, ara, son ve boş sonuç sayfalarını dene. Sonuçlar değişirken seçili adlar ve sayaç ayrı görünmeli.
  - Farklı sayfalardan seçim yap, birini kaldır, taslağı aç, önizle ve onaya gönder. Tekrar eden ilişki olmamalı. Sıra korunmalı. Aramada Enter formu göndermemeli. Klavyeyle seçim, kaldırma ve sayfa değiştirme çalışmalı.
- [x] **M2.5** Önizleme, incelemeye gönderme, yönetici kuyruğu, düzenleme, gerekçeli iade, yeniden gönderme ve yayın akışını beş türde dene. Yönetici geri bildirimini yalnız yetkili panelde göster.
- [x] **M2.6** Basit bir genel adreste yalnız onaylı sürümü göster. Öğretmenin yayımlama isteğini reddet. Yayında yapılan değişiklik tekrar onaylanana kadar eski sürüm açık kalsın.
- [x] **M2.7** Aynı sürüme iki yönetici karar verdiğinde ikinci işlemi durdur. Düzenleyen, karar veren, gerekçe ve zaman kaydıyla geçmişi doğrula. Yayından kaldırma işlemini dene.

## Tamamlanma ölçütü

Telefon üzerinden gönderimden ziyaretçi görünümüne kadar bir tam döngü ve bir iade döngüsü tamamlanmalı. Özel geri bildirim, taslak veya yeni sürüm ziyaretçiye görünmemeli. Ziyaretçi yorumu için form ya da kayıt uç noktası bulunmamalı.

## Doğrulama

[Portal testleri](../app/tests/Feature/PortalTest.php) ve [kurulum](../README.md) üzerinden tekrar çalıştırılabilir. İngilizce metin blokları, önizleme, inceleme ve sürüm geçmişi Laravel uygulamasında çalışır. İlk geçerli öğretmen taslağından itibaren otomatik kayıt vardır. Yönetici değişiklikleri açık bir kaydetme işlemiyle incelemeye alınır. Eşzamanlı kararlar için satır kilidi ve sürüm kontrolü uygulanır. İkinci karar aynı sürümle tekrar gönderilerek HTTP 409 yanıtı doğrulandı. Medya blokları M3 kapsamındadır.

