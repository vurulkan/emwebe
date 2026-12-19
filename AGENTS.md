# EmWeBe • Oturum ve proje rehberi

Bu dosya önceki sohbet olmadan devam etmek içindir. Kullanıcıyla Türkçe konuş. Site ve Partner Portal şimdilik İngilizce. Sıradaki işi milestones/status.md üzerinden kontrol et. Kapsamı uygula, dene, sonuçları kaydet. Daha yeni kullanıcı kararlarını ve doğrulanmış proje durumunu esas al.

**Son karar · 20 Aralık 2026** — Yalnız dev ortamında çalış. M5'in dev işleri yapıldı. Kullanıcı ardından M6'nın da dev ortamında uygulanmasını istedi. Canlıya çıkma. [Claude devir kaydı](CLAUDE.md) açık kontrolleri özetler.

## İlk beş dakika

1. Depo kökünde `git status -sb`, `git log -5 --oneline` ve `git remote` ile durumu kontrol et. Kullanıcının dosyalarını, değişikliklerini ve silmelerini koru. Yalnız kendi değişikliklerini seçerek ekle. Bu devir sırasında `emwebe_logo2.png` yerelde önceden silinmişti. Aktif logo `emwebe_logo.png`.
2. [Durum kaydını](milestones/status.md), istenen aşamanın görevlerini ve kabul ölçütlerini oku. Aşama ve ilerleme için güncel kaynak durum kaydıdır. [Görev dizini](tasks/todo.md) tüm aşamalara bağlanır. Son doğrulama ile sonraki işi her teslimde güncelle.
3. [Ürün](PRODUCT.md), [tasarım](DESIGN.md), [teknik plan](tasks/plan.md), [çalıştırma](README.md) ve [hosting](hosting/README.md) belgelerini işin kapsamına göre kullan. Plan hedefleriyle uygulanmış özellikleri ayır. Güncel rotalar için [web.php](app/routes/web.php), şema için [migration dosyaları](app/database/migrations) ve kod belirleyicidir.
4. Laravel için [app/AGENTS.md](app/AGENTS.md) dosyasını da oku. PHP 8.3 uyumluluğunu koru. Bağımlılıkları `composer show --direct` ile doğrula. Yerel beceriler `app/.claude/skills/laravel-best-practices/SKILL.md` ve `app/.claude/skills/testing-best-practices/SKILL.md`.
5. Dev sitesini önce tarayıcıda incele. Uygulanmış bir özelliği sıfırdan yazmadan önce kabul testinde neyin eksik olduğunu belirle. Ekran görüntüleri ve eski denemeler [inceleme klasöründe](.impeccable/review). Bazıları yalnız prototipi gösterir.

## 20 Aralık 2026 devir özeti

| Aşama | Durum | Sonuç ve açık nokta |
|---|---|---|
| [M0](milestones/M0-hazirlik.md) | 3/6 | Dev ortamı hazır. M0.4–M0.6 üretim hostinginde telefon videosu ve kapasite ölçümü, toplam maliyet ve kurum teyitlerini bekliyor. Bunlar M4'ü engellemiyor. |
| [M1](milestones/M1-hesaplar.md) | 6/6 | Kişisel hesaplar, davet, parola sıfırlama, isteğe bağlı yönetici kodu, okul üyelikleri, erişim iptali. |
| [M2](milestones/M2-editor-onay.md) | 7/7 | Beş içerik türü, blok editörü, taslak, önizleme, inceleme, onay, iade, geçmiş ve yayın sürümleri. |
| [M3](milestones/M3-medya.md) | 6/6 | Özel okul kütüphanesi, medya blokları, tarama, izin denetimi, galeriler ve dosya erişimi. Sonrasında kullanım listesi ve silme koruması da eklendi. |
| [M4](milestones/M4-genel-site.md) | 7/7 | Dev kabulü geçti. Ayrıntılar M4 dosyasında. |
| [M5](milestones/M5-pilot-yayin.md) | 2/6 | M5.3 ve M5.4 kapalı. M5.2 masaüstü NVDA dinlemesi ve M5.5 temiz paket provası geçti. Fiziksel mobil ekran okuyucu, kurum pilotu, kurum metinleri ve yayın yetkisi bekleniyor. |
| [M6](milestones/M6-bakim-arsiv.md) | 0/5 | Dev'de uygulandı ve kabul edildi. Kutular canlı yayın ve ilk gerçek bakım döneminden sonra işaretlenir. |

