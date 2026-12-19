# EmWeBe · Laravel

[Kurulum ve çalıştırma](../README.md) · [Durum](../milestones/status.md)

Docker Compose proje kökünden çalışır. public/assets ve iki logo üst dizinden salt okunur bağlanır. Veritabanı ve bağımlılıklar ayrı Docker birimlerinde tutulur.

Öğretmen ve yönetici giriş adresi /login. Davet ve üyelik yönetimi /people, kişisel yazılar ve inceleme /portal altında bulunur. /portal/new ile içerik eklenir. Yeni öğretmen yazısında okul ve tür ilk geçerli kayıttan sonra sabitlenir. Düzenleme sırasında yaklaşık iki saniyelik duraklama taslağı kaydeder. Gönderim ayrı bir onay gerektirir.

Bu aşama yalnız metin bloklarını destekler. Medya örnekleri kökteki bağımsız HTML prototipindedir.
