# M0 · Hazırlık ve geliştirme ortamı

[Durum kaydı](status.md) · [M1 · Kişisel hesaplar ve yetkiler](M1-hesaplar.md)

**Hedef** — Prototipten üretim uygulamasına geçmek için çalıştırılabilir bir ortam, medya kapasitesi ve doğrulanmış kurum bilgileri hazırla.

**Ön koşul** — Yok. Başlangıç noktası bu dosya.

## Yerel geliştirme

- [x] **M0.1** Mevcut dosyaları ve yerel araçları incele. Prototipin sınırlarını ve eksik araçları durum kaydına yaz.
- [ ] **M0.2** Yerel geliştirme yolunu doğrula. İlk aday Docker Compose. Docker motoru ve Compose çalıştığında PHP, Composer, MySQL ve medya işçisi için kullanılacak ortamı belgeleyip örnek bağlantıyı dene. Yerel PHP kurulumu seçilirse aynı kontrolleri orada yap.
- [ ] **M0.3** Temiz bir test veritabanında bağlantı ve yazma denemesi yap. Özel depoya yazılan deneme dosyasının genel URL ile okunamadığını doğrula. Kurulum, başlatma ve durdurma komutlarını kaydet.

**Ara kontrol** — Başka bir geliştirici talimatlarla aynı ortamı açıp deneme kaydını okuyabilmeli.

## Yayın ortamı ve kurumlar

- [ ] **M0.4** Hedef sunucuda temsili bir telefon videosuyla yükleme, kuyruk, dönüştürme ve mobil oynatma denemesi yap. Boyut, süre, işlem süresi, hata ve tekrar deneme sonuçlarını yaz.
- [ ] **M0.5** Alan adı, depolama, trafik, işçi ve yedekleme giderlerini aynı dönem için hesapla. Başvurudaki 1.000 avroluk site bütçesiyle karşılaştır. Dosya sınırlarını ölçümlere göre belirle.
- [ ] **M0.6** Beş ülke ve altı okulun görünen adlarını, davet sorumlularını, içerik izin sürecini, kaldırma kanalını ve proje sonrası bakım sorumlusunu kurumlarla doğrula. Kişisel iletişim bilgilerini proje belgelerinde tutma.

## Tamamlanma ölçütü

Yerel kurulum tekrarlanabilir, video kapasitesi ölçülmüş ve açık kurumsal kararlar sonuçlanmış olmalı. M0.2 ve M0.3 sonrasında M1 başlayabilir. Hedef sunucu kararları beklenirken yerel geliştirme sürer.