## Ürün ve tasarım kararları

- EmWeBe başvurudaki kısaltmadır. Tam adı “Empowering Schools to Promote SEN Students Wellbeing”, sloganı “Every child belongs here.” Özel eğitim gereksinimi olan öğrencilerin iyi oluşunu destekleyen etkinlikleri öğretmenler ve ailelerle paylaşır. Çocuk hesabı, tanı kaydı ve ziyaretçi yorumu yok. Çocukları etkinliğin öznesi olarak göster. Temsili materyal kullan. İzin belgesi, ad, kişisel iletişim, okul kartı ve konum bilgisi yayımlama.
- Başvuru kaynağı yerel `proje başvuru formu.pdf`. Depoya dahil edilmez. Önerilen dönem 1 Kasım 2026–28 Şubat 2029, web sitesi ve bakım bütçesi 1.000 avro. Fon onayı, gerçekleşmiş faaliyetler, gerçek iletişim adresleri ve resmî görünürlük metinleri hakkında varsayım yapma.
- Beş ülke, altı okul. Letonya koordinatör. Türkiye siteyi sürdürür ve açık hava eğitimine odaklanır. Polonya spor, Yunanistan rahatlama etkinlikleri ve terapiler, Slovakya sanat alanındadır. Slovakya'nın Námestovo ve Piešťany okulları ayrıdır. Piešťany çevirileri koordine eder. Odaklar tanıtım içindir. Her ortak tüm türlere ve konulara katkıda bulunabilir. Okul kayıtları [DatabaseSeeder.php](app/database/seeders/DatabaseSeeder.php) içinde.
- Seçilen tasarım Impeccable. [index.html](index.html) görsel referanstır. `index-promax.html`, `EmWeBe-1.html`, `EmWeBe-2.html` eski alternatiflerdir. Prototip oturumu ve verisi geçicidir. Asıl ürün Laravel, Blade, JavaScript ve MySQL ile geliştiriliyor. WordPress kullanım kolaylığına referanstır.
- Bu bilgisayarda genel site rehberi `C:\Users\MVV\github\skills\impeccable\.agents\skills\impeccable\SKILL.md`. Portal için tamamlayıcı rehber `C:\Users\MVV\github\skills\ui-ux-pro-max-skill\.claude\skills\ui-ux-pro-max\SKILL.md`. Yerel beceriler temiz bir Git klonunda bulunmayabilir.
- Sol üstte önce alt yazılı `erasmus-logo.png`, yanında kırpılmadan `emwebe_logo.png` ve renkli EmWeBe yazısı. Çizimli, canlı ve rahat okunan tasarımı koru. Fredoka başlıklar, Nunito metinler, sarı kalem vurgusu, mor eylemler. Kartlar telefonda bir, tablette iki, geniş ekranda üç sütun. WCAG 2.2 AA hedefi, en az 44 px kontroller, görünür odak, klavye ve dokunma desteği.
- Ana görsel öncelikli, aşağıdaki medya gecikmeli yüklensin. Bölümler ilk görünümde bir kez belirsin. Okunabilir metni animasyona bağlama. Geri dönüşte ve hareket azaltma tercihinde giriş hareketini atla. Süreler ve renkler için DESIGN.md'yi izle. Portal girişi, panel, önizleme ve içerik detayları tam sayfa. Yalnız büyütülen fotoğraf modalda açılır.

## Uygulama haritası

