<?php
/**
 * includes/auth.php
 * Oturum (session) tabanlı kimlik doğrulama.
 * Şifre/parola hash'i veya giriş yetkisi ASLA localStorage'a yazılmaz; yetki yalnızca sunucudaki oturumdadır.
 */

declare(strict_types=1);

function is_logged_in(): bool
{
    if (empty($_SESSION['user_id'])) {
        return false;
    }
    // Hareketsizlik zaman aşımı
    $last = $_SESSION['last_activity'] ?? 0;
    if ($last && (time() - (int) $last) > SESSION_IDLE_TIMEOUT) {
        auth_logout_silent();
        return false;
    }
    $_SESSION['last_activity'] = time();
    return true;
}

/** Korumalı sayfaların en üstünde çağrılır. Giriş yoksa login sayfasına gönderir. */
function require_login(): void
{
    if (!is_logged_in()) {
        flash('warning', 'Bu sayfayı görüntülemek için giriş yapmalısınız.');
        redirect('login.php');
    }
}

/** Mevcut kullanıcının bilgileri (oturumdan). */
function current_user(): array
{
    return [
        'id'        => $_SESSION['user_id'] ?? null,
        'username'  => $_SESSION['username'] ?? '',
        'full_name' => $_SESSION['full_name'] ?? '',
        'role'      => $_SESSION['role'] ?? '',
    ];
}

/** Giriş denemesi sınırı: kilitliyse kalan saniyeyi, değilse 0 döndürür. */
function login_lock_remaining(): int
{
    $until = (int) ($_SESSION['login_locked_until'] ?? 0);
    return max(0, $until - time());
}

/**
 * Kullanıcı adı + şifre ile giriş dener.
 * @return string|null  Hata mesajı; başarılıysa null.
 */
function auth_attempt(string $username, string $password): ?string
{
    $remaining = login_lock_remaining();
    if ($remaining > 0) {
        return "Çok fazla hatalı deneme yaptınız. Lütfen {$remaining} saniye sonra tekrar deneyin.";
    }

    try {
        $user = user_find_by_username(trim($username));
    } catch (StorageException $ex) {
        return 'Kullanıcı verisi okunamadı: ' . $ex->getMessage();
    }

    // Kullanıcı yoksa bile sahte bir hash ile karşılaştırma yapılır (zamanlama farkıyla kullanıcı tahmini zorlaşır).
    $hash      = $user['password_hash'] ?? password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
    $valid     = password_verify($password, $hash) && $user !== null;

    if (!$valid) {
        $_SESSION['login_failures'] = (int) ($_SESSION['login_failures'] ?? 0) + 1;
        if ($_SESSION['login_failures'] >= MAX_LOGIN_ATTEMPTS) {
            $_SESSION['login_locked_until'] = time() + LOGIN_LOCK_SECONDS;
            $_SESSION['login_failures']     = 0;
        }
        return 'Kullanıcı adı veya şifre hatalı.';
    }

    // Başarılı giriş: oturum sabitleme (session fixation) saldırısına karşı ID yenilenir.
    session_regenerate_id(true);
    unset($_SESSION['login_failures'], $_SESSION['login_locked_until']);
    $_SESSION['user_id']       = $user['id'];
    $_SESSION['username']      = $user['username'];
    $_SESSION['full_name']     = $user['full_name'] ?? $user['username'];
    $_SESSION['role']          = $user['role'] ?? 'Yönetici';
    $_SESSION['last_activity'] = time();
    $_SESSION['csrf_token']    = bin2hex(random_bytes(32));

    // Parola hash'i güncel algoritmaya göre yenilenmeliyse güncelle
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        try {
            json_transaction(USERS_FILE, function (array $users) use ($user, $password) {
                foreach ($users as $i => $u) {
                    if (($u['id'] ?? null) === $user['id']) {
                        $users[$i]['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
                    }
                }
                return [$users, null];
            });
        } catch (StorageException) {
            // Rehash başarısız olsa da giriş geçerlidir.
        }
    }
    return null;
}

/** Oturumu tamamen sonlandırır (mesaj bırakmadan). */
function auth_logout_silent(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();      // flash mesajı gösterebilmek için yeni boş oturum
    session_regenerate_id(true);
}
