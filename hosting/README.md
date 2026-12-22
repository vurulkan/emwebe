# EmWeBe · Paylaşımlı hostinge elle kurulum

Bu rehber ilk kurulum içindir. Sunucuda Docker, SSH, Node.js, Composer, FFmpeg veya sürekli çalışan kuyruk işçisi gerekmez. Paket kök alan adı veya alt alan adı için hazırlanır. Bir alt klasöre kurulum denenmedi.

## 1. Paketi hazırla

Yalnız teslim edilecek sürümden üretilmiş ve denenmiş `EmWeBe-hosting.zip` varsa 2. adıma geç. On beş migration ile temiz paket provası 20 Aralık 2026'da dev sunucusunda ayrı bir MySQL üzerinde geçti; altı dil açılarak sözlüklerin pakette olduğu da denendi. Yayın adayı değişirse paketi yeniden üret ve provayı tekrarla. GitHub'ın kaynak kodu ZIP'i bağımlılıkları içermez.

Yeni paket oluşturmak için bilgisayarında PHP 8.3 veya 8.4, ZIP uzantısı ve Composer PHAR kullan. Depo kökünde çalıştır.

```sh
php hosting/build.php /tam/yol/composer.phar
```

Bu işlem `dist/EmWeBe-hosting.zip` üretir. Aynı klasördeki zaman damgalı dizin paketin açılmış halidir. Paket her seferinde yeni bir APP_KEY içerir. ZIP'i ve açılmış kopyayı özel tut. Kaynak deposuna yükleme. Site güncellemelerinde mevcut .env ve APP_KEY değerlerini koru.

## 2. Paneli ve klasörleri hazırla

- PHP 8.3 veya 8.4, MySQL 8, HTTPS ve Apache uyumlu URL yönlendirme (.htaccess) kullan. PHP uzantıları arasında PDO MySQL, mbstring, OpenSSL, ctype, fileinfo, XML, DOM, curl, tokenizer, session ve iconv bulunmalı. iconv, iki adımlı giriş kurulumundaki QR kodu için gerekir.
- Var olan bir site varsa önce dosya ve veritabanı yedeğini al. Boş bir site kökü ve boş bir veritabanı seç. Panelden MySQL kullanıcısını oluştur ve yalnız bu veritabanı için yetkilendir.
- Arşivi bilgisayarında aç. FTP veya dosya yöneticisiyle **emwebe** klasörünü web kökünün bir üstüne, **public_html** ile yan yana koy. **public_html içindekileri** alan adının belge köküne taşı. Gizli dosyaların da aktarıldığından emin ol.

```text
hesap/
  emwebe/
    .env
    app/
    bootstrap/
    storage/
    vendor/
  public_html/
    .htaccess
    index.php
    assets/
    portal.css
    portal.js
```

Web kökünün adı httpdocs ise aynı düzen geçerlidir. index.php kardeş dizin olan ../emwebe yolunu kullanır. Hosting PHP'nin üst dizine erişimini kısıtlıyorsa panelden bu özel dizine erişim tanımlat. .env, vendor, SQL dosyaları ve ZIP web köküne konulmamalı.

PHP işleminin emwebe/storage ve emwebe/bootstrap/cache dizinlerine yazabildiğini kontrol et. Dosya yöneticisi boş klasörleri atladıysa storage/app/private, storage/framework/cache/data, storage/framework/sessions, storage/framework/views, storage/logs ve bootstrap/cache klasörlerini oluştur. Herkese yazma izni verme.

## 3. İlk kurulumu PHP ile yap

