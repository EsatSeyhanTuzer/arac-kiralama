# Sunum Rehberi – SeyhanRent Araç Kiralama Yönetim Sistemi

## 1. Hocaya gösterilecek akış (5-7 dakika)

1. **Korumalı sayfa**: Tarayıcıda doğrudan `http://localhost/arac-kiralama/dashboard.php` aç → giriş ekranına yönlendirilir.
2. **Yanlış şifre** gir → hata uyarısı. Sonra `Seyhan` / `Seyhan*123` ile giriş (şifre göster/gizle düğmesini de göster).
3. **Dashboard**: toplam / müsait / kirada / bakımda sayıları, günlük değer özeti, durum dağılım çubuğu, son eklenen araçlar.
4. **Yeni araç ekle**: önce boş formu gönder → hata mesajları; negatif fiyat dene; sonra geçerli bir araç ekle → başarı mesajı.
5. **Listede** yeni aracı göster, **arama** (örn. "fiat", plaka) ve **durum filtresi** (Kirada).
6. **Düzenle**: durumu değiştir → listede güncellenir, yeni kayıt oluşmaz.
7. **Sil**: onay penceresi → onayla → başarı mesajı.
8. **JSON dosyasını** editörde aç (`data/araclar.json`): değişiklikler dosyaya yazılmış. `users.json`'da şifrenin hash olduğunu göster.
9. **Tema**: karanlık temaya geç, sayfayı yenile → korunur. F12 → Application → Local Storage → `seyhanrent_theme`.
10. **Sunucu koruması**: `localhost/arac-kiralama/data/araclar.json` adresine git → 403 Forbidden.
11. **Çıkış** yap → dashboard'a tekrar girilemez.
12. **Responsive**: tarayıcıyı daralt veya F12 → mobil görünüm; sidebar menüye, tablo kartlara dönüşür.

## 2. Ödev maddeleri ve karşılıkları

| İstenen | Nerede |
|---|---|
| Giriş / Session / hash | `login.php`, `includes/auth.php`, `data/users.json` |
| Oturumsuz erişim engeli | Her korumalı sayfada `require_login()` |
| Veri değiştirenlerde sunucu oturum kontrolü | `vehicle-add/edit/delete.php` başında `require_login()` |
| Dashboard dinamik veri | `dashboard.php` + `vehicle_stats()` (`includes/storage.php`) |
| CRUD | `vehicle_create / vehicles_all / vehicle_update / vehicle_delete` |
| Arama + filtre | `vehicles.php` (GET parametreleri) |
| JSON kalıcılık | `json_read()`, `json_write()`, `json_transaction()` |
| JSON bozuksa ezme | `json_read()` istisna fırlatır, yazma yapılmaz |
| JSON'a web erişimi engeli | `data/.htaccess` |
| localStorage tema | `assets/js/script.js` bölüm 1 + `header.php` içindeki küçük script |
| Doğrulama (JS + PHP) | `script.js` bölüm 6, `includes/validation.php` |
| XSS | Tüm çıktılar `e()` (`htmlspecialchars`) ile |
| CSRF | `csrf_token()`, `csrf_field()`, `csrf_valid()` (`config/config.php`) |

## 3. Kodların önemli bölümleri

### 3.1 Giriş: `password_hash` ve `password_verify`
```php
// data/users.json içinde düz şifre yok, bcrypt hash var:
// "password_hash": "$2y$10$SK/3fc9y..."
$valid = password_verify($password, $hash) && $user !== null;
if ($valid) {
    session_regenerate_id(true);          // session fixation'a karşı yeni oturum ID'si
    $_SESSION['user_id'] = $user['id'];   // yetki SUNUCUDA oturumda tutulur
}
```
- `password_hash()` her seferinde rastgele "salt" ekler; aynı şifre farklı hash üretir. Doğrulama `password_verify()` ile yapılır.
- Oturum bilgisi sunucuda, tarayıcıda sadece rastgele oturum ID'si çerezi vardır.

