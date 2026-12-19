# EmWeBe · Paylaşımlı hostinge elle kurulum

Bu rehber ilk kurulum içindir. Sunucuda Docker, SSH, Node.js, Composer, FFmpeg veya sürekli çalışan kuyruk işçisi gerekmez. Paket kök alan adı veya alt alan adı için hazırlanır. Bir alt klasöre kurulum denenmedi.

## 1. Paketi hazırla

Hazır `EmWeBe-hosting.zip` varsa 2. adıma geç. GitHub'ın kaynak kodu ZIP'i bağımlılıkları içermez.

Yeni paket oluşturmak için bilgisayarında PHP 8.3 veya 8.4, ZIP uzantısı ve Composer PHAR kullan. Depo kökünde çalıştır.

```sh
php hosting/build.php /tam/yol/composer.phar
```

Bu işlem `dist/EmWeBe-hosting.zip` üretir. Aynı klasördeki zaman damgalı dizin paketin açılmış halidir. Paket her seferinde yeni bir APP_KEY içerir. ZIP'i ve açılmış kopyayı özel tut. Kaynak deposuna yükleme. Site güncellemelerinde mevcut .env ve APP_KEY değerlerini koru.

## 2. Paneli ve klasörleri hazırla

- PHP 8.3 veya 8.4, MySQL 8, HTTPS ve Apache uyumlu URL yönlendirme (.htaccess) kullan. PHP uzantıları arasında PDO MySQL, mbstring, OpenSSL, ctype, fileinfo, XML, DOM, curl, tokenizer ve session bulunmalı.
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

## 3. Veritabanı ve posta

1. phpMyAdmin'de yeni veritabanını seç. UTF-8 ile **install.sql** dosyasını bir kez içe aktar. Beş ülke, altı okul ve sıfır kullanıcı beklenir. Mevcut veritabanına bu dosyayı yeniden uygulama.
2. emwebe/.env içinde APP_URL değerini sitenin tam HTTPS adresiyle değiştir. Sonuna eğik çizgi ekleme. APP_ENV=production, APP_DEBUG=false ve üretilen APP_KEY korunmalı.
3. DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME ve DB_PASSWORD değerlerini panelden al. Panelin eklediği hesap öneklerini de yaz. Parolayı tırnak içinde tut.
4. MAIL_HOST, MAIL_PORT, MAIL_USERNAME, MAIL_PASSWORD ve MAIL_FROM_ADDRESS alanlarını e-posta sağlayıcına göre doldur. STARTTLS için genellikle smtp ve 587, doğrudan TLS için smtps ve 465 kullanılır. MAIL_SCHEME alanını sağlayıcının verdiği bağlantı biçimine ayarla. Davet, parola yenileme ve yönetici kodu bu hesaptan gönderilir.
5. phpMyAdmin'de SQL sekmesine **first-admin.sql** içeriğini yapıştır. Adı ve e-postayı kendi bilgilerinle değiştir. Geçerli ve yalnız senin erişebildiğin adresi doğruladıktan sonra çalıştır. Bu adım yönetici kaydını oluşturur.
6. Sitede /forgot adresine git. Yönetici e-postasına parola bağlantısı iste. Yeni parolayı belirle. /login üzerinden giriş yap ve e-postana gelen altı haneli kodu gir. People ekranından diğer yöneticileri ve öğretmenleri davet et.

## 4. Kontrol

- Ana sayfa, logolar, Resources menüsü, /login ve /up açılmalı. Yayında deneme kayıtları yer almaz. İlk onaydan önce etkinlik alanı boş durum mesajı gösterir.
- Öğretmen daveti, taslak, önizleme, incelemeye gönderme, yönetici onayı ve ziyaretçi bağlantısını dene.
- 404 durumunda belge kökünü ve .htaccess dosyasını, 500 durumunda PHP sürümü, .env ve özel storage/logs dosyalarını kontrol et. 419 durumunda HTTPS ve oturum ayarlarını incele. Hata ayıklamayı canlıda açma.
- M3 medya yükleme aşaması henüz tamamlanmadı. Video dönüştürme desteği hosting seçildikten sonra ölçülecek.

## Güncelleme

Önce yedek al. Uygulama kodu ve statik dosyaları yenilerken mevcut .env, storage ve veritabanını koru. İlk kurulum SQL dosyalarını yeniden çalıştırma. Şema değişikliklerinde sürüme özel güncelleme betiği gerekir.