1. Hosting panelinde boş bir MySQL veritabanı ve yalnızca bu veritabanı için yetkili bir kullanıcı oluştur. SQL dosyası içe aktarman gerekmez.
2. Özel `emwebe/.env` dosyasına APP_URL için sitenin HTTPS adresini, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME ve DB_PASSWORD için paneldeki değerleri gir. APP_ENV=production, APP_DEBUG=false ve paketteki APP_KEY değerini koru.
3. Davet ve parola sıfırlama için MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS ve MAIL_SCHEME ayarlarını yap. MAIL_FROM_ADDRESS şablonda `CHANGE_ME` olarak gelir. Geçerli bir adres girilmezse yönetici giriş kodu gönderilemez ve giriş ekranı posta ayarlarını kontrol etme uyarısı verir. Yönetici girişinde e-posta kodu varsayılan olarak açık. Kapatmak için ADMIN_SIGN_IN_CODE=false kullan.
4. HTTPS üzerinden `/install` adresini aç. Özel .env dosyasındaki SETUP_TOKEN değerini kurulum anahtarı alanına yapıştır. İlk yöneticinin adını, e-postasını ve parolasını gir. Uygulama tabloları, beş ülkeyi, altı okulu ve ilk yöneticiyi oluşturur. Örnek içerikler ve test kullanıcıları yüklenmez.
5. Başarılı kurulumdan sonra /login açılır. /install otomatik kapanır. .env içindeki SETUP_TOKEN değerini boşalt. People ekranından diğer kullanıcıları davet et.
6. Kurulum engellenirse veritabanının boş olduğunu, bağlantı ayarlarını, PHP yazma yetkilerini ve özel storage/logs kayıtlarını kontrol et. Mevcut sitelerde kurulum ekranını kullanma.

## 4. Kontrol

- Ana sayfa, logolar, Resources menüsü, /login ve /up açılmalı. Yayında deneme kayıtları yer almaz. İlk onaydan önce etkinlik alanı boş durum mesajı gösterir.
- Öğretmen daveti, taslak, önizleme, incelemeye gönderme, yönetici onayı ve ziyaretçi bağlantısını dene.
- 404 durumunda belge kökünü ve .htaccess dosyasını, 500 durumunda PHP sürümü, .env ve özel storage/logs dosyalarını kontrol et. 419 durumunda HTTPS ve oturum ayarlarını incele. Hata ayıklamayı canlıda açma.

## Zamanlanmış görevler

Aylık kullanım raporu, aylık çevrim içi envanter ve haftalık bakım hatırlatması için **kurulum gerekmez**. Portala giriş yapan biri sayfa açtığında bekleyen iş varsa, sayfa gönderildikten sonra arka planda çalışır. Kullanıcı beklemez. Her iş kendi döneminde bir kez yapılır: önceki ayın raporu, bu ayın envanteri, bu haftanın hatırlatması. Başarısız iş ziyaretle en fazla saatte bir yeniden denenir. Paket bunu `EMWEBE_MAINTENANCE_ON_VISIT=true` ile açık getirir.

Portal birkaç gün kullanılmayabilir. Hatırlatmaların zamanında gitmesi için panelde zamanlanmış görev tanımlamak önerilir. Görev yalnız bir adresi çağırır. PHP yolu, sürüm veya komut satırı gerekmez. Adres özel `.env` dosyasındaki CRON_TOKEN ile oluşur. Anahtarı kimseyle paylaşma. Yanlış anahtar 404 döner.

```text
https://ALAN-ADI/cron/CRON_TOKEN
```

| Panel | Ayar |
|---|---|
| cPanel | **Cron Jobs** → **Once Per Hour** → komut: `curl -fsS "https://ALAN-ADI/cron/CRON_TOKEN" > /dev/null 2>&1`. curl yoksa `wget -q -O /dev/null "..."` kullan. |
| Plesk | **Scheduled Tasks** → **Add Task** → **Fetch a URL** → adresi yaz → **Hourly**. Bildirimleri yalnız hatada gönder. |
| Diğer paneller | Saatlik “URL çağır” veya `curl` komutu. Dakika fark etmez. |
| Zamanlanmış görev yoksa | cron-job.org veya UptimeRobot gibi ücretsiz bir servis adresi saatte bir çağırabilir. Adres anahtar içerdiği için yalnız proje hesabıyla kullan. |

