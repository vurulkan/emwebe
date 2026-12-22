# EmWeBe · Tasarım rehberi

## Seçilen tasarım

[Impeccable ana sayfası](index.html) ve bağlı arşivlerin tamamı aynı görsel dili kullanır. Genel sitenin üst ve alt bölümlerinde soldan sağa Erasmus+, el ele tutuşan çocuklar ve yuvarlak EmWeBe logosu (`assets/emwebe_logo_.png`) bulunur. Logoların en boy oranını koru. Slogan “Every child belongs here.” Projenin tam adı alt bilgide yer alır. Arayüz başlangıçta İngilizcedir.

Ana sayfada tek içerik listesi bulunur. Ülke dengesini anlatan küçük açıklama ve Shuffle aynı satırda durur. All, Arts, Sports, Relaxation, Outdoor ve ülke seçimi aynı anda çalışır. Explore activities ve Activities aynı arşive gider.

Resources üzerine gelince veya düğme etkinleştirilince Teacher guidebook, 36-hour teacher course ve Two Padlet collections açılır. Her seçim kendi kart arşivine gider. Klavye ile Tab ve Escape, mobilde dokunma desteklenir. News içinde haber metni ve medya önce, ilgili etkinlik bağlantıları sonda görünür.

## Görsel kurallar

| Anahtar | Seçilen tüm sayfalar | Eski Pro Max örneği | Uygulama |
|---|---|---|---|
| --ink | #20254B | #1E1B4B | Başlıklar, ikonlar |
| --copy | #434764 | #454766 | Açıklama ve ikincil metin |
| --primary | #6142C8 | #4F46E5 | Ana düğme ve seçili filtre |
| --bg | #FFFDF7 | #FFFFFF | Kâğıt hissi veya temiz beyaz zemin |
| --wash | #F3F0FF | #EEF2FF | Etkinlik alanı |
| --sun | #FFCC42 | #FFCC42 | Alt çizgi ve süsleme |
| --rule | #E5E1EE | #CCD4FC | Dekoratif ayırıcılar |

