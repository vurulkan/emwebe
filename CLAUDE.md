# EmWeBe · Claude için oturum devri

Kullanıcıyla Türkçe konuş. Genel site ve Partner Portal İngilizce. 20 Aralık 2026 tarihli son kullanıcı kararı: **M5'e devam et, sonra M6'yı da dev ortamında yap.** İkisi de dev ortamında yapıldı. Yalnız geliştirme ortamında çalış. Canlı yayın yetkisi yok.

## Başlangıç

1. [Proje rehberini](AGENTS.md), [güncel durumu](milestones/status.md), [M5 kaydını](milestones/M5-pilot-yayin.md), [M6 kaydını](milestones/M6-bakim-arsiv.md) ve [M7 kaydını](milestones/M7-cok-dil.md) oku. Laravel değişikliklerinde [uygulama kurallarını](app/CLAUDE.md) izle. Ürün ve tasarım için [PRODUCT.md](PRODUCT.md) ve [DESIGN.md](DESIGN.md) geçerli.
2. `git status -sb`, `git log -5 --oneline` ve `git remote` çalıştır. Son uygulama sürümü `79c8236`, ardından belge kaydı geliyor. Yeni kayıt varsa güncel durumu esas al. Kullanıcının yerelde sildiği `emwebe_logo2.png` dosyasını geri getirme veya commit etme. Etkin logo `emwebe_logo.png`.
3. Windows PowerShell'de kök dizinden çalış. `app/` Laravel, `assets/` ortak arayüz, `index.html` statik prototiptir. Dev sitesini incele. Bağlantı bilgileri yalnız bu bilgisayardaki `SERVER.local.md` ve `TEST-ACCOUNTS.md` içinde. Adres, hesap, parola, anahtar, OTP ve .env içeriğini yanıta, Git'e veya görüntülere taşıma.
4. [Çalıştırma akışını](README.md#geliştirme-ve-test) ve [dağıtım kurallarını](AGENTS.md#geliştirme-ortamı-ve-testler) izle. Kalıcı MySQL üzerinde sıfırlama, toplu temizleme veya demo ekimi yapma. PHPUnit bellekte SQLite kullanır. Yerel PHP 8.4'te GD yok. Görsel testleri dev sunucusunda çalıştır. Yalnız kendi dosyalarını seçerek ekle. Dev ağacı kirliyse önce farkı incele.

## Nereden devam edilmeli?

M1–M4 tamamlandı. M5.3 ve M5.4 kabul edildi. Kalan M5 ve M6 maddeleri dış girdilere bağlı. M7 (çok dilli site ve portal) dev'de kabul edildi: M7.1–M7.10; kapanış kurumun çeviri onayına bağlı.

| İş | Doğrulanan | Kapanış için gereken |
|---|---|---|
| M5.1 | İzole kopyada altı öğretmen, altı iade, altı yeniden gönderim ve yayın. Bellek içi postada 12 doğru alıcı | Altı gerçek görevli, kurumun test posta kutularına teslim, sorun ve yeniden deneme kaydı |
| M5.2 | Chrome 159 ve NVDA 2026.3.2 ile masaüstü dinleme, normal ve azaltılmış hareket, yavaş ağ. Kanıt NVDA IO günlüğü. Betikler `app/tests/screen-reader` | Fiziksel Android ve TalkBack, iPhone ve VoiceOver. İsteğe bağlı Windows Ekran Okuyucusu ve Edge |
| M5.5 | On beş migration ile temiz paket (M7.9'da yinelendi), ayrı MySQL'de kurulum, `app/tests/install-rehearsal.sh` | Beş kurum metni ve onayları, gerçek kaldırma kanalı |
| M5.6 | Rol bazlı `/portal/guide` ve dev yayın akışı | Alan adı, açık yayın yetkisi, sorumlu, yayın tarihi ve canlı kontroller |
| M6.1–M6.5 | Platform bazında dış toplamlar, zamanlanmış rapor, çevrim içi envanter ve görev aktarımı, izin, bağlantı ve konum denetimi, haftalık hatırlatma | Canlı yayın, SMTP, hostingde URL görevi veya ziyaretle çalışma kanıtı, gerçek platform verisi, kaynak dönemi ve devir kayıtları |
| M7.1–M7.3 | Dil listesi, `/tr/...` adresleri, `hreflang`, yönlendirme, beş dilde ziyaretçi sözlüğü ([M7](milestones/M7-cok-dil.md)) | Kurumun çeviri onayı (M7.5) |
| M7.4 | Portal ekranları, e-postalar ve doğrulama iletileri beş dilde; Account'ta ve giriş sayfalarında dil seçimi; davet dili okul ülkesinden | Kurumun çeviri onayı (M7.5) |
| M7.5 | Translations ekranı, dil başına CSV, veritabanında kurum çevirisi, Site translator rolü (atanan diller, yönetici onayı) | Kurumun gerçek CSV'si ve çevirmen hesapları |
| M7.6 | Çeviri İngilizce iskeleti izler (medya ve ayarlar ortak), dil sekmeleri, yanda İngilizce referans, okulun öğretmenleri çevirir, İngilizce yayımlanmadan çeviri yayımlanmaz | Kurumun çeviri onayı |
| M7.7 | Ziyaretçi listelerinde English etiketli yedek, kendi dili önce, ana sayfada tek kart, İngilizce kelimeyle arama | Gerçek çeviriyle ekranda karışık liste |
| M7.8 | Küre + kod dil menüsü sitede, telefon menüsünde, giriş sayfalarında ve portal çubuğunda (hesap diline yazar) | Ekran okuyucu denemesi M7.9'da |
| M7.10 | Translator rolü, "To translate" listesi (Missing, Needs update), editörde değişen İngilizce işaretleri | Gerçek çevirmen hesabıyla deneme |
| M7.9 | Altı dil × 1440/1024/390 ölçümü (522 site, 576 portal sayfası), menü sığmazsa ☰, paket `lang/` içerir, 15 migration ile kurulum provası, NVDA ile dil değişimi | Kurumun çeviri onayı; fiziksel mobil ekran okuyucu M5.2'de |

Kurum veya cihaz girdisi gelmeden M5 ve M6'da yeni iş açma. Sırada fiziksel mobil ekran okuyucu denemesi var; kullanıcıdan cihaz veya sonuç beklenir.

**M7'ye başlama.** Kullanıcı "M7'ye başla" derse bu açık bir başlama talimatıdır; M7'nin "kullanıcı istemeden kodlamaya başlama" notu bununla kalkar. [M7 kaydındaki](milestones/M7-cok-dil.md) kararları yeniden sorma: en, tr, lv, pl, sk, el; İngilizce zorunlu ve önce girilir; site ve portal tarayıcı diliyle açılır, üstte dil seçici, seçim hatırlanır; eksik çeviride etiketli İngilizce; `/tr/...` ön ekli adresler; dil ataması olmayan Translator rolü ve "To translate" listesi; çeviriler yönetici onayına gider. M7.1–M7.10 dev'de bitti; kurum girdisi gelmeden yeni M7 işi açma. Portal arayüzü sade kalmalı; tek dil açıkken dil sekmeleri ve seçiciler görünmez. Bu oturumdaki medya kuralını koru: fotoğraf, video, YouTube ve dosya editörde konduğu yerde görünür, ayrı galeri veya Files bölümü yoktur ([DESIGN.md](DESIGN.md)). Çeviri aynı yerde kendi dosyasını, videosunu veya bağlantısını kullanabilir; fotoğraf ve ayarlar ortaktır. Sitede eksik çeviri için "English" etiketi gösterilmez. Çevirisi olmayan yazı ziyaretçinin dil önekinde açılır; site dili değişmez, yalnız yazı metni İngilizcedir. Açık soru: arayüz çevirilerini kurumda kim yapacak; kodlamayı engellemez.

Son tam dev testi **63 test, 11837 doğrulama**. Dev `.env` içinde `EMWEBE_LANGUAGES=en,tr,lv,pl,sk,el`; PHPUnit `en` ile çalışır. On beş migration uygulandı. Yeni portal metni `__()` ile yazılır ve beş sözlüğe eklenir; ardından `php tests/lang-keys.php --write` ile `lang/places.json` güncellenir, dil testi eksikleri yakalar. Kurumun düzelttiği çeviriler `translations` tablosundadır ve JSON taslağının önüne geçer. Giriş güvenliği Settings → Sign-in security ekranında: yönetici e-posta kodu açık/kapalı, doğrulama uygulaması (TOTP) kapalı / isteğe bağlı / yöneticilere zorunlu. Kurulum ekranı `bacon/bacon-qr-code` ile SVG QR kodu gösterir (kullanıcı onaylı bağımlılık, GD gerekmez, iconv gerekir). Acil kapatma `settings` tablosundan veya `emwebe:security` komutuyla yapılır, ayrıntı hosting rehberinde. Portal kullanılabilirlik turu (kişiler, posta ayarları, medya pencereleri, editör) dev'de; kayıtlı SMTP ayarı dev'de girilmedi. PHP 8.3 uyumluluğunu koru. Normal dev ortamında Türkçe içerik ve yönetici giriş kodu kapalı. Bakım işleri `emwebe:due` ile portal ziyaretinde, gizli `/cron/{token}` adresinde veya `schedule:run` ile dönem başına bir kez çalışır. Dev'de ziyaret tetikleyicisi açık; panel URL görevi kurulmadı. Gerçek SMTP ve canlı hosting denenmedi. Doğrulama kaydını ilgili aşama dosyasında ve [durum](milestones/status.md) dosyasında güncelle. Açık görevi kanıt oluşunca kapat.
