# EmWeBe

İngilizce eğitim ve etkinlik portalı. [Durum ve aşamalar](milestones/status.md) · [Tasarım](DESIGN.md)

## Devralma ve güncel kapsam

[Claude başlangıç rehberi](CLAUDE.md) · [Proje kuralları](AGENTS.md) · [Pilot sonuçları](milestones/M5-pilot-yayin.md)

M4 dev kabulü geçti. M5'te masaüstü NVDA dinlemesi ve temiz paket provası geçti. Kurum pilotu, mobil ekran okuyucu, onaylı metinler ve canlı kabul açık. M6 dev ortamında uygulandı, canlı bakım kanıtı bekliyor. Yalnız dev ortamında çalış. Portalda **Quick guide** rol bazlı öğretmen ve yönetici adımlarını gösterir. Genel **Site information** sayfası [kurum onayı](hosting/README.md) gelene kadar kapalıdır.

Arşivler `/#activities`, `/#news`, `/#guidebook`, `/#course` ve `/#padlet` adreslerindedir. Etkinlik yaşı isteğe bağlıdır. Varsayılan dil İngilizcedir. `EMWEBE_LANGUAGES=en,tr,lv,pl,sk,el` ile diğer diller açılır; ziyaretçi sitesi `/tr`, `/lv` gibi öneklerle o dilde açılır ve kayıtlı gönderinin her dili ayrı incelemeye gider. Portal arayüzü şimdilik İngilizce.

## Paylaşımlı hosting

**[Elle kurulum rehberi](hosting/README.md)** adımlarını izle. Hosting paketi PHP 8.3 veya 8.4, MySQL 8 ve Apache uyumlu web kökü için hazırlanır. Docker, SSH, Composer veya kalıcı kuyruk işlemi sunucuda gerekmez. Özel uygulama dizini web kökünün yanında durur.

Paket üretildiğinde `dist/EmWeBe-hosting.zip` yoluna yazılır. Var olan ZIP eski bir sürüm olabilir. Özel uygulama anahtarı içerdiği için GitHub'a eklenmez. Yeni kopya için bilgisayarında `php hosting/build.php /tam/yol/composer.phar` çalıştır.

Geliştirme sunucusunda 20 tasarım örneği altı okulun hesaplarına bağlıdır. Her biri düzenlenebilir. Örnek Padlet kayıtları, proje panolarının adresleri verilene kadar padlet.com ana sayfasını kullanır. Hosting paketinde yalnız onaylanmış yayınlar görünür. Kapak seçilmediğinde temsili çizimler kullanılır.

Yeni kurulumda boş MySQL veritabanı oluştur, .env ayarlarını gir ve `/install` ekranından ilk yönetici hesabını oluştur. PHP tabloları ve okul kayıtlarını hazırlar. Yönetici giriş kodu `ADMIN_SIGN_IN_CODE` ile yönetilir. Geliştirme sunucusunda kapalıdır.

## Silme ve kullanım bilgisi

**My posts** veya **All posts** içinde **Move to draft** ile yayını kaldır. Yalnız yayında sürümü kalmamış taslaklarda **Delete draft** görünür. Silme işlemi yazının sürüm geçmişini de kaldırır.

**Media library → Used in** güncel sürümlerdeki kullanım yerlerini gösterir. Kapak, galeri ve metin içindeki ekler dahildir. Henüz onaylanmamış düzenlemelerde önceki yayının ekleri korunur. Güncel sürümlerde kullanılmayan medyayı yükleyen kişi veya yönetici silebilir. Eski sürüm kayıtları tek başına silmeyi engellemez.

## Medya ekleme

Partner portalında **Media library** ile okul arşivini aç veya yazı içinde **Add media** seç. **Upload files or add YouTube** ile her dosyaya açıklama, izin kaydı ve son geçerlilik tarihini ekle. Videolar için metin dökümü veya sessiz video açıklaması gir ve altyazı kontrolünü onayla. Çocukların adlarını, iletişim bilgilerini veya imzalı izin belgelerini yükleme.

**Insert selected** ayrı bloklar ekler. Birden çok fotoğrafı seçim sırasıyla **Insert as gallery** ile grupla. Tek fotoğrafı **Use as cover** ile kapak yapabilirsin. **Save & preview** sonrasında **Send for review** ile yöneticiye gönder. Yeni sürüm onaylanana kadar önceki onaylı sürüm görünür.

**Permission → Revoke permission** o dosyanın kullanıldığı tüm yayınları kapatır. Bu işlem kalıcıdır. Yayını yeniden açmak için ilgili blok ve kapağı kaldırıp yeni sürümü onaylat. Dosya yüklemeleri için [hosting koşullarını](hosting/README.md#m3-medya-koşulları) kontrol et.

## Geliştirme ve test

Geliştirme ortamı Ubuntu üzerinde doğrudan Nginx, PHP 8.3 FPM, MySQL 8, ClamAV ve FFmpeg çalıştırır. Uygulama yolu `/srv/emwebe/app`, belge kökü `/srv/emwebe/app/public` dizinidir. PHP ve web sunucusu uygulama kodunu okuyabilir. Yazma yetkisi storage ve bootstrap/cache altında tanımlanır. Uygulamanın özel ayarları sunucudaki .env dosyasındadır. Sadece temsili içerik kullan.

Bu çalışma bilgisayarında `emwebe-dev` SSH bağlantısı ve `dev` Git hedefi tanımlıdır. Kod değişikliklerini yerelde kaydettikten sonra geliştirme sunucusunda doğrula.

```sh
git status -sb
ssh emwebe-dev 'cd /srv/emwebe && git status -sb'
# Dev ağacı temizse ve yalnız kendi değişikliklerini commit ettiysen devam et.
git push dev main
ssh emwebe-dev 'cd /srv/emwebe/app && composer install --no-interaction --prefer-dist && php artisan migrate --force && php artisan view:clear && php artisan test --compact'
```

Sunucu Git çalışma ağacını yalnız temizse günceller. Bağımlılıklar ve şema değişmediyse yalnızca test komutunu çalıştırabilirsin. Testler geçici SQLite kullanır. Tarayıcıdan çalışan site MySQL kullanır. Test için geliştirme veritabanını sıfırlama. GitHub hedefi ayrı olan `origin` dalıdır.

[Giriş ve yerel hesap bilgileri](#test-hesapları) özel tutulur. Sunucu adresi ve test parolaları Git'e gönderilmez.

### Test hesapları

Çalışma klasöründeki TEST-ACCOUNTS.md dosyasını aç. Yönetici ikinci adım kodu testte kapalıdır. Etkinleştirilirse kod sunucuda posta günlüğüne gider. Bu bilgisayardan `ssh emwebe-dev emwebe-code` komutu en son kodu gösterir. Tüm günlüğü paylaşma. Canlı hostingde gerçek SMTP kullanılır.
