# EmWeBe · Laravel

[Claude devri](../CLAUDE.md) · [Uygulama kuralları](CLAUDE.md) · [M5 kabul kayıtları](../milestones/M5-pilot-yayin.md)

Geliştirme sunucusu PHP 8.3, Laravel 13.48 ve MySQL 8 kullanır. On iki migration uygulandı. Dev veritabanını sıfırlama. Testler SQLite üzerinde çalışır. M6 dev ortamında uygulandı. Bakım işleri portal ziyaretiyle veya gizli `/cron/{CRON_TOKEN}` adresiyle çalışır. Komut satırı cron'u isteğe bağlıdır. Ayrıntı [hosting rehberinde](../hosting/README.md#zamanlanmış-görevler).

[Kurulum ve çalıştırma](../README.md) · [Durum](../milestones/status.md)

[Canlı ortamda elle kurulum](../hosting/README.md) kullanılır. Geliştirme ve test sunucusunda public/assets ve iki logo proje kökündeki dosyalara sembolik bağlantıyla bağlanır. MySQL ve PHP doğrudan Ubuntu üzerinde çalışır.

Öğretmen ve yönetici giriş adresi /login. Davet ve üyelik yönetimi /people, kişisel yazılar ve inceleme /portal altında bulunur. /portal/new ile içerik eklenir. Yeni öğretmen yazısında okul ve tür ilk geçerli kayıttan sonra sabitlenir. Düzenleme sırasında yaklaşık iki saniyelik duraklama taslağı kaydeder. Gönderim ayrı bir onay gerektirir.

Editör paragraf, başlık, liste, bağlantı, medya ve galeri bloklarını destekler. Okul kütüphanesi `/portal/library`, rol bazlı hızlı rehber `/portal/guide`, yönetici raporları `/portal?all=1` içindedir. Medya dosyaları özel diskte tutulur. Genel erişim canlı sürüm ve geçerli izin gerektirir. Kaynaklar için [medya kurallarını](../README.md#medya-ekleme) izle.
