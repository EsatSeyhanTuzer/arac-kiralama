<?php
/**
 * login.php – Yönetici giriş ekranı.
 * Doğrulama: PHP Session + password_verify(). Başarılıysa dashboard'a yönlendirir.
 */
require_once __DIR__ . '/config/config.php';

// Zaten girişliyse tekrar giriş formunu gösterme
if (is_logged_in()) {
    redirect('dashboard.php');
}

$error    = null;
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid($_POST['csrf_token'] ?? null)) {
        $error = 'Güvenlik doğrulaması başarısız oldu. Sayfayı yenileyip tekrar deneyin.';
    } else {
        $username = is_string($_POST['username'] ?? '') ? trim($_POST['username'] ?? '') : '';
        $password = is_string($_POST['password'] ?? '') ? $_POST['password'] : '';

        if ($username === '' || $password === '') {
            $error = 'Kullanıcı adı ve şifre alanları boş bırakılamaz.';
        } else {
            $error = auth_attempt($username, $password);
            if ($error === null) {
                redirect('dashboard.php');
            }
        }
    }
}

$pageTitle  = 'Yönetici Girişi';
$bareLayout = true;
require __DIR__ . '/includes/header.php';
?>
<div class="auth-wrap">
    <button type="button" class="icon-btn auth-theme" data-theme-toggle aria-label="Temayı değiştir">
        <span class="theme-icon-light"><?= icon('moon') ?></span>
        <span class="theme-icon-dark"><?= icon('sun') ?></span>
    </button>

    <div class="auth-box">
        <div class="auth-brand">
            <?= icon('car', 26) ?>
            <strong><?= e(APP_NAME) ?></strong>
        </div>

        <form class="auth-card" method="post" action="login.php" novalidate data-validate-login>
            <h1>Yönetici girişi</h1>

            <?php if ($error): ?>
                <div class="flash flash-error" role="alert"><span><?= e($error) ?></span></div>
            <?php endif; ?>
            <?php
            // Başka sayfadan yönlendirme mesajları (oturum süresi doldu, çıkış yapıldı vb.)
            foreach (take_flashes() as $f): ?>
                <div class="flash flash-<?= e($f['type']) ?>" role="status"><span><?= e($f['message']) ?></span></div>
            <?php endforeach; ?>

            <?= csrf_field() ?>

            <div class="field">
                <label for="username">Kullanıcı adı</label>
                <input type="text" id="username" name="username" value="<?= e($username) ?>"
                       autocomplete="username" autofocus required>
                <small class="field-error" data-error-for="username"></small>
            </div>

            <div class="field">
                <label for="password">Şifre</label>
                <div class="input-icon">
                    <input type="password" id="password" name="password" autocomplete="current-password" required>
                    <button type="button" class="pw-toggle" data-password-toggle aria-label="Şifreyi göster/gizle">
                        <span class="pw-show"><?= icon('eye', 18) ?></span>
                        <span class="pw-hide"><?= icon('eye-off', 18) ?></span>
                    </button>
                </div>
                <small class="field-error" data-error-for="password"></small>
            </div>

            <button type="submit" class="btn btn-primary btn-block btn-lg">Giriş yap</button>
        </form>

        <p class="demo-hint">Demo hesap: <strong>Seyhan</strong> / <strong>Seyhan*123</strong></p>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