### 3.2 Sayfa koruma
```php
function require_login(): void {
    if (!is_logged_in()) { flash('warning', '...'); redirect('login.php'); }
}
```
Her korumalı sayfanın ilk satırlarında çağrılır. Silme/ekleme/güncelleme dosyalarında da çağrıldığı için, kullanıcı arayüzü atlayıp doğrudan istek atsa bile işlem reddedilir.

### 3.3 JSON okuma/yazma (en önemli bölüm)
```php
function json_transaction(string $file, callable $callback) {
    $lock = fopen(LOCK_FILE, 'c');
    flock($lock, LOCK_EX);                 // aynı anda tek istek yazabilir
    $current = json_read($file);           // bozuksa istisna -> hiçbir şey yazılmaz
    [$newList, $return] = $callback($current);
    json_write($file, $newList);           // önce .tmp dosyasına yaz, sonra rename()
    ...
}
```
- **Kilit (`flock`)**: iki kişi aynı anda kaydederse veri birbirini ezmesin.
- **Geçici dosya + `rename`**: yazma sırasında hata olsa asıl dosya yarım kalmaz.
- **Bozuk JSON**: `json_decode` hata verirse `StorageException` fırlatılır; dosya boş listeyle ezilmez.

### 3.4 CRUD mantığı
- **Create**: benzersiz ID `'arac_' . bin2hex(random_bytes(6))`, listede yoksa kabul edilir; plaka tekrarı reddedilir.
- **Update**: kayıt ID ile bulunur ve yerinde güncellenir (`$vehicles[$index] = array_merge(...)`); ID ve `created_at` değişmez → yeni kayıt oluşmaz. Bulunamazsa hata.
- **Delete**: yalnızca ID'si eşleşen kayıt listeden çıkarılır; bulunamazsa hata.

### 3.5 CSRF koruması
```php
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));          // oturuma bağlı rastgele belirteç
<input type="hidden" name="csrf_token" value="...">            // her formda
hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);   // sunucuda zamanlama-güvenli karşılaştırma
```
Başka bir site kullanıcıyı sizin sitenize "gizli form" gönderttirmeye çalışırsa belirteci bilemez, istek reddedilir. Silme ve çıkış yalnızca POST ile çalışır (GET ile silinemez).

### 3.6 XSS koruması
```php
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
```
Kullanıcıdan gelen her veri (örn. model alanına `<script>` yazılsa bile) ekrana `e()` ile basılır; tarayıcı bunu kod değil metin olarak gösterir.

### 3.7 Doğrulama iki katmanda
- **JavaScript** (`script.js`): anında geri bildirim, kullanıcı deneyimi içindir; kullanıcı tarafından atlanabilir.
- **PHP** (`validation.php`): asıl güvenlik; JS devre dışı bırakılsa da kurallar uygulanır (boş alan, negatif fiyat, yıl aralığı, izin verilen durum/yakıt/vites listesi, plaka biçimi, görsel yolu).

### 3.8 localStorage ile tema
```js
localStorage.setItem('seyhanrent_theme', 'dark');            // kaydet
root.setAttribute('data-theme', 'dark');                // CSS değişkenleri bu özniteliğe göre değişir
```
`header.php` içinde sayfa çizilmeden önce çalışan küçük bir script temayı okur (böylece açık tema anlık görünüp sonra koyuya geçmez). CSS'te `:root` ve `[data-theme="dark"]` altında renk değişkenleri tanımlıdır.

### 3.9 Veri akışı: "Yeni araç ekle" butonuna basınca ne olur?