| Alan | Kod ve adresler |
|---|---|
| Genel site | [PostController](app/app/Http/Controllers/PostController.php) içinde home, published, read, show. [Blade görünümleri](app/resources/views) içinde public, home, read, attachment, tile. `assets/common.js`, `assets/examples.js`, `assets/paper.js`, `assets/gallery.js` ve ilgili CSS dosyaları paylaşılır. |
| Arşiv ve detay | Bugün arşivler ağırlıkla `/#activities`, `/#news`, `/#guidebook`, `/#course`, `/#padlet` üzerinden JS ile açılır. Detaylar `/activities/{slug}`, `/news/{slug}`, `/resources/{kind}/{slug}` Laravel yollarıdır. Eski bağlantıları geçersiz kılma. |
| Portal | [AccessController](app/app/Http/Controllers/AccessController.php), Member, PostController. `/login`, `/verify`, `/forgot`, `/reset/{token}`, `/portal`, `/portal?all=1`, `/portal/new`, `/portal/posts/{id}`, `/portal/posts/{id}/preview`, `/portal/library`, `/people`, `/portal/guide`, `/portal/reports/{type}`, `/portal/maintenance`. Gerçek panelde `app/public/portal.js`, `app/public/portal.css` ve ortak `assets/portal.css` kullanılır. `assets/portal.js` prototipe aittir. |
| Medya | [MediaController](app/app/Http/Controllers/MediaController.php), [MediaAccess](app/app/MediaAccess.php), [MediaUpload](app/app/MediaUpload.php), [ayarlar](app/config/media.php). Özel `/media/{id}`, genel `/published-media/{id}`, isteğe bağlı `/thumb`. |
| Kurulum | [InstallController](app/app/Http/Controllers/InstallController.php) ve [bootstrap/app.php](app/bootstrap/app.php). Kurulum rotası veritabanı oturumlarından önce çalışır. [build.php](hosting/build.php) ve [archive.php](hosting/archive.php) dağıtım paketini hazırlar. |

## Korunacak davranışlar

- Üyelik davetle açılır. Kişisel hesap birden çok okula bağlanabilir. Ülke okuldan gelir. My posts yalnız yazarın yetkili okullardaki kayıtlarını gösterir. Aynı okul üyeliği başkasının özel taslağını açmaz. Yönetici inceleme kuyruğunu, All posts ve People ekranlarını kullanır. Son etkin yönetici korunur. Yönetici kodu `ADMIN_SIGN_IN_CODE` ile isteğe bağlıdır. Dev ortamında kapalı, üretim şablonunda açıktır. Açıldığında e-postayla gönderilen kod beş dakika geçerlidir.
- Beş tür aynı editörü kullanır. Activity için konu, süre, malzemeler ve uyarlama, News için yayımlanmış etkinliklerden aramalı, sayfalı ve sıralı çoklu seçim, guidebook ve course için sıra, padlet için pano 1 veya 2 ile HTTPS bağlantısı. Paragraf, başlık, liste, bağlantı, medya ve galeri blokları sıralanır. Otomatik taslak, kaldırmayı geri alma ve tam sayfa önizleme korunur.
- Gerçek tablolar `users`, `memberships`, `schools`, `countries`, `posts`, `revisions`, `media`, `revision_media`. İçerik ve ilgili etkinlik kimlikleri `revisions.content` JSON alanındadır. `posts.latest` son çalışma sürümünü, `posts.live` ziyaretçiye açık sürümü gösterir. Çeviriler posts.locale ve translation_group üzerinden ayrı yayınlanır. EMWEBE_TURKISH varsayılan olarak kapalı. resource_events günlük olay sayılarını tutar. All posts ekranından yönetici CSV indirir.
- Taslak → inceleme → yönetici düzenlemesi, gerekçeli iade veya yayın. Özel geri bildirim ve geçmiş ziyaretçiye çıkmaz. Yeni düzenleme onaylanana kadar eski yayın görünür. Sürüm uyuşmazlığında ikinci yazmayı reddet. İçeriği silmek için önce Move to draft ile yayını ve incelemeyi kapat, ardından Delete draft kullan. Eski sürümü hâlâ yayında olan taslak da silinemez. Taslak silinince sürüm geçmişi kaldırılır.
- Kütüphane okul kapsamlıdır. Çoklu yükleme, ilerleme, yalnız başarısız dosyaları tekrar deneme, arama, filtreleme ve yeniden kullanım var. Kapak gövdeye kendiliğinden blok eklemez. Used in listesi kapak, galeri ve metin içi ekler için son çalışma sürümü ile yayındaki sürümü kontrol eder. Kullanım varken silmeyi sunucuda engelle. Güncel kullanım kalmadığında yükleyen kişi veya yönetici dosyayı silebilir. Eski sürüm geçmişi tek başına engel değildir. İzin iptali silmeden ayrıdır ve kalıcıdır.
- JPG, PNG, WebP yeniden kodlanır ve küçük resim üretilir. MP4 için H.264 ve varsa AAC, YouTube için doğrulanmış adres kullanılır. Oynatıcı kullanıcı isteğiyle açılır, otomatik oynatma yoktur. Video açıklaması, metin dökümü veya sessiz video açıklaması ve altyazı kontrolü istenir. PDF, DOC, DOCX, PPT ve PPTX indirme olarak sunulur.
- Medya için açıklama, kişisel veri içermeyen izin referansı ve son geçerlilik tarihi gereklidir. Onaydan önce ve dosya isteğinde okul, izin ve canlı sürüm kapsamını doğrula. İzin süresi dolmuş veya geri çekilmiş dosyanın bağlı olduğu yayınları, kartları, ilişkileri, küçük resimleri ve doğrudan dosya erişimini birlikte kapat. Genel sayfa ve dosyalarda özel önbellek kurallarını koru. Haricî YouTube kaynağı ve önceden indirilmiş kopyalar site denetiminin dışındadır.

