# M0 · Hazırlık ve geliştirme ortamı

[Durum kaydı](status.md) · [M1 · Kişisel hesaplar ve yetkiler](M1-hesaplar.md)

**Hedef** — Prototipten üretim uygulamasına geçmek için çalıştırılabilir bir ortam, medya kapasitesi ve doğrulanmış kurum bilgileri hazırla.

**Ön koşul** — Yok. Başlangıç noktası bu dosya.

## Yerel geliştirme

- [x] **M0.1** Mevcut dosyaları ve yerel araçları incele. Prototipin sınırlarını ve eksik araçları durum kaydına yaz.
- [x] **M0.2** Yerel geliştirme yolunu doğrula. İlk aday Docker Compose. Docker motoru ve Compose çalıştığında PHP, Composer, MySQL ve medya işçisi için kullanılacak ortamı belgeleyip örnek bağlantıyı dene. Yerel PHP kurulumu seçilirse aynı kontrolleri orada yap.
- [x] **M0.3** Temiz bir test veritabanında bağlantı ve yazma denemesi yap. Özel depoya yazılan deneme dosyasının genel URL ile okunamadığını doğrula. Kurulum, başlatma ve durdurma komutlarını kaydet.

**Ara kontrol** — Başka bir geliştirici talimatlarla aynı ortamı açıp deneme kaydını okuyabilmeli.

## Yayın ortamı ve kurumlar

- [ ] **M0.4** Hedef sunucuda temsili bir telefon videosuyla yükleme, kuyruk, dönüştürme ve mobil oynatma denemesi yap. Boyut, süre, işlem süresi, hata ve tekrar deneme sonuçlarını yaz.
- [ ] **M0.5** Alan adı, depolama, trafik, işçi ve yedekleme giderlerini aynı dönem için hesapla. Başvurudaki 1.000 avroluk site bütçesiyle karşılaştır. Dosya sınırlarını ölçümlere göre belirle.
- [ ] **M0.6** Beş ülke ve altı okulun görünen adlarını, davet sorumlularını, içerik izin sürecini, kaldırma kanalını ve proje sonrası bakım sorumlusunu kurumlarla doğrula. Kişisel iletişim bilgilerini proje belgelerinde tutma.

## Tamamlanma ölçütü

Yerel kurulum tekrarlanabilir, video kapasitesi ölçülmüş ve açık kurumsal kararlar sonuçlanmış olmalı. M0.2 ve M0.3 sonrasında M1 başlayabilir. Hedef sunucu kararları beklenirken yerel geliştirme sürer.

## Yerel ölçüm · 19 Aralık 2026

[Kurulum ve çalıştırma](../README.md) adımlarıyla temiz MySQL 8.4 veritabanında göçler ve altı okul kaydı tamamlandı. Özel diske yazma başarılı oldu. Aynı dosyaya /storage üzerinden erişim HTTP 403 döndürdü.

`docker compose exec web php artisan emwebe:media-check` yerel kuyrukta sentetik video üretir. Komutun yazdırdığı özel rapor yolunu işçi tamamladıktan sonra kontrol et. Üç saniyelik 1280×720 giriş 2.794.606 bayttı. 854×480 H.264 çıkış 297.419 bayt, dönüştürme 0,425 saniye, toplam iş 0,771 saniye sürdü. İlk deneme başarılıydı. Bu sonuçtan dosya sınırı türetilmedi.

M0.4 için hedef sunucuda izinli telefon videosu, yükleme ve mobil oynatma, kesinti ve tekrar denemesi gerekiyor. M0.5 için alan adı, barındırma, depolama, trafik, işçi ve yedekleme ücretlerini aynı sözleşme süresinde vergi dahil avroya çevir. Toplam ödeneği 1.000 avro kabul edersek 36 aylık bir senaryoda aylık ortalama üst sınır 27,78 avro olur. Gerçek dönem ve teklifler bekleniyor. M0.6 için altı okulun geçici adları [seed dosyasında](../app/database/seeders/DatabaseSeeder.php). Kurum teyidi alınmadı.