1. **Form** (`includes/vehicle-form.php`): kullanıcı alanları doldurur. `script.js` tarayıcıda hızlı kontrol yapar (boşsa gönderim durur).
2. **POST isteği** `vehicle-add.php`'ye gider. Gizli `csrf_token` alanı da gelir.
3. **Sunucuda kontrol**: `require_login()` (oturum var mı?) → `csrf_valid()` (belirteç doğru mu?) → `validate_vehicle_input()` (alanlar geçerli mi?).
4. **Kaydetme**: `vehicle_create()` → `json_transaction()` dosyayı kilitler, `araclar.json`'u okur, yeni aracı (benzersiz ID ile) listeye ekler, geçici dosyaya yazıp asıl dosyanın yerine koyar.
5. **Yönlendirme**: başarı mesajı oturuma (`flash`) yazılır, `vehicles.php`'ye yönlendirilir; liste JSON'dan yeniden okunur ve mesaj gösterilir.

Okuma yönü: `vehicles.php` → `vehicles_all()` → `json_read()` → `araclar.json` → HTML'e `e()` ile kaçırılarak yazılır.

### 3.10 "Aynı adlı iki kayıt" testi (hoca isteyebilir)

Aynı marka/modelde iki araç ekleyin (örn. Renault Clio, farklı plakalarla). Birini düzenleyin ve silin: diğeri etkilenmez, çünkü işlemler ad ile değil benzersiz `id` ile yapılır. (Plaka aynı olamaz; sistem bunu uyarıyla engeller.)

### 3.11 Hoca puan tablosu ile eşleşme

| Ölçüt (puan) | Gösterilecek |
|---|---|
| CRUD (20) | Ekle, listele, düzenle (kopya oluşmaz), sil (diğerleri kalır) |
| Kalıcı veri (15) | JSON dosyasında değişiklik, sayfayı yenile, Apache'yi kapatıp aç |
| Giriş / hash (15) | `users.json`'da hash, doğru/yanlış şifre, çıkış sonrası erişim kapalı |
| localStorage (10) | Beyaz temaya geç, yenile, kapatıp aç: tercih korunur (F12 → Local Storage) |
| Doğrulama / mesajlar (10) | Boş alan, negatif fiyat, geçersiz plaka; boş liste ve arama sonucu yok mesajı |
| Kod açıklama (20) | 3.9'daki veri akışını anlat; `json_transaction`, `require_login`, `validate_vehicle_input` fonksiyonlarını göster |
| Çalıştırma / teslim (10) | USB'den kurup XAMPP'te çalıştırma, GitHub, README |

## 4. Hocanın sorabileceği sorular ve cevaplar

**1. Veritabanı yerine neden JSON?** Ödev şartı. JSON, basit ve küçük veri için uygundur; PHP'de `json_encode/json_decode` ile okunur ve yazılır. Büyük ölçekte veya yoğun eşzamanlı kullanımda MySQL gibi bir veritabanı gerekir.

**2. Şifre neden hashleniyor? Hash ile şifreleme farkı nedir?** Şifreleme geri çevrilebilir, hash tek yönlüdür. Dosya sızsa bile gerçek şifre bilinemez. `password_hash` bcrypt kullanır ve salt'ı kendisi ekler.

**3. Oturum (session) nasıl çalışır?** Giriş başarılıysa sunucu oturum verisini saklar, tarayıcıya yalnızca rastgele oturum ID'si çerezi verir. Her istekte bu ID ile `$_SESSION` bulunur. Yetki sunucuda olduğu için kullanıcı tarafından değiştirilemez.

**4. localStorage'a neden şifre veya giriş yetkisi koymadınız?** localStorage JavaScript ile okunabilir; XSS açığı olursa çalınır ve kullanıcı değerini kendisi değiştirebilir. Yalnızca zararsız tercih (tema) saklanır.

**5. localStorage ile session/cookie farkı nedir?** localStorage tarayıcıda kalıcıdır ve sunucuya otomatik gönderilmez; session sunucuda tutulur, tarayıcı kapanınca (çerez) sona erer.

**6. CSRF nedir, nasıl engellediniz?** Giriş yapmış kullanıcının tarayıcısını kullanarak başka bir sitenin sizin adınıza istek göndermesidir. Her formda oturuma bağlı rastgele belirteç var, sunucu `hash_equals` ile kontrol ediyor; ayrıca çerez `SameSite=Lax`.

