# EmWeBe · Claude için oturum devri

Kullanıcıyla Türkçe konuş. Genel site ve Partner Portal İngilizce. 20 Aralık 2026 tarihli son kapsam kararı **M5'e odaklan, M6'yı bırak** oldu. Yalnız geliştirme ortamında çalış. Canlı yayın yetkisi yok. Yeni kullanıcı talimatı gelene kadar M6'yı duraklatılmış tut, mevcut kodunu ve verilerini koru.

## Başlangıç

1. [Proje rehberini](AGENTS.md), [güncel durumu](milestones/status.md) ve [M5 kabul kaydını](milestones/M5-pilot-yayin.md) oku. Laravel değişikliklerinde [uygulama kurallarını](app/CLAUDE.md) izle. Ürün ve tasarım için [PRODUCT.md](PRODUCT.md) ve [DESIGN.md](DESIGN.md) geçerli.
2. `git status -sb`, `git log -5 --oneline` ve `git remote` çalıştır. Son uygulama sürümü `e3e7444`, ardından belge devri geliyor. Yeni kayıt varsa güncel durumu esas al. Kullanıcının yerelde sildiği `emwebe_logo2.png` dosyasını geri getirme veya commit etme. Etkin logo `emwebe_logo.png`.
3. Windows PowerShell'de kök dizinden çalış. `app/` Laravel, `assets/` ortak arayüz, `index.html` statik prototiptir. Dev sitesini incele. Bağlantı bilgileri yalnız bu bilgisayardaki `SERVER.local.md` ve `TEST-ACCOUNTS.md` içinde. Adres, hesap, parola, anahtar, OTP ve .env içeriğini yanıta, Git'e veya görüntülere taşıma.
4. [Çalıştırma akışını](README.md#geliştirme-ve-test) ve [dağıtım kurallarını](AGENTS.md#geliştirme-ortamı-ve-testler) izle. Kalıcı MySQL üzerinde sıfırlama, toplu temizleme veya demo ekimi yapma. PHPUnit bellekte SQLite kullanır. Yalnız kendi dosyalarını seçerek ekle. Dev ağacı kirliyse önce farkı incele.

## Nereden devam edilmeli?

M1–M4 tamamlandı. M5.3 ve M5.4 kabul edildi. **İlk bağımsız kontrol M5.2 ekran okuyucu denemesi.** M5.1 kurum pilotu görevlilerle yapılabilir. M0.4–M0.6 ve M5.5–M5.6 kurum ve hosting teyitlerine bağlı.

| İş | Doğrulanan | Kapanış için gereken |
|---|---|---|
| M5.1 | İzole kopyada altı öğretmen, altı iade, altı yeniden gönderim ve yayın. Bellek içi postada 12 doğru alıcı | Altı gerçek görevli, kurumun test posta kutularına teslim, sorun ve yeniden deneme kaydı |
| M5.2 | Chrome 159, %200 yakınlaştırma, klavye, erişilebilirlik ağacı, axe, hareket azaltma, mobil ağ ve dokunma benzetimi. Edge 159 detay kontrolü | Ekran okuyucuyla dinleme, fiziksel cihaz ve eksik koşul karşılaştırmaları |
| M5.3–4 | Ortak dosyada izin iptali ve izole MySQL geri dönüşü | Prova komutu ve sınırları M5 kaydında. Üretim yedeği ayrı doğrulanacak |
| M5.5 | Onaya bağlı `/site-information` ve hosting paketinde pilot verisi denetimi | Beş metin ve kurum onayları, güncel temiz paket provası, gerçek kaldırma kanalı |
| M5.6 | Rol bazlı `/portal/guide` ve dev yayın akışı | Alan adı, açık yayın yetkisi, sorumlu, yayın tarihi ve canlı kontroller |

Son tam dev testi **24 test, 561 doğrulama**. Sekiz migration uygulandı. PHP 8.3 uyumluluğunu koru. Normal dev ortamında Türkçe içerik ve yönetici giriş kodu kapalı. Testlerdeki etkinleştirmeler kalıcı ayar değildir. Gerçek SMTP ve canlı hosting denenmedi. Doğrulama kaydını [M5](milestones/M5-pilot-yayin.md) ve [durum](milestones/status.md) dosyalarında güncelle. Açık görevi kanıt oluşunca kapat.