Adres hemen `Accepted` yanıtı verir. İş ardından sitenin kendi PHP sürümü ve dosya izinleriyle çalışır. Hatırlatmalar için SMTP ve geçerli MAIL_FROM_ADDRESS gerekir. Posta ayarı yokken hatırlatma günlüğe hata yazar ve sonraki tetiklemede yeniden denenir. Rapor ve envanter bundan etkilenmez. Komut satırı kullanmak istersen `php artisan schedule:run` veya doğrudan `php artisan emwebe:due` da aynı işi yapar. Komutu web sitesinin PHP kullanıcısı ve sürümüyle çalıştır. İlk kurulumdan sonra **Maintenance register** ekranında görevlerin tarihlerini ve sorumlularını onayla.

## Giriş güvenliği ve acil durum

Yönetici e-posta kodu ve doğrulayıcı uygulama (2FA) portalda **Settings → Sign-in security** bölümünden açılıp kapatılır. 2FA kullanıcı başına **Account** sayfasından kurulur. Kurulumda sekiz tek kullanımlık kurtarma kodu verilir. Telefonunu kaybeden kişinin 2FA'sı **People → Reset 2FA** ile sıfırlanır.

Bütün yöneticiler kilitlenirse ayarı veritabanından kapat. Hosting panelinde phpMyAdmin'i aç, EmWeBe veritabanını seç ve SQL sekmesinde çalıştır:

```sql
REPLACE INTO settings (`key`, `value`, updated_at) VALUES ('two_factor', 'off', NOW()), ('admin_email_code', '0', NOW());
```

Ayar en geç bir dakika içinde geçerli olur. Yalnız bir kişinin 2FA'sını kaldırmak için:

```sql
UPDATE users SET two_factor_secret = NULL, two_factor_recovery = NULL, two_factor_confirmed_at = NULL WHERE email = 'kisi@example.org';
```

Komut satırı varsa aynı iş `php artisan emwebe:security --two-factor=off --email-code=off` ve `--reset=kisi@example.org` ile yapılır. Giriş yaptıktan sonra ayarları portaldan yeniden aç.

## M3 medya koşulları

- Dosya yüklemesi için GD (JPEG, PNG, WebP), EXIF, ZIP ve fileinfo uzantılarını aç. PHP kullanıcısının proc_open ile clamdscan çalıştırabildiğini ve ClamAV hizmetine eriştiğini sağlayıcıyla doğrula. MEDIA_SCANNER gerekirse çalıştırılabilir dosyanın tam yoludur. Tarama yapılamazsa uygulama dosya yüklemesini reddeder. YouTube bağlantıları kullanılabilir.
- Varsayılan sınırlar dosya başına 50 MiB ve okul başına 512 MiB. MEDIA_MAX_KB ve MEDIA_SCHOOL_MB değerlerini hosting kapasitesine göre ayarla. PHP upload_max_filesize, post_max_size, web sunucusu gövde sınırı ve ClamAV StreamMaxLength ile MaxFileSize değerlerini uyumlu tut. Geliştirme ortamında PHP bellek sınırı 192 MiB.
- Video için H.264 ve AAC içeren MP4 kullan. ffprobe kurulabiliyorsa MEDIA_FFMPEG=true ile akış denetimini aç. Kapalıysa MP4 imzası ve MIME türü denetlenir. Dönüştürme yapılmaz. Mobil oynatmayı yayın öncesinde kontrol et.
- storage/app/private dizinini web köküne bağlama. Sayfaları ve /published-media, /media, /portal yollarını CDN veya panel önbelleğine alma. İzin iptalinden sonra yazının ve doğrudan dosya adreslerinin kapanmasını kontrol et. Önceden indirilmiş kopyalar ve YouTube'daki kaynak site dışındadır.

