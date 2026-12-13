<?php
/**
 * config/config.php
 * Uygulamanın ortak ayarları, oturum başlatma ve yardımcı fonksiyonlar.
 * Her sayfa bu dosyayı ilk olarak çağırır.
 */

declare(strict_types=1);

// ---------------------------------------------------------------------------
// Genel ayarlar
// ---------------------------------------------------------------------------
define('APP_NAME', 'SeyhanRent');
define('APP_SUBTITLE', 'Araç Kiralama Yönetimi');
define('ROOT_PATH', dirname(__DIR__));
define('DATA_PATH', ROOT_PATH . '/data');
define('VEHICLES_FILE', DATA_PATH . '/araclar.json');
define('USERS_FILE', DATA_PATH . '/users.json');
define('LOCK_FILE', DATA_PATH . '/.lock');
define('SESSION_IDLE_TIMEOUT', 3600);   // 1 saat işlem yapılmazsa oturum düşer
define('MAX_LOGIN_ATTEMPTS', 5);        // Art arda hatalı giriş sınırı
define('LOGIN_LOCK_SECONDS', 60);       // Sınır aşılırsa beklenecek süre
define('PLACEHOLDER_IMAGE', 'assets/images/placeholder.svg');

// İzin verilen seçenekler (hem form hem sunucu doğrulamasında kullanılır)
const STATUS_OPTIONS = ['Müsait', 'Kirada', 'Bakımda'];
const FUEL_OPTIONS   = ['Benzin', 'Dizel', 'Hibrit', 'Elektrik', 'LPG'];
const GEAR_OPTIONS   = ['Manuel', 'Otomatik', 'Yarı Otomatik'];

date_default_timezone_set('Europe/Istanbul');
mb_internal_encoding('UTF-8');

// Geliştirme sırasında hataları sayfaya basma; sunucu log'una yaz.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// ---------------------------------------------------------------------------
// Güvenli oturum başlatma
// ---------------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_name('SEYHANRENTSESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,       // JavaScript oturum çerezini okuyamaz
        'samesite' => 'Lax',      // Başka sitelerden gelen POST isteklerinde çerez gönderilmez
        'secure'   => !empty($_SERVER['HTTPS']),
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}

// Temel güvenlik başlıkları
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Content-Type: text/html; charset=utf-8');

// ---------------------------------------------------------------------------
// Yardımcı fonksiyonlar
// ---------------------------------------------------------------------------

/** HTML çıktısı için kaçış (XSS koruması). Her kullanıcı verisi bununla yazdırılır. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Yönlendirme yapıp scripti sonlandırır. */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** Para birimi biçimi: 1450 => 1.450,00 ₺ */
function money(float|int $amount): string
{
    return number_format((float) $amount, 2, ',', '.') . ' ₺';
}

/** Türkçe tarih biçimi: 2026-12-05 13:10:00 => 05.12.2026 */
function format_date(?string $date): string
{
    if (!$date) {
        return '-';
    }
    $ts = strtotime($date);
    return $ts ? date('d.m.Y', $ts) : '-';
}

// ----- CSRF -----------------------------------------------------------------

/** Oturuma bağlı rastgele CSRF belirteci üretir. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Formlara eklenecek gizli alan. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Gelen POST belirtecini oturumdakiyle zamanlama-güvenli karşılaştırır. */
function csrf_valid(mixed $token): bool
{
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

/** Veri değiştiren isteklerde: POST değilse veya belirteç hatalıysa durdurur. */
function require_post_with_csrf(string $redirectOnFail): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        flash('error', 'Bu işlem yalnızca form üzerinden yapılabilir.');
        redirect($redirectOnFail);
    }
    if (!csrf_valid($_POST['csrf_token'] ?? null)) {
        http_response_code(419);
        flash('error', 'Güvenlik doğrulaması başarısız oldu (CSRF). Lütfen sayfayı yenileyip tekrar deneyin.');
        redirect($redirectOnFail);
    }
}

// ----- Flash mesajları ------------------------------------------------------

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Bekleyen flash mesajlarını döndürür ve oturumdan siler. */
function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// ----- Metin yardımcıları -----------------------------------------------------

/** Arama için: Türkçe karakterleri sadeleştirip küçük harfe çevirir. (İ, ı, I -> i) */
function fold_text(string $text): string
{
    $map = [
        'İ' => 'i', 'I' => 'i', 'ı' => 'i',
        'Ş' => 's', 'ş' => 's',
        'Ğ' => 'g', 'ğ' => 'g',
        'Ü' => 'u', 'ü' => 'u',
        'Ö' => 'o', 'ö' => 'o',
        'Ç' => 'c', 'ç' => 'c',
    ];
    return mb_strtolower(strtr($text, $map));
}

/** Plakayı karşılaştırma için normalize eder: "34 abc 123" => "34ABC123" */
function normalize_plate(string $plate): string
{
    return strtoupper(preg_replace('/\s+/', '', trim($plate)) ?? '');
}

/** Görsel yolunu güvenli şekilde döndürür; boşsa/geçersizse yer tutucu kullanılır. */
function vehicle_image(array $vehicle): string
{
    $img = trim((string) ($vehicle['gorsel'] ?? ''));
    return $img !== '' ? $img : PLACEHOLDER_IMAGE;
}

/** Durum -> CSS sınıfı */
function status_class(string $status): string
{
    return match ($status) {
        'Müsait'  => 'available',
        'Kirada'  => 'rented',
        'Bakımda' => 'maintenance',
        default   => 'neutral',
    };
}

require_once __DIR__ . '/../includes/icons.php';
require_once __DIR__ . '/../includes/storage.php';
require_once __DIR__ . '/../includes/validation.php';
require_once __DIR__ . '/../includes/auth.php';
