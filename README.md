# EmWeBe

İngilizce eğitim ve etkinlik portalı. [Durum ve aşamalar](milestones/status.md) · [Tasarım](DESIGN.md)

## Yerel geliştirme

Docker Desktop ile Linux kapsayıcılarını aç. İlk kurulum için PowerShell'de proje kökünden çalıştır.

```powershell
if (!(Test-Path .env)) { "DB_PASSWORD="+[guid]::NewGuid().ToString("N") | Set-Content .env -Encoding ascii }
if (!(Test-Path app/.env)) {
  Copy-Item app/.env.example app/.env
  Get-Content .env | Add-Content app/.env -Encoding ascii
}
docker compose build web
docker compose run --rm web composer install
docker compose run --rm web php artisan key:generate
docker compose run --rm web php artisan migrate --seed
docker compose up -d
docker compose exec web php artisan emwebe:admin
```

İlk yöneticiye gelen bağlantıdan parola oluştur. Yerel posta sürücüsü ile bağlantı ve ikinci adım kodu yalnız app/storage/logs/laravel.log dosyasına gider. Günlüğü paylaşma. Üretim için gerçek posta servisi ve HTTPS gerekir. Yeniden başlatırken anahtarı değiştirme.

- http://localhost:8088 üzerinden uygulamayı aç.
- `docker compose exec web php artisan test` geçici SQLite üzerinde çalışır. Yerel site MySQL 8.4 kullanır.
- `docker compose down` servisleri durdurur. Yeniden başlatmak için `docker compose up -d` kullan.
- Kuyruk işçisini kod değiştiğinde `docker compose restart worker` ile yenile.
- Statik tasarım referansı için kökteki index.html dosyasını doğrudan aç. Bu demo kayıtları kalıcı değildir. Web sunucusunun kökü yalnız app/public olmalı.
