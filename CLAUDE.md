# EmWeBe · Claude için oturum devri

Kullanıcıyla Türkçe konuş. Genel site ve Partner Portal İngilizce. 20 Aralık 2026 tarihli son kullanıcı kararı: **M5'e devam et, sonra M6'yı da dev ortamında yap.** İkisi de dev ortamında yapıldı. Yalnız geliştirme ortamında çalış. Canlı yayın yetkisi yok.

## Başlangıç

1. [Proje rehberini](AGENTS.md), [güncel durumu](milestones/status.md), [M5 kaydını](milestones/M5-pilot-yayin.md) ve [M6 kaydını](milestones/M6-bakim-arsiv.md) oku. Laravel değişikliklerinde [uygulama kurallarını](app/CLAUDE.md) izle. Ürün ve tasarım için [PRODUCT.md](PRODUCT.md) ve [DESIGN.md](DESIGN.md) geçerli.
2. `git status -sb`, `git log -5 --oneline` ve `git remote` çalıştır. Son uygulama sürümü `808f487`, ardından belge kaydı geliyor. Yeni kayıt varsa güncel durumu esas al. Kullanıcının yerelde sildiği `emwebe_logo2.png` dosyasını geri getirme veya commit etme. Etkin logo `emwebe_logo.png`.
3. Windows PowerShell'de kök dizinden çalış. `app/` Laravel, `assets/` ortak arayüz, `index.html` statik prototiptir. Dev sitesini incele. Bağlantı bilgileri yalnız bu bilgisayardaki `SERVER.local.md` ve `TEST-ACCOUNTS.md` içinde. Adres, hesap, parola, anahtar, OTP ve .env içeriğini yanıta, Git'e veya görüntülere taşıma.
4. [Çalıştırma akışını](README.md#geliştirme-ve-test) ve [dağıtım kurallarını](AGENTS.md#geliştirme-ortamı-ve-testler) izle. Kalıcı MySQL üzerinde sıfırlama, toplu temizleme veya demo ekimi yapma. PHPUnit bellekte SQLite kullanır. Yerel PHP 8.4'te GD yok. Görsel testleri dev sunucusunda çalıştır. Yalnız kendi dosyalarını seçerek ekle. Dev ağacı kirliyse önce farkı incele.

## Nereden devam edilmeli?

M1–M4 tamamlandı. M5.3 ve M5.4 kabul edildi. Kalan M5 ve M6 maddeleri dış girdilere bağlı.

| İş | Doğrulanan | Kapanış için gereken |
|---|---|---|
| M5.1 | İzole kopyada altı öğretmen, altı iade, altı yeniden gönderim ve yayın. Bellek içi postada 12 doğru alıcı | Altı gerçek görevli, kurumun test posta kutularına teslim, sorun ve yeniden deneme kaydı |
| M5.2 | Chrome 159 ve NVDA 2026.3.2 ile masaüstü dinleme, normal ve azaltılmış hareket, yavaş ağ. Kanıt NVDA IO günlüğü. Betikler `app/tests/screen-reader` | Fiziksel Android ve TalkBack, iPhone ve VoiceOver. İsteğe bağlı Windows Ekran Okuyucusu ve Edge |
| M5.5 | Dokuz migration ile temiz paket, ayrı MySQL'de kurulum, `app/tests/install-rehearsal.sh` | Beş kurum metni ve onayları, gerçek kaldırma kanalı |
| M5.6 | Rol bazlı `/portal/guide` ve dev yayın akışı | Alan adı, açık yayın yetkisi, sorumlu, yayın tarihi ve canlı kontroller |
| M6.1–M6.5 | Platform bazında dış toplamlar, zamanlanmış rapor, çevrim içi envanter ve görev aktarımı, izin, bağlantı ve konum denetimi, haftalık hatırlatma | Canlı yayın, SMTP, hostingde URL görevi veya ziyaretle çalışma kanıtı, gerçek platform verisi, kaynak dönemi ve devir kayıtları |

Kurum veya cihaz girdisi gelmeden yeni iş açma. Sırada fiziksel mobil ekran okuyucu denemesi var. Kullanıcıdan cihaz veya sonuç beklenir.

Son tam dev testi **47 test, 920 doğrulama**. On iki migration uygulandı. Giriş güvenliği Settings → Sign-in security ekranında: yönetici e-posta kodu açık/kapalı, doğrulama uygulaması (TOTP) kapalı / isteğe bağlı / yöneticilere zorunlu. Kurulum ekranı `bacon/bacon-qr-code` ile SVG QR kodu gösterir (kullanıcı onaylı bağımlılık, GD gerekmez, iconv gerekir). Acil kapatma `settings` tablosundan veya `emwebe:security` komutuyla yapılır, ayrıntı hosting rehberinde. Portal kullanılabilirlik turu (kişiler, posta ayarları, medya pencereleri, editör) dev'de; kayıtlı SMTP ayarı dev'de girilmedi. PHP 8.3 uyumluluğunu koru. Normal dev ortamında Türkçe içerik ve yönetici giriş kodu kapalı. Bakım işleri `emwebe:due` ile portal ziyaretinde, gizli `/cron/{token}` adresinde veya `schedule:run` ile dönem başına bir kez çalışır. Dev'de ziyaret tetikleyicisi açık; panel URL görevi kurulmadı. Gerçek SMTP ve canlı hosting denenmedi. Doğrulama kaydını ilgili aşama dosyasında ve [durum](milestones/status.md) dosyasında güncelle. Açık görevi kanıt oluşunca kapat.