## Güncelleme

### Kurum bilgileri ve pilot ayrımı

Özel `.env` dosyasındaki `INSTITUTION_APPROVED=false` ayarını kurum teyidi gelene kadar koru. Bu durumda `/site-information` 404 döner ve ziyaretçi bağlantıyı görmez. İngilizce onaylanmış düz metinleri çift tırnak içinde gir. HTML çalıştırılmaz. Onaylayan kurumu, tarihi ve sürümü kurum kaydında sakla.

| Değişken | İçerik |
|---|---|
| `INSTITUTION_CONTACT` | Kamuya açık kurum iletişim kanalı |
| `INSTITUTION_PRIVACY` | Veri sorumlusu, işleme amaçları, saklama süresi ve başvuru kanalı |
| `INSTITUTION_ACCESSIBILITY` | Erişilebilirlik durumu, bilinen kısıtlar ve destek kanalı |
| `INSTITUTION_REMOVAL` | İçerik kaldırma başvuru yöntemi |
| `INSTITUTION_VISIBILITY` | Onaylanmış Erasmus+ görünürlük metni |

Tüm girilen metinler onaylandığında `INSTITUTION_APPROVED=true` yap. Boş bölümler gizli kalır. Yapılandırma önbelleği kullanılıyorsa yenile. Misafir olarak sayfa altındaki **Site information** bağlantısını, sayfanın yazdırılmasını ve metinleri kontrol et. Onay geri çekilirse ayarı kapatıp adresin tekrar 404 döndüğünü doğrula.

Paketleyici yalnız izin verilen statik dosyaları kopyalar. Prototip verisi, test dizini, yerel SQLite dosyası veya özel medya varsa arşivlemeyi durdurur. Temiz kurulumda boş veritabanı seç. Pilot haberleri, hesapları ve medyayı taşımadan ilk yöneticiyle **People**, **All posts** ve kütüphaneyi kontrol et. Mevcut kurulumda canlı verileri koru.

### Uygulama sürümü

Önce yedek al. Uygulama kodu ve statik dosyaları yenilerken mevcut .env, storage ve veritabanını koru. Mevcut sitede /install ekranını kullanma. M2 kurulumu için phpMyAdmin üzerinden yalnızca upgrade-m3.sql dosyasını bir kez uygula. Yeni kurulumda PHP güncel şemayı oluşturur. Laravel migrate çalıştırdıysan ek SQL çalıştırma.

M3 şemasından güncellerken siteyi bakıma alıp yeni kodla uygulama dizininde `php artisan migrate --force` çalıştır. SSH yoksa hosting panelinin tek seferlik PHP görevini kullan. Önce eski migration kayıtlarının mevcut şemayla eşleştiğini doğrula. M3 sonrasında on bir migration eklendi: çeviri grubu, kaynak sayaçları, bakım kayıtları, diğer platform toplamları, ayarlar, hesap silme, iki adımlı giriş, hesap dili, kurum çevirileri ve Translator rolü. Dev ortamında on beşi de uygulandı. Güncellemede `php artisan migrate:status` ile eksikleri kontrol et. M2 için eski medya SQL dosyası tek başına güncel şemayı oluşturmaz. `php artisan view:clear` çalıştır. İngilizce tek dil için `EMWEBE_LANGUAGES=en` kalır (eski `EMWEBE_TURKISH=true` `en,tr` sayılır). Altı dil için `EMWEBE_LANGUAGES=en,tr,lv,pl,sk,el` yaz; kurum çevirileri onaylanmadan açma. İkinci dili açtıktan sonra eski uygulamaya dönerken dil görünürlüğünü tekrar denetle. Yönetici panelinde All posts altında CSV indirmelerini kontrol et. Gerçek SMTP alıcılarını ve okul yetkilerini doğrulamadan pilot bildirimlerini canlı postaya bağlama.