## Dev sürümündeki ekler

- Proje ve okullar `/#project`, `/#partners`, `/#partners/{id}` üzerinden açılır. Statik örnekler `assets/prototype-data.js` içindedir. Laravel katalog verisini sunucudan alır. Kurumsal metinler `app/config/institution.php` ve `/site-information` üzerinden yönetilir.
- `/portal/guide` rol bazlıdır. Editör bloklarının sırası ve geri alma sonucu yardımcı teknolojilere bildirilir. İade ve onaydan sonra etkin, yetkili yazara bildirim gönderilir. E-posta hatası kaydedilen kararı geri almaz.
- Yönetici raporları `/portal/reports/usage` ve `/portal/reports/inventory` yollarında. Bakım kayıtları `maintenance_tasks` ve `maintenance_checks` tablolarında. [MaintenanceController](app/app/Http/Controllers/MaintenanceController.php), [MaintenanceTest](app/tests/Feature/MaintenanceTest.php) ve [QuickGuideTest](app/tests/Feature/QuickGuideTest.php) mevcut. Diğer platform toplamları `platform_counts` tablosunda, bakım ekranının **Other platforms** bölümünden girilir. `emwebe:report`, `emwebe:inventory --online --import` ve `emwebe:reminders` işlerini [console.php](app/routes/console.php) içindeki `emwebe:due` her dönemde bir kez çalıştırır. Tetikleyiciler: oturum açmış portal ziyareti (saatte en fazla bir deneme, yanıttan sonra), gizli `/cron/{CRON_TOKEN}` adresi ve isteğe bağlı `schedule:run`. Paylaşımlı hostingde komut satırı cron'u gerekmez.

## M4 sonrası