- Başlıklar M PLUS Rounded 1c 800, metin ve kontroller Nunito 600–850. Logo yazısı Fredoka'da kalır. Fredoka'da İ, Ş, Ğ, č, ř, ą, ķ gibi harfler ve Yunanca olmadığı için başlıklarda kullanılmaz. M PLUS Rounded 1c Türkçe, Letonca, Lehçe, Slovakça ve Yunancanın tamamını kapsar. Nunito'da Yunanca yok; Yunanca gövde metni aynı aile içinde M PLUS Rounded 1c'den gelir. Gövde 17 px. Ana sayfa karşılama başlığı en fazla 88 px. Diğer ölçek (1280 px'te): sayfa başlığı 42–46 px (en fazla 48–52), bölüm başlığı 28–29 px (en fazla 34), kart başlığı 21 px. Mobilde sayfa başlığı 32 px, bölüm başlığı 24–25 px. Font lisansları assets içindedir.
- Genişlik sınırı 1240 px. Telefonlarda tek, orta ekranda iki, geniş ekranda üç etkinlik sütunu. Sayfa kenarları yaklaşık yüzde 5. Üretimde uzun metni 65–75 karakter genişliğinde tut.
- Düğme ve filtre en az 44 px yükseklikte. Klavye odağı dışarıdan 4 px aralıkla 3 px mavi halka. Seçili filtrede yazı ve dolgu değişir, durum ekran okuyucuya aktarılır.
- Hatırlanacak tek görsel işaret çizimli sürümde sarı kalem çizgisi. Panelde geniş süsleme, otomatik kayan bant, yanıp sönme ve otomatik oynatma kullanma. Hareket azaltma tercihine uy.
- Fotoğrafı yazının arkasına yerleştirme. Önce materyal, eller veya ortaya çıkan çalışma. Gerçek etkinlik görseli yayımlanırken alternatif metni yazar girer. Görsel yoksa başlık ve konu ile çalışabilen düzen kullan.

## Hareket ve yükleme

- Ana sayfada başlık hemen okunur. Sarı çizgi soldan sağa, kalp de kalemle çizilmiş gibi bir kez tamamlanır. Çizim hafifçe belirir. Kullanıcı geçişi beklemeden bağlantıları açabilir.
- Ana sayfa, arşiv ve detay sayfalarında kartlar, metin ve medya ekrana ilk geldiklerinde 320 ms içinde en fazla 12 px yükselerek belirir. Birlikte görünen kartlar arasındaki toplam gecikme 70 ms'yi geçmez. Yukarı kaydırırken aynı bölüm yeniden oynamaz. Karttan geri dönüldüğünde konum, seçimler ve odak doğrudan geri gelir.
- Menü ve panel geçişleri yaklaşık 190 ms sürer. Fotoğraf penceresi 310 ms'de açılır, 160 ms'de kapanır. Sonraki ve önceki fotoğraf 210 ms içinde, gezinme yönüne uygun olarak belirir. Klavye eylemlerini animasyon bitene kadar kilitleme.
- Hareketi azaltma tercihi etkinse çizim, kayma, büyütme ve kademeli girişleri kaldır. Seçili durumları, odak halkasını ve sonuç sayısını koru. İçerik animasyon desteği olmadan ve yazdırırken de okunabilmeli.
- Üstteki ana görseli hemen yükle. Ekranın altındaki fotoğrafların yüklenmesini ertele. Üretimde her görsel için en ve boy bilgisini ayır. Hareket başladığında metin veya düğmeler yer değiştirmemeli.

## İçerik kalıpları

**Metin arası medya.** Yazar bir paragrafın altında “+” ile fotoğraf, galeri, video, YouTube veya belge ekleyebilir. Okul kütüphanesinden seçim ve yeni yükleme aynı yerde sunulur. Her blokta klavyeyle erişilen “Yukarı taşı”, “Aşağı taşı” ve “Kaldır” işlemleri bulunur. Sürükleme isteğe bağlıdır. Önizleme ve sayfa, editördeki sırayı korur. Dosyaları otomatik olarak yazının sonuna taşıma.

**Hesap ve gizlilik.** Öğretmen kişisel hesabıyla giriş yapar. “My posts” yalnız kendi yazılarını listeler. Yönetici kuyruğunda aynı okulun farklı öğretmenleri yazar adıyla ayırt edilir. Ziyaretçi sayfasında yorum formu, yorum listesi ve yorum sayacı bulunmaz. Düzeltme notu yalnız panelde gösterilir.

**Ayrıntı sayfası.** Ziyaretçi kartı tıkladığında aynı sekmede normal sayfa bağlantısı açılır. Yeni sekme, bağlantıyı kopyalama ve tarayıcının geri düğmesi çalışır. Sayfanın başında geldiği yere dönüş, yazdırma ve tek bir ana başlık bulunur. Masaüstünde solda kapak ve okuma alanı, sağda ülke, okul ve varsa kategori, süre ve malzeme özeti görünür. Telefonda önce kısa özet, sonra tek sütunda içerik yer alır. Gövde uzunluğunu sınırlandırma ve iç kaydırma alanı oluşturma.

**Medya bölümleri.** Beş içerik türünde, önizlemede ve yönetici incelemesinde aynı düzeni kullan. Gövde, uyarlamalar ve varsa Padlet bağlantısından sonra aşağıdaki bölümleri sırayla göster. Boş başlıkları gizle. Tekrarlanan eki kendi bölümünde bir kez listele. Haberin sonunda ilgili etkinliklerin kartları yer alır. Kart bir etkinlik sayfasına gider, dönüş aynı habere yapılır.

- **Medya konduğu yerde görünür (21.12.2026 kararı).** Fotoğraf, fotoğraf grubu, yüklenen video, YouTube ve dosya, editörde konduğu sırada metnin içinde gösterilir. Ayrı "Photo gallery", "Video gallery" ve "Files" bölümleri yoktur, böylece hiçbir medya iki kez görünmez. Herhangi bir fotoğrafa tıklamak görüntüleyiciyi açar; görüntüleyici sayfadaki bütün fotoğrafları (kapak dahil, her biri bir kez) sırayla dolaşır. Büyütülen fotoğraf kırpılmaz.
- Yüklenen video ve YouTube aynı 16:9 kutu biçimindedir; altında başlık durur. YouTube yalnız tıklanınca yüklenir (youtube-nocookie), önceden küçük resim çekilmez; kutuda "Plays from YouTube" ve altında "Watch on YouTube ↗" bulunur. Transcript yalnız yazılmışsa gösterilir. Otomatik oynatma yoktur.
- Dosyalar (PDF, Word, PowerPoint) da konduğu yerde, ad, tür, boyut ve indirme okuyla biçimli bir indirme kartı olarak görünür. Ayrı "Files" bölümü yoktur. Aynı dosya veya YouTube iki kez konmuşsa ilk yerinde bir kez gösterilir. Fotoğraf grubu masaüstünde üç, telefonda iki sütundur. Editör YouTube bağlantısının altında "plays at this point on the page" notunu gösterir.
- **Files** PDF, Word ve PowerPoint belgelerini dosya adı, uzantısı, boyutu ve indirme simgesiyle listeler.

**Fotoğraf görüntüleyici.** Yalnız fotoğraf büyütme için modal kullan. Sıra, toplam ve fotoğraf açıklaması görünür. Önceki ve sonraki düğmeleri, klavyede sağ ve sol oklar ve mobilde yatay kaydırma ile gezinilir. Son fotoğraftan ilkine dönülür. Tek fotoğrafta okları gizle. Odak pencere içinde kalır. Esc, kapatma düğmesi veya arka plana dokunma pencereyi kapatır. Okuma konumunu koru ve odağı seçilen küçük resme veya fotoğrafa geri ver.

**Haber sonu.** Metin ve medya bittikten sonra “Browse News” bağlantısını göster. İlişkilendirilmiş bir etkinlik varsa bağlantının altına okuma sütunu genişliğinde ince açık mor çizgi çek. Sol ucunu kısa sarı kalem çizgisiyle vurgula. Çizginin altında “Related activities” başlığı ve kartlar yer alır. Etkinlik yoksa ayırıcı ve başlık görünmez.

**Etkinlik seçimi.** Haber editöründe seçilen etkinliklerin sayısını ve tek tek kaldırılabilen adlarını aramanın üstünde tut. Başlık, ülke, şehir ve kategoriyle arama yap. Her sayfada en fazla beş sonuç göster. Başlığın yanında ülke ve kategori bilgisi yer alır. Eşleşme yoksa yeni arama öner. Enter ilk sonuca odaklanır, boşluk seçimi değiştirir. Arama ve sayfa değişiklikleri önceki seçimleri korur.

**Etkinlik kartı.** Kapak, ülke adı ve bayrağı, süre, kısa fiilli başlık. Tüm yüzey tek hedef. Ayrıntıda okul, tarih, malzemeler, uygulama, katılım seçenekleri, varsa medya ve yazdırma. Örnek uyarlama “Fırçayı tutmakta zorlanan öğrenci rengi işaret edebilir, arkadaşı onun için boyayabilir.”

**Arama.** Sonuç sayısını bildir. Sıfır sonuçta filtre temizleme sun. Üretimde filtreleri URL'de tut. Bir etkinlikten geri dönen öğretmen aynı sonuç ve konuma ulaşmalı.

## Partner Portal

**Giriş.** Ayrı sayfada masaüstünde solda logolar, proje çizimi ve slogan, sağda giriş formu ve siteye dönüş bulunur. Telefonda çizim gizlenir. Rol ve hesap seçimi yalnız yerel örnekte kullanılır. Üretimde rolü sunucu belirler.

**Panel.** UI UX Pro Max'in yan menü ve filtrelenebilir tablo düzeni, Impeccable renkleri ve yazı tipleriyle birlikte kullanılır. Beyaz çalışma alanları, #F7F7FC zemin, #6142C8 ana eylem ve #5237B6 etkin menü rengi. Durumlar renk ve yazıyla birlikte gösterilir. Telefonda menü üstte, liste satırları alt alta görünür. Masaüstünde soldaki menü sabit kalır.

**Öğretmen.** İlk ekran My posts. Gönderiler başlık, tür ve duruma göre süzülür. New post, Media library ve Preview kendi tam sayfalarına gider. Beş tür aynı editörü kullanır. İçerik türü seçilince yalnız ilgili alanlar gösterilir. Fotoğraf, video, YouTube, PDF, Word ve PowerPoint eklenebilir. Önizleme sonrası son adım “Send for review”. Hata halinde metin korunur.

**Editör.** Masaüstünde içerik solda, ayarlar sağda ve kayıt işlemleri altta yer alır. Mobilde önce içerik türü ve ayarlar, ardından metin ve medya blokları gelir. Önizleme ve yönetici karar sayfası da aynı gezinme düzeninde açılır. Panel işlemlerinde modal kullanılmaz.

**Yönetici.** Kuyrukta okul, yazar, dil, gönderim tarihi ve bekleme süresi görünür. En eski bekleyen başta yer alır. İncelemede ziyaretçi önizlemesi, önceki sürümle fark, medya kontrolü ve izin durumu gösterilir. “Düzenle”, “Düzeltme iste” ve “Yayımla” ayrı eylemlerdir. Geri alınması zor işlemler içerik başlığıyla doğrulanır.

**Durumlar.** Taslak, incelemede, düzeltme istendi, yayında ve yayından kaldırıldı. Her durumda bir metin etiketi ve yapılabilecek sonraki işlem bulunur. Çeviri bekleyen içerikte mevcut dil adı açıkça yazılır.

## Görsel kaynaklar

Yerleşik ImageGen ile oluşturulan temsili görsellerin özgün istemleri [görsel notlarında](assets/prompts.md). Giriş çizimi dekoratiftir. Dokuz örnek fotoğraf üç görselde saklanır ve CSS ile gösterilir. Üretimde her etkinlik kendi onaylı dosyasına bağlanır. Gerçek okul fotoğrafı, fon beyanı veya tamamlanmış proje sonucu varsayılmadı.
