# SeyhanRent – Araç Kiralama Yönetim Sistemi

İnternet Programcılığı II dersi dönem projesi. Araç kiralama işletmelerinin filolarını yönetebileceği, PHP ile yazılmış, veritabanı kullanmayan (JSON tabanlı) bir yönetim panelidir.

## Projenin amacı

Bir araç kiralama firmasının yöneticisi sisteme giriş yapar; araçlarını listeler, yeni araç ekler, bilgilerini düzenler, siler, arar ve duruma göre filtreler. Dashboard üzerinde filonun anlık özeti görülür.

## Kullanılan teknolojiler

| Teknoloji | Kullanım amacı |
|---|---|
| PHP 8 | Backend: oturum, giriş, CRUD, doğrulama, JSON okuma/yazma |
| HTML5 | Sayfa yapısı |
| CSS3 | Tasarım, açık/karanlık tema, responsive görünüm |
| JavaScript | Arayüz etkileşimleri, form doğrulaması, silme onayı, tema değiştirme |
| JSON | Kalıcı veri saklama (`data/araclar.json`, `data/users.json`) |
| localStorage | Tema tercihinin saklanması |
| XAMPP | Yerel sunucu (Apache + PHP) |
| GitHub | Kaynak kod teslimi |

MySQL, React/Vue/Angular veya Laravel gibi framework **kullanılmamıştır**.

## Özellikler

- Yönetici girişi (PHP Session, `password_hash` / `password_verify`), şifre göster/gizle, çıkış
- Hatalı girişte uyarı, 5 hatalı denemeden sonra 60 sn kilit
- Oturum açmadan hiçbir yönetim sayfasına (ve veri değiştiren işleme) erişilemez
- Dashboard: toplam / müsait / kirada / bakımda araç sayısı, günlük kiralama değeri özeti, son eklenen araçlar, durum dağılım grafiği (hepsi JSON'dan dinamik)
- Araç CRUD: ekleme, listeleme, güncelleme, silme (silmeden önce onay penceresi)
- Marka / model / plakaya göre arama (Türkçe karakter duyarsız) ve duruma göre filtreleme
- Hem JavaScript hem PHP tarafında veri doğrulama, işlem sonrası başarı/hata mesajları
- XSS koruması (`htmlspecialchars`), CSRF koruması (oturuma bağlı belirteç), plaka tekrarı kontrolü
- Karanlık / aydınlık tema (localStorage'da saklanır)
- Mobil ve masaüstü uyumlu tasarım; mobilde tablo kart görünümüne dönüşür

## XAMPP ile kurulum

1. [XAMPP](https://www.apachefriends.org/) kurun (PHP 8.0 veya üzeri içeren sürüm).
2. XAMPP Control Panel'i açın ve **Apache** modülünü **Start** edin. (MySQL'e gerek yoktur.)
3. Proje klasörünü (`arac-kiralama`) XAMPP'in `htdocs` klasörüne kopyalayın:
   - Windows: `C:\xampp\htdocs\arac-kiralama`
4. Tarayıcıda şu adresi açın: **http://localhost/arac-kiralama/**
5. Giriş ekranı açılır. Aşağıdaki demo bilgilerle giriş yapın.

> `data/` klasörüne PHP'nin yazabilmesi gerekir. Windows'ta XAMPP ile varsayılan olarak yazılabilir. Linux/macOS'ta gerekirse: `chmod -R u+rwX data`

### Port ve MAMP notu

- XAMPP'te Apache varsayılan olarak **80** numaralı portta çalışır, adres `http://localhost/arac-kiralama/` olur. Port 80 doluysa ve Apache 8080'e alındıysa adres `http://localhost:8080/arac-kiralama/` olur.
- MAMP kullanılıyorsa proje klasörü `MAMP/htdocs/arac-kiralama` içine konur; varsayılan port **8888** olduğu için adres `http://localhost:8888/arac-kiralama/` olur.

## Demo giriş bilgileri

| Alan | Değer |
|---|---|
| Kullanıcı adı | `Seyhan` |
| Şifre | `Seyhan*123` |

Şifre `data/users.json` içinde **düz yazı olarak değil**, `password_hash()` ile üretilmiş bcrypt hash olarak saklanır.

## JSON dosyalarının konumu

- `data/araclar.json` – araç kayıtları
- `data/users.json` – yönetici hesabı (hashlenmiş parola)

`data/`, `config/` ve `includes/` klasörlerinde `.htaccess` bulunur; tarayıcıdan bu dosyalara doğrudan erişim (`http://localhost/arac-kiralama/data/araclar.json`) **403 Forbidden** döner. (XAMPP'te htdocs için `AllowOverride All` varsayılandır.)

JSON güvenliği: yazma işlemleri dosya kilidi (`flock`) altında yapılır; dosya bozuksa veya okunamıyorsa mevcut veri boş listeyle **ezilmez**, kullanıcıya hata gösterilir.

## localStorage özelliği

Uygulama varsayılan olarak **karanlık temayla** açılır. Üst bardaki ay/güneş düğmesi karanlık ve aydınlık tema arasında geçiş yapar. Seçim `localStorage` içinde `seyhanrent_theme` anahtarıyla (`light` / `dark`) saklanır; sayfa yenilense, farklı sayfaya geçilse veya tarayıcı kapatılıp açılsa da korunur. **Şifre, parola hash'i veya giriş yetkisi localStorage'a yazılmaz**; yetki yalnızca sunucudaki PHP oturumundadır.

## Klasör yapısı

```
arac-kiralama/
├── index.php            Giriş noktası (yönlendirme)
├── login.php            Yönetici girişi
├── logout.php           Çıkış (POST + CSRF)
├── dashboard.php        Ana panel
├── vehicles.php         Araç listesi, arama, filtre
├── vehicle-add.php      Araç ekleme
├── vehicle-edit.php     Araç düzenleme
├── vehicle-delete.php   Araç silme (yalnızca POST)
├── config/config.php    Ayarlar, oturum, CSRF, yardımcı fonksiyonlar
├── includes/
│   ├── auth.php         Giriş / oturum kontrolü
│   ├── storage.php      JSON okuma-yazma ve araç CRUD fonksiyonları
│   ├── validation.php   Sunucu tarafı doğrulama
│   ├── icons.php        SVG ikonlar
│   ├── header.php  sidebar.php  footer.php  vehicle-form.php
├── data/                araclar.json, users.json (+ .htaccess)
├── assets/css/style.css
├── assets/js/script.js
├── assets/images/       Örnek araç görselleri
├── SUNUM-REHBERI.md     Sunum notları, kod açıklamaları, olası sorular
├── README.md
└── .gitignore
```

## Bilinen eksikler

- Kullanıcı kayıt/şifre değiştirme ekranı yoktur (yalnızca tek demo yönetici).
- Müşteri, rezervasyon ve gerçek kiralama süreci (tarih, ödeme) yoktur; yalnızca araç yönetimi kapsamındadır.
- Görsel dosyası yükleme yoktur; görsel için URL veya `assets/images/` altındaki yerel dosya yolu girilir.
- Veriler JSON dosyasında tutulduğu için çok yüksek eşzamanlı kullanım ve çok büyük veri için uygun değildir (ders projesi kapsamında bilinçli tercih).
- Listeleme sayfalama içermez.
- Giriş denemesi sınırı oturum bazlıdır (çerezi silen biri sayacı sıfırlayabilir); gerçek ortamda IP bazlı sınır gerekir.
- HTTPS kullanılmıyorsa (localhost) oturum çerezi `secure` bayrağı olmadan gönderilir; canlı ortamda HTTPS şarttır.