[Dev kabul sonuçlarını](milestones/M4-genel-site.md), [pilot ve geri dönüşü](milestones/M5-pilot-yayin.md), [bakım takvimini](milestones/M6-bakim-arsiv.md) izle. Okullar veritabanı kimliğiyle eşlenir. Yaş grubu isteğe bağlıdır. Dev kopyasının CSV sayıları canlı hedefe katılmaz. Özel medya dizinine erişimi olmayan CLI hesabıyla envanter eksik görünebilir. Yönetici portalından indir. Kurum onayı ve ayrıca yayın yetkisi olmadan canlıya geçme.

## Geliştirme ortamı ve testler

- Windows PowerShell çalışma dizini `C:\Users\MVV\Desktop\emwebe`. GitHub `https://github.com/vurulkan/emwebe`, dal `main`, Git hedefleri `origin` ve `dev`. Sunucu takma adı `emwebe-dev`. Bu bilgisayarda [README](README.md) akışını kullan. Docker dosyaları ve ilk deneme notları tarihçedir. Geliştirme ve test için doğrudan Ubuntu sunucusunu kullan.
- Sunucu bağlantısı için yerel `SERVER.local.md`, giriş için `TEST-ACCOUNTS.md` dosyalarına bak. `.server-local/root.xml` Windows kullanıcı hesabına bağlı şifreli kayıttır. Normal işlemlerde SSH anahtarlı uygulama hesabını kullan. Adres, parola, OTP, .env, özel anahtar, hesap listesi ve hosting ZIP'ini Git'e, ekran görüntülerine veya yanıta kopyalama. Temiz klonda yerel bağlantı ve beceri dosyaları taşınmaz.
- Dev ortamı Ubuntu 24.04, 4 GB RAM, Nginx, PHP 8.3 FPM, Laravel 13.48.0, MySQL 8, GD, EXIF, ZIP, ClamAV ve FFmpeg. Depo `/srv/emwebe`, Laravel `/srv/emwebe/app`, web kökü `/srv/emwebe/app/public`. Özel medya `storage/app/private`. Ortak assets ve logolar dev ortamında web köküne bağlı. Yüklemeleri PHP kullanıcısı yazar. Genel yazma izni verme.
- Altı öğretmen ve iki yönetici test hesabı var. Dev üzerinde altı okula bağlı 20 temsili yayın doğrulandı. 9 etkinlik, 3 kılavuz, 3 kurs, 2 Padlet, 3 haber. Padlet adresleri gerçek pano gelene kadar genel bağlantıdır. Test örnekleri `app/tests/samples.json` ve `app/tests/seed-demo.php` içinde. Normal geliştirmede tekrar yükleme. Mevcut MySQL kayıtlarını, hesapları, düzenlemeleri ve medyayı koru. Prototipin JS örneklerini Laravel'de boş sonuç yerine gösterme.
- Tarayıcı kalıcı MySQL verilerini kullanır. PHPUnit `app/phpunit.xml` ile bellekte SQLite kullanır. Dev veritabanında migrate:fresh, reset veya toplu temizleme çalıştırma. Deneme kayıtlarını ayırt edilebilir oluştur ve yalnız kendi geçici kayıtlarını temizle. Testlerde gerçek çocuk verisi veya gerçek kişilere posta kullanma.
- Kod değişikliklerini yerelde hazırla. PHP için `app/` altında `php vendor/bin/pint --dirty --format agent` çalıştır. Bu bilgisayarda PHP ve composer.phar `%LOCALAPPDATA%\EmWeBe\php` dizininde. Gerekli dosyaları seçerek commit et. Dev çalışma ağacını kontrol et. Temizse aşağıdaki akışı kullan.

```powershell
ssh emwebe-dev 'cd /srv/emwebe && git status -sb'
git push dev main
ssh emwebe-dev 'cd /srv/emwebe/app && php artisan view:clear && php artisan test --compact --no-ansi'
```

