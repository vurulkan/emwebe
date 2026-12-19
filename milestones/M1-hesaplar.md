# M1 · Kişisel hesaplar ve yetkiler

[Durum kaydı](status.md) · [M0 · Hazırlık ve geliştirme ortamı](M0-hazirlik.md) · [M2 · İçerik editörü ve yayın onayı](M2-editor-onay.md)

**Hedef** — Aynı ülkede ve aynı okulda birden fazla öğretmen ayrı hesaplarla, yöneticiler ayrı yetkilerle çalışır.

**Ön koşul** — M0.2 ve M0.3.

## Uygulama ve oturum

- [x] **M1.1** Laravel uygulamasını ayrı `app/` dizininde başlat. Örnek ortam ayarlarıyla açılış sayfası ve temel test çalışsın. HTML referanslarını koru.
- [x] **M1.2** Ülke, okul, kişi ve okul üyeliği kayıtlarını oluştur. Test verisinde altı okul, aynı okulda iki öğretmen, iki ayrı Slovak okulu ve iki yönetici bulunsun.
- [x] **M1.3** Yönetici davetiyle kişisel hesabı etkinleştir. Tam sayfa girişte sunucudaki role göre öğretmeni kendi yazılarına, yöneticiyi inceleme kuyruğuna yönlendir. Tek kullanımlık davet, giriş, çıkış ve parola sıfırlamayı geçerli, süresi geçmiş ve tekrar kullanılmış bağlantıyla dene.

**Ara kontrol** — Aynı okulun iki öğretmeni bağımsız oturum açabilmeli. Birinin parolası değiştiğinde ötekinin hesabı etkilenmemeli.

## Yetki sınırları

- [x] **M1.4** “My posts” listesini yazar kimliğine göre sınırla. Birden çok okul üyeliğinde yalnız atanmış okullar seçilebilsin. Ülke seçilen okuldan gelsin.
- [x] **M1.5** Yetkiyi sunucuda denetle. Aynı okuldaki başka bir yazarın taslağı ve başka okulun özel medyası için doğrudan erişim denemelerini reddet. Gerçek kayıtlarla M2 ve M3'te tekrarla.
- [x] **M1.6** Yönetici için isteğe bağlı iki adımlı girişi kur. Üyeliği iptal edilen hesabın yetkisini geri al. Son etkin yöneticinin devre dışı bırakılmasını engelle.

## Tamamlanma ölçütü

Rol ve üyelik testleri geçmeli. Ortak ülke parolası veya üretimde geçerli demo hesabı bulunmamalı. İki yöneticinin işlemleri ayrı kullanıcı kimlikleriyle izlenebilmeli.

## Doğrulama

[Portal testleri](../app/tests/Feature/PortalTest.php) ve [kurulum](../README.md) üzerinden tekrar çalıştırılabilir. Davet ve parola sıfırlama tek kullanımlık Laravel bağlantısı kullanır. `ADMIN_SIGN_IN_CODE` geliştirme sunucusunda kapalı, hosting şablonunda açıktır. Etkinken yönetici ikinci adımda beş dakika geçerli e-posta kodunu girer. PHPUnit geçici veritabanında hesap oluşturur. Tarayıcı için geliştirme sunucusunda kalıcı test hesapları vardır. Gerçek e-posta teslimi pilot öncesi sınanmalıdır.

