# EmWeBe çalışma rehberi

Kullanıcıyla Türkçe konuş. Ziyaretçi ve portal arayüzleri şimdilik İngilizce. Kullanıcı bir aşamaya başla dediğinde ilgili görevleri uygula, test et ve durum kaydını güncelle. Önceki sohbetin erişilebilir olduğunu varsayma.

## Oturum başında

1. `git status -sb` ile mevcut çalışmayı kontrol et. Kullanıcının değişikliklerini ve silmelerini koru. Sadece kendi dosyalarını commit'e ekle.
2. Güncel durumu `milestones/status.md` ve istenen aşamanın görev dosyasından oku. Ürün kararları `PRODUCT.md`, tasarım `DESIGN.md`, teknik plan `tasks/plan.md`, çalışma ve dağıtım bilgileri `README.md` ile `hosting/README.md` içindedir.
3. Laravel değişiklikleri için `app/AGENTS.md` talimatlarını da oku. Bu bilgisayarda Laravel ve test becerileri `app/.claude/skills/laravel-best-practices/SKILL.md` ve `app/.claude/skills/testing-best-practices/SKILL.md` altında.
4. Genel sitede Impeccable tasarımını koru. Yerel rehber `C:\Users\MVV\github\skills\impeccable\.agents\skills\impeccable\SKILL.md`. Portal için gerekirse aynı skills klasöründeki ui-ux-pro-max-skill rehberinden yararlan.

## M4'e başlarken

- `milestones/M4-genel-site.md` içindeki M4.1–M4.7 görevlerini ve kabul ölçütlerini sırayla ele al. Mevcut uygulamayı önce tarayıcıda incele. Çalışan parçaları doğrula, eksikleri tamamla. M0'daki dış teyitler M4 geliştirmesini engellemiyor.
- Ürün Laravel uygulamasıdır. Giriş noktaları `app/routes/web.php`, `app/app/Http/Controllers/PostController.php`, `app/resources/views/` ve kökteki `assets/paper.js`, `assets/gallery.js` ile ilgili CSS dosyalarıdır. Portalın kendi JS ve CSS dosyaları `app/public/` içindedir. Kökteki `index.html` görsel referanstır.
- Dev veritabanında altı okul hesabına bağlı 20 örnek yayın var. Bunları koru. Genel site yalnızca onaylı, izinleri geçerli canlı sürümleri göstermeli. Örnekleri JS ile yeniden listeleme. Gerçek Padlet adresleri henüz verilmedi.
- Ülke dengeli en fazla altı kart, Shuffle, konu ve ülke filtreleri, tam sayfa detaylar, erişilebilir galeri ve geri dönüşte konum koruma önemli. Çeviri denemelerini test ortamıyla sınırla. Tek dilde dil seçiciyi gizle.

## Geliştirme ve doğrulama

- Docker kullanma. Bu bilgisayarda geliştirme sunucusu için SSH takma adı `emwebe-dev`, Git hedefi `dev`, GitHub hedefi `origin`. Yerel bağlantı notları `SERVER.local.md`, deneme hesapları `TEST-ACCOUNTS.md` içinde. Bu dosyaları, `.server-local/`, .env, parolaları ve özel anahtarlı hosting ZIP'ini Git'e ekleme. Yalnız temsili içerik kullan.
- Sunucuda Nginx, PHP 8.3 FPM, MySQL 8, ClamAV ve FFmpeg var. Uygulama `/srv/emwebe/app` altında. Dev ortamında yönetici giriş kodu kapalı. Test veritabanı geçici SQLite, tarayıcıdaki uygulama kalıcı MySQL kullanır. Dev veritabanını sıfırlama.
- Değişiklikleri yerelde yap. Dev çalışma ağacı temizse commit sonrası `git push dev main` ile güncelle. Şema değişmişse uygulama dizininde `php artisan migrate --force` çalıştır. Test komutu `ssh emwebe-dev 'cd /srv/emwebe/app && php artisan view:clear && php artisan test --compact --no-ansi'`.
- Arayüzü geliştirme sunucusunda mobil ve masaüstünde, klavye ve dokunma ile kontrol et. İlgili görev kutularını ve `milestones/status.md` kaydını doğrulama sonucuna göre güncelle. Yapılmayan testleri açıkça belirt. Doğrulanmış değişiklikleri proje akışına uygun olarak GitHub main ile eşitle.
- Üretim hedefi paylaşımlı hosting. Boş veritabanında PHP `/install` kullanılır. Paketleme ve dağıtım için `hosting/README.md` geçerlidir. Üretime geçiş ayrı bir işlemdir.