- Bağımlılık değiştiyse dev üzerinde testten önce `composer install --no-interaction --prefer-dist`, şema değiştiyse `php artisan migrate --force` çalıştır. İlgili testleri ve ardından tam paketi doğrula. Arayüzü masaüstünde, mobilde, klavye ve dokunmayla dene. Sunucu temiz değilse farkı incele. Zorla push veya geri alma yapma.
- Kabul kontrolünü geçen görevleri ilgili aşama dosyasında işaretle. Durum kaydına tarih, test sonucu, kalan risk ve sonraki görev numarasını yaz. Proje kararları değişince bu rehberi de güncelle. Doğrulanmış değişiklikleri proje akışı kapsamında `git push origin main` ile paylaş. `git rev-parse HEAD origin/main dev/main` ve `git status -sb` ile kontrol et. Kullanıcının o oturumdaki Git ve dağıtım talimatları önceliklidir.

## Son doğrulama ve üretim sınırları

- Son uygulama kontrolü 31 test, 650 doğrulama. Dokuz migration. NVDA betikleri `app/tests/screen-reader`, paket kurulum provası `app/tests/install-rehearsal.sh` içinde. [PortalTest](app/tests/Feature/PortalTest.php) ve [MediaTest](app/tests/Feature/MediaTest.php) yetki, sürüm, silme, medya ve izin regresyonlarını kapsıyor. Chrome'da altı öğretmen hesabı, kodsuz yönetici girişi, kullanım bağlantıları, karma yayın, tek MP4, kesinti sonrası yeniden yükleme ve galeri denendi. Giriş ekranı 320×568 ile 1920×1080 arasında ve 740×360 yatay dahil 10 görünümde ölçüldü. Bunlar fiziksel cihaz pilotunun yerini tutmaz.
- Hosting için [elle kurulum rehberini](hosting/README.md) izle. `php hosting/build.php /tam/yol/composer.phar` bağımlılıkları ve özel anahtarları içeren `dist/EmWeBe-hosting.zip` üretir. Yeni varlık ve uygulama dizinlerinin paketleyiciye dahil olduğunu kontrol et. Web kökünde yalnız public_html içeriği olmalı. Özel emwebe klasörü yanında durur. Üretimde Docker, SSH, Node veya daimi kuyruk işçisi gerektirme.
- Yeni kurulumda boş MySQL veritabanını ve kullanıcıyı hosting panelinde oluştur. Özel .env ayarlarını tamamla. HTTPS üzerinden `/install` ve SETUP_TOKEN ile PHP tabloları, ülkeleri, okulları ve ilk yöneticiyi oluşturur. Kurulum kapanınca anahtarı boşalt. Yeni kurulum SQL içe aktarımı gerektirmez. Güncellemede mevcut .env, APP_KEY, storage ve veritabanını koru. M2'den M3'e özel SQL yalnız eski şema içindir. Aynı migration'ı iki kez uygulama.
- Ayrı boş MySQL üzerinde paket denemesinde kurulum ekranı 200, yanlış anahtar 403, başarı 302, yeniden açma 404 döndü. Önceki paketle beş migration, altı okul, bir yönetici ve sıfır gönderi doğrulandı. Güncel dev şemasında dokuz migration var. Dokuz migration ile temiz paket 20 Aralık'ta dev sunucusunda ayrı MySQL'de kuruldu. Gerçek hosting, HTTPS ve SMTP henüz denenmedi. Dev'e dağıtım üretime yayın yetkisi vermez.
- Mevcut varsayılanlar dosya başına 50 MiB, okul başına 512 MiB, fotoğrafta 16 MP. MEDIA_MAX_KB ve MEDIA_SCHOOL_MB yapılandırılabilir. Dosya yüklemesi için PHP proc_open ve clamdscan erişimi gerekir. Tarama başarısızsa yükleme reddedilir. MEDIA_FFMPEG dev'de açık, hosting şablonunda kapalıdır. Açıldığında ffprobe akışları denetler. Otomatik video dönüştürme yok. Gerçek DOC/PPT örnekleri, üretim tarama ve yükleme kapasitesi, gerçek cihazlar, üretim yedeğinden dönüş, kurumsal izin süreci, kaldırma kanalı, SMTP ve bütçe teyitleri açıktır.