**7. XSS nedir, nasıl engellediniz?** Kullanıcı verisiyle sayfaya zararlı script sokulmasıdır. Tüm çıktılar `htmlspecialchars` ile kaçırılıyor.

**8. SQL injection riski var mı?** SQL kullanılmadığı için yok. Ama kullanıcı girdisi yine doğrulanıyor (beyaz liste, tür ve aralık kontrolü).

**9. Neden hem JavaScript hem PHP doğrulaması?** JS hızlı geri bildirim verir ama devre dışı bırakılabilir veya atlanabilir (doğrudan POST). Güvenlik sunucu tarafında sağlanır.

**10. İki kişi aynı anda kaydederse veri bozulur mu?** `flock(LOCK_EX)` ile yazma işlemleri sıraya girer; okuma-değiştirme-yazma tek kilit altında yapılır.

**11. JSON dosyası bozulursa ne olur?** `json_decode` hata verir, `StorageException` fırlatılır, kullanıcıya mesaj gösterilir ve dosya boş listeyle **ezilmez**.

**12. `data/` klasörüne tarayıcıdan neden erişilemiyor?** `.htaccess` ile `Require all denied`. Böylece araç ve kullanıcı JSON'u (hash dahil) dışarıdan indirilemez. (Gerçek projede veri klasörü web kökünün dışına taşınır.)

**13. Aynı isimli iki araç nasıl ayırt ediliyor?** Her araca rastgele benzersiz ID veriliyor; düzenleme/silme ID ile yapılıyor. Plaka da benzersiz tutuluyor.

**14. Güncelleme yeni kayıt oluşturmuyor, nasıl?** `vehicle_update()` listede ID'yi bulur ve aynı indeksteki kaydı değiştirir; ID ve `created_at` korunur.

**15. Silme neden POST ve onaylı?** GET ile silme tehlikelidir (bir bağlantıya tıklayınca silinebilir, tarayıcı önceden yükleyebilir). POST + CSRF + onay penceresi kullanıldı.

**16. Oturum açmadan `vehicle-delete.php`'ye istek atılırsa?** `require_login()` bunu giriş sayfasına yönlendirir, hiçbir veri değişmez.

**17. `session_regenerate_id(true)` neden var?** Session fixation saldırısına karşı: giriş sonrası oturum ID'si yenilenir.

**18. Brute-force'a karşı ne yaptınız?** 5 hatalı denemeden sonra 60 sn kilit. (Bilinen eksik: sayaç oturum bazlı; gerçek sistemde IP bazlı olmalı.)

**19. Responsive nasıl yapıldı?** CSS `@media` kuralları ve grid/flex; 992px altında sidebar açılır menüye, 768px altında tablo kart görünümüne dönüşür.

**20. Karanlık tema nasıl çalışıyor?** Renkler CSS değişkenleri (`--bg`, `--surface`...). `data-theme="dark"` özniteliği değişkenlerin değerlerini değiştirir; seçim localStorage'dan okunur.

**21. Dashboard istatistikleri sabit mi?** Hayır; her istekte `araclar.json` okunur ve `vehicle_stats()` ile hesaplanır. Durum dağılımı çubuğu, PHP'nin hesapladığı yüzdelerle `width` verilen `<span>` elemanlarından oluşur; harici grafik kütüphanesi yoktur.

**22. Eksikleriniz neler?** README'deki "Bilinen eksikler": tek kullanıcı, rezervasyon/müşteri yok, sayfalama yok, JSON ölçeklenmez. Geliştirme: MySQL (PDO), rol sistemi, rezervasyon modülü, dosya yükleme.

## 5. Sunumdan önce son kontrol listesi

- [ ] XAMPP'te Apache çalışıyor, adres: `http://localhost/arac-kiralama/`
- [ ] `data/araclar.json` içinde örnek araçlar var (sunumda silinirse yeniden ekleyin)
- [ ] `data/` klasörüne 403 veriyor (`AllowOverride All` açık)
- [ ] GitHub'a yüklerken `.gitignore` dosyası projede olsun
